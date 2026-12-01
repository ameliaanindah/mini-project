<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;
use App\Libraries\ActivityLogger;
use App\Models\SalesOrderModel;
use App\Libraries\DocumentNumber;
use App\Libraries\StockLedger;
use App\Libraries\StockReservation;
use CodeIgniter\Exceptions\PageNotFoundException;

class Deliveries extends BaseController
{
    protected $helpers = ['form', 'erp'];


        public function index()
    {
        $status = $this->request->getGet('status') === 'Delivered' ? 'Delivered' : 'Open';

        $rows = db_connect()->query("
            SELECT so.id, so.so_number, so.order_date, so.status,
                   c.name AS customer_name,
                   COALESCE(SUM(soi.quantity), 0) AS total_qty
            FROM sales_orders so
            LEFT JOIN customers c ON c.id = so.customer_id
            LEFT JOIN sales_order_items soi ON soi.sales_order_id = so.id
            WHERE so.status = ?
            GROUP BY so.id, c.name
            ORDER BY (SELECT MAX(d.created_at) FROM deliveries d WHERE d.sales_order_id = so.id) DESC NULLS LAST,
         so.id DESC
        ", [$status])->getResultArray();

        return view('delivery/index', [
            'title'  => 'Pengiriman (DO)',
            'rows'   => $rows,
            'status' => $status,
        ]);
    }

    public function create(int $soId)
    {
        $so = (new SalesOrderModel())->findDetail($soId);
        if (! $so) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($so['status'] !== 'Open') {
            return redirect()->to('/sales/orders/' . $soId)->with(
                'error',
                "SO {$so['so_number']} berstatus {$so['status']} dan tidak dapat diproses Delivery."
            );
        }

        $db = db_connect();
if ($db->table('deliveries')->where('sales_order_id', $soId)->where("COALESCE(notes, '') NOT LIKE '%[DIBATALKAN%'", null, false)->countAllResults() > 0) {
            return redirect()->to('/sales/orders/' . $soId)
                ->with('error', "SO {$so['so_number']} sudah memiliki Delivery.");
        }

        $ids = array_map(static fn ($it) => (int) $it['product_id'], $so['items']);

        return view('sales/deliveries/create', [
            'title'      => 'Proses Delivery ' . $so['so_number'],
            'so'         => $so,
            'warehouses' => $db->table('warehouses')->select('id, name')->orderBy('name')->get()->getResultArray(),
            'stocks'     => $this->stockByWarehouse($ids, $soId),
        ]);
    }

    
    public function store()
    {
        $soId = (int) $this->request->getPost('sales_order_id');
        $back = '/sales/deliveries/create/' . $soId;

        $rules = [
            'sales_order_id' => 'required|is_natural_no_zero',
            'warehouse_id'   => [
                'label'  => 'Gudang',
                'rules'  => 'required|is_natural_no_zero',
                'errors' => ['required' => 'Gudang wajib dipilih.'],
            ],
            'delivery_date'  => [
                'label'  => 'Tanggal Delivery',
                'rules'  => 'required|valid_date[Y-m-d]',
                'errors' => ['required' => 'Tanggal Delivery wajib diisi.'],
            ],
        ];
        if (! $this->validate($rules)) {
            return redirect()->to($back)->withInput()
                ->with('error', implode(' ', array_values($this->validator->getErrors())));
        }

        $warehouseId = (int) $this->request->getPost('warehouse_id');
        $date       = $this->request->getPost('delivery_date');
        $notes      = trim((string) $this->request->getPost('notes')) ?: null;
        $userId     = session('user_id');

        $db = db_connect();
        $db->transException(true);
        $db->transBegin();

        try {
            // 1. Kunci SO agar tidak bentrok dengan pembatalan
            $so = $db->query(
                'SELECT id, so_number, status FROM sales_orders WHERE id = ? FOR UPDATE',
                [$soId]
            )->getRowArray();

            if (! $so) {
                $db->transRollback();
                return redirect()->to('/sales/orders')->with('error', 'Sales Order tidak ditemukan.');
            }
            if ($so['status'] !== 'Open') {
                $db->transRollback();
                return redirect()->to('/sales/orders/' . $soId)->with(
                    'error',
                    "SO {$so['so_number']} berstatus {$so['status']} dan tidak dapat diproses Delivery."
                );
            }

            // 2. Satu Delivery per SO
    if ($db->table('deliveries')->where('sales_order_id', $soId)->where("COALESCE(notes, '') NOT LIKE '%[DIBATALKAN%'", null, false)->countAllResults() > 0) {
                $db->transRollback();
                return redirect()->to('/sales/orders/' . $soId)
                    ->with('error', "SO {$so['so_number']} sudah memiliki Delivery.");
            }

            // 3. Item SO
            $items = $db->table('sales_order_items')
                ->where('sales_order_id', $soId)
                ->orderBy('id')
                ->get()->getResultArray();

            if (! $items) {
                $db->transRollback();
                return redirect()->to($back)->with('error', 'SO tidak memiliki item.');
            }

            // 4. Kunci baris produk urut id (hindari deadlock)
            $ids = array_values(array_unique(array_map(static fn ($it) => (int) $it['product_id'], $items)));
            sort($ids);
            $idList = implode(',', $ids); // semua int, aman
            $db->query("SELECT id FROM products WHERE id IN ({$idList}) ORDER BY id FOR UPDATE");

            // Lepas potongan SO, lalu potong ulang dari gudang pilihan staf
            StockReservation::release($soId, 'Alokasi gudang ' . $so['so_number']);

            $pnames = [];
            foreach ($db->table('products')->select('id, name')->whereIn('id', $ids)->get()->getResultArray() as $p) {
                $pnames[(int) $p['id']] = $p['name'];
            }

            // 5. Tolak kalau stok di gudang pilihan tidak cukup
            $errors = [];
            foreach ($items as $it) {
                $variant = (string) $it['variant'];
                $have    = max(0, StockReservation::stock((int) $it['product_id'], $variant, $warehouseId));

                if ($have < (int) $it['quantity']) {
                    $label = $pnames[(int) $it['product_id']] . ($variant !== '' ? " ({$variant})" : '');
                    $errors[] = "Stok {$label} di gudang ini tidak mencukupi (tersedia {$have}, dibutuhkan {$it['quantity']}).";
                }
            }
            if ($errors) {
                $db->transRollback();
                return redirect()->to($back)->withInput()->with('error', implode(' ', $errors));
            }
$now = new \DateTime('now', new \DateTimeZone('Asia/Jakarta'));
$jam = (string) service('request')->getPost('delivery_time');
if ($jam === '' && $date === $now->format('Y-m-d')) {
    $jam = $now->format('H:i');
}

if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam)) {
    $notes = trim("Jam kirim: {$jam} WIB. " . $notes);
}
            // 6. Header Delivery
            $number = DocumentNumber::next('deliveries', 'delivery_number', 'DLV');
            $db->table('deliveries')->insert([
                'delivery_number' => $number,
                'sales_order_id'  => $soId,
                'delivery_date'   => $date,
                'notes'           => $notes,
                'delivered_by'    => $userId,
            ]);
            $deliveryId = (int) $db->insertID();

            // 7. Item Delivery dan movement OUT dari gudang pilihan
            foreach ($items as $it) {
                $db->table('delivery_items')->insert([
                    'delivery_id'         => $deliveryId,
                    'sales_order_item_id' => (int) $it['id'],
                    'quantity_delivered'  => (int) $it['quantity'],
                ]);

                StockLedger::record([
                    'product_id'      => (int) $it['product_id'],
                    'variant'         => (string) $it['variant'],
                    'warehouse_id'    => $warehouseId,
                    'movement_type'   => 'OUT',
                    'quantity_change' => -1 * (int) $it['quantity'],
                    'reference_type'  => 'DELIVERY',
                    'reference_id'    => $deliveryId,
                    'reason'          => 'Pengiriman ' . $number . ' untuk ' . $so['so_number'],
                    'created_by'      => $userId,
                    'created_at'      => date('c'),
                ]);
            }

            // 8. Status SO menjadi Delivered
            $db->table('sales_orders')->where('id', $soId)->update([
                'status'     => 'Delivered',
                'updated_at' => date('c'),
            ]);

            $wh   = $db->table('warehouses')->select('name')->where('id', $warehouseId)->get()->getRowArray();
            $from = $wh['name'] ?? '-';

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal proses Delivery SO {id}: {msg}', ['id' => $soId, 'msg' => $e->getMessage()]);

            return redirect()->to($back)->withInput()->with(
                'error',
                'Delivery gagal disimpan: ' . $e->getMessage()
            );
        }

        ActivityLogger::log('KIRIM_BARANG', 'deliveries', $deliveryId, ['status_so' => 'Open'], [
            'delivery_number' => $number, 'so_number' => $so['so_number'], 'gudang' => $from,
            'tanggal' => $date, 'items' => $items, 'status_so' => 'Delivered',
            'keterangan' => "Mengirim barang {$number} untuk SO {$so['so_number']}",
        ]);

        return redirect()->to('/sales/orders/' . $soId)
            ->with('success', "Delivery {$number} berhasil dibuat dari {$from}. SO {$so['so_number']} berstatus Delivered dan stok sudah berkurang.");
    }

    public function cancel(int $soId)
    {
        if (! in_array(session('role'), ['Admin', 'Staf Gudang'], true)) {
            return redirect()->back()->with('error', 'Anda tidak berhak membatalkan DO.');
        }

        $alasan = trim((string) $this->request->getPost('cancel_reason'));
        if (mb_strlen($alasan) < 5) {
            return redirect()->back()->with('error', 'Alasan minimal 5 karakter.');
        }

        $userId = (int) session('user_id');
        $db     = db_connect();
        $db->transException(true)->transBegin();

        try {
            $so = $db->query('SELECT so_number, status FROM sales_orders WHERE id = ? FOR UPDATE', [$soId])->getRowArray();

            if (! $so || $so['status'] !== 'Delivered') {
                throw new \RuntimeException('Hanya SO Delivered yang bisa dibatalkan DO-nya.');
            }

            // Hanya DO yang belum dibatalkan, agar stok tidak kembali dua kali
            $dos = $db->query("
                SELECT id, delivery_number FROM deliveries
                WHERE sales_order_id = ? AND COALESCE(notes, '') NOT LIKE '%[DIBATALKAN%'
            ", [$soId])->getResultArray();

            if (! $dos) {
                throw new \RuntimeException('Tidak ada DO aktif.');
            }

            foreach ($dos as $do) {
                $db->query("
                    INSERT INTO stock_movements
                        (product_id, variant, warehouse_id, movement_type, quantity_change,
                         reference_type, reference_id, reason, created_by)
                    SELECT product_id, variant, warehouse_id, 'ADJUST', -SUM(quantity_change),
                           'ADJUSTMENT', NULL, ?, ?
                    FROM stock_movements
                    WHERE reference_type = 'DELIVERY' AND reference_id = ?
                    GROUP BY product_id, variant, warehouse_id
                    HAVING SUM(quantity_change) < 0
                ", ['Batal ' . $do['delivery_number'] . ' untuk ' . $so['so_number'] . ': ' . $alasan, $userId, $do['id']]);

                $db->query("
                    UPDATE deliveries
                    SET notes = TRIM(COALESCE(notes, '') || ' [DIBATALKAN: ' || ? || ']'), updated_at = now()
                    WHERE id = ?
                ", [$alasan, $do['id']]);
            }

            $db->query("UPDATE sales_orders SET status = 'Open', updated_at = now() WHERE id = ?", [$soId]);

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Batal DO gagal: ' . $e->getMessage());

            return redirect()->back()->with('error', 'Gagal membatalkan: ' . $e->getMessage());
        }

        ActivityLogger::log('CANCEL', 'deliveries', $dos[0]['id'], ['status_so' => 'Delivered'], [
            'delivery_number' => implode(', ', array_column($dos, 'delivery_number')), 'so_number' => $so['so_number'],
            'alasan' => $alasan, 'status_so' => 'Open', 'keterangan' => "Membatalkan DO untuk SO {$so['so_number']}",
        ]);

        return redirect()->to(site_url('sales/orders/' . $soId))
            ->with('success', 'DO dibatalkan. SO kembali Open dengan nomor yang sama.');
    }

    /**
     * Saldo per gudang: [product_id => [warehouse_id => qty]].
     * Potongan milik SO ini tidak dihitung karena akan dialokasikan ulang saat Delivery.
     */
    private function stockByWarehouse(array $ids, int $soId): array
    {
        if (! $ids) {
            return [];
        }

        $idList = implode(',', array_map('intval', $ids));

        $rows = db_connect()->query("
            SELECT product_id, warehouse_id, SUM(quantity_change) AS total_stock
            FROM stock_movements
            WHERE product_id IN ({$idList}) AND warehouse_id IS NOT NULL
              AND NOT (reference_type = 'sales_order' AND reference_id IS NOT DISTINCT FROM ?)
            GROUP BY product_id, warehouse_id
        ", [$soId])->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['product_id']][(int) $r['warehouse_id']] = (int) $r['total_stock'];
        }

        return $map;
    }
}
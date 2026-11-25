<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;
use App\Models\SalesOrderModel;
use App\Libraries\DocumentNumber;
use App\Libraries\StockLedger;
use App\Libraries\StockReservation;
use CodeIgniter\Exceptions\PageNotFoundException;

class Deliveries extends BaseController
{
    protected $helpers = ['form', 'erp'];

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
        if ($db->table('deliveries')->where('sales_order_id', $soId)->countAllResults() > 0) {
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
            if ($db->table('deliveries')->where('sales_order_id', $soId)->countAllResults() > 0) {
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

        return redirect()->to('/sales/orders/' . $soId)
            ->with('success', "Delivery {$number} berhasil dibuat dari {$from}. SO {$so['so_number']} berstatus Delivered dan stok sudah berkurang.");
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
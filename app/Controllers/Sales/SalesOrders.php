<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;
use App\Libraries\ActivityLogger;
use App\Models\SalesOrderModel;
use App\Models\CustomerModel;
use App\Libraries\DocumentNumber;
use App\Libraries\StockReservation;
use CodeIgniter\Exceptions\PageNotFoundException;

class SalesOrders extends BaseController
{
    protected $helpers = ['form', 'erp'];
    private SalesOrderModel $sos;

    public function __construct()
    {
        $this->sos = new SalesOrderModel();
    }

    public function index()
    {
        $search      = trim((string) $this->request->getGet('q'));
        $productId   = $this->request->getGet('product_id');
        $warehouseId = $this->request->getGet('warehouse_id');

        $rows = $this->sos->listWithSummary($search ?: null);

        $db = db_connect();

        $products = $db->table('products')
            ->select('id AS product_id, code, name')
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        $warehouses = $db->table('warehouses')
            ->select('id, name')
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        return view('sales/orders/index', [
            'title'       => 'Sales Order',
            'rows'        => $rows,
            'search'      => $search,
            'products'    => $products,
            'warehouses'  => $warehouses,
            'productId'   => $productId,
            'warehouseId' => $warehouseId,
        ]);
    }

    public function create()
    {
        return $this->renderForm(null);
    }

    public function store()
    {
        $result = $this->validateInput();
        if (isset($result['errors'])) {
            return redirect()->to('/sales/orders/new')->withInput()->with('errors', $result['errors']);
        }

        // ==========================================
        // 1. CEK KETERSEDIAAN STOK UNTUK STATUS
        // ==========================================
        $semuaStokCukup = true;
        foreach ($result['items'] as $item) {
            if (!$item['is_stock_enough']) {
                $semuaStokCukup = false;
                break;
            }
        }
        $statusSO = $semuaStokCukup ? 'Open' : 'Draft';

        // ==========================================
        // 2. PROTEKSI HARGA (OTORISASI MANAJER)
        // ==========================================
        if (!$this->verifyPriceAuthorization($result['items'])) {
            return redirect()->to('/sales/orders/new')->withInput()
                ->with('error', 'Anda mengubah harga tanpa otorisasi Manajer yang valid. Silakan simpan ulang.');
        }

        $db = db_connect();
        $db->transException(true);
        $db->transBegin();

        try {
            // Kunci baris produk agar dua transaksi tidak mengambil stok yang sama
            $ids = array_unique(array_column($result['items'], 'product_id'));
            sort($ids);
            $db->query('SELECT id FROM products WHERE id IN (' . implode(',', $ids) . ') ORDER BY id FOR UPDATE');

            $number = DocumentNumber::next('sales_orders', 'so_number', 'SO');
            $soId = (int) $this->sos->insert($result['header'] + [
                'so_number'  => $number,
                'status'     => $statusSO, // Open atau Draft
                'created_by' => session('user_id'),
            ]);

            if (! $soId) {
                throw new \RuntimeException('Header SO gagal disimpan.');
            }

            $this->insertItems($soId, $result['items']);

            // Potong stok (meskipun Draft, stok yang tersedia tetap dipotong)
            foreach ($result['items'] as $it) {
                StockReservation::reserve(
                    $soId,
                    $it['product_id'],
                    $it['variant'],
                    $it['quantity'],
                    'Pemesanan ' . $number
                );
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal membuat SO: {msg}', ['msg' => $e->getMessage()]);

            return redirect()->to('/sales/orders/new')->withInput()
                ->with('error', 'SO gagal disimpan: ' . $e->getMessage());
        }

        ActivityLogger::log('CREATE', 'sales_orders', $soId, null, $result['header'] + [
            'so_number' => $number, 'status' => $statusSO, 'items' => $result['items'],
            'keterangan' => "Membuat SO {$number}",
        ]);

        return redirect()->to('/sales/orders/' . $soId)
            ->with('success', "SO {$number} berhasil dibuat dengan status {$statusSO}.");
    }

    public function show($id)
    {
        $db = db_connect();
        $id = (int) $id;

        $so = $db->query("
            SELECT so.*,
                   c.name AS customer_name,
                   u.full_name AS created_by_name
            FROM sales_orders so
            LEFT JOIN customers c ON c.id = so.customer_id
            LEFT JOIN users u ON u.id = so.created_by
            WHERE so.id = ?
        ", [$id])->getRowArray();

        if (! $so) {
            throw PageNotFoundException::forPageNotFound("SO ID $id tidak ada di database.");
        }

        $so['items'] = $db->query("
            SELECT soi.*,
                   p.code AS product_code,
                   p.name AS product_name,
                   u.name AS unit,
                   w.name AS warehouse_name
            FROM sales_order_items soi
            JOIN products p ON p.id = soi.product_id
            LEFT JOIN units u ON u.id = p.unit_id
            LEFT JOIN warehouses w ON w.id = soi.warehouse_id
            WHERE soi.sales_order_id = ?
            ORDER BY soi.id
        ", [$id])->getResultArray();

        foreach ($so['items'] as &$it) {
            $it['warehouse_name'] = $it['warehouse_name'] ?? '-';
        }
        unset($it);

        // Alert stok hanya relevan selama SO masih Open atau Draft
        $shortages = [];

        if (in_array($so['status'], ['Open', 'Draft']) && $so['items']) {
            $reservedLeft = [];
            $freeLeft     = [];

            foreach ($so['items'] as &$it) {
                $pid     = (int) $it['product_id'];
                $variant = (string) ($it['variant'] ?? '');
                $key     = $pid . '|' . $variant;
                $qty     = (int) $it['quantity'];

                $reservedLeft[$key] ??= StockReservation::reserved($id, $pid, $variant);
                $freeLeft[$key]     ??= max(0, StockReservation::stock($pid, $variant));

                // Yang sudah dipotong untuk SO ini, ditambah stok bebas
                $fromReserved = min($qty, $reservedLeft[$key]);
                $fromFree     = min($qty - $fromReserved, $freeLeft[$key]);
                $reservedLeft[$key] -= $fromReserved;
                $freeLeft[$key]     -= $fromFree;
                $allocated = $fromReserved + $fromFree;

                // Stok dalam perjalanan: PO yang belum diterima penuh
                $incoming = (int) $db->query("
                    SELECT COALESCE(SUM(GREATEST(poi.quantity - COALESCE(poi.received_quantity, 0), 0)), 0) AS incoming
                    FROM purchase_order_items poi
                    JOIN purchase_orders po ON po.id = poi.purchase_order_id
                    WHERE poi.product_id = ?
                      AND COALESCE(TRIM(poi.notes), '') = ?
                      AND po.status IN ('Approved', 'Partially Received')
                ", [$pid, $variant])->getRowArray()['incoming'];

                $it['stock_now']       = $allocated;
                $it['incoming_stock']  = $incoming;
                $it['total_available'] = $allocated + $incoming;

                $shortage = $qty - $allocated - $incoming;

                if ($shortage > 0) {
                    $shortages[] = [
                        'product_name'   => $it['product_name'] . ($variant !== '' ? " ({$variant})" : ''),
                        'quantity'       => $qty,
                        'stock_now'      => $allocated,
                        'incoming_stock' => $incoming,
                        'shortage'       => $shortage,
                    ];
                }
            }
            unset($it);
        }

        $so['shortages'] = $shortages;

        if (! empty($so['cancelled_by'])) {
            $cu = $db->query('SELECT full_name FROM users WHERE id = ?', [(int) $so['cancelled_by']])->getRowArray();
            $so['cancelled_by_name'] = $cu['full_name'] ?? '-';
        }

        return view('sales/orders/show', [
            'title' => 'Detail ' . $so['so_number'],
            'so'    => $so,
        ]);
    }

    public function cancel(int $id)
    {
        $reason = trim((string) $this->request->getPost('cancel_reason'));

        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
            return redirect()->to('/sales/orders')
                ->with('error', 'Alasan pembatalan wajib diisi, 5 sampai 255 karakter.');
        }

        $db = db_connect();
        $db->transException(true);
        $db->transBegin();

        try {
            // Kunci baris SO agar tidak bentrok dengan proses Delivery
            $so = $db->query(
                'SELECT id, so_number, status FROM sales_orders WHERE id = ? FOR UPDATE',
                [$id]
            )->getRowArray();

            if (! $so) {
                $db->transRollback();
                return redirect()->to('/sales/orders')->with('error', 'Sales Order tidak ditemukan.');
            }

            if (!in_array($so['status'], ['Open', 'Draft'])) {
                $db->transRollback();
                return redirect()->to('/sales/orders')->with(
                    'error',
                    "SO {$so['so_number']} berstatus {$so['status']} dan tidak dapat dibatalkan. Hanya SO berstatus Open atau Draft yang bisa dibatalkan."
                );
            }

            $hasDelivery = $db->table('deliveries')
                ->where('sales_order_id', $id)
                ->countAllResults() > 0;

            if ($hasDelivery) {
                $db->transRollback();
                return redirect()->to('/sales/orders')->with(
                    'error',
                    "SO {$so['so_number']} sudah memiliki Delivery dan tidak dapat dibatalkan."
                );
            }

            $this->sos->update($id, [
                'status'        => 'Cancelled',
                'cancel_reason' => $reason,
                'cancelled_at'  => date('c'),
                'cancelled_by'  => session('user_id'),
            ]);

            // Kembalikan stok yang dipotong saat SO dibuat
            StockReservation::release($id, 'Pembatalan ' . $so['so_number']);

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal membatalkan SO {id}: {msg}', ['id' => $id, 'msg' => $e->getMessage()]);

            return redirect()->to('/sales/orders')
                ->with('error', 'Terjadi kesalahan saat membatalkan SO. Silakan coba lagi.');
        }

        ActivityLogger::log('CANCEL', 'sales_orders', $id, ['status' => $so['status']], [
            'status' => 'Cancelled', 'alasan' => $reason, 'keterangan' => "Membatalkan SO {$so['so_number']}",
        ]);

        return redirect()->to('/sales/orders')
            ->with('success', "SO {$so['so_number']} berhasil dibatalkan.");
    }

    // ------------------------------------------------------------------
    // Helper stok: satu pilihan = produk + varian
    // ------------------------------------------------------------------

    private static function stockKey(int $productId, string $variant): string
    {
        return $productId . '|' . rawurlencode($variant);
    }

    /** Stok total per produk dan varian. Rincian per gudang hanya info. */
    private function stockOptions(): array
    {
        $rows = db_connect()->query("
            WITH per_wh AS (
                SELECT product_id, COALESCE(variant, '') AS variant, warehouse_id,
                       SUM(quantity_change) AS qty
                FROM stock_movements
                GROUP BY 1, 2, 3
            )
            SELECT s.product_id, s.variant, p.code, p.name, u.name AS unit, p.selling_price,
                   SUM(s.qty) AS stock,
                   STRING_AGG(w.name || ': ' || s.qty, ', ' ORDER BY w.name) AS warehouse_name
            FROM per_wh s
            JOIN products p ON p.id = s.product_id
            LEFT JOIN units u ON u.id = p.unit_id
            LEFT JOIN warehouses w ON w.id = s.warehouse_id
            WHERE p.is_active = TRUE
            GROUP BY s.product_id, s.variant, p.code, p.name, u.name, p.selling_price
            ORDER BY p.code, s.variant
        ")->getResultArray();

        foreach ($rows as &$r) {
            $r['stock']        = max(0, (int) $r['stock']);
            $r['warehouse_id'] = 0;
            $r['key']          = self::stockKey((int) $r['product_id'], (string) $r['variant']);
        }
        unset($r);

        return $rows;
    }

    private function renderForm(?array $so)
    {
        $customers = (new CustomerModel())
            ->select('id, name')
            ->where('is_active', true)
            ->orderBy('name')
            ->findAll();

        return view('sales/orders/form', [
            'title'     => $so ? 'Ubah ' . $so['so_number'] : 'Buat Sales Order',
            'so'        => $so,
            'options'   => $this->stockOptions(),
            'customers' => $customers,
            'rows'      => $this->formRows($so),
        ]);
    }

    private function formRows(?array $so): array
    {
        $empty = [['stock_key' => '', 'quantity' => 1, 'unit_price' => '']];

        $keys = $this->request->getOldInput('stock_key');
        if (is_array($keys)) {
            $qtys   = (array) $this->request->getOldInput('quantity');
            $prices = (array) $this->request->getOldInput('unit_price');
            $rows   = [];
            foreach ($keys as $i => $key) {
                $rows[] = [
                    'stock_key'  => $key,
                    'quantity'   => $qtys[$i] ?? 1,
                    'unit_price' => $prices[$i] ?? '',
                ];
            }
            return $rows ?: $empty;
        }

        if ($so && ! empty($so['items'])) {
            return array_map(static fn ($it) => [
                'stock_key'  => self::stockKey((int) $it['product_id'], (string) ($it['variant'] ?? '')),
                'quantity'   => $it['quantity'],
                'unit_price' => $it['unit_price'],
            ], $so['items']);
        }

        return $empty;
    }

    private function validateInput(): array
    {
        $rules = [
            'customer_id' => [
                'label'  => 'Customer',
                'rules'  => 'required|is_natural_no_zero',
                'errors' => ['required' => 'Customer wajib dipilih.'],
            ],
            'order_date' => [
                'label'  => 'Tanggal SO',
                'rules'  => 'required|valid_date[Y-m-d]',
                'errors' => ['required' => 'Tanggal SO wajib diisi.'],
            ],
        ];

        if (! $this->validate($rules)) {
            return ['errors' => array_values($this->validator->getErrors())];
        }

        $errors = [];
        $keys   = (array) $this->request->getPost('stock_key');
        $qtys   = (array) $this->request->getPost('quantity');
        $prices = (array) $this->request->getPost('unit_price');

        $optMap = [];
        foreach ($this->stockOptions() as $o) {
            $optMap[$o['key']] = $o;
        }

        $items = [];
        $no    = 0;

        foreach ($keys as $i => $rawKey) {
            $key   = trim((string) $rawKey);
            $qty   = trim((string) ($qtys[$i] ?? ''));
            $price = trim((string) ($prices[$i] ?? ''));

            if ($key === '' && $price === '') continue;
            $no++;

            if ($key === '') { $errors[] = "Item {$no}: produk belum dipilih."; continue; }
            if (! ctype_digit($qty) || (int) $qty < 1) { $errors[] = "Item {$no}: kuantitas minimal 1."; continue; }
            if (! is_numeric($price) || (float) $price < 0) { $errors[] = "Item {$no}: harga tidak valid."; continue; }

            if (! isset($optMap[$key])) {
                $errors[] = "Item {$no}: pilihan produk tidak valid.";
                continue;
            }

            if (isset($items[$key])) {
                $errors[] = "Item {$no}: produk dan varian yang sama sudah dipilih. Gabungkan kuantitasnya.";
                continue;
            }

            $opt = $optMap[$key];

            // ==========================================
            // CEK KETERSEDIAAN STOK DI SINI
            // ==========================================
            $stokTersedia = \App\Libraries\StockReservation::stock($opt['product_id'], $opt['variant']);
            $isStockEnough = ($stokTersedia >= (int) $qty);

            $items[$key] = [
                'product_id'      => (int) $opt['product_id'],
                'warehouse_id'    => null,
                'variant'         => (string) $opt['variant'],
                'quantity'        => (int) $qty,
                'unit_price'      => round((float) $price, 2),
                'is_stock_enough' => $isStockEnough, // <--- Simpan status stok
            ];
        }

        if (! $items && ! $errors) $errors[] = 'Minimal satu item produk harus diisi.';
        if ($errors) return ['errors' => $errors];

        return [
            'header' => [
                'customer_id' => (int) $this->request->getPost('customer_id'),
                'order_date'  => $this->request->getPost('order_date'),
                'notes'       => trim((string) $this->request->getPost('notes')) ?: null,
            ],
            'items' => array_values($items),
        ];
    }
    
    public function edit(int $id)
    {
        $so = db_connect()->table('sales_orders')->where('id', $id)->get()->getRowArray();

        if (! $so || !in_array($so['status'], ['Open', 'Draft'])) {
            return redirect()->to('/sales/orders/' . $id)->with('error', 'Hanya SO Open atau Draft yang bisa diedit.');
        }

        // Ambil item SO saat ini untuk ditampilkan di form
        $so['items'] = db_connect()->table('sales_order_items')->where('sales_order_id', $id)->get()->getResultArray();

        return $this->renderForm($so);
    }

    public function update(int $id)
    {
        $back   = '/sales/orders/' . $id . '/edit';
        $result = $this->validateInput();
        if (isset($result['errors'])) {
            return redirect()->to($back)->withInput()->with('errors', $result['errors']);
        }

        // 1. Cek ketersediaan stok untuk menentukan status
        $semuaStokCukup = true;
        foreach ($result['items'] as $item) {
            if (!$item['is_stock_enough']) {
                $semuaStokCukup = false;
                break;
            }
        }
        $statusSO = $semuaStokCukup ? 'Open' : 'Draft';

        // 2. Proteksi Harga
        if (!$this->verifyPriceAuthorization($result['items'])) {
            return redirect()->to($back)->withInput()
                ->with('error', 'Anda mengubah harga tanpa otorisasi Manajer yang valid. Silakan simpan ulang.');
        }

        $db = db_connect();
        $db->transException(true);
        $db->transBegin();

        try {
            $so = $db->query('SELECT so_number, status, customer_id, order_date, notes FROM sales_orders WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if (! $so || !in_array($so['status'], ['Open', 'Draft'])) {
                throw new \RuntimeException('Hanya SO Open atau Draft yang bisa diedit.');
            }

            $old = $db->table('sales_order_items')->where('sales_order_id', $id)->get()->getResultArray();

            $ids = array_unique(array_merge(array_column($old, 'product_id'), array_column($result['items'], 'product_id')));
            $ids = array_map('intval', $ids);
            sort($ids);
            $db->query('SELECT id FROM products WHERE id IN (' . implode(',', $ids) . ') ORDER BY id FOR UPDATE');

            // 1. Lepas stok yang masih dipesan SO ini
            $db->query("
                INSERT INTO stock_movements
                    (product_id, variant, warehouse_id, movement_type, quantity_change,
                     reference_type, reference_id, reason, created_by)
                SELECT product_id, variant, warehouse_id, 'IN', -SUM(quantity_change),
                       'sales_order', ?, ?, ?
                FROM stock_movements
                WHERE reference_type = 'sales_order' AND reference_id = ?
                GROUP BY product_id, variant, warehouse_id
                HAVING SUM(quantity_change) < 0
            ", [$id, 'Edit ' . $so['so_number'], session('user_id'), $id]);

            // 2. Perbarui header (termasuk status baru)
            $this->sos->update($id, $result['header'] + ['status' => $statusSO]);

            // 3. Cocokkan item lama dengan item baru
            $sisa = [];
            foreach ($old as $o) {
                $sisa[$o['product_id'] . '|' . $o['variant']][] = $o;
            }

            $baru = [];
            foreach ($result['items'] as $it) {
                $key = $it['product_id'] . '|' . $it['variant'];

                if (empty($sisa[$key])) {
                    $baru[] = $it;
                    continue;
                }

                $lama = array_shift($sisa[$key]);
                $data = ['quantity' => $it['quantity']];
                foreach (['unit_price', 'warehouse_id'] as $col) {
                    if (isset($it[$col]) && array_key_exists($col, $lama)) {
                        $data[$col] = $it[$col];
                    }
                }
                $db->table('sales_order_items')->where('id', $lama['id'])->update($data);
            }

            // 4. Hapus item yang dibuang
            foreach ($sisa as $list) {
                foreach ($list as $o) {
                    if ($db->table('delivery_items')->where('sales_order_item_id', $o['id'])->countAllResults()) {
                        throw new \RuntimeException('Barang yang pernah masuk DO tidak bisa dihapus atau diganti. Qty-nya masih bisa diubah.');
                    }
                    $db->table('sales_order_items')->where('id', $o['id'])->delete();
                }
            }

            if ($baru) {
                $this->insertItems($id, $baru);
            }

            // 5. Pesan ulang stok sesuai item terbaru
            foreach ($result['items'] as $it) {
                StockReservation::reserve(
                    $id,
                    $it['product_id'],
                    $it['variant'],
                    $it['quantity'],
                    'Pemesanan ' . $so['so_number']
                );
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal mengubah SO: {msg}', ['msg' => $e->getMessage()]);

            return redirect()->to($back)->withInput()->with('error', 'SO gagal diubah: ' . $e->getMessage());
        }

        ActivityLogger::log('UPDATE', 'sales_orders', $id, $so + ['items' => $old], $result['header'] + [
            'status' => $statusSO, 'items' => $result['items'], 'keterangan' => "Mengubah SO {$so['so_number']}",
        ]);

        return redirect()->to('/sales/orders/' . $id)->with('success', "SO {$so['so_number']} berhasil diubah dengan status {$statusSO}.");
    }

    private function verifyPriceAuthorization(array $items): bool
    {
        $priceChanged = false;
        $productModel = new \App\Models\ProductModel();

        foreach ($items as $item) {
            $product = $productModel->find($item['product_id']);
            if ($product && abs((float)$item['unit_price'] - (float)$product['selling_price']) > 0.01) {
                $priceChanged = true;
                break;
            }
        }

        if (!$priceChanged) return true; 

        $authToken = session()->get('manager_auth_token');
        $authTime  = session()->get('manager_auth_time');

        if (!$authToken || (time() - $authTime > 300)) {
            return false;
        }

        session()->remove('manager_auth_token');
        session()->remove('manager_auth_time');

        return true;
    }

    private function insertItems(int $soId, array $items): void
    {
        $now = date('c');

        db_connect()->table('sales_order_items')->insertBatch(array_map(static fn ($it) => [
            'sales_order_id' => $soId,
            'product_id'     => $it['product_id'],
            'warehouse_id'   => $it['warehouse_id'],
            'variant'        => $it['variant'],
            'quantity'       => $it['quantity'],
            'unit_price'     => $it['unit_price'],
            'created_at'     => $now,
            'updated_at'     => $now,
        ], $items));
    }
}
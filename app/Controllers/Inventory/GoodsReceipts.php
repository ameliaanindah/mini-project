<?php

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Libraries\ActivityLogger;
use App\Models\PurchaseOrderModel;
use App\Models\PurchaseOrderItemModel;
use App\Models\WarehouseModel;
use App\Models\GoodsReceiptModel;
use App\Models\GoodsReceiptItemModel;
use App\Libraries\StockLedger;
use App\Libraries\DocumentNumber;

class GoodsReceipts extends BaseController
{
    protected $helpers = ['form', 'erp'];

    public function index()
    {
        $poModel = new PurchaseOrderModel();

        // Tampilkan PO dengan status Approved atau Partially Received
        $rows = $poModel->select('purchase_orders.*, suppliers.name as supplier_name')
                        ->join('suppliers', 'suppliers.id = purchase_orders.supplier_id', 'left')
                        ->whereIn('purchase_orders.status', ['Approved', 'Partially Received'])
                        ->orderBy('purchase_orders.order_date', 'DESC')
                        ->findAll();

        return view('inventory/gr/index', [
            'title' => 'Penerimaan Barang (Goods Receipt)',
            'rows'  => $rows
        ]);
    }

    public function create($poId)
    {
        $poModel   = new PurchaseOrderModel();
        $itemModel = new PurchaseOrderItemModel();

        $po = $poModel->find($poId);
        if (!$po || !in_array($po['status'], ['Approved', 'Partially Received'])) {
            return redirect()->to('inventory/gr')->with('error', 'PO tidak valid untuk penerimaan.');
        }

        // received_total dihitung langsung dari goods_receipt_items,
        // jadi tidak bergantung pada kolom received_quantity
        $items = $itemModel
            ->select('purchase_order_items.*,
                      products.name as product_name,
                      products.code as product_code,
                      units.name AS unit,
                      COALESCE((SELECT SUM(gri.quantity_received)
                                FROM goods_receipt_items gri
                                WHERE gri.purchase_order_item_id = purchase_order_items.id), 0) AS received_total', false)
            ->join('products', 'products.id = purchase_order_items.product_id', 'left')
            ->join('units', 'units.id = products.unit_id', 'left')
            ->where('purchase_order_items.purchase_order_id', $poId)
            ->orderBy('purchase_order_items.id', 'ASC')
            ->findAll();

        $warehouses = (new WarehouseModel())->where('is_active', true)->findAll();

        return view('inventory/gr/create', [
            'title'      => 'Terima Barang: ' . $po['po_number'],
            'po'         => $po,
            'items'      => $items,
            'warehouses' => $warehouses
        ]);
    }

    public function store()
    {
        $db = db_connect();

        $poId        = $this->request->getPost('purchase_order_id');
        $warehouseId = $this->request->getPost('warehouse_id');
        $itemIds     = $this->request->getPost('item_id');
        $qtyReceived = $this->request->getPost('quantity_received');

        // 1. Validasi input dasar
        if (empty($poId) || empty($warehouseId)) {
            return redirect()->back()->withInput()
                ->with('error', 'PO atau gudang belum dipilih.');
        }

        if (!is_array($itemIds) || !is_array($qtyReceived) ||
            count($itemIds) !== count($qtyReceived)) {
            return redirect()->back()->withInput()
                ->with('error', 'Data item penerimaan tidak valid.');
        }

        if (count($itemIds) !== count(array_unique($itemIds))) {
            return redirect()->back()->withInput()
                ->with('error', 'Terdapat item PO yang terkirim dua kali.');
        }

        // 2. Ambil data PO
        $poQuery = $db->table('purchase_orders')->where('id', $poId)->get();

        if ($poQuery === false) {
            log_message('error', 'PO Query Error: ' . json_encode($db->error()));
            return redirect()->back()->withInput()
                ->with('error', 'Gagal mengambil data PO. Periksa database.');
        }

        $po = $poQuery->getRowArray();

        if (!$po || !in_array($po['status'], ['Approved', 'Partially Received'])) {
            return redirect()->to('inventory/gr')
                ->with('error', 'PO tidak valid untuk penerimaan.');
        }

        // 3. Validasi gudang
        $warehouseQuery = $db->table('warehouses')
            ->where('id', $warehouseId)
            ->where('is_active', true)
            ->get();

        if ($warehouseQuery === false || !$warehouseQuery->getRowArray()) {
            return redirect()->back()->withInput()
                ->with('error', 'Gudang tidak ditemukan atau tidak aktif.');
        }

        // 4. Validasi awal tiap item (cek final tetap dilakukan lagi di dalam transaksi)
        $itemsToReceive = [];
        $totalReceived  = 0;

        foreach ($itemIds as $index => $poItemId) {

            $raw = trim((string) ($qtyReceived[$index] ?? ''));
            if ($raw === '') {
                $raw = '0';
            }

            $qty = filter_var($raw, FILTER_VALIDATE_INT);

            if ($qty === false || $qty < 0) {
                return redirect()->back()->withInput()
                    ->with('error', 'Jumlah penerimaan harus berupa bilangan bulat tidak negatif.');
            }

            // Baris yang tidak diterima sekarang tidak perlu dicek
            if ($qty === 0) {
                continue;
            }

            $poItem = $db->table('purchase_order_items')
                ->where('id', $poItemId)
                ->where('purchase_order_id', $poId)
                ->get()
                ->getRowArray();

            if (!$poItem) {
                return redirect()->back()->withInput()
                    ->with('error', 'Item PO tidak ditemukan.');
            }

            // Sisa dihitung dari data GR yang sebenarnya
            $receivedRow = $db->query(
                'SELECT COALESCE(SUM(quantity_received), 0) AS total
                 FROM goods_receipt_items
                 WHERE purchase_order_item_id = ?',
                [$poItemId]
            )->getRowArray();

            $remaining = (int) $poItem['quantity'] - (int) $receivedRow['total'];

            if ($qty > $remaining) {
                return redirect()->back()->withInput()
                    ->with('error', 'Jumlah penerimaan melebihi sisa pesanan. Sisa barang: ' . max(0, $remaining));
            }

            $itemsToReceive[] = [
                'po_item_id' => $poItemId,
                'product_id' => $poItem['product_id'],
                'variant'    => trim((string) ($poItem['notes'] ?? '')),
                'quantity'   => $qty,
            ];
            $totalReceived += $qty;
        }

        if ($totalReceived <= 0) {
            return redirect()->back()->withInput()
                ->with('error', 'Minimal harus ada barang yang diterima.');
        }

        // 5. Mulai transaksi database
        $db->transBegin();

        try {

            $grModel     = new GoodsReceiptModel();
            $grItemModel = new GoodsReceiptItemModel();
            $poModel     = new PurchaseOrderModel();

            // 6. Buat header Goods Receipt
            $grNumber = DocumentNumber::next('goods_receipts', 'gr_number', 'GR');

            $grId = $grModel->insert([
                'gr_number'         => $grNumber,
                'purchase_order_id' => $poId,
                'warehouse_id'      => $warehouseId,
                'receipt_date'      => date('Y-m-d'),
                'received_by'       => session('user_id'),
                'notes'             => $this->request->getPost('notes'),
            ], true);

            if (!$grId) {
                throw new \RuntimeException('Gagal membuat header Goods Receipt.');
            }

            // 7. Simpan detail GR, stock movement, dan update jumlah diterima
            foreach ($itemsToReceive as $item) {

                $qty = $item['quantity'];

                // Kunci baris PO item, lalu cek ulang sisa di dalam transaksi
                // supaya klik ganda atau dua user sekaligus tidak lolos
                $locked = $db->query(
                    'SELECT quantity FROM purchase_order_items WHERE id = ? FOR UPDATE',
                    [$item['po_item_id']]
                )->getRowArray();

                $sumRow = $db->query(
                    'SELECT COALESCE(SUM(quantity_received), 0) AS total
                     FROM goods_receipt_items
                     WHERE purchase_order_item_id = ?',
                    [$item['po_item_id']]
                )->getRowArray();

                $remaining = (int) $locked['quantity'] - (int) $sumRow['total'];

                if ($qty > $remaining) {
                    throw new \RuntimeException(
                        'Jumlah penerimaan melebihi sisa pesanan. Sisa barang: ' . $remaining
                    );
                }

                // Detail GR
                $grItemId = $grItemModel->insert([
                    'goods_receipt_id'       => $grId,
                    'purchase_order_item_id' => $item['po_item_id'],
                    'quantity_received'      => $qty,
                ]);

                if (!$grItemId) {
                    throw new \RuntimeException('Gagal menyimpan detail Goods Receipt.');
                }

                // Pergerakan stok (ledger append only, satu baris per item GR).
                // Lewat StockLedger supaya varian tidak bisa terbuang diam-diam.
                StockLedger::record([
                    'product_id'            => $item['product_id'],
                    'variant'               => $item['variant'],
                    'movement_type'         => 'IN',
                    'reference_type'        => 'GOODS_RECEIPT',
                    'reference_id'          => $grId,
                    'goods_receipt_item_id' => $grItemId,
                    'quantity_change'       => $qty,
                    'warehouse_id'          => $warehouseId,
                    'created_by'            => session('user_id'),
                    'reason'                => 'Penerimaan PO ' . $po['po_number'],
                ]);

                // received_quantity = total dari semua GR item (bukan ditambah manual)
                $newReceived = (int) $sumRow['total'] + $qty;

                $updated = $db->table('purchase_order_items')
                    ->where('id', $item['po_item_id'])
                    ->update(['received_quantity' => $newReceived]);

                if (!$updated) {
                    throw new \RuntimeException('Gagal memperbarui jumlah penerimaan PO.');
                }
            }

            // 8. Hitung ulang status PO dari data GR yang sebenarnya
            $rows = $db->query(
                'SELECT poi.id, poi.quantity,
                        COALESCE(SUM(gri.quantity_received), 0) AS total_received
                 FROM purchase_order_items poi
                 LEFT JOIN goods_receipt_items gri ON gri.purchase_order_item_id = poi.id
                 WHERE poi.purchase_order_id = ?
                 GROUP BY poi.id, poi.quantity',
                [$poId]
            )->getResultArray();

            $isAllReceived = !empty($rows);

            foreach ($rows as $r) {
                if ((int) $r['total_received'] < (int) $r['quantity']) {
                    $isAllReceived = false;
                    break;
                }
            }

            $newStatus = $isAllReceived ? 'Received' : 'Partially Received';

            if (!$poModel->update($poId, ['status' => $newStatus])) {
                throw new \RuntimeException('Gagal memperbarui status PO.');
            }

            // 9. Selesaikan transaksi
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal: ' . json_encode($db->error()));
            }

            $db->transCommit();

            $msg = $isAllReceived
                ? "Semua barang PO {$po['po_number']} berhasil diterima. Status: Received."
                : "Penerimaan barang berhasil disimpan. Masih terdapat barang yang belum diterima. Status: Partially Received.";

            ActivityLogger::log('TERIMA_BARANG', 'goods_receipts', $grId, ['status_po' => $po['status']], [
                'gr_number' => $grNumber, 'po_number' => $po['po_number'], 'warehouse_id' => $warehouseId,
                'items' => $itemsToReceive, 'status_po' => $newStatus,
                'keterangan' => "Menerima barang {$grNumber} untuk PO {$po['po_number']}",
            ]);

            return redirect()->to('inventory/gr')->with('success', $msg);

        } catch (\Throwable $e) {

            $db->transRollback();

            log_message('error', 'Goods Receipt Error: ' . $e->getMessage());

            return redirect()->back()->withInput()
                ->with('error', 'Gagal menyimpan GR: ' . $e->getMessage());
        }
    }

    public function history()
    {
        $db      = db_connect();
        $grModel = new GoodsReceiptModel();

        $rows = $grModel->select('goods_receipts.*, purchase_orders.po_number, suppliers.name as supplier_name, warehouses.name as warehouse_name, users.full_name as receiver_name')
                        ->join('purchase_orders', 'purchase_orders.id = goods_receipts.purchase_order_id', 'left')
                        ->join('suppliers', 'suppliers.id = purchase_orders.supplier_id', 'left')
                        ->join('warehouses', 'warehouses.id = goods_receipts.warehouse_id', 'left')
                        ->join('users', 'users.id = goods_receipts.received_by', 'left')
                        ->orderBy('goods_receipts.created_at', 'DESC')
                        ->findAll();

        // Ambil semua item GR sekaligus (satu query, bukan per baris)
        $grIds = array_column($rows, 'id');
        $itemsByGr = [];

        if (! empty($grIds)) {
            $itemRows = $db->table('goods_receipt_items gri')
                ->select('gri.goods_receipt_id, gri.quantity_received, products.name AS product_name, poi.notes AS variant, units.name AS unit')
                ->join('purchase_order_items poi', 'poi.id = gri.purchase_order_item_id')
                ->join('products', 'products.id = poi.product_id', 'left')
                ->join('units', 'units.id = products.unit_id', 'left')
                ->whereIn('gri.goods_receipt_id', $grIds)
                ->orderBy('gri.id', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($itemRows as $it) {
                $name    = $it['product_name'] ?? '-';
                $variant = trim((string) ($it['variant'] ?? ''));
                if ($variant !== '') {
                    $name .= ' (' . $variant . ')';
                }

                $itemsByGr[$it['goods_receipt_id']][] = [
                    'name' => $name,
                    'qty'  => (int) $it['quantity_received'],
                    'unit' => $it['unit'] ?? '',
                ];
            }
        }

        // Tempel item ke setiap GR, supaya view bisa membacanya sebagai $r['items']
        foreach ($rows as &$r) {
            $r['items'] = $itemsByGr[$r['id']] ?? [];
        }
        unset($r);

        return view('inventory/gr/history', [
            'title' => 'Riwayat Penerimaan Barang',
            'rows'  => $rows,
        ]);
    }
}
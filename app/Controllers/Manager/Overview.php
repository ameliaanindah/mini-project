<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;

class Overview extends BaseController
{
    protected $helpers = ['erp'];

    public function index()
    {
        $db    = db_connect();
        $today = new \DateTime('now', new \DateTimeZone('Asia/Jakarta'));
        $from  = $this->tanggal('from') ?? $today->format('Y-m-01');
        $to    = $this->tanggal('to') ?? $today->format('Y-m-d');
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $productId   = (int) $this->request->getGet('product_id');
        $warehouseId = (int) $this->request->getGet('warehouse_id');

        // PENJUALAN
        $where = 'so.order_date BETWEEN ? AND ?';
        $bind  = [$from, $to];
        if ($productId) {
            $where .= ' AND soi.product_id = ?';
            $bind[] = $productId;
        }
        if ($warehouseId) {
            $where .= " AND EXISTS (SELECT 1 FROM deliveries d
                        JOIN stock_movements sm ON sm.reference_type = 'DELIVERY' AND sm.reference_id = d.id
                        WHERE d.sales_order_id = so.id AND sm.product_id = soi.product_id AND sm.warehouse_id = ?)";
            $bind[] = $warehouseId;
        }
        $sales = $db->query("
            SELECT so.so_number, so.order_date, so.status, c.name AS customer,
                   p.name AS product, soi.variant, soi.quantity AS qty,
                   soi.quantity * soi.unit_price AS total
            FROM sales_order_items soi
            JOIN sales_orders so ON so.id = soi.sales_order_id
            JOIN products p ON p.id = soi.product_id
            LEFT JOIN customers c ON c.id = so.customer_id
            WHERE $where
            ORDER BY so.order_date DESC, so.id DESC
        ", $bind)->getResultArray();

        // PEMBELIAN
        $totalSql = 'NULL';
        foreach (['unit_price', 'price', 'unit_cost'] as $col) {
            if ($db->fieldExists($col, 'purchase_order_items')) {
                $totalSql = "poi.quantity * poi.$col";
                break;
            }
        }
        $where = 'po.order_date BETWEEN ? AND ?';
        $bind  = [$from, $to];
        if ($productId) {
            $where .= ' AND poi.product_id = ?';
            $bind[] = $productId;
        }
        if ($warehouseId) {
            $where .= " AND EXISTS (SELECT 1 FROM stock_movements sm
                        WHERE sm.reference_type = 'GOODS_RECEIPT'
                          AND sm.reason = 'Penerimaan PO ' || po.po_number
                          AND sm.product_id = poi.product_id AND sm.warehouse_id = ?)";
            $bind[] = $warehouseId;
        }
        $purchases = $db->query("
            SELECT po.po_number, po.order_date, po.status, s.name AS supplier,
                   p.name AS product, poi.notes AS variant, poi.quantity AS qty,
                   COALESCE(poi.received_quantity, 0) AS received, $totalSql AS total
            FROM purchase_order_items poi
            JOIN purchase_orders po ON po.id = poi.purchase_order_id
            JOIN products p ON p.id = poi.product_id
            LEFT JOIN suppliers s ON s.id = po.supplier_id
            WHERE $where
            ORDER BY po.order_date DESC, po.id DESC
        ", $bind)->getResultArray();

        // STOK (posisi s/d tanggal akhir) dan MUTASI (dalam periode)
        $filter = '';
        $extra  = [];
        if ($productId) {
            $filter .= ' AND sm.product_id = ?';
            $extra[] = $productId;
        }
        if ($warehouseId) {
            $filter .= ' AND sm.warehouse_id = ?';
            $extra[] = $warehouseId;
        }
        $tglWib = "(sm.created_at AT TIME ZONE 'Asia/Jakarta')::date";

        $stocks = $db->query("
            SELECT COALESCE(w.name, '-') AS warehouse, p.name AS product, sm.variant,
                   SUM(sm.quantity_change) AS stok
            FROM stock_movements sm
            JOIN products p ON p.id = sm.product_id
            LEFT JOIN warehouses w ON w.id = sm.warehouse_id
            WHERE $tglWib <= ? $filter
            GROUP BY w.name, p.name, sm.variant
            ORDER BY stok, p.name
        ", array_merge([$to], $extra))->getResultArray();

        $moves = $db->query("
            SELECT sm.created_at AT TIME ZONE 'Asia/Jakarta' AS waktu,
                   COALESCE(w.name, '-') AS warehouse, p.name AS product, sm.variant,
                   sm.movement_type, sm.quantity_change, sm.reason
            FROM stock_movements sm
            JOIN products p ON p.id = sm.product_id
            LEFT JOIN warehouses w ON w.id = sm.warehouse_id
            WHERE $tglWib BETWEEN ? AND ? $filter
            ORDER BY sm.id DESC
            LIMIT 500
        ", array_merge([$from, $to], $extra))->getResultArray();

        // RINGKASAN
        $validSales = array_filter($sales, static fn ($r) => $r['status'] !== 'Cancelled');
        $validBuys  = array_filter($purchases, static fn ($r) => ! in_array($r['status'], ['Cancelled', 'Rejected'], true));

        $top = [];
        foreach ($validSales as $r) {
            $top[$r['product']] ??= ['product' => $r['product'], 'qty' => 0, 'total' => 0];
            $top[$r['product']]['qty']   += $r['qty'];
            $top[$r['product']]['total'] += $r['total'];
        }
        usort($top, static fn ($a, $b) => $b['qty'] <=> $a['qty']);

        $perGudang = [];
        foreach ($stocks as $r) {
            $perGudang[$r['warehouse']] = ($perGudang[$r['warehouse']] ?? 0) + $r['stok'];
        }

        return view('manager/overview', [
            'title'        => 'Dashboard Manager',
            'from'         => $from,
            'to'           => $to,
            'product_id'   => $productId,
            'warehouse_id' => $warehouseId,
            'products'     => $db->query('SELECT id, name FROM products ORDER BY name')->getResultArray(),
            'warehouses'   => $db->query('SELECT id, name FROM warehouses ORDER BY name')->getResultArray(),
            'sales'        => $sales,
            'purchases'    => $purchases,
            'stocks'       => $stocks,
            'moves'        => $moves,
            'top'          => array_slice($top, 0, 10),
            'perGudang'    => $perGudang,
            'cards'        => [
                ['Nilai Penjualan', rupiah(array_sum(array_column($validSales, 'total'))), 'primary'],
                ['Nilai Pembelian', $totalSql === 'NULL' ? '-' : rupiah(array_sum(array_column($validBuys, 'total'))), 'success'],
                ['Qty Terjual (SO)', array_sum(array_column($validSales, 'qty')), 'warning'],
                ['Total Stok', array_sum($perGudang), 'danger'],
            ],
        ]);
    }

    private function tanggal(string $key): ?string
    {
        $v = (string) $this->request->getGet($key);
        $d = \DateTime::createFromFormat('Y-m-d', $v);

        return ($d && $d->format('Y-m-d') === $v) ? $v : null;
    }
}
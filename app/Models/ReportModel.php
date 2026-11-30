<?php

namespace App\Models;

/**
 * Semua query laporan (read only). Total dihitung lewat SUM(quantity * unit_price),
 * saldo stok lewat SUM(quantity_change), sesuai keputusan desain.
 */
class ReportModel
{
    private $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    private function nextDay(string $date): string
    {
        return date('Y-m-d', strtotime($date . ' +1 day'));
    }

    public function purchases(string $from, string $to, ?int $supplierId, ?string $status): array
    {
        $b = $this->db->table('purchase_orders po')
            ->select('po.id, po.po_number, po.order_date, po.status, s.name AS supplier_name, '
                . 'COALESCE(SUM(poi.quantity * poi.unit_price), 0) AS total', false)
            ->join('suppliers s', 's.id = po.supplier_id', 'left')
            ->join('purchase_order_items poi', 'poi.purchase_order_id = po.id', 'left')
            ->where('po.order_date >=', $from)
            ->where('po.order_date <', $this->nextDay($to));

        if ($supplierId) {
            $b->where('po.supplier_id', $supplierId);
        }
        if ($status) {
            $b->where('po.status', $status);
        }

        return $b->groupBy('po.id, po.po_number, po.order_date, po.status, s.name')
            ->orderBy('po.order_date', 'DESC')
            ->orderBy('po.id', 'DESC')
            ->get()->getResultArray();
    }

    public function sales(string $from, string $to, ?int $customerId, ?string $status): array
    {
        $b = $this->db->table('sales_orders so')
            ->select('so.id, so.so_number, so.order_date, so.status, c.name AS customer_name, '
                . 'COALESCE(SUM(soi.quantity * soi.unit_price), 0) AS total', false)
            ->join('customers c', 'c.id = so.customer_id', 'left')
            ->join('sales_order_items soi', 'soi.sales_order_id = so.id', 'left')
            ->where('so.order_date >=', $from)
            ->where('so.order_date <', $this->nextDay($to));

        if ($customerId) {
            $b->where('so.customer_id', $customerId);
        }
        if ($status) {
            $b->where('so.status', $status);
        }

        return $b->groupBy('so.id, so.so_number, so.order_date, so.status, c.name')
            ->orderBy('so.order_date', 'DESC')
            ->orderBy('so.id', 'DESC')
            ->get()->getResultArray();
    }

    /** Produk terlaris berdasarkan kuantitas, SO Cancelled tidak dihitung. */
    public function topProducts(string $from, string $to, int $limit = 10): array
    {
        return $this->db->table('sales_order_items soi')
            ->select('p.code, p.name, u.name AS unit, SUM(soi.quantity) AS qty, '
                . 'SUM(soi.quantity * soi.unit_price) AS revenue', false)
            ->join('sales_orders so', 'so.id = soi.sales_order_id')
            ->join('products p', 'p.id = soi.product_id')
            ->join('units u', 'u.id = p.unit_id', 'left')
            ->where('so.status !=', 'Cancelled')
            ->where('so.order_date >=', $from)
            ->where('so.order_date <', $this->nextDay($to))
            ->groupBy('p.id, p.code, p.name, u.name')
            ->orderBy('qty', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    /**
     * Saldo stok per produk = SUM(quantity_change).
     * Tiap baris berisi: stock (total, atau total gudang terpilih),
     * by_wh [warehouse_id => qty], unassigned (mutasi tanpa gudang).
     */
    public function stockBalances(?int $warehouseId = null): array
    {
        $products = $this->db->table('products p')
            ->select('p.id, p.code, p.name, u.name AS unit, cat.name AS category_name')
            ->join('categories cat', 'cat.id = p.category_id', 'left')
            ->join('units u', 'u.id = p.unit_id', 'left')
            ->orderBy('p.code')
            ->get()->getResultArray();

        $sums = $this->db->table('stock_movements')
            ->select('product_id, warehouse_id, COALESCE(SUM(quantity_change), 0) AS qty', false)
            ->groupBy('product_id, warehouse_id')
            ->get()->getResultArray();

        $by = [];
        foreach ($sums as $s) {
            $wid = $s['warehouse_id'] === null ? 0 : (int) $s['warehouse_id'];
            $by[(int) $s['product_id']][$wid] = (int) $s['qty'];
        }

        foreach ($products as &$p) {
            $map          = $by[(int) $p['id']] ?? [];
            $p['unassigned'] = $map[0] ?? 0;
            $p['total']      = array_sum($map);
            unset($map[0]);
            $p['by_wh'] = $map;
            $p['stock'] = $warehouseId ? ($map[$warehouseId] ?? 0) : $p['total'];
        }
        unset($p);

        return $products;
    }

    public function movements(
        string $from,
        string $to,
        ?int $productId,
        ?string $type,
        ?int $warehouseId,
        int $limit = 300
    ): array {
        $b = $this->db->table('stock_movements sm')
            ->select('sm.*, p.code AS product_code, p.name AS product_name, '
                . 'u.name AS product_unit, w.name AS warehouse_name')
            ->join('products p', 'p.id = sm.product_id')
            ->join('units u', 'u.id = p.unit_id', 'left')
            ->join('warehouses w', 'w.id = sm.warehouse_id', 'left')
            ->where('sm.created_at >=', $from)
            ->where('sm.created_at <', $this->nextDay($to));

        if ($productId) {
            $b->where('sm.product_id', $productId);
        }
        if ($type) {
            $b->where('sm.movement_type', $type);
        }
        if ($warehouseId) {
            $b->where('sm.warehouse_id', $warehouseId);
        }

        return $b->orderBy('sm.created_at', 'DESC')
            ->orderBy('sm.id', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    public function suppliers(): array
    {
        return $this->db->table('suppliers')->select('id, name')->orderBy('name')->get()->getResultArray();
    }

    public function customers(): array
    {
        return $this->db->table('customers')->select('id, name')->orderBy('name')->get()->getResultArray();
    }

    public function products(): array
    {
        return $this->db->table('products')->select('id, code, name')->orderBy('code')->get()->getResultArray();
    }

    public function warehouses(): array
    {
        return $this->db->table('warehouses')->select('id, name')->orderBy('name')->get()->getResultArray();
    }
}
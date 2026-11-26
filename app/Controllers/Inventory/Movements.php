<?php

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;

class Movements extends BaseController
{
    public function index()
    {
        $db    = db_connect();
        $now   = new \DateTime('now', new \DateTimeZone('Asia/Jakarta'));
        $from  = (string) ($this->request->getGet('from') ?: $now->format('Y-m-01'));
        $to    = (string) ($this->request->getGet('to') ?: $now->format('Y-m-d'));
        foreach (['from', 'to'] as $v) {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $$v)) {
                $$v = $now->format('Y-m-d');
            }
        }
        $productId   = (int) $this->request->getGet('product_id');
        $warehouseId = (int) $this->request->getGet('warehouse_id');
        $arah        = (string) $this->request->getGet('arah');

        $where = 'm.waktu::date BETWEEN ? AND ?';
        $bind  = [$from, $to];
        if ($productId) {
            $where .= ' AND m.product_id = ?';
            $bind[] = $productId;
        }
        if ($warehouseId) {
            $where .= ' AND m.warehouse_id = ?';
            $bind[] = $warehouseId;
        }
        if ($arah === 'IN') {
            $where .= ' AND m.quantity_change > 0';
        } elseif ($arah === 'OUT') {
            $where .= ' AND m.quantity_change < 0';
        }

        // Saldo dihitung dari seluruh riwayat, baru kemudian difilter
        $rows = $db->query("
            SELECT m.*, p.name AS produk, w.name AS gudang, u_so.so_number,
                   d.delivery_number, d_so.so_number AS so_delivery
            FROM (
                SELECT id, product_id, variant, warehouse_id, quantity_change,
                       reference_type, reference_id, reason,
                       created_at AT TIME ZONE 'Asia/Jakarta' AS waktu,
                       SUM(quantity_change) OVER (
                           PARTITION BY product_id, variant, warehouse_id ORDER BY id
                       ) AS saldo
                FROM stock_movements
            ) m
            JOIN products p ON p.id = m.product_id
            LEFT JOIN warehouses w ON w.id = m.warehouse_id
            LEFT JOIN sales_orders u_so ON m.reference_type = 'sales_order' AND u_so.id = m.reference_id
            LEFT JOIN deliveries d ON m.reference_type = 'DELIVERY' AND d.id = m.reference_id
            LEFT JOIN sales_orders d_so ON d_so.id = d.sales_order_id
            WHERE $where
            ORDER BY m.id DESC
            LIMIT 500
        ", $bind)->getResultArray();

        return view('inventory/movements', [
            'title'        => 'Mutasi Stok',
            'rows'         => $rows,
            'from'         => $from,
            'to'           => $to,
            'product_id'   => $productId,
            'warehouse_id' => $warehouseId,
            'arah'         => $arah,
            'products'     => $db->query('SELECT id, name FROM products ORDER BY name')->getResultArray(),
            'warehouses'   => $db->query('SELECT id, name FROM warehouses ORDER BY name')->getResultArray(),
        ]);
    }
}
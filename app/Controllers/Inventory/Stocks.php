<?php

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Models\WarehouseModel;

class Stocks extends BaseController
{
    protected $helpers = ['erp'];

    public function index()
    {
        $db = db_connect();

        // Tangkap filter dari URL
        $warehouseId = $this->request->getGet('warehouse_id');

        // Nama produk ditambah varian (notes), supaya view lama tidak perlu diubah
        // min_stock & max_stock diambil dari produk untuk status Perlu PO / Berlebih
        $sql = "
            SELECT
                p.code AS product_code,
                p.name || CASE WHEN sm.variant <> '' THEN ' (' || sm.variant || ')' ELSE '' END AS product_name,
                p.unit_id,
                p.min_stock,
                p.max_stock,
                w.name AS warehouse_name,
                COALESCE(SUM(sm.quantity_change), 0) AS current_stock
            FROM
                stock_movements sm
            JOIN
                products p ON p.id = sm.product_id
            JOIN
                warehouses w ON w.id = sm.warehouse_id
        ";

        // Jika ada filter gudang, tambahkan WHERE
        $params = [];
        if (!empty($warehouseId)) {
            $sql .= " WHERE sm.warehouse_id = ? ";
            $params[] = $warehouseId;
        }

        $sql .= "
            GROUP BY
                p.id, p.code, p.name, p.unit_id, p.min_stock, p.max_stock,
                w.id, w.name, sm.variant
            ORDER BY
                p.name ASC, sm.variant ASC, w.name ASC
        ";

        $rows = $db->query($sql, $params)->getResultArray();

        $warehouses = (new WarehouseModel())->where('is_active', true)->orderBy('name')->findAll();

        return view('inventory/stocks/index', [
            'title'       => 'Stok Gudang Saat Ini',
            'rows'        => $rows,
            'warehouses'  => $warehouses,
            'warehouseId' => $warehouseId,
        ]);
    }
}
<?php

namespace App\Libraries;

class StockShortage
{
    public static function all(): array
    {
        $db = db_connect();

        // Kekurangan = qty SO Open - yang sudah dipotong - stok bebas
        $rows = $db->query("
            WITH ordered AS (
                SELECT soi.product_id, soi.variant, SUM(soi.quantity) AS qty
                FROM sales_order_items soi
                JOIN sales_orders so ON so.id = soi.sales_order_id
                WHERE so.status = 'Open'
                GROUP BY soi.product_id, soi.variant
            ), moves AS (
                SELECT sm.product_id, sm.variant,
                       SUM(sm.quantity_change) AS free,
                       COALESCE(-SUM(sm.quantity_change)
                           FILTER (WHERE sm.reference_type = 'sales_order' AND so.status = 'Open'), 0) AS taken
                FROM stock_movements sm
                LEFT JOIN sales_orders so
                       ON sm.reference_type = 'sales_order' AND so.id = sm.reference_id
                GROUP BY sm.product_id, sm.variant
            )
            SELECT o.product_id, o.variant, p.name AS product_name, 'semua gudang' AS warehouse_name,
                   o.qty - COALESCE(m.taken, 0) - GREATEST(COALESCE(m.free, 0), 0) AS shortage
            FROM ordered o
            JOIN products p ON p.id = o.product_id
            LEFT JOIN moves m ON m.product_id = o.product_id AND m.variant = o.variant
            WHERE o.qty - COALESCE(m.taken, 0) - GREATEST(COALESCE(m.free, 0), 0) > 0
        ")->getResultArray();

        foreach ($rows as &$r) {
            // Barang di PO yang sudah Approved tapi belum diterima
            $incoming = (int) $db->query("
                SELECT COALESCE(SUM(GREATEST(poi.quantity - COALESCE(poi.received_quantity, 0), 0)), 0) AS total
                FROM purchase_order_items poi
                JOIN purchase_orders po ON po.id = poi.purchase_order_id
                WHERE poi.product_id = ?
                  AND COALESCE(TRIM(poi.notes), '') = ?
                  AND po.status IN ('Approved', 'Partially Received')
            ", [(int) $r['product_id'], $r['variant']])->getRowArray()['total'];

            $r['shortage'] = (int) $r['shortage'];
            $r['incoming'] = min($r['shortage'], $incoming);
            $r['need_po']  = $r['shortage'] - $r['incoming'];
        }
        unset($r);

        return $rows;
    }
}
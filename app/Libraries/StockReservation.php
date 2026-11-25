<?php

namespace App\Libraries;

class StockReservation
{
    /** Stok total, atau stok satu gudang jika $warehouseId diisi. */
    public static function stock(int $productId, string $variant, ?int $warehouseId = null): int
    {
        $sql    = "SELECT COALESCE(SUM(quantity_change), 0) AS s FROM stock_movements
                   WHERE product_id = ? AND variant = ?";
        $params = [$productId, $variant];

        if ($warehouseId !== null) {
            $sql .= ' AND warehouse_id = ?';
            $params[] = $warehouseId;
        }

        return (int) db_connect()->query($sql, $params)->getRowArray()['s'];
    }

    /** Jumlah yang sedang dipotong untuk satu SO. */
    public static function reserved(int $soId, int $productId, string $variant): int
    {
        return (int) db_connect()->query("
            SELECT COALESCE(-SUM(quantity_change), 0) AS s FROM stock_movements
            WHERE reference_type = 'sales_order' AND reference_id = ?
              AND product_id = ? AND variant = ?
        ", [$soId, $productId, $variant])->getRowArray()['s'];
    }

    /** Potong stok untuk SO, mulai dari gudang dengan stok terbanyak. */
    public static function reserve(int $soId, int $productId, string $variant, int $qty, string $reason): void
    {
        // Batasi dengan stok total supaya tidak pernah minus
        $remaining = min($qty, max(0, self::stock($productId, $variant)));

        if ($remaining === 0) {
            return;
        }

        $warehouses = db_connect()->query("
            SELECT sm.warehouse_id, SUM(sm.quantity_change) AS stock
            FROM stock_movements sm
            JOIN warehouses w ON w.id = sm.warehouse_id
            WHERE sm.product_id = ? AND sm.variant = ? AND w.is_active = TRUE
            GROUP BY sm.warehouse_id
            HAVING SUM(sm.quantity_change) > 0
            ORDER BY SUM(sm.quantity_change) DESC, sm.warehouse_id
        ", [$productId, $variant])->getResultArray();

        foreach ($warehouses as $w) {
            $take = min($remaining, (int) $w['stock']);

            StockLedger::record([
                'product_id'      => $productId,
                'variant'         => $variant,
                'warehouse_id'    => (int) $w['warehouse_id'],
                'movement_type'   => 'OUT',
                'quantity_change' => -$take,
                'reference_type'  => 'sales_order',
                'reference_id'    => $soId,
                'reason'          => $reason,
                'created_by'      => session('user_id'),
                'created_at'      => date('c'),
            ]);

            $remaining -= $take;

            if ($remaining === 0) {
                break;
            }
        }
    }

    /** Kembalikan semua potongan milik satu SO ke gudang asalnya. */
    public static function release(int $soId, string $reason): void
    {
        $rows = db_connect()->query("
            SELECT product_id, variant, warehouse_id, SUM(quantity_change) AS qty
            FROM stock_movements
            WHERE reference_type = 'sales_order' AND reference_id = ?
            GROUP BY product_id, variant, warehouse_id
            HAVING SUM(quantity_change) < 0
        ", [$soId])->getResultArray();

        foreach ($rows as $r) {
            StockLedger::record([
                'product_id'      => (int) $r['product_id'],
                'variant'         => $r['variant'],
                'warehouse_id'    => (int) $r['warehouse_id'],
                'movement_type'   => 'IN',
                'quantity_change' => -1 * (int) $r['qty'],
                'reference_type'  => 'sales_order',
                'reference_id'    => $soId,
                'reason'          => $reason,
                'created_by'      => session('user_id'),
                'created_at'      => date('c'),
            ]);
        }
    }
}
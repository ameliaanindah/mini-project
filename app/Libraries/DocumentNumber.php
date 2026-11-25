<?php

namespace App\Libraries;

class DocumentNumber
{
    /**
     * Contoh: DocumentNumber::next('purchase_orders', 'po_number', 'PO') => PO-202611-0001
     * Panggil di dalam transaksi. Unique index tetap jadi pengaman kalau dua user simpan bersamaan.
     */
    public static function next(string $table, string $column, string $prefix): string
    {
        $db   = \Config\Database::connect();
        $head = $prefix . '-' . date('Ym') . '-';

        $row = $db->query(
            "SELECT COALESCE(MAX(CAST(RIGHT({$column}, 4) AS INTEGER)), 0) + 1 AS n
               FROM {$table} WHERE {$column} LIKE ?",
            [$head . '%']
        )->getRow();

        return $head . str_pad((string) $row->n, 4, '0', STR_PAD_LEFT);
    }
}
<?php

namespace App\Libraries;

/**
 * Satu-satunya pintu untuk menulis baris IN dan OUT ke stock_movements.
 *
 * Kenapa bukan lewat Model: Model CodeIgniter diam-diam membuang kolom yang tidak
 * ada di $allowedFields, sehingga varian bisa hilang tanpa error. Di sini kolom
 * ditulis apa adanya, lalu dibaca balik untuk memastikan varian dan gudang yang
 * tersimpan sama dengan yang dikirim. Kalau beda, transaksi dibatalkan.
 */
class StockLedger
{
    private const REQUIRED = [
        'product_id', 'movement_type', 'reference_type', 'reference_id',
        'quantity_change', 'warehouse_id', 'created_by',
    ];

    /**
     * @param array $row kolom stock_movements (variant boleh kosong, artinya tanpa varian)
     * @return int id baris yang tercatat
     * @throws \RuntimeException kalau gagal atau hasil tersimpan tidak sesuai
     */
    public static function record(array $row): int
    {
        foreach (self::REQUIRED as $field) {
            if (! isset($row[$field]) || $row[$field] === '') {
                throw new \RuntimeException("Pencatatan stok gagal: kolom {$field} wajib diisi.");
            }
        }

        $row['variant'] = trim((string) ($row['variant'] ?? ''));
                // Kolom ini tidak ada di tabel stock_movements
        unset($row['delivery_item_id']);
        $row['created_at'] ??= date('c');
        $row['created_at'] ??= date('c');
        $db = db_connect();
        $ok = $db->table('stock_movements')->insert($row);
        $id = (int) $db->insertID();

        if (! $ok || $id <= 0) {
            throw new \RuntimeException(
                'Gagal mencatat pergerakan stok: ' . json_encode($db->error())
            );
        }

        // Baca balik: varian dan gudang yang tersimpan harus sama dengan yang dikirim
        $saved = $db->table('stock_movements')
            ->select('variant, warehouse_id')
            ->where('id', $id)
            ->get()->getRowArray();

        if (! $saved
            || (string) $saved['variant'] !== $row['variant']
            || (int) $saved['warehouse_id'] !== (int) $row['warehouse_id']) {
            throw new \RuntimeException(
                'Pencatatan stok tidak konsisten (varian atau gudang berbeda dari yang dikirim). '
                . 'Transaksi dibatalkan.'
            );
        }

        return $id;
    }
}
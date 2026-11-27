<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AlterProductsAddUnitId extends Migration
{
    public function up()
    {
        // 1) Tambah kolom unit_id (bigint, nullable dulu)
        $this->forge->addColumn('products', [
            'unit_id' => [
                'type'       => 'BIGINT',
                'null'       => true,
                'after'      => 'category_id',
            ],
        ]);

        // 2) Migrasi data lama: products.unit (string) -> unit_id
        $this->db->query("
            UPDATE products p
            SET unit_id = u.id
            FROM units u
            WHERE LOWER(u.name) = LOWER(p.unit)
        ");

        // 3) Cek sisa yang belum ke-map (optional, untuk logging)
        $unmapped = $this->db->query("
            SELECT COUNT(*) AS c FROM products
            WHERE unit IS NOT NULL AND unit_id IS NULL
        ")->getRow();

        if ($unmapped && (int) $unmapped->c > 0) {
            log_message('warning', "Ada {$unmapped->c} produk dengan unit tidak match tabel units");
        }

        // 4) Baru drop kolom lama (kalau yakin semua ke-map)
        //    comment dulu kalau mau cek manual
        // $this->forge->dropColumn('products', 'unit');
    }

    public function down()
    {
        $this->forge->dropColumn('products', 'unit_id');
    }
}
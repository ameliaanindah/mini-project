<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCodePrefixAndMasterCodes extends Migration
{
    public function up()
    {
        // 1. Tambah kolom code_prefix di tabel categories
        $this->forge->addColumn('categories', [
            'code_prefix' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true, 'after' => 'name'],
        ]);

        // 2. Tambah kolom code di tabel customers & suppliers
        $this->forge->addColumn('customers', [
            'code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'id'],
        ]);
        $this->forge->addColumn('suppliers', [
            'code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'id'],
        ]);

        // 3. Buat deskripsi kategori Unique (Lower Case)
        $this->db->query('CREATE UNIQUE INDEX categories_desc_lower_uq ON categories (lower(description))');
    }

    public function down()
    {
        $this->forge->dropColumn('categories', 'code_prefix');
        $this->forge->dropColumn('customers', 'code');
        $this->forge->dropColumn('suppliers', 'code');
        $this->db->query('DROP INDEX IF EXISTS categories_desc_lower_uq');
    }
}
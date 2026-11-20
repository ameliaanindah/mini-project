<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class Categories extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_active'   => ['type' => 'BOOLEAN', 'null' => false, 'default' => new RawSql('true')],
            'created_at'  => ['type' => 'TIMESTAMPTZ', 'null' => false, 'default' => new RawSql('now()')],
            'updated_at'  => ['type' => 'TIMESTAMPTZ', 'null' => false, 'default' => new RawSql('now()')],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('categories');

        // UNIQUE pada lower(name), sesuai note di DBML
        $this->db->query('CREATE UNIQUE INDEX categories_name_lower_uq ON categories (lower(name))');
    }

    public function down()
    {
        $this->forge->dropTable('categories', true);
    }
}
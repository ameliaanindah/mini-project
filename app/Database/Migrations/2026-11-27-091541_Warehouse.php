<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateWarehouses extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'location'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_active'  => ['type' => 'BOOLEAN', 'null' => true, 'default' => new RawSql('true')],
            'created_at' => ['type' => 'TIMESTAMPTZ', 'null' => true, 'default' => new RawSql('now()')],
            'updated_at' => ['type' => 'TIMESTAMPTZ', 'null' => true, 'default' => new RawSql('now()')],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('warehouses');
    }

    public function down()
    {
        $this->forge->dropTable('warehouses', true);
    }
}

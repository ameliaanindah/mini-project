<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateActivityLogs extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'auto_increment' => true],
            'user_id'    => ['type' => 'BIGINT', 'null' => false],
            'action'     => ['type' => 'VARCHAR', 'constraint' => 20], // CREATE, UPDATE, DELETE
            'table_name' => ['type' => 'VARCHAR', 'constraint' => 50],
            'record_id'  => ['type' => 'BIGINT', 'null' => false],
            'old_data'   => ['type' => 'TEXT', 'null' => true], // JSON
            'new_data'   => ['type' => 'TEXT', 'null' => true], // JSON
            'created_at' => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
        ]);
        $this->forge->addKey('id', true);
        // $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('activity_logs');
    }

    public function down()
    {
        $this->forge->dropTable('activity_logs');
    }
}
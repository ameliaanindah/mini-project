<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class Users extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'auto_increment' => true],
            'username'      => ['type' => 'VARCHAR', 'constraint' => 30],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'full_name'     => ['type' => 'VARCHAR', 'constraint' => 100],
            'role_id'       => ['type' => 'BIGINT'],
            'is_active'     => ['type' => 'BOOLEAN', 'null' => false, 'default' => new RawSql('true')],
            'last_login_at' => ['type' => 'TIMESTAMPTZ', 'null' => true],
            'created_at'    => ['type' => 'TIMESTAMPTZ', 'null' => false, 'default' => new RawSql('now()')],
            'updated_at'    => ['type' => 'TIMESTAMPTZ', 'null' => false, 'default' => new RawSql('now()')],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('username');
        $this->forge->addForeignKey('role_id', 'roles', 'id');
        $this->forge->createTable('users');
    }

    public function down()
    {
        $this->forge->dropTable('users', true);
    }
}
<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddExpiresAtToUsers extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'expires_at' => ['type' => 'DATE', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'expires_at');
    }
}
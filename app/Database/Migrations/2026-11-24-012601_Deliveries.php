<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateDeliveries extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'auto_increment' => true],
            'delivery_number' => ['type' => 'VARCHAR', 'constraint' => 20],
            'sales_order_id'  => ['type' => 'BIGINT'],
            'delivery_date'   => ['type' => 'DATE'],
            'notes'           => ['type' => 'TEXT', 'null' => true],
            'delivered_by'    => ['type' => 'BIGINT'],
            'created_at'      => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
            'updated_at'      => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('delivery_number');
        $this->forge->addUniqueKey('sales_order_id'); // satu Delivery per SO
        $this->forge->addForeignKey('sales_order_id', 'sales_orders', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('delivered_by', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('deliveries');
    }

    public function down()
    {
        $this->forge->dropTable('deliveries', true);
    }
}
<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateSalesOrderItems extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'auto_increment' => true],
            'sales_order_id' => ['type' => 'BIGINT'],
            'product_id'     => ['type' => 'BIGINT'],
            'quantity'       => ['type' => 'INTEGER'],
            'unit_price'     => ['type' => 'NUMERIC', 'constraint' => '15,2'],
            'created_at'     => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
            'updated_at'     => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['sales_order_id', 'product_id']);
        $this->forge->addKey('product_id');
        $this->forge->addForeignKey('sales_order_id', 'sales_orders', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('sales_order_items');

        $this->db->query("ALTER TABLE sales_order_items ADD CONSTRAINT chk_soi_quantity CHECK (quantity > 0)");
        $this->db->query("ALTER TABLE sales_order_items ADD CONSTRAINT chk_soi_price CHECK (unit_price >= 0)");
    }

    public function down()
    {
        $this->forge->dropTable('sales_order_items', true);
    }
}
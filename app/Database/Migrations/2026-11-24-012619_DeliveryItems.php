<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateDeliveryItems extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'auto_increment' => true],
            'delivery_id'         => ['type' => 'BIGINT'],
            'sales_order_item_id' => ['type' => 'BIGINT'],
            'quantity_delivered'  => ['type' => 'INTEGER'],
            'created_at'          => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
            'updated_at'          => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['delivery_id', 'sales_order_item_id']);
        $this->forge->addKey('sales_order_item_id');
        $this->forge->addForeignKey('delivery_id', 'deliveries', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('sales_order_item_id', 'sales_order_items', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('delivery_items');

        $this->db->query("ALTER TABLE delivery_items ADD CONSTRAINT chk_di_quantity CHECK (quantity_delivered > 0)");
    }

    public function down()
    {
        $this->forge->dropTable('delivery_items', true);
    }
}
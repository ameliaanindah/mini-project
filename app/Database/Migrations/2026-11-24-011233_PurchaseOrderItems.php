<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreatePurchaseOrderItems extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'auto_increment' => true],
            'purchase_order_id' => ['type' => 'BIGINT'],
            'product_id'        => ['type' => 'BIGINT'],
            'quantity'          => ['type' => 'INTEGER'],
            'unit_price'        => ['type' => 'NUMERIC', 'constraint' => '15,2'],
            'received_quantity' => ['type' => 'INTEGER', 'null' => false, 'default' => 0],
            'created_at'        => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
            'updated_at'        => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
            // dipakai sebagai varian/catatan; dibaca trigger fn_stock_variant_from_gr
            'notes'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('product_id');
        $this->forge->addForeignKey('purchase_order_id', 'purchase_orders', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('purchase_order_items');

        $this->db->query("ALTER TABLE purchase_order_items ADD CONSTRAINT chk_poi_quantity CHECK (quantity > 0)");
        $this->db->query("ALTER TABLE purchase_order_items ADD CONSTRAINT chk_poi_price CHECK (unit_price >= 0)");
        $this->db->query("ALTER TABLE purchase_order_items ADD CONSTRAINT chk_poi_received
            CHECK (received_quantity >= 0 AND received_quantity <= quantity)");
    }

    public function down()
    {
        $this->forge->dropTable('purchase_order_items', true);
    }
}
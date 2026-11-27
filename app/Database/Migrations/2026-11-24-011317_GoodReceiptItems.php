<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateGoodsReceiptItems extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                     => ['type' => 'BIGINT', 'auto_increment' => true],
            'goods_receipt_id'       => ['type' => 'BIGINT'],
            'purchase_order_item_id' => ['type' => 'BIGINT'],
            'quantity_received'      => ['type' => 'INTEGER'],
            'created_at'             => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
            'updated_at'             => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
            'condition'              => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'default' => 'Good'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['goods_receipt_id', 'purchase_order_item_id']);
        $this->forge->addKey('purchase_order_item_id');
        $this->forge->addForeignKey('goods_receipt_id', 'goods_receipts', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('purchase_order_item_id', 'purchase_order_items', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('goods_receipt_items');

        $this->db->query("ALTER TABLE goods_receipt_items ADD CONSTRAINT chk_gri_quantity CHECK (quantity_received > 0)");
    }

    public function down()
    {
        $this->forge->dropTable('goods_receipt_items', true);
    }
}
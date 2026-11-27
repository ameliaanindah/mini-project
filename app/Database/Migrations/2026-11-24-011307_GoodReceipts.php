<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateGoodsReceipts extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'auto_increment' => true],
            'gr_number'         => ['type' => 'VARCHAR', 'constraint' => 20],
            'purchase_order_id' => ['type' => 'BIGINT'],
            'receipt_date'      => ['type' => 'DATE'],
            'notes'             => ['type' => 'TEXT', 'null' => true],
            'received_by'       => ['type' => 'BIGINT'],
            'created_at'        => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
            'updated_at'        => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
            'warehouse_id'      => ['type' => 'BIGINT', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('gr_number');
        $this->forge->addKey('purchase_order_id');
        $this->forge->addForeignKey('purchase_order_id', 'purchase_orders', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('received_by', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('warehouse_id', 'warehouses', 'id');
        $this->forge->createTable('goods_receipts');
    }

    public function down()
    {
        $this->forge->dropTable('goods_receipts', true);
    }
}
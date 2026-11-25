<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreatePurchaseOrders extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'auto_increment' => true],
            'po_number'     => ['type' => 'VARCHAR', 'constraint' => 20],
            'supplier_id'   => ['type' => 'BIGINT'],
            'order_date'    => ['type' => 'DATE'],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Draft'],
            'notes'         => ['type' => 'TEXT', 'null' => true],
            'cancel_reason' => ['type' => 'TEXT', 'null' => true],
            'created_by'    => ['type' => 'BIGINT'],
            'approved_by'   => ['type' => 'BIGINT', 'null' => true],
            'approved_at'   => ['type' => 'TIMESTAMPTZ', 'null' => true],
            'created_at'    => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
            'updated_at'    => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('po_number');
        $this->forge->addKey('supplier_id');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('supplier_id', 'suppliers', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('approved_by', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('purchase_orders');

        $this->db->query("ALTER TABLE purchase_orders ADD CONSTRAINT chk_po_status
            CHECK (status IN ('Draft','Approved','Partially Received','Received','Cancelled'))");
        $this->db->query("ALTER TABLE purchase_orders ADD CONSTRAINT chk_po_cancel_reason
            CHECK (status <> 'Cancelled' OR cancel_reason IS NOT NULL)");
    }

    public function down()
    {
        $this->forge->dropTable('purchase_orders', true);
    }
}
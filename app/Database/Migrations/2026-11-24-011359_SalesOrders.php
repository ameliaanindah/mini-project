<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateSalesOrders extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'auto_increment' => true],
            'so_number'     => ['type' => 'VARCHAR', 'constraint' => 20],
            'customer_id'   => ['type' => 'BIGINT'],
            'order_date'    => ['type' => 'DATE'],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Open'],
            'notes'         => ['type' => 'TEXT', 'null' => true],
            'cancel_reason' => ['type' => 'TEXT', 'null' => true],
            'created_by'    => ['type' => 'BIGINT'],
            'created_at'    => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
            'updated_at'    => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
            'cancelled_at'  => ['type' => 'TIMESTAMPTZ', 'null' => true],
            'cancelled_by'  => ['type' => 'BIGINT', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('so_number');
        $this->forge->addKey('customer_id');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('cancelled_by', 'users', 'id');
        $this->forge->createTable('sales_orders');

        $this->db->query("ALTER TABLE sales_orders ADD CONSTRAINT chk_so_status
            CHECK (status IN ('Open','Delivered','Cancelled'))");
        $this->db->query("ALTER TABLE sales_orders ADD CONSTRAINT chk_so_cancel_reason
            CHECK (status <> 'Cancelled' OR cancel_reason IS NOT NULL)");
        // SO Cancelled wajib punya alasan, waktu, dan pembatal
        $this->db->query("ALTER TABLE sales_orders ADD CONSTRAINT chk_so_cancel_fields
            CHECK (status <> 'Cancelled'
                   OR (cancel_reason IS NOT NULL AND cancelled_at IS NOT NULL AND cancelled_by IS NOT NULL))");
    }

    public function down()
    {
        $this->forge->dropTable('sales_orders', true);
    }
}
<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCancelledQuantityToPoItems extends Migration
{
    public function up()
    {
        $this->forge->addColumn('purchase_order_items', [
            'cancelled_quantity' => [
                'type'       => 'INTEGER',
                'null'       => false,
                'default'    => 0,
                'after'      => 'received_quantity'
            ],
            'cancel_reason' => [
                'type'       => 'TEXT',
                'null'       => true,
                'after'      => 'cancelled_quantity'
            ]
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('purchase_order_items', ['cancelled_quantity', 'cancel_reason']);
    }
}
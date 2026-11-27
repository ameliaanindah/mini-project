<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class Product extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'auto_increment' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 30],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'category_id'    => ['type' => 'BIGINT'],
            'purchase_price' => ['type' => 'NUMERIC', 'constraint' => '15,2', 'null' => false, 'default' => 0],
            'selling_price'  => ['type' => 'NUMERIC', 'constraint' => '15,2', 'null' => false, 'default' => 0],
            'is_active'      => ['type' => 'BOOLEAN', 'null' => false, 'default' => new RawSql('true')],
            'created_at'     => ['type' => 'TIMESTAMPTZ', 'null' => false, 'default' => new RawSql('now()')],
            'updated_at'     => ['type' => 'TIMESTAMPTZ', 'null' => false, 'default' => new RawSql('now()')],
            'min_stock'      => ['type' => 'INTEGER', 'null' => true, 'default' => 0],
            'max_stock'      => ['type' => 'INTEGER', 'null' => true, 'default' => 100],
            'stock'          => ['type' => 'INTEGER', 'null' => true, 'default' => 0],
            'unit_id'        => ['type' => 'BIGINT', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->addForeignKey('category_id', 'categories', 'id');
        $this->forge->createTable('products');

        $this->db->query('ALTER TABLE products ADD CONSTRAINT chk_products_purchase_price CHECK (purchase_price >= 0)');
        $this->db->query('ALTER TABLE products ADD CONSTRAINT chk_products_selling_price CHECK (selling_price >= 0)');
    }

    public function down()
    {
        $this->forge->dropTable('products', true);
    }
}
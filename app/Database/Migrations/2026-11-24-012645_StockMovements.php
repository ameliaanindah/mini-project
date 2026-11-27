<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateStockMovements extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                    => ['type' => 'BIGINT', 'auto_increment' => true],
            'product_id'            => ['type' => 'BIGINT'],
            'movement_type'         => ['type' => 'VARCHAR', 'constraint' => 10],
            'quantity_change'       => ['type' => 'INTEGER'],
            'reference_type'        => ['type' => 'VARCHAR', 'constraint' => 20],
            'reference_id'          => ['type' => 'BIGINT', 'null' => true],
            'reason'                => ['type' => 'TEXT', 'null' => true],
            'created_by'            => ['type' => 'BIGINT'],
            'created_at'            => ['type' => 'TIMESTAMPTZ', 'default' => new RawSql('now()')],
            'warehouse_id'          => ['type' => 'BIGINT', 'null' => true],
            'goods_receipt_item_id' => ['type' => 'BIGINT', 'null' => true],
            'variant'               => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('product_id');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('warehouse_id', 'warehouses', 'id');
        $this->forge->addForeignKey('goods_receipt_item_id', 'goods_receipt_items', 'id');
        $this->forge->createTable('stock_movements');

        // Tipe, tanda, dan referensi harus konsisten
        $this->db->query("ALTER TABLE stock_movements ADD CONSTRAINT chk_sm_type_sign_ref CHECK (
            (movement_type = 'IN'     AND reference_type = 'GOODS_RECEIPT' AND quantity_change > 0)
         OR (movement_type = 'OUT'    AND reference_type = 'DELIVERY'      AND quantity_change < 0)
         OR (movement_type = 'ADJUST' AND reference_type = 'ADJUSTMENT'    AND quantity_change <> 0)
         OR (movement_type = 'OUT'    AND reference_type = 'sales_order'   AND quantity_change < 0)
         OR (movement_type = 'IN'     AND reference_type = 'sales_order'   AND quantity_change > 0)
        )");

        // Selain ADJUSTMENT wajib punya reference_id
        $this->db->query("ALTER TABLE stock_movements ADD CONSTRAINT chk_sm_reference_id CHECK (
            (reference_type = 'ADJUSTMENT' AND reference_id IS NULL)
         OR (reference_type <> 'ADJUSTMENT' AND reference_id IS NOT NULL)
        )");

        // ADJUST wajib ada alasan
        $this->db->query("ALTER TABLE stock_movements ADD CONSTRAINT chk_sm_adjust_reason CHECK (
            movement_type <> 'ADJUST' OR (reason IS NOT NULL AND length(trim(reason)) > 0)
        )");

        // Cegah movement ganda
        $this->db->query("CREATE UNIQUE INDEX uq_sm_delivery
            ON stock_movements (reference_id, product_id) WHERE reference_type = 'DELIVERY'");
        $this->db->query("CREATE UNIQUE INDEX uq_sm_goods_receipt_item
            ON stock_movements (goods_receipt_item_id) WHERE goods_receipt_item_id IS NOT NULL");
        $this->db->query("CREATE UNIQUE INDEX uq_sm_goods_receipt_legacy
            ON stock_movements (reference_id, product_id)
            WHERE reference_type = 'GOODS_RECEIPT' AND goods_receipt_item_id IS NULL");

        // Trigger 1: stok tidak boleh minus (per produk + gudang + varian)
        $this->db->query(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_stock_no_negative() RETURNS trigger AS $$
DECLARE
    current_balance BIGINT;
BEGIN
    IF NEW.quantity_change < 0 THEN
        PERFORM 1 FROM products WHERE id = NEW.product_id FOR UPDATE;

        SELECT COALESCE(SUM(quantity_change), 0) INTO current_balance
          FROM stock_movements
         WHERE product_id = NEW.product_id
           AND warehouse_id IS NOT DISTINCT FROM NEW.warehouse_id
           AND variant = NEW.variant;

        IF current_balance + NEW.quantity_change < 0 THEN
            RAISE EXCEPTION 'Stok produk id % varian "%" tidak mencukupi (saldo %, perubahan %)',
                NEW.product_id, NEW.variant, current_balance, NEW.quantity_change
                USING ERRCODE = '23514';
        END IF;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql
SQL);
        $this->db->query("CREATE TRIGGER trg_stock_no_negative
            BEFORE INSERT ON stock_movements
            FOR EACH ROW EXECUTE FUNCTION fn_stock_no_negative()");

        // Trigger 2: append only
        $this->db->query(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_stock_append_only() RETURNS trigger AS $$
BEGIN
    RAISE EXCEPTION 'stock_movements bersifat append only, koreksi lewat baris ADJUST baru'
        USING ERRCODE = '23514';
END;
$$ LANGUAGE plpgsql
SQL);
        $this->db->query("CREATE TRIGGER trg_stock_append_only
            BEFORE UPDATE OR DELETE ON stock_movements
            FOR EACH ROW EXECUTE FUNCTION fn_stock_append_only()");

        // Trigger 3: varian movement dari GR diambil dari notes item PO
        $this->db->query(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_stock_variant_from_gr() RETURNS trigger AS $$
DECLARE
    v TEXT;
BEGIN
    IF NEW.goods_receipt_item_id IS NOT NULL THEN
        SELECT COALESCE(TRIM(poi.notes), '') INTO v
          FROM goods_receipt_items gri
          JOIN purchase_order_items poi ON poi.id = gri.purchase_order_item_id
         WHERE gri.id = NEW.goods_receipt_item_id;

        NEW.variant := COALESCE(v, NEW.variant, '');
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql
SQL);
        $this->db->query("CREATE TRIGGER trg_stock_variant_from_gr
            BEFORE INSERT ON stock_movements
            FOR EACH ROW EXECUTE FUNCTION fn_stock_variant_from_gr()");
    }

    public function down()
    {
        $this->forge->dropTable('stock_movements', true);
        $this->db->query('DROP FUNCTION IF EXISTS fn_stock_no_negative()');
        $this->db->query('DROP FUNCTION IF EXISTS fn_stock_append_only()');
        $this->db->query('DROP FUNCTION IF EXISTS fn_stock_variant_from_gr()');
    }
}
<?php

namespace App\Models;

use CodeIgniter\Model;

class PurchaseOrderItemModel extends Model
{
    protected $table         = 'purchase_order_items';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['purchase_order_id', 'product_id', 'quantity', 'unit_price', 'notes', 'received_quantity', 'cancelled_quantity', 'cancel_reason'];
    public function byPurchaseOrder(int $poId): array
    {
        return $this->db->table('purchase_order_items poi')
            ->select('poi.*, p.code AS product_code, p.name AS product_name, u.name AS product_unit,
                      (poi.quantity * poi.unit_price) AS subtotal,
                      (poi.quantity - poi.received_quantity) AS remaining_quantity')
            ->join('products p', 'p.id = poi.product_id')
            ->where('poi.purchase_order_id', $poId)
            ->join('units u', 'u.id = p.unit_id', 'left')
            ->orderBy('poi.id')
            ->get()->getResultArray();
    }
}
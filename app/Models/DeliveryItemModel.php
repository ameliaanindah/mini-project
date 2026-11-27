<?php

namespace App\Models;

use CodeIgniter\Model;

class DeliveryItemModel extends Model
{
    protected $table         = 'delivery_items';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['delivery_id', 'sales_order_item_id', 'quantity_delivered', 'updated_at'];

    public function byDelivery(int $deliveryId): array
    {
        return $this->db->table('delivery_items di')
            ->select('di.*, soi.product_id, soi.quantity AS ordered_quantity, soi.unit_price,
                      p.code AS product_code, p.name AS product_name, p.unit AS product_unit')
            ->join('sales_order_items soi', 'soi.id = di.sales_order_item_id')
            ->join('products p', 'p.id = soi.product_id')
            ->join('units u', 'u.id = p.unit_id', 'left')
            ->where('di.delivery_id', $deliveryId)
            ->orderBy('di.id')
            ->get()->getResultArray();
    }
}
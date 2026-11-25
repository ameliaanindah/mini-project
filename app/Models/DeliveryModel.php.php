<?php

namespace App\Models;

use CodeIgniter\Model;

class DeliveryModel extends Model
{
    protected $table         = 'deliveries';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'delivery_number', 'sales_order_id', 'delivery_date', 'notes', 'delivered_by', 'updated_at',
    ];

    public function listWithSummary(): array
    {
        return $this->db->table('deliveries d')
            ->select('d.*, so.so_number, c.name AS customer_name, u.full_name AS delivered_by_name,
                      COUNT(di.id) AS item_count,
                      COALESCE(SUM(di.quantity_delivered), 0) AS total_quantity')
            ->join('sales_orders so', 'so.id = d.sales_order_id')
            ->join('customers c', 'c.id = so.customer_id')
            ->join('users u', 'u.id = d.delivered_by')
            ->join('delivery_items di', 'di.delivery_id = d.id', 'left')
            ->groupBy('d.id, so.so_number, c.name, u.full_name')
            ->orderBy('d.id', 'DESC')
            ->get()->getResultArray();
    }

    public function findDetail(int $id): ?array
    {
        $header = $this->db->table('deliveries d')
            ->select('d.*, so.so_number, c.name AS customer_name, u.full_name AS delivered_by_name')
            ->join('sales_orders so', 'so.id = d.sales_order_id')
            ->join('customers c', 'c.id = so.customer_id')
            ->join('users u', 'u.id = d.delivered_by')
            ->where('d.id', $id)
            ->get()->getRowArray();

        if (! $header) {
            return null;
        }

        $header['items'] = (new DeliveryItemModel())->byDelivery($id);

        return $header;
    }
}
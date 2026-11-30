<?php
namespace App\Models;
use CodeIgniter\Model;

class SalesOrderModel extends Model
{
    protected $table            = 'sales_orders';
    protected $primaryKey       = 'id';
    protected $allowedFields = [
    'so_number', 'customer_id', 'order_date', 'status', 'notes', 'created_by',
    'cancel_reason', 'cancelled_at', 'cancelled_by',
];
    protected $useTimestamps    = true;
    
    // Helper untuk list di index
    public function listWithSummary($search = null)
    {
        $builder = $this->select('sales_orders.*, customers.name as customer_name, users.full_name as created_by_name')
                        ->join('customers', 'customers.id = sales_orders.customer_id', 'left')
                        ->join('users', 'users.id = sales_orders.created_by', 'left');
        
        if ($search) {
            $builder->groupStart()
                    ->like('sales_orders.so_number', $search)
                    ->orLike('customers.name', $search)
                    ->groupEnd();
        }
        
        return $builder->orderBy('sales_orders.order_date', 'DESC')->findAll();
    }
    
    // Helper untuk detail
public function findDetail($id)
{
    $so = $this->select('sales_orders.*, customers.name as customer_name, users.full_name as created_by_name, cu.full_name as cancelled_by_name')
              ->join('customers', 'customers.id = sales_orders.customer_id', 'left')
              ->join('users', 'users.id = sales_orders.created_by', 'left')
              ->join('users cu', 'cu.id = sales_orders.cancelled_by', 'left')
              ->find($id);

    if ($so) {
        $so['items'] = (new SalesOrderItemModel())
            ->select('sales_order_items.*, products.code as product_code, products.name as product_name, units.name as product_unit')
            ->join('products', 'products.id = sales_order_items.product_id')
            ->join('units', 'units.id = products.unit_id', 'left')
            ->where('sales_order_id', $id)
            ->findAll();
    }

    return $so;
}
}
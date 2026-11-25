<?php
namespace App\Models;
use CodeIgniter\Model;

class SalesOrderItemModel extends Model
{
    protected $table            = 'sales_order_items';
    protected $primaryKey       = 'id';
    protected $allowedFields    = ['sales_order_id', 'product_id', 'quantity', 'unit_price'];
    protected $useTimestamps    = true;
}
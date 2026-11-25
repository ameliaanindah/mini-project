<?php
namespace App\Models;
use CodeIgniter\Model;

class GoodsReceiptItemModel extends Model
{
    protected $table            = 'goods_receipt_items';
    protected $primaryKey       = 'id';
    
    // Sesuaikan dengan database
    protected $allowedFields    = ['goods_receipt_id', 'purchase_order_item_id', 'quantity_received'];
    
    // Karena ada created_at dan updated_at
    protected $useTimestamps    = true; 
}
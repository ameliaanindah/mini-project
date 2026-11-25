<?php

namespace App\Models;

use CodeIgniter\Model;


class GoodsReceiptModel extends Model
{
    protected $table            = 'goods_receipts';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'gr_number',
        'purchase_order_id',
        'warehouse_id',
        'receipt_date',
        'received_by',
        'notes'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}

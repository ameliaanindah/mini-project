<?php

namespace App\Models;

use CodeIgniter\Model;

class StockMovementModel extends Model
{
    protected $table            = 'stock_movements';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';

    // Semua kolom yang boleh ditulis. Kolom yang tidak ada di sini dibuang diam-diam
    // oleh CodeIgniter, jadi setiap kolom baru di stock_movements wajib ditambahkan.
    protected $allowedFields = [
        'product_id',
        'variant',
        'movement_type',
        'quantity_change',
        'reference_type',
        'reference_id',
        'reason',
        'created_by',
        'warehouse_id',
        'goods_receipt_item_id',
        'delivery_item_id',
    ];

    // Timestamp dikelola oleh database
    protected $useTimestamps = false;
}
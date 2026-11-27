<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table            = 'products';
    protected $primaryKey       = 'id';
    protected $allowedFields = [
    'code', 'name', 'category_id', 'unit_id',   
    'purchase_price', 'selling_price',
    'min_stock', 'max_stock', 'is_active',
];
    protected $useTimestamps    = false;
    protected array $casts = [
        'is_active' => 'boolean',
    ];
}
<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table         = 'products';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['code', 'name', 'category_id', 'unit', 'purchase_price', 'selling_price', 'is_active', 'updated_at'];
    protected $useTimestamps = false;
}
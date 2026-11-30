<?php

namespace App\Models;

use CodeIgniter\Model;

class CategoryModel extends Model
{
    protected $table         = 'categories';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['name', 'description', 'code_prefix', 'is_active', 'updated_at'];
    protected $useTimestamps = false;
}
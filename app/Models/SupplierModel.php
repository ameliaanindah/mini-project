<?php

namespace App\Models;

use CodeIgniter\Model;

class SupplierModel extends Model
{
    protected $table         = 'suppliers';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['name', 'address', 'phone', 'email', 'is_active', 'updated_at'];
    protected $useTimestamps = false;
}
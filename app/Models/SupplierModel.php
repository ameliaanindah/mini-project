<?php

namespace App\Models;

use CodeIgniter\Model;

class SupplierModel extends Model // Ganti jadi SupplierModel untuk file Supplier
{
    protected $table         = 'suppliers'; // Ganti jadi 'suppliers' untuk file Supplier
    protected $primaryKey    = 'id';
    protected $allowedFields = ['code', 'name', 'address', 'phone', 'email', 'is_active', 'updated_at'];
    protected $useTimestamps = false;
}
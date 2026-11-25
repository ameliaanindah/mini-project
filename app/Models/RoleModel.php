<?php

namespace App\Models;

use CodeIgniter\Model;

class RoleModel extends Model
{
    protected $table            = 'roles';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    
    // Kolom yang diizinkan untuk diisi (sesuaikan dengan struktur tabel roles kamu)
    protected $allowedFields    = ['name'];

    // Dates
    protected $useTimestamps = false; // Sesuaikan dengan tabel roles kamu (biasanya tabel roles tidak punya created_at/updated_at)
    
    // Aturan validasi bawaan (opsional, tapi bagus untuk pengaman tambahan)
    protected $validationRules      = [
        'name' => 'required|max_length[50]',
    ];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;
}
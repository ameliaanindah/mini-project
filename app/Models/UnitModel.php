<?php

namespace App\Models;

use CodeIgniter\Model;

class UnitModel extends Model
{
    protected $table         = 'units';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['name', 'code'];
    protected $useTimestamps = true;

    protected $validationRules = [
        'name' => 'required|max_length[50]|is_unique[units.name,id,{id}]',
    ];
}
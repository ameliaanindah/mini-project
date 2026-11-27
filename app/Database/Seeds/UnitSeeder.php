<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run()
    {
        $data = [
            ['name' => 'Botol',  'code' => 'botol'],
            ['name' => 'Tube',   'code' => 'tube'],
            ['name' => 'Pcs',    'code' => 'pcs'],
            ['name' => 'Box',    'code' => 'box'],
            ['name' => 'Sachet', 'code' => 'sachet'],
            ['name' => 'Jar',    'code' => 'jar'],
        ];

        $now = date('Y-m-d H:i:s');
        foreach ($data as &$d) {
            $d['created_at'] = $now;
            $d['updated_at'] = $now;
        }

        $this->db->table('units')->insertBatch($data);
    }
}
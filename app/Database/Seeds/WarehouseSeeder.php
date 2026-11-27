<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    public function run()
    {
        $warehouses = [
            [
                'name'     => 'Gudang Utama',
                'location' => 'Jakarta',
            ],
            [
                'name'     => 'Gudang Cabang',
                'location' => 'Bandung',
            ],
        ];

        $table = $this->db->table('warehouses');

        foreach ($warehouses as $w) {
            // idempotent: lewati jika gudang dengan nama yang sama sudah ada
            $exists = $this->db->table('warehouses')->where('name', $w['name'])->countAllResults() > 0;
            if ($exists) {
                continue;
            }

            $table->insert([
                'name'       => $w['name'],
                'location'   => $w['location'],
                'is_active'  => true,
                'created_at' => date('Y-m-d H:i:sP'),
                'updated_at' => date('Y-m-d H:i:sP'),
            ]);
        }
    }
}

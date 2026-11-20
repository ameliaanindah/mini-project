<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run()
    {
        $rows = [
            ['name' => 'PT Kosmetika Nusantara', 'address' => 'Jl. Industri Rungkut No. 12, Surabaya', 'phone' => '031-8431001', 'email' => 'kosmetika.nusantara@example.com'],
            ['name' => 'CV Cantik Sejahtera',    'address' => 'Jl. Raya Waru No. 8, Sidoarjo',         'phone' => '031-8541002', 'email' => 'cantiksejahtera@example.com'],
            ['name' => 'UD Herbal Ayu',          'address' => 'Jl. Pahlawan No. 21, Mojokerto',        'phone' => '0321-381003', 'email' => null],
        ];

        foreach ($rows as $row) {
            $exists = $this->db->table('suppliers')->where('name', $row['name'])->countAllResults();
            if ($exists === 0) {
                $this->db->table('suppliers')->insert($row);
            }
        }
    }
}
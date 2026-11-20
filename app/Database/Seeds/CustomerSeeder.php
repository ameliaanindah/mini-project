<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run()
    {
        $rows = [
            ['name' => 'Klinik Kecantikan Ayu', 'address' => 'Jl. Ahmad Yani No. 88, Surabaya',  'phone' => '031-8281001', 'email' => 'klinikayu@example.com'],
            ['name' => 'Toko Kosmetik Cantika', 'address' => 'Jl. Darmo Permai No. 5, Surabaya', 'phone' => '031-7321002', 'email' => 'cantika@example.com'],
            ['name' => 'Beauty Corner Gresik',  'address' => 'Jl. Veteran No. 17, Gresik',       'phone' => '031-3951003', 'email' => null],
        ];

        foreach ($rows as $row) {
            $exists = $this->db->table('customers')->where('name', $row['name'])->countAllResults();
            if ($exists === 0) {
                $this->db->table('customers')->insert($row);
            }
        }
    }
}
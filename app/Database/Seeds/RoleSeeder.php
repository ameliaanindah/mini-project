<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run()
    {
        $roles = [
            ['name' => 'Admin',          'description' => 'Mengelola data master dan pengguna'],
            ['name' => 'Staf Pembelian', 'description' => 'Membuat dan menyetujui Purchase Order'],
            ['name' => 'Staf Gudang',    'description' => 'Mencatat Goods Receipt dan Delivery'],
            ['name' => 'Staf Penjualan', 'description' => 'Membuat Sales Order'],
            ['name' => 'Manajer',        'description' => 'Melihat laporan (read only)'],
        ];

        foreach ($roles as $role) {
            $exists = $this->db->table('roles')->where('name', $role['name'])->countAllResults();
            if ($exists === 0) {
                $this->db->table('roles')->insert($role);
            }
        }
    }
}
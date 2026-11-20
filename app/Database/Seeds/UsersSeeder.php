<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UsersSeeder extends Seeder
{
    public function run()
    {
        $admin = $this->db->table('roles')->where('name', 'Admin')->get()->getRow();

        if (! $admin) {
            echo "Role Admin belum ada, jalankan RoleSeeder dulu.\n";
            return;
        }

        $exists = $this->db->table('users')->where('username', 'admin')->countAllResults();
        if ($exists === 0) {
            $this->db->table('users')->insert([
                'username'      => 'admin',
                'password_hash' => password_hash('admin123', PASSWORD_DEFAULT),
                'full_name'     => 'Administrator',
                'role_id'       => $admin->id,
            ]);
        }
    }
}
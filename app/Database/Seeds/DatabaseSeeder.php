<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
{
    $this->call('RoleSeeder');
    $this->call('UsersSeeder');
    $this->call('CategorySeeder');
    $this->call('SupplierSeeder');
    $this->call('CustomerSeeder');
    $this->call('ProductSeeder');
}
}
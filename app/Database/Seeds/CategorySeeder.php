<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run()
    {
        $categories = [
            ['name' => 'Cleanser',    'description' => 'Pembersih wajah'],
            ['name' => 'Toner',       'description' => 'Toner dan essence'],
            ['name' => 'Serum',       'description' => 'Serum dan ampoule'],
            ['name' => 'Moisturizer', 'description' => 'Pelembap wajah'],
            ['name' => 'Sunscreen',   'description' => 'Tabir surya'],
            ['name' => 'Masker',      'description' => 'Sheet mask dan clay mask'],
        ];

        foreach ($categories as $cat) {
            $exists = $this->db->table('categories')
                ->where('lower(name) = ' . $this->db->escape(strtolower($cat['name'])), null, false)
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('categories')->insert($cat);
            }
        }
    }
}
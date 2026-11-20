<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run()
    {
        $rows = [
            ['code' => 'CLN-001', 'name' => 'Gentle Facial Wash 100 ml',    'category' => 'Cleanser',    'unit' => 'tube',  'purchase' => 28000, 'selling' => 39000],
            ['code' => 'TNR-001', 'name' => 'Hydrating Toner 150 ml',       'category' => 'Toner',       'unit' => 'botol', 'purchase' => 45000, 'selling' => 62000],
            ['code' => 'SRM-001', 'name' => 'Vitamin C Serum 30 ml',        'category' => 'Serum',       'unit' => 'botol', 'purchase' => 85000, 'selling' => 119000],
            ['code' => 'SRM-002', 'name' => 'Niacinamide Serum 20 ml',      'category' => 'Serum',       'unit' => 'botol', 'purchase' => 62000, 'selling' => 89000],
            ['code' => 'MST-001', 'name' => 'Ceramide Moisturizer 50 g',    'category' => 'Moisturizer', 'unit' => 'pcs',   'purchase' => 70000, 'selling' => 98000],
            ['code' => 'SNC-001', 'name' => 'Daily Sunscreen SPF 50 40 ml', 'category' => 'Sunscreen',   'unit' => 'tube',  'purchase' => 55000, 'selling' => 79000],
            ['code' => 'MSK-001', 'name' => 'Sheet Mask Aloe Box isi 5',    'category' => 'Masker',      'unit' => 'box',   'purchase' => 30000, 'selling' => 45000],
        ];

        foreach ($rows as $row) {
            $cat = $this->db->table('categories')
                ->where('lower(name) = ' . $this->db->escape(strtolower($row['category'])), null, false)
                ->get()->getRow();

            if (! $cat) {
                echo "Kategori {$row['category']} belum ada, jalankan CategorySeeder dulu.\n";
                continue;
            }

            $exists = $this->db->table('products')->where('code', $row['code'])->countAllResults();
            if ($exists === 0) {
                $this->db->table('products')->insert([
                    'code'           => $row['code'],
                    'name'           => $row['name'],
                    'category_id'    => $cat->id,
                    'unit'           => $row['unit'],
                    'purchase_price' => $row['purchase'],
                    'selling_price'  => $row['selling'],
                ]);
            }
        }
    }
}
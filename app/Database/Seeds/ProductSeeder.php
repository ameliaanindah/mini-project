<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run()
    {
        // Data Produk Skincare
        $rows = [
            [
                'code'           => 'CLN-001',
                'name'           => 'Gentle Facial Wash 100 ml',
                'category'       => 'Cleanser',
                'unit'           => 'tube',
                'purchase_price' => 28000,
                'selling_price'  => 39000,
                'stock'          => 50,
                'min_stock'      => 10,
                'max_stock'      => 100,
            ],
            [
                'code'           => 'TNR-001',
                'name'           => 'Hydrating Toner 150 ml',
                'category'       => 'Toner',
                'unit'           => 'botol',
                'purchase_price' => 45000,
                'selling_price'  => 62000,
                'stock'          => 5, // Sengaja dibuat menipis (di bawah min)
                'min_stock'      => 10,
                'max_stock'      => 50,
            ],
            [
                'code'           => 'SRM-001',
                'name'           => 'Vitamin C Serum 30 ml',
                'category'       => 'Serum',
                'unit'           => 'botol',
                'purchase_price' => 85000,
                'selling_price'  => 119000,
                'stock'          => 20,
                'min_stock'      => 5,
                'max_stock'      => 40,
            ],
            [
                'code'           => 'SRM-002',
                'name'           => 'Niacinamide Serum 20 ml',
                'category'       => 'Serum',
                'unit'           => 'botol',
                'purchase_price' => 62000,
                'selling_price'  => 89000,
                'stock'          => 15,
                'min_stock'      => 5,
                'max_stock'      => 40,
            ],
            [
                'code'           => 'MST-001',
                'name'           => 'Ceramide Moisturizer 50 g',
                'category'       => 'Moisturizer',
                'unit'           => 'pcs',
                'purchase_price' => 70000,
                'selling_price'  => 98000,
                'stock'          => 30,
                'min_stock'      => 10,
                'max_stock'      => 80,
            ],
            [
                'code'           => 'SNC-001',
                'name'           => 'Daily Sunscreen SPF 50 40 ml',
                'category'       => 'Sunscreen',
                'unit'           => 'tube',
                'purchase_price' => 55000,
                'selling_price'  => 79000,
                'stock'          => 25,
                'min_stock'      => 10,
                'max_stock'      => 60,
            ],
            [
                'code'           => 'MSK-001',
                'name'           => 'Sheet Mask Aloe Box isi 5',
                'category'       => 'Masker',
                'unit'           => 'box',
                'purchase_price' => 30000,
                'selling_price'  => 45000,
                'stock'          => 0, // Sengaja dibuat habis
                'min_stock'      => 15,
                'max_stock'      => 100,
            ],
        ];

        foreach ($rows as $row) {
            // 1. Cari ID Kategori berdasarkan nama
            $cat = $this->db->table('categories')
                ->where('lower(name) = ' . $this->db->escape(strtolower($row['category'])), null, false)
                ->get()->getRow();

            if (! $cat) {
                echo "Kategori {$row['category']} belum ada, jalankan CategorySeeder dulu.\n";
                continue;
            }

            // 2. Cek apakah produk sudah ada (idempotent)
            $exists = $this->db->table('products')->where('code', $row['code'])->countAllResults();
            if ($exists === 0) {
                $this->db->table('products')->insert([
                    'code'           => $row['code'],
                    'name'           => $row['name'],
                    'category_id'    => $cat->id,
                    'unit'           => $row['unit'],
                    'purchase_price' => $row['purchase_price'],
                    'selling_price'  => $row['selling_price'],
                    'stock'          => $row['stock'],
                    'min_stock'      => $row['min_stock'],
                    'max_stock'      => $row['max_stock'],
                    'is_active'      => true,
                    'created_at'     => date('c'),
                    'updated_at'     => date('c'),
                ]);
            }
        }
    }
}
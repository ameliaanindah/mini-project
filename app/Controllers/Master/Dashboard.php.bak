<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class Dashboard extends BaseController
{
    public function index()
    {
        // 1. Koneksi Database
        $db = db_connect();

        // 2. Ambil data untuk Kartu Statistik (Master Data)
        $master = [
            ['Kategori', 'categories', 'bi-tags', '#0d6efd'],
            ['Produk', 'products', 'bi-box-seam', '#198754'],
            ['Supplier', 'suppliers', 'bi-truck', '#fd7e14'],
            ['Customer', 'customers', 'bi-people', '#dc3545'],
            ['User', 'users', 'bi-person-gear', '#6f42c1'],
            ['Role', 'roles', 'bi-shield-lock', '#20c997'],
        ];

        $data = [];
        foreach ($master as [$label, $tabel, $icon, $warna]) {
            // Cek apakah tabel punya kolom 'is_active' untuk menghitung yang aktif
            $aktif = $db->fieldExists('is_active', $tabel) 
                ? 'COUNT(*) FILTER (WHERE is_active)' 
                : 'COUNT(*)';
                
            // Query hitung total & aktif
            $row = $db->query("SELECT COUNT(*) AS total, $aktif AS aktif FROM $tabel")->getRowArray();
            
            // Gabungkan array data
            $data[] = array_merge(
                compact('label', 'tabel', 'icon', 'warna'), 
                $row ?: ['total' => 0, 'aktif' => 0]
            );
        }

        // 3. Ambil data Status Purchase Order (PO)
        $po = $db->query('SELECT status, COUNT(*) AS jml FROM purchase_orders GROUP BY status ORDER BY status')->getResultArray();

        // 4. Ambil data Status Sales Order (SO)
        $so = $db->query('SELECT status, COUNT(*) AS jml FROM sales_orders GROUP BY status ORDER BY status')->getResultArray();

        // 5. Ambil data Stok Menipis (Di bawah atau sama dengan 10)
        $menipis = $db->query("
            SELECT p.name AS produk, sm.variant, w.name AS gudang, SUM(sm.quantity_change) AS stok
            FROM stock_movements sm
            JOIN products p ON p.id = sm.product_id
            JOIN warehouses w ON w.id = sm.warehouse_id
            GROUP BY p.name, sm.variant, w.name
            HAVING SUM(sm.quantity_change) <= 10
            ORDER BY stok, p.name
        ")->getResultArray();

        // 6. Link Akses Cepat
        $pintasan = [
            ['Approval PO', 'manager/approvals', 'bi-check2-square'],
            ['Purchase Order', 'purchasing/orders', 'bi-receipt'],
            ['Sales Order', 'sales/orders', 'bi-cart'],
            ['Penerimaan Barang', 'inventory/gr', 'bi-box-arrow-in-down'],
            ['Stok Gudang', 'inventory/stocks', 'bi-boxes'],
            ['Laporan Manager', 'manager/overview', 'bi-bar-chart'],
        ];

        // 7. Kirim semua variabel ke View
return view('dashboard', [
    'data'     => $data,
    'po'       => $po,
    'so'       => $so,
    'menipis'  => $menipis,
    'pintasan' => $pintasan
]);
    }
}
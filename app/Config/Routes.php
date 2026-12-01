<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Halaman awal diarahkan ke login
$routes->get('/', static fn () => redirect()->to('/login'));

// Login dan logout (tanpa filter)
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->get('logout', 'Auth::logout');

// Semua di dalam sini wajib login
$routes->group('', ['filter' => 'auth'], static function ($routes) {

    $routes->get('dashboard', 'Dashboard::index');

    // ==========================================
    // GRUP ADMIN (Akses Data Master & Pengguna)
    // ==========================================
    $routes->group('master', ['filter' => 'role:Admin', 'namespace' => 'App\Controllers\Master'], static function ($routes) {
        foreach ([
            'categories' => 'Categories',
            'products'   => 'Products',
            'suppliers'  => 'Suppliers',
            'customers'  => 'Customers',
            'warehouses' => 'Warehouses',
            'users'      => 'Users',
            'roles'      => 'Roles',
            'dashboard'  => 'Dashboard',
        ] as $path => $ctrl) {
            $routes->get($path, "$ctrl::index");
            $routes->post($path, "$ctrl::store");
            $routes->post("$path/(:num)/update", "$ctrl::update/$1");
            $routes->post("$path/(:num)/toggle", "$ctrl::toggle/$1");
            $routes->post("$path/(:num)/delete", "$ctrl::delete/$1");
        }

        // ROUTE LOG AKTIVITAS (Tambahan Fitur 6)
        $routes->get('activity-logs', 'ActivityLogs::index');
    });

    // Route untuk Otorisasi Manajer saat ubah harga
    $routes->post('auth/verify-manager', 'Auth::verifyManager');

    // ==========================================
    // GRUP PURCHASING
    // ==========================================
    $routes->group('purchasing', ['namespace' => 'App\Controllers\Purchasing'], static function ($routes) {
        $routes->get('orders', 'PurchaseOrders::index');
        $routes->get('orders/new', 'PurchaseOrders::create');
        $routes->post('orders', 'PurchaseOrders::store');
        $routes->get('orders/(:num)', 'PurchaseOrders::show/$1');
        $routes->get('orders/(:num)/edit', 'PurchaseOrders::edit/$1');
        $routes->post('orders/(:num)/update', 'PurchaseOrders::update/$1');

        // Fitur Partial Cancel PO
        $routes->post('orders/(:num)/items/(:num)/cancel', 'PurchaseOrders::cancelItem/$1/$2');
        
        // Hanya Staf Pembelian / Admin
        $routes->post('orders/(:num)/submit', 'PurchaseOrders::submit/$1', ['filter' => 'role:Staf Pembelian,Admin']);
        $routes->post('orders/(:num)/cancel', 'PurchaseOrders::cancel/$1', ['filter' => 'role:Staf Pembelian,Admin']);

        // Hanya Manajer / Admin (approval)
        $routes->post('orders/(:num)/approve', 'PurchaseOrders::approve/$1', ['filter' => 'role:Manajer,Admin']);
        $routes->post('orders/(:num)/reject',  'PurchaseOrders::reject/$1',  ['filter' => 'role:Manajer,Admin']);
    });

    // ==========================================
    // GRUP MANAJER — Approval PO
    // ==========================================
    $routes->group('manager', ['namespace' => 'App\Controllers\Purchasing'], static function ($routes) {
        $routes->get('approvals', 'PurchaseOrders::approval', ['filter' => 'role:Manajer,Admin']);
    });

    // ==========================================
    // GRUP INVENTORY (Staf Gudang)
    // ==========================================
    $routes->group('inventory', ['namespace' => 'App\Controllers\Inventory'], static function ($routes) {
        $routes->get('gr', 'GoodsReceipts::index', ['filter' => 'role:Staf Gudang,Admin']);
        $routes->get('gr/create/(:num)', 'GoodsReceipts::create/$1', ['filter' => 'role:Staf Gudang,Admin']);
        $routes->post('gr/store', 'GoodsReceipts::store', ['filter' => 'role:Staf Gudang,Admin']);
        $routes->get('gr/history', 'GoodsReceipts::history', ['filter' => 'role:Staf Gudang,Admin']);

        $routes->get('stocks', 'Stocks::index', ['filter' => 'role:Staf Gudang,Staf Pembelian,Manajer,Admin']);
        $routes->get('movements', 'Movements::index', ['filter' => 'role:Staf Gudang,Staf Pembelian,Manajer,Admin']);
    });

    // ==========================================
    // GRUP SALES (Staf Penjualan)
    // ==========================================
    $routes->group('sales', ['namespace' => 'App\Controllers\Sales'], static function ($routes) {

        // 1. AKSES FULL (Buat, Simpan, Edit, Batal) - Hanya Admin & Staf Penjualan
        $routes->group('', ['filter' => 'role:Admin,Staf Penjualan'], static function ($routes) {
            $routes->get('orders/new', 'SalesOrders::create');
            $routes->post('orders', 'SalesOrders::store');
            $routes->get('orders/(:num)/edit', 'SalesOrders::edit/$1');
            $routes->post('orders/(:num)', 'SalesOrders::update/$1');
            $routes->post('orders/(:num)/items', 'SalesOrderItems::save/$1');
            $routes->post('orders/(:num)/cancel', 'SalesOrders::cancel/$1');
        });

        // 2. AKSES LIHAT SAJA (Read-Only)
        $routes->group('', ['filter' => 'role:Admin,Staf Penjualan,Staf Gudang,Staf Pembelian'], static function ($routes) {
            $routes->get('orders', 'SalesOrders::index');
            $routes->get('orders/(:num)', 'SalesOrders::show/$1');
        });

        // 3. AKSES DELIVERY - Hanya Admin & Staf Gudang
        $routes->group('', ['filter' => 'role:Admin,Staf Gudang'], static function ($routes) {
            $routes->get('deliveries/create/(:num)', 'Deliveries::create/$1');
            $routes->post('deliveries', 'Deliveries::store');
        });
    });

    // ==========================================
    // Laporan Manajer (read only)
    // ==========================================
    $routes->group('manager/reports', [
        'namespace' => 'App\Controllers\Manager',
        'filter'    => 'role:Manajer,Admin',
    ], static function ($routes) {
        $routes->get('purchases', 'Reports::purchases');
        $routes->get('sales', 'Reports::sales');
        $routes->get('stock', 'Reports::stock');
    });

    $routes->get('manager/overview', 'Manager\Overview::index', ['filter' => 'role:Manajer,Admin']);

    // ==========================================
    // Delivery (di luar grup sales)
    // ==========================================
    $routes->get('delivery', 'Sales\Deliveries::index');
    $routes->post('sales/deliveries/cancel/(:num)', 'Sales\Deliveries::cancel/$1');
});
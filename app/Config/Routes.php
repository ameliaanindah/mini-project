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

    // Semua di dalam sini wajib login DAN berperan Admin
    $routes->group('master', ['filter' => 'role:Admin', 'namespace' => 'App\Controllers\Master'], static function ($routes) {

        foreach ([
            'categories' => 'Categories',
            'products'   => 'Products',
            'suppliers'  => 'Suppliers',
            'customers'  => 'Customers',
        ] as $path => $ctrl) {
            $routes->get($path, "$ctrl::index");
            $routes->post($path, "$ctrl::store");
            $routes->post("$path/(:num)/update", "$ctrl::update/$1");
            $routes->post("$path/(:num)/toggle", "$ctrl::toggle/$1");
        }
    });
});
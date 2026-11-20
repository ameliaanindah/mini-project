<?php

namespace App\Controllers;

class Dashboard extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        $counts = [];
        foreach (['categories', 'products', 'suppliers', 'customers'] as $t) {
            $counts[$t] = $db->table($t)->where('is_active', true)->countAllResults();
        }

        return view('dashboard', [
            'title'  => 'Dashboard',
            'counts' => $counts,
        ]);
    }
}
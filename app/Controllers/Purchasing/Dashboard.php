<?php

namespace App\Controllers\Purchasing;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function index()
    {
        return view('purchasing/dashboard', ['title' => 'Dashboard Purchasing']);
    }
}
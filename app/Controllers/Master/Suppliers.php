<?php

namespace App\Controllers\Master;

class Suppliers extends PartyController
{
    protected string $table      = 'suppliers';
    protected string $path       = 'suppliers';
    protected string $label      = 'Supplier';
    protected string $modelClass = \App\Models\SupplierModel::class;
}
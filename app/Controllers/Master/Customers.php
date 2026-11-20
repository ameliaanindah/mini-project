<?php

namespace App\Controllers\Master;

class Customers extends PartyController
{
    protected string $table      = 'customers';
    protected string $path       = 'customers';
    protected string $label      = 'Customer';
    protected string $modelClass = \App\Models\CustomerModel::class;
}
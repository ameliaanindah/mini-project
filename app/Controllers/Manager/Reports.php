<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Models\ReportModel;

class Reports extends BaseController
{
    protected $helpers = ['form', 'erp'];
    private ReportModel $report;

    public function __construct()
    {
        $this->report = new ReportModel();
    }

    public function purchases()
    {
        [$from, $to] = $this->period();
        $supplierId  = (int) $this->request->getGet('supplier_id') ?: null;
        $status      = $this->request->getGet('status') ?: null;

        $rows = $this->report->purchases($from, $to, $supplierId, $status);

        return view('manager/reports/purchases', [
            'title'       => 'Laporan Pembelian',
            'rows'        => $rows,
            'summary'     => $this->summarize($rows),
            'suppliers'   => $this->report->suppliers(),
            'from'        => $from,
            'to'          => $to,
            'supplier_id' => $supplierId,
            'status'      => $status,
        ]);
    }

    public function sales()
    {
        [$from, $to] = $this->period();
        $customerId  = (int) $this->request->getGet('customer_id') ?: null;
        $status      = $this->request->getGet('status') ?: null;

        $rows = $this->report->sales($from, $to, $customerId, $status);

        return view('manager/reports/sales', [
            'title'       => 'Laporan Penjualan',
            'rows'        => $rows,
            'summary'     => $this->summarize($rows),
            'top'         => $this->report->topProducts($from, $to, 10),
            'customers'   => $this->report->customers(),
            'from'        => $from,
            'to'          => $to,
            'customer_id' => $customerId,
            'status'      => $status,
        ]);
    }

    public function stock()
    {
        [$from, $to] = $this->period();
        $productId   = (int) $this->request->getGet('product_id') ?: null;
        $warehouseId = (int) $this->request->getGet('warehouse_id') ?: null;
        $type        = $this->request->getGet('type') ?: null;

        return view('manager/reports/stock', [
            'title'        => 'Laporan Stok',
            'balances'     => $this->report->stockBalances($warehouseId),
            'movements'    => $this->report->movements($from, $to, $productId, $type, $warehouseId),
            'products'     => $this->report->products(),
            'warehouses'   => $this->report->warehouses(),
            'from'         => $from,
            'to'           => $to,
            'product_id'   => $productId,
            'warehouse_id' => $warehouseId,
            'type'         => $type,
        ]);
    }

    /** Periode dari query string. Default: tanggal 1 bulan ini sampai hari ini. */
    private function period(): array
    {
        $from = $this->validDate($this->request->getGet('from')) ?? date('Y-m-01');
        $to   = $this->validDate($this->request->getGet('to')) ?? date('Y-m-d');

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    private function validDate($value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }
        $d = \DateTime::createFromFormat('Y-m-d', $value);

        return ($d && $d->format('Y-m-d') === $value) ? $value : null;
    }

    /** Total nilai tidak menghitung dokumen Cancelled. */
    private function summarize(array $rows): array
    {
        $total     = 0.0;
        $valid     = 0;
        $cancelled = 0;

        foreach ($rows as $r) {
            if ($r['status'] === 'Cancelled') {
                $cancelled++;
                continue;
            }
            $valid++;
            $total += (float) $r['total'];
        }

        return [
            'count'     => count($rows),
            'valid'     => $valid,
            'cancelled' => $cancelled,
            'total'     => $total,
        ];
    }
}
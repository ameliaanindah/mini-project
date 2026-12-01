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

        $balances = $this->report->stockBalances($warehouseId);
        $products = $this->report->products();

        // Filter produk juga berlaku untuk tabel "Stok Saat Ini"
        if ($productId) {
            $codes = [];
            foreach ($products as $p) {
                if ((int) $p['id'] === $productId) {
                    $codes[] = $p['code'];
                }
            }
            $balances = array_values(array_filter(
                $balances,
                static fn ($b) => in_array($b['code'], $codes, true)
            ));
        }
        [$groups, $stockSummary] = $this->buildStockGroups($balances, $warehouseId);

        return view('manager/reports/stock', [
            'title'        => 'Laporan Stok',
            'balances'     => $balances,
            'groups'       => $groups,
            'stockSummary' => $stockSummary,
            'movements'    => $this->report->movements($from, $to, $productId, $type, $warehouseId),
            'products'     => $products,
            'warehouses'   => $this->report->warehouses(),
            'from'         => $from,
            'to'           => $to,
            'product_id'   => $productId,
            'warehouse_id' => $warehouseId,
            'type'         => $type,
        ]);
    }

    /**
     * Kelompokkan stok per nama produk (beberapa kode dengan nama sama jadi satu baris),
     * lengkap dengan lokasi gudang, varian/merek, min/max dan status.
     */
    private function buildStockGroups(array $balances, ?int $warehouseId): array
    {
        $db = db_connect();

        // Min/Max per kode produk
        $meta = [];
        foreach ($db->query('SELECT code, min_stock, max_stock FROM products')->getResultArray() as $r) {
            $meta[$r['code']] = ['min' => (int) $r['min_stock'], 'max' => (int) $r['max_stock']];
        }

        // Lokasi stok per kode -> varian -> gudang
        $sql = "
            SELECT p.code,
                   COALESCE(TRIM(sm.variant), '') AS variant,
                   COALESCE(w.name, 'Tanpa Gudang') AS gudang,
                   SUM(sm.quantity_change) AS qty
            FROM stock_movements sm
            JOIN products p ON p.id = sm.product_id
            LEFT JOIN warehouses w ON w.id = sm.warehouse_id
        ";
        $bind = [];
        if ($warehouseId) {
            $sql  .= ' WHERE sm.warehouse_id = ? ';
            $bind[] = $warehouseId;
        }
        $sql .= " GROUP BY p.code, COALESCE(TRIM(sm.variant), ''), w.name
                  HAVING SUM(sm.quantity_change) <> 0
                  ORDER BY COALESCE(TRIM(sm.variant), ''), w.name";

        $loc = [];
        foreach ($db->query($sql, $bind)->getResultArray() as $r) {
            $loc[$r['code']][$r['variant']][] = ['gudang' => $r['gudang'], 'qty' => (int) $r['qty']];
        }

        $groups  = [];
        $summary = ['products' => 0, 'codes' => 0, 'habis' => 0, 'menipis' => 0, 'berlebih' => 0];

        foreach ($balances as $b) {
            $key   = mb_strtolower(trim((string) $b['name']));
            $stock = (int) $b['stock'];
            $min   = $meta[$b['code']]['min'] ?? 0;
            $max   = $meta[$b['code']]['max'] ?? 0;
            $unit  = (string) ($b['unit'] ?? '');

            $status = 'aman';
            if ($stock <= 0) {
                $status = 'habis';
            } elseif ($stock <= $min) {
                $status = 'menipis';
            } elseif ($max > 0 && $stock > $max) {
                $status = 'berlebih';
            }

            $item = [
                'code' => $b['code'], 'unit' => $unit, 'stock' => $stock,
                'min' => $min, 'max' => $max, 'status' => $status,
                'loc' => $loc[$b['code']] ?? [],
            ];

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'name' => $b['name'], 'category' => $b['category_name'] ?? '-',
                    'items' => [], 'totals' => [], 'wh' => [],
                    'counts' => ['habis' => 0, 'menipis' => 0, 'berlebih' => 0],
                ];
            }
            $g = &$groups[$key];
            $g['items'][] = $item;
            $g['totals'][$unit] = ($g['totals'][$unit] ?? 0) + $stock;
            foreach ($item['loc'] as $locRows) {
                foreach ($locRows as $l) {
                    $g['wh'][$l['gudang']][$unit] = ($g['wh'][$l['gudang']][$unit] ?? 0) + $l['qty'];
                }
            }
            if (isset($g['counts'][$status])) {
                $g['counts'][$status]++;
                $summary[$status]++;
            }
            $summary['codes']++;
            unset($g);
        }

        $summary['products'] = count($groups);

        return [array_values($groups), $summary];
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
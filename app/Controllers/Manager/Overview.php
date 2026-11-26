<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;

class Overview extends BaseController
{
    protected $helpers = ['erp'];

    public function index()
    {
        $db    = db_connect();
        $today = new \DateTime('now', new \DateTimeZone('Asia/Jakarta'));
        $from  = $this->tanggal('from') ?? $today->format('Y-m-01');
        $to    = $this->tanggal('to') ?? $today->format('Y-m-d');
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $productId   = (int) $this->request->getGet('product_id');
        $warehouseId = (int) $this->request->getGet('warehouse_id');

        // PENJUALAN
        $where = 'so.order_date BETWEEN ? AND ?';
        $bind  = [$from, $to];
        if ($productId) {
            $where .= ' AND soi.product_id = ?';
            $bind[] = $productId;
        }
        if ($warehouseId) {
            $where .= " AND EXISTS (SELECT 1 FROM deliveries d
                        JOIN stock_movements sm ON sm.reference_type = 'DELIVERY' AND sm.reference_id = d.id
                        WHERE d.sales_order_id = so.id AND sm.product_id = soi.product_id AND sm.warehouse_id = ?)";
            $bind[] = $warehouseId;
        }
        $sales = $db->query("
            SELECT so.so_number, so.order_date, so.status, c.name AS customer,
                   p.name AS product, soi.variant, soi.quantity AS qty,
                   soi.quantity * soi.unit_price AS total
            FROM sales_order_items soi
            JOIN sales_orders so ON so.id = soi.sales_order_id
            JOIN products p ON p.id = soi.product_id
            LEFT JOIN customers c ON c.id = so.customer_id
            WHERE $where
            ORDER BY so.order_date DESC, so.id DESC
        ", $bind)->getResultArray();

        // PEMBELIAN
        $totalSql = 'NULL';
        foreach (['unit_price', 'price', 'unit_cost'] as $col) {
            if ($db->fieldExists($col, 'purchase_order_items')) {
                $totalSql = "poi.quantity * poi.$col";
                break;
            }
        }
        $where = 'po.order_date BETWEEN ? AND ?';
        $bind  = [$from, $to];
        if ($productId) {
            $where .= ' AND poi.product_id = ?';
            $bind[] = $productId;
        }
        if ($warehouseId) {
            $where .= " AND EXISTS (SELECT 1 FROM stock_movements sm
                        WHERE sm.reference_type = 'GOODS_RECEIPT'
                          AND sm.reason = 'Penerimaan PO ' || po.po_number
                          AND sm.product_id = poi.product_id AND sm.warehouse_id = ?)";
            $bind[] = $warehouseId;
        }
        $purchases = $db->query("
            SELECT po.po_number, po.order_date, po.status, s.name AS supplier,
                   p.name AS product, poi.notes AS variant, poi.quantity AS qty,
                   COALESCE(poi.received_quantity, 0) AS received, $totalSql AS total
            FROM purchase_order_items poi
            JOIN purchase_orders po ON po.id = poi.purchase_order_id
            JOIN products p ON p.id = poi.product_id
            LEFT JOIN suppliers s ON s.id = po.supplier_id
            WHERE $where
            ORDER BY po.order_date DESC, po.id DESC
        ", $bind)->getResultArray();

        // STOK (posisi s/d tanggal akhir) dan MUTASI (dalam periode)
        $filter = '';
        $extra  = [];
        if ($productId) {
            $filter .= ' AND sm.product_id = ?';
            $extra[] = $productId;
        }
        if ($warehouseId) {
            $filter .= ' AND sm.warehouse_id = ?';
            $extra[] = $warehouseId;
        }
        $tglWib = "(sm.created_at AT TIME ZONE 'Asia/Jakarta')::date";

        $stocks = $db->query("
            SELECT COALESCE(w.name, '-') AS warehouse, p.name AS product, sm.variant,
                   SUM(sm.quantity_change) AS stok
            FROM stock_movements sm
            JOIN products p ON p.id = sm.product_id
            LEFT JOIN warehouses w ON w.id = sm.warehouse_id
            WHERE $tglWib <= ? $filter
            GROUP BY w.name, p.name, sm.variant
            ORDER BY stok, p.name
        ", array_merge([$to], $extra))->getResultArray();
$limit = $this->request->getGet('export') ? '' : 'LIMIT 500';
        $moves = $db->query("
            SELECT sm.created_at AT TIME ZONE 'Asia/Jakarta' AS waktu,
                   COALESCE(w.name, '-') AS warehouse, p.name AS product, sm.variant,
                   sm.movement_type, sm.quantity_change, sm.reason
            FROM stock_movements sm
            JOIN products p ON p.id = sm.product_id
            LEFT JOIN warehouses w ON w.id = sm.warehouse_id
            WHERE $tglWib BETWEEN ? AND ? $filter
            ORDER BY sm.id DESC
            $limit
        ", array_merge([$from, $to], $extra))->getResultArray();

        // RINGKASAN
        $validSales = array_filter($sales, static fn ($r) => $r['status'] !== 'Cancelled');
        $validBuys  = array_filter($purchases, static fn ($r) => ! in_array($r['status'], ['Cancelled', 'Rejected'], true));

        $top = [];
        foreach ($validSales as $r) {
            $top[$r['product']] ??= ['product' => $r['product'], 'qty' => 0, 'total' => 0];
            $top[$r['product']]['qty']   += $r['qty'];
            $top[$r['product']]['total'] += $r['total'];
        }
        usort($top, static fn ($a, $b) => $b['qty'] <=> $a['qty']);

        $perGudang = [];
        foreach ($stocks as $r) {
            $perGudang[$r['warehouse']] = ($perGudang[$r['warehouse']] ?? 0) + $r['stok'];
        }
        $export = $this->request->getGet('export');
        if (in_array($export, ['csv', 'pdf'], true) && in_array(session('role'), ['Manajer', 'Admin'], true)) {
            $laporan = [
                'penjualan' => ['Laporan Penjualan', ['No. SO', 'Tanggal', 'Customer', 'Produk', 'Qty', 'Nilai', 'Status'],
                    array_map(static fn ($r) => [$r['so_number'], $r['order_date'], $r['customer'],
                        trim($r['product'] . ' ' . $r['variant']), $r['qty'], (float) $r['total'], $r['status']], $sales)],
                'pembelian' => ['Laporan Pembelian', ['No. PO', 'Tanggal', 'Supplier', 'Produk', 'Qty', 'Diterima', 'Nilai', 'Status'],
                    array_map(static fn ($r) => [$r['po_number'], $r['order_date'], $r['supplier'],
                        trim($r['product'] . ' ' . $r['variant']), $r['qty'], $r['received'], (float) $r['total'], $r['status']], $purchases)],
                'stok' => ['Laporan Stok per ' . $to, ['Gudang', 'Produk', 'Varian', 'Stok'],
                    array_map(static fn ($r) => [$r['warehouse'], $r['product'], $r['variant'], $r['stok']], $stocks)],
                'mutasi' => ['Laporan Mutasi Stok', ['Waktu', 'Gudang', 'Produk', 'Varian', 'Tipe', 'Qty', 'Keterangan'],
                    array_map(static fn ($r) => [substr($r['waktu'], 0, 16), $r['warehouse'], $r['product'], $r['variant'],
                        $r['movement_type'], $r['quantity_change'], $r['reason']], $moves)],
                'terlaris' => ['10 Produk Terlaris', ['Produk', 'Qty', 'Nilai'],
                    array_map(static fn ($r) => [$r['product'], $r['qty'], $r['total']], array_slice($top, 0, 10))],
            ];
            $jenis = (string) $this->request->getGet('jenis');
            $jenis = isset($laporan[$jenis]) ? $jenis : 'penjualan';

            $filter = [];
            if ($warehouseId) {
                $filter[] = 'Gudang: ' . ($db->table('warehouses')->where('id', $warehouseId)->get()->getRowArray()['name'] ?? '-');
            }
            if ($productId) {
                $filter[] = 'Produk: ' . ($db->table('products')->where('id', $productId)->get()->getRowArray()['name'] ?? '-');
            }
            $periode = "Periode $from s/d $to" . ($filter ? ' | ' . implode(' | ', $filter) : '');

            return $this->unduh($export, "{$jenis}_{$from}_{$to}", $laporan[$jenis], $periode);
        }
        return view('manager/overview', [
            'title'        => 'Dashboard Manager',
            'from'         => $from,
            'to'           => $to,
            'product_id'   => $productId,
            'warehouse_id' => $warehouseId,
            'products'     => $db->query('SELECT id, name FROM products ORDER BY name')->getResultArray(),
            'warehouses'   => $db->query('SELECT id, name FROM warehouses ORDER BY name')->getResultArray(),
            'sales'        => $sales,
            'purchases'    => $purchases,
            'stocks'       => $stocks,
            'moves'        => $moves,
            'top'          => array_slice($top, 0, 10),
            'perGudang'    => $perGudang,
            'cards'        => [
                ['Nilai Penjualan', rupiah(array_sum(array_column($validSales, 'total'))), 'primary'],
                ['Nilai Pembelian', $totalSql === 'NULL' ? '-' : rupiah(array_sum(array_column($validBuys, 'total'))), 'success'],
                ['Qty Terjual (SO)', array_sum(array_column($validSales, 'qty')), 'warning'],
                ['Total Stok', array_sum($perGudang), 'danger'],
            ],
        ]);
    }

    private function tanggal(string $key): ?string
    {
        $v = (string) $this->request->getGet($key);
        $d = \DateTime::createFromFormat('Y-m-d', $v);

        return ($d && $d->format('Y-m-d') === $v) ? $v : null;
    }

        private function unduh(string $format, string $nama, array $laporan, string $periode)
    {
        [$judul, $kolom, $baris] = $laporan;

        if ($format === 'csv') {
            $f = fopen('php://temp', 'r+');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, $kolom, ';', '"', '');
            foreach ($baris as $b) {
                // Cegah teks dibaca sebagai rumus di Excel
                $b = array_map(static fn ($v) => ! is_numeric($v) && preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v, $b);
                fputcsv($f, $b, ';', '"', '');
            }
            rewind($f);

            return $this->response->download("$nama.csv", stream_get_contents($f));
        }

        $html = '<style>body{font-family:sans-serif;font-size:10px}table{width:100%;border-collapse:collapse}'
            . 'th,td{border:1px solid #999;padding:4px;text-align:left}th{background:#eee}</style>'
            . '<h2>' . esc($judul) . '</h2><p>' . esc($periode) . '</p><table><thead><tr>';
        foreach ($kolom as $k) {
            $html .= '<th>' . esc($k) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($baris as $b) {
            $html .= '<tr>';
            foreach ($b as $i => $v) {
                $v = $kolom[$i] === 'Nilai' ? rupiah($v) : (string) $v;
                $html .= '<td>' . esc($v) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        $pdf = new \Dompdf\Dompdf();
        $pdf->loadHtml($html);
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return $this->response->download("$nama.pdf", $pdf->output());
    }
}
<?php
$db    = db_connect();
$now   = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
$today = $now->format('Y-m-d');

// PO menunggu diterima
$po = $db->query("
    SELECT po.id, po.po_number, po.order_date, s.name AS supplier,
           SUM(GREATEST(poi.quantity - COALESCE(poi.received_quantity, 0), 0)) AS sisa
    FROM purchase_orders po
    JOIN purchase_order_items poi ON poi.purchase_order_id = po.id
    LEFT JOIN suppliers s ON s.id = po.supplier_id
    WHERE po.status IN ('Approved', 'Partially Received')
    GROUP BY po.id, s.name
    ORDER BY po.order_date, po.id
")->getResultArray();

// Stok per gudang, produk, varian
$stok = $db->query("
    SELECT w.name AS gudang, p.name AS produk, sm.product_id, sm.variant, SUM(sm.quantity_change) AS qty
    FROM stock_movements sm
    JOIN products p ON p.id = sm.product_id
    JOIN warehouses w ON w.id = sm.warehouse_id
    GROUP BY w.name, p.name, sm.product_id, sm.variant
    ORDER BY qty, p.name
")->getResultArray();

$peta = $perGudang = [];
foreach ($stok as $s) {
    $peta[$s['gudang']][$s['product_id'] . '|' . $s['variant']] = (int) $s['qty'];
    $perGudang[$s['gudang']] = ($perGudang[$s['gudang']] ?? 0) + (int) $s['qty'];
}
$menipis = array_filter($stok, static fn ($s) => $s['qty'] <= 10);

// SO Open + gudang yang bisa memenuhi semua itemnya
$so = [];
foreach ($db->query("
    SELECT so.id, so.so_number, so.order_date, c.name AS customer,
           soi.product_id, soi.variant, soi.quantity
    FROM sales_orders so
    JOIN sales_order_items soi ON soi.sales_order_id = so.id
    LEFT JOIN customers c ON c.id = so.customer_id
    WHERE so.status = 'Open'
    ORDER BY so.order_date, so.id
")->getResultArray() as $r) {
    $so[$r['id']] ??= $r + ['qty' => 0, 'butuh' => []];
    $key = $r['product_id'] . '|' . $r['variant'];
    $so[$r['id']]['qty'] += $r['quantity'];
    $so[$r['id']]['butuh'][$key] = ($so[$r['id']]['butuh'][$key] ?? 0) + $r['quantity'];
}
foreach ($so as &$o) {
    $o['gudang'] = [];
    foreach ($peta as $nama => $isi) {
        foreach ($o['butuh'] as $key => $jumlah) {
            if (($isi[$key] ?? 0) < $jumlah) {
                continue 2;
            }
        }
        $o['gudang'][] = $nama;
    }
}
unset($o);
$siap = count(array_filter($so, static fn ($o) => $o['gudang']));

// Jadwal pengiriman hari ini dan seterusnya
$jadwal = $db->query("
    SELECT d.delivery_number, d.delivery_date, d.notes, so.id AS so_id, so.so_number, c.name AS customer
    FROM deliveries d
    JOIN sales_orders so ON so.id = d.sales_order_id
    LEFT JOIN customers c ON c.id = so.customer_id
    WHERE d.delivery_date >= ? AND so.status <> 'Cancelled'
    ORDER BY d.delivery_date, d.id
", [$today])->getResultArray();

// Barang masuk dan keluar 7 hari terakhir
$mulai = (clone $now)->modify('-6 days');
$arus  = [];
for ($i = 0; $i < 7; $i++) {
    $arus[(clone $mulai)->modify("+$i days")->format('Y-m-d')] = ['IN' => 0, 'OUT' => 0];
}
foreach ($db->query("
    SELECT (created_at AT TIME ZONE 'Asia/Jakarta')::date AS tgl, movement_type, SUM(ABS(quantity_change)) AS qty
    FROM stock_movements
    WHERE movement_type IN ('IN', 'OUT')
      AND (created_at AT TIME ZONE 'Asia/Jakarta')::date >= ?
    GROUP BY 1, 2
", [$mulai->format('Y-m-d')])->getResultArray() as $r) {
    if (isset($arus[$r['tgl']])) {
        $arus[$r['tgl']][$r['movement_type']] = (int) $r['qty'];
    }
}

$cards = [
    ['PO Menunggu Diterima', count($po), 'bi-box-arrow-in-down', '#0d6efd'],
    ['SO Siap Dikirim', $siap . ' / ' . count($so), 'bi-truck', '#198754'],
    ['Jadwal Kirim', count($jadwal), 'bi-calendar-check', '#fd7e14'],
    ['Stok Menipis / Habis', count($menipis), 'bi-exclamation-triangle', '#dc3545'],
];
?>

<div class="row g-3 mb-3">
    <?php foreach ($cards as [$label, $nilai, $icon, $c]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100" style="border-left:5px solid <?= $c ?>">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div><div class="text-muted small"><?= $label ?></div><div class="fs-2 fw-bold"><?= $nilai ?></div></div>
                    <i class="bi <?= $icon ?> fs-2" style="color:<?= $c ?>"></i>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8"><div class="card h-100">
        <div class="card-header fw-semibold">Barang Masuk & Keluar (7 Hari)</div>
        <div class="card-body"><div style="position:relative;height:260px"><canvas id="chartArus"></canvas></div></div>
    </div></div>
    <div class="col-lg-4"><div class="card h-100">
        <div class="card-header fw-semibold">Stok per Gudang</div>
        <div class="card-body"><div style="position:relative;height:260px"><canvas id="chartStok"></canvas></div></div>
    </div></div>
</div>

<div class="card mb-3">
    <div class="card-header fw-semibold">SO Perlu Dikirim</div>
    <div class="table-responsive" style="max-height:360px">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>No. SO</th><th>Customer</th><th class="text-end">Qty</th><th>Stok Cukup di</th><th></th></tr></thead>
            <tbody>
                <?php if (! $so): ?><tr><td colspan="5" class="text-center text-muted">Tidak ada.</td></tr><?php endif; ?>
                <?php foreach ($so as $o): ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($o['so_number']) ?></td>
                        <td><?= esc($o['customer'] ?? '-') ?></td>
                        <td class="text-end"><?= $o['qty'] ?></td>
                        <td>
                            <?php foreach ($o['gudang'] as $g): ?><span class="badge bg-success me-1"><?= esc($g) ?></span><?php endforeach; ?>
                            <?php if (! $o['gudang']): ?><span class="badge bg-danger">Stok kurang</span><?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($o['gudang']): ?>
                                <a href="<?= site_url('sales/deliveries/create/' . $o['id']) ?>" class="btn btn-sm btn-success">Kirim</a>
                            <?php else: ?>
                                <a href="<?= site_url('sales/orders/' . $o['id']) ?>" class="btn btn-sm btn-outline-secondary">Detail</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header fw-semibold">PO Menunggu Diterima</div>
        <div class="table-responsive" style="max-height:320px"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>No. PO</th><th>Supplier</th><th class="text-end">Sisa</th><th></th></tr></thead>
            <tbody>
                <?php if (! $po): ?><tr><td colspan="4" class="text-center text-muted">Tidak ada.</td></tr><?php endif; ?>
                <?php foreach ($po as $p): ?>
                    <tr><td><?= esc($p['po_number']) ?></td><td><?= esc($p['supplier'] ?? '-') ?></td>
                        <td class="text-end"><?= (int) $p['sisa'] ?></td>
                        <td class="text-end"><a href="<?= site_url('inventory/gr/create/' . $p['id']) ?>" class="btn btn-sm btn-primary">Terima</a></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    </div></div>
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header fw-semibold">Jadwal Pengiriman</div>
        <div class="table-responsive" style="max-height:320px"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>Jadwal</th><th>No. DO</th><th>Customer</th></tr></thead>
            <tbody>
                <?php if (! $jadwal): ?><tr><td colspan="3" class="text-center text-muted">Tidak ada.</td></tr><?php endif; ?>
                <?php foreach ($jadwal as $j): ?>
                    <?php $jam = preg_match('/^Jam kirim: (\d{2}:\d{2})/', (string) $j['notes'], $m) ? $m[1] : ''; ?>
                    <tr><td><?= date('d/m/Y', strtotime($j['delivery_date'])) ?> <?= $jam ?>
                            <?php if ($j['delivery_date'] === $today): ?><span class="badge bg-warning text-dark">Hari ini</span><?php endif; ?></td>
                        <td><a href="<?= site_url('sales/orders/' . $j['so_id']) ?>"><?= esc($j['delivery_number']) ?></a></td>
                        <td><?= esc($j['customer'] ?? '-') ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    </div></div>
</div>

<div class="card">
    <div class="card-header fw-semibold">Stok Menipis / Habis (10 atau kurang)</div>
    <div class="table-responsive" style="max-height:320px"><table class="table table-sm mb-0">
        <thead><tr><th>Produk</th><th>Gudang</th><th class="text-end">Stok</th></tr></thead>
        <tbody>
            <?php if (! $menipis): ?><tr><td colspan="3" class="text-center text-muted">Stok aman.</td></tr><?php endif; ?>
            <?php foreach ($menipis as $s): ?>
                <tr><td><?= esc(trim($s['produk'] . ' ' . $s['variant'])) ?></td><td><?= esc($s['gudang']) ?></td>
                    <td class="text-end"><span class="badge <?= $s['qty'] <= 0 ? 'bg-danger' : 'bg-warning text-dark' ?>"><?= (int) $s['qty'] ?></span></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
new Chart(document.getElementById('chartArus'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_map(static fn ($t) => date('d/m', strtotime($t)), array_keys($arus))) ?>,
        datasets: [
            { label: 'Masuk', data: <?= json_encode(array_column($arus, 'IN')) ?>, backgroundColor: '#198754' },
            { label: 'Keluar', data: <?= json_encode(array_column($arus, 'OUT')) ?>, backgroundColor: '#cc3a66' }
        ]
    },
    options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
});
new Chart(document.getElementById('chartStok'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_keys($perGudang), JSON_HEX_TAG) ?>,
        datasets: [{ data: <?= json_encode(array_values($perGudang)) ?>, backgroundColor: ['#cc3a66', '#0d6efd', '#ffc107', '#198754'] }]
    },
    options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
});
</script>
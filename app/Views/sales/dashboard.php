<?php
$db    = db_connect();
$now   = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
$today = $now->format('Y-m-d');
$awal  = $now->format('Y-m-01');

// Ringkasan bulan ini
$ring = $db->query("
    SELECT COALESCE(SUM(soi.quantity * soi.unit_price), 0) AS nilai,
           COUNT(DISTINCT so.id) AS jml_so,
           COUNT(DISTINCT so.id) FILTER (WHERE so.status = 'Delivered') AS terkirim
    FROM sales_orders so
    JOIN sales_order_items soi ON soi.sales_order_id = so.id
    WHERE so.status <> 'Cancelled' AND so.order_date BETWEEN ? AND ?
", [$awal, $today])->getRowArray();

// Tren 14 hari
$mulai = (clone $now)->modify('-13 days');
$tren  = [];
for ($i = 0; $i < 14; $i++) {
    $tren[(clone $mulai)->modify("+$i days")->format('Y-m-d')] = 0;
}
foreach ($db->query("
    SELECT so.order_date AS tgl, SUM(soi.quantity * soi.unit_price) AS nilai
    FROM sales_orders so
    JOIN sales_order_items soi ON soi.sales_order_id = so.id
    WHERE so.status <> 'Cancelled' AND so.order_date BETWEEN ? AND ?
    GROUP BY so.order_date
", [$mulai->format('Y-m-d'), $today])->getResultArray() as $r) {
    $tren[$r['tgl']] = (float) $r['nilai'];
}

// Top produk dan customer bulan ini
$topProduk = $db->query("
    SELECT p.name, SUM(soi.quantity) AS qty
    FROM sales_orders so
    JOIN sales_order_items soi ON soi.sales_order_id = so.id
    JOIN products p ON p.id = soi.product_id
    WHERE so.status <> 'Cancelled' AND so.order_date BETWEEN ? AND ?
    GROUP BY p.name ORDER BY qty DESC LIMIT 5
", [$awal, $today])->getResultArray();

$topCust = $db->query("
    SELECT c.name, COUNT(DISTINCT so.id) AS jml, SUM(soi.quantity * soi.unit_price) AS nilai
    FROM sales_orders so
    JOIN sales_order_items soi ON soi.sales_order_id = so.id
    JOIN customers c ON c.id = so.customer_id
    WHERE so.status <> 'Cancelled' AND so.order_date BETWEEN ? AND ?
    GROUP BY c.name ORDER BY nilai DESC LIMIT 5
", [$awal, $today])->getResultArray();

// Stok per produk, varian, gudang
$peta = $stokTotal = [];
foreach ($db->query("
    SELECT sm.warehouse_id, sm.product_id, sm.variant, p.name AS produk, SUM(sm.quantity_change) AS qty
    FROM stock_movements sm
    JOIN products p ON p.id = sm.product_id
    WHERE sm.warehouse_id IS NOT NULL
    GROUP BY sm.warehouse_id, sm.product_id, sm.variant, p.name
")->getResultArray() as $s) {
    $key = $s['product_id'] . '|' . $s['variant'];
    $peta[$s['warehouse_id']][$key] = (int) $s['qty'];
    $stokTotal[$key] ??= ['nama' => trim($s['produk'] . ' ' . $s['variant']), 'qty' => 0];
    $stokTotal[$key]['qty'] += (int) $s['qty'];
}
uasort($stokTotal, static fn ($a, $b) => $a['qty'] <=> $b['qty']);

// SO Open: siap kirim jika ada satu gudang yang cukup untuk semua item
$open = [];
foreach ($db->query("
    SELECT so.id, so.so_number, so.order_date, c.name AS customer,
           soi.product_id, soi.variant, soi.quantity, soi.unit_price
    FROM sales_orders so
    JOIN sales_order_items soi ON soi.sales_order_id = so.id
    LEFT JOIN customers c ON c.id = so.customer_id
    WHERE so.status = 'Open'
    ORDER BY so.order_date, so.id
")->getResultArray() as $r) {
    $open[$r['id']] ??= $r + ['nilai' => 0, 'butuh' => []];
    $key = $r['product_id'] . '|' . $r['variant'];
    $open[$r['id']]['nilai'] += $r['quantity'] * $r['unit_price'];
    $open[$r['id']]['butuh'][$key] = ($open[$r['id']]['butuh'][$key] ?? 0) + $r['quantity'];
}
foreach ($open as &$o) {
    $o['siap'] = false;
    foreach ($peta as $isi) {
        foreach ($o['butuh'] as $key => $jumlah) {
            if (($isi[$key] ?? 0) < $jumlah) {
                continue 2;
            }
        }
        $o['siap'] = true;
        break;
    }
}
unset($o);

$batal = $db->query("
    SELECT so.id, so.so_number, so.cancel_reason, c.name AS customer
    FROM sales_orders so
    LEFT JOIN customers c ON c.id = so.customer_id
    WHERE so.status = 'Cancelled'
    ORDER BY so.cancelled_at DESC NULLS LAST LIMIT 5
")->getResultArray();

$rp    = static fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$cards = [
    ['Penjualan Bulan Ini', $rp($ring['nilai']), 'bi-cash-stack', '#cc3a66'],
    ['Jumlah SO Bulan Ini', (int) $ring['jml_so'], 'bi-receipt', '#0d6efd'],
    ['SO Delivered Bulan Ini', (int) $ring['terkirim'], 'bi-check-circle', '#198754'],
    ['SO Masih Open', count($open), 'bi-hourglass-split', '#fd7e14'],
];
?>


<style>
    .db-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
    .db-head-title { font-size: 15px; font-weight: 700; color: var(--text); }
    .db-head-sub { margin-top: 2px; font-size: 11.5px; color: var(--muted); }

    .db-btn-new {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 10px 18px; border-radius: 12px;
        color: #FFFFFF !important; background: var(--grad-brand);
        font-size: 12px; font-weight: 700; text-decoration: none;
        box-shadow: 0 6px 16px rgba(204, 58, 99, .25);
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .db-btn-new:hover { color: #FFFFFF !important; transform: translateY(-1px); box-shadow: 0 10px 22px rgba(204, 58, 99, .32); }
</style>

<div class="row g-3 mb-3">
    <?php foreach ($cards as [$label, $nilai, $icon, $c]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100" style="border-left:5px solid <?= $c ?>">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div><div class="text-muted small"><?= $label ?></div><div class="fs-4 fw-bold"><?= $nilai ?></div></div>
                    <i class="bi <?= $icon ?> fs-2" style="color:<?= $c ?>"></i>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8"><div class="card h-100">
        <div class="card-header fw-semibold">Tren Penjualan 14 Hari</div>
        <div class="card-body"><div style="position:relative;height:260px"><canvas id="chartTren"></canvas></div></div>
    </div></div>
    <div class="col-lg-4"><div class="card h-100">
        <div class="card-header fw-semibold">5 Produk Terlaris Bulan Ini</div>
        <div class="card-body"><div style="position:relative;height:260px"><canvas id="chartProduk"></canvas></div></div>
    </div></div>
</div>

<div class="card mb-3">
    <div class="card-header fw-semibold">SO Open</div>
    <div class="table-responsive" style="max-height:360px"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>No. SO</th><th>Tanggal</th><th>Customer</th><th class="text-end">Nilai</th><th>Stok</th></tr></thead>
        <tbody>
            <?php if (! $open): ?><tr><td colspan="5" class="text-center text-muted">Tidak ada.</td></tr><?php endif; ?>
            <?php foreach ($open as $o): ?>
                <tr>
                    <td><a href="<?= site_url('sales/orders/' . $o['id']) ?>"><?= esc($o['so_number']) ?></a></td>
                    <td><?= date('d/m/Y', strtotime($o['order_date'])) ?></td>
                    <td><?= esc($o['customer'] ?? '-') ?></td>
                    <td class="text-end"><?= $rp($o['nilai']) ?></td>
                    <td><span class="badge <?= $o['siap'] ? 'bg-success' : 'bg-danger' ?>"><?= $o['siap'] ? 'Siap dikirim' : 'Stok kurang' ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header fw-semibold">Top Customer Bulan Ini</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>Customer</th><th class="text-end">SO</th><th class="text-end">Nilai</th></tr></thead>
            <tbody>
                <?php if (! $topCust): ?><tr><td colspan="3" class="text-center text-muted">Belum ada.</td></tr><?php endif; ?>
                <?php foreach ($topCust as $c): ?>
                    <tr><td><?= esc($c['name']) ?></td><td class="text-end"><?= (int) $c['jml'] ?></td><td class="text-end"><?= $rp($c['nilai']) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    </div></div>
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header fw-semibold">SO Dibatalkan Terbaru</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>No. SO</th><th>Customer</th><th>Alasan</th></tr></thead>
            <tbody>
                <?php if (! $batal): ?><tr><td colspan="3" class="text-center text-muted">Tidak ada.</td></tr><?php endif; ?>
                <?php foreach ($batal as $b): ?>
                    <tr><td><a href="<?= site_url('sales/orders/' . $b['id']) ?>"><?= esc($b['so_number']) ?></a></td>
                        <td><?= esc($b['customer'] ?? '-') ?></td><td><?= esc($b['cancel_reason'] ?? '-') ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    </div></div>
</div>

<div class="card">
    <div class="card-header fw-semibold">Stok Tersedia (semua gudang)</div>
    <div class="table-responsive" style="max-height:320px"><table class="table table-sm mb-0">
        <thead><tr><th>Produk</th><th class="text-end">Stok</th></tr></thead>
        <tbody>
            <?php foreach ($stokTotal as $s): ?>
                <tr><td><?= esc($s['nama']) ?></td>
                    <td class="text-end"><span class="badge <?= $s['qty'] <= 0 ? 'bg-danger' : ($s['qty'] <= 10 ? 'bg-warning text-dark' : 'bg-success') ?>"><?= $s['qty'] ?></span></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
new Chart(document.getElementById('chartTren'), {
    type: 'line',
    data: {
        labels: <?= json_encode(array_map(static fn ($t) => date('d/m', strtotime($t)), array_keys($tren))) ?>,
        datasets: [{ label: 'Penjualan (Rp)', data: <?= json_encode(array_values($tren)) ?>,
            borderColor: '#cc3a66', backgroundColor: 'rgba(204,58,102,.15)', fill: true, tension: .3 }]
    },
    options: { maintainAspectRatio: false, plugins: { legend: { display: false } } }
});
new Chart(document.getElementById('chartProduk'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($topProduk, 'name'), JSON_HEX_TAG) ?>,
        datasets: [{ label: 'Qty', data: <?= json_encode(array_map('intval', array_column($topProduk, 'qty'))) ?>, backgroundColor: '#cc3a66' }]
    },
    options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } } }
});
</script>
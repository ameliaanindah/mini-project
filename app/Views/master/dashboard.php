<?php
$db    = db_connect();
$now   = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
$today = $now->format('Y-m-d');
$awal  = $now->format('Y-m-01');
$rp    = static fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');

// Ringkasan bulan ini
$nilai = static function (string $induk, string $item, string $fk) use ($db, $awal, $today) {
    return (float) $db->query("
        SELECT COALESCE(SUM(i.quantity * i.unit_price), 0) AS n
        FROM $induk h JOIN $item i ON i.$fk = h.id
        WHERE h.status NOT IN ('Cancelled', 'Rejected') AND h.order_date BETWEEN ? AND ?
    ", [$awal, $today])->getRowArray()['n'];
};
$jual    = $nilai('sales_orders', 'sales_order_items', 'sales_order_id');
$beli    = $nilai('purchase_orders', 'purchase_order_items', 'purchase_order_id');
$soOpen  = $db->table('sales_orders')->where('status', 'Open')->countAllResults();
$pending = $db->table('purchase_orders')->where('status', 'Pending')->countAllResults();

$ringkas = [
    ['Penjualan Bulan Ini', $rp($jual), 'bi-cash-stack', '#ff7aa8,#c92f6d', 'sales/orders'],
    ['Pembelian Bulan Ini', $rp($beli), 'bi-bag-check', '#4fb8ff,#4361ee', 'purchasing/orders'],
    ['SO Masih Open', $soOpen, 'bi-hourglass-split', '#3ddc97,#0f9b8e', 'sales/orders'],
    ['PO Menunggu Approval', $pending, 'bi-check2-square', '#ffbd4a,#f4682c', 'manager/approvals'],
];

// Data master
$master = [];
foreach ([
    ['Kategori', 'categories', 'bi-tags', '#c92f6d'], ['Produk', 'products', 'bi-box-seam', '#4361ee'],
    ['Supplier', 'suppliers', 'bi-truck', '#0f9b8e'], ['Customer', 'customers', 'bi-people', '#f4682c'],
    ['User', 'users', 'bi-person-gear', '#7b5cff'], ['Role', 'roles', 'bi-shield-lock', '#2d1b3d'],
] as [$label, $tabel, $icon, $warna]) {
    if (! $db->tableExists($tabel)) {
        continue;
    }
    $master[] = [$label, $tabel, $icon, $warna, $db->table($tabel)->countAllResults()];
}

// Tren 14 hari
$mulai = (clone $now)->modify('-13 days');
$hari  = [];
for ($i = 0; $i < 14; $i++) {
    $hari[] = (clone $mulai)->modify("+$i days")->format('Y-m-d');
}
$tren = static function (string $induk, string $item, string $fk) use ($db, $hari) {
    $data = array_fill_keys($hari, 0);
    foreach ($db->query("
        SELECT h.order_date AS tgl, SUM(i.quantity * i.unit_price) AS n
        FROM $induk h JOIN $item i ON i.$fk = h.id
        WHERE h.status NOT IN ('Cancelled', 'Rejected') AND h.order_date BETWEEN ? AND ?
        GROUP BY h.order_date
    ", [$hari[0], end($hari)])->getResultArray() as $r) {
        $data[$r['tgl']] = (float) $r['n'];
    }
    return array_values($data);
};
$trenJual = $tren('sales_orders', 'sales_order_items', 'sales_order_id');
$trenBeli = $tren('purchase_orders', 'purchase_order_items', 'purchase_order_id');

$statusSo = $db->query('SELECT status, COUNT(*) AS jml FROM sales_orders GROUP BY status ORDER BY status')->getResultArray();

$terbaru = $db->query("
    SELECT 'SO' AS jenis, so.id, so.so_number AS nomor, c.name AS pihak, so.status, so.created_at
    FROM sales_orders so LEFT JOIN customers c ON c.id = so.customer_id
    UNION ALL
    SELECT 'PO', po.id, po.po_number, s.name, po.status, po.created_at
    FROM purchase_orders po LEFT JOIN suppliers s ON s.id = po.supplier_id
    ORDER BY created_at DESC LIMIT 7
")->getResultArray();

$menipis = $db->query("
    SELECT p.name AS produk, sm.variant, w.name AS gudang, SUM(sm.quantity_change) AS stok
    FROM stock_movements sm
    JOIN products p ON p.id = sm.product_id
    JOIN warehouses w ON w.id = sm.warehouse_id
    GROUP BY p.name, sm.variant, w.name
    HAVING SUM(sm.quantity_change) <= 10
    ORDER BY stok, p.name LIMIT 7
")->getResultArray();

$warnaStatus = ['Open' => '#4361ee', 'Delivered' => '#0f9b8e', 'Received' => '#0f9b8e', 'Approved' => '#3aa7e8',
    'Pending' => '#f4a024', 'Partially Received' => '#7b5cff', 'Draft' => '#9aa0b5', 'Cancelled' => '#d9304f', 'Rejected' => '#f4682c'];
?>
<style>
.adm-stat { border: 0; color: #fff; transition: .25s; }
.adm-stat:hover { transform: translateY(-5px); color: #fff; }
.adm-master { transition: .25s; text-align: center; }
.adm-master:hover { transform: translateY(-5px); }
.adm-ikon { width: 46px; height: 46px; border-radius: 14px; display: inline-flex; align-items: center; justify-content: center; font-size: 20px; }
</style>

<div class="row g-3 mb-3">
    <?php foreach ($ringkas as [$label, $angka, $icon, $grad, $url]): ?>
        <div class="col-sm-6 col-xl-3">
            <a href="<?= site_url($url) ?>" class="card adm-stat h-100" style="background:linear-gradient(135deg,<?= $grad ?>)">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div><div><?= $label ?></div><div class="fs-4 fw-bold"><?= $angka ?></div></div>
                    <i class="bi <?= $icon ?> fs-1"></i>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <?php foreach ($master as [$label, $tabel, $icon, $warna, $jml]): ?>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="<?= site_url('master/' . $tabel) ?>" class="card adm-master h-100 text-reset">
                <div class="card-body">
                    <span class="adm-ikon" style="background:<?= $warna ?>1f;color:<?= $warna ?>"><i class="bi <?= $icon ?>"></i></span>
                    <div class="fs-4 fw-bold mt-2"><?= $jml ?></div>
                    <div class="text-muted small">Kelola <?= $label ?></div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-8"><div class="card h-100">
        <div class="card-header">Penjualan vs Pembelian (14 Hari)</div>
        <div class="card-body"><div style="position:relative;height:290px"><canvas id="admTren"></canvas></div></div>
    </div></div>
    <div class="col-xl-4"><div class="card h-100">
        <div class="card-header">Status Sales Order</div>
        <div class="card-body"><div style="position:relative;height:290px"><canvas id="admStatus"></canvas></div></div>
    </div></div>
</div>

<div class="row g-3">
    <div class="col-xl-7"><div class="card h-100">
        <div class="card-header">Transaksi Terbaru</div>
        <div class="table-responsive"><table class="table table-hover mb-0">
            <thead><tr><th>Nomor</th><th>Customer / Supplier</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($terbaru as $t): ?>
                    <tr>
                        <td><a href="<?= site_url(($t['jenis'] === 'SO' ? 'sales/orders/' : 'purchasing/orders/') . $t['id']) ?>"><?= esc($t['nomor']) ?></a></td>
                        <td><?= esc($t['pihak'] ?? '-') ?></td>
                        <td><span class="badge" style="background:<?= $warnaStatus[$t['status']] ?? '#6c757d' ?>"><?= esc($t['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    </div></div>
    <div class="col-xl-5"><div class="card h-100">
        <div class="card-header">Stok Menipis</div>
        <div class="card-body">
            <?php if (! $menipis): ?><div class="text-center text-muted">Stok aman.</div><?php endif; ?>
            <?php foreach ($menipis as $m): ?>
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <div><div><?= esc(trim($m['produk'] . ' ' . $m['variant'])) ?></div><small class="text-muted"><?= esc($m['gudang']) ?></small></div>
                    <span class="badge <?= $m['stok'] <= 0 ? 'bg-danger' : 'bg-warning text-dark' ?>"><?= (int) $m['stok'] ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
Chart.defaults.font.family = 'Poppins';
new Chart(document.getElementById('admTren'), {
    type: 'line',
    data: {
        labels: <?= json_encode(array_map(static fn ($d) => date('d/m', strtotime($d)), $hari)) ?>,
        datasets: [
            { label: 'Penjualan', data: <?= json_encode($trenJual) ?>, borderColor: '#d6457a', backgroundColor: 'rgba(214,69,122,.18)', fill: true, tension: .35 },
            { label: 'Pembelian', data: <?= json_encode($trenBeli) ?>, borderColor: '#4361ee', backgroundColor: 'rgba(67,97,238,.15)', fill: true, tension: .35 }
        ]
    },
    options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
        plugins: { legend: { position: 'bottom' } },
        scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return (v / 1000000).toLocaleString('id-ID') + ' jt'; } } } } }
});
new Chart(document.getElementById('admStatus'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($statusSo, 'status'), JSON_HEX_TAG) ?>,
        datasets: [{ data: <?= json_encode(array_map('intval', array_column($statusSo, 'jml'))) ?>,
            backgroundColor: <?= json_encode(array_map(static fn ($s) => $warnaStatus[$s['status']] ?? '#6c757d', $statusSo)) ?>, hoverOffset: 10 }]
    },
    options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom' } } }
});
</script>
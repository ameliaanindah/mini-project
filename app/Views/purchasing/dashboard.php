<?php
$db = db_connect();

$statusPO = $db->query('SELECT status, COUNT(*) AS jml FROM purchase_orders GROUP BY status ORDER BY status')->getResultArray();
$perluPO  = array_values(array_filter(\App\Libraries\StockShortage::all(), static fn ($s) => $s['need_po'] > 0));
usort($perluPO, static fn ($a, $b) => $b['need_po'] <=> $a['need_po']);

// Nomor SO per produk + varian
$soMap = [];
foreach ($db->query("
    SELECT soi.product_id, soi.variant,
           STRING_AGG(DISTINCT so.so_number::text, ', ') AS so_list
    FROM sales_order_items soi
    JOIN sales_orders so ON so.id = soi.sales_order_id
    WHERE so.status = 'Open'
    GROUP BY soi.product_id, soi.variant
")->getResultArray() as $r) {
    $soMap[$r['product_id'] . '|' . $r['variant']] = $r['so_list'];
}

$pending = $db->query("
    SELECT po.id, po.po_number, po.order_date, po.status, s.name AS supplier,
           SUM(poi.quantity) AS total,
           SUM(LEAST(COALESCE(poi.received_quantity, 0), poi.quantity)) AS diterima
    FROM purchase_orders po
    JOIN purchase_order_items poi ON poi.purchase_order_id = po.id
    LEFT JOIN suppliers s ON s.id = po.supplier_id
    WHERE po.status IN ('Approved', 'Partially Received')
    GROUP BY po.id, s.name
    ORDER BY po.order_date, po.id
")->getResultArray();

$jml   = array_column($statusPO, 'jml', 'status');
$cards = [
    ['Produk Perlu PO', count($perluPO), 'bi-exclamation-triangle', '#dc3545'],
    ['Total Qty Perlu PO', array_sum(array_column($perluPO, 'need_po')), 'bi-cart-plus', '#fd7e14'],
    ['PO Menunggu Barang', count($pending), 'bi-truck', '#0d6efd'],
    ['PO Sudah Diterima', (int) ($jml['Received'] ?? 0), 'bi-check-circle', '#198754'],
];

$warna = [
    'Draft' => '#adb5bd', 'Submitted' => '#ffc107', 'Approved' => '#0d6efd',
    'Partially Received' => '#6f42c1', 'Received' => '#198754',
    'Rejected' => '#fd7e14', 'Cancelled' => '#dc3545',
];
$warnaStatus = array_map(static fn ($s) => $warna[$s['status']] ?? '#6c757d', $statusPO);
$grafik      = array_slice($perluPO, 0, 10);
?>
<?php
// Batas stok menipis (dipakai jika produk tidak punya kolom stok minimum)
$batasDefault = 10;

$batasSql = (string) $batasDefault;
foreach (['min_stock', 'minimum_stock', 'reorder_level'] as $kolom) {
    if ($db->fieldExists($kolom, 'products')) {
        $batasSql = "COALESCE(p.$kolom, $batasDefault)";
        break;
    }
}

$menipis = $db->query("
    SELECT p.name AS produk, sm.variant, w.name AS gudang,
           SUM(sm.quantity_change) AS stok, $batasSql AS batas
    FROM stock_movements sm
    JOIN products p ON p.id = sm.product_id
    JOIN warehouses w ON w.id = sm.warehouse_id
    GROUP BY p.id, p.name, sm.variant, w.name
    HAVING SUM(sm.quantity_change) <= $batasSql
    ORDER BY stok, p.name
")->getResultArray();
?>

<?php if ($menipis): ?>
    <div class="alert alert-warning shadow-sm mb-3" style="border-left: 5px solid #ffc107">
        <div class="d-flex justify-content-between align-items-center" data-bs-toggle="collapse"
             data-bs-target="#stokMenipis" style="cursor:pointer">
            <div>
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <b><?= count($menipis) ?> stok menipis atau habis.</b>
                <u class="small">Klik untuk lihat detail</u>
            </div>
            <i class="bi bi-chevron-down"></i>
        </div>
        <div class="collapse mt-3" id="stokMenipis">
            <div class="table-responsive bg-white rounded border" style="max-height:300px">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Produk</th><th>Gudang</th><th class="text-end">Stok</th><th class="text-end">Batas</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($menipis as $m): ?>
                            <tr>
                                <td><?= esc(trim($m['produk'] . ' ' . $m['variant'])) ?></td>
                                <td><?= esc($m['gudang']) ?></td>
                                <td class="text-end fw-bold"><?= (int) $m['stok'] ?></td>
                                <td class="text-end"><?= (int) $m['batas'] ?></td>
                                <td>
                                    <?php if ($m['stok'] <= 0): ?>
                                        <span class="badge bg-danger">Habis</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Menipis</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
<div class="row g-3 mb-3">
    <?php foreach ($cards as [$label, $nilai, $icon, $c]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100" style="border-left: 5px solid <?= $c ?>">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small"><?= $label ?></div>
                        <div class="fs-2 fw-bold"><?= $nilai ?></div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:52px;height:52px;background:<?= $c ?>1a;color:<?= $c ?>">
                        <i class="bi <?= $icon ?> fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header fw-semibold">Status Purchase Order</div>
            <div class="card-body"><div style="position:relative;height:280px"><canvas id="chartStatus"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header fw-semibold">Kekurangan Stok (10 Teratas)</div>
            <div class="card-body">
                <?php if ($grafik): ?>
                    <div style="position:relative;height:280px"><canvas id="chartKurang"></canvas></div>
                <?php else: ?>
                    <div class="text-center text-muted py-5">Semua kebutuhan sudah aman.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <b>Perlu Dibuatkan PO <span class="badge bg-danger ms-1"><?= count($perluPO) ?></span></b>
        <a href="<?= site_url('purchasing/orders/new') ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Buat PO</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Produk</th><th>No. SO</th><th class="text-end">Kurang</th><th class="text-end">Dalam PO</th><th class="text-end">Perlu PO</th></tr></thead>
            <tbody>
                <?php if (! $perluPO): ?><tr><td colspan="5" class="text-center text-muted py-4">Tidak ada.</td></tr><?php endif; ?>
                <?php foreach ($perluPO as $r): ?>
                    <?php $list = $soMap[$r['product_id'] . '|' . $r['variant']] ?? ''; ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($r['product_name']) ?>
                            <?php if (! empty($r['variant'])): ?><span class="badge bg-light text-dark border ms-1"><?= esc($r['variant']) ?></span><?php endif; ?>
                        </td>
                        <td class="small text-muted"><?= esc($list ?: '-') ?></td>
                        <td class="text-end"><?= $r['shortage'] ?></td>
                        <td class="text-end"><?= $r['incoming'] ?></td>
                        <td class="text-end"><span class="badge bg-danger fs-6"><?= $r['need_po'] ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><b>PO Belum Diterima Lengkap <span class="badge bg-primary ms-1"><?= count($pending) ?></span></b></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>No. PO</th><th>Supplier</th><th>Tanggal</th><th>Status</th><th style="width:30%">Progres Penerimaan</th></tr></thead>
            <tbody>
                <?php if (! $pending): ?><tr><td colspan="5" class="text-center text-muted py-4">Tidak ada.</td></tr><?php endif; ?>
                <?php foreach ($pending as $p): ?>
                    <?php $persen = $p['total'] > 0 ? round($p['diterima'] / $p['total'] * 100) : 0; ?>
                    <tr>
                        <td><a class="fw-semibold" href="<?= site_url('purchasing/orders/' . $p['id']) ?>"><?= esc($p['po_number']) ?></a></td>
                        <td><?= esc($p['supplier'] ?? '-') ?></td>
                        <td><?= date('d/m/Y', strtotime($p['order_date'])) ?></td>
                        <td><span class="badge" style="background:<?= $warna[$p['status']] ?? '#6c757d' ?>"><?= esc($p['status']) ?></span></td>
                        <td>
                            <div class="progress" style="height:8px"><div class="progress-bar bg-success" style="width:<?= $persen ?>%"></div></div>
                            <small class="text-muted"><?= (int) $p['diterima'] ?> dari <?= (int) $p['total'] ?> (<?= $persen ?>%)</small>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
new Chart(document.getElementById('chartStatus'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($statusPO, 'status'), JSON_HEX_TAG) ?>,
        datasets: [{
            data: <?= json_encode(array_map('intval', array_column($statusPO, 'jml'))) ?>,
            backgroundColor: <?= json_encode($warnaStatus) ?>
        }]
    },
    options: { maintainAspectRatio: false, cutout: '65%', plugins: { legend: { position: 'bottom' } } }
});

var kurang = document.getElementById('chartKurang');
if (kurang) {
    new Chart(kurang, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_map(static fn ($r) => trim($r['product_name'] . ' ' . $r['variant']), $grafik), JSON_HEX_TAG) ?>,
            datasets: [
                { label: 'Perlu PO', data: <?= json_encode(array_column($grafik, 'need_po')) ?>, backgroundColor: '#cc3a66' },
                { label: 'Dalam PO', data: <?= json_encode(array_column($grafik, 'incoming')) ?>, backgroundColor: '#f4b6c8' }
            ]
        },
        options: {
            indexAxis: 'y', maintainAspectRatio: false,
            scales: { x: { stacked: true, ticks: { precision: 0 } }, y: { stacked: true } },
            plugins: { legend: { position: 'bottom' } }
        }
    });
}
</script>
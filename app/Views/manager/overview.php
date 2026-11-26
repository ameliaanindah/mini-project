<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$now   = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
$today = $now->format('Y-m-d');
$cepat = [
    'Hari ini'  => $today,
    '7 hari'    => (clone $now)->modify('-6 days')->format('Y-m-d'),
    'Bulan ini' => $now->format('Y-m-01'),
];

$validSales = array_filter($sales, static fn ($r) => $r['status'] !== 'Cancelled');
$validBuys  = array_filter($purchases, static fn ($r) => ! in_array($r['status'], ['Cancelled', 'Rejected'], true));

// Tren harian
$jual = $beli = [];
foreach ($validSales as $r) { $jual[$r['order_date']] = ($jual[$r['order_date']] ?? 0) + $r['total']; }
foreach ($validBuys as $r)  { $beli[$r['order_date']] = ($beli[$r['order_date']] ?? 0) + (float) $r['total']; }
$hari = array_unique(array_merge(array_keys($jual), array_keys($beli)));
if ((new DateTime($from))->diff(new DateTime($to))->days <= 92) {
    for ($d = new DateTime($from); $d->format('Y-m-d') <= $to; $d->modify('+1 day')) { $hari[] = $d->format('Y-m-d'); }
}
$hari = array_unique($hari);
sort($hari);

$gaya = [
    ['grad-pink', 'bi-cash-stack', count(array_unique(array_column($validSales, 'so_number'))) . ' Sales Order'],
    ['grad-blue', 'bi-bag-check', count(array_unique(array_column($validBuys, 'po_number'))) . ' Purchase Order'],
    ['grad-green', 'bi-graph-up-arrow', 'Termasuk SO yang masih Open'],
    ['grad-orange', 'bi-boxes', 'Posisi s/d ' . date('d/m/Y', strtotime($to))],
];
$maxQty = $top ? max(1, max(array_column($top, 'qty'))) : 1;
?>

<form method="get" action="<?= site_url('manager/overview') ?>" class="card card-body mb-3">
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?php foreach ($cepat as $label => $dari): ?>
            <a class="btn btn-sm <?= $from === $dari && $to === $today ? 'btn-primary' : 'btn-light' ?>"
               href="<?= site_url('manager/overview') . '?' . http_build_query(['from' => $dari, 'to' => $today, 'warehouse_id' => $warehouse_id ?: '', 'product_id' => $product_id ?: '']) ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>
    <div class="row g-2 align-items-end">
        <div class="col-sm-6 col-xl-2"><label class="form-label">Dari</label>
            <input type="date" name="from" value="<?= esc($from) ?>" class="form-control"></div>
        <div class="col-sm-6 col-xl-2"><label class="form-label">Sampai</label>
            <input type="date" name="to" value="<?= esc($to) ?>" class="form-control"></div>
        <div class="col-sm-6 col-xl-3"><label class="form-label">Gudang</label>
            <select name="warehouse_id" class="form-select">
                <option value="">Semua gudang</option>
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= $w['id'] ?>" <?= $warehouse_id === (int) $w['id'] ? 'selected' : '' ?>><?= esc($w['name']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-sm-6 col-xl-3"><label class="form-label">Produk</label>
            <select name="product_id" class="form-select">
                <option value="">Semua produk</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $product_id === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-xl-2 d-flex gap-2">
            <button class="btn btn-primary flex-fill">Filter</button>
            <a href="<?= site_url('manager/overview') ?>" class="btn btn-light">Reset</a>
        </div>
    </div>
    <hr class="text-muted">
    <div class="d-flex flex-wrap gap-2 justify-content-end align-items-center">
        <span class="text-muted"><i class="bi bi-download me-1"></i>Export</span>
        <select name="jenis" class="form-select w-auto">
            <option value="penjualan">Penjualan</option>
            <option value="pembelian">Pembelian</option>
            <option value="stok">Stok</option>
            <option value="mutasi">Mutasi Stok</option>
            <option value="terlaris">10 Produk Terlaris</option>
        </select>
        <button name="export" value="csv" class="btn btn-success">CSV</button>
        <button name="export" value="pdf" class="btn btn-danger">PDF</button>
    </div>
</form>

<div class="row g-3 mb-3">
    <?php foreach ($cards as $i => [$label, $value]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card grad <?= $gaya[$i][0] ?> h-100"><div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div><?= esc($label) ?></div><div class="angka"><?= esc($value) ?></div></div>
                    <i class="bi <?= $gaya[$i][1] ?> ikon"></i>
                </div>
                <small><?= esc($gaya[$i][2]) ?></small>
            </div></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-8"><div class="card h-100">
        <div class="card-header">Tren Penjualan vs Pembelian</div>
        <div class="card-body"><div style="position:relative;height:300px"><canvas id="chartTren"></canvas></div></div>
    </div></div>
    <div class="col-xl-4"><div class="card h-100">
        <div class="card-header">Stok per Gudang</div>
        <div class="card-body"><div style="position:relative;height:300px"><canvas id="chartGudang"></canvas></div></div>
    </div></div>
</div>

<div class="card mb-3">
    <div class="card-header">10 Produk Terlaris</div>
    <div class="card-body">
        <?php if (! $top): ?><div class="text-center text-muted">Tidak ada data.</div><?php endif; ?>
        <div class="row g-3">
            <?php foreach ($top as $i => $t): ?>
                <div class="col-lg-6">
                    <div class="d-flex justify-content-between mb-1">
                        <span><b><?= $i + 1 ?>.</b> <?= esc($t['product']) ?></span>
                        <span class="text-nowrap"><b><?= $t['qty'] ?></b> <small class="text-muted">· <?= rupiah($t['total']) ?></small></span>
                    </div>
                    <div class="bar"><span style="width:<?= round($t['qty'] / $maxQty * 100) ?>%"></span></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php
// Tiap sel: [teks, nilai untuk urut]
$tgl = static fn ($v, $f = 'd/m/Y') => [date($f, strtotime($v)), $v];
$t   = static fn ($v) => [(string) $v, (string) $v];
$rp  = static fn ($v) => [$v === null ? '-' : rupiah($v), (float) $v];
$tabs = [
    'sales' => ['Penjualan', ['No. SO', 'Tanggal', 'Customer', 'Produk', 'Qty', 'Nilai', 'Status'],
        array_map(static fn ($r) => [$t($r['so_number']), $tgl($r['order_date']), $t($r['customer']),
            $t(trim($r['product'] . ' ' . $r['variant'])), $t($r['qty']), $rp($r['total']), $t($r['status'])], $sales)],
    'buy' => ['Pembelian', ['No. PO', 'Tanggal', 'Supplier', 'Produk', 'Qty', 'Diterima', 'Nilai', 'Status'],
        array_map(static fn ($r) => [$t($r['po_number']), $tgl($r['order_date']), $t($r['supplier']),
            $t(trim($r['product'] . ' ' . $r['variant'])), $t($r['qty']), $t($r['received']), $rp($r['total']), $t($r['status'])], $purchases)],
    'stock' => ['Stok', ['Gudang', 'Produk', 'Varian', 'Stok'],
        array_map(static fn ($r) => [$t($r['warehouse']), $t($r['product']), $t($r['variant'] ?: '-'), $t($r['stok'])], $stocks)],
    'moves' => ['Mutasi Stok', ['Waktu', 'Gudang', 'Produk', 'Varian', 'Tipe', 'Qty', 'Keterangan'],
        array_map(static fn ($r) => [$tgl($r['waktu'], 'd/m/Y H:i'), $t($r['warehouse']), $t($r['product']), $t($r['variant'] ?: '-'),
            $t($r['movement_type']), $t($r['quantity_change']), $t($r['reason'])], $moves)],
];
$badge = ['Open' => 'bg-primary', 'Delivered' => 'bg-success', 'Received' => 'bg-success', 'Approved' => 'bg-info text-dark',
    'Pending' => 'bg-warning text-dark', 'Partially Received' => 'bg-warning text-dark', 'Draft' => 'bg-secondary',
    'Cancelled' => 'bg-danger', 'Rejected' => 'bg-danger', 'IN' => 'bg-success', 'OUT' => 'bg-danger', 'ADJUST' => 'bg-secondary'];
?>
<div class="card">
    <div class="card-header">
        <ul class="nav nav-pills gap-1">
            <?php foreach ($tabs as $key => $tab): ?>
                <li class="nav-item"><button type="button" class="nav-link <?= $key === 'sales' ? 'active' : '' ?>"
                    data-bs-toggle="tab" data-bs-target="#tab-<?= $key ?>"><?= $tab[0] ?> (<?= count($tab[2]) ?>)</button></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="card-body tab-content">
        <?php foreach ($tabs as $key => [$label, $heads, $rows]): ?>
            <div class="tab-pane fade <?= $key === 'sales' ? 'show active' : '' ?> tabel-pintar" id="tab-<?= $key ?>">
                <input type="search" class="form-control mb-3 cari" style="max-width:320px" placeholder="Cari di <?= $label ?>...">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><?php foreach ($heads as $h): ?><th class="urut"><?= $h ?></th><?php endforeach; ?></tr></thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <tr class="data">
                                    <?php foreach ($row as $i => [$teks, $nilai]): ?>
                                        <td data-v="<?= esc((string) $nilai, 'attr') ?>">
                                            <?php if (in_array($heads[$i], ['Status', 'Tipe'], true)): ?>
                                                <span class="badge <?= $badge[$teks] ?? 'bg-secondary' ?>"><?= esc($teks) ?></span>
                                            <?php else: ?><?= esc($teks) ?><?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="kosong" hidden><td colspan="<?= count($heads) ?>" class="text-center text-muted py-4">Tidak ada data.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <small class="text-muted info"></small>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-light prev">Sebelumnya</button>
                        <button type="button" class="btn btn-sm btn-light next">Berikutnya</button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
Chart.defaults.font.family = 'Poppins';

var ctx = document.getElementById('chartTren').getContext('2d');
function gradasi(warna) {
    var g = ctx.createLinearGradient(0, 0, 0, 300);
    g.addColorStop(0, warna + '88');
    g.addColorStop(1, warna + '00');
    return g;
}
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_map(static fn ($d) => date('d/m', strtotime($d)), $hari)) ?>,
        datasets: [
            { label: 'Penjualan', data: <?= json_encode(array_map(static fn ($d) => (float) ($jual[$d] ?? 0), $hari)) ?>,
              borderColor: '#d6457a', backgroundColor: gradasi('#d6457a'), fill: true, tension: .35 },
            { label: 'Pembelian', data: <?= json_encode(array_map(static fn ($d) => (float) ($beli[$d] ?? 0), $hari)) ?>,
              borderColor: '#3a8ee8', backgroundColor: gradasi('#3a8ee8'), fill: true, tension: .35 }
        ]
    },
    options: {
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { position: 'bottom' },
            tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': Rp ' + c.parsed.y.toLocaleString('id-ID'); } } }
        },
        scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return (v / 1000000).toLocaleString('id-ID') + ' jt'; } } } }
    }
});

new Chart(document.getElementById('chartGudang'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_keys($perGudang), JSON_HEX_TAG) ?>,
        datasets: [{ data: <?= json_encode(array_values($perGudang)) ?>,
            backgroundColor: ['#d6457a', '#3a8ee8', '#2bbf91', '#ffa83d'], hoverOffset: 10 }]
    },
    options: { maintainAspectRatio: false, cutout: '70%', plugins: { legend: { position: 'bottom' } } }
});

// Cari, urutkan, dan halaman tabel
document.querySelectorAll('.tabel-pintar').forEach(function (box) {
    var body = box.querySelector('tbody'), rows = Array.from(body.querySelectorAll('tr.data'));
    var kosong = body.querySelector('.kosong'), cari = box.querySelector('.cari');
    var prev = box.querySelector('.prev'), next = box.querySelector('.next');
    var page = 0, size = 10, hasil = rows, arah = 1;

    function tampil() {
        var q = cari.value.toLowerCase();
        hasil = rows.filter(function (r) { return r.textContent.toLowerCase().includes(q); });
        var total = Math.max(1, Math.ceil(hasil.length / size));
        page = Math.min(page, total - 1);
        rows.forEach(function (r) { r.hidden = true; });
        hasil.slice(page * size, (page + 1) * size).forEach(function (r) { r.hidden = false; });
        kosong.hidden = hasil.length > 0;
        box.querySelector('.info').textContent = hasil.length + ' data · halaman ' + (page + 1) + ' dari ' + total;
        prev.disabled = page === 0;
        next.disabled = page >= total - 1;
    }

    cari.addEventListener('input', function () { page = 0; tampil(); });
    prev.addEventListener('click', function () { page--; tampil(); });
    next.addEventListener('click', function () { page++; tampil(); });
    box.querySelectorAll('th.urut').forEach(function (th, i) {
        th.addEventListener('click', function () {
            arah = -arah;
            rows.sort(function (a, b) {
                return arah * a.cells[i].dataset.v.localeCompare(b.cells[i].dataset.v, 'id', { numeric: true });
            });
            rows.forEach(function (r) { body.insertBefore(r, kosong); });
            page = 0;
            tampil();
        });
    });
    tampil();
});
</script>
<?= $this->endSection() ?>
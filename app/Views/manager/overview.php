<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<form method="get" action="<?= site_url('manager/overview') ?>" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-2"><label class="form-label">Dari</label>
            <input type="date" name="from" value="<?= esc($from) ?>" class="form-control"></div>
        <div class="col-md-2"><label class="form-label">Sampai</label>
            <input type="date" name="to" value="<?= esc($to) ?>" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Gudang</label>
            <select name="warehouse_id" class="form-select">
                <option value="">Semua gudang</option>
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= $w['id'] ?>" <?= $warehouse_id === (int) $w['id'] ? 'selected' : '' ?>><?= esc($w['name']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-3"><label class="form-label">Produk</label>
            <select name="product_id" class="form-select">
                <option value="">Semua produk</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $product_id === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary">Filter</button>
            <a href="<?= site_url('manager/overview') ?>" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="row g-3 mb-3">
    <?php foreach ($cards as [$label, $value, $color]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card text-bg-<?= $color ?> h-100"><div class="card-body">
                <div class="fs-4 fw-bold"><?= esc($value) ?></div>
                <div><?= esc($label) ?></div>
            </div></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header fw-semibold">10 Produk Terlaris</div>
            <div class="card-body"><canvas id="chartTop"></canvas></div>
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead><tr><th>#</th><th>Produk</th><th class="text-end">Qty</th><th class="text-end">Nilai</th></tr></thead>
                    <tbody>
                        <?php if (! $top): ?><tr><td colspan="4" class="text-center text-muted">Tidak ada data.</td></tr><?php endif; ?>
                        <?php foreach ($top as $i => $t): ?>
                            <tr><td><?= $i + 1 ?></td><td><?= esc($t['product']) ?></td>
                                <td class="text-end"><?= $t['qty'] ?></td><td class="text-end"><?= rupiah($t['total']) ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header fw-semibold">Stok per Gudang</div>
            <div class="card-body"><canvas id="chartGudang"></canvas></div>
        </div>
    </div>
</div>

<?php
$tabs = [
    'sales' => ['Penjualan', ['No. SO', 'Tanggal', 'Customer', 'Produk', 'Qty', 'Nilai', 'Status'],
        array_map(static fn ($r) => [$r['so_number'], date('d/m/Y', strtotime($r['order_date'])), $r['customer'],
            trim($r['product'] . ' ' . $r['variant']), $r['qty'], rupiah($r['total']), $r['status']], $sales)],
    'buy' => ['Pembelian', ['No. PO', 'Tanggal', 'Supplier', 'Produk', 'Qty', 'Diterima', 'Nilai', 'Status'],
        array_map(static fn ($r) => [$r['po_number'], date('d/m/Y', strtotime($r['order_date'])), $r['supplier'],
            trim($r['product'] . ' ' . $r['variant']), $r['qty'], $r['received'],
            $r['total'] === null ? '-' : rupiah($r['total']), $r['status']], $purchases)],
    'stock' => ['Stok', ['Gudang', 'Produk', 'Varian', 'Stok'],
        array_map(static fn ($r) => [$r['warehouse'], $r['product'], $r['variant'], $r['stok']], $stocks)],
    'moves' => ['Mutasi Stok', ['Waktu', 'Gudang', 'Produk', 'Varian', 'Tipe', 'Qty', 'Keterangan'],
        array_map(static fn ($r) => [date('d/m/Y H:i', strtotime($r['waktu'])), $r['warehouse'], $r['product'],
            $r['variant'], $r['movement_type'], $r['quantity_change'], $r['reason']], $moves)],
];
?>
<div class="card">
    <div class="card-header">
        <ul class="nav nav-pills">
            <?php foreach ($tabs as $key => $t): ?>
                <li class="nav-item">
                    <button class="nav-link <?= $key === 'sales' ? 'active' : '' ?>" data-bs-toggle="tab"
                            data-bs-target="#tab-<?= $key ?>" type="button"><?= $t[0] ?> (<?= count($t[2]) ?>)</button>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="card-body tab-content">
        <?php foreach ($tabs as $key => [$label, $heads, $rows]): ?>
            <div class="tab-pane fade <?= $key === 'sales' ? 'show active' : '' ?>" id="tab-<?= $key ?>">
                <input type="search" class="form-control mb-2 cari" placeholder="Cari di <?= $label ?>...">
                <div class="table-responsive" style="max-height: 450px">
                    <table class="table table-sm table-bordered table-hover mb-0">
                        <thead class="table-light"><tr>
                            <?php foreach ($heads as $h): ?><th><?= $h ?></th><?php endforeach; ?>
                        </tr></thead>
                        <tbody>
                            <?php if (! $rows): ?><tr><td colspan="<?= count($heads) ?>" class="text-center text-muted">Tidak ada data.</td></tr><?php endif; ?>
                            <?php foreach ($rows as $row): ?>
                                <tr><?php foreach ($row as $cell): ?><td><?= esc((string) $cell) ?></td><?php endforeach; ?></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
new Chart(document.getElementById('chartTop'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($top, 'product'), JSON_HEX_TAG) ?>,
        datasets: [{ label: 'Qty', data: <?= json_encode(array_column($top, 'qty')) ?>, backgroundColor: '#cc3a66' }]
    },
    options: { indexAxis: 'y', plugins: { legend: { display: false } } }
});
new Chart(document.getElementById('chartGudang'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_keys($perGudang), JSON_HEX_TAG) ?>,
        datasets: [{ data: <?= json_encode(array_values($perGudang)) ?> }]
    }
});
document.querySelectorAll('.cari').forEach(function (input) {
    input.addEventListener('input', function () {
        var q = input.value.toLowerCase();
        input.parentElement.querySelectorAll('tbody tr').forEach(function (tr) {
            tr.hidden = !tr.textContent.toLowerCase().includes(q);
        });
    });
});
</script>
<?= $this->endSection() ?>
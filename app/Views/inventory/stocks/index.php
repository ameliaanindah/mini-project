<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $rows = $rows ?? [];

    /*
     * Status stok:
     *  habis    : stok 0 atau kurang
     *  perlu-po : stok <= minimal (kuning, wajib PO)
     *  berlebih : stok > maksimal
     *  aman     : lainnya
     * Min dan max hanya dipakai kalau controller mengirimnya.
     */
    $statusOf = static function (array $r): string {
        $stock = (int) $r['current_stock'];
        $min   = isset($r['min_stock']) ? (int) $r['min_stock'] : null;
        $max   = isset($r['max_stock']) && (int) $r['max_stock'] > 0 ? (int) $r['max_stock'] : null;

        if ($stock <= 0) return 'habis';
        if ($min !== null && $min > 0 && $stock <= $min) return 'perlu-po';
        if ($max !== null && $stock > $max) return 'berlebih';
        return 'aman';
    };

    $labels = [
        'habis'    => 'Habis',
        'perlu-po' => 'Perlu PO',
        'berlebih' => 'Berlebih',
        'aman'     => 'Aman',
    ];

    $totalUnit  = 0;
    $cntHabis   = 0;
    $cntPerluPo = 0;
    foreach ($rows as $r) {
        $totalUnit += (int) $r['current_stock'];
        $s = $statusOf($r);
        if ($s === 'habis')    $cntHabis++;
        if ($s === 'perlu-po') $cntPerluPo++;
    }
?>

<style>
    .st-filter { padding: 18px 20px; margin-bottom: 16px; }
    .st-filter-row { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; }
    .st-filter-row > .st-field { flex: 1 1 260px; max-width: 360px; }
    .st-filter-row > .st-field-search { flex: 2 1 280px; max-width: 480px; }
    .st-filter-row .btn { min-width: 96px; }

    .st-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 16px; }
    .st-stat { padding: 16px 18px; background: #fff; border: 1px solid var(--border); border-radius: 16px; box-shadow: var(--shadow); }
    .st-stat-label { font-size: 10px; font-weight: 700; letter-spacing: .8px; text-transform: uppercase; color: var(--muted); }
    .st-stat-value { margin-top: 4px; font-size: 22px; font-weight: 700; color: var(--text); }
    .st-stat.is-red .st-stat-value { color: #C2344F; }
    .st-stat.is-amber .st-stat-value { color: #A8660F; }

    .st-card-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }

    .st-code { font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 10.5px; color: var(--primary-dark); font-weight: 600; }
    .st-name { margin-top: 2px; font-weight: 600; color: var(--text); }
    .st-cat { margin-top: 2px; font-size: 10.5px; color: var(--muted); }

    .st-wh { display: inline-block; padding: 4px 10px; border-radius: 999px; background: #F4F5F9; color: var(--text-2); font-size: 10.5px; font-weight: 600; }

    .st-qty { font-size: 14px; font-weight: 700; color: #1F8A5B; }
    .st-qty.is-habis { color: #C2344F; }
    .st-qty.is-perlu-po { color: #A8660F; }
    .st-qty.is-berlebih { color: #3979C6; }
    .st-unit { font-size: 10.5px; font-weight: 500; color: var(--muted); margin-left: 3px; }
    .st-bar { margin-top: 6px; height: 6px; width: 100%; max-width: 140px; margin-left: auto; border-radius: 999px; background: #EEF0F5; overflow: hidden; }
    .st-bar span { display: block; height: 100%; border-radius: 999px; background: var(--grad-accent); }
    .st-range { margin-top: 4px; font-size: 10px; color: var(--muted); }

    /* Baris yang butuh perhatian diberi latar */
    .st-row-warn > td { background: #FFFBEA !important; }
    .st-row-habis > td { background: #FFF5F6 !important; }

    .st-status { display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px; font-size: 10.5px; font-weight: 600; white-space: nowrap; }
    .st-status::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .st-status.is-habis { color: #9B2C45; background: #FDECEF; }
    .st-status.is-perlu-po { color: #7A4A06; background: #FFD98A; box-shadow: inset 0 0 0 1px #F5C35B; }
    .st-status.is-aman { color: #1C6B4B; background: #E3F5EC; }
    .st-status.is-berlebih { color: #2A4F8F; background: #E4EEFC; }

    .st-empty { padding: 44px 20px; text-align: center; color: var(--muted); font-size: 12px; }

    @media (max-width: 991.98px) {
        .st-hide-md { display: none; }
        .st-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 575.98px) {
        .st-stats { gap: 10px; }
        .st-stat-value { font-size: 18px; }
    }
</style>

<!-- FILTER -->
<form method="get" action="<?= site_url('inventory/stocks') ?>" class="card st-filter">
    <div class="st-filter-row">
        <div class="st-field">
            <label class="form-label">Gudang</label>
            <select name="warehouse_id" class="form-select" onchange="this.form.submit()">
                <option value="">Semua gudang</option>
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= $w['id'] ?>" <?= (string) $warehouseId === (string) $w['id'] ? 'selected' : '' ?>>
                        <?= esc($w['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="st-field-search">
            <label class="form-label">Cari produk</label>
            <input type="search" id="stk-search" class="form-control" placeholder="Kode, nama produk, atau kategori">
        </div>
        <div>
            <a href="<?= site_url('inventory/stocks') ?>" class="btn btn-light">Reset</a>
        </div>
    </div>
</form>

<!-- RINGKASAN -->
<div class="st-stats">
    <div class="st-stat">
        <div class="st-stat-label">Baris Stok</div>
        <div class="st-stat-value"><?= count($rows) ?></div>
    </div>
    <div class="st-stat">
        <div class="st-stat-label">Total Unit</div>
        <div class="st-stat-value"><?= number_format($totalUnit) ?></div>
    </div>
    <div class="st-stat is-red">
        <div class="st-stat-label">Habis</div>
        <div class="st-stat-value"><?= $cntHabis ?></div>
    </div>
    <div class="st-stat is-amber">
        <div class="st-stat-label">Perlu PO</div>
        <div class="st-stat-value"><?= $cntPerluPo ?></div>
    </div>
</div>

<!-- TABEL -->
<div class="card">
    <div class="card-header">
        <div class="st-card-head">
            <span>Posisi Stok Saat Ini</span>
            <span class="badge bg-secondary">Read-Only</span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th class="st-hide-md">Gudang</th>
                    <th class="text-end">Stok Tersedia</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="stk-body">
                <?php if (empty($rows)): ?>
                    <tr><td colspan="4" class="st-empty">Belum ada data stok untuk filter ini.</td></tr>
                <?php endif; ?>

                <?php foreach ($rows as $r): ?>
                    <?php
                        $s      = $statusOf($r);
                        $stock  = (int) $r['current_stock'];
                        $min    = isset($r['min_stock']) ? (int) $r['min_stock'] : null;
                        $max    = isset($r['max_stock']) && (int) $r['max_stock'] > 0 ? (int) $r['max_stock'] : null;
                        $pct    = $max ? min(100, round($stock / $max * 100)) : null;
                        $unit   = $r['unit_name'] ?? '';
                        $cat    = $r['category_name'] ?? '';
                        $search = strtolower(trim($r['product_code'] . ' ' . $r['product_name'] . ' ' . $r['warehouse_name'] . ' ' . $cat));

                        $rowClass = match ($s) {
                            'habis'    => 'st-row-habis',
                            'perlu-po' => 'st-row-warn',
                            default    => '',
                        };
                    ?>
                    <tr class="<?= $rowClass ?>" data-row data-search="<?= esc($search) ?>">
                        <td>
                            <div class="st-code"><?= esc($r['product_code']) ?></div>
                            <div class="st-name"><?= esc($r['product_name']) ?></div>
                            <?php if ($cat !== ''): ?>
                                <div class="st-cat"><?= esc($cat) ?></div>
                            <?php endif; ?>
                        </td>

                        <td class="st-hide-md">
                            <span class="st-wh"><?= esc($r['warehouse_name']) ?></span>
                        </td>

                        <td class="text-end">
                            <div class="st-qty is-<?= $s ?>">
                                <?= number_format($stock) ?>
                                <?php if ($unit !== ''): ?><span class="st-unit"><?= esc($unit) ?></span><?php endif; ?>
                            </div>
                            <?php if ($pct !== null): ?>
                                <div class="st-bar"><span style="width: <?= $pct ?>%"></span></div>
                            <?php endif; ?>
                            <?php if ($min !== null || $max !== null): ?>
                                <div class="st-range">Min <?= $min ?? '-' ?> &middot; Max <?= $max ?? '-' ?></div>
                            <?php endif; ?>
                        </td>

                        <td>
                            <span class="st-status is-<?= $s ?>"><?= $labels[$s] ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('stk-search');
    if (!input) return;
    input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase();
        document.querySelectorAll('#stk-body tr[data-row]').forEach(function (tr) {
            tr.style.display = tr.dataset.search.indexOf(q) !== -1 ? '' : 'none';
        });
    });
});
</script>

<?= $this->endSection() ?>

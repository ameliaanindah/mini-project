<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
    $rows = $rows ?? [];

    // Ringkasan dari hasil yang tampil
    $sumIn  = 0;
    $sumOut = 0;
    foreach ($rows as $row) {
        $q = (int) $row['qty_in_out'];
        if ($q > 0) {
            $sumIn += $q;
        } else {
            $sumOut += abs($q);
        }
    }
?>

<style>
    .mv-filter { padding: 18px 20px; margin-bottom: 16px; }
    .mv-actions { display: flex; gap: 8px; }
    .mv-actions .btn { flex: 1; }

    .mv-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-bottom: 16px; }
    .mv-stat { padding: 16px 18px; background: #fff; border: 1px solid var(--border); border-radius: 16px; box-shadow: var(--shadow); }
    .mv-stat-label { font-size: 10px; font-weight: 700; letter-spacing: .8px; text-transform: uppercase; color: var(--muted); }
    .mv-stat-value { margin-top: 4px; font-size: 22px; font-weight: 700; color: var(--text); }
    .mv-stat.is-in .mv-stat-value { color: #1F8A5B; }
    .mv-stat.is-out .mv-stat-value { color: #C2344F; }

    .mv-card-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
    .mv-count { font-size: 11px; color: var(--muted); font-weight: 500; }

    .mv-prod { font-weight: 600; color: var(--text); }
    .mv-variant { margin-top: 2px; font-size: 10.5px; color: var(--muted); }
    .mv-time { margin-top: 2px; font-size: 10.5px; color: var(--muted); }

    .mv-wh { display: inline-block; padding: 4px 10px; border-radius: 999px; background: #F4F5F9; color: var(--text-2); font-size: 10.5px; font-weight: 600; }

    .mv-qty { font-size: 13px; font-weight: 700; }
    .mv-in { color: #1F8A5B; }
    .mv-out { color: #C2344F; }
    .mv-zero { color: #C3C8D2; }
    .mv-saldo { font-weight: 700; color: var(--text); background: #FAFBFD; }
    .mv-muted { color: var(--muted); }

    .mv-type { display: inline-flex; padding: 4px 10px; border-radius: 999px; font-size: 10.5px; font-weight: 600; }
    .mv-type.is-in { background: #E3F5EC; color: #1C6B4B; }
    .mv-type.is-out { background: #FDECEF; color: #9B2C45; }
    .mv-type.is-neutral { background: #EEF0F5; color: #4A5263; }
    .mv-type.is-warn { background: #FFF3D6; color: #8A5A0B; }

    .mv-ref { margin-top: 5px; font-size: 10.5px; font-weight: 600; color: var(--primary-dark); }
    .mv-reason { margin-top: 2px; font-size: 10.5px; color: var(--muted); }

    .mv-empty { padding: 44px 20px; text-align: center; color: var(--muted); font-size: 12px; }

    @media (max-width: 991.98px) {
        .mv-hide-md { display: none; }
    }
    @media (max-width: 575.98px) {
        .mv-stats { grid-template-columns: 1fr; }
        .mv-filter .col-md-2,
        .mv-filter .col-md-3 { width: 100%; }
    }
</style>

<form method="get" action="<?= site_url('inventory/movements') ?>" class="card mv-filter">
    <div class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label">Dari Tanggal</label>
            <input type="date" name="from" value="<?= esc($from) ?>" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label">Sampai Tanggal</label>
            <input type="date" name="to" value="<?= esc($to) ?>" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label">Produk</label>
            <select name="product_id" class="form-select">
                <option value="">Semua produk</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $product_id === (int) $p['id'] ? 'selected' : '' ?>>
                        <?= esc($p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Gudang</label>
            <select name="warehouse_id" class="form-select">
                <option value="">Semua gudang</option>
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= $w['id'] ?>" <?= $warehouse_id === (int) $w['id'] ? 'selected' : '' ?>>
                        <?= esc($w['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <div class="mv-actions">
                <button class="btn btn-primary">Filter Data</button>
                <a href="<?= site_url('inventory/movements') ?>" class="btn btn-light">Reset</a>
            </div>
        </div>
    </div>
</form>

<div class="mv-stats">
    <div class="mv-stat">
        <div class="mv-stat-label">Jumlah Transaksi</div>
        <div class="mv-stat-value"><?= count($rows) ?></div>
    </div>
    <div class="mv-stat is-in">
        <div class="mv-stat-label">Total Masuk (IN)</div>
        <div class="mv-stat-value">+<?= number_format($sumIn) ?></div>
    </div>
    <div class="mv-stat is-out">
        <div class="mv-stat-label">Total Keluar (OUT)</div>
        <div class="mv-stat-value">-<?= number_format($sumOut) ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="mv-card-head">
            <span>Buku Besar Mutasi Stok</span>
            <span class="mv-count"><?= count($rows) ?> baris</span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Produk</th>
                    <th class="mv-hide-md">Gudang</th>
                    <th class="text-end mv-hide-md">Stok Awal</th>
                    <th class="text-end">Masuk (IN)</th>
                    <th class="text-end">Keluar (OUT)</th>
                    <th class="text-end">Saldo Akhir</th>
                    <th>Keterangan / Referensi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="8" class="mv-empty">Tidak ada data mutasi untuk filter ini.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($rows as $r): ?>
                    <?php
                    // Tentukan apakah ini IN atau OUT
                    $isIn = $r['qty_in_out'] > 0;
                    $qty  = abs((int) $r['qty_in_out']);

                    // Format keterangan
                    $jenis = match ($r['reference_type']) {
                        'OPENING_BALANCE' => 'Stok Awal Produk',
                        'GOODS_RECEIPT' => 'Penerimaan Barang',
                        'DELIVERY'      => $isIn ? 'Batal Pengiriman' : 'Pengiriman',
                        'sales_order'   => $isIn ? 'Lepas Pesanan SO' : 'Pesanan SO',
                        default         => str_starts_with((string) $r['reason'], 'Batal') ? 'Batal DO' : 'Koreksi Stok',
                    };

                    // Warna label jenis
                    $tone = match (true) {
                        $isIn && in_array($jenis, ['Penerimaan Barang', 'Lepas Pesanan SO', 'Batal Pengiriman', 'Batal DO'], true) => 'is-in',
                        ! $isIn && in_array($jenis, ['Pengiriman', 'Pesanan SO'], true) => 'is-out',
                        $jenis === 'Stok Awal Produk' => 'is-neutral',
                        default => 'is-warn',
                    };

                    // Referensi dokumen
                    $ref = array_filter([$r['delivery_number'], $r['so_delivery'], $r['so_number']]);
                    if (! $ref) {
                        preg_match_all('/(?:PO|SO|DLV)-\d{6}-\d{4}/', (string) $r['reason'], $m);
                        $ref = $m[0];
                    }

                    $variant = trim((string) ($r['variant'] ?? ''));
                    ?>
                    <tr>
                        <td>
                            <div><?= date('d/m/Y', strtotime($r['waktu'])) ?></div>
                            <div class="mv-time"><?= date('H:i', strtotime($r['waktu'])) ?></div>
                        </td>

                        <td>
                            <div class="mv-prod"><?= esc($r['produk']) ?></div>
                            <?php if ($variant !== ''): ?>
                                <div class="mv-variant"><?= esc($variant) ?></div>
                            <?php endif; ?>
                        </td>

                        <td class="mv-hide-md">
                            <span class="mv-wh"><?= esc($r['gudang'] ?? '-') ?></span>
                        </td>

                        <td class="text-end mv-muted mv-hide-md">
                            <?= number_format((int) $r['stok_awal']) ?>
                        </td>

                        <td class="text-end">
                            <?php if ($isIn): ?>
                                <span class="mv-qty mv-in">+<?= number_format($qty) ?></span>
                            <?php else: ?>
                                <span class="mv-zero">-</span>
                            <?php endif; ?>
                        </td>

                        <td class="text-end">
                            <?php if (! $isIn): ?>
                                <span class="mv-qty mv-out">-<?= number_format($qty) ?></span>
                            <?php else: ?>
                                <span class="mv-zero">-</span>
                            <?php endif; ?>
                        </td>

                        <td class="text-end mv-saldo">
                            <?= number_format((int) $r['saldo']) ?>
                        </td>

                        <td>
                            <span class="mv-type <?= $tone ?>"><?= esc($jenis) ?></span>
                            <div class="mv-ref"><?= esc(implode(' / ', $ref) ?: '-') ?></div>
                            <?php if (! empty($r['reason'])): ?>
                                <div class="mv-reason"><?= esc($r['reason']) ?></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $rows  = $rows ?? [];
    $today = strtotime('today');
    $search = $search ?? '';

    $cntAll    = count($rows);
    $cntOpen   = count(array_filter($rows, static fn ($r) => $r['status'] === 'Open'));
    $cntCancel = count(array_filter($rows, static fn ($r) => $r['status'] === 'Cancelled'));
    $cntToday  = count(array_filter($rows, static fn ($r) => date('Y-m-d', strtotime($r['order_date'])) === date('Y-m-d')));

    $hasFilter = $search !== '' || ! empty($productId) || ! empty($warehouseId);

    // Label waktu relatif: Hari ini, Kemarin, atau N hari lalu
    $relDay = static function (string $date) use ($today): string {
        $d = (int) floor(($today - strtotime(date('Y-m-d', strtotime($date)))) / 86400);
        return match (true) {
            $d === 0 => 'Hari ini',
            $d === 1 => 'Kemarin',
            $d > 1   => $d . ' hari lalu',
            default  => 'Mendatang',
        };
    };
?>

<style>
    /* ===== Ringkasan ===== */
    .so-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 16px; }
    .so-stat { padding: 16px 18px; background: #fff; border: 1px solid var(--border); border-radius: 16px; box-shadow: var(--shadow); }
    .so-stat-label { font-size: 10px; font-weight: 700; letter-spacing: .8px; text-transform: uppercase; color: var(--muted); }
    .so-stat-value { margin-top: 4px; font-size: 22px; font-weight: 700; color: var(--text); }
    .so-stat.is-green .so-stat-value { color: #1F8A5B; }
    .so-stat.is-red .so-stat-value { color: #C2344F; }

    /* ===== Filter ===== */
    .so-filter { padding: 18px 20px; margin-bottom: 16px; }
    .so-filter-row { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; }
    .so-filter-row > .so-field { flex: 1 1 200px; }
    .so-filter-row > .so-field-search { flex: 2 1 280px; }
    .so-filter-actions { display: flex; gap: 8px; }
    .so-filter-actions .btn { min-width: 96px; }
    .so-active-filter { margin-top: 12px; font-size: 11px; color: var(--muted); }

    /* ===== Card list ===== */
    .so-list-head { padding: 18px 20px; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; border-bottom: 1px solid var(--border); }
    .so-list-title { margin: 0; font-size: 14px; font-weight: 700; color: var(--text); }
    .so-list-sub { margin: 3px 0 0; font-size: 11px; color: var(--muted); }
    .so-count { font-size: 11px; color: var(--muted); }

    /* Chip status */
    .so-chips { display: flex; flex-wrap: wrap; gap: 8px; padding: 14px 20px; border-bottom: 1px solid var(--border); }
    .so-chip { border: 1px solid var(--border-strong); background: #fff; color: var(--text-2); border-radius: 999px; padding: 6px 14px; font-size: 11px; font-weight: 600; cursor: pointer; transition: all .15s ease; }
    .so-chip:hover { border-color: #F0C3D2; color: var(--primary-dark); }
    .so-chip.is-active { color: #fff; background: var(--grad-brand); border-color: transparent; box-shadow: 0 4px 12px rgba(204, 58, 99, .22); }
    .so-chip-count { margin-left: 6px; opacity: .75; }

    /* Tabel */
    .so-no { font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 11.5px; font-weight: 700; color: var(--primary-dark); text-decoration: none; }
    .so-no:hover { text-decoration: underline; color: var(--primary); }
    .so-date { font-weight: 600; color: var(--text); }
    .so-rel { margin-top: 2px; font-size: 10.5px; color: var(--muted); }
    .so-cust { display: flex; align-items: center; gap: 10px; }
    .so-avatar { width: 32px; height: 32px; flex-shrink: 0; display: grid; place-items: center; border-radius: 10px; background: var(--grad-soft); color: var(--primary-dark); font-size: 12px; font-weight: 700; }
    .so-cust-name { font-weight: 600; color: var(--text); }
    .so-meta { margin-top: 2px; font-size: 10.5px; color: var(--muted); }

    .so-status { display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px; font-size: 10.5px; font-weight: 600; white-space: nowrap; }
    .so-status::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .so-status.is-open { color: #1C6B4B; background: #E3F5EC; }
    .so-status.is-cancel { color: #9B2C45; background: #FDECEF; }
    .so-status.is-other { color: #4A5263; background: #EEF0F5; }

    .so-detail { min-width: 84px; }

    .so-empty { padding: 44px 20px; text-align: center; }
    .so-empty-icon { width: 54px; height: 54px; margin: 0 auto 12px; display: grid; place-items: center; border-radius: 16px; background: var(--grad-soft); color: var(--primary); font-size: 22px; }
    .so-empty p { margin: 0 0 14px; font-size: 12px; color: var(--muted); }

    .so-list-foot { padding: 12px 20px; font-size: 11px; color: var(--muted); border-top: 1px solid var(--border); }

    @media (max-width: 991.98px) {
        .so-hide-md { display: none; }
        .so-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 575.98px) {
        .so-stats { gap: 10px; }
        .so-stat-value { font-size: 18px; }
        .so-filter-actions { width: 100%; }
        .so-filter-actions .btn { flex: 1; }
    }
</style>

<!-- FLASH -->
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success mb-3"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<!-- RINGKASAN -->
<div class="so-stats">
    <div class="so-stat">
        <div class="so-stat-label">Total SO</div>
        <div class="so-stat-value"><?= $cntAll ?></div>
    </div>
    <div class="so-stat is-green">
        <div class="so-stat-label">Open</div>
        <div class="so-stat-value"><?= $cntOpen ?></div>
    </div>
    <div class="so-stat is-red">
        <div class="so-stat-label">Dibatalkan</div>
        <div class="so-stat-value"><?= $cntCancel ?></div>
    </div>
    <div class="so-stat">
        <div class="so-stat-label">Dibuat Hari Ini</div>
        <div class="so-stat-value"><?= $cntToday ?></div>
    </div>
</div>

<!-- FILTER -->
<form method="get" action="<?= site_url('sales/orders') ?>" class="card so-filter">
    <div class="so-filter-row">
        <div class="so-field-search so-field">
            <label class="form-label">Cari Sales Order</label>
            <input type="text" name="q" value="<?= esc($search) ?>" class="form-control"
                   placeholder="Nomor SO atau nama customer">
        </div>

        <div class="so-field">
            <label class="form-label">Produk</label>
            <select name="product_id" class="form-select">
                <option value="">Semua produk</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= esc($p['product_id']) ?>"
                            <?= $productId == $p['product_id'] ? 'selected' : '' ?>>
                        <?= esc($p['code'] . ' - ' . $p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="so-field">
            <label class="form-label">Gudang</label>
            <select name="warehouse_id" class="form-select">
                <option value="">Semua gudang</option>
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= esc($w['id']) ?>"
                            <?= $warehouseId == $w['id'] ? 'selected' : '' ?>>
                        <?= esc($w['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="so-filter-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($hasFilter): ?>
                <a href="<?= site_url('sales/orders') ?>" class="btn btn-light">Reset</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($hasFilter): ?>
        <div class="so-active-filter">
            Menampilkan hasil dengan filter aktif. Tekan Reset untuk melihat semua SO.
        </div>
    <?php endif; ?>
</form>

<!-- DAFTAR -->
<div class="card">
    <div class="so-list-head">
        <div>
            <h6 class="so-list-title">Daftar Sales Order</h6>
            <p class="so-list-sub">Pantau pesanan penjualan dan statusnya.</p>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="so-count"><span id="so-visible"><?= $cntAll ?></span> SO ditampilkan</span>
            <a href="<?= site_url('sales/orders/new') ?>" class="btn btn-primary">+ Buat SO</a>
        </div>
    </div>

    <!-- Chip filter status (di sisi browser) -->
    <div class="so-chips">
        <button type="button" class="so-chip is-active" data-filter="all">
            Semua <span class="so-chip-count"><?= $cntAll ?></span>
        </button>
        <button type="button" class="so-chip" data-filter="Open">
            Open <span class="so-chip-count"><?= $cntOpen ?></span>
        </button>
        <button type="button" class="so-chip" data-filter="Cancelled">
            Dibatalkan <span class="so-chip-count"><?= $cntCancel ?></span>
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>No. SO</th>
                    <th>Tanggal Order</th>
                    <th>Customer</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody id="so-body">
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="5">
                            <div class="so-empty">
                                <div class="so-empty-icon"><?= $hasFilter ? '🔍' : '🧾' ?></div>
                                <p>
                                    <?= $hasFilter
                                        ? 'Tidak ada SO yang cocok dengan filter ini.'
                                        : 'Belum ada Sales Order. Mulai dengan membuat SO pertama.' ?>
                                </p>
                                <?php if ($hasFilter): ?>
                                    <a href="<?= site_url('sales/orders') ?>" class="btn btn-light">Reset filter</a>
                                <?php else: ?>
                                    <a href="<?= site_url('sales/orders/new') ?>" class="btn btn-primary">+ Buat SO</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($rows as $r): ?>
                    <?php
                        $customer = $r['customer_name'] ?? '-';
                        $cls      = match ($r['status']) {
    'Open'      => 'is-open',
    'Cancelled' => 'is-cancel',
    default     => 'is-other',
};
                        $qty      = $r['total_qty'] ?? null;
                        $amount   = $r['total_amount'] ?? null;
                    ?>
                    <tr data-row data-status="<?= esc($r['status']) ?>">
                        <td>
                            <a href="<?= site_url('sales/orders/' . $r['id']) ?>" class="so-no">
                                <?= esc($r['so_number']) ?>
                            </a>
                        </td>

                        <td>
                            <div class="so-date"><?= date('d/m/Y', strtotime($r['order_date'])) ?></div>
                            <div class="so-rel"><?= $relDay($r['order_date']) ?></div>
                        </td>

                        <td>
                            <div class="so-cust">
                                <span class="so-avatar"><?= esc(mb_strtoupper(mb_substr($customer, 0, 1))) ?></span>
                                <div>
                                    <div class="so-cust-name"><?= esc($customer) ?></div>
                                    <?php if ($qty !== null || $amount !== null): ?>
                                        <div class="so-meta">
                                            <?php if ($qty !== null): ?>Qty <?= number_format((int) $qty) ?><?php endif; ?>
                                            <?php if ($qty !== null && $amount !== null): ?> &middot; <?php endif; ?>
                                            <?php if ($amount !== null): ?>Rp <?= number_format((float) $amount, 0, ',', '.') ?><?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>

                        <td>
                            <span class="so-status <?= $cls ?>"><?= esc($r['status']) ?></span>
                        </td>

                        <td class="text-end">
                            <a href="<?= site_url('sales/orders/' . $r['id']) ?>"
                               class="btn btn-sm btn-outline-primary so-detail">
                                Detail
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (! empty($rows)): ?>
        <div class="so-list-foot">
            Klik nomor SO atau tombol Detail untuk melihat item dan pengiriman.
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var chips  = document.querySelectorAll('.so-chip');
    var rowsEl = document.querySelectorAll('#so-body tr[data-row]');
    var counter = document.getElementById('so-visible');

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            chips.forEach(function (c) { c.classList.remove('is-active'); });
            chip.classList.add('is-active');

            var f = chip.dataset.filter;
            var visible = 0;
            rowsEl.forEach(function (tr) {
                var show = f === 'all' || tr.dataset.status === f;
                tr.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            if (counter) counter.textContent = visible;
        });
    });
});
</script>

<?= $this->endSection() ?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
    $isOpen   = ($status === 'Open');
    $rows     = $rows ?? [];
    $total    = count($rows);
    $totalQty = array_sum(array_map(static fn ($r) => (int) $r['total_qty'], $rows));
?>

<style>
    .dl-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 18px; }
    .dl-tabs { display: inline-flex; gap: 4px; padding: 4px; background: #fff; border: 1px solid var(--border); border-radius: 14px; box-shadow: var(--shadow); }
    .dl-tab { display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border-radius: 10px; font-size: 12px; font-weight: 600; color: var(--text-2); }
    .dl-tab:hover { color: var(--primary-dark); background: var(--primary-soft); }
    .dl-tab.is-active { color: #fff; background: var(--grad-brand); box-shadow: 0 6px 14px rgba(204, 58, 99, .25); }
    .dl-count { min-width: 22px; padding: 1px 7px; border-radius: 999px; font-size: 10px; text-align: center; background: rgba(255, 255, 255, .25); }
    .dl-summary { font-size: 12px; color: var(--muted); }
    .dl-summary strong { color: var(--text); }

    .dl-dest { display: flex; align-items: center; gap: 10px; }
    .dl-avatar { width: 32px; height: 32px; flex-shrink: 0; display: grid; place-items: center; border-radius: 10px; background: var(--grad-soft); color: var(--primary-dark); font-size: 12px; font-weight: 700; }
    .dl-name { font-weight: 600; color: var(--text); }
    .dl-items { margin-top: 3px; font-size: 10.5px; color: var(--muted); }

    .dl-ref { font-weight: 700; color: var(--primary-dark); letter-spacing: .2px; }
    .dl-qty { font-size: 13px; font-weight: 700; color: var(--text); }

    .dl-status { display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px; font-size: 10.5px; font-weight: 600; }
    .dl-status::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .dl-status.is-wait { color: #8A5A0B; background: #FFF3D6; }
    .dl-status.is-done { color: #1C6B4B; background: #E3F5EC; }

    .dl-btn { min-width: 110px; }

    .dl-empty { padding: 44px 20px; text-align: center; }
    .dl-empty-icon { width: 54px; height: 54px; margin: 0 auto 12px; display: grid; place-items: center; border-radius: 16px; background: var(--grad-soft); color: var(--primary); font-size: 22px; }
    .dl-empty p { margin: 0; font-size: 12px; color: var(--muted); }

    @media (max-width: 767.98px) {
        .dl-hide-sm { display: none; }
        .dl-head { flex-direction: column; align-items: flex-start; }
    }
</style>

<div class="dl-head">
    <div class="dl-tabs" role="tablist">
        <a href="<?= site_url('delivery') ?>"
           class="dl-tab <?= $isOpen ? 'is-active' : '' ?>">
            Perlu Dikirim
            <?php if ($isOpen): ?><span class="dl-count"><?= $total ?></span><?php endif; ?>
        </a>
        <a href="<?= site_url('delivery?status=Delivered') ?>"
           class="dl-tab <?= ! $isOpen ? 'is-active' : '' ?>">
            Sudah Terkirim
            <?php if (! $isOpen): ?><span class="dl-count"><?= $total ?></span><?php endif; ?>
        </a>
    </div>

    <div class="dl-summary">
        <strong><?= $total ?></strong> pengiriman &middot; total qty <strong><?= $totalQty ?></strong>
    </div>
</div>

<div class="card">
    <?php if (empty($rows)): ?>
        <div class="dl-empty">
            <div class="dl-empty-icon"><?= $isOpen ? '📦' : '✓' ?></div>
            <p>
                <?= $isOpen
                    ? 'Tidak ada pengiriman yang menunggu. Semua SO sudah dikirim.'
                    : 'Belum ada pengiriman yang selesai.' ?>
            </p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Ref. SO</th>
                        <th class="dl-hide-sm">Tanggal Order</th>
                        <th>Tujuan</th>
                        <th class="text-end">Total Qty</th>
                        <th>Status Kirim</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <?php $name = $r['customer_name'] ?? '-'; ?>
                        <tr>
                            <td>
                                <span class="dl-ref"><?= esc($r['so_number']) ?></span>
                            </td>
                            <td class="dl-hide-sm">
                                <?= date('d/m/Y', strtotime($r['order_date'])) ?>
                            </td>
                            <td>
                                <div class="dl-dest">
                                    <span class="dl-avatar"><?= esc(mb_strtoupper(mb_substr($name, 0, 1))) ?></span>
                                    <div>
                                        <div class="dl-name"><?= esc($name) ?></div>
                                        <?php if (! empty($r['items'])): ?>
                                            <div class="dl-items"><?= esc(implode(', ', array_column($r['items'], 'name'))) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="text-end">
                                <span class="dl-qty"><?= (int) $r['total_qty'] ?></span>
                            </td>
                            <td>
                                <?php if ($r['status'] === 'Open'): ?>
                                    <span class="dl-status is-wait">Menunggu Dikirim</span>
                                <?php else: ?>
                                    <span class="dl-status is-done">Terkirim</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= site_url('sales/orders/' . $r['id']) ?>"
                                   class="btn btn-sm dl-btn <?= $r['status'] === 'Open' ? 'btn-primary' : 'btn-outline-dark' ?>">
                                    <?= $r['status'] === 'Open' ? 'Proses Kirim' : 'Detail' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
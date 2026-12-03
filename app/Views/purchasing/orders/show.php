<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('partials/_flash') ?>

<style>
    /* ===== Bilah aksi ===== */
    .pd-topbar { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 16px; }
    .pd-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .pd-actions form { margin: 0; }

    /* ===== Kartu info ===== */
    .pd-hero { padding: 22px 24px; margin-bottom: 16px; }
    .pd-hero-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
    .pd-label { font-size: 10px; font-weight: 700; letter-spacing: .7px; text-transform: uppercase; color: var(--muted); }
    .pd-no { margin-top: 4px; font-size: 22px; font-weight: 700; color: var(--text); font-family: 'JetBrains Mono', ui-monospace, monospace; }
    .pd-meta { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-top: 18px; }
    .pd-meta-value { margin-top: 3px; font-size: 13px; font-weight: 600; color: var(--text); }
    .pd-meta-sub { font-size: 10.5px; font-weight: 500; color: var(--muted); }
    .pd-note { margin-top: 16px; padding: 10px 14px; border-radius: 10px; background: #F8F9FC; font-size: 12px; color: var(--text-2); }

    .pd-alert { margin-top: 16px; padding: 12px 16px; border-radius: 12px; border: 1px solid #F5BFCB; background: linear-gradient(90deg, #FDEBEF, #FFF6F8); color: #9B2C45; font-size: 12px; }

    /* ===== Tabel item ===== */
    .pd-card-head { padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
    .pd-card-title { margin: 0; font-size: 13px; font-weight: 700; color: var(--text); }
    .pd-code { font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 10.5px; font-weight: 700; color: var(--primary-dark); }
    .pd-name { margin-top: 2px; font-weight: 600; color: var(--text); }
    .pd-batal { font-size: 10px; color: var(--muted); }

    .pd-chip { display: inline-flex; padding: 4px 10px; border-radius: 999px; font-size: 10.5px; font-weight: 600; white-space: nowrap; }
    .pd-chip.is-done { color: #1C6B4B; background: #E3F5EC; }
    .pd-chip.is-wait { color: #4A5263; background: #EEF0F5; }

    .pd-total-row td { background: #FBFBFD; font-weight: 700; }

    .pd-empty { padding: 30px 20px; text-align: center; color: var(--muted); font-size: 12px; }

    /* ===== Modal mandiri ===== */
    .pd-modal { position: fixed; inset: 0; z-index: 1055; display: none; align-items: center; justify-content: center; padding: 20px; background: rgba(40, 32, 40, .35); }
    .pd-modal.show { display: flex; }
    .pd-modal-box { width: 100%; max-width: 480px; background: #fff; border-radius: 18px; box-shadow: var(--shadow-lg); overflow: hidden; }
    .pd-modal-head { padding: 18px 22px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; gap: 10px; }
    .pd-modal-head h5 { margin: 0; font-size: 15px; font-weight: 700; color: var(--text); }
    .pd-close { border: 0; background: transparent; font-size: 24px; line-height: 1; color: var(--muted); }
    .pd-modal-body { padding: 20px 22px; }
    .pd-modal-body p { margin: 0 0 12px; font-size: 12.5px; color: var(--text-2); }
    .pd-modal-foot { padding: 14px 22px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 10px; }

    @media (max-width: 991.98px) {
        .pd-meta { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 575.98px) {
        .pd-hero { padding: 18px; }
        .pd-no { font-size: 18px; }
        .pd-meta { grid-template-columns: 1fr 1fr; gap: 12px; }
        .pd-actions { width: 100%; }
        .pd-actions > * { flex: 1; }
        .pd-actions .btn { width: 100%; }
    }
</style>

<?php
    $role     = session('role');
    $isMgr    = $role === 'Manajer';
    $poId     = (int) $po['id'];
    $status   = $po['status'];
?>

<!-- BILAH AKSI -->
<div class="pd-topbar">
    <a href="<?= site_url('purchasing/orders') ?>" class="btn btn-light">&larr; Kembali</a>

    <div class="pd-actions">
        <?php if ($canEdit): ?>
            <a href="<?= site_url("purchasing/orders/{$poId}/edit") ?>" class="btn btn-outline-dark">Ubah</a>
        <?php endif; ?>

        <?php if ($status === 'Draft'): ?>
            <form method="post" action="<?= site_url("purchasing/orders/{$poId}/submit") ?>"
                  onsubmit="return confirm('Ajukan PO <?= esc($po['po_number'], 'js') ?> ke Manajer?')">
                <?= csrf_field() ?>
                <button class="btn btn-primary">Ajukan ke Manajer</button>
            </form>
        <?php endif; ?>

        <?php if ($status === 'Pending' && $isMgr): ?>
            <form method="post" action="<?= site_url("purchasing/orders/{$poId}/approve") ?>"
                  onsubmit="return confirm('Setujui PO <?= esc($po['po_number'], 'js') ?> ini?')">
                <?= csrf_field() ?>
                <button class="btn btn-success">Setujui</button>
            </form>
            <button type="button" class="btn btn-danger" data-pd-open="rejectModal">Tolak</button>
        <?php endif; ?>

        <?php if ($status === 'Pending' && ! $isMgr): ?>
            <button type="button" class="btn btn-secondary" disabled>Menunggu Persetujuan</button>
        <?php endif; ?>

        <?php if ($canCancel && in_array($status, ['Draft', 'Pending'], true) && ! $isMgr): ?>
            <button type="button" class="btn btn-outline-danger" data-pd-open="cancelModal">Batalkan PO</button>
        <?php endif; ?>
    </div>
</div>

<!-- INFO UTAMA PO -->
<div class="card pd-hero">
    <div class="pd-hero-top">
        <div>
            <div class="pd-label">Nomor PO</div>
            <div class="pd-no"><?= esc($po['po_number']) ?></div>
        </div>
        <div><?= status_badge($status) ?></div>
    </div>

    <div class="pd-meta">
        <div>
            <div class="pd-label">Supplier</div>
            <div class="pd-meta-value"><?= esc($po['supplier_name']) ?></div>
        </div>
        <div>
            <div class="pd-label">Tanggal PO</div>
            <div class="pd-meta-value"><?= esc(date('d/m/Y', strtotime($po['order_date']))) ?></div>
        </div>
        <div>
            <div class="pd-label">Dibuat oleh</div>
            <div class="pd-meta-value"><?= esc($po['created_by_name']) ?></div>
        </div>

        <?php if (! empty($po['approved_by_name'])): ?>
            <div>
                <div class="pd-label">Disetujui oleh</div>
                <div class="pd-meta-value"><?= esc($po['approved_by_name']) ?></div>
                <div class="pd-meta-sub"><?= esc(date('d/m/Y H:i', strtotime($po['approved_at']))) ?></div>
            </div>
        <?php endif; ?>
    </div>

    <?php if (! empty($po['notes'])): ?>
        <div class="pd-note"><strong>Catatan:</strong> <?= nl2br(esc($po['notes'])) ?></div>
    <?php endif; ?>

    <?php if (in_array($status, ['Cancelled', 'Rejected'], true) && ! empty($po['cancel_reason'])): ?>
        <div class="pd-alert">
            <strong><?= $status === 'Rejected' ? 'Alasan ditolak Manajer:' : 'Alasan pembatalan:' ?></strong>
            <?= esc($po['cancel_reason']) ?>
        </div>
    <?php endif; ?>
</div>

<!-- DAFTAR ITEM -->
<div class="card mb-4">
    <div class="pd-card-head">
        <h2 class="pd-card-title">Item Pesanan</h2>
        <span class="text-muted small"><?= count($po['items']) ?> item</span>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 48px;">#</th>
                    <th>Produk</th>
                    <th>Catatan</th>
                    <th class="text-end">Qty</th>
                    <th class="text-end">Harga</th>
                    <th class="text-end">Subtotal</th>
                    <th class="text-end">Diterima</th>
                    <th class="text-end">Dibatalkan</th>
                    <th class="text-end">Sisa</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($po['items'])): ?>
                    <tr><td colspan="10" class="pd-empty">Belum ada item pada PO ini.</td></tr>
                <?php endif; ?>

                <?php foreach ($po['items'] as $i => $it): ?>
                    <?php
                        $sudahDiterima   = (int) $it['received_quantity'];
                        $sudahDibatalkan = (int) ($it['cancelled_quantity'] ?? 0);
                        $sisa            = (int) $it['quantity'] - $sudahDiterima - $sudahDibatalkan;
                        $bisaBatal       = $sisa > 0 && ! $it['has_gr'] && in_array($status, ['Approved', 'Partially Received'], true);
                    ?>
                    <tr>
                        <td class="text-muted"><?= $i + 1 ?></td>
                        <td>
                            <div class="pd-code"><?= esc($it['product_code']) ?></div>
                            <div class="pd-name"><?= esc($it['product_name']) ?></div>
                        </td>
                        <td><?= esc($it['notes'] ?? '-') ?></td>
                        <td class="text-end fw-semibold"><?= esc($it['quantity']) ?> <span class="pd-batal"><?= esc($it['product_unit']) ?></span></td>
                        <td class="text-end"><?= rupiah($it['unit_price']) ?></td>
                        <td class="text-end fw-semibold"><?= rupiah($it['subtotal']) ?></td>
                        <td class="text-end"><?= $sudahDiterima ?></td>
                        <td class="text-end text-danger">
                            <?= $sudahDibatalkan > 0 ? $sudahDibatalkan : '-' ?>
                            <?php if ($sudahDibatalkan > 0): ?>
                                <div class="pd-batal" title="<?= esc($it['cancel_reason'] ?? '') ?>">(Batal)</div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end fw-semibold"><?= $sisa ?></td>

                        <td class="text-center">
                            <?php if ($bisaBatal): ?>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-pd-open="cancelItemModal<?= $it['id'] ?>">Batal</button>
                            <?php elseif ($sisa == 0): ?>
                                <span class="pd-chip is-done">Selesai</span>
                            <?php elseif ($it['has_gr']): ?>
                                <span class="pd-chip is-wait">Sudah Diterima</span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <?php if (! empty($po['items'])): ?>
                <tfoot>
                    <tr class="pd-total-row">
                        <td colspan="5" class="text-end">Total</td>
                        <td class="text-end"><?= rupiah($po['total_amount']) ?></td>
                        <td colspan="4"></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<!-- MODAL BATAL PER ITEM -->
<?php foreach ($po['items'] as $it): ?>
    <?php
        $sisaM = (int) $it['quantity'] - (int) $it['received_quantity'] - (int) ($it['cancelled_quantity'] ?? 0);
        $bisaM = $sisaM > 0 && ! $it['has_gr'] && in_array($status, ['Approved', 'Partially Received'], true);
    ?>
    <?php if ($bisaM): ?>
        <div class="pd-modal" id="cancelItemModal<?= $it['id'] ?>" aria-hidden="true">
            <div class="pd-modal-box" role="dialog" aria-modal="true">
                <form method="post" action="<?= site_url("purchasing/orders/{$poId}/items/{$it['id']}/cancel") ?>">
                    <?= csrf_field() ?>
                    <div class="pd-modal-head">
                        <h5>Batalkan <?= esc($it['product_name']) ?></h5>
                        <button type="button" class="pd-close" data-pd-close aria-label="Tutup">&times;</button>
                    </div>
                    <div class="pd-modal-body">
                        <p><strong class="text-danger">Sisa yang akan dibatalkan: <?= $sisaM ?> unit.</strong></p>
                        <label class="form-label">Alasan pembatalan <span class="text-danger">*</span></label>
                        <textarea name="cancel_reason" class="form-control" rows="3" required minlength="5" maxlength="500"></textarea>
                    </div>
                    <div class="pd-modal-foot">
                        <button type="button" class="btn btn-light" data-pd-close>Tutup</button>
                        <button type="submit" class="btn btn-danger">Batalkan Item</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<!-- MODAL BATAL PO (Staf) -->
<?php if ($canCancel && in_array($status, ['Draft', 'Pending'], true) && ! $isMgr): ?>
    <div class="pd-modal" id="cancelModal" aria-hidden="true">
        <div class="pd-modal-box" role="dialog" aria-modal="true">
            <form method="post" action="<?= site_url("purchasing/orders/{$poId}/cancel") ?>">
                <?= csrf_field() ?>
                <div class="pd-modal-head">
                    <h5>Batalkan <?= esc($po['po_number']) ?></h5>
                    <button type="button" class="pd-close" data-pd-close aria-label="Tutup">&times;</button>
                </div>
                <div class="pd-modal-body">
                    <label class="form-label">Alasan pembatalan <span class="text-danger">*</span></label>
                    <textarea name="cancel_reason" rows="3" minlength="5" maxlength="500" class="form-control" required></textarea>
                    <div class="form-text">PO yang dibatalkan tidak dapat diaktifkan kembali.</div>
                </div>
                <div class="pd-modal-foot">
                    <button type="button" class="btn btn-light" data-pd-close>Tutup</button>
                    <button type="submit" class="btn btn-danger">Batalkan PO</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- MODAL TOLAK PO (Manajer) -->
<?php if ($status === 'Pending' && $isMgr): ?>
    <div class="pd-modal" id="rejectModal" aria-hidden="true">
        <div class="pd-modal-box" role="dialog" aria-modal="true">
            <form method="post" action="<?= site_url("purchasing/orders/{$poId}/reject") ?>">
                <?= csrf_field() ?>
                <div class="pd-modal-head">
                    <h5>Tolak <?= esc($po['po_number']) ?></h5>
                    <button type="button" class="pd-close" data-pd-close aria-label="Tutup">&times;</button>
                </div>
                <div class="pd-modal-body">
                    <label class="form-label">Alasan penolakan <span class="text-danger">*</span></label>
                    <textarea name="cancel_reason" rows="3" minlength="5" maxlength="500" class="form-control"
                              placeholder="Contoh: Stok masih banyak, PO tidak dibutuhkan." required></textarea>
                </div>
                <div class="pd-modal-foot">
                    <button type="button" class="btn btn-light" data-pd-close>Tutup</button>
                    <button type="submit" class="btn btn-danger">Tolak PO</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modals = Array.prototype.slice.call(document.querySelectorAll('.pd-modal'));

    // Pindahkan ke <body> supaya tidak terpengaruh transform di .page-content
    modals.forEach(function (m) { document.body.appendChild(m); });

    function openM(m) {
        m.classList.add('show');
        m.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        var t = m.querySelector('textarea');
        if (t) t.focus();
    }
    function closeM(m) {
        m.classList.remove('show');
        m.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-pd-open]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var m = document.getElementById(btn.getAttribute('data-pd-open'));
            if (m) openM(m);
        });
    });

    modals.forEach(function (m) {
        m.querySelectorAll('[data-pd-close]').forEach(function (b) {
            b.addEventListener('click', function () { closeM(m); });
        });
        m.addEventListener('click', function (e) {
            if (e.target === m) closeM(m);
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        modals.forEach(function (m) { if (m.classList.contains('show')) closeM(m); });
    });
});
</script>

<?= $this->endSection() ?>
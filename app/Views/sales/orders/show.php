<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('partials/_flash') ?>

<?php
    $role       = session('role');
    $canSell    = in_array($role, ['Admin', 'Staf Penjualan'], true);
    $canDeliver = in_array($role, ['Admin', 'Staf Gudang'], true);
    $isOpen     = $so['status'] === 'Open';
    $isCancel   = $so['status'] === 'Cancelled';
    $soId       = (int) $so['id'];

    $hari  = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    // Semua DO untuk SO ini (satu query)
    $dos = db_connect()->query("
        SELECT delivery_number, delivery_date, notes,
               created_at AT TIME ZONE 'Asia/Jakarta' AS dibuat
        FROM deliveries
        WHERE sales_order_id = ?
        ORDER BY id
    ", [$soId])->getResultArray();

    // Qty terkirim per item SO (DO yang dibatalkan tidak dihitung)
    $deliveredRows = db_connect()->query("
        SELECT di.sales_order_item_id, SUM(di.quantity_delivered) AS qty
        FROM delivery_items di
        JOIN deliveries d ON d.id = di.delivery_id
        WHERE d.sales_order_id = ?
          AND (d.notes IS NULL OR d.notes NOT LIKE '%[DIBATALKAN%')
        GROUP BY di.sales_order_item_id
    ", [$soId])->getResultArray();
    $deliveredMap = array_column($deliveredRows, 'qty', 'sales_order_item_id');

    // Ringkasan
    $items          = $so['items'] ?? [];
    $grandTotal     = 0;
    $totalQty       = 0;
    $totalDelivered = 0;
    foreach ($items as $it) {
        $q = (int) $it['quantity'];
        $grandTotal     += $q * (float) $it['unit_price'];
        $totalQty       += $q;
        $totalDelivered += min($q, (int) ($deliveredMap[$it['id'] ?? 0] ?? 0));
    }
    $pct = $totalQty > 0 ? (int) round($totalDelivered / $totalQty * 100) : 0;
?>

<style>
    /* ===== Bilah aksi ===== */
    .sd-topbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
    .sd-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .sd-btn-green { color: #fff; background: linear-gradient(135deg, #3DBE86, #1F8A5B); border: 0; }
    .sd-btn-green:hover { color: #fff; filter: brightness(1.05); }

    /* ===== Banner ===== */
    .sd-banner { display: flex; gap: 12px; padding: 14px 18px; margin-bottom: 16px; border-radius: 14px; border: 1px solid #F5DCA0; background: linear-gradient(90deg, #FFF6DF, #FFFBEF); color: #7A5314; }
    .sd-banner-icon { width: 30px; height: 30px; flex-shrink: 0; display: grid; place-items: center; border-radius: 9px; background: #FFE7B3; font-weight: 700; }
    .sd-banner h6 { margin: 0 0 4px; font-size: 13px; font-weight: 700; }
    .sd-banner p { margin: 0 0 6px; font-size: 11.5px; }
    .sd-banner ul { margin: 0; padding-left: 18px; font-size: 11.5px; }
    .sd-banner li { margin-bottom: 2px; }

    /* ===== Hero ===== */
    .sd-hero { padding: 22px 24px; margin-bottom: 16px; }
    .sd-hero-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
    .sd-label { font-size: 10px; font-weight: 700; letter-spacing: .7px; text-transform: uppercase; color: var(--muted); }
    .sd-no { margin-top: 4px; font-size: 22px; font-weight: 700; color: var(--text); font-family: 'JetBrains Mono', ui-monospace, monospace; }
    .sd-meta { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-top: 18px; }
    .sd-meta-value { margin-top: 3px; font-size: 13px; font-weight: 600; color: var(--text); }
    .sd-meta-sub { margin-top: 2px; font-size: 10.5px; color: var(--muted); }
    .sd-note { margin-top: 16px; padding: 10px 14px; border-radius: 10px; background: #F8F9FC; font-size: 12px; color: var(--text-2); }

    /* Progres pengiriman */
    .sd-progress { margin-top: 18px; }
    .sd-progress-head { display: flex; justify-content: space-between; font-size: 11px; color: var(--muted); margin-bottom: 6px; }
    .sd-progress-head strong { color: var(--text); }
    .sd-bar { height: 8px; border-radius: 999px; background: #EEF0F5; overflow: hidden; }
    .sd-bar span { display: block; height: 100%; border-radius: 999px; background: var(--grad-accent); }

    /* ===== Alert batal ===== */
    .sd-cancelled { padding: 14px 18px; margin-bottom: 16px; border-radius: 14px; border: 1px solid #F5BFCB; background: linear-gradient(90deg, #FDEBEF, #FFF6F8); color: #9B2C45; font-size: 12px; }
    .sd-cancelled strong { font-size: 13px; }

    /* ===== Tabel item ===== */
    .sd-card-head { padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
    .sd-card-title { margin: 0; font-size: 13px; font-weight: 700; color: var(--text); }
    .sd-prod-code { font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 10.5px; font-weight: 700; color: var(--primary-dark); }
    .sd-prod-name { margin-top: 2px; font-weight: 600; color: var(--text); }

    .sd-chip { display: inline-flex; padding: 4px 10px; border-radius: 999px; font-size: 10.5px; font-weight: 600; white-space: nowrap; }
    .sd-chip.is-full { color: #1C6B4B; background: #E3F5EC; }
    .sd-chip.is-part { color: #7A4A06; background: #FFF3D6; }
    .sd-chip.is-none { color: #4A5263; background: #EEF0F5; }

    .sd-total-row td { background: #FBFBFD; font-weight: 700; }

    /* ===== Delivery order ===== */
    .sd-do { margin-bottom: 14px; padding: 18px 20px; border-left: 3px solid var(--primary); }
    .sd-do-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; flex-wrap: wrap; }
    .sd-do-no { font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 12px; font-weight: 700; color: var(--primary-dark); }
    .sd-do-line { margin-top: 6px; font-size: 12px; color: var(--text-2); }
    .sd-do-line b { color: var(--text); }
    .sd-do-created { margin-top: 4px; font-size: 10.5px; color: var(--muted); }
    .sd-do-cancel { margin-top: 12px; display: flex; gap: 8px; flex-wrap: wrap; }
    .sd-do-cancel input { flex: 1 1 240px; }
    .sd-badge-cancel { display: inline-flex; padding: 4px 10px; border-radius: 999px; font-size: 10.5px; font-weight: 600; color: #9B2C45; background: #FDECEF; }

    .sd-empty { padding: 30px 20px; text-align: center; color: var(--muted); font-size: 12px; }

    /* ===== Modal (mandiri, tanpa Bootstrap JS) ===== */
    .sd-modal { position: fixed; inset: 0; z-index: 1055; display: none; align-items: center; justify-content: center; padding: 20px; background: rgba(40, 32, 40, .35); opacity: 0; transition: opacity .2s ease; }
    .sd-modal.show { display: flex; opacity: 1; }
    .sd-modal-box { width: 100%; max-width: 460px; background: #fff; border-radius: 18px; box-shadow: var(--shadow-lg); overflow: hidden; }
    .sd-modal-head { padding: 18px 22px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
    .sd-modal-head h5 { margin: 0; font-size: 15px; font-weight: 700; color: var(--text); }
    .sd-close { border: 0; background: transparent; font-size: 24px; line-height: 1; color: var(--muted); }
    .sd-modal-body { padding: 20px 22px; }
    .sd-modal-body p { margin: 0 0 14px; font-size: 12.5px; color: var(--text-2); }
    .sd-modal-foot { padding: 14px 22px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 10px; }

    @media (max-width: 991.98px) {
        .sd-meta { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 575.98px) {
        .sd-hero { padding: 18px; }
        .sd-no { font-size: 18px; }
        .sd-meta { grid-template-columns: 1fr 1fr; gap: 12px; }
        .sd-actions { width: 100%; }
        .sd-actions .btn { flex: 1; }
    }
</style>

<!-- BILAH AKSI -->
<div class="sd-topbar">
    <a href="<?= site_url('sales/orders') ?>" class="btn btn-light">&larr; Kembali</a>

    <div class="sd-actions">
        <?php if ($isOpen && $canDeliver): ?>
            <a href="<?= site_url("sales/deliveries/create/{$soId}") ?>" class="btn sd-btn-green">Proses Pengiriman</a>
        <?php endif; ?>

        <?php if ($isOpen && $canSell): ?>
            <a href="<?= site_url("sales/orders/{$soId}/edit") ?>" class="btn btn-outline-primary">Edit SO</a>
            <button type="button" class="btn btn-outline-danger" data-sd-open="cancelSoModal">Batalkan SO</button>
        <?php endif; ?>
    </div>
</div>

<!-- BANNER STOK KURANG -->
<?php if (! empty($so['shortages'])): ?>
    <div class="sd-banner" role="alert">
        <div class="sd-banner-icon">!</div>
        <div>
            <h6>Stok belum mencukupi</h6>
            <p>Pengiriman belum bisa dilakukan penuh. Purchasing perlu membuat PO atau menindaklanjuti PO yang sudah ada.</p>
            <ul>
                <?php foreach ($so['shortages'] as $s): ?>
                    <li>
                        <strong><?= esc($s['product_name']) ?></strong>:
                        diminta <b><?= (int) $s['quantity'] ?></b>,
                        tersedia <b><?= (int) $s['stock_now'] ?></b>
                        <?php if ((int) $s['incoming_stock'] > 0): ?>
                            , dalam perjalanan <b><?= (int) $s['incoming_stock'] ?></b>
                        <?php endif; ?>
                        , kurang <b><?= (int) $s['shortage'] ?></b>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<!-- SO SUDAH DIBATALKAN -->
<?php if ($isCancel): ?>
    <div class="sd-cancelled">
        <strong>SO ini dibatalkan</strong>
        <div class="mt-1"><span>Alasan:</span> <?= esc($so['cancel_reason'] ?? '-') ?></div>
        <?php if (! empty($so['cancelled_at'])): ?>
            <div class="mt-1">
                Dibatalkan <?= date('d/m/Y H:i', strtotime($so['cancelled_at'])) ?>
                <?php if (! empty($so['cancelled_by_name'])): ?>
                    oleh <?= esc($so['cancelled_by_name']) ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- HERO: RINGKASAN SO -->
<div class="card sd-hero">
    <div class="sd-hero-top">
        <div>
            <div class="sd-label">Nomor Sales Order</div>
            <div class="sd-no"><?= esc($so['so_number']) ?></div>
        </div>
        <div><?= status_badge($so['status']) ?></div>
    </div>

    <div class="sd-meta">
        <div>
            <div class="sd-label">Customer</div>
            <div class="sd-meta-value"><?= esc($so['customer_name']) ?></div>
        </div>
        <div>
            <div class="sd-label">Tanggal SO</div>
            <div class="sd-meta-value"><?= date('d/m/Y', strtotime($so['order_date'])) ?></div>
        </div>
        <div>
            <div class="sd-label">Dibuat oleh</div>
            <div class="sd-meta-value"><?= esc($so['created_by_name'] ?? '-') ?></div>
        </div>
        <div>
            <div class="sd-label">Total Nilai</div>
            <div class="sd-meta-value"><?= rupiah($grandTotal) ?></div>
            <div class="sd-meta-sub"><?= count($items) ?> item &middot; <?= $totalQty ?> qty</div>
        </div>
    </div>

    <?php if (! $isCancel && $totalQty > 0): ?>
        <div class="sd-progress">
            <div class="sd-progress-head">
                <span>Progres pengiriman</span>
                <strong><?= $totalDelivered ?> / <?= $totalQty ?> qty (<?= $pct ?>%)</strong>
            </div>
            <div class="sd-bar"><span style="width: <?= $pct ?>%"></span></div>
        </div>
    <?php endif; ?>

    <?php if (! empty($so['notes'])): ?>
        <div class="sd-note"><strong>Catatan:</strong> <?= esc($so['notes']) ?></div>
    <?php endif; ?>
</div>

<!-- ITEM PESANAN -->
<div class="card mb-4">
    <div class="sd-card-head">
        <h2 class="sd-card-title">Item Pesanan</h2>
        <span class="text-muted small"><?= count($items) ?> item</span>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 48px;">#</th>
                    <th>Produk</th>
                    <th class="text-end">Qty</th>
                    <th class="text-end">Terkirim</th>
                    <th>Status Kirim</th>
                    <th class="text-end">Harga</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="7" class="sd-empty">Belum ada item pada SO ini.</td></tr>
                <?php endif; ?>

                <?php foreach ($items as $i => $it): ?>
                    <?php
                        $q         = (int) $it['quantity'];
                        $sent      = min($q, (int) ($deliveredMap[$it['id'] ?? 0] ?? 0));
                        $sub       = $q * (float) $it['unit_price'];

                        if ($isCancel)        { $chip = ['sd-chip is-none', '-']; }
                        elseif ($sent >= $q)  { $chip = ['sd-chip is-full', 'Terkirim penuh']; }
                        elseif ($sent > 0)    { $chip = ['sd-chip is-part', 'Sebagian (sisa ' . ($q - $sent) . ')']; }
                        else                  { $chip = ['sd-chip is-none', 'Belum dikirim']; }
                    ?>
                    <tr>
                        <td class="text-muted"><?= $i + 1 ?></td>
                        <td>
                            <div class="sd-prod-code"><?= esc($it['product_code']) ?></div>
                            <div class="sd-prod-name"><?= esc($it['product_name']) ?></div>
                        </td>
                        <td class="text-end fw-semibold"><?= $q ?></td>
                        <td class="text-end"><?= $sent ?></td>
                        <td><span class="<?= $chip[0] ?>"><?= esc($chip[1]) ?></span></td>
                        <td class="text-end"><?= rupiah($it['unit_price']) ?></td>
                        <td class="text-end fw-semibold"><?= rupiah($sub) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <?php if (! empty($items)): ?>
                <tfoot>
                    <tr class="sd-total-row">
                        <td colspan="6" class="text-end">Total</td>
                        <td class="text-end"><?= rupiah($grandTotal) ?></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<!-- DELIVERY ORDER -->
<div class="sd-card-head" style="border: 0; padding: 0 0 10px;">
    <h2 class="sd-card-title">Delivery Order</h2>
    <span class="text-muted small"><?= count($dos) ?> DO</span>
</div>

<?php if (empty($dos)): ?>
    <div class="card sd-empty">Belum ada pengiriman untuk SO ini.</div>
<?php endif; ?>

<?php foreach ($dos as $d): ?>
    <?php
        $tgl     = strtotime($d['delivery_date']);
        $adaJam  = preg_match('/^Jam kirim: (\d{2}:\d{2}) WIB\.\s*(.*)$/s', (string) $d['notes'], $m);
        $jam     = $adaJam ? $m[1] : null;
        $catatan = $adaJam ? $m[2] : (string) $d['notes'];
        $batal   = str_contains((string) $d['notes'], '[DIBATALKAN');
    ?>
    <div class="card sd-do">
        <div class="sd-do-head">
            <div>
                <div class="sd-do-no"><?= esc($d['delivery_number']) ?></div>
                <div class="sd-do-line">
                    Jadwal kirim:
                    <b><?= $hari[date('N', $tgl)] ?>, <?= date('d/m/Y', $tgl) ?><?= $jam ? ' ' . esc($jam) . ' WIB' : '' ?></b>
                </div>
                <div class="sd-do-line">Catatan: <?= esc($catatan ?: '-') ?></div>
                <div class="sd-do-created">
                    Dibuat <?= date('d/m/Y H:i', strtotime($d['dibuat'])) ?> WIB
                </div>
            </div>

            <div>
                <?php if ($batal): ?>
                    <span class="sd-badge-cancel">DO dibatalkan</span>
                <?php else: ?>
                    <span class="sd-chip is-full">Aktif</span>
                <?php endif; ?>
            </div>
        </div>

        <?php if (! $batal && $so['status'] === 'Delivered' && $canDeliver): ?>
            <form method="post" action="<?= site_url('sales/deliveries/cancel/' . $soId) ?>"
                  class="sd-do-cancel"
                  onsubmit="return confirm('Batalkan DO? SO akan kembali Open.');">
                <?= csrf_field() ?>
                <input type="text" name="cancel_reason" class="form-control" minlength="5" maxlength="255"
                       placeholder="Alasan pembatalan DO (min. 5 karakter)" required>
                <button type="submit" class="btn btn-outline-danger">Batalkan DO</button>
            </form>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<!-- MODAL BATALKAN SO -->
<?php if ($isOpen && $canSell): ?>
<div class="sd-modal" id="cancelSoModal" aria-hidden="true">
    <div class="sd-modal-box" role="dialog" aria-modal="true">
        <form method="post" action="<?= site_url("sales/orders/{$soId}/cancel") ?>">
            <?= csrf_field() ?>
            <div class="sd-modal-head">
                <h5>Batalkan Sales Order</h5>
                <button type="button" class="sd-close" data-sd-close aria-label="Tutup">&times;</button>
            </div>
            <div class="sd-modal-body">
                <p>
                    Anda akan membatalkan SO <strong><?= esc($so['so_number']) ?></strong>.
                    Stok tidak terpengaruh karena barang belum dikirim.
                </p>
                <label for="cancel_reason" class="form-label">
                    Alasan pembatalan <span class="text-danger">*</span>
                </label>
                <textarea name="cancel_reason" id="cancel_reason" class="form-control"
                          rows="3" minlength="5" maxlength="255" required
                          placeholder="Contoh: Customer membatalkan pesanan"></textarea>
                <div class="form-text">Minimal 5 karakter, maksimal 255 karakter.</div>
            </div>
            <div class="sd-modal-foot">
                <button type="button" class="btn btn-light" data-sd-close>Kembali</button>
                <button type="submit" class="btn btn-danger">Ya, batalkan SO</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('cancelSoModal');
    if (!modal) return;

    // Pindahkan ke <body> supaya tidak terpengaruh transform di .page-content
    document.body.appendChild(modal);

    function openM()  { modal.classList.add('show'); modal.setAttribute('aria-hidden', 'false'); document.body.style.overflow = 'hidden'; modal.querySelector('textarea').focus(); }
    function closeM() { modal.classList.remove('show'); modal.setAttribute('aria-hidden', 'true'); document.body.style.overflow = ''; }

    document.querySelectorAll('[data-sd-open="cancelSoModal"]').forEach(function (b) {
        b.addEventListener('click', openM);
    });
    modal.querySelectorAll('[data-sd-close]').forEach(function (b) {
        b.addEventListener('click', closeM);
    });
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeM();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('show')) closeM();
    });
});
</script>

<?= $this->endSection() ?>
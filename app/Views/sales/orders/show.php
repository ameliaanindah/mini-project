<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('partials/_flash') ?>

<?php
  $role       = session('role');
  $canSell    = in_array($role, ['Admin', 'Staf Penjualan'], true);
  $canDeliver = in_array($role, ['Admin', 'Staf Gudang'], true);
  $isOpen     = $so['status'] === 'Open';
?>

<!-- ✅ BANNER WARNING STOK KURANG -->
<?php if (!empty($so['shortages'])): ?>
    <div class="alert alert-warning mb-3" role="alert">
        <h6 class="alert-heading fw-bold"><i class="bi bi-exclamation-triangle-fill me-1"></i> Perhatian: Stok Belum Mencukupi!</h6>
        <p class="mb-1 small">Pesanan ini belum bisa diproses pengiriman penuh. Mohon bagian <strong>Purchasing</strong> segera membuat PO atau menindaklanjuti PO yang ada.</p>
        <ul class="mb-0 small">
            <?php foreach ($so['shortages'] as $s): ?>
                <li>
                    <strong><?= esc($s['product_name']) ?></strong> — 
                    Diminta: <b><?= $s['quantity'] ?></b>, 
                    Tersedia: <b><?= $s['stock_now'] ?></b>
                    <?php if ($s['incoming_stock'] > 0): ?>
                        , Dalam Perjalanan: <b class="text-info"><?= $s['incoming_stock'] ?></b>
                    <?php endif; ?>
                    , Kurang: <b class="text-danger"><?= $s['shortage'] ?></b>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <a href="<?= site_url('sales/orders') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>

    <div class="d-flex gap-2">
        <?php if ($isOpen && $canDeliver): ?>
            <a href="<?= site_url("sales/deliveries/create/{$so['id']}") ?>" class="btn btn-success">
                <i class="bi bi-truck me-1"></i>Proses Pengiriman (Delivery)
            </a>
        <?php endif; ?>

        <?php if ($isOpen && $canSell): ?>
            <button type="button"
                    class="btn btn-outline-danger"
                    data-bs-toggle="modal"
                    data-bs-target="#cancelSoModal">
                <i class="bi bi-x-circle me-1"></i>Batalkan SO
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between mb-3">
            <div>
                <div class="text-muted small">Nomor SO</div>
                <div class="fs-5 fw-semibold"><?= esc($so['so_number']) ?></div>
            </div>
            <div><?= status_badge($so['status']) ?></div>
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="text-muted small">Customer</div>
                <div><?= esc($so['customer_name']) ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Tanggal SO</div>
                <div><?= date('d/m/Y', strtotime($so['order_date'])) ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Dibuat Oleh</div>
                <!-- ✅ SUDAH DIPERBAIKI: Pakai created_by_name -->
                <div><?= esc($so['created_by_name'] ?? '-') ?></div>
            </div>
            <?php if (! empty($so['notes'])): ?>
                <div class="col-12">
                    <div class="text-muted small">Catatan</div>
                    <div><?= esc($so['notes']) ?></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($so['status'] === 'Cancelled'): ?>
    <div class="alert alert-danger mb-3">
        <div class="fw-semibold mb-1"><i class="bi bi-x-circle me-1"></i>SO ini dibatalkan</div>
        <div><span class="text-muted">Alasan:</span> <?= esc($so['cancel_reason'] ?? '-') ?></div>
        <?php if (! empty($so['cancelled_at'])): ?>
            <div>
                <span class="text-muted">Dibatalkan:</span>
                <?= date('d/m/Y H:i', strtotime($so['cancelled_at'])) ?>
                <?php if (! empty($so['cancelled_by_name'])): ?>
                    oleh <?= esc($so['cancelled_by_name']) ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header fw-semibold">Item Pesanan</div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr><th>#</th><th>Produk</th><th class="text-end">Qty</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr>
            </thead>
            <tbody>
                <?php $total = 0; foreach ($so['items'] as $i => $it): ?>
                    <?php $sub = $it['quantity'] * $it['unit_price']; $total += $sub; ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= esc($it['product_code'] . ' - ' . $it['product_name']) ?></td>
                        <td class="text-end"><?= esc($it['quantity']) ?></td>
                        <td class="text-end"><?= rupiah($it['unit_price']) ?></td>
                        <td class="text-end"><?= rupiah($sub) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><th colspan="4" class="text-end">Total</th><th class="text-end"><?= rupiah($total) ?></th></tr>
            </tfoot>
        </table>
    </div>
</div>

<?php if ($isOpen && $canSell): ?>
<!-- Modal Batalkan SO -->
<div class="modal fade" id="cancelSoModal" tabindex="-1" aria-labelledby="cancelSoLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" action="<?= site_url("sales/orders/{$so['id']}/cancel") ?>" class="modal-content">
      <?= csrf_field() ?>
      <div class="modal-header">
        <h5 class="modal-title" id="cancelSoLabel">Batalkan Sales Order</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p class="mb-3">
          Anda akan membatalkan SO <strong><?= esc($so['so_number']) ?></strong>.
          Stok tidak terpengaruh karena barang belum dikirim.
        </p>
        <label for="cancel_reason" class="form-label">
          Alasan Pembatalan <span class="text-danger">*</span>
        </label>
        <textarea name="cancel_reason" id="cancel_reason" class="form-control"
                  rows="3" minlength="5" maxlength="255" required
                  placeholder="Contoh: Customer membatalkan pesanan"></textarea>
        <div class="form-text">Minimal 5 karakter, maksimal 255 karakter.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Kembali</button>
        <button type="submit" class="btn btn-danger">Ya, Batalkan SO</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
<?php
$dos = db_connect()->query("
    SELECT delivery_number, delivery_date, notes,
           created_at AT TIME ZONE 'Asia/Jakarta' AS dibuat
    FROM deliveries
    WHERE sales_order_id = ?
    ORDER BY id
", [(int) $so['id']])->getResultArray();
$hari = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
?>
<?php
$dos = db_connect()->query("
    SELECT delivery_number, delivery_date, notes,
           created_at AT TIME ZONE 'Asia/Jakarta' AS dibuat
    FROM deliveries
    WHERE sales_order_id = ?
    ORDER BY id
", [(int) $so['id']])->getResultArray();
$hari  = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$today = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
?>
<?php
$dos = db_connect()->query("
    SELECT delivery_number, delivery_date, notes,
           created_at AT TIME ZONE 'Asia/Jakarta' AS dibuat
    FROM deliveries
    WHERE sales_order_id = ?
    ORDER BY id
", [(int) $so['id']])->getResultArray();
$hari = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
?>
<?php
$dos = db_connect()->query("
    SELECT delivery_number, delivery_date, notes,
           created_at AT TIME ZONE 'Asia/Jakarta' AS dibuat
    FROM deliveries
    WHERE sales_order_id = ?
    ORDER BY id DESC
", [(int) $so['id']])->getResultArray();
$hari = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
?>
<?php foreach ($dos as $d): ?>
    <?php
    $tgl     = strtotime($d['delivery_date']);
    $adaJam  = preg_match('/^Jam kirim: (\d{2}:\d{2}) WIB\.\s*(.*)$/s', (string) $d['notes'], $m);
    $jam     = $adaJam ? $m[1] : null;
    $catatan = $adaJam ? $m[2] : (string) $d['notes'];
    ?>
    <div class="card mt-3">
        <div class="card-body">
            <h6 class="fw-bold">Delivery Order <?= esc($d['delivery_number']) ?></h6>
            <div>Jadwal kirim: <b><?= $hari[date('N', $tgl)] ?>, <?= date('d/m/Y', $tgl) ?><?= $jam ? ' ' . esc($jam) . ' WIB' : '' ?></b></div>
            <div>Catatan: <?= esc($catatan ?: '-') ?></div>
            <div class="text-muted">DO dibuat: <?= date('d/m/Y H:i', strtotime($d['dibuat'])) ?> WIB</div>

            <?php if (str_contains((string) $d['notes'], '[DIBATALKAN')): ?>
                <span class="badge bg-danger mt-2">DO Dibatalkan</span>
            <?php elseif ($so['status'] === 'Delivered' && $canDeliver): ?>
                <form method="post" action="<?= site_url('sales/deliveries/cancel/' . $so['id']) ?>"
                      class="d-flex gap-2 mt-3"
                      onsubmit="return confirm('Batalkan DO? SO akan kembali Open.');">
                    <?= csrf_field() ?>
                    <input type="text" name="cancel_reason" class="form-control" minlength="5" maxlength="255"
                           placeholder="Alasan pembatalan" required>
                    <button class="btn btn-danger text-nowrap">Batalkan DO</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<?php if ($isOpen && $canSell): ?>
    <a href="<?= site_url("sales/orders/{$so['id']}/edit") ?>" class="btn btn-warning">
    <i class="bi bi-pencil me-1"></i>Edit SO
</a>

<?php endif; ?>
<?= $this->endSection() ?>

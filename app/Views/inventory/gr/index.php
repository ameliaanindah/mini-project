<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= view('partials/stock_shortage_alert', ['mode' => 'gudang']) ?>
<?= $this->include('partials/_flash') ?>

<!-- Tambahan Warning jika ada PO Parsial -->
<?php 
  $hasPartial = false;
  foreach ($rows as $r) {
      if ($r['status'] === 'Partially Received') { $hasPartial = true; break; }
  }
?>
<?php if ($hasPartial): ?>
  <div class="alert alert-warning custom-alert alert-dismissible fade show" role="alert">
      <div class="alert-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
      <div class="alert-message">
          <strong>Perhatian!</strong> Ada PO dengan status <b>Partially Received</b>. 
          Barang pada PO tersebut belum diterima secara lengkap. Segera lakukan penerimaan sisa barang.
      </div>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>


<div class="card stat-card">
  <div class="card-body">
    <h6 class="fw-semibold text-erp-brown mb-3">Daftar PO Siap Diterima</h6>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>No. PO</th><th>Supplier</th><th>Tanggal</th><th>Status</th><th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= esc($r['po_number']) ?></td>
              <td><?= esc($r['supplier_name'] ?? '-') ?></td>
              <td><?= date('d/m/Y', strtotime($r['order_date'])) ?></td>
              <td><?= status_badge($r['status']) ?></td>
              <td class="text-end">
                <a href="<?= site_url('inventory/gr/create/'.$r['id']) ?>" class="btn btn-sm btn-primary">
                  <i class="bi bi-box-arrow-in-down"></i> Proses Terima
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
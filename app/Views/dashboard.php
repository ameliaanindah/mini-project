<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="mb-4">
  <h4 class="text-erp-brown fw-bold mb-1">Halo, <?= esc(session('full_name')) ?></h4>
  <p class="text-secondary mb-0">Ringkasan data hari ini, <?= date('d/m/Y') ?>.</p>
</div>

<?php if (session('role') === 'Admin'): ?>
  <div class="row g-3">
    <?php
    $cards = [
      ['Kategori', 'categories', 'master/categories', 'bi-tags'],
      ['Produk',   'products',   'master/products',   'bi-box-seam'],
      ['Supplier', 'suppliers',  'master/suppliers',  'bi-truck'],
      ['Customer', 'customers',  'master/customers',  'bi-people'],
    ];
    foreach ($cards as [$label, $key, $url, $icon]): ?>
      <div class="col-sm-6 col-xl-3">
        <a href="<?= site_url($url) ?>" class="text-decoration-none">
          <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
              <div class="stat-icon"><i class="bi <?= $icon ?>"></i></div>
              <div>
                <div class="text-secondary small"><?= $label ?> aktif</div>
                <div class="fs-3 fw-bold text-erp-brown lh-1"><?= (int) $counts[$key] ?></div>
              </div>
            </div>
          </div>
        </a>
      </div>
    <?php endforeach ?>
  </div>

<?php elseif (session('role') === 'Staf Pembelian'): ?>
  <?= view('purchasing/dashboard') ?>
  <?php elseif (session('role') === 'Manager'): ?>
  <?= view('manager/overview') ?>
<?php elseif (session('role') === 'Staf Gudang'): ?>
  <?= view('inventory/dashboard') ?>
  <?php elseif (session('role') === 'Staf Penjualan'): ?>
  <?= view('sales/dashboard') ?>
    <?php elseif (session('role') === 'Staf Penjualan'): ?>
  <?= view('master/dashboard') ?>
<?php else: ?>
  <div class="alert alert-light border">Menu untuk peranmu akan tersedia di tahap berikutnya.</div>
<?php endif ?>

<?= $this->endSection() ?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="mb-4">
  <h4 class="text-erp-brown fw-bold mb-1">Halo, <?= esc(session('full_name')) ?></h4>
  <p class="text-secondary mb-0">Ringkasan data hari ini, <?= date('d/m/Y') ?>.</p>
</div>

<?php if (session('role') === 'Admin'): ?>
  <?= view('master/dashboard') ?>
<?php elseif (session('role') === 'Staf Pembelian'): ?>
  <?= view('purchasing/dashboard') ?>
<?php elseif (session('role') === 'Staf Gudang'): ?>
  <?= view('inventory/dashboard') ?>
<?php elseif (session('role') === 'Staf Penjualan'): ?>
  <?= view('sales/dashboard') ?>
<?php else: ?>
  <div class="alert alert-light border">Menu untuk peranmu akan tersedia di tahap berikutnya.</div>
<?php endif ?>

<?= $this->endSection() ?>
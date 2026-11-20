<?php
helper('url');

// Menandai menu yang sedang aktif
$active = static fn (string $path): string =>
    str_starts_with(uri_string(), $path) ? 'active' : '';

$initial = strtoupper(mb_substr((string) session('full_name'), 0, 1));
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= esc($title ?? 'Mini ERP') ?> | Mini ERP</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">   
  <link href="<?= base_url('css/app.css') ?>" rel="stylesheet">
</head>
<body class="bg-erp-soft">

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
  <div class="brand d-flex align-items-center gap-3">
    <div class="brand-mark">N</div>
    <div>
      <div class="fw-semibold lh-sm">Nusantara</div>
      <small class="opacity-75">Mini ERP</small>
    </div>
  </div>

  <nav class="nav flex-column pb-4">
    <div class="menu-label">Utama</div>
    <a class="nav-link <?= $active('dashboard') ?>" href="<?= site_url('dashboard') ?>">
      <i class="bi bi-speedometer2"></i> Dashboard
    </a>

    <?php if (session('role') === 'Admin'): ?>
      <div class="menu-label">Data Master</div>
      <a class="nav-link <?= $active('master/categories') ?>" href="<?= site_url('master/categories') ?>">
        <i class="bi bi-tags"></i> Kategori
      </a>
      <a class="nav-link <?= $active('master/products') ?>" href="<?= site_url('master/products') ?>">
        <i class="bi bi-box-seam"></i> Produk
      </a>
      <a class="nav-link <?= $active('master/suppliers') ?>" href="<?= site_url('master/suppliers') ?>">
        <i class="bi bi-truck"></i> Supplier
      </a>
      <a class="nav-link <?= $active('master/customers') ?>" href="<?= site_url('master/customers') ?>">
        <i class="bi bi-people"></i> Customer
      </a>
    <?php endif ?>
  </nav>
</aside>
<div class="sidebar-backdrop" id="backdrop"></div>

<!-- Area utama -->
<div class="main-area">
  <header class="topbar d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-3">
      <button class="btn btn-light d-lg-none" id="toggleSidebar" aria-label="Menu">
        <i class="bi bi-list fs-5"></i>
      </button>
      <h5 class="mb-0 text-erp-brown fw-semibold"><?= esc($title ?? '') ?></h5>
    </div>

    <div class="dropdown">
      <a href="#" class="d-flex align-items-center gap-2 text-decoration-none" data-bs-toggle="dropdown">
        <span class="avatar"><?= esc($initial) ?></span>
        <span class="d-none d-md-block text-start lh-sm">
          <span class="d-block fw-medium text-dark"><?= esc(session('full_name')) ?></span>
          <small class="text-secondary"><?= esc(session('role')) ?></small>
        </span>
        <i class="bi bi-chevron-down small text-secondary"></i>
      </a>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm">
        <li>
          <a class="dropdown-item text-danger" href="<?= site_url('logout') ?>">
            <i class="bi bi-box-arrow-right me-2"></i>Keluar
          </a>
        </li>
      </ul>
    </div>
  </header>

  <main class="p-4">
    <?php foreach (['success' => 'success', 'error' => 'danger'] as $key => $cls): ?>
      <?php if (session()->getFlashdata($key)): ?>
        <div class="alert alert-<?= $cls ?> alert-dismissible fade show">
          <?= esc(session()->getFlashdata($key)) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif ?>
    <?php endforeach ?>

    <?= $this->renderSection('content') ?>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  const sb = document.getElementById('sidebar');
  document.getElementById('toggleSidebar').addEventListener('click', () => sb.classList.toggle('open'));
  document.getElementById('backdrop').addEventListener('click', () => sb.classList.remove('open'));
</script>
</body>
</html>
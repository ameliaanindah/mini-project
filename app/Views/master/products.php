<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $editId = old('edit_id'); ?>

<style>
  .product-name-cell{
    white-space: normal !important;
    word-break: break-word;
    min-width: 220px;
    max-width: 380px;
    line-height: 1.45;
  }
  .row-new{ background:#FFF5F8 !important; transition: background .6s; }
</style>

<div class="card stat-card mb-4">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h6 id="formTitle" class="mb-0 fw-semibold text-erp-brown"><?= $editId ? 'Edit' : 'Tambah' ?> Produk</h6>
      <button type="button" id="btnCancel" class="btn btn-sm btn-link <?= $editId ? '' : 'd-none' ?>">Batal edit</button>
    </div>

    <form id="crudForm" method="post" class="row g-3"
          data-base="<?= site_url('master/products') ?>" data-label="Produk"
          action="<?= $editId ? site_url("master/products/$editId/update") : site_url('master/products') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="edit_id" value="<?= esc($editId) ?>">

      <!-- BARIS 1: Kode, Nama, Kategori -->
      <div class="col-md-3">
        <label class="form-label">Kode</label>
        <input name="code" class="form-control bg-light" placeholder="Otomatis" readonly value="<?= esc(old('code')) ?>">
      </div>
      <div class="col-md-5">
        <label class="form-label">Nama (termasuk ukuran dan varian)</label>
        <input name="name" class="form-control" maxlength="150" placeholder="Vitamin C Serum 30 ml" required value="<?= esc(old('name')) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Kategori</label>
        <select name="category_id" class="form-select" required>
          <option value="">Pilih kategori</option>
          <?php foreach ($cats as $c): ?>
            <option value="<?= $c['id'] ?>" <?= (string) old('category_id') === (string) $c['id'] ? 'selected' : '' ?>>
              <?= esc($c['name']) ?>
            </option>
          <?php endforeach ?>
        </select>
      </div>

      <!-- BARIS 2: Satuan, Harga Beli, Harga Jual -->
       
      <div class="col-md-3">
        <label class="form-label">Satuan</label>
        <div class="input-group">
          <select name="unit_id" class="form-select" required>
            <option value="">Pilih satuan</option>
            <?php foreach ($units as $u): ?>
              <option value="<?= $u['id'] ?>" <?= old('unit_id') == $u['id'] ? 'selected' : '' ?>>
                <?= esc($u['name']) ?>
              </option>
            <?php endforeach ?>
          </select>
          <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalUnit">+</button>
        </div>
      </div>
      <?php $isAdmin = in_array(session()->get('role_name'), ['Admin', 'Manajer']); ?>
<div class="col-md-4">
    <label class="form-label">Harga beli</label>
    <input type="number" name="purchase_price" 
           class="form-control <?= !$isAdmin ? 'bg-light' : '' ?>" 
           min="0" step="0.01" required <?= !$isAdmin ? 'readonly' : '' ?> 
           value="<?= esc(old('purchase_price')) ?>">
    <?php if(!$isAdmin): ?><small class="text-muted">Hanya Manajer/Admin yang bisa ubah.</small><?php endif; ?>
</div>
<div class="col-md-5">
    <label class="form-label">Harga jual</label>
    <input type="number" name="selling_price" 
           class="form-control <?= !$isAdmin ? 'bg-light' : '' ?>" 
           min="0" step="0.01" required <?= !$isAdmin ? 'readonly' : '' ?> 
           value="<?= esc(old('selling_price')) ?>">
    <?php if(!$isAdmin): ?><small class="text-muted">Hanya Manajer/Admin yang bisa ubah.</small><?php endif; ?>
</div>

      <!-- BARIS 3: Min Stok, Max Stok, Tombol Tambah -->
      <div class="col-md-3">
        <label class="form-label">Min. Stok</label>
        <input type="number" name="min_stock" class="form-control" min="1" step="1" required
               value="<?= esc(old('min_stock', $editId ? '' : '1')) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Max. Stok</label>
        <input type="number" name="max_stock" class="form-control" min="1" step="1" required
               value="<?= esc(old('max_stock', $editId ? '' : '1')) ?>">
      </div>
      
      <div class="col-md-3 d-flex align-items-end">
        <button id="btnSave" class="btn btn-primary w-100" style="max-width: 250px;">
          <?= $editId ? 'Simpan Perubahan' : 'Tambah Produk' ?>
        </button>
      </div>
    </form>
  </div>
</div>

<div class="card stat-card">
  <div class="card-body">
    <h6 class="fw-semibold text-erp-brown mb-3">Daftar Produk <span class="text-secondary fw-normal">(<?= count($rows) ?>)</span></h6>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama</th>
            <th>Kategori</th>
            <th>Satuan</th>
            <th class="text-end">Harga beli</th>
            <th class="text-end">Harga jual</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
        <?php if (! $rows): ?>
          <tr><td colspan="8" class="text-center text-secondary py-4">Belum ada produk</td></tr>
        <?php endif ?>

        <?php
        if (!empty($newId)) {
            foreach ($rows as $i => $r) {
                if ((string) $r['id'] === (string) $newId) {
                    $newRow = $rows[$i];
                    unset($rows[$i]);
                    array_unshift($rows, $newRow);
                    break;
                }
            }
            $rows = array_values($rows);
        }
        ?>

        <?php foreach ($rows as $r): ?>
          <tr class="<?= (string) $newId === (string) $r['id'] ? 'row-new' : '' ?>">
            <td class="fw-medium"><?= esc($r['code']) ?></td>
            <td class="product-name-cell"><?= esc($r['name']) ?></td>
            <td><?= esc($r['category_name']) ?></td>
            <td><?= esc($r['unit_name']) ?></td>
            <td class="text-end"><?= number_format((float) $r['purchase_price'], 0, ',', '.') ?></td>
            <td class="text-end"><?= number_format((float) $r['selling_price'], 0, ',', '.') ?></td>
            <td>
              <?php if (isset($r['stock']) && $r['stock'] <= $r['min_stock']): ?>
                <span class="badge bg-danger">Stok Menipis (<?= $r['stock'] ?>)</span>
              <?php else: ?>
                <span class="badge bg-<?= $r['is_active'] ? 'success' : 'secondary' ?>">
                  <?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                </span>
              <?php endif ?>
            </td>
            <td class="text-end text-nowrap">
              <!-- Edit -->
              <button type="button" class="btn btn-sm btn-outline-primary btn-edit"
                data-row="<?= esc(json_encode([
                    'id' => $r['id'], 'code' => $r['code'], 'name' => $r['name'],
                    'category_id' => $r['category_id'], 'unit_id' => $r['unit_id'],
                    'purchase_price' => (float) $r['purchase_price'], 'selling_price'  => (float) $r['selling_price'],
                    'min_stock' => (int) ($r['min_stock'] ?? 0), 'max_stock' => (int) ($r['max_stock'] ?? 0),
                ]), 'attr') ?>">
                <i class="bi bi-pencil"></i> Edit
              </button>

              <!-- Toggle (Soft Delete) -->
              <form class="d-inline" method="post" action="<?= site_url("master/products/{$r['id']}/toggle") ?>">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-secondary">
                  <?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                </button>
              </form>

              <!-- Hapus (Hard Delete) -->
              <form class="d-inline" method="post" action="<?= site_url("master/products/{$r['id']}/delete") ?>"
                    onsubmit="return confirm('Hapus Produk ini secara PERMANEN?')">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Toast notifikasi -->
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index:1080">
  <?php if (session()->getFlashdata('success')): ?>
    <div class="toast align-items-center text-bg-success border-0 show" role="alert" data-autohide="true" data-delay="4000">
      <div class="d-flex">
        <div class="toast-body"><?= esc(session()->getFlashdata('success')) ?></div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>
    </div>
  <?php endif ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="toast align-items-center text-bg-danger border-0 show" role="alert" data-autohide="true" data-delay="5000">
      <div class="d-flex">
        <div class="toast-body"><?= esc(session()->getFlashdata('error')) ?></div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>
    </div>
  <?php endif ?>
</div>

<div class="modal fade" id="modalUnit" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form action="<?= site_url('master/products/units') ?>" method="post" class="modal-content">
      <?= csrf_field() ?>
      <div class="modal-header">
        <h5 class="modal-title">Tambah Satuan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label class="form-label">Nama Satuan</label>
        <input type="text" name="name" class="form-control" placeholder="misal: Galon" required maxlength="50">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>
<?= $this->include('master/_crud_script') ?>
<?= $this->endSection() ?>  
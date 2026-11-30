<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $editId = old('edit_id'); ?>

<style>
  /* Agar alamat/nama panjang turun ke bawah */
  .text-wrap-cell {
    white-space: normal !important;
    word-break: break-word;
    min-width: 150px;
    max-width: 300px;
    line-height: 1.45;
  }
  /* Highlight baris baru */
  .row-new { background: #FFF5F8 !important; transition: background .6s; }
</style>

<div class="card stat-card mb-4">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h6 id="formTitle" class="mb-0 fw-semibold text-erp-brown"><?= $editId ? 'Edit' : 'Tambah' ?> <?= esc($label) ?></h6>
    </div>

    <form id="crudForm" method="post" class="row g-3"
          data-base="<?= site_url("master/$path") ?>" data-label="<?= esc($label) ?>"
          action="<?= $editId ? site_url("master/$path/$editId/update") : site_url("master/$path") ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="edit_id" value="<?= esc($editId) ?>">

      <div class="col-md-4">
        <label class="form-label">Nama</label>
        <input name="name" class="form-control" maxlength="150" required value="<?= esc(old('name')) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Telepon / No HP</label>
        <!-- Tambahan pattern untuk validasi angka, minimal 10 digit -->
        <input type="tel" name="phone" class="form-control" maxlength="20" placeholder="081234567890"
               pattern="^[0-9]+$" title="Hanya boleh berisi angka"
               value="<?= esc(old('phone')) ?>" required>
      </div>
      <div class="col-md-5">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" maxlength="100" placeholder="Opsional"
               value="<?= esc(old('email')) ?>">
      </div>
      <div class="col-md-10">
        <label class="form-label">Alamat</label>
        <input name="address" class="form-control" placeholder="Opsional" value="<?= esc(old('address')) ?>">
      </div>
      
      <!-- BAGIAN TOMBOL -->
      <div class="col-md-2 d-flex align-items-end gap-2">
        <!-- Tombol Batal SELALU dirender, tapi kondisional disembunyikan -->
        <button type="button" id="btnCancel" 
                class="btn btn-outline-secondary w-50 <?= $editId ? '' : 'd-none' ?>">
          Batal
        </button>
        
        <button id="btnSave" class="btn btn-primary <?= $editId ? 'w-50' : 'w-100' ?>">
          <?= $editId ? 'Simpan' : 'Tambah' ?>
        </button>
      </div>
    </form>
  </div>
</div>

<div class="card stat-card">
  <div class="card-body">
    <h6 class="fw-semibold text-erp-brown mb-3">Daftar <?= esc($label) ?> <span class="text-secondary fw-normal">(<?= count($rows) ?>)</span></h6>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr><th>Nama</th><th>Telepon</th><th>Email</th><th>Alamat</th><th>Status</th><th class="text-end">Aksi</th></tr>
        </thead>
        <tbody>
        <?php if (! $rows): ?>
          <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada data <?= esc(strtolower($label)) ?></td></tr>
        <?php endif ?>

        <?php
        // LOGIKA AGAR DATA BARU/EDIT LANGSUNG KE ATAS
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
            <td class="fw-medium text-wrap-cell"><?= esc($r['name']) ?></td>
            <td><?= esc($r['phone']) ?></td>
            <td><?= esc($r['email']) ?></td>
            <td class="text-wrap-cell"><?= esc($r['address']) ?></td>
            <td>
              <span class="badge bg-<?= $r['is_active'] ? 'success' : 'secondary' ?>">
                <?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?>
              </span>
            </td>
<td class="text-end text-nowrap">
    <!-- Edit -->
    <button type="button" class="btn btn-sm btn-outline-primary btn-edit"
        data-row="<?= esc(json_encode([
            'id' => $r['id'], 'name' => $r['name'], 'address' => $r['address'],
            'phone' => $r['phone'], 'email' => $r['email'],
        ]), 'attr') ?>">
        <i class="bi bi-pencil"></i> Edit
    </button>

    <!-- Toggle (Soft Delete) -->
    <form class="d-inline" method="post" action="<?= site_url("master/$path/{$r['id']}/toggle") ?>">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-outline-secondary">
            <?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
        </button>
    </form>

    <!-- Hapus (Hard Delete) -->
    <form class="d-inline" method="post" action="<?= site_url("master/$path/{$r['id']}/delete") ?>"
          onsubmit="return confirm('Hapus <?= esc($label) ?> ini secara PERMANEN?')">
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

<!-- POPUP NOTIFIKASI (TOAST) -->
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

<?= $this->include('master/_crud_script') ?>
<?= $this->endSection() ?>
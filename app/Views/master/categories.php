<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $editId = old('edit_id'); ?>

<div class="card stat-card mb-4">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h6 id="formTitle" class="mb-0 fw-semibold text-erp-brown"><?= $editId ? 'Edit' : 'Tambah' ?> Kategori</h6>
      <button type="button" id="btnCancel" class="btn btn-sm btn-link <?= $editId ? '' : 'd-none' ?>">Batal edit</button>
    </div>

    <form id="crudForm" method="post" class="row g-3"
          data-base="<?= site_url('master/categories') ?>" data-label="Kategori"
          action="<?= $editId ? site_url("master/categories/$editId/update") : site_url('master/categories') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="edit_id" value="<?= esc($editId) ?>">

<div class="col-md-4">
    <label class="form-label">Nama kategori</label>
    <input name="name" class="form-control" maxlength="100" placeholder="Contoh: Serum" required
           value="<?= esc(old('name')) ?>">
</div>
<div class="col-md-3">
    <label class="form-label">Prefix Kode</label>
    <input name="code_prefix" class="form-control" maxlength="10" placeholder="Contoh: SRM" 
           value="<?= esc(old('code_prefix')) ?>">
</div>
<div class="col-md-3">
    <label class="form-label">Deskripsi (Harus Unique)</label>
    <input name="description" class="form-control" maxlength="255" placeholder="Opsional"
           value="<?= esc(old('description')) ?>">
</div>
<div class="col-md-2 d-flex align-items-end">
    <button id="btnSave" class="btn btn-primary w-100"><?= $editId ? 'Simpan' : 'Tambah' ?></button>
</div>
    </form>
  </div>
</div>

<div class="card stat-card">
  <div class="card-body">
    <h6 class="fw-semibold text-erp-brown mb-3">Daftar Kategori <span class="text-secondary fw-normal">(<?= count($rows) ?>)</span></h6>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr><th>Nama</th><th>Deskripsi</th><th>Status</th><th class="text-end">Aksi</th></tr>
        </thead>
        <tbody>
        <?php if (! $rows): ?>
          <tr><td colspan="4" class="text-center text-secondary py-4">Belum ada kategori</td></tr>
        <?php endif ?>
        <?php foreach ($rows as $r): ?>
          <tr class="<?= (string) $newId === (string) $r['id'] ? 'row-new' : '' ?>">
            <td class="fw-medium"><?= esc($r['name']) ?></td>
            <td><?= esc($r['description']) ?></td>
            <td>
              <span class="badge bg-<?= $r['is_active'] ? 'success' : 'secondary' ?>">
                <?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?>
              </span>
            </td>
<td class="text-end text-nowrap">
    <!-- Edit -->
    <button type="button" class="btn btn-sm btn-outline-primary btn-edit"
      data-row="<?= esc(json_encode(['id' => $r['id'], 'name' => $r['name'], 'description' => $r['description'], 'code_prefix' => $r['code_prefix']]), 'attr') ?>"
        <i class="bi bi-pencil"></i> Edit
    </button>
    
    <!-- Toggle (Soft Delete) -->
    <form class="d-inline" method="post" action="<?= site_url("master/categories/{$r['id']}/toggle") ?>">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-outline-secondary">
            <?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
        </button>
    </form>

    <!-- Hapus (Hard Delete) -->
    <form class="d-inline" method="post" action="<?= site_url("master/categories/{$r['id']}/delete") ?>"
          onsubmit="return confirm('Hapus Kategori ini secara PERMANEN? Data yang dihapus tidak bisa dikembalikan.')">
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

<?= $this->include('master/_crud_script') ?>
<?= $this->endSection() ?>
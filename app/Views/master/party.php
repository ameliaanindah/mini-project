<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $editId = old('edit_id'); ?>

<div class="card stat-card mb-4">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h6 id="formTitle" class="mb-0 fw-semibold text-erp-brown"><?= $editId ? 'Edit' : 'Tambah' ?> <?= esc($label) ?></h6>
      <button type="button" id="btnCancel" class="btn btn-sm btn-link <?= $editId ? '' : 'd-none' ?>">Batal edit</button>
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
        <label class="form-label">Telepon</label>
        <input type="tel" name="phone" class="form-control" maxlength="30" placeholder="031-1234567"
               value="<?= esc(old('phone')) ?>">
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
      <div class="col-md-2 d-flex align-items-end">
        <button id="btnSave" class="btn btn-primary w-100"><?= $editId ? 'Simpan perubahan' : 'Tambah' ?></button>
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
        <?php foreach ($rows as $r): ?>
          <tr class="<?= (string) $newId === (string) $r['id'] ? 'row-new' : '' ?>">
            <td class="fw-medium"><?= esc($r['name']) ?></td>
            <td><?= esc($r['phone']) ?></td>
            <td><?= esc($r['email']) ?></td>
            <td><?= esc($r['address']) ?></td>
            <td>
              <span class="badge bg-<?= $r['is_active'] ? 'success' : 'secondary' ?>">
                <?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?>
              </span>
            </td>
            <td class="text-end text-nowrap">
              <button type="button" class="btn btn-sm btn-outline-primary btn-edit"
                data-row="<?= esc(json_encode([
                    'id' => $r['id'], 'name' => $r['name'], 'address' => $r['address'],
                    'phone' => $r['phone'], 'email' => $r['email'],
                ]), 'attr') ?>">
                <i class="bi bi-pencil"></i> Edit
              </button>
              <form class="d-inline" method="post" action="<?= site_url("master/$path/{$r['id']}/toggle") ?>">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-secondary">
                  <?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                </button>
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
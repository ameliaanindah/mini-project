<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<style>
  .row-new { background: #FFF5F8 !important; transition: background .6s; }
</style>

<div class="card stat-card mb-4">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h6 id="formTitle" class="mb-0 fw-semibold text-erp-brown">Tambah Pengguna</h6>
    </div>

    <form id="crudForm" method="post" class="row g-3"
          data-base="<?= site_url('master/users') ?>" data-label="Pengguna"
          action="<?= site_url('master/users') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="edit_id" value="">

      <div class="col-md-3">
        <label class="form-label">Username</label>
        <input name="username" class="form-control" required value="">
      </div>
      <div class="col-md-4">
        <label class="form-label">Nama Lengkap</label>
        <input name="full_name" class="form-control" required value="">
      </div>
      <div class="col-md-3">
        <label class="form-label">Role</label>
        <select name="role_id" class="form-select" required>
          <option value="">Pilih Role</option>
          <?php foreach ($roles as $r): ?>
            <option value="<?= $r['id'] ?>"><?= esc($r['name']) ?></option>
          <?php endforeach ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="Min. 6 karakter">
        <div class="form-text small" id="pwHelp" style="display:none">Kosongkan jika tidak diubah.</div>
      </div>
      
      <div class="col-md-12 d-flex justify-content-end gap-2">
        <button type="button" id="btnCancel" class="btn btn-outline-secondary d-none">Batal</button>
        <button id="btnSave" class="btn btn-primary">Tambah</button>
      </div>
    </form>
  </div>
</div>

<div class="card stat-card">
  <div class="card-body">
    <h6 class="fw-semibold text-erp-brown mb-3">Daftar Pengguna <span class="text-secondary fw-normal">(<?= count($rows) ?>)</span></h6>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Username</th><th>Nama Lengkap</th><th>Role</th><th>Status</th><th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
        <?php
        // Logika Pindah ke Atas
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
          <!-- Di dalam perulangan foreach ($rows as $r) di users.php -->
<?php 
    $isAdmin = strtolower($r['role_name']) === 'admin'; 
?>
<tr class="<?= (string) ($newId ?? '') === (string) $r['id'] ? 'row-new' : '' ?>">
    <td class="fw-medium"><?= esc($r['username']) ?></td>
    <td><?= esc($r['full_name']) ?></td>
    <td><span class="badge bg-<?= $isAdmin ? 'danger' : 'secondary' ?>"><?= esc($r['role_name']) ?></span></td>
    <td>
        <span class="badge bg-<?= $r['is_active'] ? 'success' : 'danger' ?>">
            <?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?>
        </span>
    </td>
    <td class="text-end text-nowrap">
        <!-- Edit -->
        <button type="button" class="btn btn-sm btn-outline-primary btn-edit"
            data-row="<?= esc(json_encode([
                'id' => $r['id'], 'username' => $r['username'], 'full_name' => $r['full_name'],
                'role_id' => $r['role_id'], 'is_admin' => $isAdmin
            ]), 'attr') ?>">
            <i class="bi bi-pencil"></i> Edit
        </button>

        <!-- Toggle & Hapus: Sembunyikan jika akun adalah Admin -->
        <?php if (!$isAdmin): ?>
            <form class="d-inline" method="post" action="<?= site_url("master/users/{$r['id']}/toggle") ?>">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-secondary">
                    <?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                </button>
            </form>

            <form class="d-inline" method="post" action="<?= site_url("master/users/{$r['id']}/delete") ?>"
                  onsubmit="return confirm('Hapus Pengguna ini secara PERMANEN?')">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
            </form>
        <?php endif ?>
    </td>
</tr>
          <tr class="<?= (string) ($newId ?? '') === (string) $r['id'] ? 'row-new' : '' ?>">
            <td class="fw-medium"><?= esc($r['username']) ?></td>
            <td><?= esc($r['full_name']) ?></td>
            <td><span class="badge bg-secondary"><?= esc($r['role_name']) ?></span></td>
            <td>
              <span class="badge bg-<?= $r['is_active'] ? 'success' : 'danger' ?>">
                <?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?>
              </span>
            </td>
<td class="text-end text-nowrap">
    <!-- Edit -->
    <button type="button" class="btn btn-sm btn-outline-primary btn-edit"
        data-row="<?= esc(json_encode([
            'id' => $r['id'], 'username' => $r['username'], 'full_name' => $r['full_name'], 'role_id' => $r['role_id'],
        ]), 'attr') ?>">
        <i class="bi bi-pencil"></i> Edit
    </button>

    <!-- Toggle (Soft Delete) -->
    <form class="d-inline" method="post" action="<?= site_url("master/users/{$r['id']}/toggle") ?>">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-outline-secondary">
            <?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
        </button>
    </form>

    <!-- Hapus (Hard Delete) -->
    <form class="d-inline" method="post" action="<?= site_url("master/users/{$r['id']}/delete") ?>"
          onsubmit="return confirm('Hapus Pengguna ini secara PERMANEN?')">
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
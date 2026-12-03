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
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="Min. 8 karakter">
        <div class="form-text small" id="pwHelp" style="display:none">Kosongkan jika tidak diubah.</div>
      </div>

      <!-- TAMBAHAN: masa berlaku akun -->
      <div class="col-md-3">
        <label class="form-label">Berlaku s/d</label>
        <input type="date" name="expires_at" id="expiresAt" class="form-control">
        <div class="form-text small">Kosongkan jika tanpa batas. Role Admin selalu permanen.</div>
      </div>

      <div class="col-md-9 d-flex justify-content-end align-items-end gap-2">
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
            <th>Username</th><th>Nama Lengkap</th><th>Role</th><th>Berlaku s/d</th><th>Status</th><th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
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
          <?php
              $isAdminAccount = (int)$r['role_id'] === (int)$adminRoleId;
              $isMyAccount    = (int)$r['id'] === (int)$currentId;
              // Akun Admin hanya bisa dikelola oleh Admin
              $canManage      = ! $isAdminAccount || $isLoginAdmin;
              // PostgreSQL mengembalikan boolean sebagai 't' / 'f'
              $r['is_active'] = in_array($r['is_active'], [true, 't', 'true', 1, '1'], true);
              // TAMBAHAN: masa berlaku akun (role Admin permanen)
              $exp            = $r['expires_at'] ?? null;
              $expDate        = $exp ? substr((string) $exp, 0, 10) : '';
              $isExpired      = ! $isAdminAccount && $expDate !== '' && $expDate < date('Y-m-d');
          ?>
          <tr class="<?= (string) ($newId ?? '') === (string) $r['id'] ? 'row-new' : '' ?>">
            <td class="fw-medium">
                <?= esc($r['username']) ?>
                <?php if($isMyAccount): ?>
                    <span class="badge bg-primary ms-1">Anda</span>
                <?php endif; ?>
            </td>
            <td><?= esc($r['full_name']) ?></td>
            <td>
                <span class="badge bg-<?= $isAdminAccount ? 'danger' : 'secondary' ?>">
                    <?= esc($r['role_name']) ?>
                </span>
            </td>
            <!-- TAMBAHAN: kolom tampilan masa berlaku (diatur lewat form Tambah / Edit) -->
            <td class="text-nowrap small">
              <?php if ($isAdminAccount): ?>
                <span class="badge bg-info text-dark">Permanen</span>
              <?php else: ?>
                <?= $expDate !== '' ? date('d/m/Y', strtotime($expDate)) : '-' ?>
                <?php if ($isExpired): ?>
                  <span class="badge bg-warning text-dark ms-1">Kedaluwarsa</span>
                <?php endif; ?>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge bg-<?= $r['is_active'] ? 'success' : 'danger' ?>">
                <?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?>
              </span>
            </td>
            <td class="text-end text-nowrap">
              <?php if (! $canManage): ?>
                  <span class="text-muted small"><i class="bi bi-lock-fill"></i> Terkunci</span>
              <?php else: ?>
                  <button type="button" class="btn btn-sm btn-outline-primary btn-edit"
                    data-self="<?= $isMyAccount ? '1' : '0' ?>"
                    data-admin="<?= $isAdminAccount ? '1' : '0' ?>"
                    data-row="<?= esc(json_encode([
                        'id' => $r['id'], 'username' => $r['username'], 'full_name' => $r['full_name'], 'role_id' => $r['role_id'],
                        'expires_at' => $isAdminAccount ? '' : $expDate, // TAMBAHAN
                    ]), 'attr') ?>">
                    <i class="bi bi-pencil"></i> Edit
                  </button>

                  <?php if (! $isMyAccount): ?>
                      <!-- Akun yang sedang login tidak bisa dinonaktifkan / dihapus -->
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
                  <?php endif; ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?= $this->include('master/_crud_script') ?>

<script>
(function () {
  const select = document.querySelector('#crudForm select[name="role_id"]');
  const adminOption = select.querySelector('option[value="<?= (int) $adminRoleId ?>"]');
  const expInput = document.getElementById('expiresAt'); // TAMBAHAN
  let selfLocked = false;                                // TAMBAHAN

  function setRoleState(showAdmin, lockRole) {
    if (adminOption) {
      adminOption.hidden = !showAdmin;
      adminOption.disabled = !showAdmin;
    }
    select.disabled = lockRole;
  }

  // TAMBAHAN: tanggal terkunci jika role Admin dipilih atau sedang mengedit akun sendiri
  function syncExpiry() {
    if (!expInput) return;
    const isAdminRole = select.value === '<?= (int) $adminRoleId ?>';
    if (isAdminRole) expInput.value = '';
    expInput.disabled = selfLocked || isAdminRole;
  }

  select.addEventListener('change', syncExpiry); // TAMBAHAN

  // Fase capture: dijalankan sebelum script CRUD mengisi form
  document.addEventListener('click', function (e) {
    const edit = e.target.closest('.btn-edit');
    if (edit) {
      const isAdmin = edit.dataset.admin === '1';
      // Role akun Admin dan akun sendiri terkunci
      setRoleState(isAdmin, isAdmin || edit.dataset.self === '1');
      // TAMBAHAN
      selfLocked = edit.dataset.self === '1';
      setTimeout(syncExpiry, 0); // jalan setelah script CRUD selesai mengisi form
    } else if (e.target.closest('#btnCancel')) {
      setRoleState(true, false); // kembali ke mode Tambah
      // TAMBAHAN
      selfLocked = false;
      if (expInput) expInput.value = '';
      setTimeout(syncExpiry, 0);
    }
  }, true);
})();
</script>
<?= $this->endSection() ?>
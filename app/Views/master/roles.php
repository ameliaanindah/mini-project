<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<style>
  .row-new { background: #FFF5F8 !important; transition: background .6s; }
</style>

<div class="card stat-card mb-4">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h6 id="formTitle" class="mb-0 fw-semibold text-erp-brown">Tambah Role</h6>
    </div>

    <form id="crudForm" method="post" class="row g-3"
          data-base="<?= site_url('master/roles') ?>" data-label="Role"
          action="<?= site_url('master/roles') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="edit_id" value="">

      <div class="col-md-8">
        <label class="form-label">Nama Role</label>
        <input name="name" class="form-control" maxlength="50" placeholder="Contoh: Manajer" required value="">
      </div>
      
      <div class="col-md-4 d-flex align-items-end justify-content-end gap-2">
        <button type="button" id="btnCancel" class="btn btn-outline-secondary d-none">Batal</button>
        <button id="btnSave" class="btn btn-primary">Tambah</button>
      </div>
    </form>
  </div>
</div>

<div class="card stat-card">
  <div class="card-body">
    <h6 class="fw-semibold text-erp-brown mb-3">Daftar Role <span class="text-secondary fw-normal">(<?= count($rows) ?>)</span></h6>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>ID</th><th>Nama Role</th><th class="text-end">Aksi</th>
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
          <tr class="<?= (string) ($newId ?? '') === (string) $r['id'] ? 'row-new' : '' ?>">
<td class="text-end text-nowrap">
    <!-- Edit -->
    <button type="button" class="btn btn-sm btn-outline-primary btn-edit"
        data-row="<?= esc(json_encode(['id' => $r['id'], 'name' => $r['name']]), 'attr') ?>">
        <i class="bi bi-pencil"></i> Edit
    </button>

    <!-- Hapus (Hard Delete) -->
    <form class="d-inline" method="post" action="<?= site_url("master/roles/{$r['id']}/delete") ?>"
          onsubmit="return confirm('Hapus Role ini secara PERMANEN?')">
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
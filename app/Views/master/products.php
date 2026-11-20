<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $editId = old('edit_id'); ?>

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

      <div class="col-md-3">
        <label class="form-label">Kode</label>
        <input name="code" class="form-control" maxlength="30" placeholder="SRM-001" required value="<?= esc(old('code')) ?>">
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
      <div class="col-md-3">
        <label class="form-label">Satuan</label>
        <input name="unit" class="form-control" maxlength="20" list="unitList" placeholder="botol" required value="<?= esc(old('unit')) ?>">
        <datalist id="unitList">
          <option value="botol"><option value="tube"><option value="pcs"><option value="box">
        </datalist>
      </div>
      <div class="col-md-3">
        <label class="form-label">Harga beli</label>
        <input type="number" name="purchase_price" class="form-control" min="0" step="0.01" required value="<?= esc(old('purchase_price')) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Harga jual</label>
        <input type="number" name="selling_price" class="form-control" min="0" step="0.01" required value="<?= esc(old('selling_price')) ?>">
      </div>
      <div class="col-md-3 d-flex align-items-end">
        <button id="btnSave" class="btn btn-primary w-100"><?= $editId ? 'Simpan perubahan' : 'Tambah' ?></button>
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
            <th>Kode</th><th>Nama</th><th>Kategori</th><th>Satuan</th>
            <th class="text-end">Harga beli</th><th class="text-end">Harga jual</th>
            <th>Status</th><th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
        <?php if (! $rows): ?>
          <tr><td colspan="8" class="text-center text-secondary py-4">Belum ada produk</td></tr>
        <?php endif ?>
        <?php foreach ($rows as $r): ?>
          <tr class="<?= (string) $newId === (string) $r['id'] ? 'row-new' : '' ?>">
            <td class="fw-medium"><?= esc($r['code']) ?></td>
            <td><?= esc($r['name']) ?></td>
            <td><?= esc($r['category_name']) ?></td>
            <td><?= esc($r['unit']) ?></td>
            <td class="text-end"><?= number_format((float) $r['purchase_price'], 0, ',', '.') ?></td>
            <td class="text-end"><?= number_format((float) $r['selling_price'], 0, ',', '.') ?></td>
            <td>
              <span class="badge bg-<?= $r['is_active'] ? 'success' : 'secondary' ?>">
                <?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?>
              </span>
            </td>
            <td class="text-end text-nowrap">
              <button type="button" class="btn btn-sm btn-outline-primary btn-edit"
                data-row="<?= esc(json_encode([
                    'id' => $r['id'], 'code' => $r['code'], 'name' => $r['name'],
                    'category_id' => $r['category_id'], 'unit' => $r['unit'],
                    'purchase_price' => (float) $r['purchase_price'],
                    'selling_price'  => (float) $r['selling_price'],
                ]), 'attr') ?>">
                <i class="bi bi-pencil"></i> Edit
              </button>
              <form class="d-inline" method="post" action="<?= site_url("master/products/{$r['id']}/toggle") ?>">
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
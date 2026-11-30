<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="card stat-card">
  <div class="card-body">
    
    <!-- HEADER & FILTER -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h6 class="fw-semibold text-erp-brown mb-0">Posisi Stok Saat Ini</h6>
        <span class="badge bg-secondary">Read-Only</span>
    </div>

    <!-- Form Filter Gudang -->
    <form method="get" action="<?= site_url('inventory/stocks') ?>" class="row g-2 mb-4 align-items-end">
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Filter Berdasarkan Gudang</label>
            <select name="warehouse_id" class="form-select" onchange="this.form.submit()">
                <option value="">-- Semua Gudang --</option>
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= $w['id'] ?>" <?= (string) $warehouseId === (string) $w['id'] ? 'selected' : '' ?>>
                        <?= esc($w['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <a href="<?= site_url('inventory/stocks') ?>" class="btn btn-outline-secondary w-100">Reset</a>
        </div>
    </form>
    <!-- End Filter -->

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Kode Produk</th>
            <th>Nama Produk</th>
            <th>Gudang</th>
            <th class="text-end">Stok Tersedia</th>
            <th>Satuan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada data stok untuk filter ini.</td></tr>
          <?php endif; ?>
          
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="fw-medium"><?= esc($r['product_code']) ?></td>
              <td><?= esc($r['product_name']) ?></td>
              <td><?= esc($r['warehouse_name']) ?></td>
              <td class="text-end fw-bold <?= $r['current_stock'] <= 0 ? 'text-danger' : 'text-success' ?>">
                  <?= esc($r['current_stock']) ?>
              </td>
              <td><?= esc($r['unit_id']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
  $whCols = $warehouse_id
      ? array_values(array_filter($warehouses, static fn ($w) => (int) $w['id'] === (int) $warehouse_id))
      : $warehouses;

  $hasUnassigned = false;
  foreach ($balances as $b) {
      if ((int) $b['unassigned'] !== 0) { $hasUnassigned = true; break; }
  }
?>

<div class="card stat-card mb-3">
  <div class="card-body">
    <form method="get" action="<?= site_url('manager/reports/stock') ?>" class="row g-2 align-items-end">
      <div class="col-md-2">
        <label class="form-label">Dari</label>
        <input type="date" name="from" value="<?= esc($from) ?>" class="form-control">
      </div>
      <div class="col-md-2">
        <label class="form-label">Sampai</label>
        <input type="date" name="to" value="<?= esc($to) ?>" class="form-control">
      </div>
      <div class="col-md-2">
        <label class="form-label">Gudang</label>
        <select name="warehouse_id" class="form-select">
          <option value="">Semua</option>
          <?php foreach ($warehouses as $w): ?>
            <option value="<?= $w['id'] ?>" <?= (int) $warehouse_id === (int) $w['id'] ? 'selected' : '' ?>><?= esc($w['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Produk (mutasi)</label>
        <select name="product_id" class="form-select">
          <option value="">Semua</option>
          <?php foreach ($products as $p): ?>
            <option value="<?= $p['id'] ?>" <?= (int) $product_id === (int) $p['id'] ? 'selected' : '' ?>>
              <?= esc($p['code'] . ' - ' . $p['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Jenis Mutasi</label>
        <select name="type" class="form-select">
          <option value="">Semua</option>
          <?php foreach (['IN' => 'Masuk (IN)', 'OUT' => 'Keluar (OUT)', 'ADJUST' => 'Penyesuaian'] as $k => $v): ?>
            <option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-1 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill" title="Tampilkan"><i class="bi bi-funnel"></i></button>
        <a href="<?= site_url('manager/reports/stock') ?>" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
      </div>
    </form>
  </div>
</div>

<div class="card stat-card mb-3">
  <div class="card-body">
    <h6 class="fw-semibold text-erp-brown mb-3">
      Stok Saat Ini per Produk
      <?php if ($warehouse_id && ! empty($whCols)): ?>
        <span class="text-muted fw-normal">(<?= esc($whCols[0]['name']) ?>)</span>
      <?php endif; ?>
    </h6>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Produk</th>
            <th>Kategori</th>
            <?php foreach ($whCols as $w): ?>
              <th class="text-end"><?= esc($w['name']) ?></th>
            <?php endforeach; ?>
            <?php if (! $warehouse_id && $hasUnassigned): ?>
              <th class="text-end">Tanpa Gudang</th>
            <?php endif; ?>
            <th class="text-end"><?= $warehouse_id ? 'Stok' : 'Total' ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($balances)): ?>
            <tr><td colspan="<?= 4 + count($whCols) ?>" class="text-center text-secondary py-4">Belum ada produk.</td></tr>
          <?php endif; ?>
          <?php foreach ($balances as $b): ?>
            <tr>
              <td class="fw-medium"><?= esc($b['code']) ?></td>
              <td><?= esc($b['name']) ?></td>
              <td><?= esc($b['category_name'] ?? '-') ?></td>
              <?php foreach ($whCols as $w): ?>
                <td class="text-end"><?= (int) ($b['by_wh'][$w['id']] ?? 0) ?></td>
              <?php endforeach; ?>
              <?php if (! $warehouse_id && $hasUnassigned): ?>
                <td class="text-end"><?= (int) $b['unassigned'] ?></td>
              <?php endif; ?>
              <td class="text-end fw-semibold">
                <?= (int) $b['stock'] ?> <?= esc($b['unit']) ?>
                <?php if ((int) $b['stock'] <= 0): ?>
                  <span class="badge text-bg-danger ms-1">Habis</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card stat-card">
  <div class="card-body">
    <h6 class="fw-semibold text-erp-brown mb-3">
      Histori Mutasi Stok, <?= date('d/m/Y', strtotime($from)) ?> sampai <?= date('d/m/Y', strtotime($to)) ?>
    </h6>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Produk</th>
            <th>Gudang</th>
            <th>Jenis</th>
            <th>Referensi</th>
            <th class="text-end">Perubahan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($movements)): ?>
            <tr><td colspan="6" class="text-center text-secondary py-4">Tidak ada mutasi pada periode ini.</td></tr>
          <?php endif; ?>
          <?php foreach ($movements as $m): ?>
            <?php
              $qty   = (int) $m['quantity_change'];
              $badge = ['IN' => 'success', 'OUT' => 'danger', 'ADJUST' => 'warning'][$m['movement_type']] ?? 'secondary';
            ?>
            <tr>
              <td><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></td>
              <td><?= esc($m['product_code'] . ' - ' . $m['product_name']) ?></td>
              <td><?= esc($m['warehouse_name'] ?? '-') ?></td>
              <td><span class="badge text-bg-<?= $badge ?>"><?= esc($m['movement_type']) ?></span></td>
              <td>
                <?= esc($m['reference_type'] ?? '-') ?> #<?= esc($m['reference_id'] ?? '-') ?>
                <?php if (! empty($m['reason'])): ?>
                  <small class="text-muted d-block"><?= esc($m['reason']) ?></small>
                <?php endif; ?>
              </td>
              <td class="text-end fw-medium <?= $qty < 0 ? 'text-danger' : 'text-success' ?>">
                <?= ($qty > 0 ? '+' : '') . $qty ?> <?= esc($m['product_unit']) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if (count($movements) >= 300): ?>
      <small class="text-muted d-block mt-2">Menampilkan 300 mutasi terbaru. Persempit periode atau pilih produk untuk hasil yang lebih spesifik.</small>
    <?php endif; ?>
  </div>
</div>

<?= $this->endSection() ?>
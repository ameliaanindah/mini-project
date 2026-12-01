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
        <label class="form-label">Produk</label>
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

<?php
  $statusBadge = static function (string $st): string {
      return match ($st) {
          'habis'    => '<span class="badge text-bg-danger">Habis</span>',
          'menipis'  => '<span class="badge text-bg-warning">Menipis</span>',
          'berlebih' => '<span class="badge text-bg-info">Melebihi Max</span>',
          default    => '<span class="badge text-bg-success">Aman</span>',
      };
  };
  // [unit => qty] -> "7 Tube · 0 Botol"
  $fmtTotals = static function (array $t): string {
      $out = [];
      foreach ($t as $unit => $q) { $out[] = number_format((int) $q, 0, ',', '.') . ' ' . esc($unit); }
      return implode(' · ', $out);
  };
  $whBadge = static fn (string $g, string $val): string =>
      '<span class="badge text-bg-light border text-dark fw-normal me-1 mb-1">' . esc($g) . ': <b>' . $val . '</b></span>';
?>
<style>
  .grp-row{ cursor:pointer; }
  .grp-row .chev{ transition: transform .15s; display:inline-block; }
  .grp-row.open .chev{ transform: rotate(90deg); }
  .child-row td{ background:#FAF7F8 !important; border-top:0; }
  .child-row td:first-child{ padding-left:2.2rem; }
</style>

<div class="card stat-card mb-3">
  <div class="card-body">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h6 class="fw-semibold text-erp-brown mb-0">
        Stok Saat Ini per Produk
        <?php if ($warehouse_id && ! empty($whCols)): ?>
          <span class="text-muted fw-normal">(<?= esc($whCols[0]['name']) ?>)</span>
        <?php endif; ?>
      </h6>
      <div class="d-flex flex-wrap gap-2 small">
        <span class="badge text-bg-light border text-dark"><?= $stockSummary['products'] ?> produk · <?= $stockSummary['codes'] ?> kode</span>
        <span class="badge text-bg-danger"><?= $stockSummary['habis'] ?> habis</span>
        <span class="badge text-bg-warning"><?= $stockSummary['menipis'] ?> menipis</span>
        <span class="badge text-bg-info"><?= $stockSummary['berlebih'] ?> melebihi max</span>
        <button type="button" class="btn btn-sm btn-outline-secondary py-0" id="btnToggleAll">Buka semua</button>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Produk</th>
            <th>Kategori</th>
            <th>Stok per Gudang</th>
            <th class="text-end">Total</th>
            <th class="text-end">Min</th>
            <th class="text-end">Max</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($groups)): ?>
            <tr><td colspan="7" class="text-center text-secondary py-4">Tidak ada produk untuk filter ini.</td></tr>
          <?php endif; ?>

          <?php foreach ($groups as $gi => $g): ?>
            <?php $multi = count($g['items']) > 1; $one = $g['items'][0]; ?>

            <?php if (! $multi): ?>
              <!-- Produk dengan 1 kode: satu baris lengkap -->
              <tr>
                <td>
                  <div class="fw-medium"><?= esc($g['name']) ?></div>
                  <span class="badge text-bg-light border text-dark fw-normal"><?= esc($one['code']) ?></span>
                </td>
                <td><?= esc($g['category']) ?></td>
                <td>
                  <?php if (! $one['loc']): ?><span class="text-secondary">—</span><?php endif; ?>
                  <?php foreach ($one['loc'] as $variant => $locs): ?>
                    <div>
                      <?php if ((string) $variant !== ''): ?><b class="small"><?= esc($variant) ?></b> <?php endif; ?>
                      <?php foreach ($locs as $l): ?><?= $whBadge($l['gudang'], number_format($l['qty'], 0, ',', '.')) ?><?php endforeach; ?>
                    </div>
                  <?php endforeach; ?>
                </td>
                <td class="text-end fw-semibold"><?= $fmtTotals($g['totals']) ?></td>
                <td class="text-end"><?= $one['min'] ?></td>
                <td class="text-end"><?= $one['max'] ?></td>
                <td><?= $statusBadge($one['status']) ?></td>
              </tr>

            <?php else: ?>
              <!-- Beberapa kode, nama sama: baris ringkasan + rincian per kode -->
              <tr class="grp-row" data-g="<?= $gi ?>">
                <td>
                  <div class="fw-medium"><i class="bi bi-chevron-right chev me-1"></i><?= esc($g['name']) ?></div>
                  <?php foreach ($g['items'] as $it): ?>
                    <span class="badge text-bg-light border text-dark fw-normal"><?= esc($it['code']) ?></span>
                  <?php endforeach; ?>
                </td>
                <td><?= esc($g['category']) ?></td>
                <td>
                  <?php $any = false; foreach ($g['wh'] as $gudang => $byUnit):
                      $parts = [];
                      foreach ($byUnit as $unit => $q) { if ($q !== 0) $parts[] = number_format($q, 0, ',', '.') . ' ' . esc($unit); }
                      if (! $parts) continue; $any = true; ?>
                    <?= $whBadge((string) $gudang, implode(' · ', $parts)) ?>
                  <?php endforeach; ?>
                  <?php if (! $any): ?><span class="text-secondary">—</span><?php endif; ?>
                </td>
                <td class="text-end fw-semibold"><?= $fmtTotals($g['totals']) ?></td>
                <td class="text-end text-secondary">—</td>
                <td class="text-end text-secondary">—</td>
                <td>
                  <?php $c = $g['counts']; ?>
                  <?php if ($c['habis'] === count($g['items'])): ?>
                    <span class="badge text-bg-danger">Habis</span>
                  <?php elseif (! $c['habis'] && ! $c['menipis'] && ! $c['berlebih']): ?>
                    <span class="badge text-bg-success">Aman</span>
                  <?php else: ?>
                    <?php if ($c['habis']): ?><span class="badge text-bg-danger"><?= $c['habis'] ?> kode habis</span><?php endif; ?>
                    <?php if ($c['menipis']): ?><span class="badge text-bg-warning"><?= $c['menipis'] ?> menipis</span><?php endif; ?>
                    <?php if ($c['berlebih']): ?><span class="badge text-bg-info"><?= $c['berlebih'] ?> melebihi max</span><?php endif; ?>
                  <?php endif; ?>
                </td>
              </tr>

              <?php foreach ($g['items'] as $it): ?>
                <tr class="child-row d-none" data-child="<?= $gi ?>">
                  <td><span class="fw-medium"><?= esc($it['code']) ?></span> <span class="text-secondary small">(<?= esc($it['unit']) ?>)</span></td>
                  <td></td>
                  <td>
                    <?php if (! $it['loc']): ?><span class="text-secondary">—</span><?php endif; ?>
                    <?php foreach ($it['loc'] as $variant => $locs): ?>
                      <div>
                        <?php if ((string) $variant !== ''): ?><b class="small"><?= esc($variant) ?></b> <?php endif; ?>
                        <?php foreach ($locs as $l): ?><?= $whBadge($l['gudang'], number_format($l['qty'], 0, ',', '.')) ?><?php endforeach; ?>
                      </div>
                    <?php endforeach; ?>
                  </td>
                  <td class="text-end fw-semibold"><?= number_format($it['stock'], 0, ',', '.') ?> <?= esc($it['unit']) ?></td>
                  <td class="text-end"><?= $it['min'] ?></td>
                  <td class="text-end"><?= $it['max'] ?></td>
                  <td><?= $statusBadge($it['status']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <small class="text-muted d-block mt-2">Tabel ini menampilkan stok saat ini (filter Gudang dan Produk berlaku; filter tanggal dan jenis mutasi hanya untuk Histori Mutasi di bawah). Produk dengan nama sama tetapi kode berbeda digabung dalam satu baris; klik baris untuk melihat rincian per kode. Total dihitung per satuan.</small>
  </div>
</div>

<script>
(function () {
  const setOpen = (row, open) => {
    row.classList.toggle('open', open);
    document.querySelectorAll('[data-child="' + row.dataset.g + '"]').forEach(r => r.classList.toggle('d-none', !open));
  };
  document.querySelectorAll('.grp-row').forEach(row => {
    row.addEventListener('click', () => setOpen(row, !row.classList.contains('open')));
  });
  const btn = document.getElementById('btnToggleAll');
  let allOpen = false;
  if (btn) btn.addEventListener('click', () => {
    allOpen = !allOpen;
    document.querySelectorAll('.grp-row').forEach(r => setOpen(r, allOpen));
    btn.textContent = allOpen ? 'Tutup semua' : 'Buka semua';
  });
})();
</script>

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
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('partials/_flash') ?>

<!-- Filter Card -->
<div class="card stat-card mb-3">
  <div class="card-body">
    <form method="get" action="<?= site_url('manager/reports/purchases') ?>" class="row g-2 align-items-end">
      <div class="col-md-2">
        <label class="form-label">Dari</label>
        <input type="date" name="from" value="<?= esc($from) ?>" class="form-control">
      </div>
      <div class="col-md-2">
        <label class="form-label">Sampai</label>
        <input type="date" name="to" value="<?= esc($to) ?>" class="form-control">
      </div>
      <div class="col-md-3">
        <label class="form-label">Supplier</label>
        <select name="supplier_id" class="form-select">
          <option value="">Semua Supplier</option>
          <?php foreach ($suppliers as $s): ?>
            <option value="<?= $s['id'] ?>" <?= (int) $supplier_id === (int) $s['id'] ? 'selected' : '' ?>>
              <?= esc($s['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="">Semua Status</option>
          <?php foreach (['Draft', 'Pending', 'Approved', 'Partially Received', 'Received', 'Cancelled', 'Rejected'] as $st): ?>
            <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i> Filter</button>
        <a href="<?= site_url('manager/reports/purchases') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
      </div>
    </form>
  </div>
</div>

<!-- Summary Card -->
<div class="row g-3 mb-3">
  <div class="col-md-3">
    <div class="card stat-card bg-light border-0 h-100">
      <div class="card-body">
        <div class="text-muted small mb-1">Total Dokumen (PO)</div>
        <h4 class="mb-0 fw-bold"><?= number_format($summary['count']) ?></h4>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card stat-card bg-light border-0 h-100">
      <div class="card-body">
        <div class="text-muted small mb-1">PO Valid</div>
        <h4 class="mb-0 fw-bold text-success"><?= number_format($summary['valid']) ?></h4>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card stat-card bg-light border-0 h-100">
      <div class="card-body">
        <div class="text-muted small mb-1">PO Dibatalkan</div>
        <h4 class="mb-0 fw-bold text-danger"><?= number_format($summary['cancelled']) ?></h4>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card stat-card bg-light border-0 h-100">
      <div class="card-body">
        <div class="text-muted small mb-1">Total Nilai Pembelian</div>
        <h5 class="mb-0 fw-bold text-primary"><?= rupiah($summary['total']) ?></h5>
      </div>
    </div>
  </div>
</div>

<!-- Tabel Data -->
<div class="card stat-card">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h6 class="mb-0 fw-semibold text-erp-brown">Rincian Pembelian</h6>
      <span class="text-muted small"><?= date('d/m/Y', strtotime($from)) ?> - <?= date('d/m/Y', strtotime($to)) ?></span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>No. PO</th>
            <th>Tanggal</th>
            <th>Supplier</th>
            <th class="text-end">Total</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="5" class="text-center text-secondary py-4">Tidak ada data pembelian pada periode ini.</td></tr>
          <?php endif; ?>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="fw-medium"><?= esc($r['po_number'] ?? '-') ?></td>
              <td><?= isset($r['order_date']) ? date('d/m/Y', strtotime($r['order_date'])) : '-' ?></td>
              <td><?= esc($r['supplier_name'] ?? '-') ?></td>
              <td class="text-end fw-medium"><?= rupiah($r['total'] ?? 0) ?></td>
              <td><?= status_badge($r['status']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
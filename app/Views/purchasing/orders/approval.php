<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('partials/_flash') ?>

<div class="card stat-card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0 fw-semibold text-erp-brown">Daftar PO Menunggu Persetujuan</h6>
            <span class="badge bg-warning text-dark"><?= count($rows) ?> PO</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>No. PO</th>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th>Dibuat Oleh</th>
                        <th class="text-end">Total</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="7" class="text-center text-secondary py-4">Tidak ada PO yang menunggu persetujuan.</td></tr>
                <?php endif; ?>

                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="fw-medium"><?= esc($r['po_number']) ?></td>
                        <td><?= esc(date('d/m/Y', strtotime($r['order_date']))) ?></td>
                        <td><?= esc($r['supplier_name'] ?? '-') ?></td>
                        <td><?= esc($r['created_by_name'] ?? '-') ?></td>
                        <td class="text-end"><?= rupiah($r['total_amount'] ?? 0) ?></td>
                        <td><?= status_badge($r['status']) ?></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= site_url("purchasing/orders/{$r['id']}") ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-eye"></i> Tinjau
                            </a>

                            <form action="<?= site_url("purchasing/orders/{$r['id']}/approve") ?>" method="post"
                                  class="d-inline" onsubmit="return confirm('Setujui PO <?= esc($r['po_number'], 'js') ?> ini?')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-success">
                                    <i class="bi bi-check2"></i> Setujui
                                </button>
                            </form>

                            <button type="button" class="btn btn-sm btn-danger"
                                    data-bs-toggle="modal" data-bs-target="#rejectModal<?= $r['id'] ?>">
                                <i class="bi bi-x-lg"></i> Tolak
                            </button>
                        </td>
                    </tr>

                    <!-- Modal Reject per baris -->
                    <div class="modal fade" id="rejectModal<?= $r['id'] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <form action="<?= site_url("purchasing/orders/{$r['id']}/reject") ?>" method="post">
                                <?= csrf_field() ?>
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Tolak PO <?= esc($r['po_number']) ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <label class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
                                        <textarea name="cancel_reason" class="form-control" rows="3"
                                                  required minlength="5" maxlength="500"
                                                  placeholder="Contoh: Harga tidak sesuai kesepakatan."></textarea>
                                        <small class="text-secondary">Minimal 5 karakter, maksimal 500.</small>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-danger">Tolak PO</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
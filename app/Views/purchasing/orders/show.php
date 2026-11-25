<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('partials/_flash') ?>

<!-- HEADER & TOMBOL AKSI -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <!-- Tombol Kembali -->
    <a href="<?= site_url('purchasing/orders') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>

    <!-- Grup Tombol Aksi -->
    <div class="d-flex gap-2 flex-wrap">
        <?php if ($canEdit): ?>
            <a href="<?= site_url("purchasing/orders/{$po['id']}/edit") ?>" class="btn btn-outline-dark">
                <i class="bi bi-pencil me-1"></i>Ubah
            </a>
        <?php endif; ?>

        <!-- STATUS DRAFT (Staf bisa Ajukan) -->
        <?php if ($po['status'] === 'Draft'): ?>
            <form method="post" action="<?= site_url("purchasing/orders/{$po['id']}/submit") ?>"
                  onsubmit="return confirm('Ajukan PO <?= esc($po['po_number'], 'js') ?> ke Manajer?')">
                <?= csrf_field() ?>
                <button class="btn btn-primary">
                    <i class="bi bi-send me-1"></i>Ajukan ke Manajer
                </button>
            </form>
        <?php endif; ?>

        <!-- STATUS PENDING (Khusus Manajer) -->
        <?php if ($po['status'] === 'Pending' && session('role') === 'Manajer'): ?>
            <!-- Tombol Setujui -->
            <form method="post" action="<?= site_url("purchasing/orders/{$po['id']}/approve") ?>"
                  onsubmit="return confirm('Setujui PO <?= esc($po['po_number'], 'js') ?> ini?')">
                <?= csrf_field() ?>
                <button class="btn btn-success">
                    <i class="bi bi-check-lg me-1"></i>Setujui
                </button>
            </form>
            <!-- Tombol Tolak (Memicu Modal) -->
            <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                <i class="bi bi-x-lg me-1"></i>Tolak
            </button>
        <?php endif; ?>

        <!-- STATUS PENDING (Info untuk Staf) -->
        <?php if ($po['status'] === 'Pending' && session('role') !== 'Manajer'): ?>
            <button class="btn btn-secondary" disabled>
                <i class="bi bi-hourglass-split me-1"></i>Menunggu Persetujuan
            </button>
        <?php endif; ?>

        <!-- Tombol Batalkan (Hanya Staf, status Draft/Pending) -->
        <?php if ($canCancel && in_array($po['status'], ['Draft', 'Pending']) && session('role') !== 'Manajer'): ?>
            <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal">
                <i class="bi bi-x-lg me-1"></i>Batalkan
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- CARD INFO UTAMA PO -->
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <div class="text-muted small">Nomor PO</div>
                <div class="fs-5 fw-semibold"><?= esc($po['po_number']) ?></div>
            </div>
            <div><?= status_badge($po['status']) ?></div>
        </div>

        <div class="row g-3">
            <div class="col-md-4">
                <div class="text-muted small">Supplier</div>
                <div><?= esc($po['supplier_name']) ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Tanggal PO</div>
                <div><?= esc(date('d/m/Y', strtotime($po['order_date']))) ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Dibuat oleh</div>
                <div><?= esc($po['created_by_name']) ?></div>
            </div>
            
            <?php if (! empty($po['approved_by_name'])): ?>
                <div class="col-md-4">
                    <div class="text-muted small">Disetujui oleh</div>
                    <div>
                        <?= esc($po['approved_by_name']) ?>
                        <span class="text-muted small">(<?= esc(date('d/m/Y H:i', strtotime($po['approved_at']))) ?>)</span>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (! empty($po['notes'])): ?>
                <div class="col-12">
                    <div class="text-muted small">Catatan</div>
                    <div><?= nl2br(esc($po['notes'])) ?></div>
                </div>
            <?php endif; ?>

            <!-- TAMPILKAN ALASAN DIBATALKAN / DITOLAK -->
            <?php if (in_array($po['status'], ['Cancelled', 'Rejected']) && ! empty($po['cancel_reason'])): ?>
                <div class="col-12">
                    <div class="alert alert-danger mb-0">
                        <span class="fw-semibold">
                            <?= $po['status'] === 'Rejected' ? 'Alasan ditolak Manajer:' : 'Alasan pembatalan:' ?>
                        </span> 
                        <?= esc($po['cancel_reason']) ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- CARD DAFTAR ITEM PESANAN -->
<div class="card">
    <div class="card-header fw-semibold">Item Pesanan</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Kode</th>
                    <th>Produk</th>
                    <th>Catatan</th>
                    <th class="text-end">Qty</th>
                    <th>Satuan</th>
                    <th class="text-end">Harga satuan</th>
                    <th class="text-end">Subtotal</th>
                    <th class="text-end">Diterima</th>
                    <th class="text-end">Sisa</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($po['items'] as $i => $it): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= esc($it['product_code']) ?></td>
                        <td><?= esc($it['product_name']) ?></td>
                        <td><?= esc($it['notes'] ?? '-') ?></td>
                        <td class="text-end"><?= esc($it['quantity']) ?></td>
                        <td><?= esc($it['product_unit']) ?></td>
                        <td class="text-end"><?= rupiah($it['unit_price']) ?></td>
                        <td class="text-end"><?= rupiah($it['subtotal']) ?></td>
                        <td class="text-end"><?= esc($it['received_quantity']) ?></td>
                        <td class="text-end"><?= esc($it['remaining_quantity']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="7" class="text-end">Total</th>
                    <th class="text-end"><?= rupiah($po['total_amount']) ?></th>
                    <th colspan="2"></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- MODAL PEMBATALAN PO (Untuk Staf) -->
<?php if ($canCancel && in_array($po['status'], ['Draft', 'Pending']) && session('role') !== 'Manajer'): ?>
<div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url("purchasing/orders/{$po['id']}/cancel") ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Batalkan <?= esc($po['po_number']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">Alasan pembatalan <span class="text-danger">*</span></label>
                <textarea name="cancel_reason" rows="3" minlength="5" maxlength="500" class="form-control" required></textarea>
                <div class="form-text">PO yang dibatalkan tidak dapat diaktifkan kembali.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                <button class="btn btn-danger">Batalkan PO</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- MODAL PENOLAKAN PO (Untuk Manajer) -->
<?php if ($po['status'] === 'Pending' && session('role') === 'Manajer'): ?>
<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url("purchasing/orders/{$po['id']}/reject") ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Tolak <?= esc($po['po_number']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">Alasan penolakan <span class="text-danger">*</span></label>
                <textarea name="cancel_reason" rows="3" minlength="5" maxlength="500" class="form-control" placeholder="Contoh: Stok masih banyak, PO tidak dibutuhkan." required></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                <button class="btn btn-danger">Tolak PO</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
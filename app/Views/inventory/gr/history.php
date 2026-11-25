<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('partials/_flash') ?>

<div class="card stat-card">
    <div class="card-body">
        <h6 class="fw-semibold text-erp-brown mb-3">Riwayat Penerimaan Barang</h6>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>No. GR</th>
                        <th>Tanggal Terima</th>
                        <th>No. PO</th>
                        <th>Supplier</th>
                        <th>Gudang Tujuan</th>
                        <th>Penerima</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada riwayat penerimaan barang.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="fw-medium"><?= esc($r['gr_number']) ?></td>
                            <td><?= date('d/m/Y', strtotime($r['receipt_date'])) ?></td>
                            <td><?= esc($r['po_number'] ?? '-') ?></td>
                            <td><?= esc($r['supplier_name'] ?? '-') ?></td>
                            <td><?= esc($r['warehouse_name'] ?? '-') ?></td>
                            <td><?= esc($r['receiver_name'] ?? '-') ?></td>
                            <td class="text-end">
                                <!-- Opsional: Detail GR -->
                                <button class="btn btn-sm btn-outline-secondary" onclick="alert('Fitur detail GR belum tersedia.')">
                                    <i class="bi bi-eye"></i> Detail
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
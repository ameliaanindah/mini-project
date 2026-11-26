<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1 class="mb-3">Pengiriman (DO)</h1>

<div class="btn-group mb-3">
    <a href="<?= site_url('delivery') ?>"
       class="btn <?= $status === 'Open' ? 'btn-dark' : 'btn-outline-dark' ?>">Perlu Dikirim</a>
    <a href="<?= site_url('delivery?status=Delivered') ?>"
       class="btn <?= $status === 'Delivered' ? 'btn-dark' : 'btn-outline-dark' ?>">Sudah Terkirim</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Ref. SO</th>
                    <th>Tanggal Order</th>
                    <th>Tujuan</th>
                    <th class="text-end">Total Qty</th>
                    <th>Status Kirim</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (! $rows): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data pengiriman.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($r['so_number']) ?></td>
                        <td><?= date('d/m/Y', strtotime($r['order_date'])) ?></td>
                        <td><?= esc($r['customer_name'] ?? '-') ?></td>
                        <td class="text-end"><?= (int) $r['total_qty'] ?></td>
                        <td>
                            <?php if ($r['status'] === 'Open'): ?>
                                <span class="badge bg-warning text-dark">Menunggu Dikirim</span>
                            <?php else: ?>
                                <span class="badge bg-success">Terkirim</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <a href="<?= site_url('sales/orders/' . $r['id']) ?>" class="btn btn-sm btn-outline-dark">
                                <?= $r['status'] === 'Open' ? 'Proses Kirim' : 'Detail' ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
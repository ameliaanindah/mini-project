<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="page-header d-flex justify-content-between align-items-center">
    <h1 class="page-title">Sales Order</h1>
    <a href="/sales/orders/new" class="btn btn-primary">+ Buat SO</a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<!-- ============ FILTER ============ -->
<form method="get" class="card mb-3">
    <div class="card-body">
        <div class="row g-2">
            <div class="col-md-4">
                <input type="text" name="q" value="<?= esc($search) ?>"
                       class="form-control" placeholder="Cari SO / customer...">
            </div>
            <div class="col-md-3">
                <select name="product_id" class="form-select">
                    <option value="">— Semua Produk —</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= $p['product_id'] ?>"
                            <?= $productId == $p['product_id'] ? 'selected' : '' ?>>
                            <?= esc($p['code'] . ' — ' . $p['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="warehouse_id" class="form-select">
                    <option value="">— Semua Gudang —</option>
                    <?php foreach ($warehouses as $w): ?>
                        <option value="<?= $w['id'] ?>"
                            <?= $warehouseId == $w['id'] ? 'selected' : '' ?>>
                            <?= esc($w['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100">Filter</button>
            </div>
        </div>
    </div>
</form>

<!-- ============ LIST ============ -->
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. SO</th>
                    <th>Tanggal</th>
                    <th>Customer</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><a href="/sales/orders/<?= $r['id'] ?>"><?= esc($r['so_number']) ?></a></td>
                            <td><?= esc($r['order_date']) ?></td>
                            <td><?= esc($r['customer_name'] ?? '-') ?></td>
                            <td>
                                <?php
                                $badge = match ($r['status']) {
                                    'Open'      => 'success',
                                    'Cancelled' => 'danger',
                                    default     => 'secondary',
                                };
                                ?>
                                <span class="badge bg-<?= $badge ?>"><?= esc($r['status']) ?></span>
                            </td>
                            <td class="text-end">
                                <a href="/sales/orders/<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
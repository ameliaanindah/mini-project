<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('partials/stock_shortage_alert', ['mode' => 'po']) ?>
<?= $this->include('partials/_flash') ?>
<?php
// Cek SO dengan stok kurang beserta detail barangnya
$db = db_connect();
$shortSOs = $db->query("
    SELECT 
        so.id AS so_id, 
        so.so_number, 
        c.name AS customer_name,
        p.name AS product_name,
        soi.variant,
        soi.quantity AS qty_order,
        COALESCE((
            SELECT SUM(sm.quantity_change)
            FROM stock_movements sm
            WHERE sm.product_id = soi.product_id 
              AND sm.warehouse_id = soi.warehouse_id 
              AND sm.variant = soi.variant
        ), 0) AS stock_now
    FROM sales_orders so
    JOIN sales_order_items soi ON soi.sales_order_id = so.id
    JOIN products p ON p.id = soi.product_id
    LEFT JOIN customers c ON c.id = so.customer_id
    WHERE so.status = 'Open'
    AND soi.quantity > COALESCE((
            SELECT SUM(sm.quantity_change)
            FROM stock_movements sm
            WHERE sm.product_id = soi.product_id 
              AND sm.warehouse_id = soi.warehouse_id 
              AND sm.variant = soi.variant
        ), 0)
    ORDER BY so.id DESC
")->getResultArray();
?>

<?php if (!empty($shortSOs)): ?>
    <div class="alert alert-danger mb-4 shadow-sm" style="border-left: 5px solid #dc3545;">
        
        <!-- HEADER BISA DIKLIK UNTUK BUKA/TUTUP -->
        <div class="d-flex justify-content-between align-items-center" 
             data-bs-toggle="collapse" 
             data-bs-target="#detailKurang" 
             aria-expanded="false" 
             aria-controls="detailKurang"
             style="cursor: pointer;">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-4 me-2"></i>
                <div>
                    <h5 class="alert-heading mb-0 fw-bold">Perhatian Purchasing!</h5>
                    <small class="text-dark">Terdapat <b><?= count($shortSOs) ?></b> item yang stoknya kurang. <u>Klik di sini untuk melihat detail.</u></small>
                </div>
            </div>
            <i class="bi bi-chevron-down fs-5"></i>
        </div>

        <!-- ISI TABEL (TERTUTUP DEFAULT) -->
        <div class="collapse mt-3" id="detailKurang">
            <div class="table-responsive bg-white rounded border">
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No. SO</th>
                            <th>Customer</th>
                            <th>Produk yang Kurang</th>
                            <th class="text-center">Diminta</th>
                            <th class="text-center">Stok (Tersedia)</th>
                            <th class="text-center text-danger">Kurang</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($shortSOs as $s): ?>
                            <?php 
                                $stokAman = $s['stock_now'] < 0 ? 0 : (int)$s['stock_now']; 
                                $kurang = (int)$s['qty_order'] - $stokAman;
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($s['so_number']) ?></td>
                                <td><?= esc($s['customer_name'] ?? '-') ?></td>
                                <td><?= esc($s['product_name']) ?> <?= $s['variant'] ? '('.$s['variant'].')' : '' ?></td>
                                <td class="text-center"><?= (int)$s['qty_order'] ?></td>
                                <td class="text-center"><?= $stokAman ?></td>
                                <td class="text-center fw-bold text-danger"><?= $kurang ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
    </div>
<?php endif; ?>



<!-- JUMLAH DATA -->
<div class="mb-3">
    <span class="text-muted small">
        <?= esc($total) ?> PO ditemukan
    </span>
</div>

<!-- FILTER PURCHASE ORDER -->
<div class="card mb-3">
    <div class="card-body p-3">
        <form method="get"
              action="<?= site_url('purchasing/orders') ?>"
              class="row g-2 align-items-center">

            <div class="col-12 col-lg-5">
                <input
                    type="text"
                    name="q"
                    value="<?= esc($search) ?>"
                    class="form-control"
                    placeholder="Cari nomor PO atau supplier..."
                >
            </div>

            <div class="col-12 col-lg-3">
                <select name="status" class="form-select">
                    <option value="">Semua status</option>

                    <?php foreach ($statuses as $s): ?>
                        <option value="<?= esc($s) ?>"
                            <?= $status === $s ? 'selected' : '' ?>>
                            <?= esc($s) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="col-12 col-lg-4">
                <div class="d-flex align-items-center gap-2 flex-wrap">

                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-search me-1"></i>
                        Cari
                    </button>

                    <a href="<?= site_url('purchasing/orders') ?>"
                       class="btn btn-outline-secondary">
                        Reset
                    </a>

                    <a href="<?= site_url('purchasing/orders/new') ?>"
                       class="btn btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>
                        Buat PO
                    </a>

                </div>
            </div>

        </form>
    </div>
</div>


<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>No. PO</th>
                    <th>Tanggal</th>
                    <th>Supplier</th>
                    <th class="text-end">Item</th>
                    <th class="text-end">Total</th>
                    <th>Status</th>
                    <th>Dibuat oleh</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (! $rows): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada Purchase Order.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($r['po_number']) ?></td>
                        <td><?= esc(date('d/m/Y', strtotime($r['order_date']))) ?></td>
                        <td><?= esc($r['supplier_name']) ?></td>
                        <td class="text-end"><?= esc($r['item_count']) ?></td>
                        <td class="text-end"><?= rupiah($r['total_amount']) ?></td>
                        <td><?= status_badge($r['status']) ?></td>
                        <td><?= esc($r['created_by_name']) ?></td>
                        <td class="text-end">
                            <a href="<?= site_url('purchasing/orders/' . $r['id']) ?>" class="btn btn-sm btn-outline-dark">
                                Detail
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <?php $qs = fn (int $p) => '?' . http_build_query(array_filter(['q' => $search, 'status' => $status, 'page' => $p])); ?>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <span class="small text-muted">Halaman <?= $page ?> dari <?= $pages ?></span>
            <div class="btn-group">
                <a class="btn btn-sm btn-outline-secondary <?= $page <= 1 ? 'disabled' : '' ?>"
                   href="<?= site_url('purchasing/orders') . $qs($page - 1) ?>">Sebelumnya</a>
                <a class="btn btn-sm btn-outline-secondary <?= $page >= $pages ? 'disabled' : '' ?>"
                   href="<?= site_url('purchasing/orders') . $qs($page + 1) ?>">Berikutnya</a>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
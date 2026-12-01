
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<style>
    .so-filter-card,
    .so-list-card {
        border: 1px solid #E9ECF2 !important;
        border-radius: 15px !important;
        box-shadow: 0 3px 12px rgba(45, 35, 55, .045) !important;
        overflow: hidden;
    }

    .so-filter-card .card-body {
        padding: 20px;
    }

    .so-filter-card .form-control,
    .so-filter-card .form-select {
        min-height: 44px;
        border-radius: 10px !important;
    }

    .so-filter-card .btn {
        min-height: 44px;
        border-radius: 10px !important;
        font-weight: 600;
    }

    .so-list-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 17px 20px;
        background: #FFFFFF;
        border-bottom: 1px solid #EEF0F4;
    }

    .so-list-title {
        margin: 0;
        color: #303647;
        font-size: 13px;
        font-weight: 700;
    }

    .so-list-subtitle {
        margin: 4px 0 0;
        color: #939AA8;
        font-size: 10px;
    }

    .so-create-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 10px 17px;
        color: #FFFFFF !important;
        background: linear-gradient(135deg, #E46A8D, #CC3A63) !important;
        border: none !important;
        border-radius: 9px !important;
        font-size: 11px;
        font-weight: 600;
        box-shadow: 0 4px 10px rgba(204, 58, 99, .17);
        transition: .2s ease;
    }

    .so-create-btn:hover {
        color: #FFFFFF !important;
        background: linear-gradient(135deg, #D6537B, #A92D50) !important;
        transform: translateY(-2px);
        box-shadow: 0 6px 14px rgba(204, 58, 99, .22);
    }

    .so-filter-btn {
        color: #FFFFFF !important;
        background: linear-gradient(135deg, #E46A8D, #CC3A63) !important;
        border: none !important;
        box-shadow: 0 3px 9px rgba(204, 58, 99, .13);
    }

    .so-filter-btn:hover {
        color: #FFFFFF !important;
        background: linear-gradient(135deg, #D6537B, #A92D50) !important;
    }

    .so-table {
        margin: 0;
        font-size: 11px;
    }

    .so-table thead th {
        padding: 14px 17px !important;
        background: #F8F8FB !important;
        color: #727A8B !important;
        border-bottom: 1px solid #E9ECF2 !important;
        font-size: 9px !important;
        font-weight: 700 !important;
        letter-spacing: .5px;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .so-table tbody td {
        padding: 13px 17px !important;
        color: #555E70;
        border-bottom: 1px solid #F0F1F5 !important;
        vertical-align: middle;
    }

    .so-table tbody tr:last-child td {
        border-bottom: none !important;
    }

    .so-table tbody tr:hover td {
        background: #FFF8FA !important;
    }

    .so-number {
        color: #B83259 !important;
        font-weight: 700;
        text-decoration: none;
    }

    .so-number:hover {
        color: #CC3A63 !important;
        text-decoration: underline;
    }

    .so-detail-btn {
        min-width: 64px;
        padding: 6px 12px !important;
        color: #CC3A63 !important;
        background: #FFFFFF !important;
        border: 1px solid #EBC8D3 !important;
        border-radius: 8px !important;
        font-size: 10px !important;
        font-weight: 600 !important;
    }

    .so-detail-btn:hover {
        color: #FFFFFF !important;
        background: #CC3A63 !important;
        border-color: #CC3A63 !important;
    }

    .so-empty {
        padding: 45px 15px !important;
        color: #9299A8 !important;
    }

    @media (max-width: 767px) {
        .so-filter-card .card-body {
            padding: 15px;
        }

        .so-list-header {
            padding: 15px;
        }

        .so-create-btn {
            width: 100%;
        }

        .so-table thead th,
        .so-table tbody td {
            padding: 11px 12px !important;
        }
    }
</style>


<!-- FLASH MESSAGE -->
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success mb-3">
        <i class="bi bi-check-circle me-2"></i>
        <?= esc(session()->getFlashdata('success')) ?>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger mb-3">
        <i class="bi bi-exclamation-circle me-2"></i>
        <?= esc(session()->getFlashdata('error')) ?>
    </div>
<?php endif; ?>


<!-- FILTER -->
<div class="card so-filter-card mb-4">
    <div class="card-body">

        <form method="get" action="<?= site_url('sales/orders') ?>">
            <div class="row g-3 align-items-end">

                <div class="col-12 col-lg-4">
                    <label class="form-label">Cari Sales Order</label>
                    <input
                        type="text"
                        name="q"
                        value="<?= esc($search) ?>"
                        class="form-control"
                        placeholder="Cari nomor SO / customer..."
                    >
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <label class="form-label">Produk</label>
                    <select name="product_id" class="form-select">
                        <option value="">— Semua Produk —</option>

                        <?php foreach ($products as $p): ?>
                            <option
                                value="<?= esc($p['product_id']) ?>"
                                <?= $productId == $p['product_id'] ? 'selected' : '' ?>
                            >
                                <?= esc($p['code'] . ' — ' . $p['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <label class="form-label">Gudang</label>
                    <select name="warehouse_id" class="form-select">
                        <option value="">— Semua Gudang —</option>

                        <?php foreach ($warehouses as $w): ?>
                            <option
                                value="<?= esc($w['id']) ?>"
                                <?= $warehouseId == $w['id'] ? 'selected' : '' ?>
                            >
                                <?= esc($w['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-lg-2">
                    <button type="submit" class="btn so-filter-btn w-100">
                        <i class="bi bi-funnel"></i>
                        Filter
                    </button>
                </div>

            </div>
        </form>

    </div>
</div>


<!-- LIST SALES ORDER -->
<div class="card so-list-card">

    <!-- HEADER TABLE + BUTTON BUAT SO -->
    <div class="so-list-header">

        <div>
            <h6 class="so-list-title">Daftar Sales Order</h6>
            <p class="so-list-subtitle">
                Kelola dan pantau transaksi pesanan penjualan.
            </p>
        </div>

        <a href="<?= site_url('sales/orders/new') ?>"
           class="btn so-create-btn">
            <i class="bi bi-plus-lg"></i>
            Buat SO
        </a>

    </div>


    <!-- TABLE -->
    <div class="table-responsive">
        <table class="table so-table align-middle mb-0">

            <thead>
                <tr>
                    <th>No. SO</th>
                    <th>Tanggal</th>
                    <th>Customer</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($rows)): ?>

                    <tr>
                        <td colspan="5" class="text-center so-empty">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                            Belum ada data Sales Order.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <td>
                                <a
                                    href="<?= site_url('sales/orders/' . $r['id']) ?>"
                                    class="so-number"
                                >
                                    <?= esc($r['so_number']) ?>
                                </a>
                            </td>

                            <td>
                                <?= esc($r['order_date']) ?>
                            </td>

                            <td>
                                <?= esc($r['customer_name'] ?? '-') ?>
                            </td>

                            <td>
                                <?php
                                $badge = match ($r['status']) {
                                    'Open'      => 'success',
                                    'Cancelled' => 'danger',
                                    default     => 'secondary',
                                };
                                ?>

                                <span class="badge bg-<?= $badge ?>">
                                    <?= esc($r['status']) ?>
                                </span>
                            </td>

                            <td class="text-end">
                                <a
                                    href="<?= site_url('sales/orders/' . $r['id']) ?>"
                                    class="btn btn-sm so-detail-btn"
                                >
                                    Detail
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>
    </div>

</div>

<?= $this->endSection() ?>

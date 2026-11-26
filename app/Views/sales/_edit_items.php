<?php
$db    = db_connect();
$items = $db->query('
    SELECT soi.id, soi.quantity, soi.variant, p.name
    FROM sales_order_items soi JOIN products p ON p.id = soi.product_id
    WHERE soi.sales_order_id = ? ORDER BY soi.id
', [(int) $so['id']])->getResultArray();
$products = $db->query('SELECT id, name FROM products ORDER BY name')->getResultArray();
$variants = $db->query("SELECT DISTINCT variant FROM stock_movements WHERE variant <> '' ORDER BY variant")->getResultArray();
?>
<div class="card mt-3">
    <div class="card-header fw-semibold">Edit SO</div>
    <div class="card-body">
        <form method="post" action="<?= site_url('sales/orders/' . $so['id'] . '/items') ?>">
            <?= csrf_field() ?>
            <?php foreach ($items as $it): ?>
                <div class="row g-2 mb-2 align-items-center">
                    <div class="col-md-9"><?= esc(trim($it['name'] . ' ' . $it['variant'])) ?></div>
                    <div class="col-md-3">
                        <input type="number" name="qty[<?= $it['id'] ?>]" value="<?= (int) $it['quantity'] ?>" min="1" class="form-control" required>
                    </div>
                </div>
            <?php endforeach; ?>

            <hr>
            <div class="fw-semibold mb-2">Tambah Barang</div>
            <div class="row g-2">
                <div class="col-md-4">
                    <select name="product_id" class="form-select">
                        <option value="">Pilih produk</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= esc($p['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="variant" class="form-select">
                        <option value="">Tanpa varian</option>
                        <?php foreach ($variants as $v): ?>
                            <option value="<?= esc($v['variant']) ?>"><?= esc($v['variant']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><input type="number" name="new_qty" min="1" class="form-control" placeholder="Qty"></div>
                <div class="col-md-3"><input type="number" name="unit_price" min="0" class="form-control" placeholder="Harga satuan"></div>
            </div>
            <button class="btn btn-primary mt-3">Simpan Perubahan</button>
        </form>
    </div>
</div>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('partials/_flash') ?>

<?php
$isEdit = ! empty($po);
$action = $isEdit ? site_url("purchasing/orders/{$po['id']}/update") : site_url('purchasing/orders');

// Tambahkan $r['notes'] pada parameter renderRow
$renderRow = function (array $r) use ($products): string {
    ob_start(); ?>
    <tr>
        <td style="min-width:220px">
            <select name="product_id[]" class="form-select product">
                <option value="">Pilih produk</option>
                <?php foreach ($products as $p): ?>
                                        <option value="<?= esc($p['id']) ?>"
                            data-price="<?= esc($p['purchase_price']) ?>"
                            data-unit="<?= esc($p['unit']) ?>"
                            data-unit="<?= esc($p['unit']) ?>"
data-limit="<?= esc($p['batas'] ?? '') ?>"
                            data-limit="<?= esc($p['batas'] ?? '') ?>"
                            data-max="<?= esc($p['max_stock'] ?? 0) ?>"
                            data-current-stock="<?= esc($p['stock'] ?? 0) ?>"
                            <?= (string) ($r['product_id'] ?? '') === (string) $p['id'] ? 'selected' : '' ?>>
                        <?= esc($p['code'] . ' - ' . $p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        
        <!-- KOLOM CATATAN BARU -->
        <td style="min-width:180px">
            <input type="text" name="item_notes[]" class="form-control" placeholder="Cth: Dari Brand X" 
                   value="<?= esc($r['item_notes'] ?? '') ?>">
        </td>

        <td style="width:110px">
            <div class="input-group">
                <input type="number" name="quantity[]" class="form-control qty" min="1" step="1"
                       value="<?= esc($r['quantity'] ?? 1) ?>">
            </div>
            <div class="form-text unit"></div>
        </td>
        <td style="width:160px">
            <input type="number" name="unit_price[]" class="form-control price" min="0" step="any"
                   value="<?= esc($r['unit_price'] ?? '') ?>">
        </td>
        <td class="text-end subtotal" style="width:140px">Rp 0</td>
        <td style="width:50px" class="text-end">
            <button type="button" class="btn btn-sm btn-outline-danger btn-remove" title="Hapus baris">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    </tr>
    <?php return ob_get_clean();
};
?>

<form method="post" action="<?= $action ?>" id="poForm">
    <?= csrf_field() ?>

    <div class="card mb-3">
        <div class="card-header fw-semibold">
            <?= $isEdit ? 'Ubah ' . esc($po['po_number']) : 'Data Purchase Order' ?>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Supplier <span class="text-danger">*</span></label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">Pilih supplier</option>
                        <?php $selSupplier = (string) old('supplier_id', $po['supplier_id'] ?? ''); ?>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= esc($s['id']) ?>" <?= $selSupplier === (string) $s['id'] ? 'selected' : '' ?>>
                                <?= esc($s['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal PO <span class="text-danger">*</span></label>
                    <input type="date" name="order_date" class="form-control" required
                           value="<?= esc(old('order_date', $po['order_date'] ?? date('Y-m-d'))) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Catatan PO (Global)</label>
                    <textarea name="notes" rows="2" maxlength="500" class="form-control"><?= esc(old('notes', $po['notes'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Item Pesanan</span>
            <button type="button" class="btn btn-sm btn-dark" id="btnAddRow">
                <i class="bi bi-plus-lg me-1"></i>Tambah item
            </button>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Catatan Item</th> <!-- Header Baru -->
                        <th>Kuantitas</th>
                        <th>Harga satuan</th>
                        <th class="text-end">Subtotal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="itemRows">
                    <?php if (!empty($rows)): ?>
                        <?php foreach ($rows as $r): ?>
                            <?= $renderRow($r) ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <?= $renderRow(['product_id' => '', 'quantity' => 1, 'unit_price' => '', 'item_notes' => '']) ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-end">Total</th>
                        <th class="text-end" id="grandTotal">Rp 0</th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-save me-1"></i><?= $isEdit ? 'Simpan perubahan' : 'Simpan sebagai Draft' ?>
        </button>
        <a href="<?= $isEdit ? site_url('purchasing/orders/' . $po['id']) : site_url('purchasing/orders') ?>"
           class="btn btn-outline-secondary">Batal</a>
    </div>
</form>

<template id="rowTemplate">
    <?= $renderRow(['product_id' => '', 'quantity' => 1, 'unit_price' => '', 'item_notes' => '']) ?>
</template>

<!-- Script Form PO -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody   = document.getElementById('itemRows');
    const tpl     = document.getElementById('rowTemplate');
    const totalEl = document.getElementById('grandTotal');
    
    // Pengaman: Jika bukan di halaman PO, hentikan script
    if (!tbody) return; 

    const fmt = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

    function recalc() {
        let total = 0;
        tbody.querySelectorAll('tr').forEach(tr => {
            const qty   = parseFloat(tr.querySelector('.qty').value) || 0;
            const price = parseFloat(tr.querySelector('.price').value) || 0;
            const opt   = tr.querySelector('.product').selectedOptions[0];
            
 {
tr.querySelector('.unit').textContent = opt && opt.value
    ? (opt.dataset.unit || '') + (opt.dataset.limit !== '' ? ' · maks pesan ' + opt.dataset.limit : '')
    : '';
            }
            
            tr.querySelector('.subtotal').textContent = fmt(qty * price);
            total += qty * price;
        });
        totalEl.textContent = fmt(total);
    }

    tbody.addEventListener('input', recalc);

    tbody.addEventListener('change', e => {
        if (e.target.classList.contains('product')) {
            const opt = e.target.selectedOptions[0];
            if (opt && opt.value) {
                e.target.closest('tr').querySelector('.price').value = opt.dataset.price;
            }
            recalc();
        }
    });

    tbody.addEventListener('click', e => {
        const btn = e.target.closest('.btn-remove');
        if (btn && tbody.querySelectorAll('tr').length > 1) {
            btn.closest('tr').remove();
            recalc();
        }
    });

    document.getElementById('btnAddRow').addEventListener('click', () => {
        tbody.appendChild(tpl.content.cloneNode(true));
        recalc();
    });

    recalc();
});
</script>

<!-- Script Toast Notifikasi (Global) -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    document.querySelectorAll('.toast').forEach(function(el) {
        if (window.bootstrap && bootstrap.Toast) {
            new bootstrap.Toast(el, { delay: 4000 }).show();
        }
    });
});
</script>
<?= $this->endSection() ?>


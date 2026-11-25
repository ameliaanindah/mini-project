<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$renderOptions = function (string $selected = '') use ($options): string {
    $html = '<option value="">Pilih produk</option>';

    foreach ($options as $o) {
        $label = $o['code'] . ' - ' . $o['name'];
        
        if ($o['variant'] !== '') {
            $label .= ' (' . $o['variant'] . ')';
        }
        
        // ✅ TAMPILKAN NAMA GUDANG DAN STOK
        $label .= ' | Gudang: ' . $o['warehouse_name'] . ' (Stok: ' . $o['stock'] . ')';

        $html .= '<option value="' . esc($o['key'], 'attr') . '"'
            . ' data-warehouse="' . esc($o['warehouse_id'], 'attr') . '"'
            . ' data-price="' . esc($o['selling_price'], 'attr') . '"'
            . ' data-stock="' . (int) $o['stock'] . '"'
            . ($selected === (string) $o['key'] ? ' selected' : '')
            . '>'
            . esc($label)
            . '</option>';
    }

    return $html;
};
?>

<div class="page-header">
    <h1 class="page-title"><?= esc($title) ?></h1>
</div>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<?php if (session()->getFlashdata('errors')): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ((array) session()->getFlashdata('errors') as $e): ?>
                <li><?= esc($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form action="<?= $so ? '/sales/orders/' . $so['id'] : '/sales/orders' ?>" method="post">
    <?= csrf_field() ?>

    <!-- ============ HEADER ============ -->
    <div class="card mb-3">
        <div class="card-header"><strong>Data Sales Order</strong></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Customer <span class="text-danger">*</span></label>
                    <select name="customer_id" class="form-select" required>
                        <option value="">Pilih Customer</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= $c['id'] ?>"
                                <?= (string) old('customer_id', $so['customer_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>>
                                <?= esc($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Tanggal SO <span class="text-danger">*</span></label>
                    <input type="date" name="order_date" class="form-control"
                           value="<?= esc(old('order_date', $so['order_date'] ?? date('Y-m-d'))) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Catatan</label>
                    <textarea name="notes" class="form-control" rows="2"><?= esc(old('notes', $so['notes'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- ============ ITEM ============ -->
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>Item Pesanan</strong>
            <button type="button" class="btn btn-sm btn-dark" id="add-row">+ Tambah Item</button>
        </div>
        <div class="card-body p-0">
            <table class="table align-middle mb-0" id="items-table">
                <thead class="table-light">
                    <tr>
                        <th style="width: 40%">Produk &amp; Varian</th>
                        <th style="width: 12%">Kuantitas</th>
                        <th style="width: 18%">Harga Satuan</th>
                        <th style="width: 18%" class="text-end">Subtotal</th>
                        <th style="width: 60px"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr class="item-row">
                            <td>
                                <select name="stock_key[]" class="form-select product-select">
                                    <?= $renderOptions((string) ($row['stock_key'] ?? '')) ?>
                                </select>
                                <small class="stock-info text-muted"></small>
                            </td>
                            <td>
                                <input type="number" name="quantity[]" min="1"
                                       class="form-control qty-input"
                                       value="<?= esc($row['quantity'] ?? 1) ?>">
                            </td>
                            <td>
                                <input type="number" name="unit_price[]" step="0.01" min="0"
                                       class="form-control price-input"
                                       value="<?= esc($row['unit_price'] ?? '') ?>">
                            </td>
                            <td class="text-end subtotal-cell">Rp 0</td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-danger remove-row">
                                    <i class="ti ti-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-end fw-semibold">Total</td>
                        <td class="text-end fw-semibold" id="grand-total">Rp 0</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Simpan SO</button>
        <a href="/sales/orders" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>

<!-- Template baris baru -->
<template id="row-template">
    <tr class="item-row">
        <td>
            <select name="stock_key[]" class="form-select product-select">
                <?= $renderOptions('') ?>
            </select>
            <small class="stock-info text-muted"></small>
        </td>
        <td>
            <input type="number" name="quantity[]" min="1" class="form-control qty-input" value="1">
        </td>
        <td>
            <input type="number" name="unit_price[]" step="0.01" min="0" class="form-control price-input">
        </td>
        <td class="text-end subtotal-cell">Rp 0</td>
        <td>
            <button type="button" class="btn btn-sm btn-outline-danger remove-row">
                <i class="ti ti-trash"></i>
            </button>
        </td>
    </tr>
</template>

<script>
(function () {
    const table = document.getElementById('items-table');

    function updateRow(row) {
        const sel   = row.querySelector('.product-select');
        const opt   = sel.options[sel.selectedIndex];
        const stock = parseInt(opt.dataset.stock || 0, 10);
        const price = parseFloat(opt.dataset.price || 0);
        const qty   = parseInt(row.querySelector('.qty-input').value || 0, 10);
        const priceInput = row.querySelector('.price-input');

        // Auto-isi harga kalau kosong
        if (!priceInput.value && price) priceInput.value = price.toFixed(2);

        const unitPrice = parseFloat(priceInput.value || 0);

        // Info stok
        const info = row.querySelector('.stock-info');
        if (!sel.value) {
            info.textContent = '';
            row.classList.remove('table-warning');
        } else if (qty > stock) {
            info.innerHTML = `<span class="text-danger">
                ⚠️ Stok kurang (tersedia ${stock}). SO tetap bisa disimpan —
                Purchasing akan diberi peringatan untuk buat PO.
            </span>`;
            row.classList.add('table-warning');
        } else {
            info.innerHTML = `<span class="text-success">Stok tersedia: ${stock}</span>`;
            row.classList.remove('table-warning');
        }

        row.querySelector('.subtotal-cell').textContent =
            'Rp ' + (qty * unitPrice).toLocaleString('id-ID');

        recalcTotal();
    }

    function recalcTotal() {
        let total = 0;
        table.querySelectorAll('.item-row').forEach(row => {
            const qty   = parseInt(row.querySelector('.qty-input').value || 0, 10);
            const price = parseFloat(row.querySelector('.price-input').value || 0);
            total += qty * price;
        });
        document.getElementById('grand-total').textContent =
            'Rp ' + total.toLocaleString('id-ID');
    }

    table.addEventListener('input',  e => {
        const row = e.target.closest('.item-row');
        if (row) updateRow(row);
    });
    table.addEventListener('change', e => {
        const row = e.target.closest('.item-row');
        if (row) updateRow(row);
    });

    // Hapus baris
    table.addEventListener('click', e => {
        if (e.target.closest('.remove-row')) {
            const row = e.target.closest('.item-row');
            if (table.querySelectorAll('.item-row').length > 1) {
                row.remove();
                recalcTotal();
            }
        }
    });

    // Tambah baris
    document.getElementById('add-row').addEventListener('click', () => {
        const tpl = document.getElementById('row-template').content.cloneNode(true);
        table.querySelector('tbody').appendChild(tpl);
    });

    // Init
    table.querySelectorAll('.item-row').forEach(updateRow);
})();
</script>

<?= $this->endSection() ?>
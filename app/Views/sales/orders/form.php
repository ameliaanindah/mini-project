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

<style>
    /* Tombol hapus dibuat mandiri agar tidak bergantung pada Bootstrap/Tabler icon */
    #items-table th:last-child,
    #items-table td:last-child {
        width: 96px !important;
        min-width: 96px !important;
        text-align: center !important;
        vertical-align: middle !important;
        white-space: nowrap;
    }

    #items-table .remove-row-btn {
        appearance: none !important;
        -webkit-appearance: none !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 7px !important;
        min-width: 82px !important;
        height: 36px !important;
        padding: 0 11px !important;
        margin: 0 auto !important;
        color: #C7355E !important;
        background: #FFF1F5 !important;
        border: 1px solid #EFBBCB !important;
        border-radius: 9px !important;
        font-family: 'Poppins', sans-serif !important;
        font-size: 10px !important;
        font-weight: 600 !important;
        line-height: 1 !important;
        opacity: 1 !important;
        visibility: visible !important;
        cursor: pointer !important;
        position: relative !important;
        z-index: 2 !important;
        box-shadow: none !important;
    }

    #items-table .remove-row-btn svg {
        display: block !important;
        width: 15px !important;
        height: 15px !important;
        flex: 0 0 15px !important;
        fill: none !important;
        stroke: currentColor !important;
        stroke-width: 1.8 !important;
        stroke-linecap: round !important;
        stroke-linejoin: round !important;
    }

    #items-table .remove-row-btn:hover {
        color: #FFFFFF !important;
        background: #CC3A63 !important;
        border-color: #CC3A63 !important;
    }

    #items-table .remove-row-btn:focus-visible {
        outline: 3px solid rgba(204, 58, 99, .2) !important;
        outline-offset: 2px !important;
    }

    @media (max-width: 575.98px) {
        #items-table th:last-child,
        #items-table td:last-child {
            width: 58px !important;
            min-width: 58px !important;
        }
        #items-table .remove-row-btn {
            min-width: 36px !important;
            width: 36px !important;
            padding: 0 !important;
        }
        #items-table .remove-row-btn .remove-label {
            display: none !important;
        }
    }
</style>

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
                        <th style="width: 90px" class="text-center">Aksi</th>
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
                                <button type="button" class="remove-row-btn" onclick="removeSalesOrderItem(this)" aria-label="Hapus item" title="Hapus item">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M4 7h16"></path>
                                        <path d="M10 11v6M14 11v6"></path>
                                        <path d="M5 7l1 14h12l1-14"></path>
                                        <path d="M9 7V4h6v3"></path>
                                    </svg>
                                    <span class="remove-label">Hapus</span>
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
            <button type="button" class="remove-row-btn" onclick="removeSalesOrderItem(this)" aria-label="Hapus item" title="Hapus item">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 7h16"></path>
                    <path d="M10 11v6M14 11v6"></path>
                    <path d="M5 7l1 14h12l1-14"></path>
                    <path d="M9 7V4h6v3"></path>
                </svg>
                <span class="remove-label">Hapus</span>
            </button>
        </td>
    </tr>
</template>

<!-- MODAL OTORISASI MANAJER -->
<div class="modal fade" id="modalAuthManager" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title text-danger"><i class="bi bi-shield-lock"></i> Otorisasi Manajer</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" id="btnCloseAuth"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted small">Anda mencoba mengubah harga. Masukkan kredensial Manajer untuk melanjutkan.</p>
        <div class="mb-3">
          <label class="form-label">Username Manajer</label>
          <input type="text" id="mgr_username" class="form-control">
        </div>
        <div class="mb-3">
          <label class="form-label">Password Manajer</label>
          <input type="password" id="mgr_password" class="form-control">
        </div>
        <div id="auth_error" class="alert alert-danger d-none py-1 px-2 small"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="btnCancelAuth">Batal</button>
        <button type="button" class="btn btn-primary" id="btnSubmitAuth">Verifikasi</button>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
    const table = document.getElementById('items-table');
    let previousPrices = {}; 
    let currentEditingRow = null;

    function updateRow(row) {
        const sel   = row.querySelector('.product-select');
        const opt   = sel.options[sel.selectedIndex];
        const stock = parseInt(opt.dataset.stock || 0, 10);
        const price = parseFloat(opt.dataset.price || 0);
        const qty   = parseInt(row.querySelector('.qty-input').value || 0, 10);
        const priceInput = row.querySelector('.price-input');

        // Auto-isi harga kalau kosong
        if (!priceInput.value && price) {
            priceInput.value = price.toFixed(2);
            previousPrices[row.rowIndex] = priceInput.value; // Simpan harga awal
        }

        const unitPrice = parseFloat(priceInput.value || 0);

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

        row.querySelector('.subtotal-cell').textContent = 'Rp ' + (qty * unitPrice).toLocaleString('id-ID');
        recalcTotal();
    }

    function recalcTotal() {
        let total = 0;
        table.querySelectorAll('.item-row').forEach(row => {
            const qty   = parseInt(row.querySelector('.qty-input').value || 0, 10);
            const price = parseFloat(row.querySelector('.price-input').value || 0);
            total += qty * price;
        });
        document.getElementById('grand-total').textContent = 'Rp ' + total.toLocaleString('id-ID');
    }

    table.addEventListener('input', e => {
        const row = e.target.closest('.item-row');
        if (row) updateRow(row);
    });

    table.addEventListener('change', e => {
        const row = e.target.closest('.item-row');
        if (row) updateRow(row);
    });

    // Simpan harga sebelum diedit
    table.addEventListener('focusin', e => {
        if (e.target.classList.contains('price-input')) {
            currentEditingRow = e.target.closest('.item-row');
            previousPrices[currentEditingRow.rowIndex] = e.target.value;
        }
    });

    // Deteksi perubahan harga, munculkan modal
    table.addEventListener('change', e => {
        if (e.target.classList.contains('price-input')) {
            const row = e.target.closest('.item-row');
            const oldVal = previousPrices[row.rowIndex];
            const newVal = e.target.value;

            if (oldVal !== newVal) {
                const modal = new bootstrap.Modal(document.getElementById('modalAuthManager'));
                modal.show();
            }
        }
    });

    // Tombol Verifikasi
    document.getElementById('btnSubmitAuth').addEventListener('click', function() {
        const btn = this;
        const user = document.getElementById('mgr_username').value;
        const pass = document.getElementById('mgr_password').value;
        const err  = document.getElementById('auth_error');

        btn.disabled = true;
        btn.textContent = 'Memverifikasi...';
        err.classList.add('d-none');

        fetch('<?= site_url("auth/verify-manager") ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: new URLSearchParams({ username: user, password: pass, '<?= csrf_token() ?>': '<?= csrf_hash() ?>' })
        })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('modalAuthManager')).hide();
                document.getElementById('mgr_username').value = '';
                document.getElementById('mgr_password').value = '';
                recalcTotal();
            } else {
                err.textContent = res.message;
                err.classList.remove('d-none');
                if(currentEditingRow) currentEditingRow.querySelector('.price-input').value = previousPrices[currentEditingRow.rowIndex];
            }
        })
        .catch(() => {
            err.textContent = 'Terjadi kesalahan sistem.';
            err.classList.remove('d-none');
        })
        .finally(() => {
            btn.disabled = false;
            btn.textContent = 'Verifikasi';
        });
    });

    document.getElementById('btnCancelAuth').addEventListener('click', function() {
        if(currentEditingRow) currentEditingRow.querySelector('.price-input').value = previousPrices[currentEditingRow.rowIndex];
    });

    // Fungsi hapus dipanggil langsung dari tombol (onclick), sehingga
    // tidak bergantung pada event delegation atau icon library.
    window.removeSalesOrderItem = function (button) {
        const targetTable = document.getElementById('items-table');
        if (!targetTable || !button) return;

        const row = button.closest('tr.item-row');
        if (!row || !targetTable.contains(row)) return;

        row.remove();
        recalcTotal();
    };

    document.getElementById('add-row').addEventListener('click', () => {
        const tpl = document.getElementById('row-template').content.cloneNode(true);
        table.querySelector('tbody').appendChild(tpl);
        const newRow = table.querySelector('tbody .item-row:last-child');
        if (newRow) updateRow(newRow);
    });

    table.querySelectorAll('.item-row').forEach(updateRow);
})();
</script>

<?= $this->endSection() ?>
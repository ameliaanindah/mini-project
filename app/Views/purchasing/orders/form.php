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

<!-- Modal Otorisasi Manajer -->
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

<!-- Script Form PO -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody   = document.getElementById('itemRows');
    const tpl     = document.getElementById('rowTemplate');
    const totalEl = document.getElementById('grandTotal');
    if (!tbody) return; 

    const fmt = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    let previousPrices = {}; // Menyimpan harga lama sebelum diedit
    let currentEditingRow = null; // Baris yang sedang diedit

    function recalc() {
        let total = 0;
        tbody.querySelectorAll('tr').forEach((tr, index) => {
            const qty   = parseFloat(tr.querySelector('.qty').value) || 0;
            const price = parseFloat(tr.querySelector('.price').value) || 0;
            const opt   = tr.querySelector('.product').selectedOptions[0];
            
            tr.querySelector('.unit').textContent = opt && opt.value
                ? (opt.dataset.unit || '') + (opt.dataset.limit !== '' ? ' · maks pesan ' + opt.dataset.limit : '')
                : '';
            
            tr.querySelector('.subtotal').textContent = fmt(qty * price);
            total += qty * price;
        });
        totalEl.textContent = fmt(total);
    }

    tbody.addEventListener('input', recalc);

    // Saat produk diganti, otomatis isi harga awal
    tbody.addEventListener('change', e => {
        if (e.target.classList.contains('product')) {
            const opt = e.target.selectedOptions[0];
            const tr = e.target.closest('tr');
            if (opt && opt.value) {
                tr.querySelector('.price').value = opt.dataset.price;
                previousPrices[tr.rowIndex] = opt.dataset.price; // Simpan harga awal
            }
            recalc();
        }
    });

    // LOGIKA OTORISASI MANAJER
    tbody.addEventListener('focusin', e => {
        if (e.target.classList.contains('price')) {
            currentEditingRow = e.target.closest('tr');
            // Simpan harga lama
            previousPrices[currentEditingRow.rowIndex] = e.target.value;
        }
    });

    tbody.addEventListener('change', e => {
        if (e.target.classList.contains('price')) {
            const tr = e.target.closest('tr');
            const oldVal = previousPrices[tr.rowIndex];
            const newVal = e.target.value;

            // Jika harga diubah (berbeda dari yang lama)
            if (oldVal !== newVal) {
                // Munculkan modal
                const modal = new bootstrap.Modal(document.getElementById('modalAuthManager'));
                modal.show();
            }
        }
    });

    // Tombol Verifikasi di Modal
    document.getElementById('btnSubmitAuth').addEventListener('click', function() {
        const btn = this;
        const user = document.getElementById('mgr_username').value;
        const pass = document.getElementById('mgr_password').value;
        const err  = document.getElementById('auth_error');

        btn.disabled = true;
        btn.textContent = 'Memverifikasi...';
        err.classList.add('d-none');

        // Kirim request ke backend
        fetch('<?= site_url("auth/verify-manager") ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: new URLSearchParams({ username: user, password: pass, '<?= csrf_token() ?>': '<?= csrf_hash() ?>' })
        })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                // Jika sukses, tutup modal dan bersihkan form
                bootstrap.Modal.getInstance(document.getElementById('modalAuthManager')).hide();
                document.getElementById('mgr_username').value = '';
                document.getElementById('mgr_password').value = '';
                recalc(); // Hitung ulang total
            } else {
                err.textContent = res.message;
                err.classList.remove('d-none');
                // Jika gagal, kembalikan harga ke angka semula
                if(currentEditingRow) currentEditingRow.querySelector('.price').value = previousPrices[currentEditingRow.rowIndex];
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

    // Jika Batal, kembalikan harga lama
    document.getElementById('btnCancelAuth').addEventListener('click', function() {
        if(currentEditingRow) currentEditingRow.querySelector('.price').value = previousPrices[currentEditingRow.rowIndex];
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
<?= $this->endSection() ?>


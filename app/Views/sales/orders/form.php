<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $isEdit = ! empty($so);
    $action = $isEdit ? '/sales/orders/' . $so['id'] : '/sales/orders';

    $renderOptions = function (string $selected = '') use ($options): string {
        $html = '<option value="">Pilih produk</option>';
        foreach ($options as $o) {
            $label = $o['code'] . ' - ' . $o['name'];
            if ($o['variant'] !== '') {
                $label .= ' (' . $o['variant'] . ')';
            }
            $label .= ' | ' . $o['warehouse_name'] . ' (stok ' . $o['stock'] . ')';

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

    $trashIcon = '<svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M4 7h16"></path>
        <path d="M10 11v6M14 11v6"></path>
        <path d="M5 7l1 14h12l1-14"></path>
        <path d="M9 7V4h6v3"></path>
    </svg>';
?>

<style>
    /* ===== Kartu & judul ===== */
    .so-form-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
    .so-form-title { margin: 0; font-size: 18px; font-weight: 700; color: var(--text); }
    .so-form-sub { margin: 3px 0 0; font-size: 11px; color: var(--muted); }
    .so-tag { display: inline-flex; padding: 5px 12px; border-radius: 999px; font-size: 10.5px; font-weight: 600; background: #EEF0F5; color: var(--text-2); }
    .so-tag.is-edit { background: #FFF3D6; color: #8A5A0B; }

    .so-section { margin-bottom: 16px; }
    .so-section-head { padding: 16px 20px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; border-bottom: 1px solid var(--border); }
    .so-section-title { margin: 0; font-size: 13px; font-weight: 700; color: var(--text); }
    .so-section-body { padding: 20px; }

    .so-count { display: inline-flex; padding: 3px 10px; border-radius: 999px; background: #F4F5F9; color: var(--text-2); font-size: 10.5px; font-weight: 600; }

    /* ===== Tabel item ===== */
    #items-table { margin: 0; }
    #items-table thead th { white-space: nowrap; }
    #items-table tbody td { padding: 12px 15px; }
    #items-table tbody tr.is-warn > td { background: #FFFBEA !important; }
    .so-product-name { font-size: 10.5px; color: var(--muted); margin-top: 6px; }
    .so-stock { display: inline-flex; align-items: center; gap: 6px; margin-top: 6px; font-size: 10.5px; font-weight: 600; }
    .so-stock::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .so-stock.is-ok { color: #1C6B4B; }
    .so-stock.is-low { color: #A8660F; }
    .so-stock.is-none { color: var(--subtle); }
    .so-stock.is-none::before { display: none; }
    .so-subtotal { font-weight: 700; color: var(--text); white-space: nowrap; }

    .so-empty-items { padding: 36px 20px; text-align: center; color: var(--muted); font-size: 12px; }

    /* Tombol hapus */
    .remove-row-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 34px; min-width: 34px; padding: 0 10px; color: #C7355E; background: #FFF1F5; border: 1px solid #EFBBCB; border-radius: 9px; font-size: 11px; font-weight: 600; cursor: pointer; transition: all .15s ease; }
    .remove-row-btn svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; flex-shrink: 0; }
    .remove-row-btn:hover { color: #FFFFFF; background: #CC3A63; border-color: #CC3A63; }

    /* ===== Ringkasan & aksi ===== */
    .so-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; padding: 16px 20px; border-top: 1px solid var(--border); background: #FBFBFD; }
    .so-sum-label { font-size: 10px; font-weight: 700; letter-spacing: .6px; text-transform: uppercase; color: var(--muted); }
    .so-sum-value { margin-top: 3px; font-size: 16px; font-weight: 700; color: var(--text); }
    .so-sum-value.is-total { color: var(--primary-dark); font-size: 20px; }

    .so-actions { position: sticky; bottom: 0; z-index: 20; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 14px 20px; background: rgba(255, 255, 255, .96); border: 1px solid var(--border); border-radius: 16px; box-shadow: var(--shadow-lg); backdrop-filter: blur(8px); }
    .so-actions-hint { font-size: 11px; color: var(--muted); }
    .so-actions-btns { display: flex; gap: 10px; }

    .so-form-error { display: none; margin-bottom: 12px; padding: 10px 14px; border-radius: 10px; background: #FDECEF; color: #9B2C45; font-size: 12px; }
    .so-form-error.is-show { display: block; }

    /* ===== Modal otorisasi manajer (tanpa Bootstrap JS) ===== */
    .so-modal { position: fixed; inset: 0; z-index: 2055; display: none; align-items: center; justify-content: center; padding: 20px; background: rgba(40, 32, 40, .4); opacity: 0; transition: opacity .2s ease; }
    .so-modal.show { display: flex; opacity: 1; }
    .so-modal-box { width: 100%; max-width: 420px; background: #fff; border-radius: 18px; box-shadow: var(--shadow-lg); overflow: hidden; }
    .so-modal-head { padding: 18px 22px; border-bottom: 1px solid var(--border); background: linear-gradient(90deg, #FFF1F5, #FFFFFF); }
    .so-modal-head h5 { margin: 0; font-size: 15px; font-weight: 700; color: #9B2C45; }
    .so-modal-body { padding: 20px 22px; }
    .so-modal-body p { margin: 0 0 14px; font-size: 12px; color: var(--muted); }
    .so-modal-foot { padding: 14px 22px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 10px; }
    .so-modal-error { display: none; margin-top: 12px; padding: 8px 12px; border-radius: 9px; background: #FDECEF; color: #9B2C45; font-size: 11.5px; }
    .so-modal-error.is-show { display: block; }

    @media (max-width: 767.98px) {
        .so-summary { grid-template-columns: 1fr 1fr; }
        .so-summary > div:last-child { grid-column: 1 / -1; }
        .so-actions { position: static; }
        .so-actions-btns { width: 100%; }
        .so-actions-btns .btn { flex: 1; }
    }
</style>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<?php if (session()->getFlashdata('errors')): ?>
    <div class="alert alert-danger mb-3">
        <ul class="mb-0">
            <?php foreach ((array) session()->getFlashdata('errors') as $e): ?>
                <li><?= esc($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="so-form-head">
    <div>
        <h1 class="so-form-title"><?= $isEdit ? 'Edit Sales Order' : 'Buat Sales Order' ?></h1>
        <p class="so-form-sub">
            <?= $isEdit ? 'Ubah data SO ' . esc($so['so_number']) . ' lalu simpan.' : 'Isi customer, tanggal, dan item yang dipesan.' ?>
        </p>
    </div>
    <span class="so-tag <?= $isEdit ? 'is-edit' : '' ?>"><?= $isEdit ? 'Mode Edit' : 'SO Baru' ?></span>
</div>

<form action="<?= $action ?>" method="post" id="so-form">
    <?= csrf_field() ?>

    <div class="card so-section">
        <div class="so-section-head">
            <h2 class="so-section-title">Data Sales Order</h2>
        </div>
        <div class="so-section-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Customer <span class="text-danger">*</span></label>
                    <select name="customer_id" class="form-select" required>
                        <option value="">Pilih customer</option>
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
                    <textarea name="notes" class="form-control" rows="2"
                              placeholder="Opsional, misalnya permintaan pengiriman"><?= esc(old('notes', $so['notes'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="card so-section">
        <div class="so-section-head">
            <div class="d-flex align-items-center gap-2">
                <h2 class="so-section-title">Item Pesanan</h2>
                <span class="so-count" id="item-count">0 item</span>
            </div>
            <button type="button" class="btn btn-primary btn-sm" id="add-row">+ Tambah Item</button>
        </div>

        <div class="table-responsive">
            <table class="table align-middle" id="items-table">
                <thead>
                    <tr>
                        <th style="min-width: 260px;">Produk &amp; Varian</th>
                        <th style="width: 110px;">Qty</th>
                        <th style="width: 160px;">Harga Satuan</th>
                        <th style="width: 170px;" class="text-end">Subtotal</th>
                        <th style="width: 100px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr class="item-row">
                            <td>
                                <select name="stock_key[]" class="form-select product-select">
                                    <?= $renderOptions((string) ($row['stock_key'] ?? '')) ?>
                                </select>
                                <div class="stock-info so-stock is-none">Pilih produk untuk melihat stok</div>
                            </td>
                            <td>
                                <input type="number" name="quantity[]" min="1" class="form-control qty-input"
                                       value="<?= esc($row['quantity'] ?? 1) ?>">
                            </td>
                            <td>
                                <input type="number" name="unit_price[]" step="0.01" min="0" class="form-control price-input"
                                       value="<?= esc($row['unit_price'] ?? '') ?>">
                            </td>
                            <td class="text-end">
                                <span class="so-subtotal subtotal-cell">Rp 0</span>
                            </td>
                            <td class="text-center">
                                <button type="button" class="remove-row-btn" aria-label="Hapus item" title="Hapus item">
                                    <?= $trashIcon ?>
                                    <span>Hapus</span>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="so-summary">
            <div>
                <div class="so-sum-label">Jumlah Item</div>
                <div class="so-sum-value" id="sum-items">0</div>
            </div>
            <div>
                <div class="so-sum-label">Total Qty</div>
                <div class="so-sum-value" id="sum-qty">0</div>
            </div>
            <div>
                <div class="so-sum-label">Total Nilai</div>
                <div class="so-sum-value is-total" id="grand-total">Rp 0</div>
            </div>
        </div>
    </div>

    <div class="so-form-error" id="so-form-error"></div>
    <div class="so-actions">
        <div class="so-actions-hint">Stok kurang tetap bisa disimpan, tetapi Purchasing akan diberi peringatan untuk membuat PO.</div>
        <div class="so-actions-btns">
            <a href="<?= site_url('sales/orders') ?>" class="btn btn-light">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan SO</button>
        </div>
    </div>
</form>

<template id="row-template">
    <tr class="item-row">
        <td>
            <select name="stock_key[]" class="form-select product-select">
                <?= $renderOptions('') ?>
            </select>
            <div class="stock-info so-stock is-none">Pilih produk untuk melihat stok</div>
        </td>
        <td>
            <input type="number" name="quantity[]" min="1" class="form-control qty-input" value="1">
        </td>
        <td>
            <input type="number" name="unit_price[]" step="0.01" min="0" class="form-control price-input">
        </td>
        <td class="text-end">
            <span class="so-subtotal subtotal-cell">Rp 0</span>
        </td>
        <td class="text-center">
            <button type="button" class="remove-row-btn" aria-label="Hapus item" title="Hapus item">
                <?= $trashIcon ?>
                <span>Hapus</span>
            </button>
        </td>
    </tr>
</template>

<!-- MODAL OTORISASI MANAJER (DI LUAR FORM) -->
<div class="so-modal" id="modalAuthManager" aria-hidden="true">
    <div class="so-modal-box" role="dialog" aria-modal="true">
        <div class="so-modal-head">
            <h5>Otorisasi Manajer</h5>
        </div>
        <div class="so-modal-body">
            <p>Harga satuan diubah. Masukkan kredensial Manajer untuk melanjutkan.</p>
            <div class="mb-3">
                <label class="form-label">Username Manajer</label>
                <input type="text" id="mgr_username" class="form-control" autocomplete="off">
            </div>
            <div class="mb-1">
                <label class="form-label">Password Manajer</label>
                <input type="password" id="mgr_password" class="form-control" autocomplete="off">
            </div>
            <div id="auth_error" class="so-modal-error"></div>
        </div>
        <div class="so-modal-foot">
            <button type="button" class="btn btn-light" id="btnCancelAuth">Batal</button>
            <button type="button" class="btn btn-primary" id="btnSubmitAuth">Verifikasi</button>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    const form       = document.getElementById('so-form');
    const table      = document.getElementById('items-table');
    const tbody      = table.querySelector('tbody');
    const template   = document.getElementById('row-template');
    const modal      = document.getElementById('modalAuthManager');
    const authError  = document.getElementById('auth_error');
    const formError  = document.getElementById('so-form-error');

    // Pindah modal ke body
    if (modal.parentElement !== document.body) {
        document.body.appendChild(modal);
    }

    let pendingInput = null;
    let pendingValue = null;
    let isVerifying  = false;

    const rp = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

    // ======================
    // Stock & subtotal
    // ======================
    function setStock(info, state, text) {
        info.className = 'stock-info so-stock is-' + state;
        info.textContent = text;
    }

    function updateRow(row) {
        const sel        = row.querySelector('.product-select');
        const opt        = sel.options[sel.selectedIndex];
        const stock      = parseInt(opt && opt.dataset.stock ? opt.dataset.stock : 0, 10);
        const qty        = parseInt(row.querySelector('.qty-input').value || 0, 10);
        const priceInput = row.querySelector('.price-input');
        const info       = row.querySelector('.stock-info');
        const subtotalEl = row.querySelector('.subtotal-cell');

        const price = parseFloat(priceInput.value || 0);

        if (!opt || !opt.value) {
            setStock(info, 'none', 'Pilih produk untuk melihat stok');
        } else if (stock <= 0) {
            setStock(info, 'low', 'Stok habis');
        } else if (qty > stock) {
            setStock(info, 'low', 'Stok tersedia ' + stock + ' (kurang ' + (qty - stock) + ')');
        } else {
            setStock(info, 'ok', 'Stok tersedia ' + stock);
        }

        subtotalEl.textContent = rp(qty * price);

        if (qty > stock && stock >= 0) {
            row.classList.add('is-warn');
        } else {
            row.classList.remove('is-warn');
        }
    }

    function updateAllTotals() {
        let totalItems = 0;
        let totalQty   = 0;
        let grandTotal = 0;

        tbody.querySelectorAll('.item-row').forEach(row => {
            updateRow(row);
            const sel = row.querySelector('.product-select');
            const opt = sel.options[sel.selectedIndex];
            const qty = parseInt(row.querySelector('.qty-input').value || 0, 10);
            const price = parseFloat(row.querySelector('.price-input').value || 0);

            if (opt && opt.value) totalItems++;
            totalQty   += qty || 0;
            grandTotal += (qty || 0) * (price || 0);
        });

        document.getElementById('sum-items').textContent = totalItems;
        document.getElementById('sum-qty').textContent   = totalQty;
        document.getElementById('grand-total').textContent = rp(grandTotal);
        document.getElementById('item-count').textContent = totalItems + ' item';
    }

    // ======================
    // Original price tracking
    // ======================
    function markOriginalPrice(input) {
        if (input.dataset.originalPrice === undefined) {
            input.dataset.originalPrice = input.value || '';
        }
    }
    function markAllOriginalPrices() {
        tbody.querySelectorAll('.price-input').forEach(markOriginalPrice);
    }

    // ======================
    // Bind row
    // ======================
    function bindRow(row) {
        const sel        = row.querySelector('.product-select');
        const priceInput = row.querySelector('.price-input');

        if (sel.value && !priceInput.value) {
            const opt = sel.options[sel.selectedIndex];
            if (opt && opt.dataset.price) {
                priceInput.value = opt.dataset.price;
            }
        }
        markOriginalPrice(priceInput);
        updateRow(row);
    }

    // ======================
    // Event: produk berubah
    // ======================
    tbody.addEventListener('change', function (e) {
        if (!e.target.classList.contains('product-select')) return;

        const row = e.target.closest('.item-row');
        const opt = e.target.selectedOptions[0];
        const priceInput = row.querySelector('.price-input');

        if (opt && opt.value && opt.dataset.price !== undefined) {
            priceInput.value = opt.dataset.price;
            priceInput.dataset.originalPrice = opt.dataset.price;
        } else {
            priceInput.value = '';
            priceInput.dataset.originalPrice = '';
        }
        updateAllTotals();
    });

    // ======================
    // Event: qty berubah
    // ======================
    tbody.addEventListener('input', function (e) {
        if (e.target.classList.contains('qty-input')) {
            updateAllTotals();
        }
    });

    // ======================
    // Event: harga berubah → otorisasi
    // ======================
    tbody.addEventListener('change', function (e) {
        if (!e.target.classList.contains('price-input')) return;
        if (isVerifying) return;

        const input    = e.target;
        const original = input.dataset.originalPrice ?? '';
        const current  = input.value;

        if (current === original) return;

        pendingInput = input;
        pendingValue = current;

        // Reset ke original dulu
        input.value = original;

        // Reset form modal
        document.getElementById('mgr_username').value = '';
        document.getElementById('mgr_password').value = '';
        authError.classList.remove('is-show');
        authError.textContent = '';

        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        setTimeout(() => document.getElementById('mgr_username').focus(), 100);
    });

    // ======================
    // Verifikasi (type=button, aman)
    // ======================
    document.getElementById('btnSubmitAuth').addEventListener('click', function () {
        if (isVerifying) return;

        const btn  = this;
        const user = document.getElementById('mgr_username').value.trim();
        const pass = document.getElementById('mgr_password').value;

        if (!user || !pass) {
            authError.textContent = 'Username dan password wajib diisi.';
            authError.classList.add('is-show');
            return;
        }

        isVerifying = true;
        btn.disabled = true;
        btn.textContent = 'Memverifikasi...';
        authError.classList.remove('is-show');

        fetch('<?= site_url("auth/verify-manager") ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: new URLSearchParams({
                username: user,
                password: pass,
                '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
            })
        })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                if (pendingInput && pendingValue !== null) {
                    pendingInput.value = pendingValue;
                    pendingInput.dataset.originalPrice = pendingValue;
                }
                closeModal();
                updateAllTotals();
            } else {
                authError.textContent = res.message || 'Verifikasi gagal.';
                authError.classList.add('is-show');
            }
        })
        .catch(() => {
            authError.textContent = 'Terjadi kesalahan sistem.';
            authError.classList.add('is-show');
        })
        .finally(() => {
            isVerifying = false;
            btn.disabled = false;
            btn.textContent = 'Verifikasi';
        });
    });

    // Enter di password = submit
    document.getElementById('mgr_password').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('btnSubmitAuth').click();
        }
    });

    // ======================
    // Tutup modal
    // ======================
    function closeModal() {
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        if (pendingInput && pendingInput.dataset.originalPrice !== undefined) {
            pendingInput.value = pendingInput.dataset.originalPrice;
        }
        pendingInput = null;
        pendingValue = null;
        updateAllTotals();
    }

    document.getElementById('btnCancelAuth').addEventListener('click', closeModal);

    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('show')) {
            closeModal();
        }
    });

    // ======================
    // Tambah / hapus baris
    // ======================
    document.getElementById('add-row').addEventListener('click', function () {
        const clone = template.content.cloneNode(true);
        tbody.appendChild(clone);
        const lastRow = tbody.lastElementChild;
        bindRow(lastRow);
        updateAllTotals();
    });

    tbody.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-row-btn');
        if (!btn) return;
        const rows = tbody.querySelectorAll('.item-row');
        if (rows.length <= 1) return;
        btn.closest('.item-row').remove();
        updateAllTotals();
    });

    // ======================
    // Cegah submit jika modal terbuka
    // ======================
    form.addEventListener('submit', function (e) {
        if (modal.classList.contains('show') || isVerifying) {
            e.preventDefault();
            return false;
        }

        let hasProduct = false;
        let qtyValid   = true;
        tbody.querySelectorAll('.item-row').forEach(row => {
            const sel = row.querySelector('.product-select');
            if (sel.value) hasProduct = true;
            const qty = parseInt(row.querySelector('.qty-input').value || 0, 10);
            if (qty < 1) qtyValid = false;
        });

        if (!hasProduct) {
            e.preventDefault();
            formError.textContent = 'Minimal pilih satu produk.';
            formError.classList.add('is-show');
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }
        if (!qtyValid) {
            e.preventDefault();
            formError.textContent = 'Kuantitas setiap item minimal 1.';
            formError.classList.add('is-show');
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }

        formError.classList.remove('is-show');
    });

    // ======================
    // Init
    // ======================
    tbody.querySelectorAll('.item-row').forEach(bindRow);
    markAllOriginalPrices();
    updateAllTotals();
})();
</script>

<?= $this->endSection() ?>
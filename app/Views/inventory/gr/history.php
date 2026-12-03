<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('partials/_flash') ?>

<?php
    $rows  = $rows ?? [];
    $today = strtotime('today');

    $uniqueSupplier = count(array_unique(array_filter(array_column($rows, 'supplier_name'))));
    $uniquePo       = count(array_unique(array_filter(array_column($rows, 'po_number'))));
    $thisMonth      = count(array_filter($rows, static fn ($r) => date('Y-m', strtotime($r['receipt_date'])) === date('Y-m')));

    // Label waktu relatif: Hari ini, Kemarin, atau N hari lalu
    $relDay = static function (string $date) use ($today): string {
        $d = (int) floor(($today - strtotime(date('Y-m-d', strtotime($date)))) / 86400);
        return match (true) {
            $d === 0 => 'Hari ini',
            $d === 1 => 'Kemarin',
            $d > 1   => $d . ' hari lalu',
            default  => 'Mendatang',
        };
    };
?>

<style>
    /* Ringkasan */
    .rh-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 16px; }
    .rh-stat { padding: 16px 18px; background: #fff; border: 1px solid var(--border); border-radius: 16px; box-shadow: var(--shadow); }
    .rh-stat-label { font-size: 10px; font-weight: 700; letter-spacing: .8px; text-transform: uppercase; color: var(--muted); }
    .rh-stat-value { margin-top: 4px; font-size: 22px; font-weight: 700; color: var(--text); }

    /* Toolbar tabel */
    .rh-toolbar { padding: 14px 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; border-bottom: 1px solid var(--border); }
    .rh-search { max-width: 340px; width: 100%; }
    .rh-count { font-size: 11px; color: var(--muted); }

    /* Sel tabel */
    .rh-gr { font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 11.5px; font-weight: 700; color: var(--primary-dark); }
    .rh-date { font-weight: 600; color: var(--text); }
    .rh-rel { margin-top: 2px; font-size: 10.5px; color: var(--muted); }
    .rh-po { display: inline-block; padding: 4px 10px; border-radius: 8px; background: #F4F5F9; color: var(--text-2); font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 10.5px; font-weight: 600; }
    .rh-person { display: flex; align-items: center; gap: 10px; }
    .rh-avatar { width: 32px; height: 32px; flex-shrink: 0; display: grid; place-items: center; border-radius: 10px; background: var(--grad-soft); color: var(--primary-dark); font-size: 12px; font-weight: 700; }
    .rh-name { font-weight: 600; color: var(--text); }
    .rh-wh { display: inline-block; padding: 4px 10px; border-radius: 999px; background: #E4EEFC; color: #2A4F8F; font-size: 10.5px; font-weight: 600; }
    .rh-detail { white-space: nowrap; }
    .rh-empty { padding: 44px 20px; text-align: center; color: var(--muted); font-size: 12px; }

    /* Modal detail (berdiri sendiri, tanpa Bootstrap JS) */
    .rh-modal { position: fixed; inset: 0; z-index: 1055; display: none; align-items: center; justify-content: center; padding: 20px; background: rgba(40, 32, 40, .35); opacity: 0; transition: opacity .2s ease; }
    .rh-modal.show { display: flex; opacity: 1; }
    .rh-dialog { width: 100%; max-width: 640px; max-height: 90vh; overflow: auto; }
    .rh-box { background: #fff; border-radius: 18px; box-shadow: var(--shadow-lg); overflow: hidden; }
    .rh-box-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 18px 22px; border-bottom: 1px solid var(--border); background: linear-gradient(90deg, #FFF7F9, #FFFFFF); }
    .rh-box-head h5 { margin: 2px 0 0; font-size: 16px; font-weight: 700; color: var(--text); }
    .rh-modal-kicker { font-size: 10px; font-weight: 700; letter-spacing: .8px; text-transform: uppercase; color: var(--muted); }
    .rh-close { border: 0; background: transparent; font-size: 24px; line-height: 1; color: var(--muted); padding: 0 4px; }
    .rh-close:hover { color: var(--primary-dark); }
    .rh-box-body { padding: 20px 22px; }
    .rh-box-foot { padding: 14px 22px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; }

    .rh-info { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 20px; margin-bottom: 18px; }
    .rh-info span { display: block; font-size: 10px; font-weight: 700; letter-spacing: .6px; text-transform: uppercase; color: var(--muted); }
    .rh-info strong { display: block; margin-top: 2px; font-size: 13px; color: var(--text); }
    .rh-sub { margin: 0 0 8px; font-size: 12px; font-weight: 700; color: var(--text); }
    .rh-items td { font-size: 12px; }

    @media (max-width: 991.98px) {
        .rh-hide-md { display: none; }
        .rh-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 575.98px) {
        .rh-stats { gap: 10px; }
        .rh-stat-value { font-size: 18px; }
        .rh-info { grid-template-columns: 1fr; }
    }
</style>

<!-- RINGKASAN -->
<div class="rh-stats">
    <div class="rh-stat">
        <div class="rh-stat-label">Total GR</div>
        <div class="rh-stat-value"><?= count($rows) ?></div>
    </div>
    <div class="rh-stat">
        <div class="rh-stat-label">GR Bulan Ini</div>
        <div class="rh-stat-value"><?= $thisMonth ?></div>
    </div>
    <div class="rh-stat">
        <div class="rh-stat-label">PO Diterima</div>
        <div class="rh-stat-value"><?= $uniquePo ?></div>
    </div>
    <div class="rh-stat">
        <div class="rh-stat-label">Supplier</div>
        <div class="rh-stat-value"><?= $uniqueSupplier ?></div>
    </div>
</div>

<!-- TABEL -->
<div class="card">
    <div class="card-header">
        <div class="rh-toolbar" style="border: 0; padding: 0;">
            <span>Riwayat Penerimaan Barang</span>
            <span class="rh-count"><?= count($rows) ?> penerimaan</span>
        </div>
    </div>

    <div class="rh-toolbar">
        <input type="search" id="rh-search" class="form-control rh-search"
               placeholder="Cari no. GR, PO, supplier, atau gudang">
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>No. GR</th>
                    <th>Tanggal Terima</th>
                    <th>No. PO</th>
                    <th>Supplier</th>
                    <th>Gudang Tujuan</th>
                    <th class="rh-hide-md">Penerima</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody id="rh-body">
                <?php if (empty($rows)): ?>
                    <tr><td colspan="7" class="rh-empty">Belum ada riwayat penerimaan barang.</td></tr>
                <?php endif; ?>

                <?php foreach ($rows as $r): ?>
                    <?php
                        $supplier = $r['supplier_name'] ?? '-';
                        $receiver = $r['receiver_name'] ?? '-';

                        // Data untuk modal detail (dibaca oleh JavaScript)
                        $payload = [
                            'gr'       => $r['gr_number'],
                            'tanggal'  => date('d/m/Y', strtotime($r['receipt_date'])),
                            'po'       => $r['po_number'] ?? '-',
                            'supplier' => $supplier,
                            'gudang'   => $r['warehouse_name'] ?? '-',
                            'penerima' => $receiver,
                            'catatan'  => $r['notes'] ?? '',
                            'items'    => $r['items'] ?? [],
                        ];

                        $search = strtolower(trim($r['gr_number'] . ' ' . ($r['po_number'] ?? '') . ' ' . $supplier . ' ' . ($r['warehouse_name'] ?? '')));
                    ?>
                    <tr data-row data-search="<?= esc($search) ?>">
                        <td>
                            <span class="rh-gr"><?= esc($r['gr_number']) ?></span>
                        </td>

                        <td>
                            <div class="rh-date"><?= date('d/m/Y', strtotime($r['receipt_date'])) ?></div>
                            <div class="rh-rel"><?= $relDay($r['receipt_date']) ?></div>
                        </td>

                        <td>
                            <span class="rh-po"><?= esc($r['po_number'] ?? '-') ?></span>
                        </td>

                        <td>
                            <div class="rh-person">
                                <span class="rh-avatar"><?= esc(mb_strtoupper(mb_substr($supplier, 0, 1))) ?></span>
                                <span class="rh-name"><?= esc($supplier) ?></span>
                            </div>
                        </td>

                        <td>
                            <span class="rh-wh"><?= esc($r['warehouse_name'] ?? '-') ?></span>
                        </td>

                        <td class="rh-hide-md">
                            <div class="rh-person">
                                <span class="rh-avatar"><?= esc(mb_strtoupper(mb_substr($receiver, 0, 1))) ?></span>
                                <span><?= esc($receiver) ?></span>
                            </div>
                        </td>

                        <td class="text-end rh-detail">
                            <button type="button"
                                    class="btn btn-sm btn-outline-dark rh-open"
                                    data-gr="<?= esc(json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}', 'attr') ?>">
                                Lihat Detail
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL DETAIL -->
<div class="rh-modal" id="rhDetail" aria-hidden="true">
    <div class="rh-dialog" role="dialog" aria-modal="true">
        <div class="rh-box">
            <div class="rh-box-head">
                <div>
                    <div class="rh-modal-kicker">Detail Penerimaan</div>
                    <h5 id="rh-title">-</h5>
                </div>
                <button type="button" class="rh-close" data-rh-close aria-label="Tutup">&times;</button>
            </div>

            <div class="rh-box-body">
                <div class="rh-info">
                    <div><span>Tanggal Terima</span><strong id="rh-tanggal">-</strong></div>
                    <div><span>No. PO</span><strong id="rh-po">-</strong></div>
                    <div><span>Supplier</span><strong id="rh-supplier">-</strong></div>
                    <div><span>Gudang Tujuan</span><strong id="rh-gudang">-</strong></div>
                    <div><span>Penerima</span><strong id="rh-penerima">-</strong></div>
                    <div><span>Catatan</span><strong id="rh-catatan">-</strong></div>
                </div>

                <h6 class="rh-sub">Barang Diterima</h6>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th class="text-end">Qty</th>
                            </tr>
                        </thead>
                        <tbody id="rh-items" class="rh-items"></tbody>
                    </table>
                </div>
            </div>

            <div class="rh-box-foot">
                <button type="button" class="btn btn-light" data-rh-close>Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Pencarian di sisi browser
    var search = document.getElementById('rh-search');
    if (search) {
        search.addEventListener('input', function () {
            var q = search.value.trim().toLowerCase();
            document.querySelectorAll('#rh-body tr[data-row]').forEach(function (tr) {
                tr.style.display = tr.dataset.search.indexOf(q) !== -1 ? '' : 'none';
            });
        });
    }

    // Modal detail (tanpa bergantung pada Bootstrap JS)
    var modal = document.getElementById('rhDetail');
    if (!modal) return;

    // Pindahkan modal ke <body> supaya tidak terpengaruh animasi/transform di .page-content
    document.body.appendChild(modal);

    var set = function (id, v) {
        document.getElementById(id).textContent = (v && String(v).trim() !== '') ? v : '-';
    };

    function openModal() {
        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    // Tutup: tombol X, tombol Tutup, klik di luar kotak, atau Esc
    modal.querySelectorAll('[data-rh-close]').forEach(function (b) {
        b.addEventListener('click', closeModal);
    });
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('show')) closeModal();
    });

    // Isi data lalu buka modal
    document.querySelectorAll('.rh-open').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var d = JSON.parse(btn.dataset.gr || '{}');

            set('rh-title', d.gr);
            set('rh-tanggal', d.tanggal);
            set('rh-po', d.po);
            set('rh-supplier', d.supplier);
            set('rh-gudang', d.gudang);
            set('rh-penerima', d.penerima);
            set('rh-catatan', d.catatan);

            var tbody = document.getElementById('rh-items');
            tbody.innerHTML = '';

            if (d.items && d.items.length) {
                d.items.forEach(function (it) {
                    var tr = document.createElement('tr');
                    var tdName = document.createElement('td');
                    tdName.textContent = it.name || '-';
                    var tdQty = document.createElement('td');
                    tdQty.className = 'text-end fw-semibold';
                    tdQty.textContent = (it.qty !== undefined ? it.qty : '-') + (it.unit ? ' ' + it.unit : '');
                    tr.appendChild(tdName);
                    tr.appendChild(tdQty);
                    tbody.appendChild(tr);
                });
            } else {
                var tr = document.createElement('tr');
                var td = document.createElement('td');
                td.colSpan = 2;
                td.className = 'text-center text-muted py-3';
                td.textContent = 'Rincian barang belum tersedia.';
                tr.appendChild(td);
                tbody.appendChild(tr);
            }

            openModal();
        });
    });
});
</script>

<?= $this->endSection() ?>
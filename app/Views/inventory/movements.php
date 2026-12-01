<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<form method="get" action="<?= site_url('inventory/movements') ?>" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label">Dari Tanggal</label>
            <input type="date" name="from" value="<?= esc($from) ?>" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label">Sampai Tanggal</label>
            <input type="date" name="to" value="<?= esc($to) ?>" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label">Produk</label>
            <select name="product_id" class="form-select">
                <option value="">Semua produk</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $product_id === (int) $p['id'] ? 'selected' : '' ?>>
                        <?= esc($p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Gudang</label>
            <select name="warehouse_id" class="form-select">
                <option value="">Semua gudang</option>
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= $w['id'] ?>" <?= $warehouse_id === (int) $w['id'] ? 'selected' : '' ?>>
                        <?= esc($w['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100">Filter Data</button>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-header fw-semibold text-erp-brown">
        Buku Besar Mutasi Stok
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Produk</th>
                    <th>Gudang</th>
                    <th class="text-end" style="width: 100px;">Stok Awal</th>
                    <th class="text-end" style="width: 100px;">Masuk (IN)</th>
                    <th class="text-end" style="width: 100px;">Keluar (OUT)</th>
                    <th class="text-end" style="width: 120px;">Saldo Akhir</th>
                    <th>Keterangan / Referensi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (! $rows): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data mutasi untuk filter ini.</td></tr>
                <?php endif; ?>
                
                <?php foreach ($rows as $r): ?>
                    <?php
                    // Tentukan apakah ini IN atau OUT
                    $isIn = $r['qty_in_out'] > 0;
                    $qty  = abs((int) $r['qty_in_out']);

                    // Format keterangan
                    $jenis = match ($r['reference_type']) {
                        'OPENING_BALANCE' => 'Stok Awal Produk',
                        'GOODS_RECEIPT' => 'Penerimaan Barang',
                        'DELIVERY'      => $isIn ? 'Batal Pengiriman' : 'Pengiriman',
                        'sales_order'   => $isIn ? 'Lepas Pesanan SO' : 'Pesanan SO',
                        default         => str_starts_with((string) $r['reason'], 'Batal') ? 'Batal DO' : 'Koreksi Stok',
                    };
                    
                    // Referensi Dokumen
                    $ref = array_filter([$r['delivery_number'], $r['so_delivery'], $r['so_number']]);
                    if (! $ref) {
                        preg_match_all('/(?:PO|SO|DLV)-\d{6}-\d{4}/', (string) $r['reason'], $m);
                        $ref = $m[0];
                    }
                    ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($r['waktu'])) ?></td>
                        <td><?= esc(trim($r['produk'] . ' ' . $r['variant'])) ?></td>
                        <td><?= esc($r['gudang'] ?? '-') ?></td>
                        
                        <!-- KOLOM STOK AWAL -->
                        <td class="text-end text-secondary">
                            <?= number_format((int) $r['stok_awal']) ?>
                        </td>

                        <!-- KOLOM IN -->
                        <td class="text-end fw-bold text-success">
                            <?= $isIn ? number_format($qty) : '0' ?>
                        </td>
                        
                        <!-- KOLOM OUT -->
                        <td class="text-end fw-bold text-danger">
                            <?= !$isIn ? number_format($qty) : '0' ?>
                        </td>
                        
                        <!-- KOLOM SALDO AKHIR -->
                        <td class="text-end fw-semibold bg-light">
                            <?= number_format((int) $r['saldo']) ?>
                        </td>
                        
                        <!-- KETERANGAN -->
                        <td>
                            <div class="fw-medium"><?= esc($jenis) ?></div>
                            <div class="small text-muted">
                                <b><?= esc(implode(' / ', $ref) ?: '-') ?></b> 
                                <?= $r['reason'] ? ' - ' . esc($r['reason']) : '' ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
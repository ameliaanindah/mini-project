<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<form method="get" action="<?= site_url('inventory/movements') ?>" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-2"><label class="form-label">Dari</label>
            <input type="date" name="from" value="<?= esc($from) ?>" class="form-control"></div>
        <div class="col-md-2"><label class="form-label">Sampai</label>
            <input type="date" name="to" value="<?= esc($to) ?>" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Produk</label>
            <select name="product_id" class="form-select">
                <option value="">Semua produk</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $product_id === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-2"><label class="form-label">Gudang</label>
            <select name="warehouse_id" class="form-select">
                <option value="">Semua gudang</option>
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= $w['id'] ?>" <?= $warehouse_id === (int) $w['id'] ? 'selected' : '' ?>><?= esc($w['name']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-1"><label class="form-label">Tipe</label>
            <select name="arah" class="form-select">
                <option value="">Semua</option>
                <option value="IN" <?= $arah === 'IN' ? 'selected' : '' ?>>IN</option>
                <option value="OUT" <?= $arah === 'OUT' ? 'selected' : '' ?>>OUT</option>
            </select></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Tanggal</th><th>Produk</th><th>Gudang</th><th>Tipe</th><th class="text-end">Jumlah</th>
                    <th class="text-end">Saldo</th><th>Transaksi</th><th>Referensi</th></tr>
            </thead>
            <tbody>
                <?php if (! $rows): ?><tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data.</td></tr><?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <?php
                    $masuk = $r['quantity_change'] > 0;
                    $jenis = match ($r['reference_type']) {
                        'GOODS_RECEIPT' => 'Penerimaan Barang',
                        'DELIVERY'      => 'Pengiriman',
                        'sales_order'   => $masuk ? 'Lepas Pesanan SO' : 'Pesanan SO',
                        default         => str_starts_with((string) $r['reason'], 'Batal') ? 'Batal DO' : 'Koreksi Stok',
                    };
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
                        <td><span class="badge <?= $masuk ? 'bg-success' : 'bg-danger' ?>"><?= $masuk ? 'IN' : 'OUT' ?></span></td>
                        <td class="text-end fw-bold <?= $masuk ? 'text-success' : 'text-danger' ?>"><?= ($masuk ? '+' : '') . (int) $r['quantity_change'] ?></td>
                        <td class="text-end"><?= (int) $r['saldo'] ?></td>
                        <td><?= $jenis ?></td>
                        <td><b><?= esc(implode(' / ', $ref) ?: '-') ?></b>
                            <div class="small text-muted"><?= esc($r['reason'] ?? '') ?></div></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
<?php
$list = \App\Libraries\StockShortage::all();

// Purchasing hanya melihat yang belum tertutup PO
if ($mode === 'po') {
    $list = array_filter($list, static fn ($s) => $s['need_po'] > 0);
}
?>
<?php if ($list): ?>
    <div class="alert alert-warning">
        <strong>⚠️ <?= $mode === 'po' ? 'Perlu dibuatkan PO' : 'Stok kurang untuk SO' ?></strong>
        <ul class="mb-0">
            <?php foreach ($list as $s): ?>
                <li>
                    <?= esc($s['so_number']) ?>:
                    <?= esc($s['product_name']) ?>
                    <?= ! empty($s['variant']) ? '(' . esc($s['variant']) . ')' : '' ?>
                    di <?= esc($s['warehouse_name'] ?? '-') ?>,
                    kurang <?= $s['shortage'] ?>,
                    dalam PO <?= $s['incoming'] ?>,
                    perlu PO lagi <?= $s['need_po'] ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
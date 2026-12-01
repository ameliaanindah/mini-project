<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
// ---------- Pengubah data mentah menjadi record yang mudah dibaca ----------
$db = db_connect();
$lookup = [];
foreach ([
    'role_id' => ['roles', 'name'], 'category_id' => ['categories', 'name'], 'unit_id' => ['units', 'name'],
    'supplier_id' => ['suppliers', 'name'], 'customer_id' => ['customers', 'name'], 'product_id' => ['products', 'name'],
    'warehouse_id' => ['warehouses', 'name'], 'opening_warehouse_id' => ['warehouses', 'name'],
    'created_by' => ['users', 'full_name'], 'approved_by' => ['users', 'full_name'],
] as $key => [$tabel, $kolom]) {
    foreach ($db->table($tabel)->select("id, $kolom AS nama")->get()->getResultArray() as $x) {
        $lookup[$key][$x['id']] = $x['nama'];
    }
}

$label = [
    'username' => 'Username', 'full_name' => 'Nama Lengkap', 'role_id' => 'Role', 'is_active' => 'Status Aktif',
    'name' => 'Nama', 'code' => 'Kode', 'code_prefix' => 'Prefix Kode', 'description' => 'Deskripsi',
    'category_id' => 'Kategori', 'unit_id' => 'Satuan', 'purchase_price' => 'Harga Beli', 'selling_price' => 'Harga Jual',
    'min_stock' => 'Stok Minimum', 'max_stock' => 'Stok Maksimum', 'opening_stock' => 'Stok Awal',
    'opening_warehouse_id' => 'Gudang Stok Awal', 'address' => 'Alamat', 'phone' => 'Telepon', 'email' => 'Email',
    'location' => 'Lokasi', 'supplier_id' => 'Supplier', 'customer_id' => 'Customer', 'warehouse_id' => 'Gudang',
    'order_date' => 'Tanggal Order', 'notes' => 'Catatan', 'status' => 'Status', 'status_po' => 'Status PO',
    'status_so' => 'Status SO', 'po_number' => 'No. PO', 'so_number' => 'No. SO', 'gr_number' => 'No. Penerimaan',
    'delivery_number' => 'No. Delivery', 'gudang' => 'Gudang', 'tanggal' => 'Tanggal', 'items' => 'Barang',
    'item' => 'Barang', 'alasan' => 'Alasan', 'qty_dibatalkan' => 'Qty Dibatalkan', 'ganti_sandi' => 'Sandi Diganti',
    'username_manajer' => 'Username Manajer', 'created_by' => 'Dibuat Oleh', 'approved_by' => 'Disetujui Oleh',
    'pesan' => 'Pesan', 'url' => 'Halaman', 'kode' => 'Kode Error', 'ip' => 'Alamat IP',
];

// Kolom teknis yang tidak perlu ditampilkan
$abaikan = ['id', 'created_at', 'updated_at', 'keterangan', 'metode', 'item_id', 'is_stock_enough', 'approved_at'];

$format = static function (string $key, $v) use ($lookup): string {
    if ($v === null || $v === '' || $v === []) {
        return '';
    }
    if ($key === 'is_active') {
        return in_array($v, [true, 't', 'true', 1, '1'], true) ? 'Aktif' : 'Nonaktif';
    }
    if (is_bool($v)) {
        return $v ? 'Ya' : 'Tidak';
    }
    if (is_array($v)) {
        $daftar = $key === 'item' ? [$v] : $v;
        $baris  = [];
        foreach ($daftar as $it) {
            if (! is_array($it)) {
                $baris[] = (string) $it;
                continue;
            }
            $teks = $lookup['product_id'][$it['product_id'] ?? ''] ?? 'Item #' . ($it['sales_order_item_id'] ?? $it['id'] ?? '?');
            if (! empty($it['variant'])) {
                $teks .= ' (' . $it['variant'] . ')';
            }
            $teks .= ' × ' . ($it['quantity'] ?? $it['quantity_delivered'] ?? 0);
            if (isset($it['unit_price'])) {
                $teks .= ' @ Rp' . number_format((float) $it['unit_price'], 0, ',', '.');
            }
            $baris[] = $teks;
        }
        return implode("\n", $baris);
    }
    if (isset($lookup[$key])) {
        return (string) ($lookup[$key][$v] ?? '#' . $v);
    }
    if (in_array($key, ['purchase_price', 'selling_price'], true) && is_numeric($v)) {
        return 'Rp' . number_format((float) $v, 0, ',', '.');
    }
    return (string) $v;
};

$susun = static function (array $r) use ($label, $abaikan, $format): array {
    $lama = json_decode((string) $r['old_data'], true) ?: [];
    $baru = json_decode((string) $r['new_data'], true) ?: [];

    // Log otomatis: isi form dijadikan record biasa
    foreach (['input', 'filter'] as $k) {
        if (isset($baru[$k]) && is_array($baru[$k])) {
            $baru += $baru[$k];
        }
        unset($baru[$k]);
    }
    // Info teknis hanya ditampilkan kalau log tidak punya data lain
    if (isset($baru['keterangan'])) {
        unset($baru['url'], $baru['ip']);
    }

    $hasil = [];
    foreach (array_unique(array_merge(array_keys($baru), array_keys($lama))) as $key) {
        $key = (string) $key;
        if (in_array($key, $abaikan, true)) {
            continue;
        }
        $adaLama = array_key_exists($key, $lama);
        $adaBaru = array_key_exists($key, $baru);

        // Saat ada data lama dan baru, tampilkan hanya yang dikirim sebagai perubahan
        if ($lama && $baru && ! $adaBaru) {
            continue;
        }
        $a = $adaLama ? $format($key, $lama[$key]) : '';
        $b = $adaBaru ? $format($key, $baru[$key]) : '';

        if ($a === $b || ($adaLama && is_numeric($a) && is_numeric($b) && (float) $a === (float) $b)) {
            continue; // tidak berubah / kosong
        }
        $hasil[] = [$label[$key] ?? ucwords(str_replace('_', ' ', $key)), $a, $b];
    }
    return $hasil;
};

$nilai = static fn (string $v, string $kelas): string => $v === ''
    ? '<span class="text-muted">—</span>'
    : '<span class="val ' . $kelas . '">' . esc($v) . '</span>';

$baris = static function (array $list) use ($nilai): string {
    $html = '<table class="rec"><colgroup><col style="width:28%"><col style="width:36%"><col style="width:36%"></colgroup>';
    foreach ($list as [$nama, $a, $b]) {
        $html .= '<tr><td class="fw-semibold">' . esc($nama) . '</td><td>' . $nilai($a, 'val-old') . '</td><td>' . $nilai($b, 'val-new') . '</td></tr>';
    }
    return $html . '</table>';
};
?>


<style>
  .log-table > tbody > tr > td { vertical-align: top; }
  .rec { width: 100%; table-layout: fixed; font-size: .8rem; }
  .rec td { padding: 4px 6px; vertical-align: top; overflow-wrap: anywhere; border-bottom: 1px dashed #e9ecef; }
  .rec tr:last-child td { border-bottom: 0; }
  .val { display: inline-block; padding: 1px 7px; border-radius: 6px; white-space: pre-line; }
  .val-old { background: #fdecec; color: #b02a37; }
  .val-new { background: #e6f6ec; color: #146c43; }
  .more > summary { cursor: pointer; color: #a82a55; font-weight: 600; font-size: .78rem; padding: 4px 6px; }
</style>

<div class="card stat-card">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-semibold text-erp-brown mb-0">Riwayat Aktivitas Sistem</h6>
    </div>
    
    <ul class="nav nav-pills gap-2 mb-3">
      <?php foreach ($tabs as $key => $namaTab): ?>
        <li class="nav-item">
          <a class="nav-link <?= $tab === $key ? 'active' : 'border' ?>" href="?tab=<?= esc($key, 'attr') ?>"><?= esc($namaTab) ?></a>
        </li>
      <?php endforeach; ?>
    </ul>

    <form method="get" class="row g-2 mb-3">
      <input type="hidden" name="tab" value="<?= esc($tab, 'attr') ?>">
      <div class="col-md-4">
        <select name="user_id" class="form-select">
          <option value="">Semua user</option>
          <?php foreach ($users as $u): ?>
            <option value="<?= $u['id'] ?>" <?= (int) $userId === (int) $u['id'] ? 'selected' : '' ?>><?= esc($u['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <select name="action" class="form-select">
          <option value="">Semua aksi</option>
          <?php foreach ($actions as $a): ?>
            <option value="<?= esc($a['action'], 'attr') ?>" <?= $action === $a['action'] ? 'selected' : '' ?>><?= esc(str_replace('_', ' ', $a['action'])) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4"><button class="btn btn-primary">Filter</button></div>
    </form>

    <div class="table-responsive">
      <table class="table table-hover table-bordered log-table" style="min-width: 1100px;">
        <thead class="table-light">
          <tr>
            <th style="width: 120px;">Waktu</th>
            <th style="width: 130px;">User</th>
            <th style="width: 100px;">Aksi</th>
            <th style="width: 170px;">Data</th>
            <th class="px-1">
              <div style="display:flex; text-align:left;">
                <span style="width:28%; padding:0 6px;">Atribut</span>
                <span style="width:36%; padding:0 6px;">Record Lama</span>
                <span style="width:36%; padding:0 6px;">Record Baru</span>
              </div>
            </th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada aktivitas di tab ini.</td></tr>
        <?php endif; ?>
        
        <?php
        $warna = [
            'CREATE' => 'success', 'APPROVE' => 'success', 'LOGIN' => 'primary', 'OTORISASI' => 'primary',
            'UPDATE' => 'warning text-dark', 'TOGGLE' => 'warning text-dark', 'GAGAL' => 'warning text-dark',
            'SUBMIT' => 'info text-dark', 'EXPORT' => 'info text-dark',
            'LOGOUT' => 'secondary', 'VIEW' => 'secondary', 'TIDAK_DITEMUKAN' => 'secondary',
        ]; // selain ini (DELETE, REJECT, CANCEL, LOGIN_GAGAL, dll.) merah
        ?>

        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="text-center text-nowrap"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
            <td class="text-center fw-medium"><?= esc($r['user_name'] ?? 'System') ?></td>
            <td class="text-center">
              <span class="badge bg-<?= $warna[$r['action']] ?? 'danger' ?>">
                <?= esc(str_replace('_', ' ', $r['action'])) ?>
              </span>
            </td>
            <?php
              $baru = json_decode((string) $r['new_data'], true) ?: [];
              $lama = json_decode((string) $r['old_data'], true) ?: [];
              $judul = $baru['name'] ?? $lama['name'] ?? $baru['full_name'] ?? $lama['full_name']
                  ?? $baru['po_number'] ?? $baru['so_number'] ?? $baru['gr_number'] ?? $baru['delivery_number'] ?? '';
              $list = $susun($r);
            ?>
            <td>
              <span class="badge bg-secondary"><?= esc($r['table_name']) ?></span>
              <?php if (is_string($judul) && $judul !== ''): ?><div class="fw-semibold mt-1"><?= esc($judul) ?></div><?php endif; ?>
              <?php if ($r['record_id']): ?><div class="small text-muted">ID: <?= esc($r['record_id']) ?></div><?php endif; ?>
              <?php if (! empty($baru['keterangan'])): ?><div class="small text-muted"><?= esc($baru['keterangan']) ?></div><?php endif; ?>
            </td>
            <td class="p-1">
              <?php if (! $list): ?>
                <span class="text-muted small d-block p-2">Tidak ada perubahan data</span>
              <?php else: ?>
                <?= $baris(array_slice($list, 0, 3)) ?>
                <?php if (count($list) > 3): ?>
                  <details class="more">
                    <summary>Lihat <?= count($list) - 3 ?> lainnya</summary>
                    <?= $baris(array_slice($list, 3)) ?>
                  </details>
                <?php endif; ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php $link = static fn ($p) => '?' . http_build_query(array_filter(['tab' => $tab, 'user_id' => $userId, 'action' => $action, 'page' => $p])); ?>
    <div class="d-flex justify-content-between align-items-center mt-3">
      <span class="small text-muted">Halaman <?= $page ?> dari <?= $pages ?> (<?= $total ?> aktivitas)</span>
      <div class="d-flex gap-2">
        <?php if ($page > 1): ?><a class="btn btn-sm btn-outline-secondary" href="<?= esc($link($page - 1), 'attr') ?>">Sebelumnya</a><?php endif; ?>
        <?php if ($page < $pages): ?><a class="btn btn-sm btn-outline-secondary" href="<?= esc($link($page + 1), 'attr') ?>">Berikutnya</a><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
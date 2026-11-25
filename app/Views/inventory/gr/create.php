<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('partials/_flash') ?>

<form method="post" action="<?= site_url('inventory/gr/store') ?>" id="grForm">
  <?= csrf_field() ?>
  <input type="hidden" name="purchase_order_id" value="<?= esc($po['id'] ?? '') ?>">

  <div class="card mb-3">
    <div class="card-header fw-semibold">Data Penerimaan</div>
    <div class="card-body row g-3">
      <div class="col-md-4">
        <label class="form-label">Pilih Gudang Tujuan <span class="text-danger">*</span></label>
        <select name="warehouse_id" class="form-select" required>
          <option value="">-- Pilih Gudang --</option>
          <?php foreach (($warehouses ?? []) as $w): ?>
            <option value="<?= $w['id'] ?>" <?= old('warehouse_id') == $w['id'] ? 'selected' : '' ?>>
              <?= esc($w['name']) ?> (<?= esc($w['location'] ?? '') ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-8">
        <label class="form-label">Catatan Penerimaan</label>
        <input type="text" name="notes" class="form-control" placeholder="Opsional" value="<?= esc(old('notes') ?? '') ?>">
      </div>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header fw-semibold">Item Barang Datang</div>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th>Produk</th>
            <th>Qty Dipesan</th>
            <th>Qty Diterima Sblmnya</th>
            <th>Sisa Belum Datang</th>
            <th>Qty Datang Sekarang</th>
          </tr>
        </thead>
        <tbody>
          <?php $oldQtyArr = old('quantity_received'); ?>
          <?php foreach (($items ?? []) as $i => $it): ?>
            <?php
              $qtyPesan   = (int) $it['quantity'];
              $qtySblmnya = (int) ($it['received_total'] ?? 0);
              $sisa       = max(0, $qtyPesan - $qtySblmnya);
              $oldQty     = is_array($oldQtyArr) ? ($oldQtyArr[$i] ?? 0) : 0;
            ?>
            <tr>
              <td>
                <div class="fw-semibold"><?= esc($it['product_name'] ?? 'Produk ID: ' . $it['product_id']) ?></div>
                <?php if (!empty($it['product_code'])): ?>
                  <div class="text-muted small"><?= esc($it['product_code']) ?></div>
                <?php endif; ?>
                <?php if (!empty($it['notes'])): ?>
                  <span class="badge bg-light text-dark border mt-1">
                    <i class="bi bi-tag"></i> <?= esc($it['notes']) ?>
                  </span>
                <?php endif; ?>
                <input type="hidden" name="item_id[]" value="<?= $it['id'] ?>">
              </td>
              <td><?= $qtyPesan ?></td>
              <td><?= $qtySblmnya ?></td>
              <td class="fw-bold text-primary">
                <span id="sisa_<?= $it['id'] ?>"><?= $sisa ?></span>
              </td>
              <td style="width: 150px;">
                <input type="number" name="quantity_received[]" class="form-control input-qty"
                       data-id="<?= $it['id'] ?>"
                       data-sisa="<?= $sisa ?>"
                       min="0" max="<?= $sisa ?>"
                       value="<?= $sisa === 0 ? 0 : esc($oldQty) ?>"
                       <?= $sisa === 0 ? 'readonly' : '' ?>>
                <small class="text-muted">
                  <?= $sisa === 0 ? 'Sudah diterima semua' : 'Maks: ' . $sisa ?>
                </small>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Penerimaan</button>
    <a href="<?= site_url('inventory/gr') ?>" class="btn btn-outline-secondary">Batal</a>
  </div>
</form>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {

    // Batasi qty dan update kolom "Sisa Belum Datang"
    document.querySelectorAll('.input-qty').forEach(function (input) {
      const itemId   = input.dataset.id;
      const sisaAwal = parseInt(input.dataset.sisa) || 0;
      const sisaEl   = document.getElementById('sisa_' + itemId);

      function update() {
        let qty = parseInt(input.value) || 0;

        if (qty < 0) qty = 0;
        if (qty > sisaAwal) qty = sisaAwal;
        if (input.value !== '' && parseInt(input.value) !== qty) input.value = qty;

        sisaEl.innerText = sisaAwal - qty;
      }

      input.addEventListener('input', update);
      update();
    });

    // Cegah klik simpan dua kali
    const form = document.getElementById('grForm');
    form.addEventListener('submit', function () {
      const btn = form.querySelector('button[type=submit]');
      btn.disabled = true;
      btn.innerHTML = 'Menyimpan...';
    });
  });
</script>
<?= $this->endSection() ?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('partials/_flash') ?>

<?php
  $need = [];
  foreach ($so['items'] as $it) {
      $need[$it['product_id']] = ($need[$it['product_id']] ?? 0) + (int) $it['quantity'];
  }
?>

<div class="card stat-card">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
      <h6 class="mb-0 fw-semibold text-erp-brown">Proses Delivery untuk <?= esc($so['so_number']) ?></h6>
      <a href="<?= site_url('sales/orders') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali
      </a>
    </div>

    <div class="row mb-3">
      <div class="col-md-4"><small class="text-muted d-block">Customer</small><?= esc($so['customer_name'] ?? '-') ?></div>
      <div class="col-md-4"><small class="text-muted d-block">Tanggal SO</small><?= date('d/m/Y', strtotime($so['order_date'])) ?></div>
      <div class="col-md-4"><small class="text-muted d-block">Status</small><?= status_badge($so['status']) ?></div>
    </div>

    <?php if (empty($warehouses)): ?>
      <div class="alert alert-danger">Belum ada data gudang. Tambahkan gudang dulu sebelum memproses Delivery.</div>
    <?php endif; ?>

    <form method="post" action="<?= site_url('sales/deliveries') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="sales_order_id" value="<?= (int) $so['id'] ?>">

           <?php
        $today   = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
        $tglForm = old('delivery_date', $today);
        $hariIni = $tglForm === $today;
      ?>
      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label for="warehouse_id" class="form-label">Gudang Asal <span class="text-danger">*</span></label>
          <select name="warehouse_id" id="warehouse_id" class="form-select" required>
            <option value="">Pilih gudang</option>
            <?php foreach ($warehouses as $w): ?>
              <option value="<?= $w['id'] ?>" <?= (string) old('warehouse_id') === (string) $w['id'] ? 'selected' : '' ?>>
                <?= esc($w['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label for="delivery_date" class="form-label">Tanggal Delivery <span class="text-danger">*</span></label>
          <input type="date" name="delivery_date" id="delivery_date" class="form-control"
                 value="<?= esc($tglForm) ?>" required>
        </div>
        <div class="col-md-2 <?= $hariIni ? 'd-none' : '' ?>" id="wrapJam">
          <label for="delivery_time" class="form-label">Jam Kirim <span class="text-danger">*</span></label>
          <input type="time" name="delivery_time" id="delivery_time" class="form-control"
                 value="<?= esc(old('delivery_time', '')) ?>" <?= $hariIni ? 'disabled' : 'required' ?>>
        </div>
        <div class="col-md-3">
          <label for="notes" class="form-label">Catatan</label>
          <input type="text" name="notes" id="notes" class="form-control"
                 value="<?= esc(old('notes', '')) ?>" placeholder="Opsional">
        </div>
      </div>

      <script>
      (function () {
        var tgl  = document.getElementById('delivery_date');
        var wrap = document.getElementById('wrapJam');
        var jam  = document.getElementById('delivery_time');

        function aturJam() {
          var hariIni = tgl.value === '<?= $today ?>';
          wrap.classList.toggle('d-none', hariIni);
          jam.disabled = hariIni;
          jam.required = !hariIni;
          if (hariIni) jam.value = '';
        }

        tgl.addEventListener('input', aturJam);
        tgl.addEventListener('change', aturJam);
        aturJam();
      })();
      </script>

      <div class="table-responsive mb-3">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Produk</th>
              <th class="text-end">Qty Dikirim</th>
              <th class="text-end">Stok di Gudang Terpilih</th>
              <th>Cek Stok</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($so['items'] as $it): ?>
              <?php $pid = (int) $it['product_id']; ?>
              <tr data-need="<?= $need[$pid] ?>"
                  data-stocks="<?= esc(json_encode((object) ($stocks[$pid] ?? [])), 'attr') ?>">
                <td><?= esc($it['product_code']) ?></td>
                <td><?= esc($it['product_name']) ?></td>
                <td class="text-end"><?= (int) $it['quantity'] ?> <?= esc($it['product_unit']) ?></td>
                <td class="text-end have">-</td>
                <td><span class="badge text-bg-secondary cek">Pilih gudang</span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div id="stockWarning" class="alert alert-danger d-none">
        Stok ada yang tidak mencukupi di gudang ini. Pilih gudang lain atau lakukan penerimaan barang dulu.
      </div>

      <button type="submit" id="btnSave" class="btn btn-primary" disabled
              onclick="return confirm('Proses Delivery? Stok akan berkurang dan SO menjadi Delivered.');">
        <i class="bi bi-truck me-1"></i>Simpan Delivery
      </button>
    </form>
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var sel     = document.getElementById('warehouse_id');
  var btn     = document.getElementById('btnSave');
  var warning = document.getElementById('stockWarning');
  var rows    = document.querySelectorAll('tr[data-need]');

  function refresh() {
    var allOk = sel.value !== '';
    var anyShort = false;

    rows.forEach(function (tr) {
      var stocks = JSON.parse(tr.dataset.stocks || '{}');
      var need   = parseInt(tr.dataset.need, 10);
      var haveEl = tr.querySelector('.have');
      var badge  = tr.querySelector('.cek');

      if (sel.value === '') {
        haveEl.textContent = '-';
        badge.className = 'badge text-bg-secondary cek';
        badge.textContent = 'Pilih gudang';
        return;
      }

      var have = parseInt(stocks[sel.value] || 0, 10);
      haveEl.textContent = have;

      if (need <= have) {
        badge.className = 'badge text-bg-success cek';
        badge.textContent = 'Cukup';
      } else {
        badge.className = 'badge text-bg-danger cek';
        badge.textContent = 'Kurang';
        allOk = false;
        anyShort = true;
      }
    });

    btn.disabled = !allOk;
    warning.classList.toggle('d-none', !anyShort);
  }

  sel.addEventListener('change', refresh);
  refresh();
});
</script>
<?= $this->endSection() ?>
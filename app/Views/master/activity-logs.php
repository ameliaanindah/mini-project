<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<style>
    /* Styling agar kotak JSON terlihat rapi seperti terminal */
    .json-box {
        background-color: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 6px;
        padding: 10px;
        font-family: 'JetBrains Mono', 'Courier New', monospace;
        font-size: 0.75rem;
        max-height: 250px;
        overflow-y: auto;
        white-space: pre-wrap;
        word-wrap: break-word;
        color: #333;
    }
    .table > tbody > tr > td {
        vertical-align: middle; /* Agar teks sejajar tengah */
    }
</style>

<div class="card stat-card">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-semibold text-erp-brown mb-0">Riwayat Aktivitas Sistem</h6>
    </div>
    
    <div class="table-responsive">
      <table class="table table-hover table-bordered align-middle">
        <thead class="table-light text-center">
          <tr>
            <th style="width: 150px;">Waktu</th>
            <th style="width: 150px;">User</th>
            <th style="width: 100px;">Aksi</th>
            <th style="width: 120px;">Modul</th>
            <th style="width: 80px;">ID Data</th>
            <th>Detail Perubahan</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada aktivitas tercatat.</td></tr>
        <?php endif; ?>
        
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="text-center text-nowrap"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
            <td class="text-center fw-medium"><?= esc($r['user_name'] ?? 'System') ?></td>
            <td class="text-center">
              <span class="badge bg-<?= $r['action'] === 'CREATE' ? 'success' : ($r['action'] === 'UPDATE' ? 'warning text-dark' : 'danger') ?>">
                <?= $r['action'] ?>
              </span>
            </td>
            <td class="text-center"><span class="badge bg-secondary"><?= esc($r['table_name']) ?></span></td>
            <td class="text-center">#<?= esc($r['record_id']) ?></td>
            <td>
              <?php if ($r['old_data'] || $r['new_data']): ?>
                <button class="btn btn-sm btn-outline-secondary w-100 mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#log<?= $r['id'] ?>" aria-expanded="false">
                  <i class="bi bi-eye"></i> Lihat Detail Perubahan
                </button>
                
                <!-- Area Detail Perubahan (Collapse) -->
                <div class="collapse" id="log<?= $r['id'] ?>">
                  <div class="row g-2">
                    <!-- Data Lama -->
                    <div class="col-md-6">
                      <div class="small text-danger fw-bold mb-1"><i class="bi bi-dash-circle"></i> Data Lama:</div>
                      <div class="json-box">
                        <?= $r['old_data'] ? esc(json_encode(json_decode($r['old_data']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) : '- Tidak ada data lama -' ?>
                      </div>
                    </div>
                    
                    <!-- Data Baru -->
                    <div class="col-md-6">
                      <div class="small text-success fw-bold mb-1"><i class="bi bi-plus-circle"></i> Data Baru:</div>
                      <div class="json-box">
                        <?= $r['new_data'] ? esc(json_encode(json_decode($r['new_data']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) : '- Tidak ada data baru -' ?>
                      </div>
                    </div>
                  </div>
                </div>
              <?php else: ?>
                <span class="text-muted small text-center d-block">Tidak ada data yang diubah</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
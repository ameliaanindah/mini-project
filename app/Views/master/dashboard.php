<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<!-- Baris 1: Kartu Statistik Ringkasan -->
<div class="row g-3 mb-4">
    <?php 
    // Array warna untuk kartu (Biru, Hijau, Orange, Merah)
    $colors = ['#0d6efd', '#198754', '#fd7e14', '#dc3545'];
    $i = 0;
    foreach ($data as $d): 
        if ($i >= 4) break; // Tampilkan 4 kartu utama saja (Kategori, Produk, Supplier, Customer)
    ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-0 text-white shadow-sm" style="background-color: <?= $colors[$i] ?>;">
                <div class="card-body position-relative overflow-hidden">
                    <h4 class="fw-bold mb-1"><?= (int) $d['total'] ?></h4>
                    <div class="small opacity-75">Total <?= $d['label'] ?></div>
                    
                    <!-- Icon di pojok kanan atas -->
                    <div class="position-absolute top-0 end-0 mt-3 me-3 opacity-50 fs-2">
                        <i class="bi <?= $d['icon'] ?>"></i>
                    </div>
                    
                    <!-- Footer kecil di bawah -->
                    <div class="mt-3 pt-2 border-top border-light border-opacity-25 d-flex justify-content-between align-items-center small">
                        <span><?= (int) $d['aktif'] ?> Aktif</span>
                        <span class="opacity-75"><i class="bi bi-arrow-right"></i></span>
                    </div>
                </div>
            </div>
        </div>
    <?php 
        $i++;
    endforeach; 
    ?>
</div>

<div class="row g-3 mb-4">
    <!-- Kiri: Grafik Donat Status PO & SO -->
    <div class="col-lg-5">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-header bg-white fw-bold border-0 pt-3 pb-0">
                Status Purchase Order
            </div>
            <div class="card-body">
                <div style="position:relative; height:250px;">
                    <canvas id="chartPo"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-header bg-white fw-bold border-0 pt-3 pb-0 d-flex justify-content-between align-items-center">
                <span>Stok Menipis / Habis</span>
                <span class="badge bg-danger"><?= count($menipis) ?> Item</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 300px;">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th class="ps-3">Produk</th>
                                <th>Gudang</th>
                                <th class="text-end pe-3">Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (! $menipis): ?>
                                <tr><td colspan="3" class="text-center text-muted py-4">Stok aman.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($menipis as $m): ?>
                                <tr>
                                    <td class="ps-3"><?= esc(trim($m['produk'] . ' ' . $m['variant'])) ?></td>
                                    <td><?= esc($m['gudang']) ?></td>
                                    <td class="text-end pe-3">
                                        <span class="badge <?= $m['stok'] <= 0 ? 'bg-danger' : 'bg-warning text-dark' ?>">
                                            <?= (int) $m['stok'] ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Baris 3: Akses Cepat -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-bold border-0 pt-3 pb-0">Akses Cepat</div>
    <div class="card-body d-flex flex-wrap gap-2">
        <?php foreach ($pintasan as [$label, $url, $icon]): ?>
            <a href="<?= site_url($url) ?>" class="btn btn-outline-primary">
                <i class="bi <?= $icon ?> me-1"></i><?= $label ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Panggil Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Data dari PHP di-passing ke Javascript
    const dataPo = <?= json_encode($po, JSON_HEX_TAG) ?>;
    const dataSo = <?= json_encode($so, JSON_HEX_TAG) ?>;

    // Konfigurasi Warna mirip gambar referensi (Ungu, Hijau, Biru, dll)
    const chartColors = ['#6f42c1', '#198754', '#0d6efd', '#ffc107', '#dc3545', '#20c997'];

    // Render Chart PO (Jika ada elemen chartPo)
    if(document.getElementById('chartPo') && dataPo.length > 0) {
        new Chart(document.getElementById('chartPo'), {
            type: 'doughnut',
            data: {
                labels: dataPo.map(r => r.status),
                datasets: [{
                    data: dataPo.map(r => Number(r.jml)),
                    backgroundColor: chartColors,
                    borderWidth: 0,
                    cutout: '75%' // Bikin lubang tengah lebih besar seperti referensi
                }]
            },
            options: { 
                maintainAspectRatio: false, 
                plugins: { legend: { position: 'bottom' } } 
            }
        });
    }
});
</script>

<?= $this->endSection() ?>
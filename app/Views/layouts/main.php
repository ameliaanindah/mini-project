<?php
helper('url');

$role = session('role') ?? '';
$fullName = session('full_name') ?? 'User';
$title = $title ?? 'Dashboard';

$currentUri = uri_string();

// Cocokkan URL sekarang dengan satu path (termasuk sub-URL-nya)
$matches = static function (string $path) use ($currentUri): bool {
    return $currentUri === $path || str_starts_with($currentUri, $path . '/');
};

$initial = strtoupper(mb_substr($fullName, 0, 1));

// 'match' = awalan URL tambahan yang juga dianggap milik menu ini
$menus = [
'admin' => [
    ['label' => 'Dashboard', 'icon' => 'bi-grid-1x2', 'url' => 'dashboard'],

    ['section' => 'Data Master'],
    ['label' => 'Gudang',    'icon' => 'bi-building', 'url' => 'master/warehouses'],
    ['label' => 'Kategori',  'icon' => 'bi-tags',     'url' => 'master/categories'],
    ['label' => 'Produk',    'icon' => 'bi-box-seam', 'url' => 'master/products'],
    ['label' => 'Supplier',  'icon' => 'bi-truck',    'url' => 'master/suppliers'],
    ['label' => 'Customer',  'icon' => 'bi-people',   'url' => 'master/customers'],

    ['section' => 'Pembelian'],
    ['label' => 'Purchase Order',  'icon' => 'bi-cart-check',      'url' => 'purchasing/orders'],
    ['label' => 'Approval PO',     'icon' => 'bi-patch-check',     'url' => 'manager/approvals'],

    ['section' => 'Penjualan'],
    ['label' => 'Sales Order',     'icon' => 'bi-receipt',         'url' => 'sales/orders'],
    ['label' => 'Pengiriman (DO)', 'icon' => 'bi-truck-flatbed',   'url' => 'delivery'],

    ['section' => 'Inventory'],
    ['label' => 'Penerimaan Barang',   'icon' => 'bi-box-arrow-in-down', 'url' => 'inventory/gr'],
    ['label' => 'Riwayat Penerimaan',  'icon' => 'bi-clock-history',     'url' => 'inventory/gr/history'],
    ['label' => 'Stok Gudang',         'icon' => 'bi-boxes',             'url' => 'inventory/stocks'],
    ['label' => 'Mutasi Stok',         'icon' => 'bi-arrow-left-right',  'url' => 'inventory/movements'],

    ['section' => 'Laporan'],
    ['label' => 'Overview',          'icon' => 'bi-speedometer2', 'url' => 'manager/overview'],
    ['label' => 'Laporan Pembelian', 'icon' => 'bi-bar-chart',    'url' => 'manager/reports/purchases'],
    ['label' => 'Laporan Penjualan', 'icon' => 'bi-graph-up',     'url' => 'manager/reports/sales'],
    ['label' => 'Laporan Stok',      'icon' => 'bi-clipboard-data', 'url' => 'manager/reports/stock'],

    ['section' => 'Pengguna'],
    ['label' => 'User',          'icon' => 'bi-person-gear',  'url' => 'master/users'],
    ['label' => 'Role',          'icon' => 'bi-shield-lock',  'url' => 'master/roles'],
    ['label' => 'Log Aktivitas', 'icon' => 'bi-journal-text', 'url' => 'master/activity-logs'],
],
    'purchasing' => [
        ['label' => 'Dashboard', 'icon' => 'bi-grid-1x2', 'url' => 'dashboard'],
        ['section' => 'Purchasing'],
        ['label' => 'Purchase Order', 'icon' => 'bi-receipt-cutoff', 'url' => 'purchasing/orders'],
        ['section' => 'Inventory'],
        ['label' => 'Stok Gudang', 'icon' => 'bi-boxes', 'url' => 'inventory/stocks'],
    ],
    'manager' => [
        ['label' => 'Dashboard Manager', 'icon' => 'bi-bar-chart', 'url' => 'manager/overview'],
        ['section' => 'Approval'],
        ['label' => 'Persetujuan PO', 'icon' => 'bi-check2-square', 'url' => 'manager/approvals'],
    ],
    'gudang' => [
        ['label' => 'Dashboard', 'icon' => 'bi-grid-1x2', 'url' => 'dashboard'],
        ['section' => 'Inventory'],
        ['label' => 'Penerimaan Barang', 'icon' => 'bi-box-arrow-in-down', 'url' => 'inventory/gr'],
        ['label' => 'Riwayat Penerimaan', 'icon' => 'bi-clock-history', 'url' => 'inventory/gr/history'],
        ['label' => 'Stok Gudang', 'icon' => 'bi-boxes', 'url' => 'inventory/stocks'],
        ['label' => 'Mutasi Stok', 'icon' => 'bi-arrow-left-right', 'url' => 'inventory/movements'],
        ['section' => 'Pengiriman'],
['label' => 'Pengiriman (DO)', 'icon' => 'bi-truck', 'url' => 'delivery', 'match' => ['sales/deliveries']], 
    ],
    'sales' => [
        ['label' => 'Dashboard', 'icon' => 'bi-grid-1x2', 'url' => 'dashboard'],
        ['section' => 'Sales'],
        ['label' => 'Sales Order', 'icon' => 'bi-cart', 'url' => 'sales/orders'],
    ],
];

$menuItems = [];
if ($role === 'Admin') {
    $menuItems = $menus['admin'];
} elseif ($role === 'Staf Pembelian') {
    $menuItems = $menus['purchasing'];
} elseif ($role === 'Manajer') {
    $menuItems = $menus['manager'];
} elseif ($role === 'Staf Gudang') {
    $menuItems = $menus['gudang'];
} elseif ($role === 'Staf Penjualan') {
    $menuItems = $menus['sales'];
}

// Tentukan SATU menu aktif: yang cocok dengan path paling panjang (paling spesifik)
$activeUrl = null;
$bestLen   = -1;
foreach ($menuItems as $it) {
    if (isset($it['section'])) {
        continue;
    }
    foreach (array_merge([$it['url']], $it['match'] ?? []) as $p) {
        if ($matches($p) && strlen($p) > $bestLen) {
            $bestLen   = strlen($p);
            $activeUrl = $it['url'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?> | Nusantara Mini ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="<?= base_url('css/app.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/theme.css') ?>?v=1">
</head>
<body>
    <div class="sidebar-backdrop" id="backdrop"></div>

    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-mark" style="background: transparent; overflow: hidden;">
    <img src="<?= base_url('assets/img/logo-skincare.png') ?>" alt="Nusantara Logo" style="width: 100%; height: 100%; object-fit: contain;">
</div>
            <div class="brand-info">
                <h6>Nusantara</h6>
                <span>Enterprise Resource Planning</span>
            </div>
            <button class="sidebar-close d-lg-none" id="closeSidebar" type="button"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="sidebar-profile">
            <div class="profile-avatar"><?= esc($initial) ?></div>
            <div class="profile-info">
                <strong><?= esc($fullName) ?></strong>
                <span><?= esc($role) ?></span>
            </div>
            <span class="online-indicator" title="Session aktif"></span>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-caption">MENU NAVIGASI</div>
            <?php foreach ($menuItems as $item): ?>
                <?php if (isset($item['section'])): ?>
                    <div class="nav-section"><?= esc($item['section']) ?></div>
                <?php else: ?>
                    <?php $isActive = ($item['url'] === $activeUrl) ? 'active' : ''; ?>
                    <a href="<?= site_url($item['url']) ?>" class="nav-link <?= $isActive ?>">
                        <span class="nav-icon"><i class="bi <?= esc($item['icon']) ?>"></i></span>
                        <span class="nav-text"><?= esc($item['label']) ?></span>
                        <?php if ($isActive): ?>
                            <span class="active-indicator"></span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="footer-card">
                <div class="footer-icon"><i class="bi bi-shield-check"></i></div>
                <div>
                    <strong>System Secure</strong>
                    <span>Mini ERP v1.0</span>
                </div>
            </div>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="toggleSidebar" type="button" aria-label="Buka menu" aria-expanded="false">
                    <i class="bi bi-list"></i>
                </button>
                <div class="page-heading">
                    <div class="breadcrumb-text">
                        <i class="bi bi-house-door"></i>
                        <span>/</span>
                        <span><?= esc($title) ?></span>
                    </div>
                    <h5><?= esc($title) ?></h5>
                </div>
            </div>

            <div class="topbar-right">
                <div class="system-status">
                    <span class="status-dot"></span>
                    <span>System Online</span>
                </div>
                <div class="topbar-divider"></div>
                <div class="dropdown">
                    <button class="user-dropdown" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="user-avatar"><?= esc($initial) ?></div>
                        <div class="user-details">
                            <strong><?= esc($fullName) ?></strong>
                            <span><?= esc($role) ?></span>
                        </div>
                        <i class="bi bi-chevron-down dropdown-arrow"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <div class="dropdown-user-info">
                                <strong><?= esc($fullName) ?></strong>
                                <span><?= esc($role) ?></span>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item logout-item" href="<?= site_url('logout') ?>" onclick="return confirm('Apakah kamu yakin ingin keluar?')">
                                <i class="bi bi-box-arrow-right"></i> Keluar dari aplikasi
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="page-content">
            <?php foreach (['success' => 'success', 'error' => 'danger'] as $key => $class): ?>
                <?php if ($message = session()->getFlashdata($key)): ?>
                    <div class="alert alert-<?= $class ?> custom-alert alert-dismissible fade show" role="alert">
                        <div class="alert-icon">
                            <i class="bi <?= $class === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?>"></i>
                        </div>
                        <div class="alert-message"><?= esc($message) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <?= $this->renderSection('content') ?>
        </main>

        <footer class="main-footer">
            <span>Ãƒâ€šÃ‚Â© <?= date('Y') ?> Nusantara Mini ERP</span>
            <span>Built for better business management <i class="bi bi-heart-fill"></i></span>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('backdrop');
        const toggle = document.getElementById('toggleSidebar');
        const close = document.getElementById('closeSidebar');

        function openSidebar() {
            sidebar.classList.add('open');
            backdrop.classList.add('show');
            toggle.setAttribute('aria-expanded', 'true');
        }
        function closeSidebar() {
            sidebar.classList.remove('open');
            backdrop.classList.remove('show');
            toggle.setAttribute('aria-expanded', 'false');
        }

        toggle?.addEventListener('click', () => {
            sidebar.classList.contains('open') ? closeSidebar() : openSidebar();
        });

        close?.addEventListener('click', closeSidebar);
        backdrop?.addEventListener('click', closeSidebar);
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeSidebar();
        });
    </script>

    <?= $this->renderSection('scripts') ?>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <script src="<?= base_url('assets/js/app.js') ?>" defer></script>
</body>
</html>
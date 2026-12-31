<?php
// Sidebar admin bersama - di-include dari tiap halaman admin.
$current = basename($_SERVER['SCRIPT_NAME']);
$nav_items = [
    'dashboard.php' => [
        'label' => 'Dashboard',
        'svg' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
    ],
    'paket-list.php' => [
        'label' => 'Paket Wisata',
        'svg' => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>',
    ],
    'galeri-list.php' => [
        'label' => 'Galeri',
        'svg' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
    ],
    'user-list.php' => [
        'label' => 'Pengguna',
        'svg' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    ],
    'pembayaran-list.php' => [
        'label' => 'Pembayaran',
        'svg' => '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
    ],
    'cancelled-order.php' => [
        'label' => 'Log Batal',
        'svg' => '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>',
    ],
];
$active_map = [
    'paket-add.php' => 'paket-list.php', 'paket-edit.php' => 'paket-list.php',
    'galeri-add.php' => 'galeri-list.php', 'galeri-edit.php' => 'galeri-list.php',
    'user-detail.php' => 'user-list.php',
    'pembayaran-detail.php' => 'pembayaran-list.php',
];
$active = $active_map[$current] ?? $current;
?>
<div class="admin-mobile-bar">
    <a href="dashboard.php" style="display: inline-flex; align-items: center; gap: 8px; font-family: var(--font-heading); font-weight: 800; color: #fff;">
        <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
        <span><?= SITE_NAME ?></span>
    </a>
    <button type="button" class="admin-mobile-btn" aria-label="Buka Menu Admin" onclick="document.querySelector('.admin-sidebar').classList.toggle('open')">
        <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
</div>

<aside class="admin-sidebar">
    <a href="dashboard.php" class="admin-sidebar-brand">
        <span class="brand-mark">
            <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
        </span>
        <div>
            <span><?= SITE_NAME ?></span>
            <span class="admin-brand-sub">Panel Admin</span>
        </div>
    </a>

    <nav class="admin-nav">
        <div class="admin-nav-label">Menu Utama</div>
        <ul>
            <?php foreach ($nav_items as $href => $item): ?>
                <li>
                    <a href="<?= $href ?>" class="<?= $active === $href ? 'active' : '' ?>">
                        <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><?= $item['svg'] ?></svg>
                        <span><?= $item['label'] ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="admin-sidebar-footer">
        <a href="../public/index.php" target="_blank" class="admin-sidebar-link">
            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            <span>Lihat Website</span>
        </a>
        <a href="logout.php" class="admin-sidebar-logout">
            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span>Keluar</span>
        </a>
    </div>
</aside>

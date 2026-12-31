<?php
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/function.php';

require_admin();

// Get all packages
$stmt = $pdo->query("SELECT * FROM paket_wisata ORDER BY created_at DESC");
$packages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Paket Wisata — Admin <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../public/assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="admin-main">
    <section class="section">
        <div class="container">
            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Katalog</span>
                    <h1 class="section-title">Kelola Paket Wisata</h1>
                </div>
                <a href="paket-add.php" class="btn btn-primary">+ Tambah Paket Baru</a>
            </div>

            <?php show_alert(); ?>

            <?php if (empty($packages)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                    </div>
                    <h3>Belum ada paket wisata</h3>
                    <p>Mulai tambahkan paket wisata pertama Anda.</p>
                    <a href="paket-add.php" class="btn btn-primary">+ Tambah Paket</a>
                </div>
            <?php else: ?>
                <div class="card-grid">
                    <?php foreach ($packages as $package): ?>
                    <article class="card">
                        <div class="card-media">
                            <img src="../public/uploads/paket/<?= htmlspecialchars($package['foto']) ?>"
                                 alt="<?= htmlspecialchars($package['nama_paket']) ?>"
                                 class="card-img"
                                 onerror="this.onerror=null;this.src='../public/assets/img/placeholder.jpg'">
                            <span class="card-badge-float"><?= htmlspecialchars($package['durasi']) ?></span>
                        </div>
                        <div class="card-body">
                            <div style="margin-bottom: 8px;">
                                <?php if ($package['tersedia']): ?>
                                    <span class="badge badge-valid">Tersedia</span>
                                <?php else: ?>
                                    <span class="badge badge-invalid">Tidak Tersedia</span>
                                <?php endif; ?>
                            </div>
                            <h3 class="card-title"><?= htmlspecialchars($package['nama_paket']) ?></h3>
                            <p class="card-text"><?= htmlspecialchars($package['deskripsi']) ?></p>

                            <div class="card-meta" style="margin-bottom: 14px;">
                                <div>
                                    <span class="card-price-label">Harga</span>
                                    <span class="card-price"><?= rupiah($package['harga']) ?></span>
                                </div>
                            </div>

                            <div class="card-actions">
                                <a href="paket-edit.php?id=<?= $package['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                                <a href="paket-delete.php?id=<?= $package['id'] ?>"
                                   class="btn btn-danger-outline btn-sm"
                                   onclick="return confirm('Yakin ingin menghapus paket ini?')">Hapus</a>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?> — Panel Admin</p>
            </div>
        </div>
    </footer>
    </div>
</body>
</html>

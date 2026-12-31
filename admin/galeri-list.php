<?php
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/function.php';

require_admin();

sync_galeri_from_folder();

// Get all gallery photos
$stmt = $pdo->query("SELECT * FROM galeri ORDER BY urutan ASC, created_at DESC");
$photos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Galeri — Admin <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../public/assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="admin-main">
    <section class="section">
        <div class="container">
            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Dokumentasi</span>
                    <h1 class="section-title">Kelola Galeri Foto</h1>
                </div>
                <a href="galeri-add.php" class="btn btn-primary">+ Tambah Foto</a>
            </div>

            <?php show_alert(); ?>

            <?php if (empty($photos)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    </div>
                    <h3>Belum ada foto di galeri</h3>
                    <p>Mulai tambahkan foto dokumentasi perjalanan pertama Anda.</p>
                    <a href="galeri-add.php" class="btn btn-primary">+ Tambah Foto</a>
                </div>
            <?php else: ?>
                <div class="gallery-grid">
                    <?php foreach ($photos as $foto): ?>
                    <article class="card">
                        <div class="card-media">
                            <img src="../public/uploads/galeri/<?= htmlspecialchars($foto['foto']) ?>"
                                 alt="<?= htmlspecialchars($foto['judul']) ?>"
                                 class="card-img"
                                 onerror="this.onerror=null;this.src='../public/assets/img/placeholder.jpg'">
                            <?php if (!$foto['tampilkan']): ?>
                                <span class="card-badge-hidden">Disembunyikan</span>
                            <?php endif; ?>
                        </div>

                        <div class="card-body">
                            <h3 class="card-title"><?= htmlspecialchars($foto['judul']) ?></h3>
                            <?php if ($foto['deskripsi']): ?>
                                <p class="card-text"><?= htmlspecialchars($foto['deskripsi']) ?></p>
                            <?php endif; ?>

                            <div class="summary-box" style="margin: auto 0 14px; padding: 10px 12px;">
                                <div class="summary-row" style="padding: 3px 0; font-size: 0.82rem;">
                                    <span>Urutan</span>
                                    <strong>#<?= $foto['urutan'] ?></strong>
                                </div>
                                <div class="summary-row" style="padding: 3px 0; font-size: 0.82rem;">
                                    <span>Status</span>
                                    <?php if ($foto['tampilkan']): ?>
                                        <span class="badge badge-valid">Tampil</span>
                                    <?php else: ?>
                                        <span class="badge badge-invalid">Disembunyikan</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="card-actions">
                                <a href="galeri-edit.php?id=<?= $foto['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                                <a href="galeri-delete.php?id=<?= $foto['id'] ?>"
                                   class="btn btn-danger-outline btn-sm"
                                   onclick="return confirm('Yakin ingin menghapus foto ini?')">Hapus</a>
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

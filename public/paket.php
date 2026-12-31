<?php
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/function.php';

$id = $_GET['id'] ?? 0;

// Get package details
$stmt = $pdo->prepare("SELECT * FROM paket_wisata WHERE id = ? AND tersedia = 1");
$stmt->execute([$id]);
$package = $stmt->fetch();

if (!$package) {
    redirect('index.php');
}

$fasilitas = array_filter(array_map('trim', explode(',', $package['fasilitas'])));
$itinerary = array_filter(array_map('trim', explode('|', $package['itinerary'])));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($package['nama_paket']) ?> — <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="navbar-brand">
                <span class="brand-mark">
                    <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                </span>
                <span><?= SITE_NAME ?></span>
            </a>
            <button class="navbar-toggle" type="button" aria-label="Buka menu" onclick="document.querySelector('.navbar-menu').classList.toggle('is-open')">
                <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <ul class="navbar-menu">
                <li><a href="index.php">Beranda</a></li>
                <li><a href="index.php#paket" class="active">Paket Wisata</a></li>
                <?php if (is_logged_in()): ?>
                    <li><a href="payment-status.php" class="nav-outline">Pesanan Saya</a></li>
                    <li><a href="logout.php" class="nav-cta">Keluar</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="nav-outline">Masuk</a></li>
                    <li><a href="register.php" class="nav-cta">Daftar</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Detail Section -->
    <section class="section section-sm">
        <div class="container">
            <a href="index.php#paket" class="back-link">
                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                Kembali ke Daftar Paket
            </a>

            <?php show_alert(); ?>

            <div class="detail-container">
                <div>
                    <img src="uploads/paket/<?= htmlspecialchars($package['foto']) ?>"
                         alt="<?= htmlspecialchars($package['nama_paket']) ?>"
                         class="detail-img"
                         onerror="this.onerror=null;this.src='assets/img/placeholder.jpg'">

                    <div class="detail-info" style="margin-top: 24px;">
                        <span class="section-eyebrow">Detail Paket Wisata</span>
                        <h1 style="font-size: clamp(1.5rem, 2.8vw, 2rem); color: var(--primary-dark); margin-bottom: 12px;">
                            <?= htmlspecialchars($package['nama_paket']) ?>
                        </h1>
                        <p style="color: var(--text-muted); line-height: 1.75;">
                            <?= nl2br(htmlspecialchars($package['deskripsi'])) ?>
                        </p>

                        <h3 class="detail-subtitle-heading">
                            <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                            Fasilitas Termasuk
                        </h3>
                        <ul class="facility-list">
                            <?php foreach ($fasilitas as $item): ?>
                                <li><?= htmlspecialchars(trim($item)) ?></li>
                            <?php endforeach; ?>
                        </ul>

                        <h3 class="detail-subtitle-heading">
                            <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            Rencana Perjalanan (Itinerary)
                        </h3>
                        <ul class="facility-list">
                            <?php foreach ($itinerary as $day): ?>
                                <li><?= htmlspecialchars(trim($day)) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <div>
                    <div class="detail-info sticky-card">
                        <span class="section-eyebrow">Harga Paket</span>
                        <div class="detail-price"><?= rupiah($package['harga']) ?></div>
                        <p class="text-muted-sm" style="margin: 6px 0 20px; font-size: 0.88rem;">
                            Per orang · Durasi <?= htmlspecialchars($package['durasi']) ?>
                        </p>

                        <?php if (is_logged_in()): ?>
                            <a href="checkout.php?id=<?= $package['id'] ?>" class="btn btn-accent btn-block btn-lg">
                                Pesan Sekarang
                            </a>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-primary btn-block btn-lg">
                                Masuk untuk Memesan
                            </a>
                        <?php endif; ?>

                        <div class="info-callout info-callout-seafoam" style="margin-top: 22px;">
                            <strong style="display: block; margin-bottom: 4px;">Butuh konsultasi rute?</strong>
                            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 12px;">Tim kami siap membantu menyesuaikan jadwal untuk rombongan Anda.</p>
                            <a href="https://wa.me/6281234567890" target="_blank" class="btn btn-outline btn-sm btn-block">
                                Chat WhatsApp Admin
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer footer-compact">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. Seluruh hak cipta dilindungi.</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/scroll-effects.js?v=<?= ASSET_VERSION ?>"></script>
</body>
</html>

<?php
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/function.php';

require_login();

$pesanan_id = $_GET['id'] ?? 0;

// Get order details
$stmt = $pdo->prepare("
    SELECT p.*, pw.nama_paket, pw.durasi, pw.foto
    FROM pesanan p
    JOIN paket_wisata pw ON p.paket_id = pw.id
    WHERE p.id = ? AND p.user_id = ?
");
$stmt->execute([$pesanan_id, get_user_id()]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    alert('Pesanan tidak ditemukan!', 'danger');
    redirect('index.php');
}

// Check if already paid
$stmt = $pdo->prepare("SELECT * FROM pembayaran WHERE pesanan_id = ?");
$stmt->execute([$pesanan_id]);
$pembayaran = $stmt->fetch();

if ($pembayaran) {
    redirect('payment-status.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Metode Pembayaran — <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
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
                <li><a href="payment-status.php" class="nav-outline">Pesanan Saya</a></li>
                <li><a href="logout.php" class="nav-cta">Keluar</a></li>
            </ul>
        </div>
    </nav>

    <section class="section section-sm">
        <div class="container">
            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Langkah 2 dari 2</span>
                    <h1 class="section-title">Pilih Metode Pembayaran</h1>
                </div>
            </div>

            <?php show_alert(); ?>

            <div class="detail-container">
                <div class="detail-info">
                    <h3 style="font-size: 1.15rem; color: var(--primary-dark); margin-bottom: 18px;">Metode Tersedia</h3>

                    <div style="display: grid; gap: 16px;">
                        <a href="payment-qris.php?id=<?= $pesanan_id ?>" class="method-card">
                            <span class="method-icon">
                                <svg class="svg-icon svg-icon-xl" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3z"/><path d="M19 19h2v2h-2z"/><path d="M21 14v2"/><path d="M14 21h2"/></svg>
                            </span>
                            <div style="flex-grow: 1;">
                                <h4 style="color: var(--primary-dark); font-size: 1.05rem; margin-bottom: 3px;">QRIS</h4>
                                <p class="text-muted-sm" style="font-size: 0.88rem;">Scan kode QR menggunakan aplikasi e-wallet atau mobile banking Anda.</p>
                            </div>
                            <svg class="svg-icon" style="color: var(--primary);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                        </a>

                        <a href="payment-transfer.php?id=<?= $pesanan_id ?>" class="method-card">
                            <span class="method-icon">
                                <svg class="svg-icon svg-icon-xl" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="22" x2="21" y2="22"/><line x1="6" y1="18" x2="6" y2="11"/><line x1="10" y1="18" x2="10" y2="11"/><line x1="14" y1="18" x2="14" y2="11"/><line x1="18" y1="18" x2="18" y2="11"/><polygon points="12 2 20 7 4 7"/></svg>
                            </span>
                            <div style="flex-grow: 1;">
                                <h4 style="color: var(--primary-dark); font-size: 1.05rem; margin-bottom: 3px;">Transfer Bank</h4>
                                <p class="text-muted-sm" style="font-size: 0.88rem;">Transfer langsung ke rekening resmi <?= htmlspecialchars(BANK_NAME) ?> kami.</p>
                            </div>
                            <svg class="svg-icon" style="color: var(--primary);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                        </a>
                    </div>
                </div>

                <div>
                    <div class="detail-info sticky-card">
                        <span class="section-eyebrow">Ringkasan Pesanan</span>

                        <img src="uploads/paket/<?= htmlspecialchars($pesanan['foto']) ?>"
                             alt="<?= htmlspecialchars($pesanan['nama_paket']) ?>"
                             style="width: 100%; aspect-ratio: 16 / 10; object-fit: cover; border-radius: var(--radius-md); margin: 12px 0 16px;"
                             onerror="this.onerror=null;this.src='assets/img/placeholder.jpg'">

                        <h4 style="font-size: 1.1rem; color: var(--primary-dark);"><?= htmlspecialchars($pesanan['nama_paket']) ?></h4>
                        <p class="text-muted-sm" style="font-size: 0.86rem;"><?= htmlspecialchars($pesanan['durasi']) ?></p>

                        <div class="summary-box">
                            <div class="summary-row">
                                <span>Nama Pemesan</span>
                                <strong><?= htmlspecialchars($pesanan['nama_pemesan']) ?></strong>
                            </div>
                            <div class="summary-row">
                                <span>Tanggal Berangkat</span>
                                <strong><?= date('d/m/Y', strtotime($pesanan['tanggal_berangkat'])) ?></strong>
                            </div>
                            <div class="summary-row">
                                <span>Jumlah Peserta</span>
                                <strong><?= $pesanan['jumlah_peserta'] ?> orang</strong>
                            </div>
                            <div class="summary-total">
                                <span>Total Pembayaran</span>
                                <span><?= rupiah($pesanan['total_harga']) ?></span>
                            </div>
                        </div>

                        <div class="info-callout info-callout-warning">
                            <strong>Selesaikan pembayaran dalam 24 jam</strong> agar slot jadwal Anda tetap terjamin.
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

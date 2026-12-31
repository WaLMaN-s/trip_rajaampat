<?php
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/function.php';

require_login();

$pesanan_id = $_GET['id'] ?? 0;

// Get order
$stmt = $pdo->prepare("SELECT p.*, pw.nama_paket FROM pesanan p JOIN paket_wisata pw ON p.paket_id = pw.id WHERE p.id = ? AND p.user_id = ?");
$stmt->execute([$pesanan_id, get_user_id()]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['bukti']) && $_FILES['bukti']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        $filename = $_FILES['bukti']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        $is_pdf = $ext === 'pdf';
        if (!in_array($ext, $allowed)) {
            $error = 'Format file tidak diizinkan! Gunakan JPG, PNG, atau PDF.';
        } elseif ($_FILES['bukti']['size'] > 5 * 1024 * 1024) {
            $error = 'Ukuran file maksimal 5MB!';
        } elseif ($is_pdf && !is_genuine_pdf($_FILES['bukti']['tmp_name'])) {
            $error = 'File yang diupload bukan PDF yang valid.';
        } elseif (!$is_pdf && !is_genuine_image($_FILES['bukti']['tmp_name'])) {
            $error = 'File yang diupload bukan gambar yang valid.';
        } else {
            $newname = 'payment_' . $pesanan_id . '_' . time() . '.' . $ext;
            $upload_path = UPLOAD_DIR . 'pembayaran/' . $newname;

            if (!is_dir(UPLOAD_DIR . 'pembayaran/')) {
                mkdir(UPLOAD_DIR . 'pembayaran/', 0777, true);
            }

            if (move_uploaded_file($_FILES['bukti']['tmp_name'], $upload_path)) {
                $stmt = $pdo->prepare("INSERT INTO pembayaran (pesanan_id, metode_pembayaran, jumlah, bukti_pembayaran, status) VALUES (?, 'qris', ?, ?, 'pending')");

                if ($stmt->execute([$pesanan_id, $pesanan['total_harga'], $newname])) {
                    alert('Bukti pembayaran berhasil diupload! Mohon tunggu konfirmasi admin.', 'success');
                    redirect('payment-status.php');
                } else {
                    $error = 'Gagal menyimpan data pembayaran.';
                }
            } else {
                $error = 'Gagal mengupload file.' . last_move_upload_error_detail();
            }
        }
    } elseif (isset($_FILES['bukti'])) {
        $error = upload_error_message($_FILES['bukti']['error']);
    } else {
        $error = 'Silakan pilih file bukti pembayaran!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran QRIS — <?= SITE_NAME ?></title>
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
            <a href="payment.php?id=<?= $pesanan_id ?>" class="back-link">
                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                Pilih Metode Lain
            </a>

            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Pembayaran Digital</span>
                    <h1 class="section-title">Pembayaran QRIS</h1>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="detail-container">
                <div class="detail-info">
                    <h3 style="font-size: 1.15rem; color: var(--primary-dark); margin-bottom: 16px; text-align: center;">Scan Kode QRIS</h3>

                    <div class="qr-frame">
                        <img src="assets/img/qris.jpg"
                             alt="Kode QRIS"
                             onerror="this.onerror=null;this.src='assets/img/placeholder.jpg'">
                    </div>

                    <div class="info-callout info-callout-seafoam">
                        <strong>Cara Pembayaran</strong>
                        <ol>
                            <li>Buka aplikasi e-wallet (GoPay, OVO, Dana, ShopeePay) atau mobile banking.</li>
                            <li>Pilih menu <strong>Scan QR</strong> atau <strong>Bayar</strong>.</li>
                            <li>Scan kode QRIS di atas.</li>
                            <li>Masukkan nominal tepat: <strong><?= rupiah($pesanan['total_harga']) ?></strong>.</li>
                            <li>Konfirmasi pembayaran lalu simpan tangkapan layar bukti.</li>
                            <li>Unggah bukti pada formulir di samping.</li>
                        </ol>
                    </div>
                </div>

                <div>
                    <div class="detail-info sticky-card">
                        <h3 style="font-size: 1.15rem; color: var(--primary-dark); margin-bottom: 16px;">Upload Bukti Pembayaran</h3>

                        <div class="info-callout info-callout-warning" style="margin-bottom: 20px;">
                            <strong>Catatan Unggah Bukti</strong>
                            <ul>
                                <li>Pastikan nominal dan waktu transaksi terlihat jelas.</li>
                                <li>Format file: JPG, PNG, atau PDF (maksimal 5MB).</li>
                            </ul>
                        </div>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="form-group">
                                <label class="form-label">Pilih File Bukti Pembayaran</label>
                                <input type="file" name="bukti" class="form-control" accept="image/*,.pdf" required>
                            </div>

                            <button type="submit" class="btn btn-accent btn-block btn-lg">
                                Upload Bukti Pembayaran
                            </button>
                        </form>

                        <div class="summary-box">
                            <div class="summary-row">
                                <span>Paket</span>
                                <strong><?= htmlspecialchars($pesanan['nama_paket']) ?></strong>
                            </div>
                            <div class="summary-row">
                                <span>Pemesan</span>
                                <strong><?= htmlspecialchars($pesanan['nama_pemesan']) ?></strong>
                            </div>
                            <div class="summary-row">
                                <span>Peserta</span>
                                <strong><?= $pesanan['jumlah_peserta'] ?> orang</strong>
                            </div>
                            <div class="summary-total">
                                <span>Total</span>
                                <span><?= rupiah($pesanan['total_harga']) ?></span>
                            </div>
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

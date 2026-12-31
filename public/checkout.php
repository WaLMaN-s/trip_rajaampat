<?php
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/function.php';

require_login();

$paket_id = $_GET['id'] ?? 0;

// Get package
$stmt = $pdo->prepare("SELECT * FROM paket_wisata WHERE id = ? AND tersedia = 1");
$stmt->execute([$paket_id]);
$package = $stmt->fetch();

if (!$package) {
    redirect('index.php');
}

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([get_user_id()]);
$user = $stmt->fetch();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = $_POST['tanggal_berangkat'] ?? '';
    $jumlah = (int)($_POST['jumlah_peserta'] ?? 1);
    $nama = $_POST['nama_pemesan'] ?? '';
    $email = $_POST['email_pemesan'] ?? '';
    $no_hp = $_POST['no_hp_pemesan'] ?? '';
    $catatan = $_POST['catatan'] ?? '';

    if (empty($tanggal) || $jumlah < 1 || empty($nama) || empty($email) || empty($no_hp)) {
        $error = 'Semua field wajib diisi!';
    } elseif ($jumlah > 20) {
        $error = 'Jumlah peserta maksimal 20 orang.';
    } elseif (!is_valid_date($tanggal) || $tanggal < date('Y-m-d', strtotime('+3 days'))) {
        $error = 'Tanggal keberangkatan minimal 3 hari dari sekarang.';
    } else {
        $total = $package['harga'] * $jumlah;

        $stmt = $pdo->prepare("
            INSERT INTO pesanan (user_id, paket_id, tanggal_berangkat, jumlah_peserta, total_harga,
                                nama_pemesan, email_pemesan, no_hp_pemesan, catatan, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");

        if ($stmt->execute([get_user_id(), $paket_id, $tanggal, $jumlah, $total, $nama, $email, $no_hp, $catatan])) {
            $pesanan_id = $pdo->lastInsertId();
            redirect("payment.php?id=$pesanan_id");
        } else {
            $error = 'Terjadi kesalahan. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout — <?= SITE_NAME ?></title>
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
            <a href="paket.php?id=<?= $package['id'] ?>" class="back-link">
                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                Kembali ke Detail Paket
            </a>

            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Langkah 1 dari 2</span>
                    <h1 class="section-title">Checkout Pemesanan</h1>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="detail-container">
                <div class="detail-info">
                    <h3 style="font-size: 1.15rem; color: var(--primary-dark); margin-bottom: 20px;">Data Perjalanan &amp; Pemesan</h3>

                    <form method="POST">
                        <div class="form-grid-2">
                            <div class="form-group">
                                <label class="form-label">Tanggal Keberangkatan</label>
                                <input type="date" name="tanggal_berangkat" class="form-control"
                                       min="<?= date('Y-m-d', strtotime('+3 days')) ?>" required>
                                <span class="form-hint">Minimal 3 hari dari sekarang</span>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Jumlah Peserta</label>
                                <input type="number" name="jumlah_peserta" class="form-control"
                                       min="1" max="20" value="1" required id="jumlah"
                                       oninput="hitungTotal()" onchange="hitungTotal()">
                                <span class="form-hint">Maksimal 20 orang per pemesanan</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Nama Lengkap Pemesan</label>
                            <input type="text" name="nama_pemesan" class="form-control"
                                   value="<?= htmlspecialchars($user['nama']) ?>" required>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label class="form-label">Email</label>
                                <input type="email" name="email_pemesan" class="form-control"
                                       value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">No. HP (WhatsApp)</label>
                                <input type="tel" name="no_hp_pemesan" class="form-control"
                                       value="<?= htmlspecialchars($user['no_hp'] ?? '') ?>"
                                       placeholder="08xxxxxxxxxx" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Catatan Tambahan (Opsional)</label>
                            <textarea name="catatan" class="form-control"
                                      placeholder="Permintaan khusus, alergi makanan, atau kebutuhan rombongan"></textarea>
                        </div>

                        <button type="submit" class="btn btn-accent btn-block btn-lg">
                            Lanjut ke Pembayaran
                        </button>
                    </form>
                </div>

                <div>
                    <div class="detail-info sticky-card">
                        <span class="section-eyebrow">Ringkasan Paket</span>
                        <h3 style="font-size: 1.2rem; color: var(--primary-dark); margin-bottom: 4px;"><?= htmlspecialchars($package['nama_paket']) ?></h3>
                        <p class="text-muted-sm" style="font-size: 0.88rem;"><?= htmlspecialchars($package['durasi']) ?></p>

                        <div class="summary-box">
                            <div class="summary-row">
                                <span>Harga per orang</span>
                                <strong id="harga"><?= rupiah($package['harga']) ?></strong>
                            </div>
                            <div class="summary-row">
                                <span>Jumlah peserta</span>
                                <strong id="peserta">1</strong>
                            </div>
                            <div class="summary-total">
                                <span>Total Tagihan</span>
                                <span id="total"><?= rupiah($package['harga']) ?></span>
                            </div>
                        </div>

                        <div class="info-callout info-callout-seafoam">
                            <strong>Informasi pemesanan</strong>
                            <ul>
                                <li>Harga sudah termasuk seluruh fasilitas yang tertera.</li>
                                <li>Pembayaran tersedia melalui QRIS atau Transfer Bank.</li>
                                <li>Konfirmasi admin maksimal 1×24 jam setelah bukti diunggah.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
    const hargaPerOrang = <?= (int) $package['harga'] ?>;

    function hitungTotal() {
        const jumlah = Math.max(1, parseInt(document.getElementById('jumlah').value) || 1);
        const total = hargaPerOrang * jumlah;
        document.getElementById('peserta').textContent = jumlah;
        document.getElementById('total').textContent = 'Rp ' + total.toLocaleString('id-ID');
    }
    </script>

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

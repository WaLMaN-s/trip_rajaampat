<?php
require_once '../includes/config.php';
require_once '../includes/session.php';

require_login();

$pesanan_id = $_GET['id'] ?? 0;

// Get order details
$stmt = $pdo->prepare("
    SELECT p.*, pw.nama_paket, pm.status as payment_status
    FROM pesanan p
    LEFT JOIN paket_wisata pw ON p.paket_id = pw.id
    LEFT JOIN pembayaran pm ON pm.pesanan_id = p.id
    WHERE p.id = ? AND p.user_id = ?
");
$stmt->execute([$pesanan_id, get_user_id()]);
$order = $stmt->fetch();

if (!$order) {
    alert('Pesanan tidak ditemukan!', 'danger');
    redirect('payment-status.php');
}

// Check if can cancel
$can_cancel = in_array($order['status'], ['pending', 'cancelled']) && 
              (!$order['payment_status'] || $order['payment_status'] === 'pending' || $order['payment_status'] === 'invalid');

if (!$can_cancel && $order['status'] === 'paid') {
    alert('Pesanan yang sudah dibayar tidak dapat dibatalkan. Hubungi admin untuk bantuan.', 'danger');
    redirect('payment-status.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $alasan = $_POST['alasan'] ?? '';
    
    if (empty($alasan)) {
        $error = 'Alasan pembatalan harus diisi!';
    } else {
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Get full order details for logging
            $stmt = $pdo->prepare("
                SELECT p.*, pw.nama_paket, u.nama as user_nama, u.email as user_email
                FROM pesanan p
                LEFT JOIN paket_wisata pw ON p.paket_id = pw.id
                LEFT JOIN users u ON p.user_id = u.id
                WHERE p.id = ?
            ");
            $stmt->execute([$pesanan_id]);
            $order_detail = $stmt->fetch();
            
            // Save to cancelled orders log
            $stmt = $pdo->prepare("
                INSERT INTO cancelled_orders_log 
                (pesanan_id, user_id, user_nama, user_email, paket_id, nama_paket, 
                 tanggal_berangkat, jumlah_peserta, total_harga, alasan_pembatalan)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $order_detail['id'],
                $order_detail['user_id'],
                $order_detail['user_nama'],
                $order_detail['user_email'],
                $order_detail['paket_id'],
                $order_detail['nama_paket'],
                $order_detail['tanggal_berangkat'],
                $order_detail['jumlah_peserta'],
                $order_detail['total_harga'],
                $alasan
            ]);
            
            // Delete payment record first (if exists)
            $stmt = $pdo->prepare("DELETE FROM pembayaran WHERE pesanan_id = ?");
            $stmt->execute([$pesanan_id]);
            
            // Delete order
            $stmt = $pdo->prepare("DELETE FROM pesanan WHERE id = ?");
            $stmt->execute([$pesanan_id]);
            
            // Commit transaction
            $pdo->commit();
            
            alert('Pesanan berhasil dibatalkan dan dihapus!', 'success');
            redirect('payment-status.php');
        } catch (Exception $e) {
            // Rollback on error
            $pdo->rollBack();
            $error = 'Gagal membatalkan pesanan! ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Batalkan Pesanan — <?= SITE_NAME ?></title>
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
                <li><a href="index.php#paket">Paket Wisata</a></li>
                <li><a href="payment-status.php" class="nav-outline">Pesanan Saya</a></li>
                <li><a href="logout.php" class="nav-cta">Keluar</a></li>
            </ul>
        </div>
    </nav>

    <section class="section section-sm">
        <div class="container">
            <a href="payment-status.php" class="back-link">
                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                Kembali ke Pesanan
            </a>

            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Pembatalan</span>
                    <h1 class="section-title">Batalkan &amp; Hapus Pesanan</h1>
                </div>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <?php if (!$can_cancel): ?>
                <div class="info-callout info-callout-danger" style="margin-bottom: 20px;">
                    Pesanan ini tidak dapat dibatalkan karena sudah diverifikasi atau sedang dalam proses.
                    Silakan hubungi admin untuk bantuan lebih lanjut.
                </div>
                <a href="payment-status.php" class="btn btn-primary">Kembali ke Pesanan</a>
            <?php else: ?>
                <div class="detail-container">
                    <div class="detail-info">
                        <h3 style="color: var(--danger); margin-bottom: 16px;">Konfirmasi Pembatalan</h3>

                        <div class="info-callout info-callout-danger" style="margin-bottom: 22px;">
                            <strong>Perhatian sebelum membatalkan:</strong>
                            <ul>
                                <li><strong>Pesanan akan dihapus permanen</strong> dari sistem</li>
                                <li>Data tidak dapat dikembalikan setelah dihapus</li>
                                <li>Jika sudah transfer, segera hubungi admin untuk proses refund</li>
                                <li>Pastikan alasan pembatalan jelas untuk keperluan verifikasi</li>
                            </ul>
                        </div>

                        <form method="POST">
                            <div class="form-group">
                                <label class="form-label">Alasan Pembatalan *</label>
                                <textarea name="alasan" class="form-control" required
                                          placeholder="Contoh: Berubah rencana, salah pilih tanggal, ada keperluan mendadak, dll"
                                          style="min-height: 120px;"></textarea>
                                <span class="form-hint">Jelaskan alasan Anda membatalkan pesanan ini.</span>
                            </div>

                            <div class="info-callout info-callout-warning" style="margin-bottom: 20px;">
                                <label class="checkbox-row" style="color: #78350F; align-items: flex-start;">
                                    <input type="checkbox" required style="margin-top: 2px; flex-shrink: 0;">
                                    <span><strong>Saya yakin ingin membatalkan dan menghapus pesanan ini secara permanen</strong></span>
                                </label>
                            </div>

                            <div class="form-grid-2">
                                <a href="payment-status.php" class="btn btn-outline">Kembali</a>
                                <button type="submit" class="btn btn-danger"
                                        onclick="return confirm('PERINGATAN!\n\nPesanan ini akan DIHAPUS PERMANEN dari sistem!\nData tidak dapat dikembalikan.\n\nYakin ingin melanjutkan?')">
                                    Batalkan &amp; Hapus
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="detail-info sticky-card">
                        <h3 style="color: var(--primary-dark); margin-bottom: 16px;">Detail Pesanan</h3>

                        <div class="order-id-box" style="background: var(--danger);">
                            <small>Pesanan ID</small>
                            <strong>#<?= $order['id'] ?></strong>
                        </div>

                        <h4 style="color: var(--primary-dark); margin-bottom: 12px;"><?= htmlspecialchars($order['nama_paket']) ?></h4>

                        <div class="summary-box" style="margin-top: 0;">
                            <div class="summary-row">
                                <span>Nama Pemesan</span>
                                <strong><?= htmlspecialchars($order['nama_pemesan']) ?></strong>
                            </div>
                            <div class="summary-row">
                                <span>Tanggal Berangkat</span>
                                <strong><?= date('d/m/Y', strtotime($order['tanggal_berangkat'])) ?></strong>
                            </div>
                            <div class="summary-row">
                                <span>Jumlah Peserta</span>
                                <strong><?= $order['jumlah_peserta'] ?> orang</strong>
                            </div>
                            <div class="summary-total">
                                <span>Total</span>
                                <span><?= rupiah($order['total_harga']) ?></span>
                            </div>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                            <span style="font-size: 0.85rem; color: var(--text-muted); font-weight: 600;">Status Saat Ini</span>
                            <?php if (!$order['payment_status']): ?>
                                <span class="badge badge-pending">Belum Bayar</span>
                            <?php elseif ($order['payment_status'] === 'pending'): ?>
                                <span class="badge badge-pending">Menunggu Verifikasi</span>
                            <?php elseif ($order['payment_status'] === 'invalid'): ?>
                                <span class="badge badge-invalid">Pembayaran Ditolak</span>
                            <?php endif; ?>
                        </div>

                        <div class="info-callout info-callout-seafoam">
                            <strong>Butuh Bantuan?</strong><br>
                            Hubungi kami via WhatsApp: <a href="https://wa.me/6281234567890" target="_blank" style="color: var(--primary); font-weight: 700;">+62 812-3456-7890</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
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
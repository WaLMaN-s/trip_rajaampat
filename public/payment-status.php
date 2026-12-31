<?php
require_once '../includes/config.php';
require_once '../includes/session.php';

require_login();

// Get user orders
$stmt = $pdo->prepare("
    SELECT p.*, pw.nama_paket, pw.durasi, pm.status as payment_status, pm.keterangan, pm.tanggal_upload
    FROM pesanan p
    LEFT JOIN paket_wisata pw ON p.paket_id = pw.id
    LEFT JOIN pembayaran pm ON pm.pesanan_id = p.id
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([get_user_id()]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya — <?= SITE_NAME ?></title>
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
                <li><a href="payment-status.php" class="active">Pesanan Saya</a></li>
                <li><a href="logout.php" class="nav-cta">Keluar</a></li>
            </ul>
        </div>
    </nav>

    <section class="section section-sm">
        <div class="container">
            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Riwayat Reservasi</span>
                    <h1 class="section-title">Pesanan Saya</h1>
                </div>
                <a href="index.php#paket" class="btn btn-outline btn-sm">Jelajahi Paket Lain</a>
            </div>

            <?php show_alert(); ?>

            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                    </div>
                    <h3>Belum ada pesanan</h3>
                    <p>Mulai jelajahi paket wisata kami dan buat reservasi pertama Anda.</p>
                    <a href="index.php#paket" class="btn btn-primary">Lihat Paket Wisata</a>
                </div>
            <?php else: ?>
                <div style="display: grid; gap: 20px;">
                    <?php foreach ($orders as $order): ?>
                    <div class="detail-info">
                        <div class="order-card">
                            <div>
                                <div class="order-id-box">
                                    <small>ID Pesanan</small>
                                    <strong>#<?= $order['id'] ?></strong>
                                </div>

                                <div style="display: flex; flex-direction: column; gap: 8px;">
                                    <?php if (!$order['payment_status']): ?>
                                        <span class="badge badge-pending badge-block">Belum Bayar</span>
                                        <a href="payment.php?id=<?= $order['id'] ?>" class="btn btn-accent btn-block">Bayar Sekarang</a>
                                        <a href="cancel-order.php?id=<?= $order['id'] ?>"
                                           class="btn btn-danger-outline btn-sm btn-block"
                                           onclick="return confirm('Yakin ingin membatalkan pesanan ini?')">
                                            Batalkan Pesanan
                                        </a>
                                    <?php elseif ($order['payment_status'] === 'pending'): ?>
                                        <span class="badge badge-pending badge-block">Menunggu Verifikasi</span>
                                        <p class="text-muted-sm" style="text-align: center;">Bukti sedang diperiksa admin.</p>
                                        <a href="cancel-order.php?id=<?= $order['id'] ?>"
                                           class="btn btn-danger-outline btn-sm btn-block"
                                           onclick="return confirm('Yakin ingin membatalkan pesanan ini?')">
                                            Batalkan Pesanan
                                        </a>
                                    <?php elseif ($order['payment_status'] === 'valid'): ?>
                                        <span class="badge badge-valid badge-block">Pembayaran Valid</span>
                                        <div class="info-callout info-callout-success" style="font-size: 0.82rem; text-align: center;">
                                            <strong>Pesanan Dikonfirmasi</strong><br>
                                            Tim kami akan menghubungi Anda untuk rincian keberangkatan.
                                        </div>
                                    <?php else: ?>
                                        <span class="badge badge-invalid badge-block">Pembayaran Ditolak</span>
                                        <?php if ($order['keterangan']): ?>
                                            <div class="info-callout info-callout-danger" style="font-size: 0.82rem;">
                                                <strong>Alasan:</strong> <?= htmlspecialchars($order['keterangan']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <a href="payment.php?id=<?= $order['id'] ?>" class="btn btn-accent btn-block">Upload Ulang</a>
                                        <a href="cancel-order.php?id=<?= $order['id'] ?>"
                                           class="btn btn-danger-outline btn-sm btn-block"
                                           onclick="return confirm('Yakin ingin membatalkan pesanan ini?')">
                                            Batalkan Pesanan
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div>
                                <h3 style="color: var(--primary-dark); font-size: 1.25rem; margin-bottom: 4px;"><?= htmlspecialchars($order['nama_paket']) ?></h3>
                                <p class="text-muted-sm" style="font-size: 0.88rem;"><?= htmlspecialchars($order['durasi']) ?></p>

                                <div class="order-meta-grid">
                                    <div class="order-meta-item">
                                        <label>Nama Pemesan</label>
                                        <p><?= htmlspecialchars($order['nama_pemesan']) ?></p>
                                    </div>
                                    <div class="order-meta-item">
                                        <label>No. HP</label>
                                        <p><?= htmlspecialchars($order['no_hp_pemesan']) ?></p>
                                    </div>
                                    <div class="order-meta-item">
                                        <label>Tanggal Berangkat</label>
                                        <p><?= date('d/m/Y', strtotime($order['tanggal_berangkat'])) ?></p>
                                    </div>
                                    <div class="order-meta-item">
                                        <label>Jumlah Peserta</label>
                                        <p><?= $order['jumlah_peserta'] ?> orang</p>
                                    </div>
                                </div>

                                <?php if ($order['catatan']): ?>
                                    <div class="info-callout info-callout-seafoam" style="margin-bottom: 16px;">
                                        <strong>Catatan:</strong> <?= nl2br(htmlspecialchars($order['catatan'])) ?>
                                    </div>
                                <?php endif; ?>

                                <div class="summary-box" style="margin: 0 0 12px;">
                                    <div class="summary-total" style="margin-top: 0; padding-top: 0; border-top: none;">
                                        <span>Total Pembayaran</span>
                                        <span><?= rupiah($order['total_harga']) ?></span>
                                    </div>
                                </div>

                                <div class="text-muted-sm">
                                    Dipesan pada: <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?>
                                    <?php if ($order['tanggal_upload']): ?>
                                        · Bukti diupload: <?= date('d/m/Y H:i', strtotime($order['tanggal_upload'])) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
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

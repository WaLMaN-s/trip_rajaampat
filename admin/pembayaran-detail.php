<?php
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/function.php';

require_admin();

$pesanan_id = $_GET['id'] ?? 0;

// Get payment details
$stmt = $pdo->prepare("
    SELECT pm.*, p.*, pw.nama_paket, pw.durasi, u.nama as user_nama, u.email as user_email
    FROM pembayaran pm
    JOIN pesanan p ON pm.pesanan_id = p.id
    JOIN paket_wisata pw ON p.paket_id = pw.id
    JOIN users u ON p.user_id = u.id
    WHERE p.id = ?
");
$stmt->execute([$pesanan_id]);
$payment = $stmt->fetch();

if (!$payment) {
    alert('Data tidak ditemukan!', 'danger');
    redirect('pembayaran-list.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pembayaran — Admin <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../public/assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="admin-main">
    <section class="section">
        <div class="container">
            <a href="pembayaran-list.php" class="back-link">
                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                Kembali ke Daftar Pembayaran
            </a>

            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Verifikasi</span>
                    <h1 class="section-title">Detail Pembayaran #<?= $payment['pesanan_id'] ?></h1>
                </div>
                <div>
                    <?php if ($payment['status'] === 'pending'): ?>
                        <span class="badge badge-pending">Menunggu Verifikasi</span>
                    <?php elseif ($payment['status'] === 'valid'): ?>
                        <span class="badge badge-valid">Terverifikasi</span>
                    <?php else: ?>
                        <span class="badge badge-invalid">Ditolak</span>
                    <?php endif; ?>
                </div>
            </div>

            <?php show_alert(); ?>

            <div class="detail-container">
                <div class="admin-panel-card" style="margin-bottom: 0;">
                    <div class="admin-panel-head">
                        <h3>Bukti Pembayaran</h3>
                        <?php if ($payment['bukti_pembayaran']): ?>
                            <a href="../public/uploads/pembayaran/<?= htmlspecialchars($payment['bukti_pembayaran']) ?>" download class="btn btn-outline btn-sm">
                                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                Unduh Bukti
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if ($payment['bukti_pembayaran']): ?>
                        <?php
                        $file_ext = pathinfo($payment['bukti_pembayaran'], PATHINFO_EXTENSION);
                        $file_path = '../public/uploads/pembayaran/' . $payment['bukti_pembayaran'];
                        ?>

                        <?php if (in_array(strtolower($file_ext), ['jpg', 'jpeg', 'png'])): ?>
                            <div style="text-align: center; background: var(--bg); padding: 16px; border-radius: var(--radius-md); border: 1px solid var(--border-light);">
                                <img src="<?= $file_path ?>" alt="Bukti Pembayaran"
                                     style="width: 100%; max-width: 640px; border-radius: var(--radius-sm); display: block; margin: 0 auto;">
                            </div>
                        <?php else: ?>
                            <div class="empty-state" style="padding: 40px 24px;">
                                <div class="empty-state-icon">
                                    <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                </div>
                                <h3>Dokumen PDF</h3>
                                <p>Buka dokumen bukti pembayaran pada tab baru untuk memeriksa detail.</p>
                                <a href="<?= $file_path ?>" target="_blank" class="btn btn-primary btn-sm">Buka PDF</a>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 40px 24px;">
                            <div class="empty-state-icon">
                                <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            </div>
                            <h3>Belum ada bukti</h3>
                            <p>Bukti pembayaran belum diunggah oleh pelanggan.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="admin-panel-card" style="margin-bottom: 0;">
                    <div class="admin-panel-head">
                        <h3>Informasi Pesanan</h3>
                    </div>

                    <div class="order-meta-grid" style="margin-top: 0;">
                        <div class="order-meta-item">
                            <label>ID Pesanan</label>
                            <p>#<?= $payment['pesanan_id'] ?></p>
                        </div>
                        <div class="order-meta-item">
                            <label>Jumlah Peserta</label>
                            <p><?= $payment['jumlah_peserta'] ?> orang</p>
                        </div>
                        <div class="order-meta-item" style="grid-column: 1 / -1;">
                            <label>Paket Wisata</label>
                            <p><?= htmlspecialchars($payment['nama_paket']) ?></p>
                            <span class="text-muted-sm"><?= htmlspecialchars($payment['durasi']) ?></span>
                        </div>
                        <div class="order-meta-item">
                            <label>Pemesan</label>
                            <p><?= htmlspecialchars($payment['nama_pemesan']) ?></p>
                            <span class="text-muted-sm" style="display: block;"><?= htmlspecialchars($payment['email_pemesan']) ?></span>
                            <span class="text-muted-sm" style="display: block;"><?= htmlspecialchars($payment['no_hp_pemesan']) ?></span>
                        </div>
                        <div class="order-meta-item">
                            <label>Akun Pengguna</label>
                            <p><?= htmlspecialchars($payment['user_nama']) ?></p>
                            <span class="text-muted-sm" style="display: block;"><?= htmlspecialchars($payment['user_email']) ?></span>
                        </div>
                        <div class="order-meta-item" style="grid-column: 1 / -1;">
                            <label>Tanggal Keberangkatan</label>
                            <p><?= date('d F Y', strtotime($payment['tanggal_berangkat'])) ?></p>
                        </div>
                        <?php if ($payment['catatan']): ?>
                        <div class="order-meta-item" style="grid-column: 1 / -1;">
                            <label>Catatan</label>
                            <p style="font-weight: 400; color: var(--text-muted);"><?= nl2br(htmlspecialchars($payment['catatan'])) ?></p>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="summary-box">
                        <div class="summary-row">
                            <span>Metode Pembayaran</span>
                            <strong><?= strtoupper($payment['metode_pembayaran']) ?></strong>
                        </div>
                        <div class="summary-row">
                            <span>Tanggal Upload</span>
                            <strong><?= date('d/m/Y H:i', strtotime($payment['tanggal_upload'])) ?></strong>
                        </div>
                        <div class="summary-total">
                            <span>Total</span>
                            <span><?= rupiah($payment['total_harga']) ?></span>
                        </div>
                    </div>

                    <?php if ($payment['status'] === 'pending'): ?>
                        <div class="info-callout info-callout-warning" style="margin-bottom: 20px;">
                            <strong>Status: Menunggu Verifikasi</strong>
                            <p style="margin-top: 4px;">Periksa kecocokan nominal dan bukti transfer sebelum memverifikasi pesanan ini.</p>
                        </div>

                        <div style="display: grid; gap: 10px;">
                            <form action="pembayaran-valid.php" method="POST" style="margin: 0;">
                                <input type="hidden" name="pesanan_id" value="<?= $payment['pesanan_id'] ?>">
                                <button type="submit" class="btn btn-primary btn-block"
                                        onclick="return confirm('Verifikasi pembayaran ini sebagai VALID?')">
                                    <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                    Verifikasi Valid
                                </button>
                            </form>

                            <button type="button" onclick="toggleRejectForm()" class="btn btn-danger-outline btn-block">
                                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                Tolak Pembayaran
                            </button>

                            <div id="rejectForm" class="info-callout info-callout-danger" style="display: none; margin-top: 6px;">
                                <form action="pembayaran-invalid.php" method="POST">
                                    <input type="hidden" name="pesanan_id" value="<?= $payment['pesanan_id'] ?>">
                                    <div class="form-group" style="margin-bottom: 12px;">
                                        <label class="form-label" style="color: #7F1D1D;">Alasan Penolakan</label>
                                        <textarea name="keterangan" class="form-control" required
                                                  placeholder="Contoh: Nominal tidak sesuai, bukti tidak jelas, dll"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-danger btn-block">Kirim Penolakan</button>
                                </form>
                            </div>
                        </div>
                    <?php elseif ($payment['status'] === 'valid'): ?>
                        <div class="info-callout info-callout-success">
                            <strong>Status: Terverifikasi</strong>
                            <p style="margin-top: 4px;">Diverifikasi pada <?= date('d/m/Y H:i', strtotime($payment['tanggal_verifikasi'])) ?></p>
                        </div>
                    <?php else: ?>
                        <div class="info-callout info-callout-danger">
                            <strong>Status: Ditolak</strong>
                            <?php if ($payment['keterangan']): ?>
                                <p style="margin-top: 4px;">Alasan: <?= htmlspecialchars($payment['keterangan']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <script>
    function toggleRejectForm() {
        const el = document.getElementById('rejectForm');
        el.style.display = el.style.display === 'none' ? 'block' : 'none';
    }
    </script>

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
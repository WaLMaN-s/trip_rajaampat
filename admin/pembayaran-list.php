<?php
require_once '../includes/config.php';
require_once '../includes/session.php';

require_admin();

// Get all payments
$stmt = $pdo->query("
    SELECT pm.*, p.nama_pemesan, p.total_harga, pw.nama_paket, u.nama as user_nama
    FROM pembayaran pm
    JOIN pesanan p ON pm.pesanan_id = p.id
    JOIN paket_wisata pw ON p.paket_id = pw.id
    JOIN users u ON p.user_id = u.id
    ORDER BY pm.tanggal_upload DESC
");
$payments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pembayaran — Admin <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../public/assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="admin-main">
    <section class="section">
        <div class="container">
            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Transaksi</span>
                    <h1 class="section-title">Daftar Pembayaran</h1>
                </div>
                <span class="badge badge-neutral" style="padding: 8px 14px; font-size: 0.85rem;">Total: <?= count($payments) ?> Transaksi</span>
            </div>

            <?php show_alert(); ?>

            <div class="admin-panel-card">
                <?php if (empty($payments)): ?>
                    <p class="text-muted-sm" style="text-align: center; padding: 36px;">Belum ada pembayaran tercatat.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Pemesan</th>
                                    <th>Paket</th>
                                    <th>Metode</th>
                                    <th>Jumlah</th>
                                    <th>Tanggal Upload</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $pm): ?>
                                <tr>
                                    <td><strong>#<?= $pm['id'] ?></strong></td>
                                    <td>
                                        <strong><?= htmlspecialchars($pm['nama_pemesan']) ?></strong><br>
                                        <span class="text-muted-sm"><?= htmlspecialchars($pm['user_nama']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($pm['nama_paket']) ?></td>
                                    <td>
                                        <span class="badge badge-neutral"><?= strtoupper(htmlspecialchars($pm['metode_pembayaran'])) ?></span>
                                    </td>
                                    <td class="money-val"><?= rupiah($pm['jumlah']) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($pm['tanggal_upload'])) ?></td>
                                    <td>
                                        <?php if ($pm['status'] === 'pending'): ?>
                                            <span class="badge badge-pending">Pending</span>
                                        <?php elseif ($pm['status'] === 'valid'): ?>
                                            <span class="badge badge-valid">Valid</span>
                                        <?php else: ?>
                                            <span class="badge badge-invalid">Ditolak</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="pembayaran-detail.php?id=<?= $pm['pesanan_id'] ?>" class="btn btn-primary btn-sm">Detail</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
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

<?php
require_once '../includes/config.php';
require_once '../includes/session.php';

require_admin();

// Get cancelled orders log
$stmt = $pdo->query("
    SELECT * FROM cancelled_orders_log 
    ORDER BY cancelled_at DESC
");
$cancelled_orders = $stmt->fetchAll();

// Get statistics
$total_cancelled = count($cancelled_orders);
$total_lost_revenue = array_sum(array_column($cancelled_orders, 'total_harga'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Pesanan Dibatalkan — Admin <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../public/assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="admin-main">
    <section class="section">
        <div class="container">
            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Riwayat</span>
                    <h1 class="section-title">Log Pesanan Dibatalkan</h1>
                </div>
                <span class="badge badge-invalid" style="padding: 8px 14px; font-size: 0.84rem;">
                    <?= $total_cancelled ?> Pesanan Dibatalkan
                </span>
            </div>

            <?php show_alert(); ?>

            <?php if (empty($cancelled_orders)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon" style="background: var(--success-bg); color: var(--success);">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </div>
                    <h3>Tidak Ada Pembatalan</h3>
                    <p style="margin-bottom: 0;">Belum ada pesanan yang dibatalkan. Semua pesanan berjalan lancar.</p>
                </div>
            <?php else: ?>
                <div class="stat-grid">
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-danger">
                            <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                        </div>
                        <div>
                            <div class="stat-value"><?= $total_cancelled ?></div>
                            <div class="stat-label">Total Pesanan Dibatalkan</div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-coral">
                            <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        </div>
                        <div>
                            <div class="stat-value stat-value-money"><?= rupiah($total_lost_revenue) ?></div>
                            <div class="stat-label">Potensi Revenue Hilang</div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-ocean">
                            <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        </div>
                        <div>
                            <div class="stat-value">
                                <?= $total_cancelled > 0 ? number_format(($total_cancelled / ($total_cancelled + 10)) * 100, 1) : 0 ?>%
                            </div>
                            <div class="stat-label">Estimasi Cancel Rate</div>
                        </div>
                    </div>
                </div>

                <div class="admin-panel-card">
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID Pesanan</th>
                                    <th>User</th>
                                    <th>Paket</th>
                                    <th>Tanggal</th>
                                    <th>Peserta</th>
                                    <th>Total</th>
                                    <th>Alasan</th>
                                    <th>Dibatalkan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cancelled_orders as $order): ?>
                                <tr>
                                    <td><strong>#<?= $order['pesanan_id'] ?></strong></td>
                                    <td>
                                        <strong><?= htmlspecialchars($order['user_nama']) ?></strong><br>
                                        <span class="text-muted-sm"><?= htmlspecialchars($order['user_email']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($order['nama_paket']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($order['tanggal_berangkat'])) ?></td>
                                    <td><?= $order['jumlah_peserta'] ?> orang</td>
                                    <td class="money-val" style="color: var(--danger);"><?= rupiah($order['total_harga']) ?></td>
                                    <td>
                                        <div style="max-width: 220px;">
                                            <?= htmlspecialchars(substr($order['alasan_pembatalan'], 0, 50)) ?>
                                            <?php if (strlen($order['alasan_pembatalan']) > 50): ?>
                                                <a href="#" onclick="alert('<?= htmlspecialchars(addslashes($order['alasan_pembatalan'])) ?>'); return false;"
                                                   style="color: var(--primary); font-weight: 600;">...selengkapnya</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?= date('d/m/Y H:i', strtotime($order['cancelled_at'])) ?><br>
                                        <span class="text-muted-sm"><?= time_ago($order['cancelled_at']) ?></span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="info-callout info-callout-seafoam">
                    <strong>Tips Mengurangi Pembatalan</strong>
                    <ul>
                        <li>Pastikan deskripsi paket jelas dan detail</li>
                        <li>Berikan kebijakan pembatalan yang fleksibel</li>
                        <li>Follow up cepat setelah booking</li>
                        <li>Reminder otomatis sebelum tanggal keberangkatan</li>
                        <li>Customer service yang responsif</li>
                    </ul>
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
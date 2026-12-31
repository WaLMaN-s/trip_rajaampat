<?php
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/function.php';

require_admin();

// Get statistics
$stats = [];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM paket_wisata WHERE tersedia = 1");
$stats['paket'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM galeri WHERE tampilkan = 1");
$stats['galeri'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM pesanan");
$stats['pesanan'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM pembayaran WHERE status = 'pending'");
$stats['pending'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT SUM(jumlah) as total FROM pembayaran WHERE status = 'valid'");
$stats['revenue'] = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$stats['users'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM cancelled_orders_log");
$stats['cancelled'] = $stmt->fetch()['total'];

// Recent orders
$stmt = $pdo->query("
    SELECT p.*, pw.nama_paket, u.nama as user_nama, pm.status as payment_status
    FROM pesanan p
    LEFT JOIN paket_wisata pw ON p.paket_id = pw.id
    LEFT JOIN users u ON p.user_id = u.id
    LEFT JOIN pembayaran pm ON pm.pesanan_id = p.id
    ORDER BY p.created_at DESC
    LIMIT 10
");
$recent_orders = $stmt->fetchAll();

// Recent registered users
$stmt = $pdo->query("
    SELECT id, nama, email, no_hp, created_at
    FROM users
    WHERE role = 'user'
    ORDER BY created_at DESC
    LIMIT 10
");
$recent_users = $stmt->fetchAll();

// Tren pesanan 7 hari terakhir (untuk grafik)
$stmt = $pdo->query("
    SELECT DATE(created_at) as tanggal, COUNT(*) as total
    FROM pesanan
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
");
$pesanan_per_hari = [];
foreach ($stmt->fetchAll() as $row) {
    $pesanan_per_hari[$row['tanggal']] = (int) $row['total'];
}
$chart_labels = [];
$chart_data = [];
for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i day"));
    $chart_labels[] = date('d/m', strtotime($tgl));
    $chart_data[] = $pesanan_per_hari[$tgl] ?? 0;
}

// Ringkasan status pembayaran seluruh pesanan
$stmt = $pdo->query("
    SELECT
        SUM(CASE WHEN pm.status IS NULL THEN 1 ELSE 0 END) as belum_bayar,
        SUM(CASE WHEN pm.status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN pm.status = 'valid' THEN 1 ELSE 0 END) as valid,
        SUM(CASE WHEN pm.status = 'invalid' THEN 1 ELSE 0 END) as invalid
    FROM pesanan p
    LEFT JOIN pembayaran pm ON pm.pesanan_id = p.id
");
$status_breakdown = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Admin <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../public/assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="admin-main">
    <section class="section">
        <div class="container">
            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Ringkasan Operasional</span>
                    <h1 class="section-title">Dashboard Administrator</h1>
                </div>
                <a href="paket-add.php" class="btn btn-primary btn-sm">+ Tambah Paket</a>
            </div>

            <?php show_alert(); ?>

            <!-- Statistics Cards -->
            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-icon stat-icon-ocean">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                    </div>
                    <div>
                        <div class="stat-value"><?= $stats['paket'] ?></div>
                        <div class="stat-label">Paket Wisata Aktif</div>
                        <a href="paket-list.php" class="stat-link">Kelola Paket →</a>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-ocean">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    </div>
                    <div>
                        <div class="stat-value"><?= $stats['galeri'] ?></div>
                        <div class="stat-label">Foto Galeri Tampil</div>
                        <a href="galeri-list.php" class="stat-link">Kelola Galeri →</a>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-coral">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    </div>
                    <div>
                        <div class="stat-value"><?= $stats['pesanan'] ?></div>
                        <div class="stat-label">Total Pesanan</div>
                        <a href="pembayaran-list.php" class="stat-link">Lihat Pembayaran →</a>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-amber">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                    <div>
                        <div class="stat-value"><?= $stats['pending'] ?></div>
                        <div class="stat-label">Menunggu Verifikasi</div>
                        <?php if ($stats['pending'] > 0): ?>
                            <a href="pembayaran-list.php" class="stat-link">Periksa Bukti →</a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-green">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </div>
                    <div>
                        <div class="stat-value stat-value-money"><?= rupiah($stats['revenue']) ?></div>
                        <div class="stat-label">Total Pendapatan Valid</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-ocean">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    </div>
                    <div>
                        <div class="stat-value"><?= $stats['users'] ?></div>
                        <div class="stat-label">Pengguna Terdaftar</div>
                        <a href="user-list.php" class="stat-link">Daftar Pengguna →</a>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="chart-grid">
                <div class="chart-card">
                    <h3>Tren Pesanan (7 Hari Terakhir)</h3>
                    <canvas id="chartPesanan" height="115"></canvas>
                </div>
                <div class="chart-card">
                    <h3>Status Pembayaran</h3>
                    <canvas id="chartStatus" height="115"></canvas>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="admin-panel-card">
                <div class="admin-panel-head">
                    <h3>Pesanan Terbaru</h3>
                    <a href="pembayaran-list.php" class="stat-link" style="margin-top: 0;">Semua Pembayaran →</a>
                </div>

                <?php if (empty($recent_orders)): ?>
                    <p class="text-muted-sm" style="text-align: center; padding: 24px;">Belum ada pesanan.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Paket</th>
                                    <th>Pemesan</th>
                                    <th>Tanggal</th>
                                    <th>Total</th>
                                    <th>Status Bayar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td><strong>#<?= $order['id'] ?></strong></td>
                                    <td><?= htmlspecialchars($order['nama_paket']) ?></td>
                                    <td><?= htmlspecialchars($order['nama_pemesan']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($order['tanggal_berangkat'])) ?></td>
                                    <td class="money-val"><?= rupiah($order['total_harga']) ?></td>
                                    <td>
                                        <?php if (!$order['payment_status']): ?>
                                            <span class="badge badge-pending">Belum Bayar</span>
                                        <?php elseif ($order['payment_status'] === 'pending'): ?>
                                            <span class="badge badge-pending">Pending</span>
                                        <?php elseif ($order['payment_status'] === 'valid'): ?>
                                            <span class="badge badge-valid">Valid</span>
                                        <?php else: ?>
                                            <span class="badge badge-invalid">Ditolak</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($order['payment_status'] === 'pending'): ?>
                                            <a href="pembayaran-detail.php?id=<?= $order['id'] ?>" class="btn btn-primary btn-sm">Verifikasi</a>
                                        <?php else: ?>
                                            <span class="text-muted-sm">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Users -->
            <div class="admin-panel-card">
                <div class="admin-panel-head">
                    <h3>Pengguna Terdaftar Terbaru</h3>
                    <a href="user-list.php" class="stat-link" style="margin-top: 0;">Semua Pengguna →</a>
                </div>

                <?php if (empty($recent_users)): ?>
                    <p class="text-muted-sm" style="text-align: center; padding: 24px;">Belum ada pengguna terdaftar.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>No. HP</th>
                                    <th>Tanggal Daftar</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_users as $user): ?>
                                <tr>
                                    <td>#<?= $user['id'] ?></td>
                                    <td><strong><?= htmlspecialchars($user['nama']) ?></strong></td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td><?= $user['no_hp'] ? htmlspecialchars($user['no_hp']) : '-' ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                                    <td>
                                        <?php
                                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pesanan WHERE user_id = ?");
                                        $stmt->execute([$user['id']]);
                                        $order_count = $stmt->fetch()['total'];
                                        ?>
                                        <?php if ($order_count > 0): ?>
                                            <span class="badge badge-valid"><?= $order_count ?> Pesanan</span>
                                        <?php else: ?>
                                            <span class="badge badge-neutral">Belum Pesan</span>
                                        <?php endif; ?>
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

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
    new Chart(document.getElementById('chartPesanan'), {
        type: 'line',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [{
                label: 'Pesanan',
                data: <?= json_encode($chart_data) ?>,
                borderColor: '#0B4F55',
                backgroundColor: 'rgba(11, 79, 85, 0.10)',
                tension: 0.35,
                fill: true,
                pointBackgroundColor: '#D96B38',
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    new Chart(document.getElementById('chartStatus'), {
        type: 'doughnut',
        data: {
            labels: ['Belum Bayar', 'Menunggu Verifikasi', 'Valid', 'Ditolak'],
            datasets: [{
                data: [
                    <?= (int) ($status_breakdown['belum_bayar'] ?? 0) ?>,
                    <?= (int) ($status_breakdown['pending'] ?? 0) ?>,
                    <?= (int) ($status_breakdown['valid'] ?? 0) ?>,
                    <?= (int) ($status_breakdown['invalid'] ?? 0) ?>
                ],
                backgroundColor: ['#9CB2B4', '#D99B38', '#0F7A5A', '#B91C1C'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } }
        }
    });
    </script>
</body>
</html>

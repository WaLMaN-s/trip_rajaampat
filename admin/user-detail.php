<?php
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/function.php';

require_admin();

$user_id = $_GET['id'] ?? 0;

// Get user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'user'");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    alert('User tidak ditemukan!', 'danger');
    redirect('user-list.php');
}

// Get user orders
$stmt = $pdo->prepare("
    SELECT p.*, pw.nama_paket, pm.status as payment_status, pm.jumlah as payment_amount
    FROM pesanan p
    LEFT JOIN paket_wisata pw ON p.paket_id = pw.id
    LEFT JOIN pembayaran pm ON pm.pesanan_id = p.id
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();

// Calculate stats
$total_orders = count($orders);
$paid_orders = count(array_filter($orders, fn($o) => $o['payment_status'] === 'valid'));
$total_spent = array_sum(array_column(array_filter($orders, fn($o) => $o['payment_status'] === 'valid'), 'payment_amount'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail User — Admin <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../public/assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="admin-main">
    <section class="section">
        <div class="container">
            <a href="user-list.php" class="back-link">
                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                Kembali ke Daftar User
            </a>

            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Pengguna</span>
                    <h1 class="section-title">Detail User</h1>
                </div>
            </div>

            <div class="detail-container">
                <div class="admin-panel-card" style="margin-bottom: 0;">
                    <div class="user-profile-banner">
                        <div class="user-avatar-lg"><?= strtoupper(mb_substr($user['nama'], 0, 1)) ?></div>
                        <h2><?= htmlspecialchars($user['nama']) ?></h2>
                        <p>User ID #<?= $user['id'] ?></p>
                    </div>

                    <div class="order-meta-grid" style="grid-template-columns: 1fr; margin: 0;">
                        <div class="order-meta-item">
                            <label>Email</label>
                            <p><?= htmlspecialchars($user['email']) ?></p>
                        </div>

                        <?php if ($user['no_hp']): ?>
                        <div class="order-meta-item">
                            <label>No. HP / WhatsApp</label>
                            <p style="margin-bottom: 8px;"><?= htmlspecialchars($user['no_hp']) ?></p>
                            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $user['no_hp']) ?>"
                               target="_blank"
                               class="btn btn-secondary btn-sm">
                                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                Chat WhatsApp
                            </a>
                        </div>
                        <?php endif; ?>

                        <?php if ($user['alamat']): ?>
                        <div class="order-meta-item">
                            <label>Alamat</label>
                            <p style="font-weight: 400; color: var(--text-muted);"><?= nl2br(htmlspecialchars($user['alamat'])) ?></p>
                        </div>
                        <?php endif; ?>

                        <div class="order-meta-item">
                            <label>Tanggal Daftar</label>
                            <p><?= date('d F Y, H:i', strtotime($user['created_at'])) ?> WIB</p>
                        </div>
                    </div>
                </div>

                <div class="admin-panel-card" style="margin-bottom: 0;">
                    <div class="admin-panel-head">
                        <h3>Statistik Customer</h3>
                    </div>

                    <div style="display: grid; gap: 14px; margin-bottom: 20px;">
                        <div class="stat-card" style="box-shadow: none; background: var(--bg);">
                            <div class="stat-icon stat-icon-ocean">
                                <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                            </div>
                            <div>
                                <div class="stat-value"><?= $total_orders ?></div>
                                <div class="stat-label">Total Pesanan</div>
                            </div>
                        </div>

                        <div class="stat-card" style="box-shadow: none; background: var(--bg);">
                            <div class="stat-icon stat-icon-green">
                                <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </div>
                            <div>
                                <div class="stat-value"><?= $paid_orders ?></div>
                                <div class="stat-label">Pesanan Terverifikasi</div>
                            </div>
                        </div>

                        <div class="stat-card" style="box-shadow: none; background: var(--bg);">
                            <div class="stat-icon stat-icon-coral">
                                <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                            </div>
                            <div>
                                <div class="stat-value stat-value-money"><?= rupiah($total_spent) ?></div>
                                <div class="stat-label">Total Pengeluaran</div>
                            </div>
                        </div>
                    </div>

                    <div class="summary-box" style="margin: 0; display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-weight: 600; font-size: 0.9rem; color: var(--text-muted);">Status Customer</span>
                        <?php if ($paid_orders >= 5): ?>
                            <span class="badge badge-vip">VIP Customer</span>
                        <?php elseif ($paid_orders >= 2): ?>
                            <span class="badge badge-valid">Loyal Customer</span>
                        <?php elseif ($paid_orders >= 1): ?>
                            <span class="badge badge-neutral">Active Customer</span>
                        <?php else: ?>
                            <span class="badge badge-pending">New User</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="admin-panel-card" style="margin-top: 24px; margin-bottom: 0;">
                <div class="admin-panel-head">
                    <h3>Riwayat Pesanan</h3>
                </div>

                <?php if (empty($orders)): ?>
                    <div class="empty-state" style="padding: 36px 24px;">
                        <p style="margin-bottom: 0;">User ini belum pernah melakukan pesanan.</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Paket</th>
                                    <th>Tanggal</th>
                                    <th>Peserta</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><strong>#<?= $order['id'] ?></strong></td>
                                    <td><?= htmlspecialchars($order['nama_paket']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($order['tanggal_berangkat'])) ?></td>
                                    <td><?= $order['jumlah_peserta'] ?> orang</td>
                                    <td class="money-val"><?= rupiah($order['total_harga']) ?></td>
                                    <td>
                                        <?php if (!$order['payment_status']): ?>
                                            <span class="badge badge-pending">Belum Bayar</span>
                                        <?php elseif ($order['payment_status'] === 'pending'): ?>
                                            <span class="badge badge-pending">Pending</span>
                                        <?php elseif ($order['payment_status'] === 'valid'): ?>
                                            <span class="badge badge-valid">Sukses</span>
                                        <?php else: ?>
                                            <span class="badge badge-invalid">Ditolak</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($order['payment_status'] === 'pending'): ?>
                                            <a href="pembayaran-detail.php?id=<?= $order['id'] ?>" class="btn btn-primary btn-sm">Verifikasi</a>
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
</body>
</html>
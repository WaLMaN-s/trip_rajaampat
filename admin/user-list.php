<?php
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/function.php';

require_admin();

// Get all users
$stmt = $pdo->query("
    SELECT u.*,
           COUNT(DISTINCT p.id) as total_pesanan,
           SUM(CASE WHEN pm.status = 'valid' THEN pm.jumlah ELSE 0 END) as total_spending
    FROM users u
    LEFT JOIN pesanan p ON u.id = p.user_id
    LEFT JOIN pembayaran pm ON p.id = pm.pesanan_id
    WHERE u.role = 'user'
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pengguna — Admin <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../public/assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="admin-main">
    <section class="section">
        <div class="container">
            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Pelanggan</span>
                    <h1 class="section-title">Daftar Pengguna Terdaftar</h1>
                </div>
                <span class="badge badge-neutral" style="padding: 8px 14px; font-size: 0.85rem;">Total: <?= count($users) ?> Pengguna</span>
            </div>

            <?php show_alert(); ?>

            <?php if (empty($users)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    </div>
                    <h3>Belum ada pengguna terdaftar</h3>
                    <p>Pengguna akan muncul di sini setelah melakukan registrasi.</p>
                </div>
            <?php else: ?>
                <div class="admin-panel-card">
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Kontak</th>
                                    <th>Tanggal Daftar</th>
                                    <th>Total Pesanan</th>
                                    <th>Total Belanja</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($user['nama']) ?></strong>
                                        <?php if ($user['alamat']): ?>
                                            <br><span class="text-muted-sm"><?= htmlspecialchars(mb_strimwidth($user['alamat'], 0, 38, '...')) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="font-size: 0.88rem;"><?= htmlspecialchars($user['email']) ?></div>
                                        <?php if ($user['no_hp']): ?>
                                            <span class="text-muted-sm"><?= htmlspecialchars($user['no_hp']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                                    <td>
                                        <?php if ($user['total_pesanan'] > 0): ?>
                                            <span class="badge badge-valid"><?= $user['total_pesanan'] ?> Pesanan</span>
                                        <?php else: ?>
                                            <span class="badge badge-neutral">Belum Pesan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="money-val">
                                        <?= $user['total_spending'] > 0 ? rupiah($user['total_spending']) : 'Rp 0' ?>
                                    </td>
                                    <td>
                                        <a href="user-detail.php?id=<?= $user['id'] ?>" class="btn btn-primary btn-sm">Detail</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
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

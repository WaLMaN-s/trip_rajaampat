<?php
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/function.php';

// Redirect jika sudah login
if (is_logged_in()) {
    if (is_admin()) {
        redirect('../admin/dashboard.php');
    } else {
        redirect('index.php');
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email dan password harus diisi!';
    } else {
        // Cari user berdasarkan email (tidak peduli role)
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            set_user_session($user);

            // Redirect berdasarkan role
            if ($user['role'] === 'admin') {
                alert('Login berhasil! Selamat datang Admin ' . $user['nama'], 'success');
                redirect('../admin/dashboard.php');
            } else {
                alert('Login berhasil! Selamat datang ' . $user['nama'], 'success');
                redirect('index.php');
            }
        } else {
            $error = 'Email atau password salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
    <div class="auth-split">
        <div class="auth-visual">
            <a href="index.php" class="auth-visual-brand">
                <span class="brand-mark">
                    <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                </span>
                <span><?= SITE_NAME ?></span>
            </a>

            <div class="auth-visual-copy">
                <h1>Rencanakan perjalanan laut terbaik Anda.</h1>
                <p>Masuk untuk memilih paket wisata, mengunggah bukti pembayaran, dan memantau konfirmasi jadwal perjalanan Raja Ampat Anda.</p>
            </div>

            <div class="auth-visual-meta">Waisai, Raja Ampat · Papua Barat Daya</div>
        </div>

        <div class="auth-panel">
            <div class="auth-card">
                <span class="section-eyebrow">Akun Wisatawan &amp; Admin</span>
                <h2 class="auth-title">Selamat Datang Kembali</h2>
                <p class="auth-subtitle">Masukkan email dan password Anda untuk melanjutkan.</p>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control"
                               placeholder="nama@email.com" required
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control"
                               placeholder="Masukkan password" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        Masuk
                    </button>
                </form>

                <div class="auth-links">
                    <span>Belum punya akun? <a href="register.php">Daftar di sini</a></span>
                    <a href="index.php" style="color: var(--text-muted); font-weight: 500;">← Kembali ke Beranda</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

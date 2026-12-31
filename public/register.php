<?php
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/function.php';

if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $no_hp = $_POST['no_hp'] ?? '';

    if (empty($nama) || empty($email) || empty($password)) {
        $error = 'Nama, email, dan password harus diisi!';
    } elseif ($password !== $confirm) {
        $error = 'Password dan konfirmasi password tidak sama!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = 'Email sudah terdaftar!';
        } else {
            // Insert new user
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, no_hp, role) VALUES (?, ?, ?, ?, 'user')");

            if ($stmt->execute([$nama, $email, $hashed, $no_hp])) {
                // Langsung login-kan user setelah daftar, tidak perlu login manual lagi.
                set_user_session([
                    'id' => $pdo->lastInsertId(),
                    'nama' => $nama,
                    'email' => $email,
                    'role' => 'user',
                ]);
                alert('Registrasi berhasil! Selamat datang, ' . htmlspecialchars($nama) . '.', 'success');
                redirect('index.php');
            } else {
                $error = 'Terjadi kesalahan. Silakan coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — <?= SITE_NAME ?></title>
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
                <h1>Mulai petualangan Anda di Raja Ampat.</h1>
                <p>Buat akun dalam hitungan detik untuk memesan paket wisata favorit dan mengelola riwayat perjalanan dengan mudah.</p>
            </div>

            <div class="auth-visual-meta">Waisai, Raja Ampat · Papua Barat Daya</div>
        </div>

        <div class="auth-panel">
            <div class="auth-card">
                <span class="section-eyebrow">Pendaftaran</span>
                <h2 class="auth-title">Buat Akun Baru</h2>
                <p class="auth-subtitle">Lengkapi data diri berikut untuk mulai memesan paket.</p>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control"
                               placeholder="Nama lengkap Anda" required
                               value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control"
                                   placeholder="nama@email.com" required
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label">No. HP (Opsional)</label>
                            <input type="tel" name="no_hp" class="form-control"
                                   placeholder="08xxxxxxxxxx"
                                   value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control"
                                   placeholder="Min. 6 karakter" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Konfirmasi Password</label>
                            <input type="password" name="confirm_password" class="form-control"
                                   placeholder="Ulangi password" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        Daftar Sekarang
                    </button>
                </form>

                <div class="auth-links">
                    <span>Sudah punya akun? <a href="login.php">Masuk di sini</a></span>
                    <a href="index.php" style="color: var(--text-muted); font-weight: 500;">← Kembali ke Beranda</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

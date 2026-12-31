<?php
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/function.php';

require_admin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama_paket'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $durasi = $_POST['durasi'] ?? '';
    $harga = $_POST['harga'] ?? 0;
    $fasilitas = $_POST['fasilitas'] ?? '';
    $itinerary = $_POST['itinerary'] ?? '';
    $tersedia = isset($_POST['tersedia']) ? 1 : 0;
    
    if (empty($nama) || empty($deskripsi) || empty($durasi) || $harga <= 0) {
        $error = 'Semua field wajib diisi!';
    } else {
        $foto_name = '';
        
        // Handle file upload
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE) {
            // Foto opsional saat tambah paket, tidak error.
        } elseif (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            $error = upload_error_message($_FILES['foto']['error']);
        } elseif (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png'];
            $filename = $_FILES['foto']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (!in_array($ext, $allowed)) {
                $error = 'Format foto tidak diizinkan! Gunakan JPG atau PNG.';
            } elseif ($_FILES['foto']['size'] > 5 * 1024 * 1024) {
                $error = 'Ukuran foto maksimal 5MB!';
            } elseif (!is_genuine_image($_FILES['foto']['tmp_name'])) {
                $error = 'File yang diupload bukan gambar yang valid.';
            } else {
                $foto_name = 'paket_' . time() . '_' . uniqid() . '.' . $ext;
                $upload_path = UPLOAD_DIR . 'paket/' . $foto_name;
                
                if (!is_dir(UPLOAD_DIR . 'paket/')) {
                    mkdir(UPLOAD_DIR . 'paket/', 0777, true);
                }
                
                if (!move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                    $error = 'Gagal mengupload foto.' . last_move_upload_error_detail();
                }
            }
        }
        
        if (empty($error)) {
            $stmt = $pdo->prepare("
                INSERT INTO paket_wisata (nama_paket, deskripsi, durasi, harga, foto, fasilitas, itinerary, tersedia)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$nama, $deskripsi, $durasi, $harga, $foto_name, $fasilitas, $itinerary, $tersedia])) {
                alert('Paket wisata berhasil ditambahkan!', 'success');
                redirect('paket-list.php');
            } else {
                $error = 'Gagal menyimpan paket wisata.';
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
    <title>Tambah Paket Wisata — Admin <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../public/assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="admin-main">
    <section class="section">
        <div class="container">
            <a href="paket-list.php" class="back-link">
                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                Kembali ke Daftar Paket
            </a>

            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Katalog</span>
                    <h1 class="section-title">Tambah Paket Wisata Baru</h1>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <div class="admin-panel-card">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="form-label">Nama Paket Wisata *</label>
                        <input type="text" name="nama_paket" class="form-control"
                               placeholder="Contoh: Paket Snorkeling Paradise" required
                               value="<?= htmlspecialchars($_POST['nama_paket'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Deskripsi *</label>
                        <textarea name="deskripsi" class="form-control" required
                                  placeholder="Jelaskan tentang paket wisata ini..."><?= htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Durasi *</label>
                            <input type="text" name="durasi" class="form-control"
                                   placeholder="Contoh: 3 Hari 2 Malam" required
                                   value="<?= htmlspecialchars($_POST['durasi'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Harga (Rp) *</label>
                            <input type="number" name="harga" class="form-control"
                                   placeholder="Contoh: 3500000" required min="0"
                                   value="<?= htmlspecialchars($_POST['harga'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Foto Paket</label>
                        <input type="file" name="foto" class="form-control"
                               accept="image/jpeg,image/png">
                        <span class="form-hint">Format JPG/PNG, maksimal 5MB. Rekomendasi rasio 4:3 (800×600px).</span>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Fasilitas</label>
                        <textarea name="fasilitas" class="form-control"
                                  placeholder="Pisahkan dengan koma. Contoh: Penginapan, Makan 3x sehari, Peralatan snorkeling, Guide profesional"><?= htmlspecialchars($_POST['fasilitas'] ?? '') ?></textarea>
                        <span class="form-hint">Pisahkan setiap fasilitas dengan koma (,).</span>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Itinerary</label>
                        <textarea name="itinerary" class="form-control"
                                  placeholder="Pisahkan dengan | (pipe). Contoh: Hari 1: Check in - Island hopping|Hari 2: Snorkeling|Hari 3: Check out"><?= htmlspecialchars($_POST['itinerary'] ?? '') ?></textarea>
                        <span class="form-hint">Pisahkan setiap hari dengan | (garis vertikal).</span>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-row">
                            <input type="checkbox" name="tersedia" value="1" checked>
                            <span>Paket tersedia untuk dijual</span>
                        </label>
                    </div>

                    <div class="form-grid-2" style="margin-top: 24px;">
                        <a href="paket-list.php" class="btn btn-outline">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            Simpan Paket
                        </button>
                    </div>
                </form>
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
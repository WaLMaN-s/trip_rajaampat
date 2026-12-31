<?php
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/function.php';

require_admin();

$id = $_GET['id'] ?? 0;

// Get photo
$stmt = $pdo->prepare("SELECT * FROM galeri WHERE id = ?");
$stmt->execute([$id]);
$foto = $stmt->fetch();

if (!$foto) {
    alert('Foto tidak ditemukan!', 'danger');
    redirect('galeri-list.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = $_POST['judul'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $urutan = (int)($_POST['urutan'] ?? 0);
    $tampilkan = isset($_POST['tampilkan']) ? 1 : 0;
    
    if (empty($judul)) {
        $error = 'Judul harus diisi!';
    } else {
        $foto_name = $foto['foto'];
        
        // Handle file upload if new file is uploaded
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE) {
            // Tidak ada foto baru dipilih, pertahankan foto lama - bukan error.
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
                // Delete old photo
                if ($foto['foto'] && file_exists(UPLOAD_DIR . 'galeri/' . $foto['foto'])) {
                    unlink(UPLOAD_DIR . 'galeri/' . $foto['foto']);
                }
                
                $foto_name = 'gallery_' . time() . '_' . uniqid() . '.' . $ext;
                $upload_path = UPLOAD_DIR . 'galeri/' . $foto_name;
                
                if (!is_dir(UPLOAD_DIR . 'galeri/')) {
                    mkdir(UPLOAD_DIR . 'galeri/', 0777, true);
                }
                
                if (!move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                    $error = 'Gagal mengupload foto.' . last_move_upload_error_detail();
                }
            }
        }
        
        if (empty($error)) {
            $stmt = $pdo->prepare("
                UPDATE galeri 
                SET judul = ?, deskripsi = ?, foto = ?, urutan = ?, tampilkan = ?
                WHERE id = ?
            ");
            
            if ($stmt->execute([$judul, $deskripsi, $foto_name, $urutan, $tampilkan, $id])) {
                alert('Foto berhasil diupdate!', 'success');
                redirect('galeri-list.php');
            } else {
                $error = 'Gagal mengupdate foto.';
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
    <title>Edit Foto Galeri — Admin <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../public/assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="admin-main">
    <section class="section">
        <div class="container">
            <a href="galeri-list.php" class="back-link">
                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                Kembali ke Galeri
            </a>

            <div class="page-header-row">
                <div>
                    <span class="section-eyebrow">Galeri</span>
                    <h1 class="section-title">Edit Foto Galeri</h1>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <div class="admin-panel-card">
                <?php if ($foto['foto']): ?>
                    <div style="margin-bottom: 24px; text-align: center;">
                        <label class="form-label" style="margin-bottom: 10px;">Foto Saat Ini</label>
                        <img src="../public/uploads/galeri/<?= htmlspecialchars($foto['foto']) ?>"
                             alt="Foto galeri saat ini"
                             class="preview-img-box"
                             style="max-width: 560px;"
                             onerror="this.onerror=null;this.src='../public/assets/img/placeholder.jpg'">
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="form-label">Judul Foto *</label>
                        <input type="text" name="judul" class="form-control"
                               placeholder="Contoh: Keindahan Bawah Laut Raja Ampat" required
                               value="<?= htmlspecialchars($_POST['judul'] ?? $foto['judul']) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control"
                                  placeholder="Ceritakan tentang foto ini..."><?= htmlspecialchars($_POST['deskripsi'] ?? $foto['deskripsi']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Ganti Foto (Opsional)</label>
                        <input type="file" name="foto" class="form-control"
                               accept="image/jpeg,image/png"
                               onchange="previewImage(this)">
                        <span class="form-hint">Kosongkan jika tidak ingin mengganti foto. Format JPG/PNG, maksimal 5MB.</span>

                        <div id="preview" style="margin-top: 16px; display: none;">
                            <img id="preview-img" class="preview-img-box" alt="Preview foto baru" style="margin: 0;">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Urutan Tampil</label>
                        <input type="number" name="urutan" class="form-control"
                               placeholder="0" min="0"
                               value="<?= htmlspecialchars($_POST['urutan'] ?? $foto['urutan']) ?>">
                        <span class="form-hint">Semakin kecil angka, semakin depan posisinya.</span>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-row">
                            <input type="checkbox" name="tampilkan" value="1"
                                   <?= $foto['tampilkan'] ? 'checked' : '' ?>>
                            <span>Tampilkan di galeri</span>
                        </label>
                    </div>

                    <div class="form-grid-2" style="margin-top: 24px;">
                        <a href="galeri-list.php" class="btn btn-outline">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            Update Foto
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <script>
    function previewImage(input) {
        const preview = document.getElementById('preview');
        const previewImg = document.getElementById('preview-img');

        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(input.files[0]);
        }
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
<?php
require_once '../includes/config.php';
require_once '../includes/session.php';

// Get all available packages
$stmt = $pdo->query("SELECT * FROM paket_wisata WHERE tersedia = 1 ORDER BY created_at DESC");
$packages = $stmt->fetchAll();

// Get gallery photos dari database
try {
    $stmt = $pdo->query("SELECT * FROM galeri ORDER BY urutan ASC, created_at DESC");
    $dbGallery = $stmt->fetchAll();
} catch (PDOException $e) {
    // Tabel galeri belum ada di database: beranda tetap jalan, galeri diisi dari folder uploads.
    $dbGallery = [];
}

// Galeri di beranda otomatis sinkron dengan isi folder uploads/galeri/:
// - Baris database yang file fotonya tidak ada di folder dilewati (tidak tampil gambar rusak).
// - File foto di folder yang belum tercatat di database ikut ditampilkan otomatis,
//   supaya foto hasil upload tidak "hilang" dari website walau datanya belum tersimpan.
$galeriDir = UPLOAD_DIR . 'galeri';
$knownFotos = array_column($dbGallery, 'foto');

$gallery = [];
foreach ($dbGallery as $foto) {
    if ($foto['tampilkan'] && is_file($galeriDir . '/' . $foto['foto'])) {
        $gallery[] = $foto;
    }
}

if (is_dir($galeriDir)) {
    $orphanFiles = glob($galeriDir . '/*.{jpg,jpeg,png}', GLOB_BRACE) ?: [];
    $orphans = [];
    foreach ($orphanFiles as $file) {
        $name = basename($file);
        if (in_array($name, $knownFotos, true)) {
            continue; // Sudah diatur lewat database (termasuk yang disembunyikan admin)
        }
        $orphans[] = [
            'judul' => ucwords(str_replace(['-', '_'], ' ', pathinfo($name, PATHINFO_FILENAME))),
            'deskripsi' => '',
            'foto' => $name,
            'urutan' => 0,
            'mtime' => filemtime($file),
        ];
    }
    usort($orphans, function ($a, $b) {
        return $b['mtime'] <=> $a['mtime'];
    });
    foreach ($orphans as $foto) {
        $gallery[] = [
            'judul' => $foto['judul'],
            'deskripsi' => '',
            'foto' => $foto['foto'],
            'urutan' => 0,
        ];
    }
}

// Batasi jumlah foto yang tampil supaya beranda tetap ringan
$gallery = array_slice($gallery, 0, 50);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> — Jelajahi Surga Timur Indonesia</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="navbar-brand">
                <span class="brand-mark">
                    <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                </span>
                <span><?= SITE_NAME ?></span>
            </a>
            <button class="navbar-toggle" type="button" aria-label="Buka menu" onclick="document.querySelector('.navbar-menu').classList.toggle('is-open')">
                <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <ul class="navbar-menu">
                <li><a href="index.php" class="active">Beranda</a></li>
                <li><a href="#paket">Paket Wisata</a></li>
                <li><a href="#galeri">Galeri</a></li>
                <li><a href="#syarat">Syarat &amp; Ketentuan</a></li>
                <li><a href="#lokasi">Lokasi</a></li>
                <?php if (is_logged_in()): ?>
                    <?php if (is_admin()): ?>
                        <li><a href="../admin/dashboard.php" class="nav-outline">Panel Admin</a></li>
                    <?php else: ?>
                        <li><a href="payment-status.php" class="nav-outline">Pesanan Saya</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php" class="nav-cta">Keluar</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="nav-outline">Masuk</a></li>
                    <li><a href="register.php" class="nav-cta">Daftar</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-bg"></div>
        <div class="container">
            <div class="hero-content">
                <span class="hero-eyebrow">
                    <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    Papua Barat Daya · Kepulauan Raja Ampat
                </span>
                <h1>Jelajahi Surga Timur Indonesia</h1>
                <p>Rencanakan perjalanan laut terbaik menuju gugusan pulau karst, laguna biru jernih, dan terumbu karang kelas dunia bersama pemandu lokal berpengalaman.</p>
                <div class="hero-actions">
                    <a href="#paket" class="btn btn-accent btn-lg">
                        Lihat Paket Wisata
                        <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </a>
                    <a href="https://wa.me/6281234567890" target="_blank" class="btn btn-outline-light btn-lg">
                        Konsultasi WhatsApp
                    </a>
                </div>
                <div class="hero-trust">
                    <div class="hero-trust-item">
                        <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        <span>Pemandu lokal berlisensi</span>
                    </div>
                    <div class="hero-trust-item">
                        <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>Jadwal perjalanan fleksibel</span>
                    </div>
                    <div class="hero-trust-item">
                        <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <span>Verifikasi pembayaran transparan</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Packages Section -->
    <section class="section" id="paket">
        <div class="container">
            <div class="section-header">
                <span class="section-eyebrow">Pilihan Perjalanan</span>
                <h2 class="section-title">Paket Wisata Pilihan</h2>
                <p class="section-subtitle">Dari jelajah laguna santai hingga ekspedisi menyelam — seluruh paket dirancang nyaman bersama tim lokal Waisai.</p>
            </div>

            <?php show_alert(); ?>

            <?php if (empty($packages)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                    </div>
                    <h3>Belum ada paket wisata tersedia</h3>
                    <p>Silakan kembali lagi nanti atau hubungi admin untuk jadwal perjalanan khusus.</p>
                </div>
            <?php else: ?>
                <div class="card-grid">
                    <?php foreach ($packages as $package): ?>
                    <article class="card">
                        <div class="card-media">
                            <img src="uploads/paket/<?= htmlspecialchars($package['foto']) ?>"
                                 alt="<?= htmlspecialchars($package['nama_paket']) ?>"
                                 class="card-img"
                                 onerror="this.onerror=null;this.src='assets/img/placeholder.jpg'">
                            <span class="card-badge-float">
                                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                <?= htmlspecialchars($package['durasi']) ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <h3 class="card-title"><?= htmlspecialchars($package['nama_paket']) ?></h3>
                            <p class="card-text"><?= htmlspecialchars($package['deskripsi']) ?></p>
                            <div class="card-meta">
                                <div>
                                    <span class="card-price-label">Mulai dari</span>
                                    <span class="card-price"><?= rupiah($package['harga']) ?></span>
                                </div>
                                <span class="card-duration">Per orang</span>
                            </div>
                            <a href="paket.php?id=<?= $package['id'] ?>" class="btn btn-primary btn-block">
                                Lihat Detail
                                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
                            </a>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Gallery Section -->
    <section class="section section-surface" id="galeri">
        <div class="container">
            <div class="section-header">
                <span class="section-eyebrow">Dokumentasi</span>
                <h2 class="section-title">Galeri Perjalanan</h2>
                <p class="section-subtitle">Potret pulau, perairan jernih, dan momen tak terlupakan dari perjalanan bersama tamu kami di Raja Ampat.</p>
            </div>
        </div>

        <?php if (empty($gallery)): ?>
            <div class="container">
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    </div>
                    <h3>Belum ada foto di galeri</h3>
                    <p>Dokumentasi perjalanan terbaru akan segera ditampilkan di sini.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="gallery-grid">
                <?php foreach ($gallery as $foto): ?>
                <div class="gallery-item" onclick="openLightbox('<?= htmlspecialchars($foto['foto'], ENT_QUOTES) ?>', '<?= htmlspecialchars($foto['judul'], ENT_QUOTES) ?>', '<?= htmlspecialchars($foto['deskripsi'] ?? '', ENT_QUOTES) ?>')">
                    <img src="uploads/galeri/<?= htmlspecialchars($foto['foto']) ?>"
                         alt="<?= htmlspecialchars($foto['judul']) ?>"
                         loading="lazy"
                         onerror="this.onerror=null;this.src='assets/img/placeholder.jpg'">
                    <div class="gallery-overlay">
                        <div class="gallery-info">
                            <h4><?= htmlspecialchars($foto['judul']) ?></h4>
                            <?php if ($foto['deskripsi']): ?>
                                <p><?= htmlspecialchars($foto['deskripsi']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Lightbox Modal -->
    <div id="lightbox" class="lightbox" onclick="if (event.target === this) closeLightbox()">
        <button type="button" class="lightbox-close" onclick="closeLightbox()" aria-label="Tutup">&times;</button>
        <img class="lightbox-content" id="lightbox-img" alt="">
        <div class="lightbox-caption">
            <h3 id="lightbox-title"></h3>
            <p id="lightbox-desc"></p>
        </div>
    </div>

    <script>
    function openLightbox(foto, judul, deskripsi) {
        document.getElementById('lightbox').style.display = 'flex';
        document.getElementById('lightbox-img').src = 'uploads/galeri/' + foto;
        document.getElementById('lightbox-img').alt = judul;
        document.getElementById('lightbox-title').textContent = judul;
        document.getElementById('lightbox-desc').textContent = deskripsi;
        document.body.style.overflow = 'hidden';
    }

    function closeLightbox() {
        document.getElementById('lightbox').style.display = 'none';
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeLightbox();
    });
    </script>

    <!-- Syarat & Ketentuan Section -->
    <section class="section section-seafoam" id="syarat">
        <div class="container">
            <div class="section-header">
                <span class="section-eyebrow">Informasi Penting</span>
                <h2 class="section-title">Syarat &amp; Ketentuan</h2>
                <p class="section-subtitle">Mohon pelajari ketentuan berikut sebelum melakukan pemesanan paket perjalanan.</p>
            </div>

            <div class="terms-grid">
                <div class="terms-card">
                    <div class="terms-icon">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 10h-1.26A8 8 0 1 0 9 20h9a5 5 0 0 0 0-10z"/></svg>
                    </div>
                    <h3>Cuaca &amp; Force Majeure</h3>
                    <ul class="terms-list">
                        <li>
                            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Trip dapat ditunda atau dibatalkan jika cuaca buruk, kapal tidak diizinkan beroperasi, atau terjadi force majeure.</span>
                        </li>
                        <li>
                            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Penyelenggara tidak bertanggung jawab atas biaya tambahan di luar paket seperti hotel tambahan atau tiket pesawat.</span>
                        </li>
                        <li>
                            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Pengembalian dana (refund) menyesuaikan kebijakan internal dan kondisi lapangan.</span>
                        </li>
                    </ul>
                </div>

                <div class="terms-card">
                    <div class="terms-icon">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </div>
                    <h3>Tanggung Jawab Peserta</h3>
                    <ul class="terms-list">
                        <li>
                            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Peserta wajib mengikuti instruksi pemandu demi keselamatan selama perjalanan laut dan pulau.</span>
                        </li>
                        <li>
                            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Barang bawaan pribadi menjadi tanggung jawab masing-masing peserta.</span>
                        </li>
                        <li>
                            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Kerusakan fasilitas akibat kelalaian peserta dikenakan biaya penggantian sesuai nilai kerusakan.</span>
                        </li>
                    </ul>
                </div>

                <div class="terms-card">
                    <div class="terms-icon">
                        <svg class="svg-icon svg-icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </div>
                    <h3>Kontak &amp; Informasi</h3>
                    <ul class="terms-list">
                        <li>
                            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Seluruh pemesanan dan pertanyaan resmi dilakukan melalui kanal kontak penyelenggara.</span>
                        </li>
                        <li>
                            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Harap membaca detail paket dan itinerary sebelum melakukan pembayaran.</span>
                        </li>
                    </ul>
                    <div class="terms-wa-box">
                        <strong>Punya pertanyaan sebelum memesan?</strong>
                        <a href="https://wa.me/6281234567890" target="_blank" class="btn btn-primary btn-sm btn-block">
                            Chat WhatsApp Admin
                        </a>
                    </div>
                </div>
            </div>

            <div class="terms-strip">
                <div class="terms-mini">
                    <div class="terms-mini-icon">
                        <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    </div>
                    <div>
                        <strong>Transportasi</strong>
                        <p>Tiket pesawat dan transportasi menuju titik kumpul tidak termasuk kecuali tertera pada detail paket.</p>
                    </div>
                </div>
                <div class="terms-mini">
                    <div class="terms-mini-icon">
                        <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                    </div>
                    <div>
                        <strong>Pembayaran</strong>
                        <p>Mendukung pembayaran QRIS maupun Transfer Bank sesuai instruksi resmi pada halaman checkout.</p>
                    </div>
                </div>
                <div class="terms-mini">
                    <div class="terms-mini-icon">
                        <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </div>
                    <div>
                        <strong>Pembatalan</strong>
                        <p>Pembatalan oleh peserta mengikuti kebijakan biaya admin. Hubungi admin untuk informasi lebih lanjut.</p>
                    </div>
                </div>
            </div>

            <div class="terms-notice">
                <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span>Dengan melakukan pemesanan, Anda dianggap telah membaca, memahami, dan menyetujui seluruh syarat &amp; ketentuan yang berlaku.</span>
            </div>
        </div>
    </section>

    <!-- Location & Map Section -->
    <section class="section section-surface" id="lokasi">
        <div class="container">
            <div class="section-header">
                <span class="section-eyebrow">Peta &amp; Titik Lokasi</span>
                <h2 class="section-title">Titik Kumpul &amp; Destinasi</h2>
                <p class="section-subtitle">Pilih lokasi di samping untuk melihat peta titik kumpul utama di Waisai maupun destinasi unggulan Raja Ampat.</p>
            </div>

            <div class="location-grid">
                <div class="map-card">
                    <div class="map-frame-wrap">
                        <iframe
                            id="location-map-frame"
                            src="https://maps.google.com/maps?q=-0.4200,130.8200&amp;z=13&amp;output=embed"
                            title="Peta Lokasi Raja Ampat Trip"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen></iframe>
                    </div>
                    <div class="map-card-footer">
                        <div class="map-selected-info">
                            <strong id="map-selected-title">Waisai, Pulau Waigeo</strong>
                            <span id="map-selected-desc">Titik kumpul &amp; pelabuhan transit utama · -0.4200, 130.8200</span>
                        </div>
                        <a id="map-open-link"
                           href="https://www.google.com/maps/search/?api=1&amp;query=-0.4200,130.8200"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn btn-primary btn-sm">
                            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                            Buka di Google Maps
                        </a>
                    </div>
                </div>

                <div class="spot-panel">
                    <h3 class="spot-panel-title">Daftar Titik Lokasi</h3>
                    <p class="spot-panel-sub">Klik salah satu lokasi untuk memindahkan pin peta.</p>
                    <div class="spot-list">
                        <button type="button" class="spot-item is-active" onclick="selectSpot(this, -0.4200, 130.8200, 13, 'Waisai, Pulau Waigeo', 'Titik kumpul &amp; pelabuhan transit utama')">
                            <span class="spot-item-icon">
                                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            </span>
                            <span class="spot-item-text">
                                <strong>Waisai, Pulau Waigeo</strong>
                                <small>Pelabuhan &amp; pusat keberangkatan</small>
                            </span>
                            <span class="spot-badge">Titik Kumpul</span>
                        </button>

                        <button type="button" class="spot-item" onclick="selectSpot(this, -0.5283, 130.5300, 14, 'Piaynemo', 'Gugusan bukit karst ikonik Kepulauan Fam')">
                            <span class="spot-item-icon">
                                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                            </span>
                            <span class="spot-item-text">
                                <strong>Piaynemo</strong>
                                <small>Gugusan bukit karst Kepulauan Fam</small>
                            </span>
                        </button>

                        <button type="button" class="spot-item" onclick="selectSpot(this, -0.5208, 130.5361, 15, 'Telaga Bintang', 'Laguna berbentuk bintang dekat Piaynemo')">
                            <span class="spot-item-icon">
                                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                            </span>
                            <span class="spot-item-text">
                                <strong>Telaga Bintang</strong>
                                <small>Laguna hijau berbentuk bintang</small>
                            </span>
                        </button>

                        <button type="button" class="spot-item" onclick="selectSpot(this, -0.4736, 130.6912, 14, 'Pulau Friwen', 'Pantai pasir putih &amp; dermaga Waigeo Selatan')">
                            <span class="spot-item-icon">
                                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/></svg>
                            </span>
                            <span class="spot-item-text">
                                <strong>Pulau Friwen</strong>
                                <small>Pantai &amp; spot snorkeling tenang</small>
                            </span>
                        </button>

                        <button type="button" class="spot-item" onclick="selectSpot(this, -0.5711, 130.6537, 14, 'Yenbuba', 'Kampung wisata &amp; spot snorkeling Pulau Mansuar')">
                            <span class="spot-item-icon">
                                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                            </span>
                            <span class="spot-item-text">
                                <strong>Yenbuba</strong>
                                <small>Terumbu karang Pulau Mansuar</small>
                            </span>
                        </button>

                        <button type="button" class="spot-item" onclick="selectSpot(this, -0.5500, 130.6167, 14, 'Pasir Timbul', 'Hamparan pasir putih saat air surut di Selat Dampier')">
                            <span class="spot-item-icon">
                                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 18c2-2 4-2 6 0s4 2 6 0 4-2 6 0"/><path d="M2 14c2-2 4-2 6 0s4 2 6 0 4-2 6 0"/></svg>
                            </span>
                            <span class="spot-item-text">
                                <strong>Pasir Timbul</strong>
                                <small>Gundukan pasir tengah laut</small>
                            </span>
                        </button>

                        <button type="button" class="spot-item" onclick="selectSpot(this, -0.3020, 130.9268, 14, 'Kali Biru (Warsambin)', 'Sungai air tawar biru jernih di Teluk Mayalibit')">
                            <span class="spot-item-icon">
                                <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>
                            </span>
                            <span class="spot-item-text">
                                <strong>Kali Biru</strong>
                                <small>Sungai jernih Warsambin</small>
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
    function selectSpot(btn, lat, lng, zoom, title, desc) {
        document.querySelectorAll('.spot-item').forEach(function(item) {
            item.classList.remove('is-active');
        });
        btn.classList.add('is-active');
        var coords = lat.toFixed(4) + ',' + lng.toFixed(4);
        document.getElementById('location-map-frame').src =
            'https://maps.google.com/maps?q=' + coords + '&z=' + zoom + '&output=embed';
        document.getElementById('map-selected-title').textContent = title;
        document.getElementById('map-selected-desc').textContent = desc + ' · ' + lat.toFixed(4) + ', ' + lng.toFixed(4);
        document.getElementById('map-open-link').href =
            'https://www.google.com/maps/search/?api=1&query=' + coords;
    }
    </script>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="footer-brand">
                        <span class="brand-mark">
                            <svg class="svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                        </span>
                        <span><?= SITE_NAME ?></span>
                    </div>
                    <p>Penyedia layanan perjalanan wisata pilihan di Raja Ampat. Berkomitmen menghadirkan pengalaman laut yang aman, tertata, dan berkesan.</p>
                </div>
                <div class="footer-section">
                    <h3>Kontak</h3>
                    <ul class="footer-list">
                        <li>
                            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                            <span>info@rajaampat.com</span>
                        </li>
                        <li>
                            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            <a href="https://wa.me/6281234567890" target="_blank">+62 812-3456-7890</a>
                        </li>
                        <li>
                            <svg class="svg-icon svg-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span>Waisai, Raja Ampat, Papua Barat Daya</span>
                        </li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Jelajahi</h3>
                    <ul class="footer-list">
                        <li><a href="#paket">Paket Wisata</a></li>
                        <li><a href="#galeri">Galeri Foto</a></li>
                        <li><a href="#syarat">Syarat &amp; Ketentuan</a></li>
                        <li><a href="#lokasi">Peta &amp; Lokasi</a></li>
                        <li><a href="login.php">Masuk Akun</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. Seluruh hak cipta dilindungi.</p>
                <p>Instagram @rajaampattrip · Papua Barat Daya</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/scroll-effects.js?v=<?= ASSET_VERSION ?>"></script>
</body>
</html>

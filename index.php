<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

// Ambil kamar tersedia dari database
$stmt = $pdo->query("SELECT * FROM kamar WHERE status = 'tersedia' ORDER BY no_kamar ASC");
$kamarTersedia = $stmt->fetchAll();

// Hitung statistik
$totalKamar = $pdo->query("SELECT COUNT(*) FROM kamar")->fetchColumn();
$kamarTerisi = $pdo->query("SELECT COUNT(*) FROM kamar WHERE status = 'terisi'")->fetchColumn();
$totalPenghuni = $pdo->query("SELECT COUNT(*) FROM penghuni WHERE status = 'aktif'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Kost Putra Pandawa - Sistem Informasi Manajemen Kost Modern. Kelola penghuni, pembayaran, dan keluhan dengan mudah.">
    <title>Kost Putra Pandawa - Sistem Informasi Manajemen Kost</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=5">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/landing.css?v=4">
</head>
<body style="background: #F4F7F4;">

<!-- ============================================
     NAVBAR
     ============================================ -->
<nav class="landing-nav" id="landingNav">
    <div class="nav-container">
        <a href="#" class="nav-logo">Kost Putra Pandawa</a>
        <ul class="nav-links" id="navLinks">
            <li><a href="#hero">Beranda</a></li>
            <li><a href="#tentang">Tentang</a></li>
            <li><a href="#kamar">Kamar</a></li>
            <li><a href="#fitur">Fitur</a></li>
            <li><a href="#galeri">Galeri</a></li>
            <li><a href="#kontak">Kontak</a></li>
            <li><a href="<?= BASE_URL ?>/auth/login.php" class="nav-login-btn">Login</a></li>
        </ul>
        <button class="nav-toggle" id="navToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</nav>

<!-- ============================================
     HERO SECTION
     ============================================ -->
<section class="hero" id="hero">
    <div class="hero-content">
        <div class="hero-text">
            <div class="hero-badge">
                <span class="badge-dot"></span>
                Sistem Informasi Kost Modern
            </div>
            <h1 class="hero-title">
                Kelola Kost Anda<br>
                Lebih <span>Mudah & Efisien</span>
            </h1>
            <p class="hero-subtitle">
                Sistem manajemen kost terpadu untuk pengelolaan data penghuni, pembayaran, 
                dan keluhan. Semua dalam satu platform yang responsif dan mudah digunakan.
            </p>
            <div class="hero-buttons">
                <a href="#kamar" class="hero-btn hero-btn-primary">
                    <i class="fas fa-door-open"></i> Lihat Kamar
                </a>
                <a href="<?= BASE_URL ?>/auth/login.php" class="hero-btn hero-btn-outline">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            </div>
        </div>
        <div class="hero-visual">
            <div class="hero-card">
                <div class="hero-card-header">
                    <span class="hero-card-dot"></span>
                    <span class="hero-card-dot"></span>
                    <span class="hero-card-dot"></span>
                </div>
                <div class="hero-stat-grid">
                    <div class="hero-stat">
                        <div class="stat-num"><?= $totalKamar ?></div>
                        <div class="stat-lbl">Total Kamar</div>
                    </div>
                    <div class="hero-stat">
                        <div class="stat-num"><?= count($kamarTersedia) ?></div>
                        <div class="stat-lbl">Tersedia</div>
                    </div>
                    <div class="hero-stat">
                        <div class="stat-num"><?= $kamarTerisi ?></div>
                        <div class="stat-lbl">Terisi</div>
                    </div>
                    <div class="hero-stat">
                        <div class="stat-num"><?= $totalPenghuni ?></div>
                        <div class="stat-lbl">Penghuni</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     TENTANG KAMI
     ============================================ -->
<section class="section about-section" id="tentang">
    <div class="section-container">
        <div class="about-grid">
            <div class="about-text scroll-animate">
                <span class="section-tag">Tentang Kami</span>
                <h3>Tempat Tinggal Nyaman<br>di Lokasi Strategis</h3>
                <p>
                    Kost Putra Pandawa menyediakan hunian berkualitas dengan fasilitas lengkap dan modern. 
                    Kami berkomitmen memberikan kenyamanan dan keamanan terbaik untuk setiap penghuni.
                </p>
                <p>
                    Dengan sistem manajemen terintegrasi, kami memastikan setiap kebutuhan penghuni 
                    dapat ditangani dengan cepat dan profesional.
                </p>
                <div class="about-features">
                    <div class="about-feature-item">
                        <span class="feature-check"><i class="fas fa-check-circle"></i></span>
                        Lokasi Strategis
                    </div>
                    <div class="about-feature-item">
                        <span class="feature-check"><i class="fas fa-check-circle"></i></span>
                        Fasilitas Lengkap
                    </div>
                    <div class="about-feature-item">
                        <span class="feature-check"><i class="fas fa-check-circle"></i></span>
                        Keamanan 24 Jam
                    </div>
                    <div class="about-feature-item">
                        <span class="feature-check"><i class="fas fa-check-circle"></i></span>
                        Harga Terjangkau
                    </div>
                </div>
            </div>
            <div class="about-image scroll-animate">
                <div class="about-image-card">
                    <div class="about-stats">
                        <div class="about-stat-item">
                            <div class="stat-number"><?= $totalKamar ?></div>
                            <div class="stat-label">Kamar</div>
                        </div>
                        <div class="about-stat-item">
                            <div class="stat-number"><?= $totalPenghuni ?>+</div>
                            <div class="stat-label">Penghuni</div>
                        </div>
                        <div class="about-stat-item">
                            <div class="stat-number">4.9 <i class="fas fa-star" style="color: #D48B38; font-size: 0.85em;"></i></div>
                            <div class="stat-label">Rating</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     DAFTAR KAMAR
     ============================================ -->
<section class="section" id="kamar">
    <div class="section-container">
        <div class="section-header scroll-animate">
            <span class="section-tag">Kamar Tersedia</span>
            <h2 class="section-title">Pilih Kamar Sesuai Kebutuhan</h2>
            <p class="section-subtitle">
                Berbagai tipe kamar dengan fasilitas lengkap dan harga yang kompetitif
            </p>
        </div>
        
        <div class="rooms-grid">
            <?php if (count($kamarTersedia) > 0): ?>
                <?php foreach ($kamarTersedia as $kamar): ?>
                <div class="room-card scroll-animate">
                    <div class="room-card-image">
                        <i class="fas fa-bed" ></i>
                        <span class="room-card-badge badge-success">Tersedia</span>
                    </div>
                    <div class="room-card-body">
                        <h3>Kamar <?= htmlspecialchars($kamar['no_kamar']) ?></h3>
                        <div class="room-card-type"><?= htmlspecialchars($kamar['tipe']) ?></div>
                        <div class="room-card-price">
                            <?= formatRupiah($kamar['tarif']) ?>
                            <span>/bulan</span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state" style="grid-column: 1/-1;">
                    <div class="empty-icon"><i class="fas fa-door-closed"></i></div>
                    <h3>Semua Kamar Terisi</h3>
                    <p>Saat ini semua kamar sedang terisi. Silakan hubungi kami untuk waiting list.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ============================================
     FITUR & KEUNGGULAN
     ============================================ -->
<section class="section about-section" id="fitur">
    <div class="section-container">
        <div class="section-header scroll-animate">
            <span class="section-tag">Fitur & Keunggulan</span>
            <h2 class="section-title">Mengapa Memilih Kami?</h2>
            <p class="section-subtitle">
                Fasilitas dan layanan terbaik untuk kenyamanan Anda
            </p>
        </div>
        
        <div class="features-grid">
            <div class="feature-card scroll-animate">
                <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                <h3>Keamanan 24 Jam</h3>
                <p>Sistem keamanan terjamin dengan pengawasan CCTV dan penjaga 24 jam non-stop</p>
            </div>
            <div class="feature-card scroll-animate">
                <div class="feature-icon"><i class="fas fa-wifi"></i></div>
                <h3>WiFi Super Cepat</h3>
                <p>Koneksi internet berkecepatan tinggi untuk mendukung aktivitas online Anda</p>
            </div>
            <div class="feature-card scroll-animate">
                <div class="feature-icon"><i class="fas fa-car"></i></div>
                <h3>Parkir Luas</h3>
                <p>Area parkir yang luas dan aman untuk kendaraan roda dua maupun empat</p>
            </div>
            <div class="feature-card scroll-animate">
                <div class="feature-icon"><i class="fas fa-broom"></i></div>
                <h3>Kebersihan Terjaga</h3>
                <p>Pembersihan area umum rutin dan laundry area yang bersih dan nyaman</p>
            </div>
            <div class="feature-card scroll-animate">
                <div class="feature-icon"><i class="fas fa-map-marker-alt"></i></div>
                <h3>Lokasi Strategis</h3>
                <p>Dekat dengan pusat kota, kampus, perkantoran, dan fasilitas umum lainnya</p>
            </div>
            <div class="feature-card scroll-animate">
                <div class="feature-icon"><i class="fas fa-laptop"></i></div>
                <h3>Sistem Online</h3>
                <p>Kelola pembayaran dan ajukan keluhan secara online melalui website</p>
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     GALERI
     ============================================ -->
<section class="section galeri-section" id="galeri">
    <div class="section-container">
        <div class="section-header scroll-animate">
            <span class="section-tag">Galeri</span>
            <h2 class="section-title">Suasana Kost Kami</h2>
            <p class="section-subtitle">Lihat langsung fasilitas dan suasana kost yang nyaman</p>
        </div>
        
        <div class="galeri-grid scroll-animate">
            <div class="galeri-item">
                <div style="width:100%;height:100%;background:linear-gradient(135deg, rgba(27, 67, 44, 0.45), rgba(133, 155, 140, 0.5));display:flex;align-items:center;justify-content:center;">
                    <i class="fas fa-bed" style="font-size:3rem;color:rgba(255,255,255,0.3);"></i>
                </div>
                <div class="galeri-overlay"><span>Kamar Tidur</span></div>
            </div>
            <div class="galeri-item">
                <div style="width:100%;height:100%;background:linear-gradient(135deg, rgba(133, 155, 140, 0.5), rgba(74, 110, 85, 0.45));display:flex;align-items:center;justify-content:center;">
                    <i class="fas fa-couch" style="font-size:3rem;color:rgba(255,255,255,0.3);"></i>
                </div>
                <div class="galeri-overlay"><span>Ruang Tamu</span></div>
            </div>
            <div class="galeri-item">
                <div style="width:100%;height:100%;background:linear-gradient(135deg, rgba(42, 111, 120, 0.4), rgba(133, 155, 140, 0.4));display:flex;align-items:center;justify-content:center;">
                    <i class="fas fa-shower" style="font-size:3rem;color:rgba(255,255,255,0.3);"></i>
                </div>
                <div class="galeri-overlay"><span>Kamar Mandi</span></div>
            </div>
            <div class="galeri-item">
                <div style="width:100%;height:100%;background:linear-gradient(135deg, rgba(200, 116, 75, 0.45), rgba(212, 139, 56, 0.45));display:flex;align-items:center;justify-content:center;">
                    <i class="fas fa-utensils" style="font-size:3rem;color:rgba(255,255,255,0.3);"></i>
                </div>
                <div class="galeri-overlay"><span>Dapur Bersama</span></div>
            </div>
            <div class="galeri-item">
                <div style="width:100%;height:100%;background:linear-gradient(135deg, rgba(22, 56, 36, 0.5), rgba(45, 94, 62, 0.45));display:flex;align-items:center;justify-content:center;">
                    <i class="fas fa-car" style="font-size:3rem;color:rgba(255,255,255,0.3);"></i>
                </div>
                <div class="galeri-overlay"><span>Area Parkir</span></div>
            </div>
            <div class="galeri-item">
                <div style="width:100%;height:100%;background:linear-gradient(135deg, rgba(133, 155, 140, 0.6), rgba(22, 56, 36, 0.5));display:flex;align-items:center;justify-content:center;">
                    <i class="fas fa-building" style="font-size:3rem;color:rgba(255,255,255,0.3);"></i>
                </div>
                <div class="galeri-overlay"><span>Tampak Depan</span></div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     KONTAK
     ============================================ -->
<section class="section" id="kontak">
    <div class="section-container">
        <div class="section-header scroll-animate">
            <span class="section-tag">Kontak</span>
            <h2 class="section-title">Hubungi Kami</h2>
            <p class="section-subtitle">Jangan ragu untuk menghubungi kami jika ada pertanyaan</p>
        </div>
        
        <div class="kontak-grid scroll-animate">
            <div class="kontak-info">
                <div class="kontak-item">
                    <div class="kontak-icon"><i class="fas fa-map-marker-alt"></i></div>
                    <div>
                        <h4>Alamat</h4>
                        <p>Jalan Telang Indah VI, Perumahan Telang Indah, Telang<br>Kec. Kamal, Kab. Bangkalan, Jawa Timur 69162</p>
                    </div>
                </div>
                <div class="kontak-item">
                    <div class="kontak-icon"><i class="fas fa-phone"></i></div>
                    <div>
                        <h4>Telepon</h4>
                        <p><a href="tel:089668069658" style="color:inherit;text-decoration:none;">0896-6806-9658</a></p>
                    </div>
                </div>
                <div class="kontak-item">
                    <div class="kontak-icon"><i class="fas fa-envelope"></i></div>
                    <div>
                        <h4>Email</h4>
                        <p>info@kostmanager.com</p>
                    </div>
                </div>
                <div class="kontak-item">
                    <div class="kontak-icon"><i class="fab fa-whatsapp"></i></div>
                    <div>
                        <h4>WhatsApp</h4>
                        <p><a href="https://wa.me/6289668069658" target="_blank" style="color:inherit;text-decoration:none;">0896-6806-9658</a></p>
                    </div>
                </div>
            </div>
            <div class="kontak-map">
                <iframe src="https://maps.google.com/maps?q=-7.127389,112.716306&hl=id&z=17&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     FOOTER
     ============================================ -->
<footer class="landing-footer">
    <div class="footer-content">
        <p class="footer-text">&copy; <?= date('Y') ?> Kost Putra Pandawa. All rights reserved.</p>
        <ul class="footer-links">
            <li><a href="#tentang">Tentang</a></li>
            <li><a href="#kamar">Kamar</a></li>
            <li><a href="#kontak">Kontak</a></li>
            <li><a href="<?= BASE_URL ?>/auth/login.php">Login</a></li>
        </ul>
    </div>
</footer>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>


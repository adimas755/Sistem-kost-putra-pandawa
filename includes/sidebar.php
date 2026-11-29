<?php
$role = $_SESSION['role'] ?? '';
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo">Kost Putra Pandawa</div>
        <div class="logo-sub">Sistem Informasi Kost</div>
    </div>
    
    <nav class="sidebar-nav">
        <?php if ($role === 'admin'): ?>
        <!-- MENU ADMIN / PENGELOLA -->
        <div class="nav-label">Menu Utama</div>
        <a href="<?= BASE_URL ?>/admin/dashboard.php" class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-th-large"></i></span>
            Dashboard
        </a>
        
        <div class="nav-label">Kelola Data</div>
        <a href="<?= BASE_URL ?>/admin/kamar.php" class="nav-item <?= $currentPage === 'kamar' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-door-open"></i></span>
            Data Kamar
        </a>
        <a href="<?= BASE_URL ?>/admin/penghuni.php" class="nav-item <?= $currentPage === 'penghuni' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-users"></i></span>
            Data Penghuni
        </a>
        
        <div class="nav-label">Keuangan</div>
        <a href="<?= BASE_URL ?>/admin/tagihan.php" class="nav-item <?= $currentPage === 'tagihan' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-file-invoice"></i></span>
            Tagihan
        </a>
        <a href="<?= BASE_URL ?>/admin/pembayaran.php" class="nav-item <?= $currentPage === 'pembayaran' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-money-bill-wave"></i></span>
            Pembayaran
        </a>
        <a href="<?= BASE_URL ?>/admin/tunggakan.php" class="nav-item <?= $currentPage === 'tunggakan' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-exclamation-triangle"></i></span>
            Tunggakan
        </a>
        <a href="<?= BASE_URL ?>/admin/rekap.php" class="nav-item <?= $currentPage === 'rekap' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-chart-bar"></i></span>
            Rekap Keuangan
        </a>
        
        <div class="nav-label">Lainnya</div>
        <a href="<?= BASE_URL ?>/admin/keluhan.php" class="nav-item <?= $currentPage === 'keluhan' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-comment-dots"></i></span>
            Keluhan
        </a>
        <a href="<?= BASE_URL ?>/admin/pengajuan_pindah.php" class="nav-item <?= $currentPage === 'pengajuan_pindah' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-exchange-alt"></i></span>
            Pengajuan Pindah
        </a>
        
        <?php elseif ($role === 'penghuni'): ?>
        <!-- MENU PENGHUNI -->
        <div class="nav-label">Menu Utama</div>
        <a href="<?= BASE_URL ?>/penghuni/dashboard.php" class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-th-large"></i></span>
            Dashboard
        </a>
        
        <div class="nav-label">Informasi</div>
        <a href="<?= BASE_URL ?>/penghuni/kamar.php" class="nav-item <?= $currentPage === 'kamar' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-door-open"></i></span>
            Data Kamar
        </a>
        <a href="<?= BASE_URL ?>/penghuni/tagihan.php" class="nav-item <?= $currentPage === 'tagihan' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-file-invoice"></i></span>
            Tagihan Saya
        </a>
        <a href="<?= BASE_URL ?>/penghuni/pembayaran.php" class="nav-item <?= $currentPage === 'pembayaran' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-money-bill-wave"></i></span>
            Riwayat Pembayaran
        </a>
        <a href="<?= BASE_URL ?>/penghuni/tunggakan.php" class="nav-item <?= $currentPage === 'tunggakan' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-exclamation-triangle"></i></span>
            Tunggakan
        </a>
        
        <div class="nav-label">Layanan</div>
        <a href="<?= BASE_URL ?>/penghuni/keluhan.php" class="nav-item <?= $currentPage === 'keluhan' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-comment-dots"></i></span>
            Keluhan
        </a>
        <a href="<?= BASE_URL ?>/penghuni/pengajuan_pindah.php" class="nav-item <?= $currentPage === 'pengajuan_pindah' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fas fa-exchange-alt"></i></span>
            Pindah Kamar
        </a>
        <?php endif; ?>
    </nav>
    
    <div class="sidebar-footer">
        <a href="<?= BASE_URL ?>/auth/logout.php" class="nav-item">
            <span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span>
            Logout
        </a>
    </div>
</aside>

<!-- Sidebar Overlay (Mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Main Content -->
<div class="main-content">
    <!-- Topbar -->
    <header class="topbar">
        <div class="topbar-left">
            <button type="button" class="hamburger" id="hamburger" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <h1><?= htmlspecialchars($pageTitle) ?></h1>
        </div>
        <div class="topbar-right">
            <div class="topbar-user">
                <div class="user-avatar">
                    <?= strtoupper(substr($_SESSION['nama'] ?? 'U', 0, 1)) ?>
                </div>
                <div class="user-info">
                    <div class="user-name"><?= htmlspecialchars($_SESSION['nama'] ?? 'User') ?></div>
                    <div class="user-role"><?= ucfirst($_SESSION['role'] ?? '') ?></div>
                </div>
            </div>
        </div>
    </header>
    
    
<!-- Hamburger toggle script -->
<script>
function toggleSidebar() {
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebarOverlay');
    if (sidebar) {
        sidebar.classList.toggle('open');
    }
    if (overlay) {
        overlay.classList.toggle('open');
    }
}

function closeSidebar() {
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebarOverlay');
    if (sidebar) sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('open');
}

// Also bind overlay click to close
document.addEventListener('DOMContentLoaded', function() {
    var overlay = document.getElementById('sidebarOverlay');
    if (overlay) {
        overlay.onclick = function() { closeSidebar(); };
    }
});
</script>
    <div class="content-area">
        <?php
        // Show flash message
        $flash = getFlash();
        if ($flash):
        ?>
        <div class="toast-container">
            <div class="toast toast-<?= $flash['type'] ?>" id="flashToast">
                <span class="toast-icon">
                    <?php if ($flash['type'] === 'success'): ?>✓<?php elseif ($flash['type'] === 'danger'): ?>✕<?php else: ?>ℹ<?php endif; ?>
                </span>
                <span class="toast-message"><?= $flash['message'] ?></span>
                <button class="toast-close" onclick="this.parentElement.remove()">✕</button>
            </div>
        </div>
        <?php endif; ?>

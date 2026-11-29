<?php
// ============================================
// HELPER FUNCTIONS
// ============================================

/**
 * Format angka ke format Rupiah
 */
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Format tanggal ke format Indonesia
 */
function formatTanggal($tanggal) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $date = new DateTime($tanggal);
    return $date->format('d') . ' ' . $bulan[(int)$date->format('m')] . ' ' . $date->format('Y');
}

/**
 * Sanitasi input
 */
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Redirect ke URL
 */
function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit();
}

/**
 * Set flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get dan hapus flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Cek apakah user sudah login
 */
function cekLogin() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        header("Location: " . BASE_URL . "/auth/login.php");
        exit();
    }
}

/**
 * Cek role user
 */
function cekRole($role) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
        setFlash('danger', 'Akses ditolak! Anda tidak memiliki izin untuk mengakses fungsi tersebut.');
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'penghuni') {
            header("Location: " . BASE_URL . "/penghuni/dashboard.php");
        } else if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
            header("Location: " . BASE_URL . "/admin/dashboard.php");
        } else {
            header("Location: " . BASE_URL . "/auth/login.php");
        }
        exit();
    }
}

/**
 * Hitung lama hari tunggakan dari jatuh tempo
 */
function hitungLamaHari($jatuh_tempo) {
    $now = new DateTime();
    $tempo = new DateTime($jatuh_tempo);
    if ($now > $tempo) {
        $diff = $now->diff($tempo);
        return $diff->days;
    }
    return 0;
}

/**
 * Generate badge status HTML
 */
function badgeStatus($status) {
    $class = '';
    switch (strtolower($status)) {
        case 'tersedia':
        case 'lunas':
        case 'aktif':
        case 'selesai':
        case 'disetujui':
            $class = 'badge-success';
            break;
        case 'terisi':
        case 'pending':
        case 'baru':
        case 'belum bayar':
            $class = 'badge-warning';
            break;
        case 'maintenance':
        case 'ditolak':
        case 'gagal':
        case 'nonaktif':
            $class = 'badge-danger';
            break;
        case 'diproses':
            $class = 'badge-info';
            break;
        default:
            $class = 'badge-secondary';
    }
    return '<span class="badge ' . $class . '">' . ucfirst($status) . '</span>';
}

/**
 * Get current page name for sidebar active state
 */
function isActive($page) {
    $current = basename($_SERVER['PHP_SELF'], '.php');
    return ($current === $page) ? 'active' : '';
}

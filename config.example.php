<?php
// ============================================
// KONFIGURASI DATABASE & APLIKASI
// Salin file ini menjadi config.php lalu isi sesuai lingkungan Anda.
// JANGAN commit config.php ke GitHub.
// ============================================

session_start();
date_default_timezone_set('Asia/Jakarta');

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'db_kost');
define('DB_USER', 'root');
define('DB_PASS', '');

// Base URL - Otomatis menyesuaikan apakah di localhost atau di hosting (InfinityFree)
if (!defined('BASE_URL')) {
    $currentDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if (in_array(basename($currentDir), ['admin', 'penghuni', 'api', 'auth', 'includes'])) {
        $base = dirname($currentDir);
    } else {
        $base = $currentDir;
    }
    $base = ($base === '/' || $base === '\\' || $base === '.') ? '' : rtrim($base, '/');
    define('BASE_URL', $base);
}

// Midtrans Configuration
define('MIDTRANS_CLIENT_KEY', 'ISI_CLIENT_KEY_MIDTRANS_SANDBOX');
define('MIDTRANS_SERVER_KEY', 'ISI_SERVER_KEY_MIDTRANS_SANDBOX');
define('MIDTRANS_IS_PRODUCTION', false); // Set to true only when using Live Production keys
define('MIDTRANS_SNAP_JS', MIDTRANS_IS_PRODUCTION 
    ? 'https://app.midtrans.com/snap/snap.js' 
    : 'https://app.sandbox.midtrans.com/snap/snap.js');
define('MIDTRANS_API_URL', MIDTRANS_IS_PRODUCTION 
    ? 'https://app.midtrans.com/snap/v1/transactions' 
    : 'https://app.sandbox.midtrans.com/snap/v1/transactions');

// Koneksi Database PDO
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
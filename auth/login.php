<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: " . BASE_URL . "/admin/dashboard.php");
    } else {
        header("Location: " . BASE_URL . "/penghuni/dashboard.php");
    }
    exit();
}

$error = '';

/**
 * Verifikasi password (hash bcrypt/argon atau legacy plaintext) dan rehash jika diperlukan.
 */
function verifyAndUpgradePassword(PDO $pdo, string $table, string $idColumn, $userId, string $storedPassword, string $inputPassword): bool {
    if ($storedPassword === '') {
        return false;
    }

    $info = password_get_info($storedPassword);
    if (!empty($info['algo'])) {
        if (!password_verify($inputPassword, $storedPassword)) {
            return false;
        }
        if (password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
            $newHash = password_hash($inputPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE {$table} SET password = ? WHERE {$idColumn} = ?");
            $stmt->execute([$newHash, $userId]);
        }
        return true;
    }

    // Kompatibilitas data lama: password tersimpan bukan hash
    if (hash_equals($storedPassword, $inputPassword)) {
        $newHash = password_hash($inputPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE {$table} SET password = ? WHERE {$idColumn} = ?");
        $stmt->execute([$newHash, $userId]);
        return true;
    }

    return false;
}

// Proses Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi!';
    } else {
        // Cek di tabel pengelola dulu (admin)
        $stmt = $pdo->prepare("SELECT * FROM pengelola WHERE LOWER(username) = LOWER(?)");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        $validAdmin = false;
        if ($user) {
            $validAdmin = verifyAndUpgradePassword(
                $pdo,
                'pengelola',
                'id_pengelola',
                $user['id_pengelola'],
                (string)$user['password'],
                $password
            );
        }
        
        if ($validAdmin) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id_pengelola'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = 'admin';
            $_SESSION['username'] = $user['username'];
            
            header("Location: " . BASE_URL . "/admin/dashboard.php");
            exit();
        }
        
        // Cek di tabel penghuni
        $stmt = $pdo->prepare("SELECT * FROM penghuni WHERE LOWER(username) = LOWER(?)");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        $validPenghuni = false;
        if ($user) {
            $validPenghuni = verifyAndUpgradePassword(
                $pdo,
                'penghuni',
                'id_penghuni',
                $user['id_penghuni'],
                (string)$user['password'],
                $password
            );
        }
        
        if ($validPenghuni) {
            if ($user['status'] !== 'aktif') {
                $error = 'Akun Anda tidak aktif. Hubungi pengelola kost.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id_penghuni'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['role'] = 'penghuni';
                $_SESSION['username'] = $user['username'];
                $_SESSION['id_kamar'] = $user['id_kamar'];
                
                header("Location: " . BASE_URL . "/penghuni/dashboard.php");
                exit();
            }
        } else if (empty($error)) {
            $error = 'Username atau password salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Login - Sistem Informasi Manajemen Kost">
    <title>Login - Kost Putra Pandawa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=4">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css?v=4">
</head>
<body >

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">
            <h1>Kost Putra Pandawa</h1>
            <p>Masuk ke akun Anda</p>
        </div>
        
        <?php if (!empty($error)): ?>
        <div class="auth-error">
            <span class="error-icon"><i class="fas fa-exclamation-circle"></i></span>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>
        
        <form class="auth-form" method="POST" action="">
            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input type="text" class="form-control" id="username" name="username" 
                       placeholder="Masukkan username" 
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" 
                       required autocomplete="username">
                <span class="input-icon"><i class="fas fa-user"></i></span>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" class="form-control" id="password" name="password" 
                       placeholder="Masukkan password" 
                       required autocomplete="current-password">
                <span class="input-icon"><i class="fas fa-lock"></i></span>
            </div>
            
            <button type="submit" class="auth-btn">
                <i class="fas fa-sign-in-alt"></i>&nbsp; Masuk
            </button>
        </form>
        
        <div class="auth-footer">
            <a href="<?= BASE_URL ?>/"><i class="fas fa-arrow-left"></i> Kembali ke Beranda</a>
        </div>
    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>



<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin();

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? '';

try {
    switch ($aksi) {
        case 'tambah':
            // Penghuni mengajukan keluhan
            cekRole('penghuni');
            $id_penghuni = (int)$_SESSION['user_id'];
            $isi_keluhan = trim($_POST['isi_keluhan'] ?? '');

            // Validasi Isi Keluhan
            if (empty($isi_keluhan)) {
                setFlash('danger', 'Isi keluhan wajib diisi dan tidak boleh hanya berisi spasi.');
                redirect('/penghuni/keluhan.php');
            }
            if (mb_strlen($isi_keluhan) > 1000) {
                setFlash('danger', 'Isi keluhan terlalu panjang (maksimal 1000 karakter).');
                redirect('/penghuni/keluhan.php');
            }

            $stmt = $pdo->prepare("INSERT INTO keluhan (id_penghuni, tgl_keluhan, isi_keluhan, status) VALUES (?, CURDATE(), ?, 'baru')");
            $stmt->execute([$id_penghuni, $isi_keluhan]);

            setFlash('success', "Keluhan berhasil diajukan! Pengelola kost akan segera menindaklanjuti.");
            redirect('/penghuni/keluhan.php');
            break;

        case 'update_status':
            // Admin update status keluhan
            cekRole('admin');
            $id_keluhan = (int)($_POST['id_keluhan'] ?? 0);
            $status = trim($_POST['status'] ?? '');
            $id_pengelola = (int)$_SESSION['user_id'];

            if ($id_keluhan <= 0) {
                setFlash('danger', 'ID keluhan tidak valid.');
                redirect('/admin/keluhan.php');
            }

            if (!in_array($status, ['baru', 'diproses', 'selesai'])) {
                setFlash('danger', 'Status keluhan tidak valid.');
                redirect('/admin/keluhan.php');
            }

            $stmt = $pdo->prepare("UPDATE keluhan SET status = ?, id_pengelola = ? WHERE id_keluhan = ?");
            $stmt->execute([$status, $id_pengelola, $id_keluhan]);

            setFlash('success', "Status keluhan berhasil diperbarui menjadi '" . htmlspecialchars($status) . "'!");
            redirect('/admin/keluhan.php');
            break;

        default:
            setFlash('danger', 'Aksi tidak valid.');
            if (isset($_SESSION['role']) && $_SESSION['role'] === 'penghuni') {
                redirect('/penghuni/keluhan.php');
            } else {
                redirect('/admin/keluhan.php');
            }
            break;
    }
} catch (PDOException $e) {
    setFlash('danger', 'Terjadi kesalahan sistem saat memproses keluhan.');
    redirect('/admin/keluhan.php');
} catch (Throwable $e) {
    setFlash('danger', 'Terjadi kesalahan: ' . htmlspecialchars($e->getMessage()));
    redirect('/admin/keluhan.php');
}

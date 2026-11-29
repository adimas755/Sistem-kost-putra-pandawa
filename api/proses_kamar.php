<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin(); 
cekRole('admin');

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? '';

try {
    switch ($aksi) {
        case 'tambah':
            $no_kamar = trim($_POST['no_kamar'] ?? '');
            $tipe = trim($_POST['tipe'] ?? '');
            $status = trim($_POST['status'] ?? 'tersedia');
            $tarif_raw = $_POST['tarif'] ?? null;

            // Validasi Nomor Kamar
            if (empty($no_kamar)) {
                setFlash('danger', 'Nomor kamar wajib diisi dan tidak boleh hanya berisi spasi.');
                redirect('/admin/kamar.php');
            }
            if (mb_strlen($no_kamar) > 10) {
                setFlash('danger', 'Nomor kamar maksimal 10 karakter sesuai batas sistem.');
                redirect('/admin/kamar.php');
            }

            // Validasi Tipe
            if (empty($tipe)) {
                setFlash('danger', 'Tipe kamar wajib dipilih.');
                redirect('/admin/kamar.php');
            }

            // Validasi Tarif (TC15: Bilangan bulat > 0)
            if (!is_numeric($tarif_raw) || (int)$tarif_raw <= 0 || (int)$tarif_raw != $tarif_raw) {
                setFlash('danger', 'Tarif kamar harus berupa bilangan bulat positif lebih dari 0.');
                redirect('/admin/kamar.php');
            }
            $tarif = (int)$tarif_raw;

            // Validasi Status
            $validStatus = ['tersedia', 'maintenance'];
            if (!in_array($status, $validStatus)) {
                $status = 'tersedia';
            }

            // Cek Duplikat Nomor Kamar (TC16)
            $stmtCek = $pdo->prepare("SELECT id_kamar FROM kamar WHERE LOWER(TRIM(no_kamar)) = LOWER(TRIM(?))");
            $stmtCek->execute([$no_kamar]);
            if ($stmtCek->fetch()) {
                setFlash('danger', "Nomor kamar '$no_kamar' sudah terdaftar. Silakan gunakan nomor kamar lain.");
                redirect('/admin/kamar.php');
            }

            $stmt = $pdo->prepare("INSERT INTO kamar (no_kamar, tipe, tarif, status) VALUES (?, ?, ?, ?)");
            $stmt->execute([$no_kamar, $tipe, $tarif, $status]);

            setFlash('success', "Kamar $no_kamar berhasil ditambahkan!");
            break;

        case 'edit':
            $id = (int)($_POST['id_kamar'] ?? 0);
            $no_kamar = trim($_POST['no_kamar'] ?? '');
            $tipe = trim($_POST['tipe'] ?? '');
            $status = trim($_POST['status'] ?? 'tersedia');
            $tarif_raw = $_POST['tarif'] ?? null;

            if ($id <= 0) {
                setFlash('danger', 'ID kamar tidak valid.');
                redirect('/admin/kamar.php');
            }

            // Cek keberadaan kamar
            $stmtKamar = $pdo->prepare("SELECT * FROM kamar WHERE id_kamar = ?");
            $stmtKamar->execute([$id]);
            $kamarLama = $stmtKamar->fetch();
            if (!$kamarLama) {
                setFlash('danger', 'Data kamar tidak ditemukan.');
                redirect('/admin/kamar.php');
            }

            // Validasi Nomor Kamar
            if (empty($no_kamar)) {
                setFlash('danger', 'Nomor kamar wajib diisi dan tidak boleh hanya berisi spasi.');
                redirect('/admin/kamar.php');
            }
            if (mb_strlen($no_kamar) > 10) {
                setFlash('danger', 'Nomor kamar maksimal 10 karakter sesuai batas sistem.');
                redirect('/admin/kamar.php');
            }

            // Validasi Tipe
            if (empty($tipe)) {
                setFlash('danger', 'Tipe kamar wajib dipilih.');
                redirect('/admin/kamar.php');
            }

            // Validasi Tarif (TC15: Bilangan bulat > 0)
            if (!is_numeric($tarif_raw) || (int)$tarif_raw <= 0 || (int)$tarif_raw != $tarif_raw) {
                setFlash('danger', 'Tarif kamar harus berupa bilangan bulat positif lebih dari 0.');
                redirect('/admin/kamar.php');
            }
            $tarif = (int)$tarif_raw;

            // Validasi status kamar: jika ada penghuni aktif, status tidak boleh diubah manual menjadi 'tersedia'
            $cekPenghuni = $pdo->prepare("SELECT COUNT(*) FROM penghuni WHERE id_kamar = ? AND status = 'aktif'");
            $cekPenghuni->execute([$id]);
            $hasActivePenghuni = ($cekPenghuni->fetchColumn() > 0);

            if ($hasActivePenghuni && $status === 'tersedia') {
                setFlash('danger', "Kamar $no_kamar masih memiliki penghuni aktif sehingga status tidak dapat diubah menjadi 'tersedia'.");
                redirect('/admin/kamar.php');
            }

            // Cek Duplikat Nomor Kamar pada kamar lain (TC16)
            $stmtCek = $pdo->prepare("SELECT id_kamar FROM kamar WHERE LOWER(TRIM(no_kamar)) = LOWER(TRIM(?)) AND id_kamar != ?");
            $stmtCek->execute([$no_kamar, $id]);
            if ($stmtCek->fetch()) {
                setFlash('danger', "Nomor kamar '$no_kamar' sudah digunakan pada kamar lain. Silakan pilih nomor lain.");
                redirect('/admin/kamar.php');
            }

            $stmt = $pdo->prepare("UPDATE kamar SET no_kamar = ?, tipe = ?, tarif = ?, status = ? WHERE id_kamar = ?");
            $stmt->execute([$no_kamar, $tipe, $tarif, $status, $id]);

            setFlash('success', "Kamar $no_kamar berhasil diperbarui!");
            break;

        case 'hapus':
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) {
                setFlash('danger', 'ID kamar tidak valid.');
                redirect('/admin/kamar.php');
            }

            $stmt = $pdo->prepare("SELECT * FROM kamar WHERE id_kamar = ?");
            $stmt->execute([$id]);
            $kamar = $stmt->fetch();

            if (!$kamar) {
                setFlash('danger', 'Kamar tidak ditemukan.');
                redirect('/admin/kamar.php');
            }

            // Cek apakah kamar terisi atau memiliki penghuni aktif
            $cekAktif = $pdo->prepare("SELECT COUNT(*) FROM penghuni WHERE id_kamar = ? AND status = 'aktif'");
            $cekAktif->execute([$id]);
            if ($kamar['status'] === 'terisi' || $cekAktif->fetchColumn() > 0) {
                setFlash('danger', "Kamar " . htmlspecialchars($kamar['no_kamar']) . " tidak dapat dihapus karena masih terisi atau memiliki penghuni aktif.");
                redirect('/admin/kamar.php');
            }

            // Cek apakah ada riwayat penghuni atau pengajuan pindah
            $cekHistori = $pdo->prepare("SELECT COUNT(*) FROM penghuni WHERE id_kamar = ?");
            $cekHistori->execute([$id]);
            if ($cekHistori->fetchColumn() > 0) {
                setFlash('warning', "Kamar " . htmlspecialchars($kamar['no_kamar']) . " memiliki data riwayat penghuni. Untuk keamanan data, kamar tidak dapat dihapus.");
                redirect('/admin/kamar.php');
            }

            $stmtDel = $pdo->prepare("DELETE FROM kamar WHERE id_kamar = ?");
            $stmtDel->execute([$id]);

            setFlash('success', "Kamar " . htmlspecialchars($kamar['no_kamar']) . " berhasil dihapus!");
            break;

        default:
            setFlash('danger', 'Aksi tidak valid.');
            break;
    }
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        setFlash('danger', 'Data kamar tidak dapat diproses karena terhubung dengan data lain atau nomor kamar duplikat.');
    } else {
        setFlash('danger', 'Terjadi kesalahan sistem saat memproses data kamar.');
    }
} catch (Throwable $e) {
    setFlash('danger', 'Terjadi kesalahan: ' . htmlspecialchars($e->getMessage()));
}

redirect('/admin/kamar.php');

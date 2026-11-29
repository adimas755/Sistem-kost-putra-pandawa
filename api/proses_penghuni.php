<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin(); 
cekRole('admin');

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? '';

try {
    switch ($aksi) {
        case 'tambah':
            $nama = trim($_POST['nama'] ?? '');
            $id_kamar = (int)($_POST['id_kamar'] ?? 0);
            $no_hp = trim($_POST['no_hp'] ?? '');
            $no_ktp = trim($_POST['no_ktp'] ?? '');
            $tgl_masuk = trim($_POST['tgl_masuk'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password_raw = $_POST['password'] ?? '';

            // Simpan data form sementara jika ada kegagalan validasi
            $_SESSION['form_penghuni'] = [
                'nama' => $nama,
                'id_kamar' => $id_kamar,
                'no_hp' => $no_hp,
                'no_ktp' => $no_ktp,
                'tgl_masuk' => $tgl_masuk,
                'username' => $username
            ];

            // 1. Validasi Nama Lengkap
            if (empty($nama)) {
                setFlash('danger', 'Nama lengkap penghuni wajib diisi dan tidak boleh hanya berisi spasi.');
                redirect('/admin/penghuni.php');
            }
            if (mb_strlen($nama) > 100) {
                setFlash('danger', 'Nama lengkap maksimal 100 karakter.');
                redirect('/admin/penghuni.php');
            }

            // 2. Validasi Pemilihan Kamar & Ketersediaan
            if ($id_kamar <= 0) {
                setFlash('danger', 'Kamar wajib dipilih.');
                redirect('/admin/penghuni.php');
            }
            $stmtKamar = $pdo->prepare("SELECT * FROM kamar WHERE id_kamar = ?");
            $stmtKamar->execute([$id_kamar]);
            $kamar = $stmtKamar->fetch();
            if (!$kamar) {
                setFlash('danger', 'Kamar yang dipilih tidak ditemukan.');
                redirect('/admin/penghuni.php');
            }
            if ($kamar['status'] !== 'tersedia') {
                setFlash('danger', "Kamar " . htmlspecialchars($kamar['no_kamar']) . " saat ini berstatus '" . htmlspecialchars($kamar['status']) . "' dan tidak dapat ditempati penghuni baru.");
                redirect('/admin/penghuni.php');
            }

            // 3. Validasi No. HP (TC20: angka, boleh diawali + atau 0/62, panjang 10-15 digit)
            if (!empty($no_hp)) {
                if (!preg_match('/^(\+?[0-9]{10,15})$/', $no_hp)) {
                    setFlash('danger', 'Nomor HP tidak valid. Hanya boleh angka (boleh diawali +) dengan panjang 10 sampai 15 digit.');
                    redirect('/admin/penghuni.php');
                }
            } else {
                setFlash('danger', 'Nomor HP wajib diisi.');
                redirect('/admin/penghuni.php');
            }

            // 4. Validasi No. KTP (TC21: harus tepat 16 digit angka)
            if (!empty($no_ktp)) {
                if (!preg_match('/^[0-9]{16}$/', $no_ktp)) {
                    setFlash('danger', 'Nomor KTP harus tepat 16 digit angka.');
                    redirect('/admin/penghuni.php');
                }
            } else {
                setFlash('danger', 'Nomor KTP wajib diisi tepat 16 digit angka.');
                redirect('/admin/penghuni.php');
            }

            // 5. Validasi Tanggal Masuk
            if (empty($tgl_masuk) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_masuk) || strtotime($tgl_masuk) === false) {
                setFlash('danger', 'Tanggal masuk tidak valid.');
                redirect('/admin/penghuni.php');
            }

            // 6. Validasi Username & Password (TC24)
            if (empty($username)) {
                setFlash('danger', 'Username akun penghuni wajib diisi.');
                redirect('/admin/penghuni.php');
            }
            if (preg_match('/\s/', $username)) {
                setFlash('danger', 'Username tidak boleh mengandung spasi.');
                redirect('/admin/penghuni.php');
            }
            if (mb_strlen($username) > 50) {
                setFlash('danger', 'Username maksimal 50 karakter.');
                redirect('/admin/penghuni.php');
            }

            if (empty($password_raw) || mb_strlen($password_raw) < 6) {
                setFlash('danger', 'Password akun penghuni minimal 6 karakter.');
                redirect('/admin/penghuni.php');
            }

            // Cek Username Duplikat di tabel penghuni dan pengelola (TC24)
            $stmtCekUser = $pdo->prepare("SELECT id_penghuni FROM penghuni WHERE LOWER(username) = LOWER(?)");
            $stmtCekUser->execute([$username]);
            if ($stmtCekUser->fetch()) {
                setFlash('danger', 'Username sudah digunakan, silakan pilih username lain.');
                redirect('/admin/penghuni.php');
            }

            $stmtCekAdmin = $pdo->prepare("SELECT id_pengelola FROM pengelola WHERE LOWER(username) = LOWER(?)");
            $stmtCekAdmin->execute([$username]);
            if ($stmtCekAdmin->fetch()) {
                setFlash('danger', 'Username sudah digunakan, silakan pilih username lain.');
                redirect('/admin/penghuni.php');
            }

            $password_hashed = password_hash($password_raw, PASSWORD_DEFAULT);

            // Transaksi Database untuk sinkronisasi penghuni dan status kamar
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO penghuni (id_kamar, nama, no_hp, no_ktp, tgl_masuk, status, username, password) VALUES (?, ?, ?, ?, ?, 'aktif', ?, ?)");
            $stmt->execute([$id_kamar, $nama, $no_hp, $no_ktp, $tgl_masuk, $username, $password_hashed]);

            // Update status kamar jadi terisi
            $pdo->prepare("UPDATE kamar SET status = 'terisi' WHERE id_kamar = ?")->execute([$id_kamar]);

            $pdo->commit();

            // Bersihkan data form sementara karena sukses
            unset($_SESSION['form_penghuni']);

            setFlash('success', "Penghuni " . htmlspecialchars($nama) . " berhasil ditambahkan!");
            break;

        case 'edit':
            $id = (int)($_POST['id_penghuni'] ?? 0);
            $nama = trim($_POST['nama'] ?? '');
            $id_kamar = (int)($_POST['id_kamar'] ?? 0);
            $no_hp = trim($_POST['no_hp'] ?? '');
            $no_ktp = trim($_POST['no_ktp'] ?? '');
            $tgl_masuk = trim($_POST['tgl_masuk'] ?? '');
            $status = trim($_POST['status'] ?? 'aktif');
            $username = trim($_POST['username'] ?? '');

            if ($id <= 0) {
                setFlash('danger', 'ID penghuni tidak valid.');
                redirect('/admin/penghuni.php');
            }

            // Ambil data lama penghuni
            $stmtOld = $pdo->prepare("SELECT * FROM penghuni WHERE id_penghuni = ?");
            $stmtOld->execute([$id]);
            $oldPenghuni = $stmtOld->fetch();
            if (!$oldPenghuni) {
                setFlash('danger', 'Data penghuni tidak ditemukan.');
                redirect('/admin/penghuni.php');
            }
            $oldKamar = (int)$oldPenghuni['id_kamar'];

            // 1. Validasi Nama
            if (empty($nama)) {
                setFlash('danger', 'Nama lengkap penghuni wajib diisi.');
                redirect('/admin/penghuni.php');
            }
            if (mb_strlen($nama) > 100) {
                setFlash('danger', 'Nama lengkap maksimal 100 karakter.');
                redirect('/admin/penghuni.php');
            }

            // 2. Validasi No. HP
            if (!empty($no_hp) && !preg_match('/^(\+?[0-9]{10,15})$/', $no_hp)) {
                setFlash('danger', 'Nomor HP tidak valid. Hanya boleh angka (boleh diawali +) dengan panjang 10-15 digit.');
                redirect('/admin/penghuni.php');
            }

            // 3. Validasi No. KTP
            if (!empty($no_ktp) && !preg_match('/^[0-9]{16}$/', $no_ktp)) {
                setFlash('danger', 'Nomor KTP harus tepat 16 digit angka.');
                redirect('/admin/penghuni.php');
            }

            // 4. Validasi Tanggal Masuk
            if (empty($tgl_masuk) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_masuk) || strtotime($tgl_masuk) === false) {
                setFlash('danger', 'Tanggal masuk tidak valid.');
                redirect('/admin/penghuni.php');
            }

            // 5. Validasi Status
            if (!in_array($status, ['aktif', 'nonaktif'])) {
                $status = 'aktif';
            }

            // 6. Validasi Username Duplikat
            if (empty($username)) {
                setFlash('danger', 'Username wajib diisi.');
                redirect('/admin/penghuni.php');
            }
            $stmtCek = $pdo->prepare("SELECT id_penghuni FROM penghuni WHERE LOWER(username) = LOWER(?) AND id_penghuni != ?");
            $stmtCek->execute([$username, $id]);
            if ($stmtCek->fetch()) {
                setFlash('danger', 'Username sudah digunakan, silakan pilih username lain.');
                redirect('/admin/penghuni.php');
            }

            // 7. Validasi Pindah Kamar saat Edit
            if ($oldKamar !== $id_kamar) {
                $stmtNewKamar = $pdo->prepare("SELECT * FROM kamar WHERE id_kamar = ?");
                $stmtNewKamar->execute([$id_kamar]);
                $newKamar = $stmtNewKamar->fetch();
                if (!$newKamar) {
                    setFlash('danger', 'Kamar baru tidak ditemukan.');
                    redirect('/admin/penghuni.php');
                }
                if ($newKamar['status'] !== 'tersedia') {
                    setFlash('danger', "Kamar baru " . htmlspecialchars($newKamar['no_kamar']) . " saat ini berstatus '" . htmlspecialchars($newKamar['status']) . "' dan tidak tersedia.");
                    redirect('/admin/penghuni.php');
                }
            }

            $pdo->beginTransaction();

            // Update penghuni
            if (!empty($_POST['password'])) {
                $password_raw = $_POST['password'];
                if (mb_strlen($password_raw) < 6) {
                    $pdo->rollBack();
                    setFlash('danger', 'Password baru minimal 6 karakter.');
                    redirect('/admin/penghuni.php');
                }
                $password = password_hash($password_raw, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE penghuni SET id_kamar = ?, nama = ?, no_hp = ?, no_ktp = ?, tgl_masuk = ?, status = ?, username = ?, password = ? WHERE id_penghuni = ?");
                $stmt->execute([$id_kamar, $nama, $no_hp, $no_ktp, $tgl_masuk, $status, $username, $password, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE penghuni SET id_kamar = ?, nama = ?, no_hp = ?, no_ktp = ?, tgl_masuk = ?, status = ?, username = ? WHERE id_penghuni = ?");
                $stmt->execute([$id_kamar, $nama, $no_hp, $no_ktp, $tgl_masuk, $status, $username, $id]);
            }

            // Update status kamar jika kamar berganti
            if ($oldKamar !== $id_kamar) {
                // Cek apakah masih ada penghuni aktif lain di kamar lama
                $cekPenghuniLama = $pdo->prepare("SELECT COUNT(*) FROM penghuni WHERE id_kamar = ? AND status = 'aktif' AND id_penghuni != ?");
                $cekPenghuniLama->execute([$oldKamar, $id]);
                if ($cekPenghuniLama->fetchColumn() == 0) {
                    $pdo->prepare("UPDATE kamar SET status = 'tersedia' WHERE id_kamar = ?")->execute([$oldKamar]);
                }
                // Kamar baru jadi terisi jika status aktif
                if ($status === 'aktif') {
                    $pdo->prepare("UPDATE kamar SET status = 'terisi' WHERE id_kamar = ?")->execute([$id_kamar]);
                }
            }

            // Jika status penghuni diubah jadi nonaktif, bebaskan kamar jika tidak ada penghuni aktif lain
            if ($status === 'nonaktif') {
                $cekPenghuni = $pdo->prepare("SELECT COUNT(*) FROM penghuni WHERE id_kamar = ? AND status = 'aktif' AND id_penghuni != ?");
                $cekPenghuni->execute([$id_kamar, $id]);
                if ($cekPenghuni->fetchColumn() == 0) {
                    $pdo->prepare("UPDATE kamar SET status = 'tersedia' WHERE id_kamar = ?")->execute([$id_kamar]);
                }
            } else if ($status === 'aktif') {
                $pdo->prepare("UPDATE kamar SET status = 'terisi' WHERE id_kamar = ?")->execute([$id_kamar]);
            }

            $pdo->commit();

            setFlash('success', "Data penghuni " . htmlspecialchars($nama) . " berhasil diperbarui!");
            break;

        case 'hapus':
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) {
                setFlash('danger', 'ID penghuni tidak valid.');
                redirect('/admin/penghuni.php');
            }

            // Ambil data penghuni
            $stmt = $pdo->prepare("SELECT nama, id_kamar FROM penghuni WHERE id_penghuni = ?");
            $stmt->execute([$id]);
            $penghuni = $stmt->fetch();

            if (!$penghuni) {
                setFlash('danger', 'Data penghuni tidak ditemukan.');
                redirect('/admin/penghuni.php');
            }

            // Cek apakah penghuni masih memiliki tagihan yang belum lunas
            $cekTagihan = $pdo->prepare("SELECT COUNT(*) FROM tagihan WHERE id_penghuni = ? AND status != 'lunas'");
            $cekTagihan->execute([$id]);
            if ($cekTagihan->fetchColumn() > 0) {
                setFlash('danger', "Penghuni " . htmlspecialchars($penghuni['nama']) . " tidak dapat dihapus karena masih memiliki tagihan yang belum lunas.");
                redirect('/admin/penghuni.php');
            }

            $pdo->beginTransaction();

            $id_kamar = (int)$penghuni['id_kamar'];

            // Hapus penghuni
            $pdo->prepare("DELETE FROM penghuni WHERE id_penghuni = ?")->execute([$id]);

            // Update status kamar jika tidak ada penghuni aktif lain
            $cekKamar = $pdo->prepare("SELECT COUNT(*) FROM penghuni WHERE id_kamar = ? AND status = 'aktif'");
            $cekKamar->execute([$id_kamar]);
            if ($cekKamar->fetchColumn() == 0) {
                $pdo->prepare("UPDATE kamar SET status = 'tersedia' WHERE id_kamar = ?")->execute([$id_kamar]);
            }

            $pdo->commit();

            setFlash('success', "Penghuni " . htmlspecialchars($penghuni['nama']) . " berhasil dihapus!");
            break;

        default:
            setFlash('danger', 'Aksi tidak valid.');
            break;
    }
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() == 23000) {
        setFlash('danger', 'Username sudah digunakan, silakan pilih username lain.');
    } else {
        setFlash('danger', 'Terjadi kesalahan sistem saat memproses data penghuni.');
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('danger', 'Terjadi kesalahan: ' . htmlspecialchars($e->getMessage()));
}

redirect('/admin/penghuni.php');

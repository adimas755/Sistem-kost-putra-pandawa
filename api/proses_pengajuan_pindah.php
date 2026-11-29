<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin();

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? '';

try {
    switch ($aksi) {
        case 'ajukan':
            cekRole('penghuni');
            $id_penghuni = (int)$_SESSION['user_id'];
            $id_kamar = (int)($_POST['id_kamar'] ?? 0);
            $alasan = trim($_POST['alasan'] ?? '');

            // 1. Validasi Alasan
            if (empty($alasan)) {
                setFlash('danger', 'Alasan pindah kamar wajib diisi dan tidak boleh hanya berisi spasi.');
                redirect('/penghuni/pengajuan_pindah.php');
            }
            if (mb_strlen($alasan) > 500) {
                setFlash('danger', 'Alasan pindah kamar maksimal 500 karakter.');
                redirect('/penghuni/pengajuan_pindah.php');
            }

            // 2. Validasi Kamar Tujuan
            if ($id_kamar <= 0) {
                setFlash('danger', 'Kamar tujuan wajib dipilih.');
                redirect('/penghuni/pengajuan_pindah.php');
            }

            // Cek kamar saat ini
            $stmtCurr = $pdo->prepare("SELECT id_kamar FROM penghuni WHERE id_penghuni = ?");
            $stmtCurr->execute([$id_penghuni]);
            $currKamar = (int)$stmtCurr->fetchColumn();

            if ($currKamar === $id_kamar) {
                setFlash('warning', 'Anda sudah menempati kamar tersebut. Silakan pilih kamar tujuan yang berbeda.');
                redirect('/penghuni/pengajuan_pindah.php');
            }

            // Cek ketersediaan kamar tujuan
            $stmtKamar = $pdo->prepare("SELECT * FROM kamar WHERE id_kamar = ?");
            $stmtKamar->execute([$id_kamar]);
            $kamarTujuan = $stmtKamar->fetch();

            if (!$kamarTujuan) {
                setFlash('danger', 'Kamar tujuan tidak ditemukan.');
                redirect('/penghuni/pengajuan_pindah.php');
            }
            if ($kamarTujuan['status'] !== 'tersedia') {
                setFlash('danger', "Kamar " . htmlspecialchars($kamarTujuan['no_kamar']) . " saat ini berstatus '" . htmlspecialchars($kamarTujuan['status']) . "' dan tidak dapat dipilih.");
                redirect('/penghuni/pengajuan_pindah.php');
            }

            // 3. Cek apakah masih ada pengajuan pending
            $stmtPending = $pdo->prepare("SELECT COUNT(*) FROM pengajuan_pindah WHERE id_penghuni = ? AND status = 'pending'");
            $stmtPending->execute([$id_penghuni]);
            if ($stmtPending->fetchColumn() > 0) {
                setFlash('warning', 'Anda masih memiliki permohonan pindah kamar yang berstatus pending. Mohon tunggu konfirmasi admin.');
                redirect('/penghuni/pengajuan_pindah.php');
            }

            $stmt = $pdo->prepare("INSERT INTO pengajuan_pindah (id_penghuni, id_kamar, tgl_pengajuan, alasan, status) VALUES (?, ?, CURDATE(), ?, 'pending')");
            $stmt->execute([$id_penghuni, $id_kamar, $alasan]);

            setFlash('success', "Pengajuan pindah kamar ke " . htmlspecialchars($kamarTujuan['no_kamar']) . " berhasil diajukan! Menunggu persetujuan admin.");
            redirect('/penghuni/pengajuan_pindah.php');
            break;

        case 'approve':
            cekRole('admin');
            $id_pengajuan = (int)($_GET['id'] ?? 0);
            if ($id_pengajuan <= 0) {
                setFlash('danger', 'ID pengajuan tidak valid.');
                redirect('/admin/pengajuan_pindah.php');
            }

            $stmt = $pdo->prepare("SELECT * FROM pengajuan_pindah WHERE id_pengajuan = ?");
            $stmt->execute([$id_pengajuan]);
            $pengajuan = $stmt->fetch();

            if (!$pengajuan) {
                setFlash('danger', 'Data pengajuan pindah tidak ditemukan.');
                redirect('/admin/pengajuan_pindah.php');
            }

            if ($pengajuan['status'] !== 'pending') {
                setFlash('warning', 'Pengajuan ini sudah pernah diproses sebelumnya (Status: ' . htmlspecialchars($pengajuan['status']) . ').');
                redirect('/admin/pengajuan_pindah.php');
            }

            $id_penghuni = (int)$pengajuan['id_penghuni'];
            $id_kamar_baru = (int)$pengajuan['id_kamar'];

            // Cek kamar tujuan masih tersedia
            $stmtCekKamar = $pdo->prepare("SELECT * FROM kamar WHERE id_kamar = ?");
            $stmtCekKamar->execute([$id_kamar_baru]);
            $kamarBaru = $stmtCekKamar->fetch();

            if (!$kamarBaru || $kamarBaru['status'] !== 'tersedia') {
                setFlash('danger', "Kamar tujuan " . htmlspecialchars($kamarBaru['no_kamar'] ?? '') . " sudah tidak tersedia atau telah terisi.");
                redirect('/admin/pengajuan_pindah.php');
            }

            // Ambil kamar lama penghuni
            $stmtOld = $pdo->prepare("SELECT id_kamar FROM penghuni WHERE id_penghuni = ?");
            $stmtOld->execute([$id_penghuni]);
            $id_kamar_lama = (int)$stmtOld->fetchColumn();

            $pdo->beginTransaction();

            // 1. Pindahkan kamar penghuni
            $pdo->prepare("UPDATE penghuni SET id_kamar = ? WHERE id_penghuni = ?")->execute([$id_kamar_baru, $id_penghuni]);

            // 2. Set kamar baru menjadi terisi
            $pdo->prepare("UPDATE kamar SET status = 'terisi' WHERE id_kamar = ?")->execute([$id_kamar_baru]);

            // 3. Bebaskan kamar lama jika tidak ada penghuni aktif lain
            if ($id_kamar_lama > 0 && $id_kamar_lama !== $id_kamar_baru) {
                $cekAktifLama = $pdo->prepare("SELECT COUNT(*) FROM penghuni WHERE id_kamar = ? AND status = 'aktif' AND id_penghuni != ?");
                $cekAktifLama->execute([$id_kamar_lama, $id_penghuni]);
                if ($cekAktifLama->fetchColumn() == 0) {
                    $pdo->prepare("UPDATE kamar SET status = 'tersedia' WHERE id_kamar = ?")->execute([$id_kamar_lama]);
                }
            }

            // 4. Update status pengajuan
            $pdo->prepare("UPDATE pengajuan_pindah SET status = 'disetujui' WHERE id_pengajuan = ?")->execute([$id_pengajuan]);

            $pdo->commit();

            setFlash('success', "Pengajuan pindah kamar berhasil DISETUJUI. Kamar penghuni dan ketersediaan kamar berhasil disinkronkan.");
            redirect('/admin/pengajuan_pindah.php');
            break;

        case 'reject':
            cekRole('admin');
            $id_pengajuan = (int)($_GET['id'] ?? 0);
            if ($id_pengajuan <= 0) {
                setFlash('danger', 'ID pengajuan tidak valid.');
                redirect('/admin/pengajuan_pindah.php');
            }

            $stmt = $pdo->prepare("SELECT status FROM pengajuan_pindah WHERE id_pengajuan = ?");
            $stmt->execute([$id_pengajuan]);
            $currStatus = $stmt->fetchColumn();

            if (!$currStatus) {
                setFlash('danger', 'Data pengajuan pindah tidak ditemukan.');
                redirect('/admin/pengajuan_pindah.php');
            }
            if ($currStatus !== 'pending') {
                setFlash('warning', 'Pengajuan ini sudah pernah diproses sebelumnya.');
                redirect('/admin/pengajuan_pindah.php');
            }

            $pdo->prepare("UPDATE pengajuan_pindah SET status = 'ditolak' WHERE id_pengajuan = ?")->execute([$id_pengajuan]);

            setFlash('success', "Pengajuan pindah kamar telah DITOLAK.");
            redirect('/admin/pengajuan_pindah.php');
            break;

        default:
            setFlash('danger', 'Aksi tidak valid.');
            redirect('/admin/pengajuan_pindah.php');
            break;
    }
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('danger', 'Terjadi kesalahan basis data saat memproses permohonan pindah kamar.');
    redirect('/admin/pengajuan_pindah.php');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('danger', 'Terjadi kesalahan: ' . htmlspecialchars($e->getMessage()));
    redirect('/admin/pengajuan_pindah.php');
}

<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin(); 
cekRole('admin');

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? '';

try {
    switch ($aksi) {
        case 'tambah':
            $id_penghuni = (int)($_POST['id_penghuni'] ?? 0);
            $periode = trim($_POST['periode'] ?? '');
            $jumlah_raw = $_POST['jumlah'] ?? null;
            $jatuh_tempo = trim($_POST['jatuh_tempo'] ?? '');

            // 1. Validasi Penghuni
            if ($id_penghuni <= 0) {
                setFlash('danger', 'Penghuni wajib dipilih.');
                redirect('/admin/tagihan.php');
            }
            $stmtCekP = $pdo->prepare("SELECT id_penghuni, nama FROM penghuni WHERE id_penghuni = ?");
            $stmtCekP->execute([$id_penghuni]);
            $penghuni = $stmtCekP->fetch();
            if (!$penghuni) {
                setFlash('danger', 'Penghuni tidak ditemukan.');
                redirect('/admin/tagihan.php');
            }

            // 2. Validasi Periode
            if (empty($periode)) {
                setFlash('danger', 'Periode tagihan wajib diisi dan tidak boleh hanya berisi spasi.');
                redirect('/admin/tagihan.php');
            }
            if (mb_strlen($periode) > 30) {
                setFlash('danger', 'Periode tagihan maksimal 30 karakter.');
                redirect('/admin/tagihan.php');
            }

            // 3. Validasi Jumlah (TC27: Nilai > 0)
            if (!is_numeric($jumlah_raw) || (int)$jumlah_raw <= 0 || (int)$jumlah_raw != $jumlah_raw) {
                setFlash('danger', 'Jumlah tagihan harus berupa bilangan bulat positif lebih dari Rp 0.');
                redirect('/admin/tagihan.php');
            }
            $jumlah = (int)$jumlah_raw;

            // 4. Validasi Tanggal Jatuh Tempo
            if (empty($jatuh_tempo) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $jatuh_tempo) || strtotime($jatuh_tempo) === false) {
                setFlash('danger', 'Tanggal jatuh tempo tidak valid.');
                redirect('/admin/tagihan.php');
            }

            // Cek apakah tagihan untuk penghuni dan periode yang sama sudah ada
            $stmtCekT = $pdo->prepare("SELECT id_tagihan FROM tagihan WHERE id_penghuni = ? AND LOWER(TRIM(periode)) = LOWER(TRIM(?))");
            $stmtCekT->execute([$id_penghuni, $periode]);
            if ($stmtCekT->fetch()) {
                setFlash('warning', "Tagihan untuk " . htmlspecialchars($penghuni['nama']) . " periode $periode sudah pernah dibuat.");
                redirect('/admin/tagihan.php');
            }

            $stmt = $pdo->prepare("INSERT INTO tagihan (id_penghuni, periode, jumlah, jatuh_tempo, status) VALUES (?, ?, ?, ?, 'belum bayar')");
            $stmt->execute([$id_penghuni, $periode, $jumlah, $jatuh_tempo]);
            $id_tagihan = $pdo->lastInsertId();

            // Jika jatuh tempo sudah lewat, buat catatan tunggakan
            if (strtotime($jatuh_tempo) < strtotime(date('Y-m-d'))) {
                $lama = hitungLamaHari($jatuh_tempo);
                if ($lama > 0) {
                    $pdo->prepare("INSERT INTO tunggakan (id_tagihan, sisa_tagihan, lama_hari) VALUES (?, ?, ?)")->execute([$id_tagihan, $jumlah, $lama]);
                }
            }

            setFlash('success', "Tagihan periode $periode berhasil dibuat!");
            break;

        case 'auto_generate':
            $bulan = trim($_POST['bulan'] ?? date('F'));
            $tahun = (int)($_POST['tahun'] ?? date('Y'));
            $jatuh_tempo = trim($_POST['jatuh_tempo'] ?? date('Y-m-10'));
            $periode = $bulan . ' ' . $tahun;

            if (empty($bulan) || $tahun < 2020 || $tahun > 2100) {
                setFlash('danger', 'Bulan atau tahun tidak valid.');
                redirect('/admin/tagihan.php');
            }

            if (empty($jatuh_tempo) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $jatuh_tempo) || strtotime($jatuh_tempo) === false) {
                setFlash('danger', 'Tanggal jatuh tempo tidak valid.');
                redirect('/admin/tagihan.php');
            }

            // Ambil semua penghuni aktif yang punya kamar
            $stmt = $pdo->query("SELECT p.id_penghuni, p.nama, k.tarif, k.no_kamar 
                                 FROM penghuni p 
                                 JOIN kamar k ON p.id_kamar = k.id_kamar 
                                 WHERE p.status = 'aktif'");
            $penghuniAktif = $stmt->fetchAll();

            if (empty($penghuniAktif)) {
                setFlash('warning', "Tidak ada penghuni aktif yang terdaftar di kamar.");
                redirect('/admin/tagihan.php');
            }

            $dibuat = 0;
            $dilewati = 0;

            $stmtCek = $pdo->prepare("SELECT id_tagihan FROM tagihan WHERE id_penghuni = ? AND LOWER(TRIM(periode)) = LOWER(TRIM(?))");
            $stmtInsert = $pdo->prepare("INSERT INTO tagihan (id_penghuni, periode, jumlah, jatuh_tempo, status) VALUES (?, ?, ?, ?, 'belum bayar')");

            foreach ($penghuniAktif as $p) {
                if ((int)$p['tarif'] <= 0) continue;

                $stmtCek->execute([$p['id_penghuni'], $periode]);
                if ($stmtCek->fetch()) {
                    $dilewati++;
                    continue;
                }

                $stmtInsert->execute([$p['id_penghuni'], $periode, $p['tarif'], $jatuh_tempo]);
                $dibuat++;
            }

            if ($dibuat > 0) {
                $msg = "Berhasil membuat <strong>$dibuat tagihan baru</strong> untuk periode <strong>$periode</strong>!";
                if ($dilewati > 0) {
                    $msg .= " ($dilewati penghuni dilewati karena tagihan sudah ada).";
                }
                setFlash('success', $msg);
            } else {
                setFlash('info', "Semua penghuni aktif ($dilewati orang) sudah memiliki tagihan untuk periode $periode.");
            }
            break;

        case 'edit':
            $id = (int)($_POST['id_tagihan'] ?? 0);
            $id_penghuni = (int)($_POST['id_penghuni'] ?? 0);
            $periode = trim($_POST['periode'] ?? '');
            $jumlah_raw = $_POST['jumlah'] ?? null;
            $jatuh_tempo = trim($_POST['jatuh_tempo'] ?? '');
            $status = trim($_POST['status'] ?? 'belum bayar');

            if ($id <= 0) {
                setFlash('danger', 'ID tagihan tidak valid.');
                redirect('/admin/tagihan.php');
            }

            if (empty($periode)) {
                setFlash('danger', 'Periode tagihan wajib diisi.');
                redirect('/admin/tagihan.php');
            }

            // Validasi Jumlah
            if (!is_numeric($jumlah_raw) || (int)$jumlah_raw <= 0 || (int)$jumlah_raw != $jumlah_raw) {
                setFlash('danger', 'Jumlah tagihan harus berupa bilangan bulat positif lebih dari 0.');
                redirect('/admin/tagihan.php');
            }
            $jumlah = (int)$jumlah_raw;

            // Validasi Tanggal
            if (empty($jatuh_tempo) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $jatuh_tempo) || strtotime($jatuh_tempo) === false) {
                setFlash('danger', 'Tanggal jatuh tempo tidak valid.');
                redirect('/admin/tagihan.php');
            }

            if (!in_array($status, ['belum bayar', 'sebagian', 'lunas'])) {
                $status = 'belum bayar';
            }

            $stmt = $pdo->prepare("UPDATE tagihan SET id_penghuni = ?, periode = ?, jumlah = ?, jatuh_tempo = ?, status = ? WHERE id_tagihan = ?");
            $stmt->execute([$id_penghuni, $periode, $jumlah, $jatuh_tempo, $status, $id]);

            // Jika status menjadi lunas, hapus dari tunggakan
            if ($status === 'lunas') {
                $pdo->prepare("DELETE FROM tunggakan WHERE id_tagihan = ?")->execute([$id]);
            }

            setFlash('success', "Tagihan berhasil diperbarui!");
            break;

        case 'hapus':
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) {
                setFlash('danger', 'ID tagihan tidak valid.');
                redirect('/admin/tagihan.php');
            }

            // Cek apakah tagihan memiliki catatan pembayaran
            $cekBayar = $pdo->prepare("SELECT COUNT(*) FROM pembayaran WHERE id_tagihan = ?");
            $cekBayar->execute([$id]);
            if ($cekBayar->fetchColumn() > 0) {
                setFlash('danger', "Tagihan tidak dapat dihapus karena sudah memiliki riwayat pembayaran.");
                redirect('/admin/tagihan.php');
            }

            $pdo->prepare("DELETE FROM tagihan WHERE id_tagihan = ?")->execute([$id]);
            setFlash('success', "Tagihan berhasil dihapus!");
            break;

        default:
            setFlash('danger', 'Aksi tidak valid.');
            break;
    }
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        setFlash('danger', 'Data tagihan tidak dapat diproses karena terhubung dengan data lain.');
    } else {
        setFlash('danger', 'Terjadi kesalahan sistem saat memproses tagihan.');
    }
} catch (Throwable $e) {
    setFlash('danger', 'Terjadi kesalahan: ' . htmlspecialchars($e->getMessage()));
}

redirect('/admin/tagihan.php');

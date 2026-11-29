<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin(); 
cekRole('admin');

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? $_REQUEST['aksi'] ?? '';

if ($aksi === 'tambah' || $aksi === 'bayar_cash_direct') {
    $redirectUrl = ($aksi === 'bayar_cash_direct') ? '/admin/tagihan.php' : '/admin/pembayaran.php';
    
    try {
        $id_tagihan = (int)($_POST['id_tagihan'] ?? $_REQUEST['id_tagihan'] ?? 0);
        $id_pengelola = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 1;
        $tgl_bayar = trim($_POST['tgl_bayar'] ?? date('Y-m-d'));
        $jumlah_bayar_raw = $_POST['jumlah_bayar'] ?? null;
        $metode = trim($_POST['metode'] ?? 'cash');
        $submit_token = trim($_POST['submit_token'] ?? '');

        // 1. Pencegahan Double Submit (Idempotency Token)
        if (!empty($submit_token)) {
            if (isset($_SESSION['last_payment_token']) && $_SESSION['last_payment_token'] === $submit_token) {
                setFlash('warning', 'Transaksi pembayaran ini sudah berhasil diproses (duplikasi submit diabaikan).');
                redirect($redirectUrl);
            }
        }

        // 2. Validasi ID Tagihan
        if ($id_tagihan <= 0) {
            setFlash('danger', 'Tagihan wajib dipilih.');
            redirect($redirectUrl);
        }

        $stmt = $pdo->prepare("SELECT * FROM tagihan WHERE id_tagihan = ?");
        $stmt->execute([$id_tagihan]);
        $tagihan = $stmt->fetch();

        if (!$tagihan) {
            setFlash('danger', 'Data tagihan tidak ditemukan.');
            redirect($redirectUrl);
        }

        // 3. Tagihan yang sudah lunas tidak bisa dibayar lagi
        if ($tagihan['status'] === 'lunas') {
            setFlash('warning', 'Tagihan ini sudah LUNAS dan tidak dapat dibayar lagi.');
            redirect($redirectUrl);
        }

        // 4. Hitung Sisa Tagihan Aktual
        $stmtSudah = $pdo->prepare("SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran WHERE id_tagihan = ?");
        $stmtSudah->execute([$id_tagihan]);
        $totalSudahBayar = (int)$stmtSudah->fetchColumn();
        $totalTagihan = (int)$tagihan['jumlah'];
        $sisaTagihan = max(0, $totalTagihan - $totalSudahBayar);

        if ($sisaTagihan <= 0) {
            $pdo->prepare("UPDATE tagihan SET status = 'lunas' WHERE id_tagihan = ?")->execute([$id_tagihan]);
            $pdo->prepare("DELETE FROM tunggakan WHERE id_tagihan = ?")->execute([$id_tagihan]);
            setFlash('warning', 'Tagihan ini sudah lunas sepenuhnya.');
            redirect($redirectUrl);
        }

        // 5. Validasi Jumlah Bayar: Harus lebih dari 0
        if (!is_numeric($jumlah_bayar_raw) || (int)$jumlah_bayar_raw <= 0 || (int)$jumlah_bayar_raw != $jumlah_bayar_raw) {
            setFlash('danger', 'Jumlah pembayaran harus berupa bilangan bulat positif lebih dari Rp 0.');
            redirect($redirectUrl);
        }
        $jumlah_bayar = (int)$jumlah_bayar_raw;

        // 6. Validasi Jumlah Bayar: Tidak boleh melebihi sisa tagihan
        if ($jumlah_bayar > $sisaTagihan) {
            setFlash('danger', "Jumlah pembayaran (" . formatRupiah($jumlah_bayar) . ") melebihi sisa tagihan yang harus dibayar (" . formatRupiah($sisaTagihan) . ").");
            redirect($redirectUrl);
        }

        // 7. Validasi Tanggal Bayar
        if (empty($tgl_bayar) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_bayar) || strtotime($tgl_bayar) === false) {
            setFlash('danger', 'Tanggal pembayaran tidak valid.');
            redirect($redirectUrl);
        }

        // 8. Validasi Metode
        $validMetode = ['cash', 'transfer', 'qris'];
        if (!in_array($metode, $validMetode)) {
            $metode = 'cash';
        }

        // Transaksi DB
        $pdo->beginTransaction();

        $stmtIns = $pdo->prepare("INSERT INTO pembayaran (id_tagihan, id_pengelola, tgl_bayar, jumlah_bayar, metode) VALUES (?, ?, ?, ?, ?)");
        $stmtIns->execute([$id_tagihan, $id_pengelola, $tgl_bayar, $jumlah_bayar, $metode]);

        // Hitung ulang total terbayar
        $stmtTotal = $pdo->prepare("SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran WHERE id_tagihan = ?");
        $stmtTotal->execute([$id_tagihan]);
        $totalTerbayarBaru = (int)$stmtTotal->fetchColumn();

        if ($totalTerbayarBaru >= $totalTagihan) {
            // Lunas
            $pdo->prepare("UPDATE tagihan SET status = 'lunas' WHERE id_tagihan = ?")->execute([$id_tagihan]);
            $pdo->prepare("DELETE FROM tunggakan WHERE id_tagihan = ?")->execute([$id_tagihan]);
            $msg = "Pembayaran sebesar <strong>" . formatRupiah($jumlah_bayar) . "</strong> berhasil dicatat. Status tagihan otomatis <strong>LUNAS</strong>.";
        } else {
            // Sebagian / DP
            $sisaBaru = $totalTagihan - $totalTerbayarBaru;
            $pdo->prepare("UPDATE tagihan SET status = 'sebagian' WHERE id_tagihan = ?")->execute([$id_tagihan]);
            $cekTu = $pdo->prepare("SELECT id_tunggakan FROM tunggakan WHERE id_tagihan = ?");
            $cekTu->execute([$id_tagihan]);
            if ($cekTu->fetch()) {
                $pdo->prepare("UPDATE tunggakan SET sisa_tagihan = ? WHERE id_tagihan = ?")->execute([$sisaBaru, $id_tagihan]);
            }
            $msg = "Pembayaran sebesar <strong>" . formatRupiah($jumlah_bayar) . "</strong> berhasil dicatat. Sisa tagihan: <strong>" . formatRupiah($sisaBaru) . "</strong>.";
        }

        $pdo->commit();

        if (!empty($submit_token)) {
            $_SESSION['last_payment_token'] = $submit_token;
        }

        setFlash('success', $msg);
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Terjadi kesalahan basis data saat mencatat pembayaran.');
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Terjadi kesalahan: ' . htmlspecialchars($e->getMessage()));
    }

    redirect($redirectUrl);
}
else if ($aksi === 'hapus') {
    try {
        $id_pembayaran = (int)($_GET['id'] ?? 0);
        if ($id_pembayaran <= 0) {
            setFlash('danger', 'ID pembayaran tidak valid.');
            redirect('/admin/pembayaran.php');
        }

        $stmtGet = $pdo->prepare("SELECT id_tagihan FROM pembayaran WHERE id_pembayaran = ?");
        $stmtGet->execute([$id_pembayaran]);
        $id_tagihan = $stmtGet->fetchColumn();

        if ($id_tagihan) {
            $pdo->beginTransaction();

            $pdo->prepare("DELETE FROM pembayaran WHERE id_pembayaran = ?")->execute([$id_pembayaran]);

            // Recalculate status tagihan
            $totalTerbayar = (int)$pdo->query("SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran WHERE id_tagihan = $id_tagihan")->fetchColumn();
            $totalTagihan = (int)$pdo->query("SELECT jumlah FROM tagihan WHERE id_tagihan = $id_tagihan")->fetchColumn();

            if ($totalTerbayar >= $totalTagihan) {
                $pdo->prepare("UPDATE tagihan SET status = 'lunas' WHERE id_tagihan = ?")->execute([$id_tagihan]);
            } else if ($totalTerbayar > 0) {
                $pdo->prepare("UPDATE tagihan SET status = 'sebagian' WHERE id_tagihan = ?")->execute([$id_tagihan]);
            } else {
                $pdo->prepare("UPDATE tagihan SET status = 'belum bayar' WHERE id_tagihan = ?")->execute([$id_tagihan]);
            }

            $pdo->commit();
            setFlash('success', "Catatan pembayaran berhasil dihapus dan status tagihan disesuaikan.");
        } else {
            setFlash('danger', 'Data pembayaran tidak ditemukan.');
        }
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', "Gagal menghapus pembayaran: " . htmlspecialchars($e->getMessage()));
    }
    redirect('/admin/pembayaran.php');
}

redirect('/admin/pembayaran.php');

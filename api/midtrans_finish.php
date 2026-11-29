<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'penghuni') {
        echo json_encode(['status' => 'error', 'message' => 'Akses ditolak']);
        exit();
    }

    $id_penghuni = (int)$_SESSION['user_id'];
    $id_tagihan = (int)($_POST['id_tagihan'] ?? 0);
    $order_id = sanitize($_POST['order_id'] ?? '');
    $payment_type = sanitize($_POST['payment_type'] ?? 'midtrans');

    if (!$id_tagihan && !empty($order_id)) {
        $stmt = $pdo->prepare("SELECT id_tagihan FROM tagihan WHERE order_id = ?");
        $stmt->execute([$order_id]);
        $id_tagihan = (int)$stmt->fetchColumn();
    }

    if (!$id_tagihan) {
        echo json_encode(['status' => 'error', 'message' => 'ID Tagihan tidak valid']);
        exit();
    }

    // Ambil tagihan
    $stmt = $pdo->prepare("SELECT t.*, COALESCE(SUM(pb.jumlah_bayar), 0) AS total_terbayar 
                           FROM tagihan t 
                           LEFT JOIN pembayaran pb ON t.id_tagihan = pb.id_tagihan 
                           WHERE t.id_tagihan = ? AND t.id_penghuni = ? 
                           GROUP BY t.id_tagihan");
    $stmt->execute([$id_tagihan, $id_penghuni]);
    $tagihan = $stmt->fetch();

    if (!$tagihan) {
        echo json_encode(['status' => 'error', 'message' => 'Data tagihan tidak ditemukan']);
        exit();
    }

    $sisa = max(0, $tagihan['jumlah'] - $tagihan['total_terbayar']);
    $jumlah_bayar = ($sisa > 0) ? $sisa : $tagihan['jumlah'];

    // Update status tagihan ke LUNAS
    $pdo->prepare("UPDATE tagihan SET status = 'lunas' WHERE id_tagihan = ?")->execute([$id_tagihan]);

    // Ambil default admin/pengelola
    $pengelola = $pdo->query("SELECT id_pengelola FROM pengelola LIMIT 1")->fetch();
    $id_pengelola = $pengelola['id_pengelola'] ?? 1;

    // Catat ke tabel pembayaran
    $stmtIns = $pdo->prepare("INSERT INTO pembayaran (id_tagihan, id_pengelola, tgl_bayar, jumlah_bayar, metode) VALUES (?, ?, CURDATE(), ?, ?)");
    $stmtIns->execute([
        $id_tagihan,
        $id_pengelola,
        $jumlah_bayar,
        'midtrans (' . $payment_type . ')'
    ]);

    // Hapus dari tunggakan
    $pdo->prepare("DELETE FROM tunggakan WHERE id_tagihan = ?")->execute([$id_tagihan]);

    setFlash('success', "Pembayaran Online berhasil! Status tagihan Anda otomatis LUNAS.");
    echo json_encode(['status' => 'success', 'message' => 'Pembayaran berhasil dikonfirmasi!']);

} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => 'Gagal memproses: ' . $e->getMessage()]);
}
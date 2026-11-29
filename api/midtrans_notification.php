<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$json_str = file_get_contents('php://input');
$notification = json_decode($json_str, true);

if (!$notification) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON payload']);
    exit();
}

$order_id = $notification['order_id'] ?? '';
$status_code = $notification['status_code'] ?? '';
$gross_amount = $notification['gross_amount'] ?? '';
$signature_key = $notification['signature_key'] ?? '';
$transaction_status = $notification['transaction_status'] ?? '';
$payment_type = $notification['payment_type'] ?? 'midtrans';

// Verifikasi Signature Key
$my_signature = hash('sha512', $order_id . $status_code . $gross_amount . MIDTRANS_SERVER_KEY);

if ($my_signature !== $signature_key) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid signature key']);
    exit();
}

// Ambil id_tagihan dari database via order_id
$stmt = $pdo->prepare("SELECT * FROM tagihan WHERE order_id = ?");
$stmt->execute([$order_id]);
$tagihan = $stmt->fetch();

if (!$tagihan) {
    // Fallback: ekstrak ID dari string KOST-{id_tagihan}-{timestamp}
    $parts = explode('-', $order_id);
    if (isset($parts[1])) {
        $id_tagihan = intval($parts[1]);
        $stmt = $pdo->prepare("SELECT * FROM tagihan WHERE id_tagihan = ?");
        $stmt->execute([$id_tagihan]);
        $tagihan = $stmt->fetch();
    }
}

if ($tagihan) {
    if ($transaction_status == 'settlement' || $transaction_status == 'capture') {
        // 1. Update tagihan ke lunas
        $updateTagihan = $pdo->prepare("UPDATE tagihan SET status = 'lunas' WHERE id_tagihan = ?");
        $updateTagihan->execute([$tagihan['id_tagihan']]);

        // 2. Ambil id_pengelola default
        $pengelola = $pdo->query("SELECT id_pengelola FROM pengelola LIMIT 1")->fetch();
        $id_pengelola = $pengelola['id_pengelola'] ?? 1;

        // 3. Catat transaksi di tabel pembayaran jika belum ada
        $cekPembayaran = $pdo->prepare("SELECT COUNT(*) FROM pembayaran WHERE id_tagihan = ?");
        $cekPembayaran->execute([$tagihan['id_tagihan']]);
        if ($cekPembayaran->fetchColumn() == 0) {
            $insertBayar = $pdo->prepare("INSERT INTO pembayaran (id_tagihan, id_pengelola, tgl_bayar, jumlah_bayar, metode) VALUES (?, ?, CURDATE(), ?, ?)");
            $insertBayar->execute([
                $tagihan['id_tagihan'],
                $id_pengelola,
                $tagihan['jumlah'],
                'midtrans (' . $payment_type . ')'
            ]);
        }

        // 4. Hapus dari tunggakan jika sebelumnya ada tunggakan
        $delTunggakan = $pdo->prepare("DELETE FROM tunggakan WHERE id_tagihan = ?");
        $delTunggakan->execute([$tagihan['id_tagihan']]);
    }
}

http_response_code(200);
echo json_encode(['status' => 'success', 'message' => 'Notification processed']);

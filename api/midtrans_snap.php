<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'penghuni') {
        echo json_encode(['status' => 'error', 'message' => 'Akses ditolak (Silakan login ulang)']);
        exit();
    }

    $id_penghuni = $_SESSION['user_id'];
    $id_tagihan = intval($_POST['id_tagihan'] ?? 0);

    if (!$id_tagihan) {
        echo json_encode(['status' => 'error', 'message' => 'ID Tagihan tidak valid']);
        exit();
    }

    // Ambil data tagihan & penghuni
    $stmt = $pdo->prepare("SELECT t.*, p.nama, p.no_hp, k.no_kamar, COALESCE(SUM(pb.jumlah_bayar), 0) AS total_terbayar 
                           FROM tagihan t 
                           JOIN penghuni p ON t.id_penghuni = p.id_penghuni 
                           JOIN kamar k ON p.id_kamar = k.id_kamar 
                           LEFT JOIN pembayaran pb ON t.id_tagihan = pb.id_tagihan 
                           WHERE t.id_tagihan = ? AND t.id_penghuni = ? 
                           GROUP BY t.id_tagihan");
    $stmt->execute([$id_tagihan, $id_penghuni]);
    $tagihan = $stmt->fetch();

    if (!$tagihan) {
        echo json_encode(['status' => 'error', 'message' => 'Data tagihan tidak ditemukan']);
        exit();
    }

    if ($tagihan['status'] === 'lunas') {
        echo json_encode(['status' => 'error', 'message' => 'Tagihan ini sudah lunas']);
        exit();
    }

    // Hitung sisa tagihan jika sudah pernah bayar DP
    $sisa = max(0, $tagihan['jumlah'] - $tagihan['total_terbayar']);
    $gross_amount = ($sisa > 0) ? intval($sisa) : intval($tagihan['jumlah']);

    // Generate Order ID unik
    $order_id = 'KOST-' . $tagihan['id_tagihan'] . '-' . time();

    $payload = [
        'transaction_details' => [
            'order_id' => $order_id,
            'gross_amount' => $gross_amount,
        ],
        'customer_details' => [
            'first_name' => $tagihan['nama'],
            'phone' => !empty($tagihan['no_hp']) ? $tagihan['no_hp'] : '081234567890',
        ],
        'item_details' => [
            [
                'id' => 'KAMAR-' . $tagihan['no_kamar'],
                'price' => $gross_amount,
                'quantity' => 1,
                'name' => 'Sewa Kost ' . $tagihan['no_kamar'] . ' - ' . $tagihan['periode'],
            ]
        ]
    ];

    $auth_header = 'Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':');

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, MIDTRANS_API_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: ' . $auth_header
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);

    $response = curl_exec($ch);
    $curl_err = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curl_err) {
        echo json_encode(['status' => 'error', 'message' => 'Gagal koneksi ke Midtrans: ' . $curl_err]);
        exit();
    }

    $result = json_decode($response, true);

    if ($http_code === 201 && isset($result['token'])) {
        $snap_token = $result['token'];
        
        // Simpan snap_token & order_id ke database
        $updateStmt = $pdo->prepare("UPDATE tagihan SET snap_token = ?, order_id = ? WHERE id_tagihan = ?");
        $updateStmt->execute([$snap_token, $order_id, $id_tagihan]);
        
        echo json_encode(['status' => 'success', 'snap_token' => $snap_token]);
    } else {
        $msg = $result['error_messages'][0] ?? 'Gagal membuat transaksi Midtrans (HTTP ' . $http_code . ')';
        echo json_encode(['status' => 'error', 'message' => $msg]);
    }

} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
}
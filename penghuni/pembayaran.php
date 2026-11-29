<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin(); cekRole('penghuni');
$pageTitle = 'Riwayat Pembayaran';
$id_penghuni = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT pb.*, t.periode FROM pembayaran pb JOIN tagihan t ON pb.id_tagihan = t.id_tagihan WHERE t.id_penghuni = ? ORDER BY pb.tgl_bayar DESC");
$stmt->execute([$id_penghuni]); $dataPembayaran = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="card">
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Periode</th><th>Jumlah Bayar</th><th>Metode</th><th>Tanggal Bayar</th></tr></thead>
                <tbody>
                    <?php if (count($dataPembayaran) > 0): foreach ($dataPembayaran as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['periode']) ?></td>
                        <td class="text-success fw-semibold"><?= formatRupiah($p['jumlah_bayar']) ?></td>
                        <td><span class="badge badge-info"><?= ucfirst($p['metode']) ?></span></td>
                        <td><?= formatTanggal($p['tgl_bayar']) ?></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="4" class="text-center text-muted" style="padding:40px;">Belum ada riwayat pembayaran</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

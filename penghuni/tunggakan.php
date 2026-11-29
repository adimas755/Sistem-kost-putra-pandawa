<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin(); 
cekRole('penghuni');

$pageTitle = 'Tunggakan';
$id_penghuni = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT tu.*, t.periode, t.jumlah, t.jatuh_tempo 
    FROM tunggakan tu 
    JOIN tagihan t ON tu.id_tagihan = t.id_tagihan 
    WHERE t.id_penghuni = ? AND t.status != 'lunas' AND tu.sisa_tagihan > 0 AND tu.lama_hari > 0 
    ORDER BY tu.lama_hari DESC
");
$stmt->execute([$id_penghuni]); 
$dataTunggakan = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="card">
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th>Jumlah Tagihan</th>
                        <th>Sisa Tagihan</th>
                        <th>Jatuh Tempo</th>
                        <th>Lama (Hari)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($dataTunggakan) > 0): foreach ($dataTunggakan as $t): ?>
                    <tr>
                        <td><?= htmlspecialchars($t['periode']) ?></td>
                        <td><?= formatRupiah($t['jumlah']) ?></td>
                        <td class="text-danger fw-semibold"><?= formatRupiah($t['sisa_tagihan']) ?></td>
                        <td><?= formatTanggal($t['jatuh_tempo']) ?></td>
                        <td>
                            <?php if ($t['lama_hari'] >= 30): ?>
                                <span class="badge badge-danger"><?= $t['lama_hari'] ?> hari</span>
                            <?php else: ?>
                                <span class="badge badge-warning"><?= $t['lama_hari'] ?> hari</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="5" class="text-center" style="padding:40px;"><div class="empty-state"><div class="empty-icon" style="color:var(--success);"><i class="fas fa-check-circle"></i></div><h3>Tidak ada tunggakan</h3><p>Semua tagihan Anda sudah terbayar 🎉</p></div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin();
cekRole('admin');

$pageTitle = 'Tunggakan';

// 1. Bersihkan tunggakan dari tagihan yang sudah lunas
$pdo->query("DELETE tu FROM tunggakan tu JOIN tagihan t ON tu.id_tagihan = t.id_tagihan WHERE t.status = 'lunas'");

// 2. Sinkronkan tagihan yang jatuh tempo sudah lewat namun belum ada di tabel tunggakan
$pdo->query("
    INSERT INTO tunggakan (id_tagihan, sisa_tagihan, lama_hari)
    SELECT t.id_tagihan, (t.jumlah - COALESCE(SUM(pb.jumlah_bayar), 0)) AS sisa, GREATEST(0, DATEDIFF(CURDATE(), t.jatuh_tempo)) AS lama
    FROM tagihan t
    LEFT JOIN pembayaran pb ON t.id_tagihan = pb.id_tagihan
    LEFT JOIN tunggakan tu ON t.id_tagihan = tu.id_tagihan
    WHERE t.status != 'lunas' AND t.jatuh_tempo < CURDATE() AND tu.id_tunggakan IS NULL
    GROUP BY t.id_tagihan
    HAVING sisa > 0 AND lama > 0
");

// 3. Update sisa_tagihan dan lama_hari secara akurat (hanya hari positif yang dihitung)
$pdo->query("
    UPDATE tunggakan tu
    JOIN tagihan t ON tu.id_tagihan = t.id_tagihan
    LEFT JOIN (SELECT id_tagihan, SUM(jumlah_bayar) as bayar FROM pembayaran GROUP BY id_tagihan) pb ON t.id_tagihan = pb.id_tagihan
    SET tu.lama_hari = GREATEST(0, DATEDIFF(CURDATE(), t.jatuh_tempo)),
        tu.sisa_tagihan = GREATEST(0, t.jumlah - COALESCE(pb.bayar, 0))
    WHERE t.status != 'lunas'
");

// 4. Hapus tunggakan jika sisa sudah 0 atau lunas
$pdo->query("DELETE FROM tunggakan WHERE sisa_tagihan <= 0");

$stmt = $pdo->query("
    SELECT tu.*, t.periode, t.jumlah, t.jatuh_tempo, p.nama, k.no_kamar 
    FROM tunggakan tu 
    JOIN tagihan t ON tu.id_tagihan = t.id_tagihan 
    JOIN penghuni p ON t.id_penghuni = p.id_penghuni 
    JOIN kamar k ON p.id_kamar = k.id_kamar 
    WHERE t.status != 'lunas' AND tu.lama_hari > 0 AND tu.sisa_tagihan > 0
    ORDER BY tu.lama_hari DESC
");
$dataTunggakan = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="toolbar">
    <div class="search-box">
        <span class="search-icon"><i class="fas fa-search"></i></span>
        <input type="text" id="tableSearch" placeholder="Cari tunggakan...">
    </div>
</div>

<div class="card">
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Penghuni</th>
                        <th>Kamar</th>
                        <th>Periode</th>
                        <th>Sisa Tagihan</th>
                        <th>Jatuh Tempo</th>
                        <th>Lama (Hari)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($dataTunggakan) > 0): ?>
                        <?php foreach ($dataTunggakan as $t): ?>
                        <tr>
                            <td><?= htmlspecialchars($t['nama']) ?></td>
                            <td><?= htmlspecialchars($t['no_kamar']) ?></td>
                            <td><?= htmlspecialchars($t['periode']) ?></td>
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
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center" style="padding:40px;">
                            <div class="empty-state">
                                <div class="empty-icon" style="color:var(--success);"><i class="fas fa-check-circle"></i></div>
                                <h3>Tidak ada tunggakan</h3>
                                <p>Semua tagihan sudah terbayar. Mantap! 🎉</p>
                            </div>
                        </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

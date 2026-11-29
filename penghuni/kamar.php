<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin(); cekRole('penghuni');
$pageTitle = 'Data Kamar';
$id_penghuni = $_SESSION['user_id'];

$myKamar = $pdo->prepare("SELECT k.* FROM kamar k JOIN penghuni p ON k.id_kamar = p.id_kamar WHERE p.id_penghuni = ?");
$myKamar->execute([$id_penghuni]); $myKamar = $myKamar->fetch();

$kamarTersedia = $pdo->query("SELECT * FROM kamar WHERE status = 'tersedia' ORDER BY no_kamar")->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<!-- Kamar Saya -->
<div class="card" style="animation-delay:0.1s;">
    <div class="card-header"><h2><i class="fas fa-home"></i>&nbsp; Kamar Saya</h2></div>
    <div class="card-body">
        <?php if ($myKamar): ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:20px;">
            <div><div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">No. Kamar</div><div style="font-weight:700;font-size:1.3rem;"><?= htmlspecialchars($myKamar['no_kamar']) ?></div></div>
            <div><div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Tipe</div><div style="font-weight:600;"><?= htmlspecialchars($myKamar['tipe']) ?></div></div>
            <div><div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Tarif/Bulan</div><div style="font-weight:600;color:var(--accent-primary);"><?= formatRupiah($myKamar['tarif']) ?></div></div>
            <div><div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Status</div><div><?= badgeStatus($myKamar['status']) ?></div></div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Kamar Tersedia -->
<div class="card">
    <div class="card-header"><h2><i class="fas fa-door-open"></i>&nbsp; Kamar Tersedia</h2></div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table>
                <thead><tr><th>No. Kamar</th><th>Tipe</th><th>Tarif/Bulan</th><th>Status</th></tr></thead>
                <tbody>
                    <?php if (count($kamarTersedia) > 0): foreach ($kamarTersedia as $k): ?>
                    <tr><td><?= htmlspecialchars($k['no_kamar']) ?></td><td><?= htmlspecialchars($k['tipe']) ?></td><td><?= formatRupiah($k['tarif']) ?></td><td><?= badgeStatus($k['status']) ?></td></tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="4" class="text-center text-muted" style="padding:30px;">Semua kamar sedang terisi</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

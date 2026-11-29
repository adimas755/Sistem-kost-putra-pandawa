<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin();
cekRole('penghuni');

$pageTitle = 'Dashboard';
$id_penghuni = $_SESSION['user_id'];

// Info penghuni & kamar
$penghuni = $pdo->prepare("SELECT p.*, k.no_kamar, k.tipe, k.tarif FROM penghuni p JOIN kamar k ON p.id_kamar = k.id_kamar WHERE p.id_penghuni = ?");
$penghuni->execute([$id_penghuni]);
$penghuni = $penghuni->fetch();

// Tagihan bulan ini
$tagihanAktif = $pdo->prepare("SELECT * FROM tagihan WHERE id_penghuni = ? AND status = 'belum bayar' ORDER BY jatuh_tempo ASC LIMIT 1");
$tagihanAktif->execute([$id_penghuni]);
$tagihanAktif = $tagihanAktif->fetch();

// Jumlah tunggakan
$totalTunggakan = $pdo->prepare("SELECT COALESCE(SUM(tu.sisa_tagihan), 0) FROM tunggakan tu JOIN tagihan t ON tu.id_tagihan = t.id_tagihan WHERE t.id_penghuni = ? AND t.status = 'belum bayar'");
$totalTunggakan->execute([$id_penghuni]);
$totalTunggakan = $totalTunggakan->fetchColumn();

// Keluhan aktif
$keluhanAktif = $pdo->prepare("SELECT COUNT(*) FROM keluhan WHERE id_penghuni = ? AND status != 'selesai'");
$keluhanAktif->execute([$id_penghuni]);
$keluhanAktif = $keluhanAktif->fetchColumn();

// Pembayaran terakhir
$lastPayment = $pdo->prepare("SELECT pb.*, t.periode FROM pembayaran pb JOIN tagihan t ON pb.id_tagihan = t.id_tagihan WHERE t.id_penghuni = ? ORDER BY pb.tgl_bayar DESC LIMIT 1");
$lastPayment->execute([$id_penghuni]);
$lastPayment = $lastPayment->fetch();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<!-- Info Kamar -->
<div class="card" style="animation-delay:0.1s;">
    <div class="card-body">
        <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
            <div style="width:60px;height:60px;border-radius:var(--radius-lg);background:var(--accent-gradient);display:flex;align-items:center;justify-content:center;font-size:1.5rem;">
                <i class="fas fa-door-open"></i>
            </div>
            <div style="flex:1;">
                <div style="font-size:0.78rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;">Kamar Anda</div>
                <div style="font-size:1.5rem;font-weight:700;">Kamar <?= htmlspecialchars($penghuni['no_kamar'] ?? '-') ?></div>
                <div style="color:var(--text-secondary);font-size:0.88rem;">Tipe <?= htmlspecialchars($penghuni['tipe'] ?? '-') ?> &bull; <?= formatRupiah($penghuni['tarif'] ?? 0) ?>/bulan</div>
            </div>
        </div>
    </div>
</div>

<!-- Stat Cards -->
<div class="stats-grid">
    <div class="stat-card card-warning">
        <div class="stat-header">
            <div class="stat-icon"><i class="fas fa-file-invoice"></i></div>
            <span class="stat-label">Tagihan Aktif</span>
        </div>
        <?php if ($tagihanAktif): ?>
            <div class="stat-value" style="font-size:1.3rem;"><?= formatRupiah($tagihanAktif['jumlah']) ?></div>
            <div class="stat-sub"><?= htmlspecialchars($tagihanAktif['periode']) ?> &bull; Jatuh tempo: <?= formatTanggal($tagihanAktif['jatuh_tempo']) ?></div>
        <?php else: ?>
            <div class="stat-value" style="font-size:1.3rem; color:var(--success);">Lunas</div>
            <div class="stat-sub">Tidak ada tagihan aktif</div>
        <?php endif; ?>
    </div>
    
    <div class="stat-card card-danger">
        <div class="stat-header">
            <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
            <span class="stat-label">Tunggakan</span>
        </div>
        <div class="stat-value" style="font-size:1.3rem;"><?= formatRupiah($totalTunggakan) ?></div>
        <div class="stat-sub"><?= $totalTunggakan > 0 ? 'Segera lakukan pembayaran' : 'Tidak ada tunggakan' ?></div>
    </div>
    
    <div class="stat-card card-info">
        <div class="stat-header">
            <div class="stat-icon"><i class="fas fa-comment-dots"></i></div>
            <span class="stat-label">Keluhan Aktif</span>
        </div>
        <div class="stat-value"><?= $keluhanAktif ?></div>
        <div class="stat-sub"><?= $keluhanAktif > 0 ? 'Sedang dalam proses' : 'Tidak ada keluhan aktif' ?></div>
    </div>
</div>

<!-- Quick Actions -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-bolt"></i>&nbsp; Aksi Cepat</h2>
    </div>
    <div class="card-body">
        <div style="display:flex; gap:12px; flex-wrap:wrap;">
            <a href="<?= BASE_URL ?>/penghuni/tagihan.php" class="btn btn-primary">
                <i class="fas fa-credit-card"></i> Bayar Tagihan (Midtrans)
            </a>
            <a href="<?= BASE_URL ?>/penghuni/keluhan.php" class="btn btn-warning" style="color:#000;">
                <i class="fas fa-comment-dots"></i> Ajukan Keluhan
            </a>
            <a href="<?= BASE_URL ?>/penghuni/pengajuan_pindah.php" class="btn btn-outline">
                <i class="fas fa-exchange-alt"></i> Pindah Kamar
            </a>
            <a href="<?= BASE_URL ?>/penghuni/pembayaran.php" class="btn btn-outline">
                <i class="fas fa-history"></i> Riwayat Pembayaran
            </a>
        </div>
    </div>
</div>

<!-- Pembayaran Terakhir -->
<?php if ($lastPayment): ?>
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-check-circle" style="color:var(--success);"></i>&nbsp; Pembayaran Terakhir</h2>
    </div>
    <div class="card-body">
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px,1fr)); gap:20px;">
            <div>
                <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Periode</div>
                <div style="font-weight:600;"><?= htmlspecialchars($lastPayment['periode']) ?></div>
            </div>
            <div>
                <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Jumlah</div>
                <div style="font-weight:600;color:var(--success);"><?= formatRupiah($lastPayment['jumlah_bayar']) ?></div>
            </div>
            <div>
                <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Metode</div>
                <div style="font-weight:600;"><?= ucfirst($lastPayment['metode']) ?></div>
            </div>
            <div>
                <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Tanggal</div>
                <div style="font-weight:600;"><?= formatTanggal($lastPayment['tgl_bayar']) ?></div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>

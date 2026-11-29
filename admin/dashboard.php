<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin();
cekRole('admin');

$pageTitle = 'Dashboard';

// Statistik
$totalKamar = $pdo->query("SELECT COUNT(*) FROM kamar")->fetchColumn();
$kamarTerisi = $pdo->query("SELECT COUNT(*) FROM kamar WHERE status = 'terisi'")->fetchColumn();
$totalPenghuni = $pdo->query("SELECT COUNT(*) FROM penghuni WHERE status = 'aktif'")->fetchColumn();
$totalTunggakan = $pdo->query("SELECT COALESCE(SUM(sisa_tagihan), 0) FROM tunggakan")->fetchColumn();

// Pendapatan bulan ini
$bulanIni = date('Y-m');
$pendapatanBulanIni = $pdo->prepare("SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran WHERE DATE_FORMAT(tgl_bayar, '%Y-%m') = ?");
$pendapatanBulanIni->execute([$bulanIni]);
$pendapatanBulanIni = $pendapatanBulanIni->fetchColumn();

// Data chart - pendapatan 6 bulan terakhir
$chartData = [];
for ($i = 5; $i >= 0; $i--) {
    $bulan = date('Y-m', strtotime("-$i months"));
    $label = date('M Y', strtotime("-$i months"));
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran WHERE DATE_FORMAT(tgl_bayar, '%Y-%m') = ?");
    $stmt->execute([$bulan]);
    $chartData[] = ['label' => $label, 'value' => (int)$stmt->fetchColumn()];
}

// 5 Pembayaran terakhir
$recentPembayaran = $pdo->query("
    SELECT p.*, t.periode, ph.nama 
    FROM pembayaran p 
    JOIN tagihan t ON p.id_tagihan = t.id_tagihan 
    JOIN penghuni ph ON t.id_penghuni = ph.id_penghuni 
    ORDER BY p.tgl_bayar DESC LIMIT 5
")->fetchAll();

// 5 Keluhan terbaru
$recentKeluhan = $pdo->query("
    SELECT k.*, ph.nama 
    FROM keluhan k 
    JOIN penghuni ph ON k.id_penghuni = ph.id_penghuni 
    ORDER BY k.tgl_keluhan DESC LIMIT 5
")->fetchAll();

// Semua kamar untuk overview
$semuaKamar = $pdo->query("SELECT * FROM kamar ORDER BY no_kamar ASC")->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<!-- Stat Cards -->
<div class="stats-grid">
    <div class="stat-card card-primary">
        <div class="stat-header">
            <div class="stat-icon"><i class="fas fa-door-open"></i></div>
            <span class="stat-label">Total Kamar</span>
        </div>
        <div class="stat-value"><?= $totalKamar ?></div>
        <div class="stat-sub"><?= $kamarTerisi ?> terisi &bull; <?= $totalKamar - $kamarTerisi ?> tersedia</div>
    </div>
    
    <div class="stat-card card-success">
        <div class="stat-header">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <span class="stat-label">Penghuni Aktif</span>
        </div>
        <div class="stat-value"><?= $totalPenghuni ?></div>
        <div class="stat-sub">Penghuni terdaftar aktif</div>
    </div>
    
    <div class="stat-card card-warning">
        <div class="stat-header">
            <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
            <span class="stat-label">Pendapatan Bulan Ini</span>
        </div>
        <div class="stat-value" style="font-size:1.4rem;"><?= formatRupiah($pendapatanBulanIni) ?></div>
        <div class="stat-sub"><?= date('F Y') ?></div>
    </div>
    
    <div class="stat-card card-danger">
        <div class="stat-header">
            <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
            <span class="stat-label">Total Tunggakan</span>
        </div>
        <div class="stat-value" style="font-size:1.4rem;"><?= formatRupiah($totalTunggakan) ?></div>
        <div class="stat-sub">Belum terbayar</div>
    </div>
</div>

<!-- Charts & Room Grid -->
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-chart-bar"></i>&nbsp; Pendapatan 6 Bulan Terakhir</h2>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="revenueChart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-th"></i>&nbsp; Status Kamar</h2>
        </div>
        <div class="card-body">
            <div class="room-grid">
                <?php foreach ($semuaKamar as $kamar): ?>
                <div class="room-cell room-<?= strtolower($kamar['status']) ?>">
                    <span class="room-number"><?= htmlspecialchars($kamar['no_kamar']) ?></span>
                    <span class="room-status-text"><?= ucfirst($kamar['status']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="margin-top:15px; display:flex; gap:20px; font-size:0.75rem; color:var(--text-muted);">
                <span><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:var(--success);margin-right:5px;"></span>Tersedia</span>
                <span><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:var(--warning);margin-right:5px;"></span>Terisi</span>
                <span><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:var(--danger);margin-right:5px;"></span>Maintenance</span>
            </div>
        </div>
    </div>
</div>

<!-- Recent Tables -->
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-clock"></i>&nbsp; Pembayaran Terbaru</h2>
            <a href="<?= BASE_URL ?>/admin/pembayaran.php" class="btn btn-sm btn-outline">Lihat Semua</a>
        </div>
        <div class="card-body no-padding">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Penghuni</th>
                            <th>Periode</th>
                            <th>Jumlah</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recentPembayaran) > 0): ?>
                            <?php foreach ($recentPembayaran as $p): ?>
                            <tr>
                                <td><?= htmlspecialchars($p['nama']) ?></td>
                                <td><?= htmlspecialchars($p['periode']) ?></td>
                                <td><?= formatRupiah($p['jumlah_bayar']) ?></td>
                                <td><?= formatTanggal($p['tgl_bayar']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted" style="padding:30px;">Belum ada pembayaran</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-comment-dots"></i>&nbsp; Keluhan Terbaru</h2>
            <a href="<?= BASE_URL ?>/admin/keluhan.php" class="btn btn-sm btn-outline">Lihat Semua</a>
        </div>
        <div class="card-body no-padding">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Penghuni</th>
                            <th>Keluhan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recentKeluhan) > 0): ?>
                            <?php foreach ($recentKeluhan as $k): ?>
                            <tr>
                                <td><?= htmlspecialchars($k['nama']) ?></td>
                                <td><?= htmlspecialchars(mb_strimwidth($k['isi_keluhan'], 0, 40, '...')) ?></td>
                                <td><?= badgeStatus($k['status']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="text-center text-muted" style="padding:30px;">Belum ada keluhan</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('revenueChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($chartData, 'label')) ?>,
                datasets: [{
                    label: 'Pendapatan',
                    data: <?= json_encode(array_column($chartData, 'value')) ?>,
                    backgroundColor: 'rgba(27, 67, 44, 0.12)',
                    borderColor: 'rgba(27, 67, 44, 1)',
                    borderWidth: 2,
                    borderRadius: 8,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Rp ' + new Intl.NumberFormat('id-ID').format(context.raw);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(122, 141, 122, 0.06)' },
                        ticks: { color: '#7a8d7a', font: { size: 11 } }
                    },
                    y: {
                        grid: { color: 'rgba(122, 141, 122, 0.06)' },
                        ticks: {
                            color: '#7a8d7a',
                            font: { size: 11 },
                            callback: function(value) {
                                return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>


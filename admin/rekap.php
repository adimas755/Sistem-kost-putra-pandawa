<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin();
cekRole('admin');

$pageTitle = 'Rekap Keuangan';

// Pendapatan per bulan (12 bulan terakhir)
$rekapData = [];
for ($i = 11; $i >= 0; $i--) {
    $bulan = date('Y-m', strtotime("-$i months"));
    $label = date('M Y', strtotime("-$i months"));
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah_bayar), 0) as total, COUNT(*) as jumlah_trx FROM pembayaran WHERE DATE_FORMAT(tgl_bayar, '%Y-%m') = ?");
    $stmt->execute([$bulan]);
    $row = $stmt->fetch();
    $rekapData[] = ['bulan' => $label, 'total' => (int)$row['total'], 'trx' => (int)$row['jumlah_trx']];
}

$totalPemasukan = array_sum(array_column($rekapData, 'total'));
$totalTransaksi = array_sum(array_column($rekapData, 'trx'));
$totalTunggakan = $pdo->query("SELECT COALESCE(SUM(tu.sisa_tagihan), 0) FROM tunggakan tu JOIN tagihan t ON tu.id_tagihan = t.id_tagihan WHERE t.status != 'lunas' AND tu.sisa_tagihan > 0")->fetchColumn();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<!-- Summary Cards -->
<div class="stats-grid">
    <div class="stat-card card-success">
        <div class="stat-header">
            <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
            <span class="stat-label">Total Pemasukan (12 bln)</span>
        </div>
        <div class="stat-value" style="font-size:1.3rem;"><?= formatRupiah($totalPemasukan) ?></div>
    </div>
    <div class="stat-card card-primary">
        <div class="stat-header">
            <div class="stat-icon"><i class="fas fa-receipt"></i></div>
            <span class="stat-label">Total Transaksi</span>
        </div>
        <div class="stat-value"><?= $totalTransaksi ?></div>
    </div>
    <div class="stat-card card-danger">
        <div class="stat-header">
            <div class="stat-icon"><i class="fas fa-exclamation-circle"></i></div>
            <span class="stat-label">Total Tunggakan</span>
        </div>
        <div class="stat-value" style="font-size:1.3rem;"><?= formatRupiah($totalTunggakan) ?></div>
    </div>
</div>

<!-- Chart -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-chart-area"></i>&nbsp; Grafik Pendapatan 12 Bulan</h2>
    </div>
    <div class="card-body">
        <div class="chart-container" style="height:350px;">
            <canvas id="rekapChart"></canvas>
        </div>
    </div>
</div>

<!-- Tabel Rekap -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-table"></i>&nbsp; Detail Rekap Bulanan</h2>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th>Jumlah Transaksi</th>
                        <th>Total Pemasukan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_reverse($rekapData) as $r): ?>
                    <tr>
                        <td><?= $r['bulan'] ?></td>
                        <td><?= $r['trx'] ?> transaksi</td>
                        <td class="text-success fw-semibold"><?= formatRupiah($r['total']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('rekapChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($rekapData, 'bulan')) ?>,
                datasets: [{
                    label: 'Pendapatan',
                    data: <?= json_encode(array_column($rekapData, 'total')) ?>,
                    borderColor: '#1B432C',
                    backgroundColor: 'rgba(27, 67, 44, 0.12)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#1B432C',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                return 'Rp ' + new Intl.NumberFormat('id-ID').format(ctx.raw);
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { color: 'rgba(148,163,184,0.06)' }, ticks: { color: '#64748b', font: { size: 10 } } },
                    y: {
                        grid: { color: 'rgba(148,163,184,0.06)' },
                        ticks: {
                            color: '#64748b', font: { size: 10 },
                            callback: function(v) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(v); }
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

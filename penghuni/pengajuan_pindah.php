<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin(); cekRole('penghuni');
$pageTitle = 'Pindah Kamar';
$id_penghuni = $_SESSION['user_id'];

$myKamar = $pdo->prepare("SELECT k.* FROM kamar k JOIN penghuni p ON k.id_kamar = p.id_kamar WHERE p.id_penghuni = ?");
$myKamar->execute([$id_penghuni]); $myKamar = $myKamar->fetch();

$kamarTersedia = $pdo->query("SELECT * FROM kamar WHERE status = 'tersedia' ORDER BY no_kamar")->fetchAll();

$stmt = $pdo->prepare("SELECT pp.*, k.no_kamar, k.tipe FROM pengajuan_pindah pp JOIN kamar k ON pp.id_kamar = k.id_kamar WHERE pp.id_penghuni = ? ORDER BY pp.tgl_pengajuan DESC");
$stmt->execute([$id_penghuni]); $dataPengajuan = $stmt->fetchAll();

$hasPending = false;
foreach ($dataPengajuan as $dp) {
    if ($dp['status'] === 'pending') {
        $hasPending = true;
        break;
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="toolbar">
    <div>
        <span style="color:var(--text-muted);font-size:0.85rem;">Kamar saat ini: <strong style="color:var(--text-primary);"><?= htmlspecialchars($myKamar['no_kamar'] ?? '-') ?></strong> (<?= $myKamar['tipe'] ?? '-' ?>)</span>
    </div>
    <?php if ($hasPending): ?>
        <button class="btn btn-outline" style="opacity:0.7;cursor:not-allowed;" title="Anda masih memiliki permohonan pending" disabled>
            <i class="fas fa-clock"></i> Pengajuan Sedang Diproses
        </button>
    <?php else: ?>
        <button class="btn btn-primary" data-modal="addPindahModal">
            <i class="fas fa-exchange-alt"></i> Ajukan Pindah
        </button>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header"><h2><i class="fas fa-history"></i>&nbsp; Riwayat Pengajuan</h2></div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Kamar Tujuan</th><th>Tipe</th><th>Alasan</th><th>Tanggal</th><th>Status</th></tr></thead>
                <tbody>
                    <?php if (count($dataPengajuan) > 0): foreach ($dataPengajuan as $pp): ?>
                    <tr>
                        <td><?= htmlspecialchars($pp['no_kamar']) ?></td>
                        <td><?= htmlspecialchars($pp['tipe']) ?></td>
                        <td style="white-space:normal;max-width:250px;"><?= htmlspecialchars($pp['alasan']) ?></td>
                        <td><?= formatTanggal($pp['tgl_pengajuan']) ?></td>
                        <td><?= badgeStatus($pp['status']) ?></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="5" class="text-center text-muted" style="padding:40px;">Belum ada pengajuan pindah kamar</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ajukan Pindah -->
<div class="modal-overlay" id="addPindahModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-exchange-alt"></i>&nbsp; Ajukan Pindah Kamar</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/api/proses_pengajuan_pindah.php" method="POST">
            <input type="hidden" name="aksi" value="ajukan">
            <input type="hidden" name="id_penghuni" value="<?= $id_penghuni ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Kamar Tujuan</label>
                    <select class="form-control" name="id_kamar" required>
                        <option value="">Pilih Kamar Tujuan</option>
                        <?php foreach ($kamarTersedia as $k): ?>
                        <option value="<?= $k['id_kamar'] ?>"><?= htmlspecialchars($k['no_kamar']) ?> - <?= $k['tipe'] ?> (<?= formatRupiah($k['tarif']) ?>/bln)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Alasan Pindah</label>
                    <textarea class="form-control" name="alasan" rows="4" placeholder="Tuliskan alasan Anda ingin pindah kamar..." maxlength="500" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Ajukan</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

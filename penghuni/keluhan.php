<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin(); cekRole('penghuni');
$pageTitle = 'Keluhan';
$id_penghuni = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM keluhan WHERE id_penghuni = ? ORDER BY tgl_keluhan DESC");
$stmt->execute([$id_penghuni]); $dataKeluhan = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="toolbar">
    <div></div>
    <button class="btn btn-primary" data-modal="addKeluhanModal">
        <i class="fas fa-plus"></i> Ajukan Keluhan
    </button>
</div>

<div class="card">
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Tanggal</th><th>Isi Keluhan</th><th>Status</th></tr></thead>
                <tbody>
                    <?php if (count($dataKeluhan) > 0): foreach ($dataKeluhan as $k): ?>
                    <tr>
                        <td><?= formatTanggal($k['tgl_keluhan']) ?></td>
                        <td style="white-space:normal; max-width:400px;"><?= htmlspecialchars($k['isi_keluhan']) ?></td>
                        <td><?= badgeStatus($k['status']) ?></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="3" class="text-center text-muted" style="padding:40px;">Belum ada keluhan</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ajukan Keluhan -->
<div class="modal-overlay" id="addKeluhanModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-comment-dots"></i>&nbsp; Ajukan Keluhan</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/api/proses_keluhan.php" method="POST">
            <input type="hidden" name="aksi" value="tambah">
            <input type="hidden" name="id_penghuni" value="<?= $id_penghuni ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Isi Keluhan</label>
                    <textarea class="form-control" name="isi_keluhan" rows="5" placeholder="Tuliskan keluhan Anda secara detail..." maxlength="1000" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Kirim Keluhan</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

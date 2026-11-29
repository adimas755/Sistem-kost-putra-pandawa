<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin();
cekRole('admin');

$pageTitle = 'Keluhan';

$stmt = $pdo->query("SELECT k.*, p.nama, km.no_kamar FROM keluhan k JOIN penghuni p ON k.id_penghuni = p.id_penghuni JOIN kamar km ON p.id_kamar = km.id_kamar ORDER BY FIELD(k.status, 'baru', 'diproses', 'selesai'), k.tgl_keluhan DESC");
$dataKeluhan = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="toolbar">
    <div class="search-box">
        <span class="search-icon"><i class="fas fa-search"></i></span>
        <input type="text" id="tableSearch" placeholder="Cari keluhan...">
    </div>
    <div class="filter-group">
        <select onchange="filterTable(this, 3)">
            <option value="">Semua Status</option>
            <option value="baru">Baru</option>
            <option value="diproses">Diproses</option>
            <option value="selesai">Selesai</option>
        </select>
    </div>
</div>

<div class="card">
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Penghuni</th>
                        <th>Tanggal</th>
                        <th>Isi Keluhan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($dataKeluhan) > 0): ?>
                        <?php foreach ($dataKeluhan as $k): ?>
                        <tr>
                            <td><?= htmlspecialchars($k['nama']) ?> <small style="color:var(--text-muted);">(<?= $k['no_kamar'] ?>)</small></td>
                            <td><?= formatTanggal($k['tgl_keluhan']) ?></td>
                            <td style="white-space:normal; max-width:300px;"><?= htmlspecialchars($k['isi_keluhan']) ?></td>
                            <td><?= badgeStatus($k['status']) ?></td>
                            <td>
                                <form action="<?= BASE_URL ?>/api/proses_keluhan.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="aksi" value="update_status">
                                    <input type="hidden" name="id_keluhan" value="<?= $k['id_keluhan'] ?>">
                                    <select name="status" class="form-control" style="width:auto;padding:6px 30px 6px 10px;font-size:0.78rem;" onchange="this.form.submit()">
                                        <option value="baru" <?= $k['status'] === 'baru' ? 'selected' : '' ?>>Baru</option>
                                        <option value="diproses" <?= $k['status'] === 'diproses' ? 'selected' : '' ?>>Diproses</option>
                                        <option value="selesai" <?= $k['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                                    </select>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center text-muted" style="padding:40px;">Belum ada keluhan</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

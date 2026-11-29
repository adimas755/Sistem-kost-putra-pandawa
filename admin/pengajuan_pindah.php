<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin();
cekRole('admin');

$pageTitle = 'Pengajuan Pindah Kamar';

$stmt = $pdo->query("SELECT pp.*, p.nama, k_lama.no_kamar as kamar_lama, k_tujuan.no_kamar as kamar_tujuan, k_tujuan.tipe as tipe_tujuan FROM pengajuan_pindah pp JOIN penghuni p ON pp.id_penghuni = p.id_penghuni JOIN kamar k_lama ON p.id_kamar = k_lama.id_kamar JOIN kamar k_tujuan ON pp.id_kamar = k_tujuan.id_kamar ORDER BY FIELD(pp.status, 'pending', 'disetujui', 'ditolak'), pp.tgl_pengajuan DESC");
$dataPengajuan = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="toolbar">
    <div class="search-box">
        <span class="search-icon"><i class="fas fa-search"></i></span>
        <input type="text" id="tableSearch" placeholder="Cari pengajuan...">
    </div>
    <div class="filter-group">
        <select onchange="filterTable(this, 5)">
            <option value="">Semua Status</option>
            <option value="pending">Pending</option>
            <option value="disetujui">Disetujui</option>
            <option value="ditolak">Ditolak</option>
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
                        <th>Kamar Saat Ini</th>
                        <th>Kamar Tujuan</th>
                        <th>Alasan</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($dataPengajuan) > 0): ?>
                        <?php foreach ($dataPengajuan as $pp): ?>
                        <tr>
                            <td><?= htmlspecialchars($pp['nama']) ?></td>
                            <td><?= htmlspecialchars($pp['kamar_lama']) ?></td>
                            <td><?= htmlspecialchars($pp['kamar_tujuan']) ?> <small style="color:var(--text-muted);">(<?= $pp['tipe_tujuan'] ?>)</small></td>
                            <td style="white-space:normal; max-width:250px;"><?= htmlspecialchars($pp['alasan']) ?></td>
                            <td><?= formatTanggal($pp['tgl_pengajuan']) ?></td>
                            <td><?= badgeStatus($pp['status']) ?></td>
                            <td>
                                <?php if ($pp['status'] === 'pending'): ?>
                                <div class="action-btns">
                                    <a href="<?= BASE_URL ?>/api/proses_pengajuan_pindah.php?aksi=approve&id=<?= $pp['id_pengajuan'] ?>" class="action-btn btn-approve" title="Setujui" onclick="return confirm('Setujui pengajuan pindah kamar ini?')">
                                        <i class="fas fa-check"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/api/proses_pengajuan_pindah.php?aksi=reject&id=<?= $pp['id_pengajuan'] ?>" class="action-btn btn-delete" title="Tolak" onclick="return confirm('Tolak pengajuan pindah kamar ini?')">
                                        <i class="fas fa-times"></i>
                                    </a>
                                </div>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center text-muted" style="padding:40px;">Belum ada pengajuan pindah kamar</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

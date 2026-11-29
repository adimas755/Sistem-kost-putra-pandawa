<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin();
cekRole('admin');

$pageTitle = 'Pembayaran';

$stmt = $pdo->query("SELECT pb.*, t.periode, t.jumlah as jumlah_tagihan, t.status as status_tagihan, ph.nama, k.no_kamar, pg.nama as nama_pengelola 
                     FROM pembayaran pb 
                     JOIN tagihan t ON pb.id_tagihan = t.id_tagihan 
                     JOIN penghuni ph ON t.id_penghuni = ph.id_penghuni 
                     JOIN kamar k ON ph.id_kamar = k.id_kamar 
                     LEFT JOIN pengelola pg ON pb.id_pengelola = pg.id_pengelola 
                     ORDER BY pb.tgl_bayar DESC, pb.id_pembayaran DESC");
$dataPembayaran = $stmt->fetchAll();

// Tagihan yang belum lunas (belum bayar atau sebagian/dp)
$tagihanBelumLunas = $pdo->query("SELECT t.*, p.nama, k.no_kamar, COALESCE(SUM(pb.jumlah_bayar), 0) AS total_terbayar 
                                 FROM tagihan t 
                                 JOIN penghuni p ON t.id_penghuni = p.id_penghuni 
                                 JOIN kamar k ON p.id_kamar = k.id_kamar 
                                 LEFT JOIN pembayaran pb ON t.id_tagihan = pb.id_tagihan
                                 WHERE t.status IN ('belum bayar', 'sebagian') 
                                 GROUP BY t.id_tagihan
                                 ORDER BY t.jatuh_tempo ASC")->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="toolbar">
    <div class="search-box">
        <span class="search-icon"><i class="fas fa-search"></i></span>
        <input type="text" id="tableSearch" placeholder="Cari pembayaran...">
    </div>
    <div class="filter-group">
        <button class="btn btn-primary" data-modal="addPembayaranModal">
            <i class="fas fa-plus"></i> Catat Pembayaran Baru
        </button>
    </div>
</div>

<div class="card">
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Penghuni</th>
                        <th>Periode</th>
                        <th>Jumlah Bayar</th>
                        <th>Metode</th>
                        <th>Tgl Bayar</th>
                        <th>Dicatat Oleh</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($dataPembayaran) > 0): ?>
                        <?php foreach ($dataPembayaran as $p): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($p['nama']) ?></strong> 
                                <small style="color:var(--text-muted);">(Kamar <?= $p['no_kamar'] ?>)</small>
                            </td>
                            <td><?= htmlspecialchars($p['periode']) ?></td>
                            <td>
                                <strong class="text-success"><?= formatRupiah($p['jumlah_bayar']) ?></strong>
                            </td>
                            <td>
                                <span class="badge <?= $p['metode'] === 'cash' ? 'badge-success' : 'badge-info' ?>">
                                    <?= ucfirst($p['metode']) ?>
                                </span>
                            </td>
                            <td><?= formatTanggal($p['tgl_bayar']) ?></td>
                            <td><?= htmlspecialchars($p['nama_pengelola'] ?? '-') ?></td>
                            <td>
                                <button class="action-btn btn-delete" title="Hapus Catatan Pembayaran" data-delete="<?= BASE_URL ?>/api/proses_pembayaran.php?aksi=hapus&id=<?= $p['id_pembayaran'] ?>" data-name="Pembayaran <?= htmlspecialchars($p['nama'], ENT_QUOTES) ?> (<?= formatRupiah($p['jumlah_bayar']) ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center text-muted" style="padding:40px;">Belum ada riwayat pembayaran</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Catat Pembayaran -->
<div class="modal-overlay" id="addPembayaranModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-money-bill-wave text-success"></i>&nbsp; Catat Pembayaran / DP</h3>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/api/proses_pembayaran.php" method="POST" id="formCatatBayar" onsubmit="this.querySelector('button[type=submit]').disabled=true;">
            <input type="hidden" name="aksi" value="tambah">
            <input type="hidden" name="submit_token" value="<?= bin2hex(random_bytes(16)) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Pilih Tagihan</label>
                    <select class="form-control" name="id_tagihan" id="selectTagihan" required>
                        <option value="">-- Pilih Tagihan Belum Lunas --</option>
                        <?php foreach ($tagihanBelumLunas as $t): 
                            $sisa = max(0, $t['jumlah'] - $t['total_terbayar']);
                        ?>
                        <option value="<?= $t['id_tagihan'] ?>" data-total="<?= $t['jumlah'] ?>" data-sisa="<?= $sisa ?>" data-terbayar="<?= $t['total_terbayar'] ?>">
                            <?= htmlspecialchars($t['nama']) ?> (Kmr <?= $t['no_kamar'] ?>) | <?= $t['periode'] ?> | Sisa: <?= formatRupiah($sisa) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Jumlah Bayar (Rp)</label>
                        <input type="number" class="form-control" name="jumlah_bayar" id="jumlahBayar" placeholder="Contoh: 500000" min="1" step="1" required>
                        <small style="font-size:0.75rem;color:var(--text-muted);margin-top:3px;display:block;">Bisa diisi nominal DP atau sisa pelunasan.</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal Bayar</label>
                        <input type="date" class="form-control" name="tgl_bayar" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Metode Pembayaran</label>
                    <select class="form-control" name="metode" required>
                        <option value="cash">Tunai (Cash)</option>
                        <option value="transfer">Transfer Bank</option>
                        <option value="qris">QRIS</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-check-circle"></i> Simpan Pembayaran</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('selectTagihan')?.addEventListener('change', function() {
    const selected = this.options[this.selectedIndex];
    const sisa = selected.getAttribute('data-sisa');
    if (sisa) {
        document.getElementById('jumlahBayar').value = sisa;
        document.getElementById('jumlahBayar').min = "1";
        document.getElementById('jumlahBayar').max = sisa;
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
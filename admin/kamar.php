<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin();
cekRole('admin');

$pageTitle = 'Data Kamar';

// Ambil semua kamar
$stmt = $pdo->query("SELECT * FROM kamar ORDER BY no_kamar ASC");
$dataKamar = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="toolbar">
    <div class="search-box">
        <span class="search-icon"><i class="fas fa-search"></i></span>
        <input type="text" id="tableSearch" placeholder="Cari kamar...">
    </div>
    <div class="filter-group">
        <select onchange="filterTable(this, 3)">
            <option value="">Semua Status</option>
            <option value="tersedia">Tersedia</option>
            <option value="terisi">Terisi</option>
            <option value="maintenance">Maintenance</option>
        </select>
        <button class="btn btn-primary" data-modal="addKamarModal">
            <i class="fas fa-plus"></i> Tambah Kamar
        </button>
    </div>
</div>

<div class="card">
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No. Kamar</th>
                        <th>Tipe</th>
                        <th>Tarif/Bulan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($dataKamar) > 0): ?>
                        <?php foreach ($dataKamar as $k): ?>
                        <tr>
                            <td><?= htmlspecialchars($k['no_kamar']) ?></td>
                            <td><?= htmlspecialchars($k['tipe']) ?></td>
                            <td><?= formatRupiah($k['tarif']) ?></td>
                            <td><?= badgeStatus($k['status']) ?></td>
                            <td>
                                <div class="action-btns">
                                    <button class="action-btn btn-edit" title="Edit" onclick="editItem('editKamarModal', {id_kamar:'<?= $k['id_kamar'] ?>', no_kamar:'<?= htmlspecialchars($k['no_kamar']) ?>', tipe:'<?= htmlspecialchars($k['tipe']) ?>', tarif:'<?= $k['tarif'] ?>', status:'<?= $k['status'] ?>'})">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="action-btn btn-delete" title="Hapus" data-delete="<?= BASE_URL ?>/api/proses_kamar.php?aksi=hapus&id=<?= $k['id_kamar'] ?>" data-name="Kamar <?= htmlspecialchars($k['no_kamar']) ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center text-muted" style="padding:40px;">
                            <div class="empty-state">
                                <div class="empty-icon"><i class="fas fa-door-open"></i></div>
                                <h3>Belum ada data kamar</h3>
                                <p>Klik tombol "Tambah Kamar" untuk menambahkan kamar baru</p>
                            </div>
                        </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Kamar -->
<div class="modal-overlay" id="addKamarModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle"></i>&nbsp; Tambah Kamar</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/api/proses_kamar.php" method="POST">
            <input type="hidden" name="aksi" value="tambah">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">No. Kamar</label>
                    <input type="text" class="form-control" name="no_kamar" placeholder="Contoh: A1" maxlength="10" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tipe</label>
                        <select class="form-control" name="tipe" required>
                            <option value="">Pilih Tipe</option>
                            <option value="Standard">Standard</option>
                            <option value="Deluxe">Deluxe</option>
                            <option value="Suite">Suite</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tarif/Bulan (Rp)</label>
                        <input type="number" class="form-control" name="tarif" placeholder="800000" min="1" step="1" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select class="form-control" name="status" required>
                        <option value="tersedia">Tersedia</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kamar -->
<div class="modal-overlay" id="editKamarModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i>&nbsp; Edit Kamar</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/api/proses_kamar.php" method="POST">
            <input type="hidden" name="aksi" value="edit">
            <input type="hidden" name="id_kamar" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">No. Kamar</label>
                    <input type="text" class="form-control" name="no_kamar" maxlength="10" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tipe</label>
                        <select class="form-control" name="tipe" required>
                            <option value="Standard">Standard</option>
                            <option value="Deluxe">Deluxe</option>
                            <option value="Suite">Suite</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tarif/Bulan (Rp)</label>
                        <input type="number" class="form-control" name="tarif" min="1" step="1" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select class="form-control" name="status" required>
                        <option value="tersedia">Tersedia</option>
                        <option value="terisi">Terisi</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

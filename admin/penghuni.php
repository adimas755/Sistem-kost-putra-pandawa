<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin();
cekRole('admin');

$pageTitle = 'Data Penghuni';

// Data form tersimpan dari session jika validasi gagal
$formPenghuni = $_SESSION['form_penghuni'] ?? [];
unset($_SESSION['form_penghuni']);

// Ambil data penghuni dengan info kamar
$stmt = $pdo->query("SELECT p.*, k.no_kamar, k.tipe FROM penghuni p LEFT JOIN kamar k ON p.id_kamar = k.id_kamar ORDER BY p.nama ASC");
$dataPenghuni = $stmt->fetchAll();

// Kamar tersedia untuk dropdown
$kamarTersedia = $pdo->query("SELECT * FROM kamar WHERE status = 'tersedia' ORDER BY no_kamar ASC")->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="toolbar">
    <div class="search-box">
        <span class="search-icon"><i class="fas fa-search"></i></span>
        <input type="text" id="tableSearch" placeholder="Cari penghuni...">
    </div>
    <div class="filter-group">
        <select onchange="filterTable(this, 5)">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
        </select>
        <button class="btn btn-primary" data-modal="addPenghuniModal">
            <i class="fas fa-plus"></i> Tambah Penghuni
        </button>
    </div>
</div>

<div class="card">
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Kamar</th>
                        <th>No. HP</th>
                        <th>No. KTP</th>
                        <th>Tgl Masuk</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($dataPenghuni) > 0): ?>
                        <?php foreach ($dataPenghuni as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['nama']) ?></td>
                            <td><?= htmlspecialchars($p['no_kamar'] ?? '-') ?> <small style="color:var(--text-muted);">(<?= htmlspecialchars($p['tipe'] ?? '') ?>)</small></td>
                            <td><?= htmlspecialchars($p['no_hp'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($p['no_ktp'] ?? '-') ?></td>
                            <td><?= formatTanggal($p['tgl_masuk']) ?></td>
                            <td><?= badgeStatus($p['status']) ?></td>
                            <td>
                                <div class="action-btns">
                                    <button class="action-btn btn-edit" title="Edit" onclick="editItem('editPenghuniModal', {id_penghuni:'<?= $p['id_penghuni'] ?>', id_kamar:'<?= $p['id_kamar'] ?>', nama:'<?= htmlspecialchars($p['nama'], ENT_QUOTES) ?>', no_hp:'<?= htmlspecialchars($p['no_hp'] ?? '') ?>', no_ktp:'<?= htmlspecialchars($p['no_ktp'] ?? '') ?>', tgl_masuk:'<?= $p['tgl_masuk'] ?>', status:'<?= $p['status'] ?>', username:'<?= htmlspecialchars($p['username']) ?>'})">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="action-btn btn-delete" title="Hapus" data-delete="<?= BASE_URL ?>/api/proses_penghuni.php?aksi=hapus&id=<?= $p['id_penghuni'] ?>" data-name="<?= htmlspecialchars($p['nama']) ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center text-muted" style="padding:40px;">
                            <div class="empty-state">
                                <div class="empty-icon"><i class="fas fa-users"></i></div>
                                <h3>Belum ada data penghuni</h3>
                                <p>Klik tombol "Tambah Penghuni" untuk mendaftarkan penghuni baru</p>
                            </div>
                        </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Penghuni -->
<div class="modal-overlay" id="addPenghuniModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus"></i>&nbsp; Tambah Penghuni</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/api/proses_penghuni.php" method="POST">
            <input type="hidden" name="aksi" value="tambah">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" class="form-control" name="nama" maxlength="100" value="<?= htmlspecialchars($formPenghuni['nama'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Kamar</label>
                    <select class="form-control" name="id_kamar" required>
                        <option value="">Pilih Kamar</option>
                        <?php foreach ($kamarTersedia as $k): ?>
                        <option value="<?= $k['id_kamar'] ?>" <?= (isset($formPenghuni['id_kamar']) && $formPenghuni['id_kamar'] == $k['id_kamar']) ? 'selected' : '' ?>><?= htmlspecialchars($k['no_kamar']) ?> - <?= htmlspecialchars($k['tipe']) ?> (<?= formatRupiah($k['tarif']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">No. HP</label>
                        <input type="tel" class="form-control" name="no_hp" placeholder="Contoh: 081234567890" pattern="(\+?[0-9]{10,15})" maxlength="16" value="<?= htmlspecialchars($formPenghuni['no_hp'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">No. KTP</label>
                        <input type="text" class="form-control" name="no_ktp" placeholder="16 digit NIK" pattern="[0-9]{16}" minlength="16" maxlength="16" value="<?= htmlspecialchars($formPenghuni['no_ktp'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Masuk</label>
                    <input type="date" class="form-control" name="tgl_masuk" value="<?= htmlspecialchars($formPenghuni['tgl_masuk'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div style="border-top:1px solid var(--border-color); margin:20px 0; padding-top:20px;">
                    <div class="nav-label" style="padding:0; margin-bottom:12px;">AKUN LOGIN PENGHUNI</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" maxlength="50" pattern="^[a-zA-Z0-9_.]+$" value="<?= htmlspecialchars($formPenghuni['username'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" minlength="6" required>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Penghuni -->
<div class="modal-overlay" id="editPenghuniModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-user-edit"></i>&nbsp; Edit Penghuni</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/api/proses_penghuni.php" method="POST">
            <input type="hidden" name="aksi" value="edit">
            <input type="hidden" name="id_penghuni" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" class="form-control" name="nama" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Kamar</label>
                    <select class="form-control" name="id_kamar" required>
                        <?php 
                        $allKamar = $pdo->query("SELECT * FROM kamar ORDER BY no_kamar")->fetchAll();
                        foreach ($allKamar as $k): ?>
                        <option value="<?= $k['id_kamar'] ?>"><?= htmlspecialchars($k['no_kamar']) ?> - <?= htmlspecialchars($k['tipe']) ?> (<?= $k['status'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">No. HP</label>
                        <input type="tel" class="form-control" name="no_hp" placeholder="Contoh: 081234567890" pattern="(\+?[0-9]{10,15})" maxlength="16" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">No. KTP</label>
                        <input type="text" class="form-control" name="no_ktp" placeholder="16 digit NIK" pattern="[0-9]{16}" minlength="16" maxlength="16" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tanggal Masuk</label>
                        <input type="date" class="form-control" name="tgl_masuk" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select class="form-control" name="status" required>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div style="border-top:1px solid var(--border-color); margin:20px 0; padding-top:20px;">
                    <div class="nav-label" style="padding:0; margin-bottom:12px;">AKUN LOGIN</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" maxlength="50" pattern="^[a-zA-Z0-9_.]+$" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Password Baru <small style="color:var(--text-muted);">(kosongkan jika tidak diubah, min 6 karakter)</small></label>
                            <input type="password" class="form-control" name="password" minlength="6">
                        </div>
                    </div>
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

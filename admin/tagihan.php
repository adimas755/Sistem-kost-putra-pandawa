<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin();
cekRole('admin');

$pageTitle = 'Tagihan';

$stmt = $pdo->query("SELECT t.*, p.nama, k.no_kamar, COALESCE(SUM(pb.jumlah_bayar), 0) AS total_terbayar 
                     FROM tagihan t 
                     JOIN penghuni p ON t.id_penghuni = p.id_penghuni 
                     JOIN kamar k ON p.id_kamar = k.id_kamar 
                     LEFT JOIN pembayaran pb ON t.id_tagihan = pb.id_tagihan
                     GROUP BY t.id_tagihan
                     ORDER BY t.jatuh_tempo DESC");
$dataTagihan = $stmt->fetchAll();

$penghuniAktif = $pdo->query("SELECT p.*, k.no_kamar, k.tarif FROM penghuni p JOIN kamar k ON p.id_kamar = k.id_kamar WHERE p.status = 'aktif'")->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="toolbar">
    <div class="search-box">
        <span class="search-icon"><i class="fas fa-search"></i></span>
        <input type="text" id="tableSearch" placeholder="Cari tagihan...">
    </div>
    <div class="filter-group">
        <select onchange="filterTable(this, 4)">
            <option value="">Semua Status</option>
            <option value="belum bayar">Belum Bayar</option>
            <option value="sebagian">Sebagian (DP)</option>
            <option value="lunas">Lunas</option>
        </select>
        <button type="button" class="btn btn-outline" data-modal="autoGenerateModal" style="background:#E6EFE8;color:#1B432C;border-color:#C2DEC8;font-weight:600;">
            <i class="fas fa-magic"></i> Auto-Generate Tagihan
        </button>
        <button class="btn btn-primary" data-modal="addTagihanModal">
            <i class="fas fa-plus"></i> Buat Manual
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
                        <th>Total & Rincian</th>
                        <th>Jatuh Tempo</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($dataTagihan) > 0): ?>
                        <?php foreach ($dataTagihan as $t): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($t['nama']) ?></strong> 
                                <small style="color:var(--text-muted);">(Kamar <?= $t['no_kamar'] ?>)</small>
                            </td>
                            <td><?= htmlspecialchars($t['periode']) ?></td>
                            <td>
                                <strong><?= formatRupiah($t['jumlah']) ?></strong>
                                <?php if ($t['total_terbayar'] > 0 && $t['status'] !== 'lunas'): 
                                    $sisa = max(0, $t['jumlah'] - $t['total_terbayar']);
                                ?>
                                <div style="font-size:0.75rem;margin-top:3px;line-height:1.4;">
                                    <span style="color:var(--success);font-weight:600;">✓ Masuk: <?= formatRupiah($t['total_terbayar']) ?></span><br>
                                    <span style="color:var(--danger);font-weight:700;">Sisa: <?= formatRupiah($sisa) ?></span>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td><?= formatTanggal($t['jatuh_tempo']) ?></td>
                            <td><?= badgeStatus($t['status']) ?></td>
                            <td>
                                <div class="action-btns" style="display:flex;gap:6px;align-items:center;">
                                    <?php if ($t['status'] !== 'lunas'): 
                                        $sisa = max(0, $t['jumlah'] - $t['total_terbayar']);
                                        $btnText = ($t['total_terbayar'] > 0) ? 'Pelunasan / Cicil' : 'Bayar / DP';
                                    ?>
                                    <button type="button" class="btn btn-success btn-sm" style="padding:4px 8px;font-size:0.75rem;font-weight:600;" onclick="bukaBayarCash('<?= $t['id_tagihan'] ?>', '<?= htmlspecialchars($t['nama'], ENT_QUOTES) ?>', '<?= htmlspecialchars($t['periode'], ENT_QUOTES) ?>', '<?= formatRupiah($t['jumlah']) ?>', '<?= $sisa ?>', '<?= formatRupiah($t['total_terbayar']) ?>', '<?= formatRupiah($sisa) ?>')" title="Catat Pembayaran / DP">
                                        <i class="fas fa-money-bill-wave"></i> <?= $btnText ?>
                                    </button>
                                    <?php endif; ?>
                                    <button class="action-btn btn-edit" title="Edit" onclick="editItem('editTagihanModal', {id_tagihan:'<?= $t['id_tagihan'] ?>', id_penghuni:'<?= $t['id_penghuni'] ?>', periode:'<?= htmlspecialchars($t['periode'], ENT_QUOTES) ?>', jumlah:'<?= $t['jumlah'] ?>', jatuh_tempo:'<?= $t['jatuh_tempo'] ?>', status:'<?= $t['status'] ?>'})">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="action-btn btn-delete" title="Hapus" data-delete="<?= BASE_URL ?>/api/proses_tagihan.php?aksi=hapus&id=<?= $t['id_tagihan'] ?>" data-name="Tagihan <?= htmlspecialchars($t['nama'], ENT_QUOTES) ?> - <?= htmlspecialchars($t['periode'], ENT_QUOTES) ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-muted" style="padding:40px;">Belum ada tagihan</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Tagihan Manual -->
<div class="modal-overlay" id="addTagihanModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-plus"></i>&nbsp; Buat Tagihan Manual</h3>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/api/proses_tagihan.php" method="POST">
            <input type="hidden" name="aksi" value="tambah">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Penghuni</label>
                    <select class="form-control" name="id_penghuni" required>
                        <option value="">-- Pilih Penghuni --</option>
                        <?php foreach ($penghuniAktif as $p): ?>
                        <option value="<?= $p['id_penghuni'] ?>" data-tarif="<?= $p['tarif'] ?>"><?= htmlspecialchars($p['nama']) ?> - Kamar <?= $p['no_kamar'] ?> (<?= formatRupiah($p['tarif']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Periode</label>
                        <input type="text" class="form-control" name="periode" placeholder="Contoh: Oktober 2026" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jumlah (Rp)</label>
                        <input type="number" class="form-control" name="jumlah" id="jumlahTagihan" min="1" step="1" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Jatuh Tempo</label>
                    <input type="date" class="form-control" name="jatuh_tempo" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Auto Generate Tagihan -->
<div class="modal-overlay" id="autoGenerateModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-magic" style="color:var(--accent-primary);"></i>&nbsp; Auto-Generate Tagihan Bulanan</h3>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/api/proses_tagihan.php" method="POST">
            <input type="hidden" name="aksi" value="auto_generate">
            <div class="modal-body">
                <div style="background:var(--bg-secondary);border:1px solid var(--border-color);padding:14px 16px;border-radius:var(--radius-md);margin-bottom:18px;font-size:0.83rem;color:var(--text-secondary);line-height:1.5;">
                    <i class="fas fa-info-circle text-info"></i> Fitur ini akan otomatis memeriksa seluruh penghuni berstatus <strong>Aktif</strong> dan membuatkan tagihan sesuai tarif kamar masing-masing. Jika tagihan pada periode tersebut sudah ada, sistem otomatis <strong>melewatinya</strong> untuk mencegah duplikasi.
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Bulan Tagihan</label>
                        <select class="form-control" name="bulan" required>
                            <?php
                            $namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                            $bulanSekarang = (int)date('n');
                            foreach ($namaBulan as $idx => $b):
                                $selected = ($idx + 1 === $bulanSekarang) ? 'selected' : '';
                            ?>
                            <option value="<?= $b ?>" <?= $selected ?>><?= $b ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tahun</label>
                        <input type="number" class="form-control" name="tahun" value="<?= date('Y') ?>" min="2020" max="2050" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Jatuh Tempo</label>
                    <input type="date" class="form-control" name="jatuh_tempo" value="<?= date('Y-m-10', strtotime('+1 month')) ?>" required>
                    <small style="font-size:0.75rem;color:var(--text-muted);margin-top:4px;display:block;">Batas akhir pembayaran sebelum masuk ke daftar tunggakan.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-bolt"></i> Generate Tagihan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Tagihan -->
<div class="modal-overlay" id="editTagihanModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i>&nbsp; Edit Tagihan</h3>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/api/proses_tagihan.php" method="POST">
            <input type="hidden" name="aksi" value="edit">
            <input type="hidden" name="id_tagihan" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Penghuni</label>
                    <select class="form-control" name="id_penghuni" required>
                        <?php foreach ($penghuniAktif as $p): ?>
                        <option value="<?= $p['id_penghuni'] ?>"><?= htmlspecialchars($p['nama']) ?> - Kamar <?= $p['no_kamar'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Periode</label>
                        <input type="text" class="form-control" name="periode" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jumlah (Rp)</label>
                        <input type="number" class="form-control" name="jumlah" min="1" step="1" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Jatuh Tempo</label>
                        <input type="date" class="form-control" name="jatuh_tempo" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select class="form-control" name="status" required>
                            <option value="belum bayar">Belum Bayar</option>
                            <option value="sebagian">Sebagian (DP)</option>
                            <option value="lunas">Lunas</option>
                        </select>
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

<!-- Modal Catat Pembayaran / DP / Pelunasan -->
<div class="modal-overlay" id="bayarCashModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-money-bill-wave text-success"></i>&nbsp; Catat Pembayaran / DP</h3>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <form action="<?= BASE_URL ?>/api/proses_pembayaran.php" method="POST" onsubmit="this.querySelector('button[type=submit]').disabled=true;">
            <input type="hidden" name="aksi" value="bayar_cash_direct">
            <input type="hidden" name="id_tagihan" id="cashIdTagihan" value="">
            <input type="hidden" name="submit_token" value="<?= bin2hex(random_bytes(16)) ?>">
            <div class="modal-body">
                <div style="background:var(--success-bg);border:1px solid rgba(27,67,44,0.15);padding:16px;border-radius:var(--radius-md);margin-bottom:18px;">
                    <div style="font-size:0.75rem;font-weight:600;color:var(--text-muted);margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px;">Penghuni & Periode</div>
                    <div style="font-size:1.05rem;font-weight:700;color:var(--text-primary);" id="cashNamaPeriode">-</div>
                    
                    <div style="display:flex;justify-content:space-between;margin-top:12px;padding-top:10px;border-top:1px dashed rgba(27,67,44,0.2);">
                        <div>
                            <div style="font-size:0.72rem;color:var(--text-muted);">TOTAL TAGIHAN</div>
                            <div style="font-size:1rem;font-weight:700;color:var(--text-primary);" id="cashTotalJumlah">-</div>
                        </div>
                        <div>
                            <div style="font-size:0.72rem;color:var(--text-muted);">SUDAH DIBAYAR</div>
                            <div style="font-size:1rem;font-weight:700;color:var(--success);" id="cashSudahBayar">-</div>
                        </div>
                        <div>
                            <div style="font-size:0.72rem;color:var(--text-muted);">SISA TAGIHAN</div>
                            <div style="font-size:1.1rem;font-weight:800;color:var(--danger);" id="cashSisaTagihan">-</div>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nominal Pembayaran (Rp)</label>
                        <input type="number" class="form-control" name="jumlah_bayar" id="cashJumlahBayar" placeholder="Contoh: 300000" min="1" step="1" required>
                        <small style="font-size:0.75rem;color:var(--text-muted);margin-top:3px;display:block;">Bisa diisi nominal DP/cicilan atau sisa lunas.</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Metode</label>
                        <select class="form-control" name="metode" required>
                            <option value="cash">Tunai (Cash)</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Tanggal Pembayaran</label>
                    <input type="date" class="form-control" name="tgl_bayar" value="<?= date('Y-m-d') ?>" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check-circle"></i> Simpan Pembayaran
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Auto-fill jumlah tagihan berdasarkan tarif kamar
document.querySelector('#addTagihanModal select[name="id_penghuni"]')?.addEventListener('change', function() {
    const selected = this.options[this.selectedIndex];
    const tarif = selected.getAttribute('data-tarif');
    if (tarif) document.getElementById('jumlahTagihan').value = tarif;
});

function bukaBayarCash(id, nama, periode, total, sisaRaw, sudahBayarFmt, sisaFmt) {
    document.getElementById('cashIdTagihan').value = id;
    document.getElementById('cashNamaPeriode').textContent = nama + ' (' + periode + ')';
    document.getElementById('cashTotalJumlah').textContent = total;
    document.getElementById('cashSudahBayar').textContent = sudahBayarFmt;
    document.getElementById('cashSisaTagihan').textContent = sisaFmt;
    
    // Default input ke sisa tagihan
    document.getElementById('cashJumlahBayar').value = sisaRaw;
    document.getElementById('cashJumlahBayar').min = "1";
    document.getElementById('cashJumlahBayar').max = sisaRaw;
    
    openModal('bayarCashModal');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
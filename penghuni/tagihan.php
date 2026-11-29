<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
cekLogin(); cekRole('penghuni');
$pageTitle = 'Tagihan Saya';
$id_penghuni = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT t.*, COALESCE(SUM(pb.jumlah_bayar), 0) AS total_terbayar 
                       FROM tagihan t 
                       LEFT JOIN pembayaran pb ON t.id_tagihan = pb.id_tagihan 
                       WHERE t.id_penghuni = ? 
                       GROUP BY t.id_tagihan 
                       ORDER BY t.jatuh_tempo DESC");
$stmt->execute([$id_penghuni]); 
$dataTagihan = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<!-- Midtrans Snap JS -->
<script src="<?= MIDTRANS_SNAP_JS ?>" data-client-key="<?= MIDTRANS_CLIENT_KEY ?>"></script>

<div class="card">
    <div class="card-header flex-between">
        <h3><i class="fas fa-file-invoice-dollar"></i>&nbsp; Daftar Tagihan Sewa</h3>
    </div>
    <div class="card-body no-padding">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th>Total & Rincian</th>
                        <th>Jatuh Tempo</th>
                        <th>Status</th>
                        <th>Aksi Pembayaran</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($dataTagihan) > 0): foreach ($dataTagihan as $t): 
                        $sisa = max(0, $t['jumlah'] - $t['total_terbayar']);
                    ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($t['periode']) ?></td>
                        <td>
                            <strong><?= formatRupiah($t['jumlah']) ?></strong>
                            <?php if ($t['total_terbayar'] > 0 && $t['status'] !== 'lunas'): ?>
                            <div style="font-size:0.75rem;margin-top:3px;line-height:1.4;">
                                <span style="color:var(--success);font-weight:600;">✓ DP Terbayar: <?= formatRupiah($t['total_terbayar']) ?></span><br>
                                <span style="color:var(--danger);font-weight:700;">Sisa Pelunasan: <?= formatRupiah($sisa) ?></span>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td><?= formatTanggal($t['jatuh_tempo']) ?></td>
                        <td><?= badgeStatus($t['status']) ?></td>
                        <td>
                            <?php if ($t['status'] !== 'lunas'): 
                                $bayarText = ($t['total_terbayar'] > 0) ? 'Bayar Sisa (' . formatRupiah($sisa) . ')' : 'Bayar Online';
                                $cashText = ($t['total_terbayar'] > 0) ? 'Bayar Sisa Cash' : 'Bayar Cash / DP';
                            ?>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <button type="button" class="btn btn-primary btn-sm btn-pay-midtrans" data-id="<?= $t['id_tagihan'] ?>">
                                        <i class="fas fa-credit-card"></i> <?= $bayarText ?>
                                    </button>
                                    <button type="button" class="btn btn-outline btn-sm" onclick="showCashModal('<?= htmlspecialchars($t['periode'], ENT_QUOTES) ?>', '<?= formatRupiah($sisa) ?>', '<?= formatRupiah($t['total_terbayar']) ?>')">
                                        <i class="fas fa-money-bill-wave"></i> <?= $cashText ?>
                                    </button>
                                </div>
                            <?php else: ?>
                                <span class="badge badge-success"><span class="badge-dot"></span>Lunas</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="5" class="text-center text-muted" style="padding:40px;">Belum ada tagihan</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Info Pembayaran Cash -->
<div class="modal-overlay" id="cashModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-money-bill-wave" style="color:var(--success);"></i>&nbsp; Petunjuk Pembayaran Tunai (Cash / DP)</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body" style="padding:20px;">
            <div class="alert alert-info" style="margin-bottom:15px; background:rgba(27,67,44,0.08); border-left:4px solid var(--accent-primary); padding:12px; border-radius:var(--radius-md);">
                <i class="fas fa-info-circle" style="color:var(--accent-primary);"></i> <strong>Pembayaran Tunai Langsung / DP</strong>
            </div>
            <p style="margin-bottom:10px;">Untuk melakukan pembayaran sewa secara <strong>Cash / Tunai / DP</strong>:</p>
            <ol style="padding-left:20px; line-height:1.6; margin-bottom:15px; color:var(--text-secondary);">
                <li>Silakan serahkan uang tunai (bisa bayar DP atau langsung sisa pelunasan <strong id="cashModalAmount" style="color:var(--success);"></strong>) untuk periode <strong id="cashModalPeriode"></strong> langsung kepada <strong>Pengelola / Admin Kost</strong>.</li>
                <li>Setelah uang diterima, Admin akan mencatat pembayaran di sistem.</li>
                <li>Jika membayar DP, status tagihan akan berubah menjadi <strong>Sebagian (DP)</strong>. Jika sudah lunas, otomatis berubah menjadi <strong>Lunas</strong>.</li>
            </ol>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-primary" data-dismiss="modal">Mengerti</button>
        </div>
    </div>
</div>

<script>
function showCashModal(periode, sisa, terbayar) {
    document.getElementById('cashModalPeriode').innerText = periode;
    document.getElementById('cashModalAmount').innerText = sisa;
    openModal('cashModal');
}

document.addEventListener('DOMContentLoaded', function() {
    const payButtons = document.querySelectorAll('.btn-pay-midtrans');
    
    payButtons.forEach(button => {
        button.addEventListener('click', function() {
            const idTagihan = this.getAttribute('data-id');
            const originalText = this.innerHTML;
            
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memuat...';
            
            const formData = new FormData();
            formData.append('id_tagihan', idTagihan);
            
            fetch('<?= BASE_URL ?>/api/midtrans_snap.php', {
    method: 'POST',
    body: formData
})
.then(async response => {
    const text = await response.text();
    try {
        return JSON.parse(text);
    } catch (e) {
        throw new Error(text.replace(/<[^>]*>?/gm, '').substring(0, 150) || 'Respon server tidak valid');
    }
})
.then(data => {
    this.disabled = false;
    this.innerHTML = originalText;
    
    if (data.status === 'success' && data.snap_token) {
    snap.pay(data.snap_token, {
        onSuccess: function(result) {
            const finishData = new FormData();
            finishData.append('id_tagihan', idTagihan);
            finishData.append('order_id', result.order_id || '');
            finishData.append('payment_type', result.payment_type || 'midtrans');
            
            fetch('<?= BASE_URL ?>/api/midtrans_finish.php', {
                method: 'POST',
                body: finishData
            })
            .then(() => {
                alert('Pembayaran Berhasil! Status tagihan Anda otomatis LUNAS.');
                location.reload();
            })
            .catch(() => {
                location.reload();
            });
        },
        onPending: function(result) {
            const finishData = new FormData();
            finishData.append('id_tagihan', idTagihan);
            finishData.append('order_id', result.order_id || '');
            finishData.append('payment_type', result.payment_type || 'midtrans');
            
            fetch('<?= BASE_URL ?>/api/midtrans_finish.php', {
                method: 'POST',
                body: finishData
            })
            .then(() => {
                alert('Pembayaran Anda tercatat!');
                location.reload();
            })
            .catch(() => {
                location.reload();
            });
        },
        onError: function(result) {
            alert('Pembayaran gagal atau dibatalkan.');
        }
    });
} else {
        alert(data.message || 'Gagal memuat pembayaran Midtrans.');
    }
})
.catch(err => {
    this.disabled = false;
    this.innerHTML = originalText;
    alert('Gagal Pembayaran: ' + err.message);
    console.error(err);
});
        });
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
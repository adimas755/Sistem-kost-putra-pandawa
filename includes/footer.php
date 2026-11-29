    </div><!-- end content-area -->
</div><!-- end main-content -->
</div><!-- end app-wrapper -->

<!-- Delete Confirmation Modal -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal">
        <div class="modal-header">
            <h3>Konfirmasi Hapus</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <div class="confirm-dialog">
                <div class="confirm-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <h3>Apakah Anda yakin?</h3>
                <p>Data <strong id="deleteName"></strong> akan dihapus secara permanen dan tidak dapat dikembalikan.</p>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" data-dismiss="modal">Batal</button>
            <a href="#" class="btn btn-danger" id="confirmDelete">
                <i class="fas fa-trash"></i> Hapus
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js?v=10"></script>
</body>
</html>

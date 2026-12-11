<?php
$canConfirmAssessment = $canConfirmAssessment ?? false;
$pesertaTerpilih = $pesertaTerpilih ?? [];
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>

<?php if (!empty($canConfirmAssessment)): ?>
    <div class="modal fade" id="confirmSkripsiFinalize" tabindex="-1"
         aria-labelledby="confirmSkripsiFinalizeLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content assessment-confirm-modal">
                <div class="modal-header assessment-confirm-header">
                    <h5 class="modal-title" id="confirmSkripsiFinalizeLabel">Konfirmasi Penilaian</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-1">
                        Konfirmasi bahwa penilaian untuk
                        <strong><?= $e($pesertaTerpilih['nama'] ?? '') ?></strong> sudah lengkap?
                    </p>
                    <p class="small text-secondary mb-0">
                        Setelah dikirim, nilai akan terkunci dan tidak dapat diubah.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="submit" form="assessmentSkripsiForm"
                            name="konfirmasi_finalisasi" value="1" class="btn btn-sidang px-4">
                        Ya, lanjutkan
                    </button>
                    <button type="button" class="btn btn-sidang-outline px-4" data-bs-dismiss="modal">
                        Tidak
                    </button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
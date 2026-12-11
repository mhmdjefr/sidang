<?php
$slug = $slug ?? 'dosen/penilaian-skripsi-penguji';
$confirmContext = $confirmContext ?? 'recap';
$canConfirmAssessment = $canConfirmAssessment ?? false;
$canFinalizeParticipant = $canFinalizeParticipant ?? false;
$sidang = $sidang ?? [];
$pesertaTerpilih = $pesertaTerpilih ?? [];
$canShowConfirm = $confirmContext === 'assessment'
    ? !empty($canConfirmAssessment)
    : !empty($canFinalizeParticipant);

$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>

<?php if ($canShowConfirm): ?>
    <div class="modal fade" id="confirmSkripsiFinalize" tabindex="-1"
         aria-labelledby="confirmSkripsiFinalizeLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content assessment-confirm-modal">
                <div class="modal-header assessment-confirm-header">
                    <h5 class="modal-title" id="confirmSkripsiFinalizeLabel">Konfirmasi Penilaian</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Tutup"></button>
                </div>
                <?php if ($confirmContext !== 'assessment'): ?>
                    <form action="<?= $e(BASE_URL . '/' . $slug . '/' . (int) ($sidang['id'] ?? 0) . '/finalize') ?>"
                          method="POST">
                <?php endif; ?>
                    <div class="modal-body">
                        <?php if ($confirmContext !== 'assessment'): ?>
                            <input type="hidden" name="peserta_sidang_id"
                                   value="<?= (int) ($pesertaTerpilih['peserta_sidang_id'] ?? 0) ?>">
                        <?php endif; ?>
                        <?php if ($confirmContext === 'assessment'): ?>
                            <p class="mb-1">
                                Konfirmasi bahwa penilaian untuk
                                <strong><?= $e($pesertaTerpilih['nama'] ?? '') ?></strong> sudah lengkap?
                            </p>
                            <p class="small text-secondary mb-0">
                                Setelah dikirim, nilai dan catatan revisi akan terkunci dan tidak dapat diubah.
                            </p>
                        <?php else: ?>
                            <p class="mb-1">
                                Finalisasi nilai skripsi untuk
                                <strong><?= $e($pesertaTerpilih['nama'] ?? '') ?></strong>?
                            </p>
                            <p class="small text-secondary mb-0">
                                Nilai akhir dihitung dari nilai rata-rata penguji dan nilai pembimbing.
                            </p>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <?php if ($confirmContext === 'assessment'): ?>
                            <button type="submit" form="assessmentSkripsiForm"
                                    name="konfirmasi_finalisasi" value="1" class="btn btn-sidang px-4">
                                Ya, lanjutkan
                            </button>
                        <?php else: ?>
                            <button type="submit" name="konfirmasi_finalisasi" value="1"
                                    class="btn btn-sidang px-4">Ya, lanjutkan</button>
                        <?php endif; ?>
                        <button type="button" class="btn btn-sidang-outline px-4" data-bs-dismiss="modal">
                            Tidak
                        </button>
                    </div>
                <?php if ($confirmContext !== 'assessment'): ?>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

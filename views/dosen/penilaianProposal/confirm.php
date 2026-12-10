<?php
$slug = $slug ?? 'dosen/penilaian-proposal';
$sudahFinal = $sudahFinal ?? false;
$sidangSudahFinal = $sidangSudahFinal ?? false;
$statusProposal = $statusProposal ?? [];
$sidang = $sidang ?? [];
$pesertaId = $pesertaId ?? 0;
$pesertaTerpilih = $pesertaTerpilih ?? [];
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>

<?php if (!$sudahFinal && !empty($statusProposal['can_finalize']) && !$sidangSudahFinal): ?>
    <div class="modal fade" id="confirmProposalFinalize" tabindex="-1"
         aria-labelledby="confirmProposalFinalizeLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content assessment-confirm-modal">
                <div class="modal-header assessment-confirm-header">
                    <h5 class="modal-title" id="confirmProposalFinalizeLabel">Konfirmasi Penilaian</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Tutup"></button>
                </div>
                <form action="<?= $e(BASE_URL . '/' . $slug . '/store') ?>" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="aksi" value="finalisasi">
                        <input type="hidden" name="sidang_id" value="<?= (int) ($sidang['id'] ?? 0) ?>">
                        <input type="hidden" name="peserta_sidang_id" value="<?= (int) $pesertaId ?>">
                        <p class="mb-1">
                            Apakah Anda yakin memfinalisasi nilai Proposal untuk
                            <strong><?= $e($pesertaTerpilih['nama'] ?? '') ?></strong>?
                        </p>
                        <p class="small text-secondary mb-0">
                            Nilai yang telah difinalisasi tidak dapat diubah kembali.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-sidang px-4">Ya</button>
                        <button type="button" class="btn btn-sidang-outline px-4" data-bs-dismiss="modal">
                            Tidak
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

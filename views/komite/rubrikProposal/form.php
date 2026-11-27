<?php
$modalId = $modalFormId ?? 'modalFormRubrikProposal';
$slug = $slug ?? 'komite/rubrik-proposal';
$rows = $rows ?? [];
$periodeList = $periodeList ?? [];
$onlyEdit = $onlyEdit ?? false;

$renderFields = function ($prefix, array $row = []) use ($e, $periodeList) {
    $currentPeriodId = (int) ($row['periode_akademik_id'] ?? 0);
    ob_start();
    ?>
    <section class="card border bg-white shadow-sm rounded-3 p-4">
        <div class="mb-3">
            <label for="<?= $e($prefix . '-nama') ?>" class="form-label fw-bold small text-uppercase" style="color: var(--primary);">
                Nama <span class="text-danger">*</span>
            </label>
            <input type="text" class="form-control" id="<?= $e($prefix . '-nama') ?>" name="nama"
                   placeholder="Masukkan nama rubrik penilaian..." maxlength="100"
                   value="<?= $e($row['nama'] ?? '') ?>" required>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label for="<?= $e($prefix . '-periode') ?>" class="form-label fw-bold small text-uppercase" style="color: var(--primary);">
                    Periode <span class="text-danger">*</span>
                </label>
                <div class="position-relative">
                    <select class="form-select select-sidang" id="<?= $e($prefix . '-periode') ?>" name="periode_akademik_id" required>
                        <option value="">Pilih periode (contoh: 2025/2026)...</option>
                        <?php foreach ($periodeList as $periode): ?>
                            <?php
                            $periodeId = (int) $periode['id'];
                            $sudahDipakai = (int) ($periode['sudah_dipakai'] ?? 0) === 1;
                            $nonaktif = $sudahDipakai && $periodeId !== $currentPeriodId;
                            ?>
                            <option value="<?= $periodeId ?>"
                                <?= $periodeId === $currentPeriodId ? 'selected' : '' ?>
                                <?= $nonaktif ? 'disabled' : '' ?>>
                                <?= $e($periode['periode']) ?><?= $nonaktif ? ' (sudah digunakan)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </span>
                </div>
            </div>
            <div class="col-md-6">
                <label for="<?= $e($prefix . '-tenggat') ?>" class="form-label fw-bold small text-uppercase" style="color: var(--primary);">
                    Tenggat Perubahan <span class="text-danger">*</span>
                </label>
                <input type="date" class="form-control" id="<?= $e($prefix . '-tenggat') ?>"
                       name="dikunci_pada" value="<?= $e($row['dikunci_pada'] ?? '') ?>" required>
            </div>
        </div>
    </section>
    <?php

    return ob_get_clean();
};
?>

<?php if (!$onlyEdit): ?>
<div class="modal fade" id="<?= $e($modalId . '-tambah') ?>" tabindex="-1"
     aria-labelledby="<?= $e($modalId . '-tambah-label') ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-scroll-body rubrik-modal-dialog">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/store') ?>" class="d-flex flex-column flex-grow-1">
                <div class="modal-header px-4 py-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <span class="rubrik-form-accent" aria-hidden="true"></span>
                        <div>
                            <h5 class="fw-bold mb-0 text-primary" id="<?= $e($modalId . '-tambah-label') ?>">Formulir Tambah Rubrik Penilaian</h5>
                            <small class="text-secondary">Sistem SIDANG TIK PNJ &bull; Manajemen Rubrik Penilaian Proposal</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body bg-light scroll-thin">
                    <?= $renderFields($modalId . '-tambah') ?>
                </div>

                <div class="modal-footer px-4 py-3 bg-white border-top d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2">
                    <small class="text-secondary"><i class="bi bi-info-circle me-1" aria-hidden="true"></i><span class="text-danger">*</span> Bidang wajib diisi</small>
                    <div class="d-flex flex-wrap justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-danger text-nowrap" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sidang text-nowrap"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Simpan Rubrik</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php foreach ($rows as $row): ?>
    <?php $editModalId = $modalId . '-ubah-' . (int) $row['id']; ?>
    <div class="modal fade" id="<?= $e($editModalId) ?>" tabindex="-1"
         aria-labelledby="<?= $e($editModalId . '-label') ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-scroll-body rubrik-modal-dialog">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/' . (int) $row['id'] . '/update') ?>" class="d-flex flex-column flex-grow-1">
                    <div class="modal-header px-4 py-3 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <span class="rubrik-form-accent" aria-hidden="true"></span>
                            <div>
                                <h5 class="fw-bold mb-0 text-primary" id="<?= $e($editModalId . '-label') ?>">Formulir Edit Rubrik Penilaian</h5>
                                <small class="text-secondary">Sistem SIDANG TIK PNJ &bull; Manajemen Rubrik Penilaian Proposal</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body bg-light scroll-thin">
                        <?= $renderFields($editModalId, $row) ?>
                    </div>

                    <div class="modal-footer px-4 py-3 bg-white border-top d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2">
                        <small class="text-secondary"><i class="bi bi-info-circle me-1" aria-hidden="true"></i><span class="text-danger">*</span> Bidang wajib diisi</small>
                        <div class="d-flex flex-wrap justify-content-end gap-2">
                            <button type="button" class="btn btn-outline-danger text-nowrap" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-sidang text-nowrap"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Simpan Perubahan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

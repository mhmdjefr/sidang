<?php
$detailModalId = 'modalFormRubrikSkripsiKriteria';
$slug = 'komite/rubrik-skripsi';
$rubrik = $rubrik ?? [];
$kriteria = $kriteria ?? [];
$jenisList = $jenisList ?? [];
$rubrikId = (int) ($rubrik['id'] ?? 0);
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$renderFields = function ($prefix, array $item = []) use ($e, $jenisList) {
    ob_start();
    ?>
    <section class="card border bg-white shadow-sm rounded-3 p-4">
        <div class="mb-3">
            <label for="<?= $e($prefix . '-nama') ?>" class="form-label fw-bold small text-uppercase">
                Nama Kriteria <span class="text-danger">*</span>
            </label>
            <input type="text" class="form-control" id="<?= $e($prefix . '-nama') ?>" name="nama"
                   placeholder="Contoh: Orientasi Permasalahan dan Pustaka" maxlength="120"
                   value="<?= $e($item['nama'] ?? '') ?>" required>
            <small class="form-text text-secondary">Tuliskan nama kriteria penilaian dengan jelas.</small>
        </div>

        <div class="mb-3">
            <label id="<?= $e($prefix . '-jenis-label') ?>" for="<?= $e($prefix . '-jenis') ?>" class="form-label fw-bold small text-uppercase">
                Jenis <span class="text-danger">*</span>
            </label>
            <div class="position-relative js-rubrik-select">
                <select class="form-control select-sidang js-rubrik-select-native" id="<?= $e($prefix . '-jenis') ?>" name="jenis" required>
                    <option value="">Pilih Jenis Kriteria</option>
                    <?php foreach ($jenisList as $jenis): ?>
                        <option value="<?= $e($jenis['jenis'] ?? '') ?>"
                            <?= (string) ($item['jenis'] ?? $item['deskripsi'] ?? '') === (string) ($jenis['jenis'] ?? '') ? 'selected' : '' ?>>
                            <?= $e($jenis['jenis'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="form-control js-rubrik-select-trigger pe-5 d-none"
                        id="<?= $e($prefix . '-jenis-trigger') ?>"
                        aria-labelledby="<?= $e($prefix . '-jenis-label') ?>"
                        role="combobox"
                        aria-haspopup="listbox" aria-expanded="false"
                        aria-controls="<?= $e($prefix . '-jenis-options') ?>"
                        aria-describedby="<?= $e($prefix . '-jenis-error') ?>"
                        aria-required="true">
                    <span class="js-rubrik-select-label"></span>
                </button>
                <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                    <i class="bi bi-chevron-down js-combobox-arrow" aria-hidden="true"></i>
                </span>
                <div class="list-group position-absolute start-0 w-100 shadow-sm d-none js-rubrik-select-options"
                     id="<?= $e($prefix . '-jenis-options') ?>" role="listbox"></div>
                <div class="invalid-feedback d-none js-rubrik-select-error" id="<?= $e($prefix . '-jenis-error') ?>" role="alert">Pilih jenis kriteria terlebih dahulu.</div>
            </div>
            <small class="form-text text-secondary">Pilih klasifikasi jenis rubrik untuk pengelompokan penilaian skripsi.</small>
        </div>

        <div class="border-top pt-3">
            <h6 class="form-label fw-bold small text-uppercase">Rentang Nilai</h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="<?= $e($prefix . '-batas-bawah') ?>" class="form-label fw-bold small">
                        Rentang Bawah <span class="text-danger">*</span>
                    </label>
                    <input type="number" class="form-control" id="<?= $e($prefix . '-batas-bawah') ?>"
                           name="batas_bawah" min="0" max="100" step="0.01"
                           placeholder="Contoh: 4.5"
                           value="<?= $e($item['batas_bawah'] ?? '') ?>" required>
                    <small class="form-text text-secondary">Batas skor minimum.</small>
                </div>
                <div class="col-md-6">
                    <label for="<?= $e($prefix . '-batas-atas') ?>" class="form-label fw-bold small">
                        Rentang Atas <span class="text-danger">*</span>
                    </label>
                    <input type="number" class="form-control" id="<?= $e($prefix . '-batas-atas') ?>"
                           name="batas_atas" min="0" max="100" step="0.01"
                           placeholder="Contoh: 10"
                           value="<?= $e($item['batas_atas'] ?? '') ?>" required>
                    <small class="form-text text-secondary">Batas skor maksimum.</small>
                </div>
            </div>
        </div>
    </section>
    <?php

    return ob_get_clean();
};
?>

<div class="modal fade" id="<?= $e($detailModalId . '-tambah') ?>" tabindex="-1"
     aria-labelledby="<?= $e($detailModalId . '-tambah-label') ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-scroll-body rubrik-modal-dialog">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/' . $rubrikId . '/store') ?>">
                <div class="modal-header px-4 py-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <span class="rubrik-form-accent" aria-hidden="true"></span>
                        <div>
                            <h5 class="fw-bold mb-0 text-primary" id="<?= $e($detailModalId . '-tambah-label') ?>">Tambah Kriteria Penilaian Baru</h5>
                            <small class="text-secondary">Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Penjadwalan Sidang Tugas Akhir</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body bg-light scroll-thin">
                    <?= $renderFields($detailModalId . '-tambah') ?>
                </div>

                <div class="modal-footer px-4 py-3 bg-white border-top d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2">
                    <small class="text-secondary"><i class="bi bi-info-circle me-1" aria-hidden="true"></i><span class="text-danger">*</span> Bidang wajib diisi</small>
                    <div class="d-flex flex-wrap justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-danger text-nowrap" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sidang text-nowrap"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Simpan Data Kriteria</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php foreach ($kriteria as $item): ?>
    <?php $editModalId = $detailModalId . '-ubah-' . (int) $item['id']; ?>
    <div class="modal fade" id="<?= $e($editModalId) ?>" tabindex="-1"
         aria-labelledby="<?= $e($editModalId . '-label') ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-scroll-body rubrik-modal-dialog">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/' . $rubrikId . '/update') ?>">
                    <input type="hidden" name="kriteria_nilai_id" value="<?= (int) $item['id'] ?>">
                    <div class="modal-header px-4 py-3 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <span class="rubrik-form-accent" aria-hidden="true"></span>
                            <div>
                                <h5 class="fw-bold mb-0 text-primary" id="<?= $e($editModalId . '-label') ?>">Edit Kriteria Penilaian</h5>
                                <small class="text-secondary">Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Penjadwalan Sidang Tugas Akhir</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body bg-light scroll-thin">
                        <?= $renderFields($editModalId, $item) ?>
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
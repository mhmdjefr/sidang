<?php
$detailModalId = 'modalFormRubrikKriteria';
$slug = 'komite/rubrik-proposal';
$rubrik = $rubrik ?? [];
$kriteria = $kriteria ?? [];
$rubrikId = (int) ($rubrik['id'] ?? 0);
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$renderFields = function ($prefix, array $item = []) use ($e) {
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
            <small class="form-text text-secondary">Tuliskan nama kategori kompetensi atau parameter penilaian yang jelas.</small>
        </div>

        <div class="mb-3">
            <label for="<?= $e($prefix . '-deskripsi') ?>" class="form-label fw-bold small text-uppercase">
                Indikator Penilaian <span class="text-danger">*</span>
            </label>
            <textarea class="form-control" id="<?= $e($prefix . '-deskripsi') ?>" name="deskripsi"
                      rows="3" placeholder="Masukkan indikator penilaian, satu indikator per baris..."
                      required><?= $e($item['deskripsi'] ?? '') ?></textarea>
            <small class="form-text text-secondary">Masukkan satu indikator per baris agar tampil sebagai daftar penilaian.</small>
        </div>

        <div class="border-top pt-3">
            <label for="<?= $e($prefix . '-bobot') ?>" class="form-label fw-bold small text-uppercase">
                Bobot Penilaian (%) <span class="text-danger">*</span>
            </label>
            <div class="input-group" style="max-width: 260px;">
                <input type="number" class="form-control" id="<?= $e($prefix . '-bobot') ?>" name="bobot"
                       min="1" max="100" step="0.01" placeholder="Contoh: 25"
                       value="<?= $e($item['bobot'] ?? '') ?>" required>
                <span class="input-group-text">%</span>
            </div>
            <small class="form-text text-secondary">Rentang persentase bobot antara 1% dan 100%.</small>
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
                            <small class="text-secondary">Sistem SIDANG TIK PNJ &bull; Kelola Data Penilaian Tugas Akhir</small>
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
                                <small class="text-secondary">Sistem SIDANG TIK PNJ &bull; Kelola Data Penilaian Tugas Akhir</small>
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
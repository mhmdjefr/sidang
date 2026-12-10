<?php
$label          = 'Program Studi';
$modalId        = $modalFormId ?? ($modalId ?? 'modalFormProgramStudi');
$slug           = $slug ?? 'komite/program-studi';
$jurusanOptions = $jurusanOptions ?? [];
?>

<!-- Modal Bootstrap: satu modal untuk Tambah, Edit, dan Detail -->
<div class="modal fade" id="<?= $modalId ?>" tabindex="-1" aria-labelledby="<?= $modalId ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            <!-- HEADER MODAL -->
            <div class="modal-header px-4 py-3 border-bottom align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                    <div>
                        <h5 class="fw-bold mb-0 js-form-title" id="<?= $modalId ?>Label" style="color: var(--primary);"
                            data-title-add="Formulir Tambah <?= htmlspecialchars($label) ?>"
                            data-title-edit="Formulir Edit <?= htmlspecialchars($label) ?>"
                            data-title-detail="Detail <?= htmlspecialchars($label) ?>">
                            Formulir Tambah <?= htmlspecialchars($label) ?>
                        </h5>
                        <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Kelola Data Akademik &amp; Lokasi</small>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- FORM & BODY MODAL -->
            <form class="js-form d-flex flex-column overflow-hidden"
                  action="<?= BASE_URL ?>/<?= $slug ?>/store" method="POST">

                <div class="modal-body px-4 py-2 bg-light scroll-thin">
                    <fieldset class="js-fieldset">

                        <div class="card border bg-white shadow-sm rounded-3 p-4">
                            <h6 class="fw-bold mb-3" style="color: var(--primary);">Data <?= htmlspecialchars($label) ?></h6>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="field-jurusan_id">
                                    Jurusan <span class="text-danger js-edit-only">*</span>
                                </label>
                                <select id="field-jurusan_id" name="jurusan_id" class="form-select bg-detail form-control-custom" required>
                                    <option value="">Pilih jurusan...</option>
                                    <?php foreach ($jurusanOptions as $idJurusan => $namaJurusan): ?>
                                        <option value="<?= htmlspecialchars((string) $idJurusan) ?>"><?= htmlspecialchars($namaJurusan) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small" for="field-kode">
                                        Kode <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="text" id="field-kode" name="kode" maxlength="20"
                                           class="form-control bg-detail form-control-custom"
                                           placeholder="Contoh: TI, TMJ" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small" for="field-jenjang">
                                        Jenjang <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="text" id="field-jenjang" name="jenjang" maxlength="10"
                                           class="form-control bg-detail form-control-custom"
                                           placeholder="Contoh: D4, D3" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small" for="field-nama">
                                        Nama Program Studi <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="text" id="field-nama" name="nama" maxlength="120"
                                           class="form-control bg-detail form-control-custom"
                                           placeholder="Masukkan nama program studi..." required>
                                </div>
                            </div>
                        </div>

                    </fieldset>
                </div>

                <!-- FOOTER MODAL -->
                <div class="modal-footer px-4 py-2 bg-white border-top d-flex justify-content-between align-items-center">
                    <div class="text-muted small js-edit-only">
                        <i class="bi bi-info-circle me-1"></i> ( <span class="text-danger">*</span> ) Bidang bertanda bintang wajib diisi
                    </div>

                    <div class="d-flex gap-2 ms-auto">
                        <button type="button" class="btn btn-outline-danger px-3 js-edit-only d-none" id="btnHapusModal">
                            <i class="bi bi-trash me-1"></i> Hapus
                        </button>
                        <button type="submit" class="btn text-white px-4 js-edit-only" style="background-color: var(--primary);"
                                data-text-add="Simpan Data" data-text-edit="Simpan">
                            <i class="bi bi-check-lg me-1"></i> <span class="js-submit-text">Simpan Data</span>
                        </button>
                        <button type="button" class="btn px-4 js-detail-only d-none" data-bs-dismiss="modal" style="background-color: var(--danger); color: white;">
                            Tutup
                        </button>
                    </div>
                </div>
            </form>

        </div>
    </div>
</div>

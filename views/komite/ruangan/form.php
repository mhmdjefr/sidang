<?php
$label         = 'Ruangan';
$modalId       = $modalFormId ?? ($modalId ?? 'modalFormRuangan');
$slug          = $slug ?? 'komite/ruangan';
$gedungOptions = $gedungOptions ?? [];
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
                                <label class="form-label fw-semibold small" for="field-gedung_id">
                                    Gedung <span class="text-danger js-edit-only">*</span>
                                </label>
                                <select id="field-gedung_id" name="gedung_id" class="form-select bg-detail form-control-custom" required>
                                    <option value="">Pilih gedung...</option>
                                    <?php foreach ($gedungOptions as $idGedung => $namaGedung): ?>
                                        <option value="<?= htmlspecialchars((string) $idGedung) ?>"><?= htmlspecialchars($namaGedung) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-8">
                                    <label class="form-label fw-semibold small" for="field-nama">
                                        Nama Ruangan <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="text" id="field-nama" name="nama" maxlength="100"
                                           class="form-control bg-detail form-control-custom"
                                           placeholder="Masukkan nama ruangan..." required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small" for="field-kapasitas">
                                        Kapasitas
                                    </label>
                                    <input type="number" id="field-kapasitas" name="kapasitas" min="1" max="65535"
                                           class="form-control bg-detail form-control-custom"
                                           placeholder="Opsional">
                                </div>
                            </div>

                            <div>
                                <label class="form-label fw-semibold small">
                                    Status <span class="text-danger js-edit-only">*</span>
                                </label>
                                <div class="row g-3">
                                    <div class="col-6">
                                        <input type="radio" class="btn-check" name="status" id="statusAktifRuangan" value="aktif" checked>
                                        <label class="status-option" for="statusAktifRuangan">
                                            <span class="radio-dot"></span>
                                            <i class="bi bi-circle-fill text-success" style="font-size: .6rem;"></i> Aktif
                                        </label>
                                    </div>
                                    <div class="col-6">
                                        <input type="radio" class="btn-check" name="status" id="statusNonaktifRuangan" value="nonaktif">
                                        <label class="status-option" for="statusNonaktifRuangan">
                                            <span class="radio-dot"></span>
                                            <i class="bi bi-circle-fill text-danger" style="font-size: .6rem;"></i> Nonaktif
                                        </label>
                                    </div>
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

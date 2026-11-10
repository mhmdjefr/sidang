<?php
// ====================================================================
// PENGATURAN FORM -- dibuat otomatis dari kolom tabel 'jadwal_kegiatan'
// ====================================================================
$label = 'Kegiatan';   // nama entitas untuk judul modal

// ====================================================================
// DATA DARI INDEX
// ====================================================================
$modalId = $modalFormId ?? ($modalId ?? 'modalForm');
$slug    = $slug ?? '';
$options = $options ?? [];   // pilihan dropdown foreign key
?>

<!-- Modal Bootstrap: satu modal untuk Tambah, Edit, dan Detail -->
<div class="modal fade" id="<?= $modalId ?>" tabindex="-1" aria-labelledby="<?= $modalId ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            <!-- HEADER MODAL -->
            <div class="modal-header px-4 py-2 border-bottom align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <!-- Aksen garis biru vertikal di sebelah kiri judul -->
                    <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                    <div>
                        <h5 class="fw-bold mb-0 js-form-title" id="<?= $modalId ?>Label" style="color: var(--primary);"
                            data-title-add="Formulir Tambah <?= htmlspecialchars($label) ?>"
                            data-title-edit="Formulir Edit <?= htmlspecialchars($label) ?>"
                            data-title-detail="Detail <?= htmlspecialchars($label) ?>">
                            Formulir Tambah <?= htmlspecialchars($label) ?>
                        </h5>
                        <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Kelola Data <?= htmlspecialchars($label) ?></small>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- FORM & BODY MODAL -->
            <form class="js-form d-flex flex-column overflow-hidden"
                  action="<?= BASE_URL ?>/<?= $slug ?>/store" method="POST">

                <div class="modal-body px-4 py-2 bg-light scroll-thin">

                    <!-- fieldset disabled (diatur script) = semua input terkunci di mode Detail -->
                    <fieldset class="js-fieldset">

                        <div class="card border bg-white shadow-sm rounded-3 p-4">
                            <h6 class="fw-bold mb-3" style="color: var(--primary);">Data <?= htmlspecialchars($label) ?></h6>

                            <!-- ============ INPUT: tambah / ubah / hapus di antara penanda ini ============ -->
                            <!-- name pada input harus sama dengan kunci di $formFields (index.php) dan kolom di model -->

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-periode_akademik_id">Periode Akademik</label>
                                    <select name="periode_akademik_id" id="field-periode_akademik_id" class="form-select">
                                        <option value="">-</option>
                                        <?php foreach ($options['periode_akademik_id'] ?? [] as $optId => $optLabel): ?>
                                            <option value="<?= htmlspecialchars((string) $optId) ?>"><?= htmlspecialchars((string) $optLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-nama">Nama <span class="text-danger js-edit-only">*</span></label>
                                    <input type="text" name="nama" id="field-nama" class="form-control" placeholder="Masukkan nama..." maxlength="120" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="field-deskripsi">Deskripsi</label>
                                <textarea name="deskripsi" id="field-deskripsi" class="form-control" rows="3" placeholder="Masukkan deskripsi..."></textarea>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-jenis_kegiatan">Jenis Kegiatan</label>
                                    <input type="text" name="jenis_kegiatan" id="field-jenis_kegiatan" class="form-control" placeholder="Masukkan jenis kegiatan..." maxlength="50" value="lainnya">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-tanggal_mulai">Tanggal Mulai <span class="text-danger js-edit-only">*</span></label>
                                    <input type="datetime-local" name="tanggal_mulai" id="field-tanggal_mulai" class="form-control" required>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-tanggal_selesai">Tanggal Selesai <span class="text-danger js-edit-only">*</span></label>
                                    <input type="datetime-local" name="tanggal_selesai" id="field-tanggal_selesai" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-status">Status</label>
                                    <input type="text" name="status" id="field-status" class="form-control" placeholder="Masukkan status..." maxlength="20" value="aktif">
                                </div>
                            </div>


                            <!-- ============ AKHIR INPUT ============ -->
                        </div>

                    </fieldset>
                </div>

                <!-- FOOTER MODAL -->
                <div class="modal-footer px-4 py-2 bg-white border-top d-flex justify-content-between align-items-center">
                    <div class="text-muted small js-edit-only">
                        <i class="bi bi-info-circle me-1"></i> ( <span class="text-danger">*</span> ) Bidang bertanda bintang wajib diisi
                    </div>

                    <div class="d-flex gap-2 ms-auto">
                        <button type="submit" class="btn text-white px-4 js-edit-only" style="background-color: var(--primary);"
                                data-text-add="Simpan Data" data-text-edit="Simpan Perubahan">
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

<?php

$label = 'Dosen';

$modalId = $modalFormId ?? ($modalId ?? 'modalForm');
$slug    = $slug ?? '';
?>

<!-- Modal Bootstrap: satu modal untuk Tambah, Edit, dan Detail -->
<div class="modal fade" id="<?= $modalId ?>" tabindex="-1" aria-labelledby="<?= $modalId ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            <!-- HEADER MODAL -->
            <div class="modal-header px-4 py-3 border-bottom align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <!-- Aksen garis biru vertikal di sebelah kiri judul -->
                    <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                    <div>
                        <h5 class="fw-bold mb-0 js-form-title" id="<?= $modalId ?>Label" style="color: var(--primary);"
                            data-title-add="Formulir Tambah Akun <?= htmlspecialchars($label) ?>"
                            data-title-edit="Formulir Edit Akun <?= htmlspecialchars($label) ?>"
                            data-title-detail="Detail Akun <?= htmlspecialchars($label) ?>">
                            Formulir Tambah Akun <?= htmlspecialchars($label) ?>
                        </h5>
                        <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Akun Terdaftar</small>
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

                        <!-- ============ INPUT: tambah / ubah / hapus di antara penanda ini ============ -->
                        <!-- name pada input harus sama dengan kunci di $formFields (index.php) dan kolom di model -->

                        <!-- ---------- Data Dosen ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4">                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="field-nama">
                                    Nama <span class="text-danger js-edit-only">*</span>
                                </label>
                                <input type="text" id="field-nama" name="nama" class="form-control bg-detail form-control-custom"
                                       placeholder="Masukkan nama..." required>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-nip">
                                        NIP <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="text" id="field-nip" name="nip" class="form-control bg-detail form-control-custom"
                                           placeholder="Masukkan nip..." required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-email">
                                        Email <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="email" id="field-email" name="email" class="form-control bg-detail form-control-custom"
                                           placeholder="Masukkan email..." required>
                                </div>
                            </div>

                            <!-- Role dosen: boleh dipilih lebih dari satu (value = nama di tabel role) -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">
                                    Role Dosen <span class="text-danger js-edit-only">*</span>
                                </label>
                                <div class="row g-3">
                                    <div class="col-6">
                                        <label class="role-option d-flex align-items-center gap-2 px-3 py-2 rounded-3 fw-semibold form-control-custom bg-detail"
                                               for="rolePembimbing" 
                                               style="cursor: pointer; border: 1px solid var(--color-border); transition: all 0.25s ease-in-out;">
                                            <input type="checkbox" class="form-check-input mt-0 js-role" id="rolePembimbing" name="role[]" value="pembimbing">
                                            Pembimbing
                                        </label>
                                    </div>
                                    <div class="col-6">
                                        <label class="role-option d-flex align-items-center gap-2 px-3 py-2 rounded-3 fw-semibold form-control-custom bg-detail"
                                               for="rolePenguji" 
                                               style="cursor: pointer; border: 1px solid var(--color-border); transition: all 0.25s ease-in-out;">
                                            <input type="checkbox" class="form-check-input mt-0 js-role" id="rolePenguji" name="role[]" value="penguji">
                                            Penguji
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="field-kuota_bimbingan">
                                    Kuota Bimbingan (Maks. Mahasiswa) <span class="text-danger js-edit-only">*</span>
                                </label>
                                <input type="number" id="field-kuota_bimbingan" name="kuota_bimbingan"
                                       class="form-control bg-detail form-control-custom"
                                       min="0" max="1000" value="10"
                                       placeholder="Masukkan jumlah kuota bimbingan..." required>
                            </div>

                            <div>
                                <label class="form-label fw-semibold small">
                                    Status Akun <span class="text-danger js-edit-only">*</span>
                                </label>
                                <div class="row g-3">
                                    <div class="col-6 js-status-choice">
                                        <input type="radio" class="btn-check" name="status" id="statusAktif" value="aktif" checked>
                                        <label class="status-option bg-detail form-control-custom" for="statusAktif">
                                            <span class="radio-dot"></span>
                                            <i class="bi bi-circle-fill text-success" style="font-size: .6rem;"></i> Aktif
                                        </label>
                                    </div>
                                    <div class="col-6 js-status-choice">
                                        <input type="radio" class="btn-check" name="status" id="statusNonaktif" value="nonaktif">
                                        <label class="status-option bg-detail form-control-custom" for="statusNonaktif">
                                            <span class="radio-dot"></span>
                                            <i class="bi bi-circle-fill text-danger" style="font-size: .6rem;"></i> Nonaktif
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ============ AKHIR INPUT ============ -->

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

<!-- Script khusus form Dosen: centang role (Edit & Detail) -->
<script>
    (function () {
        var modalEl = document.getElementById('<?= $modalId ?>');
        if (!modalEl) return;

        // dipanggil index.php setelah input terisi (mode add / edit / detail)
        modalEl.addEventListener('form:filled', function (e) {
            var row   = e.detail.row;
            var roles = row && row.role && row.role !== '-' ? String(row.role) : '';

            // centang role di form
            modalEl.querySelectorAll('.js-role').forEach(function (cb) {
                cb.checked = roles.toLowerCase().indexOf(cb.value) !== -1;
            });
        });
    })();
</script>

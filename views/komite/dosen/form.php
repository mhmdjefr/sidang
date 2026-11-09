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
            <div class="modal-header px-4 py-2 border-bottom align-items-center">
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
                        <small class="js-form-subtitle" style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Akun Dosen</small>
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
                            <h6 class="fw-bold mb-3" style="color: var(--primary);">Data <?= htmlspecialchars($label) ?></h6>

                            <!-- ============ TAMPILAN FORM (hilang di mode Lihat) ============ -->
                            <div class="js-edit-only">

                                <div class="mb-3">
                                    <label class="form-label fw-semibold small" for="field-nama">
                                        Nama <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="text" id="field-nama" name="nama" class="form-control"
                                           placeholder="Masukkan nama..." required>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small" for="field-nip">
                                            NIP <span class="text-danger js-edit-only">*</span>
                                        </label>
                                        <input type="text" id="field-nip" name="nip" class="form-control"
                                               placeholder="Masukkan nip..." required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small" for="field-email">
                                            Email <span class="text-danger js-edit-only">*</span>
                                        </label>
                                        <input type="email" id="field-email" name="email" class="form-control"
                                               placeholder="Masukkan email..." required>
                                    </div>
                                </div>

                                <!-- Role dosen: boleh dipilih lebih dari satu (value = nama di tabel role) -->
                                <div>
                                    <label class="form-label fw-semibold small">
                                        Role Dosen <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <div class="d-flex flex-column gap-2">
                                        <label class="d-flex align-items-center gap-2 px-3 py-2 rounded-3 fw-semibold"
                                               style="background: var(--color-secondary); color: var(--primary); cursor: pointer;">
                                            <input type="checkbox" class="form-check-input mt-0 js-role" name="role[]" value="pembimbing">
                                            Pembimbing
                                        </label>
                                        <label class="d-flex align-items-center gap-2 px-3 py-2 rounded-3 fw-semibold"
                                               style="background: var(--color-secondary); color: var(--primary); cursor: pointer;">
                                            <input type="checkbox" class="form-check-input mt-0 js-role" name="role[]" value="penguji">
                                            Penguji
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- ============ TAMPILAN DETAIL (hanya muncul di mode Lihat) ============ -->
                            <div class="js-detail-only d-none">
                                <div class="mb-3">
                                    <div class="small mb-1" style="color: var(--primary);">Nama Lengkap</div>
                                    <div class="form-control bg-white" data-detail="nama"></div>
                                </div>

                                <div class="mb-3">
                                    <div class="small mb-1" style="color: var(--primary);">NIP</div>
                                    <div class="form-control bg-white" data-detail="nip"></div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <div class="small mb-1" style="color: var(--primary);">Email</div>
                                        <div class="form-control bg-white" data-detail="email"></div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="small mb-1" style="color: var(--primary);">Role</div>
                                        <div class="form-control bg-white d-flex flex-wrap gap-2 align-items-center" data-detail="role" style="min-height: 58px;"></div>
                                    </div>
                                </div>

                                <div>
                                    <div class="small mb-1" style="color: var(--primary);">Status Akun</div>
                                    <div class="form-control bg-white d-inline-flex align-items-center gap-2 fw-bold w-auto" style="color: var(--primary);">
                                        <i class="bi bi-circle-fill" data-detail="statusDot" style="font-size: .6rem;"></i>
                                        <span data-detail="status"></span>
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
                        <button type="submit" class="btn text-white px-4 js-edit-only" style="background-color: var(--primary);"
                                data-text-add="Simpan Data Dosen" data-text-edit="Simpan Perubahan">
                            <i class="bi bi-check-lg me-1"></i> <span class="js-submit-text">Simpan Data Dosen</span>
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

<!-- Script khusus form Dosen: centang role (Edit) & isi tampilan detail (Lihat) -->
<script>
    (function () {
        var modalEl = document.getElementById('<?= $modalId ?>');
        if (!modalEl) return;

        var subtitle = modalEl.querySelector('.js-form-subtitle');
        var box = function (name) { return modalEl.querySelector('[data-detail="' + name + '"]'); };

        // dipanggil index.php setelah input terisi (mode add / edit / detail)
        modalEl.addEventListener('form:filled', function (e) {
            var row    = e.detail.row;
            var mode   = e.detail.mode;
            var roles  = row && row.role && row.role !== '-' ? String(row.role) : '';

            // ----- centang role di form -----
            modalEl.querySelectorAll('.js-role').forEach(function (cb) {
                cb.checked = roles.toLowerCase().indexOf(cb.value) !== -1;
            });

            // ----- subjudul sesuai mode -----
            if (subtitle) {
                subtitle.innerHTML = 'Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; ' +
                    (mode === 'detail' ? 'Akun Terdaftar' : 'Akun Dosen');
            }

            // ----- tampilan detail -----
            if (mode !== 'detail' || !row) return;

            ['nama', 'nip', 'email'].forEach(function (key) {
                box(key).textContent = row[key] || '';
            });

            // role: satu badge per role (Pembimbing = biru, Penguji = tosca)
            var roleBox = box('role');
            roleBox.innerHTML = '';
            if (roles === '') {
                roleBox.textContent = '-';
            } else {
                roles.split(',').forEach(function (name) {
                    name = name.trim();
                    var badge = document.createElement('span');
                    badge.className = 'badge fw-semibold px-3 py-2';
                    badge.style.backgroundColor = name === 'Penguji' ? 'var(--color-tertiary)' : 'var(--primary)';
                    badge.textContent = name;
                    roleBox.appendChild(badge);
                });
            }

            // status akun
            var aktif = row.status === 'aktif';
            box('status').textContent = aktif ? 'Aktif' : 'Nonaktif';
            box('statusDot').className = 'bi bi-circle-fill ' + (aktif ? 'text-success' : 'text-danger');
        });
    })();
</script>
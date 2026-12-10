<?php

$label = 'Mahasiswa';

$modalId      = $modalFormId ?? ($modalId ?? 'modalForm');
$slug         = $slug ?? '';
$prodiList         = $prodiList         ?? [];
$kelasByProdi      = $kelasByProdi      ?? [];
$tahunAkademikList = $tahunAkademikList ?? [];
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

                        <!-- ---------- Data Mahasiswa ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                            <h6 class="fw-bold mb-3" style="color: var(--primary);">Data <?= htmlspecialchars($label) ?></h6>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="field-nama">
                                    Nama <span class="text-danger js-edit-only">*</span>
                                </label>
                                <input type="text" id="field-nama" name="nama" class="form-control bg-detail form-control-custom"
                                       placeholder="Masukkan nama..." required>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-nim">
                                        NIM <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="text" id="field-nim" name="nim" class="form-control bg-detail form-control-custom"
                                           placeholder="Masukkan nim..." required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-tanggal_lahir">Tanggal Lahir</label>
                                    <input type="date" id="field-tanggal_lahir" name="tanggal_lahir"
                                           class="form-control bg-detail form-control-custom">
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-email">
                                        Email <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="email" id="field-email" name="email" class="form-control bg-detail form-control-custom"
                                           placeholder="Masukkan email..." required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-no_hp">
                                        No HP <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="text" id="field-no_hp" name="no_hp" class="form-control bg-detail form-control-custom"
                                           placeholder="Masukkan no hp..." required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="field-alamat">Alamat</label>
                                <textarea id="field-alamat" name="alamat" class="form-control bg-detail form-control-custom"
                                          rows="3" placeholder="Masukkan alamat mahasiswa..."></textarea>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">
                                        Program Studi <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <div class="dropdown">
                                        <input type="hidden" name="prodi" id="prodiInput">
                                        <button type="button" class="prodi-toggle form-control-custom bg-detail" id="prodiToggle" data-bs-toggle="dropdown" aria-expanded="false">
                                            <span id="prodiLabel"><span class="placeholder-text">Pilih program studi...</span></span>
                                            <i class="bi bi-chevron-down"></i>
                                        </button>
                                        <div class="dropdown-menu prodi-menu">
                                            <?php foreach ($prodiList as $code => $prodiName): ?>
                                                <button type="button" class="dropdown-item prodi-item" data-code="<?= htmlspecialchars($code) ?>">
                                                    <span><?= htmlspecialchars($prodiName) ?></span>
                                                    <small class="text-muted"><?= htmlspecialchars($code) ?></small>
                                                </button>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <div class="invalid-feedback d-block d-none" id="prodiError">Pilih program studi terlebih dahulu.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="kelasSelect">
                                        Kelas <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <select name="kelas" id="kelasSelect" class="form-select form-control-custom bg-detail" required disabled>
                                        <option value="">Pilih kelas...</option>
                                    </select>                                    
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-semester">
                                        Semester <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <select name="semester" id="field-semester" class="form-select form-control-custom bg-detail" required>
                                        <option value="">Pilih semester...</option>
                                        <?php for ($sem = 1; $sem <= 14; $sem++): ?>
                                            <option value="<?= $sem ?>">Semester <?= $sem ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-tahun_akademik">
                                        Tahun Akademik <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="text" id="field-tahun_akademik" name="tahun_akademik"
                                           class="form-control bg-detail form-control-custom"
                                           list="tahunAkademikOptions"
                                           placeholder="Contoh: 2026/2027"
                                           maxlength="9"
                                           pattern="\d{4}/\d{4}"
                                           title="Format tahun akademik: YYYY/YYYY (contoh: 2026/2027)"
                                           required>
                                    <datalist id="tahunAkademikOptions">
                                        <?php foreach ($tahunAkademikList as $ta): ?>
                                            <option value="<?= htmlspecialchars($ta) ?>"></option>
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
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

                        <!-- ---------- Data Orang Tua ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4">
                            <h6 class="fw-bold mb-3" style="color: var(--primary);">Data Orang Tua</h6>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-ortu_nama">
                                        Nama <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="text" id="field-ortu_nama" name="ortu_nama" class="form-control bg-detail form-control-custom"
                                           placeholder="Masukkan nama orang tua..." required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-ortu_no_hp">
                                        No Ortu <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="text" id="field-ortu_no_hp" name="ortu_no_hp" class="form-control bg-detail form-control-custom"
                                           placeholder="Masukkan no hp orang tua..." required>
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

<!-- Script khusus form Mahasiswa: dropdown Prodi -> pilihan Kelas -->
<script>
    (function () {
        var modalEl = document.getElementById('<?= $modalId ?>');
        if (!modalEl) return;

        var prodiList    = <?= json_encode($prodiList) ?>;
        var kelasByProdi = <?= json_encode($kelasByProdi) ?>;

        var prodiInput  = document.getElementById('prodiInput');
        var prodiToggle = document.getElementById('prodiToggle');
        var prodiLabel  = document.getElementById('prodiLabel');
        var prodiError  = document.getElementById('prodiError');
        var kelasSelect = document.getElementById('kelasSelect');
        var mhsForm     = modalEl.querySelector('.js-form');

        function clearProdiError() {
            if (prodiToggle) prodiToggle.classList.remove('border-danger');
            if (prodiError)  prodiError.classList.add('d-none');
        }

        function setProdi(code, kelas, locked) {
            prodiInput.value = code;
            clearProdiError();

            modalEl.querySelectorAll('.prodi-item').forEach(function (i) {
                var active = i.dataset.code === code;
                i.classList.toggle('active', active);
                i.querySelector('small').innerHTML = active ? '<i class="bi bi-check-lg"></i>' : i.dataset.code;
            });

            if (!code) {
                prodiLabel.innerHTML = '<span class="placeholder-text">Pilih program studi...</span>';
                kelasSelect.innerHTML = '<option value="">Pilih kelas...</option>';
                kelasSelect.disabled = true;
                return;
            }

            prodiLabel.innerHTML = '<span class="prodi-code">' + code + '</span>' + (prodiList[code] || '');
            kelasSelect.innerHTML = '<option value="">Pilih kelas...</option>' +
                (kelasByProdi[code] || []).map(function (k) {
                    return '<option value="' + k + '">' + k + '</option>';
                }).join('');
            kelasSelect.value = kelas || '';
            kelasSelect.disabled = !!locked;
        }

        modalEl.querySelectorAll('.prodi-item').forEach(function (item) {
            item.addEventListener('click', function () { setProdi(item.dataset.code, '', false); });
        });

        if (mhsForm) {
            mhsForm.addEventListener('submit', function (e) {
                if (!prodiInput.value) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    if (prodiToggle) {
                        prodiToggle.classList.add('border-danger');
                        prodiToggle.focus();
                    }
                    if (prodiError) prodiError.classList.remove('d-none');
                }
            }, true);
        }

        // dipanggil index.php setelah input terisi (mode add / edit / detail)
        modalEl.addEventListener('form:filled', function (e) {
            var row    = e.detail.row;
            var locked = e.detail.mode === 'detail';

            if (row) {
                setProdi(row.prodi || '', row.kelas || '', locked);
            } else {
                setProdi('', '', false);
            }
        });
    })();
</script>
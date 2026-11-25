<?php

$label = 'Jadwal Sidang';

$modalId = $modalFormId ?? ($modalId ?? 'modalForm');
$slug    = $slug ?? '';

// Data sumber jadwal mengikuti pengajuan yang memang tersimpan di database.
$applications = $applications ?? [];
$dosenList = $dosenList ?? [];
$selectedApplicationId = !empty($selectedApplicationId) ? (string) $selectedApplicationId : '';

$dosenOptions = function () use ($dosenList) {
    $html = '<option value="">Pilih dosen...</option>';
    foreach ($dosenList as $d) {
        $nama = htmlspecialchars($d['nama']);
        $nip  = htmlspecialchars($d['nip'] ?? '');
        $html .= '<option value="' . (int) $d['id'] . '">' . $nama . ($nip !== '' ? ' (NIP: ' . $nip . ')' : '') . '</option>';
    }
    return $html;
};

$badgeStyle = 'background: #e8f0fa; color: var(--primary); font-size: .7rem; font-weight: 600; padding: 4px 10px; border-radius: 6px;';
?>

<!-- Modal Bootstrap: satu modal untuk Tambah dan Detail -->
<div class="modal fade" id="<?= $modalId ?>" tabindex="-1" aria-labelledby="<?= $modalId ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-scroll-body">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            <!-- HEADER MODAL -->
            <div class="modal-header px-4 py-3 border-bottom align-items-center bg-white">
                <div class="d-flex align-items-center gap-3">
                    <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                    <div>
                        <h5 class="fw-bold mb-0 js-form-title" id="<?= $modalId ?>Label" style="color: var(--primary);"
                            data-title-add="Formulir Tambah / Edit <?= htmlspecialchars($label) ?>"
                            data-title-edit="Formulir Tambah / Edit <?= htmlspecialchars($label) ?>"
                            data-title-detail="Detail <?= htmlspecialchars($label) ?>">
                            Formulir Tambah / Edit <?= htmlspecialchars($label) ?>
                        </h5>
                        <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Penjadwalan Sidang Tugas Akhir</small>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- FORM & BODY MODAL -->
            <form class="js-form d-flex flex-column overflow-hidden"
                  action="<?= BASE_URL ?>/<?= $slug ?>/store" method="POST">

                <div class="modal-body px-4 py-3 bg-light scroll-thin">

                    <!-- fieldset disabled (diatur script) = semua input terkunci di mode Detail -->
                    <fieldset class="js-fieldset">

                        <!-- ---------- Kartu 1: Informasi Pelaksanaan / Pengajuan & Jadwal ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                            <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                                <h6 class="fw-bold mb-0 js-edit-only" style="color: var(--primary);">Pengajuan dan Jadwal Sidang</h6>
                                <h6 class="fw-bold mb-0 js-detail-only d-none" style="color: var(--primary);">Informasi Pelaksanaan Sidang</h6>
                                <span class="js-edit-only" style="<?= $badgeStyle ?>">Tahap 1 dari 2</span>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-pendaftaran-sidang">
                                    <span class="js-edit-only">Pengajuan Sidang <span class="text-danger">*</span></span>
                                    <span class="js-detail-only d-none">Nama Mahasiswa</span>
                                </label>
                                <select id="field-pendaftaran-sidang" name="pendaftaran_sidang_id" class="form-select form-control-custom bg-detail js-edit-only" required>
                                    <option value="">Pilih pengajuan...</option>
                                    <?php foreach ($applications as $application): ?>
                                        <?php
                                        $applicationId = (string) $application['id'];
                                        $applicationLabel = $application['mahasiswa'] . ' (' . $application['nim'] . ') - '
                                            . ucfirst($application['jenis_sidang']);
                                        ?>
                                        <option value="<?= (int) $application['id'] ?>"
                                            data-pembimbing-id="<?= (int) ($application['pembimbing_id'] ?? 0) ?>"
                                            <?= $applicationId === $selectedApplicationId ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($applicationLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" id="field-pendaftaran-sidang-detail" class="form-control bg-detail form-control-custom js-detail-only d-none" readonly>
                                <div class="form-text js-edit-only" style="font-size: .72rem;">Daftar ini diambil dari pengajuan yang belum memiliki jadwal.</div>
                            </div>

                            <!-- Mode Tambah: Lokasi, Tanggal, Jam Mulai, Jam Selesai -->
                            <div class="row g-3 js-edit-only">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-lokasi">
                                        Tempat (Lokasi Ruangan) <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" id="field-lokasi" name="lokasi" class="form-control bg-detail form-control-custom" maxlength="150" required>
                                    <div class="form-text" style="font-size: .72rem;">Pastikan ruangan tidak berbenturan jadwal lain.</div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-tanggal">
                                        Tanggal Sidang <span class="text-danger">*</span>
                                    </label>
                                    <input type="date" id="field-tanggal" name="tanggal" class="form-control bg-detail form-control-custom" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-jam-mulai">
                                        Jam Mulai <span class="text-danger">*</span>
                                    </label>
                                    <input type="time" id="field-jam-mulai" name="jam_mulai" class="form-control bg-detail form-control-custom" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-jam-selesai">
                                        Jam Selesai <span class="text-danger">*</span>
                                    </label>
                                    <input type="time" id="field-jam-selesai" name="jam_selesai" class="form-control bg-detail form-control-custom" required>
                                </div>
                            </div>

                            <!-- Mode Detail: Tempat & Tanggal Waktu Sidang -->
                            <div class="row g-3 js-detail-only d-none">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Tempat (Lokasi Ruangan)</label>
                                    <input type="text" id="detail-lokasi" class="form-control bg-detail form-control-custom" readonly>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Tanggal &amp; Waktu Sidang</label>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <input type="text" id="detail-tanggal" class="form-control bg-detail form-control-custom text-center" readonly>
                                        </div>
                                        <div class="col-6">
                                            <input type="text" id="detail-waktu" class="form-control bg-detail form-control-custom text-center" readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ---------- Kartu 2: Tim Pembimbing & Dewan Penguji ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4">
                            <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                                <h6 class="fw-bold mb-0 js-edit-only" style="color: var(--primary);">Dewan Penguji</h6>
                                <h6 class="fw-bold mb-0 js-detail-only d-none" style="color: var(--primary);">Tim Pembimbing &amp; Dewan Penguji</h6>
                                <span class="js-edit-only" style="<?= $badgeStyle ?>">Tahap 2 dari 2</span>
                            </div>

                            <!-- Dosen Pembimbing (khusus mode Detail) -->
                            <div class="mb-3 js-detail-only d-none">
                                <label class="form-label fw-semibold small" style="color: var(--primary);">Dosen Pembimbing</label>
                                <input type="text" id="detail-pembimbing" class="form-control bg-detail form-control-custom" readonly>
                                <div class="form-text" style="font-size: .72rem;">Dosen pembimbing utama tugas akhir mahasiswa.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-penguji1">
                                    Dosen Penguji 1 (Ketua Penguji) <span class="text-danger js-edit-only">*</span>
                                </label>
                                <select id="field-penguji1" name="penguji1" class="form-select form-control-custom bg-detail js-penguji" required>
                                    <?= $dosenOptions() ?>
                                </select>
                                <div class="form-text js-edit-only" style="font-size: .72rem;">Bertanggung jawab memimpin jalannya sesi sidang.</div>
                            </div>

                            <!-- Mode Tambah: Penguji 2 & 3 bersebelahan -->
                            <div class="row g-3 js-edit-only">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-penguji2">
                                        Dosen Penguji 2 <span class="text-danger">*</span>
                                    </label>
                                    <select id="field-penguji2" name="penguji2" class="form-select form-control-custom bg-detail js-penguji" required>
                                        <?= $dosenOptions() ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-penguji3">
                                        Dosen Penguji 3 <span class="text-danger">*</span>
                                    </label>
                                    <select id="field-penguji3" name="penguji3" class="form-select form-control-custom bg-detail js-penguji" required>
                                        <?= $dosenOptions() ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Mode Detail: Penguji 2 & 3 ke bawah -->
                            <div class="js-detail-only d-none">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Dosen Penguji 2</label>
                                    <input type="text" id="detail-penguji2" class="form-control bg-detail form-control-custom" readonly>
                                </div>
                                <div>
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Dosen Penguji 3</label>
                                    <input type="text" id="detail-penguji3" class="form-control bg-detail form-control-custom" readonly>
                                </div>
                            </div>
                        </div>

                    </fieldset>
                </div>

                <!-- FOOTER MODAL (hanya tampil di mode Tambah) -->
                <div class="modal-footer px-4 py-2 bg-white border-top d-flex justify-content-between align-items-center js-edit-only">
                    <div class="text-muted small">
                        <i class="bi bi-info-circle me-1"></i> ( <span class="text-danger">*</span> ) Bidang bertanda bintang wajib diisi lengkap.
                    </div>

                    <div class="d-flex gap-2 ms-auto">
                        <button type="button" class="btn px-4" data-bs-dismiss="modal"
                                style="background-color: var(--danger); color: white;">
                            Batal
                        </button>

                        <button type="submit" class="btn text-white px-4" style="background-color: var(--primary);"
                                data-text-add="Simpan Jadwal Sidang" data-text-edit="Simpan Jadwal Sidang">
                            <i class="bi bi-check-lg me-1"></i> <span class="js-submit-text">Simpan Jadwal Sidang</span>
                        </button>
                    </div>
                </div>
            </form>

        </div>
    </div>
</div>


<!-- Dosen penguji dalam satu jadwal harus berbeda. -->
<script>
    (function () {
        var modalEl = document.getElementById('<?= $modalId ?>');
        if (!modalEl) return;

        var applicationSelect = modalEl.querySelector('[name="pendaftaran_sidang_id"]');
        var penguji = Array.prototype.slice.call(modalEl.querySelectorAll('.js-penguji'));
        function refreshPenguji() {
            var selectedApplication = applicationSelect.options[applicationSelect.selectedIndex];
            var pembimbingId = selectedApplication ? selectedApplication.dataset.pembimbingId : '';
            penguji.forEach(function (sel) {
                Array.prototype.forEach.call(sel.options, function (opt) {
                    if (opt.value === '') return;
                    var dipakaiLain = opt.value === pembimbingId || penguji.some(function (o) {
                        return o !== sel && o.value === opt.value;
                    });
                    opt.disabled = dipakaiLain;
                });
                if (sel.selectedOptions.length && sel.selectedOptions[0].disabled) sel.value = '';
            });
        }

        applicationSelect.addEventListener('change', refreshPenguji);
        penguji.forEach(function (sel) { sel.addEventListener('change', refreshPenguji); });
        refreshPenguji();
    })();
</script>
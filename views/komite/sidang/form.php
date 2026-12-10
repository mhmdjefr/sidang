<?php

$label = 'Jadwal Sidang';

$modalId = $modalFormId ?? ($modalId ?? 'modalForm');
$slug    = $slug ?? '';

// Data sumber jadwal mengikuti pengajuan yang memang tersimpan di database.
$applications = $applications ?? [];
$dosenList = $dosenList ?? [];
$selectedApplicationId = !empty($selectedApplicationId) ? (string) $selectedApplicationId : '';

$renderPilihanDosen = function ($dosen) {
    $nama = (string) ($dosen['nama'] ?? '');
    $nip = (string) ($dosen['nip'] ?? '');
    $label = $nama . ($nip !== '' ? ' (NIP: ' . $nip . ')' : '');
    ?>
    <button type="button"
            class="list-group-item list-group-item-action text-start js-penguji-choice"
            role="option" aria-selected="false"
            data-dosen-id="<?= (int) ($dosen['id'] ?? 0) ?>"
            data-label="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>"
            data-search="<?= htmlspecialchars($nama . ' ' . $nip, ENT_QUOTES, 'UTF-8') ?>">
        <span class="d-block fw-medium"><?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?></span>
        <?php if ($nip !== ''): ?>
            <small class="d-block text-secondary">NIP: <?= htmlspecialchars($nip, ENT_QUOTES, 'UTF-8') ?></small>
        <?php endif; ?>
    </button>
    <?php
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
                            data-title-add="Formulir Tambah <?= htmlspecialchars($label) ?>"
                            data-title-edit="Formulir Edit <?= htmlspecialchars($label) ?>"
                            data-title-detail="Detail <?= htmlspecialchars($label) ?>">
                            Formulir Tambah <?= htmlspecialchars($label) ?>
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
                                        $participantJson = json_encode(
                                            $application['peserta'] ?? [],
                                            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                                        );
                                        ?>
                                        <option value="<?= (int) $application['id'] ?>"
                                            data-pembimbing-id="<?= (int) ($application['pembimbing_id'] ?? 0) ?>"
                                            data-participants="<?= htmlspecialchars($participantJson ?: '[]', ENT_QUOTES, 'UTF-8') ?>"
                                            <?= $applicationId === $selectedApplicationId ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($applicationLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                        <input type="hidden" id="field-pendaftaran-sidang-edit" name="pendaftaran_sidang_id" class="js-edit-application-id" disabled>
                                <input type="text" id="field-pendaftaran-sidang-detail" class="form-control bg-detail form-control-custom js-detail-only d-none" readonly>
                                <div class="form-text js-edit-only" style="font-size: .72rem;">Daftar ini diambil dari pengajuan yang belum memiliki jadwal.</div>
                            </div>

                            <div class="border rounded-3 bg-light p-3 mb-3">
                                <div class="small fw-semibold mb-2" style="color: var(--primary);">Peserta Sidang</div>
                                <div class="d-flex flex-column gap-2 js-sidang-participants">
                                    <div class="small text-secondary">Pilih pengajuan untuk melihat peserta.</div>
                                </div>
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
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Tanggal Sidang</label>
                                    <input type="text" id="detail-tanggal" class="form-control bg-detail form-control-custom" readonly>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Jam Mulai</label>
                                    <input type="text" id="detail-waktu" class="form-control bg-detail form-control-custom" readonly>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Jam Selesai</label>
                                    <input type="text" id="detail-jam-selesai" class="form-control bg-detail form-control-custom" readonly>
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

                            <?php for ($nomorPenguji = 1; $nomorPenguji <= 3; $nomorPenguji++): ?>
                                <?php if ($nomorPenguji === 2): ?>
                                    <div class="row g-3 js-edit-only">
                                <?php endif; ?>
                                <?php
                                $fieldPenguji = 'penguji' . $nomorPenguji;
                                $pengujiWrapperClass = $nomorPenguji === 1 ? 'mb-3 js-edit-only' : 'col-md-6';
                                ?>
                                <div class="<?= $pengujiWrapperClass ?>">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-<?= $fieldPenguji ?>-search">
                                        Dosen Penguji <?= $nomorPenguji ?><?= $nomorPenguji === 1 ? ' (Ketua Penguji)' : '' ?>
                                        <span class="text-danger">*</span>
                                    </label>
                                    <div class="position-relative js-penguji-wrapper" data-penguji="<?= $nomorPenguji ?>">
                                        <input type="hidden" id="field-<?= $fieldPenguji ?>" name="<?= $fieldPenguji ?>" class="js-penguji-id">
                                        <input type="text" id="field-<?= $fieldPenguji ?>-search"
                                               class="form-control form-control-custom bg-detail pe-5 js-penguji-search"
                                               placeholder="Pilih dosen..." autocomplete="off"
                                               role="combobox" aria-expanded="false" aria-autocomplete="list" required>
                                        <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                                            <i class="bi bi-chevron-down js-combobox-arrow"></i>
                                        </span>
                                        <div class="list-group position-absolute top-100 start-0 w-100 shadow-sm d-none js-penguji-options"
                                             role="listbox" style="z-index:1060;max-height:16rem;overflow-y:auto;">
                                            <?php foreach ($dosenList as $dosen): ?>
                                                <?php $renderPilihanDosen($dosen); ?>
                                            <?php endforeach; ?>
                                            <div class="list-group-item small text-secondary d-none js-penguji-empty">
                                                Tidak ada dosen yang cocok.
                                            </div>
                                        </div>
                                    </div>
                                    <?php if ($nomorPenguji === 1): ?>
                                        <div class="form-text" style="font-size: .72rem;">Bertanggung jawab memimpin jalannya sesi sidang.</div>
                                    <?php endif; ?>
                                </div>
                                <?php if ($nomorPenguji === 3): ?>
                                    </div>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <div class="js-detail-only d-none">
                                <?php for ($nomorPenguji = 1; $nomorPenguji <= 3; $nomorPenguji++): ?>
                                    <div class="<?= $nomorPenguji < 3 ? 'mb-3' : '' ?>">
                                        <label class="form-label fw-semibold small" style="color: var(--primary);">Dosen Penguji <?= $nomorPenguji ?><?= $nomorPenguji === 1 ? ' (Ketua Penguji)' : '' ?></label>
                                        <input type="text" id="detail-penguji<?= $nomorPenguji ?>" class="form-control bg-detail form-control-custom" readonly>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </div>

                    </fieldset>
                </div>

                <!-- FOOTER MODAL (hanya tampil di mode tambah/edit) -->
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
        var participantsEl = modalEl.querySelector('.js-sidang-participants');
        var wrappers = Array.prototype.slice.call(modalEl.querySelectorAll('.js-penguji-wrapper'));

        function getHidden(wrapper) {
            return wrapper.querySelector('.js-penguji-id');
        }

        function getSearch(wrapper) {
            return wrapper.querySelector('.js-penguji-search');
        }

        function setDropdown(wrapper, open) {
            var search = getSearch(wrapper);
            var options = wrapper.querySelector('.js-penguji-options');
            options.classList.toggle('d-none', !open);
            search.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        function selectedPembimbingId() {
            var selectedApplication = applicationSelect.options[applicationSelect.selectedIndex];
            return selectedApplication ? selectedApplication.dataset.pembimbingId || '' : '';
        }

        function isUsedElsewhere(wrapper, dosenId) {
            return wrappers.some(function (other) {
                return other !== wrapper && getHidden(other).value === dosenId;
            });
        }

        function refreshPenguji() {
            var pembimbingId = selectedPembimbingId();

            wrappers.forEach(function (wrapper) {
                var hidden = getHidden(wrapper);
                var search = getSearch(wrapper);
                if (hidden.value && (hidden.value === pembimbingId || isUsedElsewhere(wrapper, hidden.value))) {
                    hidden.value = '';
                    search.value = '';
                }
            });

            wrappers.forEach(function (wrapper) {
                var hidden = getHidden(wrapper);
                var search = getSearch(wrapper);
                var options = wrapper.querySelector('.js-penguji-options');
                var choices = Array.prototype.slice.call(options.querySelectorAll('.js-penguji-choice'));

                choices.forEach(function (choice) {
                    var dosenId = choice.dataset.dosenId;
                    var disabled = dosenId === pembimbingId || isUsedElsewhere(wrapper, dosenId);
                    choice.disabled = disabled;
                    choice.classList.toggle('disabled', disabled);
                    choice.setAttribute('aria-disabled', disabled ? 'true' : 'false');
                });

                var hasMatches = false;
                var query = search.dataset.filterAll === 'true' ? '' : search.value.trim().toLocaleLowerCase();
                choices.forEach(function (choice) {
                    var matches = !query || choice.dataset.search.toLocaleLowerCase().indexOf(query) !== -1;
                    choice.classList.toggle('d-none', !matches);
                    hasMatches = hasMatches || matches;
                });
                options.querySelector('.js-penguji-empty').classList.toggle('d-none', hasMatches);
                search.setCustomValidity(search.value.trim() && !hidden.value ? 'Pilih dosen dari daftar.' : '');
            });
        }

        wrappers.forEach(function (wrapper) {
            var hidden = getHidden(wrapper);
            var search = getSearch(wrapper);
            var options = wrapper.querySelector('.js-penguji-options');
            var choices = Array.prototype.slice.call(options.querySelectorAll('.js-penguji-choice'));

            search.addEventListener('focus', function () {
                search.dataset.filterAll = 'true';
                search.select();
                refreshPenguji();
                setDropdown(wrapper, true);
            });
            search.addEventListener('input', function () {
                search.dataset.filterAll = 'false';
                hidden.value = '';
                refreshPenguji();
                setDropdown(wrapper, true);
            });
            search.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    setDropdown(wrapper, false);
                } else if (event.key === 'ArrowDown') {
                    var firstChoice = choices.find(function (choice) {
                        return !choice.disabled && !choice.classList.contains('d-none');
                    });
                    if (firstChoice) {
                        event.preventDefault();
                        firstChoice.focus();
                    }
                }
            });
            choices.forEach(function (choice) {
                choice.addEventListener('click', function () {
                    hidden.value = choice.dataset.dosenId;
                    search.value = choice.dataset.label;
                    search.setCustomValidity('');
                    setDropdown(wrapper, false);
                    refreshPenguji();
                });
            });
        });

        document.addEventListener('click', function (event) {
            wrappers.forEach(function (wrapper) {
                if (!wrapper.contains(event.target)) setDropdown(wrapper, false);
            });
        });

        modalEl.addEventListener('form:filled', function (event) {
            var row = event.detail.row || {};
            wrappers.forEach(function (wrapper) {
                var nomor = wrapper.dataset.penguji;
                var id = getHidden(wrapper).value;
                var choice = wrapper.querySelector('.js-penguji-choice[data-dosen-id="' + id + '"]');
                var label = choice ? choice.dataset.label : (row['penguji' + nomor + '_nama'] || '');
                getSearch(wrapper).value = label;
                getSearch(wrapper).dataset.filterAll = 'true';
                getSearch(wrapper).setCustomValidity('');
                var detail = modalEl.querySelector('#detail-penguji' + nomor);
                if (detail) detail.value = label || '-';
                setDropdown(wrapper, false);
            });
            refreshPenguji();
        });

        function refreshParticipants() {
            if (!participantsEl) return;
            participantsEl.textContent = '';

            var selectedApplication = applicationSelect.options[applicationSelect.selectedIndex];
            var participants = selectedApplication && selectedApplication.dataset.participants
                ? JSON.parse(selectedApplication.dataset.participants)
                : [];
            if (!participants.length) {
                var empty = document.createElement('div');
                empty.className = 'small text-secondary';
                empty.textContent = selectedApplication && selectedApplication.value
                    ? 'Data peserta tidak tersedia.'
                    : 'Pilih pengajuan untuk melihat peserta.';
                participantsEl.appendChild(empty);
                return;
            }

            participants.forEach(function (participant, index) {
                var item = document.createElement('div');
                item.className = 'd-flex align-items-center gap-3 rounded-2 border bg-white px-3 py-2';
                var number = document.createElement('span');
                number.className = 'd-inline-flex align-items-center justify-content-center rounded-circle fw-bold small flex-shrink-0';
                number.style.cssText = 'width:28px;height:28px;background:var(--color-secondary);color:var(--primary);';
                number.textContent = String(index + 1);
                var details = document.createElement('span');
                details.className = 'flex-grow-1';
                var name = document.createElement('span');
                name.className = 'd-block';
                name.textContent = participant.nama || '-';
                var meta = document.createElement('small');
                meta.className = 'd-block text-secondary';
                meta.textContent = 'NIM: ' + (participant.nim || '-')
                    + ' | ' + (participant.program_studi || '-')
                    + ' | ' + (participant.kelas || '-');
                details.appendChild(name);
                details.appendChild(meta);
                item.appendChild(number);
                item.appendChild(details);
                participantsEl.appendChild(item);
            });
        }

        applicationSelect.addEventListener('change', function () {
            refreshPenguji();
            refreshParticipants();
        });
        refreshPenguji();
        refreshParticipants();
    })();
</script>
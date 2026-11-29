<?php

$label = 'Jadwal Seminar Proposal';

$modalId = $modalFormId ?? ($modalId ?? 'modalForm');
$slug    = $slug ?? '';

// Data sumber jadwal mengikuti pengajuan yang memang tersimpan di database.
$applications = $applications ?? [];
$dosenList = $dosenList ?? [];
$selectedApplicationId = !empty($selectedApplicationId) ? (string) $selectedApplicationId : '';
$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$dosenById = [];
foreach ($dosenList as $lecturer) {
    $lecturerLabel = $lecturer['nama'];
    if (!empty($lecturer['nip'])) {
        $lecturerLabel .= ' (NIP: ' . $lecturer['nip'] . ')';
    }
    $dosenById[(string) $lecturer['id']] = $lecturerLabel;
}

$selectedPembimbing = '';
$selectedApplicationLabel = '';
foreach ($applications as $application) {
    if ((string) $application['id'] === $selectedApplicationId) {
        $selectedPembimbing = $dosenById[(string) ($application['pembimbing_id'] ?? '')] ?? '';
        $selectedApplicationLabel = $application['mahasiswa'] . ' (' . $application['nim'] . ') - '
            . ucfirst($application['jenis_sidang'] ?? 'proposal');
        break;
    }
}

$applicationChoices = function () use ($applications, $escape) {
    $html = '';
    foreach ($applications as $application) {
        $label = $application['mahasiswa'] . ' (' . $application['nim'] . ') - '
            . ucfirst($application['jenis_sidang'] ?? 'proposal');
        $search = $label . ' ' . ($application['nim'] ?? '');
        $html .= '<button type="button" class="list-group-item list-group-item-action text-start js-application-choice"'
            . ' role="option" aria-selected="false" data-application-id="' . (int) $application['id'] . '"'
            . ' data-label="' . $escape($label) . '" data-search="' . $escape($search) . '"'
            . ' data-pembimbing-id="' . (int) ($application['pembimbing_id'] ?? 0) . '">'
            . '<span class="d-block fw-medium">' . $escape($application['mahasiswa']) . '</span>'
            . '<small class="d-block text-secondary">NIM: ' . $escape($application['nim'] ?? '')
            . ' &bull; ' . $escape(ucfirst($application['jenis_sidang'] ?? 'proposal')) . '</small>'
            . '</button>';
    }
    return $html;
};

$dosenOptions = function () use ($dosenList, $escape) {
    $html = '<option value="">Pilih dosen...</option>';
    foreach ($dosenList as $d) {
        $nama = $escape($d['nama']);
        $nip  = $escape($d['nip'] ?? '');
        $html .= '<option value="' . (int) $d['id'] . '">' . $nama . ($nip !== '' ? ' (NIP: ' . $nip . ')' : '') . '</option>';
    }
    return $html;
};

$dosenDropdownOptions = function () use ($dosenList, $escape) {
    $html = '';
    foreach ($dosenList as $lecturer) {
        $nama = (string) $lecturer['nama'];
        $nip = (string) ($lecturer['nip'] ?? '');
        $label = $nama . ($nip !== '' ? ' (NIP: ' . $nip . ')' : '');
        $html .= '<button type="button" class="list-group-item list-group-item-action text-start js-dosen-option"'
            . ' role="option" aria-selected="false" data-dosen-id="' . (int) $lecturer['id'] . '"'
            . ' data-label="' . $escape($label) . '" data-search="' . $escape($nama . ' ' . $nip) . '">'
            . '<span class="d-block fw-medium">' . $escape($nama) . '</span>'
            . ($nip !== '' ? '<small class="d-block text-secondary">NIP: ' . $escape($nip) . '</small>' : '')
            . '</button>';
    }
    return $html;
};

$badgeStyle = 'background: #e8f0fa; color: var(--primary); font-size: .7rem; font-weight: 600; padding: 4px 10px; border-radius: 6px;';
?>

<!-- Modal Bootstrap: satu modal untuk Tambah, Edit, dan Detail -->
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
                        <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Penjadwalan Seminar Proposal</small>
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
                                <h6 class="fw-bold mb-0 js-edit-only" style="color: var(--primary);">Pengajuan dan Jadwal Seminar</h6>
                                <h6 class="fw-bold mb-0 js-detail-only d-none" style="color: var(--primary);">Peserta Seminar</h6>
                                <span class="js-edit-only" style="<?= $badgeStyle ?>">Tahap 1 dari 2</span>
                            </div>

                            <div class="mb-3 js-edit-only">
                                <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-pendaftaran-sidang-search">
                                    Pengajuan Seminar <span class="text-danger">*</span>
                                </label>
                                <div class="position-relative js-application-wrapper js-edit-only">
                                    <input type="text" id="field-pendaftaran-sidang-search"
                                           class="form-control js-application-search pe-5"
                                           value="<?= htmlspecialchars($selectedApplicationLabel, ENT_QUOTES, 'UTF-8') ?>"
                                           placeholder="Cari nama mahasiswa atau NIM..."
                                           autocomplete="off" role="combobox" aria-expanded="false" required>
                                    <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                                        <i class="bi bi-chevron-down js-combobox-arrow"></i>
                                    </span>
                                    <div class="list-group position-absolute top-100 start-0 w-100 shadow-sm d-none js-application-options"
                                         role="listbox" style="z-index: 1060; max-height: 16rem; overflow-y: auto;">
                                        <?= $applicationChoices() ?>
                                        <div class="list-group-item small text-secondary d-none js-application-empty">Tidak ada pengajuan yang cocok.</div>
                                    </div>
                                </div>
                                <input type="hidden" id="field-pendaftaran-sidang-value"
                                       name="pendaftaran_sidang_id" class="js-edit-only js-application-select"
                                       value="<?= (int) $selectedApplicationId ?>">
                                <div class="form-text js-edit-only" style="font-size: .72rem;">Daftar ini diambil dari pengajuan yang belum memiliki jadwal.</div>
                            </div>

                            <div id="detail-peserta" class="d-flex flex-column gap-2 js-detail-only d-none"></div>

                            <!-- Mode Tambah: Lokasi, Tanggal, Jam Mulai, Jam Selesai -->
                            <div class="row g-3 js-edit-only">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-lokasi">
                                        Tempat (Tautan Pertemuan) <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" id="field-lokasi" name="lokasi" class="form-control bg-detail form-control-custom" maxlength="150" required>
                                    <div class="form-text" style="font-size: .72rem;">Pastikan ruangan tidak berbenturan jadwal lain.</div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-tanggal">
                                        Tanggal Seminar <span class="text-danger">*</span>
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
                        </div>

                        <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3 js-detail-only d-none">
                            <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Informasi Pelaksanaan Sempro</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Tempat (Tautan Pertemuan)</label>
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

                        <!-- ---------- Kartu Dewan Penguji ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4">
                            <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                                <h6 class="fw-bold mb-0 js-edit-only" style="color: var(--primary);">Dewan Penguji</h6>
                                <h6 class="fw-bold mb-0 js-detail-only d-none" style="color: var(--primary);">Dewan Penguji</h6>
                                <span class="js-edit-only" style="<?= $badgeStyle ?>">Tahap 2 dari 2</span>
                            </div>

                            <div class="mb-3 js-edit-only">
                                <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-pembimbing-add">
                                    Dosen Pembimbing <span class="text-danger">*</span>
                                </label>
                                <div class="position-relative">
                                    <input type="text" id="field-pembimbing-add"
                                           class="form-control bg-detail form-control-custom pe-5"
                                           value="<?= htmlspecialchars($selectedPembimbing, ENT_QUOTES, 'UTF-8') ?>"
                                           placeholder="Otomatis dari pengajuan seminar..."
                                           role="combobox" aria-expanded="false" aria-readonly="true" readonly>
                                    <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                                        <i class="bi bi-chevron-down"></i>
                                    </span>
                                </div>
                                <div class="form-text" style="font-size: .72rem;">Dosen pembimbing diambil otomatis dari pengajuan mahasiswa.</div>
                            </div>

                            <div class="mb-3 js-edit-only">
                                <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-penguji1-search">
                                    Dosen Penguji 1 (Ketua Penguji) <span class="text-danger js-edit-only">*</span>
                                </label>
                                <div class="position-relative js-examiner-wrapper">
                                    <input type="text" id="field-penguji1-search"
                                           class="form-control form-control-custom bg-detail js-penguji-search pe-5"
                                           data-select-id="field-penguji1" placeholder="Cari nama atau NIP dosen..."
                                           autocomplete="off" role="combobox" aria-expanded="false" required>
                                    <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                                        <i class="bi bi-chevron-down js-combobox-arrow"></i>
                                    </span>
                                    <div class="list-group position-absolute top-100 start-0 w-100 shadow-sm d-none js-examiner-options"
                                         role="listbox" style="z-index: 1060; max-height: 16rem; overflow-y: auto;">
                                        <?= $dosenDropdownOptions() ?>
                                        <div class="list-group-item small text-secondary d-none js-examiner-empty">Tidak ada dosen yang cocok.</div>
                                    </div>
                                </div>
                                <select id="field-penguji1" name="penguji1" class="d-none js-penguji" tabindex="-1" aria-hidden="true">
                                    <?= $dosenOptions() ?>
                                </select>
                                <div class="form-text js-edit-only" style="font-size: .72rem;">Bertanggung jawab memimpin jalannya seminar.</div>
                            </div>

                            <!-- Mode Tambah: Penguji 2 & 3 bersebelahan -->
                            <div class="row g-3 js-edit-only">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-penguji2-search">
                                        Dosen Penguji 2 <span class="text-danger">*</span>
                                    </label>
                                    <div class="position-relative js-examiner-wrapper">
                                        <input type="text" id="field-penguji2-search"
                                               class="form-control form-control-custom bg-detail js-penguji-search pe-5"
                                               data-select-id="field-penguji2" placeholder="Cari nama atau NIP dosen..."
                                               autocomplete="off" role="combobox" aria-expanded="false" required>
                                        <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                                            <i class="bi bi-chevron-down js-combobox-arrow"></i>
                                        </span>
                                        <div class="list-group position-absolute top-100 start-0 w-100 shadow-sm d-none js-examiner-options"
                                             role="listbox" style="z-index: 1060; max-height: 16rem; overflow-y: auto;">
                                            <?= $dosenDropdownOptions() ?>
                                            <div class="list-group-item small text-secondary d-none js-examiner-empty">Tidak ada dosen yang cocok.</div>
                                        </div>
                                    </div>
                                    <select id="field-penguji2" name="penguji2" class="d-none js-penguji" tabindex="-1" aria-hidden="true">
                                        <?= $dosenOptions() ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-penguji3-search">
                                        Dosen Penguji 3 <span class="text-danger">*</span>
                                    </label>
                                    <div class="position-relative js-examiner-wrapper">
                                        <input type="text" id="field-penguji3-search"
                                               class="form-control form-control-custom bg-detail js-penguji-search pe-5"
                                               data-select-id="field-penguji3" placeholder="Cari nama atau NIP dosen..."
                                               autocomplete="off" role="combobox" aria-expanded="false" required>
                                        <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                                            <i class="bi bi-chevron-down js-combobox-arrow"></i>
                                        </span>
                                        <div class="list-group position-absolute top-100 start-0 w-100 shadow-sm d-none js-examiner-options"
                                             role="listbox" style="z-index: 1060; max-height: 16rem; overflow-y: auto;">
                                            <?= $dosenDropdownOptions() ?>
                                            <div class="list-group-item small text-secondary d-none js-examiner-empty">Tidak ada dosen yang cocok.</div>
                                        </div>
                                    </div>
                                    <select id="field-penguji3" name="penguji3" class="d-none js-penguji" tabindex="-1" aria-hidden="true">
                                        <?= $dosenOptions() ?>
                                    </select>
                                </div>
                            </div>

                            <div class="js-detail-only d-none">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Dosen Penguji 1 (Ketua Penguji)</label>
                                    <input type="text" id="detail-penguji1" class="form-control bg-detail form-control-custom" readonly>
                                </div>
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
                                data-text-add="Simpan Jadwal Seminar" data-text-edit="Perbarui Jadwal Seminar">
                            <i class="bi bi-check-lg me-1"></i> <span class="js-submit-text">Simpan Jadwal Seminar</span>
                        </button>
                    </div>
                </div>
            </form>

        </div>
    </div>
</div>


<!-- Combobox pengajuan dan dosen untuk penjadwalan seminar. -->
<script>
    (function () {
        var modalEl = document.getElementById('<?= $modalId ?>');
        if (!modalEl) return;

        var applicationValue = modalEl.querySelector('.js-application-select');
        var applicationInput = modalEl.querySelector('.js-application-search');
        var applicationChoices = Array.prototype.slice.call(modalEl.querySelectorAll('.js-application-choice'));
        var advisorInput = modalEl.querySelector('#field-pembimbing-add');
        var advisorLabels = <?= json_encode($dosenById, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        var penguji = Array.prototype.slice.call(modalEl.querySelectorAll('.js-penguji'));
        var examinerSearchInputs = Array.prototype.slice.call(modalEl.querySelectorAll('.js-penguji-search'));
        var combos = [];
        var editingApplication = null;

        function createCombobox(wrapper, input, options, empty, choices, choiceSelector, select, valueAttribute, onInput, onChoose) {
            var arrow = wrapper.querySelector('.js-combobox-arrow');
            var combo = {
                wrapper: wrapper,
                input: input,
                options: options,
                empty: empty,
                choices: choices,
                select: select,
                toggle: function (open) {
                    options.classList.toggle('d-none', !open);
                    if (arrow) arrow.classList.toggle('is-open', open);
                    input.setAttribute('aria-expanded', open ? 'true' : 'false');
                },
                filter: function (open) {
                    var query = input.value.trim().toLocaleLowerCase();
                    var matches = 0;
                    choices.forEach(function (choice) {
                        var available = choice.getAttribute('aria-disabled') !== 'true';
                        var searchableText = choice.dataset.search || choice.textContent;
                        var visible = available && searchableText.toLocaleLowerCase().indexOf(query) !== -1;
                        choice.classList.toggle('d-none', !visible);
                        if (visible) matches++;
                    });
                    if (empty) empty.classList.toggle('d-none', matches > 0);
                    if (typeof open === 'boolean') combo.toggle(open);
                },
                markSelected: function () {
                    choices.forEach(function (choice) {
                        var selected = choice.dataset[valueAttribute] === select.value;
                        choice.classList.toggle('active', selected);
                        choice.setAttribute('aria-selected', selected ? 'true' : 'false');
                    });
                },
                restore: function () {
                    var option = select.options
                        ? select.options[select.selectedIndex]
                        : choices.filter(function (choice) {
                            return choice.dataset[valueAttribute] === select.value;
                        })[0];
                    input.value = select.value && option
                        ? (option.dataset.label || option.textContent.trim())
                        : '';
                    input.setCustomValidity('');
                    combo.filter(false);
                }
            };

            input.addEventListener('click', function () {
                if (input.readOnly || input.disabled) {
                    combo.toggle(false);
                    return;
                }
                var open = options.classList.contains('d-none');
                combo.filter(open);
            });
            input.addEventListener('input', function () {
                if (input.readOnly || input.disabled) return;
                onInput(combo);
                combo.filter(true);
            });
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    combo.toggle(false);
                } else if (event.key === 'Enter' && !options.classList.contains('d-none')) {
                    event.preventDefault();
                    var firstChoice = choices.filter(function (choice) {
                        return !choice.classList.contains('d-none');
                    })[0];
                    if (firstChoice) onChoose(combo, firstChoice);
                }
            });
            options.addEventListener('click', function (event) {
                var choice = event.target.closest(choiceSelector);
                if (choice && options.contains(choice) && choice.getAttribute('aria-disabled') !== 'true') {
                    onChoose(combo, choice);
                }
            });

            combos.push(combo);
            return combo;
        }

        var applicationCombo = createCombobox(
            modalEl.querySelector('.js-application-wrapper'),
            applicationInput,
            modalEl.querySelector('.js-application-options'),
            modalEl.querySelector('.js-application-empty'),
            applicationChoices,
            '.js-application-choice',
            applicationValue,
            'applicationId',
            function (combo) {
                applicationValue.value = '';
                combo.input.setCustomValidity(combo.input.value.trim()
                    ? 'Pilih pengajuan dari rekomendasi yang tersedia.'
                    : '');
                refreshScheduleFields();
            },
            function (combo, choice) {
                applicationValue.value = choice.dataset.applicationId;
                combo.input.value = choice.dataset.label;
                combo.input.setCustomValidity('');
                combo.markSelected();
                applicationValue.dispatchEvent(new Event('change', { bubbles: true }));
                combo.toggle(false);
            }
        );

        var examinerCombos = examinerSearchInputs.map(function (input) {
            var select = modalEl.querySelector('#' + input.dataset.selectId);
            var wrapper = input.closest('.js-examiner-wrapper');
            return createCombobox(
                wrapper,
                input,
                wrapper.querySelector('.js-examiner-options'),
                wrapper.querySelector('.js-examiner-empty'),
                Array.prototype.slice.call(wrapper.querySelectorAll('.js-dosen-option')),
                '.js-dosen-option',
                select,
                'dosenId',
                function (combo) {
                    combo.select.value = '';
                    combo.input.setCustomValidity(combo.input.value.trim()
                        ? 'Pilih dosen dari rekomendasi yang tersedia.'
                        : '');
                    refreshExaminers();
                },
                function (combo, choice) {
                    combo.select.value = choice.dataset.dosenId;
                    combo.input.value = choice.dataset.label;
                    combo.input.setCustomValidity('');
                    combo.markSelected();
                    refreshExaminers();
                    combo.toggle(false);
                }
            );
        });

        function getSelectedApplication() {
            if (editingApplication && editingApplication.id === applicationValue.value) {
                return editingApplication;
            }
            return applicationChoices.filter(function (choice) {
                return choice.dataset.applicationId === applicationValue.value;
            }).map(function (choice) {
                return {
                    id: choice.dataset.applicationId,
                    pembimbingId: choice.dataset.pembimbingId,
                    advisorLabel: advisorLabels[choice.dataset.pembimbingId] || ''
                };
            })[0] || null;
        }

        function refreshExaminers() {
            var selectedApplication = getSelectedApplication();
            var pembimbingId = selectedApplication ? selectedApplication.pembimbingId : '';
            penguji.forEach(function (select) {
                Array.prototype.forEach.call(select.options, function (option) {
                    if (option.value === '') return;
                    option.disabled = option.value === pembimbingId || penguji.some(function (other) {
                        return other !== select && other.value === option.value;
                    });
                });
                if (select.selectedOptions.length && select.selectedOptions[0].disabled) {
                    select.value = '';
                    var relatedInput = modalEl.querySelector('[data-select-id="' + select.id + '"]');
                    if (relatedInput) {
                        relatedInput.value = '';
                        relatedInput.setCustomValidity('');
                    }
                }

                var combo = examinerCombos.filter(function (item) {
                    return item.select === select;
                })[0];
                if (combo) {
                    combo.choices.forEach(function (choice) {
                        var matchingOption = Array.prototype.filter.call(select.options, function (option) {
                            return option.value === choice.dataset.dosenId;
                        })[0];
                        var unavailable = !matchingOption || matchingOption.disabled;
                        choice.setAttribute('aria-disabled', unavailable ? 'true' : 'false');
                        choice.classList.toggle('disabled', unavailable);
                    });
                    combo.markSelected();
                    combo.filter();
                }
            });
        }

        function refreshScheduleFields() {
            var selectedApplication = getSelectedApplication();
            if (advisorInput) advisorInput.value = selectedApplication ? selectedApplication.advisorLabel : '';
            applicationCombo.markSelected();
            refreshExaminers();
        }

        function syncApplicationSelection() {
            var choice = applicationChoices.filter(function (item) {
                return item.dataset.applicationId === applicationValue.value;
            })[0];
            applicationInput.value = applicationValue.value && choice
                ? choice.dataset.label
                : '';
            applicationInput.setCustomValidity('');
            refreshScheduleFields();
        }

        applicationValue.addEventListener('change', syncApplicationSelection);
        penguji.forEach(function (select) { select.addEventListener('change', refreshExaminers); });

        modalEl.addEventListener('form:filled', function (event) {
            var mode = event.detail ? event.detail.mode : 'add';
            var row = event.detail ? event.detail.row : null;
            editingApplication = null;
            var participantContainer = modalEl.querySelector('#detail-peserta');
            if (participantContainer) {
                participantContainer.textContent = '';
                var participants = row && Array.isArray(row.peserta) ? row.peserta : [];
                if (!participants.length && row && row.mahasiswa) {
                    participants = [{
                        nama: row.mahasiswa,
                        nim: row.nim || '',
                        program_studi: row.prodi || '',
                        kelas: row.kelas || ''
                    }];
                }

                if (mode === 'detail') {
                    participants.forEach(function (participant, index) {
                        var card = document.createElement('div');
                        card.className = 'border rounded-3 p-3';
                        card.style.borderColor = 'var(--color-border)';

                        var identity = document.createElement('div');
                        identity.className = 'd-flex align-items-center gap-2 mb-2';

                        var number = document.createElement('span');
                        number.className = 'd-inline-flex align-items-center justify-content-center rounded-circle text-white small flex-shrink-0';
                        number.style.cssText = 'width: 28px; height: 28px; background: var(--primary);';
                        number.textContent = String(index + 1);

                        var nameBlock = document.createElement('div');
                        var name = document.createElement('div');
                        name.className = 'fw-semibold small';
                        name.textContent = participant.nama || '-';
                        var nim = document.createElement('small');
                        nim.className = 'd-block text-muted';
                        nim.textContent = 'NIM: ' + (participant.nim || '-');
                        nameBlock.append(name, nim);
                        identity.append(number, nameBlock);

                        var fields = document.createElement('div');
                        fields.className = 'row g-2';
                        [
                            ['Program Studi', participant.program_studi],
                            ['Kelas', participant.kelas]
                        ].forEach(function (field) {
                            var column = document.createElement('div');
                            column.className = 'col-md-6';

                            var label = document.createElement('label');
                            label.className = 'form-label small mb-1';
                            label.textContent = field[0];

                            var value = document.createElement('input');
                            value.type = 'text';
                            value.className = 'form-control form-control-sm bg-detail form-control-custom';
                            value.readOnly = true;
                            value.value = field[1] || '-';

                            column.append(label, value);
                            fields.appendChild(column);
                        });

                        card.append(identity, fields);
                        participantContainer.appendChild(card);
                    });
                }
            }

            applicationInput.readOnly = mode === 'edit';
            applicationInput.setAttribute('aria-readonly', mode === 'edit' ? 'true' : 'false');

            if (mode === 'edit' && row) {
                var applicationId = String(row.pendaftaran_sidang_id || applicationValue.value);
                var jenisSidang = String(row.jenis_sidang || 'proposal');
                var applicationLabel = (row.mahasiswa || '') + ' (' + (row.nim || '') + ') - '
                    + jenisSidang.charAt(0).toUpperCase() + jenisSidang.slice(1);
                var advisorLabel = row.pembimbing || '';
                if (row.pembimbing_nip) advisorLabel += ' (NIP: ' + row.pembimbing_nip + ')';
                if (!advisorLabel && row.pembimbing_id) {
                    advisorLabel = advisorLabels[String(row.pembimbing_id)] || '';
                }
                editingApplication = {
                    id: applicationId,
                    label: applicationLabel,
                    pembimbingId: String(row.pembimbing_id || ''),
                    advisorLabel: advisorLabel
                };
                applicationValue.value = applicationId;
                applicationInput.value = applicationLabel;
            } else {
                var applicationChoice = applicationChoices.filter(function (choice) {
                    return choice.dataset.applicationId === applicationValue.value;
                })[0];
                applicationInput.value = applicationValue.value && applicationChoice
                    ? applicationChoice.dataset.label
                    : '';
            }
            applicationInput.setCustomValidity('');
            applicationCombo.markSelected();
            examinerSearchInputs.forEach(function (input) {
                var select = modalEl.querySelector('#' + input.dataset.selectId);
                var option = select.options[select.selectedIndex];
                input.value = select.value && option ? option.textContent.trim() : '';
                input.setCustomValidity('');
            });
            examinerCombos.forEach(function (combo) { combo.markSelected(); });
            refreshScheduleFields();
        });

        document.addEventListener('click', function (event) {
            combos.forEach(function (combo) {
                if (!combo.wrapper.contains(event.target)) {
                    combo.toggle(false);
                    if (combo === applicationCombo && editingApplication) {
                        combo.input.value = editingApplication.label;
                        combo.input.setCustomValidity('');
                    } else {
                        combo.restore();
                    }
                }
            });
        });

        refreshScheduleFields();
    })();
</script>
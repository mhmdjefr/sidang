<?php
$rows          = $rows ?? [];
$modalFormId   = $modalFormId ?? 'modalFormPengajuanSeminar';
$applications  = $applications ?? [];
$dosenList     = $dosenList ?? [];
$createModalId = $modalFormId . '-tambah';
$formatTanggal = $formatTanggal ?? fn($date) => $date ?: '-';
$show          = fn($value) => ($value === null || $value === '') ? '-' : htmlspecialchars((string) $value);
$escapeForm    = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>

<div class="modal fade" id="<?= $escapeForm($createModalId) ?>" tabindex="-1"
     aria-labelledby="<?= $escapeForm($createModalId) ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <form method="POST" action="<?= $escapeForm(BASE_URL . '/komite/seminar/store') ?>"
                  class="d-flex flex-column flex-grow-1" id="<?= $escapeForm($createModalId) ?>Form">
                <div class="modal-header px-4 py-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <span class="rounded-pill" style="width:6px;height:32px;background:var(--primary);"></span>
                        <div>
                            <h5 class="fw-bold mb-0" id="<?= $escapeForm($createModalId) ?>Label" style="color:var(--primary);">
                                Formulir Tambah Seminar Proposal
                            </h5>
                            <small class="text-secondary">
                                Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Penjadwalan Sidang Tugas Akhir
                            </small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body bg-light scroll-thin">
                    <section class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <label for="<?= $escapeForm($createModalId) ?>-mahasiswa-search"
                               class="form-label fw-bold small text-uppercase" style="color:var(--primary);">
                            Mahasiswa <span class="text-danger">*</span>
                        </label>
                        <div class="position-relative js-seminar-application-wrapper">
                            <input type="hidden" name="pendaftaran_sidang_id"
                                   class="js-seminar-application-value" required>
                            <input type="text" id="<?= $escapeForm($createModalId) ?>-mahasiswa-search"
                                   class="form-control pe-5 js-seminar-application-search"
                                   placeholder="Cari nama mahasiswa atau NIM..." autocomplete="off"
                                   role="combobox" aria-expanded="false" required>
                            <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                                <i class="bi bi-chevron-down js-combobox-arrow"></i>
                            </span>
                            <div class="list-group position-absolute top-100 start-0 w-100 shadow-sm d-none js-seminar-application-options"
                                 role="listbox" style="z-index:1060;max-height:16rem;overflow-y:auto;">
                                <?php foreach ($applications as $application): ?>
                                    <?php
                                    $applicationId = (int) ($application['pendaftaran_sidang_id'] ?? $application['id'] ?? 0);
                                    $studentName = (string) ($application['mahasiswa'] ?? '');
                                    $studentNim = (string) ($application['nim'] ?? '');
                                    $participants = [[
                                        'nama' => $studentName,
                                        'nim' => $studentNim,
                                        'program_studi' => (string) ($application['prodi'] ?? ''),
                                        'kelas' => (string) ($application['kelas'] ?? ''),
                                    ]];
                                    foreach ($application['anggota'] ?? [] as $member) {
                                        $participants[] = [
                                            'nama' => (string) ($member['nama'] ?? ''),
                                            'nim' => (string) ($member['nim'] ?? ''),
                                            'program_studi' => (string) ($member['program_studi'] ?? ''),
                                            'kelas' => (string) ($member['kelas'] ?? ''),
                                        ];
                                    }
                                    $applicationLabel = $studentName . ' (NIM: ' . $studentNim . ')';
                                    $participantJson = json_encode(
                                        $participants,
                                        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                                    );
                                    ?>
                                    <button type="button"
                                            class="list-group-item list-group-item-action text-start js-seminar-application-choice"
                                            role="option" aria-selected="false"
                                            data-application-id="<?= $applicationId ?>"
                                            data-label="<?= $escapeForm($applicationLabel) ?>"
                                            data-search="<?= $escapeForm($studentName . ' ' . $studentNim) ?>"
                                            data-advisor-id="<?= (int) ($application['pembimbing_id'] ?? 0) ?>"
                                            data-participants="<?= $escapeForm($participantJson) ?>">
                                        <span class="d-block fw-medium"><?= $escapeForm($studentName) ?></span>
                                        <small class="d-block text-secondary">NIM: <?= $escapeForm($studentNim) ?></small>
                                    </button>
                                <?php endforeach; ?>
                                <div class="list-group-item small text-secondary d-none js-seminar-application-empty">
                                    Tidak ada mahasiswa yang cocok.
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color:var(--primary);">Peserta Seminar</h6>
                        <div class="d-flex flex-column js-seminar-participants">
                            <div class="small text-secondary py-2 js-seminar-no-participants">
                                Pilih mahasiswa untuk melihat anggota kelompok.
                            </div>
                        </div>
                        <small class="form-text text-secondary mt-2">
                            Jadwal dibuat untuk mahasiswa yang dipilih, sesuai pendaftaran seminar per mahasiswa.
                        </small>
                    </section>

                    <section class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color:var(--primary);">
                            Informasi Pelaksanaan Seminar Proposal
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small" for="<?= $escapeForm($createModalId) ?>-lokasi">
                                    Tempat (Tautan Pertemuan) <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="<?= $escapeForm($createModalId) ?>-lokasi"
                                       name="lokasi" class="form-control" maxlength="150" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small" for="<?= $escapeForm($createModalId) ?>-tanggal">
                                    Tanggal &amp; Waktu Sidang <span class="text-danger">*</span>
                                </label>
                                <input type="date" id="<?= $escapeForm($createModalId) ?>-tanggal"
                                       name="tanggal" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small" for="<?= $escapeForm($createModalId) ?>-jam-mulai">
                                    Jam Mulai <span class="text-danger">*</span>
                                </label>
                                <input type="time" id="<?= $escapeForm($createModalId) ?>-jam-mulai"
                                       name="jam_mulai" class="form-control" required>
                            </div>
                            <div class="col-md-3 ms-md-auto">
                                <label class="form-label fw-semibold small" for="<?= $escapeForm($createModalId) ?>-jam-selesai">
                                    Jam Selesai <span class="text-danger">*</span>
                                </label>
                                <input type="time" id="<?= $escapeForm($createModalId) ?>-jam-selesai"
                                       name="jam_selesai" class="form-control" required>
                            </div>
                        </div>
                    </section>

                    <section class="card border bg-white shadow-sm rounded-3 p-4">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color:var(--primary);">Dewan Penguji</h6>
                        <div class="row g-3">
                            <?php
                            $examinerFields = [
                                1 => 'Dosen Penguji 1 (Ketua Penguji)',
                                2 => 'Dosen Penguji 2',
                                3 => 'Dosen Penguji 3',
                            ];
                            foreach ($examinerFields as $number => $examinerLabel):
                                $examinerSelectId = $createModalId . '-penguji-' . $number;
                                $examinerInputId = $createModalId . '-penguji-search-' . $number;
                            ?>
                                <div class="<?= $number === 1 ? 'col-12' : 'col-md-6' ?>">
                                    <label class="form-label fw-semibold small" for="<?= $escapeForm($examinerInputId) ?>">
                                        <?= $escapeForm($examinerLabel) ?> <span class="text-danger">*</span>
                                    </label>
                                    <div class="position-relative js-seminar-examiner-wrapper">
                                        <input type="text" id="<?= $escapeForm($examinerInputId) ?>"
                                               class="form-control pe-5 js-seminar-examiner-search"
                                               data-select-id="<?= $escapeForm($examinerSelectId) ?>"
                                               placeholder="Cari nama atau NIP dosen..."
                                               autocomplete="off" role="combobox" aria-expanded="false" required>
                                        <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                                            <i class="bi bi-chevron-down js-combobox-arrow"></i>
                                        </span>
                                        <div class="list-group position-absolute top-100 start-0 w-100 shadow-sm d-none js-seminar-examiner-options"
                                             role="listbox" style="z-index:1060;max-height:16rem;overflow-y:auto;">
                                            <?php foreach ($dosenList as $lecturer): ?>
                                                <?php
                                                $lecturerName = (string) ($lecturer['nama'] ?? '');
                                                $lecturerNip = (string) ($lecturer['nip'] ?? '');
                                                $lecturerLabel = $lecturerName . ($lecturerNip !== '' ? ' (NIP: ' . $lecturerNip . ')' : '');
                                                ?>
                                                <button type="button"
                                                        class="list-group-item list-group-item-action text-start js-seminar-examiner-choice"
                                                        role="option" aria-selected="false"
                                                        data-dosen-id="<?= (int) ($lecturer['id'] ?? 0) ?>"
                                                        data-label="<?= $escapeForm($lecturerLabel) ?>"
                                                        data-search="<?= $escapeForm($lecturerName . ' ' . $lecturerNip) ?>">
                                                    <span class="d-block fw-medium"><?= $escapeForm($lecturerName) ?></span>
                                                    <?php if ($lecturerNip !== ''): ?>
                                                        <small class="d-block text-secondary">NIP: <?= $escapeForm($lecturerNip) ?></small>
                                                    <?php endif; ?>
                                                </button>
                                            <?php endforeach; ?>
                                            <div class="list-group-item small text-secondary d-none js-seminar-examiner-empty">
                                                Tidak ada dosen yang cocok.
                                            </div>
                                        </div>
                                    </div>
                                    <select id="<?= $escapeForm($examinerSelectId) ?>" name="penguji<?= $number ?>"
                                            class="d-none js-seminar-examiner-select" tabindex="-1" aria-hidden="true">
                                        <option value="">Pilih dosen...</option>
                                        <?php foreach ($dosenList as $lecturer): ?>
                                            <?php
                                            $lecturerName = (string) ($lecturer['nama'] ?? '');
                                            $lecturerNip = (string) ($lecturer['nip'] ?? '');
                                            ?>
                                            <option value="<?= (int) ($lecturer['id'] ?? 0) ?>">
                                                <?= $escapeForm($lecturerName . ($lecturerNip !== '' ? ' (NIP: ' . $lecturerNip . ')' : '')) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if ($number === 1): ?>
                                        <small class="form-text text-secondary">Bertanggung jawab memimpin jalannya seminar.</small>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                </div>

                <div class="modal-footer px-4 py-3 bg-white border-top d-flex flex-column flex-sm-row
                            align-items-stretch align-items-sm-center justify-content-between gap-2">
                    <small class="text-secondary">
                        <i class="bi bi-info-circle me-1"></i>Bidang bertanda bintang wajib diisi lengkap.
                    </small>
                    <div class="d-flex flex-wrap justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-danger text-nowrap" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sidang text-nowrap">
                            <i class="bi bi-check-lg me-1"></i>Simpan Jadwal Sidang
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        var modal = document.getElementById('<?= $escapeForm($createModalId) ?>');
        if (!modal) return;

        var applicationInput = modal.querySelector('.js-seminar-application-search');
        var applicationValue = modal.querySelector('.js-seminar-application-value');
        var applicationOptions = modal.querySelector('.js-seminar-application-options');
        var applicationChoices = Array.prototype.slice.call(modal.querySelectorAll('.js-seminar-application-choice'));
        var participantList = modal.querySelector('.js-seminar-participants');
        var noParticipants = modal.querySelector('.js-seminar-no-participants');
        var examinerInputs = Array.prototype.slice.call(modal.querySelectorAll('.js-seminar-examiner-search'));
        var examinerSelects = Array.prototype.slice.call(modal.querySelectorAll('.js-seminar-examiner-select'));
        var combos = [];

        function toggle(wrapper, options, open) {
            options.classList.toggle('d-none', !open);
            var input = wrapper.querySelector('input[role="combobox"]');
            var arrow = wrapper.querySelector('.js-combobox-arrow');
            if (input) input.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (arrow) arrow.classList.toggle('is-open', open);
        }

        function filterOptions(input, options, choices, searchAttribute) {
            var query = input.value.trim().toLocaleLowerCase();
            var count = 0;
            choices.forEach(function (choice) {
                var enabled = choice.getAttribute('aria-disabled') !== 'true';
                var searchText = (choice.dataset[searchAttribute] || choice.textContent).toLocaleLowerCase();
                var visible = enabled && searchText.indexOf(query) !== -1;
                choice.classList.toggle('d-none', !visible);
                if (visible) count++;
            });
            var empty = options.querySelector('.js-seminar-application-empty, .js-seminar-examiner-empty');
            if (empty) empty.classList.toggle('d-none', count > 0);
        }

        applicationInput.addEventListener('click', function () {
            filterOptions(applicationInput, applicationOptions, applicationChoices, 'search');
            toggle(applicationOptions.parentElement, applicationOptions, applicationOptions.classList.contains('d-none'));
        });
        applicationInput.addEventListener('input', function () {
            applicationValue.value = '';
            applicationInput.setCustomValidity(applicationInput.value.trim()
                ? 'Pilih mahasiswa dari daftar yang tersedia.'
                : '');
            filterOptions(applicationInput, applicationOptions, applicationChoices, 'search');
            toggle(applicationOptions.parentElement, applicationOptions, true);
            renderParticipants(null);
            refreshExaminers();
        });
        applicationOptions.addEventListener('click', function (event) {
            var choice = event.target.closest('.js-seminar-application-choice');
            if (!choice) return;
            applicationValue.value = choice.dataset.applicationId;
            applicationInput.value = choice.dataset.label;
            applicationInput.setCustomValidity('');
            applicationChoices.forEach(function (item) {
                var selected = item === choice;
                item.classList.toggle('active', selected);
                item.setAttribute('aria-selected', selected ? 'true' : 'false');
            });
            renderParticipants(choice);
            toggle(applicationOptions.parentElement, applicationOptions, false);
            refreshExaminers();
        });

        function renderParticipants(choice) {
            participantList.querySelectorAll('.js-seminar-participant').forEach(function (item) {
                item.remove();
            });
            noParticipants.classList.remove('d-none');
            if (!choice) return;

            var participants = [];
            try {
                participants = JSON.parse(choice.dataset.participants || '[]');
            } catch (error) {
                noParticipants.textContent = 'Data peserta kelompok tidak dapat dibaca.';
                return;
            }
            noParticipants.classList.toggle('d-none', participants.length > 0);
            participants.forEach(function (person, index) {
                var row = document.createElement('div');
                row.className = 'd-flex align-items-center gap-3 border-bottom py-2 js-seminar-participant';
                var number = document.createElement('span');
                number.className = 'd-inline-flex align-items-center justify-content-center rounded-circle fw-bold small flex-shrink-0';
                number.style.cssText = 'width:28px;height:28px;background:var(--color-secondary);color:var(--primary);';
                number.textContent = String(index + 1);
                var name = document.createElement('span');
                name.className = 'flex-grow-1';
                name.textContent = person.nama || '-';
                var nim = document.createElement('small');
                nim.className = 'text-nowrap text-secondary';
                nim.textContent = ['NIM: ' + (person.nim || '-'), person.program_studi, person.kelas]
                    .filter(function (value) { return value; })
                    .join(' • ');
                row.appendChild(number);
                row.appendChild(name);
                row.appendChild(nim);
                participantList.appendChild(row);
            });
        }

        function refreshExaminers() {
            var selectedApplication = applicationChoices.filter(function (choice) {
                return choice.dataset.applicationId === applicationValue.value;
            })[0];
            var advisorId = selectedApplication ? selectedApplication.dataset.advisorId : '';
            examinerSelects.forEach(function (select) {
                Array.prototype.forEach.call(select.options, function (option) {
                    if (option.value === '') return;
                    option.disabled = option.value === advisorId || examinerSelects.some(function (other) {
                        return other !== select && other.value === option.value;
                    });
                });
                if (select.selectedOptions.length && select.selectedOptions[0].disabled) {
                    select.value = '';
                    var searchInput = modal.querySelector('[data-select-id="' + select.id + '"]');
                    if (searchInput) searchInput.value = '';
                }
            });
            examinerInputs.forEach(function (input) {
                var select = modal.querySelector('#' + input.dataset.selectId);
                var wrapper = input.closest('.js-seminar-examiner-wrapper');
                var choices = Array.prototype.slice.call(wrapper.querySelectorAll('.js-seminar-examiner-choice'));
                choices.forEach(function (choice) {
                    var option = Array.prototype.filter.call(select.options, function (item) {
                        return item.value === choice.dataset.dosenId;
                    })[0];
                    var unavailable = !option || option.disabled;
                    choice.setAttribute('aria-disabled', unavailable ? 'true' : 'false');
                    choice.classList.toggle('disabled', unavailable);
                    var selected = select.value === choice.dataset.dosenId;
                    choice.classList.toggle('active', selected);
                    choice.setAttribute('aria-selected', selected ? 'true' : 'false');
                });
                filterOptions(input, wrapper.querySelector('.js-seminar-examiner-options'), choices, 'search');
            });
        }

        examinerInputs.forEach(function (input) {
            var wrapper = input.closest('.js-seminar-examiner-wrapper');
            var options = wrapper.querySelector('.js-seminar-examiner-options');
            var choices = Array.prototype.slice.call(wrapper.querySelectorAll('.js-seminar-examiner-choice'));
            var select = modal.querySelector('#' + input.dataset.selectId);
            var combo = { input: input, wrapper: wrapper, options: options };
            combos.push(combo);

            input.addEventListener('click', function () {
                filterOptions(input, options, choices, 'search');
                toggle(wrapper, options, options.classList.contains('d-none'));
            });
            input.addEventListener('input', function () {
                select.value = '';
                input.setCustomValidity(input.value.trim() ? 'Pilih dosen dari daftar yang tersedia.' : '');
                filterOptions(input, options, choices, 'search');
                toggle(wrapper, options, true);
                refreshExaminers();
            });
            options.addEventListener('click', function (event) {
                var choice = event.target.closest('.js-seminar-examiner-choice');
                if (!choice || choice.getAttribute('aria-disabled') === 'true') return;
                select.value = choice.dataset.dosenId;
                input.value = choice.dataset.label;
                input.setCustomValidity('');
                toggle(wrapper, options, false);
                refreshExaminers();
            });
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    toggle(wrapper, options, false);
                } else if (event.key === 'Enter' && !options.classList.contains('d-none')) {
                    event.preventDefault();
                    var firstChoice = choices.filter(function (choice) {
                        return !choice.classList.contains('d-none');
                    })[0];
                    if (firstChoice && firstChoice.getAttribute('aria-disabled') !== 'true') {
                        firstChoice.click();
                    }
                }
            });
        });

        applicationInput.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                toggle(applicationOptions.parentElement, applicationOptions, false);
            } else if (event.key === 'Enter' && !applicationOptions.classList.contains('d-none')) {
                event.preventDefault();
                var firstChoice = applicationChoices.filter(function (choice) {
                    return !choice.classList.contains('d-none');
                })[0];
                if (firstChoice) firstChoice.click();
            }
        });

        document.addEventListener('click', function (event) {
            if (!modal.contains(event.target)) return;
            if (!applicationOptions.parentElement.contains(event.target)) {
                toggle(applicationOptions.parentElement, applicationOptions, false);
            }
            combos.forEach(function (combo) {
                if (!combo.wrapper.contains(event.target)) toggle(combo.wrapper, combo.options, false);
            });
        });

        modal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var applicationId = trigger ? String(trigger.dataset.applicationId || '') : '';
            var choice = applicationChoices.filter(function (item) {
                return item.dataset.applicationId === applicationId;
            })[0] || null;

            applicationValue.value = choice ? choice.dataset.applicationId : '';
            applicationInput.value = choice ? choice.dataset.label : '';
            applicationInput.setCustomValidity('');
            applicationChoices.forEach(function (item) {
                var selected = item === choice;
                item.classList.toggle('active', selected);
                item.setAttribute('aria-selected', selected ? 'true' : 'false');
            });
            renderParticipants(choice);

            modal.querySelectorAll('[name="lokasi"], [name="tanggal"], [name="jam_mulai"], [name="jam_selesai"]')
                .forEach(function (field) { field.value = ''; });
            examinerSelects.forEach(function (select) { select.value = ''; });
            examinerInputs.forEach(function (input) {
                input.value = '';
                input.setCustomValidity('');
            });
            refreshExaminers();
        });

        modal.querySelector('form').addEventListener('submit', function (event) {
            var selectedIds = examinerSelects.map(function (select) { return select.value; });
            if (!applicationValue.value || new Set(selectedIds).size !== 3 || selectedIds.indexOf('') !== -1) {
                event.preventDefault();
                if (!applicationValue.value) {
                    applicationInput.setCustomValidity('Pilih mahasiswa dari daftar yang tersedia.');
                    applicationInput.reportValidity();
                    return;
                }
                examinerInputs.forEach(function (input, index) {
                    if (!selectedIds[index]) {
                        input.setCustomValidity('Pilih dosen dari daftar yang tersedia.');
                    }
                });
                var invalidInput = examinerInputs.filter(function (input) {
                    return !input.value || input.validationMessage;
                })[0];
                if (invalidInput) invalidInput.reportValidity();
            }
        });

        refreshExaminers();
    })();
</script>

<?php foreach ($rows as $item): ?>
    <?php
    $modalId = $modalFormId . '-' . ($item['id'] ?? '');
    $dosen = $item['dosen'] ?? [];
    if (!is_array($dosen)) {
        $dosen = [['nama' => $dosen, 'nip' => $item['nip'] ?? '']];
    } elseif (isset($dosen['nama'])) {
        $dosen = [$dosen];
    }

    $namaMahasiswa = $item['mahasiswa'] ?? $item['nama'] ?? '';
    $judul = $item['judul'] ?? $item['judul_skripsi'] ?? '';
    $topikDosen = $item['topik_dosen'] ?? $item['bidang'] ?? '';
    $anggota = $item['anggota'] ?? [];
    ?>

    <div class="modal fade" id="<?= htmlspecialchars($modalId) ?>" tabindex="-1"
         aria-labelledby="<?= htmlspecialchars($modalId) ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-scroll-body">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header px-4 py-3 border-bottom align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width: 4px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                        <div>
                            <h5 class="fw-bold mb-0" id="<?= htmlspecialchars($modalId) ?>Label" style="color: var(--primary);">
                                Detail Pengajuan Seminar Proposal
                            </h5>
                            <small style="font-size: .7rem; color: var(--color-text-desc);">
                                Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Penjadwalan Sidang Tugas Akhir
                            </small>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body bg-light scroll-thin">
                    <div class="card border bg-white shadow-sm rounded-3 p-3 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Informasi Mahasiswa</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Nama Mahasiswa &amp; NIM</div>
                                <div class="rounded-2 border bg-light px-3 py-2">
                                    <?= $show($namaMahasiswa) ?> (<?= $show($item['nim'] ?? '') ?>)
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Tanggal Pengajuan</div>
                                <div class="d-flex justify-content-between align-items-center rounded-2 border bg-light px-3 py-2">
                                    <span><?= htmlspecialchars($formatTanggal($item['tanggal_pengajuan'] ?? $item['tanggal'] ?? null)) ?></span>
                                    <i class="bi bi-calendar3 text-muted"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($anggota)): ?>
                        <div class="card border bg-white shadow-sm rounded-3 p-3 mb-3">
                            <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Anggota Kelompok</h6>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($anggota as $index => $member): ?>
                                    <div class="d-flex align-items-center gap-3 rounded-2 border bg-light px-3 py-2">
                                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold small flex-shrink-0"
                                              style="width: 28px; height: 28px; background: var(--color-secondary); color: var(--primary);">
                                            <?= (int) $index + 1 ?>
                                        </span>
                                        <span class="flex-grow-1"><?= $show($member['nama'] ?? '') ?></span>
                                        <small class="text-nowrap">NIM: <?= $show($member['nim'] ?? '') ?></small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="card border bg-white shadow-sm rounded-3 p-3 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Dosen Pembimbing</h6>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($dosen as $lecturer): ?>
                                <div class="d-flex align-items-center gap-3 rounded-2 border bg-light px-3 py-2">
                                    <span class="flex-grow-1"><?= $show($lecturer['nama'] ?? '') ?></span>
                                    <small class="text-nowrap">NIP: <?= $show($lecturer['nip'] ?? '') ?></small>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($dosen)): ?>
                                <div class="rounded-2 border bg-light px-3 py-2 text-muted">-</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card border bg-white shadow-sm rounded-3 p-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Rincian Topik &amp; Judul Penelitian</h6>
                        <div class="d-flex flex-column gap-3">
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Topik dari Dosen</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($topikDosen) ?></div>
                            </div>
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Topik / Judul Usulan</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($judul) ?></div>
                            </div>
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Sub Judul</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['sub_judul'] ?? '') ?></div>
                            </div>
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Abstrak Ringkas</div>
                                <div class="rounded-2 border bg-light px-3 py-2 small" style="line-height: 1.7;">
                                    <?= $show($item['abstrak'] ?? '') ?>
                                </div>
                            </div>
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Studi Kasus</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['studi_kasus'] ?? '') ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>
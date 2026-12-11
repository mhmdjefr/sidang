<?php

$label = 'Jadwal Seminar Proposal';

$modalId = $modalFormId ?? ($modalId ?? 'modalForm');
$slug    = $slug ?? '';

// Data sumber jadwal mengikuti peserta yang dipilih.
$dosenList     = $dosenList ?? [];
$mahasiswaList = $mahasiswaList ?? [];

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

$studentChoices = function () use ($mahasiswaList, $escape) {
    $html = '';
    foreach ($mahasiswaList as $mhs) {
        $mhsId = (int) ($mhs['mahasiswa_id'] ?? 0);
        $nama  = (string) ($mhs['nama'] ?? '');
        $nim   = (string) ($mhs['nim'] ?? '');
        $prodi = (string) ($mhs['program_studi'] ?? '');
        $kelas = (string) ($mhs['kelas'] ?? '');
        $label = $nama . ' (NIM: ' . $nim . ')';
        $search = $label . ' ' . $prodi . ' ' . $kelas;
        $studentJson = json_encode([
            'mahasiswa_id'  => $mhsId,
            'nama'          => $nama,
            'nim'           => $nim,
            'program_studi' => $prodi,
            'kelas'         => $kelas,
            'pembimbing_id' => (int) ($mhs['pembimbing_id'] ?? 0),
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        $meta = trim($prodi . ($prodi !== '' && $kelas !== '' ? ' • ' : '') . $kelas);
        $html .= '<button type="button" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-2 text-start js-student-choice"'
            . ' role="option" aria-selected="false"'
            . ' data-student-id="' . $mhsId . '"'
            . ' data-label="' . $escape($label) . '"'
            . ' data-search="' . $escape($search) . '"'
            . ' data-student="' . $escape($studentJson ?: '{}') . '">'
            . '<span class="min-w-0">'
            . '<span class="d-block fw-semibold">' . $escape($label) . '</span>'
            . ($meta !== '' ? '<small class="d-block text-secondary">' . $escape($meta) . '</small>' : '')
            . '</span>'
            . '<i class="bi bi-plus-lg text-primary flex-shrink-0" aria-hidden="true"></i>'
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
        $nama  = (string) $lecturer['nama'];
        $nip   = (string) ($lecturer['nip'] ?? '');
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

                        <!-- ---------- Kartu 1: Mahasiswa (Tambah Peserta Individu) ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3 js-edit-only">
                            <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Mahasiswa</h6>

                            <div>
                                <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-seminar-student-search">
                                    Tambah Peserta (Individu) <span class="text-danger">*</span>
                                </label>
                                <div class="position-relative js-student-wrapper">
                                    <input type="text" id="field-seminar-student-search"
                                           class="form-control form-control-custom bg-detail js-student-search pe-5"
                                           placeholder="Cari nama mahasiswa atau NIM untuk ditambahkan..."
                                           autocomplete="off" role="combobox" aria-expanded="false">
                                    <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                                        <i class="bi bi-chevron-down js-combobox-arrow"></i>
                                    </span>
                                    <div class="list-group position-absolute top-100 start-0 w-100 shadow-sm d-none js-student-options"
                                         role="listbox" style="z-index: 1060; max-height: 16rem; overflow-y: auto;">
                                        <?= $studentChoices() ?>
                                        <div class="list-group-item small text-secondary d-none js-student-empty">Tidak ada mahasiswa yang cocok.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ---------- Kartu 2: Peserta Seminar ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                            <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Peserta Seminar</h6>

                            <div class="js-selected-students">
                                <div class="small text-secondary py-1 js-no-students">Belum ada peserta seminar.</div>
                            </div>
                        </div>

                        <!-- ---------- Kartu 3: Informasi Pelaksanaan Seminar Proposal ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                            <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Informasi Pelaksanaan Seminar Proposal</h6>

                            <!-- Mode Tambah & Edit -->
                            <div class="row g-3 js-edit-only">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-lokasi">
                                        Tempat (Tautan Pertemuan) <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" id="field-lokasi" name="lokasi"
                                           class="form-control bg-detail form-control-custom"
                                           placeholder="https://meet.google.com/..." maxlength="150" required>
                                    <div class="form-text" style="font-size: .72rem;">Masukkan tautan pertemuan seminar online.</div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-tanggal">
                                        Tanggal Seminar <span class="text-danger">*</span>
                                    </label>
                                    <input type="date" id="field-tanggal" name="tanggal" class="form-control bg-detail form-control-custom" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-jam-mulai">
                                        Jam Mulai <span class="text-danger">*</span>
                                    </label>
                                    <input type="time" id="field-jam-mulai" name="jam_mulai" class="form-control bg-detail form-control-custom" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-jam-selesai">
                                        Jam Selesai <span class="text-danger">*</span>
                                    </label>
                                    <input type="time" id="field-jam-selesai" name="jam_selesai" class="form-control bg-detail form-control-custom" required>
                                </div>
                            </div>

                            <!-- Mode Detail -->
                            <div class="row g-3 js-detail-only d-none">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Tempat (Tautan Pertemuan)</label>
                                    <input type="text" id="detail-lokasi" class="form-control bg-detail form-control-custom" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Tanggal Seminar</label>
                                    <input type="text" id="detail-tanggal" class="form-control bg-detail form-control-custom" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Jam Mulai</label>
                                    <input type="text" id="detail-waktu" class="form-control bg-detail form-control-custom" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Jam Selesai</label>
                                    <input type="text" id="detail-jam-selesai" class="form-control bg-detail form-control-custom" readonly>
                                </div>
                            </div>
                        </div>

                        <!-- ---------- Kartu 4: Dewan Penguji ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4">
                            <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Dewan Penguji</h6>

                            <div class="mb-3 js-edit-only">
                                <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-penguji1-search">
                                    Dosen Penguji 1 (Ketua Penguji) <span class="text-danger">*</span>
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
                                <div class="form-text" style="font-size: .72rem;">Bertanggung jawab memimpin jalannya sesi seminar.</div>
                            </div>

                            <div class="row g-3 js-edit-only">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-penguji2-search">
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
                                    <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-penguji3-search">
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
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small" style="color: var(--primary);">Dosen Penguji 2</label>
                                        <input type="text" id="detail-penguji2" class="form-control bg-detail form-control-custom" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small" style="color: var(--primary);">Dosen Penguji 3</label>
                                        <input type="text" id="detail-penguji3" class="form-control bg-detail form-control-custom" readonly>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </fieldset>
                </div>

                <!-- FOOTER MODAL (tetap seperti adanya) -->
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

<!-- Combobox pengajuan, peserta individu, dan dosen untuk penjadwalan seminar. -->
<script>
    (function () {
        var modalEl = document.getElementById('<?= $modalId ?>');
        if (!modalEl) return;

        var form              = modalEl.querySelector('.js-form');
        var studentWrap       = modalEl.querySelector('.js-student-wrapper');
        var studentSearch     = modalEl.querySelector('.js-student-search');
        var studentList       = modalEl.querySelector('.js-student-options');
        var studentEmpty      = modalEl.querySelector('.js-student-empty');
        var studentItems      = Array.prototype.slice.call(modalEl.querySelectorAll('.js-student-choice'));
        var selectedBox       = modalEl.querySelector('.js-selected-students');
        var emptyStudentsMsg  = modalEl.querySelector('.js-no-students');

        var selects           = Array.prototype.slice.call(modalEl.querySelectorAll('.js-penguji'));
        var currentMode       = 'add';
        var initialParticipants = <?= json_encode(
            array_values($selectedParticipants ?? []),
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ) ?>;
        var useInitialParticipants = initialParticipants.length > 0;

        function escapeHtml(text) {
            return String(text || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function setArrow(wrapper, open) {
            var arrow = wrapper ? wrapper.querySelector('.js-combobox-arrow') : null;
            if (!arrow) return;
            arrow.classList.toggle('bi-chevron-down', !open);
            arrow.classList.toggle('bi-chevron-up', open);
        }

        function syncSelectedStudentChoices() {
            var activeIds = {};
            selectedBox.querySelectorAll('.js-selected-student').forEach(function (item) {
                activeIds[String(item.dataset.selectedStudentId)] = true;
            });

            studentItems.forEach(function (choice) {
                var id = String(choice.dataset.studentId || '');
                var already = !!activeIds[id];
                choice.disabled = already;
                choice.classList.toggle('disabled', already);
            });

            var rows = selectedBox.querySelectorAll('.js-selected-student');
            if (emptyStudentsMsg) {
                emptyStudentsMsg.classList.toggle('d-none', rows.length > 0);
            }
            rows.forEach(function (rowEl) {
                var removeBtn = rowEl.querySelector('.js-remove-student');
                if (removeBtn) {
                    removeBtn.classList.toggle('d-none', currentMode === 'detail');
                }
            });
            syncExaminers();
        }

        function clearSelectedStudents() {
            selectedBox.querySelectorAll('.js-selected-student').forEach(function (el) {
                el.remove();
            });
            syncSelectedStudentChoices();
        }

        function addSelectedStudent(student) {
            if (!student) return;
            var id = parseInt(student.mahasiswa_id || student.id || 0, 10);
            if (!id) return;
            if (selectedBox.querySelector('.js-selected-student[data-selected-student-id="' + id + '"]')) {
                return;
            }

            var metaParts = ['NIM ' + (student.nim || '-')];
            if (student.program_studi) metaParts.push(student.program_studi);
            if (student.kelas) metaParts.push(student.kelas);

            var rowEl = document.createElement('div');
            rowEl.className = 'd-flex align-items-center gap-3 border-bottom py-2 js-selected-student';
            rowEl.dataset.selectedStudentId = String(id);
            rowEl.dataset.pembimbingId = String(student.pembimbing_id || 0);
            rowEl.innerHTML =
                '<input type="hidden" name="mahasiswa_ids[]" value="' + id + '">' +
                '<div class="flex-grow-1 min-w-0">' +
                    '<div class="fw-semibold">' + escapeHtml(student.nama || '-') + '</div>' +
                    '<div class="small text-secondary">' + escapeHtml(metaParts.join(' • ')) + '</div>' +
                '</div>' +
                '<button type="button" class="btn btn-link text-danger p-1 js-remove-student flex-shrink-0" title="Hapus peserta" aria-label="Hapus peserta">' +
                    '<i class="bi bi-x-lg"></i>' +
                '</button>';

            rowEl.querySelector('.js-remove-student').addEventListener('click', function () {
                rowEl.remove();
                syncSelectedStudentChoices();
            });

            selectedBox.appendChild(rowEl);
            syncSelectedStudentChoices();
        }

        function setParticipants(list) {
            clearSelectedStudents();
            (list || []).forEach(function (student) {
                addSelectedStudent(student);
            });
        }

        function openStudents(open) {
            if (!studentList || !studentSearch) return;
            studentList.classList.toggle('d-none', !open);
            studentSearch.setAttribute('aria-expanded', open ? 'true' : 'false');
            setArrow(studentWrap, open);
        }

        function filterStudents(showAll) {
            if (!studentSearch || !studentEmpty) return;
            var query = showAll ? '' : studentSearch.value.trim().toLowerCase();
            var matches = 0;
            studentItems.forEach(function (item) {
                var text = (item.dataset.search || '').toLowerCase();
                var matched = query === '' || text.indexOf(query) !== -1;
                item.classList.toggle('d-none', !matched);
                if (matched) matches++;
            });
            studentEmpty.classList.toggle('d-none', matches > 0);
        }

        function syncExaminers() {
            var pembimbingIds = Array.prototype.map.call(
                selectedBox.querySelectorAll('.js-selected-student'),
                function (row) { return String(row.dataset.pembimbingId || ''); }
            ).filter(Boolean);
            selects.forEach(function (select) {
                if (pembimbingIds.indexOf(select.value) !== -1) select.value = '';
            });

            var chosen = selects.map(function (s) { return s.value; }).filter(Boolean);
            selects.forEach(function (select) {
                Array.prototype.forEach.call(select.options, function (option) {
                    if (!option.value) return;
                    var usedElsewhere = option.value !== select.value && chosen.indexOf(option.value) !== -1;
                    option.disabled = usedElsewhere || pembimbingIds.indexOf(option.value) !== -1;
                });
                syncExaminerSearch(select);
            });
        }

        function syncExaminerSearch(select) {
            var searchInput = modalEl.querySelector('.js-penguji-search[data-select-id="' + select.id + '"]');
            if (!searchInput) return;
            var opt = select.options[select.selectedIndex];
            searchInput.value = (opt && opt.value) ? opt.text : '';
            searchInput.setCustomValidity('');
        }

        if (studentSearch) {
            studentSearch.addEventListener('focus', function () {
                filterStudents(true);
                openStudents(true);
            });
            studentSearch.addEventListener('input', function () {
                filterStudents(false);
                openStudents(true);
            });
            studentItems.forEach(function (item) {
                item.addEventListener('click', function () {
                    if (item.disabled) return;
                    try {
                        addSelectedStudent(JSON.parse(item.dataset.student || '{}'));
                    } catch (e) {}
                    studentSearch.value = '';
                    openStudents(false);
                });
            });
        }

        modalEl.querySelectorAll('.js-examiner-wrapper').forEach(function (wrapper) {
            var searchInput = wrapper.querySelector('.js-penguji-search');
            var optionsBox  = wrapper.querySelector('.js-examiner-options');
            var emptyItem   = wrapper.querySelector('.js-examiner-empty');
            var optionBtns  = Array.prototype.slice.call(wrapper.querySelectorAll('.js-dosen-option'));
            var select      = document.getElementById(searchInput.dataset.selectId);

            function openList(open) {
                optionsBox.classList.toggle('d-none', !open);
                searchInput.setAttribute('aria-expanded', open ? 'true' : 'false');
                setArrow(wrapper, open);
            }

            function filterList(showAll) {
                var query = showAll ? '' : searchInput.value.trim().toLowerCase();
                var matches = 0;
                optionBtns.forEach(function (btn) {
                    var id = btn.dataset.dosenId;
                    var selOpt = Array.prototype.find.call(select.options, function (o) { return o.value === id; });
                    var disabled = !selOpt || selOpt.disabled;
                    btn.disabled = disabled;
                    btn.classList.toggle('disabled', disabled);
                    var matched = query === '' || (btn.dataset.search || '').toLowerCase().indexOf(query) !== -1;
                    btn.classList.toggle('d-none', !matched);
                    if (matched) matches++;
                });
                emptyItem.classList.toggle('d-none', matches > 0);
            }

            searchInput.addEventListener('focus', function () {
                filterList(true);
                openList(true);
            });
            searchInput.addEventListener('input', function () {
                select.value = '';
                filterList(false);
                openList(true);
                syncExaminers();
            });
            optionBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (btn.disabled) return;
                    select.value = btn.dataset.dosenId;
                    openList(false);
                    syncExaminers();
                });
            });
            document.addEventListener('click', function (e) {
                if (!wrapper.contains(e.target)) openList(false);
            });
        });

        document.addEventListener('click', function (e) {
            if (studentWrap && !studentWrap.contains(e.target)) openStudents(false);
        });

        if (form) {
            form.addEventListener('submit', function (e) {
                var count = selectedBox.querySelectorAll('.js-selected-student').length;
                if (count === 0) {
                    if (currentMode === 'edit') {
                        if (!confirm('Semua peserta telah dihapus. Menyimpan perubahan ini akan menghapus jadwal seminar ini. Lanjutkan?')) {
                            e.preventDefault();
                        }
                        return;
                    }
                    e.preventDefault();
                    if (studentSearch) {
                        studentSearch.setCustomValidity('Minimal 1 peserta seminar harus dipilih.');
                        studentSearch.reportValidity();
                    }
                    return;
                }
                for (var i = 0; i < selects.length; i++) {
                    if (!selects[i].value) {
                        e.preventDefault();
                        var si = modalEl.querySelector('.js-penguji-search[data-select-id="' + selects[i].id + '"]');
                        if (si) {
                            si.setCustomValidity('Pilih dosen penguji dari daftar.');
                            si.reportValidity();
                        }
                        return;
                    }
                }
            });
        }

        modalEl.addEventListener('form:filled', function (event) {
            var detail = event.detail || {};
            currentMode = detail.mode || 'add';
            var row = detail.row || null;

            if (currentMode === 'add') {
                if (studentSearch) studentSearch.value = '';
                clearSelectedStudents();
                if (useInitialParticipants) {
                    setParticipants(initialParticipants);
                    useInitialParticipants = false;
                }
                syncExaminers();
            } else if (row) {
                setParticipants(row.peserta || []);
                syncExaminers();

                if (currentMode === 'detail') {
                    var setVal = function (sel, val) {
                        var el = modalEl.querySelector(sel);
                        if (el) el.value = val;
                    };
                    setVal('#detail-jam-selesai', row.jam_selesai ? row.jam_selesai + ' WIB' : '-');
                }
            }
        });
    })();
</script>

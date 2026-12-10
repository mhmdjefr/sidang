<?php

$label = 'Jadwal Sidang';

$modalId = $modalFormId ?? ($modalId ?? 'modalForm');
$slug    = $slug ?? '';

// Data sumber jadwal mengikuti peserta yang dipilih.
$dosenList     = $dosenList ?? [];
$ruanganList   = $ruanganList ?? [];
$mahasiswaList = $mahasiswaList ?? [];

$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$ruanganById = [];
foreach ($ruanganList as $r) {
    $ruanganById[(string) $r['id']] = $r['nama'] . ' (Gd. ' . $r['gedung_kode'] . ')';
}

$dosenById = [];
foreach ($dosenList as $d) {
    $dosenLabel = (string) ($d['nama'] ?? '');
    if (!empty($d['nip'])) {
        $dosenLabel .= ' (NIP: ' . $d['nip'] . ')';
    }
    $dosenById[(string) $d['id']] = $dosenLabel;
}

$renderStudentChoices = function () use ($mahasiswaList, $escape) {
    foreach ($mahasiswaList as $mhs) {
        $mhsId = (int) ($mhs['mahasiswa_id'] ?? 0);
        $nama  = (string) ($mhs['nama'] ?? '');
        $nim   = (string) ($mhs['nim'] ?? '');
        $prodi = (string) ($mhs['program_studi'] ?? '');
        $kelas = (string) ($mhs['kelas'] ?? '');
        $sLabel = $nama . ' (NIM: ' . $nim . ')';
        $search = $sLabel . ' ' . $prodi . ' ' . $kelas;
        $studentJson = json_encode([
            'mahasiswa_id'  => $mhsId,
            'nama'          => $nama,
            'nim'           => $nim,
            'program_studi' => $prodi,
            'kelas'         => $kelas,
            'pembimbing_id' => (int) ($mhs['pembimbing_id'] ?? 0),
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        $meta = trim($prodi . ($prodi !== '' && $kelas !== '' ? ' • ' : '') . $kelas);
        ?>
        <button type="button"
                class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-2 text-start js-student-choice"
                role="option" aria-selected="false"
                data-student-id="<?= $mhsId ?>"
                data-label="<?= $escape($sLabel) ?>"
                data-search="<?= $escape($search) ?>"
                data-student="<?= $escape($studentJson ?: '{}') ?>">
            <span class="min-w-0">
                <span class="d-block fw-semibold"><?= $escape($sLabel) ?></span>
                <?php if ($meta !== ''): ?>
                    <small class="d-block text-secondary"><?= $escape($meta) ?></small>
                <?php endif; ?>
            </span>
            <i class="bi bi-plus-lg text-primary flex-shrink-0" aria-hidden="true"></i>
        </button>
        <?php
    }
};

$renderRuanganChoices = function () use ($ruanganList, $escape) {
    foreach ($ruanganList as $r) {
        $rId    = (int) $r['id'];
        $rLabel = $r['nama'] . ' (Gd. ' . $r['gedung_kode'] . ')';
        $kap    = !empty($r['kapasitas']) ? 'Kapasitas ' . (int) $r['kapasitas'] . ' orang' : '';
        $search = $r['nama'] . ' ' . $r['gedung_kode'] . ' ' . $r['gedung_nama'];
        ?>
        <button type="button"
                class="list-group-item list-group-item-action text-start js-ruangan-choice"
                role="option" aria-selected="false"
                data-ruangan-id="<?= $rId ?>"
                data-label="<?= $escape($rLabel) ?>"
                data-search="<?= $escape($search) ?>">
            <span class="d-block fw-medium"><?= $escape($rLabel) ?></span>
            <?php if ($kap !== ''): ?>
                <small class="d-block text-secondary"><?= $escape($r['gedung_nama'] . ' • ' . $kap) ?></small>
            <?php else: ?>
                <small class="d-block text-secondary"><?= $escape($r['gedung_nama']) ?></small>
            <?php endif; ?>
        </button>
        <?php
    }
};

$renderPilihanDosen = function ($dosen) use ($escape) {
    $nama   = (string) ($dosen['nama'] ?? '');
    $nip    = (string) ($dosen['nip'] ?? '');
    $dLabel = $nama . ($nip !== '' ? ' (NIP: ' . $nip . ')' : '');
    ?>
    <button type="button"
            class="list-group-item list-group-item-action text-start js-penguji-choice"
            role="option" aria-selected="false"
            data-dosen-id="<?= (int) ($dosen['id'] ?? 0) ?>"
            data-label="<?= $escape($dLabel) ?>"
            data-search="<?= $escape($nama . ' ' . $nip) ?>">
        <span class="d-block fw-medium"><?= $escape($nama) ?></span>
        <?php if ($nip !== ''): ?>
            <small class="d-block text-secondary">NIP: <?= $escape($nip) ?></small>
        <?php endif; ?>
    </button>
    <?php
};
?>

<!-- Modal Bootstrap: satu modal untuk Tambah, Edit, dan Detail -->
<div class="modal fade" id="<?= $modalId ?>" tabindex="-1" aria-labelledby="<?= $modalId ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-scroll-body">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            <!-- HEADER MODAL (tetap seperti adanya) -->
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

                        <!-- ---------- Kartu 1: Mahasiswa (Tambah Peserta Individu) ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3 js-edit-only">
                            <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Mahasiswa</h6>

                            <div>
                                <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-sidang-student-search">
                                    Tambah Peserta (Individu) <span class="text-danger">*</span>
                                </label>
                                <div class="position-relative js-student-wrapper">
                                    <input type="text" id="field-sidang-student-search"
                                           class="form-control form-control-custom bg-detail js-student-search pe-5"
                                           placeholder="Cari nama mahasiswa atau NIM untuk ditambahkan..."
                                           autocomplete="off" role="combobox" aria-expanded="false">
                                    <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                                        <i class="bi bi-chevron-down js-combobox-arrow"></i>
                                    </span>
                                    <div class="list-group position-absolute top-100 start-0 w-100 shadow-sm d-none js-student-options"
                                         role="listbox" style="z-index: 1060; max-height: 16rem; overflow-y: auto;">
                                        <?php $renderStudentChoices(); ?>
                                        <div class="list-group-item small text-secondary d-none js-student-empty">Tidak ada mahasiswa yang cocok.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ---------- Kartu 2: Peserta Sidang ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                            <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Peserta Sidang</h6>

                            <div class="js-selected-students">
                                <div class="small text-secondary py-1 js-no-students">Belum ada peserta sidang.</div>
                            </div>
                        </div>

                        <!-- ---------- Kartu 3: Informasi Pelaksanaan Sidang ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                            <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Informasi Pelaksanaan Sidang</h6>

                            <!-- Mode Tambah & Edit -->
                            <div class="row g-3 js-edit-only">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-lokasi-search">
                                        Tempat (Lokasi Ruangan) <span class="text-danger">*</span>
                                    </label>
                                    <div class="position-relative js-ruangan-wrapper">
                                        <input type="hidden" id="field-lokasi" name="lokasi" class="js-ruangan-id">
                                        <input type="text" id="field-lokasi-search"
                                               class="form-control form-control-custom bg-detail js-ruangan-search pe-5"
                                               placeholder="Pilih ruangan sidang..."
                                               autocomplete="off" role="combobox" aria-expanded="false" required>
                                        <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                                            <i class="bi bi-chevron-down js-combobox-arrow"></i>
                                        </span>
                                        <div class="list-group position-absolute top-100 start-0 w-100 shadow-sm d-none js-ruangan-options"
                                             role="listbox" style="z-index: 1060; max-height: 16rem; overflow-y: auto;">
                                            <?php $renderRuanganChoices(); ?>
                                            <div class="list-group-item small text-secondary d-none js-ruangan-empty">Tidak ada ruangan yang cocok.</div>
                                        </div>
                                    </div>
                                    <div class="form-text" style="font-size: .72rem;">Pastikan ruangan tidak berbenturan jadwal lain.</div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);" for="field-tanggal">
                                        Tanggal Sidang <span class="text-danger">*</span>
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
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Tempat (Lokasi Ruangan)</label>
                                    <input type="text" id="detail-lokasi" class="form-control bg-detail form-control-custom" readonly>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" style="color: var(--primary);">Tanggal Sidang</label>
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
                                data-text-add="Simpan Jadwal Sidang" data-text-edit="Simpan Jadwal Sidang">
                            <i class="bi bi-check-lg me-1"></i> <span class="js-submit-text">Simpan Jadwal Sidang</span>
                        </button>
                    </div>
                </div>
            </form>

        </div>
    </div>
</div>

<!-- Combobox pengajuan, peserta individu, ruangan, dan dosen penguji untuk penjadwalan sidang. -->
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

        var ruanganWrap       = modalEl.querySelector('.js-ruangan-wrapper');
        var ruanganValue      = modalEl.querySelector('.js-ruangan-id');
        var ruanganSearch     = modalEl.querySelector('.js-ruangan-search');
        var ruanganList       = modalEl.querySelector('.js-ruangan-options');
        var ruanganEmpty      = modalEl.querySelector('.js-ruangan-empty');
        var ruanganItems      = Array.prototype.slice.call(modalEl.querySelectorAll('.js-ruangan-choice'));

        var wrappers          = Array.prototype.slice.call(modalEl.querySelectorAll('.js-penguji-wrapper'));
        var ruanganLabels     = <?= json_encode($ruanganById, JSON_UNESCAPED_UNICODE) ?>;
        var dosenLabels       = <?= json_encode($dosenById, JSON_UNESCAPED_UNICODE) ?>;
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
            refreshPenguji();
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

        function openRuangan(open) {
            if (!ruanganList || !ruanganSearch) return;
            ruanganList.classList.toggle('d-none', !open);
            ruanganSearch.setAttribute('aria-expanded', open ? 'true' : 'false');
            setArrow(ruanganWrap, open);
        }

        function filterRuangan(showAll) {
            if (!ruanganSearch || !ruanganEmpty) return;
            var query = showAll ? '' : ruanganSearch.value.trim().toLowerCase();
            var matches = 0;
            ruanganItems.forEach(function (item) {
                var text = (item.dataset.search || '').toLowerCase();
                var matched = query === '' || text.indexOf(query) !== -1;
                item.classList.toggle('d-none', !matched);
                if (matched) matches++;
            });
            ruanganEmpty.classList.toggle('d-none', matches > 0);
        }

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
            setArrow(wrapper, open);
        }

        function isUsedElsewhere(wrapper, dosenId) {
            return wrappers.some(function (other) {
                return other !== wrapper && getHidden(other).value === dosenId;
            });
        }

        function isPembimbingPeserta(dosenId) {
            return Array.prototype.some.call(
                selectedBox.querySelectorAll('.js-selected-student'),
                function (row) { return String(row.dataset.pembimbingId || '') === String(dosenId); }
            );
        }

        function refreshPenguji() {
            wrappers.forEach(function (wrapper) {
                var hidden = getHidden(wrapper);
                var search = getSearch(wrapper);
                if (hidden.value && (isUsedElsewhere(wrapper, hidden.value) || isPembimbingPeserta(hidden.value))) {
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
                    var disabled = isUsedElsewhere(wrapper, dosenId) || isPembimbingPeserta(dosenId);
                    choice.disabled = disabled;
                    choice.classList.toggle('disabled', disabled);
                    choice.setAttribute('aria-disabled', disabled ? 'true' : 'false');
                });

                var hasMatches = false;
                var query = search.dataset.filterAll === 'true' ? '' : search.value.trim().toLowerCase();
                choices.forEach(function (choice) {
                    var matches = !query || choice.dataset.search.toLowerCase().indexOf(query) !== -1;
                    choice.classList.toggle('d-none', !matches);
                    hasMatches = hasMatches || matches;
                });
                options.querySelector('.js-penguji-empty').classList.toggle('d-none', hasMatches);
                search.setCustomValidity(search.value.trim() && !hidden.value ? 'Pilih dosen dari daftar.' : '');
            });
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

        if (ruanganSearch) {
            ruanganSearch.addEventListener('focus', function () {
                filterRuangan(true);
                openRuangan(true);
            });
            ruanganSearch.addEventListener('input', function () {
                ruanganValue.value = '';
                filterRuangan(false);
                openRuangan(true);
            });
            ruanganItems.forEach(function (item) {
                item.addEventListener('click', function () {
                    ruanganValue.value = item.dataset.ruanganId || '';
                    ruanganSearch.value = item.dataset.label || '';
                    ruanganSearch.setCustomValidity('');
                    openRuangan(false);
                });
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
            choices.forEach(function (choice) {
                choice.addEventListener('click', function () {
                    if (choice.disabled) return;
                    hidden.value = choice.dataset.dosenId;
                    search.value = choice.dataset.label;
                    search.dataset.filterAll = 'false';
                    setDropdown(wrapper, false);
                    refreshPenguji();
                });
            });
        });

        document.addEventListener('click', function (e) {
            if (studentWrap && !studentWrap.contains(e.target)) openStudents(false);
            if (ruanganWrap && !ruanganWrap.contains(e.target)) openRuangan(false);
            wrappers.forEach(function (wrapper) {
                if (!wrapper.contains(e.target)) setDropdown(wrapper, false);
            });
        });

        if (form) {
            form.addEventListener('submit', function (e) {
                var count = selectedBox.querySelectorAll('.js-selected-student').length;
                if (count === 0) {
                    if (currentMode === 'edit') {
                        if (!confirm('Semua peserta telah dihapus. Menyimpan perubahan ini akan menghapus jadwal sidang ini. Lanjutkan?')) {
                            e.preventDefault();
                        }
                        return;
                    }
                    e.preventDefault();
                    if (studentSearch) {
                        studentSearch.setCustomValidity('Minimal 1 peserta sidang harus dipilih.');
                        studentSearch.reportValidity();
                    }
                    return;
                }
                if (!ruanganValue.value) {
                    e.preventDefault();
                    ruanganSearch.setCustomValidity('Pilih ruangan sidang dari daftar.');
                    ruanganSearch.reportValidity();
                    return;
                }
                for (var i = 0; i < wrappers.length; i++) {
                    var h = getHidden(wrappers[i]);
                    var s = getSearch(wrappers[i]);
                    if (!h.value) {
                        e.preventDefault();
                        s.setCustomValidity('Pilih dosen dari daftar.');
                        s.reportValidity();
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
                if (ruanganValue) ruanganValue.value = '';
                if (ruanganSearch) ruanganSearch.value = '';
                if (studentSearch) studentSearch.value = '';
                clearSelectedStudents();
                if (useInitialParticipants) {
                    setParticipants(initialParticipants);
                    useInitialParticipants = false;
                }
                wrappers.forEach(function (wrapper) {
                    getHidden(wrapper).value = '';
                    getSearch(wrapper).value = '';
                });
                refreshPenguji();
            } else if (row) {
                setParticipants(row.peserta || []);

                var rId = String(row.ruangan_id || '');
                if (ruanganValue) ruanganValue.value = rId;
                if (ruanganSearch) ruanganSearch.value = ruanganLabels[rId] || (row.lokasi || '');

                wrappers.forEach(function (wrapper, index) {
                    var key = 'penguji' + (index + 1);
                    var dosenId = String(row[key] || '');
                    getHidden(wrapper).value = dosenId;
                    getSearch(wrapper).value = dosenLabels[dosenId] || '';
                    getSearch(wrapper).dataset.filterAll = 'false';
                });
                refreshPenguji();

                if (currentMode === 'detail') {
                    var setVal = function (sel, val) {
                        var el = modalEl.querySelector(sel);
                        if (el) el.value = val;
                    };
                    setVal('#detail-penguji1', dosenLabels[String(row.penguji1 || '')] || '-');
                    setVal('#detail-penguji2', dosenLabels[String(row.penguji2 || '')] || '-');
                    setVal('#detail-penguji3', dosenLabels[String(row.penguji3 || '')] || '-');
                }
            }
        });
    })();
</script>

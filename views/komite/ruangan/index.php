<?php
// ====================================================================
// PENGATURAN HALAMAN INI
// ====================================================================
$slug      = $slug ?? 'komite/ruangan';
$modalName = 'Ruangan';
$up        = '../..';

$rows       = $rows ?? [];
$fields     = $fields ?? [];
$totalAktif = (int) ($totalAktif ?? 0);

$gedungOptions = [];
foreach ($fields as $f) {
    if (($f['name'] ?? '') === 'gedung_id') {
        $gedungOptions = $f['options'] ?? [];
        break;
    }
}

// ====================================================================
// KONFIGURASI HALAMAN
// ====================================================================
$columns = [
    'nama'      => 'Nama Ruangan',
    'gedung'    => 'Gedung',
    'kapasitas' => 'Kapasitas',
    'status'    => 'Status',
];

$columnWidths = [
    'kapasitas' => '120px',
    'status'    => '130px',
];

$formFields = ['gedung_id', 'nama', 'kapasitas', 'status'];

$filterGroups = [
    'Gedung' => [],
    'Status' => [
        'aktif'    => 'Status Aktif',
        'nonaktif' => 'Status Nonaktif',
    ],
];
foreach ($gedungOptions as $idGedung => $namaGedung) {
    $filterGroups['Gedung']['gedung:' . $idGedung] = $namaGedung;
}

$filterOptions = ['' => 'Semua'];
foreach ($filterGroups as $groupItems) {
    foreach ($groupItems as $value => $label) {
        $filterOptions[$value] = $label;
    }
}

$searchPlaceholder = 'Cari nama ruangan atau gedung...';
$itemLabel         = 'ruangan';
$modalFormId       = 'modalForm' . $modalName;

// ====================================================================
// DATA DARI CONTROLLER
// ====================================================================
$search      = $search ?? '';
$filter      = $filter ?? '';
$total       = (int) ($total ?? count($rows));
$perPage     = (int) ($perPage ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages  = (int) ($totalPages ?? 1);
$flash       = $flash ?? null;

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to   = $total > 0 ? $from + count($rows) - 1 : 0;

$pageUrl = fn($p) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $p, 'q' => $search, 'filter' => $filter])
);

$firstKey           = array_key_first($columns);
$currentFilterLabel = $filterOptions[$filter] ?? 'Filter';

require_once __DIR__ . '/' . $up . '/layout/header.php';

$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

    <div class="d-flex flex-column gap-4">
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div class="d-flex flex-column gap-1">
                <h3 class="mb-0 fw-bold">Manajemen Ruangan</h3>
                <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body py-2 px-3">
                    <span class="fw-bold text-uppercase small" style="color: var(--primary); letter-spacing: .03em;">
                        Jumlah Ruangan Aktif : <?= $totalAktif ?> Ruangan
                    </span>
                </div>
            </div>
        </div>

        <?php if (!empty($flash['message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-3">

                    <!-- ===================== SEARCH & FILTER ===================== -->
                    <form action="<?= BASE_URL ?>/<?= $slug ?>" method="GET"
                          class="d-flex flex-wrap align-items-stretch gap-3 gap-lg-5 pb-3 border-bottom" role="search">

                        <div class="flex-grow-1" style="min-width: 240px;">
                            <div class="d-flex gap-2">
                                <input type="text" name="q" class="form-control px-2 py-2 input-sidang ps-3"
                                       style="border-radius: 8px; font-size: 14px;"
                                       placeholder="<?= htmlspecialchars($searchPlaceholder) ?>"
                                       value="<?= htmlspecialchars($search) ?>">

                                <button type="submit"
                                        class="btn btn-primary px-3 d-flex align-items-center gap-2 text-nowrap"
                                        style="background-color: #0b4f8a; border-color: #0b4f8a; border-radius: 8px; font-size: 14px;">
                                    <i class="bi bi-search"></i> Cari
                                </button>
                            </div>
                        </div>

                        <?php if (!empty($filterOptions)): ?>
                            <div class="dropdown sort-dropdown filter-dropdown d-flex" style="width: 240px; max-width: 100%;">
                                <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">

                                <button type="button" class="form-select w-100 text-start d-flex align-items-center gap-2"
                                        style="border-color: var(--primary); border-radius: 8px; font-size: 14px;"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-funnel text-muted"></i>
                                    <span class="text-truncate"><?= htmlspecialchars($currentFilterLabel) ?></span>
                                </button>

                                <ul class="dropdown-menu w-100" style="max-height: 320px; overflow-y: auto;">
                                    <li>
                                        <button type="button"
                                                class="dropdown-item filter-item <?= $filter === '' ? 'is-selected' : '' ?>"
                                                data-value="">
                                            <span class="text-truncate">Semua</span>
                                            <i class="bi bi-check-lg flex-shrink-0 ms-2"></i>
                                        </button>
                                    </li>
                                    <?php foreach ($filterGroups as $groupLabel => $groupItems): ?>
                                        <?php if (empty($groupItems)) continue; ?>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li><h6 class="dropdown-header"><?= htmlspecialchars($groupLabel) ?></h6></li>
                                        <?php foreach ($groupItems as $value => $label): ?>
                                            <li>
                                                <button type="button"
                                                        class="dropdown-item filter-item <?= $filter === $value ? 'is-selected' : '' ?>"
                                                        data-value="<?= htmlspecialchars($value) ?>">
                                                    <span class="text-truncate"><?= htmlspecialchars($label) ?></span>
                                                    <i class="bi bi-check-lg flex-shrink-0 ms-2"></i>
                                                </button>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </form>

                    <!-- ===================== TOMBOL TAMBAH ===================== -->
                    <div class="d-flex justify-content-end align-items-center gap-2 flex-wrap pt-4 pb-3">
                        <button type="button" class="btn btn-sidang" style="font-size: 14px;"
                                data-mode="add" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                            <i class="bi bi-plus"></i> Tambah Data
                        </button>
                    </div>

                    <?php if (empty($rows)): ?>

                        <!-- ===================== DATA KOSONG ===================== -->
                        <div class="text-center p-5 border rounded">
                            <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                            <?php if ($search !== '' || $filter !== ''): ?>
                                <p class="mt-3 mb-3 text-muted">Tidak ada <?= htmlspecialchars($itemLabel) ?> yang cocok dengan kriteria pencarian/filter.</p>
                                <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Reset filter</a>
                            <?php else: ?>
                                <p class="mt-3 mb-3 text-muted">Belum ada data ruangan.</p>
                                <button type="button" class="btn btn-sidang btn-sm"
                                        data-mode="add" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                    <i class="bi bi-plus"></i> Tambah Data
                                </button>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>

                        <!-- ===================== TABEL ===================== -->
                        <div class="account-table-frame border rounded-3 shadow-sm overflow-hidden">
                            <div class="table-responsive">
                                <table class="table tbl-sidang account-management-table table-hover align-middle mb-0" style="min-width: 860px;">
                                    <thead>
                                    <tr>
                                        <?php foreach ($columns as $key => $label): ?>
                                            <?php $isCentered = in_array($key, ['kapasitas', 'status'], true); ?>
                                            <th class="py-2<?= $isCentered ? ' text-center' : '' ?>" scope="col"<?= isset($columnWidths[$key]) ? ' style="width: ' . $columnWidths[$key] . ';"' : '' ?>>
                                                <?= htmlspecialchars($label) ?>
                                            </th>
                                        <?php endforeach; ?>
                                        <th class="py-2 text-center" scope="col" style="width: 110px;">Detail</th>
                                        <th class="py-2 text-center" scope="col" style="width: 150px;">Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <?php
                                        $rowData = array_intersect_key($row, array_flip(array_merge(['id'], $formFields)));
                                        ?>
                                        <tr data-row="<?= htmlspecialchars(json_encode($rowData, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">
                                            <?php foreach ($columns as $key => $label): ?>
                                                <?php
                                                $cell = (string) ($row[$key] ?? '');
                                                $isCentered = in_array($key, ['kapasitas', 'status'], true);
                                                ?>
                                                <td class="py-2 <?= $key === $firstKey ? 'fw-semibold' : '' ?><?= $isCentered ? ' text-center' : '' ?>">
                                                    <?php if ($key === 'status'): ?>
                                                        <?php if ($cell === 'aktif'): ?>
                                                            <span class="badge rounded-pill badge-aktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Aktif</span>
                                                        <?php else: ?>
                                                            <span class="badge rounded-pill badge-nonaktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Nonaktif</span>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <div class="cell-ellipsis" title="<?= htmlspecialchars($cell) ?>"><?= htmlspecialchars($cell !== '' ? $cell : '-') ?></div>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>

                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-lihat btn-sm px-3"
                                                        title="Lihat detail ruangan" aria-label="Lihat detail ruangan"
                                                        data-mode="detail" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                    <i class="bi bi-eye-fill" aria-hidden="true"></i>Lihat
                                                </button>
                                            </td>
                                            <td class="py-2 text-center">
                                                <div class="d-inline-flex justify-content-center gap-1 text-nowrap">
                                                    <button type="button" class="btn btn-sidang btn-sm px-2"
                                                            title="Edit ruangan" aria-label="Edit ruangan"
                                                            data-mode="edit" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                        Edit
                                                    </button>
                                                    <button type="button" class="btn btn-hapus btn-sm px-2 js-delete-btn"
                                                            title="Hapus ruangan" aria-label="Hapus ruangan"
                                                            data-bs-toggle="modal" data-bs-target="#modalHapus<?= $modalName ?>">
                                                        Hapus
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- ===================== PAGINATION ===================== -->
                            <?php
                            $window = 2;
                            $start  = max(1, $currentPage - $window);
                            $end    = min($totalPages, $currentPage + $window);
                            ?>
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2 border-top" style="background: var(--bg-input);">
                                <small style="color: var(--color-text-desc);">
                                    Menampilkan <strong class="text-dark"><?= $from ?> - <?= $to ?></strong>
                                    dari <strong class="text-dark"><?= $total ?></strong> <?= htmlspecialchars($itemLabel) ?>
                                </small>

                                <nav aria-label="Pagination">
                                    <ul class="pagination pagination-sm mb-0 gap-1">
                                        <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                            <a class="page-link rounded" style="color: var(--color-text);"
                                               href="<?= $pageUrl(max(1, $currentPage - 1)) ?>">Sebelumnya</a>
                                        </li>

                                        <?php if ($start > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link rounded" style="color: var(--color-text);" href="<?= $pageUrl(1) ?>">1</a>
                                            </li>
                                            <?php if ($start > 2): ?>
                                                <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php for ($i = $start; $i <= $end; $i++): ?>
                                            <li class="page-item">
                                                <a class="page-link rounded <?= $i === $currentPage ? 'text-white' : '' ?>"
                                                   style="<?= $i === $currentPage ? 'background: var(--primary); border-color: var(--primary);' : 'color: var(--color-text);' ?>"
                                                   href="<?= $pageUrl($i) ?>"><?= $i ?></a>
                                            </li>
                                        <?php endfor; ?>

                                        <?php if ($end < $totalPages): ?>
                                            <?php if ($end < $totalPages - 1): ?>
                                                <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                            <?php endif; ?>
                                            <li class="page-item">
                                                <a class="page-link rounded" style="color: var(--color-text);" href="<?= $pageUrl($totalPages) ?>"><?= $totalPages ?></a>
                                            </li>
                                        <?php endif; ?>

                                        <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                            <a class="page-link rounded" style="color: var(--color-text);"
                                               href="<?= $pageUrl(min($totalPages, $currentPage + 1)) ?>">Selanjutnya</a>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        </div>

                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus -->
    <div class="modal fade" id="modalHapus<?= $modalName ?>" tabindex="-1" aria-labelledby="modalHapus<?= $modalName ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                <form id="formHapus<?= $modalName ?>" action="" method="POST">
                    <div class="modal-header px-4 py-3 border-0" style="background-color: var(--primary);">
                        <h5 class="modal-title fw-semibold text-white mb-0" id="modalHapus<?= $modalName ?>Label">Konfirmasi</h5>
                        <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body bg-white p-4">
                        <div class="d-flex align-items-start gap-3">
                            <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                 style="width: 48px; height: 48px; background-color: var(--color-secondary); color: var(--primary);">
                                <i class="bi bi-exclamation-triangle fs-4"></i>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <p class="fw-medium text-dark mb-1">
                                    Apakah Anda yakin ingin menghapus ruangan <span id="hapusNama<?= $modalName ?>" class="fw-semibold">-</span>?
                                </p>
                                <p class="text-muted small mb-0">Anda tidak dapat membatalkan tindakan ini.</p>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <button type="submit" class="btn text-white px-4"
                                    style="background-color: var(--primary); border-color: var(--primary); min-width: 92px;">YA</button>
                            <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal"
                                    style="min-width: 92px;">TIDAK</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Simpan Edit -->
    <div class="modal fade" id="modalKonfirmasiEdit<?= $modalName ?>" tabindex="-1" aria-labelledby="modalKonfirmasiEdit<?= $modalName ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                <div class="modal-header px-4 py-3 border-0" style="background-color: var(--primary);">
                    <h5 class="modal-title fw-semibold text-white mb-0" id="modalKonfirmasiEdit<?= $modalName ?>Label">Konfirmasi</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body bg-white p-4">
                    <div class="d-flex align-items-start gap-3">
                        <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                             style="width: 48px; height: 48px; background-color: var(--color-secondary); color: var(--primary);">
                            <i class="bi bi-exclamation-triangle fs-4"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <p class="fw-medium text-dark mb-1">
                                Apakah Anda yakin ingin menyimpan perubahan data ruangan <span id="editNama<?= $modalName ?>" class="fw-semibold">-</span>?
                            </p>
                            <p class="text-muted small mb-0">Perubahan data akan langsung disimpan ke sistem.</p>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="button" class="btn text-white px-4" id="btnEditConfirmYes"
                                style="background-color: var(--primary); border-color: var(--primary); min-width: 92px;">YA</button>
                        <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal"
                                style="min-width: 92px;">TIDAK</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var baseUrl       = '<?= BASE_URL ?>';
            var deleteModalEl = document.getElementById('modalHapus<?= $modalName ?>');
            var formHapus     = document.getElementById('formHapus<?= $modalName ?>');
            var namaHapus     = document.getElementById('hapusNama<?= $modalName ?>');

            function populateDeleteModal(row) {
                if (!row) return;
                formHapus.action      = baseUrl + '/<?= $slug ?>/' + encodeURIComponent(row.id) + '/delete';
                namaHapus.textContent = row.nama || '-';
            }

            if (deleteModalEl) {
                deleteModalEl.addEventListener('show.bs.modal', function (e) {
                    var btn = e.relatedTarget;
                    var tr  = btn ? btn.closest('tr') : null;
                    if (!tr || !tr.dataset.row) return;
                    populateDeleteModal(JSON.parse(tr.dataset.row));
                });
            }

            document.querySelectorAll('.filter-dropdown').forEach(function (dropdown) {
                var input = dropdown.querySelector('input[name="filter"]');
                var label = dropdown.querySelector('button.form-select span');

                dropdown.querySelectorAll('.filter-item').forEach(function (item) {
                    item.addEventListener('click', function () {
                        input.value = item.dataset.value;
                        label.textContent = item.textContent.trim();

                        dropdown.querySelectorAll('.filter-item').forEach(function (i) {
                            i.classList.remove('is-selected');
                        });
                        item.classList.add('is-selected');

                        dropdown.closest('form').submit();
                    });
                });
            });

            var modalEl = document.getElementById('<?= $modalFormId ?>');
            if (modalEl) {
                var editForm             = modalEl.querySelector('.js-form');
                var editConfirmModalEl   = document.getElementById('modalKonfirmasiEdit<?= $modalName ?>');
                var editNamaLabel        = document.getElementById('editNama<?= $modalName ?>');
                var btnEditConfirmYes    = document.getElementById('btnEditConfirmYes');
                var activeFormRow        = null;
                var activeFormMode       = 'add';
                var preserveFormOnReopen = false;
                var confirmedEditSubmit  = false;
                var btnHapusModal        = modalEl.querySelector('#btnHapusModal');

                if (btnHapusModal) {
                    btnHapusModal.addEventListener('click', function () {
                        if (!activeFormRow || !deleteModalEl || !window.bootstrap || !window.bootstrap.Modal) return;
                        var targetRow = activeFormRow;
                        modalEl.addEventListener('hidden.bs.modal', function () {
                            populateDeleteModal(targetRow);
                            window.bootstrap.Modal.getOrCreateInstance(deleteModalEl).show();
                        }, { once: true });
                        window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                    });
                }

                if (editForm && editConfirmModalEl) {
                    editForm.addEventListener('submit', function (e) {
                        if (activeFormMode !== 'edit' || confirmedEditSubmit) return;
                        e.preventDefault();

                        var namaInput = editForm.querySelector('[name="nama"]');
                        if (editNamaLabel) editNamaLabel.textContent = (namaInput && namaInput.value.trim()) || '-';

                        if (window.bootstrap && window.bootstrap.Modal) {
                            modalEl.addEventListener('hidden.bs.modal', function () {
                                confirmedEditSubmit = false;
                                window.bootstrap.Modal.getOrCreateInstance(editConfirmModalEl).show();
                            }, { once: true });
                            window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                        }
                    });

                    if (btnEditConfirmYes) {
                        btnEditConfirmYes.addEventListener('click', function () {
                            confirmedEditSubmit = true;
                            editForm.submit();
                        });
                    }

                    editConfirmModalEl.addEventListener('hidden.bs.modal', function () {
                        if (confirmedEditSubmit) return;
                        if (window.bootstrap && window.bootstrap.Modal) {
                            preserveFormOnReopen = true;
                            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                        }
                    });
                }

                modalEl.addEventListener('show.bs.modal', function (e) {
                    if (preserveFormOnReopen) {
                        preserveFormOnReopen = false;
                        return;
                    }

                    var btn      = e.relatedTarget;
                    var form     = modalEl.querySelector('.js-form');
                    var title    = modalEl.querySelector('.js-form-title');
                    var fieldset = modalEl.querySelector('.js-fieldset');
                    if (!form) return;

                    var mode     = (btn && btn.dataset.mode) || 'add';
                    var isEdit   = mode === 'edit';
                    var isDetail = mode === 'detail';
                    var row      = null;

                    activeFormMode = mode;
                    confirmedEditSubmit = false;
                    form.reset();

                    if (mode === 'add') {
                        form.action = baseUrl + '/<?= $slug ?>/store';
                    } else {
                        row = JSON.parse(btn.closest('tr').dataset.row);

                        Object.keys(row).forEach(function (key) {
                            var val = (row[key] === null ? '' : row[key]);
                            form.querySelectorAll('[name="' + key + '"]').forEach(function (field) {
                                if (field.type === 'radio') {
                                    field.checked = (field.value === String(val));
                                } else {
                                    field.value = val;
                                }
                            });
                        });

                        form.action = isEdit
                            ? baseUrl + '/<?= $slug ?>/' + encodeURIComponent(row.id) + '/update'
                            : '';
                    }

                    if (title) {
                        var key = isEdit ? 'titleEdit' : (isDetail ? 'titleDetail' : 'titleAdd');
                        if (title.dataset[key]) title.textContent = title.dataset[key];
                    }

                    var submitText = modalEl.querySelector('.js-submit-text');
                    if (submitText) {
                        var submitBtn = submitText.closest('button');
                        submitText.textContent = isEdit ? submitBtn.dataset.textEdit : submitBtn.dataset.textAdd;
                    }

                    form.classList.toggle('form-detail', isDetail);

                    form.querySelectorAll('input, select, textarea').forEach(function (el) {
                        if (el.hasAttribute('data-keep-disabled')) return;
                        el.disabled = isDetail;
                    });
                    if (fieldset) fieldset.disabled = isDetail;

                    modalEl.querySelectorAll('.js-edit-only').forEach(function (el) {
                        el.classList.toggle('d-none', isDetail);
                    });
                    activeFormRow = isEdit ? row : null;
                    if (btnHapusModal) {
                        btnHapusModal.classList.toggle('d-none', !isEdit);
                    }
                    modalEl.querySelectorAll('.js-detail-only').forEach(function (el) {
                        el.classList.toggle('d-none', !isDetail);
                    });
                    modalEl.querySelectorAll('.bg-detail').forEach(function (el) {
                        el.classList.toggle('form-detail', isDetail);
                    });
                    modalEl.dispatchEvent(new CustomEvent('form:filled', { detail: { mode: mode, row: row } }));
                });
            }
        })();
    </script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

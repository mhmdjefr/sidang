<?php
// ====================================================================
// PENGATURAN HALAMAN INI -- ubah 3 baris pertama sesuai halamanmu
// ====================================================================
$slug      = 'komite/mahasiswa';
$modalName = 'Mahasiswa';
$up        = '../..';              // views/komite/mahasiswa/ -> views/

// data dari controller (kunci 'rows')
$rows = $rows ?? [];

// data tambahan khusus halaman Mahasiswa
$prodiList    = $prodiList    ?? [];
$kelasByProdi = $kelasByProdi ?? [];
$totalAktif   = $totalAktif   ?? 0;

// ====================================================================
// KONFIGURASI HALAMAN -- ubah untuk tiap halaman
// ====================================================================

// Kolom tabel:  'kunci_kolom_db' => 'Judul Kolom'
$columns = [
        'nama'   => 'Nama',        
        'email'  => 'Email',
        'no_hp'  => 'No HP',
        'prodi'  => 'Prodi',
        'kelas'  => 'Kelas',
        'status' => 'Status',
];

$subText = [
    'nama' => ['key' => 'nim', 'prefix' => 'NIM: '],
];

// Kunci data yang dikirim ke modal form saat klik Edit / Lihat.
// Atribut name pada input di form.php harus sama dengan kunci ini.
// (ortu_nama & ortu_no_hp tidak tampil di tabel, tapi dibutuhkan form)
$formFields = array_merge(array_keys($columns), ['nim', 'ortu_nama', 'ortu_no_hp']);

// Pilihan filter berkategori (Program Studi, Kelas, Status)
$kelasList = [];
foreach ($kelasByProdi as $kelasItems) {
    foreach ($kelasItems as $kelasNama) {
        $kelasList[$kelasNama] = $kelasNama;
    }
}
ksort($kelasList);

$filterGroups = [
    'Program Studi' => [],
    'Kelas'         => [],
    'Status'        => [
        'aktif'    => 'Status Aktif',
        'nonaktif' => 'Status Nonaktif',
    ],
];
foreach ($prodiList as $kode => $namaProdi) {
    $filterGroups['Program Studi']['prodi:' . $kode] = $namaProdi;
}
foreach ($kelasList as $kelasNama) {
    $filterGroups['Kelas']['kelas:' . $kelasNama] = $kelasNama;
}

$filterOptions = ['' => 'Semua Tipe'];
foreach ($filterGroups as $groupItems) {
    foreach ($groupItems as $value => $label) {
        $filterOptions[$value] = $label;
    }
}

$searchPlaceholder = 'Cari nama, email, atau nim mahasiswa...';
$itemLabel         = 'mahasiswa';   // dipakai di teks "Menampilkan 1 - 10 dari 25 mahasiswa"

$modalFormId = 'modalForm' . $modalName;

// ====================================================================
// DATA DARI CONTROLLER (semua punya nilai bawaan yang aman)
// ====================================================================
$search      = $search ?? '';
$filter      = $filter ?? '';
$total       = (int) ($total       ?? count($rows));
$perPage     = (int) ($perPage     ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages  = (int) ($totalPages  ?? 1);
$flash       = $flash ?? null;   // ['type' => 'success|danger|warning', 'message' => '...']

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to   = $total > 0 ? $from + count($rows) - 1 : 0;

// URL halaman pagination, sudah di-escape untuk dipakai di atribut href
$pageUrl = fn($p) => htmlspecialchars(
        BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $p, 'q' => $search, 'filter' => $filter])
);

$firstKey           = array_key_first($columns);
$currentFilterLabel = $filterOptions[$filter] ?? 'Filter Tipe';
$exportUrl          = BASE_URL . '/' . $slug . '/export'
    . (($search !== '' || $filter !== '') ? '?' . http_build_query(['q' => $search, 'filter' => $filter]) : '');

require_once __DIR__ . '/' . $up . '/layout/header.php';

// form.php (modal) dimuat hanya kalau filenya ada, supaya halaman tidak error saat form belum dibuat
$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

    <style>
        .filter-dropdown .dropdown-menu {
            --bs-dropdown-link-hover-bg: #f1f5f9;
            --bs-dropdown-link-active-bg: #E8F1FA;
            --bs-dropdown-link-active-color: #004684;
            padding: .25rem 0;
            border-radius: 10px;
            border: 1px solid var(--color-border);
            max-height: 320px;
            overflow-y: auto;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .08);
        }
        .filter-dropdown .dropdown-header {
            padding: .75rem 1rem .4rem;
            font-size: .7rem;
            font-weight: 600;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #64748b;
        }
        .filter-dropdown .dropdown-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .5rem;
            padding: .55rem 1rem;
            font-size: 13.5px;
        }
        .filter-dropdown .dropdown-item .bi-check-lg {
            visibility: hidden;
            flex-shrink: 0;
        }
        .filter-dropdown .dropdown-item.is-selected,
        .filter-dropdown .dropdown-item.is-selected:hover {
            background-color: #E8F1FA;
            color: #004684;
            font-weight: 600;
        }
        .filter-dropdown .dropdown-item.is-selected .bi-check-lg {
            visibility: visible;
        }
    </style>

    <div class="d-flex flex-column gap-4">
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div class="d-flex flex-column gap-1">
                <?php /* UBAH MANUAL: judul dan subjudul halaman */ ?>
                <h3 class="mb-0 fw-bold">Manajemen Akun Mahasiswa</h3>
                <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body py-2 px-3">
                <span class="fw-bold text-uppercase small" style="color: var(--primary); letter-spacing: .03em;">
                    Jumlah Mahasiswa Aktif : <?= (int) $totalAktif ?> Akun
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
                            <div class="dropdown filter-dropdown d-flex" style="width: 220px; max-width: 100%;">
                                <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">

                                <button type="button" class="form-select w-100 text-start d-flex align-items-center gap-2"
                                        style="border-color: var(--primary); border-radius: 8px; font-size: 14px;"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-funnel text-muted"></i>
                                    <span class="text-truncate"><?= htmlspecialchars($currentFilterLabel) ?></span>
                                </button>

                                <ul class="dropdown-menu w-100">
                                    <li>
                                        <button type="button"
                                                class="dropdown-item filter-item <?= $filter === '' ? 'is-selected' : '' ?>"
                                                data-value="">
                                            <span class="text-truncate">Semua Tipe</span>
                                            <i class="bi bi-check-lg"></i>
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
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </form>

                    <!-- ===================== PILIH SEMUA, UBAH STATUS, EXPORT & TOMBOL TAMBAH ===================== -->
                    <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap pt-4 pb-3">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="checkAll">
                            <label class="form-check-label" for="checkAll">Pilih Semua</label>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <!-- Export Excel -->
                            <a href="<?= htmlspecialchars($exportUrl) ?>" class="btn btn-outline-success d-inline-flex align-items-center gap-2" style="font-size: 14px;" title="Export data diri mahasiswa ke Excel">
                                <i class="fa-solid fa-file-excel text-success"></i> Export Excel
                            </a>

                            <!-- Template & Import -->
                            <div class="dropdown">
                                <button class="btn btn-sidang-outline dropdown-toggle d-inline-flex align-items-center gap-2" style="font-size: 14px;" type="button"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fa-solid fa-file-excel"></i> Template & Import
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="<?= BASE_URL ?>/<?= $slug ?>/template">
                                            <i class="fa-solid fa-download text-primary"></i> Download Template Excel
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-bs-toggle="modal" data-bs-target="#modalImportExcelMahasiswa">
                                            <i class="fa-solid fa-file-arrow-up text-success"></i> Import Excel
                                        </a>
                                    </li>
                                </ul>
                            </div>

                            <div class="dropdown">
                                <button class="btn btn-sidang-outline dropdown-toggle" style="font-size: 14px;" type="button"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                    Ubah Status
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                    <li><a class="dropdown-item" href="#">Jadikan Aktif</a></li>
                                    <li><a class="dropdown-item" href="#">Jadikan Nonaktif</a></li>
                                </ul>
                            </div>

                            <button type="button" class="btn btn-sidang" style="font-size: 14px;"
                                    data-mode="add" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                <i class="bi bi-plus"></i> Tambah Data
                            </button>
                        </div>
                    </div>

                    <?php if (empty($rows)): ?>

                        <!-- ===================== DATA KOSONG ===================== -->
                        <div class="text-center p-5 border rounded">
                            <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                            <?php if ($search !== '' || $filter !== ''): ?>
                                <p class="mt-3 mb-3 text-muted">Tidak ada <?= htmlspecialchars($itemLabel) ?> yang cocok dengan kriteria pencarian/filter.</p>
                                <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Reset filter</a>
                            <?php else: ?>
                                <p class="mt-3 mb-3 text-muted">Belum ada data mahasiswa.</p>
                                <button type="button" class="btn btn-sidang btn-sm"
                                        data-mode="add" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                    <i class="bi bi-plus"></i> Tambah Data
                                </button>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>

                        <!-- ===================== TABEL ===================== -->
                        <div class="border rounded overflow-hidden">
                            <div class="table-responsive">
                                <table class="table tbl-sidang table-hover align-middle mb-0">
                                    <thead>
                                    <tr>
                                        <th class="py-2" style="width: 40px;"></th>
                                        <?php foreach ($columns as $label): ?>
                                            <th class="py-2"><?= htmlspecialchars($label) ?></th>
                                        <?php endforeach; ?>
                                        <th class="py-2 text-center">Detail</th>
                                        <th class="py-2 text-center">Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <?php
                                        // hanya kolom yang diizinkan yang dikirim ke browser (jangan sertakan password dll.)
                                        $rowData = array_intersect_key($row, array_flip(array_merge(['id'], $formFields)));
                                        ?>
                                        <tr data-row="<?= htmlspecialchars(json_encode($rowData, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">

                                            <td class="py-2">
                                                <input class="form-check-input row-check" type="checkbox" name="ids[]" value="<?= htmlspecialchars($row['id']) ?>">
                                            </td>

                                           <?php foreach ($columns as $key => $label): ?>
                                                <?php $cell = (string) ($row[$key] ?? ''); ?>
                                                <td class="py-2 <?= $key === $firstKey ? 'fw-semibold' : '' ?>">
                                                    <?php if ($key === 'status'): ?>
                                                        <?php /* UBAH MANUAL: tampilan khusus kolom status (badge) */ ?>
                                                        <?php if ($cell === 'aktif'): ?>
                                                            <span class="badge rounded-pill badge-aktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Aktif</span>
                                                        <?php else: ?>
                                                            <span class="badge rounded-pill badge-nonaktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Nonaktif</span>
                                                        <?php endif; ?>
                                                    <?php elseif (isset($subText[$key])): ?>
                                                        <div class="cell-ellipsis" title="<?= htmlspecialchars($cell) ?>"><?= htmlspecialchars($cell) ?></div>
                                                        <div class="cell-sub cell-ellipsis"><?= htmlspecialchars($subText[$key]['prefix'] . $row[$subText[$key]['key']]) ?></div>
                                                    <?php else: ?>
                                                        <div class="cell-ellipsis" title="<?= htmlspecialchars($cell) ?>"><?= htmlspecialchars($cell) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>

                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-lihat btn-sm px-3"
                                                        data-mode="detail" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                    <i class="bi bi-eye-fill"></i> Lihat
                                                </button>
                                            </td>
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-sidang btn-sm px-2"
                                                        data-mode="edit" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                    Edit
                                                </button>
                                                <button type="button" class="btn btn-hapus btn-sm px-2"
                                                        data-mode="edit" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                    Hapus
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- ===================== PAGINATION ===================== -->
                            <?php
                            $window = 2;   // jumlah nomor di kiri dan kanan halaman aktif
                            $start  = max(1, $currentPage - $window);
                            $end    = min($totalPages, $currentPage + $window);
                            ?>
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2" style="background: var(--bg-input);">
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

    <!-- Modal Import Excel Mahasiswa -->
    <div class="modal fade" id="modalImportExcelMahasiswa" tabindex="-1" aria-labelledby="modalImportExcelMahasiswaLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="modalImportExcelMahasiswaLabel">
                        <i class="fa-solid fa-file-excel text-success me-2"></i> Import Excel Data Mahasiswa
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form action="<?= BASE_URL ?>/<?= $slug ?>/import" method="POST" enctype="multipart/form-data">
                    <div class="modal-body p-4">
                        <p class="text-secondary small mb-3">
                            Unggah file Excel (<strong>.xls</strong>) atau <strong>.csv</strong> sesuai template. Sistem akan otomatis menyimpan data diri dan <strong>membuatkan akun login mahasiswa</strong> secara otomatis.
                        </p>

                        <div class="p-3 mb-3 rounded-3" style="background-color: var(--color-secondary); border: 1px dashed var(--primary);">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="small fw-medium" style="color: var(--primary);">Format belum sesuai?</span>
                                <a href="<?= BASE_URL ?>/<?= $slug ?>/template" class="btn btn-sm btn-sidang">
                                    <i class="fa-solid fa-download me-1"></i> Unduh Template
                                </a>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="file_excel_mhs" class="form-label fw-semibold small">Pilih File (.xls / .csv)</label>
                            <input type="file" class="form-control" id="file_excel_mhs" name="file_excel" accept=".xls,.csv" required>
                            <div class="form-text small text-muted">
                                <i class="fa-solid fa-circle-info me-1"></i> Username & Password akun awal dibuat otomatis berdasarkan NIM masing-masing.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top bg-light">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sidang btn-sm">
                            <i class="fa-solid fa-upload me-1"></i> Mulai Impor & Buat Akun
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var baseUrl = '<?= BASE_URL ?>';

            // ---------- Pilih Semua ----------
            var checkAll = document.getElementById('checkAll');
            if (checkAll) {
                checkAll.addEventListener('change', function () {
                    document.querySelectorAll('.row-check').forEach(function (c) { c.checked = checkAll.checked; });
                });
                document.addEventListener('change', function (e) {
                    if (!e.target.classList.contains('row-check')) return;
                    var all = Array.prototype.slice.call(document.querySelectorAll('.row-check'));
                    checkAll.checked = all.length > 0 && all.every(function (c) { return c.checked; });
                });
            }

            // ---------- dropdown filter: ganti label lalu kirim form ----------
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

            // ---------- modal form: satu modal untuk Tambah, Edit, dan Detail ----------
            var modalEl = document.getElementById('<?= $modalFormId ?>');
            if (modalEl) {
                modalEl.addEventListener('show.bs.modal', function (e) {
                    var btn      = e.relatedTarget;
                    var form     = modalEl.querySelector('.js-form');
                    var title    = modalEl.querySelector('.js-form-title');
                    var fieldset = modalEl.querySelector('.js-fieldset');
                    if (!form) return;

                    var mode     = (btn && btn.dataset.mode) || 'add';   // add | edit | detail
                    var isEdit   = mode === 'edit';
                    var isDetail = mode === 'detail';
                    var row      = null;

                    form.reset();

                    if (mode === 'add') {
                        form.action = baseUrl + '/<?= $slug ?>/store';
                    } else {
                        row = JSON.parse(btn.closest('tr').dataset.row);

                        Object.keys(row).forEach(function (key) {
                            var val = (row[key] === null ? '' : row[key]);
                            form.querySelectorAll('[name="' + key + '"]').forEach(function (field) {
                                if (field.type === 'radio') {
                                    field.checked = (field.value === String(val));   // radio: centang yang nilainya cocok
                                } else {
                                    field.value = val;
                                }
                            });
                        });

                        form.action = isEdit
                            ? baseUrl + '/<?= $slug ?>/' + encodeURIComponent(row.id) + '/update'
                            : '';
                    }

                    // judul sesuai mode
                    if (title) {
                        var key = isEdit ? 'titleEdit' : (isDetail ? 'titleDetail' : 'titleAdd');
                        if (title.dataset[key]) title.textContent = title.dataset[key];
                    }

                    // teks tombol simpan sesuai mode
                    var submitText = modalEl.querySelector('.js-submit-text');
                    if (submitText) {
                        var submitBtn = submitText.closest('button');
                        submitText.textContent = isEdit ? submitBtn.dataset.textEdit : submitBtn.dataset.textAdd;
                    }

                    form.classList.toggle('form-detail', isDetail);

                    // kunci (atau buka kunci) setiap input langsung
                    form.querySelectorAll('input, select, textarea').forEach(function (el) {
                        if (el.hasAttribute('data-keep-disabled')) return;   // input yang memang selalu disabled
                        el.disabled = isDetail;
                    });
                    if (fieldset) fieldset.disabled = isDetail;

                    modalEl.querySelectorAll('.js-edit-only').forEach(function (el) {
                        el.classList.toggle('d-none', isDetail);
                    });
                    modalEl.querySelectorAll('.js-detail-only').forEach(function (el) {
                        el.classList.toggle('d-none', !isDetail);
                    });
                    modalEl.querySelectorAll('.bg-detail').forEach(function (el) {
                        el.classList.toggle('form-detail', isDetail);
                    });

                    // beri kesempatan form.php mengisi input khusus (mis. dropdown bertingkat)
                    modalEl.dispatchEvent(new CustomEvent('form:filled', { detail: { mode: mode, row: row } }));
                });
            }
        })();
    </script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
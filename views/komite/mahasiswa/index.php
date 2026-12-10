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
$prodiList         = $prodiList         ?? [];
$kelasByProdi      = $kelasByProdi      ?? [];
$tahunAkademikList = $tahunAkademikList ?? [];
$totalAktif        = $totalAktif        ?? 0;

// ====================================================================
// KONFIGURASI HALAMAN -- ubah untuk tiap halaman
// ====================================================================

// Kolom tabel:  'kunci_kolom_db' => 'Judul Kolom'
$columns = [
        'nama'        => 'Nama',
        'email'       => 'Email',
        'prodi_kelas' => 'Prodi & Kelas',
        'semester'    => 'Semester',
        'status'      => 'Status',
];

$columnWidths = [
    'prodi_kelas' => '175px',
    'semester'    => '105px',
    'status'      => '120px',
];

$subText = [
    'nama' => ['key' => 'nim', 'prefix' => 'NIM: '],
];

// Kunci data yang dikirim ke modal form saat klik Edit / Lihat.
// Atribut name pada input di form.php harus sama dengan kunci ini.
// Field yang tidak tampil di tabel tetap dikirim ke form edit/detail.
$formFields = array_merge(array_keys($columns), [
    'nim',
    'no_hp',
    'prodi',
    'kelas',
    'tahun_akademik',
    'ortu_nama',
    'ortu_no_hp',
    'tanggal_lahir',
    'alamat',
]);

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

$filterOptions = ['' => 'Semua'];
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
$currentFilterLabel = $filterOptions[$filter] ?? 'Filter';
$exportUrl          = BASE_URL . '/' . $slug . '/export'
    . (($search !== '' || $filter !== '') ? '?' . http_build_query(['q' => $search, 'filter' => $filter]) : '');

require_once __DIR__ . '/' . $up . '/layout/header.php';

// form.php (modal) dimuat hanya kalau filenya ada, supaya halaman tidak error saat form belum dibuat
$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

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
                                    <li>
                                        <button type="button" class="dropdown-item js-bulk-status d-flex align-items-center gap-2" data-status="aktif">
                                            <i class="bi bi-circle-fill text-success" style="font-size: .5rem;"></i> Jadikan Aktif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item js-bulk-status d-flex align-items-center gap-2" data-status="nonaktif">
                                            <i class="bi bi-circle-fill text-danger" style="font-size: .5rem;"></i> Jadikan Nonaktif
                                        </button>
                                    </li>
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
                        <div class="account-table-frame border rounded-3 shadow-sm overflow-hidden">
                            <div class="table-responsive">
                                <table class="table tbl-sidang account-management-table account-management-table--mahasiswa table-hover align-middle mb-0">
                                    <thead>
                                    <tr>
                                        <th class="py-2 text-center" scope="col" style="width: 44px;"></th>
                                        <?php foreach ($columns as $key => $label): ?>
                                            <th class="py-2" scope="col"<?= isset($columnWidths[$key]) ? ' style="width: ' . $columnWidths[$key] . ';"' : '' ?>><?= htmlspecialchars($label) ?></th>
                                        <?php endforeach; ?>
                                        <th class="py-2 text-center" scope="col" style="width: 110px;">Detail</th>
                                        <th class="py-2 text-center" scope="col" style="width: 150px;">Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <?php
                                        // hanya kolom yang diizinkan yang dikirim ke browser (jangan sertakan password dll.)
                                        $rowData = array_intersect_key($row, array_flip(array_merge(['id'], $formFields)));
                                        ?>
                                        <tr data-row="<?= htmlspecialchars(json_encode($rowData, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">

                                            <td class="py-2 text-center">
                                                <input class="form-check-input row-check" type="checkbox" name="ids[]" value="<?= htmlspecialchars($row['id']) ?>"
                                                       aria-label="Pilih mahasiswa">
                                            </td>

                                           <?php foreach ($columns as $key => $label): ?>
                                                <?php
                                                if ($key === 'prodi_kelas') {
                                                    $prodiVal = trim((string) ($row['prodi'] ?? ''));
                                                    $kelasVal = trim((string) ($row['kelas'] ?? ''));
                                                    $cell = ($prodiVal !== '' && $kelasVal !== '')
                                                        ? $prodiVal . ' - ' . $kelasVal
                                                        : ($prodiVal !== '' ? $prodiVal : ($kelasVal !== '' ? $kelasVal : '-'));
                                                } else {
                                                    $cell = (string) ($row[$key] ?? '');
                                                }
                                                ?>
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
                                                        title="Lihat detail mahasiswa" aria-label="Lihat detail mahasiswa"
                                                        data-mode="detail" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                    <i class="bi bi-eye-fill" aria-hidden="true"></i>Lihat
                                                </button>
                                            </td>
                                            <td class="py-2 text-center">
                                                <div class="d-inline-flex justify-content-center gap-1 text-nowrap">
                                                    <button type="button" class="btn btn-sidang btn-sm px-2"
                                                            title="Edit mahasiswa" aria-label="Edit mahasiswa"
                                                            data-mode="edit" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                        Edit
                                                    </button>
                                                    <button type="button" class="btn btn-hapus btn-sm px-2 js-delete-btn"
                                                            title="Hapus mahasiswa" aria-label="Hapus mahasiswa"
                                                            data-bs-toggle="modal" data-bs-target="#modalHapusMahasiswa">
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
                            $window = 2;   // jumlah nomor di kiri dan kanan halaman aktif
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
                                <i class="fa-solid fa-circle-info me-1"></i> Password awal dibuat acak dan dikirim ke email akun.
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

    <!-- Modal Konfirmasi Ubah Status Mahasiswa -->
    <div class="modal fade" id="modalKonfirmasiStatusMahasiswa" tabindex="-1" aria-labelledby="modalKonfirmasiStatusMahasiswaLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                <form id="formUbahStatusBulk" action="<?= BASE_URL ?>/<?= $slug ?>/status/update" method="POST">
                    <input type="hidden" name="status" id="bulkStatusInput" value="">
                    <div id="bulkStatusIdsContainer"></div>

                    <div class="modal-header px-4 py-3 border-0" style="background-color: var(--primary);">
                        <h5 class="modal-title fw-semibold text-white mb-0" id="modalKonfirmasiStatusMahasiswaLabel">Konfirmasi</h5>
                        <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body bg-white p-4">
                        <div class="d-flex align-items-start gap-3">
                            <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                 style="width: 48px; height: 48px; background-color: var(--color-secondary); color: var(--primary);">
                                <i class="bi bi-exclamation-triangle fs-4"></i>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <p id="bulkStatusMessage" class="fw-medium text-dark mb-1"></p>
                                <p id="bulkStatusSubtext" class="text-muted small mb-0"></p>
                                <ul id="bulkStatusPreviewList" class="list-group list-group-flush small mt-3 d-none border rounded-3"></ul>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <button type="submit" class="btn text-white px-4" id="btnBulkStatusConfirm"
                                    style="background-color: var(--primary); border-color: var(--primary); min-width: 92px;">YA</button>
                            <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal"
                                    style="min-width: 92px;" id="btnBulkStatusCancel">TIDAK</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus Akun Mahasiswa -->
    <div class="modal fade" id="modalHapusMahasiswa" tabindex="-1" aria-labelledby="modalHapusMahasiswaLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                <form id="formHapusMahasiswa" action="" method="POST">
                    <div class="modal-header px-4 py-3 border-0" style="background-color: var(--primary);">
                        <h5 class="modal-title fw-semibold text-white mb-0" id="modalHapusMahasiswaLabel">Konfirmasi</h5>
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
                                    Apakah Anda yakin ingin menghapus akun <span id="hapusNamaMahasiswa" class="fw-semibold">mahasiswa</span> (<span id="hapusNimMahasiswa">NIM: -</span>)?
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

    <!-- Modal Konfirmasi Simpan Edit Akun Mahasiswa -->
    <div class="modal fade" id="modalKonfirmasiEditMahasiswa" tabindex="-1" aria-labelledby="modalKonfirmasiEditMahasiswaLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                <div class="modal-header px-4 py-3 border-0" style="background-color: var(--primary);">
                    <h5 class="modal-title fw-semibold text-white mb-0" id="modalKonfirmasiEditMahasiswaLabel">Konfirmasi</h5>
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
                                Apakah Anda yakin ingin menyimpan perubahan data akun <span id="editNamaMahasiswa" class="fw-semibold">mahasiswa</span> (<span id="editNimMahasiswa">NIM: -</span>)?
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

            // ---------- Ubah Status Massal dengan Konfirmasi ----------
            var bulkModalEl = document.getElementById('modalKonfirmasiStatusMahasiswa');
            if (bulkModalEl) {
                var bulkStatusInput  = document.getElementById('bulkStatusInput');
                var bulkIdsContainer = document.getElementById('bulkStatusIdsContainer');
                var bulkMessage      = document.getElementById('bulkStatusMessage');
                var bulkSubtext      = document.getElementById('bulkStatusSubtext');
                var bulkPreviewList  = document.getElementById('bulkStatusPreviewList');
                var btnBulkCancel    = document.getElementById('btnBulkStatusCancel');
                var btnBulkConfirm   = document.getElementById('btnBulkStatusConfirm');

                function showBulkModal() {
                    if (window.bootstrap && window.bootstrap.Modal) {
                        window.bootstrap.Modal.getOrCreateInstance(bulkModalEl).show();
                    }
                }

                document.querySelectorAll('.js-bulk-status').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var targetStatus = btn.dataset.status;
                        var checkedBoxes = Array.prototype.slice.call(document.querySelectorAll('.row-check:checked'));

                        bulkIdsContainer.innerHTML = '';
                        bulkPreviewList.innerHTML  = '';
                        bulkPreviewList.classList.add('d-none');

                        if (checkedBoxes.length === 0) {
                            bulkStatusInput.value = '';
                            bulkMessage.textContent = 'Belum ada mahasiswa yang dipilih.';
                            bulkSubtext.textContent = 'Pilih minimal satu mahasiswa terlebih dahulu sebelum mengubah status.';
                            btnBulkCancel.textContent = 'TUTUP';
                            btnBulkConfirm.classList.add('d-none');
                            showBulkModal();
                            return;
                        }

                        var isAktif    = targetStatus === 'aktif';
                        var statusText = isAktif ? 'Aktif' : 'Nonaktif';

                        bulkStatusInput.value = targetStatus;
                        checkedBoxes.forEach(function (cb) {
                            var hidden = document.createElement('input');
                            hidden.type  = 'hidden';
                            hidden.name  = 'ids[]';
                            hidden.value = cb.value;
                            bulkIdsContainer.appendChild(hidden);
                        });

                        bulkMessage.innerHTML = 'Apakah Anda yakin ingin mengubah status <strong>'
                            + checkedBoxes.length + ' akun mahasiswa</strong> menjadi <strong>' + statusText + '</strong>?';
                        bulkSubtext.textContent = 'Status akun mahasiswa yang dipilih akan segera diperbarui.';

                        var maxPreview = 5;
                        checkedBoxes.slice(0, maxPreview).forEach(function (cb) {
                            var tr = cb.closest('tr');
                            var row = tr && tr.dataset.row ? JSON.parse(tr.dataset.row) : {};
                            var li = document.createElement('li');
                            li.className = 'list-group-item d-flex justify-content-between align-items-center py-2';
                            var nameSpan = document.createElement('span');
                            nameSpan.className = 'fw-semibold text-truncate me-2';
                            nameSpan.textContent = row.nama || ('ID #' + cb.value);
                            var nimSpan = document.createElement('small');
                            nimSpan.className = 'text-muted text-nowrap';
                            nimSpan.textContent = row.nim ? ('NIM: ' + row.nim) : '';
                            li.appendChild(nameSpan);
                            li.appendChild(nimSpan);
                            bulkPreviewList.appendChild(li);
                        });

                        if (checkedBoxes.length > maxPreview) {
                            var moreLi = document.createElement('li');
                            moreLi.className = 'list-group-item text-muted text-center py-2';
                            moreLi.textContent = 'dan ' + (checkedBoxes.length - maxPreview) + ' mahasiswa lainnya...';
                            bulkPreviewList.appendChild(moreLi);
                        }
                        bulkPreviewList.classList.remove('d-none');

                        btnBulkCancel.textContent = 'TIDAK';
                        btnBulkConfirm.classList.remove('d-none');
                        btnBulkConfirm.textContent = 'YA';

                        showBulkModal();
                    });
                });
            }

            // ---------- Modal Konfirmasi Hapus Akun ----------
            var deleteModalEl = document.getElementById('modalHapusMahasiswa');
            var formHapus     = document.getElementById('formHapusMahasiswa');
            var namaHapus     = document.getElementById('hapusNamaMahasiswa');
            var nimHapus      = document.getElementById('hapusNimMahasiswa');

            function populateDeleteModal(row) {
                if (!deleteModalEl || !row) return;
                formHapus.action = baseUrl + '/<?= $slug ?>/' + encodeURIComponent(row.id) + '/delete';
                namaHapus.textContent = row.nama || ('ID #' + row.id);
                nimHapus.textContent  = 'NIM: ' + (row.nim || '-');
            }

            if (deleteModalEl) {
                deleteModalEl.addEventListener('show.bs.modal', function (e) {
                    var btn = e.relatedTarget;
                    var tr  = btn ? btn.closest('tr') : null;
                    if (!tr || !tr.dataset.row) return;

                    populateDeleteModal(JSON.parse(tr.dataset.row));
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
                var editForm             = modalEl.querySelector('.js-form');
                var editConfirmModalEl   = document.getElementById('modalKonfirmasiEditMahasiswa');
                var editNamaLabel        = document.getElementById('editNamaMahasiswa');
                var editNimLabel         = document.getElementById('editNimMahasiswa');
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
                        var nimInput  = editForm.querySelector('[name="nim"]');
                        if (editNamaLabel) editNamaLabel.textContent = (namaInput && namaInput.value.trim()) || (activeFormRow && activeFormRow.nama) || 'mahasiswa';
                        if (editNimLabel)  editNimLabel.textContent  = 'NIM: ' + ((nimInput && nimInput.value.trim()) || (activeFormRow && activeFormRow.nim) || '-');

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

                    var mode     = (btn && btn.dataset.mode) || 'add';   // add | edit | detail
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

                    // beri kesempatan form.php mengisi input khusus (mis. dropdown bertingkat)
                    modalEl.dispatchEvent(new CustomEvent('form:filled', { detail: { mode: mode, row: row } }));
                });
            }
        })();
    </script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
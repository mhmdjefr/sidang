<?php
// ====================================================================
// PENGATURAN HALAMAN INI -- ubah 3 baris pertama sesuai halamanmu
// ====================================================================
$slug      = 'komite/dosen';
$modalName = 'Dosen';
$up        = '../..';              // views/komite/dosen/ -> views/

// data dari controller (kunci 'rows')
$rows = $rows ?? [];

// data tambahan khusus halaman Dosen
$totalAktif = $totalAktif ?? 0;

// ====================================================================
// KONFIGURASI HALAMAN -- ubah untuk tiap halaman
// ====================================================================

// Kolom tabel:  'kunci_kolom_db' => 'Judul Kolom'
$columns = [
        'nama'            => 'Nama',
        'email'           => 'Email',
        'role'            => 'Role',
        'kuota_bimbingan' => 'Kuota Bimbingan',
        'status'          => 'Status',
];
$subText = [
    'nama' => ['key' => 'nip', 'prefix' => 'NIP: '],
];

// Kunci data yang dikirim ke modal form saat klik Edit / Lihat.
// Atribut name pada input di form.php harus sama dengan kunci ini.
$formFields = array_merge(array_keys($columns), ['nip']);

// Pilihan filter berkategori (Role, Status)
$filterGroups = [
    'Role' => [
        'role:pembimbing' => 'Pembimbing',
        'role:penguji'    => 'Penguji',
        'role:semua'      => 'Semua Role',
    ],
    'Status' => [
        'aktif'    => 'Status Aktif',
        'nonaktif' => 'Status Nonaktif',
    ],
];

$filterOptions = ['' => 'Semua'];
foreach ($filterGroups as $groupItems) {
    foreach ($groupItems as $value => $label) {
        $filterOptions[$value] = $label;
    }
}

$searchPlaceholder = 'Cari nama, email, atau nip dosen...';
$itemLabel         = 'dosen';   // dipakai di teks "Menampilkan 1 - 10 dari 25 dosen"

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
                <h3 class="mb-0 fw-bold">Manajemen Akun Dosen</h3>
                <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body py-2 px-3">
                <span class="fw-bold text-uppercase small" style="color: var(--primary); letter-spacing: .03em;">
                    Jumlah Dosen Aktif : <?= (int) $totalAktif ?> Akun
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
                    <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap py-3">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="checkAll">
                            <label class="form-check-label" for="checkAll">Pilih Semua</label>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <!-- Export Excel -->
                            <a href="<?= htmlspecialchars($exportUrl) ?>" class="btn btn-outline-success d-inline-flex align-items-center gap-2" style="font-size: 14px;" title="Export data diri dosen ke Excel">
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
                                        <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-bs-toggle="modal" data-bs-target="#modalImportExcel">
                                            <i class="fa-solid fa-file-arrow-up text-success"></i> Import Excel
                                        </a>
                                    </li>
                                </ul>
                            </div>

                            <button type="button" class="btn btn-sidang-outline" id="btnBukaAturKuota" style="font-size: 14px;">
                                <i class="bi bi-sliders me-1"></i> Atur Kuota
                            </button>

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
                                <p class="mt-3 mb-3 text-muted">Belum ada data dosen.</p>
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
                                <table class="table tbl-sidang account-management-table account-management-table--dosen table-hover align-middle mb-0">
                                    <thead>
                                    <tr>
                                        <th class="py-2 text-center" scope="col" style="width: 44px;"></th>
                                        <?php foreach ($columns as $label): ?>
                                            <th class="py-2" scope="col"><?= htmlspecialchars($label) ?></th>
                                        <?php endforeach; ?>
                                        <th class="py-2 text-center" scope="col" style="width: 76px;">Detail</th>
                                        <th class="py-2 text-center" scope="col" style="width: 88px;">Aksi</th>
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
                                                       aria-label="Pilih dosen">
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
                                                    <?php elseif ($key === 'kuota_bimbingan'): ?>
                                                        <?php
                                                        $aktifBimbingan = (int) ($row['jumlah_bimbingan_aktif'] ?? 0);
                                                        $maksKuota      = (int) ($row['kuota_bimbingan'] ?? 10);
                                                        $penuh          = $maksKuota > 0 && $aktifBimbingan >= $maksKuota;
                                                        ?>
                                                        <span class="badge rounded-pill <?= $penuh ? 'bg-warning-subtle text-warning-emphasis' : 'bg-primary-subtle text-primary' ?> fw-semibold px-2 py-1">
                                                            <?= $aktifBimbingan ?> / <?= $maksKuota ?> Mahasiswa
                                                        </span>
                                                    <?php elseif (isset($subText[$key])): ?>
                                                        <div class="cell-ellipsis" title="<?= htmlspecialchars($cell) ?>"><?= htmlspecialchars($cell) ?></div>
                                                        <div class="cell-sub cell-ellipsis"><?= htmlspecialchars($subText[$key]['prefix'] . $row[$subText[$key]['key']]) ?></div>
                                                    <?php else: ?>
                                                        <div class="cell-ellipsis" title="<?= htmlspecialchars($cell) ?>"><?= htmlspecialchars($cell) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>

                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-lihat btn-sm account-table-action"
                                                        title="Lihat detail dosen" aria-label="Lihat detail dosen"
                                                        data-mode="detail" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                    <i class="bi bi-eye-fill" aria-hidden="true"></i>
                                                </button>
                                            </td>
                                            <td class="py-2 text-center">
                                                <div class="d-inline-flex justify-content-center gap-1">
                                                    <button type="button" class="btn btn-sidang-outline btn-sm account-table-action"
                                                            title="Edit dosen" aria-label="Edit dosen"
                                                            data-mode="edit" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-hapus btn-sm account-table-action js-delete-btn"
                                                            title="Hapus dosen" aria-label="Hapus dosen"
                                                            data-bs-toggle="modal" data-bs-target="#modalHapusDosen">
                                                        <i class="bi bi-trash" aria-hidden="true"></i>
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

    <!-- Modal Import Excel Dosen -->
    <div class="modal fade" id="modalImportExcel" tabindex="-1" aria-labelledby="modalImportExcelLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="modalImportExcelLabel">
                        <i class="fa-solid fa-file-excel text-success me-2"></i> Import Excel Data Dosen
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form action="<?= BASE_URL ?>/<?= $slug ?>/import" method="POST" enctype="multipart/form-data">
                    <div class="modal-body p-4">
                        <p class="text-secondary small mb-3">
                            Unggah file Excel (<strong>.xls</strong>) atau <strong>.csv</strong> sesuai template. Sistem akan otomatis menyimpan data diri dan <strong>membuatkan akun login dosen</strong> secara otomatis.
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
                            <label for="file_excel_dosen" class="form-label fw-semibold small">Pilih File (.xls / .csv)</label>
                            <input type="file" class="form-control" id="file_excel_dosen" name="file_excel" accept=".xls,.csv" required>
                            <div class="form-text small text-muted">
                                <i class="fa-solid fa-circle-info me-1"></i> Username & Password login awal otomatis di-set menggunakan NIP masing-masing.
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

    <!-- Modal Konfirmasi Ubah Status Dosen -->
    <div class="modal fade" id="modalKonfirmasiStatusDosen" tabindex="-1" aria-labelledby="modalKonfirmasiStatusDosenLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                <form id="formUbahStatusBulk" action="<?= BASE_URL ?>/<?= $slug ?>/status/update" method="POST">
                    <input type="hidden" name="status" id="bulkStatusInput" value="">
                    <div id="bulkStatusIdsContainer"></div>

                    <div class="modal-header px-4 py-3 border-0" style="background-color: var(--primary);">
                        <h5 class="modal-title fw-semibold text-white mb-0" id="modalKonfirmasiStatusDosenLabel">Konfirmasi</h5>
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

    <!-- Modal Konfirmasi Hapus Akun Dosen -->
    <div class="modal fade" id="modalHapusDosen" tabindex="-1" aria-labelledby="modalHapusDosenLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                <form id="formHapusDosen" action="" method="POST">
                    <div class="modal-header px-4 py-3 border-0" style="background-color: var(--primary);">
                        <h5 class="modal-title fw-semibold text-white mb-0" id="modalHapusDosenLabel">Konfirmasi</h5>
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
                                    Apakah Anda yakin ingin menghapus akun <span id="hapusNamaDosen" class="fw-semibold">dosen</span> (<span id="hapusNipDosen">NIP: -</span>)?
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

    <!-- Modal Konfirmasi Simpan Edit Akun Dosen -->
    <div class="modal fade" id="modalKonfirmasiEditDosen" tabindex="-1" aria-labelledby="modalKonfirmasiEditDosenLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                <div class="modal-header px-4 py-3 border-0" style="background-color: var(--primary);">
                    <h5 class="modal-title fw-semibold text-white mb-0" id="modalKonfirmasiEditDosenLabel">Konfirmasi</h5>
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
                                Apakah Anda yakin ingin menyimpan perubahan data akun <span id="editNamaDosen" class="fw-semibold">dosen</span> (<span id="editNipDosen">NIP: -</span>)?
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

    <!-- Modal Atur Kuota Bimbingan Dosen (Massal / Terpilih) -->
    <div class="modal fade" id="modalAturKuotaDosen" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header px-4 py-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width: 8px; height: 28px; background-color: var(--primary); border-radius: 4px;"></div>
                        <div>
                            <h5 class="fw-bold mb-0" style="color: var(--primary);">Atur Kuota Bimbingan Dosen</h5>
                            <small style="font-size: 0.72rem; color: var(--color-text-desc);">Tetapkan batas maksimal mahasiswa bimbingan</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formAturKuotaDosen" action="<?= BASE_URL ?>/<?= $slug ?>/kuota/update" method="POST">
                    <div class="modal-body p-4">
                        <p class="small mb-3" id="bulkKuotaMessage"></p>
                        <div id="bulkKuotaIdsContainer"></div>

                        <div id="bulkKuotaInputGroup">
                            <label class="form-label fw-semibold small" for="bulkKuotaInput">
                                Jumlah Kuota Bimbingan <span class="text-danger">*</span>
                            </label>
                            <input type="number" id="bulkKuotaInput" name="kuota_bimbingan"
                                   class="form-control form-control-custom" min="0" max="1000" value="10" required>
                        </div>
                    </div>
                    <div class="modal-footer px-4 py-2 bg-light border-top">
                        <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal" id="btnBulkKuotaCancel">Batal</button>
                        <button type="submit" class="btn btn-sidang px-4" id="btnBulkKuotaSubmit">Simpan Kuota</button>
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

            // ---------- Ubah Status Massal dengan Konfirmasi ----------
            var bulkModalEl = document.getElementById('modalKonfirmasiStatusDosen');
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
                            bulkMessage.textContent = 'Belum ada dosen yang dipilih.';
                            bulkSubtext.textContent = 'Pilih minimal satu dosen terlebih dahulu sebelum mengubah status.';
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
                            + checkedBoxes.length + ' akun dosen</strong> menjadi <strong>' + statusText + '</strong>?';
                        bulkSubtext.textContent = 'Status akun dosen yang dipilih akan segera diperbarui.';

                        var maxPreview = 5;
                        checkedBoxes.slice(0, maxPreview).forEach(function (cb) {
                            var tr = cb.closest('tr');
                            var row = tr && tr.dataset.row ? JSON.parse(tr.dataset.row) : {};
                            var li = document.createElement('li');
                            li.className = 'list-group-item d-flex justify-content-between align-items-center py-2';
                            var nameSpan = document.createElement('span');
                            nameSpan.className = 'fw-semibold text-truncate me-2';
                            nameSpan.textContent = row.nama || ('ID #' + cb.value);
                            var nipSpan = document.createElement('small');
                            nipSpan.className = 'text-muted text-nowrap';
                            nipSpan.textContent = row.nip ? ('NIP: ' + row.nip) : '';
                            li.appendChild(nameSpan);
                            li.appendChild(nipSpan);
                            bulkPreviewList.appendChild(li);
                        });

                        if (checkedBoxes.length > maxPreview) {
                            var moreLi = document.createElement('li');
                            moreLi.className = 'list-group-item text-muted text-center py-2';
                            moreLi.textContent = 'dan ' + (checkedBoxes.length - maxPreview) + ' dosen lainnya...';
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

            // ---------- Atur Kuota Bimbingan Massal ----------
            var btnBukaAturKuota      = document.getElementById('btnBukaAturKuota');
            var modalAturKuotaEl      = document.getElementById('modalAturKuotaDosen');
            if (btnBukaAturKuota && modalAturKuotaEl) {
                var bulkKuotaIdsContainer = document.getElementById('bulkKuotaIdsContainer');
                var bulkKuotaMessage      = document.getElementById('bulkKuotaMessage');
                var bulkKuotaInputGroup   = document.getElementById('bulkKuotaInputGroup');
                var bulkKuotaInput        = document.getElementById('bulkKuotaInput');
                var btnBulkKuotaSubmit    = document.getElementById('btnBulkKuotaSubmit');
                var btnBulkKuotaCancel    = document.getElementById('btnBulkKuotaCancel');

                btnBukaAturKuota.addEventListener('click', function () {
                    var checkedBoxes = Array.prototype.slice.call(document.querySelectorAll('.row-check:checked'));
                    bulkKuotaIdsContainer.innerHTML = '';

                    if (checkedBoxes.length === 0) {
                        bulkKuotaMessage.textContent = 'Pilih minimal satu dosen terlebih dahulu menggunakan kotak centang di tabel.';
                        bulkKuotaInputGroup.classList.add('d-none');
                        btnBulkKuotaSubmit.classList.add('d-none');
                        btnBulkKuotaCancel.textContent = 'Tutup';
                    } else {
                        checkedBoxes.forEach(function (cb) {
                            var hidden = document.createElement('input');
                            hidden.type = 'hidden';
                            hidden.name = 'ids[]';
                            hidden.value = cb.value;
                            bulkKuotaIdsContainer.appendChild(hidden);
                        });
                        if (checkedBoxes.length === 1) {
                            var tr  = checkedBoxes[0].closest('tr');
                            var row = tr && tr.dataset.row ? JSON.parse(tr.dataset.row) : {};
                            bulkKuotaInput.value = row.kuota_bimbingan !== undefined ? row.kuota_bimbingan : 10;
                        } else {
                            bulkKuotaInput.value = 10;
                        }
                        bulkKuotaMessage.textContent = 'Tetapkan kuota bimbingan untuk ' + checkedBoxes.length + ' dosen terpilih.';
                        bulkKuotaInputGroup.classList.remove('d-none');
                        btnBulkKuotaSubmit.classList.remove('d-none');
                        btnBulkKuotaCancel.textContent = 'Batal';
                    }

                    if (window.bootstrap && window.bootstrap.Modal) {
                        window.bootstrap.Modal.getOrCreateInstance(modalAturKuotaEl).show();
                    }
                });
            }

            // ---------- Modal Konfirmasi Hapus Akun ----------
            var deleteModalEl = document.getElementById('modalHapusDosen');
            var formHapus     = document.getElementById('formHapusDosen');
            var namaHapus     = document.getElementById('hapusNamaDosen');
            var nipHapus      = document.getElementById('hapusNipDosen');

            function populateDeleteModal(row) {
                if (!deleteModalEl || !row) return;
                formHapus.action = baseUrl + '/<?= $slug ?>/' + encodeURIComponent(row.id) + '/delete';
                namaHapus.textContent = row.nama || ('ID #' + row.id);
                nipHapus.textContent  = 'NIP: ' + (row.nip || '-');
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
                var editConfirmModalEl   = document.getElementById('modalKonfirmasiEditDosen');
                var editNamaLabel        = document.getElementById('editNamaDosen');
                var editNipLabel         = document.getElementById('editNipDosen');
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
                        var nipInput  = editForm.querySelector('[name="nip"]');
                        if (editNamaLabel) editNamaLabel.textContent = (namaInput && namaInput.value.trim()) || (activeFormRow && activeFormRow.nama) || 'dosen';
                        if (editNipLabel)  editNipLabel.textContent  = 'NIP: ' + ((nipInput && nipInput.value.trim()) || (activeFormRow && activeFormRow.nip) || '-');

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
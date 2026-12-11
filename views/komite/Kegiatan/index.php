<?php
// ====================================================================
// PENGATURAN HALAMAN INI -- ubah 3 baris pertama sesuai halamanmu
// ====================================================================
$slug      = 'komite/kegiatan';
$modalName = 'Kegiatan';
$up        = '../..';              // views/komite/kegiatan/ -> views/

// data dari controller (kunci 'rows')
$rows = $rows ?? [];

// data tambahan khusus halaman Kegiatan
$totalKegiatan    = $totalKegiatan    ?? 0;      // kartu "Total Kegiatan"
$totalAktif       = $totalAktif       ?? 0;      // kartu "Kegiatan Aktif"
$kegiatanSaatIni  = $kegiatanSaatIni  ?? '-';    // kartu "Kegiatan Saat Ini" (nama kegiatan yang berlangsung)
$kegiatanKalender = $kegiatanKalender ?? $rows; // SEMUA kegiatan (tanpa pagination) untuk kalender

// ====================================================================
// KONFIGURASI HALAMAN -- ubah untuk tiap halaman
// ====================================================================

// Kolom tabel:  'kunci_kolom_db' => 'Judul Kolom'
$columns = [
        'nama_kegiatan' => 'Nama Kegiatan',
        'mulai'         => 'Mulai',
        'selesai'       => 'Selesai',
        'status'        => 'Status',
];

// Kunci data yang dikirim ke modal form saat klik Edit / Lihat Detail.
// Atribut name pada input di form.php harus sama dengan kunci ini.
// (deskripsi tidak tampil di tabel, tapi dibutuhkan form)
$formFields = array_merge(array_keys($columns), ['deskripsi']);

// Pilihan urutan:  'kunci' => 'Label'
// Kunci harus sama dengan $orderMap di model. Kosongkan ([]) untuk menyembunyikan dropdown urutan.
$sortOptions = [];

$searchPlaceholder = 'Cari nama kegiatan...';
$itemLabel         = 'kegiatan';   // dipakai di teks "Menampilkan 1 - 10 dari 25 kegiatan"

$modalFormId = 'modalForm' . $modalName;

// ====================================================================
// DATA DARI CONTROLLER (semua punya nilai bawaan yang aman)
// ====================================================================
$search      = $search ?? '';
$sort        = $sort   ?? '';
$total       = (int) ($total       ?? count($rows));
$perPage     = (int) ($perPage     ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages  = (int) ($totalPages  ?? 1);
$flash       = $flash ?? null;   // ['type' => 'success|danger|warning', 'message' => '...']

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to   = $total > 0 ? $from + count($rows) - 1 : 0;

// URL halaman pagination, sudah di-escape untuk dipakai di atribut href
$pageUrl = fn($p) => htmlspecialchars(
        BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $p, 'q' => $search, 'sort' => $sort])
);

$firstKey     = array_key_first($columns);
$currentLabel = $sortOptions[$sort] ?? 'Urutkan';

// "2026-07-17" -> "17 Juli 2026"
if (!function_exists('tglIndo')) {
    function tglIndo($tanggal)
    {
        $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $t = strtotime((string) $tanggal);
        if (!$t) return '';
        return date('j', $t) . ' ' . $bulan[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    }
}

// data kalender: hanya kunci yang dibutuhkan kalender & modal
$kalenderData = array_map(function ($k) use ($formFields) {
    return array_intersect_key($k, array_flip(array_merge(['id'], $formFields)));
}, array_values($kegiatanKalender));

require_once __DIR__ . '/' . $up . '/layout/header.php';

// form.php (modal) dimuat hanya kalau filenya ada, supaya halaman tidak error saat form belum dibuat
$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

    <div class="d-flex flex-column gap-4">

        <div class="d-flex flex-column gap-1">
            <?php /* UBAH MANUAL: judul dan subjudul halaman */ ?>
            <h3 class="mb-0 fw-bold">Manajemen Kegiatan</h3>
            <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>

        <?php if (!empty($flash['message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">

            <!-- ===================== KARTU STATISTIK ===================== -->
            <div class="row g-3 mb-1">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm stat-card h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-label">Total Kegiatan</div>
                                    <div class="stat-value"><?= (int) $totalKegiatan ?></div>
                                </div>
                                <div class="stat-icon"><i class="bi bi-clock"></i></div>
                            </div>
                            <div class="stat-desc mt-2">Tahapan akademik terdaftar</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm stat-card h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-label">Kegiatan Aktif</div>
                                    <div class="stat-value"><?= (int) $totalAktif ?></div>
                                </div>
                                <div class="stat-icon"><i class="bi bi-play-circle"></i></div>
                            </div>
                            <div class="stat-desc mt-2">Sedang berjalan saat ini</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm stat-card h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="overflow-hidden">
                                    <div class="stat-label">Kegiatan Saat Ini</div>
                                    <div class="stat-value text-truncate" title="<?= htmlspecialchars($kegiatanSaatIni) ?>"><?= htmlspecialchars($kegiatanSaatIni) ?></div>
                                </div>
                                <div class="stat-icon"><i class="bi bi-calendar3"></i></div>
                            </div>
                            <div class="stat-desc mt-2">Tahap yang sedang berjalan</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-3">

                    <!-- ===================== SEARCH & SORT ===================== -->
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

                        <?php if (!empty($sortOptions)): ?>
                            <div class="dropdown sort-dropdown d-flex" style="width: 220px; max-width: 100%;">
                                <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">

                                <button type="button" class="form-select w-100 text-start d-flex align-items-center gap-2"
                                        style="border-color: var(--primary); border-radius: 8px; font-size: 14px;"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-sort-down text-muted"></i>
                                    <span class="text-truncate"><?= htmlspecialchars($currentLabel) ?></span>
                                </button>

                                <ul class="dropdown-menu w-100">
                                    <li><h6 class="dropdown-header">Urutkan berdasarkan</h6></li>
                                    <?php foreach ($sortOptions as $value => $label): ?>
                                        <li>
                                            <button type="button"
                                                    class="dropdown-item sort-item <?= $sort === $value ? 'is-selected' : '' ?>"
                                                    data-value="<?= htmlspecialchars($value) ?>">
                                                <?= htmlspecialchars($label) ?>
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </form>

                    <!-- ===================== PILIH SEMUA, UBAH STATUS & TOMBOL TAMBAH ===================== -->
                    <div class="d-flex justify-content-end align-items-center gap-2 flex-wrap pt-4 pb-3">
                        <div class="d-flex gap-2">  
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
                            <?php if ($search !== ''): ?>
                                <p class="mt-3 mb-3 text-muted">Tidak ada kegiatan yang cocok dengan "<?= htmlspecialchars($search) ?>".</p>
                                <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Hapus pencarian</a>
                            <?php else: ?>
                                <p class="mt-3 mb-3 text-muted">Belum ada data kegiatan.</p>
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
                                        <?php foreach ($columns as $index => $label): ?>
                                            <th class="py-2 <?= $index === 0 ? 'ps-3' : '' ?>"><?= htmlspecialchars($label) ?></th>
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

                                            

                                            <?php foreach ($columns as $key => $label): ?>
                                                <?php $cell = (string) ($row[$key] ?? ''); ?>
                                                <td class="py-2 <?= $key === $firstKey ? 'fw-semibold' : '' ?>">
                                                    <?php if ($key === 'status'): ?>
                                                        <?php /* UBAH MANUAL: tampilan khusus kolom status (badge) */ ?>
                                                        <?php if ($cell === 'berlangsung'): ?>
                                                            <span class="badge rounded-pill badge-berlangsung fw-semibold"><i class="bi bi-circle-fill" style="font-size: .45rem;"></i> Berlangsung</span>
                                                        <?php elseif ($cell === 'selesai'): ?>
                                                            <span class="badge rounded-pill badge-aktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .45rem;"></i> Selesai</span>
                                                        <?php else: ?>
                                                            <span class="badge rounded-pill badge-draft fw-semibold"><i class="bi bi-circle-fill" style="font-size: .45rem;"></i> Terjadwal</span>
                                                        <?php endif; ?>
                                                    <?php elseif ($key === 'mulai' || $key === 'selesai'): ?>
                                                        <?= htmlspecialchars(tglIndo($cell)) ?>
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
                                                        data-bs-toggle="modal" data-bs-target="#modalKonfirmasiHapus">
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

            <!-- ===================== KALENDER AKADEMIK ===================== -->
            <div class="card border-0 shadow-sm mt-3">
                <div class="card-body p-3">
                    <div class="d-flex flex-column gap-1 mb-3">
                        <h5 class="mb-0 fw-bold" style="color: var(--primary); font-size: 1rem;">Kalender Akademik</h5>
                        <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-lg-8">
                            <div class="border rounded p-3">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <button type="button" class="btn btn-link p-0 text-decoration-none" style="color: var(--primary);" id="calPrev" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></button>
                                        <span class="fw-bold" id="calTitle"></span>
                                        <button type="button" class="btn btn-link p-0 text-decoration-none" style="color: var(--primary);" id="calNext" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></button>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 small">
                                        <i class="bi bi-palette-fill" style="color: var(--primary);"></i>
                                        <strong>Warna per kegiatan</strong>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <div class="cal-grid" id="calGrid" style="min-width: 520px;"></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-4">
                            <div class="border rounded p-3 h-100">
                                <h6 class="fw-bold text-uppercase mb-3" style="color: var(--primary); font-size: .85rem;">Jadwal Kegiatan</h6>
                                <div class="d-flex flex-column gap-3" id="calList"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- ===================== Confirmation Dialog ===================== -->
            <div class="modal fade" id="modalKonfirmasiHapus" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 overflow-hidden">
            <div class="modal-header text-white" style="background-color: #004684;">
                <h5 class="modal-title fw-semibold">Konfirmasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" 
                        style="filter: brightness(0) invert(1); opacity: 1;"></button>
            </div>
            <form id="formKonfirmasiHapus" action="" method="POST">
                <div class="modal-body p-4">
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" 
                             style="width: 48px; height: 48px; background-color: #E8F1FA; color: #004684;">
                            <i class="bi bi-exclamation-triangle fs-4"></i>
                        </div>
                        <div>
                            <p class="mb-1 fw-semibold fs-6 text-dark">Apakah Anda yakin ingin menghapus data kegiatan ini?</p>
                            <small class="text-muted">Anda tidak dapat membatalkan tindakan ini.</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 px-4 pb-4">
                    <button type="submit" class="btn text-white px-4" style="background-color: #004684;">YA</button>
                    <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">TIDAK</button>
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

            // ---------- dropdown urutan: ganti label lalu kirim form ----------
            document.querySelectorAll('.sort-dropdown').forEach(function (dropdown) {
                var input = dropdown.querySelector('input[name="sort"]');
                var label = dropdown.querySelector('button.form-select span');

                dropdown.querySelectorAll('.sort-item').forEach(function (item) {
                    item.addEventListener('click', function () {
                        input.value = item.dataset.value;
                        label.textContent = item.textContent.trim();

                        dropdown.querySelectorAll('.sort-item').forEach(function (i) {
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
                        // data baris ada di <tr> (tabel) atau di tombolnya sendiri (panel kalender)
                        var rowEl = (btn && btn.closest('tr')) || btn;
                        row = rowEl && rowEl.dataset.row ? JSON.parse(rowEl.dataset.row) : null;

                        if (row) {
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

                    // beri kesempatan form.php mengisi input khusus (mis. batas tanggal)
                    modalEl.dispatchEvent(new CustomEvent('form:filled', { detail: { mode: mode, row: row } }));
                });
            }

            // ---------- Kalender Akademik ----------
            var KEG     = <?= json_encode($kalenderData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            var BULAN   = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            var HARI    = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
            var activityColors = KEG.map(function (k, index) {
                var identity = String(k.id !== undefined && k.id !== null ? k.id : (k.nama_kegiatan || index));
                var hash = 0;
                for (var i = 0; i < identity.length; i++) {
                    hash = (hash * 31 + identity.charCodeAt(i)) % 360;
                }
                var hue = (hash + index * 137.508) % 360;
                return {
                    background: 'hsl(' + hue + ', 70%, 93%)',
                    border: 'hsl(' + hue + ', 75%, 45%)',
                    text: 'hsl(' + hue + ', 70%, 30%)'
                };
            });

            var grid  = document.getElementById('calGrid');
            var title = document.getElementById('calTitle');
            var list  = document.getElementById('calList');
            if (!grid) return;

            var view = new Date();
            view.setDate(1);

            function pad(n) { return (n < 10 ? '0' : '') + n; }
            function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
            function tglIndo(s) {
                var p = String(s).split('-');
                return parseInt(p[2], 10) + ' ' + BULAN[parseInt(p[1], 10) - 1].substr(0, 3) + ' ' + p[0];
            }
            function el(tag, cls, text) {
                var n = document.createElement(tag);
                if (cls) n.className = cls;
                if (text !== undefined) n.textContent = text;
                return n;
            }

            function render() {
                title.textContent = BULAN[view.getMonth()] + ' ' + view.getFullYear();
                grid.innerHTML = '';

                HARI.forEach(function (h, i) {
                    grid.appendChild(el('div', 'cal-head' + (i === 6 ? ' is-sun' : ''), h));
                });

                var offset = (view.getDay() + 6) % 7;
                var daysInMonth = new Date(view.getFullYear(), view.getMonth() + 1, 0).getDate();
                var totalCells = Math.ceil((offset + daysInMonth) / 7) * 7;
                var start  = new Date(view.getFullYear(), view.getMonth(), 1 - offset);
                var today  = ymd(new Date());

                for (var i = 0; i < totalCells; i++) {
                    var d   = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
                    var key = ymd(d);
                    var out = d.getMonth() !== view.getMonth();

                    var cell = el('div', 'cal-cell');
                    if (out) cell.classList.add('is-other');
                    if (d.getDay() === 0) cell.classList.add('is-sun');
                    if (key === today) cell.classList.add('is-today');

                    var num = el('div');
                    num.className = 'cal-num';
                    num.appendChild(el('span', '', String(d.getDate())));
                    if (key === today) num.appendChild(el('span', 'cal-today-badge', 'HARI INI'));
                    cell.appendChild(num);

                    var dayEvents = [];
                    KEG.forEach(function (k, idx) {
                        if (k.mulai <= key && key <= k.selesai) cell.classList.add('in-range');

                        var starts = k.mulai === key;
                        var ends = k.selesai === key;
                        if (starts || ends) {
                            dayEvents.push({
                                label: (starts && ends ? 'Mulai & selesai - ' : starts ? 'Mulai - ' : 'Selesai - ') + k.nama_kegiatan,
                                color: activityColors[idx]
                            });
                        }
                    });

                    dayEvents.slice(0, 2).forEach(function (event) {
                        var ev = el('span', 'cal-ev', event.label);
                        ev.title = event.label;
                        ev.style.backgroundColor = event.color.background;
                        ev.style.borderColor = event.color.border;
                        ev.style.color = event.color.text;
                        cell.appendChild(ev);
                    });
                    if (dayEvents.length > 2) {
                        var more = el('span', 'text-muted', '+' + (dayEvents.length - 2) + ' lainnya');
                        more.style.fontSize = '10px';
                        cell.appendChild(more);
                    }

                    grid.appendChild(cell);
                }

                renderList();
            }

            // panel kanan: kegiatan yang beririsan dengan bulan yang ditampilkan
            function renderList() {
                var first = ymd(new Date(view.getFullYear(), view.getMonth(), 1));
                var last  = ymd(new Date(view.getFullYear(), view.getMonth() + 1, 0));
                list.innerHTML = '';

                var shown = KEG.filter(function (k) { return k.mulai <= last && k.selesai >= first; });

                if (!shown.length) {
                    list.appendChild(el('p', 'small text-muted mb-0', 'Tidak ada kegiatan pada bulan ini.'));
                    return;
                }

                shown.forEach(function (k) {
                    var card = el('div', 'jadwal-card');
                    card.appendChild(el('div', 'fw-bold small mb-1', k.nama_kegiatan));
                    card.appendChild(el('div', 'small text-muted mb-2', k.deskripsi || ''));
                    card.appendChild(el('div', 'jadwal-range mb-2', tglIndo(k.mulai) + ' - ' + tglIndo(k.selesai)));

                    var btn = el('button', 'btn btn-sidang btn-sm w-100', 'Lihat Detail');
                    btn.type = 'button';
                    btn.dataset.mode     = 'detail';
                    btn.dataset.row      = JSON.stringify(k);
                    btn.dataset.bsToggle = 'modal';
                    btn.dataset.bsTarget = '#<?= $modalFormId ?>';
                    card.appendChild(btn);

                    list.appendChild(card);
                });
            }
                    // logic hapus
                    document.querySelectorAll('.btn-hapus').forEach(btn => {
                btn.addEventListener('click', function () {
                    const tr = this.closest('tr');
                    const rowData = JSON.parse(tr.getAttribute('data-row'));
                    
                    const formHapus = document.getElementById('formKonfirmasiHapus');
                    if (formHapus && rowData && rowData.id) {
                        formHapus.action = '<?= BASE_URL ?>/komite/kegiatan/' + encodeURIComponent(rowData.id) + '/delete';
                    }
                });
            });

            document.getElementById('calPrev').addEventListener('click', function () {
                view.setMonth(view.getMonth() - 1);
                render();
            });
            document.getElementById('calNext').addEventListener('click', function () {
                view.setMonth(view.getMonth() + 1);
                render();
            });

            render();
        })();
    </script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

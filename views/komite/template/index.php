<?php
// ====================================================================
// PENGATURAN HALAMAN INI -- ubah 3 baris pertama sesuai halamanmu
// ====================================================================
$slug      = 'komite';
$modalName = 'Komite';
$up        = '../..';                 // dari folder view ke views/:  '..' (views/xxx/)  atau  '../..' (views/xxx/yyy/)
 
// ---- DATA DUMMY (hapus 2 baris ini kalau controller sudah mengirim data) ----
$dummyRows = [
    ['id' => '00000000-0000-0000-0000-000000000001', 'name' => 'Contoh Data 1'],
];
$rows = $rows ?? $dummyRows;       // data dari controller; kalau kuncinya lain: $rows = $mahasiswa ?? $dummyRows;
 
// ====================================================================
// KONFIGURASI HALAMAN -- ubah untuk tiap halaman
// ====================================================================
 
// Kolom tabel:  'kunci_kolom_db' => 'Judul Kolom'
$columns = [
    'name' => 'Nama',
];
 
// Kunci data yang dikirim ke modal form saat klik Edit / Lihat.
// Atribut name pada input di form.php harus sama dengan kunci ini.
// Contoh menambah field yang tidak tampil di tabel:
// $formFields = array_merge(array_keys($columns), ['no_hp', 'ortu_nama']);
$formFields = array_keys($columns);
 
// Pilihan urutan:  'kunci' => 'Label'
// Kunci harus sama dengan $orderMap di model. Kosongkan ([]) untuk menyembunyikan dropdown urutan.
$sortOptions = [
    'name_asc'  => 'Nama (A-Z)',
    'name_desc' => 'Nama (Z-A)',
];
 
$searchPlaceholder = 'Cari data...';
$itemLabel         = 'data';   // dipakai di teks "Menampilkan 1 - 10 dari 25 data"
 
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
 
require_once __DIR__ . '/' . $up . '/layout/header.php';
 
// form.php (modal) dimuat hanya kalau filenya ada, supaya halaman tidak error saat form belum dibuat
$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>
 
<div class="d-flex flex-column gap-2"> 
    <div class="d-flex flex-column gap-1">
        <?php /* UBAH MANUAL: judul dan subjudul halaman */ ?>
        <h3 class="mb-0 fw-bold">Pengajuan Proposal &amp; Pembimbing</h3>
        <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
    </div>
 
    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show mb-0" role="alert">
            <?= htmlspecialchars($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
 
    <div id="content" style="font-size: 14px;">
 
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
 
                <!-- ===================== TOMBOL TAMBAH ===================== -->
                <div class="d-flex justify-content-end align-items-center gap-2 flex-wrap py-3">
                    <button type="button" class="btn btn-sidang" style="font-size: 14px;"
                            data-mode="add" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                        <i class="bi bi-plus"></i> Tambah Data
                    </button>
                </div>
 
                <?php if (empty($rows)): ?>
 
                    <!-- ===================== DATA KOSONG ===================== -->
                    <div class="text-center p-5 border rounded">
                        <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                        <?php if ($search !== ''): ?>
                            <p class="mt-3 mb-3 text-muted">Tidak ada data yang cocok dengan "<?= htmlspecialchars($search) ?>".</p>
                            <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Hapus pencarian</a>
                        <?php else: ?>
                            <p class="mt-3 mb-3 text-muted">Belum ada data.</p>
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
 
                                        <?php foreach ($columns as $key => $label): ?>
                                            <?php $cell = (string) ($row[$key] ?? ''); ?>
                                            <td class="py-2 <?= $key === $firstKey ? 'fw-semibold' : '' ?>">
                                                <div class="cell-ellipsis" title="<?= htmlspecialchars($cell) ?>"><?= htmlspecialchars($cell) ?></div>
                                            </td>
                                        <?php endforeach; ?>
 
                                        <td class="py-2 text-center">
                                            <button type="button" class="btn btn-lihat btn-sm px-3"
                                                    data-mode="detail" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                <i class="bi bi-eye-fill"></i> Lihat
                                            </button>
                                        </td>
                                        <td class="py-2 text-center">
                                            <button type="button" class="btn btn-sidang btn-sm px-4"
                                                    data-mode="edit" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                Edit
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
 
<script>
(function () {
    var baseUrl = '<?= BASE_URL ?>';
 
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
 
            form.reset();
 
            if (mode === 'add') {
                form.action = baseUrl + '/<?= $slug ?>/store';
            } else {
                var row = JSON.parse(btn.closest('tr').dataset.row);
 
                Object.keys(row).forEach(function (key) {
                    var field = form.querySelector('[name="' + key + '"]');
                    if (field) field.value = (row[key] === null ? '' : row[key]);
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
        });
    }
})();
</script>
 
<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
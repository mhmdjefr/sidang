<?php
// views/komite/pendaftaranPembahasan/index.php
// ====================================================================
// PENGATURAN HALAMAN INI
// ====================================================================
$slug      = 'komite/pendaftaran-pembahasan';   // URL halaman (nama controller dalam kebab-case)
$modalName = 'PendaftaranPembahasan';
$up        = '../..';                           // views/komite/pendaftaranPembahasan/ -> views/

// data dari controller (kunci 'rows')
$rows = $rows ?? [];

// ====================================================================
// KONFIGURASI HALAMAN
// ====================================================================

// Kolom tabel:  'kunci_data' => 'Judul Kolom'
// (kolom "Detail" ditambahkan otomatis di akhir)
$columns = [
        'mahasiswa' => 'Mahasiswa',
        'tanggal'   => 'Tanggal',
        'judul'     => 'Topik/Judul',        
];

$widths = [
    'check'     => 4,
    'mahasiswa' => 24,
    'tanggal'   => 14,
    'judul'     => 36,            
];

$mahasiswaCell = function ($row) {
    if (($row['tipe'] ?? 'individu') === 'kelompok') {
        return [$row['nama_kelompok'] ?? '', 'Ketua: ' . ($row['mahasiswa'] ?? '')];
    }
    return [$row['mahasiswa'] ?? '', 'NIM: ' . ($row['nim'] ?? '')];
};

// Baris kedua (kecil) di bawah sebuah kolom:  Mahasiswa -> "NIM: ..."
$subText = [
    'mahasiswa' => ['key' => 'nim', 'prefix' => 'NIM: '],
];

// Kunci data yang dikirim ke modal Detail saat klik "Lihat".
// Harus sama dengan kunci yang dibaca form.php (data-field / daftar anggota, dosen, referensi).
$detailFields = [
        'mahasiswa', 'nim', 'tanggal', 'judul',
        'topik_dosen', 'sub_judul', 'abstrak', 'studi_kasus',
        'anggota', 'dosen', 'referensi',
];

// Pilihan urutan:  'kunci' => 'Label'  (kunci harus sama dengan $sorts di model)
$sortOptions = [
        'tanggal_desc'   => 'Tanggal (Terbaru)',
        'tanggal_asc'    => 'Tanggal (Terlama)',
        'mahasiswa_asc'  => 'Mahasiswa (A-Z)',
        'mahasiswa_desc' => 'Mahasiswa (Z-A)',
];

$searchPlaceholder = 'Cari mahasiswa, NIM, topik, atau judul...';
$itemLabel         = 'pendaftaran';   // dipakai di teks "Menampilkan 1 - 10 dari 25 pendaftaran"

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

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to   = $total > 0 ? $from + count($rows) - 1 : 0;

// URL halaman pagination, sudah di-escape untuk dipakai di atribut href
$pageUrl = fn($p) => htmlspecialchars(
        BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $p, 'q' => $search, 'sort' => $sort])
);

// '2026-07-17' -> '17 Juli 2026'
$bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
          'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$formatTanggal = function ($date) use ($bulan) {
    $time = $date ? strtotime($date) : false;
    return $time ? date('j', $time) . ' ' . $bulan[(int) date('n', $time)] . ' ' . date('Y', $time) : '-';
};

$firstKey     = array_key_first($columns);
$currentLabel = $sortOptions[$sort] ?? 'Urutkan';

require_once __DIR__ . '/' . $up . '/layout/header.php';

// form.php (modal Detail) dimuat hanya kalau filenya ada
$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Pengajuan Topik Skripsi & Pembimbing</h3>
            <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>

        <div id="content" class="main-content">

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

                    <!-- ===================== PILIH SEMUA ===================== -->
                    <div class="d-flex justify-content-between align-items-center pt-4 pb-3">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="checkAll">
                            <label class="form-check-label" for="checkAll">Pilih Semua</label>
                        </div>

                        <div class="d-flex gap-4 w-25 justify-content-end">
                            <button type="button" class="btn w-25" 
                            style="font-size: 14px;color: #fff !important; background-color: var(--danger) !important; border-color: var(--danger) !important;" data-bs-target="#">
                                Tolak
                            </button>                            
                            <button type="button" class="btn w-25" 
                            style="font-size: 14px;color: #fff !important; background-color: var(--success) !important; border-color: var(--success) !important;" data-bs-target="#">
                                Terima
                            </button>
                        </div>                        
                    </div>

                    <?php if (empty($rows)): ?>

                        <!-- ===================== DATA KOSONG ===================== -->
                        <div class="text-center p-5 border rounded">
                            <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                            <?php if ($search !== ''): ?>
                                <p class="mt-3 mb-3 text-muted">Tidak ada <?= htmlspecialchars($itemLabel) ?> yang cocok dengan "<?= htmlspecialchars($search) ?>".</p>
                                <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Hapus pencarian</a>
                            <?php else: ?>
                                <p class="mt-3 mb-0 text-muted">Belum ada <?= htmlspecialchars($itemLabel) ?>.</p>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>

                        <!-- ===================== TABEL ===================== -->
                        <div class="border rounded overflow-hidden">
                            <div class="table-responsive">
                                <table class="table tbl-sidang table-hover align-middle mb-0">                                   
                                    <thead>
                                    <tr>
                                        <th class="py-2" style="width: <?= $widths['check'] ?>%;"></th>
                                        <?php foreach ($columns as $key => $label): ?>
                                            <th class="py-2" style="width: <?= $widths[$key] ?? 0 ?>%;">
                                                <?= htmlspecialchars($label) ?>
                                            </th>
                                        <?php endforeach; ?>
                                        <th class="py-2 text-center" style="width: 10%;">Aksi</th>
                                    </tr>
                                    </thead>

                                    <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <tr>
 
                                            <td class="py-2">
                                                <input class="form-check-input row-check" type="checkbox" name="ids[]" value="<?= htmlspecialchars($row['id']) ?>">
                                            </td>
 
                                            <?php foreach ($columns as $key => $label): ?>
                                                <?php $cell = (string) ($row[$key] ?? ''); ?>
                                                <td class="py-2 <?= $key === $firstKey ? 'fw-semibold' : '' ?>">
                                                    <?php if ($key === 'tanggal'): ?>
                                                        <div class="text-nowrap"><?= htmlspecialchars($formatTanggal($cell)) ?></div>
                                                    <?php elseif ($key === 'mahasiswa'): ?>
                                                        <?php [$main, $sub] = $mahasiswaCell($row); ?>
                                                        <div class="cell-ellipsis" title="<?= htmlspecialchars($main) ?>"><?= htmlspecialchars($main) ?></div>
                                                        <div class="cell-sub cell-ellipsis"><?= htmlspecialchars($sub) ?></div>
                                                    <?php else: ?>
                                                        <div class="cell-ellipsis" title="<?= htmlspecialchars($cell) ?>"><?= htmlspecialchars($cell) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>
 
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-lihat btn-sm px-3"
                                                        data-bs-toggle="modal" data-bs-target="#<?= $modalFormId . '-' . htmlspecialchars($row['id']) ?>">
                                                    <i class="bi bi-eye-fill"></i> Lihat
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
        })();
    </script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
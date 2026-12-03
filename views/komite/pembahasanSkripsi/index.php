<?php
// views/komite/pembahasanSkripsi/index.php
// ====================================================================
// PENGATURAN HALAMAN INI
// ====================================================================
$slug      = 'komite/pembahasan-skripsi';   // URL halaman (nama controller dalam kebab-case)
$modalName = 'PembahasanSkripsi';
$up        = '../..';                       // views/komite/pembahasanSkripsi/ -> views/

// data dari controller (kunci 'rows' dan 'topikDosenList')
$rows           = $rows ?? [];
$topikDosenList = $topikDosenList ?? [];

// ====================================================================
// KONFIGURASI HALAMAN
// ====================================================================

// Kolom tabel:  'kunci_data' => 'Judul Kolom'
$columns = [
    'mahasiswa' => 'Mahasiswa',    
    'judul'     => 'Topik/Judul',
    'dosen'     => 'Dosen Pembimbing',
];

$widths = [
    'mahasiswa' => 20,
    'dosen'     => 20,
    'judul'     => 20,
];

// Isi sel Mahasiswa: [teks utama, teks kecil di bawahnya]
$mahasiswaCell = function ($row) {
    if (($row['tipe'] ?? 'individu') === 'kelompok') {
        $jumlahAnggota = count($row['anggota'] ?? []);
        return [$row['nama_kelompok'] ?? '', $jumlahAnggota . ' mahasiswa'];
    }
    return [$row['mahasiswa'] ?? '', 'NIM: ' . ($row['nim'] ?? '')];
};

// Pilihan filter tipe:  'nilai' => 'Label'  (nilai dibaca model lewat $_GET['filter'])
$filterOptions = [
    ''         => 'Semua Tipe',
    'individu' => 'Skripsi Individu',
    'kelompok' => 'Skripsi Berkelompok',
];

$searchPlaceholder = 'Cari mahasiswa, NIM, kelompok, topik, atau judul...';
$itemLabel         = 'pembahasan skripsi';   // dipakai di teks "Menampilkan 1 - 10 dari 25 pembahasan skripsi"

// Awalan id modal. Modal per baris: "<awalan>-Detail-<id>" dan "<awalan>-Edit-<id>" (dibuat di form.php)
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
$flash       = $flash ?? null;

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to   = $total > 0 ? $from + count($rows) - 1 : 0;

// URL halaman pagination, sudah di-escape untuk dipakai di atribut href
$pageUrl = fn($p) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $p, 'q' => $search, 'filter' => $filter])
);

// '2026-07-17' -> '17 Juli 2026'
$bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
          'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$formatTanggal = function ($date) use ($bulan) {
    $time = $date ? strtotime($date) : false;
    return $time ? date('j', $time) . ' ' . $bulan[(int) date('n', $time)] . ' ' . date('Y', $time) : '-';
};

$firstKey           = array_key_first($columns);
$currentFilterLabel = $filterOptions[$filter] ?? 'Filter Tipe';

require_once __DIR__ . '/' . $up . '/layout/header.php';

// form.php (modal Detail & Edit per baris) dimuat hanya kalau filenya ada
$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Data Pembahasan Skripsi Mahasiswa</h3>
            <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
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
                            <div class="dropdown sort-dropdown d-flex" style="width: 220px; max-width: 100%;">
                                <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">

                                <button type="button" class="form-select w-100 text-start d-flex align-items-center gap-2"
                                        style="border-color: var(--primary); border-radius: 8px; font-size: 14px;"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-funnel text-muted"></i>
                                    <span class="text-truncate"><?= htmlspecialchars($currentFilterLabel) ?></span>
                                </button>

                                <ul class="dropdown-menu w-100">
                                    <li><h6 class="dropdown-header">Filter berdasarkan tipe</h6></li>
                                    <?php foreach ($filterOptions as $value => $label): ?>
                                        <li>
                                            <button type="button"
                                                    class="dropdown-item sort-item <?= $filter === (string) $value ? 'is-selected' : '' ?>"
                                                    data-value="<?= htmlspecialchars((string) $value) ?>">
                                                <?= htmlspecialchars($label) ?>
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </form>

                    <?php if (empty($rows)): ?>

                        <!-- ===================== DATA KOSONG ===================== -->
                        <div class="text-center p-5 border rounded">
                            <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                            <?php if ($search !== '' || $filter !== ''): ?>
                                <p class="mt-3 mb-3 text-muted">Tidak ada <?= htmlspecialchars($itemLabel) ?> yang cocok dengan pencarian/filter.</p>
                                <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Reset filter</a>
                            <?php else: ?>
                                <p class="mt-3 mb-0 text-muted">Belum ada <?= htmlspecialchars($itemLabel) ?> yang diterima.</p>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>

                        <!-- ===================== TABEL ===================== -->
                        <div class="border rounded overflow-hidden">
                            <div class="table-responsive">
                                <table class="table tbl-sidang table-hover align-middle mb-0">
                                    <thead>
                                    <tr>
                                        <?php foreach ($columns as $key => $label): ?>
                                            <th class="py-2" style="width: <?= $widths[$key] ?? 0 ?>%;">
                                                <?= htmlspecialchars($label) ?>
                                            </th>
                                        <?php endforeach; ?>
                                        <th class="py-2 text-center">Proposal</th>
                                        <th class="py-2 text-center">Skripsi</th>
                                        <th class="py-2 text-center">Detail</th>                                        
                                        <th class="py-2 text-center">Aksi</th>                                        
                                    </tr>
                                    </thead>

                                    <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <?php $rowId = htmlspecialchars($row['id']); ?>
                                        <tr>
                                            <?php foreach ($columns as $key => $label): ?>
                                                <td class="py-2 <?= $key === $firstKey ? 'fw-semibold' : '' ?>">
                                                    <?php if ($key === 'dosen'): ?>
                                                        <?php
                                                        $dosenList = !empty($row['dosen']) && is_array($row['dosen'])
                                                            ? (isset($row['dosen']['nama']) ? [$row['dosen']] : $row['dosen'])
                                                            : [];
                                                        $namaDosen = !empty($dosenList)
                                                            ? implode(', ', array_filter(array_column($dosenList, 'nama')))
                                                            : '';
                                                        $namaDosen = $namaDosen !== '' ? $namaDosen : '-';
                                                        ?>
                                                        <div class="cell-ellipsis fw-normal" title="<?= htmlspecialchars($namaDosen) ?>">
                                                            <?= htmlspecialchars($namaDosen) ?>
                                                        </div>
                                                    <?php elseif ($key === 'mahasiswa'): ?>
                                                        <?php [$main, $sub] = $mahasiswaCell($row); ?>
                                                        <div class="cell-ellipsis" title="<?= htmlspecialchars($main) ?>"><?= htmlspecialchars($main) ?></div>
                                                        <div class="cell-sub cell-ellipsis"><?= htmlspecialchars($sub) ?></div>
                                                    <?php else: ?>
                                                        <?php $cell = (string) ($row[$key] ?? ''); ?>
                                                        <div class="cell-ellipsis" title="<?= htmlspecialchars($cell) ?>"><?= htmlspecialchars($cell) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>

                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-sidang btn-sm px-2">
                                                    <i class="bi bi-file-earmark-text"></i> Rekap
                                                </button>
                                            </td>

                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-sidang btn-sm px-2">
                                                    <i class="bi bi-file-earmark-text"></i> Rekap
                                                </button>
                                            </td>

                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-lihat btn-sm px-3"
                                                        data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>-Detail-<?= $rowId ?>">
                                                    <i class="bi bi-eye-fill"></i> Lihat
                                                </button>
                                            </td>

                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-sidang btn-sm px-3"
                                                        data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>-Edit-<?= $rowId ?>">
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
            // ---------- dropdown filter: ganti label lalu kirim form ----------
            document.querySelectorAll('.sort-dropdown').forEach(function (dropdown) {
                var input = dropdown.querySelector('input[name="filter"]');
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

            // ---------- pilih topik dosen -> isi otomatis kolom judul di modal yang sama ----------
            document.querySelectorAll('.js-topik-dosen').forEach(function (select) {
                select.addEventListener('change', function () {
                    var target = document.getElementById(select.dataset.target);
                    var opt    = select.options[select.selectedIndex];
                    if (target && select.value && opt.dataset.judul) {
                        target.value = opt.dataset.judul;
                    }
                });
            });
        })();
    </script>
<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
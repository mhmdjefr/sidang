<?php
// views/komite/pengajuanSidang/index.php
// ====================================================================
// PENGATURAN HALAMAN INI
// ====================================================================
$slug      = 'komite/pengajuan-sidang';
$modalName = 'pengajuanSidang';
$up        = '../..';

$rows = $rows ?? [];
$applications = $applications ?? [];
$dosenList = $dosenList ?? [];

// ====================================================================
// KONFIGURASI TABEL
// ====================================================================
$columns = [
    'mahasiswa' => 'Mahasiswa',
    'dosen'     => 'Dosen',
    'tanggal'   => 'Tanggal',
    'judul'     => 'Judul Skripsi',
];

$widths = [
    'mahasiswa' => 22,
    'dosen'     => 20,
    'tanggal'   => 14,
    'judul'     => 22,
];

// teks kecil di bawah isi sel:  kolom => [kunci data, awalan]
$subText = [
    'mahasiswa' => ['key' => 'nim',    'prefix' => 'NIM: '],
    'dosen'     => ['key' => 'nip',    'prefix' => 'NIP: '],
    'judul'     => ['key' => 'bidang', 'prefix' => ''],
];

$sortOptions = [
    'tanggal_asc'  => 'Tanggal (Terdekat)',
    'tanggal_desc' => 'Tanggal (Terjauh)',
    'nama_asc'     => 'Nama (A-Z)',
    'nama_desc'    => 'Nama (Z-A)',
];

$searchPlaceholder = 'Cari nama mahasiswa, nim, atau judul...';
$itemLabel         = 'pengajuan sidang skripsi';
$modalFormId       = 'modalForm' . $modalName;      // dipakai form.php sebagai awalan id modal
$scheduleModalId   = 'modalFormJadwalSidang';

// ====================================================================
// DATA DARI CONTROLLER
// ====================================================================
$search      = $search ?? '';
$sort        = $sort   ?? '';
$total       = (int) ($total       ?? count($rows));
$perPage     = (int) ($perPage     ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages  = (int) ($totalPages  ?? 1);
$flash       = $flash ?? null;

// '2026-07-17' -> '17 Juli 2026'
$bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
          'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$formatTanggal = $formatTanggal ?? function ($date) use ($bulan) {
    $time = $date ? strtotime($date) : false;
    return $time ? date('j', $time) . ' ' . $bulan[(int) date('n', $time)] . ' ' . date('Y', $time) : '-';
};

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to   = $total > 0 ? $from + count($rows) - 1 : 0;

$pageUrl = fn($p) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $p, 'q' => $search, 'sort' => $sort])
);

$firstKey     = array_key_first($columns);
$currentLabel = $sortOptions[$sort] ?? 'Urutkan';

require_once __DIR__ . '/' . $up . '/layout/header.php';

$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}

$detailModalFormId = $modalFormId;
$detailSlug = $slug;
$modalFormId = $scheduleModalId;
$slug = 'komite/sidang';
$selectedApplicationId = '';
require __DIR__ . '/../sidang/form.php';
$modalFormId = $detailModalFormId;
$slug = $detailSlug;
?>

<div class="d-flex flex-column gap-4">

    <!-- ===================== JUDUL ===================== -->
    <div class="d-flex flex-column gap-1">
        <h3 class="mb-0 fw-bold">Pengajuan Sidang Skripsi</h3>
        <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
            <?= htmlspecialchars($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div id="content" class="main-content">

        <!-- ===================== KARTU TABEL ===================== -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">

                <!-- SEARCH & SORT -->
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

                <?php if (empty($rows)): ?>

                    <!-- DATA KOSONG -->
                    <div class="text-center p-5 border rounded mt-4">
                        <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                        <?php if ($search !== ''): ?>
                            <p class="mt-3 mb-3 text-muted">Tidak ada <?= htmlspecialchars($itemLabel) ?> yang cocok dengan "<?= htmlspecialchars($search) ?>".</p>
                            <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Hapus pencarian</a>
                        <?php else: ?>
                            <p class="mt-3 mb-2 text-muted">Belum ada <?= htmlspecialchars($itemLabel) ?> yang siap dijadwalkan.</p>
                            <p class="text-muted mb-0">Pengajuan sidang yang sudah diterima akan muncul di sini.</p>
                        <?php endif; ?>
                    </div>

                <?php else: ?>

                    <!-- TABEL -->
                    <div class="border rounded overflow-hidden mt-4">
                        <div class="table-responsive">
                            <table class="table tbl-sidang table-hover align-middle mb-0">
                                <thead>
                                <tr>
                                    <?php foreach ($columns as $key => $label): ?>
                                        <th class="py-2" style="width: <?= $widths[$key] ?? 0 ?>%;">
                                            <?= htmlspecialchars($label) ?>
                                        </th>
                                    <?php endforeach; ?>
                                    <th class="py-2 text-center" style="width: 10%;">Detail</th>
                                    <th class="py-2 text-center" style="width: 10%;">Aksi</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($rows as $row): ?>
                                    <?php
                                    // dosen dari form.php berupa daftar; tabel menampilkan dosen pertama
                                    if (is_array($row['dosen'] ?? null)) {
                                        $d1           = $row['dosen'][0] ?? [];
                                        $row['dosen'] = $d1['nama'] ?? '';
                                        $row['nip']   = $d1['nip']  ?? '';
                                    }
                                    ?>
                                    <tr>
                                        <?php foreach ($columns as $key => $label): ?>
                                            <?php $cell = (string) ($row[$key] ?? ''); ?>
                                            <td class="py-2 <?= $key === $firstKey ? 'fw-semibold' : '' ?>">
                                                <?php if ($key === 'tanggal'): ?>
                                                    <div class="text-nowrap"><?= htmlspecialchars($formatTanggal($cell)) ?></div>
                                                <?php elseif ($key === 'jenis_label'): ?>
                                                    <span class="badge text-bg-light"><?= htmlspecialchars($cell) ?></span>
                                                <?php else: ?>
                                                    <div class="cell-ellipsis" title="<?= htmlspecialchars($cell) ?>"><?= htmlspecialchars($cell) ?></div>
                                                    <?php if (isset($subText[$key])): ?>
                                                        <?php $sub = $subText[$key]['prefix'] . ($row[$subText[$key]['key']] ?? ''); ?>
                                                        <div class="cell-sub cell-ellipsis" title="<?= htmlspecialchars($sub) ?>"><?= htmlspecialchars($sub) ?></div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>

                                        <td class="py-2 text-center">
                                            <button type="button" class="btn btn-lihat btn-sm px-3"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#<?= htmlspecialchars($modalFormId . '-' . $row['id']) ?>">
                                                <i class="bi bi-eye-fill"></i> Lihat
                                            </button>
                                        </td>

                                        <td class="py-2 text-center">
                                            <button type="button" class="btn btn-sidang btn-sm px-3"
                                                    style="border-radius: 8px; font-size: 14px;"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#<?= htmlspecialchars($scheduleModalId, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-application-id="<?= (int) $row['id'] ?>">
                                                Jadwalkan
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- PAGINATION -->
                        <?php
                        $window = 2;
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
                                        <li class="page-item"><a class="page-link rounded" style="color: var(--color-text);" href="<?= $pageUrl(1) ?>">1</a></li>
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
                                        <li class="page-item"><a class="page-link rounded" style="color: var(--color-text);" href="<?= $pageUrl($totalPages) ?>"><?= $totalPages ?></a></li>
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
        var scheduleModalEl = document.getElementById('<?= htmlspecialchars($scheduleModalId, ENT_QUOTES, 'UTF-8') ?>');
        if (scheduleModalEl) {
            scheduleModalEl.addEventListener('show.bs.modal', function (event) {
                var form = scheduleModalEl.querySelector('.js-form');
                var applicationSelect = scheduleModalEl.querySelector('[name="pendaftaran_sidang_id"]');
                if (!form || !applicationSelect) return;

                form.reset();
                form.action = '<?= BASE_URL ?>/komite/sidang/store';
                applicationSelect.value = event.relatedTarget
                    ? (event.relatedTarget.dataset.applicationId || '')
                    : '';
                applicationSelect.dispatchEvent(new Event('change', { bubbles: true }));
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

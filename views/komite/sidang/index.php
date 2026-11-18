<?php
// ====================================================================
// PENGATURAN HALAMAN INI
// ====================================================================
$slug      = 'komite/sidang';
$modalName = 'sidang';
$up        = '../..';

// data dari controller
$rows = $rows ?? [];

// ====================================================================
// KONFIGURASI TABEL
// ====================================================================
$columns = [
    'mahasiswa' => 'Mahasiswa',
    'tempat'    => 'Tempat',
    'tanggal'   => 'Tanggal',
    'penguji1'  => 'Penguji 1',
    'penguji2'  => 'Penguji 2',
    'penguji3'  => 'Penguji 3',
];

$widths = [
    'mahasiswa' => 20,
    'tempat'    => 16,
    'tanggal'   => 14,
    'penguji1'  => 13,
    'penguji2'  => 13,
    'penguji3'  => 14,
];

// teks kecil di bawah isi sel:  kolom => [kunci data, awalan, akhiran]
$subText = [
    'mahasiswa' => ['key' => 'nim',   'prefix' => 'NIM: ',  'suffix' => ''],
    'tanggal'   => ['key' => 'waktu', 'prefix' => 'Pukul ', 'suffix' => ' WIB'],
];

// kunci yang dikirim ke modal (name input di form.php harus sama)
$formFields = array_merge(array_keys($columns), ['nim', 'waktu', 'judul']);

$sortOptions = [
    'tanggal_asc'  => 'Tanggal (Terdekat)',
    'tanggal_desc' => 'Tanggal (Terjauh)',
    'nama_asc'     => 'Nama (A-Z)',
    'nama_desc'    => 'Nama (Z-A)',
];

$searchPlaceholder = 'Cari nama mahasiswa, nim, atau dosen...';
$itemLabel         = 'sidang skripsi';
$modalFormId       = 'modalForm' . $modalName;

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

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to   = $total > 0 ? $from + count($rows) - 1 : 0;

$pageUrl = fn($p) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $p, 'q' => $search, 'sort' => $sort])
);

$firstKey     = array_key_first($columns);
$currentLabel = $sortOptions[$sort] ?? 'Urutkan';

// ====================================================================
// DATA KALENDER (dari controller; semua punya nilai bawaan)
// ====================================================================
// $events   : [['tanggal'=>'2026-02-17','jam'=>'10:00','nama'=>'Dimas','jenis'=>'proposal|skripsi'], ...]
// $upcoming : [['jam'=>'09:00 - 09:40','jenis'=>'proposal','nama'=>'Ahmad Fauzi','nim'=>'...','prodi'=>'...','judul'=>'...','ruang'=>'...','id'=>1], ...]
// $periode  : ['proposal' => '20 Januari - 27 Januari 2026', 'skripsi' => '15 April - 29 Mei 2026']
$events      = $events   ?? [];
$upcoming    = $upcoming ?? [];
$periode     = $periode  ?? ['proposal' => '', 'skripsi' => ''];
$bulanParam  = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulanParam)) $bulanParam = date('Y-m');

$firstDay    = new DateTimeImmutable($bulanParam . '-01');
$prevMonth   = $firstDay->modify('-1 month')->format('Y-m');
$nextMonth   = $firstDay->modify('+1 month')->format('Y-m');
$daysInMonth = (int) $firstDay->format('t');
$startOffset = (int) $firstDay->format('N') - 1;          // 0 = Senin
$today       = date('Y-m-d');

$namaBulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$namaHari  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$judulBulan = $namaBulan[(int) $firstDay->format('n') - 1] . ' ' . $firstDay->format('Y');

$eventsByDate = [];
foreach ($events as $ev) { $eventsByDate[$ev['tanggal']][] = $ev; }

$calUrl = fn($b) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(['bulan' => $b, 'q' => $search, 'sort' => $sort])
);

$tglNearest = $upcoming ? ($upcoming[0]['tanggal'] ?? $today) : $today;
$tglNearestLabel = $namaHari[(int) date('w', strtotime($tglNearest))] . ', '
    . date('j', strtotime($tglNearest)) . ' '
    . $namaBulan[(int) date('n', strtotime($tglNearest)) - 1] . ' '
    . date('Y', strtotime($tglNearest));

require_once __DIR__ . '/' . $up . '/layout/header.php';

$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

<div class="d-flex flex-column gap-4">

    <!-- ===================== JUDUL ===================== -->
    <div class="d-flex flex-column gap-1">
        <h3 class="mb-0 fw-bold">Manajemen Sidang Skripsi</h3>
        <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
            <?= htmlspecialchars($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div id="content" class="main-content">

        <!-- ===================== KARTU TABEL SIDANG ===================== -->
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

                <!-- TOMBOL TAMBAH (rata kanan) -->
                <div class="d-flex justify-content-end pt-4 pb-3">
                    <button type="button" class="btn btn-sidang px-3 d-flex align-items-center gap-2"
                            style="border-radius: 8px; font-size: 14px;"
                            data-mode="add" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                        <i class="bi bi-plus-lg"></i> Tambah Data
                    </button>
                </div>

                <?php if (empty($rows)): ?>

                    <!-- DATA KOSONG -->
                    <div class="text-center p-5 border rounded">
                        <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                        <?php if ($search !== ''): ?>
                            <p class="mt-3 mb-3 text-muted">Tidak ada <?= htmlspecialchars($itemLabel) ?> yang cocok dengan "<?= htmlspecialchars($search) ?>".</p>
                            <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Hapus pencarian</a>
                        <?php else: ?>
                            <p class="mt-3 mb-3 text-muted">Belum ada <?= htmlspecialchars($itemLabel) ?>.</p>
                            <button type="button" class="btn btn-sidang btn-sm px-3"
                                    style="border-radius: 8px; font-size: 14px;"
                                    data-mode="add" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                <i class="bi bi-plus-lg"></i> Tambah Data
                            </button>
                        <?php endif; ?>
                    </div>

                <?php else: ?>

                    <!-- TABEL -->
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
                                    <th class="py-2 text-center" style="width: 10%;">Aksi</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($rows as $row): ?>
                                    <?php $rowData = array_intersect_key($row, array_flip(array_merge(['id'], $formFields))); ?>
                                    <tr data-row="<?= htmlspecialchars(json_encode($rowData, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">

                                        <?php foreach ($columns as $key => $label): ?>
                                            <?php $cell = (string) ($row[$key] ?? ''); ?>
                                            <td class="py-2 <?= $key === $firstKey ? 'fw-semibold' : '' ?>">
                                                <div class="cell-ellipsis" title="<?= htmlspecialchars($cell) ?>"><?= htmlspecialchars($cell) ?></div>
                                                <?php if (isset($subText[$key])): ?>
                                                    <div class="cell-sub cell-ellipsis">
                                                        <?= htmlspecialchars($subText[$key]['prefix'] . ($row[$subText[$key]['key']] ?? '') . $subText[$key]['suffix']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>

                                        <td class="py-2 text-center">
                                            <button type="button" class="btn btn-lihat btn-sm px-3"
                                                    data-mode="detail" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                <i class="bi bi-eye-fill"></i> Lihat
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

        <!-- ===================== KALENDER AKADEMIK ===================== -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">

                <div class="d-flex flex-column gap-1 mb-3">
                    <h5 class="mb-0 fw-bold" style="color: var(--primary); font-size: 1rem;">Kalender Akademik</h5>
                    <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
                </div>

                <div class="row g-3">

                    <!-- Kalender bulanan -->
                    <div class="col-12 col-lg-8">
                        <div class="border rounded p-3">

                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <a href="<?= $calUrl($prevMonth) ?>" class="text-decoration-none" style="color: var(--primary);" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
                                    <span class="fw-bold"><?= htmlspecialchars($judulBulan) ?></span>
                                    <a href="<?= $calUrl($nextMonth) ?>" class="text-decoration-none" style="color: var(--primary);" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
                                </div>
                                <div class="d-flex flex-column small" style="font-size: 11px;">
                                    <span><span class="dot proposal"></span> <strong>Seminar Proposal</strong> <span class="text-muted">(<?= htmlspecialchars($periode['proposal']) ?>)</span></span>
                                    <span><span class="dot skripsi"></span> <strong>Sidang Skripsi</strong> <span class="text-muted">(<?= htmlspecialchars($periode['skripsi']) ?>)</span></span>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <div class="cal-grid" style="min-width: 520px;">
                                    <?php foreach (['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $i => $h): ?>
                                        <div class="cal-head <?= $i === 6 ? 'is-sun' : '' ?>"><?= $h ?></div>
                                    <?php endforeach; ?>

                                    <?php
                                    $totalCells = (int) (ceil(($startOffset + $daysInMonth) / 7) * 7);
                                    for ($c = 0; $c < $totalCells; $c++):
                                        $dayObj  = $firstDay->modify(($c - $startOffset) . ' days');
                                        $dateStr = $dayObj->format('Y-m-d');
                                        $isOther = $dayObj->format('Y-m') !== $bulanParam;
                                        $isSun   = $dayObj->format('N') === '7';
                                        $isToday = $dateStr === $today;
                                        $dayEv   = $eventsByDate[$dateStr] ?? [];
                                        $classes = trim(($isOther ? 'is-other ' : '') . ($isSun ? 'is-sun ' : '') . ($isToday ? 'is-today' : ''));
                                    ?>
                                        <div class="cal-cell <?= $classes ?>">
                                            <div class="cal-num">
                                                <span><?= $dayObj->format('j') ?></span>
                                                <?php if ($isToday): ?><span class="cal-today-badge">HARI INI</span><?php endif; ?>
                                            </div>
                                            <?php foreach (array_slice($dayEv, 0, 2) as $ev): ?>
                                                <span class="cal-ev <?= htmlspecialchars($ev['jenis']) ?>"
                                                      title="<?= htmlspecialchars($ev['jam'] . ' ' . $ev['nama']) ?>">
                                                    <?= htmlspecialchars($ev['jam'] . ' ' . $ev['nama']) ?>
                                                </span>
                                            <?php endforeach; ?>
                                            <?php if (count($dayEv) > 2): ?>
                                                <span class="text-muted" style="font-size: 10px;">+<?= count($dayEv) - 2 ?> lainnya</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Jadwal terdekat -->
                    <div class="col-12 col-lg-4">
                        <div class="border rounded p-3 h-100">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <div class="text-uppercase text-muted" style="font-size: 10px; letter-spacing: .04em;">Jadwal Terdekat</div>
                                    <div class="fw-bold"><?= htmlspecialchars($tglNearestLabel) ?></div>
                                </div>
                                <span class="badge rounded-pill" style="background: var(--color-secondary); color: var(--primary); border: 1px solid #a9c5e6;">
                                    <?= count($upcoming) ?> Agenda
                                </span>
                            </div>

                            <?php if (empty($upcoming)): ?>
                                <p class="text-muted small mb-0">Belum ada jadwal terdekat.</p>
                            <?php endif; ?>

                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($upcoming as $u): ?>
                                    <div class="agenda-card">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="small text-muted"><i class="bi bi-clock"></i> <?= htmlspecialchars($u['jam']) ?> WIB</span>
                                            <span class="tag-jenis <?= htmlspecialchars($u['jenis']) ?>">
                                                <?= $u['jenis'] === 'proposal' ? 'Seminar Proposal' : 'Sidang Skripsi' ?>
                                            </span>
                                        </div>
                                        <div class="fw-bold"><?= htmlspecialchars($u['nama']) ?></div>
                                        <div class="small text-muted mb-2">NIM: <?= htmlspecialchars($u['nim']) ?> | <?= htmlspecialchars($u['prodi']) ?></div>
                                        <div class="small p-2 mb-2 rounded" style="background: #f6f8fa; font-style: italic;">
                                            "<?= htmlspecialchars($u['judul']) ?>"
                                        </div>
                                        <div class="small mb-2"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($u['ruang']) ?></div>
                                        <a href="<?= BASE_URL ?>/<?= $slug ?>/<?= urlencode((string) ($u['id'] ?? '')) ?>"
                                           class="btn btn-sidang btn-sm w-100" style="border-radius: 8px; font-size: 14px;">Lihat Detail</a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                </div>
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
                    dropdown.querySelectorAll('.sort-item').forEach(function (i) { i.classList.remove('is-selected'); });
                    item.classList.add('is-selected');
                    dropdown.closest('form').submit();
                });
            });
        });

        // ---------- modal form: Tambah & Detail ----------
        var modalEl = document.getElementById('<?= $modalFormId ?>');
        if (modalEl) {
            modalEl.addEventListener('show.bs.modal', function (e) {
                var btn      = e.relatedTarget;
                var form     = modalEl.querySelector('.js-form');
                var title    = modalEl.querySelector('.js-form-title');
                var fieldset = modalEl.querySelector('.js-fieldset');
                if (!form) return;

                var mode     = (btn && btn.dataset.mode) || 'add';   // add | detail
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
                            if (field.type === 'radio') field.checked = (field.value === String(val));
                            else field.value = val;
                        });
                    });
                    form.action = '';
                }

                if (title) {
                    var key = isDetail ? 'titleDetail' : 'titleAdd';
                    if (title.dataset[key]) title.textContent = title.dataset[key];
                }

                var submitText = modalEl.querySelector('.js-submit-text');
                if (submitText) {
                    var submitBtn = submitText.closest('button');
                    submitText.textContent = submitBtn.dataset.textAdd;
                }

                form.classList.toggle('form-detail', isDetail);
                form.querySelectorAll('input, select, textarea').forEach(function (el) {
                    if (el.hasAttribute('data-keep-disabled')) return;
                    el.disabled = isDetail;
                });
                if (fieldset) fieldset.disabled = isDetail;

                modalEl.querySelectorAll('.js-edit-only').forEach(function (el) { el.classList.toggle('d-none', isDetail); });
                modalEl.querySelectorAll('.js-detail-only').forEach(function (el) { el.classList.toggle('d-none', !isDetail); });
                modalEl.querySelectorAll('.bg-detail').forEach(function (el) { el.classList.toggle('form-detail', isDetail); });

                modalEl.dispatchEvent(new CustomEvent('form:filled', { detail: { mode: mode, row: row } }));
            });
        }
    })();
</script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

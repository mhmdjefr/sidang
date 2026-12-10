<?php
$slug      = $slug ?? 'komite/seminar';
$modalName = 'pengajuanSeminar';
$up        = '../..';

$rows = $rows ?? [];

$columns = [
    'tempat'    => 'Tempat',
    'tanggal'   => 'Tanggal',
    'penguji1'  => 'Penguji 1',
    'penguji2'  => 'Penguji 2',
    'penguji3'  => 'Penguji 3',
];

$widths = [
    'tempat'    => 18,
    'tanggal'   => 14,
    'penguji1'  => 15,
    'penguji2'  => 15,
    'penguji3'  => 15,
];

$subText = [
    'tanggal'   => ['key' => 'waktu', 'prefix' => 'Pukul ', 'suffix' => ' WIB'],
];

$sortOptions = [
    'tanggal_asc'  => 'Tanggal (Terdekat)',
    'tanggal_desc' => 'Tanggal (Terjauh)',
    'nama_asc'     => 'Nama (A-Z)',
    'nama_desc'    => 'Nama (Z-A)',
];

$searchPlaceholder = 'Cari nama mahasiswa, nim, atau penguji...';
$itemLabel         = 'seminar proposal';
$modalFormId       = 'modalForm' . $modalName;
$applications      = $applications ?? [];
$dosenList         = $dosenList ?? [];
$mahasiswaList     = $mahasiswaList ?? [];
$events            = $events ?? [];
$upcoming          = $upcoming ?? [];
$periode           = $periode ?? ['proposal' => '', 'skripsi' => ''];
$selectedApplicationId = !empty($selectedApplicationId) ? (string) $selectedApplicationId : '';

$search      = $search ?? '';
$sort        = $sort ?? '';
$total       = (int) ($total ?? count($rows));
$perPage     = (int) ($perPage ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages  = (int) ($totalPages ?? 1);
$flash       = $flash ?? null;

$bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
          'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$formatTanggal = $formatTanggal ?? function ($date) use ($bulan) {
    $time = $date ? strtotime($date) : false;
    return $time ? date('j', $time) . ' ' . $bulan[(int) date('n', $time)] . ' ' . date('Y', $time) : '-';
};

$bulanParam = $month ?? ($_GET['bulan'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulanParam)) {
    $bulanParam = date('Y-m');
}
$firstDay    = new DateTimeImmutable($bulanParam . '-01');
$prevMonth   = $firstDay->modify('-1 month')->format('Y-m');
$nextMonth   = $firstDay->modify('+1 month')->format('Y-m');
$daysInMonth = (int) $firstDay->format('t');
$startOffset = (int) $firstDay->format('N') - 1;
$today       = date('Y-m-d');
$namaBulan   = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$namaHari    = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$judulBulan  = $namaBulan[(int) $firstDay->format('n') - 1] . ' ' . $firstDay->format('Y');
$eventsByDate = [];
foreach ($events as $event) {
    $eventsByDate[$event['tanggal']][] = $event;
}

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to   = $total > 0 ? $from + count($rows) - 1 : 0;

$pageUrl = fn($p) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $p, 'q' => $search, 'sort' => $sort, 'bulan' => $bulanParam])
);
$calUrl = fn($monthValue) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(['bulan' => $monthValue, 'q' => $search, 'sort' => $sort])
);

$firstKey     = array_key_first($columns);
$currentLabel = $sortOptions[$sort] ?? 'Urutkan';
$nearestDate = $upcoming[0]['tanggal'] ?? $today;
$nearestTime = strtotime($nearestDate) ?: time();
$nearestLabel = $namaHari[(int) date('w', $nearestTime)] . ', '
    . date('j', $nearestTime) . ' '
    . $namaBulan[(int) date('n', $nearestTime) - 1] . ' '
    . date('Y', $nearestTime);

require_once __DIR__ . '/' . $up . '/layout/header.php';

$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

<div class="d-flex flex-column gap-4">
    <div class="d-flex flex-column gap-1">
        <h3 class="mb-0 fw-bold">Manajemen Seminar Proposal</h3>
        <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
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

                <div class="d-flex justify-content-end pt-4 pb-3">
                    <button type="button" class="btn btn-sidang px-3 d-flex align-items-center gap-2"
                            style="border-radius: 8px; font-size: 14px;"
                            data-mode="add" data-bs-toggle="modal" data-bs-target="#<?= htmlspecialchars($modalFormId) ?>">
                        <i class="bi bi-plus-lg"></i> Tambah Data
                    </button>
                </div>

                <?php if (empty($rows)): ?>
                    <div class="text-center p-5 border rounded mt-2">
                        <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                        <?php if ($search !== ''): ?>
                            <p class="mt-3 mb-3 text-muted">Tidak ada seminar proposal yang cocok dengan "<?= htmlspecialchars($search) ?>".</p>
                            <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Hapus pencarian</a>
                        <?php else: ?>
                            <p class="mt-3 mb-0 text-muted">Belum ada jadwal seminar proposal.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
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
                                        <th class="py-2 text-center" style="width: 11%;">Detail</th>
                                        <th class="py-2 text-center" style="width: 11%;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $row): ?>
                                    <?php
                                    $pembimbing = $row['dosen'][0] ?? [];
                                    if (!empty($row['peserta'])) {
                                        $peserta = $row['peserta'];
                                    } else {
                                        $peserta = [[
                                            'mahasiswa_id' => $row['mahasiswa_id'] ?? 0,
                                            'nama' => $row['mahasiswa'] ?? '',
                                            'nim' => $row['nim'] ?? '',
                                            'program_studi' => $row['prodi'] ?? '',
                                            'kelas' => $row['kelas'] ?? '',
                                        ]];
                                        foreach ($row['anggota'] ?? [] as $anggota) {
                                            $peserta[] = [
                                                'mahasiswa_id' => $anggota['mahasiswa_id'] ?? 0,
                                                'nama' => $anggota['nama'] ?? '',
                                                'nim' => $anggota['nim'] ?? '',
                                                'program_studi' => $anggota['program_studi'] ?? '',
                                                'kelas' => $anggota['kelas'] ?? '',
                                            ];
                                        }
                                    }
                                    $rowData = [
                                        'id' => $row['id'] ?? '',
                                        'pendaftaran_sidang_id' => $row['pendaftaran_sidang_id'] ?? '',
                                        'mahasiswa' => $row['mahasiswa'] ?? '',
                                        'nim' => $row['nim'] ?? '',
                                        'peserta' => $peserta,
                                        'jenis_sidang' => $row['jenis_sidang'] ?? 'proposal',
                                        'lokasi' => $row['tempat'] ?? '',
                                        'tanggal' => $row['tanggal'] ?? '',
                                        'jam_mulai' => $row['waktu'] ?? '',
                                        'jam_selesai' => $row['jam_selesai'] ?? '',
                                        'pembimbing' => $pembimbing['nama'] ?? '',
                                        'pembimbing_nip' => $pembimbing['nip'] ?? '',
                                        'pembimbing_id' => $row['pembimbing_id'] ?? '',
                                        'penguji1' => $row['penguji1_id'] ?? '',
                                        'penguji2' => $row['penguji2_id'] ?? '',
                                        'penguji3' => $row['penguji3_id'] ?? '',
                                    ];
                                    ?>
                                        <tr data-row="<?= htmlspecialchars(json_encode($rowData, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">
                                            <?php foreach ($columns as $key => $label): ?>
                                            <?php $cell = (string) ($row[$key] ?? ''); ?>
                                            <td class="py-2 <?= $key === $firstKey ? 'fw-semibold' : '' ?>">
                                                <?php if ($key === 'tanggal'): ?>
                                                    <div class="text-nowrap"><?= htmlspecialchars($formatTanggal($cell)) ?></div>
                                                    <div class="cell-sub cell-ellipsis">
                                                        <?= htmlspecialchars($subText['tanggal']['prefix'] . ($row['waktu'] ?? '') . $subText['tanggal']['suffix']) ?>
                                                    </div>
                                                <?php elseif ($key === 'tempat' && (
                                                    preg_match('#^(?:https?://)?(?:[a-z0-9-]+\.)+[a-z]{2,}(?::\d+)?(?:/|$)#i', trim($cell))
                                                    || preg_match('/^(?:gmeet|google\s*meet|online)$/i', trim($cell))
                                                )): ?>
                                                    <?php
                                                    $isMeetingUrl = preg_match('#^(?:https?://)?(?:[a-z0-9-]+\.)+[a-z]{2,}(?::\d+)?(?:/|$)#i', trim($cell));
                                                    $meetingUrl = preg_match('#^https?://#i', trim($cell)) ? trim($cell) : 'https://' . trim($cell);
                                                    ?>
                                                    <div class="cell-ellipsis fw-semibold">ONLINE</div>
                                                    <?php if ($isMeetingUrl): ?>
                                                        <a class="cell-sub cell-ellipsis d-block"
                                                           href="<?= htmlspecialchars($meetingUrl, ENT_QUOTES, 'UTF-8') ?>"
                                                           title="<?= htmlspecialchars($cell, ENT_QUOTES, 'UTF-8') ?>"
                                                           target="_blank" rel="noopener noreferrer">
                                                            <?= htmlspecialchars($cell, ENT_QUOTES, 'UTF-8') ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <div class="cell-sub cell-ellipsis" title="<?= htmlspecialchars($cell, ENT_QUOTES, 'UTF-8') ?>">
                                                            <?= htmlspecialchars($cell, ENT_QUOTES, 'UTF-8') ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <div class="cell-ellipsis" title="<?= htmlspecialchars($cell) ?>"><?= htmlspecialchars($cell) ?></div>
                                                    <?php if (isset($subText[$key])): ?>
                                                        <?php $sub = $subText[$key]['prefix'] . ($row[$subText[$key]['key']] ?? '') . ($subText[$key]['suffix'] ?? ''); ?>
                                                        <div class="cell-sub cell-ellipsis" title="<?= htmlspecialchars($sub) ?>"><?= htmlspecialchars($sub) ?></div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                            <?php endforeach; ?>
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-lihat btn-sm px-3"
                                                        data-mode="detail"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#<?= htmlspecialchars($modalFormId) ?>">
                                                    <i class="bi bi-eye-fill"></i> Lihat
                                                </button>
                                            </td>
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-sidang btn-sm px-2"
                                                    title="Edit jadwal" aria-label="Edit jadwal"
                                                    data-mode="edit" data-bs-toggle="modal" data-bs-target="#<?= htmlspecialchars($modalFormId) ?>">Edit
                                                </button>                                                
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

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

        <div class="card border-0 shadow-sm">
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
                                    <a href="<?= $calUrl($prevMonth) ?>" class="text-decoration-none" style="color: var(--primary);" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
                                    <span class="fw-bold"><?= htmlspecialchars($judulBulan) ?></span>
                                    <a href="<?= $calUrl($nextMonth) ?>" class="text-decoration-none" style="color: var(--primary);" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
                                </div>
                                <div class="d-flex flex-column small" style="font-size: 11px;">
                                    <span><span class="dot proposal"></span> <strong>Seminar Proposal</strong> <?php if (!empty($periode['proposal'])): ?><span class="text-muted">(<?= htmlspecialchars($periode['proposal']) ?>)</span><?php endif; ?></span>
                                    <span><span class="dot skripsi"></span> <strong>Sidang Skripsi</strong> <?php if (!empty($periode['skripsi'])): ?><span class="text-muted">(<?= htmlspecialchars($periode['skripsi']) ?>)</span><?php endif; ?></span>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <div class="cal-grid" style="min-width: 520px;">
                                    <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $index => $dayName): ?>
                                        <div class="cal-head <?= $index === 6 ? 'is-sun' : '' ?>"><?= $dayName ?></div>
                                    <?php endforeach; ?>

                                    <?php
                                    $totalCells = (int) (ceil(($startOffset + $daysInMonth) / 7) * 7);
                                    for ($cell = 0; $cell < $totalCells; $cell++):
                                        $day = $firstDay->modify(($cell - $startOffset) . ' days');
                                        $dateString = $day->format('Y-m-d');
                                        $otherMonth = $day->format('Y-m') !== $bulanParam;
                                        $isSunday = $day->format('N') === '7';
                                        $isToday = $dateString === $today;
                                        $dayEvents = $eventsByDate[$dateString] ?? [];
                                        $classes = trim(($otherMonth ? 'is-other ' : '') . ($isSunday ? 'is-sun ' : '') . ($isToday ? 'is-today' : ''));
                                    ?>
                                        <div class="cal-cell <?= $classes ?>">
                                            <div class="cal-num">
                                                <span><?= $day->format('j') ?></span>
                                                <?php if ($isToday): ?><span class="cal-today-badge">HARI INI</span><?php endif; ?>
                                            </div>
                                            <?php foreach (array_slice($dayEvents, 0, 2) as $event): ?>
                                                <span class="cal-ev <?= htmlspecialchars($event['jenis'] ?? 'proposal') ?>"
                                                      title="<?= htmlspecialchars(($event['jam'] ?? '') . ' ' . ($event['nama'] ?? '')) ?>">
                                                    <?= htmlspecialchars(($event['jam'] ?? '') . ' ' . ($event['nama'] ?? '')) ?>
                                                </span>
                                            <?php endforeach; ?>
                                            <?php if (count($dayEvents) > 2): ?>
                                                <span class="text-muted" style="font-size: 10px;">+<?= count($dayEvents) - 2 ?> lainnya</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-4">
                        <div class="border rounded p-3 h-100">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <div class="text-uppercase text-muted" style="font-size: 10px; letter-spacing: .04em;">Jadwal Terdekat</div>
                                    <div class="fw-bold"><?= htmlspecialchars($nearestLabel) ?></div>
                                </div>
                                <span class="badge rounded-pill" style="background: var(--color-secondary); color: var(--primary); border: 1px solid #a9c5e6;">
                                    <?= count($upcoming) ?> Agenda
                                </span>
                            </div>

                            <?php if (empty($upcoming)): ?>
                                <p class="text-muted small mb-0">Belum ada jadwal terdekat.</p>
                            <?php endif; ?>

                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($upcoming as $agenda): ?>
                                    <?php
                                    $agendaRowData = [
                                        'id' => $agenda['id'] ?? '',
                                        'pendaftaran_sidang_id' => $agenda['pendaftaran_sidang_id'] ?? '',
                                        'mahasiswa' => $agenda['mahasiswa'] ?? ($agenda['nama'] ?? ''),
                                        'nim' => $agenda['nim'] ?? '',
                                        'prodi' => $agenda['prodi'] ?? '',
                                        'kelas' => $agenda['kelas'] ?? '',
                                        'jenis_sidang' => $agenda['jenis_sidang'] ?? 'proposal',
                                        'lokasi' => $agenda['lokasi'] ?? ($agenda['ruang'] ?? ''),
                                        'tanggal' => $agenda['tanggal'] ?? '',
                                        'jam_mulai' => $agenda['jam_mulai'] ?? '',
                                        'jam_selesai' => $agenda['jam_selesai'] ?? '',
                                        'pembimbing' => $agenda['pembimbing'] ?? '',
                                        'pembimbing_nip' => $agenda['pembimbing_nip'] ?? '',
                                        'pembimbing_id' => $agenda['pembimbing_id'] ?? '',
                                        'penguji1' => $agenda['penguji1'] ?? '',
                                        'penguji2' => $agenda['penguji2'] ?? '',
                                        'penguji3' => $agenda['penguji3'] ?? '',
                                    ];
                                    ?>
                                    <div class="agenda-card" data-row="<?= htmlspecialchars(json_encode($agendaRowData, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="small text-muted"><i class="bi bi-clock"></i> <?= htmlspecialchars($agenda['jam'] ?? '') ?> WIB</span>
                                            <span class="tag-jenis <?= htmlspecialchars($agenda['jenis'] ?? 'proposal') ?>">
                                                <?= ($agenda['jenis'] ?? '') === 'proposal' ? 'Seminar Proposal' : 'Sidang Skripsi' ?>
                                            </span>
                                        </div>
                                        <div class="fw-bold"><?= htmlspecialchars($agenda['nama'] ?? '') ?></div>
                                        <div class="small text-muted mb-2">NIM: <?= htmlspecialchars($agenda['nim'] ?? '') ?> | <?= htmlspecialchars($agenda['prodi'] ?? '') ?></div>
                                        <div class="small p-2 mb-2 rounded" style="background: #f6f8fa; font-style: italic;">
                                            "<?= htmlspecialchars($agenda['judul'] ?? '') ?>"
                                        </div>
                                        <div class="small mb-3"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($agenda['ruang'] ?? '') ?></div>
                                        <button type="button"
                                                class="btn btn-sidang btn-sm w-100"
                                                data-mode="detail"
                                                data-bs-toggle="modal"
                                                data-bs-target="#<?= htmlspecialchars($modalFormId) ?>">
                                            Lihat Detail
                                        </button>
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

        document.querySelectorAll('.sort-dropdown').forEach(function (dropdown) {
            var input = dropdown.querySelector('input[name="sort"]');
            var label = dropdown.querySelector('button.form-select span');

            dropdown.querySelectorAll('.sort-item').forEach(function (item) {
                item.addEventListener('click', function () {
                    input.value = item.dataset.value;
                    label.textContent = item.textContent.trim();
                    dropdown.closest('form').submit();
                });
            });
        });

        var modalEl = document.getElementById('<?= $modalFormId ?>');
        if (!modalEl) return;

        modalEl.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var form = modalEl.querySelector('.js-form');
            var title = modalEl.querySelector('.js-form-title');
            var fieldset = modalEl.querySelector('.js-fieldset');
            if (!form) return;

            var mode = (button && button.dataset.mode) || 'add';
            var isEdit = mode === 'edit';
            var isDetail = mode === 'detail';
            var row = null;

            form.reset();

            if ((isEdit || isDetail) && button) {
                row = JSON.parse(button.closest('[data-row]').dataset.row);
                Object.keys(row).forEach(function (key) {
                    var value = row[key] === null ? '' : row[key];
                    form.querySelectorAll('[name="' + key + '"]').forEach(function (field) {
                        field.value = value;
                    });
                });
                if (isDetail) {
                    var setValue = function (selector, value) {
                        var element = modalEl.querySelector(selector);
                        if (element) element.value = value;
                    };
                    setValue('#detail-lokasi', row.lokasi || '-');
                    setValue('#detail-tanggal', row.tanggal ? row.tanggal.split('-').reverse().join('/') : '-');
                    setValue('#detail-waktu', row.jam_mulai ? row.jam_mulai + ' WIB' : '-');
                    ['penguji1', 'penguji2', 'penguji3'].forEach(function (examiner) {
                        var select = modalEl.querySelector('#field-' + examiner);
                        setValue('#detail-' + examiner, select && select.selectedIndex > 0
                            ? select.options[select.selectedIndex].text
                            : '-');
                    });
                    form.action = '';
                } else {
                    form.action = baseUrl + '/<?= $slug ?>/' + encodeURIComponent(row.id) + '/update';
                }
            } else {
                form.action = baseUrl + '/<?= $slug ?>/store';
            }

            if (title) {
                var titleKey = isEdit ? 'titleEdit' : (isDetail ? 'titleDetail' : 'titleAdd');
                if (title.dataset[titleKey]) title.textContent = title.dataset[titleKey];
            }

            var submitText = modalEl.querySelector('.js-submit-text');
            if (submitText) {
                var submitButton = submitText.closest('button');
                submitText.textContent = isEdit ? submitButton.dataset.textEdit : submitButton.dataset.textAdd;
            }

            form.classList.toggle('form-detail', isDetail);
            form.querySelectorAll('input, select, textarea').forEach(function (element) {
                if (!element.hasAttribute('data-keep-disabled')) element.disabled = isDetail;
            });
            if (fieldset) fieldset.disabled = isDetail;

            modalEl.querySelectorAll('.js-edit-only').forEach(function (element) {
                element.classList.toggle('d-none', isDetail);
            });
            modalEl.querySelectorAll('.js-detail-only').forEach(function (element) {
                element.classList.toggle('d-none', !isDetail);
            });
            modalEl.querySelectorAll('.bg-detail').forEach(function (element) {
                element.classList.toggle('form-detail', isDetail);
            });

            modalEl.dispatchEvent(new CustomEvent('form:filled', { detail: { mode: mode, row: row } }));
        });

        var selectedApplicationId = <?= json_encode($selectedApplicationId) ?>;
        if (selectedApplicationId) {
            window.addEventListener('load', function () {
                if (!window.bootstrap || !window.bootstrap.Modal) return;
                var applicationSelect = modalEl.querySelector('[name="pendaftaran_sidang_id"]');
                if (applicationSelect) applicationSelect.value = selectedApplicationId;
                window.bootstrap.Modal.getOrCreateInstance(modalEl).show();

                if (window.history && window.history.replaceState) {
                    window.history.replaceState({}, document.title, window.location.pathname);
                }
            }, { once: true });
        }
    })();
</script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
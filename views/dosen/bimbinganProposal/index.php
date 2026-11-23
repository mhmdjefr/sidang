<?php
$routeSlug = $routeSlug ?? ($pageConfig['route'] ?? 'bimbingan-proposal');
$slug = $slug ?? 'dosen/' . $routeSlug;
$up = '../..';
$menuKey = $menuKey ?? 'dosen';
$pageTitle = $pageTitle ?? ($pageConfig['title'] ?? 'Bimbingan Proposal');
$pageLabel = $pageLabel ?? ($pageConfig['label'] ?? 'Proposal');
$bimbinganLabel = $bimbinganLabel ?? $pageLabel;
$judulLabel = $bimbinganLabel === 'Skripsi' ? 'JUDUL SKRIPSI' : 'JUDUL PROPOSAL';
$flash = $flash ?? null;
if (!empty($message) && empty($flash)) {
    $flash = ['type' => 'success', 'message' => $message];
}
$students = $students ?? [];
$dataList = $dataList ?? $students;
$search = $search ?? '';
$sort = $sort ?? '';
$from = $from ?? 0;
$to = $to ?? count($dataList);
$totalMahasiswa = $totalMahasiswa ?? count($dataList);
$month = $month ?? date('Y-m');
$monthLabel = $monthLabel ?? '';
$previousMonth = $previousMonth ?? $month;
$nextMonth = $nextMonth ?? $month;
$page = max(1, (int) ($page ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
$minimalBimbingan = $minimalBimbingan ?? null;
$agendaTerdekat = $agendaTerdekat ?? [];
$modalAgenda = $modalAgenda ?? [];
$calendarDays = $calendarDays ?? [];
$weekdays = $weekdays ?? ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$pageUrl = static function ($pageNumber) use ($routeSlug, $search, $sort, $month) {
    return BASE_URL . '/dosen/' . $routeSlug . '?' . http_build_query([
        'page' => $pageNumber,
        'q' => $search,
        'sort' => $sort,
        'month' => $month,
    ]);
};
$monthUrl = static function ($targetMonth) use ($routeSlug, $search, $sort) {
    return BASE_URL . '/dosen/' . $routeSlug . '?' . http_build_query([
        'q' => $search,
        'sort' => $sort,
        'month' => $targetMonth,
    ]);
};

require_once __DIR__ . '/' . $up . '/layout/header.php';
$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

<style>
    @import url("https://fonts.googleapis.com/css2?family=Arimo:wght@400;500;600;700&display=swap");
    .main:has(.bp-page) { background:#F8FAFC; }
    .bp-page { --color-text:#000;--color-bg:#F8FAFC;width:100%;min-width:0;margin:0;padding:10px 4px 24px;color:#000;font-family:Arimo,sans-serif; }
    .bp-page h1,.bp-page h2,.bp-page h3 { font-family:Arimo,sans-serif; }
    .bp-title { color:var(--primary);font-size:24px;font-weight:700;margin:0 0 2px; }
    .bp-subtitle { color:var(--color-text-desc);font-size:12px;margin:0; }
    .bp-card { background:#fff;border:1px solid var(--color-secondary);border-radius:8px;box-shadow:0 1px 5px rgba(15,23,42,.04); }
    .bp-toolbar { display:flex;align-items:center;gap:12px;padding:17px 18px 13px; }
    .bp-search { position:relative;flex:1;min-width:170px; }
    .bp-search i { position:absolute;top:50%;left:12px;color:var(--color-text-desc);transform:translateY(-50%); }
    .bp-search input { width:100%;height:38px;border:1px solid var(--color-secondary);border-radius:8px;padding:7px 12px 7px 35px;font-size:14px; }
    .bp-sort { height:38px;width:164px;border:1px solid var(--color-secondary);border-radius:8px;padding:6px 11px;color:var(--color-text);font-size:14px; }
    .bp-table-wrap { width:100%;min-width:0;overflow-x:auto;padding:0 18px; }
    .bp-table { width:100%;max-width:none;min-width:0;table-layout:fixed;border:1px solid var(--color-secondary);border-collapse:separate;border-spacing:0;border-radius:8px;overflow:hidden; }
    .bp-table th:nth-child(1),.bp-table td:nth-child(1) { width:22%; }
    .bp-table th:nth-child(2),.bp-table td:nth-child(2) { width:18%; }
    .bp-table th:nth-child(3),.bp-table td:nth-child(3) { width:27%; }
    .bp-table th:nth-child(4),.bp-table td:nth-child(4) { width:16%; }
    .bp-table th:nth-child(5),.bp-table td:nth-child(5) { width:17%; }
    .bp-table th { background:var(--color-secondary);color:var(--primary);font-size:12px;font-weight:700;letter-spacing:.035em;padding:8px 13px;text-align:left;text-transform:uppercase; }
    .bp-table td { border-bottom:1px solid var(--color-secondary);color:var(--color-text);font-size:14px;padding:8px 13px;vertical-align:middle; }
    .bp-table tbody tr:last-child td { border-bottom:0; }
    .bp-student-name { font-size:14px;font-weight:700;margin-bottom:2px; }
    .bp-student-nim { color:var(--color-text-desc);font-size:12px; }
    .bp-thesis { display:block;max-width:195px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }
    .bp-logbook-link { background:var(--primary);border:0;border-radius:8px;color:#fff;font-size:14px;font-weight:600;padding:6px 11px;white-space:nowrap; }
    .bp-logbook-link:hover { background:var(--primary);color:#fff; }
    .bp-table-footer { align-items:center;border-top:1px solid var(--color-secondary);color:var(--color-text-desc);display:flex;font-size:12px;justify-content:space-between;padding:10px 18px 13px; }
    .bp-pagination { display:flex;gap:4px; }
    .bp-pagination span,.bp-pagination a { background:#fff;border:1px solid var(--color-secondary);border-radius:8px;color:var(--primary);padding:4px 8px;text-decoration:none; }
    .bp-pagination .current { background:var(--primary);border-color:var(--primary);color:#fff; }
    .bp-section-title { color:var(--primary);font-size:18px;font-weight:700;margin:9px 0 10px; }
    .bp-lower { display:grid;gap:14px;grid-template-columns:minmax(0,1fr) 290px; }
    .bp-calendar-card { padding:14px 16px 16px; }
    .bp-calendar-heading { align-items:center;display:flex;gap:12px;justify-content:center;margin:0 auto 13px; }
    .bp-calendar-heading h3 { color:var(--primary);font-size:14px;font-weight:700;margin:0;min-width:130px;text-align:center; }
    .bp-month-nav { background:transparent;border:0;color:var(--primary);font-size:1.1rem;padding:2px 6px;text-decoration:none; }
    .bp-calendar { border:1px solid var(--color-secondary);border-radius:8px;overflow:hidden; }
    .bp-weekdays,.bp-calendar-days { display:grid;grid-template-columns:repeat(7,minmax(0,1fr)); }
    .bp-weekdays div { background:var(--color-secondary);color:var(--primary);font-size:12px;font-weight:700;padding:8px 2px;text-align:center; }
    .bp-day { background:#fff;border-right:1px solid var(--color-secondary);border-top:1px solid var(--color-secondary);min-height:98px;padding:6px; }
    .bp-day:nth-child(7n) { border-right:0; }
    .bp-day.outside { background:var(--color-bg); }
    .bp-day.outside .bp-day-number { color:var(--color-text-desc); }
    .bp-day-number { color:var(--color-text);display:block;font-size:12px;font-weight:600;margin-bottom:4px; }
    .bp-event { background:var(--color-secondary);border:0;border-left:3px solid var(--primary);border-radius:8px;color:var(--primary);display:block;font-size:12px;margin:3px 0;max-width:100%;overflow:hidden;padding:4px;text-align:left;text-overflow:ellipsis;white-space:nowrap;width:100%; }
    .bp-upcoming { padding:14px; }
    .bp-eyebrow { color:var(--color-text-desc);font-size:12px;font-weight:700;letter-spacing:.06em;margin-bottom:7px; }
    .bp-upcoming-entry { border-bottom:1px solid var(--color-secondary);padding:9px 0 12px; }
    .bp-upcoming-entry:last-child { border-bottom:0; }
    .bp-upcoming h3 { color:var(--color-text);font-size:14px;font-weight:700;margin:0 0 8px; }
    .bp-time-range { align-items:center;color:var(--color-text-desc);display:flex;font-size:12px;gap:8px;margin-bottom:10px; }
    .bp-upcoming-title { color:var(--primary);font-size:12px;font-weight:700;margin:8px 0; }
    .bp-person { border:1px solid var(--color-secondary);border-radius:8px;margin:5px 0;padding:7px; }
    .bp-person-head { align-items:center;display:flex;gap:7px; }
    .bp-person-number { align-items:center;background:var(--color-secondary);border-radius:8px;color:var(--primary);display:inline-flex;font-size:12px;font-weight:700;height:22px;justify-content:center;width:22px; }
    .bp-person-name { font-size:14px;font-weight:700; }
    .bp-person-meta { color:var(--color-text-desc);font-size:12px;margin:4px 0 0 29px; }
    .bp-detail-button { background:transparent;border:1px solid var(--primary);border-radius:8px;color:var(--primary);font-size:14px;margin-top:8px;padding:6px 10px;width:100%; }
    .bp-empty { background:var(--color-bg);border:1px dashed var(--color-secondary);border-radius:8px;color:var(--color-text-desc);font-size:14px;padding:12px; }
    .bp-detail-block { border:1px solid var(--color-secondary);border-radius:8px;margin-bottom:12px;padding:12px; }
    .bp-detail-block h4 { color:var(--primary);font-size:12px;font-weight:700;margin:0 0 10px; }
    .bp-detail-field label { color:var(--color-text-desc);display:block;font-size:12px;margin-bottom:3px; }
    .bp-detail-field div { color:var(--color-text);font-size:14px; }
    .bp-detail-modal { --color-text:#000;--color-bg:#F8FAFC;font-family:Arimo,sans-serif; }
    .bp-detail-modal .modal-dialog { max-width:min(828px,calc(100vw - 1rem)); }
    .bp-detail-modal .modal-content { background:var(--primary);border:0;border-radius:8px;padding:8px; }
    .bp-detail-modal .modal-header,.bp-detail-modal .modal-footer { background:var(--primary);border:0;color:#fff; }
    .bp-detail-modal .modal-title,.bp-detail-modal .modal-header .text-muted { color:#fff!important; }
    .bp-detail-modal .btn-close { filter:brightness(0) invert(1); }
    .bp-detail-modal .modal-body { background:#fff;border-radius:8px;color:#000;padding:1.5rem; }
    @media(max-width:767.98px) {
        .bp-lower { grid-template-columns:1fr; }
        .bp-toolbar { align-items:stretch;flex-direction:column; }
        .bp-sort { width:100%; }
        .bp-table-footer { align-items:flex-start;flex-direction:column;gap:8px; }
        .bp-table th,.bp-table td { padding-left:8px;padding-right:8px; }
        .bp-day { min-height:74px;padding:3px; }
        .bp-event { font-size:.58rem;padding:3px; }
    }
</style>

<div class="d-flex flex-column gap-4">
    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div id="content" class="main-content">
        <div class="bp-page">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                <div>
                    <h1 class="bp-title"><?= $e($pageTitle) ?></h1>
                    <p class="bp-subtitle">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
                </div>
                <a class="btn text-white px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2 rounded-3 text-decoration-none"
                   style="background:var(--primary);font-size:14px" href="<?= $e(BASE_URL) ?>/dosen/jadwal-pembimbing">
                    <i class="bi bi-calendar-plus"></i> Kelola Jadwal Pembimbing
                </a>
            </div>

            <section class="bp-card mb-2" aria-label="Daftar mahasiswa bimbingan">
                <form class="bp-toolbar" method="get" action="<?= $e(BASE_URL) ?>/dosen/<?= $e($routeSlug) ?>">
                    <input type="hidden" name="month" value="<?= $e($month) ?>">
                    <div class="bp-search">
                        <i class="bi bi-search"></i>
                        <input type="search" name="q" value="<?= $e($search) ?>" placeholder="Cari nama, NIM, atau judul..." aria-label="Cari mahasiswa">
                    </div>
                    <select class="bp-sort" name="sort" aria-label="Urutkan daftar" onchange="this.form.submit()">
                        <option value="" <?= $sort === '' ? 'selected' : '' ?>>☰ &nbsp; Urutkan</option>
                        <option value="nama" <?= $sort === 'nama' ? 'selected' : '' ?>>Nama mahasiswa</option>
                        <option value="logbook" <?= $sort === 'logbook' ? 'selected' : '' ?>>Jumlah logbook</option>
                    </select>
                </form>

                <div class="bp-table-wrap">
                    <table class="bp-table">
                        <thead>
                            <tr>
                                <th>NAMA MAHASISWA &amp; NIM</th>
                                <th>PRODI &amp; KELAS</th>
                                <th><?= $e($judulLabel) ?></th>
                                <th>TOTAL LOGBOOK</th>
                                <th class="text-end">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($dataList): ?>
                            <?php foreach ($dataList as $student): ?>
                                <tr>
                                    <td>
                                        <div class="bp-student-name"><?= $e($student['nama']) ?></div>
                                        <div class="bp-student-nim">NIM <?= $e($student['nim']) ?></div>
                                    </td>
                                    <td><?= $e($student['prodi_kelas']) ?></td>
                                    <td><span class="bp-thesis" title="<?= $e($student['judul'] ?: 'Judul belum tersedia') ?>"><?= $e($student['judul'] ?: 'Judul belum tersedia') ?></span></td>
                                    <td>
                                        <?= (int) $student['total_logbook'] ?>
                                        <div class="bp-student-nim">
                                            <?= (int) $student['terverifikasi'] ?>
                                            <?= $minimalBimbingan !== null ? '/' . (int) $minimalBimbingan : '' ?>
                                            Disetujui
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <a class="bp-logbook-link text-decoration-none" href="<?= $e(BASE_URL) ?>/dosen/<?= $e($routeSlug) ?>/<?= $e($student['id']) ?>">
                                            Logbook <i class="bi bi-chevron-right"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-secondary py-4">
                                    <?= $search === '' ? 'Belum ada mahasiswa bimbingan aktif.' : 'Mahasiswa tidak ditemukan.' ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="bp-table-footer">
                    <span>Menampilkan <?= $e($from) ?> - <?= $e($to) ?> dari <?= $e($totalMahasiswa) ?> Mahasiswa</span>
                    <nav class="bp-pagination" aria-label="Navigasi halaman">
                        <?php if ($page > 1): ?>
                            <a href="<?= $e($pageUrl($page - 1)) ?>">Sebelumnya</a>
                        <?php else: ?>
                            <span aria-disabled="true">Sebelumnya</span>
                        <?php endif; ?>
                        <?php for ($pageNumber = max(1, $page - 2); $pageNumber <= min($totalPages, $page + 2); $pageNumber++): ?>
                            <?php if ($pageNumber === $page): ?>
                                <span class="current" aria-current="page"><?= $pageNumber ?></span>
                            <?php else: ?>
                                <a href="<?= $e($pageUrl($pageNumber)) ?>" aria-label="Halaman <?= $pageNumber ?>"><?= $pageNumber ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= $e($pageUrl($page + 1)) ?>">Selanjutnya</a>
                        <?php else: ?>
                            <span aria-disabled="true">Selanjutnya</span>
                        <?php endif; ?>
                    </nav>
                </div>
            </section>

            <h2 class="bp-section-title">Jadwal Bimbingan <?= $e($bimbinganLabel) ?></h2>
            <div class="bp-lower">
                <section class="bp-card bp-calendar-card" aria-label="Kalender jadwal bimbingan">
                    <div class="bp-calendar-heading">
                        <a class="bp-month-nav" href="<?= $e($monthUrl($previousMonth)) ?>" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
                        <h3><?= $e($monthLabel) ?></h3>
                        <a class="bp-month-nav" href="<?= $e($monthUrl($nextMonth)) ?>" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
                    </div>
                    <div class="bp-calendar">
                        <div class="bp-weekdays">
                            <?php foreach ($weekdays as $weekday): ?><div><?= $e($weekday) ?></div><?php endforeach; ?>
                        </div>
                        <div class="bp-calendar-days">
                            <?php foreach ($calendarDays as $day): ?>
                                <div class="bp-day <?= $day['is_current_month'] ? '' : 'outside' ?>">
                                    <span class="bp-day-number"><?= $e($day['day']) ?></span>
                                    <?php foreach ($day['agendas'] as $agenda): ?>
                                        <?php $firstStudent = $agenda['pemesanan'][0]['nama'] ?? 'Mahasiswa'; ?>
                                        <button type="button" class="bp-event" data-bs-toggle="modal" data-bs-target="#detailAgenda<?= (int) $agenda['id'] ?>">
                                            <?= $e($agenda['jam_mulai']) ?> <?= $e($firstStudent) ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>

                <aside class="bp-card bp-upcoming" aria-label="Jadwal terdekat">
                    <div class="bp-eyebrow">JADWAL TERDEKAT · <?= $e(strtoupper($bimbinganLabel)) ?></div>
                    <?php if (!$agendaTerdekat): ?>
                        <div class="bp-empty">Belum ada bimbingan <?= $e(strtolower($bimbinganLabel)) ?> terjadwal.</div>
                    <?php else: ?>
                        <?php foreach ($agendaTerdekat as $agenda): ?>
                            <div class="bp-upcoming-entry">
                                <h3><?= $e(date('d/m/Y', strtotime($agenda['tanggal']))) ?></h3>
                                <div class="bp-time-range">
                                    <span><i class="bi bi-clock me-1"></i><?= $e($agenda['jam_mulai']) ?></span>
                                    <b class="text-secondary">-</b>
                                    <span><i class="bi bi-clock me-1"></i><?= $e($agenda['jam_selesai']) ?></span>
                                </div>
                                <div class="bp-upcoming-title"><?= count($agenda['pemesanan']) ?> Mahasiswa Terdaftar</div>
                                <?php foreach ($agenda['pemesanan'] as $index => $student): ?>
                                    <div class="bp-person">
                                        <div class="bp-person-head">
                                            <span class="bp-person-number"><?= (int) $index + 1 ?></span>
                                            <span class="bp-person-name"><?= $e($student['nama'] ?: 'Mahasiswa') ?></span>
                                        </div>
                                        <div class="bp-person-meta">NIM: <?= $e($student['nim'] ?: '-') ?><?= !empty($student['program_studi']) ? ' · ' . $e($student['program_studi']) : '' ?></div>
                                    </div>
                                <?php endforeach; ?>
                                <button type="button" class="bp-detail-button" data-bs-toggle="modal" data-bs-target="#detailAgenda<?= (int) $agenda['id'] ?>">Lihat Detail</button>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </aside>
            </div>
        </div>
    </div>

    <?php foreach ($modalAgenda as $agenda): ?>
        <div class="modal fade bp-detail-modal" id="detailAgenda<?= (int) $agenda['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title fs-5">Detail Bimbingan <?= $e($bimbinganLabel) ?></h2>
                            <div class="text-muted small"><?= $e(date('d/m/Y', strtotime($agenda['tanggal']))) ?> · <?= $e($agenda['jam_mulai']) ?>–<?= $e($agenda['jam_selesai']) ?></div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="bp-detail-block">
                            <h4>INFORMASI JADWAL</h4>
                            <div class="row g-3">
                                <div class="col-md-6 bp-detail-field"><label>Lokasi</label><div><?= $e($agenda['tempat'] ?: 'Belum ditentukan') ?></div></div>
                                <div class="col-md-6 bp-detail-field"><label>Kuota terisi</label><div><?= (int) $agenda['jumlah_terisi'] ?> dari <?= (int) $agenda['kuota'] ?> mahasiswa</div></div>
                            </div>
                        </div>
                        <div class="bp-detail-block">
                            <h4>MAHASISWA TERDAFTAR</h4>
                            <?php foreach ($agenda['pemesanan'] as $index => $student): ?>
                                <div class="bp-person">
                                    <div class="bp-person-head">
                                        <span class="bp-person-number"><?= (int) $index + 1 ?></span>
                                        <span class="bp-person-name"><?= $e($student['nama'] ?: 'Mahasiswa') ?></span>
                                    </div>
                                    <div class="bp-person-meta">
                                        NIM: <?= $e($student['nim'] ?: '-') ?>
                                        · <?= $e($student['tahap_label']) ?>
                                        · <?= $e($student['status_label']) ?>
                                        <?= !empty($student['program_studi']) ? ' · ' . $e($student['program_studi']) : '' ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

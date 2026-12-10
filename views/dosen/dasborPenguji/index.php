<?php
$slug = $slug ?? 'dosen/dasbor-penguji';
$up = '../..';
$menuKey = $menuKey ?? 'dosen';
$itemLabel = 'mahasiswa';
$stats = array_merge([
    'total_mahasiswa' => 0,
    'total_sempro' => 0,
    'total_skripsi' => 0,
    'perlu_penilaian' => 0,
    'agenda_minggu_ini' => 0,
    'seminar_proposal' => 0,
    'sidang_skripsi' => 0,
], $stats ?? []);
$progres = $progres ?? [];
$jadwalList = $jadwalList ?? [];
$totalMahasiswa = (int) ($totalMahasiswa ?? count($jadwalList));
$perPage = max(1, (int) ($perPage ?? 5));
$totalPages = max(1, (int) ($totalPages ?? ceil($totalMahasiswa / $perPage)));
$currentPage = min($totalPages, max(1, (int) ($currentPage ?? 1)));
$from = (int) ($from ?? ($totalMahasiswa > 0 ? (($currentPage - 1) * $perPage) + 1 : 0));
$to = (int) ($to ?? ($totalMahasiswa > 0 ? min($totalMahasiswa, $from + count($jadwalList) - 1) : 0));
$academicPeriodLabel = $academicPeriodLabel ?? 'Periode akademik aktif belum ditetapkan';
if ($totalPages <= 7) {
    $pageItems = range(1, $totalPages);
} else {
    $firstVisiblePage = max(2, $currentPage - 1);
    $lastVisiblePage = min($totalPages - 1, $currentPage + 1);
    $pageItems = [1];
    if ($firstVisiblePage > 2) {
        $pageItems[] = null;
    }
    for ($page = $firstVisiblePage; $page <= $lastVisiblePage; $page++) {
        $pageItems[] = $page;
    }
    if ($lastVisiblePage < $totalPages - 1) {
        $pageItems[] = null;
    }
    $pageItems[] = $totalPages;
}

$e = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$pageUrl = static fn($page) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $page]),
    ENT_QUOTES,
    'UTF-8'
);
$jadwalUrl = BASE_URL . '/dosen/jadwal-penguji?month=' . date('Y-m');

$statusStyles = [
    'warning' => 'background-color: #FEF3C7; color: #B45309;',
    'primary' => 'background-color: var(--color-secondary); color: var(--primary);',
    'success' => 'background-color: #E8F8F7; color: var(--success);',
    'info'    => 'background-color: var(--bg-input); color: var(--color-text-desc);',
    'danger'  => 'background-color: #FEF2F2; color: var(--danger);',
];

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<div class="d-flex flex-column gap-4">
    <div id="content" class="main-content">
        <?php if (!empty($dashboardNotice)): ?>
            <div class="alert alert-info mb-3" role="status"><?= $e($dashboardNotice) ?></div>
        <?php endif; ?>

        <!-- Header: Title & Academic Year -->
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div class="d-flex flex-column gap-1">
                <h3 class="mb-0 fw-bold">Dasbor Penguji</h3>
                <p class="small m-0" style="color: var(--color-text-desc);">
                    Ringkasan mahasiswa yang Anda uji dan jadwal sidang Anda.
                </p>
            </div>
            <span class="badge px-3 py-2 fw-medium rounded-pill"
                  style="background-color: var(--color-secondary); color: var(--primary); font-size: 0.8125rem;">
                <?= $e($academicPeriodLabel) ?>
            </span>
        </div>

        <!-- Row: 3 Summary Cards -->
        <section class="row g-3" aria-label="Ringkasan agenda penguji">
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm p-4 h-100 bg-white">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: var(--primary);">
                                TOTAL MAHASISWA DIUJI
                            </div>
                            <div class="fw-bold my-1" style="font-size: 2.25rem; line-height: 1.1; color: var(--color-text);">
                                <?= (int) $stats['total_mahasiswa'] ?>
                            </div>
                            <div class="small mt-1" style="font-size: 0.8rem; color: var(--color-text-desc);">
                                <?= (int) $stats['total_sempro'] ?> Sempro, <?= (int) $stats['total_skripsi'] ?> Skripsi
                            </div>
                        </div>
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 44px; height: 44px; background-color: var(--color-secondary); color: var(--primary);">
                            <i class="bi bi-mortarboard fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm p-4 h-100 bg-white">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: var(--primary);">
                                PERLU PENILAIAN / REVISI
                            </div>
                            <div class="fw-bold my-1" style="font-size: 2.25rem; line-height: 1.1; color: var(--color-text);">
                                <?= (int) $stats['perlu_penilaian'] ?>
                            </div>
                            <div class="small mt-1" style="font-size: 0.8rem; color: var(--color-text-desc);">
                                <?= (int) $stats['perlu_penilaian'] ?> mahasiswa menunggu penilaian atau ACC
                            </div>
                        </div>
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 44px; height: 44px; background-color: var(--color-secondary); color: var(--primary);">
                            <i class="bi bi-clipboard-check fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm p-4 h-100 bg-white">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: var(--primary);">
                                JADWAL SIDANG MINGGU INI
                            </div>
                            <div class="fw-bold my-1" style="font-size: 2.25rem; line-height: 1.1; color: var(--color-text);">
                                <?= (int) $stats['agenda_minggu_ini'] ?> Sesi
                            </div>
                            <div class="small mt-1" style="font-size: 0.8rem; color: var(--color-text-desc);">
                                <?= (int) $stats['seminar_proposal'] ?> Sesi Sempro, <?= (int) $stats['sidang_skripsi'] ?> Sesi Skripsi
                            </div>
                        </div>
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 44px; height: 44px; background-color: var(--color-secondary); color: var(--primary);">
                            <i class="bi bi-calendar-event fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section: Progres Penilaian & Revisi Mahasiswa -->
        <section class="card border-0 shadow-sm p-4 bg-white" aria-label="Progres penilaian dan revisi">
            <h5 class="fw-bold mb-1" style="color: var(--color-text); font-size: 1.05rem;">
                Progres Kelulusan Mahasiswa
            </h5>
            <div class="row g-3 mt-2">
                <?php foreach ($progres as $item): ?>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="border rounded-3 p-3 h-100 bg-white" style="border-color: var(--color-border) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold" style="font-size: 0.8125rem; color: var(--color-text);">
                                    <?= $e($item['title']) ?>
                                </span>
                                <span class="fw-bold" style="color: var(--primary); font-size: 0.8125rem;">
                                    <?= (int) $item['percentage'] ?>%
                                </span>
                            </div>
                            <div class="progress" style="height: 6px; background-color: var(--color-border); border-radius: 999px;">
                                <div class="progress-bar"
                                     role="progressbar"
                                     style="width: <?= (int) $item['percentage'] ?>%; background-color: var(--color-tertiary); border-radius: 999px;"
                                     aria-valuenow="<?= (int) $item['percentage'] ?>"
                                     aria-valuemin="0"
                                     aria-valuemax="100">
                                </div>
                            </div>
                            <div class="mt-2" style="font-size: 0.725rem; line-height: 1.35; color: var(--color-text-desc);">
                                <?= $e($item['description']) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Section: JADWAL & PENILAIAN SIDANG MAHASISWA -->
        <section class="card border-0 shadow-sm p-4 bg-white">
            <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3">
                <h5 class="fw-bold mb-0 text-uppercase" style="color: var(--primary); font-size: 0.95rem; letter-spacing: 0.03em;">
                    JADWAL &amp; PENILAIAN SIDANG MAHASISWA
                </h5>
                <?php if (empty($dashboardNotice)): ?>
                    <a href="<?= $e($jadwalUrl) ?>" class="text-decoration-none fw-semibold small d-inline-flex align-items-center gap-1" style="color: var(--primary);">
                        Lihat Detail <i class="bi bi-chevron-right" style="font-size: 0.75rem;"></i>
                    </a>
                <?php endif; ?>
            </div>

            <div class="border rounded overflow-hidden">
                <div class="table-responsive">
                    <table class="table tbl-sidang table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="py-2">Nama &amp; NIM</th>
                                <th class="py-2">Prodi &amp; Kelas</th>
                                <th class="py-2">Tipe &amp; Jadwal Sidang</th>
                                <th class="py-2">Status</th>
                                <th class="py-2 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($jadwalList === []): ?>
                                <tr>
                                    <td colspan="5" class="py-4 text-center" style="color: var(--color-text-desc);">
                                        Belum ada sidang yang ditugaskan kepada Anda.
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($jadwalList as $item): ?>
                                <?php $badgeStyle = $statusStyles[$item['status_key']] ?? $statusStyles['info']; ?>
                                <tr>
                                    <td class="py-2 fw-semibold">
                                        <div class="cell-ellipsis" title="<?= $e($item['nama']) ?>"><?= $e($item['nama']) ?></div>
                                        <div class="cell-sub cell-ellipsis">NIM: <?= $e($item['nim']) ?></div>
                                    </td>
                                    <td class="py-2">
                                        <div class="cell-ellipsis"><?= $e($item['prodi_kelas']) ?></div>
                                        <div class="cell-sub cell-ellipsis"><?= $e($item['program_studi']) ?></div>
                                    </td>
                                    <td class="py-2">
                                        <div class="fw-semibold" style="color: var(--color-text);">
                                            <?= $e($item['short_type']) ?> &mdash; <?= $e($item['tanggal_short']) ?>
                                        </div>
                                        <div class="cell-sub cell-ellipsis">
                                            <?= $e($item['lokasi']) ?>, <?= $e($item['jam_range']) ?>
                                        </div>
                                    </td>
                                    <td class="py-2">
                                        <span class="badge rounded-pill fw-semibold px-3 py-2" style="<?= $badgeStyle ?>">
                                            <?= $e($item['status_label']) ?>
                                        </span>
                                    </td>
                                    <td class="py-2 text-center">
                                        <a href="<?= $e(BASE_URL . '/' . $item['aksi_path']) ?>"
                                           class="btn btn-sidang btn-sm px-3">
                                            <?= $e($item['aksi_label']) ?> <i class="bi bi-chevron-right ms-1" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2" style="background: var(--bg-input);">
                    <small style="color: var(--color-text-desc);">
                        Menampilkan <strong style="color: var(--color-text);"><?= $from ?> - <?= $to ?></strong>
                        dari <strong style="color: var(--color-text);"><?= $totalMahasiswa ?></strong> <?= $e($itemLabel) ?>
                    </small>
                    <nav aria-label="Pagination">
                        <ul class="pagination pagination-sm mb-0 gap-1">
                            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link rounded" style="color: var(--color-text);"
                                   href="<?= $pageUrl(max(1, $currentPage - 1)) ?>">Sebelumnya</a>
                            </li>
                            <?php foreach ($pageItems as $i): ?>
                                <?php if ($i === null): ?>
                                    <li class="page-item disabled" aria-hidden="true">
                                        <span class="page-link rounded">&hellip;</span>
                                    </li>
                                    <?php continue; ?>
                                <?php endif; ?>
                                <li class="page-item">
                                    <?php if ($i === $currentPage): ?>
                                        <span class="page-link rounded text-white"
                                              aria-current="page"
                                              aria-label="Halaman <?= $i ?>, saat ini"
                                              style="background: var(--primary); border-color: var(--primary);">
                                            <?= $i ?>
                                        </span>
                                    <?php else: ?>
                                        <a class="page-link rounded" style="color: var(--color-text);"
                                           href="<?= $pageUrl($i) ?>"
                                           aria-label="Halaman <?= $i ?>">
                                            <?= $i ?>
                                        </a>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                            <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link rounded" style="color: var(--color-text);"
                                   href="<?= $pageUrl(min($totalPages, $currentPage + 1)) ?>">Selanjutnya</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

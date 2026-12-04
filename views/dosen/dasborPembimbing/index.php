<?php

$slug        = $slug ?? 'dosen/dasbor-pembimbing';
$modalName   = 'Mahasiswa';
$up          = '../..';              

// Pengaturan layout opsional
$menuKey     = $menuKey ?? 'dosen';    
$breadcrumb  = $breadcrumb ?? null;   

$itemLabel = 'Mahasiswa';

$flash = $flash ?? null;  

$stats = array_merge([
    'mahasiswa_bimbingan' => 0,
    'lulus_skripsi'       => 0,
    'menunggu_log'        => 0,
    'menunggu_log_mhs'    => 0,
    'jadwal_minggu_ini'   => '0 Sesi',
], $stats ?? []);

$dosenNama      = $dosenNama      ?? 'Dosen Pembimbing';
$progres        = $progres        ?? [];
$mahasiswaList  = $mahasiswaList  ?? [];
$totalMahasiswa = (int) ($totalMahasiswa ?? count($mahasiswaList));
$total          = (int) ($total ?? $totalMahasiswa);
$perPage        = max(1, (int) ($perPage ?? 5));
$totalPages     = max(1, (int) ($totalPages ?? ceil($total / $perPage)));
$currentPage    = min($totalPages, max(1, (int) ($currentPage ?? 1)));
$from           = (int) ($from ?? ($total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0));
$to             = (int) ($to ?? ($total > 0 ? min($total, $from + count($mahasiswaList) - 1) : 0));
$tahunAjaran    = $tahunAjaran ?? 'Periode akademik aktif belum ditetapkan';
$siklusLabel    = $siklusLabel ?? 'Periode akademik aktif belum ditetapkan';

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

// URL halaman pagination, sudah di-escape untuk dipakai di atribut href
$pageUrl = fn($p) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(array_filter(['page' => $p]))
);

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/' . $up . '/layout/header.php';

// form.php (modal) dimuat hanya kalau filenya ada, supaya halaman tidak error saat form belum dibuat
$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

    <div class="d-flex flex-column gap-4">

        <?php if (!empty($flash['message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">
            <!-- Header: Title & Academic Year -->
            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                <div class="d-flex flex-column gap-1">
                    <h3 class="mb-0 fw-bold">Dasbor Pembimbing</h3>
                    <p class="small m-0" style="color: var(--color-text-desc);">
                        Ringkasan progres bimbingan mahasiswa dan jadwal bimbingan Anda.
                    </p>
                </div>
                <span class="badge px-3 py-2 fw-medium rounded-pill" style="background-color: var(--color-secondary); color: var(--primary); font-size: 0.8125rem;">
                    <?= $e($tahunAjaran) ?>
                </span>
            </div>

            <?php if (!empty($dashboardNotice)): ?>
                <div class="alert alert-info mb-0" role="status"><?= $e($dashboardNotice) ?></div>
            <?php endif; ?>

            <!-- Row: 3 Summary Cards -->
            <div class="row g-3">
                <!-- Card 1: Mahasiswa Bimbingan -->
                <div class="col-12 col-md-4">
                    <div class="card border-0 shadow-sm p-4 h-100 bg-white">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: var(--primary);">
                                    MAHASISWA BIMBINGAN
                                </div>
                                <div class="fw-bold my-1" style="font-size: 2.25rem; line-height: 1.1; color: var(--color-text);">
                                    <?= $e($stats['mahasiswa_bimbingan']) ?>
                                </div>
                                <div class="small mt-1" style="font-size: 0.8rem; color: var(--color-text-desc);">
                                    <?= $e($stats['lulus_skripsi']) ?> mahasiswa berhasil lulus skripsi
                                </div>
                            </div>
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width: 44px; height: 44px; background-color: var(--color-secondary); color: var(--primary);">
                                <i class="bi bi-person-workspace fs-5"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Menunggu Log Bimbingan -->
                <div class="col-12 col-md-4">
                    <div class="card border-0 shadow-sm p-4 h-100 bg-white">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: var(--primary);">
                                    MENUNGGU LOG BIMBINGAN
                                </div>
                                <div class="fw-bold my-1" style="font-size: 2.25rem; line-height: 1.1; color: var(--color-text);">
                                    <?= $e($stats['menunggu_log']) ?>
                                </div>
                                <div class="small mt-1" style="font-size: 0.8rem; color: var(--color-text-desc);">
                                    <?= $e($stats['menunggu_log']) ?> mahasiswa menunggu persetujuan
                                </div>
                            </div>
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width: 44px; height: 44px; background-color: var(--color-secondary); color: var(--primary);">
                                <i class="bi bi-clock fs-5"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Jadwal Bimbingan Minggu Ini -->
                <div class="col-12 col-md-4">
                    <div class="card border-0 shadow-sm p-4 h-100 bg-white">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: var(--primary);">
                                    JADWAL BIMBINGAN MINGGU INI
                                </div>
                                <div class="fw-bold my-1" style="font-size: 2.25rem; line-height: 1.1; color: var(--color-text);">
                                    <?= $e($stats['jadwal_minggu_ini']) ?>
                                </div>
                                <div class="small mt-1" style="font-size: 0.8rem;">
                                    <?php if (empty($dashboardNotice)): ?>
                                        <a href="<?= $e(BASE_URL . '/dosen/jadwal-pembimbing') ?>" class="text-decoration-none fw-medium" style="color: var(--primary);">
                                            Lihat jadwal bimbingan <i class="bi bi-chevron-right" style="font-size: 0.7rem;"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width: 44px; height: 44px; background-color: var(--color-secondary); color: var(--primary);">
                                <i class="bi bi-calendar-event fs-5"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section: Progres Kelulusan Mahasiswa -->
            <div class="card border-0 shadow-sm p-4 bg-white">
                <h5 class="fw-bold mb-1" style="color: var(--color-text); font-size: 1.05rem;">
                    Progres Kelulusan Mahasiswa
                </h5>
                <div class="small mb-3" style="font-size: 0.8rem; color: var(--color-text-desc);">
                    Pemantauan mahasiswa pada siklus <?= $e($siklusLabel) ?>
                </div>

                <div class="row g-3">
                    <?php foreach ($progres as $item): ?>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="border rounded-3 p-3 h-100 bg-white" style="border-color: var(--color-border) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold" style="font-size: 0.8125rem; color: var(--color-text);">
                                    <?= $e($item['title']) ?>
                                </span>
                                <span class="fw-bold" style="color: var(--success); font-size: 0.8125rem;">
                                    <?= $item['percentage'] ?>%
                                </span>
                            </div>
                            <div class="progress" style="height: 6px; background-color: var(--color-border); border-radius: 999px;">
                                <div class="progress-bar"
                                     role="progressbar"
                                     style="width: <?= $item['percentage'] ?>%; background-color: var(--color-tertiary); border-radius: 999px;"
                                     aria-valuenow="<?= $item['percentage'] ?>"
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
            </div>

            <!-- Section: DAFTAR MAHASISWA & SIDANG (Table Card) -->
            <div class="card border-0 shadow-sm p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-uppercase" style="color: var(--primary); font-size: 0.95rem; letter-spacing: 0.03em;">
                        DAFTAR MAHASISWA & SIDANG
                    </h5>
                    <?php if (empty($dashboardNotice)): ?>
                        <a href="<?= $e(BASE_URL . '/dosen/mahasiswa-bimbingan') ?>" class="text-decoration-none fw-semibold small d-inline-flex align-items-center gap-1" style="color: var(--primary);">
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
                                    <th class="py-2">Total Bimbingan</th>
                                    <th class="py-2 text-center">Detail</th>
                                    <th class="py-2 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($mahasiswaList === []): ?>
                                <tr>
                                    <td colspan="5" class="py-4 text-center" style="color: var(--color-text-desc);">
                                        Belum ada mahasiswa bimbingan aktif.
                                    </td>
                                </tr>
                                <?php endif; ?>
                                <?php foreach ($mahasiswaList as $m): ?>
                                <?php
                                    $mhsId = $m['mahasiswa_id'] ?? $m['id'];
                                    $isSkripsi = ((int) ($m['has_skripsi'] ?? 0) === 1) || (($m['tahap'] ?? '') === 'skripsi');
                                    $logbookRoute = $isSkripsi ? 'bimbingan-skripsi' : 'bimbingan-proposal';
                                ?>
                                <tr>
                                    <td class="py-2 fw-semibold">
                                        <div class="cell-ellipsis" title="<?= $e($m['nama']) ?>"><?= $e($m['nama']) ?></div>
                                        <div class="cell-sub cell-ellipsis">NIM: <?= $e($m['nim']) ?></div>
                                    </td>
                                    <td class="py-2"><?= $e($m['prodi_kelas']) ?></td>
                                    <td class="py-2"><?= $e($m['total_bimbingan']) ?></td>
                                    <td class="py-2 text-center">
                                        <a href="<?= $e(BASE_URL . '/dosen/mahasiswa-bimbingan/' . rawurlencode((string) $mhsId)) ?>"
                                           class="btn btn-lihat btn-sm px-3">
                                            <i class="bi bi-eye-fill me-1" aria-hidden="true"></i> Lihat
                                        </a>
                                    </td>
                                    <td class="py-2 text-center">
                                        <a href="<?= $e(BASE_URL . '/dosen/' . $logbookRoute . '/' . rawurlencode((string) $mhsId)) ?>"
                                           class="btn btn-sidang btn-sm px-3">
                                            Logbook <i class="bi bi-chevron-right ms-1" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Table Footer / Pagination -->
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2" style="background: var(--bg-input);">
                        <small style="color: var(--color-text-desc);">
                            Menampilkan <strong style="color: var(--color-text);"><?= $from ?> - <?= $to ?></strong>
                            dari <strong style="color: var(--color-text);"><?= $totalMahasiswa ?></strong> <?= $e(strtolower($itemLabel)) ?>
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
            </div>

        </div>
    </div>

    <script>
    </script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

<?php
// ====================================================================
// PENGATURAN HALAMAN INI
// ====================================================================
$slug      = $slug      ?? 'dosen/dasbor-penguji';
$up        = '../..';   // views/dosen/dasborPenguji/ -> views/

$menuKey   = $menuKey   ?? 'dosen';
$itemLabel = 'Mahasiswa';

// ====================================================================
// DATA DARI CONTROLLER (semua punya nilai bawaan yang aman)
// ====================================================================
$flash = $flash ?? null;

$stats = array_merge([
    'total_diuji'      => 0,
    'sempro_count'     => 0,
    'skripsi_count'    => 0,
    'perlu_penilaian'  => 0,
    'jadwal_minggu_ini' => '0 Sesi',
    'sempro_minggu'    => 0,
    'skripsi_minggu'   => 0,
], $stats ?? []);

$dosenNama   = $dosenNama   ?? 'Dosen Penguji';
$progres     = $progres     ?? [];
$sidangList  = $sidangList  ?? [];
$total       = (int) ($total ?? count($sidangList));
$perPage     = (int) ($perPage ?? 5);
$currentPage = (int) ($currentPage ?? 1);
$totalPages  = (int) ($totalPages ?? max(1, (int) ceil($total / $perPage)));
$from        = $from ?? ($total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0);
$to          = $to   ?? ($total > 0 ? min($total, $from + count($sidangList) - 1) : 0);
$tahunAjaran = $tahunAjaran ?? 'Periode Akademik Belum Aktif';

// URL halaman pagination
$pageUrl = fn($p) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(array_filter(['page' => $p]))
);

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Peta warna badge status
$statusBadgeMap = [
    'Belum Dinilai'  => ['bg' => '#FEF3C7', 'color' => '#D97706'],
    'Menunggu Revisi' => ['bg' => '#EDE9FE', 'color' => '#7C3AED'],
    'Revisi Perlu ACC' => ['bg' => '#DBEAFE', 'color' => '#1D4ED8'],
    'Selesai & Lulus' => ['bg' => '#D1FAE5', 'color' => '#059669'],
    'Tidak Lulus'    => ['bg' => '#FEE2E2', 'color' => '#DC2626'],
];

require_once __DIR__ . '/' . $up . '/layout/header.php';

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

            <!-- Header: Welcome & Academic Year -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                <h3 class="fw-bold mb-0 text-dark" style="font-size: 1.5rem; letter-spacing: -0.01em;">
                    Selamat Datang, Dosen Penguji
                </h3>
                <span class="badge px-3 py-2 fw-medium rounded-pill"
                      style="background-color: #eaf3fd; color: #004684; font-size: 0.8125rem;">
                    <?= $e($tahunAjaran) ?>
                </span>
            </div>

            <!-- Row: 3 Summary Cards -->
            <div class="row g-3 mb-4">

                <!-- Card 1: Total Mahasiswa Diuji -->
                <div class="col-12 col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-bold text-uppercase mb-1"
                                     style="font-size: 0.75rem; letter-spacing: 0.04em; color: #004684;">
                                    TOTAL MAHASISWA DIUJI
                                </div>
                                <div class="fw-bold my-1"
                                     style="font-size: 2.25rem; line-height: 1.1; color: #0f172a;">
                                    <?= $e($stats['total_diuji']) ?>
                                </div>
                                <div class="text-muted small mt-1" style="font-size: 0.8rem;">
                                    <?= $e($stats['sempro_count']) ?> Sempro,
                                    <?= $e($stats['skripsi_count']) ?> Skripsi
                                </div>
                            </div>
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width: 44px; height: 44px; background-color: #e0f2fe; color: #0284c7;">
                                <i class="bi bi-mortarboard fs-5"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Perlu Penilaian / Revisi -->
                <div class="col-12 col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-bold text-uppercase mb-1"
                                     style="font-size: 0.75rem; letter-spacing: 0.04em; color: #004684;">
                                    PERLU PENILAIAN / REVISI
                                </div>
                                <div class="fw-bold my-1"
                                     style="font-size: 2.25rem; line-height: 1.1; color: #0f172a;">
                                    <?= $e($stats['perlu_penilaian']) ?>
                                </div>
                                <div class="text-muted small mt-1" style="font-size: 0.8rem;">
                                    <?= $e($stats['perlu_penilaian']) ?> Mahasiswa menunggu persetujuan
                                </div>
                            </div>
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width: 44px; height: 44px; background-color: #fef3c7; color: #d97706;">
                                <i class="bi bi-clipboard-check fs-5"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Jadwal Sidang Minggu Ini -->
                <div class="col-12 col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-bold text-uppercase mb-1"
                                     style="font-size: 0.75rem; letter-spacing: 0.04em; color: #004684;">
                                    JADWAL SIDANG MINGGU INI
                                </div>
                                <div class="fw-bold my-1"
                                     style="font-size: 2.25rem; line-height: 1.1; color: #0f172a;">
                                    <?= $e($stats['jadwal_minggu_ini']) ?>
                                </div>
                                <div class="text-muted small mt-1" style="font-size: 0.8rem;">
                                    <?= $e($stats['sempro_minggu']) ?> Sesi Sempro,
                                    <?= $e($stats['skripsi_minggu']) ?> Sesi Skripsi
                                </div>
                            </div>
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width: 44px; height: 44px; background-color: #e0f2fe; color: #0284c7;">
                                <i class="bi bi-calendar-event fs-5"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section: Progres Kelulusan Mahasiswa -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                <h5 class="fw-bold mb-3" style="color: #0f172a; font-size: 1.05rem;">
                    Progres Kelulusan Mahasiswa
                </h5>

                <?php if (empty($progres)): ?>
                    <p class="text-muted small mb-0">Belum ada data progres kelulusan.</p>
                <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($progres as $item): ?>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="border rounded-3 p-3 h-100 bg-white" style="border-color: #e2e8f0 !important;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold text-dark" style="font-size: 0.8125rem;">
                                    <?= $e($item['title']) ?>
                                </span>
                                <span class="fw-bold" style="color: <?= $item['bar_color'] ?>; font-size: 0.8125rem;">
                                    <?= (int) $item['percentage'] ?>%
                                </span>
                            </div>
                            <div class="progress mb-2" style="height: 6px; background-color: #e2e8f0; border-radius: 999px;">
                                <div class="progress-bar"
                                     role="progressbar"
                                     style="width: <?= (int) $item['percentage'] ?>%; background-color: <?= $item['bar_color'] ?>; border-radius: 999px;"
                                     aria-valuenow="<?= (int) $item['percentage'] ?>"
                                     aria-valuemin="0"
                                     aria-valuemax="100">
                                </div>
                            </div>
                            <div class="text-muted" style="font-size: 0.75rem;">
                                <?= $e($item['description']) ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Section: JADWAL & PENILAIAN SIDANG MAHASISWA (Table Card) -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-uppercase"
                        style="color: #004684; font-size: 0.95rem; letter-spacing: 0.03em;">
                        JADWAL &amp; PENILAIAN SIDANG MAHASISWA
                    </h5>
                    <a href="<?= $e(BASE_URL . '/dosen/jadwal-penguji') ?>"
                       class="text-decoration-none fw-semibold small d-inline-flex align-items-center gap-1"
                       style="color: #004684;">
                        Lihat Detail <i class="bi bi-chevron-right" style="font-size: 0.75rem;"></i>
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="border-collapse: separate; border-spacing: 0;">
                        <thead style="background-color: #eef5fc;">
                            <tr>
                                <th class="py-3 px-3 fw-bold small text-uppercase border-0 rounded-start"
                                    style="color: #004684; font-size: 0.75rem; letter-spacing: 0.05em;">
                                    NAMA &amp; NIM
                                </th>
                                <th class="py-3 px-3 fw-bold small text-uppercase border-0"
                                    style="color: #004684; font-size: 0.75rem; letter-spacing: 0.05em;">
                                    PRODI &amp; KELAS
                                </th>
                                <th class="py-3 px-3 fw-bold small text-uppercase border-0"
                                    style="color: #004684; font-size: 0.75rem; letter-spacing: 0.05em;">
                                    TIPE &amp; JADWAL SIDANG
                                </th>
                                <th class="py-3 px-3 fw-bold small text-uppercase border-0 text-center"
                                    style="color: #004684; font-size: 0.75rem; letter-spacing: 0.05em;">
                                    STATUS
                                </th>
                                <th class="py-3 px-3 fw-bold small text-uppercase border-0 text-center rounded-end"
                                    style="color: #004684; font-size: 0.75rem; letter-spacing: 0.05em;">
                                    AKSI
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($sidangList)): ?>
                            <tr>
                                <td colspan="5" class="py-4 text-center text-muted small">
                                    Belum ada jadwal sidang yang ditugaskan.
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($sidangList as $row): ?>
                            <?php
                                $labelSidang = ucfirst((string) ($row['jenis_sidang'] ?? ''));
                                $tglFormatted = '';
                                if (!empty($row['tanggal'])) {
                                    $tgl = DateTime::createFromFormat('Y-m-d', $row['tanggal']);
                                    $tglFormatted = $tgl ? $tgl->format('d M Y') : $row['tanggal'];
                                }
                                $jamRange = '';
                                if (!empty($row['jam_mulai']) && !empty($row['jam_selesai'])) {
                                    $jamRange = $row['jam_mulai'] . ' - ' . $row['jam_selesai'] . ' WIB';
                                }
                                $lokasi = !empty($row['lokasi']) ? $row['lokasi'] : '';

                                $statusLabel = $row['status_label'] ?? 'Belum Dinilai';
                                $badge = $statusBadgeMap[$statusLabel] ?? ['bg' => '#F3F4F6', 'color' => '#6B7280'];
                                $aksiLabel = $row['aksi_label'] ?? 'Lihat';
                                $aksiRoute = $row['aksi_route'] ?? '#';
                            ?>
                            <tr>
                                <td class="py-3 px-3" style="border-bottom: 1px solid #f1f5f9;">
                                    <div class="fw-bold text-dark" style="font-size: 0.875rem;">
                                        <?= $e($row['nama']) ?>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        NIM: <?= $e($row['nim']) ?>
                                    </div>
                                </td>
                                <td class="py-3 px-3" style="border-bottom: 1px solid #f1f5f9;">
                                    <div class="fw-medium text-dark" style="font-size: 0.8125rem;">
                                        <?= $e($row['prodi_kelas']) ?>
                                    </div>
                                </td>
                                <td class="py-3 px-3" style="border-bottom: 1px solid #f1f5f9;">
                                    <div class="fw-semibold text-dark" style="font-size: 0.8125rem;">
                                        <?= $e($labelSidang) ?>
                                        <?php if ($tglFormatted): ?>
                                            &mdash; <?= $e($tglFormatted) ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($lokasi || $jamRange): ?>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        <?php if ($lokasi): ?><?= $e($lokasi) ?><?php endif; ?>
                                        <?php if ($lokasi && $jamRange): ?>, <?php endif; ?>
                                        <?php if ($jamRange): ?><?= $e($jamRange) ?><?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-3 text-center" style="border-bottom: 1px solid #f1f5f9;">
                                    <span class="badge rounded-pill px-3 py-1 fw-semibold"
                                          style="background-color: <?= $badge['bg'] ?>; color: <?= $badge['color'] ?>; font-size: 0.75rem;">
                                        <?= $e($statusLabel) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center" style="border-bottom: 1px solid #f1f5f9;">
                                    <a href="<?= $e(BASE_URL . '/' . $aksiRoute) ?>"
                                       class="btn btn-sm text-white rounded-pill px-3 py-1 fw-medium d-inline-flex align-items-center gap-1"
                                       style="background-color: #003b73; border: none; font-size: 0.775rem;">
                                        <?= $e($aksiLabel) ?>
                                        <i class="bi bi-chevron-right" style="font-size: 0.65rem;"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Table Footer / Pagination -->
                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 pt-3 gap-2">
                    <div class="text-muted small" style="font-size: 0.8rem;">
                        Menampilkan <?= (int) $from ?> - <?= (int) $to ?> dari <?= (int) $total ?> <?= htmlspecialchars($itemLabel) ?>
                    </div>
                    <nav aria-label="Pagination">
                        <ul class="pagination pagination-sm mb-0 gap-1 align-items-center">
                            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                <?php if ($currentPage <= 1): ?>
                                    <span class="page-link border-0 text-muted bg-transparent px-2" style="font-size: 0.8rem;">
                                        Sebelumnya
                                    </span>
                                <?php else: ?>
                                    <a class="page-link border-0 text-dark bg-transparent px-2"
                                       href="<?= $pageUrl(max(1, $currentPage - 1)) ?>"
                                       style="font-size: 0.8rem;">
                                        Sebelumnya
                                    </a>
                                <?php endif; ?>
                            </li>
                            <?php for ($i = 1; $i <= max(1, $totalPages); $i++): ?>
                                <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                                    <?php if ($i === $currentPage): ?>
                                        <span class="page-link rounded-2 px-3 fw-bold"
                                              style="background-color: #003b73; border-color: #003b73; font-size: 0.8rem;">
                                            <?= $i ?>
                                        </span>
                                    <?php else: ?>
                                        <a class="page-link rounded-2 text-dark border px-3"
                                           href="<?= $pageUrl($i) ?>"
                                           style="font-size: 0.8rem;">
                                            <?= $i ?>
                                        </a>
                                    <?php endif; ?>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                <?php if ($currentPage >= $totalPages): ?>
                                    <span class="page-link border-0 text-muted bg-transparent px-2" style="font-size: 0.8rem;">
                                        Selanjutnya
                                    </span>
                                <?php else: ?>
                                    <a class="page-link border-0 text-dark bg-transparent px-2"
                                       href="<?= $pageUrl(min($totalPages, $currentPage + 1)) ?>"
                                       style="font-size: 0.8rem;">
                                        Selanjutnya
                                    </a>
                                <?php endif; ?>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>

        </div>
    </div>

    <script>
    </script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

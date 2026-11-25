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
$page = max(1, (int) ($page ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
$minimalBimbingan = $minimalBimbingan ?? null;
$academicPeriodLabel = $academicPeriodLabel ?? 'Periode akademik aktif belum ditetapkan';
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$pageUrl = static function ($pageNumber) use ($routeSlug, $search, $sort) {
    return BASE_URL . '/dosen/' . $routeSlug . '?' . http_build_query([
        'page' => $pageNumber,
        'q' => $search,
        'sort' => $sort,
    ]);
};

require_once __DIR__ . '/' . $up . '/layout/header.php';
$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

<style>
    .main:has(.bp-page) { background:#F8FAFC; }
    .bp-page { --color-text:#1E293B;--color-bg:#F8FAFC;width:100%;min-width:0;margin:0;padding:10px 4px 24px;color:var(--color-text);font-family:inherit; }
    .bp-page h1,.bp-page h2,.bp-page h3 { font-family:inherit; }
    .bp-title { color:var(--color-text);font-size:1.75rem;font-weight:700;margin:0 0 2px; }
    .bp-subtitle { color:var(--color-text-desc);font-size:12px;margin:0; }
    .bp-period { background:#eaf3fd;border-radius:999px;color:#004684;font-size:0.8125rem;font-weight:500;padding:0.5rem 0.75rem;white-space:nowrap; }
    .bp-card { background:#fff;border:1px solid var(--color-border);border-radius:var(--radius-md);box-shadow:var(--shadow-sm); }
    .bp-toolbar { display:flex;align-items:center;gap:12px;padding:17px 18px 13px; }
    .bp-search { position:relative;flex:1;min-width:170px; }
    .bp-search i { position:absolute;top:50%;left:12px;color:var(--color-text-desc);transform:translateY(-50%); }
    .bp-search input { width:100%;height:38px;border:1px solid var(--color-secondary);border-radius:8px;padding:7px 12px 7px 35px;font-size:14px; }
    .bp-sort { height:38px;width:145px;border:1px solid var(--color-secondary);border-radius:8px;padding:6px 11px;color:var(--color-text);font-size:12px; }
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
    @media(max-width:767.98px) {
        .bp-toolbar { align-items:stretch;flex-direction:column; }
        .bp-sort { width:100%; }
        .bp-table-footer { align-items:flex-start;flex-direction:column;gap:8px; }
        .bp-table th,.bp-table td { padding-left:8px;padding-right:8px; }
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
                <span class="bp-period"><?= $e($academicPeriodLabel) ?></span>
            </div>

            <section class="bp-card mb-2" aria-label="Daftar mahasiswa bimbingan">
                <form class="bp-toolbar" method="get" action="<?= $e(BASE_URL) ?>/dosen/<?= $e($routeSlug) ?>">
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
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

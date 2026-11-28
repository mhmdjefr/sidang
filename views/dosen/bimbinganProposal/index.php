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
    .bp-page { width:100%;min-width:0;margin:0;padding:10px 4px 24px;color:var(--color-text);font-family:inherit; }
    .bp-page h1,.bp-page h2,.bp-page h3 { font-family:inherit; }
    .bp-period { background:var(--color-secondary,#E8F1FA);border-radius:999px;color:var(--primary,#004684);font-size:0.8125rem;font-weight:500;padding:0.5rem 0.75rem;white-space:nowrap; }
    .bp-card { background:#fff;border:1px solid var(--color-border);border-radius:var(--radius-md);box-shadow:var(--shadow-sm); }
    .bp-toolbar { display:flex;align-items:center;gap:12px;padding:17px 18px 13px; }
    .bp-search { position:relative;flex:1;min-width:170px; }
    .bp-search i { position:absolute;top:50%;left:12px;color:var(--color-text-desc);transform:translateY(-50%); }
    .bp-search input { width:100%;height:38px;border:1px solid var(--color-border);border-radius:8px;padding:7px 12px 7px 35px;font-size:14px;color:var(--color-text); }
    .bp-sort { height:38px;width:165px;border:1px solid var(--primary);border-radius:8px;padding:6px 11px;color:var(--color-text);font-size:14px;background:#fff; }
    .bp-thesis { display:block;max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }
    @media(max-width:767.98px) {
        .bp-toolbar { align-items:stretch;flex-direction:column; }
        .bp-sort { width:100%; }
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
                <div class="d-flex flex-column gap-1">
                    <h3 class="mb-0 fw-bold"><?= $e($pageTitle) ?></h3>
                    <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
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

                <div class="border rounded overflow-hidden mx-3 mb-3">
                    <div class="table-responsive">
                        <table class="table tbl-sidang table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="py-2">Nama Mahasiswa &amp; NIM</th>
                                    <th class="py-2">Prodi &amp; Kelas</th>
                                    <th class="py-2"><?= $e($judulLabel) ?></th>
                                    <th class="py-2">Total Logbook</th>
                                    <th class="py-2 text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($dataList): ?>
                                <?php foreach ($dataList as $student): ?>
                                    <tr>
                                        <td class="py-2 fw-semibold">
                                            <div class="cell-ellipsis" title="<?= $e($student['nama']) ?>"><?= $e($student['nama']) ?></div>
                                            <div class="cell-sub cell-ellipsis">NIM: <?= $e($student['nim']) ?></div>
                                        </td>
                                        <td class="py-2"><?= $e($student['prodi_kelas']) ?></td>
                                        <td class="py-2">
                                            <span class="bp-thesis" title="<?= $e($student['judul'] ?: 'Judul belum tersedia') ?>">
                                                <?= $e($student['judul'] ?: 'Judul belum tersedia') ?>
                                            </span>
                                        </td>
                                        <td class="py-2">
                                            <div><?= (int) $student['total_logbook'] ?></div>
                                            <div class="cell-sub">
                                                <?= (int) $student['terverifikasi'] ?>
                                                <?= $minimalBimbingan !== null ? '/' . (int) $minimalBimbingan : '' ?>
                                                Disetujui
                                            </div>
                                        </td>
                                        <td class="py-2 text-end">
                                            <a class="btn btn-sidang btn-sm px-3" href="<?= $e(BASE_URL) ?>/dosen/<?= $e($routeSlug) ?>/<?= $e($student['id']) ?>">
                                                Logbook <i class="bi bi-chevron-right ms-1" aria-hidden="true"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5" style="color: var(--color-text-desc);">
                                        <?= $search === '' ? 'Belum ada mahasiswa bimbingan aktif.' : 'Mahasiswa tidak ditemukan.' ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php
                    $window = 2;
                    $start = max(1, $page - $window);
                    $end = min($totalPages, $page + $window);
                    ?>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2" style="background: var(--bg-input);">
                        <small style="color: var(--color-text-desc);">
                            Menampilkan <strong style="color: var(--color-text);"><?= (int) $from ?> - <?= (int) $to ?></strong>
                            dari <strong style="color: var(--color-text);"><?= (int) $totalMahasiswa ?></strong> mahasiswa
                        </small>

                        <nav aria-label="Pagination">
                            <ul class="pagination pagination-sm mb-0 gap-1">
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link rounded" style="color: var(--color-text);"
                                       href="<?= $e($pageUrl(max(1, $page - 1))) ?>">Sebelumnya</a>
                                </li>

                                <?php if ($start > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link rounded" style="color: var(--color-text);" href="<?= $e($pageUrl(1)) ?>">1</a>
                                    </li>
                                    <?php if ($start > 2): ?>
                                        <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php for ($pageNumber = $start; $pageNumber <= $end; $pageNumber++): ?>
                                    <li class="page-item">
                                        <?php if ($pageNumber === $page): ?>
                                            <span class="page-link rounded text-white" aria-current="page"
                                                  style="background: var(--primary); border-color: var(--primary);"><?= $pageNumber ?></span>
                                        <?php else: ?>
                                            <a class="page-link rounded" style="color: var(--color-text);"
                                               href="<?= $e($pageUrl($pageNumber)) ?>"><?= $pageNumber ?></a>
                                        <?php endif; ?>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($end < $totalPages): ?>
                                    <?php if ($end < $totalPages - 1): ?>
                                        <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                    <?php endif; ?>
                                    <li class="page-item">
                                        <a class="page-link rounded" style="color: var(--color-text);"
                                           href="<?= $e($pageUrl($totalPages)) ?>"><?= $totalPages ?></a>
                                    </li>
                                <?php endif; ?>

                                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link rounded" style="color: var(--color-text);"
                                       href="<?= $e($pageUrl(min($totalPages, $page + 1))) ?>">Selanjutnya</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

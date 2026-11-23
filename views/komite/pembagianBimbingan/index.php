<?php
$slug = 'komite/pembagian-bimbingan';
$modalName = 'PembagianBimbingan';
$up = '../..';
$columns = [
    'dosen' => 'Dosen Pembimbing',
    'total_mahasiswa' => 'Total Mahasiswa',
];
$widths = [
    'dosen' => 46,
    'total_mahasiswa' => 22,
];
$sortOptions = [];
$searchPlaceholder = 'Cari nama dosen atau NIP...';
$itemLabel = 'dosen pembimbing';
$modalFormId = 'modalForm' . $modalName;

$rows = $rows ?? [];
$dosenList = $dosenList ?? [];
$pilihanKelompok = $pilihanKelompok ?? [];
$search = $search ?? '';
$total = (int) ($total ?? count($rows));
$perPage = (int) ($perPage ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$flash = $flash ?? null;

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to = $total > 0 ? $from + count($rows) - 1 : 0;
$pageUrl = fn($page) => BASE_URL . '/' . $slug . '?' . http_build_query([
    'page' => $page,
    'q' => $search,
]);

require_once __DIR__ . '/' . $up . '/layout/header.php';
require __DIR__ . '/form.php';
?>

<div class="d-flex flex-column gap-4">
    <div class="d-flex flex-column gap-1">
        <h3 class="mb-0 fw-bold">Manajemen Pembagian Bimbingan</h3>
        <p class="small m-0 text-secondary">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <div class="main-content">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <form action="<?= $e(BASE_URL . '/' . $slug) ?>" method="GET" role="search" class="d-flex gap-2 pb-3 border-bottom">
                    <input type="search" name="q" class="form-control input-sidang" placeholder="<?= $e($searchPlaceholder) ?>"
                           value="<?= $e($search) ?>" aria-label="<?= $e($searchPlaceholder) ?>">
                    <button type="submit" class="btn btn-sidang d-inline-flex align-items-center gap-2 text-nowrap">
                        <i class="bi bi-search"></i> Cari
                    </button>
                </form>

                <div class="d-flex justify-content-end py-3">
                    <button type="button" class="btn btn-sidang d-inline-flex align-items-center gap-2"
                            data-bs-toggle="modal" data-bs-target="#<?= $e($modalFormId . '-tambah') ?>">
                        <i class="bi bi-plus-lg"></i> Tambah Data
                    </button>
                </div>

                <?php if (!$rows): ?>
                    <div class="text-center p-5 border rounded">
                        <i class="bi bi-inbox text-muted fs-1"></i>
                        <?php if ($search !== ''): ?>
                            <p class="mt-3 mb-3 text-secondary">Tidak ada dosen pembimbing yang cocok dengan pencarian.</p>
                            <a href="<?= $e(BASE_URL . '/' . $slug) ?>" class="btn btn-outline-secondary btn-sm">Hapus pencarian</a>
                        <?php else: ?>
                            <p class="mt-3 mb-0 text-secondary">Belum ada dosen dengan mahasiswa bimbingan.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="border rounded overflow-hidden">
                        <div class="table-responsive">
                            <table class="table tbl-sidang table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <?php foreach ($columns as $key => $label): ?>
                                            <th class="py-2" style="width: <?= (int) ($widths[$key] ?? 0) ?>%;"><?= $e($label) ?></th>
                                        <?php endforeach; ?>
                                        <th class="py-2 text-center">Detail</th>
                                        <th class="py-2 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <tr>
                                            <td class="py-2">
                                                <div class="cell-ellipsis fw-semibold" title="<?= $e($row['dosen']) ?>"><?= $e($row['dosen']) ?></div>
                                                <div class="cell-sub cell-ellipsis">NIP: <?= $e($row['nip']) ?></div>
                                            </td>
                                            <td class="py-2 text-center fw-semibold"><?= (int) $row['total_mahasiswa'] ?></td>
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-lihat btn-sm"
                                                        data-bs-toggle="modal" data-bs-target="#<?= $e($modalFormId . '-detail-' . $row['dosen_id']) ?>">
                                                    <i class="bi bi-eye-fill"></i> Lihat
                                                </button>
                                            </td>
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-sidang btn-sm"
                                                        data-bs-toggle="modal" data-bs-target="#<?= $e($modalFormId . '-ubah-' . $row['dosen_id']) ?>">
                                                    Edit
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php
                        $window = 2;
                        $start = max(1, $currentPage - $window);
                        $end = min($totalPages, $currentPage + $window);
                        ?>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2" style="background: var(--bg-input);">
                            <small style="color: var(--color-text-desc);">
                                Menampilkan <strong class="text-dark"><?= $from ?> - <?= $to ?></strong>
                                dari <strong class="text-dark"><?= $total ?></strong> <?= $e($itemLabel) ?>
                            </small>
                            <nav aria-label="Pagination">
                                <ul class="pagination pagination-sm mb-0 gap-1">
                                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" style="color: var(--color-text);"
                                           href="<?= $e($pageUrl(max(1, $currentPage - 1))) ?>">Sebelumnya</a>
                                    </li>

                                    <?php if ($start > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link rounded" style="color: var(--color-text);" href="<?= $e($pageUrl(1)) ?>">1</a>
                                        </li>
                                        <?php if ($start > 2): ?>
                                            <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php for ($i = $start; $i <= $end; $i++): ?>
                                        <li class="page-item">
                                            <a class="page-link rounded <?= $i === $currentPage ? 'text-white' : '' ?>"
                                               style="<?= $i === $currentPage ? 'background: var(--primary); border-color: var(--primary);' : 'color: var(--color-text);' ?>"
                                               href="<?= $e($pageUrl($i)) ?>"><?= $i ?></a>
                                        </li>
                                    <?php endfor; ?>

                                    <?php if ($end < $totalPages): ?>
                                        <?php if ($end < $totalPages - 1): ?>
                                            <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                        <?php endif; ?>
                                        <li class="page-item">
                                            <a class="page-link rounded" style="color: var(--color-text);" href="<?= $e($pageUrl($totalPages)) ?>"><?= $totalPages ?></a>
                                        </li>
                                    <?php endif; ?>

                                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" style="color: var(--color-text);"
                                           href="<?= $e($pageUrl(min($totalPages, $currentPage + 1))) ?>">Selanjutnya</a>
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

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

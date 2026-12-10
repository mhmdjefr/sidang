<?php
$slug = 'komite/rubrik-proposal';
$modalName = 'RubrikProposal';
$modalFormId = 'modalForm' . $modalName;
$up = '../..';
$judul = 'Manajemen Rubrik Penilaian Proposal';
$columns = [
    'nama' => 'Nama',
    'periode' => 'Periode',
    'dikunci' => 'Status',
    'dikunci_pada' => 'Tenggat Perubahan',
];
$widths = [
    'nama' => 28,
    'periode' => 17,
    'dikunci' => 14,
    'dikunci_pada' => 17,
];

$rows = $rows ?? [];
$periodeList = $periodeList ?? [];
$total = (int) ($total ?? count($rows));
$perPage = (int) ($perPage ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$flash = $flash ?? null;
$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to = $total > 0 ? $from + count($rows) - 1 : 0;
$pageUrl = fn($page) => BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $page]);
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$formatTanggal = function ($tanggal) use ($bulan) {
    $time = $tanggal ? strtotime($tanggal) : false;
    return $time ? date('j', $time) . ' ' . $bulan[(int) date('n', $time)] . ' ' . date('Y', $time) : '-';
};

require_once __DIR__ . '/' . $up . '/layout/header.php';
require __DIR__ . '/form.php';
?>

<div class="d-flex flex-column gap-4">
    <div class="d-flex flex-column gap-1">
        <h3 class="mb-0 fw-bold"><?= $e($judul) ?></h3>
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
                <div class="d-flex justify-content-end pb-3">
                    <button type="button" class="btn btn-sidang d-inline-flex align-items-center gap-2"
                            data-bs-toggle="modal" data-bs-target="#<?= $e($modalFormId . '-tambah') ?>">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Rubrik
                    </button>
                </div>

                <?php if (!$rows): ?>
                    <div class="text-center p-5 border rounded">
                        <i class="bi bi-inbox text-muted fs-1" aria-hidden="true"></i>
                        <p class="mt-3 mb-0 text-secondary">Belum ada rubrik penilaian proposal.</p>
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
                                        <?php $editModalId = $modalFormId . '-ubah-' . (int) $row['id']; ?>
                                        <tr>
                                            <td class="py-2">
                                                <a class="cell-ellipsis d-block fw-semibold text-dark text-decoration-none"
                                                   title="<?= $e($row['nama'] ?? '') ?>"
                                                   href="<?= $e(BASE_URL . '/' . $slug . '/' . (int) $row['id']) ?>">
                                                    <?= $e($row['nama'] ?? '') ?>
                                                </a>
                                            </td>
                                            <td class="py-2"><?= $e($row['periode'] ?? '-') ?></td>
                                            <td class="py-2">
                                                <?php if ((int) ($row['boleh_ubah'] ?? 0) !== 1): ?>
                                                    <span class="badge rounded-pill badge-berlangsung fw-semibold"><i class="bi bi-circle-fill" aria-hidden="true" style="font-size: .45rem;"></i> Terkunci</span>
                                                <?php else: ?>
                                                    <span class="badge rounded-pill badge-draft fw-semibold"><i class="bi bi-circle-fill" aria-hidden="true" style="font-size: .45rem;"></i> Draft</span>
                                                <?php endif; ?>                                                
                                            </td>
                                            <td class="py-2"><?= $e($formatTanggal($row['dikunci_pada'] ?? null)) ?></td>
                                            <td class="py-2 text-center">
                                                <a class="btn btn-lihat btn-sm"
                                                   href="<?= $e(BASE_URL . '/' . $slug . '/' . (int) $row['id']) ?>">
                                                    Ubah Rubrik
                                                </a>
                                            </td>
                                            <td class="py-2 text-center">
                                                <div class="d-flex justify-content-center gap-1">
                                                    <?php if ((int) ($row['boleh_ubah'] ?? 0) === 1): ?>
                                                        <button type="button" class="btn btn-sidang btn-sm"
                                                                data-bs-toggle="modal" data-bs-target="#<?= $e($editModalId) ?>">
                                                            Edit
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if ((int) ($row['boleh_hapus'] ?? 0) === 1): ?>
                                                        <a class="btn btn-hapus btn-sm" href="<?= $e(BASE_URL . '/' . $slug . '/' . (int) $row['id'] . '/confirm') ?>">Hapus</a>
                                                    <?php endif; ?>
                                                </div>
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
                                dari <strong class="text-dark"><?= $total ?></strong> rubrik
                            </small>
                            <nav aria-label="Pagination">
                                <ul class="pagination pagination-sm mb-0 gap-1">
                                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" style="color: var(--color-text);"
                                           href="<?= $e($pageUrl(max(1, $currentPage - 1))) ?>">Sebelumnya</a>
                                    </li>
                                    <?php if ($start > 1): ?>
                                        <li class="page-item"><a class="page-link rounded" style="color: var(--color-text);" href="<?= $e($pageUrl(1)) ?>">1</a></li>
                                        <?php if ($start > 2): ?>
                                            <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php for ($page = $start; $page <= $end; $page++): ?>
                                        <li class="page-item">
                                            <a class="page-link rounded <?= $page === $currentPage ? 'text-white' : '' ?>"
                                               style="<?= $page === $currentPage ? 'background: var(--primary); border-color: var(--primary);' : 'color: var(--color-text);' ?>"
                                               href="<?= $e($pageUrl($page)) ?>"><?= $page ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <?php if ($end < $totalPages): ?>
                                        <?php if ($end < $totalPages - 1): ?>
                                            <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                        <?php endif; ?>
                                        <li class="page-item"><a class="page-link rounded" style="color: var(--color-text);" href="<?= $e($pageUrl($totalPages)) ?>"><?= $totalPages ?></a></li>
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

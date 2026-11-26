<?php
// ====================================================================
// PENGATURAN HALAMAN INI
// ====================================================================
$slug    = $slug ?? 'dosen/revisi-proposal-pembimbing';
$up      = '../..';              // views/dosen/revisiProposalPembimbing/ -> views/
$menuKey = $menuKey ?? 'dosen';

// data dari controller (kunci 'rows')
$rows = $rows ?? [];

$searchPlaceholder = 'Cari nama mahasiswa, NIM, prodi, atau judul...';
$itemLabel         = 'Mahasiswa';

// ====================================================================
// DATA DARI CONTROLLER (semua punya nilai bawaan yang aman)
// ====================================================================
$search      = $search ?? '';
$total       = (int) ($total       ?? count($rows));
$perPage     = (int) ($perPage     ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages  = (int) ($totalPages  ?? 1);
$flash       = $flash ?? null;

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to   = $total > 0 ? $from + count($rows) - 1 : 0;

$pageUrl = fn($p) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $p, 'q' => $search])
);

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<style>
    .rv-status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 86px;
        padding: 0.35rem 0.9rem;
        border-radius: 6px;
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.2;
    }
    .rv-status-berjalan {
        background-color: #FEF3C7;
        color: #D97706;
    }
    .rv-status-selesai {
        background-color: #D1FAE5;
        color: #059669;
    }
    .rv-btn-catatan {
        background-color: var(--primary);
        border-color: var(--primary);
        color: #ffffff;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        padding: 0.45rem 0.95rem;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        text-decoration: none;
        white-space: nowrap;
    }
    .rv-btn-catatan:hover {
        background-color: #003763;
        border-color: #003763;
        color: #ffffff;
    }
</style>

    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Revisi Seminar Proposal Mahasiswa</h3>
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

                    <!-- ===================== SEARCH ===================== -->
                    <form action="<?= BASE_URL ?>/<?= $slug ?>" method="GET"
                          class="d-flex flex-wrap align-items-stretch gap-3 pb-3" role="search">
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
                    </form>

                    <?php if (empty($rows)): ?>

                        <!-- ===================== DATA KOSONG ===================== -->
                        <div class="text-center p-5 border rounded">
                            <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                            <?php if ($search !== ''): ?>
                                <p class="mt-3 mb-3 text-muted">Tidak ada data revisi seminar proposal yang cocok dengan "<?= htmlspecialchars($search) ?>".</p>
                                <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Hapus pencarian</a>
                            <?php else: ?>
                                <p class="mt-3 mb-0 text-muted">Belum ada data revisi seminar proposal mahasiswa bimbingan.</p>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>

                        <!-- ===================== TABEL ===================== -->
                        <div class="border rounded overflow-hidden">
                            <div class="table-responsive">
                                <table class="table tbl-sidang table-hover align-middle mb-0">
                                    <thead>
                                    <tr>
                                        <th class="py-2" style="width: 24%;">Mahasiswa</th>
                                        <th class="py-2" style="width: 20%;">Prodi &amp; Kelas</th>
                                        <th class="py-2" style="width: 20%;">Hari &amp; Tanggal</th>
                                        <th class="py-2" style="width: 16%;">Status</th>
                                        <th class="py-2" style="width: 20%;">Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <?php $isSelesai = ($row['status_revisi'] ?? 'berjalan') === 'selesai'; ?>
                                        <tr>
                                            <td class="py-3 fw-semibold">
                                                <div class="cell-ellipsis" title="<?= htmlspecialchars($row['nama'] ?? '') ?>">
                                                    <?= htmlspecialchars($row['nama'] ?? '-') ?>
                                                </div>
                                                <div class="cell-sub cell-ellipsis">
                                                    NIM <?= htmlspecialchars($row['nim'] ?? '-') ?>
                                                </div>
                                            </td>
                                            <td class="py-3">
                                                <div class="cell-ellipsis" title="<?= htmlspecialchars($row['prodi_kelas'] ?? '') ?>">
                                                    <?= htmlspecialchars($row['prodi_kelas'] ?? '-') ?>
                                                </div>
                                            </td>
                                            <td class="py-3 fw-semibold">
                                                <div class="cell-ellipsis" title="<?= htmlspecialchars($row['tanggal_lengkap'] ?? '') ?>">
                                                    <?= htmlspecialchars($row['tanggal_singkat'] ?? '-') ?>
                                                </div>
                                            </td>
                                            <td class="py-3">
                                                <?php if ($isSelesai): ?>
                                                    <span class="rv-status-badge rv-status-selesai">Selesai</span>
                                                <?php else: ?>
                                                    <span class="rv-status-badge rv-status-berjalan">Berjalan</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-3">
                                                <a href="<?= BASE_URL ?>/<?= $slug ?>/<?= (int) ($row['id'] ?? 0) ?>"
                                                   class="btn rv-btn-catatan">
                                                    <i class="bi bi-file-earmark-text"></i>
                                                    <span>Catatan Revisi</span>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- ===================== PAGINATION ===================== -->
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
                                            <li class="page-item">
                                                <a class="page-link rounded" style="color: var(--color-text);" href="<?= $pageUrl(1) ?>">1</a>
                                            </li>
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
                                            <li class="page-item">
                                                <a class="page-link rounded" style="color: var(--color-text);" href="<?= $pageUrl($totalPages) ?>"><?= $totalPages ?></a>
                                            </li>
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
        </div>
    </div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

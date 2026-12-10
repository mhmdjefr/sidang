<?php
// Deployment tracking: tampilan bimbingan skripsi mengikuti pola bimbingan proposal.
$slug = $slug ?? 'komite/bimbingan-skripsi';
$menuKey = 'komite';
$up = '../..';

$rows = is_array($rows ?? null) ? $rows : [];
$stats = is_array($stats ?? null) ? $stats : [];
$search = (string) ($search ?? '');
$sort = (string) ($sort ?? '');
$total = max(0, (int) ($total ?? count($rows)));
$perPage = max(1, (int) ($perPage ?? 10));
$currentPage = max(1, (int) ($currentPage ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
$minimumSessions = max(1, (int) ($minimalBimbingan ?? 10));
$flash = $flash ?? null;
$sortOptions = [
    'nama' => 'Nama Mahasiswa (A-Z)',
    'status' => 'Status Bimbingan',
    'jumlah' => 'Total Bimbingan (Terbanyak)',
];
$currentLabel = $sortOptions[$sort] ?? 'Urutkan';

$statusForRow = static function (array $row) use ($minimumSessions) {
    $status = strtolower(trim((string) ($row['status_label'] ?? $row['status'] ?? '')));
    if (strpos($status, 'terlambat') !== false) {
        return ['Terlambat', 'terlambat', 'nonaktif'];
    }
    if (
        strpos($status, 'tercapai') !== false
        || strpos($status, 'terpenuhi') !== false
        || strpos($status, 'memenuhi') !== false
    ) {
        return ['Tercapai', 'tercapai', 'aktif'];
    }
    if (strpos($status, 'berjalan') !== false || strpos($status, 'berlangsung') !== false || strpos($status, 'proses') !== false) {
        return ['Berlangsung', 'berjalan', 'berlangsung'];
    }

    $completedSessions = (int) ($row['completed_sessions'] ?? $row['bimbingan_tercapai'] ?? 0);
    if ($completedSessions >= $minimumSessions) {
        return ['Tercapai', 'tercapai', 'aktif'];
    }
    if ((int) ($row['is_late'] ?? 0) === 1) {
        return ['Terlambat', 'terlambat', 'nonaktif'];
    }

    return ['Berlangsung', 'berjalan', 'berlangsung'];
};

$statusCounts = ['tercapai' => 0, 'berjalan' => 0, 'terlambat' => 0];
foreach ($rows as $row) {
    if (!is_array($row)) {
        continue;
    }
    [, $statusKey] = $statusForRow($row);
    $statusCounts[$statusKey]++;
}
$completedCount = (int) ($stats['tercapai'] ?? $stats['completed'] ?? $statusCounts['tercapai']);
$runningCount = (int) ($stats['berjalan'] ?? $stats['running'] ?? $statusCounts['berjalan']);
$lateCount = (int) ($stats['terlambat'] ?? $stats['late'] ?? $statusCounts['terlambat']);

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to = $total > 0 ? min($from + count($rows) - 1, $total) : 0;
$pageUrl = static function ($pageNumber) use ($slug, $search, $sort) {
    return htmlspecialchars(
        BASE_URL . '/' . $slug . '?' . http_build_query([
            'page' => $pageNumber,
            'q' => $search,
            'sort' => $sort,
        ]),
        ENT_QUOTES,
        'UTF-8'
    );
};

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<div class="d-flex flex-column gap-4">
    <div class="d-flex flex-column gap-1">
        <h3 class="mb-0 fw-bold">Manajemen Bimbingan Skripsi</h3>
        <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success', ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
            <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <section class="row g-3 mb-1" aria-label="Ringkasan status bimbingan">
        <div class="col-12 col-md-4">
            <article class="card border-0 shadow-sm stat-card h-100">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-label">Bimbingan Tercapai</div>
                            <div class="stat-value"><?= $completedCount ?></div>
                        </div>
                        <div class="stat-icon" aria-hidden="true"><i class="bi bi-check-circle"></i></div>
                    </div>
                    <div class="stat-desc mt-2"><?= $completedCount ?> mahasiswa memenuhi syarat <?= $minimumSessions ?>x bimbingan</div>
                </div>
            </article>
        </div>
        <div class="col-12 col-md-4">
            <article class="card border-0 shadow-sm stat-card h-100">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-label">Bimbingan Berjalan</div>
                            <div class="stat-value"><?= $runningCount ?></div>
                        </div>
                        <div class="stat-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></div>
                    </div>
                    <div class="stat-desc mt-2"><?= $runningCount ?> mahasiswa sedang menjalani bimbingan</div>
                </div>
            </article>
        </div>
        <div class="col-12 col-md-4">
            <article class="card border-0 shadow-sm stat-card h-100">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-label">Terlambat Bimbingan</div>
                            <div class="stat-value"><?= $lateCount ?></div>
                        </div>
                        <div class="stat-icon" aria-hidden="true"><i class="bi bi-exclamation-triangle"></i></div>
                    </div>
                    <div class="stat-desc mt-2"><?= $lateCount ?> mahasiswa terlambat memenuhi syarat <?= $minimumSessions ?>x bimbingan</div>
                </div>
            </article>
        </div>
    </section>

    <div id="content" class="main-content">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <form action="<?= BASE_URL ?>/<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>" method="GET"
                      class="d-flex flex-wrap align-items-stretch gap-3 gap-lg-5 pb-3 border-bottom" role="search">
                    <div class="flex-grow-1" style="min-width: 240px;">
                        <div class="d-flex gap-2">
                            <input type="search" name="q" class="form-control px-2 py-2 input-sidang ps-3"
                                   style="border-radius: 8px; font-size: 14px;"
                                   placeholder="Cari nama mahasiswa..."
                                   value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                                   aria-label="Cari nama mahasiswa">
                            <button type="submit"
                                    class="btn btn-primary px-3 d-flex align-items-center gap-2 text-nowrap"
                                    style="background-color: #0b4f8a; border-color: #0b4f8a; border-radius: 8px; font-size: 14px;">
                                <i class="bi bi-search" aria-hidden="true"></i> Cari
                            </button>
                        </div>
                    </div>
                    <div class="dropdown sort-dropdown d-flex" style="width: 220px; max-width: 100%;">
                        <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="button" class="form-select w-100 text-start d-flex align-items-center gap-2"
                                style="border-color: var(--primary); border-radius: 8px; font-size: 14px;"
                                data-bs-toggle="dropdown" aria-expanded="false" aria-label="Urutkan daftar bimbingan">
                            <i class="bi bi-sort-down text-muted" aria-hidden="true"></i>
                            <span class="text-truncate"><?= htmlspecialchars($currentLabel, ENT_QUOTES, 'UTF-8') ?></span>
                        </button>
                        <ul class="dropdown-menu w-100">
                            <li><h6 class="dropdown-header">Urutkan berdasarkan</h6></li>
                            <?php foreach ($sortOptions as $value => $label): ?>
                                <li>
                                    <button type="button"
                                            class="dropdown-item sort-item <?= $sort === $value ? 'is-selected' : '' ?>"
                                            data-value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                                    </button>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </form>

                <?php if (!$rows): ?>
                    <div class="text-center p-5 border rounded mt-4">
                        <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                        <?php if ($search !== ''): ?>
                            <p class="mt-3 mb-3 text-muted">Tidak ada mahasiswa bimbingan yang cocok dengan "<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>".</p>
                            <a href="<?= BASE_URL ?>/<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm">Hapus pencarian</a>
                        <?php else: ?>
                            <p class="mt-3 mb-0 text-muted">Belum ada data bimbingan skripsi.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="border rounded overflow-hidden mt-4">
                        <div class="table-responsive">
                            <table class="table tbl-sidang table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="py-2 ps-3" style="width: 26%;">Nama Mahasiswa</th>
                                        <th class="py-2" style="width: 24%;">Nama Pembimbing</th>
                                        <th class="py-2" style="width: 20%;">Status</th>
                                        <th class="py-2" style="width: 17%;">Total Bimbingan</th>
                                        <th class="py-2 text-center" style="width: 13%;">Detail</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $rowIndex => $row): ?>
                                        <?php
                                        $row = is_array($row) ? $row : [];
                                        $studentName = $row['nama_mahasiswa'] ?? $row['mahasiswa'] ?? $row['nama'] ?? '-';
                                        $advisorName = $row['nama_pembimbing'] ?? $row['pembimbing'] ?? $row['dosen'] ?? '-';
                                        if (is_array($advisorName) && isset($advisorName[0]) && is_array($advisorName[0])) {
                                            $advisorName = $advisorName[0]['nama'] ?? '-';
                                        } elseif (is_array($advisorName)) {
                                            $advisorName = $advisorName['nama'] ?? '-';
                                        }
                                        $sessionCount = (int) ($row['total_bimbingan'] ?? $row['jumlah_bimbingan'] ?? $row['total_logbook'] ?? 0);
                                        [$statusLabel, , $statusClass] = $statusForRow($row);
                                        $studentId = $row['mahasiswa_id'] ?? $row['id'] ?? $rowIndex;
                                        $detailModalId = 'detailBimbinganSkripsi-' . preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $studentId);
                                        ?>
                                        <tr>
                                            <td class="py-2 ps-3 fw-semibold">
                                                <div class="cell-ellipsis" title="<?= htmlspecialchars((string) $studentName, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?= htmlspecialchars((string) $studentName, ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                            </td>
                                            <td class="py-2">
                                                <div class="cell-ellipsis" title="<?= htmlspecialchars((string) $advisorName, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?= htmlspecialchars((string) $advisorName, ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                            </td>
                                            <td class="py-2">
                                                <span class="badge rounded-pill badge-<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?> fw-semibold">
                                                    <i class="bi bi-circle-fill" style="font-size: .45rem;" aria-hidden="true"></i>
                                                    <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td class="py-2 fw-bold text-primary"><?= $sessionCount ?></td>
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-lihat btn-sm px-3"
                                                        data-bs-toggle="modal" data-bs-target="#<?= htmlspecialchars($detailModalId, ENT_QUOTES, 'UTF-8') ?>">
                                                    <i class="bi bi-eye-fill" aria-hidden="true"></i> Lihat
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
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2"
                             style="background: var(--bg-input);">
                            <small style="color: var(--color-text-desc);">
                                Menampilkan <strong class="text-dark"><?= $from ?> - <?= $to ?></strong>
                                dari <strong class="text-dark"><?= $total ?></strong> bimbingan
                            </small>
                            <nav aria-label="Pagination">
                                <ul class="pagination pagination-sm mb-0 gap-1">
                                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" href="<?= $pageUrl(max(1, $currentPage - 1)) ?>">Sebelumnya</a>
                                    </li>
                                    <?php if ($start > 1): ?>
                                        <li class="page-item"><a class="page-link rounded" href="<?= $pageUrl(1) ?>">1</a></li>
                                        <?php if ($start > 2): ?>
                                            <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php for ($pageNumber = $start; $pageNumber <= $end; $pageNumber++): ?>
                                        <li class="page-item">
                                            <a class="page-link rounded <?= $pageNumber === $currentPage ? 'text-white' : '' ?>"
                                               <?= $pageNumber === $currentPage ? 'style="background: var(--primary); border-color: var(--primary);"' : '' ?>
                                               href="<?= $pageUrl($pageNumber) ?>"><?= $pageNumber ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <?php if ($end < $totalPages): ?>
                                        <?php if ($end < $totalPages - 1): ?>
                                            <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                        <?php endif; ?>
                                        <li class="page-item"><a class="page-link rounded" href="<?= $pageUrl($totalPages) ?>"><?= $totalPages ?></a></li>
                                    <?php endif; ?>
                                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" href="<?= $pageUrl(min($totalPages, $currentPage + 1)) ?>">Selanjutnya</a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                    <?php foreach ($rows as $rowIndex => $row): ?>
                        <?php
                        $student = is_array($row) ? $row : [];
                        $studentId = $student['mahasiswa_id'] ?? $student['id'] ?? $rowIndex;
                        $detailModalId = 'detailBimbinganSkripsi-' . preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $studentId);
                        require __DIR__ . '/form.php';
                        foreach ($student['logbook'] ?? [] as $sessionIndex => $session) {
                            $session = is_array($session) ? $session : [];
                            $sessionModalId = $session['modal_id'] ?? (
                                'detailLogbookSkripsi-' . (int) $studentId . '-'
                                . (int) ($session['logbook_id'] ?? $session['id'] ?? $sessionIndex)
                            );
                            require __DIR__ . '/formDetail.php';
                        }
                        ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    document.querySelectorAll('.sort-dropdown').forEach(function (dropdown) {
        var input = dropdown.querySelector('input[name="sort"]');

        dropdown.querySelectorAll('.sort-item').forEach(function (item) {
            item.addEventListener('click', function () {
                input.value = item.dataset.value;
                dropdown.closest('form').submit();
            });
        });
    });
})();

document.addEventListener('click', function (event) {
    var trigger = event.target.closest('.js-logbook-modal');
    if (!trigger) {
        return;
    }

    var targetSelector = trigger.getAttribute('data-logbook-target');
    var targetModal = targetSelector ? document.querySelector(targetSelector) : null;
    if (!targetModal) {
        console.error('Modal detail logbook tidak ditemukan:', targetSelector);
        return;
    }

    var currentModal = trigger.closest('.modal');
    if (!currentModal) {
        bootstrap.Modal.getOrCreateInstance(targetModal).show();
        return;
    }

    currentModal.addEventListener('hidden.bs.modal', function () {
        bootstrap.Modal.getOrCreateInstance(targetModal).show();
    }, { once: true });
    bootstrap.Modal.getOrCreateInstance(currentModal).hide();
});
</script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
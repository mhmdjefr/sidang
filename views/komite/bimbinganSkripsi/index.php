<?php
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
        return ['Tercapai', 'tercapai', 'selesai'];
    }
    if (strpos($status, 'berjalan') !== false || strpos($status, 'berlangsung') !== false || strpos($status, 'proses') !== false) {
        return ['Berlangsung', 'berjalan', 'terjadwal badge-keg'];
    }

    $completedSessions = (int) ($row['completed_sessions'] ?? $row['bimbingan_tercapai'] ?? 0);
    if ($completedSessions >= $minimumSessions) {
        return ['Tercapai', 'tercapai', 'selesai'];
    }
    if ((int) ($row['is_late'] ?? 0) === 1) {
        return ['Terlambat', 'terlambat', 'nonaktif'];
    }

    return ['Berlangsung', 'berjalan', 'terjadwal badge-keg'];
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

    <section class="row g-3" aria-label="Ringkasan status bimbingan">
        <div class="col-12 col-md-4">
            <article class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex justify-content-between gap-3">
                    <div>
                        <p class="small fw-bold mb-1 text-primary">BIMBINGAN TERCAPAI</p>
                        <p class="fs-4 fw-bold mb-1"><?= $completedCount ?></p>
                        <p class="small mb-0 text-secondary"><?= $completedCount ?> mahasiswa memenuhi syarat <?= $minimumSessions ?>x bimbingan</p>
                    </div>
                    <span class="rounded-2 bg-success-subtle text-success p-2 align-self-start" aria-hidden="true">
                        <i class="bi bi-check-circle"></i>
                    </span>
                </div>
            </article>
        </div>
        <div class="col-12 col-md-4">
            <article class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex justify-content-between gap-3">
                    <div>
                        <p class="small fw-bold mb-1 text-primary">BIMBINGAN BERJALAN</p>
                        <p class="fs-4 fw-bold mb-1"><?= $runningCount ?></p>
                        <p class="small mb-0 text-secondary"><?= $runningCount ?> mahasiswa sedang menjalani bimbingan</p>
                    </div>
                    <span class="rounded-2 bg-primary-subtle text-primary p-2 align-self-start" aria-hidden="true">
                        <i class="bi bi-hourglass-split"></i>
                    </span>
                </div>
            </article>
        </div>
        <div class="col-12 col-md-4">
            <article class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex justify-content-between gap-3">
                    <div>
                        <p class="small fw-bold mb-1 text-primary">TERLAMBAT BIMBINGAN</p>
                        <p class="fs-4 fw-bold mb-1"><?= $lateCount ?></p>
                        <p class="small mb-0 text-secondary"><?= $lateCount ?> mahasiswa terlambat memenuhi syarat <?= $minimumSessions ?>x bimbingan</p>
                    </div>
                    <span class="rounded-2 bg-danger-subtle text-danger p-2 align-self-start" aria-hidden="true">
                        <i class="bi bi-exclamation-triangle"></i>
                    </span>
                </div>
            </article>
        </div>
    </section>

    <div id="content" class="main-content">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <form action="<?= BASE_URL ?>/<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>" method="GET"
                      class="d-flex flex-wrap align-items-stretch gap-3 pb-3 border-bottom" role="search">
                    <div class="flex-grow-1" style="min-width: 240px;">
                        <div class="position-relative">
                            <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" aria-hidden="true"></i>
                            <input type="search" name="q" class="form-control input-sidang ps-5"
                                   placeholder="Cari nama Mahasiswa..."
                                   value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                                   aria-label="Cari nama mahasiswa">
                        </div>
                    </div>
                    <div style="width: 220px; max-width: 100%;">
                        <div class="position-relative">
                            <i class="bi bi-filter position-absolute top-50 start-0 translate-middle-y ms-3 text-muted" aria-hidden="true"></i>
                            <select name="sort" class="form-select input-sidang ps-5" aria-label="Urutkan daftar" onchange="this.form.submit()">
                                <option value="" <?= $sort === '' ? 'selected' : '' ?>>Urutkan</option>
                                <option value="nama" <?= $sort === 'nama' ? 'selected' : '' ?>>Nama mahasiswa</option>
                                <option value="status" <?= $sort === 'status' ? 'selected' : '' ?>>Status bimbingan</option>
                                <option value="jumlah" <?= $sort === 'jumlah' ? 'selected' : '' ?>>Total bimbingan</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="visually-hidden">Cari</button>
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
                    <div class="border rounded overflow-hidden mt-3">
                        <div class="table-responsive">
                            <table class="table tbl-sidang table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 21%;">Nama Mahasiswa</th>
                                        <th style="width: 38%;">Nama Pembimbing</th>
                                        <th style="width: 19%;">Status</th>
                                        <th style="width: 13%;">Total Bimbingan</th>
                                        <th class="text-center" style="width: 9%;">Detail</th>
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
                                            <td class="fw-semibold">
                                                <div class="cell-ellipsis" title="<?= htmlspecialchars((string) $studentName, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?= htmlspecialchars((string) $studentName, ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="cell-ellipsis" title="<?= htmlspecialchars((string) $advisorName, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?= htmlspecialchars((string) $advisorName, ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge-<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>">
                                                    <i class="bi bi-circle-fill" style="font-size: 0.45rem;" aria-hidden="true"></i>
                                                    <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td class="fw-bold text-primary"><?= $sessionCount ?></td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-lihat btn-sm"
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
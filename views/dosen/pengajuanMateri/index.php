<?php
$slug = $slug ?? 'dosen/pengajuan-materi';
$menuKey = $menuKey ?? 'dosen';
$rows = $rows ?? [];
$search = $search ?? '';
$total = (int) ($total ?? count($rows));
$currentPage = (int) ($currentPage ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$perPage = (int) ($perPage ?? 10);
$flash = $flash ?? null;
$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$pageUrl = static fn($page) => BASE_URL . '/' . $slug . '?' . http_build_query([
    'page' => $page,
    'q' => $search,
]);

require_once __DIR__ . '/../../layout/header.php';

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to = $total > 0 ? $from + count($rows) - 1 : 0;
?>

<div class="d-flex flex-column gap-4">
    <div>
        <h3 class="mb-1 fw-bold">Pengajuan Materi Mahasiswa</h3>
        <p class="small mb-0" style="color: var(--color-text-desc);">
            Pengajuan yang sudah disetujui admin dan memilih Anda sebagai calon dosen pembimbing.
        </p>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $escape($flash['type'] ?? 'info') ?> alert-dismissible fade show mb-0" role="alert">
            <?= $escape($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-3">
            <form action="<?= $escape(BASE_URL . '/' . $slug) ?>" method="GET" class="d-flex gap-2 pb-3 border-bottom">
                <input
                    type="search"
                    name="q"
                    class="form-control"
                    placeholder="Cari nama, NIM, atau judul materi..."
                    value="<?= $escape($search) ?>"
                >
                <button type="submit" class="btn btn-primary text-nowrap">Cari</button>
            </form>

            <?php if (!$rows): ?>
                <div class="text-center p-5 border rounded mt-3">
                    <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                    <p class="mt-3 mb-0 text-muted">
                        <?= $search !== '' ? 'Tidak ada pengajuan yang cocok dengan pencarian.' : 'Belum ada pengajuan materi yang menunggu persetujuan Anda.' ?>
                    </p>
                </div>
            <?php else: ?>
                <div class="table-responsive border rounded mt-3">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Program Studi / Kelas</th>
                                <th>Topik / Judul</th>
                                <th>Pilihan</th>
                                <th>Tanggal Pengajuan</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <?php
                                $tanggal = !empty($row['tanggal_pengajuan'])
                                    ? date('d M Y', strtotime((string) $row['tanggal_pengajuan']))
                                    : '-';
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= $escape($row['mahasiswa'] ?? '-') ?></div>
                                        <div class="small text-muted">NIM <?= $escape($row['nim'] ?? '-') ?></div>
                                    </td>
                                    <td>
                                        <div><?= $escape($row['program_studi'] ?? '-') ?></div>
                                        <div class="small text-muted"><?= $escape($row['kelas'] ?? '-') ?></div>
                                    </td>
                                    <td>
                                        <div><?= $escape($row['judul'] ?? '-') ?></div>
                                        <?php if (!empty($row['sub_judul'])): ?>
                                            <div class="small text-muted"><?= $escape($row['sub_judul']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>Pilihan <?= (int) ($row['urutan_pilihan'] ?? 0) ?></td>
                                    <td><?= $escape($tanggal) ?></td>
                                    <td class="text-end">
                                        <a
                                            class="btn btn-outline-primary btn-sm text-nowrap"
                                            href="<?= $escape(BASE_URL . '/' . $slug . '/' . (int) $row['pilihan_dosen_id']) ?>"
                                        >Lihat Detail</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-3">
                    <small class="text-muted">
                        Menampilkan <?= $from ?>–<?= $to ?> dari <?= $total ?> pengajuan
                    </small>
                    <nav aria-label="Pagination">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= $escape($pageUrl(max(1, $currentPage - 1))) ?>">Sebelumnya</a>
                            </li>
                            <li class="page-item disabled">
                                <span class="page-link"><?= $currentPage ?> / <?= $totalPages ?></span>
                            </li>
                            <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= $escape($pageUrl(min($totalPages, $currentPage + 1))) ?>">Selanjutnya</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

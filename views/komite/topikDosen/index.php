<?php
$slug = $slug ?? 'komite/topik-dosen';
$up = '../..';
$menuKey = 'komite';
$proposals = $proposals ?? [];
$flash = $flash ?? null;
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<div class="d-flex flex-column gap-4">
    <div>
        <h3 class="mb-1 fw-bold">Approval Topik Dosen</h3>
        <p class="small text-muted mb-0">Setujui atau tolak topik, lalu tentukan judul yang dapat dipilih mahasiswa.</p>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($proposals === []): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center text-muted py-5">Belum ada usulan topik dosen.</div>
        </div>
    <?php else: ?>
        <?php foreach ($proposals as $proposal): ?>
            <?php
            $topicStatus = $proposal['topik_status'];
            $topicBadge = $topicStatus === 'disetujui' ? 'success' : ($topicStatus === 'ditolak' ? 'danger' : 'warning');
            ?>
            <section class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                        <div>
                            <div class="text-muted small">Dosen: <?= $e($proposal['dosen_nama']) ?></div>
                            <h5 class="fw-bold mb-1"><?= $e($proposal['nama_topik']) ?></h5>
                            <span class="badge text-bg-<?= $topicBadge ?>">Topik: <?= $e(ucfirst($topicStatus)) ?></span>
                        </div>
                        <?php if ($topicStatus === 'diajukan'): ?>
                            <div class="d-flex gap-2">
                                <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/' . $proposal['id'] . '/accept') ?>">
                                    <button class="btn btn-sm btn-success" type="submit">Setujui Topik</button>
                                </form>
                                <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/' . $proposal['id'] . '/reject') ?>"
                                      onsubmit="return confirm('Tolak usulan topik ini?');">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Tolak Topik</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>

                    <hr>
                    <h6 class="fw-semibold">Alternatif Judul</h6>
                    <?php if ($proposal['titles'] === []): ?>
                        <p class="text-muted mb-0">Tidak ada judul.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Judul</th>
                                        <th>Status</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($proposal['titles'] as $title): ?>
                                        <?php
                                        $titleStatus = $title['status'];
                                        $titleStatusLabel = $topicStatus === 'ditolak' ? 'Topik ditolak' : ucfirst($titleStatus);
                                        $titleBadge = $titleStatus === 'disetujui'
                                            ? 'success'
                                            : ($titleStatus === 'ditolak' || $titleStatus === 'dihilangkan' ? 'secondary' : 'warning');
                                        if ($topicStatus === 'ditolak') {
                                            $titleBadge = 'secondary';
                                        }
                                        $canReviewTitle = $topicStatus === 'disetujui' && $titleStatus === 'diajukan';
                                        $canHideTitle = $topicStatus === 'disetujui' && $titleStatus !== 'dihilangkan';
                                        ?>
                                        <tr>
                                            <td><?= $e($title['judul']) ?></td>
                                            <td><span class="badge text-bg-<?= $titleBadge ?>"><?= $e($titleStatusLabel) ?></span></td>
                                            <td class="text-end text-nowrap">
                                                <?php if ($canReviewTitle): ?>
                                                    <form class="d-inline" method="POST"
                                                          action="<?= $e(BASE_URL . '/' . $slug . '/' . $title['id'] . '/update') ?>">
                                                        <input type="hidden" name="status" value="disetujui">
                                                        <button class="btn btn-sm btn-success" type="submit">Setujui</button>
                                                    </form>
                                                    <form class="d-inline" method="POST"
                                                          action="<?= $e(BASE_URL . '/' . $slug . '/' . $title['id'] . '/update') ?>">
                                                        <input type="hidden" name="status" value="ditolak">
                                                        <button class="btn btn-sm btn-outline-danger" type="submit">Tolak</button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if ($canHideTitle): ?>
                                                    <form class="d-inline" method="POST"
                                                          action="<?= $e(BASE_URL . '/' . $slug . '/' . $title['id'] . '/delete') ?>"
                                                          onsubmit="return confirm('Hilangkan judul ini dari pilihan mahasiswa?');">
                                                        <button class="btn btn-sm btn-outline-secondary" type="submit">Hilangkan</button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

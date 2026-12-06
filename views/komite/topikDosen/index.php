<?php
// ====================================================================
// PENGATURAN HALAMAN INI
// ====================================================================
$slug      = $slug ?? 'komite/topik-dosen';
$modalName = 'TopikDosen';
$up        = '../..';
$menuKey   = $menuKey ?? 'komite';

$proposals = $proposals ?? [];
$flash     = $flash ?? null;

$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$modalFormId = 'modalForm' . $modalName;

// '2026-07-17 08:00:00' -> '17 Juli 2026'
$bulan = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
$formatTanggal = static function ($date) use ($bulan) {
    $time = $date ? strtotime((string) $date) : false;
    return $time ? date('j', $time) . ' ' . $bulan[(int) date('n', $time)] . ' ' . date('Y', $time) : '-';
};

require_once __DIR__ . '/' . $up . '/layout/header.php';

$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Approval Topik Dosen</h3>
            <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>

        <?php if (!empty($flash['message'])): ?>
            <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
                <?= $e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-3">

                    <?php if ($proposals === []): ?>

                        <!-- ===================== DATA KOSONG ===================== -->
                        <div class="text-center p-5 border rounded">
                            <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                            <p class="mt-3 mb-0 text-muted">Belum ada usulan topik dosen.</p>
                        </div>

                    <?php else: ?>

                        <!-- ===================== TABEL ===================== -->
                        <div class="border rounded overflow-hidden">
                            <div class="table-responsive">
                                <table class="table tbl-sidang table-hover align-middle mb-0" style="min-width: 880px;">
                                    <thead>
                                    <tr>
                                        <th class="py-2" style="width: 30%;">Topik</th>
                                        <th class="py-2 text-center" style="width: 15%;">Status Topik</th>
                                        <th class="py-2 text-center" style="width: 17%;">Pengajuan Judul</th>                                        
                                        <th class="py-2 text-center" style="width: 15%;">Detail</th>
                                        <th class="py-2 text-center" style="width: 23%;">Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($proposals as $proposal): ?>
                                        <?php
                                        $proposalId  = (int) $proposal['id'];
                                        $topicStatus = $proposal['topik_status'] ?? 'diajukan';
                                        $titleCount  = count($proposal['titles'] ?? []);
                                        ?>
                                        <tr>
                                            <td class="py-2 fw-semibold">
                                                <div class="cell-ellipsis" title="<?= $e($proposal['nama_topik']) ?>"><?= $e($proposal['nama_topik']) ?></div>
                                                <div class="cell-sub cell-ellipsis">Dosen: <?= $e($proposal['dosen_nama']) ?></div>
                                            </td>
                                            <td class="py-2 text-center">
                                                <?php if ($topicStatus === 'disetujui'): ?>
                                                    <span class="badge rounded-pill badge-aktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Disetujui</span>
                                                <?php elseif ($topicStatus === 'ditolak'): ?>
                                                    <span class="badge rounded-pill badge-nonaktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Ditolak</span>
                                                <?php else: ?>
                                                    <span class="badge rounded-pill fw-semibold d-inline-flex align-items-center gap-1"
                                                          style="background: #FEF3C7; color: #B45309; border: 1px solid #FDE68A; font-size: 0.75rem; padding: 0.35em 0.85em;">
                                                        <i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Diajukan
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-sidang-outline btn-sm px-3"
                                                        data-bs-toggle="modal" data-bs-target="#modalJudulTopik-<?= $proposalId ?>">
                                                    <i class="bi bi-journal-text me-1"></i>Judul (<?= $titleCount ?>)
                                                </button>
                                            </td>
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-lihat btn-sm px-3"
                                                        data-bs-toggle="modal" data-bs-target="#<?= $e($modalFormId . '-' . $proposalId) ?>">
                                                    <i class="bi bi-eye-fill"></i> Lihat
                                                </button>
                                            </td>
                                            <td class="py-2 text-center">
                                                <?php if ($topicStatus === 'diajukan'): ?>
                                                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                                                        <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/' . $proposalId . '/reject') ?>"
                                                              style="display:inline;"
                                                              onsubmit="return confirm('Tolak usulan topik ini?');">
                                                            <button type="submit" class="btn btn-sm px-3"
                                                                    style="color: #fff; background-color: var(--danger); border-color: var(--danger);">
                                                                Tolak
                                                            </button>
                                                        </form>
                                                        <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/' . $proposalId . '/accept') ?>"
                                                              style="display:inline;">
                                                            <button type="submit" class="btn btn-sm px-3"
                                                                    style="color: #fff; background-color: var(--success); border-color: var(--success);">
                                                                Terima
                                                            </button>
                                                        </form>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted small">Sudah diproses</span>
                                                <?php endif; ?>
                                            </td>                                            
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

    <!-- ===================== MODAL PENGAJUAN JUDUL ===================== -->
    <?php foreach ($proposals as $proposal): ?>
        <?php
        $proposalId  = (int) $proposal['id'];
        $topicStatus = $proposal['topik_status'] ?? 'diajukan';
        $titles      = $proposal['titles'] ?? [];
        ?>
        <div class="modal fade" id="modalJudulTopik-<?= $proposalId ?>" tabindex="-1" aria-labelledby="modalJudulTopikLabel-<?= $proposalId ?>" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

                    <!-- HEADER MODAL -->
                    <div class="modal-header px-4 py-3 border-bottom align-items-center">
                        <div class="d-flex align-items-center gap-3">
                            <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                            <div>
                                <h5 class="fw-bold mb-0" id="modalJudulTopikLabel-<?= $proposalId ?>" style="color: var(--primary);">Pengajuan Judul Topik</h5>
                                <small style="font-size: 0.7rem; color: var(--color-text-desc);">
                                    Dosen: <?= $e($proposal['dosen_nama']) ?> &bull; Topik: <?= $e($proposal['nama_topik']) ?>
                                </small>
                            </div>
                        </div>
                        <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <!-- BODY MODAL -->
                    <div class="modal-body bg-light scroll-thin">
                        <?php if ($topicStatus === 'diajukan'): ?>
                            <div class="alert alert-warning small mb-3">
                                Setujui usulan topik terlebih dahulu sebelum memproses pengajuan judul.
                            </div>
                        <?php elseif ($topicStatus === 'ditolak'): ?>
                            <div class="alert alert-danger small mb-3">
                                Usulan topik ini telah ditolak sehingga judul tidak dapat disetujui.
                            </div>
                        <?php endif; ?>

                        <?php if ($titles === []): ?>
                            <div class="card border bg-white shadow-sm rounded-3 p-4 text-center text-muted">
                                Belum ada pengajuan judul pada topik ini.
                            </div>
                        <?php else: ?>
                            <?php foreach ($titles as $idx => $title): ?>
                                <?php
                                $titleId          = (int) $title['id'];
                                $titleStatus      = $title['status'] ?? 'diajukan';
                                $titleStatusLabel = $topicStatus === 'ditolak' ? 'Topik ditolak' : ucfirst($titleStatus);
                                $canReviewTitle   = $topicStatus === 'disetujui' && $titleStatus === 'diajukan';
                                $canHideTitle     = $topicStatus === 'disetujui' && $titleStatus !== 'dihilangkan';
                                ?>
                                <div class="card border bg-white shadow-sm rounded-3 p-4 <?= $idx < count($titles) - 1 ? 'mb-3' : '' ?>">
                                    <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                                        <span class="fw-bold small" style="color: var(--primary);">Pengajuan Judul #<?= $idx + 1 ?></span>
                                        <?php if ($topicStatus !== 'ditolak' && $titleStatus === 'disetujui'): ?>
                                            <span class="badge rounded-pill badge-aktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Disetujui</span>
                                        <?php elseif ($topicStatus === 'ditolak' || $titleStatus === 'ditolak' || $titleStatus === 'dihilangkan'): ?>
                                            <span class="badge rounded-pill badge-nonaktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> <?= $e($titleStatusLabel) ?></span>
                                        <?php else: ?>
                                            <span class="badge rounded-pill fw-semibold d-inline-flex align-items-center gap-1"
                                                  style="background: #FEF3C7; color: #B45309; border: 1px solid #FDE68A; font-size: 0.75rem; padding: 0.35em 0.85em;">
                                                <i class="bi bi-circle-fill" style="font-size: .5rem;"></i> <?= $e($titleStatusLabel) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="rounded-2 border bg-light px-3 py-2 fw-semibold mb-3">
                                        <?= $e($title['judul']) ?>
                                    </div>

                                    <div class="d-flex flex-wrap gap-2">
                                        <form class="d-inline" method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/' . $titleId . '/update') ?>">
                                            <input type="hidden" name="status" value="disetujui">
                                            <button type="submit" class="btn btn-sm px-3"
                                                    style="color: #fff; background-color: var(--success); border-color: var(--success);"
                                                    <?= !$canReviewTitle ? 'disabled' : '' ?>>
                                                Setujui
                                            </button>
                                        </form>
                                        <form class="d-inline" method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/' . $titleId . '/update') ?>">
                                            <input type="hidden" name="status" value="ditolak">
                                            <button type="submit" class="btn btn-sm px-3"
                                                    style="color: #fff; background-color: var(--danger); border-color: var(--danger);"
                                                    <?= !$canReviewTitle ? 'disabled' : '' ?>>
                                                Tolak
                                            </button>
                                        </form>
                                        <form class="d-inline" method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/' . $titleId . '/delete') ?>"
                                              onsubmit="return confirm('Hilangkan judul ini dari pilihan mahasiswa?');">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary px-3"
                                                    <?= !$canHideTitle ? 'disabled' : '' ?>>
                                                Hilangkan
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- FOOTER MODAL -->
                    <div class="modal-footer px-4 py-2 bg-white border-top">
                        <button type="button" class="btn btn-sidang-outline btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

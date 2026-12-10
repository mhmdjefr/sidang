<?php
$slug = $slug ?? 'komite/topik-dosen';
$menuKey = $menuKey ?? 'komite';
$proposals = $proposals ?? [];
$flash = $flash ?? null;
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$months = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
$formatDate = static function ($value) use ($months) {
    $timestamp = $value ? strtotime((string) $value) : false;
    return $timestamp
        ? date('j', $timestamp) . ' ' . $months[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp)
        : '-';
};

require_once __DIR__ . '/../../layout/header.php';
?>

<div class="main-content d-flex flex-column gap-4">
    <div>
        <h3 class="mb-1 fw-bold">Approval Topik Dosen</h3>
        <p class="small mb-0" style="color: var(--color-text-desc);">Tinjau dan proses usulan topik dari dosen.</p>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="fw-bold mb-0">Daftar Topik Dosen</h5>
                <span class="badge rounded-pill bg-primary-subtle text-primary fw-semibold px-2 py-1">
                    <?= count($proposals) ?> topik
                </span>
            </div>

            <?php if ($proposals === []): ?>
                <div class="text-center p-5 border rounded">
                    <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;" aria-hidden="true"></i>
                    <p class="mt-3 mb-0 text-muted">Belum ada usulan topik dosen.</p>
                </div>
            <?php else: ?>
                <div class="border rounded overflow-hidden">
                    <div class="table-responsive">
                        <table class="table tbl-sidang table-hover align-middle mb-0" style="min-width: 860px;">
                            <thead>
                                <tr>
                                    <th class="py-2" style="width: 34%;">Topik</th>
                                    <th class="py-2" style="width: 24%;">Dosen</th>
                                    <th class="py-2 text-center" style="width: 17%;">Tanggal Pengajuan</th>
                                    <th class="py-2 text-center" style="width: 13%;">Status</th>
                                    <th class="py-2 text-center" style="width: 12%;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($proposals as $proposal): ?>
                                    <?php
                                    $proposalId = (int) $proposal['id'];
                                    $status = $proposal['topik_status'] ?? 'diajukan';
                                    ?>
                                    <tr>
                                        <td class="py-2 fw-semibold text-break"><?= $e($proposal['nama_topik'] ?? '-') ?></td>
                                        <td class="py-2"><?= $e($proposal['dosen_nama'] ?? '-') ?></td>
                                        <td class="py-2 text-center"><?= $e($formatDate($proposal['created_at'] ?? null)) ?></td>
                                        <td class="py-2 text-center">
                                            <?php if ($status === 'disetujui'): ?>
                                                <span class="badge rounded-pill badge-aktif fw-semibold">
                                                    <i class="bi bi-circle-fill" style="font-size: .5rem;" aria-hidden="true"></i> Disetujui
                                                </span>
                                            <?php elseif ($status === 'ditolak'): ?>
                                                <span class="badge rounded-pill badge-nonaktif fw-semibold">
                                                    <i class="bi bi-circle-fill" style="font-size: .5rem;" aria-hidden="true"></i> Ditolak
                                                </span>
                                            <?php else: ?>
                                                <span class="badge rounded-pill badge-draft fw-semibold">
                                                    <i class="bi bi-circle-fill" style="font-size: .5rem;" aria-hidden="true"></i> Diajukan
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2 text-center">
                                            <?php if ($status === 'diajukan'): ?>
                                                <div class="d-flex justify-content-center gap-2 flex-wrap">
                                                    <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/' . $proposalId . '/reject') ?>"
                                                          onsubmit="return confirm('Tolak usulan topik ini?');">
                                                        <button type="submit" class="btn btn-hapus btn-sm px-3">Tolak</button>
                                                    </form>
                                                    <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/' . $proposalId . '/accept') ?>">
                                                        <button type="submit" class="btn btn-sidang btn-sm px-3">Setujui</button>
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

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

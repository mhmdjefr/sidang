<?php
$slug = $slug ?? 'dosen/topik-dosen';
$menuKey = 'dosen';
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
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <h3 class="mb-1 fw-bold">Topik Dosen</h3>
            <p class="small mb-0" style="color: var(--color-text-desc);">
                Ajukan topik untuk ditinjau komite. Topik yang disetujui akan tersedia untuk dipilih mahasiswa.
            </p>
        </div>
        <button type="button" class="btn btn-sidang btn-sm px-3" data-bs-toggle="modal" data-bs-target="#modalAjukanTopik">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Ajukan Topik
        </button>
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
                <h5 class="fw-bold mb-0">Daftar Topik Saya</h5>
                <span class="badge rounded-pill bg-primary-subtle text-primary fw-semibold px-2 py-1">
                    <?= count($proposals) ?> topik
                </span>
            </div>

            <?php if ($proposals === []): ?>
                <div class="text-center p-5 border rounded">
                    <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;" aria-hidden="true"></i>
                    <p class="mt-3 mb-0 text-muted">Belum ada topik yang diajukan.</p>
                </div>
            <?php else: ?>
                <div class="border rounded overflow-hidden">
                    <div class="table-responsive">
                        <table class="table tbl-sidang table-hover align-middle mb-0" style="min-width: 700px;">
                            <thead>
                                <tr>
                                    <th class="py-2" style="width: 46%;">Topik</th>
                                    <th class="py-2 text-center" style="width: 24%;">Tanggal Pengajuan</th>
                                    <th class="py-2 text-center" style="width: 30%;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($proposals as $proposal): ?>
                                    <?php $status = $proposal['topik_status'] ?? 'diajukan'; ?>
                                    <tr>
                                        <td class="py-2 fw-semibold text-break">
                                            <?= $e($proposal['nama_topik'] ?? '-') ?>
                                        </td>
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

<div class="modal fade" id="modalAjukanTopik" tabindex="-1" aria-labelledby="modalAjukanTopikLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/store') ?>" id="form-usulan-topik">
                <div class="modal-header px-4 py-3 border-bottom">
                    <div>
                        <h5 class="modal-title fw-bold" id="modalAjukanTopikLabel" style="color: var(--primary);">Ajukan Topik</h5>
                        <p class="small text-muted mb-0 mt-1">Topik akan berstatus diajukan sampai diproses komite.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <label class="form-label fw-semibold small" for="nama_topik">Nama Topik <span class="text-danger">*</span></label>
                    <input class="form-control form-control-sm rounded-3" type="text" name="nama_topik" id="nama_topik"
                           maxlength="120" placeholder="Contoh: Kecerdasan Buatan" required>
                </div>
                <div class="modal-footer px-4 py-2 bg-white border-top">
                    <button type="button" class="btn btn-sidang-outline btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-sidang btn-sm px-3" type="submit">Kirim Topik</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

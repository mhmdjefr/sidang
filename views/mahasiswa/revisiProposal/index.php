<?php
$up        = '../..';
$slug      = $slug ?? 'mahasiswa/revisi-proposal';
$menuKey   = $menuKey ?? 'mahasiswa';
$pageTitle = 'Revisi Seminar Proposal';

require_once __DIR__ . '/../../layout/header.php';

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$hasSidang     = $hasSidang ?? false;
$revisiAlat    = $revisiAlat ?? [];
$revisiLaporan = $revisiLaporan ?? [];

$renderRevisiList = static function (array $items, string $emptyText) use ($e) {
    if (empty($items)) {
        echo '<p class="text-muted mb-0">' . $e($emptyText) . '</p>';
        return;
    }

    $total = count($items);
    foreach ($items as $idx => $item) {
        $marginClass = ($idx + 1) < $total ? 'mb-3' : 'mb-0';
        $judul       = $item['judul'] ?? '-';
        $deskripsi   = trim((string) ($item['deskripsi'] ?? ''));
        $hasil       = trim((string) ($item['hasil_perbaikan'] ?? ''));
        ?>
        <div class="<?= $marginClass ?>">
            <div class="fw-semibold text-dark mb-1">
                <?= ($idx + 1) ?>. <?= $e($judul) ?>
            </div>
            <div class="ps-3 d-flex flex-column gap-1">
                <?php if ($deskripsi !== ''): ?>
                    <div class="row g-1">
                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium text-secondary">- Deskripsi Revisi</div>
                        <div class="col-sm-9 col-lg-10 text-break text-dark">: <?= nl2br($e($deskripsi)) ?></div>
                    </div>
                <?php endif; ?>
                <?php if ($hasil !== ''): ?>
                    <div class="row g-1">
                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium text-secondary">- Hasil Perbaikan</div>
                        <div class="col-sm-9 col-lg-10 text-break text-dark">: <?= nl2br($e($hasil)) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
};
?>

<style>
    .rp-page {
        color: #0f172a;
        width: 100%;
    }
    .rp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
    }
    .rp-section-title {
        color: #004684;
        font-size: 0.9rem;
        font-weight: 700;
        margin-bottom: 0.65rem;
    }
    .rp-box {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 1rem 1.25rem;
        font-size: 0.85rem;
        line-height: 1.6;
    }
</style>

<div class="rp-page d-flex flex-column gap-3">
    <!-- Header -->
    <div>
        <h3 class="fw-bold mb-1" style="font-size: 1.5rem; color: #0f172a; letter-spacing: -0.01em;">
            Revisi Seminar Proposal
        </h3>
        <p class="text-muted mb-0" style="font-size: 0.875rem;">
            Agenda Sidang Skripsi, Seminar Proposal, dan Konsultasi Bimbingan Dosen
        </p>
    </div>

    <?php if (!$hasSidang): ?>
        <div class="rp-card p-4 p-md-5 text-center">
            <div class="mb-3" style="color: #004684;">
                <i class="bi bi-clipboard2-check fs-1"></i>
            </div>
            <h5 class="fw-bold text-dark mb-2">Catatan Revisi Belum Tersedia</h5>
            <p class="text-muted small mb-3 mx-auto" style="max-width: 480px;">
                Anda belum memiliki jadwal atau catatan revisi Seminar Proposal yang tercatat di sistem.
            </p>
            <a href="<?= $e(BASE_URL . '/mahasiswa/rekap-hasil-proposal') ?>" class="btn btn-sm text-white rounded-3 px-3 fw-semibold" style="background-color: #004684;">
                Lihat Rekap Hasil Proposal
            </a>
        </div>
    <?php else: ?>
        <div class="rp-card p-3 p-md-4 d-flex flex-column gap-4">
            <!-- Revisi Alat/Program Aplikasi Skripsi -->
            <div>
                <div class="rp-section-title">Revisi Alat/Program Aplikasi Skripsi</div>
                <div class="rp-box">
                    <?php $renderRevisiList($revisiAlat, 'Belum ada catatan revisi alat/program aplikasi skripsi.'); ?>
                </div>
            </div>

            <!-- Revisi Laporan Skripsi -->
            <div>
                <div class="rp-section-title">Revisi Laporan Skripsi</div>
                <div class="rp-box">
                    <?php $renderRevisiList($revisiLaporan, 'Belum ada catatan revisi laporan skripsi.'); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

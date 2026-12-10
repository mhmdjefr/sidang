<?php
$up        = '../..';
$slug      = $slug ?? 'mahasiswa/rekap-hasil-proposal';
$menuKey   = $menuKey ?? 'mahasiswa';
$pageTitle = 'Rekap Hasil Seminar Proposal';

require_once __DIR__ . '/../../layout/header.php';

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$formatAngka = static function ($val) {
    if ($val === null || $val === '') {
        return '-';
    }
    $num = (float) $val;
    if (abs($num - round($num)) < 0.005) {
        return (string) (int) round($num);
    }
    return rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
};

$rekap            = $rekap ?? null;
$statusInfo       = $statusInfo ?? ['label' => 'BELUM ADA JADWAL', 'tone' => 'neutral'];
$tanggalFormatted = $tanggalFormatted ?? '-';

$toneStyles = [
    'success' => 'background-color:#ecfdf5;border:1px solid #34d399;color:#059669;',
    'warning' => 'background-color:#fffbeb;border:1px solid #fbbf24;color:#d97706;',
    'danger'  => 'background-color:#fef2f2;border:1px solid #f87171;color:#dc2626;',
    'info'    => 'background-color:#eff6ff;border:1px solid #60a5fa;color:#1d4ed8;',
    'neutral' => 'background-color:#f8fafc;border:1px solid #cbd5e1;color:#475569;',
];
$bannerStyle = $toneStyles[$statusInfo['tone']] ?? $toneStyles['neutral'];
?>

<style>
    .rhp-page {
        color: #0f172a;
        width: 100%;
    }
    .rhp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
    }
    .rhp-section-bar {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.95rem;
        font-weight: 700;
        color: #004684;
    }
    .rhp-accent-pill {
        width: 3px;
        height: 16px;
        border-radius: 99px;
        background-color: #004684;
        display: inline-block;
    }
    .rhp-status-banner {
        border-radius: 10px;
        padding: 0.75rem 1rem;
        text-align: center;
        font-size: 1.05rem;
        font-weight: 800;
        letter-spacing: 0.04em;
    }
    .rhp-table-wrap {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    .rhp-table {
        margin-bottom: 0;
        font-size: 0.85rem;
    }
    .rhp-table thead th {
        background-color: #f1f7fd;
        color: #004684;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.85rem 1rem;
        white-space: nowrap;
    }
    .rhp-table tbody td {
        padding: 1rem;
        vertical-align: middle;
        border-color: #f1f5f9;
        color: #334155;
    }
    .rhp-total-bar {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 1rem 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .rhp-dewan-card {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 1rem;
        text-align: center;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 0.65rem;
    }
    .rhp-badge-valid {
        background-color: #dcfce7;
        color: #15803d;
        border-radius: 6px;
        padding: 0.3rem 0.65rem;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-block;
    }
    .rhp-badge-wait {
        background-color: #f1f5f9;
        color: #64748b;
        border-radius: 6px;
        padding: 0.3rem 0.65rem;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-block;
    }
</style>

<div class="rhp-page d-flex flex-column gap-3">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h3 class="fw-bold mb-1" style="font-size: 1.5rem; color: #0f172a; letter-spacing: -0.01em;">
                Rekap Hasil Seminar Proposal
            </h3>
            <p class="text-muted mb-0" style="font-size: 0.875rem;">
                Agenda Sidang Skripsi, Seminar Proposal, dan Konsultasi Bimbingan Dosen
            </p>
        </div>
        <?php if ($rekap !== null): ?>
            <a href="<?= $e(BASE_URL . '/' . $slug . '?cetak=berita-acara') ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn text-white fw-semibold px-3 py-2 rounded-3 d-inline-flex align-items-center gap-2"
               style="background-color: #004684; font-size: 0.85rem;">
                <i class="bi bi-file-earmark-text"></i>
                <span>Berita Acara</span>
            </a>
        <?php else: ?>
            <button type="button"
                    class="btn text-white fw-semibold px-3 py-2 rounded-3 d-inline-flex align-items-center gap-2 opacity-50"
                    style="background-color: #004684; font-size: 0.85rem;"
                    disabled>
                <i class="bi bi-file-earmark-text"></i>
                <span>Berita Acara</span>
            </button>
        <?php endif; ?>
    </div>

    <?php if ($rekap === null): ?>
        <!-- Empty State -->
        <div class="rhp-card p-4 p-md-5 text-center">
            <div class="mb-3" style="color: #004684;">
                <i class="bi bi-clipboard2-data fs-1"></i>
            </div>
            <h5 class="fw-bold text-dark mb-2">Hasil Seminar Proposal Belum Tersedia</h5>
            <p class="text-muted small mb-3 mx-auto" style="max-width: 480px;">
                Anda belum memiliki jadwal atau penilaian Seminar Proposal yang tercatat di sistem.
                Silakan pantau jadwal pelaksanaan atau selesaikan bimbingan proposal terlebih dahulu.
            </p>
            <div class="d-flex justify-content-center gap-2">
                <a href="<?= $e(BASE_URL . '/mahasiswa/jadwal') ?>" class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold">
                    Lihat Jadwal
                </a>
                <a href="<?= $e(BASE_URL . '/mahasiswa/bimbingan-proposal') ?>" class="btn btn-sm text-white rounded-3 px-3 fw-semibold" style="background-color: #004684;">
                    Bimbingan Proposal
                </a>
            </div>
        </div>
    <?php else: ?>
        <?php
            $kriteria    = $rekap['kriteria'] ?? [];
            $hasAnyScore = !empty($rekap['has_any_score']);
            $nilaiTotal  = $rekap['nilai_total'] ?? 0;
            $dewan       = $rekap['dewan'] ?? [];
            $catatanList = $rekap['catatan'] ?? [];
        ?>

        <!-- Card 1: Status & Tabel Penilaian -->
        <div class="rhp-card p-3 p-md-4 d-flex flex-column gap-3">
            <div>
                <div class="rhp-section-bar mb-2">
                    <span class="rhp-accent-pill"></span>
                    <span>Status Proposal</span>
                </div>
                <div class="rhp-status-banner" style="<?= $e($bannerStyle) ?>">
                    <?= $e($statusInfo['label']) ?>
                </div>
            </div>

            <div>
                <div class="d-flex align-items-center gap-2 mb-3" style="color: #004684; font-weight: 700; font-size: 0.9rem;">
                    <i class="bi bi-clipboard-check"></i>
                    <span>Penilaian Proposal Skripsi</span>
                </div>

                <div class="rhp-table-wrap table-responsive">
                    <table class="table rhp-table align-middle">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 56px;">NO</th>
                                <th style="min-width: 200px;">KRITERIA</th>
                                <th style="min-width: 240px;">INDIKATOR PENILAIAN</th>
                                <th class="text-center" style="width: 100px;">BOBOT</th>
                                <th class="text-center" style="width: 100px;">SKOR</th>
                                <th class="text-center" style="width: 100px;">NILAI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($kriteria)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Data rubrik kriteria penilaian belum tersedia.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($kriteria as $row): ?>
                                    <tr>
                                        <td class="text-center text-muted fw-semibold"><?= $no++ ?></td>
                                        <td class="fw-semibold text-dark"><?= $e($row['nama']) ?></td>
                                        <td class="text-muted" style="font-size: 0.8rem; line-height: 1.6;">
                                            <?= $row['deskripsi'] !== '' ? nl2br($e($row['deskripsi'])) : '-' ?>
                                        </td>
                                        <td class="text-center"><?= $e($formatAngka($row['bobot'])) ?></td>
                                        <td class="text-center fw-semibold text-dark"><?= $e($formatAngka($row['skor'])) ?></td>
                                        <td class="text-center fw-bold text-dark"><?= $e($formatAngka($row['nilai'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="rhp-total-bar mt-3">
                    <span class="fw-bold" style="color: #004684; font-size: 0.95rem; letter-spacing: 0.03em;">
                        NILAI TOTAL
                    </span>
                    <span class="fw-bold text-dark" style="font-size: 1.25rem;">
                        <?= $hasAnyScore ? $e($formatAngka($nilaiTotal)) : '-' ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Card 2: Dewan Penguji & Pembimbing -->
        <div class="rhp-card p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="fw-bold" style="color: #004684; font-size: 0.9rem;">
                    Dewan Penguji &amp; Pembimbing
                </div>
                <div class="text-muted" style="font-size: 0.78rem;">
                    Depok, <?= $e($tanggalFormatted) ?>
                </div>
            </div>

            <div class="row g-3">
                <?php foreach ($dewan as $anggotaDewan): ?>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="rhp-dewan-card">
                            <div>
                                <div class="text-muted mb-1" style="font-size: 0.75rem;">
                                    <?= $e($anggotaDewan['role']) ?>
                                </div>
                                <div class="fw-bold text-dark" style="font-size: 0.85rem;">
                                    <?= $e($anggotaDewan['nama']) ?>
                                </div>
                            </div>
                            <div>
                                <?php if (!empty($anggotaDewan['validated'])): ?>
                                    <span class="rhp-badge-valid">
                                        Tervalidasi Digital <i class="bi bi-check2"></i>
                                    </span>
                                <?php else: ?>
                                    <span class="rhp-badge-wait">
                                        Menunggu Validasi
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!empty($catatanList)): ?>
            <!-- Catatan Penguji (jika ada) -->
            <div class="rhp-card p-3 p-md-4">
                <div class="fw-bold mb-3" style="color: #004684; font-size: 0.9rem;">
                    <i class="bi bi-chat-left-text me-1"></i> Catatan Dewan Penguji
                </div>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($catatanList as $cat): ?>
                        <div class="border rounded-3 p-3 bg-light">
                            <div class="d-flex flex-wrap justify-content-between gap-1 mb-1">
                                <span class="fw-semibold text-dark small"><?= $e($cat['dosen_nama']) ?></span>
                                <span class="badge bg-white text-secondary border"><?= $e($cat['kriteria_nama']) ?></span>
                            </div>
                            <div class="text-muted small mb-0"><?= nl2br($e($cat['catatan'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

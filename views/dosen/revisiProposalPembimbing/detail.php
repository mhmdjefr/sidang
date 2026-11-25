<?php
// ====================================================================
// PENGATURAN HALAMAN DETAIL REVISI PROPOSAL (PEMBIMBING)
// ====================================================================
$slug       = $slug ?? 'dosen/revisi-proposal-pembimbing';
$up         = '../..';              // views/dosen/revisiProposalPembimbing/ -> views/
$menuKey    = $menuKey ?? 'dosen';
$breadcrumb = $breadcrumb ?? 'Catatan Revisi';

$detail        = $detail ?? [];
$revisiAlat    = $detail['revisi_alat'] ?? [];
$revisiLaporan = $detail['revisi_laporan'] ?? [];

$judulSkripsi = trim((string) ($detail['judul'] ?? ''));
$judulDisplay = $judulSkripsi !== '' ? '"' . $judulSkripsi . '"' : '-';

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<style>
    .rv-section-title {
        color: var(--primary);
        font-size: 0.95rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }
    .rv-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.65rem 2.5rem;
    }
    .rv-info-row {
        display: grid;
        grid-template-columns: 145px 14px minmax(0, 1fr);
        align-items: start;
        font-size: 13.5px;
        line-height: 1.5;
    }
    .rv-info-label {
        color: var(--color-text-desc);
        font-weight: 500;
    }
    .rv-info-colon {
        color: var(--color-text-desc);
        text-align: center;
    }
    .rv-info-value {
        color: var(--color-text);
        font-weight: 600;
        word-break: break-word;
    }
    .rv-divider {
        border: 0;
        border-top: 1px dashed #E2E8F0;
        margin: 1rem 0;
    }
    .rv-lembar-wrap {
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 1.25rem;
        background: #ffffff;
    }
    .rv-sub-heading {
        color: var(--color-text-desc);
        font-size: 13px;
        font-weight: 500;
        margin-bottom: 0.6rem;
    }
    .rv-note-box {
        background-color: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 8px;
        padding: 1rem 1.25rem;
        font-size: 13px;
        color: var(--color-text);
    }
    .rv-note-item + .rv-note-item {
        margin-top: 0.9rem;
    }
    .rv-note-title {
        font-weight: 600;
        color: var(--color-text);
        margin-bottom: 0.25rem;
    }
    .rv-note-detail-row {
        display: grid;
        grid-template-columns: 122px 12px minmax(0, 1fr);
        align-items: start;
        padding-left: 1rem;
        line-height: 1.55;
        margin-top: 0.2rem;
    }
    .rv-note-detail-label {
        color: var(--color-text);
        font-weight: 500;
        white-space: nowrap;
    }
    .rv-note-detail-colon {
        color: var(--color-text);
        text-align: center;
    }
    .rv-note-detail-value {
        color: var(--color-text);
        word-break: break-word;
    }
    @media (max-width: 767.98px) {
        .rv-info-grid {
            grid-template-columns: 1fr;
        }
        .rv-info-row {
            grid-template-columns: 125px 12px minmax(0, 1fr);
        }
        .rv-note-detail-row {
            grid-template-columns: 1fr;
            padding-left: 0.75rem;
        }
        .rv-note-detail-colon {
            display: none;
        }
    }
</style>

    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Revisi Seminar Proposal</h3>
            <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>

        <div id="content" class="main-content">

            <!-- ===================== CARD DATA MAHASISWA ===================== -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h6 class="rv-section-title">
                        <i class="bi bi-person"></i>
                        <span>Data Mahasiswa</span>
                    </h6>

                    <div class="rv-info-grid">
                        <div class="rv-info-row">
                            <span class="rv-info-label">Nama Mahasiswa</span>
                            <span class="rv-info-colon">:</span>
                            <span class="rv-info-value"><?= $e($detail['nama'] ?? '-') ?></span>
                        </div>
                        <div class="rv-info-row">
                            <span class="rv-info-label">NIM</span>
                            <span class="rv-info-colon">:</span>
                            <span class="rv-info-value"><?= $e($detail['nim'] ?? '-') ?></span>
                        </div>
                        <div class="rv-info-row">
                            <span class="rv-info-label">Program Studi</span>
                            <span class="rv-info-colon">:</span>
                            <span class="rv-info-value"><?= $e($detail['prodi'] ?? '-') ?></span>
                        </div>
                        <div class="rv-info-row">
                            <span class="rv-info-label">Kelas</span>
                            <span class="rv-info-colon">:</span>
                            <span class="rv-info-value"><?= $e($detail['kelas'] ?? '-') ?></span>
                        </div>
                        <div class="rv-info-row">
                            <span class="rv-info-label">Tanggal Seminar</span>
                            <span class="rv-info-colon">:</span>
                            <span class="rv-info-value"><?= $e($detail['tanggal_lengkap'] ?? '-') ?></span>
                        </div>
                    </div>

                    <hr class="rv-divider">

                    <div class="d-flex flex-column gap-2">
                        <div class="rv-info-row">
                            <span class="rv-info-label">Judul Skripsi</span>
                            <span class="rv-info-colon">:</span>
                            <span class="rv-info-value"><?= $e($judulDisplay) ?></span>
                        </div>
                        <div class="rv-info-row">
                            <span class="rv-info-label">Studi Kasus</span>
                            <span class="rv-info-colon">:</span>
                            <span class="rv-info-value"><?= $e($detail['studi_kasus'] ?? '-') ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===================== CARD LEMBAR REVISI ===================== -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h6 class="rv-section-title">
                        <i class="bi bi-clipboard-check"></i>
                        <span>Lembar Revisi</span>
                    </h6>

                    <div class="rv-lembar-wrap">
                        <!-- Revisi Alat/Program Aplikasi Skripsi -->
                        <div>
                            <div class="rv-sub-heading">Revisi Alat/Program Aplikasi Skripsi</div>
                            <div class="rv-note-box">
                                <?php if (empty($revisiAlat)): ?>
                                    <p class="text-muted mb-0">Belum ada catatan revisi alat/program aplikasi skripsi.</p>
                                <?php else: ?>
                                    <?php foreach ($revisiAlat as $idx => $item): ?>
                                        <div class="rv-note-item">
                                            <div class="rv-note-title">
                                                <?= ($idx + 1) ?>. <?= $e($item['judul'] ?? '-') ?>
                                            </div>
                                            <?php if (trim((string) ($item['deskripsi'] ?? '')) !== ''): ?>
                                                <div class="rv-note-detail-row">
                                                    <span class="rv-note-detail-label">- Deskripsi Revisi</span>
                                                    <span class="rv-note-detail-colon">:</span>
                                                    <span class="rv-note-detail-value"><?= nl2br($e($item['deskripsi'])) ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (trim((string) ($item['hasil_perbaikan'] ?? '')) !== ''): ?>
                                                <div class="rv-note-detail-row">
                                                    <span class="rv-note-detail-label">- Hasil Perbaikan</span>
                                                    <span class="rv-note-detail-colon">:</span>
                                                    <span class="rv-note-detail-value"><?= nl2br($e($item['hasil_perbaikan'])) ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Revisi Laporan Skripsi -->
                        <div class="mt-4">
                            <div class="rv-sub-heading">Revisi Laporan Skripsi</div>
                            <div class="rv-note-box">
                                <?php if (empty($revisiLaporan)): ?>
                                    <p class="text-muted mb-0">Belum ada catatan revisi laporan skripsi.</p>
                                <?php else: ?>
                                    <?php foreach ($revisiLaporan as $idx => $item): ?>
                                        <div class="rv-note-item">
                                            <div class="rv-note-title">
                                                <?= ($idx + 1) ?>. <?= $e($item['judul'] ?? '-') ?>
                                            </div>
                                            <?php if (trim((string) ($item['deskripsi'] ?? '')) !== ''): ?>
                                                <div class="rv-note-detail-row">
                                                    <span class="rv-note-detail-label">- Deskripsi Revisi</span>
                                                    <span class="rv-note-detail-colon">:</span>
                                                    <span class="rv-note-detail-value"><?= nl2br($e($item['deskripsi'])) ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (trim((string) ($item['hasil_perbaikan'] ?? '')) !== ''): ?>
                                                <div class="rv-note-detail-row">
                                                    <span class="rv-note-detail-label">- Hasil Perbaikan</span>
                                                    <span class="rv-note-detail-colon">:</span>
                                                    <span class="rv-note-detail-value"><?= nl2br($e($item['hasil_perbaikan'])) ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

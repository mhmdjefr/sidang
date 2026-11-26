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

    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Revisi Seminar Proposal</h3>
            <p class="small m-0 text-secondary">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>

        <div id="content" class="main-content">

            <!-- ===================== CARD DATA MAHASISWA ===================== -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-primary d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-person"></i>
                        <span>Data Mahasiswa</span>
                    </h6>

                    <div class="row g-2 small">
                        <div class="col-md-6">
                            <div class="row g-1">
                                <div class="col-5 text-secondary">Nama Mahasiswa</div>
                                <div class="col-7 fw-semibold text-dark text-break">: <?= $e($detail['nama'] ?? '-') ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="row g-1">
                                <div class="col-5 text-secondary">NIM</div>
                                <div class="col-7 fw-semibold text-dark text-break">: <?= $e($detail['nim'] ?? '-') ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="row g-1">
                                <div class="col-5 text-secondary">Program Studi</div>
                                <div class="col-7 fw-semibold text-dark text-break">: <?= $e($detail['prodi'] ?? '-') ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="row g-1">
                                <div class="col-5 text-secondary">Kelas</div>
                                <div class="col-7 fw-semibold text-dark text-break">: <?= $e($detail['kelas'] ?? '-') ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="row g-1">
                                <div class="col-5 text-secondary">Tanggal Seminar</div>
                                <div class="col-7 fw-semibold text-dark text-break">: <?= $e($detail['tanggal_lengkap'] ?? '-') ?></div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3 border-secondary-subtle">

                    <div class="row g-2 small">
                        <div class="col-12">
                            <div class="row g-1">
                                <div class="col-md-2 col-5 text-secondary">Judul Skripsi</div>
                                <div class="col-md-10 col-7 fw-semibold text-dark text-break">: <?= $e($judulDisplay) ?></div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="row g-1">
                                <div class="col-md-2 col-5 text-secondary">Studi Kasus</div>
                                <div class="col-md-10 col-7 fw-semibold text-dark text-break">: <?= $e($detail['studi_kasus'] ?? '-') ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===================== CARD LEMBAR REVISI ===================== -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-primary d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-clipboard-check"></i>
                        <span>Lembar Revisi</span>
                    </h6>

                    <div class="border rounded-3 p-3 p-md-4 bg-white">
                        <!-- Revisi Alat/Program Aplikasi Skripsi -->
                        <div>
                            <div class="small text-secondary fw-medium mb-2">Revisi Alat/Program Aplikasi Skripsi</div>
                            <div class="bg-light border rounded-3 p-3 small text-dark">
                                <?php if (empty($revisiAlat)): ?>
                                    <p class="text-muted mb-0">Belum ada catatan revisi alat/program aplikasi skripsi.</p>
                                <?php else: ?>
                                    <?php $totalAlat = count($revisiAlat); ?>
                                    <?php foreach ($revisiAlat as $idx => $item): ?>
                                        <div class="<?= ($idx + 1) < $totalAlat ? 'mb-3' : 'mb-0' ?>">
                                            <div class="fw-semibold mb-1">
                                                <?= ($idx + 1) ?>. <?= $e($item['judul'] ?? '-') ?>
                                            </div>
                                            <div class="ps-3 d-flex flex-column gap-1">
                                                <?php if (trim((string) ($item['deskripsi'] ?? '')) !== ''): ?>
                                                    <div class="row g-1">
                                                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium">- Deskripsi Revisi</div>
                                                        <div class="col-sm-9 col-lg-10 text-break">: <?= nl2br($e($item['deskripsi'])) ?></div>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (trim((string) ($item['hasil_perbaikan'] ?? '')) !== ''): ?>
                                                    <div class="row g-1">
                                                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium">- Hasil Perbaikan</div>
                                                        <div class="col-sm-9 col-lg-10 text-break">: <?= nl2br($e($item['hasil_perbaikan'])) ?></div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Revisi Laporan Skripsi -->
                        <div class="mt-4">
                            <div class="small text-secondary fw-medium mb-2">Revisi Laporan Skripsi</div>
                            <div class="bg-light border rounded-3 p-3 small text-dark">
                                <?php if (empty($revisiLaporan)): ?>
                                    <p class="text-muted mb-0">Belum ada catatan revisi laporan skripsi.</p>
                                <?php else: ?>
                                    <?php $totalLaporan = count($revisiLaporan); ?>
                                    <?php foreach ($revisiLaporan as $idx => $item): ?>
                                        <div class="<?= ($idx + 1) < $totalLaporan ? 'mb-3' : 'mb-0' ?>">
                                            <div class="fw-semibold mb-1">
                                                <?= ($idx + 1) ?>. <?= $e($item['judul'] ?? '-') ?>
                                            </div>
                                            <div class="ps-3 d-flex flex-column gap-1">
                                                <?php if (trim((string) ($item['deskripsi'] ?? '')) !== ''): ?>
                                                    <div class="row g-1">
                                                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium">- Deskripsi Revisi</div>
                                                        <div class="col-sm-9 col-lg-10 text-break">: <?= nl2br($e($item['deskripsi'])) ?></div>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (trim((string) ($item['hasil_perbaikan'] ?? '')) !== ''): ?>
                                                    <div class="row g-1">
                                                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium">- Hasil Perbaikan</div>
                                                        <div class="col-sm-9 col-lg-10 text-break">: <?= nl2br($e($item['hasil_perbaikan'])) ?></div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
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

<?php
$slug    = $slug ?? 'komite/dasbor';
$menuKey = $menuKey ?? 'komite';
$up      = '../..';
$e       = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$totalAktif   = (int) ($totalAktif ?? 0);
$periodeLabel = $periodeLabel ?? 'Periode Akademik Belum Aktif';
$kegiatanList = $kegiatanList ?? [];
$sidangList   = $sidangList ?? [];
$flash        = $flash ?? null;

$stats = array_merge([
    'total_dosen_aktif'     => $totalAktif,
    'total_mahasiswa_aktif' => 0,
    'total_kelompok'        => 0,
    'pengajuan_menunggu'    => 0,
    'sidang_terjadwal'      => 0,
], $stats ?? []);

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<div class="d-flex flex-column gap-4">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Dasbor Utama</h3>
            <p class="small m-0" style="color: var(--color-text-desc);">
                Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ &bull; <?= $e($periodeLabel) ?>
            </p>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body py-2 px-3">
                <span class="fw-bold text-uppercase small" style="color: var(--primary); letter-spacing: .03em;">
                    Jumlah Dosen Aktif : <?= (int) $totalAktif ?> Akun
                </span>
            </div>
        </div>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div id="content" class="main-content d-flex flex-column gap-4">
        <!-- Kartu Ringkasan -->
        <div class="row g-3">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100 bg-white">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: #004684;">
                                MAHASISWA AKTIF
                            </div>
                            <div class="fw-bold my-1" style="font-size: 2rem; line-height: 1.1; color: #0f172a;">
                                <?= (int) $stats['total_mahasiswa_aktif'] ?>
                            </div>
                            <a href="<?= $e(BASE_URL . '/komite/mahasiswa') ?>" class="text-decoration-none small text-muted">
                                Kelola mahasiswa <i class="bi bi-chevron-right"></i>
                            </a>
                        </div>
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 42px; height: 42px; background-color: #e0f2fe; color: #0284c7;">
                            <i class="bi bi-people fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100 bg-white">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: #004684;">
                                KELOMPOK SKRIPSI
                            </div>
                            <div class="fw-bold my-1" style="font-size: 2rem; line-height: 1.1; color: #0f172a;">
                                <?= (int) $stats['total_kelompok'] ?>
                            </div>
                            <a href="<?= $e(BASE_URL . '/komite/pembagian-bimbingan') ?>" class="text-decoration-none small text-muted">
                                Pembagian bimbingan <i class="bi bi-chevron-right"></i>
                            </a>
                        </div>
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 42px; height: 42px; background-color: #e0f2fe; color: #0284c7;">
                            <i class="bi bi-diagram-3 fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100 bg-white">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: #004684;">
                                PENGAJUAN SIDANG
                            </div>
                            <div class="fw-bold my-1" style="font-size: 2rem; line-height: 1.1; color: #0f172a;">
                                <?= (int) $stats['pengajuan_menunggu'] ?>
                            </div>
                            <a href="<?= $e(BASE_URL . '/komite/pengajuan-sidang') ?>" class="text-decoration-none small text-muted">
                                Menunggu verifikasi <i class="bi bi-chevron-right"></i>
                            </a>
                        </div>
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 42px; height: 42px; background-color: #fef3c7; color: #d97706;">
                            <i class="bi bi-hourglass-split fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100 bg-white">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: #004684;">
                                SIDANG TERJADWAL
                            </div>
                            <div class="fw-bold my-1" style="font-size: 2rem; line-height: 1.1; color: #0f172a;">
                                <?= (int) $stats['sidang_terjadwal'] ?>
                            </div>
                            <a href="<?= $e(BASE_URL . '/komite/sidang') ?>" class="text-decoration-none small text-muted">
                                Lihat jadwal sidang <i class="bi bi-chevron-right"></i>
                            </a>
                        </div>
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 42px; height: 42px; background-color: #dcfce7; color: #16a34a;">
                            <i class="bi bi-calendar2-check fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Baris Bawah: Jadwal Sidang & Kegiatan Aktif -->
        <div class="row g-4 align-items-start">
            <div class="col-12 col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0 text-uppercase" style="color: #004684; font-size: 0.95rem; letter-spacing: 0.03em;">
                            JADWAL SIDANG TERDEKAT
                        </h5>
                        <a href="<?= $e(BASE_URL . '/komite/sidang') ?>" class="text-decoration-none fw-semibold small" style="color: #004684;">
                            Lihat Semua <i class="bi bi-chevron-right"></i>
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead style="background-color: #eef5fc;">
                                <tr>
                                    <th class="py-2 px-3 fw-bold small text-uppercase border-0 rounded-start" style="color: #004684; font-size: 0.75rem;">Mahasiswa & Kelompok</th>
                                    <th class="py-2 px-3 fw-bold small text-uppercase border-0" style="color: #004684; font-size: 0.75rem;">Jenis</th>
                                    <th class="py-2 px-3 fw-bold small text-uppercase border-0" style="color: #004684; font-size: 0.75rem;">Jadwal & Lokasi</th>
                                    <th class="py-2 px-3 fw-bold small text-uppercase border-0 rounded-end" style="color: #004684; font-size: 0.75rem;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($sidangList)): ?>
                                    <tr>
                                        <td colspan="4" class="py-4 text-center text-muted small">
                                            Belum ada jadwal sidang yang tercatat.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($sidangList as $s): ?>
                                        <tr>
                                            <td class="py-3 px-3">
                                                <div class="fw-semibold text-dark small">
                                                    <?= $e($s['peserta'] ?: 'Belum ada peserta') ?>
                                                    <?php if (!empty($s['nim'])): ?>
                                                        <span class="text-muted fw-normal">(<?= $e($s['nim']) ?>)</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-muted" style="font-size: 0.75rem;">
                                                    <?= $e($s['nama_kelompok']) ?>
                                                </div>
                                            </td>
                                            <td class="py-3 px-3 small text-capitalize">
                                                <?= $e($s['jenis_sidang']) ?>
                                            </td>
                                            <td class="py-3 px-3 small">
                                                <div class="fw-medium text-dark"><?= $e(date('d M Y', strtotime($s['tanggal']))) ?></div>
                                                <div class="text-muted" style="font-size: 0.75rem;">
                                                    <?= $e($s['jam_mulai']) ?> - <?= $e($s['jam_selesai']) ?> &bull; <?= $e($s['lokasi']) ?>
                                                </div>
                                            </td>
                                            <td class="py-3 px-3">
                                                <span class="badge rounded-pill bg-light text-dark border text-capitalize">
                                                    <?= $e(str_replace('_', ' ', (string) $s['status'])) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0 text-uppercase" style="color: #004684; font-size: 0.95rem; letter-spacing: 0.03em;">
                            KEGIATAN AKADEMIK AKTIF
                        </h5>
                        <a href="<?= $e(BASE_URL . '/komite/kegiatan') ?>" class="text-decoration-none fw-semibold small" style="color: #004684;">
                            Kelola <i class="bi bi-chevron-right"></i>
                        </a>
                    </div>

                    <?php if (empty($kegiatanList)): ?>
                        <div class="text-muted small py-3 text-center">
                            Belum ada kegiatan akademik yang aktif.
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($kegiatanList as $keg): ?>
                                <div class="border rounded-3 p-3">
                                    <div class="fw-semibold text-dark small mb-1"><?= $e($keg['nama']) ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        <?= $e(date('d M Y', strtotime($keg['tanggal_mulai']))) ?>
                                        s.d
                                        <?= $e(date('d M Y', strtotime($keg['tanggal_selesai']))) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

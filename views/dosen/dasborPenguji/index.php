<?php
$slug = $slug ?? 'dosen/dasbor-penguji';
$up = '../..';
$menuKey = $menuKey ?? 'dosen';
$stats = array_merge([
    'agenda_minggu_ini' => 0,
    'seminar_proposal' => 0,
    'sidang_skripsi' => 0,
], $stats ?? []);
$upcoming = $upcoming ?? [];
$academicPeriodLabel = $academicPeriodLabel ?? 'Periode akademik aktif belum ditetapkan';
$e = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$weekdays = [
    1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
    5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
];
$months = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$formatTanggal = static function ($value) use ($weekdays, $months) {
    $date = new DateTimeImmutable($value);
    return $weekdays[(int) $date->format('N')] . ', '
        . $date->format('j') . ' '
        . $months[(int) $date->format('n')] . ' '
        . $date->format('Y');
};
$jadwalUrl = BASE_URL . '/dosen/jadwal-penguji?month=' . date('Y-m');

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<div class="d-flex flex-column gap-4">
    <div id="content" class="main-content">
        <?php if (!empty($dashboardNotice)): ?>
            <div class="alert alert-info mb-3" role="status"><?= $e($dashboardNotice) ?></div>
        <?php endif; ?>

        <!-- Header: Title & Academic Year -->
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div class="d-flex flex-column gap-1">
                <h3 class="mb-0 fw-bold">Dasbor Penguji</h3>
                <p class="small m-0" style="color: var(--color-text-desc);">
                    Ringkasan agenda seminar proposal dan sidang skripsi yang menugaskan Anda sebagai penguji.
                </p>
            </div>
            <span class="badge px-3 py-2 fw-medium rounded-pill"
                  style="background-color: var(--color-secondary); color: var(--primary); font-size: 0.8125rem;">
                <?= $e($academicPeriodLabel) ?>
            </span>
        </div>

        <!-- Row: 3 Summary Cards -->
        <section class="row g-3" aria-label="Ringkasan agenda penguji">
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm p-4 h-100 bg-white">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: var(--primary);">
                                AGENDA MINGGU INI
                            </div>
                            <div class="fw-bold my-1" style="font-size: 2.25rem; line-height: 1.1; color: var(--color-text);">
                                <?= $e($stats['agenda_minggu_ini']) ?>
                            </div>
                            <div class="small mt-1" style="font-size: 0.8rem; color: var(--color-text-desc);">
                                Sidang yang menugaskan Anda sebagai penguji
                            </div>
                        </div>
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 44px; height: 44px; background-color: var(--color-secondary); color: var(--primary);">
                            <i class="bi bi-calendar-event fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm p-4 h-100 bg-white">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: var(--primary);">
                                SEMINAR PROPOSAL
                            </div>
                            <div class="fw-bold my-1" style="font-size: 2.25rem; line-height: 1.1; color: var(--color-text);">
                                <?= $e($stats['seminar_proposal']) ?>
                            </div>
                            <div class="small mt-1" style="font-size: 0.8rem; color: var(--color-text-desc);">
                                Agenda seminar proposal minggu ini
                            </div>
                        </div>
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 44px; height: 44px; background-color: var(--color-secondary); color: var(--primary);">
                            <i class="bi bi-easel fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm p-4 h-100 bg-white">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: var(--primary);">
                                SIDANG SKRIPSI
                            </div>
                            <div class="fw-bold my-1" style="font-size: 2.25rem; line-height: 1.1; color: var(--color-text);">
                                <?= $e($stats['sidang_skripsi']) ?>
                            </div>
                            <div class="small mt-1" style="font-size: 0.8rem; color: var(--color-text-desc);">
                                Agenda sidang skripsi minggu ini
                            </div>
                        </div>
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 44px; height: 44px; background-color: var(--color-secondary); color: var(--primary);">
                            <i class="bi bi-mortarboard fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section: Jadwal Penguji Terdekat -->
        <section class="card border-0 shadow-sm p-4 bg-white">
            <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3">
                <h5 class="fw-bold mb-0 text-uppercase" style="color: var(--primary); font-size: 0.95rem; letter-spacing: 0.03em;">
                    JADWAL PENGUJI TERDEKAT
                </h5>
                <?php if (empty($dashboardNotice)): ?>
                    <a href="<?= $e($jadwalUrl) ?>" class="text-decoration-none fw-semibold small d-inline-flex align-items-center gap-1" style="color: var(--primary);">
                        Lihat Semua Jadwal <i class="bi bi-chevron-right" style="font-size: 0.75rem;"></i>
                    </a>
                <?php endif; ?>
            </div>

            <?php if (!$upcoming): ?>
                <div class="text-center p-5 border rounded-3" style="border-color: var(--color-border) !important; color: var(--color-text-desc);">
                    Belum ada sidang mendatang yang ditugaskan kepada Anda.
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($upcoming as $event): ?>
                        <?php
                        $dateLabel = $formatTanggal($event['tanggal']);
                        $studentNames = array_map(
                            static fn($participant) => $participant['nama'],
                            $event['peserta']
                        );
                        $modalId = 'modalPengujiSidang' . (int) $event['id'];
                        ?>
                        <article class="border rounded-3 p-3" style="border-color: var(--color-border) !important;">
                            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                <div>
                                    <div class="fw-semibold" style="color: var(--color-text);"><?= $e($dateLabel) ?></div>
                                    <div class="small mt-1" style="color: var(--color-text-desc);">
                                        <?= $e($event['jam_mulai']) ?>–<?= $e($event['jam_selesai']) ?> WIB
                                        · <?= $e($event['peran_label']) ?>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge rounded-pill px-3 py-2 fw-medium" style="background-color: var(--color-secondary); color: var(--primary);">
                                        <?= $e($event['jenis_label']) ?>
                                    </span>
                                    <button type="button"
                                            class="btn btn-sm rounded-pill px-3 py-1 fw-medium d-inline-flex align-items-center gap-1"
                                            style="background-color: var(--color-secondary); color: var(--primary); border: none; font-size: 0.775rem;"
                                            data-bs-toggle="modal"
                                            data-bs-target="#<?= $e($modalId) ?>">
                                        <i class="bi bi-eye"></i> Lihat
                                    </button>
                                </div>
                            </div>
                            <div class="fw-semibold mt-2" style="color: var(--color-text);">
                                <?= $e(implode(', ', $studentNames)) ?>
                            </div>
                            <div class="small mt-1" style="color: var(--color-text-desc);">
                                <?= $e($event['judul'] ?: 'Judul belum tersedia') ?>
                                · <?= $e($event['lokasi'] ?: 'Lokasi belum ditentukan') ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php foreach ($upcoming as $event): ?>
    <?php
    $modalId = 'modalPengujiSidang' . (int) $event['id'];
    $dateLabel = $formatTanggal($event['tanggal']);
    ?>
    <div class="modal fade" id="<?= $e($modalId) ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow overflow-hidden">
                <div class="modal-header px-4 py-3 border-0" style="background-color: var(--primary);">
                    <div class="text-white">
                        <h5 class="modal-title fw-bold mb-1">
                            <?= $e($event['jenis_label']) ?>
                        </h5>
                        <div class="small opacity-75">
                            <?= $e($dateLabel) ?> · <?= $e($event['jam_mulai']) ?>–<?= $e($event['jam_selesai']) ?> WIB
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div class="border rounded-3 p-3" style="border-color: var(--color-border) !important;">
                        <div class="fw-bold text-uppercase mb-2" style="font-size: 0.75rem; color: var(--primary); letter-spacing: 0.04em;">
                            Informasi Sidang
                        </div>
                        <div class="row g-2 small">
                            <div class="col-12 col-sm-4">
                                <div style="color: var(--color-text-desc);">Peran Anda</div>
                                <div class="fw-semibold" style="color: var(--color-text);"><?= $e($event['peran_label']) ?></div>
                            </div>
                            <div class="col-12 col-sm-4">
                                <div style="color: var(--color-text-desc);">Status</div>
                                <div class="fw-semibold" style="color: var(--color-text);"><?= $e($event['status_label']) ?></div>
                            </div>
                            <div class="col-12 col-sm-4">
                                <div style="color: var(--color-text-desc);">Lokasi</div>
                                <div class="fw-semibold" style="color: var(--color-text);"><?= $e($event['lokasi'] ?: 'Lokasi belum ditentukan') ?></div>
                            </div>
                            <div class="col-12 mt-2">
                                <div style="color: var(--color-text-desc);">Judul</div>
                                <div class="fw-semibold" style="color: var(--color-text);"><?= $e($event['judul'] ?: 'Judul belum tersedia') ?></div>
                                <?php if (!empty($event['sub_judul'])): ?>
                                    <div class="mt-1" style="color: var(--color-text-desc);"><?= $e($event['sub_judul']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="border rounded-3 p-3" style="border-color: var(--color-border) !important;">
                        <div class="fw-bold text-uppercase mb-2" style="font-size: 0.75rem; color: var(--primary); letter-spacing: 0.04em;">
                            Peserta Sidang
                        </div>
                        <?php if (empty($event['peserta'])): ?>
                            <div class="small" style="color: var(--color-text-desc);">Data peserta belum tersedia.</div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($event['peserta'] as $participant): ?>
                                    <div class="p-2 rounded-3" style="background-color: var(--bg-input);">
                                        <div class="fw-semibold small" style="color: var(--color-text);"><?= $e($participant['nama']) ?></div>
                                        <div style="font-size: 0.75rem; color: var(--color-text-desc);">
                                            NIM <?= $e($participant['nim']) ?> · <?= $e($participant['program_studi']) ?> · <?= $e($participant['kelas'] ?: 'Kelas belum tersedia') ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="border rounded-3 p-3" style="border-color: var(--color-border) !important;">
                        <div class="fw-bold text-uppercase mb-2" style="font-size: 0.75rem; color: var(--primary); letter-spacing: 0.04em;">
                            Dewan Penguji
                        </div>
                        <?php if (empty($event['dewan_penguji'])): ?>
                            <div class="small" style="color: var(--color-text-desc);">Data dewan penguji belum tersedia.</div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($event['dewan_penguji'] as $examiner): ?>
                                    <div class="d-flex justify-content-between align-items-center p-2 rounded-3 small" style="background-color: var(--bg-input);">
                                        <span class="fw-semibold" style="color: var(--color-text);"><?= $e($examiner['nama']) ?></span>
                                        <span style="color: var(--color-text-desc);"><?= $e($examiner['peran']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <a href="<?= $e($jadwalUrl) ?>" class="btn btn-sm rounded-pill px-3 fw-medium" style="background-color: var(--color-secondary); color: var(--primary);">
                        Buka Jadwal Penguji
                    </a>
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

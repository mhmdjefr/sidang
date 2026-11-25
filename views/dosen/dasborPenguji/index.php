<?php
$slug = $slug ?? 'dosen/dasbor-penguji';
$up = '../..';
$menuKey = $menuKey ?? 'dosen';
$stats = $stats ?? [
    'agenda_minggu_ini' => 0,
    'seminar_proposal' => 0,
    'sidang_skripsi' => 0,
];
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
$jadwalUrl = BASE_URL . '/dosen/jadwal-penguji?month=' . date('Y-m');

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<div class="d-flex flex-column gap-4">
    <main id="content" class="main-content">
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div class="d-flex flex-column gap-1">
                <h3 class="mb-0 fw-bold">Dasbor Penguji</h3>
                <p class="small m-0" style="color:var(--color-text-desc);">
                    Ringkasan agenda seminar proposal dan sidang skripsi yang menugaskan Anda sebagai penguji.
                </p>
            </div>
            <span class="badge px-3 py-2 fw-medium rounded-pill"
                  style="background-color:#eaf3fd;color:#004684;font-size:.8125rem;">
                <?= $e($academicPeriodLabel) ?>
            </span>
        </div>

        <section class="row g-3" aria-label="Ringkasan agenda penguji">
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                    <div class="fw-bold text-uppercase mb-1" style="font-size:.75rem;letter-spacing:.04em;color:#004684;">
                        Agenda Minggu Ini
                    </div>
                    <div class="fw-bold my-1" style="font-size:2.25rem;line-height:1.1;color:#1E293B;">
                        <?= $e($stats['agenda_minggu_ini']) ?>
                    </div>
                    <div class="text-muted small" style="font-size:.8rem;">Sidang yang menugaskan Anda sebagai penguji</div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                    <div class="fw-bold text-uppercase mb-1" style="font-size:.75rem;letter-spacing:.04em;color:#004684;">
                        Seminar Proposal
                    </div>
                    <div class="fw-bold my-1" style="font-size:2.25rem;line-height:1.1;color:#1E293B;">
                        <?= $e($stats['seminar_proposal']) ?>
                    </div>
                    <div class="text-muted small" style="font-size:.8rem;">Agenda minggu ini</div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                    <div class="fw-bold text-uppercase mb-1" style="font-size:.75rem;letter-spacing:.04em;color:#004684;">
                        Sidang Skripsi
                    </div>
                    <div class="fw-bold my-1" style="font-size:2.25rem;line-height:1.1;color:#1E293B;">
                        <?= $e($stats['sidang_skripsi']) ?>
                    </div>
                    <div class="text-muted small" style="font-size:.8rem;">Agenda minggu ini</div>
                </div>
            </div>
        </section>

        <section class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3">
                    <h5 class="fw-bold mb-0" style="color:#1E293B;font-size:1.05rem;">Jadwal Penguji Terdekat</h5>
                    <a href="<?= $e($jadwalUrl) ?>" class="btn btn-sidang-outline btn-sm">
                        Lihat Semua Jadwal <i class="bi bi-chevron-right ms-1" aria-hidden="true"></i>
                    </a>
                </div>

                <?php if (!$upcoming): ?>
                    <div class="text-center p-5 border rounded text-muted">
                        Belum ada sidang mendatang yang ditugaskan kepada Anda.
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($upcoming as $event): ?>
                            <?php
                            $date = new DateTimeImmutable($event['tanggal']);
                            $dateLabel = $weekdays[(int) $date->format('N')] . ', '
                                . $date->format('j') . ' '
                                . $months[(int) $date->format('n')] . ' '
                                . $date->format('Y');
                            $studentNames = array_map(
                                static fn($participant) => $participant['nama'],
                                $event['peserta']
                            );
                            ?>
                            <article class="border rounded-3 p-3">
                                <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                    <div>
                                        <div class="fw-semibold" style="color:#1E293B;"><?= $e($dateLabel) ?></div>
                                        <div class="small text-secondary mt-1">
                                            <?= $e($event['jam_mulai']) ?>–<?= $e($event['jam_selesai']) ?>
                                            · <?= $e($event['peran_label']) ?>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill" style="background:#eaf3fd;color:#004684;">
                                        <?= $e($event['jenis_label']) ?>
                                    </span>
                                </div>
                                <div class="fw-semibold mt-2" style="color:#1E293B;">
                                    <?= $e(implode(', ', $studentNames)) ?>
                                </div>
                                <div class="small text-secondary mt-1">
                                    <?= $e($event['judul'] ?: 'Judul belum tersedia') ?>
                                    · <?= $e($event['lokasi'] ?: 'Lokasi belum ditentukan') ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

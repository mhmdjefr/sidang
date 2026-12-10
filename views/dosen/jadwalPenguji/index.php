<?php

$slug = $slug ?? 'dosen/jadwal-penguji';
$menuKey = $menuKey ?? 'dosen';
$stats = $stats ?? [
    'agenda_minggu_ini' => 0,
    'seminar_proposal' => 0,
    'sidang_skripsi' => 0,
];
$events = $events ?? [];
$upcoming = $upcoming ?? [];
$modalEvents = $modalEvents ?? [];
$calendarDays = $calendarDays ?? [];
$weekdays = $weekdays ?? ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$academicPeriodLabel = $academicPeriodLabel ?? 'Periode akademik aktif belum ditetapkan';

$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$monthUrl = fn($monthValue) => $e(
    BASE_URL . '/' . $slug . '?' . http_build_query(['month' => $monthValue])
);
$dateLabel = function ($value) {
    $date = new DateTimeImmutable($value);
    $weekdays = [
        1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
        5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
    ];
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    return $weekdays[(int) $date->format('N')] . ', '
        . $date->format('j') . ' ' . $months[(int) $date->format('n')] . ' ' . $date->format('Y');
};

require_once __DIR__ . '/../../layout/header.php';
?>

<style>
.jp-page { color:var(--color-text,#1E293B);width:100%;margin:0;padding:10px 4px 24px;font-family:inherit;font-size:14px; }
.jp-heading { align-items:flex-start;display:flex;justify-content:space-between;gap:1rem;margin-bottom:.75rem; }
.jp-period { background:var(--color-secondary,#E8F1FA);border-radius:999px;color:var(--primary,#004684);font-size:.8125rem;font-weight:500;padding:.5rem .75rem;white-space:nowrap; }
.jp-toolbar { align-items:center;display:flex;justify-content:space-between;gap:1rem;margin-bottom:1.25rem; }
.jp-today { align-items:center;color:var(--color-text,#1E293B);display:flex;font-size:13px;font-weight:700;gap:.55rem; }
.jp-today-label { background:var(--color-tertiary,#00A6A6);border-radius:7px;color:#fff;flex:0 0 auto;padding:6px 10px;white-space:nowrap; }
.jp-date { background:var(--color-secondary,#E8F1FA);border:0;border-radius:999px;color:var(--primary,#004684);font-size:12px;font-weight:600;padding:6px 10px;white-space:nowrap; }
.jp-card { background:#fff;border:1px solid var(--color-border,#E2E8F0);border-radius:var(--radius-md,10px);box-shadow:var(--shadow-sm,0 1px 3px rgba(0,0,0,.05)); }
.jp-stats { display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem;margin-bottom:1.25rem; }
.jp-stat { align-items:flex-start;display:flex;gap:12px;justify-content:space-between;padding:1rem 1.15rem; }
.jp-stat > div span { color:var(--color-text-desc,#64748B);display:block;font-size:12px; }
.jp-stat > div span:first-child { color:var(--primary,#004684);font-weight:700;letter-spacing:.04em;text-transform:uppercase; }
.jp-stat strong { color:var(--color-text,#1E293B);display:block;font-size:24px;line-height:1.2;margin:.25rem 0; }
.jp-stat-icon { align-items:center;background:var(--color-secondary,#E8F1FA);border-radius:10px;color:var(--primary,#004684);display:inline-flex;flex:0 0 44px;height:44px;justify-content:center; }
.jp-layout { display:grid;gap:1.1rem;grid-template-columns:minmax(0,1.8fr) minmax(270px,.8fr); }
.jp-calendar-card { padding:1rem 1.15rem 1.2rem; }
.jp-calendar-head { align-items:center;display:flex;flex-wrap:wrap;gap:8px;justify-content:space-between;margin-bottom:1rem; }
.jp-calendar-heading,.jp-upcoming h2 { color:var(--primary,#004684);font-size:18px;font-weight:700;margin:0; }
.jp-calendar-controls { align-items:center;display:flex;flex-wrap:wrap;gap:.8rem;justify-content:flex-end; }
.jp-calendar-title { align-items:center;display:flex;gap:.8rem; }
.jp-calendar-title strong { color:var(--color-text,#1E293B);font-size:14px;font-weight:700;line-height:1.5;min-width:130px;text-align:center; }
.jp-month-nav { align-items:center;background:var(--bg-input,#F8FAFC);border:1px solid var(--color-border,#E2E8F0);border-radius:8px;color:var(--primary,#004684);display:inline-flex;height:34px;justify-content:center;text-decoration:none;width:34px; }
.jp-weekdays,.jp-days { display:grid;grid-template-columns:repeat(7,minmax(0,1fr)); }
.jp-weekdays div { color:var(--primary,#004684);font-size:12px;font-weight:700;padding:8px 0;text-align:center; }
.jp-day { background:#fff;border:0;border-right:1px solid var(--color-border,#E2E8F0);border-top:1px solid var(--color-border,#E2E8F0);min-height:112px;overflow:hidden;padding:.45rem; }
.jp-day:nth-child(7n) { border-right:0; }
.jp-day.outside { background:var(--bg-input,#F8FAFC); }
.jp-day-number { align-items:center;color:var(--color-text,#1E293B);display:inline-flex;font-size:14px;height:27px;justify-content:center;margin-bottom:.3rem;width:27px; }
.jp-day.outside .jp-day-number { color:var(--color-text-desc,#64748B); }
.jp-weekdays div:last-child { color:var(--danger,#DC3545); }
.jp-day:nth-child(7n):not(.outside):not(.today) .jp-day-number { color:var(--danger,#DC3545); }
.jp-day.today .jp-day-number { background:var(--primary,#004684);border-radius:8px;color:#fff;font-weight:700; }
.jp-event { background:var(--color-secondary,#E8F1FA);border:1px solid var(--color-secondary,#E8F1FA);border-left:3px solid var(--primary,#004684);border-radius:8px;color:var(--primary,#004684);cursor:pointer;display:block;font-size:12px;line-height:1.25;margin:.22rem 0;max-width:100%;overflow:hidden;padding:.32rem .4rem;text-align:left;text-overflow:ellipsis;white-space:nowrap;width:100%; }
.jp-event.proposal { background:#E8F8F7;border-left-color:var(--color-tertiary,#00A6A6);color:#087F8C; }
.jp-event.skripsi { background:#FFF7E8;border-left-color:#F59E0B;border-color:#F59E0B;color:#B45309; }
.jp-event.lainnya { background:var(--color-secondary,#E8F1FA);color:var(--primary,#004684); }
.jp-category-dropdown { max-width:100%;position:relative;width:165px; }
.jp-category-toggle { align-items:center;background-color:#fff;background-image:none;border-color:var(--primary,#004684);border-radius:8px;color:var(--color-text,#1E293B);display:flex;font-size:12px;gap:.4rem;height:34px;min-height:34px;padding:.25rem .5rem;text-align:left;width:100%; }
.jp-category-toggle:focus { border-color:var(--primary,#004684);box-shadow:0 0 0 .2rem rgba(0,70,132,.18); }
.jp-category-toggle > i:first-child { color:var(--primary,#004684);font-size:14px; }
.jp-category-toggle > i:last-child { color:var(--color-text,#1E293B);font-size:10px; }
.jp-category-label { flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }
.jp-category-menu { border:1px solid var(--color-border,#E2E8F0);border-radius:10px;box-shadow:0 12px 30px rgba(15,23,42,.16);margin-top:.35rem!important;max-width:calc(100vw - 24px);min-width:220px;overflow:hidden;padding:.4rem 0;width:100%; }
.jp-category-menu .dropdown-header { color:var(--color-text-desc,#64748B);font-size:11px;font-weight:700;letter-spacing:.04em;padding:.5rem .75rem .6rem; }
.jp-category-option { align-items:center;color:#334155;display:flex;font-size:12px;justify-content:space-between;padding:.6rem .75rem;white-space:normal; }
.jp-category-option .bi-check-lg { color:var(--primary,#004684);font-size:15px;visibility:hidden; }
.jp-category-option.is-selected { background:var(--color-secondary,#E8F1FA);color:var(--primary,#004684);font-weight:600; }
.jp-category-option.is-selected .bi-check-lg { visibility:visible; }
.jp-legend { color:var(--color-text-desc,#64748B);display:flex;flex-wrap:wrap;font-size:12px;gap:14px;margin-top:12px; }
.jp-legend span { align-items:center;display:inline-flex;gap:6px; }
.jp-legend i { border-radius:8px;display:inline-block;height:9px;width:9px; }
.jp-upcoming { padding:1rem; }
.jp-upcoming h2 { margin:0 0 .75rem; }
.jp-upcoming-item { background:transparent;border:0;border-bottom:1px solid var(--color-border,#E2E8F0);border-radius:0;margin:0;padding:.85rem 0; }
.jp-upcoming-item:last-child { border-bottom:0; }
.jp-upcoming-date { color:var(--color-text,#1E293B);font-size:14px;font-weight:700;margin-bottom:.45rem; }
.jp-upcoming-count { background:var(--color-secondary,#E8F1FA);border-radius:999px;color:var(--primary,#004684);font-size:10px;font-weight:700;padding:4px 8px;white-space:nowrap; }
.jp-upcoming-time,.jp-upcoming-name { color:var(--color-text,#1E293B);font-size:14px;font-weight:700; }
.jp-upcoming-name { margin-top:.25rem; }
.jp-upcoming-meta { color:var(--color-text-desc,#64748B);font-size:12px;margin-top:.25rem; }
.jp-upcoming-title { color:var(--color-text,#1E293B);font-size:14px;line-height:1.4;margin-top:.25rem;overflow:hidden;text-overflow:ellipsis; }
.jp-upcoming-item .jp-date { background:#E8F8F7;border-radius:5px;color:#087F8C;font-size:9px;padding:3px 6px; }
.jp-upcoming-item[data-stage="skripsi"] .jp-date { background:#FFF7E8;color:#B45309; }
.jp-upcoming-item button { margin-top:.4rem; }
.jp-empty { background:var(--bg-input,#F8FAFC);border:1px solid var(--color-border,#E2E8F0);border-radius:8px;color:var(--color-text-desc,#64748B);font-size:14px;padding:1rem; }
.jp-modal { font-family:inherit; }
.jp-modal .modal-dialog { max-width:min(828px,calc(100vw - 1rem)); }
.jp-modal .modal-content { background:#fff;border:1px solid var(--color-border,#E2E8F0);border-radius:12px;box-shadow:0 18px 48px rgba(15,23,42,.2);overflow:hidden; }
.jp-modal .modal-header { align-items:flex-start;background:#fff;border:0;border-bottom:1px solid var(--color-border,#E2E8F0);color:var(--color-text,#1E293B);padding:14px 18px; }
.jp-modal .modal-footer { background:#fff;border:0;border-top:1px solid var(--color-border,#E2E8F0); }
.jp-modal .modal-title { color:var(--color-text,#1E293B);font-size:16px;font-weight:700; }
.jp-modal .modal-header .text-muted { color:var(--color-text-desc,#64748B)!important; }
.jp-modal .btn-close { filter:none; }
.jp-modal .modal-body { background:#fff;border-radius:0;color:var(--color-text,#1E293B);max-height:80vh;overflow-y:auto;padding:14px 18px; }
.jp-modal .btn { border-radius:8px; }
.jp-detail-section { background:#fff;border:1px solid var(--color-border,#E2E8F0);border-radius:8px;margin-bottom:12px;padding:14px; }
.jp-detail-section:last-child { margin-bottom:0; }
.jp-detail-section h3 { color:var(--primary,#004684);font-size:12px;font-weight:700;margin:0 0 10px; }
.jp-detail-grid { display:grid;gap:12px;grid-template-columns:repeat(2,minmax(0,1fr)); }
.jp-detail-field label { color:var(--color-text-desc,#64748B);display:block;font-size:12px;margin-bottom:4px; }
.jp-detail-field div { background:var(--bg-input,#F8FAFC);border:1px solid var(--color-border,#E2E8F0);border-radius:8px;color:var(--color-text,#1E293B);font-size:14px;line-height:1.45;min-height:36px;overflow-wrap:anywhere;padding:8px 12px; }
.jp-person { align-items:center;background:var(--bg-input,#F8FAFC);border:1px solid var(--color-border,#E2E8F0);border-radius:8px;display:flex;gap:10px;margin-bottom:8px;padding:10px 14px; }
.jp-person-self { background:#EAF3FD;border-color:#D7E8F8; }
.jp-person:last-child { margin-bottom:0; }
.jp-person-initial { align-items:center;background:var(--primary,#004684);border-radius:8px;color:#fff;display:inline-flex;flex:0 0 28px;font-size:12px;height:28px;justify-content:center; }
.jp-person-name { color:var(--color-text,#1E293B);font-size:14px;font-weight:600; }
.jp-person-meta { color:var(--color-text-desc,#64748B);font-size:12px;margin-top:2px; }
.jp-you-badge { background:var(--primary,#004684);border-radius:4px;color:#fff;font-size:9px;font-weight:700;padding:3px 6px; }
.jp-status { border-radius:8px;display:inline-block;font-size:12px;font-weight:600;padding:5px 12px; }
.jp-status.terjadwal,.jp-status.selesai { background:var(--color-secondary,#E8F1FA);color:var(--primary,#004684); }
.jp-status.dibatalkan { background:var(--bg-input,#F8FAFC);border:1px solid var(--danger,#DC3545);color:var(--danger,#DC3545); }
.jp-modal .btn-outline-primary { border-color:var(--primary,#004684);color:var(--primary,#004684); }
.jp-modal .btn-outline-primary:hover { background:var(--primary,#004684);color:#fff; }
.jp-page .btn-outline-primary { border-color:var(--primary,#004684);color:var(--primary,#004684); }
.jp-page .btn-outline-primary:hover { background:var(--primary,#004684);color:#fff; }
.jp-page .btn { border-radius:8px; }
@media (max-width: 900px) { .jp-layout { grid-template-columns: 1fr; } }
@media (max-width: 650px) {
    .jp-heading { flex-direction: column; }
    .jp-period { align-self: flex-start; }
    .jp-toolbar { align-items: flex-start; flex-direction: column; }
    .jp-stats { grid-template-columns: 1fr; gap: .65rem; }
    .jp-calendar-controls { justify-content:space-between;width:100%; }
    .jp-category-dropdown { flex:0 0 165px;width:165px; }
    .jp-day { min-height: 78px; padding: .25rem; }
    .jp-event { font-size: .65rem; padding: .25rem; }
    .jp-detail-grid { grid-template-columns: 1fr; }
}
</style>

<main class="jp-page">
    <div class="jp-heading">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Jadwal Sidang Penguji</h3>
            <p class="small m-0" style="color: var(--color-text-desc);">Agenda seminar proposal dan sidang skripsi yang menugaskan Anda sebagai penguji.</p>
        </div>
        <span class="jp-period"><?= $e($academicPeriodLabel) ?></span>
    </div>
    <div class="jp-toolbar">
        <div class="jp-today">
            <span class="jp-today-label">Hari Ini</span>
            <span><?= $e($hariIni) ?></span>
        </div>
    </div>

    <section class="jp-stats" aria-label="Ringkasan jadwal penguji">
        <div class="jp-card jp-stat">
            <div>
                <span>Agenda minggu ini</span>
                <strong><?= $e($stats['agenda_minggu_ini']) ?></strong>
                <span>Sidang yang menugaskan Anda sebagai penguji</span>
            </div>
            <div class="jp-stat-icon" aria-hidden="true"><i class="bi bi-calendar-event fs-5"></i></div>
        </div>
        <div class="jp-card jp-stat">
            <div>
                <span>Seminar proposal</span>
                <strong><?= $e($stats['seminar_proposal']) ?></strong>
                <span>Agenda minggu ini</span>
            </div>
            <div class="jp-stat-icon" aria-hidden="true"><i class="bi bi-easel fs-5"></i></div>
        </div>
        <div class="jp-card jp-stat">
            <div>
                <span>Sidang skripsi</span>
                <strong><?= $e($stats['sidang_skripsi']) ?></strong>
                <span>Agenda minggu ini</span>
            </div>
            <div class="jp-stat-icon" aria-hidden="true"><i class="bi bi-mortarboard fs-5"></i></div>
        </div>
    </section>

    <div class="jp-layout">
        <section class="jp-card jp-calendar-card" aria-label="Kalender sidang sebagai penguji">
            <div class="jp-calendar-head">
                <h2 class="jp-calendar-heading">Kalender Sidang</h2>
                <div class="jp-calendar-controls">
                    <div class="jp-calendar-title">
                        <a class="jp-month-nav" href="<?= $monthUrl($previousMonth) ?>" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
                        <strong><?= $e($monthLabel) ?></strong>
                        <a class="jp-month-nav" href="<?= $monthUrl($nextMonth) ?>" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
                    </div>
                    <div class="dropdown jp-category-dropdown">
                        <input type="hidden" id="jpCategoryFilter" value="all">
                        <button type="button" class="form-select jp-category-toggle" id="jpCategoryButton"
                                data-bs-toggle="dropdown" data-bs-auto-close="true" aria-expanded="false"
                                aria-controls="jpCategoryMenu">
                            <i class="bi bi-filter-left" aria-hidden="true"></i>
                            <span class="jp-category-label">Pilih Kategori</span>
                            <i class="bi bi-chevron-down" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu jp-category-menu" id="jpCategoryMenu" aria-labelledby="jpCategoryButton">
                            <li><h6 class="dropdown-header">CARI JADWAL BERDASARKAN</h6></li>
                            <li>
                                <button type="button" class="dropdown-item jp-category-option is-selected" data-value="all" aria-pressed="true">
                                    <span>Semua</span><i class="bi bi-check-lg" aria-hidden="true"></i>
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item jp-category-option" data-value="proposal" aria-pressed="false">
                                    <span>Seminar Proposal</span><i class="bi bi-check-lg" aria-hidden="true"></i>
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item jp-category-option" data-value="skripsi" aria-pressed="false">
                                    <span>Sidang Skripsi</span><i class="bi bi-check-lg" aria-hidden="true"></i>
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="jp-weekdays">
                <?php foreach ($weekdays as $weekday): ?><div><?= $e($weekday) ?></div><?php endforeach; ?>
            </div>
            <div class="jp-days">
                <?php foreach ($calendarDays as $day): ?>
                    <div class="jp-day <?= $day['is_current_month'] ? '' : 'outside' ?> <?= $day['is_today'] ? 'today' : '' ?>">
                        <span class="jp-day-number"><?= $e($day['day']) ?></span>
                        <?php foreach ($day['events'] as $event): ?>
                            <button type="button"
                                    class="jp-event jp-filter-item <?= $e($event['jenis_class']) ?>"
                                    data-stage="<?= $e($event['jenis_class']) ?>"
                                    data-bs-toggle="modal"
                                    data-bs-target="#sidangDetail<?= $e($event['id']) ?>"
                                    title="<?= $e($event['jenis_label'] . ' · ' . $event['jam_mulai'] . ' · ' . ($event['peserta'][0]['nama'] ?? '')) ?>">
                                <?= $e($event['jam_mulai']) ?> <?= $e($event['peserta'][0]['nama'] ?? $event['jenis_label']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="jp-legend">
                <span><i style="background:#00A6A6"></i>Seminar Proposal</span>
                <span><i style="background:#F59E0B"></i>Sidang Skripsi</span>
                <?php if (!$events): ?><span class="text-muted">Belum ada jadwal penguji pada bulan ini.</span><?php endif; ?>
            </div>
        </section>

        <aside class="jp-card jp-upcoming" aria-label="Jadwal terdekat">
            <h2>Jadwal Terdekat</h2>
            <?php if (!$upcoming): ?>
                <div class="jp-empty">Belum ada sidang mendatang yang ditugaskan kepada Anda.</div>
            <?php else: ?>
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="jp-upcoming-date mb-0"><?= $e($dateLabel($upcoming[0]['tanggal'])) ?></span>
                    <span class="jp-upcoming-count"><?= count($upcoming) ?> Agenda</span>
                </div>
                <?php foreach ($upcoming as $event): ?>
                    <article class="jp-upcoming-item jp-filter-item" data-stage="<?= $e($event['jenis_class']) ?>">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="jp-upcoming-time"><?= $e($event['jam_mulai']) ?>–<?= $e($event['jam_selesai']) ?></span>
                            <span class="badge jp-date"><?= $e($event['jenis_label']) ?></span>
                        </div>
                        <div class="jp-upcoming-name"><?= $e($event['peserta'][0]['nama'] ?? 'Peserta sidang') ?></div>
                        <?php if (!empty($event['peserta'][0])): ?>
                            <div class="jp-upcoming-meta">NIM: <?= $e($event['peserta'][0]['nim']) ?> · <?= $e($event['peserta'][0]['program_studi']) ?></div>
                        <?php endif; ?>
                        <div class="jp-upcoming-title"><?= $e($event['judul'] ?: 'Judul belum tersedia') ?></div>
                        <div class="jp-upcoming-meta"><?= $e($event['lokasi'] ?: 'Lokasi belum ditentukan') ?> · <?= $e($event['peran_label']) ?></div>
                        <button type="button" class="btn btn-sm btn-outline-primary mt-2" data-bs-toggle="modal" data-bs-target="#sidangDetail<?= $e($event['id']) ?>">
                            Lihat Detail
                        </button>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </aside>
    </div>
</main>

<?php foreach ($modalEvents as $event): ?>
    <div class="modal fade jp-modal" id="sidangDetail<?= $e($event['id']) ?>" tabindex="-1" aria-labelledby="sidangDetailLabel<?= $e($event['id']) ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title" id="sidangDetailLabel<?= $e($event['id']) ?>"><?= $e($event['jenis_label']) ?></h2>
                        <div class="text-muted small mt-1"><?= $e($dateLabel($event['tanggal'])) ?> · <?= $e($event['jam_mulai']) ?>–<?= $e($event['jam_selesai']) ?></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <section class="jp-detail-section">
                        <h3>INFORMASI SIDANG</h3>
                        <div class="jp-detail-grid">
                            <div class="jp-detail-field"><label>Peran Anda</label><div><?= $e($event['peran_label']) ?></div></div>
                            <div class="jp-detail-field"><label>Status</label><div><span class="jp-status <?= $e($event['status']) ?>"><?= $e($event['status_label']) ?></span></div></div>
                            <div class="jp-detail-field"><label>Lokasi</label><div><?= $e($event['lokasi']) ?></div></div>
                            <div class="jp-detail-field"><label>Judul</label><div><?= $e($event['judul'] ?: 'Judul belum tersedia') ?></div></div>
                            <?php if ($event['sub_judul'] !== ''): ?>
                                <div class="jp-detail-field" style="grid-column:1/-1;"><label>Subjudul</label><div><?= $e($event['sub_judul']) ?></div></div>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section class="jp-detail-section">
                        <h3>PESERTA SIDANG</h3>
                        <?php if (!$event['peserta']): ?>
                            <div class="text-muted small">Data peserta belum tersedia.</div>
                        <?php else: ?>
                            <?php foreach ($event['peserta'] as $participant): ?>
                                <?php $initials = implode('', array_map(fn($part) => mb_substr($part, 0, 1), array_slice(preg_split('/\s+/', trim($participant['nama'])), 0, 2))); ?>
                                <div class="jp-person">
                                    <span class="jp-person-initial"><?= $e(mb_strtoupper($initials)) ?></span>
                                    <div>
                                        <div class="jp-person-name"><?= $e($participant['nama']) ?></div>
                                        <div class="jp-person-meta">
                                            NIM <?= $e($participant['nim']) ?> · <?= $e($participant['program_studi']) ?> · <?= $e($participant['kelas'] ?: 'Kelas belum tersedia') ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </section>

                    <section class="jp-detail-section">
                        <h3>DEWAN PENGUJI &amp; PEMBIMBING</h3>
                        <?php if (!$event['dewan_penguji']): ?>
                            <div class="text-muted small">Data dewan penguji belum tersedia.</div>
                        <?php else: ?>
                            <?php foreach ($event['dewan_penguji'] as $examiner): ?>
                                <div class="jp-person <?= !empty($examiner['is_self']) ? 'jp-person-self' : '' ?>">
                                    <span class="jp-person-initial"><?= $e(mb_strtoupper(mb_substr($examiner['nama'], 0, 1))) ?></span>
                                    <div>
                                        <div class="jp-person-name"><?= $e($examiner['nama']) ?></div>
                                        <div class="jp-person-meta"><?= $e($examiner['peran']) ?></div>
                                    </div>
                                    <?php if (!empty($examiner['is_self'])): ?><span class="jp-you-badge">Anda</span><?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </section>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const categoryFilter = document.getElementById('jpCategoryFilter');
    if (!categoryFilter) return;

    const categoryOptions = document.querySelectorAll('.jp-category-option');
    const categoryLabel = document.querySelector('.jp-category-label');
    const applyCategoryFilter = function (category) {
        categoryFilter.value = category;
        categoryOptions.forEach(function (option) {
            const isSelected = option.dataset.value === category;
            option.classList.toggle('is-selected', isSelected);
            option.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            if (isSelected) categoryLabel.textContent = option.querySelector('span').textContent.trim();
        });

        document.querySelectorAll('.jp-filter-item[data-stage]').forEach(function (item) {
            item.classList.toggle('d-none', category !== 'all' && item.dataset.stage !== category);
        });
    };

    categoryOptions.forEach(function (option) {
        option.addEventListener('click', function () {
            applyCategoryFilter(option.dataset.value);
        });
    });
});
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

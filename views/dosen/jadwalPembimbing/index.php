<?php
$up = '../..';
$pageTitle = 'Jadwal Pembimbing';
$menuKey = $menuKey ?? 'dosen';
require_once __DIR__ . '/../../layout/header.php';

$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$oldSlots = $oldSlots ?? [];
$stats = $stats ?? ['total_slot' => 0, 'slot_tersedia' => 0, 'total_pemesanan' => 0];
$previousMonth = $previousMonth ?? date('Y-m');
$monthLabel = $monthLabel ?? date('F Y');
$nextMonth = $nextMonth ?? date('Y-m');
$calendarDays = $calendarDays ?? [];
$hariIni = $hariIni ?? date('d/m/Y');
$upcoming = $upcoming ?? [];
$minDate = $minDate ?? date('Y-m-d');
$modalSlots = $modalSlots ?? [];
$flash = $flash ?? null;
$academicPeriodLabel = $academicPeriodLabel ?? 'Periode akademik aktif belum ditetapkan';
$dateLabel = static function ($date) {
    $time = strtotime($date);
    return $time ? date('d/m/Y', $time) : (string) $date;
};
$dayNames = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$initialSlotsJson = json_encode(
    $oldSlots,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE
);
?>

<style>
    .jb-page { color:var(--color-text,#1E293B);width:100%;margin:0;padding:10px 4px 24px;font-family:inherit;font-size:14px; }
    .jb-heading { display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;margin-bottom:.75rem; }
    .jb-period { background:var(--color-secondary,#E8F1FA);border-radius:999px;color:var(--primary,#004684);font-size:0.8125rem;font-weight:500;padding:0.5rem 0.75rem;white-space:nowrap; }
    .jb-toolbar { display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1.25rem; }
    .jb-today { display:flex;align-items:center;gap:.55rem;color:var(--color-text,#1E293B);font-size:13px;font-weight:700; }
    .jb-today-label { background:var(--color-tertiary,#00A6A6);border-radius:7px;color:#fff;padding:6px 10px;white-space:nowrap; }
    .jb-stats { display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem;margin-bottom:1.25rem; }
    .jb-card { background:#fff;border:1px solid var(--color-border,#E2E8F0);border-radius:var(--radius-md,10px);box-shadow:var(--shadow-sm,0 1px 3px rgba(0,0,0,.05)); }
    .jb-stat { display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:1rem 1.15rem; }
    .jb-stat > div span { display:block;color:var(--color-text-desc,#64748B);font-size:12px; }
    .jb-stat > div span:first-child { color:var(--primary,#004684);font-weight:700;letter-spacing:.04em;text-transform:uppercase; }
    .jb-stat strong { display:block;color:var(--color-text,#1E293B);font-size:24px;line-height:1.2;margin:.25rem 0; }
    .jb-stat-icon { align-items:center;background:var(--color-secondary,#E8F1FA);border-radius:10px;color:var(--primary,#004684);display:inline-flex;flex:0 0 44px;height:44px;justify-content:center; }
    .jb-layout { display:grid;grid-template-columns:minmax(0,1.8fr) minmax(270px,.8fr);gap:1.1rem; }
    .jb-calendar { padding:1rem 1.15rem 1.2rem; }
    .jb-calendar-head { display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;margin-bottom:1rem; }
    .jb-calendar-head h2,.jb-upcoming h2 { color:var(--primary,#004684);font-size:18px;font-weight:700;margin:0; }
    .jb-calendar-controls { display:flex;align-items:center;flex-wrap:wrap;gap:.75rem;justify-content:flex-end; }
    .jb-month-control { display:flex;align-items:center;gap:.8rem; }
    .jb-month-control a { display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border:1px solid var(--color-border,#E2E8F0);border-radius:8px;color:var(--primary,#004684);background:var(--bg-input,#F8FAFC);text-decoration:none; }
    .jb-month-control strong { color:var(--color-text,#1E293B);min-width:130px;text-align:center; }
    .jb-weekdays,.jb-days { display:grid;grid-template-columns:repeat(7,minmax(0,1fr)); }
    .jb-weekdays div { text-align:center;color:var(--primary,#004684);font-size:12px;font-weight:700;padding:8px 0; }
    .jb-weekdays div:last-child { color:var(--danger,#DC3545); }
    .jb-day { min-height:112px;padding:.45rem;border-top:1px solid var(--color-border,#E2E8F0);border-right:1px solid var(--color-border,#E2E8F0);overflow:hidden; }
    .jb-day:nth-child(7n) { border-right:0; }
    .jb-day-number { display:flex;align-items:center;justify-content:center;width:27px;height:27px;border-radius:8px;color:var(--color-text,#1E293B);font-size:14px;margin-bottom:.3rem; }
    .jb-day.outside { background:var(--bg-input,#F8FAFC); }
    .jb-day.outside .jb-day-number { color:var(--color-text-desc,#64748B); }
    .jb-day:nth-child(7n):not(.outside):not(.today) .jb-day-number { color:var(--danger,#DC3545); }
    .jb-day.today .jb-day-number { background:var(--primary,#004684);color:#fff;font-weight:700; }
    .jb-event { display:block;width:100%;text-align:left;border:1px solid var(--color-secondary,#E8F1FA);border-left:3px solid var(--primary,#004684);border-radius:8px;padding:.32rem .4rem;margin:.22rem 0;background:var(--color-secondary,#E8F1FA);color:var(--primary,#004684);font-size:12px;line-height:1.25;cursor:pointer;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }
    .jb-event.proposal { border-left-color:var(--color-tertiary,#00A6A6);background:#E8F8F7;color:#087F8C; }
    .jb-event.skripsi { border-left-color:#F59E0B;background:#FFF7E8;color:#B45309; }
    .jb-event.penuh { border-color:var(--danger,#DC3545);background:var(--bg-input,#F8FAFC);color:var(--danger,#DC3545); }
    .jb-event.dibatalkan { border-color:var(--danger,#DC3545);background:var(--bg-input,#F8FAFC);color:var(--danger,#DC3545); }
    .jb-category-dropdown { max-width:100%;position:relative;width:165px; }
    .jb-category-toggle { align-items:center;background-color:#fff;background-image:none;border-color:var(--primary,#004684);border-radius:8px;color:var(--color-text,#1E293B);display:flex;font-size:12px;gap:.4rem;height:34px;min-height:34px;padding:.25rem .5rem;text-align:left;width:100%; }
    .jb-category-toggle:focus { border-color:var(--primary,#004684);box-shadow:0 0 0 .2rem rgba(0,70,132,.18); }
    .jb-category-toggle > i:first-child { color:var(--primary,#004684);font-size:14px; }
    .jb-category-toggle > i:last-child { color:var(--color-text,#1E293B);font-size:10px; }
    .jb-category-label { flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }
    .jb-category-menu { border:1px solid var(--color-border,#E2E8F0);border-radius:10px;box-shadow:0 12px 30px rgba(15,23,42,.16);margin-top:.35rem!important;max-width:calc(100vw - 24px);min-width:220px;overflow:hidden;padding:.4rem 0;width:100%; }
    .jb-category-menu .dropdown-header { color:var(--color-text-desc,#64748B);font-size:11px;font-weight:700;letter-spacing:.04em;padding:.5rem .75rem .6rem; }
    .jb-category-option { align-items:center;color:#334155;display:flex;font-size:12px;justify-content:space-between;padding:.6rem .75rem;white-space:normal; }
    .jb-category-option .bi-check-lg { color:var(--primary,#004684);font-size:15px;visibility:hidden; }
    .jb-category-option.is-selected { background:var(--color-secondary,#E8F1FA);color:var(--primary,#004684);font-weight:600; }
    .jb-category-option.is-selected .bi-check-lg { visibility:visible; }
    .jb-upcoming { padding:1rem; }
    .jb-overline { color:var(--color-text-desc,#64748B);font-size:12px;font-weight:700;margin-bottom:.25rem; }
    .jb-upcoming h2 { margin:0 0 .75rem; }
    .jb-upcoming-item { padding:.85rem 0;border-bottom:1px solid var(--color-border,#E2E8F0); }
    .jb-upcoming-item:last-child { border-bottom:0; }
    .jb-upcoming-item strong { display:block;color:var(--color-text,#1E293B);font-size:14px; }
    .jb-upcoming-item p { margin:.25rem 0;color:var(--color-text-desc,#64748B);font-size:12px; }
    .jb-upcoming-item button { margin-top:.4rem; }
    .jb-empty { padding:1rem;color:var(--color-text-desc,#64748B);background:var(--bg-input,#F8FAFC);border:1px solid var(--color-border,#E2E8F0);border-radius:8px;font-size:14px; }
    .jb-booking { border:1px solid #E8F1FA;border-radius:8px;padding:.75rem;margin:.5rem 0; }
    .jb-booking strong { display:block;font-size:14px; }
    .jb-booking small { color:#64748B;font-size:12px; }
    .jb-booking-stage { background:#E8F8F7;border-radius:5px;color:#087F8C;display:inline-block;font-size:9px;margin-bottom:5px;padding:3px 6px; }
    .jb-booking-stage.skripsi { background:#FFF7E8;color:#B45309; }
    .jb-modal .modal-dialog { max-width:min(620px,calc(100vw - 1rem)); }
    .jb-modal .modal-content { background:#fff;border:1px solid #E2E8F0;border-radius:12px;padding:0;box-shadow:0 18px 48px rgba(15,23,42,.2);overflow:hidden; }
    .jb-modal .modal-header { align-items:flex-start;background:#fff;border:0;border-bottom:1px solid #E8F1FA;color:#111827;gap:.8rem;padding:14px 18px; }
    .jb-modal .modal-title { color:#111827;font-size:16px;font-weight:700;margin:0 0 3px; }
    .jb-modal .modal-header .jb-muted { font-size:11px; }
    .jb-modal .btn-close { filter:none; }
    .jb-modal .modal-body { background:#fff;border-radius:0;color:#111827;padding:14px 18px; }
    .jb-modal .modal-footer { background:#fff;border:0;border-top:1px solid #E8F1FA;gap:.55rem;padding:10px 18px; }
    .jb-modal-title-icon { align-items:center;background:#EAF3FD;border-radius:9px;color:#004684;display:flex;flex:0 0 38px;height:38px;justify-content:center; }
    .jb-modal-grid { display:grid;grid-template-columns:minmax(200px,.85fr) minmax(0,1.15fr);gap:12px; }
    .jb-date-panel { border:1px solid #E8F1FA;border-radius:8px;padding:10px; }
    .jb-date-panel-title { color:#004684;font-size:11px;font-weight:700;line-height:1.4;margin-bottom:8px; }
    .jb-date-nav { align-items:center;display:flex;justify-content:space-between;margin-bottom:5px; }
    .jb-date-nav strong { color:#334155;font-size:11px; }
    .jb-date-nav button { background:transparent;border:0;color:#004684;padding:2px 5px; }
    .jb-date-nav button:disabled { color:#CBD5E1;cursor:not-allowed; }
    .jb-date-weekdays,.jb-date-grid { display:grid;grid-template-columns:repeat(7,minmax(0,1fr)); }
    .jb-date-weekday { color:#94A3B8;font-size:8px;font-weight:700;padding:4px 0;text-align:center;text-transform:uppercase; }
    .jb-date-cell { align-items:center;aspect-ratio:1;background:#fff;border:1px solid transparent;border-radius:5px;color:#334155;display:flex;font-size:10px;justify-content:center;margin:1px;padding:0; }
    .jb-date-cell.outside { color:#94A3B8; }
    .jb-date-cell.today { box-shadow:inset 0 0 0 1px #004684;color:#004684;font-weight:700; }
    .jb-date-cell.selected { background:#EAF3FD;border-color:#004684;color:#004684;font-weight:700; }
    .jb-date-cell:disabled { color:#CBD5E1;cursor:not-allowed; }
    .jb-date-cell.selected:disabled { background:#EAF3FD;color:#004684; }
    .jb-slot-panel h6,.jb-quota-title { color:#004684;font-size:11px;font-weight:700;letter-spacing:.035em;margin:0 0 8px; }
    .jb-slot-list { display:flex;flex-direction:column;gap:7px;max-height:230px;min-height:140px;overflow-y:auto;padding-right:2px; }
    .jb-slot-empty { align-items:center;background:#F8FAFC;border:1px dashed #CBD5E1;border-radius:8px;color:#64748B;display:flex;font-size:11px;justify-content:center;min-height:140px;padding:12px;text-align:center; }
    .jb-slot-card { background:#fff;border:1px solid #E8F1FA;border-radius:8px;padding:8px; }
    .jb-slot-card-head { align-items:center;display:flex;justify-content:space-between;margin-bottom:7px; }
    .jb-slot-card-head strong { color:#1E293B;font-size:11px; }
    .jb-slot-weekday { background:#EAF3FD;border-radius:5px;color:#004684;font-size:9px;font-weight:700;padding:3px 6px; }
    .jb-slot-remove { background:transparent;border:0;color:#94A3B8;font-size:13px;line-height:1;padding:2px 4px; }
    .jb-slot-time-grid { display:grid;grid-template-columns:1fr 1fr;gap:8px; }
    .jb-slot-card label { color:#64748B;display:block;font-size:9px;margin-bottom:3px; }
    .jb-slot-card .form-control { font-size:11px;min-height:30px;padding:4px 6px; }
    .jb-slot-location { margin-top:6px; }
    .jb-quota { align-items:center;border:1px solid #E8F1FA;border-radius:8px;display:flex;justify-content:space-between;margin-top:10px;padding:8px 10px; }
    .jb-quota-title { margin:0; }
    .jb-quota-note { color:#64748B;font-size:9px;margin-top:3px; }
    .jb-quota-control { align-items:center;display:flex;gap:8px; }
    .jb-quota-control button { align-items:center;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:6px;color:#004684;display:flex;height:28px;justify-content:center;width:28px; }
    .jb-quota-control output { color:#1E293B;font-size:11px;font-weight:700;min-width:20px;text-align:center; }
    .jb-form-error { color:#B91C1C;font-size:11px;margin-top:8px; }
    .jb-modal .btn-cancel { background:#fff;border:1px solid #FCA5A5;color:#DC2626; }
    .jb-modal .btn-cancel:hover { background:#FEF2F2;color:#B91C1C; }
    .jb-time-picker { background-color:#fff;cursor:text; }
    .jb-time-picker:focus { border-color:#004684!important;box-shadow:0 0 0 .18rem rgba(0,70,132,.12)!important; }
    .jb-time-picker-group .form-control { min-width:0; }
    .jb-time-picker-trigger { background:#fff;border:1px solid #E8F1FA;border-left:0;color:#004684; }
    .jb-time-picker-trigger:hover,.jb-time-picker-trigger:focus { background:#F8FAFC;border-color:#E8F1FA;color:#004684; }
    .jb-time-popover { align-items:flex-end;background:#fff;border:1px solid #DCE8F5;border-radius:10px;box-shadow:0 12px 30px rgba(15,23,42,.16);display:flex;gap:9px;padding:10px;position:fixed;z-index:1085; }
    .jb-time-popover-column { display:flex;flex:1;flex-direction:column;gap:5px;min-width:0; }
    .jb-time-popover-label { color:#64748B;font-size:10px;font-weight:600; }
    .jb-time-unit { display:grid;grid-template-columns:minmax(0,1fr) 28px;height:54px; }
    .jb-time-unit output { align-items:center;background:#F8FAFC;border:1px solid #E8F1FA;border-radius:8px 0 0 8px;color:#1E293B;display:flex;font-size:20px;font-weight:700;justify-content:center; }
    .jb-time-arrows { display:grid;grid-template-rows:1fr 1fr; }
    .jb-time-arrows button { align-items:center;background:#fff;border:1px solid #E8F1FA;color:#004684;display:flex;font-size:11px;justify-content:center;padding:0; }
    .jb-time-arrows button:first-child { border-radius:0 7px 0 0; }
    .jb-time-arrows button:last-child { border-radius:0 0 7px 0;border-top:0; }
    .jb-time-arrows button:hover { background:#EAF3FD; }
    .jb-time-separator { color:#004684;font-size:20px;font-weight:700;padding-bottom:15px; }
    .jb-modal { font-family:inherit; }
    .jb-modal .form-control,.jb-modal .form-select { border:1px solid var(--color-border,#E2E8F0);border-radius:8px;color:var(--color-text,#1E293B);font-family:inherit;font-size:14px; }
    .jb-modal .jb-slot-card .form-control { font-size:11px;min-height:30px;padding:4px 6px; }
    .jb-modal .input-group > .form-control { border-radius:8px 0 0 8px; }
    .jb-modal .input-group > .jb-time-picker-trigger { border-radius:0 8px 8px 0; }
    .jb-modal .btn { border-radius:8px; }
    .jb-page .btn-primary,.jb-modal .btn-primary { background:var(--primary,#004684);border-color:var(--primary,#004684);color:#fff; }
    .jb-page .btn-outline-primary { border-color:var(--primary,#004684);color:var(--primary,#004684); }
    .jb-page .btn-outline-primary:hover { background:var(--primary,#004684);color:#fff; }
    .jb-page .btn { border-radius:8px; }
    @media(max-width:900px) { .jb-layout { grid-template-columns:1fr; } }
    @media(max-width:650px) {
        .jb-stats { grid-template-columns:1fr;gap:.65rem; }
        .jb-day { min-height:78px;padding:.25rem; }
        .jb-event { font-size:.65rem;padding:.25rem; }
        .jb-heading { flex-direction:column; }
        .jb-period { align-self:flex-start; }
        .jb-toolbar { align-items:flex-start;flex-direction:column; }
        .jb-calendar-controls { width:100%;justify-content:space-between; }
        .jb-category-dropdown { flex:0 0 165px;width:165px; }
        .jb-modal-grid { grid-template-columns:1fr; }
        .jb-slot-list { max-height:190px; }
    }
</style>

<main class="jb-page">
    <div class="jb-heading">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Jadwal Pembimbing</h3>
            <p class="small m-0" style="color: var(--color-text-desc);">Atur slot bimbingan dan pantau mahasiswa yang telah memesan jadwal.</p>
        </div>
        <span class="jb-period"><?= $e($academicPeriodLabel) ?></span>
    </div>
    <div class="jb-toolbar">
        <div class="jb-today">
            <span class="jb-today-label">Hari Ini</span>
            <span><?= $e($hariIni) ?></span>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahJadwal">
            <i class="bi bi-plus-lg me-1"></i> Tambah Jadwal Bimbingan
        </button>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
            <?= $e($flash['message'] ?? '') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <div class="jb-stats">
        <div class="jb-card jb-stat">
            <div>
                <span>Jadwal Bimbingan Minggu Ini</span>
                <strong><?= (int) $stats['total_slot'] ?></strong>
                <span>Sesi bimbingan yang dijadwalkan minggu ini</span>
            </div>
            <div class="jb-stat-icon" aria-hidden="true"><i class="bi bi-calendar-event fs-5"></i></div>
        </div>
        <div class="jb-card jb-stat">
            <div>
                <span>Bimbingan Terjadwal</span>
                <strong><?= (int) $stats['total_pemesanan'] ?></strong>
                <span>Pemesanan mahasiswa pada minggu ini</span>
            </div>
            <div class="jb-stat-icon" aria-hidden="true"><i class="bi bi-people fs-5"></i></div>
        </div>
        <div class="jb-card jb-stat">
            <div>
                <span>Slot Bimbingan Terbuka</span>
                <strong><?= (int) $stats['slot_tersedia'] ?></strong>
                <span>Slot aktif yang masih memiliki kuota</span>
            </div>
            <div class="jb-stat-icon" aria-hidden="true"><i class="bi bi-calendar-check fs-5"></i></div>
        </div>
    </div>

    <div class="jb-layout">
        <section class="jb-card jb-calendar">
            <div class="jb-calendar-head">
                <h2>Kalender Bimbingan</h2>
                <div class="jb-calendar-controls">
                    <div class="jb-month-control">
                        <a href="<?= $e(BASE_URL . '/' . $slug . '?month=' . $previousMonth) ?>" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
                        <strong><?= $e($monthLabel) ?></strong>
                        <a href="<?= $e(BASE_URL . '/' . $slug . '?month=' . $nextMonth) ?>" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
                    </div>
                    <div class="dropdown jb-category-dropdown">
                        <input type="hidden" id="jbCategoryFilter" value="all">
                        <button type="button" class="form-select jb-category-toggle" id="jbCategoryButton"
                                data-bs-toggle="dropdown" data-bs-auto-close="true" aria-expanded="false"
                                aria-controls="jbCategoryMenu">
                            <i class="bi bi-filter-left" aria-hidden="true"></i>
                            <span class="jb-category-label">Pilih Kategori</span>
                            <i class="bi bi-chevron-down" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu jb-category-menu" id="jbCategoryMenu" aria-labelledby="jbCategoryButton">
                            <li><h6 class="dropdown-header">CARI JADWAL BERDASARKAN</h6></li>
                            <li>
                                <button type="button" class="dropdown-item jb-category-option is-selected" data-value="all" aria-pressed="true">
                                    <span>Semua</span><i class="bi bi-check-lg" aria-hidden="true"></i>
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item jb-category-option" data-value="proposal" aria-pressed="false">
                                    <span>Bimbingan Proposal</span><i class="bi bi-check-lg" aria-hidden="true"></i>
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item jb-category-option" data-value="skripsi" aria-pressed="false">
                                    <span>Bimbingan Skripsi</span><i class="bi bi-check-lg" aria-hidden="true"></i>
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="jb-weekdays">
                <?php foreach ($dayNames as $dayName): ?>
                    <div><?= $e($dayName) ?></div>
                <?php endforeach; ?>
            </div>
            <div class="jb-days">
                <?php foreach ($calendarDays as $day): ?>
                    <div class="jb-day <?= $day['is_current_month'] ? '' : 'outside' ?> <?= $day['is_today'] ? 'today' : '' ?>">
                        <div class="jb-day-number"><?= (int) $day['day'] ?></div>
                        <?php foreach ($day['slots'] as $slot): ?>
                            <?php
                            $bookings = array_values(array_filter(
                                $slot['pemesanan'],
                                static fn($booking) => !in_array($booking['status'], ['ditolak', 'dibatalkan'], true)
                            ));
                            ?>
                            <?php if ($bookings): ?>
                                <?php foreach ($bookings as $booking): ?>
                                    <button type="button"
                                        class="jb-event <?= $e($booking['tahap']) ?> <?= $e($slot['status_class']) ?>"
                                        data-stage="<?= $e($booking['tahap']) ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#detailSlot<?= (int) $slot['id'] ?>"
                                        title="<?= $e($slot['jam_mulai'] . ' - ' . $slot['jam_selesai'] . ' · ' . $booking['nama']) ?>">
                                        <?= $e($slot['jam_mulai']) ?> <?= $e($booking['nama']) ?>
                                    </button>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <button type="button"
                                    class="jb-event <?= $e($slot['status_class']) ?>"
                                    data-stage="all"
                                    data-bs-toggle="modal"
                                    data-bs-target="#detailSlot<?= (int) $slot['id'] ?>"
                                    title="<?= $e($slot['jam_mulai'] . ' - ' . $slot['jam_selesai']) ?>">
                                    <?= $e($slot['jam_mulai']) ?> · <?= (int) $slot['jumlah_terisi'] ?>/<?= (int) $slot['kuota'] ?>
                                </button>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <aside class="jb-card jb-upcoming">
            <h2>Jadwal Terdekat</h2>
            <?php if (!$upcoming): ?>
                <div class="jb-empty">Belum ada jadwal bimbingan mendatang.</div>
            <?php else: ?>
                <?php foreach ($upcoming as $slot): ?>
                    <div class="jb-upcoming-item">
                        <strong><?= $e($dateLabel($slot['tanggal'])) ?> · <?= $e($slot['jam_mulai']) ?>–<?= $e($slot['jam_selesai']) ?></strong>
                        <?php
                        $upcomingBookings = array_values(array_filter(
                            $slot['pemesanan'],
                            static fn($booking) => !in_array($booking['status'], ['ditolak', 'dibatalkan'], true)
                        ));
                        ?>
                        <?php if ($upcomingBookings): ?>
                            <?php foreach ($upcomingBookings as $booking): ?>
                                <div class="jb-booking">
                                    <span class="jb-booking-stage <?= $e($booking['tahap']) ?>"><?= $e($booking['tahap_label']) ?></span>
                                    <strong><?= $e($booking['nama']) ?></strong>
                                    <small>NIM: <?= $e($booking['nim']) ?> · <?= $e($booking['program_studi']) ?><?= $booking['kelas'] !== '' ? ' · ' . $e($booking['kelas']) : '' ?></small>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p><?= $e($slot['tempat'] ?: 'Lokasi belum ditentukan') ?></p>
                            <p><?= (int) $slot['jumlah_terisi'] ?> dari <?= (int) $slot['kuota'] ?> mahasiswa · <?= $e($slot['status_label']) ?></p>
                        <?php endif; ?>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#detailSlot<?= (int) $slot['id'] ?>">
                            Lihat detail
                        </button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </aside>
    </div>
</main>

<div class="modal fade jb-modal" id="modalTambahJadwal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/store') ?>" id="slotForm">
                <div class="modal-header">
                    <span class="jb-modal-title-icon"><i class="bi bi-calendar-plus fs-5"></i></span>
                    <div class="flex-grow-1">
                        <h5 class="modal-title">Buat Slot Bimbingan Baru</h5>
                        <div class="jb-muted">Tentukan tanggal, waktu, dan kuota mahasiswa untuk sesi bimbingan.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="jb-modal-grid">
                        <section class="jb-date-panel" aria-label="Pilih tanggal bimbingan">
                            <div class="jb-date-panel-title"><i class="bi bi-circle-fill me-1" style="font-size:7px;"></i>Pilih Tanggal Bimbingan yang Diinginkan</div>
                            <div class="jb-date-nav">
                                <button type="button" data-calendar-prev aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></button>
                                <strong id="slotCalendarMonth"></strong>
                                <button type="button" data-calendar-next aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></button>
                            </div>
                            <div class="jb-date-weekdays" aria-hidden="true">
                                <?php foreach (['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as $weekday): ?>
                                    <div class="jb-date-weekday"><?= $e($weekday) ?></div>
                                <?php endforeach; ?>
                            </div>
                            <div class="jb-date-grid" id="slotCalendarGrid" data-min-date="<?= $e($minDate) ?>"></div>
                        </section>
                        <section class="jb-slot-panel">
                            <h6>TANGGAL &amp; WAKTU BIMBINGAN (WIB)</h6>
                            <div id="slotRows" class="jb-slot-list" data-initial-slots="<?= $e($initialSlotsJson ?: '[]') ?>"></div>
                            <div class="jb-slot-empty" id="slotEmptyState">Pilih satu atau beberapa tanggal pada kalender untuk mengatur sesi.</div>
                        </section>
                    </div>
                    <section class="jb-quota">
                        <div>
                            <h6 class="jb-quota-title">KUOTA SLOT MAHASISWA</h6>
                            <div class="jb-quota-note">Maksimum per sesi: 8 orang</div>
                        </div>
                        <div class="jb-quota-control" aria-label="Kuota mahasiswa per sesi">
                            <button type="button" data-quota-change="-1" aria-label="Kurangi kuota"><i class="bi bi-dash"></i></button>
                            <output id="slotQuotaValue" aria-live="polite">4</output>
                            <button type="button" data-quota-change="1" aria-label="Tambah kuota"><i class="bi bi-plus"></i></button>
                        </div>
                    </section>
                    <div class="jb-form-error d-none" id="slotFormError" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-cancel px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-3">Simpan Jadwal Bimbingan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<template id="slotRowTemplate">
    <div class="jb-slot-card" data-slot-row>
        <input type="hidden" data-field="tanggal">
        <input type="hidden" data-field="kuota">
        <div class="jb-slot-card-head">
            <strong data-slot-date-label></strong>
            <div class="d-flex align-items-center gap-1">
                <span class="jb-slot-weekday" data-slot-weekday></span>
                <button type="button" class="jb-slot-remove" data-remove-slot aria-label="Hapus tanggal"><i class="bi bi-x-lg"></i></button>
            </div>
        </div>
        <div class="jb-slot-time-grid">
            <div>
                <label>Jam Mulai</label>
                <div class="input-group input-group-sm jb-time-picker-group">
                    <input type="text" class="form-control jb-time-picker" data-field="jam_mulai" placeholder="HH:MM" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" title="Gunakan format 24 jam, misalnya 09:00" aria-label="Jam mulai" autocomplete="off" required>
                    <button type="button" class="btn jb-time-picker-trigger" data-time-picker-open aria-label="Buka pemilih jam mulai" title="Pilih jam"><i class="bi bi-clock"></i></button>
                </div>
            </div>
            <div>
                <label>Jam Selesai</label>
                <div class="input-group input-group-sm jb-time-picker-group">
                    <input type="text" class="form-control jb-time-picker" data-field="jam_selesai" placeholder="HH:MM" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" title="Gunakan format 24 jam, misalnya 09:00" aria-label="Jam selesai" autocomplete="off" required>
                    <button type="button" class="btn jb-time-picker-trigger" data-time-picker-open aria-label="Buka pemilih jam selesai" title="Pilih jam"><i class="bi bi-clock"></i></button>
                </div>
            </div>
        </div>
        <div class="jb-slot-location">
            <label>Lokasi (opsional)</label>
            <input type="text" class="form-control" data-field="tempat" maxlength="150" placeholder="Ruang atau tautan daring">
        </div>
    </div>
</template>

<?php foreach ($modalSlots as $slot): ?>
    <div class="modal fade jb-modal" id="detailSlot<?= (int) $slot['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title jb-modal-title">Detail Jadwal Bimbingan</h5>
                        <div class="jb-muted"><?= $e($dateLabel($slot['tanggal'])) ?> · <?= $e($slot['jam_mulai']) ?>–<?= $e($slot['jam_selesai']) ?></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6"><strong>Lokasi</strong><div><?= $e($slot['tempat'] ?: 'Belum ditentukan') ?></div></div>
                        <div class="col-md-6"><strong>Status</strong><div><?= $e($slot['status_label']) ?></div></div>
                        <div class="col-md-6"><strong>Kuota</strong><div><?= (int) $slot['jumlah_terisi'] ?> terisi dari <?= (int) $slot['kuota'] ?> (sisa <?= (int) $slot['sisa_kuota'] ?>)</div></div>
                        <div class="col-md-6"><strong>Ringkasan tahap</strong><div>Proposal: <?= (int) $slot['jumlah_proposal'] ?> · Skripsi: <?= (int) $slot['jumlah_skripsi'] ?></div></div>
                    </div>
                    <h6 class="fw-bold">Mahasiswa terdaftar</h6>
                    <?php if (!$slot['pemesanan']): ?>
                        <div class="jb-empty">Belum ada mahasiswa yang memesan slot ini.</div>
                    <?php else: ?>
                        <?php foreach ($slot['pemesanan'] as $booking): ?>
                            <div class="jb-booking">
                                <strong><?= $e($booking['nama'] ?: 'Mahasiswa') ?> <span class="text-muted fw-normal">· <?= $e($booking['nim'] ?: '-') ?></span></strong>
                                <small><?= $e($booking['tahap_label']) ?> · <?= $e($booking['status_label']) ?></small>
                                <?php if (!empty($booking['program_studi']) || !empty($booking['kelas'])): ?>
                                    <div class="small text-muted"><?= $e($booking['program_studi'] ?? '') ?><?= !empty($booking['kelas']) ? ' · ' . $e($booking['kelas']) : '' ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button></div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('slotRows');
    const template = document.getElementById('slotRowTemplate');
    const calendarGrid = document.getElementById('slotCalendarGrid');
    const calendarMonth = document.getElementById('slotCalendarMonth');
    const previousMonthButton = document.querySelector('[data-calendar-prev]');
    const nextMonthButton = document.querySelector('[data-calendar-next]');
    const quotaValue = document.getElementById('slotQuotaValue');
    const emptyState = document.getElementById('slotEmptyState');
    const form = document.getElementById('slotForm');
    const formError = document.getElementById('slotFormError');
    if (!container || !template || !calendarGrid || !calendarMonth || !form) return;

    const minDate = calendarGrid.dataset.minDate;
    const selectedSlots = new Map();
    const initialSlots = JSON.parse(container.dataset.initialSlots || '[]');
    let quota = 4;
    let unassignedDraft = null;
    let calendarView;
    const weekdayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const monthNames = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    const parseDate = function (value) {
        const parts = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
        return parts ? new Date(Number(parts[1]), Number(parts[2]) - 1, Number(parts[3])) : null;
    };
    const dateKey = function (date) {
        return date.getFullYear() + '-'
            + String(date.getMonth() + 1).padStart(2, '0') + '-'
            + String(date.getDate()).padStart(2, '0');
    };
    const selectedDate = initialSlots.find(function (slot) {
        return parseDate(slot.tanggal) !== null;
    });
    const startDate = parseDate(selectedDate ? selectedDate.tanggal : minDate) || new Date();
    calendarView = new Date(startDate.getFullYear(), startDate.getMonth(), 1);
    if (initialSlots.length && initialSlots[0].kuota) {
        quota = Math.max(1, Math.min(8, Number(initialSlots[0].kuota) || 4));
    }
    initialSlots.forEach(function (slot) {
        if (parseDate(slot.tanggal)) {
            selectedSlots.set(slot.tanggal, {
                tanggal: slot.tanggal,
                jam_mulai: slot.jam_mulai || '10:00',
                jam_selesai: slot.jam_selesai || '12:00',
                tempat: slot.tempat || '',
                kuota: Math.max(1, Math.min(8, Number(slot.kuota) || quota)),
            });
        } else if (slot.jam_mulai || slot.jam_selesai || slot.tempat) {
            unassignedDraft = slot;
        }
    });

    let activeTimeInput = null;
    let timePickerPopover = null;
    let timePickerPointerHandler = null;
    let timePickerKeyHandler = null;
    let timePickerPositionHandler = null;

    const readTimeParts = function (input) {
        const match = input.value.match(/^([01]\d|2[0-3]):([0-5]\d)$/);
        if (match) return { hour: Number(match[1]), minute: Number(match[2]) };

        return { hour: input.dataset.field === 'jam_selesai' ? 12 : 10, minute: 0 };
    };

    const updateTimePickerDisplay = function () {
        if (!timePickerPopover || !activeTimeInput) return;
        const time = readTimeParts(activeTimeInput);
        timePickerPopover.querySelector('[data-time-value="hour"]').textContent = String(time.hour).padStart(2, '0');
        timePickerPopover.querySelector('[data-time-value="minute"]').textContent = String(time.minute).padStart(2, '0');
    };

    const positionTimePicker = function () {
        if (!timePickerPopover || !activeTimeInput) return;

        const rect = activeTimeInput.getBoundingClientRect();
        const width = Math.min(280, window.innerWidth - 16);
        timePickerPopover.style.width = width + 'px';
        const left = Math.min(Math.max(rect.left, 8), Math.max(8, window.innerWidth - width - 8));
        const top = rect.bottom + timePickerPopover.offsetHeight + 8 <= window.innerHeight
            ? rect.bottom + 8
            : Math.max(8, rect.top - timePickerPopover.offsetHeight - 8);
        timePickerPopover.style.left = left + 'px';
        timePickerPopover.style.top = top + 'px';
    };

    const closeTimePicker = function () {
        if (!timePickerPopover) return;
        document.removeEventListener('pointerdown', timePickerPointerHandler);
        document.removeEventListener('keydown', timePickerKeyHandler);
        document.removeEventListener('scroll', timePickerPositionHandler, true);
        window.removeEventListener('resize', timePickerPositionHandler);
        timePickerPopover.remove();
        timePickerPopover = null;
        activeTimeInput = null;
    };

    const openTimePicker = function (input) {
        if (activeTimeInput === input && timePickerPopover) {
            positionTimePicker();
            return;
        }

        closeTimePicker();
        activeTimeInput = input;
        timePickerPopover = document.createElement('div');
        timePickerPopover.className = 'jb-time-popover';
        timePickerPopover.setAttribute('role', 'dialog');
        timePickerPopover.setAttribute('aria-label', 'Pilih jam');
        timePickerPopover.innerHTML = `
            <div class="jb-time-popover-column">
                <span class="jb-time-popover-label">Jam</span>
                <div class="jb-time-unit">
                    <output data-time-value="hour" aria-live="polite"></output>
                    <span class="jb-time-arrows">
                        <button type="button" data-time-part="hour" data-time-delta="1" aria-label="Tambah satu jam"><i class="bi bi-chevron-up"></i></button>
                        <button type="button" data-time-part="hour" data-time-delta="-1" aria-label="Kurangi satu jam"><i class="bi bi-chevron-down"></i></button>
                    </span>
                </div>
            </div>
            <span class="jb-time-separator" aria-hidden="true">:</span>
            <div class="jb-time-popover-column">
                <span class="jb-time-popover-label">Menit</span>
                <div class="jb-time-unit">
                    <output data-time-value="minute" aria-live="polite"></output>
                    <span class="jb-time-arrows">
                        <button type="button" data-time-part="minute" data-time-delta="1" aria-label="Tambah satu menit"><i class="bi bi-chevron-up"></i></button>
                        <button type="button" data-time-part="minute" data-time-delta="-1" aria-label="Kurangi satu menit"><i class="bi bi-chevron-down"></i></button>
                    </span>
                </div>
            </div>`;
        document.body.appendChild(timePickerPopover);

        timePickerPopover.addEventListener('click', function (event) {
            const button = event.target.closest('[data-time-part]');
            if (!button || !activeTimeInput) return;
            event.preventDefault();

            const time = readTimeParts(activeTimeInput);
            const delta = Number(button.dataset.timeDelta);
            if (button.dataset.timePart === 'hour') {
                time.hour = (time.hour + delta + 24) % 24;
            } else {
                const minutesInDay = (time.hour * 60 + time.minute + delta + 1440) % 1440;
                time.hour = Math.floor(minutesInDay / 60);
                time.minute = minutesInDay % 60;
            }

            activeTimeInput.value = String(time.hour).padStart(2, '0')
                + ':' + String(time.minute).padStart(2, '0');
            activeTimeInput.dispatchEvent(new Event('input', { bubbles: true }));
            activeTimeInput.dispatchEvent(new Event('change', { bubbles: true }));
            updateTimePickerDisplay();
        });

        timePickerPointerHandler = function (event) {
            const target = event.target instanceof Element ? event.target : null;
            if (
                target
                && (timePickerPopover.contains(target)
                    || target === activeTimeInput
                    || target.closest('[data-time-picker-open]'))
            ) {
                return;
            }
            closeTimePicker();
        };
        timePickerKeyHandler = function (event) {
            if (event.key === 'Escape') closeTimePicker();
        };
        timePickerPositionHandler = positionTimePicker;
        document.addEventListener('pointerdown', timePickerPointerHandler);
        document.addEventListener('keydown', timePickerKeyHandler);
        document.addEventListener('scroll', timePickerPositionHandler, true);
        window.addEventListener('resize', timePickerPositionHandler);
        updateTimePickerDisplay();
        positionTimePicker();
    };

    const initializeTimePickers = function (scope) {
        scope.querySelectorAll('.jb-time-picker').forEach(function (input) {
            if (input.dataset.timePickerReady) return;
            input.dataset.timePickerReady = 'true';
            input.addEventListener('focus', function () {
                openTimePicker(input);
            });
            input.addEventListener('click', function () {
                openTimePicker(input);
            });
            input.addEventListener('input', function () {
                if (activeTimeInput === input) updateTimePickerDisplay();
            });
        });
    };

    const syncSlotsFromForm = function () {
        container.querySelectorAll('[data-slot-row]').forEach(function (row) {
            const fields = {};
            row.querySelectorAll('[data-field]').forEach(function (input) {
                fields[input.dataset.field] = input.value;
            });
            if (fields.tanggal) {
                selectedSlots.set(fields.tanggal, fields);
            }
        });
    };

    const updateNames = function () {
        container.querySelectorAll('[data-slot-row]').forEach(function (row, index) {
            row.querySelectorAll('[data-field]').forEach(function (input) {
                input.name = 'slots[' + index + '][' + input.dataset.field + ']';
            });
        });
    };

    const renderSlots = function () {
        closeTimePicker();
        container.replaceChildren();

        Array.from(selectedSlots.values())
            .sort(function (a, b) { return a.tanggal.localeCompare(b.tanggal); })
            .forEach(function (slot) {
                const row = template.content.firstElementChild.cloneNode(true);
                const date = parseDate(slot.tanggal);
                row.dataset.date = slot.tanggal;
                row.querySelector('[data-slot-date-label]').textContent = date
                    ? date.getDate() + ' ' + monthNames[date.getMonth()] + ' ' + date.getFullYear()
                    : slot.tanggal;
                row.querySelector('[data-slot-weekday]').textContent = date ? weekdayNames[date.getDay()] : '';
                row.querySelector('[data-field="tanggal"]').value = slot.tanggal;
                row.querySelector('[data-field="jam_mulai"]').value = slot.jam_mulai || '10:00';
                row.querySelector('[data-field="jam_selesai"]').value = slot.jam_selesai || '12:00';
                row.querySelector('[data-field="tempat"]').value = slot.tempat || '';
                row.querySelector('[data-field="kuota"]').value = String(quota);
                container.appendChild(row);
            });

        updateNames();
        initializeTimePickers(container);
        emptyState.classList.toggle('d-none', selectedSlots.size > 0);
    };

    const renderCalendar = function () {
        calendarMonth.textContent = monthNames[calendarView.getMonth()] + ' ' + calendarView.getFullYear();
        calendarGrid.replaceChildren();
        const firstDay = new Date(calendarView.getFullYear(), calendarView.getMonth(), 1);
        const calendarStart = new Date(
            firstDay.getFullYear(),
            firstDay.getMonth(),
            firstDay.getDate() - firstDay.getDay()
        );
        const minDateValue = parseDate(minDate);
        const fragment = document.createDocumentFragment();

        for (let index = 0; index < 42; index++) {
            const date = new Date(calendarStart.getFullYear(), calendarStart.getMonth(), calendarStart.getDate() + index);
            const key = dateKey(date);
            const cell = document.createElement('button');
            cell.type = 'button';
            cell.className = 'jb-date-cell';
            cell.textContent = String(date.getDate());
            cell.dataset.selectDate = key;
            cell.setAttribute('aria-label', weekdayNames[date.getDay()] + ', ' + date.getDate() + ' ' + monthNames[date.getMonth()]);
            cell.setAttribute('aria-pressed', selectedSlots.has(key) ? 'true' : 'false');
            if (date.getMonth() !== calendarView.getMonth()) cell.classList.add('outside');
            if (key === minDate) cell.classList.add('today');
            if (selectedSlots.has(key)) cell.classList.add('selected');
            if (minDateValue && date < minDateValue) cell.disabled = true;
            fragment.appendChild(cell);
        }

        calendarGrid.appendChild(fragment);
        const earliestMonth = new Date(minDateValue.getFullYear(), minDateValue.getMonth(), 1);
        previousMonthButton.disabled = calendarView <= earliestMonth;
    };

    const changeMonth = function (offset) {
        calendarView = new Date(calendarView.getFullYear(), calendarView.getMonth() + offset, 1);
        renderCalendar();
    };

    calendarGrid.addEventListener('click', function (event) {
        const button = event.target.closest('[data-select-date]');
        if (!button || button.disabled) return;

        syncSlotsFromForm();
        const key = button.dataset.selectDate;
        if (selectedSlots.has(key)) {
            selectedSlots.delete(key);
        } else {
            const draft = selectedSlots.size === 0 && unassignedDraft ? unassignedDraft : {};
            selectedSlots.set(key, {
                tanggal: key,
                jam_mulai: draft.jam_mulai || '10:00',
                jam_selesai: draft.jam_selesai || '12:00',
                tempat: draft.tempat || '',
                kuota: quota,
            });
            unassignedDraft = null;
            const date = parseDate(key);
            calendarView = new Date(date.getFullYear(), date.getMonth(), 1);
        }

        formError.classList.add('d-none');
        renderSlots();
        renderCalendar();
    });

    previousMonthButton.addEventListener('click', function () {
        if (!previousMonthButton.disabled) changeMonth(-1);
    });
    nextMonthButton.addEventListener('click', function () {
        changeMonth(1);
    });

    container.addEventListener('click', function (event) {
        const timePickerButton = event.target.closest('[data-time-picker-open]');
        if (timePickerButton) {
            const input = timePickerButton.closest('.jb-time-picker-group').querySelector('.jb-time-picker');
            input.focus();
            openTimePicker(input);
            return;
        }

        const removeButton = event.target.closest('[data-remove-slot]');
        if (removeButton) {
            syncSlotsFromForm();
            selectedSlots.delete(removeButton.closest('[data-slot-row]').dataset.date);
            renderSlots();
            renderCalendar();
        }
    });

    document.querySelectorAll('[data-quota-change]').forEach(function (button) {
        button.addEventListener('click', function () {
            syncSlotsFromForm();
            quota = Math.max(1, Math.min(8, quota + Number(button.dataset.quotaChange)));
            quotaValue.textContent = String(quota);
            selectedSlots.forEach(function (slot) { slot.kuota = quota; });
            container.querySelectorAll('[data-field="kuota"]').forEach(function (input) {
                input.value = String(quota);
            });
        });
    });

    form.addEventListener('submit', function (event) {
        syncSlotsFromForm();
        updateNames();
        if (selectedSlots.size === 0) {
            event.preventDefault();
            formError.textContent = 'Pilih setidaknya satu tanggal bimbingan.';
            formError.classList.remove('d-none');
        }
    });

    const categoryFilter = document.getElementById('jbCategoryFilter');
    if (categoryFilter) {
        const categoryOptions = document.querySelectorAll('.jb-category-option');
        const categoryLabel = document.querySelector('.jb-category-label');
        const applyCategoryFilter = function (category) {
            categoryFilter.value = category;
            categoryOptions.forEach(function (option) {
                const isSelected = option.dataset.value === category;
                option.classList.toggle('is-selected', isSelected);
                option.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
                if (isSelected) categoryLabel.textContent = option.querySelector('span').textContent.trim();
            });

            document.querySelectorAll('.jb-event[data-stage]').forEach(function (item) {
                item.classList.toggle('d-none', category !== 'all'
                    && item.dataset.stage !== 'all'
                    && item.dataset.stage !== category);
            });
        };

        categoryOptions.forEach(function (option) {
            option.addEventListener('click', function () {
                applyCategoryFilter(option.dataset.value);
            });
        });
    }

    quotaValue.textContent = String(quota);
    renderSlots();
    renderCalendar();

    <?php if ($flash && ($flash['type'] ?? '') === 'danger'): ?>
    const createModal = document.getElementById('modalTambahJadwal');
    if (createModal && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(createModal).show();
    }
    <?php endif; ?>
});
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

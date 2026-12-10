<?php
$up        = '../..';
$slug      = $slug ?? 'mahasiswa/jadwal';
$menuKey   = $menuKey ?? 'mahasiswa';
$pageTitle = 'Jadwal & Kalender Sidang / Bimbingan';

require_once __DIR__ . '/../../layout/header.php';

$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$hariIniLabel      = $hariIniLabel      ?? date('d M Y');
$monthLabel        = $monthLabel        ?? date('F Y');
$previousMonth     = $previousMonth     ?? date('Y-m');
$nextMonth         = $nextMonth         ?? date('Y-m');
$calendarDays      = $calendarDays      ?? [];
$bimbinganRoute    = $bimbinganRoute    ?? 'mahasiswa/bimbingan-proposal';
$upcomingBimbingan = $upcomingBimbingan ?? null;
$semproRangeLabel  = $semproRangeLabel  ?? null;
$kegiatanList      = $kegiatanList      ?? [];
$flash             = $flash             ?? null;

$dayHeaders = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
?>

<style>
    .mhs-jadwal-page {
        color: #0f172a;
        width: 100%;
    }
    .mj-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
    }
    .mj-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 310px;
        gap: 1.25rem;
        align-items: start;
    }
    @media (max-width: 1100px) {
        .mj-layout {
            grid-template-columns: 1fr;
        }
    }
    .mj-cal-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }
    .mj-month-nav {
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
    }
    .mj-month-nav a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        color: #004684;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }
    .mj-month-nav a:hover {
        background-color: #eef5fc;
    }
    .mj-month-title {
        font-size: 1.05rem;
        font-weight: 700;
        color: #0f172a;
        min-width: 120px;
        text-align: center;
    }
    .mj-legend {
        display: flex;
        flex-direction: column;
        gap: 0.2rem;
        font-size: 0.75rem;
    }
    .mj-legend-item {
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }
    .mj-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .mj-grid-wrap {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    .mj-weekdays,
    .mj-days {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
    }
    .mj-weekdays div {
        text-align: center;
        font-size: 0.78rem;
        font-weight: 600;
        color: #475569;
        padding: 0.65rem 0.25rem;
        border-bottom: 1px solid #e2e8f0;
        border-right: 1px solid #f1f5f9;
        background: #ffffff;
    }
    .mj-weekdays div:last-child {
        border-right: 0;
        color: #dc2626;
    }
    .mj-day {
        min-height: 92px;
        padding: 0.45rem;
        border-bottom: 1px solid #f1f5f9;
        border-right: 1px solid #f1f5f9;
        background: #ffffff;
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
        cursor: pointer;
        transition: background-color 0.12s ease;
    }
    .mj-day:hover {
        background-color: #f8fafc;
    }
    .mj-day:nth-child(7n) {
        border-right: 0;
    }
    .mj-day:nth-last-child(-n+7) {
        border-bottom: 0;
    }
    .mj-day.outside {
        background-color: #fcfdff;
    }
    .mj-day.today {
        border: 2px solid #004684 !important;
        background-color: #f8fbff;
    }
    .mj-day-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.25rem;
    }
    .mj-day-num {
        font-size: 0.8rem;
        font-weight: 600;
        color: #334155;
        line-height: 1;
    }
    .mj-day.outside .mj-day-num {
        color: #94a3b8;
        font-weight: 500;
    }
    .mj-day.sunday .mj-day-num {
        color: #dc2626;
    }
    .mj-day.outside.sunday .mj-day-num {
        color: #fca5a5;
    }
    .mj-day.today .mj-day-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background-color: #004684;
        color: #ffffff;
        font-weight: 700;
        font-size: 0.78rem;
    }
    .mj-today-tag {
        font-size: 0.625rem;
        font-weight: 700;
        color: #004684;
        letter-spacing: 0.03em;
    }
    .mj-pill {
        font-size: 0.6875rem;
        line-height: 1.25;
        padding: 0.25rem 0.4rem;
        border-radius: 5px;
        border-left: 3px solid #f59e0b;
        background-color: #fef3c7;
        color: #92400e;
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        word-break: break-word;
    }
    .mj-pill.type-selected {
        border-left-color: #00a6a6;
        background-color: #e0f7fa;
        color: #0f766e;
    }
    .mj-pill.type-sempro,
    .mj-pill.type-sidang {
        border-left-color: #004684;
        background-color: #e8f1fa;
        color: #004684;
    }
    .mj-pill.type-deadline {
        border-left-color: #f59e0b;
        background-color: #fef3c7;
        color: #92400e;
    }
    .mj-kegiatan-item {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.9rem 1rem;
        background: #ffffff;
    }
    .mj-kegiatan-date {
        background-color: #eef5fc;
        color: #004684;
        border-radius: 6px;
        padding: 0.35rem 0.6rem;
        font-size: 0.75rem;
        font-weight: 600;
        text-align: center;
    }
</style>

<div class="mhs-jadwal-page d-flex flex-column gap-3">

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Header -->
    <div>
        <h3 class="fw-bold mb-1" style="font-size: 1.5rem; color: #0f172a; letter-spacing: -0.01em;">
            Jadwal &amp; Kalender Sidang / Bimbingan
        </h3>
        <p class="text-muted mb-3" style="font-size: 0.875rem;">
            Agenda Sidang Skripsi, Seminar Proposal, dan Konsultasi Bimbingan Dosen
        </p>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="badge fw-semibold px-3 py-2 rounded-3"
                      style="background-color: #00a6a6; color: #ffffff; font-size: 0.8125rem;">
                    Hari Ini
                </span>
                <span class="fw-semibold text-dark" style="font-size: 0.9375rem;">
                    <?= $e($hariIniLabel) ?>
                </span>
            </div>

            <a href="<?= $e(BASE_URL . '/' . $bimbinganRoute) ?>"
               class="btn text-white fw-semibold px-3 py-2 rounded-3 d-inline-flex align-items-center gap-2"
               style="background-color: #003b73; font-size: 0.85rem;">
                <i class="bi bi-plus-lg"></i> Ajukan Jadwal Bimbingan
            </a>
        </div>
    </div>

    <!-- Main 2-column layout -->
    <div class="mj-layout mt-1">

        <!-- Left: Calendar Card -->
        <div class="mj-card p-3 p-md-4">
            <div class="mj-cal-head">
                <div class="mj-month-nav">
                    <a href="<?= $e(BASE_URL . '/' . $slug . '?month=' . urlencode($previousMonth)) ?>"
                       aria-label="Bulan Sebelumnya">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                    <span class="mj-month-title"><?= $e($monthLabel) ?></span>
                    <a href="<?= $e(BASE_URL . '/' . $slug . '?month=' . urlencode($nextMonth)) ?>"
                       aria-label="Bulan Berikutnya">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </div>

                <div class="mj-legend">
                    <div class="mj-legend-item">
                        <span class="mj-dot" style="background-color: #00a6a6;"></span>
                        <span class="fw-semibold" style="color: #00a6a6;">Bimbingan Terjadwal Berikutnya</span>
                        <span class="text-muted">
                            (<?= $e($upcomingBimbingan ?? 'Belum ada jadwal') ?>)
                        </span>
                    </div>
                    <div class="mj-legend-item">
                        <span class="mj-dot" style="background-color: #004684;"></span>
                        <span class="fw-semibold" style="color: #004684;">Seminar Proposal</span>
                        <span class="text-muted">
                            (<?= $e($semproRangeLabel ?? 'Belum dijadwalkan') ?>)
                        </span>
                    </div>
                </div>
            </div>

            <div class="mj-grid-wrap">
                <div class="mj-weekdays">
                    <?php foreach ($dayHeaders as $d): ?>
                        <div><?= $e($d) ?></div>
                    <?php endforeach; ?>
                </div>

                <div class="mj-days">
                    <?php foreach ($calendarDays as $cell): ?>
                        <?php
                            $classes = ['mj-day'];
                            if (!$cell['is_current_month']) {
                                $classes[] = 'outside';
                            }
                            if ($cell['is_today']) {
                                $classes[] = 'today';
                            }
                            if ((int) $cell['day_of_week'] === 7) {
                                $classes[] = 'sunday';
                            }
                            $dayLabel = $cell['is_first_of_month']
                                ? ($cell['day'] . ' ' . $cell['short_month'])
                                : $cell['day'];
                            $cellEvents = $cell['events'] ?? [];
                            $eventsJson = htmlspecialchars(
                                json_encode($cellEvents, JSON_UNESCAPED_UNICODE),
                                ENT_QUOTES,
                                'UTF-8'
                            );
                        ?>
                        <div class="<?= implode(' ', $classes) ?>"
                             data-date="<?= $e($cell['date']) ?>"
                             data-events="<?= $eventsJson ?>"
                             onclick="openDayEventsModal(this)">
                            <div class="mj-day-top">
                                <span class="mj-day-num"><?= $e($dayLabel) ?></span>
                                <?php if ($cell['is_today']): ?>
                                    <span class="mj-today-tag">HARI INI</span>
                                <?php endif; ?>
                            </div>

                            <?php foreach (array_slice($cellEvents, 0, 2) as $ev): ?>
                                <?php $evType = preg_replace('/[^a-z]/', '', strtolower((string) ($ev['type'] ?? 'deadline'))); ?>
                                <div class="mj-pill type-<?= $e($evType) ?>" title="<?= $e($ev['label'] ?? '') ?>">
                                    <?= $e($ev['label'] ?? '') ?>
                                </div>
                            <?php endforeach; ?>

                            <?php if (count($cellEvents) > 2): ?>
                                <div class="text-muted fw-semibold" style="font-size: 0.65rem;">
                                    +<?= count($cellEvents) - 2 ?> agenda lainnya
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Right: Jadwal Kegiatan Sidebar -->
        <div class="mj-card p-3 p-md-4">
            <h5 class="fw-bold text-uppercase mb-3"
                style="color: #004684; font-size: 0.9rem; letter-spacing: 0.04em;">
                JADWAL KEGIATAN
            </h5>

            <?php if (empty($kegiatanList)): ?>
                <div class="text-muted small py-3 text-center">
                    Belum ada jadwal kegiatan aktif.
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($kegiatanList as $keg): ?>
                        <div class="mj-kegiatan-item">
                            <div class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">
                                <?= $e($keg['nama'] ?? '-') ?>
                            </div>
                            <?php if (!empty($keg['deskripsi'])): ?>
                                <p class="text-muted mb-2" style="font-size: 0.78rem; line-height: 1.4;">
                                    <?= $e($keg['deskripsi']) ?>
                                </p>
                            <?php endif; ?>
                            <div class="mj-kegiatan-date">
                                <?= $e($keg['rentang_teks'] ?? '-') ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- Modal Detail Agenda Tanggal -->
<div class="modal fade" id="dayEventsModal" tabindex="-1" aria-labelledby="dayEventsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="dayEventsModalLabel" style="color: #004684;">
                    Agenda Tanggal
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-2" id="dayEventsModalBody"></div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
function openDayEventsModal(el) {
    const dateStr = el.getAttribute('data-date') || '';
    let events = [];
    try {
        events = JSON.parse(el.getAttribute('data-events') || '[]');
    } catch (e) {
        events = [];
    }

    if (!events.length) {
        return;
    }

    const titleEl = document.getElementById('dayEventsModalLabel');
    const bodyEl  = document.getElementById('dayEventsModalBody');

    const dateObj = new Date(dateStr + 'T00:00:00');
    const formatted = !isNaN(dateObj.getTime())
        ? dateObj.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
        : dateStr;

    titleEl.textContent = formatted;
    bodyEl.innerHTML = '';

    const list = document.createElement('div');
    list.className = 'd-flex flex-column gap-2 mt-2';

    events.forEach(function (ev) {
        const item = document.createElement('div');
        item.className = 'mj-pill type-' + String(ev.type || 'deadline').replace(/[^a-z]/gi, '').toLowerCase();
        item.style.webkitLineClamp = 'unset';
        item.style.display = 'block';
        item.style.padding = '0.6rem 0.75rem';
        item.style.fontSize = '0.85rem';
        item.textContent = ev.label || '-';
        list.appendChild(item);
    });

    bodyEl.appendChild(list);

    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('dayEventsModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

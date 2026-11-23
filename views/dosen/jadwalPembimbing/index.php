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
$dateLabel = static function ($date) {
    $time = strtotime($date);
    return $time ? date('d/m/Y', $time) : (string) $date;
};
$dayNames = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$formSlots = $oldSlots ?: [[
    'tanggal' => '',
    'jam_mulai' => '',
    'jam_selesai' => '',
    'tempat' => '',
    'kuota' => '4',
]];
?>

<style>
    @import url("https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css");
    @import url("https://fonts.googleapis.com/css2?family=Arimo:wght@400;500;600;700&display=swap");

    .main:has(.jb-page) { background:#F8FAFC; }
    .jb-page { color:#000;width:100%;margin:0;padding:10px 4px 24px;font-family:Arimo,sans-serif;font-size:14px; }
    .jb-heading { display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;margin-bottom:1.5rem; }
    .jb-heading h1 { color:#004684;font-size:24px;font-weight:700;margin:0 0 .35rem; }
    .jb-muted { color:#64748B;font-size:12px; }
    .jb-stats { display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem;margin-bottom:1.25rem; }
    .jb-card { background:#fff;border:1px solid #E8F1FA;border-radius:8px;box-shadow:0 1px 5px rgba(15,23,42,.04); }
    .jb-stat { padding:1rem 1.15rem; }
    .jb-stat span { display:block;color:#64748B;font-size:12px; }
    .jb-stat strong { display:block;color:#004684;font-size:24px;line-height:1.2;margin:.25rem 0; }
    .jb-layout { display:grid;grid-template-columns:minmax(0,1.8fr) minmax(270px,.8fr);gap:1.1rem; }
    .jb-calendar { padding:1rem 1.15rem 1.2rem; }
    .jb-calendar-head { display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem; }
    .jb-calendar-head h2,.jb-upcoming h2 { color:#004684;font-size:18px;font-weight:700;margin:0; }
    .jb-month-control { display:flex;align-items:center;gap:.8rem; }
    .jb-month-control a { display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border:1px solid #E8F1FA;border-radius:8px;color:#004684;background:#F8FAFC;text-decoration:none; }
    .jb-month-control strong { min-width:130px;text-align:center; }
    .jb-weekdays,.jb-days { display:grid;grid-template-columns:repeat(7,minmax(0,1fr)); }
    .jb-weekdays div { text-align:center;color:#004684;font-size:12px;font-weight:700;padding:8px 0; }
    .jb-day { min-height:112px;padding:.45rem;border-top:1px solid #E8F1FA;border-right:1px solid #E8F1FA;overflow:hidden; }
    .jb-day:nth-child(7n) { border-right:0; }
    .jb-day-number { display:flex;align-items:center;justify-content:center;width:27px;height:27px;border-radius:8px;font-size:14px;margin-bottom:.3rem; }
    .jb-day.outside .jb-day-number { color:#64748B; }
    .jb-day.today .jb-day-number { background:#004684;color:#fff;font-weight:700; }
    .jb-event { display:block;width:100%;text-align:left;border:1px solid #E8F1FA;border-left:3px solid #004684;border-radius:8px;padding:.32rem .4rem;margin:.22rem 0;background:#E8F1FA;color:#004684;font-size:12px;line-height:1.25;cursor:pointer;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }
    .jb-event.penuh { border-color:#DC3545;background:#F8FAFC;color:#DC3545; }
    .jb-event.dibatalkan { border-color:#DC3545;background:#F8FAFC;color:#DC3545; }
    .jb-upcoming { padding:1rem; }
    .jb-upcoming-item { padding:.85rem 0;border-bottom:1px solid #E8F1FA; }
    .jb-upcoming-item:last-child { border-bottom:0; }
    .jb-upcoming-item strong { display:block;font-size:14px; }
    .jb-upcoming-item p { margin:.25rem 0;color:#64748B;font-size:12px; }
    .jb-upcoming-item button { margin-top:.4rem; }
    .jb-empty { padding:1rem;color:#64748B;background:#F8FAFC;border:1px solid #E8F1FA;border-radius:8px;font-size:14px; }
    .jb-booking { border:1px solid #E8F1FA;border-radius:8px;padding:.75rem;margin:.5rem 0; }
    .jb-booking strong { display:block;font-size:14px; }
    .jb-booking small { color:#64748B;font-size:12px; }
    .jb-slot-row { display:grid;grid-template-columns:1.1fr 1fr 1fr 1.2fr .65fr auto;gap:.55rem;align-items:end;padding:.8rem;border:1px solid #E8F1FA;border-radius:8px;margin-bottom:.7rem; }
    .jb-slot-row label { display:block;font-size:12px;color:#64748B;margin-bottom:.25rem; }
    .jb-slot-row input { width:100%;min-width:0; }
    .jb-time-picker { background-color:#fff;cursor:text; }
    .jb-time-picker-group .form-control { min-width:0; }
    .jb-time-picker-trigger { background:#fff;border:1px solid #E8F1FA;border-left:0;color:#004684; }
    .jb-time-picker-trigger:hover,.jb-time-picker-trigger:focus { background:#F8FAFC;border-color:#E8F1FA;color:#004684; }
    .flatpickr-calendar { border:1px solid #E8F1FA;border-radius:8px;box-shadow:0 8px 24px rgba(15,23,42,.12);font-family:Arimo,sans-serif; }
    .flatpickr-calendar.noCalendar.hasTime { width:220px; }
    .flatpickr-time input,.flatpickr-time .flatpickr-time-separator { color:#000;font-size:14px;font-weight:600; }
    .flatpickr-time input:focus { background:#E8F1FA;border-radius:8px;box-shadow:none; }
    .flatpickr-time .numInputWrapper:hover { background:#F8FAFC; }
    .flatpickr-time .numInputWrapper span { opacity:1;width:22px; }
    .flatpickr-time .numInputWrapper span.arrowUp:after,
    .flatpickr-time .numInputWrapper span.arrowDown:after { left:8px; }
    .flatpickr-time .numInputWrapper span.arrowUp:after { border-bottom-color:#004684; }
    .flatpickr-time .numInputWrapper span.arrowDown:after { border-top-color:#004684; }
    .jb-modal { font-family:Arimo,sans-serif; }
    .jb-modal .modal-dialog { max-width:min(828px,calc(100vw - 1rem)); }
    .jb-modal .modal-content { background:#004684;border:0;border-radius:8px;padding:8px; }
    .jb-modal .modal-header,.jb-modal .modal-footer { background:#004684;border:0;color:#fff; }
    .jb-modal .modal-title,.jb-modal .modal-header .jb-muted { color:#fff; }
    .jb-modal .btn-close { filter:brightness(0) invert(1); }
    .jb-modal .modal-body { background:#fff;border-radius:8px;color:#000;padding:1.5rem; }
    .jb-modal-title { color:#fff;font-size:18px;font-weight:700; }
    .jb-modal .form-control,.jb-modal .form-select { border:1px solid #E8F1FA;border-radius:8px;color:#000;font-family:Arimo,sans-serif;font-size:14px; }
    .jb-modal .input-group > .form-control { border-radius:8px 0 0 8px; }
    .jb-modal .input-group > .jb-time-picker-trigger { border-radius:0 8px 8px 0; }
    .jb-modal .btn { border-radius:8px; }
    .jb-page .btn-primary,.jb-modal .btn-primary { background:#004684;border-color:#004684;color:#fff; }
    .jb-page .btn-outline-primary { border-color:#004684;color:#004684; }
    .jb-page .btn-outline-primary:hover { background:#004684;color:#fff; }
    .jb-page .btn { border-radius:8px; }
    @media(max-width:900px) { .jb-layout { grid-template-columns:1fr; } }
    @media(max-width:650px) {
        .jb-stats { grid-template-columns:1fr;gap:.65rem; }
        .jb-day { min-height:78px;padding:.25rem; }
        .jb-event { font-size:.65rem;padding:.25rem; }
        .jb-slot-row { grid-template-columns:1fr 1fr; }
        .jb-heading { flex-direction:column; }
    }
</style>

<main class="jb-page">
    <div class="jb-heading">
        <div>
            <h1>Jadwal Pembimbing</h1>
            <div class="jb-muted">Atur slot bimbingan dan lihat mahasiswa yang telah memesan jadwal.</div>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahJadwal">
            <i class="bi bi-plus-lg me-1"></i> Tambah Jadwal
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
            <span>Slot minggu ini</span>
            <strong><?= (int) $stats['total_slot'] ?></strong>
            <span>Slot bimbingan yang dijadwalkan</span>
        </div>
        <div class="jb-card jb-stat">
            <span>Pemesanan minggu ini</span>
            <strong><?= (int) $stats['total_pemesanan'] ?></strong>
            <span>Mahasiswa terdaftar pada slot bimbingan</span>
        </div>
        <div class="jb-card jb-stat">
            <span>Slot masih tersedia</span>
            <strong><?= (int) $stats['slot_tersedia'] ?></strong>
            <span>Slot aktif yang masih memiliki kuota</span>
        </div>
    </div>

    <div class="jb-layout">
        <section class="jb-card jb-calendar">
            <div class="jb-calendar-head">
                <h2>Kalender Jadwal</h2>
                <div class="jb-month-control">
                    <a href="<?= $e(BASE_URL . '/' . $slug . '?month=' . $previousMonth) ?>" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
                    <strong><?= $e($monthLabel) ?></strong>
                    <a href="<?= $e(BASE_URL . '/' . $slug . '?month=' . $nextMonth) ?>" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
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
                            <button type="button"
                                class="jb-event <?= $e($slot['status_class']) ?>"
                                data-bs-toggle="modal"
                                data-bs-target="#detailSlot<?= (int) $slot['id'] ?>"
                                title="<?= $e($slot['jam_mulai'] . ' - ' . $slot['jam_selesai']) ?>">
                                <?= $e($slot['jam_mulai']) ?> · <?= (int) $slot['jumlah_terisi'] ?>/<?= (int) $slot['kuota'] ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <aside class="jb-card jb-upcoming">
            <h2>Jadwal Terdekat</h2>
            <div class="jb-muted mb-2"><?= $e($hariIni) ?></div>
            <?php if (!$upcoming): ?>
                <div class="jb-empty">Belum ada jadwal bimbingan mendatang.</div>
            <?php else: ?>
                <?php foreach ($upcoming as $slot): ?>
                    <div class="jb-upcoming-item">
                        <strong><?= $e($dateLabel($slot['tanggal'])) ?> · <?= $e($slot['jam_mulai']) ?>–<?= $e($slot['jam_selesai']) ?></strong>
                        <p><?= $e($slot['tempat'] ?: 'Lokasi belum ditentukan') ?></p>
                        <p><?= (int) $slot['jumlah_terisi'] ?> dari <?= (int) $slot['kuota'] ?> mahasiswa · <?= $e($slot['status_label']) ?></p>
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
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/store') ?>">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title jb-modal-title">Tambah Jadwal Bimbingan</h5>
                        <div class="jb-muted">Masukkan tanggal, waktu, lokasi, dan kuota untuk membuat slot bimbingan.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="slotRows">
                        <?php foreach ($formSlots as $index => $slot): ?>
                            <div class="jb-slot-row" data-slot-row>
                                <div>
                                    <label>Tanggal</label>
                                    <input type="date" class="form-control form-control-sm" data-field="tanggal" name="slots[<?= (int) $index ?>][tanggal]" min="<?= $e($minDate) ?>" value="<?= $e($slot['tanggal'] ?? '') ?>" required>
                                </div>
                                <div>
                                    <label>Jam mulai</label>
                                    <div class="input-group input-group-sm jb-time-picker-group">
                                        <input type="text" class="form-control jb-time-picker" data-field="jam_mulai" name="slots[<?= (int) $index ?>][jam_mulai]" value="<?= $e($slot['jam_mulai'] ?? '') ?>" placeholder="HH:MM" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" title="Gunakan format 24 jam, misalnya 09:00" aria-label="Jam mulai" autocomplete="off" required>
                                        <button type="button" class="btn jb-time-picker-trigger" data-time-picker-open aria-label="Buka pemilih jam mulai" title="Pilih jam"><i class="bi bi-clock"></i></button>
                                    </div>
                                </div>
                                <div>
                                    <label>Jam selesai</label>
                                    <div class="input-group input-group-sm jb-time-picker-group">
                                        <input type="text" class="form-control jb-time-picker" data-field="jam_selesai" name="slots[<?= (int) $index ?>][jam_selesai]" value="<?= $e($slot['jam_selesai'] ?? '') ?>" placeholder="HH:MM" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" title="Gunakan format 24 jam, misalnya 09:00" aria-label="Jam selesai" autocomplete="off" required>
                                        <button type="button" class="btn jb-time-picker-trigger" data-time-picker-open aria-label="Buka pemilih jam selesai" title="Pilih jam"><i class="bi bi-clock"></i></button>
                                    </div>
                                </div>
                                <div>
                                    <label>Lokasi (opsional)</label>
                                    <input type="text" class="form-control form-control-sm" data-field="tempat" name="slots[<?= (int) $index ?>][tempat]" maxlength="150" value="<?= $e($slot['tempat'] ?? '') ?>" placeholder="Ruang atau tautan daring">
                                </div>
                                <div>
                                    <label>Kuota</label>
                                    <input type="number" class="form-control form-control-sm" data-field="kuota" name="slots[<?= (int) $index ?>][kuota]" min="1" max="8" value="<?= $e($slot['kuota'] ?? '4') ?>" required>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-remove-slot aria-label="Hapus slot"><i class="bi bi-trash"></i></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="addSlotRow"><i class="bi bi-plus-lg me-1"></i> Tambah slot</button>
                    <div class="jb-muted mt-2">Jadwal pada dosen yang sama tidak boleh bertumpang tindih. Semua slot disimpan sekaligus.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<template id="slotRowTemplate">
    <div class="jb-slot-row" data-slot-row>
        <div>
            <label>Tanggal</label>
            <input type="date" class="form-control form-control-sm" data-field="tanggal" min="<?= $e($minDate) ?>" required>
        </div>
        <div>
            <label>Jam mulai</label>
            <div class="input-group input-group-sm jb-time-picker-group">
                <input type="text" class="form-control jb-time-picker" data-field="jam_mulai" placeholder="HH:MM" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" title="Gunakan format 24 jam, misalnya 09:00" aria-label="Jam mulai" autocomplete="off" required>
                <button type="button" class="btn jb-time-picker-trigger" data-time-picker-open aria-label="Buka pemilih jam mulai" title="Pilih jam"><i class="bi bi-clock"></i></button>
            </div>
        </div>
        <div>
            <label>Jam selesai</label>
            <div class="input-group input-group-sm jb-time-picker-group">
                <input type="text" class="form-control jb-time-picker" data-field="jam_selesai" placeholder="HH:MM" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" title="Gunakan format 24 jam, misalnya 09:00" aria-label="Jam selesai" autocomplete="off" required>
                <button type="button" class="btn jb-time-picker-trigger" data-time-picker-open aria-label="Buka pemilih jam selesai" title="Pilih jam"><i class="bi bi-clock"></i></button>
            </div>
        </div>
        <div>
            <label>Lokasi (opsional)</label>
            <input type="text" class="form-control form-control-sm" data-field="tempat" maxlength="150" placeholder="Ruang atau tautan daring">
        </div>
        <div>
            <label>Kuota</label>
            <input type="number" class="form-control form-control-sm" data-field="kuota" min="1" max="8" value="4" required>
        </div>
        <button type="button" class="btn btn-sm btn-outline-danger" data-remove-slot aria-label="Hapus slot"><i class="bi bi-trash"></i></button>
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

<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('slotRows');
    const template = document.getElementById('slotRowTemplate');
    const addButton = document.getElementById('addSlotRow');
    if (!container || !template || !addButton) return;

    const initializeTimePickers = function (scope) {
        scope.querySelectorAll('.jb-time-picker').forEach(function (input) {
            if (input._flatpickr) return;
            if (typeof window.flatpickr === 'function') {
                let wasEmptyOnOpen = false;
                let changedWhileOpen = false;
                window.flatpickr(input, {
                    allowInput: true,
                    dateFormat: 'H:i',
                    disableMobile: true,
                    enableTime: true,
                    minuteIncrement: 1,
                    noCalendar: true,
                    time_24hr: true,
                    onOpen: function (_, __, instance) {
                        wasEmptyOnOpen = instance.input.value === '';
                        changedWhileOpen = false;
                        if (wasEmptyOnOpen) {
                            window.setTimeout(function () {
                                if (!changedWhileOpen) instance.input.value = '';
                            }, 100);
                        }
                    },
                    onChange: function () {
                        changedWhileOpen = true;
                    },
                    onReady: function (_, __, instance) {
                        instance.hourElement.setAttribute('aria-label', 'Jam');
                        instance.minuteElement.setAttribute('aria-label', 'Menit');
                    },
                    onClose: function (_, __, instance) {
                        if (wasEmptyOnOpen && !changedWhileOpen) instance.input.value = '';
                    },
                });
                return;
            }

            console.error('Time picker gagal dimuat; menggunakan input waktu bawaan browser.');
            input.type = 'time';
        });
    };

    const updateNames = function () {
        const rows = container.querySelectorAll('[data-slot-row]');
        rows.forEach(function (row, index) {
            row.querySelectorAll('[data-field]').forEach(function (input) {
                input.name = 'slots[' + index + '][' + input.dataset.field + ']';
            });
            const remove = row.querySelector('[data-remove-slot]');
            remove.disabled = rows.length === 1;
        });
    };

    addButton.addEventListener('click', function () {
        container.appendChild(template.content.cloneNode(true));
        updateNames();
        initializeTimePickers(container.lastElementChild);
    });

    container.addEventListener('click', function (event) {
        const timePickerButton = event.target.closest('[data-time-picker-open]');
        if (timePickerButton) {
            const input = timePickerButton.closest('.jb-time-picker-group').querySelector('.jb-time-picker');
            if (input._flatpickr) {
                input._flatpickr.open();
            } else {
                input.focus();
                if (typeof input.showPicker === 'function') {
                    input.showPicker();
                }
            }
            return;
        }

        const button = event.target.closest('[data-remove-slot]');
        if (button && container.querySelectorAll('[data-slot-row]').length > 1) {
            button.closest('[data-slot-row]').remove();
            updateNames();
        }
    });

    updateNames();
    initializeTimePickers(container);

    <?php if ($flash && ($flash['type'] ?? '') === 'danger'): ?>
    const createModal = document.getElementById('modalTambahJadwal');
    if (createModal && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(createModal).show();
    }
    <?php endif; ?>
});
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

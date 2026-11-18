<?php
// ====================================================================
// PENGATURAN HALAMAN INI -- ubah 3 baris pertama sesuai halamanmu
// ====================================================================
$routeSlug   = $routeSlug ?? ($pageConfig['route'] ?? 'bimbingan-proposal');
$slug        = $slug ?? 'dosen/' . $routeSlug;
$modalName   = 'Bimbingan';
$up          = '../..';              // views/dosen/bimbinganProposal/ -> views/

// Pengaturan layout opsional
$menuKey     = $menuKey ?? 'dosen';    // memastikan menu dosen aktif pada sidebar
$breadcrumb  = $breadcrumb ?? null;    // level tambahan jika ada

// ====================================================================
// KONFIGURASI HALAMAN -- ubah untuk tiap halaman
// ====================================================================
$pageTitle   = $pageTitle ?? ($pageConfig['title'] ?? 'Bimbingan Proposal');
$pageLabel   = $pageLabel ?? ($pageConfig['label'] ?? 'Proposal');
$itemLabel   = 'Mahasiswa';

// ====================================================================
// DATA DARI CONTROLLER (semua punya nilai bawaan yang aman)
// ====================================================================
$flash       = $flash ?? null;
if (!empty($message) && empty($flash)) {
    $flash = ['type' => 'success', 'message' => $message];
}

$students    = $students ?? [];
$dataList    = $dataList ?? $students;
$search      = $search   ?? '';
$sort        = $sort     ?? '';
$jadwalTerdekat = $jadwalTerdekat ?? [
    'tanggal'     => 'Selasa, 17 Februari 2026',
    'tanggal_iso' => '2026-02-17',
    'jam_mulai'   => '10:00',
    'jam_selesai' => '15:00',
    'mahasiswa'   => [],
];

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/' . $up . '/layout/header.php';

$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}

$monthStart = new DateTimeImmutable('2026-02-01');
$calendarStart = $monthStart->modify('-' . ((int) $monthStart->format('N') - 1) . ' days');
$weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
$monthNames = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
?>

<style>
.bp-page { max-width: 1440px; margin: 0 auto; padding: 10px 4px 24px; }
.bp-title { color: #0d1b2a; font-size: 1.55rem; font-weight: 700; margin: 0 0 2px; }
.bp-subtitle { color: #718096; font-size: .82rem; margin: 0; }
.bp-card { background: #fff; border: 1px solid #e6edf5; border-radius: 10px; box-shadow: 0 1px 5px rgba(15, 23, 42, .04); }
.bp-toolbar { display: flex; align-items: center; gap: 12px; padding: 17px 18px 13px; }
.bp-search { position: relative; flex: 1; min-width: 170px; }
.bp-search i { position: absolute; top: 50%; left: 12px; color: #8292a7; transform: translateY(-50%); }
.bp-search input { width: 100%; height: 38px; border: 1px solid #dfe8f2; border-radius: 7px; padding: 7px 12px 7px 35px; font-size: .8rem; }
.bp-search input:focus { border-color: #0b5596; outline: 2px solid rgba(11, 85, 150, .1); }
.bp-sort { height: 38px; width: 164px; border: 1px solid #0b5596; border-radius: 7px; padding: 6px 11px; color: #334155; font-size: .8rem; }
.bp-table-wrap { overflow-x: auto; padding: 0 18px; }
.bp-table { width: 100%; min-width: 620px; border-collapse: collapse; }
.bp-table th { background: #eaf3fb; color: #07508f; font-size: .66rem; font-weight: 700; letter-spacing: .035em; padding: 10px 13px; text-align: left; white-space: nowrap; }
.bp-table td { border-bottom: 1px solid #edf1f5; color: #18212b; font-size: .75rem; padding: 10px 13px; vertical-align: middle; }
.bp-table tbody tr:last-child td { border-bottom: 0; }
.bp-student-name { font-weight: 700; margin-bottom: 2px; }
.bp-student-nim { color: #7b8da4; font-size: .66rem; }
.bp-thesis { display: block; max-width: 195px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.bp-logbook-link { background: #07508f; border: 0; border-radius: 7px; color: #fff; font-size: .68rem; font-weight: 600; padding: 6px 11px; white-space: nowrap; }
.bp-logbook-link:hover { background: #003d73; color: #fff; }
.bp-table-footer { align-items: center; border-top: 1px solid #edf1f5; color: #64748b; display: flex; font-size: .67rem; justify-content: space-between; padding: 10px 18px 13px; }
.bp-pagination { display: flex; gap: 4px; }
.bp-pagination span, .bp-pagination a { background: #fff; border: 1px solid #e2e8f0; border-radius: 5px; color: #334155; padding: 4px 8px; text-decoration: none; }
.bp-pagination .current { background: #07508f; border-color: #07508f; color: #fff; }
.bp-section-title { color: #07508f; font-size: 1rem; font-weight: 700; margin: 9px 0 10px; }
.bp-lower { display: grid; gap: 14px; grid-template-columns: minmax(0, 1fr) 270px; }
.bp-calendar-card { padding: 14px 16px 16px; }
.bp-calendar-heading { align-items: center; display: flex; gap: 12px; justify-content: center; margin: 0 auto 13px; }
.bp-calendar-heading h3 { color: #202a3a; font-size: .9rem; font-weight: 700; margin: 0; min-width: 130px; text-align: center; }
.bp-month-nav { background: transparent; border: 0; color: #07508f; font-size: 1.1rem; padding: 2px 6px; }
.bp-calendar { border: 1px solid #e5ebf2; border-radius: 8px; overflow: hidden; }
.bp-weekdays, .bp-calendar-days { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); }
.bp-weekdays { background: #f8fafc; }
.bp-weekdays div { border-bottom: 1px solid #e5ebf2; color: #64748b; font-size: .62rem; font-weight: 600; padding: 7px 4px; text-align: center; }
.bp-weekdays div:last-child { color: #ef4444; }
.bp-day { border-right: 1px solid #e5ebf2; border-bottom: 1px solid #e5ebf2; color: #334155; font-size: .63rem; min-height: 57px; padding: 5px 5px 3px; }
.bp-day:nth-child(7n) { border-right: 0; }
.bp-day.outside { background: #f8fafc; color: #a7b3c2; }
.bp-day-number { display: inline-flex; height: 17px; justify-content: center; width: 17px; }
.bp-day.sunday .bp-day-number { color: #ef4444; }
.bp-event { background: #e8fbf6; border-left: 2px solid #0d9b82; border-radius: 3px; color: #087c6b; display: block; font-size: .56rem; margin-top: 5px; max-width: 100%; overflow: hidden; padding: 2px 3px; text-align: left; text-overflow: ellipsis; white-space: nowrap; }
.bp-upcoming { padding: 14px 13px; }
.bp-eyebrow { color: #8292a7; font-size: .62rem; font-weight: 700; letter-spacing: .04em; }
.bp-upcoming h3 { color: #334155; font-size: .8rem; font-weight: 700; margin: 3px 0 9px; }
.bp-time-range { align-items: center; border-bottom: 1px solid #edf1f5; display: flex; gap: 8px; justify-content: space-between; padding-bottom: 10px; }
.bp-time-range span { border: 1px solid #e2e8f0; border-radius: 8px; color: #334155; font-size: .71rem; padding: 6px 7px; white-space: nowrap; }
.bp-upcoming-title { border-bottom: 1px solid #e6edf5; color: #07508f; font-size: .79rem; font-weight: 700; margin: 8px 0 6px; padding-bottom: 6px; }
.bp-person { background: #fff; border: 1px solid #e4ebf3; border-radius: 8px; margin-bottom: 6px; padding: 7px; }
.bp-person-head { align-items: center; display: flex; gap: 6px; }
.bp-person-number { align-items: center; background: #07508f; border-radius: 50%; color: #fff; display: inline-flex; flex: 0 0 22px; font-size: .65rem; height: 22px; justify-content: center; }
.bp-person-name { color: #253247; font-size: .69rem; font-weight: 700; }
.bp-person-meta { color: #8292a7; font-size: .59rem; margin: 2px 0 5px 28px; }
.bp-person-thesis { background: #f8fafc; border-radius: 5px; color: #64748b; font-size: .61rem; line-height: 1.4; padding: 5px 6px; }
.bp-detail-button { background: #07508f; border: 0; border-radius: 7px; color: #fff; font-size: .68rem; font-weight: 600; margin-top: 3px; padding: 7px; width: 100%; }
.bp-modal .modal-content { border: 0; border-radius: 14px; }
.bp-modal .modal-header { border: 0; padding: 18px 22px 10px; }
.bp-modal .modal-title { color: #07508f; font-size: 1rem; font-weight: 700; }
.bp-modal .modal-body { padding: 7px 22px 22px; }
.bp-detail-block { border: 1px solid #e4ebf3; border-radius: 9px; margin-bottom: 8px; padding: 12px; }
.bp-detail-block h4 { border-bottom: 1px solid #e5ebf2; color: #07508f; font-size: .78rem; font-weight: 700; margin: 0 0 9px; padding-bottom: 8px; }
.bp-detail-grid { display: grid; gap: 9px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
.bp-detail-field label { color: #718096; display: block; font-size: .61rem; margin-bottom: 3px; }
.bp-detail-field div { background: #f8fafc; border: 1px solid #e5edf5; border-radius: 6px; color: #273449; font-size: .69rem; min-height: 32px; overflow-wrap: anywhere; padding: 8px 9px; }
.bp-add-layout { display: grid; gap: 14px; grid-template-columns: 220px minmax(0, 1fr); }
.bp-mini-calendar { border: 1px solid #e2e8f0; border-radius: 8px; padding: 9px; }
.bp-mini-heading { align-items: center; display: flex; justify-content: space-between; margin-bottom: 7px; }
.bp-mini-heading strong { color: #07508f; font-size: .7rem; }
.bp-mini-heading button { background: none; border: 0; color: #07508f; }
.bp-mini-days { display: grid; gap: 2px; grid-template-columns: repeat(7, 1fr); }
.bp-mini-days span { align-items: center; aspect-ratio: 1; border-radius: 4px; color: #475569; display: flex; font-size: .61rem; justify-content: center; }
.bp-mini-days .weekday { color: #8292a7; font-size: .54rem; font-weight: 700; }
.bp-mini-days .outside { color: #bdc7d3; }
.bp-mini-days .selected { border: 1px solid #0b67b2; color: #07508f; font-weight: 700; position: relative; }
.bp-mini-days .selected:after { background: #0b67b2; border-radius: 50%; bottom: 3px; content: ""; height: 3px; position: absolute; width: 3px; }
.bp-slot { border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 7px; padding: 9px; }
.bp-slot-date { color: #273449; font-size: .75rem; font-weight: 700; margin-bottom: 6px; }
.bp-slot-date i { color: #07508f; }
.bp-slot-times { display: grid; gap: 8px; grid-template-columns: 1fr 1fr; }
.bp-slot label { color: #718096; display: block; font-size: .58rem; margin-bottom: 3px; }
.bp-slot input { border: 1px solid #e2e8f0; border-radius: 7px; font-size: .7rem; padding: 6px 8px; width: 100%; }
.bp-quota { align-items: center; border: 1px solid #e2e8f0; border-radius: 7px; display: flex; justify-content: space-between; padding: 4px 7px; }
.bp-quota button { background: #eff6fb; border: 0; border-radius: 5px; color: #07508f; height: 26px; width: 26px; }
.bp-quota strong { color: #334155; font-size: .7rem; }
.bp-form-note { color: #718096; font-size: .68rem; margin: 10px 0 0; }
@media (max-width: 767.98px) {
    .bp-page { padding-left: 0; padding-right: 0; }
    .bp-lower { grid-template-columns: 1fr; }
    .bp-toolbar { align-items: stretch; flex-direction: column; }
    .bp-sort { width: 100%; }
    .bp-table-footer { align-items: flex-start; flex-direction: column; gap: 8px; }
    .bp-add-layout { grid-template-columns: 1fr; }
    .bp-mini-calendar { max-width: 280px; width: 100%; }
}
</style>

    <div class="d-flex flex-column gap-4">

        <?php if (!empty($flash['message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">
            <div class="bp-page">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="bp-title"><?= $e($pageTitle) ?></h1>
            <p class="bp-subtitle">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>
        <button type="button" class="btn text-white px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2 rounded-3"
                style="background:#07508f;font-size:.8rem" data-bs-toggle="modal" data-bs-target="#modalTambahJadwal">
            <i class="bi bi-plus-lg"></i> Tambah Jadwal Bimbingan
        </button>
    </div>

    <section class="bp-card mb-2" aria-label="Daftar mahasiswa bimbingan proposal">
        <form class="bp-toolbar" method="get" action="<?= $e(BASE_URL) ?>/dosen/<?= $e($routeSlug) ?>">
            <div class="bp-search">
                <i class="bi bi-search"></i>
                <input type="search" name="q" value="<?= $e($search) ?>" placeholder="Cari nama kegiatan..." aria-label="Cari mahasiswa">
            </div>
            <select class="bp-sort" name="sort" aria-label="Urutkan daftar" onchange="this.form.submit()">
                <option value="" <?= $sort === '' ? 'selected' : '' ?>>☰ &nbsp; Urutkan</option>
                <option value="nama" <?= $sort === 'nama' ? 'selected' : '' ?>>Nama mahasiswa</option>
                <option value="logbook" <?= $sort === 'logbook' ? 'selected' : '' ?>>Jumlah logbook</option>
            </select>
        </form>

        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead>
                    <tr>
                        <th>NAMA MAHASISWA &amp; NIM</th>
                        <th>PRODI &amp; KELAS</th>
                        <th>JUDUL SKRIPSI</th>
                        <th>TOTAL LOGBOOK</th>
                        <th class="text-end">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($dataList): ?>
                    <?php foreach ($dataList as $student): ?>
                        <tr>
                            <td>
                                <div class="bp-student-name"><?= $e($student['nama']) ?></div>
                                <div class="bp-student-nim">NIM <?= $e($student['nim']) ?></div>
                            </td>
                            <td><?= $e($student['prodi_kelas']) ?></td>
                            <td><span class="bp-thesis" title="<?= $e($student['judul']) ?>"><?= $e($student['judul']) ?></span></td>
                            <td><?= $e($student['terverifikasi']) ?>/3 Terverifikasi</td>
                            <td class="text-end">
                                <a class="bp-logbook-link text-decoration-none" href="<?= $e(BASE_URL) ?>/dosen/<?= $e($routeSlug) ?>/<?= $e($student['id']) ?>">
                                    Logbook <i class="bi bi-chevron-right"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center text-secondary py-4">Mahasiswa tidak ditemukan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="bp-table-footer">
            <span>Menampilkan <?= $e($from) ?> - <?= $e($to) ?> dari <?= $e($totalMahasiswa) ?> Mahasiswa</span>
            <nav class="bp-pagination" aria-label="Navigasi halaman">
                <span aria-disabled="true">Sebelumnya</span>
                <span class="current">1</span><a href="#" aria-label="Halaman 2">2</a><a href="#" aria-label="Halaman 3">3</a><a href="#">Selanjutnya</a>
            </nav>
        </div>
    </section>

    <h2 class="bp-section-title">Jadwal Bimbingan <?= $e($bimbinganLabel) ?></h2>
    <div class="bp-lower">
        <section class="bp-card bp-calendar-card" aria-label="Kalender jadwal bimbingan">
            <div class="bp-calendar-heading">
                <button type="button" class="bp-month-nav" id="calendarPrevious" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></button>
                <h3 id="calendarMonth"><?= $e($monthNames[(int) $monthStart->format('n')]) ?> <?= $e($monthStart->format('Y')) ?></h3>
                <button type="button" class="bp-month-nav" id="calendarNext" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></button>
            </div>
            <div class="bp-calendar">
                <div class="bp-weekdays">
                    <?php foreach ($weekdays as $weekday): ?><div><?= $e($weekday) ?></div><?php endforeach; ?>
                </div>
                <div class="bp-calendar-days" id="calendarDays">
                    <?php for ($dayOffset = 0; $dayOffset < 42; $dayOffset++):
                        $date = $calendarStart->modify('+' . $dayOffset . ' days');
                        $isCurrentMonth = $date->format('m') === $monthStart->format('m');
                        $hasSchedule = $date->format('Y-m-d') === $jadwalTerdekat['tanggal_iso'];
                    ?>
                        <div class="bp-day <?= $isCurrentMonth ? '' : 'outside' ?> <?= $date->format('N') === '7' ? 'sunday' : '' ?>">
                            <span class="bp-day-number"><?= $e($date->format('j')) ?></span>
                            <?php if ($hasSchedule): ?>
                                <button type="button" class="bp-event" data-bs-toggle="modal" data-bs-target="#modalDetailJadwal">10:00 Dimas F.</button>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </section>

        <aside class="bp-card bp-upcoming" aria-label="Jadwal terdekat">
            <div class="bp-eyebrow">JADWAL TERDEKAT</div>
            <h3><?= $e($jadwalTerdekat['tanggal']) ?></h3>
            <div class="bp-time-range">
                <span><i class="bi bi-clock me-1"></i><?= $e($jadwalTerdekat['jam_mulai']) ?></span>
                <b class="text-secondary">-</b>
                <span><i class="bi bi-clock me-1"></i><?= $e($jadwalTerdekat['jam_selesai']) ?></span>
            </div>
            <div class="bp-upcoming-title">Mahasiswa Terdaftar</div>
            <?php foreach ($jadwalTerdekat['mahasiswa'] as $index => $student): ?>
                <div class="bp-person">
                    <div class="bp-person-head">
                        <span class="bp-person-number"><?= $e($index + 1) ?></span>
                        <span class="bp-person-name"><?= $e($student['nama']) ?></span>
                    </div>
                    <div class="bp-person-meta">NIM: <?= $e($student['nim']) ?> &nbsp;·&nbsp; TI - Reguler A</div>
                    <div class="bp-person-thesis">"<?= $e($student['judul']) ?>"</div>
                </div>
            <?php endforeach; ?>
            <button type="button" class="bp-detail-button" data-bs-toggle="modal" data-bs-target="#modalDetailJadwal">Lihat Detail</button>
        </aside>
    </div>
</div>

<div class="modal fade bp-modal" id="modalDetailJadwal" tabindex="-1" aria-labelledby="modalDetailJadwalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title d-flex align-items-center gap-2" id="modalDetailJadwalLabel">
                    <i class="bi bi-calendar-check"></i> Detail Bimbingan <?= $e($bimbinganLabel) ?>
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <section class="bp-detail-block">
                    <h4>TANGGAL &amp; WAKTU BIMBINGAN (WIB)</h4>
                    <div class="bp-detail-grid align-items-end">
                        <div class="bp-detail-field"><label>Tanggal</label><div><i class="bi bi-calendar3 me-2"></i><?= $e($jadwalTerdekat['tanggal']) ?></div></div>
                        <div class="bp-detail-grid">
                            <div class="bp-detail-field"><label>Jam Mulai</label><div><i class="bi bi-clock me-1"></i><?= $e($jadwalTerdekat['jam_mulai']) ?></div></div>
                            <div class="bp-detail-field"><label>Jam Selesai</label><div><i class="bi bi-clock me-1"></i><?= $e($jadwalTerdekat['jam_selesai']) ?> WIB</div></div>
                        </div>
                    </div>
                </section>
                <section class="bp-detail-block">
                    <h4>Mahasiswa Terdaftar</h4>
                    <?php foreach ($jadwalTerdekat['mahasiswa'] as $index => $student): ?>
                        <article class="bp-detail-block mb-2">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="bp-person-number"><?= $e($index + 1) ?></span>
                                <div><strong class="d-block" style="font-size:.75rem"><?= $e($student['nama']) ?></strong><span class="bp-student-nim">NIM: <?= $e($student['nim']) ?></span></div>
                            </div>
                            <div class="bp-detail-grid">
                                <div class="bp-detail-field"><label>Email</label><div><?= $e($student['email']) ?></div></div>
                                <div class="bp-detail-field"><label>No. Telepon / Whatsapp</label><div><?= $e($student['telepon']) ?></div></div>
                                <div class="bp-detail-field"><label>Program Studi</label><div><?= $e($student['prodi']) ?></div></div>
                                <div class="bp-detail-field"><label>Kelas</label><div><?= $e($student['kelas']) ?></div></div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>
            </div>
        </div>
    </div>
</div>

<div class="modal fade bp-modal" id="modalTambahJadwal" tabindex="-1" aria-labelledby="modalTambahJadwalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title d-flex align-items-center gap-2" id="modalTambahJadwalLabel"><i class="bi bi-calendar-plus"></i> Buat Slot Bimbingan Baru</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="bp-subtitle mb-3">Tentukan tanggal, waktu, dan kuota mahasiswa untuk dikirimkan ke mahasiswa bimbingan.</p>
                <div class="bp-add-layout">
                    <section>
                        <div class="bp-eyebrow text-primary mb-2">Pilih Tanggal Bimbingan yang Diinginkan</div>
                        <div class="bp-mini-calendar">
                            <div class="bp-mini-heading">
                                <strong id="miniMonth">Januari 2026</strong>
                                <div>
                                    <button type="button" id="miniPrevious" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></button>
                                    <button type="button" id="miniNext" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></button>
                                </div>
                            </div>
                            <div class="bp-mini-days" id="miniCalendarDays"></div>
                        </div>
                    </section>
                    <section>
                        <div class="bp-eyebrow text-primary mb-2">TANGGAL &amp; WAKTU BIMBINGAN (WIB)</div>
                        <div id="slotList">
                            <div class="bp-slot">
                                <div class="bp-slot-date"><i class="bi bi-calendar3 me-1"></i>12 Januari 2026 <span class="badge text-bg-info float-end">Senin</span></div>
                                <div class="bp-slot-times">
                                    <div><label>Jam Mulai</label><input type="time" value="10:00"></div>
                                    <div><label>Jam Selesai</label><input type="time" value="12:00"></div>
                                </div>
                            </div>
                            <div class="bp-slot">
                                <div class="bp-slot-date"><i class="bi bi-calendar3 me-1"></i>21 Januari 2026 <span class="badge text-bg-info float-end">Rabu</span></div>
                                <div class="bp-slot-times">
                                    <div><label>Jam Mulai</label><input type="time" value="10:00"></div>
                                    <div><label>Jam Selesai</label><input type="time" value="12:00"></div>
                                </div>
                            </div>
                        </div>
                        <div class="bp-eyebrow text-primary mb-2 mt-3">KUOTA SLOT MAHASISWA</div>
                        <div class="bp-quota">
                            <button type="button" id="quotaDecrease" aria-label="Kurangi kuota">−</button>
                            <strong><span id="quotaValue">4</span> Mahasiswa Per Sesi Bimbingan</strong>
                            <button type="button" id="quotaIncrease" aria-label="Tambah kuota">+</button>
                        </div>
                    </section>
                </div>
                <p class="bp-form-note">Form ini merupakan tampilan prototipe; penyimpanan jadwal belum terhubung ke database.</p>
                <div class="d-flex justify-content-between border-top mt-3 pt-3">
                    <button type="button" class="btn btn-outline-danger rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn text-white rounded-3 px-4" style="background:#07508f" id="saveSchedule">Simpan Jadwal Bimbingan</button>
                </div>
            </div>
        </div>
    </div>
</div>
        </div>
    </div>

<script>
(function () {
    var monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    var weekdays = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    var mainMonth = new Date(2026, 1, 1);
    var miniMonth = new Date(2026, 0, 1);
    var selectedDates = new Set(['2026-01-12', '2026-01-21']);
    var scheduleDates = new Set(['2026-02-17']);
    var mainCalendar = document.getElementById('calendarDays');
    var miniCalendar = document.getElementById('miniCalendarDays');
    var monthLabel = document.getElementById('calendarMonth');
    var miniMonthLabel = document.getElementById('miniMonth');
    var dayLabels = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

    function dateKey(date) {
        return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
    }

    function renderCalendar(target, month, mini) {
        var firstDay = new Date(month.getFullYear(), month.getMonth(), 1);
        var mondayOffset = (firstDay.getDay() + 6) % 7;
        var start = new Date(month.getFullYear(), month.getMonth(), 1 - mondayOffset);
        var html = '';

        for (var index = 0; index < (mini ? 42 : 42); index++) {
            var date = new Date(start.getFullYear(), start.getMonth(), start.getDate() + index);
            var current = date.getMonth() === month.getMonth();
            var classes = [];
            if (!current) classes.push('outside');
            if (!mini && date.getDay() === 0) classes.push('sunday');
            if (mini) {
                if (selectedDates.has(dateKey(date))) classes.push('selected');
                html += '<span class="' + classes.join(' ') + '" data-date="' + dateKey(date) + '">' + date.getDate() + '</span>';
            } else {
                var event = scheduleDates.has(dateKey(date))
                    ? '<button type="button" class="bp-event" data-bs-toggle="modal" data-bs-target="#modalDetailJadwal">10:00 Dimas F.</button>'
                    : '';
                html += '<div class="bp-day ' + classes.join(' ') + '"><span class="bp-day-number">' + date.getDate() + '</span>' + event + '</div>';
            }
        }

        if (mini) {
            target.innerHTML = dayLabels.map(function (label) { return '<span class="weekday">' + label + '</span>'; }).join('') + html;
            miniMonthLabel.textContent = monthNames[month.getMonth()] + ' ' + month.getFullYear();
        } else {
            target.innerHTML = html;
            monthLabel.textContent = monthNames[month.getMonth()] + ' ' + month.getFullYear();
        }
    }

    document.getElementById('calendarPrevious').addEventListener('click', function () {
        mainMonth = new Date(mainMonth.getFullYear(), mainMonth.getMonth() - 1, 1);
        renderCalendar(mainCalendar, mainMonth, false);
    });
    document.getElementById('calendarNext').addEventListener('click', function () {
        mainMonth = new Date(mainMonth.getFullYear(), mainMonth.getMonth() + 1, 1);
        renderCalendar(mainCalendar, mainMonth, false);
    });
    document.getElementById('miniPrevious').addEventListener('click', function () {
        miniMonth = new Date(miniMonth.getFullYear(), miniMonth.getMonth() - 1, 1);
        renderCalendar(miniCalendar, miniMonth, true);
    });
    document.getElementById('miniNext').addEventListener('click', function () {
        miniMonth = new Date(miniMonth.getFullYear(), miniMonth.getMonth() + 1, 1);
        renderCalendar(miniCalendar, miniMonth, true);
    });
    miniCalendar.addEventListener('click', function (event) {
        var day = event.target.closest('[data-date]');
        if (!day) return;
        var key = day.dataset.date;
        if (selectedDates.has(key)) selectedDates.delete(key);
        else selectedDates.add(key);
        renderCalendar(miniCalendar, miniMonth, true);
    });
    document.getElementById('quotaDecrease').addEventListener('click', function () {
        var value = document.getElementById('quotaValue');
        value.textContent = Math.max(1, Number(value.textContent) - 1);
    });
    document.getElementById('quotaIncrease').addEventListener('click', function () {
        var value = document.getElementById('quotaValue');
        value.textContent = Math.min(8, Number(value.textContent) + 1);
    });
    document.getElementById('saveSchedule').addEventListener('click', function () {
        window.alert('Penyimpanan jadwal belum terhubung ke database.');
    });

    renderCalendar(miniCalendar, miniMonth, true);
})();
</script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

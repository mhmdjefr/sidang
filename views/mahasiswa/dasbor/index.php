<?php
$slug    = $slug ?? 'mahasiswa/dasbor';
$menuKey = $menuKey ?? 'mahasiswa';
$e       = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$student = array_merge([
    'nama'            => '-',
    'nim'             => '-',
    'prodi'           => '-',
    'status'          => '-',
    'judul'           => 'Belum ada judul skripsi',
    'logbook_selesai' => 0,
    'logbook_target'  => 0,
], $student ?? []);

$stats = array_merge([
    'tahap'             => 'proposal',
    'tahap_label'       => 'SEMINAR PROPOSAL',
    'progres_sesi'      => 0,
    'syarat_minimal'    => 3,
    'bimbingan_tanggal' => 'Belum ada jadwal',
    'bimbingan_waktu'   => '-',
    'bimbingan_ruang'   => '-',
    'periode_nama'      => 'Belum ada periode aktif',
    'periode_rentang'   => '-',
], $stats ?? []);

$canAccessSkripsi = (bool) ($canAccessSkripsi ?? ($stats['tahap'] === 'skripsi'));
$slotBlockReason  = $slotBlockReason ?? null;

$bimbinganRoute = ($canAccessSkripsi && $stats['tahap'] === 'skripsi')
    ? 'mahasiswa/bimbingan-skripsi'
    : 'mahasiswa/bimbingan-proposal';

$availableSlots = $availableSlots ?? [];
$calendarEvents = $calendarEvents ?? [];

// Hitung inisial nama mahasiswa (maksimal 2 huruf)
$mhsInitials = '';
foreach (array_slice(preg_split('/\s+/', trim((string) $student['nama']), -1, PREG_SPLIT_NO_EMPTY), 0, 2) as $word) {
    $mhsInitials .= mb_strtoupper(mb_substr($word, 0, 1));
}
if ($mhsInitials === '') {
    $mhsInitials = 'MH';
}

require_once __DIR__ . '/../../layout/header.php';
?>

<div class="main-content mhs-dashboard">

    <!-- Header Halaman -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="mhs-sub-breadcrumb mb-1">Portal Mahasiswa / Dasbor Utama</div>
            <h1 class="h4 fw-bold mb-0 text-dark">Dasbor Akademik Mahasiswa</h1>
        </div>
        <?php if (empty($dashboardNotice)): ?>
            <button type="button"
                    class="btn btn-primary mhs-btn-primary d-inline-flex align-items-center gap-2 px-3 py-2"
                    data-bs-toggle="modal"
                    data-bs-target="#modalTambahLogbook">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Log Book</span>
            </button>
        <?php endif; ?>
    </div>

    <?php if (!empty($dashboardNotice)): ?>
        <div class="alert alert-info mb-0" role="status"><?= $e($dashboardNotice) ?></div>
    <?php endif; ?>

    <!-- Kartu Profil Mahasiswa -->
    <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4 bg-white" aria-label="Profil Mahasiswa">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
            <div class="d-flex align-items-start gap-3">
                <div class="mhs-avatar rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0">
                    <?= $e($mhsInitials) ?>
                </div>
                <div class="min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h2 class="h6 fw-bold mb-0 text-dark"><?= $e($student['nama']) ?></h2>
                        <span class="badge mhs-status-badge rounded-2 fw-medium">
                            <?= $e($student['status']) ?>
                        </span>
                    </div>
                    <div class="mhs-meta text-muted small mb-2">
                        <span>NIM: <?= $e($student['nim']) ?></span>
                        <span class="mx-2">&bull;</span>
                        <span><?= $e($student['prodi']) ?></span>
                    </div>
                    <p class="mhs-thesis mb-0 small text-secondary">
                        <strong class="text-dark">Judul Skripsi:</strong>
                        &ldquo;<?= $e($student['judul']) ?>&rdquo;
                    </p>
                </div>
            </div>

            <div class="mhs-logbook-box rounded-3 px-3 py-2 text-md-end flex-shrink-0">
                <div class="mhs-logbook-label">LOGBOOK BIMBINGAN</div>
                <div class="mhs-logbook-value">
                    <span class="fw-bold text-dark"><?= (int) $student['logbook_selesai'] ?></span>
                    <span class="text-muted fw-normal">/ <?= (int) $student['logbook_target'] ?> Sesi</span>
                </div>
            </div>
        </div>
    </section>

    <!-- 3 Kartu Ringkasan -->
    <section class="row g-3" aria-label="Ringkasan Akademik">
        <!-- Kartu 1: Progres Bimbingan -->
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100 bg-white">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="mhs-stat-title">PROGRES BIMBINGAN <?= $e($stats['tahap_label']) ?></div>
                    <div class="mhs-stat-icon mhs-icon-blue flex-shrink-0">
                        <i class="bi bi-clock"></i>
                    </div>
                </div>
                <div class="mhs-stat-big fw-bold text-dark mb-3">
                    <?= (int) $stats['progres_sesi'] ?> Sesi
                </div>
                <div class="mt-auto small text-muted">
                    Syarat minimal <?= (int) $stats['syarat_minimal'] ?> bimbingan
                </div>
            </div>
        </div>

        <!-- Kartu 2: Bimbingan Terdekat -->
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100 bg-white">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="mhs-stat-title">BIMBINGAN TERDEKAT</div>
                    <div class="mhs-stat-icon mhs-icon-blue flex-shrink-0">
                        <i class="bi bi-clock"></i>
                    </div>
                </div>
                <div class="fw-bold text-dark mb-1" style="font-size: 1.05rem;">
                    <?= $e($stats['bimbingan_tanggal']) ?>
                </div>
                <div class="small text-muted lh-base">
                    <div><?= $e($stats['bimbingan_waktu']) ?></div>
                    <div><?= $e($stats['bimbingan_ruang']) ?></div>
                </div>
            </div>
        </div>

        <!-- Kartu 3: Periode Saat Ini -->
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100 bg-white">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="mhs-stat-title">PERIODE SAAT INI</div>
                    <div class="mhs-stat-icon mhs-icon-red flex-shrink-0">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                </div>
                <div class="mhs-stat-period fw-bold text-dark mb-2">
                    <?= $e($stats['periode_nama']) ?>
                </div>
                <div class="mt-auto small text-muted">
                    <?= $e($stats['periode_rentang']) ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Bagian Bawah: List Ketersediaan Jadwal & Kalender -->
    <div class="row g-4 align-items-start">
        <!-- Kolom Kiri: List Ketersediaan Jadwal Bimbingan -->
        <div class="col-12 col-lg-8">
            <h2 class="h5 fw-bold text-dark mb-3">List Ketersediaan Jadwal Bimbingan</h2>

            <div class="d-flex flex-column gap-3">
                <?php if ($slotBlockReason !== null): ?>
                    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white text-center text-muted">
                        <?= $e($slotBlockReason) ?>
                    </div>
                <?php elseif (empty($availableSlots)): ?>
                    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white text-center text-muted">
                        Belum ada jadwal bimbingan yang tersedia dari dosen pembimbing.
                    </div>
                <?php else: ?>
                    <?php foreach ($availableSlots as $slot): ?>
                        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 bg-white mhs-slot-card">
                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                                <div>
                                    <div class="fw-bold text-dark mb-1" style="font-size: 0.98rem;">
                                        <?= $e($slot['tanggal_teks']) ?>
                                    </div>
                                    <div class="small text-muted lh-base">
                                        <div><?= $e($slot['waktu_teks']) ?></div>
                                        <div><?= $e($slot['tempat']) ?><?= !empty($slot['nama_dosen']) ? ' &bull; ' . $e($slot['nama_dosen']) : '' ?></div>
                                    </div>
                                </div>

                                <?php if (!empty($slot['id'])): ?>
                                    <form method="POST" action="<?= $e(BASE_URL . '/' . $bimbinganRoute . '/store') ?>" class="m-0 flex-shrink-0">
                                        <input type="hidden" name="jadwal_id" value="<?= (int) $slot['id'] ?>">
                                        <button type="submit" class="btn btn-primary mhs-btn-primary px-4 py-2">
                                            Ajukan Bimbingan
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <a href="<?= $e(BASE_URL . '/' . $bimbinganRoute) ?>"
                                       class="btn btn-primary mhs-btn-primary px-4 py-2 flex-shrink-0">
                                        Ajukan Bimbingan
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Kolom Kanan: Mini Kalender Jadwal -->
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 bg-white mhs-cal-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="d-flex align-items-center gap-2 fw-bold text-dark" style="font-size: 0.95rem;">
                        <i class="bi bi-calendar3 text-secondary"></i>
                        <span>Jadwal</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-link text-secondary p-1 text-decoration-none" id="mhsCalPrev" aria-label="Bulan sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <span class="fw-semibold text-dark small" id="mhsCalMonthLabel" style="min-width: 72px; text-align: center;">Januari</span>
                        <button type="button" class="btn btn-sm btn-link text-secondary p-1 text-decoration-none" id="mhsCalNext" aria-label="Bulan berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                </div>

                <!-- Legend -->
                <div class="d-flex flex-wrap align-items-center gap-3 pb-3 mb-3 border-bottom mhs-cal-legend">
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="mhs-dot mhs-dot-sempro"></span>
                        <span>Sempro</span>
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="mhs-dot mhs-dot-sidang"></span>
                        <span>Sidang Skripsi</span>
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="mhs-dot mhs-dot-deadline"></span>
                        <span>Deadline Berkas</span>
                    </span>
                </div>

                <!-- Grid Kalender -->
                <div class="mhs-cal-weekdays mb-2">
                    <div>MIN</div>
                    <div>SEN</div>
                    <div>SEL</div>
                    <div>RAB</div>
                    <div>KAM</div>
                    <div>JUM</div>
                    <div>SAB</div>
                </div>
                <div class="mhs-cal-days" id="mhsCalDays"></div>
            </div>
        </div>
    </div>
</div>

<?php if (empty($dashboardNotice)): ?>
<!-- Modal Tambah Log Book -->
<div class="modal fade" id="modalTambahLogbook" tabindex="-1" aria-labelledby="modalTambahLogbookLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalTambahLogbookLabel">Tambah Log Book Bimbingan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="formTambahLogbook" action="<?= $e(BASE_URL . '/' . $bimbinganRoute) ?>" method="GET">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="logbookTahap" class="form-label small fw-semibold">Tahap Bimbingan</label>
                        <select id="logbookTahap" class="form-select">
                            <option value="<?= $e(BASE_URL . '/mahasiswa/bimbingan-proposal') ?>" <?= (!$canAccessSkripsi || $stats['tahap'] === 'proposal') ? 'selected' : '' ?>>Bimbingan Proposal</option>
                            <?php if ($canAccessSkripsi): ?>
                                <option value="<?= $e(BASE_URL . '/mahasiswa/bimbingan-skripsi') ?>" <?= $stats['tahap'] === 'skripsi' ? 'selected' : '' ?>>Bimbingan Skripsi</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="logbookMateri" class="form-label small fw-semibold">Materi Pembahasan</label>
                        <textarea id="logbookMateri" class="form-control" rows="3" placeholder="Tuliskan ringkasan materi atau progres yang dibahas..." required></textarea>
                    </div>
                    <div class="mb-2">
                        <label for="logbookCapaian" class="form-label small fw-semibold">Target / Capaian Berikutnya</label>
                        <input type="text" id="logbookCapaian" class="form-control" placeholder="Contoh: Revisi Bab 1 dan Bab 2">
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary mhs-btn-primary">Lanjutkan ke Bimbingan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
    var monthNames = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    var events = <?= json_encode($calendarEvents, JSON_UNESCAPED_UNICODE) ?>;

    var now = new Date();
    var viewYear = now.getFullYear();
    var viewMonth = now.getMonth();

    if (events.length > 0) {
        var todayStr = viewYear + '-' + String(viewMonth + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
        var nextEv = events.find(function (ev) { return ev.date >= todayStr; }) || events[0];
        if (nextEv && /^\d{4}-\d{2}-\d{2}$/.test(nextEv.date)) {
            var parts = nextEv.date.split('-');
            viewYear = parseInt(parts[0], 10);
            viewMonth = parseInt(parts[1], 10) - 1;
        }
    }

    var formLogbook = document.getElementById('formTambahLogbook');
    var selectTahap = document.getElementById('logbookTahap');
    if (formLogbook && selectTahap) {
        selectTahap.addEventListener('change', function () {
            formLogbook.action = selectTahap.value;
        });
    }

    var daysEl = document.getElementById('mhsCalDays');
    var labelEl = document.getElementById('mhsCalMonthLabel');
    var prevBtn = document.getElementById('mhsCalPrev');
    var nextBtn = document.getElementById('mhsCalNext');

    if (!daysEl || !labelEl) return;

    function pad2(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function renderCalendar() {
        labelEl.textContent = monthNames[viewMonth] + ' ' + viewYear;
        daysEl.innerHTML = '';

        var firstDay = new Date(viewYear, viewMonth, 1).getDay(); // 0=Min .. 6=Sab
        var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
        var prevMonthDays = new Date(viewYear, viewMonth, 0).getDate();

        var totalCells = Math.ceil((firstDay + daysInMonth) / 7) * 7;

        for (var i = 0; i < totalCells; i++) {
            var cell = document.createElement('div');
            cell.className = 'mhs-cal-day';

            var dayNum;
            var isOther = false;
            var dateStr = '';

            if (i < firstDay) {
                dayNum = prevMonthDays - firstDay + i + 1;
                isOther = true;
            } else if (i >= firstDay + daysInMonth) {
                dayNum = i - (firstDay + daysInMonth) + 1;
                isOther = true;
            } else {
                dayNum = i - firstDay + 1;
                dateStr = viewYear + '-' + pad2(viewMonth + 1) + '-' + pad2(dayNum);
            }

            if (isOther) {
                cell.classList.add('is-other');
            }

            var numSpan = document.createElement('span');
            numSpan.className = 'mhs-cal-num';
            numSpan.textContent = String(dayNum);
            cell.appendChild(numSpan);

            if (!isOther) {
                var dayEvents = events.filter(function (ev) { return ev.date === dateStr; });
                if (dayEvents.length > 0) {
                    var dotsWrap = document.createElement('div');
                    dotsWrap.className = 'mhs-cal-dots';

                    dayEvents.forEach(function (ev) {
                        if (ev.type === 'selected') {
                            cell.classList.add('is-selected-blue');
                        } else if (ev.type === 'sidang') {
                            cell.classList.add('is-selected-green');
                        }

                        if (ev.type === 'sempro' || ev.type === 'sidang' || ev.type === 'deadline') {
                            var dot = document.createElement('span');
                            dot.className = 'mhs-dot mhs-dot-' + ev.type;
                            dot.title = ev.label || ev.type;
                            dotsWrap.appendChild(dot);
                        }
                    });

                    if (dotsWrap.children.length > 0) {
                        cell.appendChild(dotsWrap);
                    }
                }
            }

            daysEl.appendChild(cell);
        }
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            viewMonth--;
            if (viewMonth < 0) {
                viewMonth = 11;
                viewYear--;
            }
            renderCalendar();
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            viewMonth++;
            if (viewMonth > 11) {
                viewMonth = 0;
                viewYear++;
            }
            renderCalendar();
        });
    }

    renderCalendar();
})();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

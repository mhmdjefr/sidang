<?php
// ====================================================================
// PENGATURAN HALAMAN INI -- ubah 3 baris pertama sesuai halamanmu
// ====================================================================
$slug        = $slug ?? 'dosen/jadwal-pembimbing';
$modalName   = 'Jadwal';
$up          = '../..';              // views/dosen/jadwalPembimbing/ -> views/

// Pengaturan layout opsional
$menuKey     = $menuKey ?? 'dosen';    // memastikan menu dosen aktif pada sidebar
$breadcrumb  = $breadcrumb ?? null;    // level tambahan jika ada

// ====================================================================
// KONFIGURASI HALAMAN -- ubah untuk tiap halaman
// ====================================================================
$itemLabel = 'Jadwal';

// ====================================================================
// DATA DARI CONTROLLER (semua punya nilai bawaan yang aman)
// ====================================================================
$flash = $flash ?? null;

$stats = array_merge([
    'agenda_minggu_ini' => [
        'count'  => 0,
        'detail' => '-',
    ],
    'bimbingan_terjadwal' => [
        'count'  => 0,
        'detail' => '-',
    ],
    'slot_terbuka' => [
        'count'  => 0,
        'detail' => '-',
    ],
], $stats ?? []);

$jadwalTerdekat = $jadwalTerdekat ?? [];
$detailSeminar  = $detailSeminar  ?? [];
$hariIni        = $hariIni        ?? 'Selasa, 24 Februari';
$bulanTahun     = $bulanTahun     ?? 'Februari 2026';

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/' . $up . '/layout/header.php';

$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

    <div class="d-flex flex-column gap-4">

        <?php if (!empty($flash['message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">

            <!-- Top Heading & Action Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1 text-dark" style="font-size: 1.5rem; letter-spacing: -0.01em;">
                Jadwal & Kalender Sidang / Bimbingan
            </h3>
            <p class="text-muted small mb-3">
                Agenda Sidang Skripsi, Seminar Proposal, dan Konsultasi Bimbingan Dosen
            </p>
            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background-color: #00A6A6; color: #fff; font-size: 0.8125rem;">
                    Hari Ini
                </span>
                <span class="fw-bold text-dark" style="font-size: 1.05rem;">
                    <?= $e($hariIni) ?>
                </span>
            </div>
        </div>

        <div>
            <button type="button"
                    class="btn text-white px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2 rounded-3 shadow-sm"
                    style="background-color: #004684; font-size: 0.875rem;"
                    data-bs-toggle="modal"
                    data-bs-target="#modalTambahJadwal">
                <i class="bi bi-plus-lg"></i> Tambah Jadwal Bimbingan
            </button>
        </div>
    </div>

    <!-- 3 Summary Stat Cards -->
    <div class="row g-3 mb-4">
        <!-- Card 1: Agenda Minggu Ini -->
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: #004684;">
                            AGENDA MINGGU INI
                        </div>
                        <div class="fw-bold my-1" style="font-size: 2.25rem; line-height: 1.1; color: #0f172a;">
                            <?= $e($stats['agenda_minggu_ini']['count']) ?>
                        </div>
                        <div class="text-muted small mt-1" style="font-size: 0.8rem;">
                            <?= $e($stats['agenda_minggu_ini']['detail']) ?>
                        </div>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 44px; height: 44px; background-color: #e0f2fe; color: #0284c7;">
                        <i class="bi bi-clock fs-5"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Bimbingan Terjadwal -->
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: #004684;">
                            BIMBINGAN TERJADWAL
                        </div>
                        <div class="fw-bold my-1" style="font-size: 2.25rem; line-height: 1.1; color: #0f172a;">
                            <?= $e($stats['bimbingan_terjadwal']['count']) ?>
                        </div>
                        <div class="text-muted small mt-1" style="font-size: 0.8rem;">
                            <?= $e($stats['bimbingan_terjadwal']['detail']) ?>
                        </div>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 44px; height: 44px; background-color: #e0f2fe; color: #0284c7;">
                        <i class="bi bi-play-circle fs-5"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Slot Bimbingan Terbuka -->
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="fw-bold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.04em; color: #004684;">
                            SLOT BIMBINGAN TERBUKA
                        </div>
                        <div class="fw-bold my-1" style="font-size: 2.25rem; line-height: 1.1; color: #0f172a;">
                            <?= $e($stats['slot_terbuka']['count']) ?>
                        </div>
                        <div class="text-muted small mt-1" style="font-size: 0.8rem;">
                            <?= $e($stats['slot_terbuka']['detail']) ?>
                        </div>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 44px; height: 44px; background-color: #e0f2fe; color: #0284c7;">
                        <i class="bi bi-calendar4-event fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Section: Calendar (Left) & Upcoming Schedule (Right) -->
    <div class="row g-4">
        <!-- Left: Calendar (col-lg-8) -->
        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                <!-- Calendar Controls Header -->
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <button type="button" class="btn btn-sm btn-light border-0 px-2 py-1" style="color: #004684;">
                            <i class="bi bi-chevron-left fs-5"></i>
                        </button>
                        <h4 class="fw-bold text-dark mb-0" style="font-size: 1.25rem;">
                            <?= $e($bulanTahun) ?>
                        </h4>
                        <div class="position-relative d-inline-flex align-items-center">
                            <button type="button" class="btn btn-sm btn-light border-0 px-2 py-1" style="color: #004684;">
                                <i class="bi bi-chevron-right fs-5"></i>
                            </button>
                            <span class="badge rounded-circle bg-primary position-absolute top-0 start-100 translate-middle" style="font-size: 0.65rem; width: 16px; height: 16px; padding: 2px;">5</span>
                        </div>
                    </div>

                    <!-- Category Filter Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-outline-primary border-primary dropdown-toggle d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 fw-medium"
                                style="color: #004684; border-color: #004684; font-size: 0.8125rem;"
                                type="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                id="btnPilihKategori">
                            <i class="bi bi-filter"></i> <span id="labelKategori">Pilih Kategori</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border p-2" style="min-width: 230px; border-radius: 12px;">
                            <li>
                                <div class="dropdown-header text-uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.05em; color: #64748b;">
                                    CARI JADWAL BERDASARKAN
                                </div>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 px-3 rounded-2 fw-medium text-dark small" href="#" onclick="filterKategori('Semua', event)">
                                    Semua
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 px-3 rounded-2 fw-medium text-dark small" href="#" onclick="filterKategori('Bimbingan Terjadwal', event)">
                                    Bimbingan Terjadwal
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 px-3 rounded-2 fw-medium text-dark small" href="#" onclick="filterKategori('Seminar Proposal', event)">
                                    Seminar Proposal
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 px-3 rounded-2 fw-bold text-primary small d-flex justify-content-between align-items-center"
                                   style="background-color: #eaf3fd;"
                                   href="#"
                                   onclick="filterKategori('Sidang Skripsi', event)">
                                    <span>Sidang Skripsi</span>
                                    <i class="bi bi-check-lg fw-bold text-primary"></i>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Calendar Monthly Grid -->
                <div class="table-responsive">
                    <table class="table table-bordered mb-0 calendar-table" style="border-color: #e2e8f0; table-layout: fixed;">
                        <thead>
                            <tr class="text-center" style="background-color: #f8fafc; font-size: 0.8rem; color: #475569;">
                                <th class="py-2 border-0 fw-semibold">Sen</th>
                                <th class="py-2 border-0 fw-semibold">Sel</th>
                                <th class="py-2 border-0 fw-semibold">Rab</th>
                                <th class="py-2 border-0 fw-semibold">Kam</th>
                                <th class="py-2 border-0 fw-semibold">Jum</th>
                                <th class="py-2 border-0 fw-semibold">Sab</th>
                                <th class="py-2 border-0 fw-semibold text-danger">Min</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Week 1: 26 Jan - 1 Feb -->
                            <tr>
                                <td class="p-2 align-top text-muted bg-light bg-opacity-25" style="height: 86px; font-size: 0.75rem;">26</td>
                                <td class="p-2 align-top text-muted bg-light bg-opacity-25" style="height: 86px; font-size: 0.75rem;">27</td>
                                <td class="p-2 align-top text-muted bg-light bg-opacity-25" style="height: 86px; font-size: 0.75rem;">28</td>
                                <td class="p-2 align-top text-muted bg-light bg-opacity-25" style="height: 86px; font-size: 0.75rem;">29</td>
                                <td class="p-2 align-top text-muted bg-light bg-opacity-25" style="height: 86px; font-size: 0.75rem;">30</td>
                                <td class="p-2 align-top text-muted bg-light bg-opacity-25" style="height: 86px; font-size: 0.75rem;">31</td>
                                <td class="p-2 align-top text-danger fw-semibold" style="height: 86px; font-size: 0.75rem;">1</td>
                            </tr>
                            <!-- Week 2: 2 - 8 Feb -->
                            <tr>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">2</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">3</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">4</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">5</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">6</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">7</td>
                                <td class="p-2 align-top text-danger fw-semibold" style="height: 86px; font-size: 0.75rem;">8</td>
                            </tr>
                            <!-- Week 3: 9 - 15 Feb -->
                            <tr>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">9</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">10</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">11</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">12</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">13</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">14</td>
                                <td class="p-2 align-top text-danger fw-semibold" style="height: 86px; font-size: 0.75rem;">15</td>
                            </tr>
                            <!-- Week 4: 16 - 22 Feb -->
                            <tr>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">16</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">
                                    <div>17</div>
                                    <div class="mt-1" style="border-left: 3px solid #059669; background: #ecfdf5; color: #065f46; font-size: 0.65rem; padding: 2px 4px; border-radius: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        10:00 Dimas F
                                    </div>
                                </td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">18</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">
                                    <div>19</div>
                                    <div class="mt-1" style="border-left: 3px solid #ea580c; background: #fff7ed; color: #9a3412; font-size: 0.65rem; padding: 2px 4px; border-radius: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        13:30 Nadya P
                                    </div>
                                </td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">20</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">21</td>
                                <td class="p-2 align-top text-danger fw-semibold" style="height: 86px; font-size: 0.75rem;">22</td>
                            </tr>
                            <!-- Week 5: 23 Feb - 1 Mar -->
                            <tr>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">23</td>
                                <!-- 24 HARI INI -->
                                <td class="p-2 align-top position-relative" style="height: 86px; font-size: 0.75rem; border: 2px solid #004684 !important; background-color: #f8fbff;">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <span class="badge rounded-circle text-white d-inline-flex align-items-center justify-content-center"
                                              style="background-color: #004684; width: 20px; height: 20px; font-size: 0.68rem;">
                                            24
                                        </span>
                                        <span class="badge text-uppercase fw-bold" style="background-color: #e0f2fe; color: #0284c7; font-size: 0.55rem; padding: 2px 4px;">
                                            HARI INI
                                        </span>
                                    </div>
                                    <div class="mt-1"
                                         role="button"
                                         data-bs-toggle="modal"
                                         data-bs-target="#modalDetailSeminar"
                                         style="border-left: 3px solid #059669; background: #ecfdf5; color: #065f46; font-size: 0.65rem; padding: 2px 4px; border-radius: 4px; cursor: pointer; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"
                                         title="Klik untuk lihat detail">
                                        09:00 Ahmad ...
                                    </div>
                                    <div class="mt-1"
                                         style="border-left: 3px solid #059669; background: #ecfdf5; color: #065f46; font-size: 0.65rem; padding: 2px 4px; border-radius: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        13:00 Siti R.
                                    </div>
                                </td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">25</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">
                                    <div>26</div>
                                    <div class="mt-1" style="border-left: 3px solid #ea580c; background: #fff7ed; color: #9a3412; font-size: 0.65rem; padding: 2px 4px; border-radius: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        14:00 Rizky P.
                                    </div>
                                </td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">27</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">28</td>
                                <td class="p-2 align-top text-danger fw-semibold" style="height: 86px; font-size: 0.75rem;">1 Mar</td>
                            </tr>
                            <!-- Week 6: 2 - 8 Mar -->
                            <tr>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">
                                    <div>2</div>
                                    <div class="mt-1" style="border-left: 3px solid #059669; background: #ecfdf5; color: #065f46; font-size: 0.65rem; padding: 2px 4px; border-radius: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        09:00 Budi K.
                                    </div>
                                </td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">3</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">4</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">5</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">6</td>
                                <td class="p-2 align-top fw-semibold text-dark" style="height: 86px; font-size: 0.75rem;">7</td>
                                <td class="p-2 align-top text-danger fw-semibold" style="height: 86px; font-size: 0.75rem;">8</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: Jadwal Terdekat (col-lg-4) -->
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <div class="fw-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.04em; color: #64748b;">
                            JADWAL TERDEKAT
                        </div>
                        <h5 class="fw-bold text-dark mb-0 mt-1" style="font-size: 1rem;">
                            Selasa, 24 Februari 2026
                        </h5>
                    </div>
                    <span class="badge rounded-pill fw-medium" style="background-color: #e0f2fe; color: #0284c7; font-size: 0.75rem;">
                        <?= count($jadwalTerdekat) ?> Agenda
                    </span>
                </div>

                <!-- Agenda Cards List -->
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($jadwalTerdekat as $idx => $agenda): ?>
                    <div class="border rounded-3 p-3 bg-white" style="border-color: #e2e8f0 !important;">
                        <!-- Time & Tag -->
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-semibold text-dark d-inline-flex align-items-center gap-1" style="font-size: 0.78rem;">
                                <i class="bi bi-clock text-secondary"></i> <?= $e($agenda['waktu']) ?>
                            </span>
                            <span class="badge rounded-pill" style="background-color: #d1fae5; color: #065f46; font-size: 0.68rem; font-weight: 600;">
                                <?= $e($agenda['kategori']) ?>
                            </span>
                        </div>

                        <!-- Mahasiswa Info -->
                        <h6 class="fw-bold text-dark mb-0" style="font-size: 0.95rem;">
                            <?= $e($agenda['nama']) ?>
                        </h6>
                        <div class="text-muted small mb-2" style="font-size: 0.75rem;">
                            NIM: <?= $e($agenda['nim']) ?> · <?= $e($agenda['prodi']) ?>
                        </div>

                        <!-- Title Box -->
                        <div class="p-2 rounded-2 mb-2" style="background-color: #f8fafc; font-size: 0.75rem; color: #334155; line-height: 1.4;">
                            "<?= $e($agenda['judul']) ?>"
                        </div>

                        <!-- Meeting location -->
                        <div class="small text-muted mb-2 d-inline-flex align-items-center gap-1" style="font-size: 0.75rem;">
                            <i class="bi bi-camera-video text-primary"></i> <?= $e($agenda['lokasi']) ?>
                        </div>

                        <!-- Badges Row -->
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge rounded-2 fw-medium text-secondary" style="background-color: #f1f5f9; font-size: 0.7rem;">
                                Peran: <?= $e($agenda['peran']) ?>
                            </span>
                            <span class="badge rounded-2 fw-medium text-success" style="background-color: #ecfdf5; font-size: 0.7rem;">
                                <i class="bi bi-check-lg"></i> <?= $e($agenda['kuorum']) ?>
                            </span>
                        </div>

                        <!-- Action Button -->
                        <button type="button"
                                class="btn text-white w-100 rounded-3 fw-semibold py-2"
                                style="background-color: #003b73; font-size: 0.8125rem;"
                                data-bs-toggle="modal"
                                data-bs-target="#modalDetailSeminar">
                            Lihat Detail
                        </button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ============================================================== -->
<!-- MODAL 1: Detail Seminar Proposal (Image 2) -->
<!-- ============================================================== -->
<div class="modal fade" id="modalDetailSeminar" tabindex="-1" aria-labelledby="modalDetailSeminarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg p-3">
            <!-- Modal Header -->
            <div class="modal-header border-0 pb-0 position-relative">
                <div class="border-start border-4 border-primary ps-3" style="border-color: #004684 !important;">
                    <h5 class="modal-title fw-bold text-dark" id="modalDetailSeminarLabel" style="font-size: 1.25rem;">
                        Detail Seminar Proposal
                    </h5>
                    <div class="text-muted small">
                        <?= $e($detailSeminar['waktu']['tanggal']) ?> · <?= $e($detailSeminar['waktu']['jam']) ?>
                    </div>
                </div>
                <button type="button" class="btn-close text-danger" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body pt-3">
                <!-- Section 1: MAHASISWA -->
                <div class="mb-3">
                    <div class="fw-bold text-uppercase mb-2" style="font-size: 0.7rem; letter-spacing: 0.05em; color: #004684;">
                        MAHASISWA
                    </div>
                    <div class="d-flex align-items-center gap-3 p-3 rounded-3 bg-light bg-opacity-50 border">
                        <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                             style="width: 44px; height: 44px; background-color: #003b73; font-size: 0.95rem;">
                            AF
                        </div>
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 0.95rem;">
                                <?= $e($detailSeminar['mahasiswa']['nama']) ?>
                            </div>
                            <div class="text-muted small">
                                NIM <?= $e($detailSeminar['mahasiswa']['nim']) ?> · <?= $e($detailSeminar['mahasiswa']['prodi']) ?> · <?= $e($detailSeminar['mahasiswa']['kelas']) ?>
                            </div>
                            <div class="text-secondary small mt-1" style="font-size: 0.75rem;">
                                +1 anggota tim: <?= $e($detailSeminar['mahasiswa']['tim']) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: JUDUL -->
                <div class="mb-3">
                    <div class="fw-bold text-uppercase mb-2" style="font-size: 0.7rem; letter-spacing: 0.05em; color: #004684;">
                        JUDUL
                    </div>
                    <div class="p-3 rounded-3 bg-light bg-opacity-50 border">
                        <div class="fw-bold text-dark" style="font-size: 0.95rem; line-height: 1.4;">
                            "<?= $e($detailSeminar['judul']) ?>"
                        </div>
                        <div class="text-muted fst-italic small mt-1">
                            <?= $e($detailSeminar['subjudul']) ?>
                        </div>
                    </div>
                </div>

                <!-- Section 3: WAKTU & LOKASI -->
                <div class="mb-3">
                    <div class="fw-bold text-uppercase mb-2" style="font-size: 0.7rem; letter-spacing: 0.05em; color: #004684;">
                        WAKTU & LOKASI
                    </div>
                    <div class="p-3 rounded-3 border bg-white">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                            <div>
                                <div class="fw-bold text-dark"><?= $e($detailSeminar['waktu']['tanggal']) ?></div>
                                <div class="text-muted small"><?= $e($detailSeminar['waktu']['jam']) ?></div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-pill border border-info text-info px-3 py-2 fw-semibold" style="font-size: 0.75rem;">
                                    <i class="bi bi-camera-video me-1"></i> ONLINE
                                </span>
                                <a href="<?= $e($detailSeminar['waktu']['meeting']) ?>" target="_blank"
                                   class="btn btn-sm text-white px-3 py-2 fw-medium rounded-3"
                                   style="background-color: #003b73; font-size: 0.8rem;">
                                    <i class="bi bi-box-arrow-up-right me-1"></i> Buka Tautan Meeting
                                </a>
                            </div>
                        </div>
                        <div class="text-muted small d-flex align-items-center gap-1 mt-2" style="font-size: 0.75rem;">
                            <i class="bi bi-clock"></i> Mahasiswa hadir 30 menit sebelum jadwal
                        </div>
                    </div>
                </div>

                <!-- Section 4: DEWAN PENGUJI & PEMBIMBING -->
                <div>
                    <div class="fw-bold text-uppercase mb-2" style="font-size: 0.7rem; letter-spacing: 0.05em; color: #004684;">
                        DEWAN PENGUJI & PEMBIMBING
                    </div>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($detailSeminar['dewan'] as $d): ?>
                        <div class="d-flex align-items-center gap-3 p-2 px-3 rounded-3 border <?= $d['is_user'] ? 'border-primary-subtle' : '' ?>"
                             style="background-color: <?= $d['is_user'] ? '#eaf4ff' : '#ffffff' ?>;">
                            <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-semibold flex-shrink-0"
                                 style="width: 38px; height: 38px; background-color: #003b73; font-size: 0.85rem;">
                                <?= $e($d['inisial']) ?>
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-bold text-dark" style="font-size: 0.875rem;">
                                    <?= $e($d['nama']) ?>
                                    <?php if ($d['is_user']): ?>
                                    <span class="badge rounded-pill bg-primary ms-1" style="font-size: 0.65rem; padding: 2px 8px;">Anda</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-muted small" style="font-size: 0.75rem;">
                                    <?= $e($d['peran']) ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<!-- ============================================================== -->
<!-- MODAL 2: Buat Slot Bimbingan Baru (Image 3) -->
<!-- ============================================================== -->
<div class="modal fade" id="modalTambahJadwal" tabindex="-1" aria-labelledby="modalTambahJadwalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content rounded-4 border-0 shadow-lg p-3">
            <!-- Modal Header -->
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 44px; height: 44px; background-color: #e0f2fe; color: #0284c7;">
                        <i class="bi bi-calendar-plus fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalTambahJadwalLabel" style="font-size: 1.25rem;">
                            Buat Slot Bimbingan Baru
                        </h5>
                        <p class="text-muted small mb-0">
                            Tentukan tanggal, waktu, dan kuota mahasiswa untuk dikirimkan ke mahasiswa bimbingan.
                        </p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body pt-4">
                <div class="row g-4">
                    <!-- Left Column: Mini Calendar Picker -->
                    <div class="col-12 col-lg-5 border-end">
                        <div class="fw-bold text-dark mb-3 d-flex align-items-center gap-2" style="font-size: 0.9rem;">
                            <span class="text-primary">●</span> Pilih Tanggal Bimbingan yang Diinginkan
                        </div>

                        <!-- Mini Calendar Box -->
                        <div class="border rounded-4 p-3 bg-white">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="fw-semibold text-dark small d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-calendar3 text-primary"></i> Jadwal
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-sm btn-light border-0 p-1"><i class="bi bi-chevron-left"></i></button>
                                    <span class="fw-bold small text-dark">Januari 2026</span>
                                    <button type="button" class="btn btn-sm btn-light border-0 p-1"><i class="bi bi-chevron-right"></i></button>
                                </div>
                            </div>

                            <table class="table table-borderless text-center mb-0 mini-cal-table" style="font-size: 0.75rem;">
                                <thead>
                                    <tr class="text-muted fw-semibold">
                                        <th>MIN</th>
                                        <th>SEN</th>
                                        <th>SEL</th>
                                        <th>RAB</th>
                                        <th>KAM</th>
                                        <th>JUM</th>
                                        <th>SAB</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="text-muted opacity-50">28</td>
                                        <td class="text-muted opacity-50">29</td>
                                        <td class="text-muted opacity-50">30</td>
                                        <td class="text-muted opacity-50">31</td>
                                        <td>1</td>
                                        <td>2</td>
                                        <td>3</td>
                                    </tr>
                                    <tr>
                                        <td>4</td>
                                        <td>5</td>
                                        <td>6</td>
                                        <td>7</td>
                                        <td>8</td>
                                        <td>9</td>
                                        <td>10</td>
                                    </tr>
                                    <tr>
                                        <td>11</td>
                                        <!-- 12 Selected -->
                                        <td>
                                            <div class="d-inline-flex flex-column align-items-center justify-content-center p-1 rounded-2 border border-primary text-primary fw-bold"
                                                 style="width: 28px; height: 28px; background-color: #f0f7ff;">
                                                <span>12</span>
                                                <span style="font-size: 6px; line-height: 1;">●</span>
                                            </div>
                                        </td>
                                        <td>13</td>
                                        <td>14</td>
                                        <td>15</td>
                                        <td>16</td>
                                        <td>17</td>
                                    </tr>
                                    <tr>
                                        <td>18</td>
                                        <td>19</td>
                                        <td>20</td>
                                        <!-- 21 Selected -->
                                        <td>
                                            <div class="d-inline-flex flex-column align-items-center justify-content-center p-1 rounded-2 border border-primary text-primary fw-bold"
                                                 style="width: 28px; height: 28px; background-color: #f0f7ff;">
                                                <span>21</span>
                                                <span style="font-size: 6px; line-height: 1;">●</span>
                                            </div>
                                        </td>
                                        <td>22</td>
                                        <td>23</td>
                                        <td>24</td>
                                    </tr>
                                    <tr>
                                        <td>25</td>
                                        <td>26</td>
                                        <td>27</td>
                                        <td>28</td>
                                        <td>29</td>
                                        <td>30</td>
                                        <td>31</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Right Column: Date & Time Settings -->
                    <div class="col-12 col-lg-7">
                        <div class="fw-bold text-uppercase mb-3" style="font-size: 0.8rem; letter-spacing: 0.05em; color: #004684;">
                            TANGGAL & WAKTU BIMBINGAN (WIB)
                        </div>

                        <div class="d-flex flex-column gap-3 mb-4">
                            <!-- Slot 1 -->
                            <div class="border rounded-3 p-3 bg-white">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="fw-bold text-dark d-inline-flex align-items-center gap-2" style="font-size: 0.9rem;">
                                        <i class="bi bi-calendar3 text-primary"></i> 12 Januari 2026
                                    </div>
                                    <span class="badge rounded-pill px-3 py-1 fw-medium" style="background-color: #e0f2fe; color: #0284c7; font-size: 0.75rem;">
                                        Senin
                                    </span>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label text-muted small mb-1" style="font-size: 0.75rem;">Jam Mulai</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-white"><i class="bi bi-clock"></i></span>
                                            <input type="text" class="form-control" value="10:00">
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label text-muted small mb-1" style="font-size: 0.75rem;">Jam Selesai</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-white"><i class="bi bi-clock"></i></span>
                                            <input type="text" class="form-control" value="12:00 WIB">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Slot 2 -->
                            <div class="border rounded-3 p-3 bg-white">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="fw-bold text-dark d-inline-flex align-items-center gap-2" style="font-size: 0.9rem;">
                                        <i class="bi bi-calendar3 text-primary"></i> 21 Januari 2026
                                    </div>
                                    <span class="badge rounded-pill px-3 py-1 fw-medium" style="background-color: #e0f2fe; color: #0284c7; font-size: 0.75rem;">
                                        Rabu
                                    </span>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label text-muted small mb-1" style="font-size: 0.75rem;">Jam Mulai</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-white"><i class="bi bi-clock"></i></span>
                                            <input type="text" class="form-control" value="10:00">
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label text-muted small mb-1" style="font-size: 0.75rem;">Jam Selesai</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-white"><i class="bi bi-clock"></i></span>
                                            <input type="text" class="form-control" value="12:00 WIB">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Kuota Slot -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="fw-bold text-uppercase" style="font-size: 0.8rem; letter-spacing: 0.05em; color: #004684;">
                                    KUOTA SLOT MAHASISWA
                                </div>
                                <div class="text-muted small" style="font-size: 0.75rem;">
                                    Maksimum per sesi: 8 Orang
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between p-2 px-3 border rounded-3 bg-light bg-opacity-50">
                                <button type="button" class="btn btn-sm btn-white border px-3 fw-bold" onclick="ubahKuota(-1)">−</button>
                                <span class="fw-semibold text-dark" id="kuotaLabel" style="font-size: 0.875rem;">
                                    4 Mahasiswa Per Sesi Bimbingan
                                </span>
                                <button type="button" class="btn btn-sm btn-white border px-3 fw-bold" onclick="ubahKuota(1)">+</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer border-0 pt-0 d-flex justify-content-between">
                <button type="button" class="btn btn-outline-danger px-4 rounded-3" data-bs-dismiss="modal">
                    Batal
                </button>
                <button type="button"
                        class="btn text-white px-4 rounded-3"
                        style="background-color: #003b73;"
                        onclick="alert('Jadwal bimbingan baru berhasil disimpan!'); bootstrap.Modal.getInstance(document.getElementById('modalTambahJadwal')).hide();">
                    Simpan Jadwal Bimbingan
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let kuota = 4;
function ubahKuota(delta) {
    kuota = Math.max(1, Math.min(8, kuota + delta));
    document.getElementById('kuotaLabel').textContent = kuota + ' Mahasiswa Per Sesi Bimbingan';
}

function filterKategori(kat, e) {
    if (e) e.preventDefault();
    document.getElementById('labelKategori').textContent = kat;
}
</script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>


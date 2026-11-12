<?php
global $page;
$page     = $page ?? '';
$authUser = $_SESSION['user'] ?? null;

// ---------- konfigurasi sidebar ----------
$tahunAjaran  = '2025/2026 Ganjil';
$logoApp      = BASE_URL . '/assets/img/logoTIK.png';
$logoInstansi = BASE_URL . '/assets/img/logoPNJ.png';

$userRole = $_SESSION['user_tipe'] ?? 'dosen';
$rolePrefix = strtolower($userRole);
if (strpos($_SERVER['REQUEST_URI'] ?? '', '/dosen') !== false) {
    $rolePrefix = 'dosen';
} elseif (strpos($_SERVER['REQUEST_URI'] ?? '', '/komite') !== false) {
    $rolePrefix = 'komite';
} elseif (strpos($_SERVER['REQUEST_URI'] ?? '', '/mahasiswa') !== false) {
    $rolePrefix = 'mahasiswa';
}
$dashboardUrl = BASE_URL . '/' . $rolePrefix . '/dashboard';
$jadwalUrl    = BASE_URL . '/' . $rolePrefix . '/jadwal';
$isDashboardActive = strpos($_SERVER['REQUEST_URI'] ?? '', '/dashboard') !== false;
$isJadwalActive    = strpos($_SERVER['REQUEST_URI'] ?? '', '/jadwal') !== false;

// Default name & avatar matching screenshot: Dr. Supriyanto, M.T (SP)
$userName = trim($authUser['name'] ?? 'Dr. Supriyanto, M.T');
$initials = 'SP';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIDANG - Sistem Akademik PTN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<div class="d-flex vh-100 overflow-hidden" id="appShell">

    <!-- ===================== SIDEBAR ===================== -->
    <aside class="flex-shrink-0 align-self-start sticky-lg-top vh-100">
        <div class="offcanvas-lg offcanvas-start h-100 border-0" tabindex="-1" id="sidebar"
             aria-label="Menu utama" style="--bs-offcanvas-width: 240px;">
            <div class="offcanvas-body p-0 h-100">
                <div class="d-flex flex-column h-100 text-white" style="width: 240px; background-color: var(--bg-side);">

                    <!-- brand -->
                    <div class="d-flex flex-shrink-0 align-items-center gap-2 px-3 border-bottom border-light border-opacity-10 text-white text-decoration-none" style="height: 60px;">
                        <div class="d-flex align-items-center justify-content-center text-white fw-bold rounded-2 flex-shrink-0"
                             style="width: 34px; height: 34px; background-color: #0284c7; font-size: 1.15rem; box-shadow: 0 2px 4px rgba(0,0,0,0.15);">
                            S
                        </div>
                        <div class="lh-sm">
                            <div class="fs-6 fw-bold lh-1" style="letter-spacing: 0.08rem;">SIDANG</div>
                            <div class="text-uppercase fw-semibold mt-1"
                                 style="font-size: .52rem; letter-spacing: .05em; color: #38bdf8;">
                                SISTEM AKADEMIK PTN
                            </div>
                        </div>
                    </div>

                    <!-- menu -->
                    <nav class="flex-grow-1 overflow-y-auto py-2 px-2">
                        <div class="list-group list-group-flush sb-list" style="font-size: 0.775rem;">

                            <!-- Dasbor -->
                            <a href="<?= BASE_URL ?>/dosen/dashboard"
                               class="list-group-item list-group-item-action d-flex align-items-center gap-3 px-3 py-2 text-decoration-none rounded-2 <?= $isDashboardActive ? 'active' : '' ?>">
                                <i class="bi bi-grid fs-6"></i>
                                <span>Dasbor</span>
                            </a>
 
                            <!-- Manajemen Akun -->
                            <div class="sb-group">
                                <a href="#sbGroupAkun"
                                   class="list-group-item list-group-item-action sb-toggle d-flex align-items-center gap-3 px-2 py-1  text-decoration-none"
                                   data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="sbGroupAkun">
                                    <i class="bi bi-person-gear fs-6"></i>
                                    <span>Manajemen Akun</span>
                                    <i class="bi bi-chevron-up sb-chevron ms-auto"></i>
                                </a>
                                <div class="collapse show" id="sbGroupAkun">
                                    <a href="<?= BASE_URL ?>/komite/mahasiswa"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none <?= $page === '/komite/mahasiswa' ? 'active' : '' ?>">Manajemen Mahasiswa</a>
                                    <a href="<?= BASE_URL ?>/komite/dosen"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none <?= $page === '/komite/dosen' ? 'active' : '' ?>">Manajemen Dosen</a>
                                </div>
                            </div>
 
                            <!-- Manajemen Role -->
                            <a href="#"
                               class="list-group-item list-group-item-action d-flex align-items-center gap-3 px-2 py-1  text-decoration-none">
                                <i class="bi bi-shield-check fs-6"></i>
                                <span>Manajemen Role</span>
                            </a>
 
                            <!-- Manajemen Kegiatan -->
                            <a href="<?= BASE_URL ?>/komite/kegiatan"
                                class="list-group-item list-group-item-action d-flex align-items-center gap-3 px-2 py-1 text-decoration-none <?= $page === '/komite/kegiatan' ? 'active' : '' ?>">
                                 <i class="bi bi-calendar3 fs-6"></i>
                                 <span>Manajemen Kegiatan</span>
                            </a>
 
                            <!-- Manajemen Skripsi -->
                            <div class="sb-group">
                                <a href="#sbGroupSkripsi"
                                   class="list-group-item list-group-item-action sb-toggle d-flex align-items-center gap-3 px-2 py-1  text-decoration-none"
                                   data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="sbGroupSkripsi">
                                    <i class="bi bi-mortarboard fs-6"></i>
                                    <span>Manajemen Skripsi</span>
                                    <i class="bi bi-chevron-up sb-chevron ms-auto"></i>
                                </a>
                                <div class="collapse show" id="sbGroupSkripsi">
                                    <a href="#"
                                       class="list-group-item list-group-item-action py-1 ps-5 pe-3  text-decoration-none">Pengajuan Proposal</a>
                                    <a href="#"
                                       class="list-group-item list-group-item-action py-1 ps-5 pe-3  text-decoration-none">Skripsi</a>
                                </div>
                            </div>
 
                            <!-- Manajemen Bimbingan -->
                            <div class="sb-group">
                                <a href="#sbGroupBimbingan"
                                   class="list-group-item list-group-item-action sb-toggle d-flex align-items-center gap-3 px-3 py-2 text-decoration-none"
                                   data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="sbGroupBimbingan">
                                    <i class="bi bi-book fs-6"></i>
                                    <span>Bimbingan</span>
                                    <i class="bi bi-chevron-up sb-chevron ms-auto"></i>
                                </a>
                                <div class="collapse show" id="sbGroupBimbingan">
                                    <div class="d-flex flex-column gap-1 py-1 px-1">
                                        <a href="<?= BASE_URL ?>/dosen/mahasiswa-bimbingan"
                                           class="list-group-item list-group-item-action py-1 px-3 small fw-semibold text-decoration-none rounded-2 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', '/mahasiswa-bimbingan') !== false) ? 'active' : '' ?>" style="font-size: 0.75rem;">Mahasiswa Bimbingan</a>
                                        <a href="<?= BASE_URL ?>/dosen/bimbingan-proposal"
                                           class="list-group-item list-group-item-action py-1 px-3 small fw-semibold text-decoration-none rounded-2 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', '/bimbingan-proposal') !== false) ? 'active' : '' ?>" style="font-size: 0.75rem;">Bimbingan Proposal</a>
                                        <a href="<?= BASE_URL ?>/dosen/bimbingan-skripsi"
                                           class="list-group-item list-group-item-action py-1 px-3 small fw-semibold text-decoration-none rounded-2 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', '/bimbingan-skripsi') !== false) ? 'active' : '' ?>" style="font-size: 0.75rem;">Bimbingan Skripsi</a>
                                    </div>
                                </div>
                            </div>

                            <!-- Seminar Proposal -->
                            <div class="sb-group">
                                <a href="#sbGroupSempro"
                                   class="list-group-item list-group-item-action sb-toggle d-flex align-items-center gap-3 px-3 py-2 text-decoration-none"
                                   data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="sbGroupSempro">
                                    <i class="bi bi-card-checklist fs-6"></i>
                                    <span>Seminar Proposal</span>
                                    <i class="bi bi-chevron-up sb-chevron ms-auto"></i>
                                </a>
                                <div class="collapse show" id="sbGroupSempro">
                                    <div class="d-flex flex-column gap-1 py-1 px-1">
                                        <a href="<?= BASE_URL ?>/dosen/pengajuan-seminar"
                                           class="list-group-item list-group-item-action py-1 px-3 small fw-semibold text-decoration-none rounded-2 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', '/pengajuan-seminar') !== false) ? 'active' : '' ?>" style="font-size: 0.75rem;">Pengajuan Seminar Proposal</a>
                                        <a href="<?= BASE_URL ?>/dosen/revisi-proposal"
                                           class="list-group-item list-group-item-action py-1 px-3 small fw-semibold text-decoration-none rounded-2 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', '/revisi-proposal') !== false) ? 'active' : '' ?>" style="font-size: 0.75rem;">Revisi Proposal</a>
                                    </div>
                                </div>
                            </div>

                            <!-- Sidang Skripsi -->
                            <div class="sb-group">
                                <a href="#sbGroupSidang"
                                   class="list-group-item list-group-item-action sb-toggle d-flex align-items-center gap-3 px-3 py-2 text-decoration-none"
                                   data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="sbGroupSidang">
                                    <i class="bi bi-mortarboard fs-6"></i>
                                    <span>Sidang Skripsi</span>
                                    <i class="bi bi-chevron-up sb-chevron ms-auto"></i>
                                </a>
                                <div class="collapse show" id="sbGroupSidang">
                                    <div class="d-flex flex-column gap-1 py-1 px-1">
                                        <a href="<?= BASE_URL ?>/dosen/pengajuan-sidang"
                                           class="list-group-item list-group-item-action py-1 px-3 small fw-semibold text-decoration-none rounded-2 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', '/pengajuan-sidang') !== false) ? 'active' : '' ?>" style="font-size: 0.75rem;">Pengajuan Sidang Skripsi</a>
                                        <a href="<?= BASE_URL ?>/dosen/penilaian-skripsi"
                                           class="list-group-item list-group-item-action py-1 px-3 small fw-semibold text-decoration-none rounded-2 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', '/penilaian-skripsi') !== false) ? 'active' : '' ?>" style="font-size: 0.75rem;">Penilaian Skripsi</a>
                                        <a href="<?= BASE_URL ?>/dosen/revisi-skripsi"
                                           class="list-group-item list-group-item-action py-1 px-3 small fw-semibold text-decoration-none rounded-2 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', '/revisi-skripsi') !== false) ? 'active' : '' ?>" style="font-size: 0.75rem;">Revisi Skripsi</a>
                                    </div>
                                </div>
                            </div>

                            <!-- Rekap Hasil -->
                            <div class="sb-group">
                                <a href="#sbGroupRekap"
                                   class="list-group-item list-group-item-action sb-toggle d-flex align-items-center gap-3 px-3 py-2 text-decoration-none"
                                   data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="sbGroupRekap">
                                    <i class="bi bi-bar-chart fs-6"></i>
                                    <span>Rekap Hasil</span>
                                    <i class="bi bi-chevron-up sb-chevron ms-auto"></i>
                                </a>
                                <div class="collapse show" id="sbGroupRekap">
                                    <div class="d-flex flex-column gap-1 py-1 px-1">
                                        <a href="<?= BASE_URL ?>/dosen/rekap-seminar"
                                           class="list-group-item list-group-item-action py-1 px-3 small fw-semibold text-decoration-none rounded-2 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', '/rekap-seminar') !== false) ? 'active' : '' ?>" style="font-size: 0.75rem;">Seminar Proposal</a>
                                        <a href="<?= BASE_URL ?>/dosen/rekap-skripsi"
                                           class="list-group-item list-group-item-action py-1 px-3 small fw-semibold text-decoration-none rounded-2 <?= (strpos($_SERVER['REQUEST_URI'] ?? '', '/rekap-skripsi') !== false) ? 'active' : '' ?>" style="font-size: 0.75rem;">Sidang Skripsi</a>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </nav>

                    <!-- footer sidebar -->
                    <div class="d-flex flex-shrink-0 align-items-center gap-2 px-3 border-top border-light border-opacity-10 bg-black bg-opacity-25" style="height: 60px;">
                        <div class="rounded-2 d-flex align-items-center justify-content-center text-white flex-shrink-0"
                             style="width: 32px; height: 32px; background-color: #0c3e76;">
                            <i class="bi bi-shield-check text-info fs-6"></i>
                        </div>
                        <div class="lh-sm">
                            <div class="fw-bold text-uppercase text-white" style="font-size: .68rem; letter-spacing: 0.02em;">KEMENTERIAN DIKBUDRISTEK</div>
                            <div class="text-white text-opacity-50" style="font-size: .625rem;">Portal Terpadu PTN v4.2</div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </aside>

    <!-- ===================== MAIN ===================== -->
    <div class="main flex-grow-1 d-flex flex-column">

        <!-- ===================== TOPBAR ===================== -->
        <header class="navbar flex-shrink-0 py-0 bg-white border-bottom border-info-subtle sticky-top px-3 px-lg-4 flex-nowrap"
                style="height: 56px;">

            <!-- kiri: tombol menu (mobile) + breadcrumb -->
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-light btn-sm d-lg-none"
                        data-bs-toggle="offcanvas" data-bs-target="#sidebar"
                        aria-controls="sidebar" aria-label="Menu">
                    <i class="bi bi-list"></i>
                </button>

                <nav class="small" aria-label="breadcrumb">
                    <ol class="breadcrumb flex-nowrap align-items-center mb-0">
                        <li class="breadcrumb-item">
                            <a href="<?= BASE_URL ?>/" class="text-body" aria-label="Beranda">
                                <i class="bi bi-house fs-6"></i>
                            </a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="<?= BASE_URL ?>/dosen/dashboard" class="text-secondary text-decoration-none">Portal Akademik</a>
                        </li>
                        <li class="breadcrumb-item active text-body" aria-current="page">Portal Mahasiswa</li>
                        <li class="ms-2">
                            <span class="badge rounded-pill fw-medium" style="background-color: #eaf3fd; color: #004684; font-size: 0.75rem;">
                                T.A. 2025/2026 Ganjil
                            </span>
                        </li>
                    </ol>
                </nav>
            </div>

            <!-- kanan: notifikasi + user -->
            <div class="ms-auto d-flex align-items-center">
                <button type="button" class="btn btn-link text-secondary p-2 me-3 position-relative" aria-label="Notifikasi">
                    <i class="bi bi-bell fs-5"></i>
                    <span class="position-absolute top-2 start-50 translate-middle p-1 bg-danger border border-light rounded-circle" style="width: 7px; height: 7px;"></span>
                </button>

                <div class="dropdown ps-4 border-start">
                    <a href="#" class="d-flex align-items-center gap-3 text-body text-decoration-none"
                       data-bs-toggle="dropdown" aria-expanded="false" role="button">
                        <span class="small fw-medium d-none d-sm-inline"><?= htmlspecialchars($userName) ?></span>
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-semibold flex-shrink-0"
                              style="width: 35px; height: 35px; background-color: #0B4A8B; font-size: .8rem;"><?= htmlspecialchars($initials) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li>
                            <form action="<?= BASE_URL ?>/auth/logout" method="POST" class="m-0">
                                <button type="submit" class="dropdown-item">
                                    <i class="bi bi-box-arrow-right me-2"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <div class="flex-grow-1 overflow-auto px-3 py-2">

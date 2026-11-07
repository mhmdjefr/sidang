<?php
global $page;
$page     = $page ?? '';
$authUser = $_SESSION['user'] ?? null;

// ---------- konfigurasi sidebar ----------
$tahunAjaran  = '2026/2026';
$logoApp      = BASE_URL . '/assets/img/logoTIK.png';
$logoInstansi = BASE_URL . '/assets/img/logoPNJ.png';

$menu = [
    ['label' => 'Dasbor', 'icon' => 'bi-grid', 'url' => 'dasbor'],

    ['label' => 'Manajemen Akun', 'icon' => 'bi-person-gear', 'children' => [
        ['label' => 'Manajemen Mahasiswa', 'url' => 'komite-mahasiswa'],
        ['label' => 'Manajemen Dosen',     'url' => 'komite-dosen'],
    ]],

    ['label' => 'Manajemen Role',     'icon' => 'bi-shield-check', 'url' => 'role'],
    ['label' => 'Manajemen Kegiatan', 'icon' => 'bi-calendar3',    'url' => 'kegiatan'],

    ['label' => 'Manajemen Skripsi', 'icon' => 'bi-mortarboard', 'children' => [
        ['label' => 'Pengajuan Proposal', 'url' => 'skripsi/pengajuan-proposal'],
        ['label' => 'Skripsi',            'url' => 'skripsi/skripsi'],
    ]],

    ['label' => 'Manajemen Bimbingan', 'icon' => 'bi-book', 'children' => [
        ['label' => 'Pembagian Bimbingan', 'url' => 'bimbingan/pembagian-bimbingan'],
        ['label' => 'Bimbingan Proposal',  'url' => 'bimbingan/bimbingan-proposal'],
        ['label' => 'Bimbingan Skripsi',   'url' => 'bimbingan/bimbingan-skripsi'],
    ]],

    ['label' => 'Manajemen Seminar', 'icon' => 'bi-person-workspace', 'children' => [
        ['label' => 'Pengajuan Seminar',   'url' => 'seminar/pengajuan-seminar'],
        ['label' => 'Penjadwalan Seminar', 'url' => 'seminar/penjadwalan-seminar'],
    ]],

    ['label' => 'Manajemen Sidang', 'icon' => 'bi-people', 'children' => [
        ['label' => 'Pengajuan Sidang',   'url' => 'sidang/pengajuan-sidang'],
        ['label' => 'Penjadwalan Sidang', 'url' => 'sidang/penjadwalan-sidang'],
    ]],

    ['label' => 'Manajemen Nilai', 'icon' => 'bi-bar-chart', 'children' => [
        ['label' => 'Nilai Proposal', 'url' => 'nilai/nilai-proposal'],
        ['label' => 'Nilai Skripsi',  'url' => 'nilai/nilai-skripsi'],
    ]],
];

if (empty($breadcrumbs)) {
    $breadcrumbs = [];
    foreach ($menu as $item) {
        if (!empty($item['children'])) {
            foreach ($item['children'] as $child) {
                if ($page === $child['url']) {
                    $breadcrumbs = [['label' => $item['label']], ['label' => $child['label']]];
                }
            }
        } elseif ($page === $item['url']) {
            $breadcrumbs = [['label' => $item['label']]];
        }
    }
}
 
// ---------- inisial avatar (Asih Sukaesih -> AS) ----------
$userName = trim($authUser['name'] ?? '');
$initials = '';
if ($userName !== '') {
    foreach (array_slice(preg_split('/\s+/', $userName), 0, 2) as $word) {
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIDANG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
 
<div class="d-flex min-vh-100" id="appShell">
 
    <!-- ===================== SIDEBAR ===================== -->
    <aside class="flex-shrink-0 align-self-start sticky-lg-top vh-100">
        <div class="offcanvas-lg offcanvas-start h-100 border-0" tabindex="-1" id="sidebar"
             aria-label="Menu utama" style="--bs-offcanvas-width: 280px;">
            <div class="offcanvas-body p-0 h-100">
                <div class="d-flex flex-column h-100 text-white" style="width: 280px; background-color: var(--bg-side);">
 
                    <!-- brand -->
                    <div class="d-flex flex-shrink-0 align-items-center gap-3 px-4 border-bottom border-light border-opacity-25 text-white text-decoration-none" style="height: var(--topbar-h);">
                        <img src="<?= BASE_URL ?>/assets/img/logoTIK.png" alt="" width="40" height="40" class="flex-shrink-0 object-fit-contain">
                        <div>
                            <div class="fs-5 fw-bold lh-1">SIDANG</div>
                            <div class="text-uppercase fw-medium lh-sm mt-1"
                                 style="font-size: .5rem; letter-spacing: .04em; color: var(--color-tertiary);">
                                Sistem Penilaian Sempro dan Skripsi
                            </div>
                        </div>
                    </div>
 
                    <!-- menu -->
                    <nav class="flex-grow-1 overflow-y-auto py-3">
                        <div class="list-group list-group-flush sb-list">
 
                            <!-- Dasbor -->
                            <a href="#"
                               class="list-group-item list-group-item-action d-flex align-items-center gap-3 px-3 py-2 small fw-semibold text-decoration-none">
                                <i class="bi bi-grid fs-6"></i>
                                <span>Dasbor</span>
                            </a>
 
                            <!-- Manajemen Akun -->
                            <div class="sb-group">
                                <a href="#sbGroupAkun"
                                   class="list-group-item list-group-item-action sb-toggle d-flex align-items-center gap-3 px-3 py-2 small fw-semibold text-decoration-none"
                                   data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="sbGroupAkun">
                                    <i class="bi bi-person-gear fs-6"></i>
                                    <span>Manajemen Akun</span>
                                    <i class="bi bi-chevron-up sb-chevron ms-auto"></i>
                                </a>
                                <div class="collapse show" id="sbGroupAkun">
                                    <a href="<?= BASE_URL ?>/komite-mahasiswa"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none <?= $page === 'komite-mahasiswa' ? 'active' : '' ?>">Manajemen Mahasiswa</a>
                                    <a href="<?= BASE_URL ?>/komite-dosen"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none <?= $page === 'komite-dosen' ? 'active' : '' ?>">Manajemen Dosen</a>
                                </div>
                            </div>
 
                            <!-- Manajemen Role -->
                            <a href="#"
                               class="list-group-item list-group-item-action d-flex align-items-center gap-3 px-3 py-2 small fw-semibold text-decoration-none">
                                <i class="bi bi-shield-check fs-6"></i>
                                <span>Manajemen Role</span>
                            </a>
 
                            <!-- Manajemen Kegiatan -->
                            <a href="#"
                               class="list-group-item list-group-item-action d-flex align-items-center gap-3 px-3 py-2 small fw-semibold text-decoration-none">
                                <i class="bi bi-calendar3 fs-6"></i>
                                <span>Manajemen Kegiatan</span>
                            </a>
 
                            <!-- Manajemen Skripsi -->
                            <div class="sb-group">
                                <a href="#sbGroupSkripsi"
                                   class="list-group-item list-group-item-action sb-toggle d-flex align-items-center gap-3 px-3 py-2 small fw-semibold text-decoration-none"
                                   data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="sbGroupSkripsi">
                                    <i class="bi bi-mortarboard fs-6"></i>
                                    <span>Manajemen Skripsi</span>
                                    <i class="bi bi-chevron-up sb-chevron ms-auto"></i>
                                </a>
                                <div class="collapse show" id="sbGroupSkripsi">
                                    <a href="#"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none">Pengajuan Proposal</a>
                                    <a href="#"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none">Skripsi</a>
                                </div>
                            </div>
 
                            <!-- Manajemen Bimbingan -->
                            <div class="sb-group">
                                <a href="#sbGroupBimbingan"
                                   class="list-group-item list-group-item-action sb-toggle d-flex align-items-center gap-3 px-3 py-2 small fw-semibold text-decoration-none"
                                   data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="sbGroupBimbingan">
                                    <i class="bi bi-book fs-6"></i>
                                    <span>Manajemen Bimbingan</span>
                                    <i class="bi bi-chevron-up sb-chevron ms-auto"></i>
                                </a>
                                <div class="collapse show" id="sbGroupBimbingan">
                                    <a href="#"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none">Pembagian Bimbingan</a>
                                    <a href="#"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none">Bimbingan Proposal</a>
                                    <a href="#"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none">Bimbingan Skripsi</a>
                                </div>
                            </div>
 
                            <!-- Manajemen Seminar -->
                            <div class="sb-group">
                                <a href="#sbGroupSeminar"
                                   class="list-group-item list-group-item-action sb-toggle d-flex align-items-center gap-3 px-3 py-2 small fw-semibold text-decoration-none"
                                   data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="sbGroupSeminar">
                                    <i class="bi bi-person-workspace fs-6"></i>
                                    <span>Manajemen Seminar</span>
                                    <i class="bi bi-chevron-up sb-chevron ms-auto"></i>
                                </a>
                                <div class="collapse show" id="sbGroupSeminar">
                                    <a href="#"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none">Pengajuan Seminar</a>
                                    <a href="#"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none">Penjadwalan Seminar</a>
                                </div>
                            </div>
 
                            <!-- Manajemen Sidang -->
                            <div class="sb-group">
                                <a href="#sbGroupSidang"
                                   class="list-group-item list-group-item-action sb-toggle d-flex align-items-center gap-3 px-3 py-2 small fw-semibold text-decoration-none"
                                   data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="sbGroupSidang">
                                    <i class="bi bi-people fs-6"></i>
                                    <span>Manajemen Sidang</span>
                                    <i class="bi bi-chevron-up sb-chevron ms-auto"></i>
                                </a>
                                <div class="collapse show" id="sbGroupSidang">
                                    <a href="#"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none">Pengajuan Sidang</a>
                                    <a href="#"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none">Penjadwalan Sidang</a>
                                </div>
                            </div>
 
                            <!-- Manajemen Nilai -->
                            <div class="sb-group">
                                <a href="#sbGroupNilai"
                                   class="list-group-item list-group-item-action sb-toggle d-flex align-items-center gap-3 px-3 py-2 small fw-semibold text-decoration-none"
                                   data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="sbGroupNilai">
                                    <i class="bi bi-bar-chart fs-6"></i>
                                    <span>Manajemen Nilai</span>
                                    <i class="bi bi-chevron-up sb-chevron ms-auto"></i>
                                </a>
                                <div class="collapse show" id="sbGroupNilai">
                                    <a href="#"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none">Nilai Proposal</a>
                                    <a href="#"
                                       class="list-group-item list-group-item-action py-2 ps-5 pe-3 small fw-semibold text-decoration-none">Nilai Skripsi</a>
                                </div>
                            </div>
 
                        </div>
                    </nav>
 
                    <!-- footer sidebar -->
                    <div class="d-flex flex-shrink-0 align-items-center gap-3 px-4 border-top border-light border-opacity-25 bg-black bg-opacity-25" style="height: var(--topbar-h);">
                        <img src="<?= BASE_URL ?>/assets/img/logoPNJ.png" alt="" width="36" height="36" class="flex-shrink-0 object-fit-contain">
                        <div class="lh-sm">
                            <div class="fw-bold text-uppercase" style="font-size: .75rem;">Politeknik Negeri Jakarta</div>
                            <div class="opacity-75" style="font-size: .75rem;">2026/2026</div>
                        </div>
                    </div>
 
                </div>
            </div>
        </div>
    </aside>
 
    <!-- ===================== MAIN ===================== -->
    <div class="main flex-grow-1 d-flex flex-column">
 
        <!-- ===================== TOPBAR ===================== -->
        <header class="navbar bg-white border-bottom border-info-subtle sticky-top px-3 px-lg-4 flex-nowrap"
                style="height: var(--topbar-h);">
 
            <!-- kiri: tombol menu (mobile) + breadcrumb -->
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-light btn-sm d-lg-none"
                        data-bs-toggle="offcanvas" data-bs-target="#sidebar"
                        aria-controls="sidebar" aria-label="Menu">
                    <i class="bi bi-list"></i>
                </button>
 
                <nav class="small" aria-label="breadcrumb">
                    <ol class="breadcrumb flex-nowrap mb-0">
                        <li class="breadcrumb-item">
                            <a href="<?= BASE_URL ?>/" class="text-body" aria-label="Beranda">
                                <i class="bi bi-house fs-6"></i>
                            </a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="<?= BASE_URL ?>/dasbor" class="text-secondary text-decoration-none">Portal Akademik</a>
                        </li>
                        <li class="breadcrumb-item active text-body" aria-current="page">Portal Mahasiswa</li>
                    </ol>
                </nav>
            </div>
 
            <!-- kanan: notifikasi + user -->
            <div class="ms-auto d-flex align-items-center">
                <button type="button" class="btn btn-link text-secondary p-2 me-3" aria-label="Notifikasi">
                    <i class="bi bi-bell fs-5"></i>
                </button>
 
                <div class="dropdown ps-4 border-start">
                    <a href="#" class="d-flex align-items-center gap-3 text-body text-decoration-none"
                       data-bs-toggle="dropdown" aria-expanded="false" role="button">
                        <span class="small fw-medium d-none d-sm-inline">Asih Sukaesih</span>
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-semibold flex-shrink-0"
                              style="width: 40px; height: 40px; background-color: #0B4A8B; font-size: .8rem;">AS</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li>
                            <form action="<?= BASE_URL ?>/logout" method="POST" class="m-0">
                                <button type="submit" class="dropdown-item">
                                    <i class="bi bi-box-arrow-right me-2"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>
 
        <div class="flex-grow-1 p-4">
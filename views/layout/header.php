<?php
/**
 * views/layout/header.php
 *
 * Di-include dari view SETELAH variabel ini diisi:
 *   $slug        (wajib)    path lengkap halaman, mis. 'dosen/dasbor-pembimbing' (bentuk URL, kebab-case)
 *   $breadcrumb  (opsional) 'Rekap Nilai/Berita Acara' -> level 2 ke bawah
 *   $menuKey     (opsional) paksa menu tertentu, mis. 'dosen'. Berguna untuk
 *                halaman yang tidak ada di menu (form tambah/detail) pada role dosen.
 *
 * Membuka dokumen sampai <div class="flex-grow-1 overflow-auto ...">.
 * Penutupnya ada di footer.php. Sidebar ada di sidebar.php (di-include dari sini).
 * Menu: menu.php  |  Pengaturan umum: config.php
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$layoutConfig = require __DIR__ . '/config.php';
$allMenus     = require __DIR__ . '/menu.php';

$e        = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$menuHref = fn($url) => ($url === '' || $url === '#') ? '#' : BASE_URL . '/' . trim($url, '/');

$sessionProfile = '';
if (!empty($_SESSION['user_id'])) {
    require_once __DIR__ . '/../../core/AccessControl.php';
    $sessionProfile = strtolower((string) ($_SESSION['user_tipe'] ?? ''));
    $areas = ['komite', 'dosen', 'mahasiswa'];
    foreach ($areas as $area) {
        if (isset($allMenus[$area])) {
            $allMenus[$area] = AccessControl::filterMenu(
                $allMenus[$area],
                $_SESSION['user_id'],
                $sessionProfile
            );
        }
    }

    if (isset($allMenus[$sessionProfile])) {
        $combinedMenu = $allMenus[$sessionProfile];
        $areaLabels = [
            'komite' => 'Komite',
            'dosen' => 'Dosen',
            'mahasiswa' => 'Mahasiswa',
        ];
        foreach ($areas as $area) {
            if ($area === $sessionProfile || empty($allMenus[$area])) {
                continue;
            }

            foreach ($allMenus[$area] as &$item) {
                $item['label'] = $areaLabels[$area] . ' · ' . $item['label'];
            }
            unset($item);
            $combinedMenu = array_merge($combinedMenu, $allMenus[$area]);
        }
        $allMenus[$sessionProfile] = $combinedMenu;
    }
}

// ---------- normalisasi slug: URL dasbor berhenti di folder (komite/dasbor -> komite) ----------
$slug = trim((string) ($slug ?? ''), '/');
$slug = trim(preg_replace('#(^|/)dasbor$#', '', $slug), '/');

// ---------- cari item aktif di satu menu (url terpanjang menang; item 'exact' harus persis) ----------
$findActive = function (array $items) use ($slug) {
    $best = null;
    foreach ($items as $item) {
        $isGroup = !empty($item['children']);
        foreach ($isGroup ? $item['children'] : [$item] as $t) {
            $u = trim($t['url'] ?? '', '/');
            if ($u === '' || $u === '#') continue;

            $hit = ($slug === $u) || (empty($t['exact']) && strpos($slug, $u . '/') === 0);
            if ($hit && ($best === null || strlen($u) > strlen($best['url']))) {
                $best = ['url' => $u, 'item' => $t, 'group' => $isGroup ? $item : null];
            }
        }
    }
    return $best;
};

// ---------- tentukan menu ----------
// 1) $menuKey dari view (kalau ada)  2) menu yang memuat url halaman ini  3) segmen pertama slug
$requestedKey = $sessionProfile !== '' ? $sessionProfile : (string) ($menuKey ?? '');
$menuKey      = isset($allMenus[$requestedKey]) ? $requestedKey : '';
$active       = null;

if ($menuKey !== '') {
    $active = $findActive($allMenus[$menuKey]);
} else {
    foreach ($allMenus as $key => $items) {        // urutan di menu.php = prioritas jika url sama
        $found = $findActive($items);
        if ($found && ($active === null || strlen($found['url']) > strlen($active['url']))) {
            $active  = $found;
            $menuKey = $key;
        }
    }
    if ($menuKey === '') {
        $first = explode('/', $slug)[0];
        if (isset($allMenus[$first])) $menuKey = $first;
    }
}

$menu        = $allMenus[$menuKey] ?? [];
$activeUrl   = $active['url']   ?? null;
$activeItem  = $active['item']  ?? null;
$activeGroup = $active['group'] ?? null;
$homeUrl     = $menuHref($layoutConfig['home'][$menuKey] ?? '');   // lihat 'home' di config.php

// ---------- breadcrumb ----------
$labelUrl = [];   // label menu -> url, untuk melink bagian dari $breadcrumb
foreach ($menu as $item) {
    foreach (!empty($item['children']) ? $item['children'] : [$item] as $t) {
        $u = trim($t['url'] ?? '', '/');
        if ($u !== '' && $u !== '#') $labelUrl[$t['label']] = $labelUrl[$t['label']] ?? $u;
    }
}

$extra = array_values(array_filter(
    array_map('trim', explode('/', (string) ($breadcrumb ?? ''))),
    'strlen'
));

$crumbs = [];
if ($activeGroup) {
    $crumbs[] = ['label' => $activeGroup['label'], 'url' => null];   // grup hanya collapse
}
if ($activeItem) {
    $crumbs[] = ['label' => $activeItem['label'], 'url' => $extra ? $activeUrl : null];
}
foreach ($extra as $i => $part) {
    $isLast   = ($i === count($extra) - 1);
    $crumbs[] = ['label' => $part, 'url' => $isLast ? null : ($labelUrl[$part] ?? null)];
}

// ---------- profil: nama dari session (diisi saat login) ----------
$userName = trim((string) ($_SESSION['user_nama'] ?? ''));
if ($userName === '') {
    $userName = trim((string) ($_SESSION['user_email'] ?? '')) ?: 'Pengguna';
}
$initials = '';
foreach (array_slice(preg_split('/\s+/', $userName), 0, 2) as $word) {
    $initials .= mb_strtoupper(mb_substr($word, 0, 1));
}
$profileHref = in_array($sessionProfile, ['dosen', 'mahasiswa'], true)
    ? BASE_URL . '/' . $sessionProfile . '/profile'
    : null;

// ---------- notifikasi header ----------
$notifState = [
    'items'        => [],
    'unread_count' => 0,
    'total_count'  => 0,
];
if (!empty($_SESSION['user_id'])) {
    try {
        require_once __DIR__ . '/../../models/NotifikasiModel.php';
        $notifikasiModel = new NotifikasiModel();
        $notifState = $notifikasiModel->getNotificationsForAccount(
            (int) $_SESSION['user_id'],
            $sessionProfile,
            25
        );
    } catch (Throwable $ignored) {
        // Jangan gagalkan render halaman jika notifikasi gagal dimuat
    }
}
$notifItems       = $notifState['items'] ?? [];
$notifUnreadCount = (int) ($notifState['unread_count'] ?? 0);
$notifBadgeLabel  = $notifUnreadCount > 99 ? '99+' : (string) $notifUnreadCount;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($layoutConfig['appName']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../../assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>

<div class="d-flex vh-100 overflow-hidden" id="appShell">

    <?php require __DIR__ . '/sidebar.php'; ?>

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
                    <ol class="breadcrumb flex-nowrap mb-0">
                        <li class="breadcrumb-item">
                            <a href="<?= $e($homeUrl) ?>" class="text-body" aria-label="Beranda">
                                <i class="bi bi-house fs-6"></i>
                            </a>
                        </li>
                        <?php foreach ($crumbs as $i => $c): ?>
                            <?php if ($i === count($crumbs) - 1): ?>
                                <li class="breadcrumb-item active text-body" aria-current="page"><?= $e($c['label']) ?></li>
                            <?php elseif ($c['url']): ?>
                                <li class="breadcrumb-item">
                                    <a href="<?= $e($menuHref($c['url'])) ?>" class="text-secondary text-decoration-none"><?= $e($c['label']) ?></a>
                                </li>
                            <?php else: ?>
                                <li class="breadcrumb-item text-secondary"><?= $e($c['label']) ?></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ol>
                </nav>
            </div>

            <!-- kanan: notifikasi + user -->
            <div class="ms-auto d-flex align-items-center">
                <?php if (!empty($_SESSION['user_id'])): ?>
                <div class="dropdown notif-dropdown me-3"
                     id="notifDropdown"
                     data-fetch-url="<?= $e(BASE_URL . '/notifikasi') ?>"
                     data-mark-url="<?= $e(BASE_URL . '/notifikasi/store') ?>"
                     data-base-url="<?= $e(BASE_URL) ?>">
                    <button type="button"
                            class="btn btn-link text-secondary p-2 position-relative notif-bell-btn"
                            id="notifDropdownToggle"
                            data-bs-toggle="dropdown"
                            data-bs-auto-close="outside"
                            aria-expanded="false"
                            aria-label="Notifikasi">
                        <i class="bi bi-bell fs-5"></i>
                        <span class="notif-badge js-notif-badge<?= $notifUnreadCount > 0 ? '' : ' d-none' ?>"
                              aria-label="Notifikasi belum dibaca"><?= $e($notifBadgeLabel) ?></span>
                    </button>

                    <div class="dropdown-menu dropdown-menu-end notif-menu p-0 border-0 shadow-lg"
                         aria-labelledby="notifDropdownToggle">
                        <div class="notif-menu-header d-flex align-items-center justify-content-between gap-2 px-3 py-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold text-dark small">Notifikasi</span>
                                <span class="badge rounded-pill notif-count-pill js-notif-count-pill<?= $notifUnreadCount > 0 ? '' : ' d-none' ?>">
                                    <?= $notifUnreadCount ?> baru
                                </span>
                            </div>
                            <button type="button"
                                    class="btn btn-link btn-sm p-0 text-decoration-none notif-read-all-btn js-notif-read-all<?= $notifUnreadCount > 0 ? '' : ' d-none' ?>">
                                Tandai semua dibaca
                            </button>
                        </div>

                        <div class="notif-tabs d-flex gap-1 px-3 py-2 border-bottom">
                            <button type="button"
                                    class="btn btn-sm notif-tab-btn is-active js-notif-tab"
                                    data-filter="all">
                                Semua
                            </button>
                            <button type="button"
                                    class="btn btn-sm notif-tab-btn js-notif-tab"
                                    data-filter="unread">
                                Belum Dibaca
                            </button>
                        </div>

                        <div class="notif-list scroll-thin js-notif-list">
                            <?php if (empty($notifItems)): ?>
                                <div class="notif-empty text-center py-4 px-3 text-muted small">
                                    <i class="bi bi-bell-slash d-block fs-4 mb-2 opacity-50"></i>
                                    <div>Belum ada notifikasi terbaru.</div>
                                </div>
                            <?php else: ?>
                                <?php foreach ($notifItems as $notif): ?>
                                    <?php
                                    $tone     = preg_replace('/[^a-z]/', '', strtolower((string) ($notif['tone'] ?? 'primary'))) ?: 'primary';
                                    $icon     = preg_replace('/[^a-z0-9\-]/i', '', (string) ($notif['icon'] ?? 'bi-bell')) ?: 'bi-bell';
                                    $isUnread = empty($notif['is_read']);
                                    $itemHref = $menuHref($notif['url'] ?? '');
                                    ?>
                                    <a href="<?= $e($itemHref) ?>"
                                       class="notif-item js-notif-item<?= $isUnread ? ' is-unread' : '' ?>"
                                       data-notif-key="<?= $e($notif['key'] ?? '') ?>"
                                       data-read="<?= $isUnread ? '0' : '1' ?>">
                                        <span class="notif-icon notif-tone-<?= $e($tone) ?>">
                                            <i class="bi <?= $e($icon) ?>"></i>
                                        </span>
                                        <span class="notif-body min-w-0 flex-grow-1">
                                            <span class="d-flex align-items-start justify-content-between gap-2">
                                                <span class="notif-title"><?= $e($notif['title'] ?? '') ?></span>
                                                <?php if ($isUnread): ?>
                                                    <span class="notif-unread-dot js-notif-dot" aria-hidden="true"></span>
                                                <?php endif; ?>
                                            </span>
                                            <span class="notif-message"><?= $e($notif['message'] ?? '') ?></span>
                                            <span class="notif-meta">
                                                <span><?= $e($notif['category'] ?? '') ?></span>
                                                <?php if (!empty($notif['time_label'])): ?>
                                                    <span aria-hidden="true">&bull;</span>
                                                    <span title="<?= $e($notif['time_full'] ?? '') ?>"><?= $e($notif['time_label']) ?></span>
                                                <?php endif; ?>
                                            </span>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="ps-4 border-start">
                    <?php if ($profileHref !== null): ?>
                    <a href="<?= $e($profileHref) ?>" class="d-flex align-items-center gap-3 text-body text-decoration-none" aria-label="Buka profil">
                        <span class="small fw-medium d-none d-sm-inline"><?= $e($userName) ?></span>
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-semibold flex-shrink-0"
                              style="width: 35px; height: 35px; background-color: #0B4A8B; font-size: .8rem;"><?= $e($initials) ?></span>
                    </a>
                    <?php else: ?>
                    <div class="d-flex align-items-center gap-3 text-body">
                        <span class="small fw-medium d-none d-sm-inline"><?= $e($userName) ?></span>
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-semibold flex-shrink-0"
                              style="width: 35px; height: 35px; background-color: #0B4A8B; font-size: .8rem;"><?= $e($initials) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <div class="flex-grow-1 overflow-auto p-4 content-wrapper">
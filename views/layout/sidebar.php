<?php
/**
 * views/layout/sidebar.php
 * Di-include dari header.php. Memakai: $menu, $activeUrl, $layoutConfig, $e, $menuHref.
 */
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$menu = (isset($menu) && is_array($menu)) ? $menu : [];
$activeUrl = trim((string) ($activeUrl ?? ''), '/');

$layoutConfig = array_merge([
    'logoApp'      => '',
    'appName'      => 'SIDANG',
    'appTagline'   => '',
    'logoInstansi' => '',
    'instansi'     => '',
    'tahunAjaran'  => '',
], (isset($layoutConfig) && is_array($layoutConfig)) ? $layoutConfig : []);

$menuHref = $menuHref ?? static function ($url) {
    $url = trim((string) $url);
    if ($url === '' || $url === '#') {
        return '#';
    }
    if (preg_match('#^(https?://|/)#i', $url)) {
        return $url;
    }
    $base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') . '/' : '/';
    return $base . ltrim($url, '/');
};
?>
    <!-- ===================== SIDEBAR ===================== -->
    <aside class="flex-shrink-0 align-self-start sticky-lg-top vh-100">
        <div class="offcanvas-lg offcanvas-start h-100 border-0" tabindex="-1" id="sidebar"
             aria-label="Menu utama" style="--bs-offcanvas-width: 240px;">
            <div class="offcanvas-body p-0 h-100">
                <div class="d-flex flex-column h-100 text-white" style="width: 240px; background-color: var(--bg-side);">

                    <!-- brand -->
                    <div class="d-flex flex-shrink-0 align-items-center gap-2 px-1 border-bottom text-white text-decoration-none" 
                    style="height: 56px;border-color: var(--primary)!important; ">
                        <img src="<?= BASE_URL . $e($layoutConfig['logoApp']) ?>" alt="" width="30" height="30" class="object-fit-contain">
                        <div>
                            <div class="fs-6 fw-bold lh-1" style="letter-spacing: 0.1rem;"><?= $e($layoutConfig['appName']) ?></div>
                            <div class="text-uppercase fw-medium lh-sm mt-1"
                                 style="font-size: .5rem; letter-spacing: .04em; color: var(--color-tertiary);">
                                <?= $e($layoutConfig['appTagline']) ?>
                            </div>
                        </div>
                    </div>

                    <!-- menu -->
                    <nav class="flex-grow-1 overflow-y-auto py-1">
                        <div class="list-group list-group-flush sb-list" style="font-size: 0.75rem;">

                            <?php foreach ($menu as $gi => $item): ?>

                                <?php if (empty($item['children'])): ?>
                                    <?php
                                    $u        = trim($item['url'] ?? '', '/');
                                    $isActive = ($u !== '' && $u !== '#' && $u === $activeUrl);
                                    ?>
                                    <a href="<?= $e($menuHref($item['url'] ?? '#')) ?>"
                                       class="list-group-item list-group-item-action d-flex align-items-center gap-3 px-2 py-1 text-decoration-none <?= $isActive ? 'active' : '' ?>"
                                       <?= $isActive ? 'aria-current="page"' : '' ?>>
                                        <i class="bi <?= $e($item['icon'] ?? 'bi-circle') ?> fs-6"></i>
                                        <span><?= $e($item['label']) ?></span>
                                    </a>

                                <?php else: ?>
                                    <?php $gid = 'sbGroup' . $gi; ?>
                                    <div class="sb-group">
                                        <a href="#<?= $gid ?>"
                                           class="list-group-item list-group-item-action sb-toggle d-flex align-items-center gap-3 px-2 py-1 text-decoration-none"
                                           data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="<?= $gid ?>">
                                            <i class="bi <?= $e($item['icon'] ?? 'bi-circle') ?> fs-6"></i>
                                            <span><?= $e($item['label']) ?></span>
                                            <i class="bi bi-chevron-up sb-chevron ms-auto"></i>
                                        </a>
                                        <div class="collapse show" id="<?= $gid ?>">
                                            <?php foreach ($item['children'] as $child): ?>
                                                <?php
                                                $cu       = trim($child['url'] ?? '', '/');
                                                $isActive = ($cu !== '' && $cu !== '#' && $cu === $activeUrl);
                                                ?>
                                                <a href="<?= $e($menuHref($child['url'] ?? '#')) ?>"
                                                   class="list-group-item list-group-item-action py-1 ps-5 pe-3 text-decoration-none <?= $isActive ? 'active' : '' ?>"
                                                   <?= $isActive ? 'aria-current="page"' : '' ?>><?= $e($child['label']) ?></a>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                            <?php endforeach; ?>

                        </div>
                    </nav>

                    <form action="<?= BASE_URL ?>/auth/logout" method="POST" class="m-0 px-2 py-2 border-top border-light border-opacity-25">
                        <button type="submit" class="btn btn-link text-white text-decoration-none w-100 text-start d-flex align-items-center gap-3 px-2 py-1">
                            <i class="bi bi-box-arrow-right fs-6"></i>
                            <span>Logout</span>
                        </button>
                    </form>

                    <!-- footer sidebar -->
                    <div class="d-flex flex-shrink-0 align-items-center gap-2 px-1 border-top border-light border-opacity-25 bg-black bg-opacity-25" style="height: 56px;">
                        <img src="<?= BASE_URL . $e($layoutConfig['logoInstansi']) ?>" alt="" width="36" height="36" class="flex-shrink-0 object-fit-contain">
                        <div class="lh-sm">
                            <div class="fw-bold text-uppercase" style="font-size: .75rem;"><?= $e($layoutConfig['instansi']) ?></div>
                            <div class="opacity-75" style="font-size: .75rem;"><?= $e($layoutConfig['tahunAjaran']) ?></div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </aside>

<script>
    (function () {
        const STORAGE_KEY = 'sidebar_nav_scroll_top';

        function getSidebarNav() {
            return document.querySelector('#sidebar nav');
        }
        
        document.addEventListener('DOMContentLoaded', function () {
            const nav = getSidebarNav();
            if (!nav) return;

            const savedTop = sessionStorage.getItem(STORAGE_KEY);
            if (savedTop !== null) {
                nav.scrollTop = parseInt(savedTop, 10) || 0;
            }
        });
        
        document.addEventListener('click', function (e) {
            const link = e.target.closest('#sidebar nav a[href]');
            if (!link) return;
            
            const href = link.getAttribute('href') || '';
            if (href.startsWith('#') || link.hasAttribute('data-bs-toggle')) return;

            const nav = getSidebarNav();
            if (nav) {
                sessionStorage.setItem(STORAGE_KEY, String(nav.scrollTop));
            }
        });
    })();
    </script>

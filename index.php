<?php

// ─── SAFE GLOBAL EXCEPTION HANDLER ───
set_exception_handler(function (Throwable $exception) {
    http_response_code(500);
    // Log exception ke system error log secara aman
    error_log(sprintf(
        "[SIDANG ERROR] %s in %s:%d\nStack Trace:\n%s",
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    ));

    $isInsideLayout = false;
    require __DIR__ . '/views/errors/500.php';
});

// Core runner
if (PHP_SAPI === 'cli-server') {
    $requestedFile = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    if (is_file($requestedFile)) {
        return false;
    }
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/Loader.php';

// URL parser
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = trim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

define('BASE_URL', $base === '' ? '' : '/' . $base);

if ($base !== '' && ($uri === '/' . $base || strpos($uri, '/' . $base . '/') === 0)) {
    $uri = substr($uri, strlen('/' . $base));
}

$path = trim($uri, '/');
$segments = explode('/', $path);

// ─── HELPER ERROR & COMING SOON RENDERER ───
$renderComingSoon = function(string $title, string $requestedSlug) {
    http_response_code(200);
    if (session_status() === PHP_SESSION_NONE) session_start();

    $slug         = $requestedSlug;
    $breadcrumb   = $title;
    $featureTitle = $title;
    $featureDesc  = "Modul " . $title . " saat ini sedang dalam proses perancangan dan implementasi oleh tim pengembang Sistem SIDANG Jurusan TIK PNJ.";
    $isInsideLayout = !empty($_SESSION['user_id']);

    if ($isInsideLayout) {
        require_once __DIR__ . '/views/layout/header.php';
        require __DIR__ . '/views/errors/coming-soon.php';
        require_once __DIR__ . '/views/layout/footer.php';
    } else {
        require __DIR__ . '/views/errors/coming-soon.php';
    }
    exit;
};

$renderNotFound = function(string $requestedSlug = '') {
    http_response_code(404);
    if (session_status() === PHP_SESSION_NONE) session_start();

    $isInsideLayout = !empty($_SESSION['user_id']);
    if ($isInsideLayout) {
        $slug = $requestedSlug ?: '404';
        $breadcrumb = 'Halaman Tidak Ditemukan';
        require_once __DIR__ . '/views/layout/header.php';
        require __DIR__ . '/views/errors/404.php';
        require_once __DIR__ . '/views/layout/footer.php';
    } else {
        require __DIR__ . '/views/errors/404.php';
    }
    exit;
};

// ─── Halaman root: redirect ke login atau dashboard ───
if ($path === '') {
    if (session_status() === PHP_SESSION_NONE) session_start();

    if (!empty($_SESSION['user_id']) && !empty($_SESSION['user_tipe'])) {
        header('Location: ' . BASE_URL . '/' . strtolower($_SESSION['user_tipe']));
    } else {
        header('Location: ' . BASE_URL . '/auth');
    }
    exit;
}

// ─── Resolve role directory & controller ───
$roleDir = '';
while (isset($segments[1]) && preg_match('/^[a-z]+$/', $segments[0])) {
    $dir    = __DIR__ . '/controllers/' . $roleDir . $segments[0];
    $wanted = strtolower(str_replace('-', '', $segments[1]));
    $found  = false;

    foreach (glob($dir . '/*.php') ?: [] as $file) {
        if (strtolower(basename($file, '.php')) === $wanted) { $found = true; break; }
    }
    if (!$found && preg_match('/^[a-z]+$/', $segments[1]) && is_dir($dir . '/' . $segments[1])) {
        $found = true;
    }
    if (!$found) break;

    $roleDir .= $segments[0] . '/';
    array_shift($segments);
}

// URL berhenti di folder -> pakai controller Dasbor di folder itu
if (count($segments) === 1 && preg_match('/^[a-z]+$/', $segments[0])
    && is_dir(__DIR__ . '/controllers/' . $roleDir . $segments[0])) {
    $roleDir .= $segments[0] . '/';
    $segments = ['dasbor'];
}

// Default controller
$noIdActions = ['create', 'store', 'login', 'logout'];
$page = $segments[0] ?: 'auth';

if (!isset($segments[1]) || $segments[1] === '') {
    $id = null;
    $action = 'index';
} elseif (in_array($segments[1], $noIdActions, true)) {
    $id = null;
    $action = $segments[1];
} else {
    $id = $segments[1];
    $action = $segments[2] ?? 'detail';
}

$method = $_SERVER['REQUEST_METHOD'];

// POST-only actions
$postOnlyActions = ['store', 'update', 'delete', 'login', 'accept', 'reject'];
$expectsPost = in_array($action, $postOnlyActions, true);

// Find controller
$controllerFile = null;
$controllerName = null;
$squashedPage = strtolower(str_replace('-', '', $page));

foreach (glob(__DIR__ . '/controllers/' . $roleDir . '*.php') as $candidate) {
    $candidateName = basename($candidate, '.php');

    if (strtolower($candidateName) === $squashedPage) {
        $controllerFile = $candidate;
        $controllerName = $candidateName;
        break;
    }
}

// ─── PENANGANAN JIKA CONTROLLER TIDAK DITEMUKAN ───
if ($controllerFile === null) {
    // 1. Cek apakah path yang diminta terdaftar di struktur menu resmi aplikasi
    $allMenus = require __DIR__ . '/views/layout/menu.php';
    $normPath = trim($path, '/');
    $matchedLabel = null;

    foreach ($allMenus as $mRole => $items) {
        foreach ($items as $item) {
            if (!empty($item['children'])) {
                foreach ($item['children'] as $child) {
                    if (trim($child['url'] ?? '', '/') === $normPath) {
                        $matchedLabel = $child['label'];
                        break 2;
                    }
                }
            } else {
                if (trim($item['url'] ?? '', '/') === $normPath) {
                    $matchedLabel = $item['label'];
                    break 2;
                }
            }
        }
    }

    // Jika menu terdaftar namun controller belum dibuat -> Tampilkan Coming Soon
    if ($matchedLabel !== null) {
        $renderComingSoon($matchedLabel, $path);
    }

    // 2. Cek apakah user sedang login dan mengakses sub-fitur di dalam role-nya sendiri
    if (session_status() === PHP_SESSION_NONE) session_start();
    $userRole = strtolower($_SESSION['user_tipe'] ?? '');
    $firstSeg = explode('/', $path)[0] ?? '';

    if ($userRole !== '' && ($firstSeg === $userRole || trim($roleDir, '/') === $userRole)) {
        $rawName = end($segments);
        $cleanTitle = ucwords(str_replace(['-', '_'], ' ', $rawName));
        $renderComingSoon($cleanTitle, $path);
    }

    // 3. Jika rute benar-benar tidak dikenal -> 404
    $renderNotFound($path);
}

// Canonical URL
$canonicalPage = strtolower(preg_replace('/(?<!^)([A-Z])/', '-$1', $controllerName));

if ($page !== $canonicalPage) {
    $rest = implode('/', array_slice($segments, 1));
    $location = BASE_URL . '/' . $roleDir . $canonicalPage . ($rest !== '' ? '/' . $rest : '');

    if (!empty($_SERVER['QUERY_STRING'])) {
        $location .= '?' . $_SERVER['QUERY_STRING'];
    }

    header('Location: ' . $location, true, $method === 'GET' ? 301 : 307);
    exit;
}

// ─── SESSION GUARD: halaman selain auth wajib login ───
$isAuthPage = ($controllerName === 'Auth');

if (!$isAuthPage) {
    if (session_status() === PHP_SESSION_NONE) session_start();

    if (empty($_SESSION['user_id'])) {
        // Belum login → redirect ke halaman login
        header('Location: ' . BASE_URL . '/auth');
        exit;
    }

    // Cek apakah user mengakses area role yang sesuai
    $userRole = strtolower($_SESSION['user_tipe'] ?? '');
    $accessedRole = trim($roleDir, '/');

    // Jika ada roleDir (misal komite/, dosen/), pastikan sesuai dengan role user
    if ($accessedRole !== '' && $accessedRole !== $userRole) {
        http_response_code(403);
        $isInsideLayout = false;
        require __DIR__ . '/views/errors/403.php';
        exit;
    }
}

// Load controller
require_once $controllerFile;

if (!class_exists($controllerName)) {
    $renderNotFound($path);
}

// Validate HTTP method
if ($action === 'logout') {
    // logout accepts both GET and POST
} elseif (($expectsPost && $method !== 'POST') || (!$expectsPost && $method !== 'GET')) {
    $renderNotFound($path);
}

$controller = new $controllerName();

if (!method_exists($controller, $action)) {
    // Jika method action belum dibuat pada controller yang ada
    $actionTitle = ucwords(str_replace(['-', '_'], ' ', $action));
    $renderComingSoon($actionTitle . ' (' . $controllerName . ')', $path);
}

// Execute action
if ($id === null) {
    $controller->$action();
} else {
    $controller->$action($id);
}

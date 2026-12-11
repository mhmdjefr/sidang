<?php

set_exception_handler(function (Throwable $exception) {
    http_response_code(500);
    require __DIR__ . '/views/errors/crash.php';
});

// Core runner
if (PHP_SAPI === 'cli-server') {
    $reqPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
    $requestedFile = __DIR__ . $reqPath;

    // Hanya izinkan file statis di dalam /assets/ (cegah eksposur .env, .sql, .log, dll.)
    if (strpos($reqPath, '/assets/') === 0 && is_file($requestedFile)) {
        return false;
    }
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/Loader.php';
require_once __DIR__ . '/core/AccessControl.php';

// URL parser
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = trim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

define('BASE_URL', $base === '' ? '' : '/' . $base);

function renderForbidden($message)
{
    http_response_code(403);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => '403 - ' . $message], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $userRole = strtolower((string) ($_SESSION['user_tipe'] ?? ''));
    $homeRoutes = [
        'komite' => 'komite',
        'superadmin' => 'komite',
        'dosen' => 'dosen/dasbor-pembimbing',
        'mahasiswa' => 'mahasiswa',
    ];
    $menuKey = $userRole === 'superadmin'
        ? 'komite'
        : (isset($homeRoutes[$userRole]) ? $userRole : '');
    $forbiddenHomeUrl = $homeRoutes[$userRole] ?? 'auth';
    $slug = $forbiddenHomeUrl;
    $breadcrumb = 'Akses Ditolak';
    $forbiddenMessage = $message;

    require __DIR__ . '/views/errors/403.php';
    exit;
}

if ($base !== '' && ($uri === '/' . $base || strpos($uri, '/' . $base . '/') === 0)) {
    $uri = substr($uri, strlen('/' . $base));
}

$path = trim($uri, '/');
$segments = explode('/', $path);

$roleDir = '';
while (isset($segments[1]) && preg_match('/^[a-z]+$/', $segments[0])) {
    $dir    = __DIR__ . '/controllers/' . $roleDir . $segments[0];
    $wanted = strtolower(str_replace('-', '', $segments[1]));
    $found  = false;

    foreach (glob($dir . '/*.php') ?: [] as $file) {
        if (strtolower(basename($file, '.php')) === $wanted) { $found = true; break; }
    }
    // bukan controller? mungkin sub-folder (hanya huruf kecil, mencegah ../)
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
$noIdActions = ['create', 'store', 'login', 'logout', 'change-password', 'export', 'template', 'import', 'generateAkun', 'generate-akun', 'preview', 'submit', 'responUndangan', 'respon-undangan'];
$page = $segments[0] ?: 'landing';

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
$postOnlyActions = ['store', 'update', 'delete', 'login', 'accept', 'reject', 'revision', 'import', 'generateAkun', 'generate-akun', 'finalize', 'status', 'preview', 'submit'];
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

if ($controllerFile === null) {
    http_response_code(404);
    if ($method === 'GET') {
        // Beri tahu view halaman mana yang dicari (untuk breadcrumb)
        $slug    = $path;
        $menuKey = $segments[0] ?? '';
        require __DIR__ . '/views/errors/under-construction.php';
    } else {
        echo json_encode(['error' => '404 - Page not found']);
    }
    exit;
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

// Load controller
require_once $controllerFile;

if (!class_exists($controllerName)) {
    http_response_code(404);
    if ($method === 'GET') {
        $slug    = $path;
        $menuKey = $segments[0] ?? '';
        require __DIR__ . '/views/errors/under-construction.php';
    } else {
        echo json_encode(['error' => '404 - Page not found']);
    }
    exit;
}

$methodAllowed = $action === 'logout'
    || ($action === 'change-password' && in_array($method, ['GET', 'POST'], true))
    || ($expectsPost ? $method === 'POST' : $method === 'GET');

// Validate HTTP method
if (!$methodAllowed) {
    http_response_code(405);
    if ($method === 'GET') {
        $slug    = $path;
        $menuKey = $segments[0] ?? '';
        require __DIR__ . '/views/errors/under-construction.php';
    } else {
        echo json_encode(['error' => '405 - Method not allowed']);
    }
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!empty($_SESSION['user_id']) && empty($_SESSION['password_change_state_checked'])) {
    require_once __DIR__ . '/models/AuthModel.php';
    $authModel = new AuthModel();
    $_SESSION['password_must_change'] = $authModel->requiresPasswordChange($_SESSION['user_id']) ? 1 : 0;
    $_SESSION['password_change_state_checked'] = 1;
}
$isPasswordChangePage = $page === 'auth' && $action === 'change-password';
$isLogoutRequest = $page === 'auth' && $action === 'logout';
if (!empty($_SESSION['user_id']) && !empty($_SESSION['password_must_change'])
    && !$isPasswordChangePage && !$isLogoutRequest) {
    header('Location: ' . BASE_URL . '/auth/change-password');
    exit;
}

// Role-based access control untuk folder role (komite/, dosen/, mahasiswa/)
$requiredRole = trim($roleDir, '/');
if ($requiredRole !== '' && in_array($requiredRole, ['komite', 'dosen', 'mahasiswa'], true)) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['user_id'])) {
        if ($method === 'GET') {
            header('Location: ' . BASE_URL . '/auth');
        } else {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => '401 - Silakan login terlebih dahulu']);
        }
        exit;
    }

    $accessModule = $requiredRole . '/' . $canonicalPage;
    $requiredPermission = AccessControl::permissionForRequest($method, $action);
    if (!AccessControl::allows(
        $_SESSION['user_id'],
        $_SESSION['user_tipe'] ?? '',
        $accessModule,
        $requiredPermission
    )) {
        renderForbidden('Role Anda belum diberikan izin untuk halaman atau tindakan ini.');
    }
}

$controller = new $controllerName();

// Support kebab-case action (mis. generate-akun -> generateAkun)
if (!method_exists($controller, $action)) {
    $camelAction = lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', $action))));
    if (method_exists($controller, $camelAction)) {
        $action = $camelAction;
    }
}

if (!method_exists($controller, $action)) {
    http_response_code(404);
    if ($method === 'GET') {
        $slug    = $path;
        $menuKey = $segments[0] ?? '';
        require __DIR__ . '/views/errors/under-construction.php';
    } else {
        echo json_encode(['error' => '404 - Action not found']);
    }
    exit;
}

// Execute action
if ($id === null) {
    $controller->$action();
} else {
    $controller->$action($id);
}

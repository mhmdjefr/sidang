<?php

// Dipakai bersama oleh make-mvc.php dan make-controller.php (hanya dari terminal).
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

// Role yang diizinkan = nama folder di controllers/ dan views/ (tambah role baru di tools/roles.php)
function loadRoles()
{
    $file = __DIR__ . '/roles.php';
    return is_file($file) ? require $file : ['komite', 'dosen', 'mahasiswa'];
}

/**
 * Menentukan role dan nama halaman dari argumen pertama.
 *
 *   "komite/Jurusan"  -> ['komite', 'Jurusan']
 *   "shared/Jurusan"  -> ['', 'Jurusan']   (tanpa folder role: controllers/Jurusan.php)
 *   "Jurusan"         -> role ditanyakan di terminal (kalau bukan terminal: error)
 *
 * Mengembalikan [role, nama]. Nama bisa null/tidak valid: pemanggil yang menampilkan usage.
 */
function resolveRole($arg, array $roles)
{
    $roles = array_values($roles);

    if ($arg === null || $arg === '') {
        return ['', null];
    }

    // role ditulis langsung: komite/Jurusan
    if (strpos($arg, '/') !== false) {
        [$role, $name] = explode('/', $arg, 2);

        if ($role === 'shared') {
            $role = '';
        }
        if ($role !== '' && !in_array($role, $roles, true)) {
            fwrite(STDERR, "Unknown role '{$role}'. Available roles: " . implode(', ', $roles) . ", or 'shared' for no role (add new roles in tools/roles.php)\n");
            exit(1);
        }
        return [$role, $name];
    }

    $name = $arg;

    // nama tidak valid: jangan ditanya dulu, pemanggil akan menampilkan usage
    if (!preg_match('/^[A-Za-z]+$/', $name)) {
        return ['', $name];
    }

    $page = ucfirst($name);
    $slug = strtolower(preg_replace('/(?<!^)([A-Z])/', '-$1', $page));

    if (!stream_isatty(STDIN)) {
        fwrite(STDERR, "No role given for '{$page}'. Write the role in front of the name, e.g. {$roles[0]}/{$page}\n");
        fwrite(STDERR, "(available: " . implode(', ', $roles) . "; use shared/{$page} for a page without a role)\n");
        exit(1);
    }

    echo "Which role is the page \"{$page}\" for?\n";
    foreach ($roles as $i => $r) {
        echo '  ' . ($i + 1) . ") {$r}   -> /{$r}/{$slug}\n";
    }
    echo "  0) shared (no role)   -> /{$slug}\n";
    echo 'Choose [1-' . count($roles) . ', or 0]: ';

    $answer = trim((string) fgets(STDIN));

    if ($answer === '0' || strtolower($answer) === 'shared') {
        return ['', $name];
    }
    if (ctype_digit($answer) && isset($roles[(int) $answer - 1])) {
        return [$roles[(int) $answer - 1], $name];
    }
    if (in_array($answer, $roles, true)) {
        return [$answer, $name];
    }

    fwrite(STDERR, "Invalid choice '{$answer}'. Nothing was created.\n");
    exit(1);
}
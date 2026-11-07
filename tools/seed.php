<?php

// Only run from the terminal (composer), never from a browser.gti c
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

$root = dirname(__DIR__);

$name = $argv[1] ?? 'DatabaseSeeder';

if (!preg_match('/^[A-Za-z]+$/', $name)) {
    fwrite(STDERR, "Usage: composer seed [Name]\n");
    fwrite(STDERR, "Example: composer seed            (runs DatabaseSeeder)\n");
    fwrite(STDERR, "         composer seed Categories (runs CategoriesSeeder only)\n");
    exit(1);
}

$class = ucfirst($name);
if (!str_ends_with($class, 'Seeder')) {
    $class .= 'Seeder';
}

$file = "$root/database/seeders/{$class}.php";

if (!is_file($file)) {
    fwrite(STDERR, "Seeder not found: database/seeders/{$class}.php\n");
    fwrite(STDERR, "Create it with: composer makeSeeder <Name>\n");
    exit(1);
}

try {
    require_once $root . '/vendor/autoload.php';
    require_once $root . '/config/database.php';   // defines the global $conn
    require_once $root . '/core/Seeder.php';
    require_once $file;

    echo "Seeding database...\n";
    (new $class())->run();
    echo "Done.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Seeding failed: " . $e->getMessage() . "\n");
    exit(1);
}
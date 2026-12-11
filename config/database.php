<?php

$localConfigPath = __DIR__ . '/database.local.php';
$defaults = [
    'host' => getenv('DB_HOST') ?: 'localhost',
    'name' => getenv('DB_NAME') ?: 'pbl_sidang',
    'user' => getenv('DB_USER') ?: 'root',
    'pass' => getenv('DB_PASSWORD') ?: '',
];

$databaseConfig = $defaults;
$usesLocalConfig = is_file($localConfigPath);

if ($usesLocalConfig) {
    $localConfig = require $localConfigPath;
    if (!is_array($localConfig)) {
        throw new RuntimeException('Local database config must return an array.');
    }

    $databaseConfig = array_merge($defaults, $localConfig);
}

$host = (string) $databaseConfig['host'];
$db_name = (string) $databaseConfig['name'];
$user = (string) $databaseConfig['user'];
$pass = (string) $databaseConfig['pass'];
$dsn = $usesLocalConfig
    ? "mysql:host={$host};port=" . (string) ($databaseConfig['port'] ?? '3306') . ";dbname={$db_name};charset=utf8mb4"
    : "mysql:host={$host};dbname={$db_name};charset=utf8mb4";

$conn = new PDO($dsn, $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

<?php

$localConfigPath = __DIR__ . '/database.local.php';
$localConfig = is_file($localConfigPath) ? require $localConfigPath : [];
if (!is_array($localConfig)) {
    throw new UnexpectedValueException("Local database config must return an array: {$localConfigPath}");
}

$host    = $localConfig['host'] ?? 'localhost';
$port    = $localConfig['port'] ?? null;
$db_name = $localConfig['name'] ?? 'pbl_sidang';
$user    = $localConfig['user'] ?? 'root';
$pass    = $localConfig['pass'] ?? '';

$dsn = "mysql:host={$host};";
if ($port !== null && $port !== '') {
    $dsn .= "port={$port};";
}
$dsn .= "dbname={$db_name};charset=utf8mb4";

$conn = new PDO($dsn, $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

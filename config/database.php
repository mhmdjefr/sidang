<?php

require_once __DIR__ . '/env.php';

$host    = appEnv('DB_HOST', 'localhost');
$port    = appEnv('DB_PORT', '3306');
$db_name = appEnv('DB_DATABASE', appEnv('DB_NAME', 'pbl_sidang'));
$user    = appEnv('DB_USERNAME', appEnv('DB_USER', 'root'));
$pass    = appEnv('DB_PASSWORD', '');

$conn = new PDO("mysql:host={$host};port={$port};dbname={$db_name};charset=utf8mb4", $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

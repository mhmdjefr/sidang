<?php

$isDocker = file_exists('/.dockerenv') || getenv('DB_HOST') !== false;

$host    = getenv('DB_HOST') ?: ($isDocker ? 'db' : '127.0.0.1');
$port    = getenv('DB_PORT') ?: '3306';
$db_name = getenv('SIDANG_DB_NAME') ?: 'pbl_sidang';
$user    = getenv('DB_USER') ?: 'root';
$pass    = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : 'root';

try {
    $conn = new PDO("mysql:host={$host};port={$port};dbname={$db_name};charset=utf8mb4", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Fallback for local XAMPP outside docker where password is empty
    if (!$isDocker && $pass !== '') {
        try {
            $conn = new PDO("mysql:host=localhost;port={$port};dbname={$db_name};charset=utf8mb4", $user, '');
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e2) {
            throw $e;
        }
    } else {
        throw $e;
    }
}


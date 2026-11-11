<?php

/**
 * Contoh konfigurasi database.
 * Salin file ini menjadi config/database.php dan sesuaikan isinya.
 *
 * File database.php TIDAK di-push ke git (ada di .gitignore).
 * Setiap developer/server mengatur koneksinya sendiri.
 */

$host    = 'localhost';   // atau 'db' jika pakai Docker Compose
$db_name = 'pbl_sidang';
$user    = 'root';
$pass    = '';            // kosongkan jika XAMPP default, atau isi sesuai setup

$conn = new PDO("mysql:host={$host};dbname={$db_name};charset=utf8mb4", $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

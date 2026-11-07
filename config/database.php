<?php

$host    = 'localhost';
$db_name = 'pbl_sidang';
$user    = 'root';
$pass    = '';

$conn = new PDO("mysql:host={$host};dbname={$db_name};charset=utf8mb4", $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

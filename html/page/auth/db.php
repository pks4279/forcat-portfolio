<?php
// page/auth/db.php

$env_path = '/var/www/backend/.env';
$env = parse_ini_file($env_path);
$host = $env['POSTGRES_HOST'] ?? 'localhost';
$port = $env['POSTGRES_PORT'] ?? '15432';
$user = $env['POSTGRES_USER'] ?? 'team4';
$db   = $env['POSTGRES_DB'] ?? 'forcat';
$pass = $env['POSTGRES_PASSWORD'] ?? '';
$dsn = "pgsql:host=$host;port=$port;dbname=$db;";

try {
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("❌ DB 연결 실패: " . $e->getMessage());
}


<?php
// Simple PDO-based drop to avoid bootstrapping the framework (useful when core providers are missing)
$env = parse_ini_file(__DIR__ . '/../.env', INI_SCANNER_RAW);
$db = $env['DB_DATABASE'] ?? 'school-ms';
$host = $env['DB_HOST'] ?? '127.0.0.1';
$port = $env['DB_PORT'] ?? '3306';
$user = $env['DB_USERNAME'] ?? 'root';
$pass = $env['DB_PASSWORD'] ?? '';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
$pdo = new PDO($dsn, $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('DROP TABLE IF EXISTS `classes`');
echo "Dropped classes table\n";

<?php
date_default_timezone_set('Asia/Manila');

$localConfig = __DIR__ . '/db.local.php';
if (is_file($localConfig)) {
    require $localConfig;
}

$host = getenv('DB_HOST') ?: ($dbHost ?? '127.0.0.1');
$user = getenv('DB_USER') ?: ($dbUser ?? 'root');
$pass = getenv('DB_PASS') ?: ($dbPass ?? '');
$name = getenv('DB_NAME') ?: ($dbName ?? 'rfid_attendance');
$port = (int)(getenv('DB_PORT') ?: ($dbPort ?? 3306));

$mysqli = new mysqli($host, $user, $pass, $name, $port);
if ($mysqli->connect_errno) {
    error_log('DB connection failed: ' . $mysqli->connect_error);
    http_response_code(500);
    die('Database connection failed.');
}
$mysqli->set_charset('utf8mb4');

<?php
require_once __DIR__ . '/env.php';

// Setting variabel database dari .env
$db_host = (string) env('DB_HOST', 'localhost');
$db_port = (string) env('DB_PORT', '5432');
$db_user = (string) env('DB_USER', 'postgres');
$db_pass = (string) env('DB_PASS', '');
$db_name = (string) env('DB_NAME', 'PBL');

$pdo = null;
$db_error = null;

try {
    $dsn = "pgsql:host={$db_host};port={$db_port};dbname={$db_name}";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    // Fallback password default 'postgres' hanya di environment lokal jika DB_PASS kosong
    if ($db_pass === '' && env('APP_ENV', 'local') === 'local') {
        try {
            $dsn = "pgsql:host={$db_host};port={$db_port};dbname={$db_name}";
            $pdo = new PDO($dsn, $db_user, 'postgres', [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e2) {
            $db_error = $e2->getMessage();
        }
    } else {
        $db_error = $e->getMessage();
    }
}

/**
 * Helper untuk mengambil instance PDO PostgreSQL
 */
function getDB() {
    global $pdo;
    return $pdo;
}

<?php
//setting variable database
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_port = getenv('DB_PORT') ?: '5432';
$db_user = getenv('DB_USER') ?: 'postgres';
$db_pass = getenv('DB_PASS') ?: '12345678';
$db_name = getenv('DB_NAME') ?: 'PBL';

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
    // Coba fallback dengan password 'postgres' jika ada konfigurasi berbeda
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
}

/**
 * Helper untuk mengambil instance PDO PostgreSQL
 */
function getDB() {
    global $pdo;
    return $pdo;
}

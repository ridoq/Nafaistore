<?php
require_once __DIR__ . '/env.php';

// Setting variabel database dari .env atau connection URL (kompatibel lokal Laragon & Vercel/Neon/Supabase)
$explicitHost = trim((string) env('DB_HOST', ''));
$rawDbUrl     = trim((string) env('DATABASE_URL', env('POSTGRES_URL', env('POSTGRES_URL_NON_POOLING', ''))));

$db_host    = 'localhost';
$db_port    = '5432';
$db_user    = 'postgres';
$db_pass    = '';
$db_name    = 'PBL';
$db_sslmode = trim((string) env('DB_SSLMODE', ''));

if ($explicitHost !== '') {
    $db_host = $explicitHost;
    $db_port = (string) env('DB_PORT', '5432');
    $db_user = (string) env('DB_USER', 'postgres');
    $db_pass = (string) env('DB_PASS', '');
    $db_name = (string) env('DB_NAME', 'PBL');
} elseif ($rawDbUrl !== '' && ($parts = parse_url($rawDbUrl)) !== false && !empty($parts['host'])) {
    $db_host = (string) $parts['host'];
    $db_port = isset($parts['port']) ? (string) $parts['port'] : '5432';
    $db_user = isset($parts['user']) ? rawurldecode((string) $parts['user']) : 'postgres';
    $db_pass = isset($parts['pass']) ? rawurldecode((string) $parts['pass']) : '';
    $db_name = isset($parts['path']) ? ltrim((string) $parts['path'], '/') : 'PBL';
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $urlQuery);
        if ($db_sslmode === '' && !empty($urlQuery['sslmode'])) {
            $db_sslmode = trim((string) $urlQuery['sslmode']);
        }
    }
    if ($db_sslmode === '' && !in_array($db_host, ['localhost', '127.0.0.1'], true)) {
        $db_sslmode = 'require';
    }
} else {
    $db_host = (string) env('PGHOST', env('POSTGRES_HOST', 'localhost'));
    $db_port = (string) env('PGPORT', '5432');
    $db_user = (string) env('PGUSER', env('POSTGRES_USER', 'postgres'));
    $db_pass = (string) env('PGPASSWORD', env('POSTGRES_PASSWORD', ''));
    $db_name = (string) env('PGDATABASE', env('POSTGRES_DATABASE', 'PBL'));
    if ($db_sslmode === '' && !in_array($db_host, ['localhost', '127.0.0.1'], true)) {
        $db_sslmode = 'require';
    }
}

$pdo = null;
$db_error = null;

try {
    $dsn = "pgsql:host={$db_host};port={$db_port};dbname={$db_name}";
    if ($db_sslmode !== '') {
        $dsn .= ";sslmode={$db_sslmode}";
    }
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

<?php
require_once __DIR__ . '/env.php';

// Set zona waktu default dari .env (fallback: Asia/Jakarta)
date_default_timezone_set((string) env('APP_TIMEZONE', 'Asia/Jakarta'));

defined('APP_ENV') || define('APP_ENV', (string) env('APP_ENV', 'local'));
defined('APP_DEBUG') || define('APP_DEBUG', (bool) env('APP_DEBUG', false));

// Deteksi HTTPS (termasuk di balik reverse proxy Vercel X-Forwarded-Proto)
$forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
$isHttps = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    || ($forwardedProto === 'https')
    || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on')
);

// Menghubungkan ke database lebih awal agar session handler cloud dapat memakai PostgreSQL
require_once __DIR__ . '/database.php';

// Memulai Session (di production/cloud gunakan PostgreSQL SessionHandler agar sinkron antar instance Vercel)
if (session_status() === PHP_SESSION_NONE) {
    $pdoSess = getDB();
    $useDbSession = ($pdoSess instanceof PDO) && (APP_ENV !== 'local' || strtolower((string) env('SESSION_DRIVER', '')) === 'database');
    if ($useDbSession) {
        require_once __DIR__ . '/session-handler.php';
        session_set_save_handler(new PgSessionHandler($pdoSess, 7200), true);
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// untuk ngambil data toko
$store_cfg = [];
try {
    $pdoApp = getDB();
    if ($pdoApp instanceof PDO) {
        $stmtApp = $pdoApp->query("SELECT * FROM store_profiles WHERE id = 1 LIMIT 1");
        $rowApp = $stmtApp->fetch(PDO::FETCH_ASSOC);
        if ($rowApp) {
            $store_cfg = [
                'store_name' => $rowApp['nama_toko'] ?? 'NAFA iSTORE',
                'tagline' => $rowApp['tagline'] ?? 'World From Device',
                'phone' => $rowApp['no_telepon'] ?? ($rowApp['no_whatsapp'] ?? '0812-3030-5530'),
                'whatsapp' => $rowApp['no_whatsapp'] ?? '6281230305530',
                'email' => $rowApp['email_toko'] ?? 'nafaistore@gmail.com',
                'address' => $rowApp['alamat'] ?? 'Taman Niaga, Jl. Lap. Brawijaya No.3, Kesatrian, Kec. Blimbing, Kota Malang, Jawa Timur 65126',
                'hours' => (!empty($rowApp['hours_weekday']) ? 'Setiap hari, ' . $rowApp['hours_weekday'] . ' WIB' : 'Setiap hari, 09.00–21.00 WIB'),
                'tokopedia' => $rowApp['tokopedia_url'] ?? 'https://www.tokopedia.com/nafa-istore'
            ];
        }
    }
} catch (\Throwable $e) {
    
}

//Pendefinisian konstanta global
define('APP_NAME', $store_cfg['store_name'] ?? 'NAFA iSTORE');
define('APP_TAGLINE', $store_cfg['tagline'] ?? 'World From Device');
define('APP_PHONE', $store_cfg['phone'] ?? '0812-3030-5530');
define('APP_WA', $store_cfg['whatsapp'] ?? '6281230305530');
define('APP_EMAIL', $store_cfg['email'] ?? 'nafaistore@gmail.com');
define('APP_ADDRESS', $store_cfg['address'] ?? 'Taman Niaga, Jl. Lap. Brawijaya No.3, Kesatrian, Kec. Blimbing, Kota Malang, Jawa Timur 65126');
define('APP_HOURS', $store_cfg['hours'] ?? 'Setiap hari, 09.00–21.00 WIB');
define('APP_TOKOPEDIA', $store_cfg['tokopedia'] ?? 'https://www.tokopedia.com/nafa-istore');

define('APP_ASSET_VER', '1.2.2');

// Base URL otomatis mendeteksi protokol (termasuk HTTPS proxy), host, dan subfolder
$protocol = $isHttps ? 'https://' : 'http://';
$rawHost = (string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost');
$host = trim(explode(',', $rawHost)[0]);
$rawScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$scriptName = '/' . ltrim($rawScript, '/');
$scriptDir = str_replace('\\', '/', dirname($scriptName));
// Hilangkan subfolder seperti /admin, /auth, /views, atau /controllers jika dipanggil dari dalam
$rootFolder = preg_replace('/(\/(admin|auth|views|controllers)(\/.*)?)$/', '', $scriptDir);
$rootFolder = ($rootFolder === '/' || $rootFolder === '.') ? '' : rtrim($rootFolder, '/');

defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));
$envBaseUrl = trim((string) env('APP_URL', ''));
if ($envBaseUrl !== '') {
    define('BASE_URL', rtrim($envBaseUrl, '/') . '/');
} else {
    define('BASE_URL', $protocol . $host . $rootFolder . '/');
}

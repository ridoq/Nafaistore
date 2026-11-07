<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';

require_auth();

$type = $_GET['type'] ?? $_GET['condition'] ?? '';
$msg = $_GET['msg'] ?? '';

$redirectUrl = (strtolower($type) === 'second') 
    ? base_url('views/admin/produk/second.php') 
    : base_url('views/admin/produk/baru.php');

if ($msg !== '') {
    $redirectUrl .= '?msg=' . urlencode($msg);
}

header('Location: ' . $redirectUrl);
exit;

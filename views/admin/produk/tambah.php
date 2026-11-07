<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';

require_auth();

$condition = $_GET['condition'] ?? $_GET['type'] ?? '';
if (strtolower($condition) === 'second') {
    header('Location: ' . base_url('views/admin/produk/tambah-second.php'));
    exit;
}

header('Location: ' . base_url('views/admin/produk/tambah-baru.php'));
exit;

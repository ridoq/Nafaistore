<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once __DIR__ . '/helpers.php';

function require_auth($allowed_roles = ['super_admin', 'admin'])
{
    if (empty($_SESSION['user_id'])) {
        $reqUri = $_SERVER['REQUEST_URI'] ?? '';
        $redirectParam = !empty($reqUri) ? '?redirect=' . urlencode($reqUri) : '';
        header('Location: ' . base_url('views/auth/login.php' . $redirectParam));
        exit;
    }

    if (!empty($allowed_roles)) {
        $user_role = $_SESSION['user_role'] ?? 'guest';
        if (!in_array($user_role, (array)$allowed_roles)) {
            http_response_code(403);
            die('Akses Ditolak: Anda tidak memiliki izin untuk mengakses halaman ini.');
        }
    }
}

function require_super_admin()
{
    require_auth(['super_admin']);
}

function is_logged_in()
{
    return !empty($_SESSION['user_id']);
}

function is_super_admin()
{
    return is_logged_in() && (($_SESSION['user_role'] ?? '') === 'super_admin');
}

function current_user()
{
    if (!is_logged_in()) return null;
    return [
        'id'    => $_SESSION['user_id'] ?? null,
        'nama'  => $_SESSION['user_nama'] ?? 'Pengguna',
        'email' => $_SESSION['user_email'] ?? '',
        'role'  => $_SESSION['user_role'] ?? 'customer',
    ];
}

<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/helpers.php';

function must_change_password_active(): bool
{
    if (empty($_SESSION['user_id'])) {
        return false;
    }

    if (function_exists('getDB')) {
        $db = getDB();
        if ($db instanceof PDO) {
            try {
                $stmt = $db->prepare("SELECT COALESCE(must_change_password, FALSE) FROM users WHERE id = ? LIMIT 1");
                $stmt->execute([(int)$_SESSION['user_id']]);
                $val = $stmt->fetchColumn();
                if ($val !== false) {
                    $_SESSION['must_change_password'] = (bool)$val;
                }
            } catch (\Throwable $e) {}
        }
    }

    return !empty($_SESSION['must_change_password']);
}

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

    if (must_change_password_active()) {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $action = $_GET['action'] ?? $_POST['action'] ?? '';
        $routePage = strtolower(trim((string)($_GET['page'] ?? ''), "/ \t\n\r\0\x0B"));
        $routeController = strtolower(trim((string)($_GET['controller'] ?? '')));
        $isProfilAkunPage = (strpos($scriptName, '/views/admin/profil-akun/index.php') !== false)
            || ($routePage === 'admin/profil-akun');
        $isAllowedAuthAction = (
            (strpos($scriptName, '/controllers/AuthController.php') !== false
                || ($routePage === 'action' && $routeController === 'auth'))
            && in_array($action, ['change_password', 'update_profile', 'logout'], true)
        ) || ($routePage === 'logout');

        if (!$isProfilAkunPage && !$isAllowedAuthAction) {
            header('Location: ' . base_url('views/admin/profil-akun/index.php?force_pw=1'));
            exit;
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

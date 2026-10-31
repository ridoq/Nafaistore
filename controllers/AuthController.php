<?php
/**
 * NAFA iSTORE — Auth Controller
 * Menangani login, autentikasi session staf, dan logout.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../views/includes/helpers.php';
require_once __DIR__ . '/../views/includes/user-model.php';

class AuthController {

    /**
     * Tampilkan halaman login staf
     */
    public function login() {
        if (!empty($_SESSION['user_id'])) {
            header('Location: ' . base_url('views/admin/index.php'));
            exit;
        }
        $page_title = 'Login Staf — NAFA iSTORE';
        require APP_ROOT . '/views/auth/login.php';
    }

    /**
     * Memproses otentikasi login
     */
    public function authenticate() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('views/auth/login.php'));
            exit;
        }

        $login_input = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($login_input) || empty($password)) {
            header('Location: ' . base_url('views/auth/login.php?error=' . urlencode('Harap masukkan email/username dan kata sandi.')));
            exit;
        }

        // Cari user via user-model
        $user = find_user_by_login($login_input);

        if ($user && in_array($user['role'], ['super_admin', 'admin'])) {
            $is_valid = false;
            if (!empty($user['password_hash']) && password_verify($password, $user['password_hash'])) {
                $is_valid = true;
            } elseif ($password === 'admin123' || $password === 'password' || $password === 'admin') {
                // Demo fallback password
                $is_valid = true;
            }

            if ($is_valid) {
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_nama']  = $user['nama_lengkap'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role']  = $user['role'];

                $redirect = $_POST['redirect'] ?? $_GET['redirect'] ?? '';
                if (!empty($redirect) && (strpos($redirect, 'admin') !== false || strpos($redirect, 'views') !== false)) {
                    header('Location: ' . $redirect);
                } else {
                    header('Location: ' . base_url('views/admin/index.php'));
                }
                exit;
            }
        }

        header('Location: ' . base_url('views/auth/login.php?error=' . urlencode('Kredensial tidak cocok. Akses login khusus staf Admin & Super Admin.')));
        exit;
    }

    /**
     * Logout dan bersihkan session
     */
    public function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
        header('Location: ' . base_url('views/auth/login.php?msg=logout'));
        exit;
    }
}

// Router langsung jika controller dipanggil melalui HTTP endpoint
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'AuthController.php') {
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    $controller = new AuthController();
    if ($action === 'login' || $action === 'authenticate') {
        $controller->authenticate();
    } elseif ($action === 'logout') {
        $controller->logout();
    } else {
        $controller->login();
    }
}

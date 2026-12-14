<?php
/**
 * NAFA iSTORE — Auth Controller
 * Menangani login, autentikasi session staf, dan logout.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../views/includes/helpers.php';
require_once __DIR__ . '/../views/includes/auth-guard.php';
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
            $is_valid = verify_user_password($user, $password);

            if ($is_valid) {
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_nama']  = $user['nama_lengkap'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role']  = $user['role'];
                $_SESSION['must_change_password'] = !empty($user['must_change_password']);

                if (!empty($_SESSION['must_change_password'])) {
                    header('Location: ' . base_url('views/admin/profil-akun/index.php?force_pw=1'));
                    exit;
                }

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

    /**
     * Proses ganti password oleh admin/super_admin yang sedang login
     */
    public function changePassword() {
        require_auth(['super_admin', 'admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('views/admin/profil-akun/index.php'));
            exit;
        }

        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword     = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        $result = change_user_password($_SESSION['user_id'] ?? 0, $currentPassword, $newPassword, $confirmPassword);
        if (!empty($result['success'])) {
            $_SESSION['must_change_password'] = false;
            header('Location: ' . base_url('views/admin/profil-akun/index.php?msg=' . urlencode('Password akun berhasil diperbarui.')));
            exit;
        }

        $errorMsg = $result['error'] ?? 'Gagal memperbarui password akun.';
        header('Location: ' . base_url('views/admin/profil-akun/index.php?error=' . urlencode($errorMsg)));
        exit;
    }

    /**
     * Proses edit informasi profil mandiri (Nama, Email, No. WhatsApp) oleh staf yang sedang login
     */
    public function updateProfile() {
        require_auth(['super_admin', 'admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('views/admin/profil-akun/index.php'));
            exit;
        }

        $nama  = trim((string)($_POST['nama'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $wa    = trim((string)($_POST['no_whatsapp'] ?? ''));

        $result = update_own_profile($_SESSION['user_id'] ?? 0, $nama, $email, $wa);
        if (!empty($result['success'])) {
            $_SESSION['user_nama']  = $nama;
            $_SESSION['user_email'] = strtolower($email);
            header('Location: ' . base_url('views/admin/profil-akun/index.php?msg=' . urlencode('Informasi profil akun berhasil diperbarui.')));
            exit;
        }

        $errorMsg = $result['error'] ?? 'Gagal memperbarui informasi profil.';
        header('Location: ' . base_url('views/admin/profil-akun/index.php?error=' . urlencode($errorMsg)));
        exit;
    }
}

// Router langsung jika controller dipanggil melalui HTTP endpoint
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'AuthController.php') {
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    $controller = new AuthController();
    if ($action === 'login' || $action === 'authenticate') {
        $controller->authenticate();
    } elseif ($action === 'change_password') {
        $controller->changePassword();
    } elseif ($action === 'logout') {
        $controller->logout();
    } else {
        $controller->login();
    }
}

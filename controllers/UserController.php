<?php
/**
 * NAFA iSTORE — User Controller (Backend CRUD Pengguna)
 * Menangani pengelolaan akun tim toko (Super Admin & Admin).
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../views/includes/helpers.php';
require_once __DIR__ . '/../views/includes/auth-guard.php';
require_once __DIR__ . '/../views/includes/user-model.php';
require_once __DIR__ . '/../views/includes/blacklist-model.php';

class UserController {

    public function __construct() {
        require_auth();
    }

    /**
     * Tampilkan daftar user
     */
    public function index() {
        $is_super_admin = is_super_admin();
        $page_title = ($is_super_admin ? 'Kelola Customer & Admin' : 'Kelola Customer') . ' — Admin NAFA iSTORE';
        $admin_page = 'users';
        require __DIR__ . '/../views/admin/users/index.php';
    }

    /**
     * Tampilkan form tambah pengguna
     */
    public function create() {
        require_super_admin();
        $page_title = 'Tambah Pengguna Baru — Admin NAFA iSTORE';
        $admin_page = 'users';
        require __DIR__ . '/../views/admin/users/tambah.php';
    }

    /**
     * Pengeditan data profil dilakukan mandiri oleh masing-masing staf
     */
    public function edit($id = null) {
        require_super_admin();
        header('Location: ' . base_url('views/admin/users/index.php?tab=admin'));
        exit;
    }

    /**
     * Memproses simpan akun admin baru dengan password sementara acak 8 karakter
     */
    public function store() {
        require_super_admin();
        require_post_and_csrf(false);

        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $wa = trim($_POST['no_whatsapp'] ?? '');
        $digitsWa = preg_replace('/\D/', '', $wa);

        if (empty($nama) || empty($email) || empty($wa)) {
            header('Location: ' . base_url('views/admin/users/tambah.php?error=' . urlencode('Nama lengkap, email, dan nomor WhatsApp wajib diisi.')));
            exit;
        }

        if (mb_strlen($nama) < 3) {
            header('Location: ' . base_url('views/admin/users/tambah.php?error=' . urlencode('Nama lengkap minimal terdiri dari 3 karakter.')));
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            header('Location: ' . base_url('views/admin/users/tambah.php?error=' . urlencode('Format alamat email tidak valid.')));
            exit;
        }

        if (strlen($digitsWa) < 9 || strlen($digitsWa) > 15) {
            header('Location: ' . base_url('views/admin/users/tambah.php?error=' . urlencode('Nomor WhatsApp tidak valid (9–15 digit angka).')));
            exit;
        }

        $res = create_user($nama, $email, $wa, null, 'admin', true);
        if ($res['success']) {
            $_SESSION['temp_password_flash'] = [
                'mode' => 'created',
                'nama' => $nama,
                'email' => strtolower($email),
                'temp_password' => $res['temp_password'] ?? ''
            ];
            header('Location: ' . base_url('views/admin/users/index.php?tab=admin&msg=' . urlencode("Akun admin {$nama} berhasil ditambahkan!")));
            exit;
        } else {
            header('Location: ' . base_url('views/admin/users/tambah.php?error=' . urlencode($res['error'] ?? 'Gagal menambahkan akun admin.')));
            exit;
        }
    }

    /**
     * Pengeditan info admin oleh Super Admin dinonaktifkan (staf mengelola profil sendiri)
     */
    public function update($id = null) {
        require_super_admin();
        header('Location: ' . base_url('views/admin/users/index.php?tab=admin&error=' . urlencode('Informasi profil staf dikelola mandiri oleh masing-masing akun melalui menu Profil & Ganti Password.')));
        exit;
    }

    /**
     * Reset password akun admin menjadi password sementara acak baru (wajib ganti saat login)
     */
    public function resetPassword($id = null) {
        require_super_admin();
        require_post_and_csrf(false);
        $id = (int)($id ?? $_POST['id'] ?? $_GET['id'] ?? 0);
        $current_user_id = $_SESSION['user_id'] ?? 0;

        if (!$id) {
            header('Location: ' . base_url('views/admin/users/index.php?tab=admin&error=' . urlencode('ID akun admin tidak valid.')));
            exit;
        }

        $res = reset_admin_password($id, $current_user_id);
        if (!empty($res['success'])) {
            $targetUser = $res['user'] ?? [];
            $adminName = $targetUser['nama_lengkap'] ?? 'Admin';
            $_SESSION['temp_password_flash'] = [
                'mode' => 'reset',
                'nama' => $adminName,
                'email' => $targetUser['email'] ?? '',
                'temp_password' => $res['temp_password'] ?? ''
            ];
            header('Location: ' . base_url('views/admin/users/index.php?tab=admin&msg=' . urlencode("Password akun {$adminName} berhasil di-reset ke password sementara baru.")));
            exit;
        }

        header('Location: ' . base_url('views/admin/users/index.php?tab=admin&error=' . urlencode($res['error'] ?? 'Gagal me-reset password admin.')));
        exit;
    }

    /**
     * Memproses hapus data user
     */
    public function delete($id = null) {
        require_super_admin();
        require_post_and_csrf(false);
        $id = (int)($id ?? $_POST['id'] ?? $_GET['id'] ?? 0);
        $current_user_id = $_SESSION['user_id'] ?? 0;

        if (!$id) {
            header('Location: ' . base_url('views/admin/users/index.php?error=' . urlencode('ID User tidak valid.')));
            exit;
        }

        $res = delete_user($id, $current_user_id);
        if ($res['success']) {
            header('Location: ' . base_url('views/admin/users/index.php?tab=admin&msg=' . urlencode('Akun staf berhasil dihapus dari sistem.')));
            exit;
        } else {
            header('Location: ' . base_url('views/admin/users/index.php?tab=admin&error=' . urlencode($res['error'] ?? 'Gagal menghapus user.')));
            exit;
        }
    }

    /**
     * Memproses tambah / hapus blacklist customer dari Kelola User
     */
    public function toggleBlacklist() {
        require_auth();
        require_post_and_csrf(false);
        $act = $_POST['act'] ?? $_GET['act'] ?? '';
        $phone = trim($_POST['phone'] ?? $_GET['phone'] ?? '');
        $name = trim($_POST['name'] ?? $_GET['name'] ?? 'Pelanggan');
        $email = trim($_POST['email'] ?? $_GET['email'] ?? '');
        $tab = 'customer';

        if (empty($phone)) {
            header('Location: ' . base_url('views/admin/users/index.php?tab=' . $tab . '&error=' . urlencode('Nomor WhatsApp pelanggan tidak valid.')));
            exit;
        }

        if ($act === 'unblacklist') {
            remove_from_blacklist($phone);
            $msg = "Status blacklist untuk {$name} berhasil dihapus.";
        } else {
            add_to_blacklist([
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
                'reason' => 'Didaftarkan ke daftar hitam oleh ' . (is_super_admin() ? 'Super Admin' : 'Admin')
            ]);
            $msg = "Pelanggan {$name} berhasil dimasukkan ke daftar hitam (blacklist).";
        }

        header('Location: ' . base_url('views/admin/users/index.php?tab=' . $tab . '&msg=' . urlencode($msg)));
        exit;
    }

    /**
     * Dispatcher proses CRUD user
     */
    public function proses() {
        $action = $_GET['action'] ?? $_POST['action'] ?? '';
        if ($action === 'create') {
            $this->store();
        } elseif ($action === 'reset_password') {
            $this->resetPassword($_GET['id'] ?? null);
        } elseif ($action === 'edit' || $action === 'update') {
            $this->update($_GET['id'] ?? null);
        } elseif ($action === 'delete') {
            $this->delete($_GET['id'] ?? null);
        } elseif ($action === 'toggle_blacklist') {
            $this->toggleBlacklist();
        } else {
            $this->index();
        }
    }
}

// Router terpusat dengan kebijakan role Super Admin vs Staff Admin
$userIdArg = static fn(): array => [$_POST['id'] ?? $_GET['id'] ?? null];
dispatch_controller_routes(UserController::class, __FILE__, [
    'index'            => ['handler' => 'index'],
    'create'           => ['handler' => 'store', 'auth' => ['super_admin'], 'post' => true, 'csrf' => true, 'json' => false],
    'store'            => ['handler' => 'store', 'auth' => ['super_admin'], 'post' => true, 'csrf' => true, 'json' => false],
    'reset_password'   => ['handler' => 'resetPassword', 'auth' => ['super_admin'], 'post' => true, 'csrf' => true, 'json' => false, 'args' => $userIdArg],
    'edit'             => ['handler' => 'update', 'auth' => ['super_admin'], 'args' => $userIdArg],
    'update'           => ['handler' => 'update', 'auth' => ['super_admin'], 'args' => $userIdArg],
    'delete'           => ['handler' => 'delete', 'auth' => ['super_admin'], 'post' => true, 'csrf' => true, 'json' => false, 'args' => $userIdArg],
    'toggle_blacklist' => ['handler' => 'toggleBlacklist', 'auth' => ['super_admin', 'admin'], 'post' => true, 'csrf' => true, 'json' => false],
], 'index', ['auth' => ['super_admin', 'admin']]);

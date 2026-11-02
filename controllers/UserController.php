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
     * Tampilkan form edit pengguna
     */
    public function edit($id = null) {
        require_super_admin();
        $id = (int)($id ?? $_GET['id'] ?? 0);
        $page_title = 'Edit Pengguna — Admin NAFA iSTORE';
        $admin_page = 'users';
        require __DIR__ . '/../views/admin/users/edit.php';
    }

    /**
     * Memproses simpan pengguna baru
     */
    public function store() {
        require_super_admin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('views/admin/users/tambah.php'));
            exit;
        }

        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $wa = trim($_POST['no_whatsapp'] ?? '');
        $role = trim($_POST['role'] ?? 'admin');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        if (empty($nama) || empty($email) || empty($wa) || empty($password)) {
            header('Location: ' . base_url('views/admin/users/tambah.php?error=' . urlencode('Semua bidang wajib diisi.')));
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            header('Location: ' . base_url('views/admin/users/tambah.php?error=' . urlencode('Format alamat email tidak valid.')));
            exit;
        }

        if (strlen($password) < 6) {
            header('Location: ' . base_url('views/admin/users/tambah.php?error=' . urlencode('Password minimal harus 6 karakter.')));
            exit;
        }

        if ($password !== $password_confirm) {
            header('Location: ' . base_url('views/admin/users/tambah.php?error=' . urlencode('Konfirmasi password tidak cocok.')));
            exit;
        }

        $res = create_user($nama, $email, $wa, $password, $role);
        if ($res['success']) {
            header('Location: ' . base_url('views/admin/users/index.php?msg=' . urlencode("Akun staf {$nama} berhasil ditambahkan!")));
            exit;
        } else {
            header('Location: ' . base_url('views/admin/users/tambah.php?error=' . urlencode($res['error'] ?? 'Gagal menambahkan user.')));
            exit;
        }
    }

    /**
     * Memproses perbarui data user
     */
    public function update($id = null) {
        require_super_admin();
        $id = (int)($id ?? $_GET['id'] ?? 0);
        $current_user_id = $_SESSION['user_id'] ?? 0;

        if (!$id) {
            header('Location: ' . base_url('views/admin/users/index.php?error=' . urlencode('ID User tidak valid.')));
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('views/admin/users/edit.php?id=' . $id));
            exit;
        }

        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $wa = trim($_POST['no_whatsapp'] ?? '');
        $role = trim($_POST['role'] ?? 'admin');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        if (empty($nama) || empty($email) || empty($wa)) {
            header('Location: ' . base_url('views/admin/users/edit.php?id=' . $id . '&error=' . urlencode('Nama, email, dan WhatsApp wajib diisi.')));
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            header('Location: ' . base_url('views/admin/users/edit.php?id=' . $id . '&error=' . urlencode('Format alamat email tidak valid.')));
            exit;
        }

        $newPassword = null;
        if (!empty($password)) {
            if (strlen($password) < 6) {
                header('Location: ' . base_url('views/admin/users/edit.php?id=' . $id . '&error=' . urlencode('Password minimal harus 6 karakter.')));
                exit;
            }
            if ($password !== $password_confirm) {
                header('Location: ' . base_url('views/admin/users/edit.php?id=' . $id . '&error=' . urlencode('Konfirmasi password baru tidak cocok.')));
                exit;
            }
            $newPassword = $password;
        }

        $res = update_user($id, $nama, $email, $wa, $role, $newPassword);
        if ($res['success']) {
            if ((int)$id === (int)$current_user_id) {
                $_SESSION['user_nama'] = $nama;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = $role;
            }
            header('Location: ' . base_url('views/admin/users/index.php?msg=' . urlencode("Data staf {$nama} berhasil diperbarui!")));
            exit;
        } else {
            header('Location: ' . base_url('views/admin/users/edit.php?id=' . $id . '&error=' . urlencode($res['error'] ?? 'Gagal memperbarui user.')));
            exit;
        }
    }

    /**
     * Memproses hapus data user
     */
    public function delete($id = null) {
        require_super_admin();
        $id = (int)($id ?? $_GET['id'] ?? 0);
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
        $act = $_GET['act'] ?? $_POST['act'] ?? '';
        $phone = trim($_GET['phone'] ?? $_POST['phone'] ?? '');
        $name = trim($_GET['name'] ?? $_POST['name'] ?? 'Pelanggan');
        $email = trim($_GET['email'] ?? $_POST['email'] ?? '');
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

// Router langsung jika controller dipanggil melalui HTTP endpoint
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'UserController.php') {
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    $controller = new UserController();
    if ($action === 'create' || $action === 'store') {
        $controller->store();
    } elseif ($action === 'edit' || $action === 'update') {
        $controller->update($_GET['id'] ?? null);
    } elseif ($action === 'delete') {
        $controller->delete($_GET['id'] ?? null);
    } elseif ($action === 'toggle_blacklist') {
        $controller->toggleBlacklist();
    } else {
        $controller->index();
    }
}

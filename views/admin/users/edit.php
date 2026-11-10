<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/user-model.php';

require_super_admin();

$id = $_GET['id'] ?? null;
if (!$id) {
    header('Location: ' . base_url('views/admin/users/index.php?error=' . urlencode('ID User tidak valid.')));
    exit;
}

$user = find_user_by_id($id);
if (!$user) {
    header('Location: ' . base_url('views/admin/users/index.php?error=' . urlencode('Data User tidak ditemukan.')));
    exit;
}

$current_user_id = $_SESSION['user_id'] ?? 0;
$is_self = ((int)$user['id'] === (int)$current_user_id);

$page_title = 'Edit Akun Staf — Super Admin NAFA iSTORE';
$admin_page = 'users';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($page_title) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="<?= asset('js/config/tailwind.config.js') ?>"></script>
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>" />
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>" />
</head>
<body class="admin-shell flex h-screen overflow-hidden bg-silver-100 font-sans text-ink selection:bg-cream">
    <div id="adminSbBackdrop" class="fixed inset-0 z-40 hidden bg-black/40 sm:hidden"></div>

    <?php require_once APP_ROOT . '/views/includes/sidebar-admin.php'; ?>

    <div class="flex flex-1 flex-col overflow-hidden w-full">
        <?php require_once APP_ROOT . '/views/includes/topbar-admin.php'; ?>

        <main class="flex-1 overflow-y-auto p-6 sm:p-8 w-full">
            <div class="admin-content-container w-full">
                <!-- Header Halaman -->
                <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between w-full">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Edit Akun Staf</h1>
                        <p class="mt-1 text-sm text-neutral-500">Perbarui data profil, peran, atau kredensial akun.</p>
                    </div>
                    <a href="<?= base_url('views/admin/users/index.php') ?>" class="inline-flex items-center gap-1.5 rounded-full border border-silver-200 bg-white px-4 py-2 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink self-start sm:self-auto shadow-2xs">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        Kembali ke User
                    </a>
                </div>

                <?php if (!empty($_GET['error'])): ?>
                    <div class="w-full mb-6 rounded-2xl bg-red-50 border border-red-200 p-4 text-xs font-semibold text-red-700">
                        ⚠️ <?= htmlspecialchars($_GET['error']) ?>
                    </div>
                <?php endif; ?>

                <form action="<?= base_url('controllers/UserController.php?action=update&id=' . urlencode($user['id'])) ?>" method="POST" class="w-full rounded-3xl border border-silver-200 bg-white p-6 sm:p-8 shadow-sm space-y-5">
                    <div class="flex items-center justify-between pb-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-cream px-3 py-1 text-xs font-semibold text-ink">
                            <span>👤</span> ID User #<?= (int)$user['id'] ?>
                        </span>
                        <?php if ($is_self): ?>
                            <span class="rounded-full bg-silver-200 px-3 py-1 text-xs font-semibold text-neutral-600">Akun Anda Sendiri</span>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="nama" class="text-xs font-semibold text-neutral-700">Nama Lengkap <span class="text-red-500">*</span></label>
                        <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" required class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="email" class="text-xs font-semibold text-neutral-700">Alamat Email <span class="text-red-500">*</span></label>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        </div>
                        <div>
                            <label for="wa" class="text-xs font-semibold text-neutral-700">No. WhatsApp <span class="text-red-500">*</span></label>
                            <input type="text" id="wa" name="no_whatsapp" value="<?= htmlspecialchars($user['no_whatsapp']) ?>" required class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        </div>
                    </div>

                    <div>
                        <label for="role" class="text-xs font-semibold text-neutral-700">Hak Akses / Peran <span class="text-red-500">*</span></label>
                        <select id="role" name="role" required class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-ink">
                            <option value="admin" <?= ($user['role'] === 'admin') ? 'selected' : '' ?>>🛡️ Admin (Kelola Produk, Blog & Reservasi Gerai)</option>
                            <option value="super_admin" <?= ($user['role'] === 'super_admin') ? 'selected' : '' ?>>👑 Super Admin (Akses Penuh + Kelola Akun Staf)</option>
                        </select>
                    </div>

                    <div class="pt-4 border-t border-silver-200">
                        <p class="text-xs font-bold uppercase tracking-wider text-neutral-400">Ganti Password (Opsional)</p>
                        <p class="mt-0.5 text-xs text-neutral-500">Biarkan kedua kolom di bawah kosong jika Anda tidak ingin mengubah password akun ini.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="pass" class="text-xs font-semibold text-neutral-700">Password Baru</label>
                            <input type="password" id="pass" name="password" minlength="6" placeholder="Kosongkan jika tidak diubah" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        </div>
                        <div>
                            <label for="pass_confirm" class="text-xs font-semibold text-neutral-700">Konfirmasi Password Baru</label>
                            <input type="password" id="pass_confirm" name="password_confirm" minlength="6" placeholder="Ulangi password baru" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        </div>
                    </div>

                    <div class="pt-4 flex items-center justify-end gap-3 border-t border-silver-200">
                        <a href="<?= base_url('views/admin/users/index.php') ?>" class="rounded-full border border-silver-200 bg-white px-6 py-3 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink">
                            Batal
                        </a>
                        <button type="submit" class="rounded-full bg-ink px-8 py-3 text-xs font-semibold text-white transition hover:bg-neutral-800 shadow-sm cursor-pointer">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <!-- Script Custom Select Modern Dropdown -->
    <script src="<?= asset('js/components/custom-select.js') ?>?v=<?= time() ?>"></script>
</body>
</html>

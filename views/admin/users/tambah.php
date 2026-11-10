<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/config/database.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';

require_super_admin();

$page_title = 'Tambah Akun Admin Baru — NAFA iSTORE';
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
                        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Tambah Akun Admin Baru</h1>
                        <p class="mt-1 text-sm text-neutral-500">Buat akun untuk staf admin toko atau super administrator.</p>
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

                <form action="<?= base_url('controllers/UserController.php?action=create') ?>" method="POST" class="w-full rounded-3xl border border-silver-200 bg-white p-6 sm:p-8 shadow-sm space-y-5">
                    <div>
                        <label for="nama" class="text-xs font-semibold text-neutral-700">Nama Lengkap <span class="text-red-500">*</span></label>
                        <input type="text" id="nama" name="nama" required placeholder="Contoh: Farhan Pratama" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="email" class="text-xs font-semibold text-neutral-700">Alamat Email <span class="text-red-500">*</span></label>
                            <input type="email" id="email" name="email" required placeholder="farhan@nafaistore.com" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        </div>
                        <div>
                            <label for="wa" class="text-xs font-semibold text-neutral-700">No. WhatsApp <span class="text-red-500">*</span></label>
                            <input type="text" id="wa" name="no_whatsapp" required placeholder="081234567890" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        </div>
                    </div>

                    <div>
                        <label for="role" class="text-xs font-semibold text-neutral-700">Hak Akses / Peran <span class="text-red-500">*</span></label>
                        <select id="role" name="role" required class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-ink">
                            <option value="admin">🛡️ Admin (Kelola Produk, Blog & Reservasi Gerai)</option>
                            <option value="super_admin">👑 Super Admin (Akses Penuh + Kelola Akun Staf)</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 pt-2 border-t border-silver-200">
                        <div>
                            <label for="pass" class="text-xs font-semibold text-neutral-700">Password Baru <span class="text-red-500">*</span></label>
                            <input type="password" id="pass" name="password" minlength="6" required placeholder="Minimal 6 karakter" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        </div>
                        <div>
                            <label for="pass_confirm" class="text-xs font-semibold text-neutral-700">Konfirmasi Password <span class="text-red-500">*</span></label>
                            <input type="password" id="pass_confirm" name="password_confirm" minlength="6" required placeholder="Ulangi password" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        </div>
                    </div>

                    <div class="pt-4 flex items-center justify-end gap-3 border-t border-silver-200">
                        <a href="<?= base_url('views/admin/users/index.php') ?>" class="rounded-full border border-silver-200 bg-white px-6 py-3 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink">
                            Batal
                        </a>
                        <button type="submit" class="rounded-full bg-ink px-8 py-3 text-xs font-semibold text-white transition hover:bg-neutral-800 shadow-sm cursor-pointer">
                            Simpan Akun Baru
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

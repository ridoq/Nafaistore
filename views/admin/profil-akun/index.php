<?php
/**
 * NAFA iSTORE — Halaman Ganti Password Akun Admin / Super Admin
 * Dapat diakses oleh seluruh staf terautentikasi (admin & super_admin),
 * termasuk mekanisme wajib ganti password sementara saat login pertama / pasca-reset.
 */
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/user-model.php';

require_auth(['super_admin', 'admin']);

$mustChangePassword = must_change_password_active();

$currentUser = find_user_by_id($_SESSION['user_id'] ?? 0) ?: [
    'id' => $_SESSION['user_id'] ?? 0,
    'nama_lengkap' => $_SESSION['user_nama'] ?? 'Admin',
    'email' => $_SESSION['user_email'] ?? '',
    'no_whatsapp' => '-',
    'role' => $_SESSION['user_role'] ?? 'admin',
];

$roleLabel = ($currentUser['role'] ?? 'admin') === 'super_admin' ? 'Super Admin' : 'Admin';
$page_title = 'Ganti Password Akun — ' . $roleLabel . ' NAFA iSTORE';
$admin_page = 'profil_akun';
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
                <!-- Header Halaman (div agar tidak terkena selector body.admin-shell header di admin.css) -->
                <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between w-full">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Ganti Password Akun</h1>
                        <p class="mt-1 text-sm text-neutral-500">Perbarui kata sandi akun staf Anda untuk menjaga keamanan akses panel admin.</p>
                    </div>
                    <?php if (!$mustChangePassword): ?>
                    <a href="<?= base_url('views/admin/index.php') ?>" class="inline-flex items-center gap-1.5 rounded-full border border-silver-200 bg-white px-4 py-2.5 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink self-start sm:self-auto shadow-2xs">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        Kembali ke Dashboard
                    </a>
                    <?php endif; ?>
                </div>

                <?php if ($mustChangePassword): ?>
                    <div id="forceChangePwBanner" class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
                        <p class="font-semibold">Wajib Ganti Password Sementara</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-amber-800">
                            Demi keamanan akun, Anda wajib mengganti password sementara terlebih dahulu sebelum dapat membuka menu lain di panel admin.
                        </p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($_GET['msg'])): ?>
                    <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm font-medium text-emerald-700">
                        ✓ <?= htmlspecialchars($_GET['msg']) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($_GET['error'])): ?>
                    <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-sm font-medium text-red-600">
                        ⚠ <?= htmlspecialchars($_GET['error']) ?>
                    </div>
                <?php endif; ?>

                <div class="grid gap-6 lg:grid-cols-12">
                    <!-- Informasi Akun (Read-Only, Tanpa Edit Profil) -->
                    <section class="rounded-3xl border border-silver-200 bg-white p-6 shadow-sm sm:p-7 lg:col-span-5 self-start">
                        <div class="flex items-center gap-4 border-b border-silver-200 pb-5">
                            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-cream text-lg font-bold text-ink">
                                <?= htmlspecialchars(strtoupper(substr((string)($currentUser['nama_lengkap'] ?? 'A'), 0, 1))) ?>
                            </span>
                            <div class="min-w-0">
                                <span class="inline-block rounded-full bg-silver-100 px-2.5 py-0.5 text-[11px] font-semibold text-neutral-600">
                                    <?= htmlspecialchars($roleLabel) ?>
                                </span>
                                <h2 class="mt-1 truncate text-base font-semibold text-ink"><?= htmlspecialchars($currentUser['nama_lengkap'] ?? '') ?></h2>
                            </div>
                        </div>

                        <dl class="mt-5 space-y-4 text-sm">
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Email Login</dt>
                                <dd class="mt-1 font-medium text-ink break-all"><?= htmlspecialchars($currentUser['email'] ?? '-') ?></dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Nomor WhatsApp</dt>
                                <dd class="mt-1 font-medium text-ink"><?= htmlspecialchars($currentUser['no_whatsapp'] ?: '-') ?></dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Hak Akses</dt>
                                <dd class="mt-1 font-medium text-ink"><?= htmlspecialchars($roleLabel) ?></dd>
                            </div>
                        </dl>
                    </section>

                    <!-- Form Ganti Password -->
                    <section class="rounded-3xl border border-silver-200 bg-white p-6 shadow-sm sm:p-7 lg:col-span-7">
                        <div class="mb-5 border-b border-silver-200 pb-4">
                            <h2 class="text-base font-semibold text-ink">Formulir Ganti Password</h2>
                            <p class="mt-1 text-xs text-neutral-500">Masukkan password saat ini untuk verifikasi sebelum menyimpan password baru (minimal 6 karakter).</p>
                        </div>

                        <div id="pwInlineError" class="mb-4 hidden rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-600"></div>

                        <form id="changePasswordForm" action="<?= base_url('controllers/AuthController.php?action=change_password') ?>" method="POST" class="space-y-4" novalidate>
                            <?= csrf_field() ?>
                            <div>
                                <label for="current_password" class="block text-xs font-semibold text-neutral-600">Password Saat Ini <span class="text-red-500">*</span></label>
                                <div class="relative mt-1.5">
                                    <input
                                        type="password"
                                        id="current_password"
                                        name="current_password"
                                        required
                                        autocomplete="current-password"
                                        placeholder="Masukkan password saat ini"
                                        class="w-full rounded-2xl border border-silver-200 bg-silver-100 px-4 py-3 pr-16 text-sm outline-none transition focus:border-ink focus:bg-white"
                                    />
                                    <button type="button" data-toggle-pw="current_password" class="toggle-pw-btn absolute right-3 top-1/2 -translate-y-1/2 rounded-lg px-2 py-1 text-[11px] font-semibold text-neutral-500 hover:text-ink cursor-pointer">Lihat</button>
                                </div>
                            </div>

                            <div>
                                <label for="new_password" class="block text-xs font-semibold text-neutral-600">Password Baru <span class="text-red-500">*</span></label>
                                <div class="relative mt-1.5">
                                    <input
                                        type="password"
                                        id="new_password"
                                        name="new_password"
                                        required
                                        minlength="6"
                                        autocomplete="new-password"
                                        placeholder="Minimal 6 karakter"
                                        class="w-full rounded-2xl border border-silver-200 bg-silver-100 px-4 py-3 pr-16 text-sm outline-none transition focus:border-ink focus:bg-white"
                                    />
                                    <button type="button" data-toggle-pw="new_password" class="toggle-pw-btn absolute right-3 top-1/2 -translate-y-1/2 rounded-lg px-2 py-1 text-[11px] font-semibold text-neutral-500 hover:text-ink cursor-pointer">Lihat</button>
                                </div>
                            </div>

                            <div>
                                <label for="confirm_password" class="block text-xs font-semibold text-neutral-600">Konfirmasi Password Baru <span class="text-red-500">*</span></label>
                                <div class="relative mt-1.5">
                                    <input
                                        type="password"
                                        id="confirm_password"
                                        name="confirm_password"
                                        required
                                        minlength="6"
                                        autocomplete="new-password"
                                        placeholder="Ulangi password baru"
                                        class="w-full rounded-2xl border border-silver-200 bg-silver-100 px-4 py-3 pr-16 text-sm outline-none transition focus:border-ink focus:bg-white"
                                    />
                                    <button type="button" data-toggle-pw="confirm_password" class="toggle-pw-btn absolute right-3 top-1/2 -translate-y-1/2 rounded-lg px-2 py-1 text-[11px] font-semibold text-neutral-500 hover:text-ink cursor-pointer">Lihat</button>
                                </div>
                            </div>

                            <div class="pt-2 flex justify-end">
                                <button type="button" id="btnOpenChangePwModal" class="w-full sm:w-auto rounded-full bg-ink px-7 py-3 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 cursor-pointer">
                                    Simpan Password Baru
                                </button>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Konfirmasi Ganti Password -->
    <div id="modalChangePasswordConfirm" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="changePwModalTitle">
        <div id="backdropChangePwConfirm" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <div class="relative z-10 w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all" onclick="event.stopPropagation()">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-cream text-ink">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
            </div>
            <h3 id="changePwModalTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Simpan Password Baru?</h3>
            <p class="mt-2 text-center text-sm font-normal leading-relaxed text-neutral-500">
                Password akun Anda akan langsung diperbarui dan password baru berlaku untuk sesi login berikutnya.
            </p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" id="btnCancelChangePw" class="rounded-full border border-silver-300 bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95 cursor-pointer">
                    Batal
                </button>
                <button type="button" id="btnConfirmChangePw" class="inline-flex items-center justify-center rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 disabled:opacity-50 active:scale-95 cursor-pointer">
                    Ya, Simpan
                </button>
            </div>
        </div>
    </div>

    <script>
    (function () {
        const form = document.getElementById('changePasswordForm');
        const currentInput = document.getElementById('current_password');
        const newInput = document.getElementById('new_password');
        const confirmInput = document.getElementById('confirm_password');
        const errorBox = document.getElementById('pwInlineError');
        const btnOpen = document.getElementById('btnOpenChangePwModal');
        const modal = document.getElementById('modalChangePasswordConfirm');
        const backdrop = document.getElementById('backdropChangePwConfirm');
        const btnCancel = document.getElementById('btnCancelChangePw');
        const btnConfirm = document.getElementById('btnConfirmChangePw');

        function showError(msg, focusEl) {
            if (errorBox) {
                errorBox.textContent = '⚠ ' + msg;
                errorBox.classList.remove('hidden');
            }
            if (focusEl && typeof focusEl.focus === 'function') {
                focusEl.focus();
            }
        }

        function clearError() {
            if (errorBox) {
                errorBox.textContent = '';
                errorBox.classList.add('hidden');
            }
        }

        function closeModal() {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
            if (btnConfirm) {
                btnConfirm.disabled = false;
                btnConfirm.textContent = 'Ya, Simpan';
            }
        }

        function openModal() {
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        document.querySelectorAll('.toggle-pw-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = document.getElementById(btn.getAttribute('data-toggle-pw') || '');
                if (!target) return;
                const show = target.type === 'password';
                target.type = show ? 'text' : 'password';
                btn.textContent = show ? 'Tutup' : 'Lihat';
            });
        });

        function validateForm() {
            clearError();
            const cur = currentInput?.value || '';
            const nw = newInput?.value || '';
            const cf = confirmInput?.value || '';

            if (!cur.trim()) {
                showError('Password saat ini wajib diisi.', currentInput);
                return false;
            }
            if (nw.length < 6) {
                showError('Password baru minimal terdiri dari 6 karakter.', newInput);
                return false;
            }
            if (nw === cur) {
                showError('Password baru tidak boleh sama dengan password saat ini.', newInput);
                return false;
            }
            if (cf !== nw) {
                showError('Konfirmasi password baru tidak cocok.', confirmInput);
                return false;
            }
            return true;
        }

        if (btnOpen) {
            btnOpen.addEventListener('click', () => {
                if (!validateForm()) return;
                openModal();
            });
        }

        if (form) {
            form.addEventListener('submit', (e) => {
                if (!validateForm()) {
                    e.preventDefault();
                }
            });
        }

        if (btnCancel) btnCancel.addEventListener('click', closeModal);
        if (backdrop) backdrop.addEventListener('click', closeModal);

        if (btnConfirm && form) {
            btnConfirm.addEventListener('click', () => {
                btnConfirm.disabled = true;
                btnConfirm.textContent = 'Menyimpan...';
                form.submit();
            });
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });
    })();
    </script>
</body>
</html>

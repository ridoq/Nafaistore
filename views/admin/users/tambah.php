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
            <div class="admin-content-container w-full max-w-3xl">
                <!-- Header Halaman -->
                <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between w-full">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Tambah Akun Admin Baru</h1>
                        <p class="mt-1 text-sm text-neutral-500">Daftarkan akun staf Admin toko dengan password sementara acak otomatis.</p>
                    </div>
                    <a href="<?= base_url('views/admin/users/index.php?tab=admin') ?>" class="inline-flex items-center gap-1.5 rounded-full border border-silver-200 bg-white px-4 py-2 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink self-start sm:self-auto shadow-2xs">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        Kembali ke Admin
                    </a>
                </div>

                <?php if (!empty($_GET['error'])): ?>
                    <div class="w-full mb-6 rounded-2xl bg-red-50 border border-red-200 p-4 text-xs font-semibold text-red-700">
                        ⚠ <?= htmlspecialchars($_GET['error']) ?>
                    </div>
                <?php endif; ?>

                <form id="createAdminForm" action="<?= base_url('controllers/UserController.php?action=create') ?>" method="POST" class="w-full rounded-3xl border border-silver-200 bg-white p-6 sm:p-8 shadow-sm space-y-5" novalidate>
                    <?= csrf_field() ?>
                    <div id="createAdminInlineError" class="hidden rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-600"></div>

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

                    <div class="rounded-2xl border border-silver-200 bg-silver-100/70 p-4 text-xs leading-relaxed text-neutral-600">
                        <p class="font-semibold text-ink">Password Sementara Otomatis &amp; Wajib Ganti Sandi</p>
                        <p class="mt-1">
                            Akun baru otomatis ditetapkan sebagai <strong class="font-semibold text-ink">Admin</strong>. Sistem akan men-generate <strong class="font-semibold text-ink">password sementara acak (8 karakter)</strong> yang ditampilkan <strong class="font-semibold text-ink">1 kali</strong> setelah disimpan. Staf wajib langsung mengganti password tersebut saat login pertama sebelum dapat mengakses menu lain.
                        </p>
                    </div>

                    <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 border-t border-silver-200">
                        <a href="<?= base_url('views/admin/users/index.php?tab=admin') ?>" class="inline-flex justify-center rounded-full border border-silver-200 bg-white px-6 py-3 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink">
                            Batal
                        </a>
                        <button type="button" id="btnOpenCreateAdminModal" class="inline-flex justify-center rounded-full bg-ink px-8 py-3 text-xs font-semibold text-white transition hover:bg-neutral-800 shadow-sm cursor-pointer">
                            Simpan Akun Baru
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <!-- Modal Konfirmasi Tambah Akun Admin Baru -->
    <div id="modalCreateAdminConfirm" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="createAdminModalTitle">
        <div id="backdropCreateAdminConfirm" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <div class="relative z-10 w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all" onclick="event.stopPropagation()">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-cream text-ink">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM3 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 019.374 21c-2.331 0-4.512-.645-6.374-1.766z"/></svg>
            </div>
            <h3 id="createAdminModalTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Buat Akun Admin Baru?</h3>
            <p id="createAdminModalDesc" class="mt-2 text-center text-sm font-normal leading-relaxed text-neutral-500">
                Sistem akan membuat akun Admin dan menampilkan password sementara acak 1 kali untuk disalin.
            </p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" id="btnCancelCreateAdmin" class="rounded-full border border-silver-300 bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95 cursor-pointer">
                    Batal
                </button>
                <button type="button" id="btnConfirmCreateAdmin" class="inline-flex items-center justify-center rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 disabled:opacity-50 active:scale-95 cursor-pointer">
                    Ya, Buat Akun
                </button>
            </div>
        </div>
    </div>

    <script>
    (function () {
        const form = document.getElementById('createAdminForm');
        const namaInput = document.getElementById('nama');
        const emailInput = document.getElementById('email');
        const waInput = document.getElementById('wa');
        const errorBox = document.getElementById('createAdminInlineError');
        const btnOpen = document.getElementById('btnOpenCreateAdminModal');
        const modal = document.getElementById('modalCreateAdminConfirm');
        const backdrop = document.getElementById('backdropCreateAdminConfirm');
        const descEl = document.getElementById('createAdminModalDesc');
        const btnCancel = document.getElementById('btnCancelCreateAdmin');
        const btnConfirm = document.getElementById('btnConfirmCreateAdmin');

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

        function validateForm() {
            clearError();
            const nama = (namaInput?.value || '').trim();
            const email = (emailInput?.value || '').trim();
            const wa = (waInput?.value || '').trim();
            const digitsWa = wa.replace(/\D/g, '');

            if (!nama || nama.length < 3) {
                showError('Nama lengkap minimal terdiri dari 3 karakter.', namaInput);
                return false;
            }
            if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showError('Format alamat email tidak valid.', emailInput);
                return false;
            }
            if (digitsWa.length < 9 || digitsWa.length > 15) {
                showError('Nomor WhatsApp tidak valid (9–15 digit angka).', waInput);
                return false;
            }
            return true;
        }

        function openModal() {
            if (!modal) return;
            const nama = (namaInput?.value || '').trim();
            if (descEl) {
                descEl.textContent = `Akun Admin untuk "${nama}" akan dibuat dengan password sementara acak (8 karakter) yang tampil 1 kali.`;
            }
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
            if (btnConfirm) {
                btnConfirm.disabled = false;
                btnConfirm.textContent = 'Ya, Buat Akun';
            }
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

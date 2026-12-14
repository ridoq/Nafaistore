<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/store-profile-model.php';

// Otoritas ketat: hanya Super Admin yang dapat mengakses halaman ini
require_super_admin();

$page_title = 'Kelola Profil Toko — Super Admin NAFA iSTORE';
$admin_page = 'profil_toko';

$profile = get_store_profile();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($page_title) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="<?= asset('js/config/tailwind.config.js') ?>"></script>
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>?v=<?= time() ?>" />
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>?v=<?= time() ?>" />
</head>
<body class="admin-shell flex h-screen overflow-hidden bg-silver-100 font-sans text-ink selection:bg-cream">
    <div id="adminSbBackdrop" class="fixed inset-0 z-40 hidden bg-black/40 sm:hidden"></div>

    <!-- Sidebar -->
    <?php require_once APP_ROOT . '/views/includes/sidebar-admin.php'; ?>

    <div class="flex flex-1 flex-col overflow-hidden w-full">
        <?php require_once APP_ROOT . '/views/includes/topbar-admin.php'; ?>

        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto p-6 sm:p-8 w-full">
            <div class="admin-content-container w-full max-w-6xl mx-auto">
                <!-- Header Halaman -->
                <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between w-full">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Kelola Profil Toko</h1>
                        <p class="mt-1 text-sm text-neutral-500">Pembaruan terakhir <?= htmlspecialchars(substr($profile['updated_at'] ?? date('Y-m-d'), 0, 10)) ?></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="<?= base_url('views/public/kontak.php') ?>" target="_blank" class="inline-flex items-center gap-2 rounded-full border border-silver-200 bg-white px-4 py-2.5 text-xs font-semibold text-neutral-700 shadow-2xs transition hover:border-ink hover:text-ink">
                            <svg class="h-3.5 w-3.5 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" /></svg>
                            Lihat Halaman Kontak
                        </a>
                    </div>
                </div>

                <!-- Flash Notification -->
                <?php if (!empty($_GET['msg'])): ?>
                    <div class="mb-6 rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-xs font-semibold text-emerald-800 flex items-center justify-between">
                        <span class="flex items-center gap-2">
                            <span>✓</span>
                            <?= htmlspecialchars($_GET['msg']) ?>
                        </span>
                        <a href="<?= base_url('views/admin/profil-toko/index.php') ?>" class="text-neutral-400 hover:text-ink">×</a>
                    </div>
                <?php endif; ?>

                <?php if (!empty($_GET['error'])): ?>
                    <div class="mb-6 rounded-2xl bg-red-50 border border-red-200 p-4 text-xs font-semibold text-red-700 flex items-center justify-between">
                        <span class="flex items-center gap-2">
                            <span>⚠️</span>
                            <?= htmlspecialchars($_GET['error']) ?>
                        </span>
                        <a href="<?= base_url('views/admin/profil-toko/index.php') ?>" class="text-neutral-400 hover:text-ink">×</a>
                    </div>
                <?php endif; ?>

                <!-- Form Kelola Profil Toko -->
                <form id="storeProfileForm" action="<?= base_url('controllers/StoreProfileController.php?action=update') ?>" method="POST" class="space-y-6">
                    <?= csrf_field() ?>
                    <!-- Section 1: Kontak Resmi & Lokasi Gerai Fisik -->
                    <div class="rounded-3xl border border-silver-200 bg-white p-6 sm:p-8 shadow-sm">
                        <div class="border-b border-silver-200 pb-4 mb-6">
                            <h2 class="text-base font-bold text-ink sm:text-lg">Kontak & Lokasi Gerai</h2>
                        </div>
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <label for="whatsapp" class="block text-xs font-semibold uppercase tracking-wider text-neutral-400 mb-1.5">No. WhatsApp Toko <span class="text-red-500">*</span></label>
                                <input
                                    type="text"
                                    id="whatsapp"
                                    name="whatsapp"
                                    value="<?= htmlspecialchars($profile['whatsapp']) ?>"
                                    required
                                    class="w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm font-mono text-ink outline-none transition focus:border-ink shadow-2xs"
                                    placeholder="6281234567890"
                                />
                                <p class="mt-1 text-[11px] text-neutral-400">Gunakan format internasional diawali 62.</p>
                            </div>
                            <div>
                                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-neutral-400 mb-1.5">Email Resmi Toko</label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="<?= htmlspecialchars($profile['email']) ?>"
                                    class="w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm text-ink outline-none transition focus:border-ink shadow-2xs"
                                    placeholder="halo@nafaistore.id"
                                />
                            </div>
                            <div class="sm:col-span-2">
                                <label for="address" class="block text-xs font-semibold uppercase tracking-wider text-neutral-400 mb-1.5">Alamat Lengkap Gerai <span class="text-red-500">*</span></label>
                                <input
                                    type="text"
                                    id="address"
                                    name="address"
                                    value="<?= htmlspecialchars($profile['address']) ?>"
                                    required
                                    class="w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm text-ink outline-none transition focus:border-ink shadow-2xs"
                                    placeholder="Jl. Teknologi No. 88, Lowokwaru, Kota Malang, Jawa Timur"
                                />
                            </div>
                            <div class="sm:col-span-2">
                                <label for="maps_url" class="block text-xs font-semibold uppercase tracking-wider text-neutral-400 mb-1.5">Tautan Google Maps</label>
                                <input
                                    type="url"
                                    id="maps_url"
                                    name="maps_url"
                                    value="<?= htmlspecialchars($profile['maps_url']) ?>"
                                    class="w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm text-ink outline-none transition focus:border-ink shadow-2xs"
                                    placeholder="https://maps.google.com/?q=..."
                                />
                            </div>
                            <div class="sm:col-span-2">
                                <label for="maps_embed" class="block text-xs font-semibold uppercase tracking-wider text-neutral-400 mb-1.5">URL Embed Iframe Peta Google Maps</label>
                                <input
                                    type="text"
                                    id="maps_embed"
                                    name="maps_embed"
                                    value="<?= htmlspecialchars($profile['maps_embed']) ?>"
                                    class="w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm text-ink outline-none transition focus:border-ink shadow-2xs font-mono text-xs"
                                    placeholder="https://maps.google.com/maps?q=...&output=embed"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Jam Operasional Gerai -->
                    <div class="rounded-3xl border border-silver-200 bg-white p-6 sm:p-8 shadow-sm">
                        <div class="border-b border-silver-200 pb-4 mb-6">
                            <h2 class="text-base font-bold text-ink sm:text-lg">Jam Operasional Toko</h2>
                        </div>
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                            <div>
                                <label for="hours_weekday" class="block text-xs font-semibold uppercase tracking-wider text-neutral-400 mb-1.5">Senin – Jumat</label>
                                <input
                                    type="text"
                                    id="hours_weekday"
                                    name="hours_weekday"
                                    value="<?= htmlspecialchars($profile['hours_weekday']) ?>"
                                    class="w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm text-ink outline-none transition focus:border-ink shadow-2xs"
                                    placeholder="09.00–21.00"
                                />
                            </div>
                            <div>
                                <label for="hours_weekend" class="block text-xs font-semibold uppercase tracking-wider text-neutral-400 mb-1.5">Sabtu – Minggu</label>
                                <input
                                    type="text"
                                    id="hours_weekend"
                                    name="hours_weekend"
                                    value="<?= htmlspecialchars($profile['hours_weekend']) ?>"
                                    class="w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm text-ink outline-none transition focus:border-ink shadow-2xs"
                                    placeholder="09.00–21.00"
                                />
                            </div>
                            <div>
                                <label for="hours_holiday" class="block text-xs font-semibold uppercase tracking-wider text-neutral-400 mb-1.5">Libur Nasional</label>
                                <input
                                    type="text"
                                    id="hours_holiday"
                                    name="hours_holiday"
                                    value="<?= htmlspecialchars($profile['hours_holiday']) ?>"
                                    class="w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm text-ink outline-none transition focus:border-ink shadow-2xs"
                                    placeholder="10.00–18.00"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Section 4: Media Sosial & Marketplace -->
                    <div class="rounded-3xl border border-silver-200 bg-white p-6 sm:p-8 shadow-sm">
                        <div class="border-b border-silver-200 pb-4 mb-6">
                            <h2 class="text-base font-bold text-ink sm:text-lg">Media Sosial & Marketplace</h2>
                        </div>
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <label for="instagram" class="block text-xs font-semibold uppercase tracking-wider text-neutral-400 mb-1.5">Instagram</label>
                                <input
                                    type="text"
                                    id="instagram"
                                    name="instagram"
                                    value="<?= htmlspecialchars($profile['instagram']) ?>"
                                    class="w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm text-ink outline-none transition focus:border-ink shadow-2xs"
                                    placeholder="@nafaistore.malang"
                                />
                            </div>
                            <div>
                                <label for="tokopedia" class="block text-xs font-semibold uppercase tracking-wider text-neutral-400 mb-1.5">Toko Tokopedia</label>
                                <input
                                    type="url"
                                    id="tokopedia"
                                    name="tokopedia"
                                    value="<?= htmlspecialchars($profile['tokopedia']) ?>"
                                    class="w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm text-ink outline-none transition focus:border-ink shadow-2xs"
                                    placeholder="https://www.tokopedia.com/nafaistore"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Action Buttons -->
                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-4">
                        <a href="<?= base_url('views/admin/index.php') ?>" class="inline-flex justify-center rounded-full border border-silver-200 bg-white px-6 py-3 text-xs font-semibold text-neutral-600 shadow-2xs transition hover:border-ink hover:text-ink cursor-pointer">
                            Kembali
                        </a>
                        <button type="button" id="btnSaveStoreProfile" class="inline-flex justify-center rounded-full bg-ink px-8 py-3 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 cursor-pointer">
                            Simpan Perubahan Profil Toko
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <!-- Modal Konfirmasi Simpan Profil Toko -->
    <div id="modalSaveProfileConfirm" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="saveProfileModalTitle">
        <div id="backdropSaveProfileConfirm" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <div class="relative z-10 w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all" onclick="event.stopPropagation()">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
            </div>
            <h3 id="saveProfileModalTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Simpan Profil Toko?</h3>
            <p class="mt-2 text-center text-sm font-normal leading-relaxed text-neutral-500">
                Perubahan informasi toko, jam operasional, dan tautan kontak akan langsung diperbarui.
            </p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" id="btnCancelSaveProfile" class="rounded-full border border-silver-300 bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95 cursor-pointer">
                    Batal
                </button>
                <button type="button" id="btnConfirmSaveProfile" class="inline-flex items-center justify-center rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 disabled:opacity-50 active:scale-95 cursor-pointer">
                    Ya, Simpan
                </button>
            </div>
        </div>
    </div>

    <script>
    (function () {
        const form = document.getElementById('storeProfileForm');
        const btnOpen = document.getElementById('btnSaveStoreProfile');
        const modal = document.getElementById('modalSaveProfileConfirm');
        const backdrop = document.getElementById('backdropSaveProfileConfirm');
        const btnCancel = document.getElementById('btnCancelSaveProfile');
        const btnConfirm = document.getElementById('btnConfirmSaveProfile');

        function closeSaveProfileModal() {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
            if (btnConfirm) {
                btnConfirm.disabled = false;
                btnConfirm.textContent = 'Ya, Simpan';
            }
        }

        function openSaveProfileModal() {
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        if (btnOpen && form) {
            btnOpen.addEventListener('click', () => {
                if (!form.reportValidity()) return;
                openSaveProfileModal();
            });
        }

        if (btnCancel) btnCancel.addEventListener('click', closeSaveProfileModal);
        if (backdrop) backdrop.addEventListener('click', closeSaveProfileModal);

        if (btnConfirm && form) {
            btnConfirm.addEventListener('click', () => {
                btnConfirm.disabled = true;
                btnConfirm.textContent = 'Menyimpan...';
                form.submit();
            });
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeSaveProfileModal();
            }
        });
    })();
    </script>
</body>
</html>

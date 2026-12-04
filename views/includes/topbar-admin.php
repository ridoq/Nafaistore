<?php
/**
 * NAFA iSTORE — Topbar Admin Konsisten (Apple-inspired)
 * Komponen header topbar seragam untuk seluruh panel admin
 */
$user_name = $_SESSION['user_nama'] ?? 'Admin';
$user_initial = strtoupper(substr($user_name, 0, 1));
$user_role_label = ucwords(str_replace('_', ' ', $_SESSION['user_role'] ?? 'admin'));
?>
<!-- Topbar Konsisten h-[76px] -->
<header class="flex h-[76px] shrink-0 items-center justify-between border-b border-silver-200 bg-white/90 px-6 backdrop-blur-md sm:px-8">
    <div class="flex items-center gap-3">
        <button id="btnToggleSidebar" type="button" class="grid h-10 w-10 place-items-center rounded-xl border border-silver-300 text-neutral-700 transition hover:bg-silver-100 hover:text-ink focus:outline-none" aria-label="Toggle Sidebar" title="Buka/Tutup Sidebar">
            <!-- Icon Panel Close (ketika sidebar terbuka) -->
            <svg id="iconSidebarClose" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <rect width="18" height="18" x="3" y="3" rx="2.5" />
                <path d="M9 3v18" />
                <path d="m14 9-3 3 3 3" />
            </svg>
            <!-- Icon Panel Open (ketika sidebar tertutup) -->
            <svg id="iconSidebarOpen" class="hidden h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <rect width="18" height="18" x="3" y="3" rx="2.5" />
                <path d="M9 3v18" />
                <path d="m13 9 3 3-3 3" />
            </svg>
        </button>
    </div>

    <!-- Profile Option Dropdown -->
    <div class="relative" id="profileDropdownContainer">
        <button id="profileDropdownBtn" type="button" class="flex items-center gap-2 rounded-full p-1 transition hover:ring-2 hover:ring-silver-300 focus:outline-none" aria-expanded="false" aria-haspopup="true">
            <span class="grid h-10 w-10 place-items-center rounded-full bg-cream text-sm font-bold text-ink select-none">
                <?= htmlspecialchars($user_initial) ?>
            </span>
            <svg class="h-4 w-4 text-neutral-500 transition-transform duration-200" id="profileChevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
        </button>

        <div id="profileDropdownMenu" class="absolute right-0 mt-2 hidden w-60 origin-top-right rounded-2xl border border-silver-200 bg-white p-2 shadow-xl ring-1 ring-black/5 z-50">
            <div class="border-b border-silver-200 px-3 py-2.5">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-neutral-400">Akun Terhubung</p>
                <p class="mt-0.5 truncate text-sm font-semibold text-ink"><?= htmlspecialchars($user_name) ?></p>
                <p class="mt-0.5 text-xs font-medium text-neutral-500"><?= htmlspecialchars($user_role_label) ?></p>
            </div>
            <div class="pt-1">
                <a href="<?= base_url('index.php') ?>" target="_blank" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-semibold text-neutral-600 transition hover:bg-neutral-50 hover:text-ink">
                    <svg class="h-4 w-4 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Lihat Web Utama
                </a>
                <a href="<?= base_url('controllers/AuthController.php?action=logout') ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50">
                    <svg class="h-4 w-4 text-red-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    Keluar / Logout
                </a>
            </div>
        </div>
    </div>
</header>
<script>
(function() {
    function setupAdminTopbarShell() {
        const profileBtn = document.getElementById('profileDropdownBtn');
        const profileMenu = document.getElementById('profileDropdownMenu');
        const profileChevron = document.getElementById('profileChevron');
        const toggleBtn = document.getElementById('btnToggleSidebar');
        const iconClose = document.getElementById('iconSidebarClose');
        const iconOpen = document.getElementById('iconSidebarOpen');
        const backdrop = document.getElementById('adminSbBackdrop');

        function updateSidebarIcon(isClosed) {
            if (iconClose && iconOpen) {
                if (isClosed) {
                    iconClose.classList.add('hidden');
                    iconOpen.classList.remove('hidden');
                    toggleBtn?.setAttribute('title', 'Buka Sidebar');
                } else {
                    iconClose.classList.remove('hidden');
                    iconOpen.classList.add('hidden');
                    toggleBtn?.setAttribute('title', 'Tutup Sidebar');
                }
            }
        }

        // 1. Profile Dropdown (Menggunakan onclick agar deterministik dan tidak bentrok)
        if (profileBtn && profileMenu) {
            profileBtn.onclick = function(e) {
                e.preventDefault();
                e.stopPropagation();
                const willOpen = profileMenu.classList.contains('hidden');
                if (willOpen) {
                    profileMenu.classList.remove('hidden');
                    profileBtn.setAttribute('aria-expanded', 'true');
                    if (profileChevron) profileChevron.style.transform = 'rotate(180deg)';
                } else {
                    profileMenu.classList.add('hidden');
                    profileBtn.setAttribute('aria-expanded', 'false');
                    if (profileChevron) profileChevron.style.transform = 'rotate(0deg)';
                }
            };

            // Global click outside & ESC (hanya dipasang 1x di level window)
            if (!window.__adminProfileDocClickAttached) {
                window.__adminProfileDocClickAttached = true;
                document.addEventListener('click', function(e) {
                    const btn = document.getElementById('profileDropdownBtn');
                    const menu = document.getElementById('profileDropdownMenu');
                    const chev = document.getElementById('profileChevron');
                    if (menu && !menu.classList.contains('hidden')) {
                        if (!menu.contains(e.target) && !btn?.contains(e.target)) {
                            menu.classList.add('hidden');
                            btn?.setAttribute('aria-expanded', 'false');
                            if (chev) chev.style.transform = 'rotate(0deg)';
                        }
                    }
                });

                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        const btn = document.getElementById('profileDropdownBtn');
                        const menu = document.getElementById('profileDropdownMenu');
                        const chev = document.getElementById('profileChevron');
                        if (menu && !menu.classList.contains('hidden')) {
                            menu.classList.add('hidden');
                            btn?.setAttribute('aria-expanded', 'false');
                            if (chev) chev.style.transform = 'rotate(0deg)';
                        }
                    }
                });
            }
        }

        // 2. Sidebar Toggle (Mobile & Desktop)
        if (toggleBtn) {
            toggleBtn.onclick = function(e) {
                e.preventDefault();
                e.stopPropagation();
                if (window.innerWidth <= 640) {
                    const isOpen = document.body.classList.toggle('sidebar-open');
                    if (backdrop) backdrop.classList.toggle('hidden', !isOpen);
                    updateSidebarIcon(!isOpen);
                } else {
                    const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
                    updateSidebarIcon(isCollapsed);
                }
            };
        }

        // 3. Backdrop Click untuk Mobile
        if (backdrop) {
            backdrop.onclick = function(e) {
                document.body.classList.remove('sidebar-open');
                backdrop.classList.add('hidden');
                updateSidebarIcon(true);
            };
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupAdminTopbarShell);
    } else {
        setupAdminTopbarShell();
    }
})();
</script>

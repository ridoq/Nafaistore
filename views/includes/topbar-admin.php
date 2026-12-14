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
    <div class="flex items-center gap-3 min-w-0">
        <button id="btnToggleSidebar" type="button" class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-silver-300 text-neutral-700 transition hover:bg-silver-100 hover:text-ink focus:outline-none cursor-pointer" aria-label="Toggle Sidebar" title="Buka/Tutup Sidebar">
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

        <!-- Brand ringkas tampil di Topbar pada layar Mobile & Tablet (< 1024px) -->
        <a href="<?= base_url('views/admin/index.php') ?>" class="lg:hidden flex items-center gap-2 min-w-0">
            <svg class="shrink-0" width="20" height="23" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#0A0A0A" d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.03 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701"/>
                <text x="11" y="15" text-anchor="middle" font-size="6" font-weight="800" fill="#F6F1E7" font-family="Inter, sans-serif">NF</text>
            </svg>
            <span class="truncate text-sm font-bold tracking-wide text-ink">NAFA <span class="italic">i</span>STORE</span>
        </a>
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
                <a href="<?= base_url('views/admin/profil-akun/index.php') ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-semibold text-neutral-600 transition hover:bg-neutral-50 hover:text-ink">
                    <svg class="h-4 w-4 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                    Ganti Password
                </a>
                <a href="<?= base_url('index.php') ?>" target="_blank" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-semibold text-neutral-600 transition hover:bg-neutral-50 hover:text-ink">
                    <svg class="h-4 w-4 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Lihat Web Utama
                </a>
                <form method="POST" action="<?= base_url('controllers/AuthController.php?action=logout') ?>" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-xs font-semibold text-red-600 transition hover:bg-red-50 cursor-pointer">
                        <svg class="h-4 w-4 text-red-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        Keluar / Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
<script src="<?= asset_v('js/components/sanitize.js') ?>"></script>
<script>
window.CSRF_TOKEN = <?= json_encode(csrf_token(), JSON_UNESCAPED_SLASHES) ?>;
window.submitPostForm = function(actionUrl, params) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = actionUrl;
    form.style.display = 'none';

    const addField = (k, v) => {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = k;
        inp.value = v == null ? '' : String(v);
        form.appendChild(inp);
    };

    addField('csrf_token', window.CSRF_TOKEN || '');
    if (params && typeof params === 'object') {
        Object.keys(params).forEach((k) => addField(k, params[k]));
    }
    document.body.appendChild(form);
    form.submit();
};
if (!window.__csrfFetchPatched && typeof window.fetch === 'function') {
    window.__csrfFetchPatched = true;
    const origFetch = window.fetch.bind(window);
    window.fetch = function(input, init) {
        const opts = init ? Object.assign({}, init) : {};
        const method = String(opts.method || (input instanceof Request ? input.method : 'GET')).toUpperCase();
        if (method === 'POST') {
            const headers = new Headers(opts.headers || (input instanceof Request ? input.headers : undefined));
            if (!headers.has('X-CSRF-Token') && window.CSRF_TOKEN) {
                headers.set('X-CSRF-Token', window.CSRF_TOKEN);
            }
            opts.headers = headers;
        }
        return origFetch(input, opts);
    };
}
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

        // 2. Sidebar Toggle (Mobile/Tablet < 1024px & Desktop >= 1024px)
        const MOBILE_BP = 1024;
        const closeMobileBtn = document.getElementById('btnCloseSidebarMobile');

        function closeMobileSidebar() {
            document.body.classList.remove('sidebar-open');
            if (backdrop) backdrop.classList.add('hidden');
            updateSidebarIcon(true);
        }

        function syncSidebarViewportState() {
            if (window.innerWidth < MOBILE_BP) {
                const isOpen = document.body.classList.contains('sidebar-open');
                if (backdrop) backdrop.classList.toggle('hidden', !isOpen);
                updateSidebarIcon(!isOpen);
            } else {
                document.body.classList.remove('sidebar-open');
                if (backdrop) backdrop.classList.add('hidden');
                updateSidebarIcon(document.body.classList.contains('sidebar-collapsed'));
            }
        }

        syncSidebarViewportState();

        if (toggleBtn) {
            toggleBtn.onclick = function(e) {
                e.preventDefault();
                e.stopPropagation();
                if (window.innerWidth < MOBILE_BP) {
                    const isOpen = document.body.classList.toggle('sidebar-open');
                    if (backdrop) backdrop.classList.toggle('hidden', !isOpen);
                    updateSidebarIcon(!isOpen);
                } else {
                    const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
                    updateSidebarIcon(isCollapsed);
                }
            };
        }

        // 3. Backdrop & Tombol Close (X) untuk Mobile/Tablet
        if (backdrop) {
            backdrop.onclick = function() {
                closeMobileSidebar();
            };
        }
        if (closeMobileBtn) {
            closeMobileBtn.onclick = function(e) {
                e.preventDefault();
                closeMobileSidebar();
            };
        }

        if (!window.__adminSidebarGlobalBound) {
            window.__adminSidebarGlobalBound = true;
            window.addEventListener('resize', syncSidebarViewportState);
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
                    closeMobileSidebar();
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupAdminTopbarShell);
    } else {
        setupAdminTopbarShell();
    }
})();
</script>

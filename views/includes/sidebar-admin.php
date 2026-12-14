<?php
/**
 * NAFA iSTORE — Sidebar Panel Admin
 * PBL SMT3 SIB Polinema
 */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/order-model.php';
$admin_page = $admin_page ?? '';
$sidebar_order_stats = get_order_stats();
?>
<!-- Admin Sidebar -->
<aside id="adminSidebar" class="sticky top-0 flex h-screen max-h-screen w-80 shrink-0 flex-col border-r border-silver-200 bg-white transition-all duration-300">
    <!-- Brand & Tombol Tutup Drawer Mobile -->
    <div class="flex h-[76px] shrink-0 items-center justify-between border-b border-silver-200 px-5 sm:px-6">
        <a href="<?= base_url('views/admin/index.php') ?>" class="flex items-center gap-3 min-w-0">
            <svg class="shrink-0" width="24" height="28" viewBox="0 0 24 24" aria-hidden="true">
                <path
                    fill="#0A0A0A"
                    d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.03 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701"
                />
                <text x="11" y="15" text-anchor="middle" font-size="6" font-weight="800" fill="#F6F1E7" font-family="Inter, sans-serif">NF</text>
            </svg>
            <span class="truncate text-base font-bold tracking-wide text-ink">NAFA <span class="italic">i</span>STORE</span>
        </a>
        <button type="button" id="btnCloseSidebarMobile" class="lg:hidden grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-silver-200 text-neutral-500 transition hover:border-ink hover:bg-silver-100 hover:text-ink cursor-pointer" aria-label="Tutup Menu Navigasi" title="Tutup Menu">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <!-- Nav List -->
    <nav class="flex-1 space-y-1 overflow-y-auto p-4 text-sm font-medium">
        <a href="<?= base_url('views/admin/index.php') ?>" class="flex items-center gap-3 rounded-xl px-4 py-3 <?= $admin_page === 'dashboard' ? 'bg-ink font-semibold text-white shadow-2xs' : 'text-neutral-600 hover:bg-neutral-50 hover:text-ink' ?>">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Dashboard
        </a>
        <a href="<?= base_url('views/admin/pesanan/index.php') ?>" class="flex items-center gap-3 rounded-xl px-4 py-3 <?= $admin_page === 'pesanan' ? 'bg-ink font-semibold text-white shadow-2xs' : 'text-neutral-600 hover:bg-neutral-50 hover:text-ink' ?>">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            <span class="flex-1">Pemesanan</span>
            <?php if (($sidebar_order_stats['menunggu'] ?? 0) > 0): ?>
            <span class="grid h-5 min-w-[20px] place-items-center rounded-full px-1.5 text-[11px] font-bold leading-none <?= $admin_page === 'pesanan' ? 'bg-white text-ink shadow-2xs' : 'bg-ink text-white' ?>">
                <?= $sidebar_order_stats['menunggu'] ?>
            </span>
            <?php endif; ?>
        </a>
        <!-- Katalog Produk Submenu Group -->
        <?php $is_prod_active = in_array($admin_page, ['produk', 'produk_baru', 'produk_second'], true); ?>
        <div class="space-y-1">
            <button
                type="button"
                onclick="toggleSidebarProductMenu()"
                class="flex w-full items-center justify-between rounded-xl px-4 py-3 text-left transition <?= $is_prod_active ? 'bg-ink font-semibold text-white shadow-2xs' : 'text-neutral-600 hover:bg-neutral-50 hover:text-ink' ?>"
                aria-expanded="<?= $is_prod_active ? 'true' : 'false' ?>"
                id="btnSidebarProduct"
            >
                <span class="flex items-center gap-3">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span>Katalog Produk</span>
                </span>
                <svg
                    id="chevronSidebarProduct"
                    class="h-4 w-4 transition-transform duration-200 <?= $is_prod_active ? 'rotate-180 text-white/80' : 'text-neutral-400' ?>"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            <!-- Option 1: Produk Baru | Option 2: Produk Second (Tanpa Badge, Sub Menu Active Cream) -->
            <div id="subnavSidebarProduct" class="space-y-1 pl-4 pr-1 <?= $is_prod_active ? '' : 'hidden' ?>">
                <a
                    href="<?= base_url('views/admin/produk/baru.php') ?>"
                    class="flex items-center gap-2.5 rounded-xl px-4 py-2.5 text-xs transition <?= $admin_page === 'produk_baru' ? 'bg-cream font-semibold text-ink shadow-2xs' : 'text-neutral-600 hover:bg-neutral-100 hover:text-ink font-medium' ?>"
                >
                    <span class="h-1.5 w-1.5 rounded-full <?= $admin_page === 'produk_baru' ? 'bg-ink' : 'bg-neutral-400' ?>"></span>
                    <span class="flex-1">Produk Baru</span>
                </a>
                <a
                    href="<?= base_url('views/admin/produk/second.php') ?>"
                    class="flex items-center gap-2.5 rounded-xl px-4 py-2.5 text-xs transition <?= $admin_page === 'produk_second' ? 'bg-cream font-semibold text-ink shadow-2xs' : 'text-neutral-600 hover:bg-neutral-100 hover:text-ink font-medium' ?>"
                >
                    <span class="h-1.5 w-1.5 rounded-full <?= $admin_page === 'produk_second' ? 'bg-ink' : 'bg-neutral-400' ?>"></span>
                    <span class="flex-1">Produk Second</span>
                </a>
            </div>
        </div>
        <a href="<?= base_url('views/admin/blog/index.php') ?>" class="flex items-center gap-3 rounded-xl px-4 py-3 <?= $admin_page === 'blog' ? 'bg-ink font-semibold text-white shadow-2xs' : 'text-neutral-600 hover:bg-neutral-50 hover:text-ink' ?>">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
            Artikel Blog
        </a>
        <a href="<?= base_url('views/admin/users/index.php') ?>" class="flex items-center gap-3 rounded-xl px-4 py-3 <?= $admin_page === 'users' ? 'bg-ink font-semibold text-white shadow-2xs' : 'text-neutral-600 hover:bg-neutral-50 hover:text-ink' ?>">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
            <?= (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'super_admin') ? 'Kelola User' : 'Kelola Customer' ?>
        </a>
        <?php if (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'super_admin'): ?>
        <a href="<?= base_url('views/admin/profil-toko/index.php') ?>" class="flex items-center gap-3 rounded-xl px-4 py-3 <?= $admin_page === 'profil_toko' ? 'bg-ink font-semibold text-white shadow-2xs' : 'text-neutral-600 hover:bg-neutral-50 hover:text-ink' ?>">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
            Profil Toko
        </a>
        <?php endif; ?>
    </nav>

    <!-- Bottom Actions -->
    <div class="shrink-0 border-t border-silver-200 p-4">
        <a href="<?= base_url('index.php') ?>" class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-xs font-semibold text-neutral-600 hover:bg-neutral-50 hover:text-ink">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Lihat Web Utama
        </a>
    </div>
</aside>
<script>
function toggleSidebarProductMenu() {
    const subnav = document.getElementById('subnavSidebarProduct');
    const chevron = document.getElementById('chevronSidebarProduct');
    const btn = document.getElementById('btnSidebarProduct');
    if (!subnav) return;
    const isHidden = subnav.classList.toggle('hidden');
    if (chevron) {
        if (isHidden) chevron.classList.remove('rotate-180');
        else chevron.classList.add('rotate-180');
    }
    if (btn) btn.setAttribute('aria-expanded', !isHidden);
}
</script>

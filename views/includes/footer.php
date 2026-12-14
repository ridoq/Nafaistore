<?php
/**
 * NAFA iSTORE — Footer Komponen & Script Loader
 * PBL SMT3 SIB Polinema
 */
require_once __DIR__ . '/helpers.php';
?>
    <!-- ══════════ FOOTER ══════════ -->
    <footer class="border-t border-silver-200 bg-white py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 md:grid-cols-4">
                <div class="md:col-span-2">
                    <a href="<?= base_url('index.php') ?>" class="flex items-center gap-3">
                        <svg width="26" height="30" viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                fill="#0A0A0A"
                                d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.03 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701"
                            />
                            <text x="11" y="15" text-anchor="middle" font-size="6" font-weight="800" fill="#F6F1E7" font-family="Inter, sans-serif">NF</text>
                        </svg>
                        <span class="text-base font-bold tracking-wide sm:text-lg">NAFA <span class="italic">i</span>STORE</span>
                    </a>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-neutral-500">
                        Destinasi terpercaya untuk iPhone original baru maupun second bergaransi resmi. Kualitas terinspeksi, transparan, dan terpercaya di Malang.
                    </p>
                </div>
                <div>
                    <h4 class="text-sm font-semibold">Navigasi</h4>
                    <ul class="mt-4 space-y-3 text-sm text-neutral-500">
                        <li><a href="<?= base_url('index.php') ?>" class="hover:text-ink transition">Beranda</a></li>
                        <li><a href="<?= base_url('index.php?page=iphone') ?>" class="hover:text-ink transition">iPhone New</a></li>
                        <li><a href="<?= base_url('index.php?page=iphone-second') ?>" class="hover:text-ink transition">iPhone Second</a></li>
                        <li><a href="<?= base_url('index.php?page=blog') ?>" class="hover:text-ink transition">Blog Edukasi</a></li>
                        <li><a href="<?= base_url('index.php?page=kontak') ?>" class="hover:text-ink transition">Kontak & Lokasi Gerai</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-sm font-semibold">Kontak Gerai</h4>
                    <ul class="mt-4 space-y-3 text-sm text-neutral-500">
                        <li><a href="https://wa.me/<?= APP_WA ?>" target="_blank" rel="noopener noreferrer" class="hover:text-ink transition">WA: <?= APP_PHONE ?></a></li>
                        <li><?= APP_EMAIL ?></li>
                        <li><?= APP_ADDRESS ?></li>
                        <li>Buka Setiap hari, 09.00–21.00 WIB</li>
                    </ul>
                </div>
            </div>
            <div class="mt-12 flex flex-col items-center justify-between gap-3 border-t border-silver-200 pt-8 text-xs text-neutral-400 sm:flex-row">
                <p><span id="footerCopyrightSymbol" style="cursor:inherit;color:inherit;text-decoration:none;background:transparent;border:none;outline:none;-webkit-tap-highlight-color:transparent;">©</span> <?= date('Y') ?> NAFA iSTORE. Semua hak dilindungi.</p>
                <div class="flex gap-6">
                    <a href="#" class="hover:text-ink transition">Syarat & Ketentuan</a>
                    <a href="#" class="hover:text-ink transition">Kebijakan Privasi</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Global Toast Component (Kanan Atas) -->
    <div
        id="toast"
        class="pointer-events-none fixed right-4 top-24 z-[60] max-w-[calc(100vw-2rem)] -translate-y-4 rounded-2xl border border-silver-200/80 bg-cream/95 px-5 py-3.5 text-sm font-medium text-ink opacity-0 shadow-xl backdrop-blur-md transition-all duration-300 sm:right-6 sm:max-w-sm"
    >
        <span id="toastMsg"></span>
    </div>

    <!-- Global Centered Confirmation Alert Modal -->
    <div
        id="confirmModal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirmModalTitle"
        class="fixed inset-0 z-[70] hidden items-center justify-center bg-ink/40 p-4 opacity-0 backdrop-blur-[2px] transition-opacity duration-200"
    >
        <div
            id="confirmModalBox"
            class="w-full max-w-md scale-95 rounded-3xl border border-silver-200 bg-white p-6 shadow-2xl transition-all duration-200 sm:p-7"
        >
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-cream text-ink">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 id="confirmModalTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Konfirmasi</h3>
            <p id="confirmModalDesc" class="mt-2 text-center text-sm leading-relaxed text-neutral-500">Apakah Anda yakin ingin melanjutkan?</p>
            <div id="confirmModalDetails" class="mt-4 hidden rounded-2xl border border-silver-200 bg-silver-100 p-4 text-xs leading-relaxed text-neutral-600"></div>
            <div class="mt-6 grid grid-cols-2 gap-3">
                <button
                    id="confirmModalCancelBtn"
                    type="button"
                    class="rounded-full border border-silver-300 bg-white px-5 py-3 text-sm font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95"
                >
                    Batal
                </button>
                <button
                    id="confirmModalOkBtn"
                    type="button"
                    class="rounded-full bg-ink px-5 py-3 text-sm font-semibold text-white transition hover:bg-neutral-800 active:scale-95"
                >
                    Ya
                </button>
            </div>
        </div>
    </div>

    <!-- Global DB Products & Store Profile from PostgreSQL -->
    <?php
    require_once APP_ROOT . '/views/includes/product-model.php';
    require_once APP_ROOT . '/views/includes/store-profile-model.php';
    $footer_store = function_exists('get_store_profile') ? get_store_profile() : [];
    $jsStoreData = [
        'name' => $footer_store['store_name'] ?? APP_NAME,
        'phone' => $footer_store['phone'] ?? APP_PHONE,
        'wa' => 'https://wa.me/' . preg_replace('/\D/', '', $footer_store['whatsapp'] ?? APP_WA),
        'email' => $footer_store['email'] ?? APP_EMAIL,
        'address' => $footer_store['address'] ?? APP_ADDRESS,
        'hours' => !empty($footer_store['hours_weekday']) ? ('Setiap hari, ' . $footer_store['hours_weekday'] . ' WIB') : (defined('APP_HOURS') ? APP_HOURS : 'Setiap hari, 09.00–21.00 WIB'),
        'tokopedia' => $footer_store['tokopedia'] ?? (defined('APP_TOKOPEDIA') ? APP_TOKOPEDIA : 'https://www.tokopedia.com/nafa-istore')
    ];
    ?>
    <script>
        if (!window.INITIAL_PRODUCTS) {
            window.INITIAL_PRODUCTS = <?= json_encode(function_exists('get_public_db_products') ? get_public_db_products() : (function_exists('get_db_products') ? get_db_products() : []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        }
        window.STORE = <?= json_encode($jsStoreData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="<?= asset_v('js/data-produk.js') ?>"></script>
    <script src="<?= asset_v('js/components/navbar.js') ?>"></script>
    <script src="<?= asset_v('js/components/toast.js') ?>"></script>
    <script src="<?= asset_v('js/components/confirm-modal.js') ?>"></script>
    <script src="<?= asset_v('js/components/reveal.js') ?>"></script>
    <script src="<?= asset_v('js/components/custom-select.js') ?>"></script>
    <script>
        (function () {
            var el = document.getElementById('footerCopyrightSymbol');
            if (el) {
                el.addEventListener('click', function () {
                    window.location.href = <?= json_encode(base_url('index.php?page=login')) ?>;
                });
            }
        })();
    </script>

    <?= $extra_scripts ?? '' ?>
</body>
</html>

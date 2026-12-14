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
                    <button type="button" data-legal-modal="terms" class="cursor-pointer hover:text-ink transition">Syarat &amp; Ketentuan</button>
                    <button type="button" data-legal-modal="privacy" class="cursor-pointer hover:text-ink transition">Kebijakan Privasi</button>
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

    <!-- Global Legal Info Modal (Syarat & Ketentuan / Kebijakan Privasi) -->
    <div
        id="legalModal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="legalModalTitle"
        class="fixed inset-0 z-[75] hidden items-center justify-center bg-ink/40 p-4 opacity-0 backdrop-blur-[2px] transition-opacity duration-200"
    >
        <div
            id="legalModalBox"
            class="flex max-h-[85vh] w-full max-w-lg scale-95 flex-col rounded-3xl border border-silver-200 bg-white p-6 shadow-2xl transition-all duration-200 sm:p-7"
        >
            <div class="flex items-start justify-between gap-4 border-b border-silver-200 pb-4">
                <div>
                    <p id="legalModalEyebrow" class="text-[11px] font-semibold uppercase tracking-widest text-neutral-400">Informasi Resmi</p>
                    <h3 id="legalModalTitle" class="mt-1 text-lg font-semibold tracking-tight text-ink">Syarat &amp; Ketentuan</h3>
                </div>
                <button
                    id="legalModalCloseBtn"
                    type="button"
                    aria-label="Tutup modal informasi"
                    class="rounded-full border border-silver-200 p-2 text-neutral-500 transition hover:border-ink hover:text-ink"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div id="legalModalBody" class="mt-4 space-y-3 overflow-y-auto pr-1 text-xs leading-relaxed text-neutral-600 sm:text-sm"></div>
            <div class="mt-6 flex items-center justify-between gap-3 border-t border-silver-200 pt-4">
                <a href="<?= base_url('index.php?page=kontak') ?>" class="text-xs font-semibold text-neutral-500 underline-offset-4 hover:text-ink hover:underline">Hubungi Gerai ↗</a>
                <button
                    id="legalModalOkBtn"
                    type="button"
                    class="rounded-full bg-ink px-6 py-2.5 text-xs font-semibold text-white transition hover:bg-neutral-800 active:scale-95"
                >
                    Mengerti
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

            var legalModal = document.getElementById('legalModal');
            var legalBox = document.getElementById('legalModalBox');
            var legalEyebrow = document.getElementById('legalModalEyebrow');
            var legalTitle = document.getElementById('legalModalTitle');
            var legalBody = document.getElementById('legalModalBody');
            var legalCloseBtn = document.getElementById('legalModalCloseBtn');
            var legalOkBtn = document.getElementById('legalModalOkBtn');

            var LEGAL_CONTENT = {
                terms: {
                    eyebrow: 'Ketentuan Layanan Pickup In Store',
                    title: 'Syarat & Ketentuan — NAFA iSTORE',
                    items: [
                        ['Jadwal Pengambilan Minimal 6 Jam', 'Reservasi unit harus dilakukan minimal 6 jam sebelum sesi pickup agar staf dapat menyiapkan unit dan kelengkapannya.'],
                        ['Pembayaran Lunas di Gerai', 'Seluruh transaksi diselesaikan di gerai (Cash, QRIS, Transfer Bank, atau Kartu/EDC) setelah pelanggan melakukan cek fisik dan fungsi unit bersama staf.'],
                        ['Garansi Unit Baru & Second', 'Unit iPhone Baru bergaransi resmi 1 tahun, sedangkan unit Second memiliki garansi toko sesuai hasil inspeksi pada detail produk.'],
                        ['Pembatalan & Anti-Order Fiktif', 'Jika berhalangan hadir sesuai sesi, harap konfirmasi admin via WhatsApp sebelum sesi berakhir. Order fiktif atau ketidakhadiran tanpa konfirmasi berisiko masuk daftar pembatasan nomor telepon.']
                    ]
                },
                privacy: {
                    eyebrow: 'Perlindungan Data Pelanggan',
                    title: 'Kebijakan Privasi — NAFA iSTORE',
                    items: [
                        ['Data yang Dikumpulkan', 'Kami hanya mengumpulkan nama lengkap, nomor WhatsApp aktif, alamat email (bila diisi), dan catatan pesanan saat Anda membuat reservasi pickup.'],
                        ['Tujuan Penggunaan', 'Data digunakan khusus untuk konfirmasi ketersediaan stok, penerbitan bukti pemesanan resmi, koordinasi jadwal pickup via WhatsApp, dan pencegahan penyalahgunaan transaksi.'],
                        ['Kerahasiaan Data', 'Informasi pelanggan disimpan secara internal pada sistem NAFA iSTORE dan tidak diperjualbelikan atau dibagikan kepada pihak ketiga di luar keperluan layanan gerai.'],
                        ['Permintaan Pembaruan Data', 'Anda dapat menghubungi staf gerai melalui halaman Kontak & Lokasi Gerai atau WhatsApp resmi toko untuk koreksi data pesanan Anda.']
                    ]
                }
            };

            function closeLegalModal() {
                if (!legalModal) return;
                legalModal.classList.add('opacity-0');
                if (legalBox) legalBox.classList.add('scale-95');
                setTimeout(function () {
                    legalModal.classList.add('hidden');
                    legalModal.classList.remove('flex');
                }, 180);
            }

            function openLegalModal(type) {
                var data = LEGAL_CONTENT[type];
                if (!data || !legalModal || !legalBody) return;
                if (legalEyebrow) legalEyebrow.textContent = data.eyebrow;
                if (legalTitle) legalTitle.textContent = data.title;
                legalBody.innerHTML = '';
                data.items.forEach(function (pair) {
                    var box = document.createElement('div');
                    box.className = 'rounded-2xl border border-silver-200 bg-silver-100/70 p-4';
                    var h = document.createElement('p');
                    h.className = 'font-semibold text-ink';
                    h.textContent = pair[0];
                    var p = document.createElement('p');
                    p.className = 'mt-1 text-neutral-600';
                    p.textContent = pair[1];
                    box.appendChild(h);
                    box.appendChild(p);
                    legalBody.appendChild(box);
                });
                legalModal.classList.remove('hidden');
                legalModal.classList.add('flex');
                requestAnimationFrame(function () {
                    legalModal.classList.remove('opacity-0');
                    if (legalBox) legalBox.classList.remove('scale-95');
                });
            }

            document.querySelectorAll('[data-legal-modal]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    openLegalModal(btn.getAttribute('data-legal-modal'));
                });
            });
            if (legalCloseBtn) legalCloseBtn.addEventListener('click', closeLegalModal);
            if (legalOkBtn) legalOkBtn.addEventListener('click', closeLegalModal);
            if (legalModal) {
                legalModal.addEventListener('click', function (e) {
                    if (e.target === legalModal) closeLegalModal();
                });
            }
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && legalModal && !legalModal.classList.contains('hidden')) {
                    closeLegalModal();
                }
            });
        })();
    </script>

    <?= $extra_scripts ?? '' ?>
</body>
</html>

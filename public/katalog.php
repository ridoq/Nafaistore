<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/product-model.php';

// Ambil seluruh produk publik (Second hanya tampil jika is_displayed = true & status = tersedia)
$allProducts = get_public_db_products();
$secondProducts = array_values(array_filter($allProducts, function($p) {
    return ($p['condition'] ?? '') === 'Second';
}));

$page_title = 'Katalog iPhone Second Bergaransi — NAFA iSTORE';
$current_page = 'iphone-second';

// Inject data produk second langsung ke head sebelum script client-side dieksekusi
$extra_head = '<script>window.INITIAL_PRODUCTS = ' . json_encode($secondProducts, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . ';</script>';

require_once APP_ROOT . '/views/includes/header.php';
require_once APP_ROOT . '/views/includes/navbar.php';
?>

<main class="min-h-screen bg-white">
    <!-- ══════════ HERO SECTION (APPLE MINIMALIST) ══════════ -->
    <section class="border-b border-silver-200 bg-white py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-3xl text-center">
                <h1 class="text-3xl font-bold tracking-tight text-ink sm:text-5xl">Koleksi iPhone Second</h1>
                <p class="mt-3 mx-auto max-w-2xl text-sm leading-relaxed text-neutral-500 sm:text-base">
                    Jelajahi seluruh unit iPhone second berkualitas standar Grade A. Lolos inspeksi komprehensif 30 titik fungsi & fisik, battery health sehat, dan bergaransi toko 14 hari tukar unit.
                </p>
            </div>
        </div>
    </section>

    <!-- ══════════ LAYOUT: SIDEBAR + GRID ══════════ -->
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
        <div class="grid gap-8 lg:grid-cols-[260px_1fr]">
                <!-- ═══ SIDEBAR FILTER ═══ -->
                <aside>
                    <!-- Tombol toggle filter (khusus mobile) -->
                    <button
                        id="filterToggle"
                        class="mb-4 flex w-full items-center justify-between rounded-full border border-silver-200 bg-white px-5 py-3.5 text-sm font-semibold lg:hidden"
                    >
                        <span class="flex items-center gap-2">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M7 12h10M10 18h4" /></svg>
                            Filter
                        </span>
                        <svg id="filterChevron" class="h-4 w-4 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6" /></svg>
                    </button>

                    <div id="filterPanel" class="hidden lg:sticky lg:top-24 lg:block lg:self-start">
                        <div class="nafa-scroll rounded-3xl border border-silver-200 lg:max-h-[calc(100vh-9rem)] lg:overflow-y-auto">
                            <div class="fade-zone p-6">
                                <!-- Heading + reset -->
                                <div class="flex items-center justify-between">
                                    <h2 class="font-semibold text-ink">Filter</h2>
                                    <button id="resetBtn" class="text-xs font-semibold text-neutral-400 underline underline-offset-4 transition hover:text-ink cursor-pointer">Reset</button>
                                </div>

                                <!-- Kategori Model (SE, Pro, Pro Max, Plus, Standard) -->
                                <div class="mt-6 border-t border-silver-200 pt-6">
                                    <h3 class="text-sm font-semibold text-ink">Kategori Model</h3>
                                    <div class="mt-3.5 space-y-3">
                                        <label class="flex cursor-pointer items-start gap-3 text-sm text-neutral-600 transition hover:text-ink">
                                            <input type="checkbox" class="catCheck mt-0.5 h-4 w-4 rounded border-silver-300 accent-ink shrink-0 cursor-pointer" value="Pro Max Model" />
                                            <div class="leading-tight">
                                                <span class="font-medium text-ink">Pro Max Model</span>
                                                <p class="mt-0.5 text-[11px] text-neutral-400">Layar 6.7" / 6.9", baterai maksimal & 3 kamera</p>
                                            </div>
                                        </label>
                                        <label class="flex cursor-pointer items-start gap-3 text-sm text-neutral-600 transition hover:text-ink">
                                            <input type="checkbox" class="catCheck mt-0.5 h-4 w-4 rounded border-silver-300 accent-ink shrink-0 cursor-pointer" value="Pro Model" />
                                            <div class="leading-tight">
                                                <span class="font-medium text-ink">Pro Model</span>
                                                <p class="mt-0.5 text-[11px] text-neutral-400">Fitur lengkap & profesional / 3 kamera</p>
                                            </div>
                                        </label>
                                        <label class="flex cursor-pointer items-start gap-3 text-sm text-neutral-600 transition hover:text-ink">
                                            <input type="checkbox" class="catCheck mt-0.5 h-4 w-4 rounded border-silver-300 accent-ink shrink-0 cursor-pointer" value="Plus Model" />
                                            <div class="leading-tight">
                                                <span class="font-medium text-ink">Plus Model</span>
                                                <p class="mt-0.5 text-[11px] text-neutral-400">Layar besar 6.7" / 2 kamera</p>
                                            </div>
                                        </label>
                                        <label class="flex cursor-pointer items-start gap-3 text-sm text-neutral-600 transition hover:text-ink">
                                            <input type="checkbox" class="catCheck mt-0.5 h-4 w-4 rounded border-silver-300 accent-ink shrink-0 cursor-pointer" value="Standard / Base Model" />
                                            <div class="leading-tight">
                                                <span class="font-medium text-ink">Standard / Base Model</span>
                                                <p class="mt-0.5 text-[11px] text-neutral-400">Ukuran pas 6.1" / 2 kamera</p>
                                            </div>
                                        </label>
                                        <label class="flex cursor-pointer items-start gap-3 text-sm text-neutral-600 transition hover:text-ink">
                                            <input type="checkbox" class="catCheck mt-0.5 h-4 w-4 rounded border-silver-300 accent-ink shrink-0 cursor-pointer" value="SE Series" />
                                            <div class="leading-tight">
                                                <span class="font-medium text-ink">SE Series</span>
                                                <p class="mt-0.5 text-[11px] text-neutral-400">Layar klasik / paling terjangkau</p>
                                            </div>
                                        </label>
                                    </div>
                                </div>

                                <!-- Rentang harga cepat -->
                                <div class="mt-6 border-t border-silver-200 pt-6">
                                    <h3 class="text-sm font-semibold">Rentang Harga</h3>
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <button
                                            data-min=""
                                            data-max="8000000"
                                            class="priceChip rounded-full border border-silver-200 px-3.5 py-1.5 text-xs font-medium transition hover:border-ink"
                                        >
                                            &lt; 8jt
                                        </button>
                                        <button
                                            data-min="8000000"
                                            data-max="15000000"
                                            class="priceChip rounded-full border border-silver-200 px-3.5 py-1.5 text-xs font-medium transition hover:border-ink"
                                        >
                                            8 – 15jt
                                        </button>
                                        <button
                                            data-min="15000000"
                                            data-max=""
                                            class="priceChip rounded-full border border-silver-200 px-3.5 py-1.5 text-xs font-medium transition hover:border-ink"
                                        >
                                            &gt; 15jt
                                        </button>
                                    </div>
                                    <!-- Input manual min/max -->
                                    <div class="mt-4 flex items-center gap-2">
                                        <input
                                            id="minPrice"
                                            type="text"
                                            inputmode="numeric"
                                            placeholder="Min"
                                            class="w-full rounded-xl border border-silver-200 bg-silver-100 px-3 py-2.5 text-xs outline-none transition focus:border-ink focus:bg-white"
                                        />
                                        <span class="text-neutral-300">–</span>
                                        <input
                                            id="maxPrice"
                                            type="text"
                                            inputmode="numeric"
                                            placeholder="Maks"
                                            class="w-full rounded-xl border border-silver-200 bg-silver-100 px-3 py-2.5 text-xs outline-none transition focus:border-ink focus:bg-white"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </aside>

                <!-- ═══ KONTEN KANAN ═══ -->
                <div>
                    <!-- Toolbar: search + sort (search dilebarin, urutkan dipendekin) -->
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center mb-6">
                        <label class="relative block flex-1">
                            <svg
                                class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-400"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                viewBox="0 0 24 24"
                            >
                                <circle cx="11" cy="11" r="7" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                            <input
                                id="searchInput"
                                type="text"
                                placeholder="Cari iPhone..."
                                class="w-full rounded-full border border-silver-200 bg-silver-100 py-2.5 pl-10 pr-4 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink focus:bg-white"
                            />
                        </label>
                        <div class="w-full sm:w-44 shrink-0">
                            <select
                                id="sortSelect"
                                class="w-full rounded-full border border-silver-200 bg-white px-4 py-2.5 text-sm font-medium outline-none transition focus:border-ink"
                            >
                                <option value="default">Urutkan</option>
                                <option value="murah">Harga Terendah</option>
                                <option value="mahal">Harga Tertinggi</option>
                                <option value="populer">Terpopuler</option>
                            </select>
                        </div>
                    </div>

                    <!-- Grid: 2 kolom di HP, 3 kolom di desktop (Card gaya lama) -->
                    <div id="catalogGrid" class="mt-5 grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-3"></div>

                    <!-- Container Pagination (Simple Centered, 3 Halaman Visual) -->
                    <div id="paginationWrap"></div>
                    <!-- Empty state -->
                    <div id="emptyState" class="hidden py-24 text-center">
                        <p class="text-4xl">🔍</p>
                        <h3 class="mt-4 text-lg font-semibold">Produk tidak ditemukan</h3>
                        <p class="mt-2 text-sm text-neutral-500">Coba ubah kata kunci, filter, atau rentang harga.</p>
                        <button onclick="resetFilters()" class="mt-6 rounded-full bg-ink px-7 py-3 text-sm font-semibold text-white transition hover:bg-neutral-800">
                            Reset Semua Filter
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

<?php
$extra_scripts = '<script src="' . asset_v('js/pages/katalog.js') . '"></script>';
require_once APP_ROOT . '/views/includes/footer.php';
?>

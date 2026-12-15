<?php
/**
 * NAFA iSTORE — Halaman Lini iPhone Baru (By Model)
 * Desain Mengikuti Pola Koleksi Apple Reseller Resmi (HelloStore.id)
 * PBL SMT3 SIB Polinema
 */

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/product-model.php';

// Ambil parameter filter series/model jika ada
$rawSeries = trim($_GET['series'] ?? $_GET['model'] ?? $_GET['gen'] ?? '');
$cleanSeriesNum = '';
if (!empty($rawSeries)) {
    if (preg_match('/1[1-8]/', $rawSeries, $matches)) {
        $cleanSeriesNum = $matches[0];
    } else {
        $cleanSeriesNum = preg_replace('/[^0-9]/', '', $rawSeries);
    }
}

// Ambil seluruh produk dan filter hanya kondisi "Baru" (serta filter series bila dipilih)
$allProducts = get_public_db_products();
$newProducts = array_values(array_filter($allProducts, function($p) use ($cleanSeriesNum) {
    if (($p['condition'] ?? '') !== 'Baru') {
        return false;
    }
    if (!empty($cleanSeriesNum)) {
        return stripos($p['name'] ?? '', "iPhone {$cleanSeriesNum}") !== false;
    }
    return true;
}));

// Konfigurasi Pagination (12 produk per halaman, disesuaikan dengan jumlah data aktual)
$perPage = 12;
$totalProducts = count($newProducts);
$totalPages = (int)ceil($totalProducts / $perPage);

// Ambil halaman saat ini (p atau halaman)
$currentPageNum = isset($_GET['p']) ? (int)$_GET['p'] : (isset($_GET['halaman']) ? (int)$_GET['halaman'] : 1);
if ($currentPageNum < 1) $currentPageNum = 1;
if ($totalPages > 0 && $currentPageNum > $totalPages) $currentPageNum = $totalPages;

// Hitung data untuk halaman saat ini
$offset = ($currentPageNum - 1) * $perPage;
$paginatedProducts = array_slice($newProducts, $offset, $perPage);

// Nomor halaman visual yang tampil
$visiblePages = [];
if ($totalPages <= 1) {
    $visiblePages = [];
} elseif ($totalPages <= 3) {
    $visiblePages = range(1, $totalPages);
} else {
    // Jika jumlah data melebihi 3 halaman, hanya tampilkan 3 nomor halaman visual:
    if ($currentPageNum <= 1) {
        $visiblePages = [1, 2, 3];
    } elseif ($currentPageNum >= $totalPages) {
        $visiblePages = [$totalPages - 2, $totalPages - 1, $totalPages];
    } else {
        $visiblePages = [$currentPageNum - 1, $currentPageNum, $currentPageNum + 1];
    }
}

// Helper URL Pagination
if (!function_exists('get_iphone_page_url')) {
    function get_iphone_page_url($pageNum) {
        $params = $_GET;
        $params['p'] = $pageNum;
        if (empty($params['page'])) {
            $params['page'] = 'iphone';
        }
        return base_url('index.php?' . http_build_query($params));
    }
}

// Helper pemetaan warna Apple ke hex code
if (!function_exists('get_iphone_color_hex')) {
    function get_iphone_color_hex(string $name): string {
        $map = [
            'deep crimson' => '#6B1F2A', 'crimson' => '#6B1F2A', 'cosmic amber' => '#E08A2C', 'amber' => '#E08A2C',
            'ice blue' => '#BFD7E4', 'cloud blue' => '#A7C4DD', 'mist blue' => '#9DB8CC', 'sierra blue' => '#A6C1D8',
            'pacific blue' => '#2E4A62', 'deep blue' => '#1E3A5F', 'blue' => '#3B6EA5', 'blue titanium' => '#3E5C76',
            'ultramarine' => '#3A5BDC', 'teal' => '#2E7D74', 'platinum' => '#E3E4E1', 'silver' => '#D8DADA',
            'starlight' => '#E8E2D6', 'white' => '#F5F5F5', 'white titanium' => '#E6E7E4', 'cream' => '#F6F1E7',
            'obsidian black' => '#1B1B1D', 'space black' => '#2B2B2E', 'black' => '#1C1C1E', 'midnight' => '#1E2A38',
            'black titanium' => '#3A3C3E', 'space grey' => '#5A5A5E', 'space gray' => '#5A5A5E', 'graphite' => '#4A4A4E',
            'natural titanium' => '#B7B1A6', 'desert titanium' => '#C8A57B', 'gold' => '#D9BC8C', 'purple' => '#8E6AA8',
            'deep purple' => '#4B3A6B', 'lavender' => '#C5B3DE', 'pink' => '#F0B9C4', 'coral' => '#F1795F',
            'sage green' => '#A8B5A0', 'green' => '#5A7D63', 'midnight green' => '#3E5250', 'yellow' => '#F2D24B',
            'red' => '#C1272D', '(product)red' => '#C1272D',
        ];
        $key = strtolower(trim($name));
        if (isset($map[$key])) return $map[$key];
        foreach ($map as $k => $hex) {
            if (str_contains($key, $k) || str_contains($k, $key)) return $hex;
        }
        return '#DCD9D2';
    }
}

if (!empty($cleanSeriesNum)) {
    $page_title = "Beli iPhone {$cleanSeriesNum} Series Resmi — NAFA iSTORE";
    $heroTitle = "iPhone {$cleanSeriesNum} Series";
    $heroDesc = "Jelajahi seluruh varian iPhone {$cleanSeriesNum} Series baru bergaransi resmi di NAFA iSTORE.";
} else {
    $page_title = 'Beli iPhone Resmi Terbaru — NAFA iSTORE';
    $heroTitle = "Semua Model iPhone";
    $heroDesc = "Jelajahi seluruh koleksi iPhone baru bergaransi resmi. Dari seri Pro dengan performa tertinggi hingga seri reguler untuk keseharian Anda.";
}

$current_page = 'iphone';
require_once APP_ROOT . '/views/includes/header.php';
require_once APP_ROOT . '/views/includes/navbar.php';
?>

<main class="min-h-screen bg-white">
    <!-- ══════════ HERO SECTION (APPLE MINIMALIST) ══════════ -->
    <section class="border-b border-silver-200 bg-white py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-3xl text-center">
                <h1 class="text-3xl font-bold tracking-tight text-ink sm:text-5xl"><?= htmlspecialchars($heroTitle) ?></h1>
                <p class="mt-3 mx-auto max-w-2xl text-sm leading-relaxed text-neutral-500 sm:text-base">
                    <?= htmlspecialchars($heroDesc) ?>
                </p>
            </div>
        </div>
    </section>

    <!-- ══════════ SERIES FILTER TABS / PILLS ══════════ -->
    <div id="iphoneSeriesStickyBar" class="border-b border-silver-200 sticky top-[76px] z-30 shadow-2xs backdrop-blur-md bg-white/95">
        <div class="mx-auto max-w-7xl px-4 py-3.5 sm:px-6 lg:px-8">
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5">
                <a
                    href="<?= base_url('index.php?page=iphone') ?>"
                    class="shrink-0 rounded-full px-4 py-2 text-xs font-semibold transition <?= empty($cleanSeriesNum) ? 'bg-ink text-white shadow-xs' : 'bg-silver-100 text-neutral-600 hover:bg-silver-200 hover:text-ink' ?>"
                >
                    Semua Model
                </a>
                <?php foreach (['18', '17', '16', '15', '14'] as $sNum): ?>
                    <a
                        href="<?= base_url('index.php?page=iphone&series=' . $sNum) ?>"
                        class="shrink-0 rounded-full px-4 py-2 text-xs font-semibold transition <?= $cleanSeriesNum === $sNum ? 'bg-ink text-white shadow-xs' : 'bg-silver-100 text-neutral-600 hover:bg-silver-200 hover:text-ink' ?>"
                    >
                        iPhone <?= $sNum ?> Series
                    </a>
                <?php endforeach; ?>
                <a
                    href="<?= base_url('index.php?page=iphone-second') ?>"
                    class="shrink-0 rounded-full border border-silver-300 bg-white px-4 py-2 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink"
                >
                    Second Mulus ↗
                </a>
            </div>
        </div>
    </div>

    <!-- ══════════ GRID KOLEKSI IPHONE BY MODEL (4 KOLOM, FLAT NO SHADOW) ══════════ -->
    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        <div id="modelsGrid" class="grid grid-cols-2 gap-x-4 gap-y-10 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 sm:gap-x-6 sm:gap-y-12">
            
            <?php if (empty($paginatedProducts)): ?>
                <div class="col-span-full py-20 text-center">
                    <p class="text-4xl">📵</p>
                    <h3 class="mt-4 text-lg font-semibold text-ink">Tidak ada model yang ditemukan</h3>
                    <p class="mt-1 text-sm text-neutral-500">Belum ada unit untuk seri ini saat ini.</p>
                    <a href="<?= base_url('index.php?page=iphone') ?>" class="mt-6 inline-block rounded-full bg-ink px-6 py-2.5 text-xs font-semibold text-white">Lihat Semua Model</a>
                </div>
            <?php else: ?>
            <!-- ══════════ LOOP MODEL IPHONE BARU (FLAT, NO CARD SHADOW, HANYA DOT WARNA, JUDUL & HARGA) ══════════ -->
            <?php foreach ($paginatedProducts as $idx => $prod): ?>
                <?php
                    $colors = $prod['colors'] ?? [];
                    $colorImages = $prod['colorImages'] ?? [];
                    $colorStock = $prod['colorStock'] ?? [];
                    $variantStock = $prod['variantStock'] ?? [];

                    // Hitung total stok untuk menentukan ketersediaan unit
                    $totalStock = 0;
                    if (!empty($variantStock) && is_array($variantStock)) {
                        $totalStock = array_sum($variantStock);
                    } elseif (!empty($colorStock) && is_array($colorStock)) {
                        $totalStock = array_sum($colorStock);
                    } else {
                        $totalStock = (int)($prod['stock'] ?? 0);
                    }
                    $isAvailable = $totalStock > 0;
                    
                    // Gambar utama
                    $mainImg = $prod['img'];
                    if (!str_starts_with($mainImg, 'http') && !str_starts_with($mainImg, '/')) {
                        $mainImg = base_url($mainImg);
                    }
                ?>
                <div class="model-item group flex flex-col justify-between">
                    <!-- Panggung Gambar Produk (Flat, No Card Shadow) -->
                    <a href="<?= base_url('index.php?page=detail-produk&id=' . urlencode($prod['id'])) ?>" class="block">
                        <div class="relative flex aspect-square w-full items-center justify-center overflow-hidden rounded-2xl bg-[#F5F5F7] p-5 sm:p-6 transition duration-300 group-hover:bg-[#EBEBED]">
                            <img
                                id="img-<?= $prod['id'] ?>"
                                src="<?= htmlspecialchars($mainImg) ?>"
                                alt="<?= htmlspecialchars($prod['name']) ?>"
                                class="max-h-48 sm:max-h-56 w-auto object-contain transition duration-500 group-hover:scale-105"
                                loading="lazy"
                            />
                        </div>
                    </a>

                    <!-- Informasi: Dot Warna, Ketersediaan, Judul, dan Harga -->
                    <div class="mt-3.5 flex flex-col">
                        <!-- 1. Dot Warna (Centered & Margin Bottom) -->
                        <?php if (!empty($colors)): ?>
                        <div class="flex items-center justify-center gap-1.5 flex-wrap mb-2">
                            <?php foreach ($colors as $cName): ?>
                                <?php
                                    $hex = get_iphone_color_hex($cName);
                                    $cImg = $colorImages[$cName] ?? $prod['img'];
                                    if (!str_starts_with($cImg, 'http') && !str_starts_with($cImg, '/')) {
                                        $cImg = base_url($cImg);
                                    }
                                    $cStock = $colorStock[$cName] ?? $totalStock;
                                ?>
                                <button
                                    type="button"
                                    title="<?= htmlspecialchars($cName) ?>"
                                    onclick="changeCardImage('img-<?= $prod['id'] ?>', '<?= htmlspecialchars($cImg) ?>', this, 'status-<?= $prod['id'] ?>', <?= $cStock ?>)"
                                    class="color-dot-btn h-3 w-3 rounded-full border border-black/15 transition-transform hover:scale-125 focus:outline-none cursor-pointer"
                                    style="background-color: <?= $hex ?>;"
                                    aria-label="<?= htmlspecialchars($cName) ?>"
                                ></button>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <!-- 2. Informasi Ketersediaan (Plain Text Minimalist Sesuai Pedoman) -->
                        <p id="status-<?= $prod['id'] ?>" class="text-xs font-medium <?= $isAvailable ? 'text-neutral-500' : 'text-neutral-400' ?>">
                            <?= $isAvailable ? 'Tersedia' : 'Tidak tersedia' ?>
                        </p>

                        <!-- 3. Judul -->
                        <a href="<?= base_url('index.php?page=detail-produk&id=' . urlencode($prod['id'])) ?>" class="mt-1 block">
                            <h3 class="text-base font-semibold tracking-tight text-ink transition group-hover:text-neutral-600 line-clamp-1">
                                <?= htmlspecialchars($prod['name']) ?>
                            </h3>
                        </a>

                        <!-- 4. Harga -->
                        <div class="mt-1">
                            <span class="block text-[11px] font-normal text-neutral-400">Start from</span>
                            <p class="text-sm sm:text-base font-bold text-ink">
                                Rp <?= number_format($prod['price'], 0, ',', '.') ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php endif; ?>

        </div>

        <?php if ($totalPages > 1): ?>
        <!-- ══════════ PAGINATION (DISESUAIKAN DENGAN JUMLAH DATA) ══════════ -->
        <div class="mt-14 flex items-center justify-center">
            <nav class="inline-flex items-center gap-2" aria-label="Navigasi Halaman">
                <!-- Tombol Sebelumnya (Chevron Kiri) -->
                <a
                    href="<?= $currentPageNum > 1 ? get_iphone_page_url($currentPageNum - 1) : '#' ?>"
                    class="grid h-10 w-10 place-items-center rounded-full border border-silver-200 bg-white text-neutral-600 transition hover:border-ink hover:text-ink <?= $currentPageNum <= 1 ? 'pointer-events-none opacity-30 border-silver-100 text-neutral-300' : '' ?>"
                    aria-label="Halaman Sebelumnya"
                    title="Halaman Sebelumnya"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/>
                    </svg>
                </a>

                <!-- Angka Halaman Visual (Sesuai Jumlah Halaman, Maks 3 Nomor) -->
                <div class="flex items-center gap-1.5">
                    <?php foreach ($visiblePages as $pNum): ?>
                        <?php if ($pNum === $currentPageNum): ?>
                            <span class="grid h-10 w-10 place-items-center rounded-full bg-ink text-xs font-semibold text-white shadow-2xs" aria-current="page">
                                <?= $pNum ?>
                            </span>
                        <?php else: ?>
                            <a
                                href="<?= get_iphone_page_url($pNum) ?>"
                                class="grid h-10 w-10 place-items-center rounded-full border border-silver-200 bg-white text-xs font-medium text-neutral-600 transition hover:border-ink hover:text-ink hover:bg-silver-50"
                            >
                                <?= $pNum ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <!-- Tombol Berikutnya (Chevron Kanan) -->
                <a
                    href="<?= $currentPageNum < $totalPages ? get_iphone_page_url($currentPageNum + 1) : '#' ?>"
                    class="grid h-10 w-10 place-items-center rounded-full border border-silver-200 bg-white text-neutral-600 transition hover:border-ink hover:text-ink <?= $currentPageNum >= $totalPages ? 'pointer-events-none opacity-30 border-silver-100 text-neutral-300' : '' ?>"
                    aria-label="Halaman Berikutnya"
                    title="Halaman Berikutnya"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                    </svg>
                </a>
            </nav>
        </div>
        <?php endif; ?>
    </section>

    <!-- ══════════ SECTION BOTTOM CTA: KONSULTASI GERAI ══════════ -->
    <section class="border-t border-silver-200 bg-white py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl border border-silver-200 bg-silver-50 p-8 sm:p-12 flex flex-col md:flex-row items-center justify-between gap-8">
                <div class="max-w-xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-neutral-400">Pelayanan Langsung di Toko</p>
                    <h3 class="mt-2 text-2xl font-bold tracking-tight text-ink sm:text-3xl">Ingin Cek Unit Langsung di Gerai?</h3>
                    <p class="mt-2 text-sm leading-relaxed text-neutral-500">
                        Kunjungi gerai resmi NAFA iSTORE di Malang untuk unboxing unit baru, transfer data gratis, pemasangan tempered glass, atau konsultasi pilihan seri yang tepat bersama tim kami.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-4">
                    <a
                        href="https://wa.me/<?= APP_WA ?>?text=Halo%20NAFA%20iSTORE,%20saya%20ingin%20tanya%20ketersediaan%20unit%20iPhone%20baru"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 rounded-full bg-ink px-6 py-3.5 text-xs font-semibold text-white transition hover:bg-neutral-800 shadow-sm"
                    >
                        <span>Konsultasi WhatsApp</span>
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                    </a>
                    <a
                        href="<?= base_url('index.php?page=kontak') ?>"
                        class="inline-flex items-center gap-2 rounded-full border border-silver-300 bg-white px-6 py-3.5 text-xs font-semibold text-neutral-700 transition hover:border-ink hover:text-ink"
                    >
                        <span>Lokasi & Jadwal Buka</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
</main>

<?php
$extra_scripts = '<script src="' . asset_v('js/pages/iphone.js') . '"></script>';
require_once APP_ROOT . '/views/includes/footer.php';
?>

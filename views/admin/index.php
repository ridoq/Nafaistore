<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/order-model.php';
require_once APP_ROOT . '/views/includes/blog-model.php';
require_once APP_ROOT . '/views/includes/product-model.php';

require_auth();

$page_title = 'Admin Dashboard — NAFA iSTORE';
$admin_page = 'dashboard';

$products = get_db_products();
$total_products = count($products);
$new_products = count(array_filter($products, static fn($product) => ($product['condition'] ?? '') === 'Baru'));
$second_products = count(array_filter($products, static fn($product) => ($product['condition'] ?? '') === 'Second'));
$total_units_stock = 0;
foreach ($products as $p) {
    if (($p['condition'] ?? '') === 'Baru') {
        $variantStock = $p['variantStock'] ?? [];
        if (!empty($variantStock)) {
            $total_units_stock += array_sum($variantStock);
        } else {
            $total_units_stock += array_sum($p['colorStock'] ?? []);
        }
    } else {
        $total_units_stock += 1;
    }
}

$order_stats = get_order_stats();

$all_orders = get_orders();

// Pesanan dengan status Menunggu, diurutkan dari yang terlama (created_at ASC), limit 5 data
$waiting_orders = array_values(array_filter($all_orders, static fn($ord) => strcasecmp($ord['status'] ?? '', 'Menunggu') === 0));
usort($waiting_orders, static function ($a, $b) {
    return strcmp($a['created_at'] ?? '', $b['created_at'] ?? '');
});
$waiting_orders = array_slice($waiting_orders, 0, 5);

$current_ym = date('Y-m');
$current_time = strtotime(date('Y-m-01'));

$months_map = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

$months_full_map = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$current_month_label = ($months_full_map[(int)date('n')] ?? date('F')) . ' ' . date('Y');

$monthly_units = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i months", $current_time));
    $mNum = (int)date('n', strtotime("-$i months", $current_time));
    $shortLabel = $months_map[$mNum] ?? date('M', strtotime("-$i months", $current_time));
    $fullLabel = $shortLabel . ' ' . date('Y', strtotime("-$i months", $current_time));
    $monthly_units[$ym] = [
        'key' => $ym,
        'label' => $fullLabel,
        'short_label' => $shortLabel,
        'count' => 0,
    ];
}

// Hitung unit terjual hanya dari pesanan berstatus "Selesai" berdasarkan bulan pada updated_at
$total_six_months_units = 0;
foreach ($all_orders as $ord) {
    if (strcasecmp(trim((string)($ord['status'] ?? '')), 'Selesai') !== 0) {
        continue;
    }
    $dateRef = !empty($ord['updated_at']) ? $ord['updated_at'] : ($ord['created_at'] ?? '');
    $ym = !empty($dateRef) ? substr($dateRef, 0, 7) : '';
    if (isset($monthly_units[$ym])) {
        $qtyUnits = max(1, (int)($ord['qty'] ?? 1));
        $monthly_units[$ym]['count'] += $qtyUnits;
        $total_six_months_units += $qtyUnits;
    }
}

$max_monthly_units = 1;
foreach ($monthly_units as $mu) {
    if ($mu['count'] > $max_monthly_units) {
        $max_monthly_units = $mu['count'];
    }
}

$current_month_sold_units = $monthly_units[$current_ym]['count'] ?? 0;

// Ekstraksi Varian Produk Baru dengan Stok Menipis (< 5 unit)
$low_stock_variants = [];
foreach ($products as $p) {
    if (($p['condition'] ?? 'Baru') !== 'Baru') {
        continue;
    }

    $storages = !empty($p['storages']) ? $p['storages'] : [['label' => '128GB', 'price' => $p['price'] ?? 0]];
    $colors = !empty($p['colors']) ? $p['colors'] : ['Default'];
    $colorImages = $p['colorImages'] ?? [];
    $variantStock = $p['variantStock'] ?? [];
    $variantPrices = $p['variantPrices'] ?? [];
    $variantImages = $p['variantImages'] ?? [];
    $disabledVariants = $p['disabledVariants'] ?? [];

    $variantList = $p['variants'] ?? [];
    if (!empty($variantList)) {
        foreach ($variantList as $v) {
            $storageLabel = (string)($v['storage'] ?? '128GB');
            $color = (string)($v['color'] ?? 'Default');
            $stockKey = $storageLabel . '_' . $color;
            $stock = (int)($v['stock'] ?? 0);

            if ($stock < 5) {
                $price = (int)($v['price'] ?? $p['price'] ?? 0);
                $rawImg = $v['image'] ?? $colorImages[$color] ?? $p['img'] ?? '';
                $productImg = ltrim((string)$rawImg, '/');
                $productImg = preg_replace('#^assets/#', '', $productImg);

                $low_stock_variants[] = [
                    'product_id' => $p['id'],
                    'product_name' => $p['name'],
                    'category' => $p['cat'] ?? 'iPhone',
                    'storage' => $storageLabel,
                    'color' => $color,
                    'stock' => $stock,
                    'price' => $price,
                    'img' => $productImg,
                    'variant_key' => $stockKey,
                    'url' => base_url('views/admin/produk/varian-baru.php?id=' . rawurlencode($p['id']))
                ];
            }
        }
        continue;
    }

    foreach ($colors as $color) {
        foreach ($storages as $storage) {
            $storageLabel = (string)($storage['label'] ?? '128GB');
            $stockKey = $storageLabel . '_' . $color;
            if (!empty($disabledVariants[$stockKey])) {
                continue;
            }
            if (!isset($variantStock[$stockKey])) {
                continue;
            }

            $stock = (int)$variantStock[$stockKey];

            if ($stock < 5) {
                $price = (int)($variantPrices[$stockKey] ?? $storage['price'] ?? $p['price'] ?? 0);
                $rawImg = $variantImages[$stockKey] ?? $colorImages[$color] ?? $p['img'] ?? '';
                $productImg = ltrim((string)$rawImg, '/');
                $productImg = preg_replace('#^assets/#', '', $productImg);

                $low_stock_variants[] = [
                    'product_id' => $p['id'],
                    'product_name' => $p['name'],
                    'category' => $p['cat'] ?? 'iPhone',
                    'storage' => $storageLabel,
                    'color' => $color,
                    'stock' => $stock,
                    'price' => $price,
                    'img' => $productImg,
                    'variant_key' => $stockKey,
                    'url' => base_url('views/admin/produk/varian-baru.php?id=' . rawurlencode($p['id']))
                ];
            }
        }
    }
}

// Urutkan varian produk baru dari stok paling sedikit (ASC), limit 5 data
usort($low_stock_variants, static function ($a, $b) {
    if ($a['stock'] !== $b['stock']) {
        return $a['stock'] <=> $b['stock'];
    }
    return strcmp($a['product_name'], $b['product_name']);
});
$low_stock_variants = array_slice($low_stock_variants, 0, 5);

$blog_counts = count_blog_posts_by_status();
$total_blogs = $blog_counts['all'] ?? 5;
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
                <!-- Header Halaman -->
                <div class="mb-6">
                    <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Dashboard</h1>
                    <p class="mt-1 text-sm text-neutral-500">Selamat datang kembali, <?= htmlspecialchars($_SESSION['user_nama'] ?? 'Admin') ?>.</p>
                </div>

            <?php $hasWaitingOrders = ($order_stats['menunggu'] > 0); ?>
            <section class="mb-8 grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-4">
                <div class="rounded-2xl border <?= $hasWaitingOrders ? 'border-[#C5B595] bg-cream shadow-sm' : 'border-silver-200 bg-white shadow-2xs' ?> p-4 sm:p-5 transition">
                    <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider <?= $hasWaitingOrders ? 'text-neutral-700' : 'text-neutral-400' ?>">Produk Dipesan</p>
                    <p class="mt-2 sm:mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-ink"><?= $order_stats['menunggu'] ?> <span class="text-xs sm:text-sm <?= $hasWaitingOrders ? 'font-medium text-neutral-600' : 'font-normal text-neutral-400' ?>">pesanan</span></p>
                </div>
                <div class="rounded-2xl border border-silver-200 bg-white p-4 sm:p-5 shadow-2xs">
                    <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-neutral-400">Total Pesanan</p>
                    <p class="mt-2 sm:mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-ink"><?= $order_stats['total'] ?> <span class="text-xs sm:text-sm font-normal text-neutral-400">pesanan</span></p>
                </div>
                <div class="rounded-2xl border border-silver-200 bg-white p-4 sm:p-5 shadow-2xs">
                    <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-neutral-400">Total Produk</p>
                    <p class="mt-2 sm:mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-ink"><?= $total_products ?> <span class="text-xs sm:text-sm font-normal text-neutral-400">model</span></p>
                </div>
                <div class="rounded-2xl border border-silver-200 bg-white p-4 sm:p-5 shadow-2xs">
                    <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-neutral-400">Konten Blog</p>
                    <p class="mt-2 sm:mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-ink"><?= $total_blogs ?> <span class="text-xs sm:text-sm font-normal text-neutral-400">artikel</span></p>
                </div>
            </section>

            <?php if (is_super_admin()): ?>
            <!-- Section (Khusus Super Admin): Statistik Produk Terjual per Bulan -->
            <section class="mb-8 flex flex-col justify-between rounded-2xl border border-silver-200 bg-white p-5 shadow-sm sm:p-6">
                <div>
                    <div class="border-b border-silver-200 pb-5">
                        <h2 class="text-lg font-semibold tracking-tight text-ink">Statistik Produk Terjual</h2>
                        <p class="mt-1 text-xs text-neutral-500">Jumlah unit iPhone terjual 6 bulan terakhir</p>
                    </div>

                    <div class="mt-4 flex flex-wrap items-baseline justify-between gap-4 rounded-xl bg-silver-100/70 p-4 border border-silver-200/80">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Terjual Bulan Ini</p>
                            <p class="mt-1 text-2xl font-bold tracking-tight text-ink"><?= $current_month_sold_units ?> <span class="text-sm font-normal text-neutral-400">unit</span></p>
                        </div>
                        <div class="text-right text-xs">
                            <p class="font-semibold text-ink"><?= htmlspecialchars($current_month_label) ?></p>
                            <p class="mt-0.5 text-[11px] text-neutral-400">Total 6 bulan: <?= $total_six_months_units ?> unit</p>
                        </div>
                    </div>

                    <div class="mt-5">
                        <div class="flex items-end justify-between gap-2 sm:gap-4 h-40 pt-4 px-2 sm:px-6 border-b border-silver-200">
                            <?php foreach ($monthly_units as $ymKey => $m): 
                                $val = $m['count'];
                                $ratio = $max_monthly_units > 0 ? ($val / $max_monthly_units) : 0;
                                $heightPct = $val > 0 ? max(14, round($ratio * 100)) : 6;
                                $isCurrent = ($ymKey === $current_ym);
                            ?>
                            <div class="group relative flex flex-1 flex-col items-center h-full justify-end" title="<?= htmlspecialchars($m['label']) ?>: <?= $val ?> unit">
                                <div class="pointer-events-none absolute -top-8 z-20 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-ink px-2 py-1 text-[10px] font-medium text-white shadow-md group-hover:block left-1/2">
                                    <?= $val ?> unit
                                </div>
                                <div class="w-full max-w-[48px] rounded-t-md transition-all duration-300 <?= $isCurrent ? 'bg-ink' : ($val > 0 ? 'bg-neutral-800/80 group-hover:bg-ink' : 'bg-silver-300') ?>" style="height: <?= $heightPct ?>%;"></div>
                                <span class="mt-2 text-[11px] font-medium <?= $isCurrent ? 'font-bold text-ink' : 'text-neutral-500' ?>">
                                    <?= htmlspecialchars($m['short_label']) ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <!-- Grid 2 Kolom: Pesanan Menunggu (50%) & Stok Produk Baru Menipis (50%) -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                
                <!-- Kolom Kiri: Pesanan Menunggu (Diurutkan dari yang terlama) -->
                <section class="flex flex-col justify-between rounded-2xl border border-silver-200 bg-white p-5 shadow-sm sm:p-6">
                    <div>
                        <div class="flex flex-wrap items-end justify-between gap-2 border-b border-silver-200 pb-5">
                            <div>
                                <h2 class="text-lg font-semibold tracking-tight text-ink">Pesanan Menunggu</h2>
                                <p class="mt-1 text-xs text-neutral-500">Urutan pesanan menunggu pickup terlama</p>
                            </div>
                            <a href="<?= base_url('views/admin/pesanan/index.php?status=menunggu') ?>" class="shrink-0 text-xs font-semibold text-neutral-600 underline decoration-neutral-300 underline-offset-4 transition hover:text-ink">Lihat semua pesanan →</a>
                        </div>
                        <div class="max-h-[310px] overflow-y-auto nafa-scroll pr-1.5 divide-y divide-silver-200">
                            <?php if (empty($waiting_orders)): ?>
                            <p class="py-12 text-center text-xs text-neutral-400">Tidak ada pesanan dengan status menunggu.</p>
                            <?php else: ?>
                            <?php foreach ($waiting_orders as $ord): ?>
                            <div class="flex flex-col gap-2.5 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold text-ink text-sm"><?= htmlspecialchars($ord['code']) ?></p>
                                    <p class="mt-0.5 text-xs text-neutral-500 truncate"><?= htmlspecialchars($ord['product_name']) ?><?= !empty($ord['storage']) ? ' (' . htmlspecialchars($ord['storage']) . ')' : '' ?></p>
                                </div>
                                <div class="flex items-center justify-between gap-3 sm:justify-end sm:gap-4 shrink-0">
                                    <div class="sm:text-right">
                                        <p class="text-xs font-medium text-ink whitespace-nowrap"><?= format_date_indonesia($ord['pickup_date'], true, true) ?></p>
                                        <p class="mt-0.5 text-[11px] text-neutral-400 whitespace-nowrap"><?= htmlspecialchars($ord['pickup_time']) ?></p>
                                    </div>
                                    <a href="<?= base_url('views/admin/pesanan/detail.php?code=' . urlencode($ord['code'])) ?>" class="inline-flex items-center justify-center rounded-full border border-silver-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-neutral-700 shadow-2xs transition hover:border-ink hover:text-ink hover:bg-silver-100 shrink-0">
                                        Lihat
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>

                <!-- Kolom Kanan: Stok Produk Baru Menipis (< 5 unit) -->
                <section class="flex flex-col justify-between rounded-2xl border border-silver-200 bg-white p-5 shadow-sm sm:p-6">
                    <div>
                        <div class="flex flex-wrap items-end justify-between gap-2 border-b border-silver-200 pb-5">
                            <div>
                                <h2 class="text-lg font-semibold tracking-tight text-ink">Stok Produk Baru Menipis</h2>
                                <p class="mt-1 text-xs text-neutral-500">Daftar varian unit baru butuh restock</p>
                            </div>
                            <a href="<?= base_url('views/admin/produk/baru.php') ?>" class="shrink-0 text-xs font-semibold text-neutral-600 underline decoration-neutral-300 underline-offset-4 transition hover:text-ink">Kelola produk baru →</a>
                        </div>

                        <div id="lowStockList" class="max-h-[310px] overflow-y-auto nafa-scroll pr-1.5 divide-y divide-silver-200"></div>

                        <div id="lowStockEmpty" class="hidden py-12 text-center text-xs text-neutral-400">
                            Tidak ada varian produk baru yang memiliki stok kurang dari 5 unit.
                        </div>
                    </div>
                </section>
            </div>
            </div>
        </main>
    </div>

    <script>
        const rawLowStockData = <?= json_encode($low_stock_variants, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        const assetBase = <?= json_encode(asset('')) ?>;

        function escapeHtml(str) {
            return String(str || '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        function formatRp(num) {
            return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
        }

        function getSortedData() {
            const list = [...rawLowStockData];
            list.sort((a, b) => {
                if (a.stock !== b.stock) return a.stock - b.stock;
                return a.product_name.localeCompare(b.product_name);
            });
            return list.slice(0, 5);
        }

        function renderLowStock() {
            const sorted = getSortedData();
            const listEl = document.getElementById('lowStockList');
            const emptyEl = document.getElementById('lowStockEmpty');

            if (!listEl) return;

            if (sorted.length === 0) {
                listEl.innerHTML = '';
                if (emptyEl) emptyEl.classList.remove('hidden');
                return;
            }

            if (emptyEl) emptyEl.classList.add('hidden');

            let html = '';
            sorted.forEach(item => {
                const imgUrl = item.img ? (item.img.startsWith('http') ? item.img : (assetBase + item.img)) : '';
                const isZero = (item.stock === 0);

                html += `
                <div class="flex flex-wrap items-center justify-between gap-3 py-3.5">
                    <div class="flex items-center gap-3.5 min-w-0 flex-1">
                        <div class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-silver-100 border border-silver-200/60 p-1 overflow-hidden">
                            ${imgUrl ? `<img src="${escapeHtml(imgUrl)}" alt="${escapeHtml(item.product_name)}" class="h-10 w-10 object-contain" loading="lazy" />` : `<span class="text-xs text-neutral-400">Unit</span>`}
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-sm font-semibold text-ink truncate">${escapeHtml(item.product_name)}</h4>
                            <p class="mt-0.5 text-xs text-neutral-500">${escapeHtml(item.storage)} · ${escapeHtml(item.color)} · <span class="font-medium text-ink">${formatRp(item.price)}</span></p>
                        </div>
                    </div>

                    <div class="flex w-full sm:w-auto items-center justify-between sm:justify-end gap-4 shrink-0 text-right pl-[62px] sm:pl-0">
                        <span class="text-xs ${isZero ? 'font-semibold text-red-600' : 'font-medium text-neutral-600'}">
                            Sisa ${item.stock} unit
                        </span>
                        <a href="${escapeHtml(item.url)}" class="rounded-full border border-silver-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-neutral-700 shadow-2xs transition hover:border-ink hover:text-ink hover:bg-silver-100 whitespace-nowrap">
                            Kelola
                        </a>
                    </div>
                </div>`;
            });

            listEl.innerHTML = html;
        }

        document.addEventListener('DOMContentLoaded', renderLowStock);
    </script>
</body>
</html>

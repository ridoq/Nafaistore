<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/product-model.php';
require_once APP_ROOT . '/views/includes/order-model.php';

require_auth();

$page_title = 'Produk Second — Admin NAFA iSTORE';
$admin_page = 'produk_second';

$all_products = get_db_products();
$products_second = array_values(array_filter($all_products, static fn($p) => ($p['condition'] ?? '') === 'Second'));
$total_second = count($products_second);

$all_orders = get_orders();

$secondProductNames = [];
foreach ($products_second as $p) {
    $secondProductNames[] = strtolower(trim($p['name']));
}

$sold_second_count = 0;
$orderStatusByProduct = [];
$orderCodeByProduct = [];
foreach ($all_orders as $o) {
    $pName = strtolower(trim($o['product_name'] ?? ''));
    $note = strtolower($o['note'] ?? '');
    $oStatus = strtolower(trim($o['status'] ?? ''));

    $isSecond = false;
    if (strpos($note, 'second') !== false || strpos($note, 'bekas') !== false) {
        $isSecond = true;
    } elseif (in_array($pName, $secondProductNames, true)) {
        $isSecond = true;
    } elseif (($o['condition'] ?? '') === 'Second') {
        $isSecond = true;
    }

    if ($isSecond) {
        if ($oStatus === 'selesai') {
            $sold_second_count++;
            if (!isset($orderStatusByProduct[$pName]) || $orderStatusByProduct[$pName] !== 'dipesan') {
                $orderStatusByProduct[$pName] = 'terjual';
                if (!empty($o['code'])) $orderCodeByProduct[$pName . '_terjual'] = $o['code'];
            }
        } elseif (in_array($oStatus, ['menunggu', 'dikonfirmasi', 'siap_ambil', 'diproses'], true)) {
            $orderStatusByProduct[$pName] = 'dipesan';
            if (!empty($o['code'])) $orderCodeByProduct[$pName . '_dipesan'] = $o['code'];
        }
    }
}

foreach ($products_second as &$p) {
    $pName = strtolower(trim($p['name'] ?? ''));
    $rawStatus = strtolower(trim($p['status'] ?? ''));

    if (in_array($rawStatus, ['terjual', 'sold'], true)) {
        $p['computed_status'] = 'terjual';
    } elseif (in_array($rawStatus, ['dipesan', 'menunggu', 'booked', 'pending'], true)) {
        $p['computed_status'] = 'dipesan';
    } elseif ($rawStatus === 'tersedia' || $rawStatus === 'available') {
        $p['computed_status'] = 'tersedia';
    } elseif (isset($orderStatusByProduct[$pName])) {
        $p['computed_status'] = $orderStatusByProduct[$pName];
    } else {
        $p['computed_status'] = 'tersedia';
    }

    $p['related_order_code'] = $p['order_code'] ?? '';
    if (empty($p['related_order_code'])) {
        $key = $pName . '_' . $p['computed_status'];
        if (isset($orderCodeByProduct[$key])) {
            $p['related_order_code'] = $orderCodeByProduct[$key];
        }
    }
}
unset($p);

// Sort default: tersedia -> dipesan -> terjual
usort($products_second, static function ($a, $b) {
    $priority = [
        'tersedia' => 1,
        'dipesan' => 2,
        'terjual' => 3
    ];
    $prioA = $priority[$a['computed_status'] ?? 'tersedia'] ?? 99;
    $prioB = $priority[$b['computed_status'] ?? 'tersedia'] ?? 99;
    if ($prioA !== $prioB) {
        return $prioA <=> $prioB;
    }
    return strcasecmp($a['name'] ?? '', $b['name'] ?? '');
});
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

        <main class="flex-1 overflow-y-auto p-5 sm:p-8 w-full">
            <div class="admin-content-container w-full space-y-6">
                <?php if (!empty($_GET['msg'])): ?>
                    <div class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        <span><?= ($_GET['msg'] ?? '') === 'created' ? 'Unit iPhone second baru berhasil ditambahkan.' : (($_GET['msg'] ?? '') === 'deleted' ? 'Unit iPhone second berhasil dihapus.' : 'Perubahan berhasil disimpan.') ?></span>
                        <a href="<?= base_url('views/admin/produk/second.php') ?>" class="ml-4 text-emerald-700" aria-label="Tutup">×</a>
                    </div>
                <?php endif; ?>

                <?php if (!empty($_GET['error'])): ?>
                    <div id="secondDeleteErrorBanner" class="flex items-center justify-between rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                        <span>⚠️ <?= htmlspecialchars($_GET['error']) ?></span>
                        <a href="<?= base_url('views/admin/produk/second.php') ?>" class="ml-4 text-red-600" aria-label="Tutup">×</a>
                    </div>
                <?php endif; ?>

                <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <h2 class="text-2xl font-semibold tracking-tight sm:text-3xl">Katalog Produk Second</h2>
                        <p class="mt-1 text-sm text-neutral-500">Kelola unit fisik iPhone second dan kondisinya.</p>
                    </div>
                    <a href="<?= base_url('views/admin/produk/tambah-second.php') ?>" class="inline-flex items-center justify-center gap-2 rounded-full bg-ink px-5 py-3 text-sm font-semibold text-white transition hover:bg-neutral-800">
                        <span class="text-lg leading-none">+</span> Tambah iPhone Second
                    </a>
                </section>

                <section class="grid grid-cols-2 gap-3 sm:gap-4">
                    <article class="rounded-2xl border border-silver-200 bg-white p-4 sm:p-5 shadow-sm">
                        <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-neutral-400">Unit Second Terjual</p>
                        <p class="mt-2 sm:mt-3 text-xl sm:text-2xl font-semibold tracking-tight text-ink"><?= number_format($sold_second_count) ?> <span class="text-xs sm:text-sm font-medium text-neutral-500">unit terjual</span></p>
                    </article>
                    <article class="rounded-2xl border border-silver-200 bg-white p-4 sm:p-5 shadow-sm">
                        <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-neutral-400">Total Unit Second</p>
                        <p class="mt-2 sm:mt-3 text-xl sm:text-2xl font-semibold tracking-tight text-ink"><?= number_format($total_second) ?> <span class="text-xs sm:text-sm font-medium text-neutral-500">unit</span></p>
                    </article>
                </section>

                <section class="rounded-2xl border border-silver-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-col gap-4 border-b border-silver-200 pb-5 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h3 class="text-base font-semibold">Daftar Unit Fisik</h3>
                            <p class="mt-1 text-sm text-neutral-500"><?= number_format($total_second) ?> unit siap di gerai · Pilih unit untuk melihat rincian kondisi, foto fisik, dan kelengkapan.</p>
                        </div>
                        <label class="relative block w-full lg:w-72">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                            <input id="secondSearchInput" type="search" placeholder="Cari unit iPhone second" class="w-full rounded-full border border-silver-200 bg-silver-100 py-2.5 pl-10 pr-4 text-sm outline-none focus:border-ink focus:bg-white" />
                        </label>
                    </div>

                    <div class="flex flex-wrap gap-2 py-4" aria-label="Filter kategori">
                        <button type="button" data-cat="all" class="cat-pill rounded-full bg-ink px-4 py-2 text-xs font-semibold text-white">Semua</button>
                        <button type="button" data-cat="Pro Max Model" class="cat-pill rounded-full bg-silver-100 px-4 py-2 text-xs font-medium text-neutral-600 hover:text-ink">Pro Max</button>
                        <button type="button" data-cat="Pro Model" class="cat-pill rounded-full bg-silver-100 px-4 py-2 text-xs font-medium text-neutral-600 hover:text-ink">Pro</button>
                        <button type="button" data-cat="Plus Model" class="cat-pill rounded-full bg-silver-100 px-4 py-2 text-xs font-medium text-neutral-600 hover:text-ink">Plus</button>
                        <button type="button" data-cat="Standard / Base Model" class="cat-pill rounded-full bg-silver-100 px-4 py-2 text-xs font-medium text-neutral-600 hover:text-ink">Base / Standard</button>
                        <button type="button" data-cat="SE Series" class="cat-pill rounded-full bg-silver-100 px-4 py-2 text-xs font-medium text-neutral-600 hover:text-ink">SE</button>
                    </div>

                    <div id="secondCardsGrid" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <?php foreach ($products_second as $product):
                            $rawImg = (string)($product['img'] ?? '');
                            if (str_starts_with($rawImg, 'http://') || str_starts_with($rawImg, 'https://')) {
                                $productImage = $rawImg;
                            } else {
                                $cleanImg = ltrim($rawImg, '/');
                                $cleanImg = preg_replace('#^assets/#', '', $cleanImg);
                                $productImage = asset($cleanImg);
                            }

                            $kondisi = $product['specs']['Kondisi Fisik'] ?? ($product['specs']['Kondisi'] ?? ($product['badge'] ?? '99%'));
                            if (preg_match('/(\d+)\s*%/', $kondisi, $m)) {
                                $kondisi = $m[1] . '%';
                            }
                            $bh = trim((string)($product['battery_health'] ?? ($product['specs']['Battery Health'] ?? '')));
                            if ($bh === '') {
                                $bh = '—';
                            } elseif (is_numeric($bh)) {
                                $bh .= '%';
                            }
                            $specLabel = $product['spec'] ?? '';
                            $displayMeta = $specLabel;
                            if ($kondisi && !str_contains($specLabel, $kondisi)) {
                                $displayMeta = ($specLabel ? $specLabel . ' · ' : '') . $kondisi;
                            }
                            $statusKey = $product['computed_status'] ?? 'tersedia';

                            $statusConfig = [
                                'tersedia' => [
                                    'label' => 'Tersedia',
                                    'color' => 'text-emerald-700'
                                ],
                                'dipesan' => [
                                    'label' => 'Transaksi Menunggu',
                                    'color' => 'text-amber-700'
                                ],
                                'terjual' => [
                                    'label' => 'Terjual',
                                    'color' => 'text-neutral-500'
                                ]
                            ];
                            $statusLabel = $statusConfig[$statusKey]['label'] ?? 'Tersedia';
                            $statusColorClass = $statusConfig[$statusKey]['color'] ?? 'text-ink';
                            $isSold = ($statusKey === 'terjual');
                            $cardUrl = base_url('views/admin/produk/detail-second.php?id=' . rawurlencode($product['id']));
                            $btnLabel = in_array($statusKey, ['dipesan', 'terjual'], true) ? 'Detail Unit & Pemesanan' : 'Detail';
                        ?>
                        <article class="second-card relative flex min-w-0 flex-col overflow-hidden rounded-2xl border border-silver-200 bg-white shadow-sm transition hover:border-silver-300 hover:shadow-md" data-name="<?= htmlspecialchars(mb_strtolower($product['name'] . ' ' . $specLabel . ' ' . $kondisi . ' ' . $statusLabel)) ?>" data-cat="<?= htmlspecialchars(get_model_category_type($product)) ?>" data-status="<?= $statusKey ?>">
                            <?php if ($isSold): ?>
                            <div class="absolute inset-0 z-10 flex items-center justify-center bg-black/50 backdrop-blur-[1px]">
                                <div class="flex h-16 w-16 sm:h-20 sm:w-20 items-center justify-center rounded-full bg-black/60 text-white font-semibold text-xs sm:text-sm tracking-wider uppercase border border-white/30 shadow-lg">
                                    Terjual
                                </div>
                            </div>
                            <?php endif; ?>

                            <a href="<?= $cardUrl ?>" class="relative block w-full aspect-[4/5] overflow-hidden bg-silver-100 flex items-center justify-center">
                                <img src="<?= $productImage ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="h-full w-full object-cover object-center" loading="lazy" />
                            </a>
                            <div class="flex flex-1 flex-col p-5">
                                <h4 class="text-base font-semibold tracking-tight text-ink"><?= htmlspecialchars($product['name']) ?></h4>
                                <p class="mt-1 text-xs text-neutral-500"><?= htmlspecialchars($displayMeta) ?></p>
                                <p class="mt-2 text-sm font-semibold text-ink"><?= format_rupiah($product['price'] ?? 0) ?></p>
                                <div class="mt-4 flex items-center justify-between border-t border-silver-200 pt-4 text-xs">
                                    <span class="text-neutral-500">Status</span>
                                    <span class="font-semibold <?= $statusColorClass ?>"><?= htmlspecialchars($statusLabel) ?></span>
                                </div>
                                <div class="mt-2 flex items-center justify-between text-xs">
                                    <span class="text-neutral-500">Battery Health</span>
                                    <span class="font-semibold text-ink"><?= htmlspecialchars($bh) ?></span>
                                </div>
                                <div class="relative z-20 mt-4">
                                    <a href="<?= $cardUrl ?>" class="block w-full rounded-full bg-ink px-4 py-2.5 text-center text-xs font-semibold text-white transition hover:bg-neutral-800 shadow-sm"><?= htmlspecialchars($btnLabel) ?></a>
                                </div>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>
                    <p id="emptySecond" class="hidden py-12 text-center text-sm text-neutral-500">Tidak ada unit second yang cocok dengan pencarian.</p>

                    <!-- Pagination Bar (Max 6 Data Per Halaman) -->
                    <div class="mt-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-t border-silver-200 pt-5" id="paginationContainer">
                        <p class="text-xs text-neutral-500" id="paginationInfo">
                            Menampilkan <span id="pageStart" class="font-semibold text-ink">0</span>–<span id="pageEnd" class="font-semibold text-ink">0</span> dari <span id="totalFiltered" class="font-semibold text-ink">0</span> unit second
                        </p>
                        <div class="flex flex-wrap items-center gap-1.5" id="paginationNav">
                            <!-- Navigasi tombol halaman di-render via JavaScript -->
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <script>
        let selectedCategory = 'all';
        let currentPage = 1;
        const ITEMS_PER_PAGE = 6;
        const searchInput = document.getElementById('secondSearchInput');
        const allCards = Array.from(document.querySelectorAll('.second-card'));

        function goToPage(page) {
            currentPage = page;
            applySecondFilters();
            const grid = document.getElementById('secondCardsGrid');
            if (grid) {
                grid.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        function applySecondFilters() {
            const query = searchInput.value.trim().toLocaleLowerCase('id');

            const matchedCards = allCards.filter(card => {
                const nameMatch = !query || card.dataset.name.includes(query);
                const catMatch = (selectedCategory === 'all' || card.dataset.cat === selectedCategory);
                return nameMatch && catMatch;
            });

            const totalFiltered = matchedCards.length;
            const totalPages = Math.ceil(totalFiltered / ITEMS_PER_PAGE) || 1;
            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            const startIndex = (currentPage - 1) * ITEMS_PER_PAGE;
            const endIndex = Math.min(startIndex + ITEMS_PER_PAGE, totalFiltered);

            allCards.forEach(card => card.classList.add('hidden'));

            for (let i = startIndex; i < endIndex; i++) {
                matchedCards[i].classList.remove('hidden');
            }

            const emptyState = document.getElementById('emptySecond');
            const paginationContainer = document.getElementById('paginationContainer');

            if (totalFiltered === 0) {
                emptyState.classList.remove('hidden');
                if (paginationContainer) paginationContainer.classList.add('hidden');
            } else {
                emptyState.classList.add('hidden');
                if (paginationContainer) {
                    paginationContainer.classList.remove('hidden');
                    document.getElementById('pageStart').textContent = totalFiltered > 0 ? (startIndex + 1) : 0;
                    document.getElementById('pageEnd').textContent = endIndex;
                    document.getElementById('totalFiltered').textContent = totalFiltered;
                    renderPaginationNav(totalPages);
                }
            }
        }

        function renderPaginationNav(totalPages) {
            const nav = document.getElementById('paginationNav');
            if (!nav) return;
            if (totalPages <= 1) {
                nav.innerHTML = '';
                return;
            }

            let html = '';
            const prevDisabled = (currentPage === 1);
            html += `
                <button
                    type="button"
                    onclick="goToPage(${currentPage - 1})"
                    ${prevDisabled ? 'disabled' : ''}
                    class="rounded-full border border-silver-200 bg-white px-3.5 py-1.5 text-xs font-semibold ${prevDisabled ? 'opacity-40 cursor-not-allowed text-neutral-400' : 'text-neutral-700 hover:border-ink hover:text-ink cursor-pointer'} transition shadow-2xs"
                >
                    ← Sebelumnya
                </button>
            `;

            for (let i = 1; i <= totalPages; i++) {
                const isActive = (i === currentPage);
                html += `
                    <button
                        type="button"
                        onclick="goToPage(${i})"
                        class="h-8 min-w-[32px] px-2 rounded-full text-xs font-semibold transition cursor-pointer ${isActive ? 'bg-ink text-white font-bold' : 'border border-silver-200 bg-white text-neutral-600 hover:border-ink hover:text-ink shadow-2xs'}"
                    >
                        ${i}
                    </button>
                `;
            }

            const nextDisabled = (currentPage === totalPages);
            html += `
                <button
                    type="button"
                    onclick="goToPage(${currentPage + 1})"
                    ${nextDisabled ? 'disabled' : ''}
                    class="rounded-full border border-silver-200 bg-white px-3.5 py-1.5 text-xs font-semibold ${nextDisabled ? 'opacity-40 cursor-not-allowed text-neutral-400' : 'text-neutral-700 hover:border-ink hover:text-ink cursor-pointer'} transition shadow-2xs"
                >
                    Berikutnya →
                </button>
            `;

            nav.innerHTML = html;
        }

        searchInput.addEventListener('input', () => {
            currentPage = 1;
            applySecondFilters();
        });

        document.querySelectorAll('.cat-pill').forEach(button => button.addEventListener('click', () => {
            selectedCategory = button.dataset.cat;
            document.querySelectorAll('.cat-pill').forEach(item => item.className = 'cat-pill rounded-full bg-silver-100 px-4 py-2 text-xs font-medium text-neutral-600 hover:text-ink');
            button.className = 'cat-pill rounded-full bg-ink px-4 py-2 text-xs font-semibold text-white';
            currentPage = 1;
            applySecondFilters();
        }));

        applySecondFilters();
    </script>
</body>
</html>

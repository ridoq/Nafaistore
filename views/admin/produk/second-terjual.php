<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/product-model.php';
require_once APP_ROOT . '/views/includes/order-model.php';

require_auth();

$page_title = 'Produk Second Terjual — Admin NAFA iSTORE';
$admin_page = 'produk_second';

$all_products = get_db_products();
$products_second = array_values(array_filter($all_products, static fn($p) => ($p['condition'] ?? '') === 'Second'));

$all_orders = get_orders();

$secondProductNames = [];
foreach ($products_second as $p) {
    $secondProductNames[] = strtolower(trim($p['name']));
}

$sold_second_orders = [];
foreach ($all_orders as $o) {
    if (strtolower($o['status'] ?? '') !== 'selesai') {
        continue;
    }

    $pName = strtolower(trim($o['product_name'] ?? ''));
    $note = strtolower($o['note'] ?? '');

    $isSecond = false;
    if (strpos($note, 'second') !== false || strpos($note, 'bekas') !== false) {
        $isSecond = true;
    } elseif (in_array($pName, $secondProductNames, true)) {
        $isSecond = true;
    } elseif (($o['condition'] ?? '') === 'Second') {
        $isSecond = true;
    }

    if ($isSecond) {
        $sold_second_orders[] = $o;
    }
}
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
                <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-2xl font-semibold tracking-tight sm:text-3xl">Riwayat Produk Second Terjual</h2>
                        <p class="mt-1 text-sm text-neutral-500">Daftar transaksi produk second yang telah selesai dipesan oleh pelanggan.</p>
                    </div>
                    <a href="<?= base_url('views/admin/produk/second.php') ?>" class="inline-flex items-center gap-1.5 rounded-full border border-silver-200 bg-white px-4 py-2.5 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink self-start sm:self-auto shadow-2xs">
                        ← Kembali ke Produk Second
                    </a>
                </section>

                <section class="rounded-2xl border border-silver-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-col gap-4 border-b border-silver-200 pb-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-base font-semibold">Semua Transaksi Unit Terjual</h3>
                            <p class="mt-0.5 text-xs text-neutral-500">Total <?= count($sold_second_orders) ?> unit second berhasil diambil oleh pembeli.</p>
                        </div>
                        <label class="relative block w-full sm:w-72">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                            <input id="soldSearchInput" type="search" placeholder="Cari produk atau pembeli" class="w-full rounded-full border border-silver-200 bg-silver-100 py-2 pl-9 pr-4 text-xs outline-none focus:border-ink focus:bg-white" />
                        </label>
                    </div>

                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm" id="soldTable">
                            <thead class="border-b border-silver-200 text-xs font-semibold uppercase tracking-wider text-neutral-400">
                                <tr>
                                    <th class="pb-3 pr-4">Nama Produk</th>
                                    <th class="pb-3 px-4">Nama Pembeli</th>
                                    <th class="pb-3 pl-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-silver-200" id="soldTbody">
                                <?php if (empty($sold_second_orders)): ?>
                                    <tr>
                                        <td colspan="3" class="py-8 text-center text-xs text-neutral-400">
                                            Belum ada riwayat produk second yang terjual.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($sold_second_orders as $o):
                                        $prodName = $o['product_name'] ?? 'iPhone';
                                        $storage = $o['storage'] ?? '';
                                        $color = $o['color'] ?? '';
                                        $specText = trim(($storage ? $storage : '') . ($storage && $color ? ' · ' : '') . ($color ? $color : ''));
                                        $customer = $o['customer_name'] ?? 'Pelanggan';
                                    ?>
                                    <tr class="sold-row transition hover:bg-silver-100/40" data-search="<?= htmlspecialchars(mb_strtolower($prodName . ' ' . $specText . ' ' . $customer . ' ' . ($o['code'] ?? ''))) ?>">
                                        <td class="py-3.5 pr-4">
                                            <p class="font-semibold text-ink"><?= htmlspecialchars($prodName) ?></p>
                                            <?php if ($specText): ?>
                                                <p class="mt-0.5 text-xs text-neutral-500"><?= htmlspecialchars($specText) ?></p>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <p class="font-semibold text-ink"><?= htmlspecialchars($customer) ?></p>
                                            <p class="mt-0.5 text-xs text-neutral-500">#<?= htmlspecialchars($o['code'] ?? '') ?> · <?= date('d M Y', strtotime($o['created_at'] ?? 'now')) ?></p>
                                        </td>
                                        <td class="py-3.5 pl-4 text-right whitespace-nowrap">
                                            <a href="<?= base_url('views/admin/pesanan/detail.php?code=' . urlencode($o['code'] ?? '')) ?>" class="inline-flex items-center rounded-full border border-silver-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-neutral-700 transition hover:border-ink hover:text-ink shadow-2xs">
                                                Detail Pemesanan →
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <p id="emptySoldMatch" class="hidden py-10 text-center text-xs text-neutral-400">Tidak ada riwayat yang cocok dengan pencarian.</p>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <script>
        const soldSearch = document.getElementById('soldSearchInput');
        const emptyMatch = document.getElementById('emptySoldMatch');
        if (soldSearch) {
            soldSearch.addEventListener('input', () => {
                const query = soldSearch.value.trim().toLowerCase();
                const rows = document.querySelectorAll('.sold-row');
                let count = 0;
                rows.forEach(row => {
                    const str = row.getAttribute('data-search') || '';
                    const match = !query || str.includes(query);
                    row.classList.toggle('hidden', !match);
                    if (match) count++;
                });
                if (emptyMatch) emptyMatch.classList.toggle('hidden', count > 0);
            });
        }
    </script>
</body>
</html>

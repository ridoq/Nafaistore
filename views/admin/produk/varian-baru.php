<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/product-model.php';
require_auth();

$productId = trim($_GET['id'] ?? '');
$product = get_db_product_by_id($productId);

if (!$product || ($product['condition'] ?? 'Baru') !== 'Baru') {
    header('Location: ' . base_url('views/admin/produk/baru.php?error=not-found'));
    exit;
}

$page_title = 'Varian ' . $product['name'] . ' — Admin NAFA iSTORE';
$admin_page = 'produk_baru';

$storages = $product['storages'] ?? [['label' => '128GB', 'price' => $product['price'] ?? 0]];
$colors = $product['colors'] ?? ['Default'];
$colorImages = $product['colorImages'] ?? [];
$variantStock = $product['variantStock'] ?? [];
$variantPrices = $product['variantPrices'] ?? [];
$variantImages = $product['variantImages'] ?? [];
$disabledVariants = $product['disabledVariants'] ?? [];
$rawVariants = $product['variants'] ?? [];

$activeVariants = [];

if (!empty($rawVariants) && is_array($rawVariants)) {
    foreach ($rawVariants as $v) {
        $vStorage = (string)($v['storage'] ?? '128GB');
        $vColor = (string)($v['color'] ?? 'Default');
        $stockKey = $vStorage . '_' . $vColor;
        if (!empty($disabledVariants[$stockKey])) continue;

        $activeVariants[] = [
            'id' => (int)($v['id'] ?? 0),
            'key' => $stockKey,
            'storage' => $vStorage,
            'color' => $vColor,
            'price' => (int)($v['price'] ?? $product['price'] ?? 0),
            'stock' => max(0, (int)($v['stock'] ?? 0)),
            'image' => (string)($v['image'] ?? $colorImages[$vColor] ?? $product['img'] ?? ''),
        ];
    }
} else {
    $variantKeysSeen = [];
    foreach ($colors as $color) {
        foreach ($storages as $storage) {
            $storageLabel = (string)($storage['label'] ?? '128GB');
            $stockKey = $storageLabel . '_' . $color;
            if (!empty($disabledVariants[$stockKey])) continue;
            if (!isset($variantStock[$stockKey]) && !isset($variantPrices[$stockKey])) continue;
            $variantKeysSeen[$stockKey] = true;

            $stock = max(0, (int)($variantStock[$stockKey] ?? 0));
            $price = (int)($variantPrices[$stockKey] ?? $storage['price'] ?? $product['price'] ?? 0);
            $rawImg = $variantImages[$stockKey] ?? $colorImages[$color] ?? $product['img'] ?? '';

            $activeVariants[] = [
                'id' => 0,
                'key' => $stockKey,
                'storage' => $storageLabel,
                'color' => $color,
                'price' => $price,
                'stock' => $stock,
                'image' => $rawImg,
            ];
        }
    }

    $allCustomKeys = array_unique(array_merge(array_keys($variantStock), array_keys($variantPrices)));
    foreach ($allCustomKeys as $cKey) {
        if (isset($variantKeysSeen[$cKey]) || !empty($disabledVariants[$cKey])) continue;
        $parts = explode('_', $cKey, 2);
        if (count($parts) === 2) {
            $cStorage = $parts[0];
            $cColor = $parts[1];
            $activeVariants[] = [
                'id' => 0,
                'key' => $cKey,
                'storage' => $cStorage,
                'color' => $cColor,
                'price' => (int)($variantPrices[$cKey] ?? $product['price'] ?? 0),
                'stock' => max(0, (int)($variantStock[$cKey] ?? 0)),
                'image' => $variantImages[$cKey] ?? $colorImages[$cColor] ?? $product['img'] ?? '',
            ];
        }
    }
}

$parseCapMb = static function (string $str): int {
    if (preg_match('/(\d+)\s*(GB|TB)?/i', $str, $m)) {
        $num = (int)$m[1];
        $unit = strtoupper($m[2] ?? 'GB');
        return $unit === 'TB' ? $num * 1024 : $num;
    }
    return 0;
};
$colorOrder = array_flip($colors);
usort($activeVariants, static function ($a, $b) use ($colorOrder, $parseCapMb) {
    $idxA = $colorOrder[$a['color']] ?? 999;
    $idxB = $colorOrder[$b['color']] ?? 999;
    if ($idxA !== $idxB) return $idxA <=> $idxB;
    $capA = $parseCapMb($a['storage']);
    $capB = $parseCapMb($b['storage']);
    if ($capA !== $capB) return $capA <=> $capB;
    return strcasecmp($a['storage'], $b['storage']);
});

$totalStock = array_sum(array_column($activeVariants, 'stock'));
$productImage = ltrim((string)($product['img'] ?? ''), '/');
$productImage = preg_replace('#^assets/#', '', $productImage);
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
    <link rel="stylesheet" href="<?= asset('css/components/custom-select.css') ?>" />
</head>
<body class="admin-shell flex h-screen overflow-hidden bg-silver-100 font-sans text-ink selection:bg-cream">
    <div id="adminSbBackdrop" class="fixed inset-0 z-40 hidden bg-black/40 sm:hidden"></div>

    <?php require_once APP_ROOT . '/views/includes/sidebar-admin.php'; ?>

    <div class="flex flex-1 flex-col overflow-hidden w-full">
        <?php require_once APP_ROOT . '/views/includes/topbar-admin.php'; ?>

        <!-- Main Content Area with Edge-to-Edge Scrollbar -->
        <main class="flex-1 overflow-y-auto p-5 sm:p-8 w-full">
            <div class="admin-content-container w-full space-y-6">

                <!-- Tombol Kembali (Kiri) & Breadcrumb (Kanan) -->
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <a href="<?= base_url('views/admin/produk/baru.php') ?>" class="inline-flex items-center gap-2 text-xs font-semibold text-neutral-600 transition hover:text-ink">
                        <span aria-hidden="true">←</span> Kembali ke Katalog Produk Baru
                    </a>
                    <div class="flex items-center gap-2 text-xs text-neutral-400">
                        <a href="<?= base_url('views/admin/index.php') ?>" class="hover:text-ink transition">Admin</a>
                        <span>/</span>
                        <a href="<?= base_url('views/admin/produk/baru.php') ?>" class="hover:text-ink transition">Produk Baru</a>
                        <span>/</span>
                        <span class="text-ink font-semibold">Varian & Stok</span>
                    </div>
                </div>

                <!-- Feedback Toast Banner -->
                <div id="pageFeedback" class="hidden rounded-2xl border px-5 py-3.5 text-xs font-medium shadow-sm transition-all duration-200"></div>

                <!-- Hero Section: Ringkasan Model -->
                <section class="flex flex-col gap-5 rounded-2xl border border-silver-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:p-6">
                    <div class="flex h-24 w-24 shrink-0 items-center justify-center rounded-2xl border border-silver-200 bg-silver-100 p-2 overflow-hidden">
                        <img src="<?= asset($productImage) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="h-20 w-20 object-contain drop-shadow-xs" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="inline-flex rounded-full bg-silver-100 text-neutral-600 border border-silver-200 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider"><?= htmlspecialchars($product['cat'] ?? 'iPhone') ?></span>
                        <h2 class="mt-1.5 text-2xl font-bold tracking-tight text-ink"><?= htmlspecialchars($product['name']) ?></h2>
                        <p class="mt-1 text-xs text-neutral-500"><?= count($storages) ?> opsi kapasitas · <?= count($colors) ?> pilihan warna terdaftar</p>
                    </div>
                    <div class="sm:text-right border-t sm:border-t-0 sm:border-l border-silver-200 pt-3 sm:pt-0 sm:pl-6">
                        <p class="text-xs text-neutral-500">Total stok varian aktif</p>
                        <p id="totalStock" class="mt-1 text-2xl font-bold text-ink"><?= number_format($totalStock) ?> <span class="text-xs font-normal text-neutral-500">unit</span></p>
                    </div>
                </section>

                <!-- Section: Tabel Daftar Varian -->
                <section class="overflow-hidden rounded-2xl border border-silver-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b border-silver-200 px-5 py-4 sm:px-6">
                        <div>
                            <h3 class="font-bold text-base text-ink">Daftar Varian & Stok</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">Stok dan harga dikelola per kombinasi kapasitas dan warna fisik.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                            <div class="flex-1 min-w-[140px] sm:flex-initial sm:w-44">
                                <select id="variantSort" data-allow-deselect="true" class="m-0 h-9 w-full rounded-xl text-xs font-medium text-neutral-700">
                                    <option value="" hidden selected>Filter</option>
                                    <option value="capacity_asc">Kapasitas Terendah</option>
                                    <option value="capacity_desc">Kapasitas Tertinggi</option>
                                    <option value="price_asc">Harga Terendah</option>
                                    <option value="price_desc">Harga Tertinggi</option>
                                    <option value="stock_asc">Stok Terendah</option>
                                    <option value="stock_desc">Stok Tertinggi</option>
                                    <option value="name_asc">A — Z</option>
                                    <option value="name_desc">Z — A</option>
                                </select>
                            </div>
                            <button type="button" id="btnBukaModalTambah" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-full bg-ink px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-neutral-800 shadow-sm cursor-pointer">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                                <span>Tambah Varian</span>
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-left text-sm" id="variantTable">
                            <thead class="border-b border-silver-200 bg-silver-100/70 text-xs uppercase tracking-wider text-neutral-500">
                                <tr>
                                    <th class="px-5 py-3.5 font-semibold sm:px-6">Foto</th>
                                    <th class="px-5 py-3.5 font-semibold">Warna</th>
                                    <th class="px-5 py-3.5 font-semibold">Kapasitas</th>
                                    <th class="px-5 py-3.5 font-semibold">Harga</th>
                                    <th class="px-5 py-3.5 font-semibold">Stok</th>
                                    <th class="px-5 py-3.5 text-right font-semibold sm:px-6">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-silver-200" id="variantTableBody">
                                <?php if (empty($activeVariants)): ?>
                                    <tr id="emptyVariantsRow">
                                        <td colspan="6" class="px-6 py-12 text-center text-sm text-neutral-400">
                                            Belum ada varian untuk model ini. Klik tombol <strong>+ Tambah Varian</strong> di kanan atas untuk membuat varian baru.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($activeVariants as $v):
                                        $cleanImage = ltrim((string)$v['image'], '/');
                                        $cleanImage = preg_replace('#^assets/#', '', $cleanImage);
                                        $isZeroStock = ((int)$v['stock'] === 0);
                                    ?>
                                    <tr class="variant-row transition hover:bg-silver-100/40"
                                        data-variant-id="<?= (int)($v['id'] ?? 0) ?>"
                                        data-key="<?= htmlspecialchars($v['key'], ENT_QUOTES) ?>"
                                        data-storage="<?= htmlspecialchars($v['storage'], ENT_QUOTES) ?>"
                                        data-color="<?= htmlspecialchars($v['color'], ENT_QUOTES) ?>"
                                        data-price="<?= (int)$v['price'] ?>"
                                        data-stock="<?= (int)$v['stock'] ?>"
                                        data-image="<?= htmlspecialchars($v['image'], ENT_QUOTES) ?>">
                                        
                                        <!-- Foto Varian -->
                                        <td class="px-5 py-3.5 sm:px-6">
                                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-silver-100 p-1 overflow-hidden">
                                                <img src="<?= asset($cleanImage) ?>" alt="<?= htmlspecialchars($v['color']) ?>" class="h-10 w-10 object-contain" />
                                            </div>
                                        </td>
                                        
                                        <!-- Warna -->
                                        <td class="px-5 py-3.5">
                                            <span class="font-semibold text-ink text-sm"><?= htmlspecialchars($v['color']) ?></span>
                                        </td>
                                        
                                        <!-- Kapasitas -->
                                        <td class="px-5 py-3.5">
                                            <span class="inline-flex items-center rounded-full bg-silver-100 px-3 py-1 text-xs font-semibold text-neutral-700 border border-silver-200">
                                                <?= htmlspecialchars($v['storage']) ?>
                                            </span>
                                        </td>
                                        
                                        <!-- Harga -->
                                        <td class="px-5 py-3.5">
                                            <span class="font-bold text-ink text-sm"><?= format_rupiah($v['price']) ?></span>
                                        </td>
                                        
                                        <!-- Stok -->
                                        <td class="px-5 py-3.5">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-bold <?= $isZeroStock ? 'text-red-600' : 'text-ink' ?> text-sm row-stock-val"><?= number_format($v['stock']) ?></span>
                                                <span class="text-xs <?= $isZeroStock ? 'text-red-500 font-medium' : 'text-neutral-400' ?>">unit</span>
                                            </div>
                                        </td>
                                        
                                        <!-- Aksi: Edit & Hapus Saja -->
                                        <td class="px-5 py-3.5 text-right sm:px-6 whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button
                                                    type="button"
                                                    class="btn-edit-varian inline-grid h-9 w-9 place-items-center rounded-full border border-silver-200 bg-white text-neutral-700 shadow-2xs transition hover:border-ink hover:text-ink hover:bg-silver-100 cursor-pointer"
                                                    title="Edit varian"
                                                    aria-label="Edit varian <?= htmlspecialchars($v['storage'] . ' ' . $v['color']) ?>"
                                                >
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m14 5 5 5M4 20l4.5-1 10.8-10.8a2.1 2.1 0 0 0-3-3L5.5 16 4 20Z"/></svg>
                                                </button>
                                                <button
                                                    type="button"
                                                    class="btn-delete-varian inline-grid h-9 w-9 place-items-center rounded-full border border-silver-200 bg-white text-neutral-500 shadow-2xs transition hover:border-red-200 hover:bg-red-50 hover:text-red-600 cursor-pointer"
                                                    title="Hapus varian"
                                                    aria-label="Hapus varian <?= htmlspecialchars($v['storage'] . ' ' . $v['color']) ?>"
                                                >
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- ══════════════════ MODAL 1: TAMBAH VARIAN ══════════════════ -->
    <div id="modalTambahVarian" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-ink/75 backdrop-blur-sm" onclick="closeAllModals()">
        <div class="relative w-full max-w-lg rounded-3xl bg-white p-6 sm:p-8 shadow-2xl transition-all" onclick="event.stopPropagation()">
            <!-- Header Modal -->
            <div class="flex items-start justify-between border-b border-silver-200 pb-4">
                <div>
                    <span class="rounded-full bg-cream text-ink border border-silver-200 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider">Produk Baru</span>
                    <h3 class="mt-1 text-lg font-bold text-ink">Tambah Varian Baru</h3>
                    <p class="mt-0.5 text-xs text-neutral-500"><?= htmlspecialchars($product['name']) ?></p>
                </div>
                <button type="button" onclick="closeAllModals()" class="grid h-9 w-9 place-items-center rounded-full bg-silver-100 text-neutral-500 hover:text-ink cursor-pointer focus:outline-none transition">✕</button>
            </div>

            <!-- Form Tambah -->
            <form id="formTambahVarian" class="mt-5 space-y-4">
                <input type="hidden" name="action" value="create" />
                <input type="hidden" name="id" value="<?= htmlspecialchars($product['id']) ?>" />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Kapasitas -->
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700">Kapasitas <span class="text-red-500">*</span></label>
                        <input list="listStorages" name="storage" required placeholder="cth: 256GB" class="mt-1.5 w-full rounded-xl border border-silver-200 bg-silver-100/50 px-3.5 py-2.5 text-xs text-ink outline-none transition focus:border-ink focus:bg-white" />
                        <datalist id="listStorages">
                            <?php foreach ($storages as $st): ?>
                                <option value="<?= htmlspecialchars($st['label']) ?>"></option>
                            <?php endforeach; ?>
                            <option value="128GB"></option>
                            <option value="256GB"></option>
                            <option value="512GB"></option>
                            <option value="1TB"></option>
                            <option value="2TB"></option>
                        </datalist>
                    </div>

                    <!-- Warna -->
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700">Warna <span class="text-red-500">*</span></label>
                        <input list="listColors" name="color" required placeholder="cth: Natural Titanium" class="mt-1.5 w-full rounded-xl border border-silver-200 bg-silver-100/50 px-3.5 py-2.5 text-xs text-ink outline-none transition focus:border-ink focus:bg-white" />
                        <datalist id="listColors">
                            <?php foreach ($colors as $c): ?>
                                <option value="<?= htmlspecialchars($c) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Harga -->
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700">Harga (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" name="price" min="1" required placeholder="cth: 21999000" class="mt-1.5 w-full rounded-xl border border-silver-200 bg-silver-100/50 px-3.5 py-2.5 text-xs text-ink outline-none transition focus:border-ink focus:bg-white" />
                    </div>

                    <!-- Stok Awal -->
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700">Stok Awal (Unit) <span class="text-red-500">*</span></label>
                        <input type="number" name="stock" min="0" value="0" required class="mt-1.5 w-full rounded-xl border border-silver-200 bg-silver-100/50 px-3.5 py-2.5 text-xs text-ink outline-none transition focus:border-ink focus:bg-white" />
                    </div>
                </div>

                <!-- Foto Varian -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 mb-1.5">Foto Varian Unit</label>
                    <input type="hidden" name="image" id="inputTambahImage" value="<?= htmlspecialchars($product['img'] ?? '') ?>" />
                    <div class="theme-file-upload">
                        <div class="file-input-bar">
                            <input type="file" name="variant_file" id="tambahVariantFile" accept="image/*" class="sr-only file-upload-input" />
                            <button type="button" class="btn-choose-file">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                Choose File
                            </button>
                            <span class="file-upload-label text-xs text-neutral-500 truncate flex-1 font-medium">Gunakan foto model atau pilih file</span>
                        </div>
                        <div class="file-preview-box mt-2">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                <img id="previewTambahImage" src="<?= asset($productImage) ?>" alt="Preview Varian" class="h-full w-full object-contain" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="file-preview-name text-xs font-semibold text-ink truncate"><?= htmlspecialchars(basename($product['img'] ?? 'Foto Bawaan Model')) ?></p>
                                <p class="mt-0.5 text-[10px] text-neutral-400">Pratinjau foto varian unit</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Feedback Area -->
                <div id="feedbackTambah" class="hidden rounded-xl p-3 text-xs"></div>

                <!-- Footer Buttons -->
                <div class="flex items-center justify-end gap-2.5 border-t border-silver-200 pt-4">
                    <button type="button" onclick="closeAllModals()" class="rounded-full border border-silver-200 px-4 py-2.5 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitTambah" class="rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-neutral-800 disabled:opacity-50 cursor-pointer">
                        Tambah Varian
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ══════════════════ MODAL 2: EDIT VARIAN ══════════════════ -->
    <div id="modalEditVarian" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-ink/75 backdrop-blur-sm" onclick="closeAllModals()">
        <div class="relative w-full max-w-lg rounded-3xl bg-white p-6 sm:p-8 shadow-2xl transition-all" onclick="event.stopPropagation()">
            <!-- Header Modal -->
            <div class="flex items-start justify-between border-b border-silver-200 pb-4">
                <div>
                    <span class="rounded-full bg-cream text-ink border border-silver-200 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider">Edit Varian</span>
                    <h3 class="mt-1 text-lg font-bold text-ink" id="editModalTitle">Edit Varian</h3>
                    <p class="mt-0.5 text-xs text-neutral-500"><?= htmlspecialchars($product['name']) ?></p>
                </div>
                <button type="button" onclick="closeAllModals()" class="grid h-9 w-9 place-items-center rounded-full bg-silver-100 text-neutral-500 hover:text-ink cursor-pointer focus:outline-none transition">✕</button>
            </div>

            <!-- Form Edit -->
            <form id="formEditVarian" class="mt-5 space-y-4">
                <input type="hidden" name="action" value="update" />
                <input type="hidden" name="id" value="<?= htmlspecialchars($product['id']) ?>" />
                <input type="hidden" name="variant_id" id="editVariantId" value="" />
                <input type="hidden" name="old_storage" id="editOldStorage" value="" />
                <input type="hidden" name="old_color" id="editOldColor" value="" />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Kapasitas -->
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700">Kapasitas <span class="text-red-500">*</span></label>
                        <input list="listStoragesEdit" name="storage" id="editStorage" required class="mt-1.5 w-full rounded-xl border border-silver-200 bg-silver-100/50 px-3.5 py-2.5 text-xs text-ink outline-none transition focus:border-ink focus:bg-white" />
                        <datalist id="listStoragesEdit">
                            <?php foreach ($storages as $st): ?>
                                <option value="<?= htmlspecialchars($st['label']) ?>"></option>
                            <?php endforeach; ?>
                            <option value="128GB"></option>
                            <option value="256GB"></option>
                            <option value="512GB"></option>
                            <option value="1TB"></option>
                            <option value="2TB"></option>
                        </datalist>
                    </div>

                    <!-- Warna -->
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700">Warna <span class="text-red-500">*</span></label>
                        <input list="listColorsEdit" name="color" id="editColor" required class="mt-1.5 w-full rounded-xl border border-silver-200 bg-silver-100/50 px-3.5 py-2.5 text-xs text-ink outline-none transition focus:border-ink focus:bg-white" />
                        <datalist id="listColorsEdit">
                            <?php foreach ($colors as $c): ?>
                                <option value="<?= htmlspecialchars($c) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Harga -->
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700">Harga (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" name="price" id="editPrice" min="1" required class="mt-1.5 w-full rounded-xl border border-silver-200 bg-silver-100/50 px-3.5 py-2.5 text-xs text-ink outline-none transition focus:border-ink focus:bg-white" />
                    </div>

                    <!-- Stok -->
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700">Stok (Unit) <span class="text-red-500">*</span></label>
                        <input type="number" name="stock" id="editStock" min="0" required class="mt-1.5 w-full rounded-xl border border-silver-200 bg-silver-100/50 px-3.5 py-2.5 text-xs text-ink outline-none transition focus:border-ink focus:bg-white" />
                    </div>
                </div>

                <!-- Foto Varian -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 mb-1.5">Foto Varian Unit</label>
                    <input type="hidden" name="image" id="editImage" value="" />
                    <div class="theme-file-upload">
                        <div class="file-input-bar">
                            <input type="file" name="variant_file" id="editVariantFile" accept="image/*" class="sr-only file-upload-input" />
                            <button type="button" class="btn-choose-file">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                Choose File
                            </button>
                            <span id="labelEditImage" class="file-upload-label text-xs text-neutral-500 truncate flex-1 font-medium">Pilih file untuk mengganti foto</span>
                        </div>
                        <div class="file-preview-box mt-2">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                <img id="previewEditImage" src="" alt="Preview Varian" class="h-full w-full object-contain" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p id="namePreviewEdit" class="file-preview-name text-xs font-semibold text-ink truncate">Foto varian saat ini</p>
                                <p class="mt-0.5 text-[10px] text-neutral-400">Pratinjau foto varian unit</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Feedback Area -->
                <div id="feedbackEdit" class="hidden rounded-xl p-3 text-xs"></div>

                <!-- Footer Buttons -->
                <div class="flex items-center justify-end gap-2.5 border-t border-silver-200 pt-4">
                    <button type="button" onclick="closeAllModals()" class="rounded-full border border-silver-200 px-4 py-2.5 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitEdit" class="rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-neutral-800 disabled:opacity-50 cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ══════════════════ MODAL 3: KONFIRMASI HAPUS VARIAN ══════════════════ -->
    <div id="modalHapusVarian" class="fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="hapusVarianTitle">
        <div class="fixed inset-0 bg-ink/50 backdrop-blur-xs" onclick="closeAllModals()"></div>
        <div class="relative z-10 w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 shadow-2xl" onclick="event.stopPropagation()">
            <div class="flex h-11 w-11 items-center justify-center rounded-full bg-red-50 text-red-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3"/></svg>
            </div>
            <h3 id="hapusVarianTitle" class="mt-4 text-base font-semibold tracking-tight text-ink">Hapus Varian?</h3>
            <p id="hapusVarianDesc" class="mt-1.5 text-sm text-neutral-500">Varian ini akan dihapus permanen dari katalog model.</p>
            <div class="mt-6 flex items-center justify-end gap-2.5">
                <button type="button" id="btnCancelHapusVarian" onclick="closeAllModals()" class="rounded-full border border-silver-200 bg-white px-4 py-2 text-xs font-semibold text-neutral-700 transition hover:border-ink hover:text-ink cursor-pointer">Batal</button>
                <button type="button" id="btnConfirmHapusVarian" class="rounded-full bg-red-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-700 disabled:opacity-50 cursor-pointer">Ya, Hapus</button>
            </div>
        </div>
    </div>

    <!-- ══════════════════ SCRIPT INTERAKSI ══════════════════ -->
    <script>
        const ACTION_ENDPOINT = <?= json_encode(base_url('controllers/ProductController.php?action=varian_action')) ?>;
        const ASSETS_BASE = <?= json_encode(asset('')) ?>;
        const DEFAULT_PRODUCT_IMG = <?= json_encode(asset($productImage)) ?>;

        const totalStockEl = document.getElementById('totalStock');
        const pageFeedback = document.getElementById('pageFeedback');

        // Helper Resolve Asset URL
        function getImageUrl(path) {
            if (!path || !path.trim()) return DEFAULT_PRODUCT_IMG;
            const p = path.trim();
            if (p.startsWith('http://') || p.startsWith('https://')) return p;
            const clean = p.replace(/^\/?(assets\/)?/, '');
            return ASSETS_BASE + clean;
        }

        // Tampilkan Banner Feedback
        function showPageNotice(message, isSuccess = true) {
            pageFeedback.textContent = message;
            pageFeedback.className = isSuccess
                ? 'rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-xs font-medium text-emerald-800 shadow-sm transition-all'
                : 'rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-xs font-medium text-red-700 shadow-sm transition-all';
            pageFeedback.classList.remove('hidden');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Hitung ulang total stok aktif
        function refreshTotalStock() {
            let total = 0;
            document.querySelectorAll('.variant-row').forEach(row => {
                const stock = parseInt(row.dataset.stock, 10) || 0;
                total += Math.max(0, stock);
            });
            totalStockEl.innerHTML = `${total.toLocaleString('id-ID')} <span class="text-xs font-normal text-neutral-500">unit</span>`;
        }

        // Kontrol Modal
        function openModal(id) {
            const modal = document.getElementById(id);
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeAllModals() {
            ['modalTambahVarian', 'modalEditVarian', 'modalHapusVarian'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.classList.add('hidden');
                    el.classList.remove('flex');
                }
            });
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeAllModals();
        });

        // Live Preview Foto Tambah
        const inputTambahImg = document.getElementById('inputTambahImage');
        const previewTambahImg = document.getElementById('previewTambahImage');
        if (inputTambahImg && previewTambahImg) {
            inputTambahImg.addEventListener('input', () => {
                previewTambahImg.src = getImageUrl(inputTambahImg.value);
            });
        }

        // Live Preview Foto Edit
        const inputEditImg = document.getElementById('editImage');
        const previewEditImg = document.getElementById('previewEditImage');
        if (inputEditImg && previewEditImg) {
            inputEditImg.addEventListener('input', () => {
                previewEditImg.src = getImageUrl(inputEditImg.value);
            });
        }

        // Buka Modal Tambah
        const btnBukaTambah = document.getElementById('btnBukaModalTambah');
        if (btnBukaTambah) {
            btnBukaTambah.addEventListener('click', () => {
                const form = document.getElementById('formTambahVarian');
                const feedback = document.getElementById('feedbackTambah');
                if (form) {
                    form.reset();
                    const imgHidden = document.getElementById('inputTambahImage');
                    if (imgHidden) imgHidden.value = <?= json_encode($product['img'] ?? '') ?>;
                    if (previewTambahImg) previewTambahImg.src = DEFAULT_PRODUCT_IMG;
                    const labelTambah = form.querySelector('.file-upload-label');
                    if (labelTambah) {
                        labelTambah.textContent = 'Gunakan foto model atau pilih file';
                        labelTambah.className = 'file-upload-label text-xs text-neutral-500 truncate flex-1 font-medium';
                    }
                    const nameTambah = form.querySelector('.file-preview-name');
                    if (nameTambah) {
                        nameTambah.textContent = <?= json_encode(basename($product['img'] ?? 'Foto Bawaan Model')) ?>;
                    }
                }
                if (feedback) feedback.classList.add('hidden');
                openModal('modalTambahVarian');
            });
        }

        // Buka Modal Edit
        function bindEditButtons() {
            document.querySelectorAll('.btn-edit-varian').forEach(btn => {
                btn.onclick = () => {
                    const row = btn.closest('.variant-row');
                    if (!row) return;

                    const variantId = row.dataset.variantId || '0';
                    const storage = row.dataset.storage || '';
                    const color = row.dataset.color || '';
                    const price = row.dataset.price || '0';
                    const stock = row.dataset.stock || '0';
                    const image = row.dataset.image || '';

                    const editVariantIdEl = document.getElementById('editVariantId');
                    if (editVariantIdEl) editVariantIdEl.value = variantId;
                    document.getElementById('editOldStorage').value = storage;
                    document.getElementById('editOldColor').value = color;
                    document.getElementById('editStorage').value = storage;
                    document.getElementById('editColor').value = color;
                    document.getElementById('editPrice').value = price;
                    document.getElementById('editStock').value = stock;
                    document.getElementById('editImage').value = image;
                    document.getElementById('previewEditImage').src = getImageUrl(image);
                    const labelEdit = document.getElementById('labelEditImage');
                    if (labelEdit) {
                        labelEdit.textContent = image ? image.split('/').pop() : 'Pilih file untuk mengganti foto';
                        labelEdit.className = 'file-upload-label text-xs text-ink font-semibold truncate flex-1';
                    }
                    const namePrev = document.getElementById('namePreviewEdit');
                    if (namePrev) namePrev.textContent = image ? image.split('/').pop() : 'Foto varian';
                    const fileInput = document.getElementById('editVariantFile');
                    if (fileInput) fileInput.value = '';
                    document.getElementById('editModalTitle').textContent = `Edit Varian: ${storage} · ${color}`;

                    const feedback = document.getElementById('feedbackEdit');
                    if (feedback) feedback.classList.add('hidden');

                    openModal('modalEditVarian');
                };
            });
        }

        // Tombol Hapus Varian (pakai Modal Konfirmasi)
        let pendingDeleteTarget = null;
        const btnConfirmHapus = document.getElementById('btnConfirmHapusVarian');
        const hapusVarianDesc = document.getElementById('hapusVarianDesc');

        function bindDeleteButtons() {
            document.querySelectorAll('.btn-delete-varian').forEach(btn => {
                btn.onclick = () => {
                    const row = btn.closest('.variant-row');
                    if (!row) return;
                    const storage = row.dataset.storage || '';
                    const color = row.dataset.color || '';
                    pendingDeleteTarget = { btn, row, variantId: row.dataset.variantId || '0', storage, color };
                    if (hapusVarianDesc) {
                        hapusVarianDesc.textContent = `Varian ${storage} · ${color} akan dihapus permanen dari katalog model ini.`;
                    }
                    if (btnConfirmHapus) {
                        btnConfirmHapus.disabled = false;
                        btnConfirmHapus.textContent = 'Ya, Hapus';
                    }
                    openModal('modalHapusVarian');
                };
            });
        }

        if (btnConfirmHapus) {
            btnConfirmHapus.addEventListener('click', async () => {
                if (!pendingDeleteTarget) return;
                const { btn, row, variantId, storage, color } = pendingDeleteTarget;

                btnConfirmHapus.disabled = true;
                btnConfirmHapus.textContent = 'Menghapus...';
                btn.disabled = true;
                btn.classList.add('opacity-50');

                try {
                    const body = new FormData();
                    body.append('csrf_token', window.CSRF_TOKEN || '');
                    body.append('id', <?= json_encode($product['id']) ?>);
                    body.append('variant_id', variantId);
                    body.append('action', 'delete');
                    body.append('storage', storage);
                    body.append('color', color);

                    const response = await fetch(ACTION_ENDPOINT, { method: 'POST', body });
                    const result = await response.json();
                    if (!response.ok || !result.ok) throw new Error(result.msg || 'Gagal menghapus varian.');

                    closeAllModals();
                    showPageNotice(result.msg || `Varian ${storage} · ${color} berhasil dihapus.`);
                    setTimeout(() => {
                        window.location.reload();
                    }, 350);
                } catch (err) {
                    btn.disabled = false;
                    btn.classList.remove('opacity-50');
                    btnConfirmHapus.disabled = false;
                    btnConfirmHapus.textContent = 'Ya, Hapus';
                    closeAllModals();
                    showPageNotice(err.message || 'Terjadi kesalahan saat menghapus varian.', false);
                } finally {
                    pendingDeleteTarget = null;
                }
            });
        }

        bindEditButtons();
        bindDeleteButtons();

        // Submit Form Tambah
        document.getElementById('formTambahVarian').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.currentTarget;
            const submitBtn = document.getElementById('btnSubmitTambah');
            const feedback = document.getElementById('feedbackTambah');

            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';
            feedback.classList.add('hidden');

            try {
                const body = new FormData(form);
                body.append('csrf_token', window.CSRF_TOKEN || '');
                const response = await fetch(ACTION_ENDPOINT, { method: 'POST', body });
                const result = await response.json();
                if (!response.ok || !result.ok) throw new Error(result.msg || 'Gagal menambahkan varian.');

                feedback.textContent = result.msg || 'Varian berhasil ditambahkan.';
                feedback.className = 'rounded-xl p-3 text-xs bg-emerald-50 text-emerald-800 border border-emerald-200';
                feedback.classList.remove('hidden');

                setTimeout(() => {
                    closeAllModals();
                    window.location.reload();
                }, 400);
            } catch (err) {
                feedback.textContent = err.message || 'Terjadi kesalahan.';
                feedback.className = 'rounded-xl p-3 text-xs bg-red-50 text-red-700 border border-red-200';
                feedback.classList.remove('hidden');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Tambah Varian';
            }
        });

        // Submit Form Edit
        document.getElementById('formEditVarian').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.currentTarget;
            const submitBtn = document.getElementById('btnSubmitEdit');
            const feedback = document.getElementById('feedbackEdit');

            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';
            feedback.classList.add('hidden');

            try {
                const body = new FormData(form);
                body.append('csrf_token', window.CSRF_TOKEN || '');
                const response = await fetch(ACTION_ENDPOINT, { method: 'POST', body });
                const result = await response.json();
                if (!response.ok || !result.ok) throw new Error(result.msg || 'Gagal menyimpan perubahan.');

                feedback.textContent = result.msg || 'Perubahan varian berhasil disimpan.';
                feedback.className = 'rounded-xl p-3 text-xs bg-emerald-50 text-emerald-800 border border-emerald-200';
                feedback.classList.remove('hidden');

                setTimeout(() => {
                    closeAllModals();
                    window.location.reload();
                }, 400);
            } catch (err) {
                feedback.textContent = err.message || 'Terjadi kesalahan.';
                feedback.className = 'rounded-xl p-3 text-xs bg-red-50 text-red-700 border border-red-200';
                feedback.classList.remove('hidden');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Simpan Perubahan';
            }
        });

        const variantTableBody = document.getElementById('variantTableBody');
        const variantSortSelect = document.getElementById('variantSort');

        function parseStorageCapacity(str) {
            if (!str) return 0;
            const match = String(str).match(/(\d+)\s*(GB|TB)?/i);
            if (!match) return 0;
            const num = parseInt(match[1], 10) || 0;
            const unit = (match[2] || 'GB').toUpperCase();
            return unit === 'TB' ? num * 1024 : num;
        }

        if (variantTableBody) {
            const initialRows = Array.from(variantTableBody.querySelectorAll('.variant-row'));
            initialRows.forEach((row, idx) => {
                row.dataset.initialIndex = idx;
            });
        }

        function applyVariantSort(sortVal) {
            if (!variantTableBody) return;
            const rows = Array.from(variantTableBody.querySelectorAll('.variant-row'));
            if (!rows.length) return;

            rows.sort((a, b) => {
                if (sortVal === 'capacity_asc') {
                    const capA = parseStorageCapacity(a.dataset.storage);
                    const capB = parseStorageCapacity(b.dataset.storage);
                    if (capA !== capB) return capA - capB;
                    return (a.dataset.color || '').localeCompare(b.dataset.color || '', 'id');
                }
                if (sortVal === 'capacity_desc') {
                    const capA = parseStorageCapacity(a.dataset.storage);
                    const capB = parseStorageCapacity(b.dataset.storage);
                    if (capA !== capB) return capB - capA;
                    return (a.dataset.color || '').localeCompare(b.dataset.color || '', 'id');
                }
                if (sortVal === 'price_asc') {
                    const pA = Number(a.dataset.price) || 0;
                    const pB = Number(b.dataset.price) || 0;
                    if (pA !== pB) return pA - pB;
                    const capA = parseStorageCapacity(a.dataset.storage);
                    const capB = parseStorageCapacity(b.dataset.storage);
                    if (capA !== capB) return capA - capB;
                    return (a.dataset.color || '').localeCompare(b.dataset.color || '', 'id');
                }
                if (sortVal === 'price_desc') {
                    const pA = Number(a.dataset.price) || 0;
                    const pB = Number(b.dataset.price) || 0;
                    if (pA !== pB) return pB - pA;
                    const capA = parseStorageCapacity(a.dataset.storage);
                    const capB = parseStorageCapacity(b.dataset.storage);
                    if (capA !== capB) return capB - capA;
                    return (a.dataset.color || '').localeCompare(b.dataset.color || '', 'id');
                }
                if (sortVal === 'stock_asc') {
                    const sA = Number(a.dataset.stock) || 0;
                    const sB = Number(b.dataset.stock) || 0;
                    if (sA !== sB) return sA - sB;
                    const capA = parseStorageCapacity(a.dataset.storage);
                    const capB = parseStorageCapacity(b.dataset.storage);
                    if (capA !== capB) return capA - capB;
                    return (a.dataset.color || '').localeCompare(b.dataset.color || '', 'id');
                }
                if (sortVal === 'stock_desc') {
                    const sA = Number(a.dataset.stock) || 0;
                    const sB = Number(b.dataset.stock) || 0;
                    if (sA !== sB) return sB - sA;
                    const capA = parseStorageCapacity(a.dataset.storage);
                    const capB = parseStorageCapacity(b.dataset.storage);
                    if (capA !== capB) return capB - capA;
                    return (a.dataset.color || '').localeCompare(b.dataset.color || '', 'id');
                }
                if (sortVal === 'name_asc') {
                    const nameA = `${a.dataset.color || ''} ${a.dataset.storage || ''}`.trim().toLowerCase();
                    const nameB = `${b.dataset.color || ''} ${b.dataset.storage || ''}`.trim().toLowerCase();
                    return nameA.localeCompare(nameB, 'id');
                }
                if (sortVal === 'name_desc') {
                    const nameA = `${a.dataset.color || ''} ${a.dataset.storage || ''}`.trim().toLowerCase();
                    const nameB = `${b.dataset.color || ''} ${b.dataset.storage || ''}`.trim().toLowerCase();
                    return nameB.localeCompare(nameA, 'id');
                }
                return (Number(a.dataset.initialIndex) || 0) - (Number(b.dataset.initialIndex) || 0);
            });

            rows.forEach(row => variantTableBody.appendChild(row));
        }

        if (variantSortSelect) {
            variantSortSelect.addEventListener('change', (e) => {
                applyVariantSort(e.target.value);
            });
        }
    </script>
    <script src="<?= asset('js/components/custom-select.js') ?>?v=<?= time() ?>"></script>
    <script src="<?= asset('js/components/file-upload.js') ?>?v=<?= time() ?>"></script>
</body>
</html>

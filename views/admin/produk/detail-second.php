<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/product-model.php';
require_once APP_ROOT . '/views/includes/order-model.php';

require_auth();

$id = trim((string)($_GET['id'] ?? ''));
$targetProduct = get_db_product_by_id($id);

if (!$targetProduct || ($targetProduct['condition'] ?? '') !== 'Second') {
    header('Location: ' . base_url('views/admin/produk/second.php?error=not-found'));
    exit;
}

$page_title = 'Detail ' . $targetProduct['name'] . ' — Admin NAFA iSTORE';
$admin_page = 'produk_second';

$productImage = ltrim((string)($targetProduct['img'] ?? ''), '/');
$productImage = preg_replace('#^assets/#', '', $productImage);

$specs = $targetProduct['specs'] ?? [];
$rawKondisi = $specs['Kondisi Fisik'] ?? ($specs['Kondisi'] ?? ($targetProduct['condition_grade'] ?? ($targetProduct['badge'] ?? '99%')));
if (preg_match('/(\d+)\s*%/', $rawKondisi, $m)) {
    $kondisi = $m[1] . '%';
} else {
    $kondisi = $rawKondisi;
}
$bh = $targetProduct['battery_health'] ?? ($specs['Battery Health'] ?? '—');
if (is_numeric($bh)) $bh .= '%';
$kelengkapan = $targetProduct['completeness'] ?? ($specs['Kelengkapan'] ?? 'Fullset Box + Cable');
$garansi = $specs['Garansi'] ?? 'Garansi toko 14 hari tukar unit';
$desc = $targetProduct['desc'] ?? '';
$storage = $specs['Kapasitas'] ?? ($targetProduct['storage'] ?? ($targetProduct['storages'][0]['label'] ?? ''));
$color_name = $specs['Warna Fisik'] ?? ($targetProduct['color_name'] ?? ($targetProduct['colors'][0] ?? ''));
if (empty($storage) || empty($color_name)) {
    $parts = explode('·', $targetProduct['spec'] ?? '');
    if (empty($storage) && isset($parts[0])) $storage = trim($parts[0]);
    if (empty($color_name) && isset($parts[1])) $color_name = trim($parts[1]);
}
$variantSubtitle = trim($storage . ($color_name ? ' · ' . $color_name : ''));

$all_orders = function_exists('get_orders') ? get_orders() : [];

$pName = strtolower(trim($targetProduct['name'] ?? ''));
$pId = strtolower(trim($targetProduct['id'] ?? ''));
$computedStatus = get_second_unit_status($targetProduct, $all_orders);
$isPendingOrder = ($computedStatus === 'dipesan');
$isSold = ($computedStatus === 'terjual');
$isDisplayed = (($targetProduct['is_displayed'] ?? true) && !$isSold);

$statusLabels = [
    'tersedia' => 'Tersedia di Gerai',
    'dipesan' => 'Dipesan (Transaksi Menunggu)',
    'terjual' => 'Terjual'
];
$statusColors = [
    'tersedia' => 'text-emerald-700',
    'dipesan' => 'text-amber-700',
    'terjual' => 'text-neutral-500'
];
$statusLabel = $statusLabels[$computedStatus] ?? 'Tersedia di Gerai';
$statusColorClass = $statusColors[$computedStatus] ?? 'text-ink';

$relatedOrder = null;
$relatedOrderCode = $targetProduct['order_code'] ?? '';
if (!empty($relatedOrderCode)) {
    foreach ($all_orders as $o) {
        if (($o['code'] ?? '') === $relatedOrderCode) {
            $relatedOrder = $o;
            break;
        }
    }
}
if (!$relatedOrder && in_array($computedStatus, ['dipesan', 'terjual'], true)) {
    foreach ($all_orders as $o) {
        $oStatus = strtolower(trim($o['status'] ?? ''));
        $oPName = strtolower(trim($o['product_name'] ?? ''));
        $note = strtolower(trim($o['note'] ?? ''));
        $isSecond = (strpos($note, 'second') !== false || strpos($note, 'bekas') !== false || ($o['condition'] ?? '') === 'Second' || strpos($pId, '-bekas') !== false);
        if ($oPName === $pName && $isSecond) {
            if ($computedStatus === 'dipesan' && in_array($oStatus, ['menunggu', 'dikonfirmasi', 'siap_ambil', 'diproses'], true)) {
                $relatedOrder = $o;
                $relatedOrderCode = $o['code'] ?? '';
                break;
            } elseif ($computedStatus === 'terjual' && $oStatus === 'selesai') {
                $relatedOrder = $o;
                $relatedOrderCode = $o['code'] ?? '';
                break;
            }
        }
    }
}

$defaultAngleLabels = [
    'Tampak Depan (Layar)',
    'Tampak Belakang',
    'Sisi Bezel & Frame',
    'Port Lightning / USB-C',
    'Indikator Battery Health'
];
$rawAngleImages = $targetProduct['angleImages'] ?? [];
$angleImages = [];
if (!empty($rawAngleImages)) {
    foreach (array_values($rawAngleImages) as $idx => $item) {
        if (is_array($item) && !empty($item['url'])) {
            $angleImages[] = $item;
        } elseif (is_string($item) && trim($item) !== '') {
            $angleImages[] = [
                'label' => $defaultAngleLabels[$idx] ?? ('Foto ' . ($idx + 1)),
                'url' => trim($item)
            ];
        }
    }
}
if (empty($angleImages)) {
    foreach ($defaultAngleLabels as $lbl) {
        $angleImages[] = ['label' => $lbl, 'url' => $targetProduct['img']];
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
                <?php if (($_GET['error'] ?? '') === 'unit-booked'): ?>
                    <div class="flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        <span>Unit sedang dipesan dalam status menunggu, sehingga tidak dapat diedit atau dihapus.</span>
                        <a href="<?= base_url('views/admin/produk/detail-second.php?id=' . rawurlencode($targetProduct['id'])) ?>" class="ml-4 text-amber-700" aria-label="Tutup">×</a>
                    </div>
                <?php elseif (($_GET['msg'] ?? '') === 'display_updated'): ?>
                    <div class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        <span>Status tampilan katalog publik berhasil diperbarui.</span>
                        <a href="<?= base_url('views/admin/produk/detail-second.php?id=' . rawurlencode($targetProduct['id'])) ?>" class="ml-4 text-emerald-700" aria-label="Tutup">×</a>
                    </div>
                <?php endif; ?>
                <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-2xl font-semibold tracking-tight sm:text-3xl">Detail iPhone Second</h2>
                        <p class="mt-1 text-sm text-neutral-500"><?= htmlspecialchars($targetProduct['name']) ?><?= $variantSubtitle ? ' · ' . htmlspecialchars($variantSubtitle) : '' ?><?= $kondisi ? ' · ' . htmlspecialchars($kondisi) : '' ?></p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5 self-start sm:self-auto">
                        <a href="<?= base_url('views/admin/produk/second.php') ?>" class="rounded-full border border-silver-200 bg-white px-4 py-2.5 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink">
                            ← Kembali ke Produk Second
                        </a>
                    </div>
                </section>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <section class="lg:col-span-5 rounded-3xl border border-silver-200 bg-white p-5 sm:p-6 shadow-sm space-y-4">
                        <?php
                        $firstRaw = (string)($angleImages[0]['url'] ?? $targetProduct['img']);
                        $firstUrl = (str_starts_with($firstRaw, 'http://') || str_starts_with($firstRaw, 'https://'))
                            ? $firstRaw
                            : asset(preg_replace('#^assets/#', '', ltrim($firstRaw, '/')));
                        ?>
                        <div class="relative w-full aspect-[4/5] overflow-hidden rounded-2xl bg-silver-100 flex items-center justify-center">
                            <img id="mainAngleImage" src="<?= htmlspecialchars($firstUrl) ?>" alt="<?= htmlspecialchars($targetProduct['name']) ?>" class="h-full w-full object-cover object-center transition-opacity duration-200" />
                            <?php if ($computedStatus === 'terjual'): ?>
                            <div class="absolute inset-0 flex items-center justify-center bg-black/50 backdrop-blur-[1px]">
                                <div class="flex h-16 w-16 sm:h-20 sm:w-20 items-center justify-center rounded-full bg-black/60 text-white font-semibold text-xs sm:text-sm tracking-wider uppercase border border-white/30 shadow-lg">
                                    Terjual
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="flex items-center justify-between px-0.5 pt-1">
                            <span id="activeAngleName" class="text-xs font-semibold text-ink"><?= htmlspecialchars($angleImages[0]['label'] ?? 'Foto Unit') ?></span>
                            <span class="text-[11px] font-medium text-neutral-400 tracking-wide uppercase"><span id="activeAngleIndex">1</span> / <?= count($angleImages) ?> Foto</span>
                        </div>

                        <div class="flex items-center gap-2.5 overflow-x-auto pb-1 pt-0.5" id="angleThumbnails">
                            <?php foreach ($angleImages as $idx => $ang):
                                $angRaw = (string)($ang['url'] ?? $targetProduct['img']);
                                $fullAngSrc = (str_starts_with($angRaw, 'http://') || str_starts_with($angRaw, 'https://'))
                                    ? $angRaw
                                    : asset(preg_replace('#^assets/#', '', ltrim($angRaw, '/')));
                            ?>
                            <button
                                type="button"
                                data-url="<?= htmlspecialchars($fullAngSrc) ?>"
                                data-label="<?= htmlspecialchars($ang['label'] ?? 'Foto') ?>"
                                data-index="<?= $idx + 1 ?>"
                                class="angle-thumb-btn group relative aspect-[4/5] w-14 sm:w-16 shrink-0 overflow-hidden rounded-xl border bg-silver-100 transition cursor-pointer <?= $idx === 0 ? 'ring-2 ring-ink ring-offset-2 border-transparent opacity-100' : 'border-silver-200 opacity-60 hover:opacity-100 hover:border-neutral-400' ?>"
                                aria-label="<?= htmlspecialchars($ang['label'] ?? 'Foto') ?>"
                            >
                                <img src="<?= htmlspecialchars($fullAngSrc) ?>" alt="" class="h-full w-full object-cover object-center" />
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section class="lg:col-span-7 rounded-2xl border border-silver-200 bg-white p-5 shadow-sm sm:p-6 space-y-5">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-400">Harga Jual</p>
                            <p class="mt-1 text-2xl font-bold tracking-tight text-ink"><?= format_rupiah($targetProduct['price'] ?? 0) ?></p>
                        </div>

                        <div class="border-t border-silver-200 pt-5">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-neutral-400 mb-4">Informasi Unit</h3>
                            <dl class="divide-y divide-silver-200 text-sm">
                                <div class="grid grid-cols-1 gap-1 sm:grid-cols-3 sm:gap-4 py-3">
                                    <dt class="text-xs sm:text-sm text-neutral-500">Status Ketersediaan</dt>
                                    <dd class="sm:col-span-2">
                                        <?php if (!empty($relatedOrder)): ?>
                                            <a href="<?= base_url('views/admin/pesanan/detail.php?code=' . rawurlencode($relatedOrder['code'])) ?>" class="inline-flex items-center gap-1.5 font-semibold <?= $statusColorClass ?> underline underline-offset-4 hover:text-ink transition break-all" title="Lihat Detail Pesanan">
                                                <?= htmlspecialchars($statusLabel) ?> · #<?= htmlspecialchars($relatedOrder['code']) ?> ↗
                                            </a>
                                        <?php else: ?>
                                            <span class="font-semibold <?= $statusColorClass ?>"><?= htmlspecialchars($statusLabel) ?></span>
                                        <?php endif; ?>
                                    </dd>
                                </div>
                                <div class="grid grid-cols-1 gap-1 sm:grid-cols-3 sm:gap-4 py-3">
                                    <dt class="text-xs sm:text-sm text-neutral-500">Tampilan Katalog</dt>
                                    <dd class="sm:col-span-2 font-semibold <?= $isDisplayed ? 'text-emerald-700' : 'text-neutral-500' ?>">
                                        <?= $isDisplayed ? 'Tampil di Katalog Publik' : 'Disembunyikan (Hide Display)' ?>
                                    </dd>
                                </div>
                                <div class="grid grid-cols-1 gap-1 sm:grid-cols-3 sm:gap-4 py-3">
                                    <dt class="text-xs sm:text-sm text-neutral-500">Nama Model</dt>
                                    <dd class="sm:col-span-2 font-semibold text-ink"><?= htmlspecialchars($targetProduct['name']) ?></dd>
                                </div>
                                <div class="grid grid-cols-1 gap-1 sm:grid-cols-3 sm:gap-4 py-3">
                                    <dt class="text-xs sm:text-sm text-neutral-500">Kategori</dt>
                                    <dd class="sm:col-span-2 text-ink"><?= htmlspecialchars($targetProduct['cat'] ?? 'iPhone') ?></dd>
                                </div>
                                <div class="grid grid-cols-1 gap-1 sm:grid-cols-3 sm:gap-4 py-3">
                                    <dt class="text-xs sm:text-sm text-neutral-500">Kapasitas</dt>
                                    <dd class="sm:col-span-2 text-ink"><?= htmlspecialchars($storage ?: '—') ?></dd>
                                </div>
                                <div class="grid grid-cols-1 gap-1 sm:grid-cols-3 sm:gap-4 py-3">
                                    <dt class="text-xs sm:text-sm text-neutral-500">Warna</dt>
                                    <dd class="sm:col-span-2 text-ink"><?= htmlspecialchars($color_name ?: '—') ?></dd>
                                </div>
                                <div class="grid grid-cols-1 gap-1 sm:grid-cols-3 sm:gap-4 py-3">
                                    <dt class="text-xs sm:text-sm text-neutral-500">Kondisi Fisik</dt>
                                    <dd class="sm:col-span-2 font-semibold text-ink"><?= htmlspecialchars($kondisi) ?></dd>
                                </div>
                                <div class="grid grid-cols-1 gap-1 sm:grid-cols-3 sm:gap-4 py-3">
                                    <dt class="text-xs sm:text-sm text-neutral-500">Battery Health</dt>
                                    <dd class="sm:col-span-2 font-semibold text-ink"><?= htmlspecialchars($bh) ?></dd>
                                </div>
                                <div class="grid grid-cols-1 gap-1 sm:grid-cols-3 sm:gap-4 py-3">
                                    <dt class="text-xs sm:text-sm text-neutral-500">Kelengkapan</dt>
                                    <dd class="sm:col-span-2 text-ink"><?= htmlspecialchars($kelengkapan) ?></dd>
                                </div>
                                <div class="grid grid-cols-1 gap-1 sm:grid-cols-3 sm:gap-4 py-3">
                                    <dt class="text-xs sm:text-sm text-neutral-500">Garansi</dt>
                                    <dd class="sm:col-span-2 text-ink"><?= htmlspecialchars($garansi) ?></dd>
                                </div>
                            </dl>
                        </div>

                        <div class="border-t border-silver-200 pt-5">
                            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-400">Deskripsi Unit Fisik</p>
                            <p class="mt-2 text-sm text-neutral-600 leading-relaxed"><?= nl2br(htmlspecialchars($desc ?: 'Tidak ada deskripsi tambahan untuk unit ini.')) ?></p>
                        </div>

                        <!-- Aksi Produk Second: Detail Pesanan (Kiri), Hide/Show, Edit & Hapus (Kanan) -->
                        <div class="border-t border-silver-200 pt-5 flex flex-col sm:flex-row sm:flex-wrap sm:items-center sm:justify-between gap-3">
                            <div class="w-full sm:w-auto">
                                <?php if (!empty($relatedOrder) && !$isSold): ?>
                                <a href="<?= base_url('views/admin/pesanan/detail.php?code=' . rawurlencode($relatedOrder['code'])) ?>" class="inline-flex w-full sm:w-auto items-center justify-center gap-1.5 rounded-full border border-ink bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:bg-neutral-100 shadow-2xs">
                                    Detail Pesanan (<?= htmlspecialchars($relatedOrder['code']) ?>) →
                                </a>
                                <?php endif; ?>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto sm:ml-auto">
                                <?php if ($isSold): ?>
                                    <form id="formDeleteSecond" method="post" action="<?= base_url('controllers/ProductController.php?action=hapus') ?>" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($targetProduct['id']) ?>" />
                                        <button type="button" id="btnDeleteSecond" class="inline-flex items-center justify-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-semibold text-red-600 transition hover:bg-red-100 cursor-pointer">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            Hapus Unit
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="<?= base_url('controllers/ProductController.php?action=toggle_display_second') ?>" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($targetProduct['id']) ?>" />
                                        <input type="hidden" name="is_displayed" value="<?= $isDisplayed ? '0' : '1' ?>" />
                                        <button type="submit" id="btnToggleDisplaySecond" class="inline-flex items-center justify-center gap-1.5 rounded-full border border-silver-200 bg-white px-4 py-2.5 text-xs font-semibold text-neutral-700 transition hover:border-ink hover:text-ink shadow-2xs cursor-pointer">
                                            <?php if ($isDisplayed): ?>
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                                                Hide Display
                                            <?php else: ?>
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                                Show Display
                                            <?php endif; ?>
                                        </button>
                                    </form>
                                    <?php if ($isPendingOrder): ?>
                                        <button type="button" id="btnEditSecond" disabled aria-disabled="true" title="Unit sedang dipesan dalam status menunggu, tidak dapat diedit" class="inline-flex items-center justify-center gap-1.5 rounded-full border border-silver-200 bg-silver-100 px-5 py-2.5 text-xs font-semibold text-neutral-400 cursor-not-allowed opacity-60">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                            Edit Unit
                                        </button>
                                        <button type="button" id="btnDeleteSecond" disabled aria-disabled="true" title="Unit sedang dipesan dalam status menunggu, tidak dapat dihapus" class="inline-flex items-center justify-center gap-1.5 rounded-full border border-silver-200 bg-silver-100 px-4 py-2.5 text-xs font-semibold text-neutral-400 cursor-not-allowed opacity-60">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            Hapus Unit
                                        </button>
                                    <?php else: ?>
                                        <a href="<?= base_url('views/admin/produk/edit-second.php?id=' . rawurlencode($targetProduct['id'])) ?>" id="btnEditSecond" class="inline-flex items-center justify-center gap-1.5 rounded-full border border-silver-200 bg-white px-5 py-2.5 text-xs font-semibold text-neutral-700 transition hover:border-ink hover:text-ink shadow-2xs">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                            Edit Unit
                                        </a>
                                        <form id="formDeleteSecond" method="post" action="<?= base_url('controllers/ProductController.php?action=hapus') ?>" class="inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($targetProduct['id']) ?>" />
                                            <button type="button" id="btnDeleteSecond" class="inline-flex items-center justify-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-semibold text-red-600 transition hover:bg-red-100 cursor-pointer">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                Hapus Unit
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Konfirmasi Hapus Unit Second -->
    <div id="modalDeleteSecondConfirm" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="deleteSecondModalTitle">
        <div id="backdropDeleteSecond" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <div class="relative w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3"/></svg>
            </div>
            <h3 id="deleteSecondModalTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Hapus Unit Second?</h3>
            <p id="deleteSecondModalDesc" class="mt-2 text-center text-sm font-normal leading-relaxed text-neutral-500">
                Unit second <span class="font-semibold text-ink"><?= htmlspecialchars($targetProduct['name']) ?></span> (<?= htmlspecialchars($variantSubtitle ?: 'Kondisi ' . $kondisi) ?>) akan dihapus permanen dari katalog.
            </p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" id="btnCancelDeleteSecond" class="rounded-full border border-silver-300 bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95 cursor-pointer">
                    Batal
                </button>
                <button type="button" id="btnConfirmDeleteSecond" class="inline-flex items-center justify-center rounded-full bg-red-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700 disabled:opacity-50 active:scale-95 cursor-pointer">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>

    <script>
        const mainAngleImg = document.getElementById('mainAngleImage');
        const activeAngleName = document.getElementById('activeAngleName');
        const activeAngleIndex = document.getElementById('activeAngleIndex');
        const thumbButtons = document.querySelectorAll('.angle-thumb-btn');

        thumbButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                thumbButtons.forEach(b => {
                    b.classList.remove('ring-2', 'ring-ink', 'ring-offset-2', 'border-transparent', 'opacity-100');
                    b.classList.add('border-silver-200', 'opacity-60');
                });
                btn.classList.remove('border-silver-200', 'opacity-60');
                btn.classList.add('ring-2', 'ring-ink', 'ring-offset-2', 'border-transparent', 'opacity-100');

                const newSrc = btn.getAttribute('data-url');
                const newLabel = btn.getAttribute('data-label');
                const newIndex = btn.getAttribute('data-index');

                if (mainAngleImg && newSrc) {
                    mainAngleImg.style.opacity = '0.7';
                    mainAngleImg.src = newSrc;
                    setTimeout(() => { mainAngleImg.style.opacity = '1'; }, 100);
                }
                if (activeAngleName && newLabel) activeAngleName.textContent = newLabel;
                if (activeAngleIndex && newIndex) activeAngleIndex.textContent = newIndex;
            });
        });

        // Modal Konfirmasi Hapus Unit Second
        const modalDeleteSecond = document.getElementById('modalDeleteSecondConfirm');
        const backdropDeleteSecond = document.getElementById('backdropDeleteSecond');
        const btnDeleteSecond = document.getElementById('btnDeleteSecond');
        const btnCancelDeleteSecond = document.getElementById('btnCancelDeleteSecond');
        const btnConfirmDeleteSecond = document.getElementById('btnConfirmDeleteSecond');
        const formDeleteSecond = document.getElementById('formDeleteSecond');

        function openDeleteSecondModal() {
            if (!modalDeleteSecond) return;
            modalDeleteSecond.classList.remove('hidden');
            modalDeleteSecond.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeDeleteSecondModal() {
            if (!modalDeleteSecond) return;
            modalDeleteSecond.classList.add('hidden');
            modalDeleteSecond.classList.remove('flex');
            document.body.style.overflow = '';
        }

        if (btnDeleteSecond && formDeleteSecond) {
            btnDeleteSecond.addEventListener('click', (e) => {
                e.preventDefault();
                openDeleteSecondModal();
            });
        }

        if (btnCancelDeleteSecond) {
            btnCancelDeleteSecond.addEventListener('click', closeDeleteSecondModal);
        }

        if (backdropDeleteSecond) {
            backdropDeleteSecond.addEventListener('click', closeDeleteSecondModal);
        }

        if (btnConfirmDeleteSecond && formDeleteSecond) {
            btnConfirmDeleteSecond.addEventListener('click', () => {
                btnConfirmDeleteSecond.disabled = true;
                btnConfirmDeleteSecond.textContent = 'Menghapus...';
                formDeleteSecond.submit();
            });
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modalDeleteSecond && !modalDeleteSecond.classList.contains('hidden')) {
                closeDeleteSecondModal();
            }
        });
    </script>
</body>
</html>

<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/product-model.php';
require_once APP_ROOT . '/views/includes/order-model.php';

require_auth();

$page_title = 'Edit iPhone Second — Admin NAFA iSTORE';
$admin_page = 'produk_second';

$id = $_GET['id'] ?? '';
$targetProduct = get_db_product_by_id($id);
if (!$targetProduct) {
    header('Location: ' . base_url('views/admin/produk/second.php'));
    exit;
}
if (($targetProduct['condition'] ?? '') === 'Second') {
    $unitStatus = get_second_unit_status($targetProduct, get_orders());
    if ($unitStatus === 'dipesan') {
        header('Location: ' . base_url('views/admin/produk/detail-second.php?id=' . rawurlencode($targetProduct['id']) . '&error=unit-booked'));
        exit;
    }
    if ($unitStatus === 'terjual') {
        header('Location: ' . base_url('views/admin/produk/detail-second.php?id=' . rawurlencode($targetProduct['id']) . '&error=unit-sold'));
        exit;
    }
}

$categories = [
    'Pro Max Model',
    'Pro Model',
    'Plus Model',
    'Standard / Base Model',
    'SE Series'
];

$angleImages = $targetProduct['angleImages'] ?? [];
$angle_depan = $angleImages[0]['url'] ?? ($targetProduct['img'] ?? '');
$angle_belakang = $angleImages[1]['url'] ?? ($targetProduct['img'] ?? '');
$angle_sisi = $angleImages[2]['url'] ?? ($targetProduct['img'] ?? '');
$angle_port = $angleImages[3]['url'] ?? ($targetProduct['img'] ?? '');
$angle_battery = $angleImages[4]['url'] ?? ($targetProduct['img'] ?? '');

$rawKondisi = $targetProduct['specs']['Kondisi Fisik'] ?? ($targetProduct['specs']['Kondisi'] ?? ($targetProduct['condition_grade'] ?? ($targetProduct['badge'] ?? '99%')));
if (preg_match('/(\d+)\s*%/', $rawKondisi, $m)) {
    $kondisi = $m[1] . '%';
} else {
    $kondisi = $rawKondisi;
}
$bh = $targetProduct['specs']['Battery Health'] ?? ($targetProduct['battery_health'] ?? '90%');
if (is_numeric($bh)) $bh .= '%';
$kelengkapan = $targetProduct['specs']['Kelengkapan'] ?? ($targetProduct['completeness'] ?? 'Fullset Box + Cable');

$storage = $targetProduct['specs']['Kapasitas'] ?? ($targetProduct['storage'] ?? ($targetProduct['storages'][0]['label'] ?? ''));
$color_name = $targetProduct['specs']['Warna Fisik'] ?? ($targetProduct['color_name'] ?? ($targetProduct['colors'][0] ?? ''));
if (empty($storage) || empty($color_name)) {
    $parts = explode('·', $targetProduct['spec'] ?? '');
    if (empty($storage) && isset($parts[0])) $storage = trim($parts[0]);
    if (empty($color_name) && isset($parts[1])) $color_name = trim($parts[1]);
}
if (empty($storage)) $storage = '128GB';
if (empty($color_name)) $color_name = 'Space Grey';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($page_title) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="<?= asset('js/config/tailwind.config.js') ?>"></script>
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>?v=<?= time() ?>" />
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>?v=<?= time() ?>" />
</head>
<body class="admin-shell flex h-screen overflow-hidden bg-silver-100 font-sans text-ink selection:bg-cream">
    <div id="adminSbBackdrop" class="fixed inset-0 z-40 hidden bg-black/40 sm:hidden"></div>

    <?php require_once APP_ROOT . '/views/includes/sidebar-admin.php'; ?>

    <div class="flex flex-1 flex-col overflow-hidden w-full">
        <?php require_once APP_ROOT . '/views/includes/topbar-admin.php'; ?>

        <main class="flex-1 overflow-y-auto p-6 sm:p-8 w-full">
            <div class="admin-content-container w-full">
                <!-- Header Halaman -->
                <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between w-full">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Edit Unit: <?= htmlspecialchars($targetProduct['name']) ?></h1>
                        <p class="mt-1 text-sm text-neutral-500">Perbarui dokumentasi foto multi-angle dan rincian ketersediaan unit second ini.</p>
                    </div>
                    <a href="<?= base_url('views/admin/produk/second.php') ?>" class="inline-flex items-center gap-1.5 rounded-full border border-silver-200 bg-white px-4 py-2 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink self-start sm:self-auto shadow-2xs">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        Kembali ke Produk Second
                    </a>
                </div>

                <?php if (!empty($_GET['error'])): ?>
                <div class="mb-6 flex items-center justify-between rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-2xs">
                    <div class="flex items-center gap-2">
                        <svg class="h-4 w-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
                        <span class="font-medium"><?= htmlspecialchars(trim((string)$_GET['error'])) ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-rose-400 hover:text-rose-600 transition">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                <?php endif; ?>

                <!-- Form Card: Full width -->
                <form action="<?= base_url('controllers/ProductController.php?action=update_second&id=' . urlencode($id)) ?>" method="POST" enctype="multipart/form-data" class="w-full rounded-3xl border border-silver-200 bg-white p-6 sm:p-8 shadow-sm space-y-6">
                    <?= csrf_field() ?>
                    <input type="hidden" name="condition" value="Second" />

                    <div>
                        <label class="text-xs font-semibold text-neutral-700">Nama Unit iPhone Second <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="<?= htmlspecialchars($targetProduct['name'] ?? '') ?>" required class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-xs font-semibold text-neutral-700">Kategori <span class="text-red-500">*</span></label>
                            <select name="cat" required class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-ink">
                                <?php $selectedCat = get_model_category_type($targetProduct); ?>
                                <?php foreach ($categories as $c): ?>
                                <option value="<?= htmlspecialchars($c) ?>" <?= $selectedCat === $c ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-neutral-700">Harga Jual Unit (Rp) <span class="text-red-500">*</span></label>
                            <input type="number" name="price" value="<?= htmlspecialchars($targetProduct['price'] ?? 0) ?>" required class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-xs font-semibold text-neutral-700">Kapasitas (Storage) <span class="text-red-500">*</span></label>
                            <input type="text" name="storage" value="<?= htmlspecialchars($storage) ?>" required placeholder="Contoh: 128GB" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-neutral-700">Warna (Color) <span class="text-red-500">*</span></label>
                            <input type="text" name="color_name" value="<?= htmlspecialchars($color_name) ?>" required placeholder="Contoh: Blue" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        </div>
                    </div>

                    <!-- ══════════ PARAMETER KONDISI FISIK SECOND ══════════ -->
                    <div class="rounded-2xl border border-silver-200 bg-cream/30 p-5 space-y-4">
                        <h3 class="text-sm font-bold text-ink">Parameter Inspeksi Fisik</h3>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label class="text-xs font-semibold text-neutral-700">Kondisi Fisik <span class="text-red-500">*</span></label>
                                <input type="text" name="kondisi" value="<?= htmlspecialchars($kondisi) ?>" placeholder="Contoh: 99%" required class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-ink" />
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-neutral-700">Battery Health (BH) <span class="text-red-500">*</span></label>
                                <input type="text" name="battery_health" value="<?= htmlspecialchars($bh) ?>" placeholder="Contoh: 92%" required class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-ink" />
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-neutral-700">Kelengkapan Unit <span class="text-red-500">*</span></label>
                                <input type="text" name="kelengkapan" value="<?= htmlspecialchars($kelengkapan) ?>" placeholder="Contoh: Fullset Box + Cable" required class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-ink" />
                            </div>
                        </div>
                    </div>

                    <!-- ══════════ SEKSI MULTI-IMAGE BY ANGLE ══════════ -->
                    <div class="rounded-2xl border border-silver-200 bg-silver-100/40 p-5 space-y-4">
                        <div>
                            <h3 class="text-sm font-bold text-ink">Dokumentasi Multi-Angle (Foto dari Berbagai Sudut)</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">Dokumentasi foto spesifik dari sudut depan, belakang, bezel, port, dan battery health.</p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-semibold text-neutral-700 mb-1.5">1. Foto Tampak Depan (Layar) <span class="text-red-500">*</span></label>
                                <input type="hidden" name="angle_depan" value="<?= htmlspecialchars($angle_depan) ?>" />
                                <div class="theme-file-upload">
                                    <div class="file-input-bar">
                                        <input type="file" name="angle_depan_file" accept="image/*" class="sr-only file-upload-input" />
                                        <button type="button" class="btn-choose-file">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                            Choose File
                                        </button>
                                        <span class="file-upload-label text-xs text-ink font-semibold truncate flex-1"><?= htmlspecialchars(basename($angle_depan ?: 'Belum ada file dipilih')) ?></span>
                                    </div>
                                    <div class="file-preview-box mt-2">
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                            <img src="<?= asset(preg_replace('#^assets/#', '', $angle_depan ?: 'img/AsetProdukBaru/iphone-14-blue.webp')) ?>" alt="Preview Depan" class="h-full w-full object-contain" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="file-preview-name text-xs font-semibold text-ink truncate"><?= htmlspecialchars(basename($angle_depan ?: 'Foto Depan')) ?></p>
                                            <p class="mt-0.5 text-[10px] text-neutral-400">Tampilan layar & Dynamic Island</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-neutral-700 mb-1.5">2. Foto Tampak Belakang (Bodi & Kamera) <span class="text-red-500">*</span></label>
                                <input type="hidden" name="angle_belakang" value="<?= htmlspecialchars($angle_belakang) ?>" />
                                <div class="theme-file-upload">
                                    <div class="file-input-bar">
                                        <input type="file" name="angle_belakang_file" accept="image/*" class="sr-only file-upload-input" />
                                        <button type="button" class="btn-choose-file">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                            Choose File
                                        </button>
                                        <span class="file-upload-label text-xs text-ink font-semibold truncate flex-1"><?= htmlspecialchars(basename($angle_belakang ?: 'Belum ada file dipilih')) ?></span>
                                    </div>
                                    <div class="file-preview-box mt-2">
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                            <img src="<?= asset(preg_replace('#^assets/#', '', $angle_belakang ?: 'img/AsetProdukBaru/iphone-14-blue.webp')) ?>" alt="Preview Belakang" class="h-full w-full object-contain" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="file-preview-name text-xs font-semibold text-ink truncate"><?= htmlspecialchars(basename($angle_belakang ?: 'Foto Belakang')) ?></p>
                                            <p class="mt-0.5 text-[10px] text-neutral-400">Kondisi backglass & modul kamera</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-neutral-700 mb-1.5">3. Foto Sisi Bezel & Frame (Kanan/Kiri) <span class="text-red-500">*</span></label>
                                <input type="hidden" name="angle_sisi" value="<?= htmlspecialchars($angle_sisi) ?>" />
                                <div class="theme-file-upload">
                                    <div class="file-input-bar">
                                        <input type="file" name="angle_sisi_file" accept="image/*" class="sr-only file-upload-input" />
                                        <button type="button" class="btn-choose-file">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                            Choose File
                                        </button>
                                        <span class="file-upload-label text-xs text-ink font-semibold truncate flex-1"><?= htmlspecialchars(basename($angle_sisi ?: 'Belum ada file dipilih')) ?></span>
                                    </div>
                                    <div class="file-preview-box mt-2">
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                            <img src="<?= asset(preg_replace('#^assets/#', '', $angle_sisi ?: 'img/AsetProdukBaru/iphone-14-blue.webp')) ?>" alt="Preview Frame" class="h-full w-full object-contain" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="file-preview-name text-xs font-semibold text-ink truncate"><?= htmlspecialchars(basename($angle_sisi ?: 'Foto Bezel')) ?></p>
                                            <p class="mt-0.5 text-[10px] text-neutral-400">Ketegasan sudut & tombol fisik</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-neutral-700 mb-1.5">4. Foto Port Charger & Lubang Speaker <span class="text-red-500">*</span></label>
                                <input type="hidden" name="angle_port" value="<?= htmlspecialchars($angle_port) ?>" />
                                <div class="theme-file-upload">
                                    <div class="file-input-bar">
                                        <input type="file" name="angle_port_file" accept="image/*" class="sr-only file-upload-input" />
                                        <button type="button" class="btn-choose-file">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                            Choose File
                                        </button>
                                        <span class="file-upload-label text-xs text-ink font-semibold truncate flex-1"><?= htmlspecialchars(basename($angle_port ?: 'Belum ada file dipilih')) ?></span>
                                    </div>
                                    <div class="file-preview-box mt-2">
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                            <img src="<?= asset(preg_replace('#^assets/#', '', $angle_port ?: 'img/AsetProdukBaru/iphone-14-blue.webp')) ?>" alt="Preview Port" class="h-full w-full object-contain" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="file-preview-name text-xs font-semibold text-ink truncate"><?= htmlspecialchars(basename($angle_port ?: 'Foto Port')) ?></p>
                                            <p class="mt-0.5 text-[10px] text-neutral-400">Kebersihan port & grill speaker</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1.5">5. Foto Indikator Layar & Battery Health (Opsional)</label>
                            <input type="hidden" name="angle_battery" value="<?= htmlspecialchars($angle_battery) ?>" />
                            <div class="theme-file-upload">
                                <div class="file-input-bar">
                                    <input type="file" name="angle_battery_file" accept="image/*" class="sr-only file-upload-input" />
                                    <button type="button" class="btn-choose-file">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                        Choose File
                                    </button>
                                    <span class="file-upload-label text-xs text-ink font-semibold truncate flex-1"><?= htmlspecialchars(basename($angle_battery ?: 'Belum ada file dipilih')) ?></span>
                                </div>
                                <div class="file-preview-box mt-2">
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                        <img src="<?= asset(preg_replace('#^assets/#', '', $angle_battery ?: 'img/AsetProdukBaru/iphone-14-blue.webp')) ?>" alt="Preview Battery" class="h-full w-full object-contain" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="file-preview-name text-xs font-semibold text-ink truncate"><?= htmlspecialchars(basename($angle_battery ?: 'Foto Battery Health')) ?></p>
                                        <p class="mt-0.5 text-[10px] text-neutral-400">Bukti keaslian sparepart & kesehatan baterai</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="text-xs font-semibold text-neutral-700">Deskripsi Lengkap Unit</label>
                        <textarea name="desc" rows="4" class="mt-1.5 w-full resize-none rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink"><?= htmlspecialchars($targetProduct['desc'] ?? '') ?></textarea>
                    </div>

                    <div class="pt-2 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 border-t border-silver-100">
                        <a href="<?= base_url('views/admin/produk/second.php') ?>" class="inline-flex justify-center rounded-full border border-silver-200 bg-white px-6 py-3 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink">
                            Batal
                        </a>
                        <button type="submit" class="inline-flex justify-center rounded-full bg-ink px-8 py-3 text-xs font-semibold text-white transition hover:bg-neutral-800 shadow-sm cursor-pointer">
                            Perbarui Unit Second
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <!-- Script Custom Select Modern Dropdown & File Upload -->
    <script src="<?= asset('js/components/custom-select.js') ?>?v=<?= time() ?>"></script>
    <script src="<?= asset('js/components/file-upload.js') ?>?v=<?= time() ?>"></script>
    <script src="<?= asset('js/components/custom-select.js') ?>?v=<?= time() ?>"></script>
</body>
</html>

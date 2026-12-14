<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/product-model.php';

require_auth();

$id = $_GET['id'] ?? '';
$targetProduct = get_db_product_by_id($id);

if (!$targetProduct) {
    $products = get_db_products();
    $targetProduct = !empty($products) ? $products[0] : null;
}

if (($targetProduct['condition'] ?? '') === 'Second') {
    header('Location: ' . base_url('views/admin/produk/edit-second.php?id=' . urlencode($targetProduct['id'] ?? '')));
    exit;
}

$page_title = 'Edit Model Produk Baru — Admin NAFA iSTORE';
$admin_page = 'produk_baru';

$categories = [
    'Pro Max Model',
    'Pro Model',
    'Plus Model',
    'Standard / Base Model',
    'SE Series'
];

$colors = $targetProduct['colors'] ?? ['Default'];
$colorImages = $targetProduct['colorImages'] ?? [];
$colorStock = $targetProduct['colorStock'] ?? [];
$storages = $targetProduct['storages'] ?? [['label' => '128GB', 'price' => $targetProduct['price'] ?? 0]];

$specs = $targetProduct['specs'] ?? [];
$spec_display_size = $specs['Ukuran Layar'] ?? ($specs['Layar'] ?? '');
$spec_chipset = $specs['Chipset'] ?? ($specs['Chip'] ?? '');
$spec_camera_rear = $specs['Kamera Belakang'] ?? ($specs['Kamera'] ?? '');
$spec_display_resolution = $specs['Resolusi Layar'] ?? '';
$spec_ram = $specs['RAM'] ?? '';
$spec_camera_front = $specs['Kamera Depan'] ?? '';
$spec_battery_info = $specs['Baterai'] ?? '';
$spec_dimensions_weight = $specs['Dimensi & Berat'] ?? '';
$spec_os_version = $specs['Sistem Operasi'] ?? '';
$spec_connectivity = $specs['Konektivitas'] ?? '';
$spec_water_resistance = $specs['Ketahanan Air & Debu'] ?? ($specs['Ketahanan'] ?? '');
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
    <link rel="stylesheet" href="<?= asset('css/components/file-upload.css') ?>" />
</head>
<body class="admin-shell flex h-screen overflow-hidden bg-silver-100 font-sans text-ink selection:bg-cream">
    <div id="adminSbBackdrop" class="fixed inset-0 z-40 hidden bg-black/40 sm:hidden"></div>
    <?php require_once APP_ROOT . '/views/includes/sidebar-admin.php'; ?>

    <div class="flex flex-1 flex-col overflow-hidden w-full">
        <?php require_once APP_ROOT . '/views/includes/topbar-admin.php'; ?>

        <main class="flex-1 overflow-y-auto p-5 sm:p-8 w-full">
            <div class="admin-content-container w-full space-y-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-2xl font-semibold tracking-tight">Edit Model Produk Baru</h2>
                    <p class="mt-1 text-sm text-neutral-500">Perbarui identitas model, kapasitas, warna, dan spesifikasi teknisnya.</p>
                </div>
                <a href="<?= base_url('views/admin/produk/baru.php') ?>" class="self-start sm:self-auto rounded-full border border-silver-200 bg-white px-4 py-2.5 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink">← Kembali ke Produk Baru</a>
            </div>

            <?php if (!empty($_GET['error'])): ?>
            <div class="flex items-center justify-between rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-2xs">
                <div class="flex items-center gap-2">
                    <svg class="h-4 w-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
                    <span class="font-medium"><?= htmlspecialchars(trim((string)$_GET['error'])) ?></span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-400 hover:text-rose-600 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <?php endif; ?>

            <form action="<?= base_url('controllers/ProductController.php?action=update_baru&id=' . urlencode($targetProduct['id'])) ?>" method="POST" enctype="multipart/form-data" class="space-y-5">
                <?= csrf_field() ?>
                <input type="hidden" name="condition" value="Baru" />

                <section class="rounded-2xl border border-silver-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-5">
                        <h3 class="font-semibold">Informasi Model</h3>
                        <p class="mt-1 text-xs text-neutral-500">Nama, kategori, dan foto utama model.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-xs font-medium text-neutral-600">Nama Model <span class="text-red-500">*</span></label>
                            <input name="name" required type="text" value="<?= htmlspecialchars($targetProduct['name'] ?? '') ?>" placeholder="iPhone 18 Pro Max" class="mt-2 w-full rounded-xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-ink" />
                        </div>
                        <div>
                            <label class="text-xs font-medium text-neutral-600">Kategori <span class="text-red-500">*</span></label>
                            <select name="cat" required class="mt-2 w-full rounded-xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-ink">
                                <?php $selectedCat = get_model_category_type($targetProduct); ?>
                                <?php foreach ($categories as $c): ?>
                                <option value="<?= htmlspecialchars($c) ?>" <?= $selectedCat === $c ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="text-xs font-medium text-neutral-600">Link Tokopedia <span class="text-xs text-neutral-400 font-normal">(Opsional)</span></label>
                            <input name="tokopedia_url" type="url" value="<?= htmlspecialchars($targetProduct['tokopedia_url'] ?? (!empty($targetProduct['tokopedia']) && !str_contains($targetProduct['tokopedia'], 'nafaistore') ? $targetProduct['tokopedia'] : ($targetProduct['tokopedia_url'] ?? ''))) ?>" placeholder="https://www.tokopedia.com/nafaistore/..." class="mt-2 w-full rounded-xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-ink" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-neutral-700 mb-1.5">Foto Thumbnail Utama <span class="text-red-500">*</span></label>
                            <input type="hidden" name="existing_thumbnail_image" value="<?= htmlspecialchars($targetProduct['img'] ?? '') ?>" />
                            <div class="theme-file-upload">
                                <div class="file-input-bar">
                                    <input type="file" name="thumbnail_file" accept="image/*" class="sr-only file-upload-input" />
                                    <button type="button" class="btn-choose-file">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                        Choose File
                                    </button>
                                    <span class="file-upload-label text-xs <?= !empty($targetProduct['img']) ? 'text-ink font-semibold' : 'text-neutral-500 font-medium' ?> truncate flex-1"><?= htmlspecialchars(basename($targetProduct['img'] ?? 'Belum ada file dipilih')) ?></span>
                                </div>
                                <div class="file-preview-box <?= empty($targetProduct['img']) ? 'hidden' : '' ?> mt-2.5">
                                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                        <img src="<?= asset(preg_replace('#^assets/#', '', $targetProduct['img'] ?? '')) ?>" alt="Preview Thumbnail" class="h-full w-full object-contain" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="file-preview-name text-xs font-semibold text-ink truncate"><?= htmlspecialchars(basename($targetProduct['img'] ?? 'Foto Utama')) ?></p>
                                        <p class="mt-0.5 text-[11px] text-neutral-400">Pratinjau foto unit saat ini</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-silver-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h3 class="font-semibold">Kapasitas & Harga</h3>
                            <p class="mt-1 text-xs text-neutral-500">Tambahkan satu baris untuk setiap kapasitas yang dijual.</p>
                        </div>
                        <button type="button" id="addStorage" class="rounded-full border border-silver-200 px-4 py-2 text-xs font-semibold hover:border-ink cursor-pointer">+ Tambah kapasitas</button>
                    </div>
                    <div id="storageRows" class="space-y-3">
                        <?php foreach ($storages as $storage): ?>
                        <div class="storage-row grid grid-cols-1 items-end gap-3 rounded-xl border border-silver-200 bg-silver-100/40 p-3 sm:grid-cols-[1fr_1fr_auto]">
                            <label class="text-xs font-medium text-neutral-600">
                                Kapasitas <span class="text-red-500">*</span>
                                <input name="storage_labels[]" required type="text" value="<?= htmlspecialchars($storage['label'] ?? '') ?>" placeholder="128GB" class="mt-2 w-full rounded-lg border border-silver-200 px-3 py-2.5 text-sm" />
                            </label>
                            <label class="text-xs font-medium text-neutral-600">
                                Harga per kapasitas (Rp) <span class="text-red-500">*</span>
                                <input name="storage_prices[]" required type="number" min="1" value="<?= (int)($storage['price'] ?? 0) ?>" placeholder="21999000" class="mt-2 w-full rounded-lg border border-silver-200 px-3 py-2.5 text-sm" />
                            </label>
                            <button type="button" class="remove-row <?= count($storages) === 1 ? 'hidden' : '' ?> rounded-lg px-3 py-2.5 text-sm text-neutral-400 hover:bg-red-50 hover:text-red-600" aria-label="Hapus kapasitas">Hapus</button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="rounded-2xl border border-silver-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h3 class="font-semibold">Varian Warna Model</h3>
                            <p class="mt-1 text-xs text-neutral-500">Unggah foto unit untuk masing-masing warna varian.</p>
                        </div>
                        <button type="button" id="addColor" class="rounded-full border border-silver-200 px-4 py-2 text-xs font-semibold hover:border-ink cursor-pointer">+ Tambah warna</button>
                    </div>
                    <div id="colorRows" class="space-y-3">
                        <?php foreach ($colors as $colName): 
                            $colImg = $colorImages[$colName] ?? ($targetProduct['img'] ?? '');
                            $stock = $colorStock[$colName] ?? 0;
                        ?>
                        <div class="color-row grid grid-cols-1 items-start gap-3 rounded-xl border border-silver-200 bg-silver-100/40 p-3 sm:grid-cols-[1fr_2fr_auto]">
                            <input type="hidden" name="color_stocks[]" value="<?= (int)$stock ?>" />
                            <div>
                                <label class="block text-xs font-medium text-neutral-600">Nama warna <span class="text-red-500">*</span></label>
                                <input name="colors[]" required type="text" value="<?= htmlspecialchars($colName) ?>" placeholder="Deep Crimson" class="mt-1.5 w-full rounded-xl border border-silver-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-ink" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-neutral-600">Foto Varian Warna</label>
                                <input type="hidden" name="existing_color_images[]" value="<?= htmlspecialchars($colImg) ?>" />
                                <div class="theme-file-upload mt-1.5">
                                    <div class="file-input-bar">
                                        <input type="file" name="color_files[]" accept="image/*" class="sr-only file-upload-input" />
                                        <button type="button" class="btn-choose-file">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                            Choose File
                                        </button>
                                        <span class="file-upload-label text-xs <?= !empty($colImg) ? 'text-ink font-semibold' : 'text-neutral-500 font-medium' ?> truncate flex-1"><?= htmlspecialchars(basename($colImg ?: 'Belum ada file dipilih')) ?></span>
                                    </div>
                                    <div class="file-preview-box <?= empty($colImg) ? 'hidden' : '' ?> mt-2">
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                            <img src="<?= asset(preg_replace('#^assets/#', '', $colImg)) ?>" alt="Preview Warna" class="h-full w-full object-contain" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="file-preview-name text-xs font-semibold text-ink truncate"><?= htmlspecialchars(basename($colImg ?: 'Foto Warna')) ?></p>
                                            <p class="mt-0.5 text-[10px] text-neutral-400">Pratinjau foto varian warna saat ini</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="remove-row <?= count($colors) === 1 ? 'hidden' : '' ?> sm:mt-5 rounded-lg px-3 py-2.5 text-sm text-neutral-400 hover:bg-red-50 hover:text-red-600" aria-label="Hapus warna">Hapus</button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="rounded-2xl border border-silver-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-5">
                        <h3 class="font-semibold">Spesifikasi Teknis</h3>
                        <p class="mt-1 text-xs text-neutral-500">Spesifikasi inti wajib diisi. Detail lainnya dapat dilengkapi jika tersedia.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <label class="text-xs font-medium text-neutral-600">
                            Ukuran & jenis layar <span class="text-red-500">*</span>
                            <input name="spec_display_size" required type="text" value="<?= htmlspecialchars($spec_display_size) ?>" placeholder="6.9 inch Super Retina XDR OLED" class="mt-2 w-full rounded-xl border border-silver-200 px-4 py-3 text-sm" />
                        </label>
                        <label class="text-xs font-medium text-neutral-600">
                            Chipset <span class="text-red-500">*</span>
                            <input name="spec_chipset" required type="text" value="<?= htmlspecialchars($spec_chipset) ?>" placeholder="Apple A19 Pro" class="mt-2 w-full rounded-xl border border-silver-200 px-4 py-3 text-sm" />
                        </label>
                        <label class="text-xs font-medium text-neutral-600 sm:col-span-2">
                            Kamera belakang <span class="text-red-500">*</span>
                            <input name="spec_camera_rear" required type="text" value="<?= htmlspecialchars($spec_camera_rear) ?>" placeholder="48MP Main + 48MP Ultra Wide + 12MP Telephoto" class="mt-2 w-full rounded-xl border border-silver-200 px-4 py-3 text-sm" />
                        </label>
                        <label class="text-xs font-medium text-neutral-600">
                            Resolusi layar
                            <input name="spec_display_resolution" type="text" value="<?= htmlspecialchars($spec_display_resolution) ?>" placeholder="2868 × 1320 px, 120Hz ProMotion" class="mt-2 w-full rounded-xl border border-silver-200 px-4 py-3 text-sm" />
                        </label>
                        <label class="text-xs font-medium text-neutral-600">
                            RAM
                            <input name="spec_ram" type="text" value="<?= htmlspecialchars($spec_ram) ?>" placeholder="8GB" class="mt-2 w-full rounded-xl border border-silver-200 px-4 py-3 text-sm" />
                        </label>
                        <label class="text-xs font-medium text-neutral-600">
                            Kamera depan
                            <input name="spec_camera_front" type="text" value="<?= htmlspecialchars($spec_camera_front) ?>" placeholder="12MP TrueDepth" class="mt-2 w-full rounded-xl border border-silver-200 px-4 py-3 text-sm" />
                        </label>
                        <label class="text-xs font-medium text-neutral-600">
                            Informasi baterai
                            <input name="spec_battery_info" type="text" value="<?= htmlspecialchars($spec_battery_info) ?>" placeholder="Pemutaran video hingga 33 jam" class="mt-2 w-full rounded-xl border border-silver-200 px-4 py-3 text-sm" />
                        </label>
                        <label class="text-xs font-medium text-neutral-600">
                            Dimensi & berat
                            <input name="spec_dimensions_weight" type="text" value="<?= htmlspecialchars($spec_dimensions_weight) ?>" placeholder="163 × 77.6 × 8.25 mm, 227g" class="mt-2 w-full rounded-xl border border-silver-200 px-4 py-3 text-sm" />
                        </label>
                        <label class="text-xs font-medium text-neutral-600">
                            Versi iOS
                            <input name="spec_os_version" type="text" value="<?= htmlspecialchars($spec_os_version) ?>" placeholder="iOS 19" class="mt-2 w-full rounded-xl border border-silver-200 px-4 py-3 text-sm" />
                        </label>
                        <label class="text-xs font-medium text-neutral-600">
                            Konektivitas
                            <input name="spec_connectivity" type="text" value="<?= htmlspecialchars($spec_connectivity) ?>" placeholder="5G, Wi-Fi 7, Bluetooth, USB-C" class="mt-2 w-full rounded-xl border border-silver-200 px-4 py-3 text-sm" />
                        </label>
                        <label class="text-xs font-medium text-neutral-600">
                            Ketahanan air/debu
                            <input name="spec_water_resistance" type="text" value="<?= htmlspecialchars($spec_water_resistance) ?>" placeholder="IP68" class="mt-2 w-full rounded-xl border border-silver-200 px-4 py-3 text-sm" />
                        </label>
                    </div>
                    <label class="mt-4 block text-xs font-medium text-neutral-600">
                        Deskripsi publik (opsional)
                        <textarea name="desc" rows="4" placeholder="Deskripsi produk untuk halaman publik" class="mt-2 w-full rounded-xl border border-silver-200 px-4 py-3 text-sm"><?= htmlspecialchars($targetProduct['desc'] ?? '') ?></textarea>
                    </label>
                </section>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pb-6">
                    <a href="<?= base_url('views/admin/produk/baru.php') ?>" class="inline-flex justify-center rounded-full border border-silver-200 bg-white px-5 py-3 text-sm font-semibold text-neutral-600 hover:border-ink hover:text-ink">Batal</a>
                    <button type="submit" class="inline-flex justify-center rounded-full bg-ink px-6 py-3 text-sm font-semibold text-white transition hover:bg-neutral-800 cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
            </div>
        </main>
    </div>

    <script>
        const storageRows = document.getElementById('storageRows');
        const colorRows = document.getElementById('colorRows');

        function refreshRemoveButtons(container) {
            const rows = [...container.children];
            rows.forEach(row => {
                const btn = row.querySelector('.remove-row');
                if (btn) btn.classList.toggle('hidden', rows.length === 1);
            });
        }

        document.getElementById('addStorage').addEventListener('click', () => {
            const row = storageRows.firstElementChild.cloneNode(true);
            row.querySelectorAll('input').forEach(input => { 
                input.value = ''; 
                input.removeAttribute('required'); 
                input.required = true; 
            });
            storageRows.appendChild(row);
            refreshRemoveButtons(storageRows);
        });

        document.getElementById('addColor').addEventListener('click', () => {
            const row = colorRows.firstElementChild.cloneNode(true);
            row.querySelectorAll('input').forEach(input => { 
                input.value = ''; 
                if (input.type === 'file') input.files = null;
            });
            row.querySelectorAll('input[name="existing_color_images[]"]').forEach(input => {
                input.value = '';
            });
            row.querySelectorAll('input[name="color_stocks[]"]').forEach(input => {
                input.value = '0';
            });
            const prevBox = row.querySelector('.file-preview-box');
            if (prevBox) prevBox.classList.add('hidden');
            const lbl = row.querySelector('.file-upload-label');
            if (lbl) {
                lbl.textContent = 'Belum ada file dipilih';
                lbl.classList.remove('text-ink', 'font-semibold');
                lbl.classList.add('text-neutral-500', 'font-medium');
            }
            row.querySelector('.theme-file-upload')?.removeAttribute('data-initialized');
            colorRows.appendChild(row);
            refreshRemoveButtons(colorRows);
            if (window.initThemeFileUpload) window.initThemeFileUpload(row);
        });

        document.addEventListener('click', event => {
            const button = event.target.closest('.remove-row');
            if (!button) return;
            const row = button.closest('.storage-row, .color-row');
            const container = row.parentElement;
            if (container.children.length > 1) row.remove();
            refreshRemoveButtons(container);
        });
    </script>
    <script src="<?= asset('js/components/custom-select.js') ?>?v=<?= time() ?>"></script>
    <script src="<?= asset('js/components/file-upload.js') ?>?v=<?= time() ?>"></script>
</body>
</html>

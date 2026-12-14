<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';

require_auth();

$page_title = 'Tambah iPhone Second Original — Admin NAFA iSTORE';
$admin_page = 'produk_second';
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
                        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Tambah iPhone Second Original</h1>
                        <p class="mt-1 text-sm text-neutral-500">Unggah foto dokumentasi fisik dan rincian ketersediaan unit second.</p>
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
                <form action="<?= base_url('controllers/ProductController.php?action=create_second') ?>" method="POST" enctype="multipart/form-data" class="w-full rounded-3xl border border-silver-200 bg-white p-6 sm:p-8 shadow-sm space-y-6">
                    <?= csrf_field() ?>
                    <input type="hidden" name="condition" value="Second" />

                    <div>
                        <label class="text-xs font-semibold text-neutral-700">Nama Unit iPhone Second <span class="text-red-500">*</span></label>
                        <input type="text" name="name" required placeholder="Contoh: iPhone 14 Plus 128GB Blue" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-xs font-semibold text-neutral-700">Kategori <span class="text-red-500">*</span></label>
                            <select name="cat" required class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-ink">
                                <option value="Pro Max Model">Pro Max Model</option>
                                <option value="Pro Model">Pro Model</option>
                                <option value="Plus Model">Plus Model</option>
                                <option value="Standard / Base Model">Standard / Base Model</option>
                                <option value="SE Series">SE Series</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-neutral-700">Harga Jual Unit (Rp) <span class="text-red-500">*</span></label>
                            <input type="number" name="price" required placeholder="9499000" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-xs font-semibold text-neutral-700">Kapasitas (Storage) <span class="text-red-500">*</span></label>
                            <input type="text" name="storage" required placeholder="Contoh: 128GB" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-neutral-700">Warna (Color) <span class="text-red-500">*</span></label>
                            <input type="text" name="color_name" required placeholder="Contoh: Blue" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        </div>
                    </div>

                    <!-- ══════════ PARAMETER KONDISI FISIK SECOND ══════════ -->
                    <div class="rounded-2xl border border-silver-200 bg-cream/30 p-5 space-y-4">
                        <h3 class="text-sm font-bold text-ink">Parameter Inspeksi Fisik</h3>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label class="text-xs font-semibold text-neutral-700">Kondisi Fisik <span class="text-red-500">*</span></label>
                                <input type="text" name="kondisi" required placeholder="Contoh: 99%" value="99%" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-ink" />
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-neutral-700">Battery Health (BH) <span class="text-red-500">*</span></label>
                                <input type="text" name="battery_health" required placeholder="Contoh: 92%" value="92%" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-ink" />
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-neutral-700">Kelengkapan Unit <span class="text-red-500">*</span></label>
                                <input type="text" name="kelengkapan" required placeholder="Contoh: Fullset Box + Cable" value="Fullset Box + Cable" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-ink" />
                            </div>
                        </div>
                    </div>

                    <!-- ══════════ SEKSI MULTI-IMAGE BY ANGLE (DOKUMENTASI SUDUT FISIK) ══════════ -->
                    <div class="rounded-2xl border border-silver-200 bg-silver-100/40 p-5 space-y-4">
                        <div>
                            <h3 class="text-sm font-bold text-ink">Dokumentasi Multi-Angle (Foto dari Berbagai Sudut)</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">Berbeda dari unit baru yang fotonya per varian warna, unit second memerlukan foto fisik dari setiap angle untuk transparansi pembeli.</p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-semibold text-neutral-700 mb-1.5">1. Foto Tampak Depan (Layar) <span class="text-red-500">*</span></label>
                                <input type="hidden" name="angle_depan" value="assets/img/AsetProdukBaru/iphone-14-blue.webp" />
                                <div class="theme-file-upload">
                                    <div class="file-input-bar">
                                        <input type="file" name="angle_depan_file" accept="image/*" class="sr-only file-upload-input" />
                                        <button type="button" class="btn-choose-file">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                            Choose File
                                        </button>
                                        <span class="file-upload-label text-xs text-neutral-500 truncate flex-1 font-medium">Belum ada file dipilih</span>
                                    </div>
                                    <div class="file-preview-box hidden mt-2">
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                            <img src="" alt="Preview Depan" class="h-full w-full object-contain" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="file-preview-name text-xs font-semibold text-ink truncate">Nama file</p>
                                            <p class="mt-0.5 text-[10px] text-neutral-400">Tampilan layar & Dynamic Island</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-neutral-700 mb-1.5">2. Foto Tampak Belakang (Bodi & Kamera) <span class="text-red-500">*</span></label>
                                <input type="hidden" name="angle_belakang" value="assets/img/AsetProdukBaru/iphone-14-blue.webp" />
                                <div class="theme-file-upload">
                                    <div class="file-input-bar">
                                        <input type="file" name="angle_belakang_file" accept="image/*" class="sr-only file-upload-input" />
                                        <button type="button" class="btn-choose-file">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                            Choose File
                                        </button>
                                        <span class="file-upload-label text-xs text-neutral-500 truncate flex-1 font-medium">Belum ada file dipilih</span>
                                    </div>
                                    <div class="file-preview-box hidden mt-2">
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                            <img src="" alt="Preview Belakang" class="h-full w-full object-contain" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="file-preview-name text-xs font-semibold text-ink truncate">Nama file</p>
                                            <p class="mt-0.5 text-[10px] text-neutral-400">Kondisi backglass & modul kamera</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-neutral-700 mb-1.5">3. Foto Sisi Bezel & Frame (Kanan/Kiri) <span class="text-red-500">*</span></label>
                                <input type="hidden" name="angle_sisi" value="assets/img/AsetProdukBaru/iphone-14-blue.webp" />
                                <div class="theme-file-upload">
                                    <div class="file-input-bar">
                                        <input type="file" name="angle_sisi_file" accept="image/*" class="sr-only file-upload-input" />
                                        <button type="button" class="btn-choose-file">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                            Choose File
                                        </button>
                                        <span class="file-upload-label text-xs text-neutral-500 truncate flex-1 font-medium">Belum ada file dipilih</span>
                                    </div>
                                    <div class="file-preview-box hidden mt-2">
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                            <img src="" alt="Preview Frame" class="h-full w-full object-contain" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="file-preview-name text-xs font-semibold text-ink truncate">Nama file</p>
                                            <p class="mt-0.5 text-[10px] text-neutral-400">Ketegasan sudut & tombol fisik</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-neutral-700 mb-1.5">4. Foto Port Charger & Lubang Speaker <span class="text-red-500">*</span></label>
                                <input type="hidden" name="angle_port" value="assets/img/AsetProdukBaru/iphone-14-blue.webp" />
                                <div class="theme-file-upload">
                                    <div class="file-input-bar">
                                        <input type="file" name="angle_port_file" accept="image/*" class="sr-only file-upload-input" />
                                        <button type="button" class="btn-choose-file">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                            Choose File
                                        </button>
                                        <span class="file-upload-label text-xs text-neutral-500 truncate flex-1 font-medium">Belum ada file dipilih</span>
                                    </div>
                                    <div class="file-preview-box hidden mt-2">
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                            <img src="" alt="Preview Port" class="h-full w-full object-contain" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="file-preview-name text-xs font-semibold text-ink truncate">Nama file</p>
                                            <p class="mt-0.5 text-[10px] text-neutral-400">Kebersihan port & grill speaker</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1.5">5. Foto Indikator Layar & Battery Health (Opsional)</label>
                            <input type="hidden" name="angle_battery" value="assets/img/AsetProdukBaru/iphone-14-blue.webp" />
                            <div class="theme-file-upload">
                                <div class="file-input-bar">
                                    <input type="file" name="angle_battery_file" accept="image/*" class="sr-only file-upload-input" />
                                    <button type="button" class="btn-choose-file">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                        Choose File
                                    </button>
                                    <span class="file-upload-label text-xs text-neutral-500 truncate flex-1 font-medium">Belum ada file dipilih</span>
                                </div>
                                <div class="file-preview-box hidden mt-2">
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                        <img src="" alt="Preview Battery" class="h-full w-full object-contain" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="file-preview-name text-xs font-semibold text-ink truncate">Nama file</p>
                                        <p class="mt-0.5 text-[10px] text-neutral-400">Bukti keaslian sparepart & kesehatan baterai</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="text-xs font-semibold text-neutral-700">Deskripsi Riwayat & Catatan Fisik</label>
                        <textarea name="desc" rows="4" placeholder="Riwayat pemakaian, garansi toko 14 hari, kondisi fungsional (Face ID, TrueTone, Speaker)..." class="mt-1.5 w-full resize-none rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink"></textarea>
                    </div>

                    <div class="pt-2 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 border-t border-silver-100">
                        <a href="<?= base_url('views/admin/produk/second.php') ?>" class="inline-flex justify-center rounded-full border border-silver-200 bg-white px-6 py-3 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink">
                            Batal
                        </a>
                        <button type="submit" class="inline-flex justify-center rounded-full bg-ink px-8 py-3 text-xs font-semibold text-white transition hover:bg-neutral-800 shadow-sm cursor-pointer">
                            Simpan Unit Second
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <!-- Script Custom Select Modern Dropdown & File Upload -->
    <script src="<?= asset('js/components/custom-select.js') ?>?v=<?= time() ?>"></script>
    <script src="<?= asset('js/components/file-upload.js') ?>?v=<?= time() ?>"></script>
</body>
</html>

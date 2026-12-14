<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/product-model.php';
require_auth();

$page_title = 'Produk Baru — Admin NAFA iSTORE';
$admin_page = 'produk_baru';
$all_products = get_db_products();
$products_baru = array_values(array_filter($all_products, static fn($product) => ($product['condition'] ?? 'Baru') === 'Baru'));
$total_models = count($products_baru);
$total_units = 0;
foreach ($products_baru as $product) {
    $stockMap = $product['variantStock'] ?? [];
    if ($stockMap) {
        $total_units += array_sum($stockMap);
    } else {
        $colorStock = $product['colorStock'] ?? [];
        $total_units += $colorStock ? array_sum($colorStock) : 0;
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
            <?php if (!empty($_GET['msg'])): ?>
                <div class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <span><?= ($_GET['msg'] ?? '') === 'created' ? 'Model baru berhasil ditambahkan.' : (($_GET['msg'] ?? '') === 'deleted' ? 'Model produk berhasil dihapus.' : 'Perubahan berhasil disimpan.') ?></span>
                    <a href="<?= base_url('views/admin/produk/baru.php') ?>" class="ml-4 text-emerald-700" aria-label="Tutup">×</a>
                </div>
            <?php endif; ?>

            <?php if (!empty($_GET['error'])): ?>
                <div id="productDeleteErrorBanner" class="flex items-center justify-between rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                    <span>⚠️ <?= htmlspecialchars($_GET['error']) ?></span>
                    <a href="<?= base_url('views/admin/produk/baru.php') ?>" class="ml-4 text-red-600" aria-label="Tutup">×</a>
                </div>
            <?php endif; ?>

            <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <h2 class="text-2xl font-semibold tracking-tight sm:text-3xl">Katalog Produk Baru</h2>
                    <p class="mt-1 text-sm text-neutral-500">Kelola model iPhone baru dan varian stoknya.</p>
                </div>
                <a href="<?= base_url('views/admin/produk/tambah-baru.php') ?>" class="inline-flex items-center justify-center gap-2 rounded-full bg-ink px-5 py-3 text-sm font-semibold text-white transition hover:bg-neutral-800">
                    <span class="text-lg leading-none">+</span> Tambah Model Baru
                </a>
            </section>

            <section class="grid grid-cols-2 gap-3 sm:gap-4">
                <article class="rounded-2xl border border-silver-200 bg-white p-4 sm:p-5 shadow-sm">
                    <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-neutral-400">Total Model Baru</p>
                    <p class="mt-2 sm:mt-3 text-xl sm:text-2xl font-semibold tracking-tight"><?= number_format($total_models) ?> <span class="text-xs sm:text-sm font-medium text-neutral-500">model</span></p>
                </article>
                <article class="rounded-2xl border border-silver-200 bg-white p-4 sm:p-5 shadow-sm">
                    <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-neutral-400">Total Stok</p>
                    <p class="mt-2 sm:mt-3 text-xl sm:text-2xl font-semibold tracking-tight"><?= number_format($total_units) ?> <span class="text-xs sm:text-sm font-medium text-neutral-500">unit</span></p>
                </article>
            </section>

            <section class="rounded-2xl border border-silver-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-col gap-4 border-b border-silver-200 pb-5 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h3 class="text-base font-semibold">Daftar Model</h3>
                        <p class="mt-1 text-sm text-neutral-500">Pilih model untuk melihat kapasitas, warna, harga, dan stok.</p>
                    </div>
                    <label class="relative block w-full lg:w-72">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                        <input id="modelSearchInput" type="search" placeholder="Cari model iPhone" class="w-full rounded-full border border-silver-200 bg-silver-100 py-2.5 pl-10 pr-4 text-sm outline-none focus:border-ink focus:bg-white" />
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

                <div id="modelCardsGrid" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <?php foreach ($products_baru as $product):
                        $productImage = ltrim((string)($product['img'] ?? ''), '/');
                        $productImage = preg_replace('#^assets/#', '', $productImage);
                        $storages = $product['storages'] ?? [['label' => '128GB', 'price' => $product['price'] ?? 0]];
                        $prices = array_map(static fn($variant) => (int)($variant['price'] ?? 0), $storages);
                        $priceMin = $prices ? min($prices) : (int)($product['price'] ?? 0);
                        $priceMax = $prices ? max($prices) : $priceMin;
                        $stockTotal = 0;
                        if (!empty($product['variantStock'])) $stockTotal = array_sum($product['variantStock']);
                        elseif (!empty($product['colorStock'])) $stockTotal = array_sum($product['colorStock']);
                    ?>
                    <article class="model-card flex min-w-0 flex-col overflow-hidden rounded-2xl border border-silver-200 bg-white transition hover:border-silver-300 hover:shadow-md" data-name="<?= htmlspecialchars(mb_strtolower($product['name'])) ?>" data-cat="<?= htmlspecialchars(get_model_category_type($product)) ?>">
                        <a href="<?= base_url('views/admin/produk/varian-baru.php?id=' . rawurlencode($product['id'])) ?>" class="relative block w-full aspect-[4/5] overflow-hidden bg-gradient-to-b from-silver-100 to-white p-6 flex items-center justify-center">
                            <img src="<?= asset($productImage) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="h-full w-full object-contain object-center transition duration-300 hover:scale-105" loading="lazy" />
                        </a>
                        <div class="flex flex-1 flex-col p-5">
                            <h4 class="text-base font-semibold tracking-tight"><?= htmlspecialchars($product['name']) ?></h4>
                            <p class="mt-1 text-xs text-neutral-500"><?= format_rupiah($priceMin) ?><?= $priceMax > $priceMin ? ' – ' . format_rupiah($priceMax) : '' ?></p>
                            <div class="mt-4 flex items-center justify-between border-t border-silver-200 pt-4 text-xs">
                                <span class="text-neutral-500">Total stok</span>
                                <span class="font-semibold text-ink"><?= number_format($stockTotal) ?> unit</span>
                            </div>
                            <div class="mt-4 flex items-center gap-2">
                                <a href="<?= base_url('views/admin/produk/varian-baru.php?id=' . rawurlencode($product['id'])) ?>" class="flex-1 rounded-full bg-ink px-3 py-2.5 text-center text-xs font-semibold text-white transition hover:bg-neutral-800">Kelola Varian</a>
                                <a href="<?= base_url('views/admin/produk/edit.php?id=' . rawurlencode($product['id'])) ?>" aria-label="Edit model <?= htmlspecialchars($product['name']) ?>" title="Edit model" class="grid h-10 w-10 place-items-center rounded-full border border-silver-200 text-neutral-600 transition hover:border-ink hover:text-ink"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m14 5 5 5M4 20l4.5-1 10.8-10.8a2.1 2.1 0 0 0-3-3L5.5 16 4 20Z"/></svg></a>
                                <form method="post" action="<?= base_url('controllers/ProductController.php?action=hapus') ?>" class="delete-model-form" data-model-name="<?= htmlspecialchars($product['name']) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= htmlspecialchars($product['id']) ?>"><button type="button" aria-label="Hapus model <?= htmlspecialchars($product['name']) ?>" title="Hapus model" class="btn-delete-model grid h-10 w-10 place-items-center rounded-full border border-silver-200 text-neutral-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600 cursor-pointer"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3"/></svg></button></form>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
                <p id="emptyModels" class="hidden py-12 text-center text-sm text-neutral-500">Tidak ada model yang cocok dengan pencarian.</p>
            </section>
            </div>
        </main>
    </div>

    <!-- Modal Konfirmasi Hapus Model -->
    <div id="modalDeleteConfirm" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
        <div id="backdropDeleteConfirm" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <div class="relative w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3"/></svg>
            </div>
            <h3 id="deleteModalTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Hapus Model Produk?</h3>
            <p id="deleteModalDesc" class="mt-2 text-center text-sm font-normal leading-relaxed text-neutral-500">
                Model ini beserta seluruh variannya akan dihapus dari katalog.
            </p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" id="btnCancelDelete" class="rounded-full border border-silver-300 bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95">
                    Batal
                </button>
                <button type="button" id="btnConfirmDelete" class="inline-flex items-center justify-center rounded-full bg-red-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700 disabled:opacity-50 active:scale-95">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>

    <script>
        let pendingDeleteForm = null;
        const modalDeleteConfirm = document.getElementById('modalDeleteConfirm');
        const backdropDeleteConfirm = document.getElementById('backdropDeleteConfirm');
        const deleteModalDesc = document.getElementById('deleteModalDesc');
        const btnCancelDelete = document.getElementById('btnCancelDelete');
        const btnConfirmDelete = document.getElementById('btnConfirmDelete');

        function openDeleteModal(formEl) {
            if (!modalDeleteConfirm || !formEl) return;
            pendingDeleteForm = formEl;
            const modelName = formEl.dataset.modelName || 'ini';
            if (deleteModalDesc) {
                deleteModalDesc.textContent = `Model ${modelName} beserta seluruh variannya akan dihapus dari katalog.`;
            }
            modalDeleteConfirm.classList.remove('hidden');
            modalDeleteConfirm.classList.add('flex');
        }

        function closeDeleteModal() {
            if (!modalDeleteConfirm) return;
            modalDeleteConfirm.classList.add('hidden');
            modalDeleteConfirm.classList.remove('flex');
            pendingDeleteForm = null;
        }

        document.querySelectorAll('.btn-delete-model').forEach(btn => {
            btn.addEventListener('click', () => {
                const formEl = btn.closest('.delete-model-form');
                openDeleteModal(formEl);
            });
        });

        if (btnCancelDelete) btnCancelDelete.addEventListener('click', closeDeleteModal);
        if (backdropDeleteConfirm) backdropDeleteConfirm.addEventListener('click', closeDeleteModal);
        if (btnConfirmDelete) {
            btnConfirmDelete.addEventListener('click', () => {
                if (pendingDeleteForm) {
                    btnConfirmDelete.disabled = true;
                    btnConfirmDelete.textContent = 'Menghapus...';
                    pendingDeleteForm.submit();
                }
            });
        }
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && modalDeleteConfirm && !modalDeleteConfirm.classList.contains('hidden')) {
                closeDeleteModal();
            }
        });
        let selectedCategory = 'all';
        const search = document.getElementById('modelSearchInput');
        function applyModelFilters() {
            const query = search.value.trim().toLocaleLowerCase('id');
            let visible = 0;
            document.querySelectorAll('.model-card').forEach(card => {
                const match = (!query || card.dataset.name.includes(query)) && (selectedCategory === 'all' || card.dataset.cat === selectedCategory);
                card.classList.toggle('hidden', !match);
                if (match) visible++;
            });
            document.getElementById('emptyModels').classList.toggle('hidden', visible > 0);
        }
        search.addEventListener('input', applyModelFilters);
        document.querySelectorAll('.cat-pill').forEach(button => button.addEventListener('click', () => {
            selectedCategory = button.dataset.cat;
            document.querySelectorAll('.cat-pill').forEach(item => item.className = 'cat-pill rounded-full bg-silver-100 px-4 py-2 text-xs font-medium text-neutral-600 hover:text-ink');
            button.className = 'cat-pill rounded-full bg-ink px-4 py-2 text-xs font-semibold text-white';
            applyModelFilters();
        }));
    </script>
</body>
</html>

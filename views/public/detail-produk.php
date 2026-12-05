<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/product-model.php';

$reqId = $_GET['id'] ?? '';
$targetProduct = null;
if ($reqId !== '') {
    $targetProduct = get_db_product_by_id($reqId);
}
$tokpedUrl = trim((string)($targetProduct['tokopedia_url'] ?? ($targetProduct['tokopedia'] ?? '')));

$page_title = $targetProduct ? ($targetProduct['name'] . ' — NAFA iSTORE') : 'Detail iPhone — NAFA iSTORE';
$current_page = 'katalog';
require_once APP_ROOT . '/views/includes/header.php';
require_once APP_ROOT . '/views/includes/navbar.php';
?>

  <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <!-- Breadcrumb -->
    <nav class="flex items-center text-xs text-neutral-400">
      <a href="<?= base_url('index.php') ?>" class="hover:text-ink">Beranda</a>
      <span class="mx-2">/</span>
      <a href="<?= base_url('index.php?page=katalog') ?>" class="hover:text-ink">Katalog</a>
      <span class="mx-2">/</span>
      <span class="text-ink" id="bcName">...</span>
    </nav>

    <!-- Empty state kalau id tidak valid -->
    <div id="notFound" class="hidden py-32 text-center">
      <p class="text-4xl">📵</p>
      <h1 class="mt-4 text-xl font-semibold">Produk tidak ditemukan</h1>
      <a href="<?= base_url('index.php?page=katalog') ?>" class="mt-6 inline-block rounded-full bg-ink px-8 py-3.5 text-sm font-semibold text-white">Kembali ke Katalog</a>
    </div>

    <div id="productWrap" class="mt-8 grid gap-12 lg:grid-cols-2 lg:gap-16">
      <!-- Galeri -->
      <div class="min-w-0">
        <div class="product-stage product-stage-halo relative overflow-hidden rounded-4xl border border-silver-200">
          <img id="mainImage" src="" alt="" class="relative z-[1] aspect-square w-full object-contain p-6 sm:p-8 transition duration-300" />
        </div>
        <!-- Galeri Slider Thumbnail 1 Baris dengan Tombol Panah -->
        <div class="relative mt-4 flex items-center gap-2">
          <!-- Tombol Prev -->
          <button
            id="thumbPrevBtn"
            type="button"
            onclick="scrollThumbs(-1)"
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-silver-200 bg-white text-ink shadow-2xs transition hover:border-ink hover:bg-neutral-900 hover:text-white active:scale-95 disabled:pointer-events-none disabled:opacity-20"
            aria-label="Foto Sebelumnya"
          >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
          </button>

          <!-- Strip Thumbnail (1 Baris Horisontal) -->
          <div id="thumbs" class="flex flex-1 items-center gap-3 overflow-x-auto py-1 scroll-smooth no-scrollbar"></div>

          <!-- Tombol Next -->
          <button
            id="thumbNextBtn"
            type="button"
            onclick="scrollThumbs(1)"
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-silver-200 bg-white text-ink shadow-2xs transition hover:border-ink hover:bg-neutral-900 hover:text-white active:scale-95 disabled:pointer-events-none disabled:opacity-20"
            aria-label="Foto Selanjutnya"
          >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
          </button>
        </div>
      </div>

      <!-- Info -->
      <div>
        <h1 class="text-xl font-semibold tracking-tight text-ink sm:text-2xl" id="pName"></h1>
        <p class="mt-1.5 text-sm font-medium text-neutral-500 mb-5" id="pSubtitle">Resmi ibox</p>
        <p class="text-3xl font-bold tracking-tight text-ink sm:text-4xl" id="pPrice"></p>

        <!-- Pilih kapasitas -->
        <div class="mt-8">
          <p class="text-sm font-semibold">Kapasitas</p>
          <div id="storageOpts" class="mt-3 flex flex-wrap gap-3"></div>
        </div>

        <!-- Pilih warna -->
        <div class="mt-6">
          <p class="text-sm font-semibold">Warna <span class="font-normal text-neutral-400">— <span id="colorLabel"></span></span></p>
          <div id="colorOpts" class="mt-3 flex flex-wrap gap-3"></div>
        </div>

        <!-- Kolom Jumlah yang Dipesan -->
        <div class="mt-7">
          <p class="text-sm font-semibold">Jumlah yang Dipesan</p>
          <div class="mt-3">
            <div class="inline-flex items-center rounded-2xl border border-silver-200 bg-white p-1 shadow-2xs">
              <button
                id="qtyMinusBtn"
                type="button"
                onclick="changeQty(-1)"
                class="flex h-10 w-10 items-center justify-center rounded-xl text-ink transition hover:bg-silver-100 active:scale-95 disabled:pointer-events-none disabled:opacity-30"
                aria-label="Kurangi jumlah"
              >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4" /></svg>
              </button>
              <input
                id="qtyInput"
                type="number"
                value="1"
                min="1"
                class="w-14 bg-transparent text-center text-sm font-semibold text-ink outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                aria-label="Jumlah pesanan"
              />
              <button
                id="qtyPlusBtn"
                type="button"
                onclick="changeQty(1)"
                class="flex h-10 w-10 items-center justify-center rounded-xl text-ink transition hover:bg-silver-100 active:scale-95 disabled:pointer-events-none disabled:opacity-30"
                aria-label="Tambah jumlah"
              >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
              </button>
            </div>
          </div>
        </div>

        <!-- Trust badges -->
        <div class="mt-8 grid grid-cols-3 gap-3 text-center">
          <div class="flex flex-col items-center justify-center rounded-2xl border border-silver-200 bg-white p-4 transition hover:border-silver-300">
            <svg class="h-6 w-6 text-ink" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="mt-2 text-xs font-medium text-neutral-800">100% Original</p>
          </div>
          <div class="flex flex-col items-center justify-center rounded-2xl border border-silver-200 bg-white p-4 transition hover:border-silver-300">
            <svg class="h-6 w-6 text-ink" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 3s7 3 7 9-4.5 7.5-7 9c-2.5-1.5-7-3-7-9s7-9 7-9z"/>
              <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/>
            </svg>
            <p class="mt-2 text-xs font-medium text-neutral-800">Garansi Resmi 1 Tahun</p>
          </div>
          <div class="flex flex-col items-center justify-center rounded-2xl border border-silver-200 bg-white p-4 transition hover:border-silver-300">
            <svg class="h-6 w-6 text-ink" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/>
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/>
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/>
              <path stroke-linecap="round" stroke-linejoin="round" d="M2 7h20"/>
            </svg>
            <p class="mt-2 text-xs font-medium text-neutral-800">Pickup In Store</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Deskripsi & Spesifikasi -->
    <div id="descWrap" class="mt-20 grid gap-12 lg:grid-cols-2 lg:gap-16">
      <div>
        <h2 class="text-2xl font-semibold tracking-tight">Deskripsi</h2>
        <p class="mt-4 leading-relaxed text-neutral-600" id="pDesc"></p>
      </div>
      <div>
        <h2 class="text-2xl font-semibold tracking-tight">Spesifikasi</h2>
        <dl class="mt-4" id="pSpecs"></dl>
      </div>
    </div>

    <!-- Produk terkait -->
    <section class="mt-24">
      <h2 class="text-2xl font-semibold tracking-tight">Kamu mungkin juga suka</h2>
      <div id="relatedGrid" class="mt-8 grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-4"></div>
    </section>
  </main>

  <!-- Fixed Bottom Footer Bar (Stok, Subtotal, & Belanja Sekarang) -->
  <div
    id="stickyOrderBar"
    class="fixed inset-x-0 bottom-0 z-40 border-t border-silver-200 bg-white/95 backdrop-blur-md shadow-[0_-8px_30px_rgba(0,0,0,0.06)]"
  >
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-4 gap-y-2.5 px-4 py-3.5 sm:px-6 lg:px-8">
      <!-- Kiri: Info Varian & Stok Tersedia -->
      <div class="min-w-0 flex-1">
        <p id="stickySummary" class="truncate text-xs font-semibold text-ink sm:text-sm"></p>
        <p id="stockInfo" class="mt-0.5 text-[11px] font-medium text-neutral-500 sm:text-xs"></p>
      </div>

      <!-- Kanan: Subtotal, Kunjungi Tokopedia, & Belanja Sekarang -->
      <div class="flex shrink-0 flex-wrap items-center justify-end gap-2.5 sm:gap-4">
        <div class="mr-1 text-right sm:mr-2">
          <span class="block text-[10px] font-medium text-neutral-400 sm:text-xs">Subtotal</span>
          <span id="qtySubtotal" class="text-sm font-bold tracking-tight text-ink sm:text-xl"></span>
        </div>
        <a
          id="btnTokped"
          href="<?= !empty($tokpedUrl) ? htmlspecialchars($tokpedUrl) : '#' ?>"
          target="_blank"
          rel="noopener noreferrer"
          class="<?= !empty($tokpedUrl) ? 'inline-flex' : 'hidden' ?> items-center justify-center gap-2 rounded-full border border-silver-300 bg-transparent px-4 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95 sm:px-6 sm:py-3.5 sm:text-sm"
        >
          <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
          </svg>
          <span>Kunjungi Tokopedia</span>
        </a>
        <a
          id="btnBuy"
          href="#"
          class="inline-flex items-center justify-center gap-2 rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-neutral-800 active:scale-95 sm:px-8 sm:py-3.5 sm:text-sm"
        >
          <span id="btnBuyText">Belanja Sekarang</span>
          <svg id="btnBuyArrow" class="hidden h-4 w-4 sm:inline" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
        </a>
      </div>
    </div>
  </div>

<?php
$extra_scripts = '<script>window.INITIAL_PRODUCT = ' . json_encode($targetProduct, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . ';</script>'
               . '<script src="' . asset_v('js/pages/detail-produk.js') . '"></script>';
require_once APP_ROOT . '/views/includes/footer.php';
?>

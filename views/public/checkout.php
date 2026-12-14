<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/product-model.php';
require_once APP_ROOT . '/views/includes/store-profile-model.php';

$reqId = trim((string)($_GET['id'] ?? ''));
$targetProduct = null;
$hasExplicitInvalidId = false;
$allDbProducts = get_public_db_products();

if ($reqId !== '') {
    $reqLower = strtolower($reqId);
    foreach ($allDbProducts as $pub) {
        $pId = strtolower(trim((string)($pub['id'] ?? '')));
        $prodId = strtolower(trim((string)($pub['product_id'] ?? '')));
        $usedId = strtolower(trim((string)($pub['used_id'] ?? '')));
        if ($pId === $reqLower || $prodId === $reqLower || (($pub['condition'] ?? '') === 'Second' && $usedId === $reqLower)) {
            $targetProduct = $pub;
            break;
        }
    }
    if (!$targetProduct) {
        $hasExplicitInvalidId = true;
    }
} elseif (!empty($allDbProducts)) {
    $targetProduct = $allDbProducts[0];
}
$store_profile = get_store_profile();

$page_title = 'Checkout & Pemesanan Pickup — NAFA iSTORE';
$current_page = 'checkout';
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
      <span class="text-ink">Checkout</span>
    </nav>

    <!-- Produk tidak terpilih / tidak ditemukan -->
    <div id="noProduct" class="<?= $targetProduct ? 'hidden' : '' ?> mt-12 rounded-4xl border border-silver-200 bg-silver-100 p-12 text-center sm:p-16">
      <p class="text-4xl"><?= $hasExplicitInvalidId ? '🔍' : '🛒' ?></p>
      <h2 class="mt-4 text-lg font-semibold text-ink"><?= $hasExplicitInvalidId ? 'Produk tidak ditemukan atau sudah tidak tersedia' : 'Belum ada produk yang dipilih' ?></h2>
      <p class="mx-auto mt-2 max-w-md text-sm text-neutral-500">
        <?= $hasExplicitInvalidId ? 'Unit atau model yang Anda tuju mungkin sudah dipesan, terjual, atau tidak tersedia di katalog saat ini.' : 'Pilih dulu iPhone yang kamu mau dari katalog ya.' ?>
      </p>
      <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
        <a href="<?= base_url('index.php?page=katalog') ?>" class="inline-block rounded-full bg-ink px-8 py-3.5 text-sm font-semibold text-white transition hover:bg-neutral-800">Ke Katalog</a>
        <a href="<?= base_url('index.php?page=iphone-second') ?>" class="inline-block rounded-full border border-silver-300 bg-white px-7 py-3.5 text-sm font-semibold text-ink transition hover:border-ink">Lihat iPhone Second</a>
      </div>
    </div>

    <div id="checkoutWrap" class="<?= $targetProduct ? '' : 'hidden' ?> mt-10 grid items-start gap-8 lg:grid-cols-5">

      <!-- ═══ KOLOM KIRI: Form + metode ═══ -->
      <div id="formSection" class="lg:col-span-3">
        <form id="checkoutForm" novalidate>
          <!-- Info pribadi -->
          <div class="rounded-4xl border border-silver-200 p-7 sm:p-9">
            <h2 class="text-lg font-semibold">1. Informasi Pribadi</h2>
            <div class="mt-6 grid gap-5 sm:grid-cols-2">
              <div class="sm:col-span-2">
                <label class="text-sm font-medium" for="fName">Nama Lengkap <span class="text-red-500">*</span></label>
                <input id="fName" type="text" placeholder="Sesuai KTP/ID"
                       class="mt-2 w-full rounded-2xl border border-silver-200 bg-white px-5 py-3.5 text-sm outline-none transition focus:border-ink" />
                <p class="err mt-1.5 hidden text-xs text-red-500">Nama minimal 3 karakter.</p>
              </div>
              <div>
                <label class="text-sm font-medium" for="fPhone">No. WhatsApp <span class="text-red-500">*</span></label>
                <input id="fPhone" type="tel" placeholder="0812xxxxxxx"
                       class="mt-2 w-full rounded-2xl border border-silver-200 bg-white px-5 py-3.5 text-sm outline-none transition focus:border-ink" />
                <p class="err mt-1.5 hidden text-xs text-red-500">Nomor WhatsApp tidak valid (9–15 digit angka).</p>
              </div>
              <div>
                <div class="flex items-center justify-between">
                  <label class="text-sm font-medium" for="fEmail">Email <span class="text-xs font-normal text-neutral-400">(opsional)</span></label>
                  <div class="relative inline-flex items-center">
                    <button type="button" id="emailTooltipBtn" onclick="toggleEmailTooltip(event)" class="cursor-pointer inline-flex h-6 w-6 items-center justify-center rounded-full text-neutral-400 transition hover:bg-silver-200 hover:text-ink focus:outline-none" aria-label="Informasi invoice via email" title="Info invoice email">
                      <svg class="h-4 w-4 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                      </svg>
                    </button>
                    <!-- Tooltip Box -->
                    <div id="emailTooltip" class="absolute bottom-full right-0 mb-2.5 hidden w-64 rounded-2xl border border-neutral-800 bg-ink p-3.5 text-xs leading-relaxed text-white shadow-2xl z-30" role="tooltip">
                      <div class="flex items-start gap-2.5">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-400 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <circle cx="12" cy="12" r="10"></circle>
                          <line x1="12" y1="8" x2="12" y2="12"></line>
                          <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <div class="space-y-0.5">
                          <p class="font-semibold text-white">Invoice Pemesanan</p>
                          <p class="text-[11px] text-neutral-300">Jika diisi, salinan invoice resmi & rincian pemesanan akan otomatis dikirimkan ke alamat email ini.</p>
                        </div>
                      </div>
                      <div class="absolute -bottom-1.5 right-2 h-3 w-3 rotate-45 bg-ink"></div>
                    </div>
                  </div>
                </div>
                <input id="fEmail" type="email" placeholder="nama@email.com"
                       class="mt-2 w-full rounded-2xl border border-silver-200 bg-white px-5 py-3.5 text-sm outline-none transition focus:border-ink" />
                <p class="err mt-1.5 hidden text-xs text-red-500">Format email tidak valid.</p>
              </div>
              <div class="sm:col-span-2">
                <label class="text-sm font-medium" for="fNote">Catatan (opsional)</label>
                <textarea id="fNote" rows="3" placeholder="Contoh: minta yang share region Indonesia, kirim kado, dll."
                          class="mt-2 w-full resize-none rounded-2xl border border-silver-200 bg-white px-5 py-3.5 text-sm outline-none transition focus:border-ink"></textarea>
              </div>
            </div>
          </div>

          <!-- Metode pembelian -->
          <div class="mt-6 rounded-4xl border border-silver-200 p-7 sm:p-9">
            <h2 class="text-lg font-semibold">2. Metode Pembelian</h2>

            <div class="mt-6">
              <!-- Opsi Pickup -->
              <input type="hidden" name="method" value="pickup" />
              <div class="rounded-3xl border-2 border-ink bg-silver-100 p-6">
                <div class="flex items-center gap-4">
                  <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-white text-ink">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/>
                      <path stroke-linecap="round" stroke-linejoin="round" d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/>
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/>
                      <path stroke-linecap="round" stroke-linejoin="round" d="M2 7h20"/>
                    </svg>
                  </div>
                  <div>
                    <h3 class="font-semibold text-ink">Pickup In Store</h3>
                    <p class="mt-1 text-xs leading-relaxed text-neutral-500">Ambil langsung di toko kami. Bayar di tempat, cek unit sebelum pulang.</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Jadwal pickup (muncul kalau pilih pickup) -->
            <div id="pickupSchedule" class="mt-6 rounded-3xl bg-silver-100 p-6">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm font-semibold">Jadwal pengambilan</p>
                <span id="pickupMinHint" class="text-[11px] font-medium text-neutral-500"></span>
              </div>
              <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                  <label class="text-xs font-medium text-neutral-500" for="fDate">Tanggal <span class="text-red-500">*</span></label>
                  <input id="fDate" type="date"
                         class="mt-2 w-full rounded-2xl border border-silver-200 bg-white px-5 py-3 text-sm outline-none transition focus:border-ink" />
                  <p id="fDateErr" class="err mt-1.5 hidden text-xs text-red-500">Pilih tanggal pengambilan.</p>
                </div>
                <div>
                  <label class="text-xs font-medium text-neutral-500" for="fTime">Jam <span class="text-red-500">*</span></label>
                  <select id="fTime" class="mt-2 w-full rounded-2xl border border-silver-200 bg-white px-5 py-3 text-sm outline-none transition focus:border-ink">
                    <option value="">Pilih jam...</option>
                    <option>10:00 – 11:00</option>
                    <option>11:00 – 12:00</option>
                    <option>13:00 – 14:00</option>
                    <option>14:00 – 15:00</option>
                    <option>15:00 – 16:00</option>
                    <option>16:00 – 17:00</option>
                    <option>19:00 – 20:00</option>
                  </select>
                  <p class="err mt-1.5 hidden text-xs text-red-500">Pilih jam pengambilan.</p>
                </div>
              </div>
              <p class="mt-4 flex items-start gap-2 text-xs leading-relaxed text-neutral-500">
                <svg class="h-4 w-4 shrink-0 text-red-500 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97-4.97-8-8.5-8-12a8 8 0 1 1 16 0c0 3.5-3.03 7.03-8 12z"/>
                  <circle cx="12" cy="9" r="2.5" fill="currentColor"/>
                </svg>
                <span id="storeScheduleText"><?= htmlspecialchars(APP_ADDRESS) ?> — <?= htmlspecialchars(defined('APP_HOURS') ? APP_HOURS : 'Setiap hari, 09.00–21.00 WIB') ?></span>
              </p>
            </div>
          </div>

          <!-- Syarat & Ketentuan Pickup -->
          <div id="termsBox" class="mt-6 rounded-4xl border border-silver-200 bg-white p-7 sm:p-8 transition">
            <h2 class="text-lg font-semibold tracking-tight text-ink">3. Syarat &amp; Ketentuan Pickup</h2>
            <ul class="mt-4 space-y-2.5 text-xs leading-relaxed text-neutral-600 sm:text-sm">
              <li class="flex items-start gap-2.5">
                <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-ink"></span>
                <span><span class="font-medium text-ink">Pengambilan wajib sesuai jadwal:</span> Unit harus diambil di gerai pada tanggal dan sesi jam pickup yang telah dipilih. Jika berhalangan, harap konfirmasi admin via WhatsApp sebelum sesi berakhir.</span>
              </li>
              <li class="flex items-start gap-2.5">
                <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-ink"></span>
                <span><span class="font-medium text-ink">Risiko pembatasan (banned) nomor telepon:</span> Pemesanan fiktif, pembatalan sepihak, atau ketidakhadiran saat jadwal pickup tanpa konfirmasi berisiko membuat nomor WhatsApp Anda diblokir/dimasukkan ke daftar hitam layanan NAFA iSTORE.</span>
              </li>
              <li class="flex items-start gap-2.5">
                <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-ink"></span>
                <span><span class="font-medium text-ink">Pemeriksaan unit &amp; bukti pesanan:</span> Pelanggan wajib menunjukkan kode pesanan/invoice saat kedatangan. Cek fisik dan fungsi unit dilakukan bersama staf sebelum pembayaran di tempat (Cash, QRIS, Transfer, atau Kartu).</span>
              </li>
              <li class="flex items-start gap-2.5">
                <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-ink"></span>
                <span><span class="font-medium text-ink">Keabsahan identitas pemesan:</span> Nama dan nomor WhatsApp yang didaftarkan harus valid dan aktif untuk koordinasi kesiapan stok unit di gerai.</span>
              </li>
            </ul>

            <div class="mt-5 border-t border-silver-200 pt-5">
              <label for="fTerms" class="flex cursor-pointer items-start gap-3 select-none">
                <input id="fTerms" type="checkbox" class="mt-0.5 h-4 w-4 shrink-0 rounded border-silver-300 accent-ink cursor-pointer" />
                <span class="text-xs font-medium leading-relaxed text-ink sm:text-sm">
                  Saya telah membaca, memahami, dan menyetujui seluruh Syarat &amp; Ketentuan Pickup NAFA iSTORE. <span class="text-red-500">*</span>
                </span>
              </label>
              <p id="fTermsErr" class="mt-2 hidden text-xs text-red-500">Centang persetujuan syarat &amp; ketentuan terlebih dahulu untuk melanjutkan.</p>
            </div>
          </div>

          <button type="submit" id="submitBtn"
                  class="mt-8 w-full rounded-full bg-ink px-8 py-4 text-sm font-semibold text-white transition hover:bg-neutral-800">
            Konfirmasi Pesanan Pickup
          </button>
        </form>
      </div>

      <!-- ═══ KOLOM KANAN: Ringkasan ═══ -->
      <aside class="lg:col-span-2">
        <div class="sticky top-24 rounded-4xl border border-silver-200 p-7">
          <h2 class="text-lg font-semibold">Ringkasan Pesanan</h2>
          <div id="summaryCard" class="mt-5">
            <?php if ($targetProduct): ?>
              <?php
                $storages = !empty($targetProduct['storages']) ? $targetProduct['storages'] : [['label' => '128GB', 'price' => $targetProduct['price'] ?? 0]];
                $colors = !empty($targetProduct['colors']) ? $targetProduct['colors'] : ['Default'];
                $selectedStorage = $_GET['storage'] ?? ($storages[0]['label'] ?? '128GB');
                $selectedColor = $_GET['color'] ?? ($colors[0] ?? 'Default');
                $activePrice = (float)($targetProduct['price'] ?? 0);
                foreach ($storages as $s) {
                    if (($s['label'] ?? '') === $selectedStorage) {
                        $activePrice = (float)($s['price'] ?? $activePrice);
                        break;
                    }
                }
                $rawImg = $targetProduct['img'] ?? 'assets/img/AsetProdukBaru/iphone-18-pro-max-deep-crimson.webp';
                $imgSrc = (str_starts_with($rawImg, 'http://') || str_starts_with($rawImg, 'https://') || str_starts_with($rawImg, '//'))
                    ? $rawImg
                    : (str_starts_with($rawImg, 'assets/') ? base_url($rawImg) : asset($rawImg));
              ?>
              <div class="flex gap-4">
                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($targetProduct['name']) ?>" class="h-24 w-24 shrink-0 rounded-2xl border border-silver-200 bg-cream object-contain p-2" />
                <div>
                  <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-neutral-400"><?= htmlspecialchars($targetProduct['cat'] ?? 'iPhone') ?></p>
                  <h3 class="mt-1 font-semibold leading-snug"><?= htmlspecialchars($targetProduct['name']) ?></h3>
                  <p class="mt-1 text-xs text-neutral-500"><?= htmlspecialchars($selectedStorage) ?> · <?= htmlspecialchars($selectedColor) ?></p>
                </div>
              </div>
              <div class="mt-5 space-y-2 border-t border-silver-200 pt-5 text-sm">
                <div class="flex justify-between"><span class="text-neutral-500">Harga perangkat</span><span class="font-medium"><?= format_rupiah($activePrice) ?></span></div>
                <div class="flex justify-between"><span class="text-neutral-500">Garansi resmi</span><span class="font-medium text-emerald-600">Termasuk</span></div>
                <div class="flex justify-between border-t border-silver-200 pt-3 text-base"><span class="font-semibold">Total</span><span class="font-semibold"><?= format_rupiah($activePrice) ?></span></div>
                <p class="text-xs text-neutral-400">atau <?= format_rupiah(round($activePrice / 12)) ?>/bln · cicilan 0% 12x</p>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </aside>
    </div>

    <!-- ═══ INVOICE PEMBELIAN PICKUP IN STORE (TERPUSAT & MINIMALIS) ═══ -->
    <div id="successPanel" class="hidden mx-auto mt-10 max-w-3xl">
      <!-- Alert Dismissible Pesanan Berhasil (Tema NAFA iSTORE) -->
      <div
        id="orderSuccessAlert"
        role="alert"
        class="mb-5 flex items-start justify-between gap-4 rounded-3xl border border-creamdark bg-cream px-5 py-4 text-ink transition-all duration-200 sm:items-center sm:px-6"
      >
        <div class="flex items-start gap-3.5 sm:items-center">
          <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-ink text-cream">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          </div>
          <div>
            <p class="text-sm font-semibold text-ink">Pesanan berhasil dibuat</p>
            <p class="mt-0.5 text-xs text-neutral-600">Reservasi pickup Anda telah tercatat. Kirim invoice ke WhatsApp admin atau simpan bukti pesanan ini.</p>
          </div>
        </div>
        <button
          id="dismissOrderAlertBtn"
          type="button"
          onclick="dismissOrderSuccessAlert()"
          aria-label="Tutup pemberitahuan"
          class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-neutral-500 transition hover:bg-creamdark/70 hover:text-ink active:scale-95"
        >
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Card Invoice (Border Bold) -->
      <div id="invoiceCard" class="rounded-4xl border-2 border-ink bg-white p-7 sm:p-10 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-silver-200 pb-7">
          <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-neutral-400">NAFA iSTORE · Pickup In Store</p>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-ink sm:text-3xl">Bukti Pemesanan Pickup</h2>
            <p class="mt-1 text-xs text-neutral-500">Tunjukkan kode pesanan ini saat pengambilan unit di gerai.</p>
          </div>
          <div class="text-left sm:text-right">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-neutral-400">Kode Pesanan</p>
            <p class="mt-1 font-mono text-2xl font-bold tracking-tight text-ink sm:text-3xl" id="orderCode">—</p>
          </div>
        </div>

        <!-- Rincian Pemesan, Jadwal & Perangkat -->
        <div id="orderSummary" class="mt-7"></div>

        <!-- Lokasi Pengambilan & Pembayaran -->
        <div class="mt-7 rounded-2xl border border-silver-200 bg-silver-100/70 p-5">
          <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-neutral-400">Lokasi Pengambilan &amp; Pembayaran</p>
          <p class="mt-1.5 text-sm font-medium text-ink" id="storePickupAddress"><?= htmlspecialchars(APP_ADDRESS) ?></p>
          <p class="mt-2 text-xs leading-relaxed text-neutral-500">Unit dapat dicek fisik dan fungsinya terlebih dahulu sebelum melakukan pembayaran di tempat (Cash, QRIS, Transfer, atau Kartu).</p>
        </div>

        <!-- Tombol Aksi: Perlebar Kirim WA + Download Icon + Lanjut Belanja -->
        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
          <a id="waConfirm" href="#" target="_blank" rel="noopener"
             class="inline-flex flex-1 items-center justify-center gap-2.5 whitespace-nowrap rounded-full bg-ink px-7 py-4 text-sm font-semibold text-white transition hover:bg-neutral-800 active:scale-[0.99]">
            <svg class="h-4 w-4 shrink-0 fill-current" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.043.073.043.419-.101.824zM12 2C6.477 2 2 6.477 2 12c0 1.891.524 3.66 1.434 5.176L2 22l4.981-1.309A9.954 9.954 0 0012 22c5.523 0 10-4.477 10-10S17.523 2 12 2z"/></svg>
            <span>Kirim Invoice via WhatsApp ke Admin</span>
          </a>
          <div class="flex items-center gap-3">
            <button
              id="btnDownloadInvoice"
              type="button"
              onclick="downloadInvoice()"
              title="Download Invoice (.png)"
              aria-label="Download Invoice"
              class="inline-flex h-[52px] w-[52px] shrink-0 items-center justify-center rounded-full border border-silver-300 bg-white text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95"
            >
              <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
              </svg>
            </button>
            <a href="<?= base_url('index.php?page=katalog') ?>"
               class="inline-flex flex-1 shrink-0 items-center justify-center whitespace-nowrap rounded-full border border-silver-300 bg-white px-7 py-4 text-sm font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-[0.99] sm:flex-none">
              Lanjut Belanja
            </a>
          </div>
        </div>
      </div>
    </div>
  </main>

<?php
$extra_scripts = '<script>'
               . 'window.__ORDER_ENDPOINT__ = ' . json_encode(base_url('controllers/OrderController.php?action=create_order')) . ';'
               . 'window.__CHECK_CUSTOMER_ENDPOINT__ = ' . json_encode(base_url('controllers/OrderController.php?action=check_customer')) . ';'
               . 'window.__CSRF_TOKEN__ = ' . json_encode(csrf_token(), JSON_UNESCAPED_SLASHES) . ';'
               . 'window.__CHECKOUT_INVALID_ID__ = ' . ($hasExplicitInvalidId ? 'true' : 'false') . ';'
               . 'window.INITIAL_PRODUCT = ' . json_for_js($targetProduct) . ';'
               . 'window.INITIAL_PRODUCTS = ' . json_for_js(get_public_db_products()) . ';'
               . '</script>'
               . '<script src="' . asset_v('js/pages/checkout.js') . '"></script>';
require_once APP_ROOT . '/views/includes/footer.php';
?>

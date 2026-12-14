<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/order-model.php';
require_once APP_ROOT . '/views/includes/blacklist-model.php';

require_auth();

$code = $_GET['code'] ?? $_GET['id'] ?? '';
$order = get_order_by_code($code);

if (!$order) {
    $orders = get_orders();
    $order = !empty($orders) ? $orders[0] : null;
}

$prodInfo = $order ? get_order_product_info($order) : null;

$page_title = 'Detail Pemesanan — Admin NAFA iSTORE';
$admin_page = 'pesanan';

// Data notifikasi pembatalan ke WhatsApp guest
$cleanGuestPhone = '';
$cancelWaUrl = '';
$cancelWaMessage = '';
if ($order) {
    $rawPhone = $order['customer_phone'] ?? '';
    $cleanGuestPhone = preg_replace('/[^0-9]/', '', $rawPhone);
    if (str_starts_with($cleanGuestPhone, '0')) {
        $cleanGuestPhone = '62' . substr($cleanGuestPhone, 1);
    }

    $cancelWaMessage = "Halo Kak " . ($order['customer_name'] ?? 'Pelanggan') . ",\n\n"
        . "Kami dari tim *NAFA iSTORE* menginformasikan bahwa pesanan *Pickup in Store* Anda dengan rincian berikut telah *DIBATALKAN*:\n\n"
        . "• *No. Pesanan:* #" . ($order['code'] ?? '') . "\n"
        . "• *Unit Perangkat:* " . ($order['product_name'] ?? '') . " (" . ($order['storage'] ?? '') . " · " . ($order['color'] ?? '') . ")\n"
        . "• *Status:* Dibatalkan oleh Admin Gerai\n\n"
        . "Pemberitahuan: Reservasi pengambilan unit ini telah dibatalkan di sistem gerai kami.\n\n"
        . "Apabila Kakak memiliki pertanyaan atau ingin melakukan pemesanan jadwal baru, silakan langsung balas pesan ini ya Kak.\n\n"
        . "Terima kasih atas pengertiannya.\n*NAFA iSTORE Malang*";

    $cancelWaUrl = "https://wa.me/" . $cleanGuestPhone . "?text=" . rawurlencode($cancelWaMessage);
}

$isBlacklisted = $order ? is_blacklisted($order['customer_phone'] ?? '', $order['customer_email'] ?? '') : false;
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
                        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Detail Pemesanan #<?= htmlspecialchars($order['code'] ?? '—') ?></h1>
                        <p class="mt-1 text-sm text-neutral-500">Rincian pesanan pickup in store dari customer guest.</p>
                    </div>
                    <a href="<?= base_url('views/admin/pesanan/index.php') ?>" class="inline-flex items-center gap-1.5 rounded-full border border-silver-200 bg-white px-4 py-2 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink self-start sm:self-auto shadow-2xs">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        Kembali ke Pemesanan
                    </a>
                </div>

                <?php if ($order): ?>
                <?php
                $rawProdImg = $prodInfo['img'] ?? 'assets/img/AsetProdukBaru/iphone-18-pro-max-deep-crimson.webp';
                $resolvedProdImg = (str_starts_with($rawProdImg, 'http') || str_starts_with($rawProdImg, '//'))
                    ? $rawProdImg
                    : base_url($rawProdImg);
                $prodCat = $prodInfo['category'] ?? ($prodInfo['cat'] ?? 'iPhone Model');
                $st = strtolower($order['status'] ?? 'menunggu');
                ?>
                <div class="w-full rounded-3xl border border-silver-200 bg-white p-6 sm:p-8 shadow-sm space-y-6">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between border-b border-silver-100 pb-5">
                        <div>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h2 class="text-xl font-bold text-ink"><?= htmlspecialchars($order['customer_name']) ?></h2>
                                <?php if ($st === 'selesai'): ?>
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 border border-emerald-200/80">Terjual</span>
                                <?php elseif ($st === 'batal'): ?>
                                    <span class="inline-flex items-center rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700 border border-red-200/80">Batal</span>
                                <?php else: ?>
                                    <span class="inline-flex items-center rounded-full bg-cream px-3 py-1 text-xs font-semibold text-neutral-800 border border-silver-300">Dipesan</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-sm text-neutral-500 mt-1 break-words">
                                WhatsApp: <a href="https://wa.me/<?= $cleanGuestPhone ?>" target="_blank" class="text-ink underline"><?= htmlspecialchars($order['customer_phone']) ?></a>
                                <?= !empty($order['customer_email']) ? ' · Email: ' . htmlspecialchars($order['customer_email']) : '' ?>
                            </p>
                            <?php if ($st === 'selesai' && !empty($order['staff_nama'])): ?>
                            <p class="text-xs text-emerald-700 mt-1">Diverifikasi oleh: <span class="font-semibold"><?= htmlspecialchars($order['staff_nama']) ?></span></p>
                            <?php elseif ($st === 'batal' && !empty($order['staff_nama'])): ?>
                            <p class="text-xs text-red-600 mt-1">Dibatalkan oleh: <span class="font-semibold"><?= htmlspecialchars($order['staff_nama']) ?></span></p>
                            <?php elseif ($st !== 'selesai' && $st !== 'batal'): ?>
                            <p class="text-xs text-neutral-400 mt-1">Staf penanggung jawab: <span class="font-medium">Menunggu verifikasi admin</span></p>
                            <?php endif; ?>
                        </div>

                        <!-- Aksi Customer (Atas): Blacklist Customer & Hubungi WA Pelanggan (Icon-only + Konfirmasi) -->
                        <div class="flex items-center gap-2">
                            <?php if ($isBlacklisted): ?>
                            <button type="button" id="btnOpenBlacklistedConfirm" title="Tamu di Daftar Hitam (Klik untuk lihat)" aria-label="Tamu di Daftar Hitam" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-red-200 bg-red-50/70 text-red-600 shadow-2xs transition hover:bg-red-100/70 cursor-pointer">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
                            </button>
                            <?php else: ?>
                            <button type="button" id="btnOpenBlacklistModal" title="Blacklist Customer" aria-label="Blacklist Customer" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-silver-200 bg-white text-neutral-600 shadow-2xs transition hover:border-red-400 hover:bg-red-50/40 hover:text-red-600 cursor-pointer">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
                            </button>
                            <?php endif; ?>

                            <button type="button" id="btnOpenWaModal" title="Hubungi WA Pelanggan" aria-label="Hubungi WA Pelanggan" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-silver-200 bg-white text-neutral-700 shadow-2xs transition hover:border-emerald-500 hover:bg-emerald-50/50 hover:text-emerald-600 cursor-pointer">
                                <svg class="h-4 w-4 fill-current" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.043.073.043.419-.101.824zM12 2C6.477 2 2 6.477 2 12c0 1.891.524 3.66 1.434 5.176L2 22l4.981-1.309A9.954 9.954 0 0012 22c5.523 0 10-4.477 10-10S17.523 2 12 2z"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-silver-200 p-5 bg-silver-100/70 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="h-20 w-20 shrink-0 rounded-2xl border border-silver-200 bg-cream p-2 flex items-center justify-center overflow-hidden shadow-2xs">
                                <img 
                                    src="<?= htmlspecialchars($resolvedProdImg) ?>" 
                                    alt="<?= htmlspecialchars($order['product_name']) ?>" 
                                    class="h-full w-full object-contain mix-blend-multiply transition duration-200 hover:scale-105"
                                    loading="lazy"
                                />
                            </div>
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-neutral-400"><?= htmlspecialchars($prodCat) ?></p>
                                <h3 class="mt-0.5 text-base sm:text-lg font-bold text-ink"><?= htmlspecialchars($order['product_name']) ?></h3>
                                <p class="mt-0.5 text-xs font-medium text-neutral-500"><?= htmlspecialchars($order['storage']) ?> · <?= htmlspecialchars($order['color']) ?> · <?= (int)($order['qty'] ?? 1) ?> unit</p>
                            </div>
                        </div>
                        <div class="border-t border-silver-200 pt-3 sm:border-t-0 sm:pt-0 sm:text-right">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-neutral-400">Total Tagihan</p>
                            <p class="mt-0.5 text-lg font-bold text-ink"><?= format_rupiah($order['price']) ?></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div class="rounded-2xl border border-silver-200 p-4 bg-white">
                            <p class="text-xs font-medium text-neutral-400">Jadwal Pengambilan di Gerai</p>
                            <p class="mt-1 font-semibold text-ink"><?= format_date_indonesia($order['pickup_date'], true) ?></p>
                            <p class="text-xs text-neutral-500">Sesi: <?= htmlspecialchars($order['pickup_time']) ?></p>
                        </div>
                        <div class="rounded-2xl border border-silver-200 p-4 bg-white">
                            <p class="text-xs font-medium text-neutral-400">Lokasi Gerai Pickup</p>
                            <p class="mt-1 font-semibold text-ink">NAFA iSTORE Malang</p>
                            <p class="text-xs text-neutral-500"><?= APP_ADDRESS ?></p>
                        </div>
                    </div>

                    <?php if (!empty($order['note'])): ?>
                    <div class="rounded-2xl bg-cream/50 p-4 text-xs text-neutral-600 border border-silver-200">
                        <p class="font-semibold text-ink">Catatan Pelanggan:</p>
                        <p class="mt-1"><?= htmlspecialchars($order['note']) ?></p>
                    </div>
                    <?php endif; ?>

                    <!-- Aksi Status Pesanan -->
                    <div class="flex flex-col-reverse sm:flex-row sm:flex-wrap sm:items-center sm:justify-end gap-3 pt-4 border-t border-silver-200">
                        <?php
                        $stOrder = strtolower($order['status'] ?? 'menunggu');
                        if ($stOrder === 'selesai' || $stOrder === 'batal'):
                        ?>
                        <form id="formDeleteOrderHistory" method="post" action="<?= base_url('controllers/OrderController.php?action=delete_order') ?>" class="w-full sm:w-auto">
                            <?= csrf_field() ?>
                            <input type="hidden" name="code" value="<?= htmlspecialchars($order['code'] ?? '') ?>" />
                            <button type="button" id="btnOpenDeleteHistoryModal" class="inline-flex w-full sm:w-auto items-center justify-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-6 py-3 text-xs font-semibold text-red-600 transition hover:bg-red-100 cursor-pointer">
                                Hapus Riwayat
                            </button>
                        </form>
                        <?php else: ?>
                        <button type="button" id="btnOpenCancelModal" class="w-full sm:w-auto rounded-full border border-silver-300 bg-white px-6 py-3 text-xs font-semibold text-neutral-600 transition hover:border-red-400 hover:text-red-600 cursor-pointer">Batalkan Pesanan</button>
                        <button type="button" id="btnOpenVerifyModal" class="w-full sm:w-auto rounded-full bg-ink px-6 py-3 text-xs font-semibold text-white transition hover:bg-neutral-800 shadow-sm cursor-pointer">Pembayaran Selesai</button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="rounded-3xl border border-silver-200 bg-white p-8 text-center">
                    <p class="text-sm font-semibold text-ink">Data pesanan tidak ditemukan.</p>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php if ($order && ($order['status'] ?? '') !== 'Batal'): ?>
    <!-- ============================================================== -->
    <!-- MODAL 1: ALERT KONFIRMASI PEMBATALAN PESANAN                   -->
    <!-- ============================================================== -->
    <div id="modalCancelConfirm" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="cancelModalTitle">
        <!-- Backdrop hitam tipis transparansi 0.1 dengan blur halus -->
        <div id="backdropCancelConfirm" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <!-- Modal Card -->
        <div class="relative w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-cream text-ink">
                <svg class="h-5 w-5 text-neutral-800" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
            </div>
            <h3 id="cancelModalTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Batalkan Pesanan?</h3>
            <p class="mt-2 text-center text-sm font-normal leading-relaxed text-neutral-500">
                Pesanan #<?= htmlspecialchars($order['code'] ?? '') ?> akan dibatalkan dan reservasi unit dihentikan.
            </p>

            <!-- Action Buttons -->
            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" id="btnCancelDismiss" class="rounded-full border border-silver-300 bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95">
                    Batal
                </button>
                <button type="button" id="btnConfirmCancel" class="inline-flex items-center justify-center rounded-full bg-red-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700 disabled:opacity-50 active:scale-95">
                    <span id="btnConfirmText">Ya, Batalkan</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL 2: PEMBERITAHUAN BERHASIL & INFORMASI WA KE GUEST         -->
    <!-- ============================================================== -->
    <div id="modalCancelSuccess" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="successModalTitle">
        <!-- Backdrop hitam tipis transparansi 0.1 dengan blur halus -->
        <div id="backdropCancelSuccess" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <!-- Modal Card -->
        <div class="relative w-full max-w-lg rounded-3xl border border-silver-200 bg-white p-6 sm:p-8 shadow-2xl shadow-ink/5 transition-all">
            <!-- Header Berhasil -->
            <div class="flex items-start gap-4">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-silver-200 bg-cream text-ink">
                    <svg class="h-5 w-5 text-ink" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <h3 id="successModalTitle" class="text-lg font-bold tracking-tight text-ink">Pesanan Berhasil Dibatalkan</h3>
                    <p class="mt-0.5 text-xs text-neutral-500">
                        Status pesanan <span class="font-semibold text-ink"><?= htmlspecialchars($order['code'] ?? '') ?></span> telah diperbarui menjadi <span class="inline-flex items-center rounded-full bg-red-50 px-2 py-0.5 text-[11px] font-semibold text-red-700 border border-red-200/80">Batal</span>.
                    </p>
                </div>
            </div>

            <!-- Informasi Buat Admin: Kirim Pesan Pembatalan ke WhatsApp Guest -->
            <div class="mt-5 rounded-2xl border border-silver-200 bg-cream/70 p-4 sm:p-5">
                <div class="flex items-center gap-2">
                    <div class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-600 text-white">
                        <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.312.045-.694.062-2.18-.55-1.579-.652-2.589-2.261-2.67-2.368-.078-.107-.639-.851-.639-1.624 0-.772.404-1.154.548-1.309.143-.155.312-.194.417-.194.103 0 .207.001.298.006.096.004.225-.036.35.267.13.313.442 1.077.481 1.156.039.078.065.17.013.273-.052.104-.078.169-.156.26-.078.091-.164.204-.234.274-.078.078-.16.163-.069.319.091.156.404.667.868 1.08 1.077.959 1.988 1.258 2.272 1.399.284.141.45.118.618-.076.168-.194.723-.842.915-1.13.192-.288.384-.241.642-.146.258.095 1.636.772 1.917.913.281.141.468.21.536.326.069.117.069.676-.075 1.081z"/>
                        </svg>
                    </div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-ink">Informasi Pengiriman Pesan WA Guest</h4>
                </div>

                <p class="mt-2 text-xs text-neutral-600 leading-relaxed">
                    Sesuai prosedur layanan NAFA iSTORE, mohon kirimkan pemberitahuan resmi pembatalan kepada tamu (guest) via WhatsApp agar pelanggan mengetahui status reservasi unit mereka.
                </p>

                <!-- Data Tamu -->
                <div class="mt-3.5 rounded-xl border border-silver-200 bg-white p-3 text-xs space-y-1">
                    <div class="flex items-center justify-between text-neutral-500">
                        <span>Penerima:</span>
                        <span class="font-semibold text-ink"><?= htmlspecialchars($order['customer_name'] ?? 'Guest') ?></span>
                    </div>
                    <div class="flex items-center justify-between text-neutral-500">
                        <span>No. WhatsApp:</span>
                        <span class="font-semibold text-ink"><?= htmlspecialchars($order['customer_phone'] ?? '—') ?></span>
                    </div>
                </div>

                <!-- Preview Draft Pesan -->
                <div class="mt-3">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-neutral-400">Draft Pesan WhatsApp Pembatalan:</p>
                    <div class="mt-1 max-h-32 overflow-y-auto rounded-xl border border-silver-200 bg-white/90 p-3 text-[11px] font-mono leading-relaxed text-neutral-600 whitespace-pre-line select-all">
<?= htmlspecialchars($cancelWaMessage) ?>
                    </div>
                </div>

                <!-- Action Button Kirim WA -->
                <div class="mt-4">
                    <a href="<?= $cancelWaUrl ?>" target="_blank" class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-emerald-600 px-5 py-3 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                        </svg>
                        Kirim Pesan Pembatalan ke WhatsApp Guest
                    </a>
                </div>
            </div>

            <!-- Footer Modal -->
            <div class="mt-6 flex items-center justify-end">
                <button type="button" id="btnFinishCancel" class="w-full sm:w-auto rounded-full border border-silver-200 bg-white px-6 py-2.5 text-xs font-semibold text-neutral-700 shadow-2xs transition hover:border-ink hover:text-ink">
                    Selesai & Muat Ulang Halaman
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($order && !$isBlacklisted): ?>
    <!-- ============================================================== -->
    <!-- MODAL 3: KONFIRMASI BLACKLIST NOMOR & EMAIL TAMU               -->
    <!-- ============================================================== -->
    <div id="modalBlacklistGuest" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="blacklistModalTitle">
        <!-- Backdrop hitam tipis transparansi 0.1 dengan blur halus -->
        <div id="backdropBlacklistGuest" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <div class="relative w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-cream text-ink">
                <svg class="h-5 w-5 text-neutral-800" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </div>
            <h3 id="blacklistModalTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Blacklist Customer?</h3>
            <p class="mt-2 text-center text-sm font-normal leading-relaxed text-neutral-500">
                Customer ini akan dimasukkan ke daftar hitam dan dibatasi dari pemesanan berikutnya.
            </p>

            <!-- Alasan Blacklist -->
            <div class="mt-4">
                <input
                    type="text"
                    id="blacklistReasonInput"
                    value="Pesanan dibatalkan / melanggar reservasi pickup"
                    placeholder="Alasan blacklist..."
                    aria-label="Alasan blacklist"
                    class="w-full rounded-2xl border border-silver-200 bg-white px-3.5 py-2.5 text-xs font-normal text-ink focus:border-ink focus:outline-none transition"
                />
            </div>

            <!-- Action Buttons -->
            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" id="btnCancelBlacklist" class="rounded-full border border-silver-300 bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95">
                    Batal
                </button>
                <button type="button" id="btnConfirmBlacklist" class="inline-flex items-center justify-center rounded-full bg-red-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700 disabled:opacity-50 active:scale-95">
                    <span id="btnConfirmBlacklistText">Ya, Blacklist</span>
                </button>
            </div>
        </div>
    </div>
    <?php elseif ($order && $isBlacklisted): ?>
    <!-- ============================================================== -->
    <!-- MODAL 3B: KONFIRMASI LIHAT DAFTAR HITAM (SUDAH BLACKLIST)      -->
    <!-- ============================================================== -->
    <div id="modalBlacklistedInfo" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="blacklistedInfoTitle">
        <div id="backdropBlacklistedInfo" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <div class="relative w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </div>
            <h3 id="blacklistedInfoTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Customer di Daftar Hitam</h3>
            <p class="mt-2 text-center text-sm font-normal leading-relaxed text-neutral-500">
                Kontak ini sudah ada di daftar hitam. Buka halaman daftar hitam sekarang?
            </p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" id="btnCancelBlacklistedInfo" class="rounded-full border border-silver-300 bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95">
                    Batal
                </button>
                <a href="<?= base_url('views/admin/pesanan/blacklist.php?q=' . urlencode($order['customer_phone'] ?? '')) ?>" class="inline-flex items-center justify-center rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 active:scale-95">
                    Ya, Buka
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($order): ?>
    <!-- ============================================================== -->
    <!-- MODAL 4: KONFIRMASI HUBUNGI PELANGGAN VIA WHATSAPP             -->
    <!-- ============================================================== -->
    <div id="modalWaConfirm" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="waModalTitle">
        <div id="backdropWaConfirm" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <div class="relative w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-cream text-emerald-600">
                <svg class="h-5 w-5 fill-current" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.043.073.043.419-.101.824zM12 2C6.477 2 2 6.477 2 12c0 1.891.524 3.66 1.434 5.176L2 22l4.981-1.309A9.954 9.954 0 0012 22c5.523 0 10-4.477 10-10S17.523 2 12 2z"/></svg>
            </div>
            <h3 id="waModalTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Hubungi via WhatsApp?</h3>
            <p class="mt-2 text-center text-sm font-normal leading-relaxed text-neutral-500">
                Chat WhatsApp ke <?= htmlspecialchars($order['customer_name'] ?? 'pelanggan') ?> untuk pesanan #<?= htmlspecialchars($order['code']) ?> akan dibuka.
            </p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" id="btnCancelWa" class="rounded-full border border-silver-300 bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95">
                    Batal
                </button>
                <a id="btnConfirmWa" href="https://wa.me/<?= $cleanGuestPhone ?>?text=<?= rawurlencode("Halo Kak " . $order['customer_name'] . ", dari NAFA iSTORE mengenai pesanan " . $order['code'] . "...") ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 active:scale-95">
                    Ya, Buka
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($order && !in_array(strtolower($order['status'] ?? 'menunggu'), ['selesai', 'batal'], true)): ?>
    <!-- ============================================================== -->
    <!-- MODAL 5: KONFIRMASI VERIFIKASI SELESAI AMBIL                   -->
    <!-- ============================================================== -->
    <div id="modalVerifyConfirm" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="verifyModalTitle">
        <div id="backdropVerifyConfirm" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <div class="relative w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-cream text-ink">
                <svg class="h-5 w-5 text-ink" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h3 id="verifyModalTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Pembayaran Selesai?</h3>
            <p class="mt-2 text-center text-sm font-normal leading-relaxed text-neutral-500">
                Pesanan #<?= htmlspecialchars($order['code'] ?? '') ?> akan ditandai terjual dan pembayaran selesai di gerai.
            </p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" id="btnCancelVerify" class="rounded-full border border-silver-300 bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95">
                    Batal
                </button>
                <button type="button" id="btnConfirmVerify" class="inline-flex items-center justify-center rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 disabled:opacity-50 active:scale-95">
                    <span id="btnConfirmVerifyText">Ya, Selesai</span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($order && in_array(strtolower($order['status'] ?? 'menunggu'), ['selesai', 'batal'], true)): ?>
    <!-- ============================================================== -->
    <!-- MODAL 6: KONFIRMASI HAPUS RIWAYAT PESANAN                      -->
    <!-- ============================================================== -->
    <div id="modalDeleteHistoryConfirm" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="deleteHistoryModalTitle">
        <div id="backdropDeleteHistory" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <div class="relative w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3"/></svg>
            </div>
            <h3 id="deleteHistoryModalTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Hapus Riwayat Pesanan?</h3>
            <p class="mt-2 text-center text-sm font-normal leading-relaxed text-neutral-500">
                Riwayat pesanan #<?= htmlspecialchars($order['code'] ?? '') ?> akan dihapus permanen dari database.
            </p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" id="btnCancelDeleteHistory" class="rounded-full border border-silver-300 bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95 cursor-pointer">
                    Batal
                </button>
                <button type="button" id="btnConfirmDeleteHistory" class="inline-flex items-center justify-center rounded-full bg-red-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700 disabled:opacity-50 active:scale-95 cursor-pointer">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        // Modal Cancel Flow
        const btnOpenCancelModal = document.getElementById('btnOpenCancelModal');
        const modalCancelConfirm = document.getElementById('modalCancelConfirm');
        const backdropCancelConfirm = document.getElementById('backdropCancelConfirm');
        const btnCancelDismiss = document.getElementById('btnCancelDismiss');
        const btnConfirmCancel = document.getElementById('btnConfirmCancel');
        const btnConfirmText = document.getElementById('btnConfirmText');

        const modalCancelSuccess = document.getElementById('modalCancelSuccess');
        const backdropCancelSuccess = document.getElementById('backdropCancelSuccess');
        const btnFinishCancel = document.getElementById('btnFinishCancel');

        function openConfirmModal() {
            if (modalCancelConfirm) {
                modalCancelConfirm.classList.remove('hidden');
                modalCancelConfirm.classList.add('flex');
            }
        }

        function closeConfirmModal() {
            if (modalCancelConfirm) {
                modalCancelConfirm.classList.add('hidden');
                modalCancelConfirm.classList.remove('flex');
            }
        }

        function openSuccessModal() {
            if (modalCancelSuccess) {
                modalCancelSuccess.classList.remove('hidden');
                modalCancelSuccess.classList.add('flex');
            }
        }

        function closeSuccessModalAndReload() {
            if (modalCancelSuccess) {
                modalCancelSuccess.classList.add('hidden');
                modalCancelSuccess.classList.remove('flex');
            }
            window.location.reload();
        }

        if (btnOpenCancelModal) {
            btnOpenCancelModal.addEventListener('click', openConfirmModal);
        }

        if (btnCancelDismiss) {
            btnCancelDismiss.addEventListener('click', closeConfirmModal);
        }

        if (backdropCancelConfirm) {
            backdropCancelConfirm.addEventListener('click', closeConfirmModal);
        }

        if (btnFinishCancel) {
            btnFinishCancel.addEventListener('click', closeSuccessModalAndReload);
        }

        if (backdropCancelSuccess) {
            backdropCancelSuccess.addEventListener('click', closeSuccessModalAndReload);
        }

        // Escape key to close
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (modalCancelConfirm && !modalCancelConfirm.classList.contains('hidden')) {
                    closeConfirmModal();
                } else if (modalCancelSuccess && !modalCancelSuccess.classList.contains('hidden')) {
                    closeSuccessModalAndReload();
                } else if (modalBlacklistGuest && !modalBlacklistGuest.classList.contains('hidden')) {
                    closeBlacklistModal();
                } else if (modalBlacklistedInfo && !modalBlacklistedInfo.classList.contains('hidden')) {
                    closeBlacklistedInfoModal();
                } else if (modalWaConfirm && !modalWaConfirm.classList.contains('hidden')) {
                    closeWaModal();
                } else if (modalVerifyConfirm && !modalVerifyConfirm.classList.contains('hidden')) {
                    closeVerifyModal();
                }
            }
        });

        // Modal Verifikasi Pesanan Flow
        const btnOpenVerifyModal = document.getElementById('btnOpenVerifyModal');
        const modalVerifyConfirm = document.getElementById('modalVerifyConfirm');
        const backdropVerifyConfirm = document.getElementById('backdropVerifyConfirm');
        const btnCancelVerify = document.getElementById('btnCancelVerify');
        const btnConfirmVerify = document.getElementById('btnConfirmVerify');
        const btnConfirmVerifyText = document.getElementById('btnConfirmVerifyText');

        function openVerifyModal() {
            if (modalVerifyConfirm) {
                modalVerifyConfirm.classList.remove('hidden');
                modalVerifyConfirm.classList.add('flex');
            }
        }

        function closeVerifyModal() {
            if (modalVerifyConfirm) {
                modalVerifyConfirm.classList.add('hidden');
                modalVerifyConfirm.classList.remove('flex');
            }
        }

        if (btnOpenVerifyModal) btnOpenVerifyModal.addEventListener('click', openVerifyModal);
        if (backdropVerifyConfirm) backdropVerifyConfirm.addEventListener('click', closeVerifyModal);
        if (btnCancelVerify) btnCancelVerify.addEventListener('click', closeVerifyModal);

        if (btnConfirmVerify) {
            btnConfirmVerify.addEventListener('click', async () => {
                btnConfirmVerify.disabled = true;
                if (btnConfirmVerifyText) btnConfirmVerifyText.textContent = 'Memproses...';

                try {
                    const orderCode = '<?= htmlspecialchars($order['code'] ?? '', ENT_QUOTES) ?>';
                    const body = new URLSearchParams({
                        code: orderCode,
                        status: 'selesai',
                        format: 'json',
                        csrf_token: window.CSRF_TOKEN || ''
                    });
                    const res = await fetch('<?= base_url('controllers/OrderController.php?action=update_status') ?>', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-Token': window.CSRF_TOKEN || ''
                        },
                        body
                    });
                    const data = await res.json();

                    if (data && data.success) {
                        window.location.reload();
                    } else {
                        alert(data?.message || 'Gagal memverifikasi pesanan. Silakan coba lagi.');
                        btnConfirmVerify.disabled = false;
                        if (btnConfirmVerifyText) btnConfirmVerifyText.textContent = 'Ya, Verifikasi';
                    }
                } catch (err) {
                    console.error(err);
                    alert('Terjadi kesalahan saat memproses verifikasi.');
                    btnConfirmVerify.disabled = false;
                    if (btnConfirmVerifyText) btnConfirmVerifyText.textContent = 'Ya, Verifikasi';
                }
            });
        }

        // Modal Hubungi WA Konfirmasi Flow
        const btnOpenWaModal = document.getElementById('btnOpenWaModal');
        const modalWaConfirm = document.getElementById('modalWaConfirm');
        const backdropWaConfirm = document.getElementById('backdropWaConfirm');
        const btnCancelWa = document.getElementById('btnCancelWa');
        const btnConfirmWa = document.getElementById('btnConfirmWa');

        function openWaModal() {
            if (modalWaConfirm) {
                modalWaConfirm.classList.remove('hidden');
                modalWaConfirm.classList.add('flex');
            }
        }

        function closeWaModal() {
            if (modalWaConfirm) {
                modalWaConfirm.classList.add('hidden');
                modalWaConfirm.classList.remove('flex');
            }
        }

        if (btnOpenWaModal) btnOpenWaModal.addEventListener('click', openWaModal);
        if (backdropWaConfirm) backdropWaConfirm.addEventListener('click', closeWaModal);
        if (btnCancelWa) btnCancelWa.addEventListener('click', closeWaModal);
        if (btnConfirmWa) btnConfirmWa.addEventListener('click', closeWaModal);

        // Modal Sudah Blacklist Info Flow
        const btnOpenBlacklistedConfirm = document.getElementById('btnOpenBlacklistedConfirm');
        const modalBlacklistedInfo = document.getElementById('modalBlacklistedInfo');
        const backdropBlacklistedInfo = document.getElementById('backdropBlacklistedInfo');
        const btnCancelBlacklistedInfo = document.getElementById('btnCancelBlacklistedInfo');

        function openBlacklistedInfoModal() {
            if (modalBlacklistedInfo) {
                modalBlacklistedInfo.classList.remove('hidden');
                modalBlacklistedInfo.classList.add('flex');
            }
        }

        function closeBlacklistedInfoModal() {
            if (modalBlacklistedInfo) {
                modalBlacklistedInfo.classList.add('hidden');
                modalBlacklistedInfo.classList.remove('flex');
            }
        }

        if (btnOpenBlacklistedConfirm) btnOpenBlacklistedConfirm.addEventListener('click', openBlacklistedInfoModal);
        if (backdropBlacklistedInfo) backdropBlacklistedInfo.addEventListener('click', closeBlacklistedInfoModal);
        if (btnCancelBlacklistedInfo) btnCancelBlacklistedInfo.addEventListener('click', closeBlacklistedInfoModal);

        // Modal Blacklist Flow
        const btnOpenBlacklistModal = document.getElementById('btnOpenBlacklistModal');
        const modalBlacklistGuest = document.getElementById('modalBlacklistGuest');
        const backdropBlacklistGuest = document.getElementById('backdropBlacklistGuest');
        const btnCancelBlacklist = document.getElementById('btnCancelBlacklist');
        const btnConfirmBlacklist = document.getElementById('btnConfirmBlacklist');
        const btnConfirmBlacklistText = document.getElementById('btnConfirmBlacklistText');
        const blacklistReasonInput = document.getElementById('blacklistReasonInput');

        function openBlacklistModal() {
            if (modalBlacklistGuest) {
                modalBlacklistGuest.classList.remove('hidden');
                modalBlacklistGuest.classList.add('flex');
            }
        }

        function closeBlacklistModal() {
            if (modalBlacklistGuest) {
                modalBlacklistGuest.classList.add('hidden');
                modalBlacklistGuest.classList.remove('flex');
            }
        }

        if (btnOpenBlacklistModal) btnOpenBlacklistModal.addEventListener('click', openBlacklistModal);
        if (btnCancelBlacklist) btnCancelBlacklist.addEventListener('click', closeBlacklistModal);
        if (backdropBlacklistGuest) backdropBlacklistGuest.addEventListener('click', closeBlacklistModal);

        if (btnConfirmBlacklist) {
            btnConfirmBlacklist.addEventListener('click', async () => {
                btnConfirmBlacklist.disabled = true;
                if (btnConfirmBlacklistText) btnConfirmBlacklistText.textContent = 'Menyimpan...';

                try {
                    const formData = new URLSearchParams();
                    formData.append('csrf_token', window.CSRF_TOKEN || '');
                    formData.append('action', 'add');
                    formData.append('format', 'json');
                    formData.append('name', <?= json_for_js($order['customer_name'] ?? 'Guest') ?>);
                    formData.append('phone', <?= json_for_js($order['customer_phone'] ?? '') ?>);
                    formData.append('email', <?= json_for_js($order['customer_email'] ?? '') ?>);
                    formData.append('order_code', <?= json_for_js($order['code'] ?? '') ?>);
                    formData.append('reason', blacklistReasonInput ? blacklistReasonInput.value : '');

                    const res = await fetch('<?= base_url('controllers/OrderController.php?action=blacklist') ?>', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await res.json();

                    if (data && data.success) {
                        alert('Tamu berhasil dimasukkan ke Daftar Hitam.');
                        window.location.reload();
                    } else {
                        alert(data?.message || 'Gagal menambahkan ke daftar hitam.');
                        btnConfirmBlacklist.disabled = false;
                        if (btnConfirmBlacklistText) btnConfirmBlacklistText.textContent = 'Ya, Blacklist';
                    }
                } catch (err) {
                    console.error(err);
                    alert('Terjadi kesalahan saat memproses blacklist.');
                    btnConfirmBlacklist.disabled = false;
                    if (btnConfirmBlacklistText) btnConfirmBlacklistText.textContent = 'Ya, Blacklist';
                }
            });
        }

        // Eksekusi Pembatalan via AJAX saat Konfirmasi
        if (btnConfirmCancel) {
            btnConfirmCancel.addEventListener('click', async () => {
                btnConfirmCancel.disabled = true;
                if (btnConfirmText) btnConfirmText.textContent = 'Memproses...';

                try {
                    const orderCode = '<?= htmlspecialchars($order['code'] ?? '', ENT_QUOTES) ?>';
                    const body = new URLSearchParams({
                        code: orderCode,
                        status: 'batal',
                        format: 'json',
                        csrf_token: window.CSRF_TOKEN || ''
                    });
                    const res = await fetch('<?= base_url('controllers/OrderController.php?action=update_status') ?>', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-Token': window.CSRF_TOKEN || ''
                        },
                        body
                    });
                    const data = await res.json();

                    if (data && data.success) {
                        closeConfirmModal();
                        openSuccessModal();
                    } else {
                        alert(data?.message || 'Gagal membatalkan pesanan. Silakan coba lagi.');
                        btnConfirmCancel.disabled = false;
                        if (btnConfirmText) btnConfirmText.textContent = 'Ya, Batalkan';
                    }
                } catch (err) {
                    console.error(err);
                    alert('Terjadi kesalahan saat memproses pembatalan.');
                    btnConfirmCancel.disabled = false;
                    if (btnConfirmText) btnConfirmText.textContent = 'Ya, Batalkan';
                }
            });
        }

        // Modal Hapus Riwayat Pesanan (status Terjual / Batal)
        const btnOpenDeleteHistory = document.getElementById('btnOpenDeleteHistoryModal');
        const modalDeleteHistory = document.getElementById('modalDeleteHistoryConfirm');
        const backdropDeleteHistory = document.getElementById('backdropDeleteHistory');
        const btnCancelDeleteHistory = document.getElementById('btnCancelDeleteHistory');
        const btnConfirmDeleteHistory = document.getElementById('btnConfirmDeleteHistory');
        const formDeleteOrderHistory = document.getElementById('formDeleteOrderHistory');

        function openDeleteHistoryModal() {
            if (!modalDeleteHistory) return;
            modalDeleteHistory.classList.remove('hidden');
            modalDeleteHistory.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeDeleteHistoryModal() {
            if (!modalDeleteHistory) return;
            modalDeleteHistory.classList.add('hidden');
            modalDeleteHistory.classList.remove('flex');
            document.body.style.overflow = '';
        }

        if (btnOpenDeleteHistory && formDeleteOrderHistory) {
            btnOpenDeleteHistory.addEventListener('click', openDeleteHistoryModal);
        }
        if (btnCancelDeleteHistory) {
            btnCancelDeleteHistory.addEventListener('click', closeDeleteHistoryModal);
        }
        if (backdropDeleteHistory) {
            backdropDeleteHistory.addEventListener('click', closeDeleteHistoryModal);
        }
        if (btnConfirmDeleteHistory && formDeleteOrderHistory) {
            btnConfirmDeleteHistory.addEventListener('click', () => {
                btnConfirmDeleteHistory.disabled = true;
                btnConfirmDeleteHistory.textContent = 'Menghapus...';
                formDeleteOrderHistory.submit();
            });
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modalDeleteHistory && !modalDeleteHistory.classList.contains('hidden')) {
                closeDeleteHistoryModal();
            }
        });
    </script>
</body>
</html>

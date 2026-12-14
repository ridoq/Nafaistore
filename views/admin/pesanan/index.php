<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/config/database.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/order-model.php';
require_once APP_ROOT . '/views/includes/blacklist-model.php';
require_once APP_ROOT . '/views/includes/product-model.php';

require_auth();

$page_title = 'Pemesanan — Admin NAFA iSTORE';
$admin_page = 'pesanan';
$orders = get_orders();
$stats = get_order_stats();
$blacklistCount = count(get_blacklist());

$products = get_db_products();
$secondNames = [];
foreach ($products as $p) {
    if (($p['condition'] ?? '') === 'Second') {
        $secondNames[] = strtolower(trim($p['name']));
    }
}

$orders_with_type = [];
foreach ($orders as $ord) {
    $pName = strtolower(trim($ord['product_name'] ?? ''));
    $note = strtolower($ord['note'] ?? '');
    $isSecond = false;
    if (strpos($note, 'second') !== false || strpos($note, 'bekas') !== false) {
        $isSecond = true;
    } elseif (in_array($pName, $secondNames, true)) {
        $isSecond = true;
    } elseif (strtolower($ord['condition'] ?? '') === 'second') {
        $isSecond = true;
    }
    $ord['product_type'] = $isSecond ? 'Second' : 'Baru';
    $orders_with_type[] = $ord;
}
$orders = $orders_with_type;

$available_years = [];
foreach ($orders as $ord) {
    $dateStr = $ord['created_at'] ?? $ord['pickup_date'] ?? '';
    if (!empty($dateStr) && strlen($dateStr) >= 4) {
        $y = substr($dateStr, 0, 4);
        if (!in_array($y, $available_years, true)) {
            $available_years[] = $y;
        }
    }
}
if (!in_array(date('Y'), $available_years, true)) {
    $available_years[] = date('Y');
}
rsort($available_years);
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
    <!-- Backdrop mobile -->
    <div id="adminSbBackdrop" class="fixed inset-0 z-40 hidden bg-black/40 sm:hidden"></div>

    <?php require_once APP_ROOT . '/views/includes/sidebar-admin.php'; ?>

    <div class="flex flex-1 flex-col overflow-hidden w-full">
        <?php require_once APP_ROOT . '/views/includes/topbar-admin.php'; ?>

        <main class="flex-1 overflow-y-auto p-6 sm:p-8 w-full">
            <div class="admin-content-container w-full">
                
                <!-- Page Title Header (Tanpa info total pesanan pojok kanan) -->
                <div class="mb-6">
                    <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Pemesanan</h1>
                    <p class="mt-1 text-sm text-neutral-500">Kelola reservasi dan transaksi pickup in store.</p>
                </div>

                <!-- Stats Bar Konsisten (Monokrom & Elegan, 3 Kolom) -->
                <?php $hasWaitingOrders = ($stats['menunggu'] > 0); ?>
                <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-2xl border <?= $hasWaitingOrders ? 'border-[#C5B595] bg-cream shadow-sm' : 'border-silver-200 bg-white shadow-2xs' ?> p-5 transition">
                        <p class="text-[11px] font-semibold uppercase tracking-wider <?= $hasWaitingOrders ? 'text-neutral-700' : 'text-neutral-400' ?>">Produk Dipesan</p>
                        <p class="mt-2 text-2xl font-bold text-ink"><?= $stats['menunggu'] ?> <span class="text-xs <?= $hasWaitingOrders ? 'font-medium text-neutral-600' : 'font-normal text-neutral-400' ?>">pesanan</span></p>
                    </div>
                    <div class="rounded-2xl border border-silver-200 bg-white p-5 shadow-2xs">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Produk Terjual</p>
                        <p class="mt-2 text-2xl font-bold text-ink"><?= $stats['selesai'] ?> <span class="text-xs font-normal text-neutral-400">pesanan</span></p>
                    </div>
                    <div class="rounded-2xl border border-silver-200 bg-white p-5 shadow-2xs">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Total Pesanan</p>
                        <p class="mt-2 text-2xl font-bold text-ink"><?= $stats['total'] ?> <span class="text-xs font-normal text-neutral-400">transaksi</span></p>
                    </div>
                </div>

                <!-- Filter & Action Bar: Search, Status, Sort, Export Excel -->
                <div class="mb-4 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                    <!-- Search & Filter Controls -->
                    <div class="flex flex-1 flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center">
                        <div class="relative w-full sm:flex-1 sm:max-w-xs sm:min-w-[210px]">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                            <input
                                type="text"
                                id="orderSearch"
                                placeholder="Cari kode, nama, nomor, unit..."
                                class="h-10 w-full rounded-xl border border-silver-200 bg-white pl-10 pr-3.5 text-xs text-ink placeholder:text-neutral-400 focus:border-ink focus:outline-none focus:ring-1 focus:ring-ink transition"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 w-full sm:w-auto sm:flex sm:flex-wrap sm:items-center">
                            <div class="w-full sm:w-36">
                                <select id="sortFilter" data-title="Urutkan" data-default-val="newest" class="m-0 h-10 w-full rounded-xl text-xs font-medium text-neutral-700">
                                    <option value="" disabled hidden>Urutkan</option>
                                    <option value="newest" selected>Terbaru</option>
                                    <option value="oldest">Terlama</option>
                                    <option value="price_desc">Total Tertinggi</option>
                                    <option value="price_asc">Total Terendah</option>
                                </select>
                            </div>

                            <div class="w-full sm:w-32">
                                <select id="typeFilter" class="m-0 h-10 w-full rounded-xl text-xs font-medium text-neutral-700">
                                    <option value="all">Semua Tipe</option>
                                    <option value="Baru">Baru</option>
                                    <option value="Second">Second</option>
                                </select>
                            </div>

                            <!-- Filter Periode (Apple iOS Wheel Picker: Bulan & Tahun) -->
                            <div class="relative w-full sm:w-40" id="periodPickerWrap">
                                <button
                                    type="button"
                                    id="periodPickerBtn"
                                    onclick="togglePeriodPicker(event)"
                                    class="flex h-10 w-full items-center justify-between rounded-xl border border-silver-200 bg-white px-3.5 text-xs font-medium text-ink shadow-sm transition hover:border-silver-300 hover:bg-neutral-50/90 focus:outline-none focus:ring-2 focus:ring-ink/10 cursor-pointer select-none"
                                    aria-haspopup="dialog"
                                    aria-expanded="false"
                                >
                                    <span id="periodPickerBtnLabel" class="truncate font-medium text-ink">Periode</span>
                                    <svg id="periodPickerChevron" class="h-4 w-4 text-neutral-400 transition-transform duration-200 shrink-0 ml-1.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>

                                <!-- Apple iOS Wheel Popover -->
                                <div
                                    id="periodPickerPopover"
                                    class="absolute left-0 sm:left-auto sm:right-0 top-full mt-2 hidden w-72 max-w-[calc(100vw-2.5rem)] sm:w-80 rounded-2xl border border-silver-200 bg-white p-4 shadow-2xl ring-1 ring-black/5 z-50 origin-top select-none transition-all duration-150"
                                >
                                    <div class="flex items-center justify-between border-b border-silver-200 pb-3 mb-3">
                                        <div>
                                            <p class="text-xs font-bold text-ink">Filter Periode</p>
                                            <p class="text-[11px] text-neutral-400">Pilih bulan &amp; tahun</p>
                                        </div>
                                        <button
                                            type="button"
                                            onclick="resetPeriodPicker(event)"
                                            class="text-xs font-semibold text-neutral-500 hover:text-ink hover:underline cursor-pointer"
                                        >
                                            Reset
                                        </button>
                                    </div>

                                    <!-- 2-Column Wheel Roller -->
                                    <div class="relative h-44 w-full overflow-hidden rounded-xl bg-silver-50 border border-silver-200/70">
                                        <!-- Center Selection Indicator (Apple Bar) -->
                                        <div class="pointer-events-none absolute inset-x-2 top-1/2 -translate-y-1/2 h-10 rounded-xl bg-white border border-silver-200/90 shadow-2xs z-0"></div>

                                        <!-- Top & Bottom Gradient Vignette Fade -->
                                        <div class="pointer-events-none absolute inset-x-0 top-0 h-16 bg-gradient-to-b from-silver-50 via-silver-50/80 to-transparent z-10"></div>
                                        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-silver-50 via-silver-50/80 to-transparent z-10"></div>

                                        <!-- Wheels -->
                                        <div class="relative z-10 flex h-full">
                                            <!-- Kolom Bulan -->
                                            <div id="wheelMonths" class="flex-1 overflow-y-auto no-scrollbar scroll-smooth py-[68px] text-center" style="scroll-snap-type: y mandatory;"></div>

                                            <!-- Divider Vertikal Halus -->
                                            <div class="w-px h-full bg-silver-200/50 relative z-10"></div>

                                            <!-- Kolom Tahun -->
                                            <div id="wheelYears" class="w-24 sm:w-32 overflow-y-auto no-scrollbar scroll-smooth py-[68px] text-center" style="scroll-snap-type: y mandatory;"></div>
                                        </div>
                                    </div>

                                    <!-- Action Footer -->
                                    <div class="mt-3.5 flex items-center justify-between gap-2 pt-3 border-t border-silver-200">
                                        <span id="periodPreviewText" class="text-xs font-semibold text-neutral-700 truncate">Semua Periode</span>
                                        <button
                                            type="button"
                                            onclick="applyPeriodPicker(event)"
                                            class="rounded-full bg-ink px-4 py-1.5 text-xs font-semibold text-white transition hover:bg-neutral-800 shadow-sm cursor-pointer shrink-0"
                                        >
                                            Terapkan
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="w-full sm:w-36">
                                <select id="statusFilter" class="m-0 h-10 w-full rounded-xl text-xs font-medium text-neutral-700">
                                    <option value="all">Semua Status</option>
                                    <option value="Menunggu">Dipesan</option>
                                    <option value="Selesai">Terjual</option>
                                    <option value="Batal">Batal</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Export Excel -->
                    <div class="flex items-center gap-2 w-full sm:w-auto sm:self-start xl:self-auto">
                        <button
                            type="button"
                            id="btnExportExcel"
                            class="inline-flex h-10 w-full sm:w-auto items-center justify-center gap-2 rounded-xl border border-silver-200 bg-white px-4 text-xs font-semibold text-neutral-700 shadow-2xs transition hover:border-ink hover:text-ink hover:bg-silver-100 cursor-pointer"
                            title="Export data pemesanan ke file Excel (CSV)"
                        >
                            <svg class="h-4 w-4 text-neutral-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Export Excel</span>
                        </button>
                    </div>
                </div>

                <!-- Table Container Card -->
                <div class="overflow-hidden rounded-2xl border border-silver-200 bg-white shadow-2xs">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[780px] text-left text-sm" id="orderTable">
                            <thead class="border-b border-silver-200 bg-silver-100/70 text-xs uppercase tracking-wider text-neutral-400">
                                <tr>
                                    <th class="px-5 py-3.5 font-semibold">Kode & Tgl</th>
                                    <th class="px-5 py-3.5 font-semibold">Customer</th>
                                    <th class="px-5 py-3.5 font-semibold">Unit iPhone</th>
                                    <th class="px-5 py-3.5 font-semibold">Tipe Produk</th>
                                    <th class="px-5 py-3.5 font-semibold">Total Tagihan</th>
                                    <th class="px-5 py-3.5 font-semibold">Jadwal Pickup</th>
                                    <th class="px-5 py-3.5 font-semibold">Status</th>
                                    <th class="px-5 py-3.5 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-silver-200 text-neutral-600" id="orderTableBody">
                                <!-- Konten baris di-render dinamis oleh JavaScript -->
                            </tbody>
                        </table>
                    </div>

                    <!-- State Kosong jika hasil filter nihil -->
                    <div id="emptyOrderState" class="hidden px-6 py-12 text-center text-xs text-neutral-400">
                        Tidak ada pesanan yang sesuai dengan filter pencarian.
                    </div>

                    <!-- Pagination Bar (Per 10 Data) -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 py-3.5 border-t border-silver-200 bg-white" id="paginationContainer">
                        <p class="text-xs text-neutral-500" id="paginationInfo">
                            Menampilkan <span id="pageStart" class="font-semibold text-ink">0</span>–<span id="pageEnd" class="font-semibold text-ink">0</span> dari <span id="totalFiltered" class="font-semibold text-ink">0</span> pesanan
                        </p>
                        <div class="flex flex-wrap items-center gap-1.5" id="paginationNav">
                            <!-- Tombol navigasi Previous, Halaman, Next di-render di sini -->
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- Modal Konfirmasi Export Excel -->
    <div id="modalExportConfirm" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="exportModalTitle">
        <div id="backdropExportConfirm" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <div class="relative w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-cream text-ink">
                <svg class="h-5 w-5 text-ink" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <h3 id="exportModalTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Export Data Pesanan?</h3>
            <p id="exportModalDesc" class="mt-2 text-center text-sm font-normal leading-relaxed text-neutral-500">
                Sebanyak <span id="exportConfirmCount">0</span> data pemesanan akan diunduh ke file Excel (.csv).
            </p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" id="btnCancelExport" class="rounded-full border border-silver-300 bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95">
                    Batal
                </button>
                <button type="button" id="btnConfirmExport" class="inline-flex items-center justify-center rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 active:scale-95">
                    Ya, Export
                </button>
            </div>
        </div>
    </div>

    <!-- Custom Select Component -->
    <script src="<?= asset('js/components/custom-select.js') ?>"></script>

    <!-- Data Mentah dari PHP untuk Client-side Controller -->
    <script>
        const ALL_ORDERS = <?= json_encode($orders, JSON_UNESCAPED_UNICODE) ?>;
        const DETAIL_BASE_URL = <?= json_encode(base_url('views/admin/pesanan/detail.php')) ?>;
        const AVAILABLE_YEARS = <?= json_encode($available_years) ?>;
        const ITEMS_PER_PAGE = 10;
        let currentPage = 1;
        let filteredOrders = [...ALL_ORDERS];

        // Format Angka ke Rupiah
        function formatRp(val) {
            return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
        }

        // Format Tanggal
        function formatDate(str) {
            if (!str) return '—';
            const d = new Date(str.replace(' ', 'T'));
            if (isNaN(d.getTime())) return str;
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const day = String(d.getDate()).padStart(2, '0');
            const mon = months[d.getMonth()];
            const year = d.getFullYear();
            const hours = String(d.getHours()).padStart(2, '0');
            const mins = String(d.getMinutes()).padStart(2, '0');
            return `${day} ${mon} ${year}, ${hours}:${mins}`;
        }

        // Format Jadwal Pengambilan (dengan nama hari)
        function formatPickupDate(str) {
            if (!str || str === '—') return '—';
            const d = new Date(str + (str.length <= 10 ? 'T00:00:00' : ''));
            if (isNaN(d.getTime())) return str;
            const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const dayName = days[d.getDay()];
            const day = d.getDate();
            const mon = months[d.getMonth()];
            const year = d.getFullYear();
            return `${dayName}, ${day} ${mon} ${year}`;
        }

        // Escape HTML
        function escapeHtml(text) {
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return String(text ?? '').replace(/[&<>"']/g, m => map[m]);
        }

        // Apple iOS Wheel Picker Data & State
        const MONTH_LIST = [
            { val: 'all', label: 'Semua Bulan', short: 'Semua' },
            { val: '01', label: 'Januari', short: 'Jan' },
            { val: '02', label: 'Februari', short: 'Feb' },
            { val: '03', label: 'Maret', short: 'Mar' },
            { val: '04', label: 'April', short: 'Apr' },
            { val: '05', label: 'Mei', short: 'Mei' },
            { val: '06', label: 'Juni', short: 'Jun' },
            { val: '07', label: 'Juli', short: 'Jul' },
            { val: '08', label: 'Agustus', short: 'Agu' },
            { val: '09', label: 'September', short: 'Sep' },
            { val: '10', label: 'Oktober', short: 'Okt' },
            { val: '11', label: 'November', short: 'Nov' },
            { val: '12', label: 'Desember', short: 'Des' }
        ];

        const YEAR_LIST = [
            { val: 'all', label: 'Semua Tahun' },
            ...AVAILABLE_YEARS.map(y => ({ val: String(y), label: String(y) }))
        ];

        let selectedPeriodMonth = 'all';
        let selectedPeriodYear = 'all';
        let tempPeriodMonth = 'all';
        let tempPeriodYear = 'all';
        let isPeriodPickerOpen = false;

        function initPeriodWheels() {
            const mWheel = document.getElementById('wheelMonths');
            const yWheel = document.getElementById('wheelYears');
            if (!mWheel || !yWheel) return;

            // Render Month Items
            mWheel.innerHTML = MONTH_LIST.map((m, idx) => `
                <div
                    class="wheel-item flex h-10 items-center justify-center text-xs font-medium cursor-pointer transition-all duration-150 select-none text-neutral-400"
                    style="scroll-snap-align: center;"
                    data-type="month"
                    data-val="${m.val}"
                    data-idx="${idx}"
                    onclick="selectWheelMonth(${idx})"
                >
                    ${escapeHtml(m.label)}
                </div>
            `).join('');

            // Render Year Items
            yWheel.innerHTML = YEAR_LIST.map((y, idx) => `
                <div
                    class="wheel-item flex h-10 items-center justify-center text-xs font-medium cursor-pointer transition-all duration-150 select-none text-neutral-400"
                    style="scroll-snap-align: center;"
                    data-type="year"
                    data-val="${y.val}"
                    data-idx="${idx}"
                    onclick="selectWheelYear(${idx})"
                >
                    ${escapeHtml(y.label)}
                </div>
            `).join('');

            // Scroll Listeners
            let mScrollTimeout = null;
            mWheel.addEventListener('scroll', () => {
                clearTimeout(mScrollTimeout);
                mScrollTimeout = setTimeout(() => {
                    const idx = Math.max(0, Math.min(MONTH_LIST.length - 1, Math.round(mWheel.scrollTop / 40)));
                    onMonthWheelSettled(idx);
                }, 60);
            });

            let yScrollTimeout = null;
            yWheel.addEventListener('scroll', () => {
                clearTimeout(yScrollTimeout);
                yScrollTimeout = setTimeout(() => {
                    const idx = Math.max(0, Math.min(YEAR_LIST.length - 1, Math.round(yWheel.scrollTop / 40)));
                    onYearWheelSettled(idx);
                }, 60);
            });

            updateWheelStyles();
        }

        function selectWheelMonth(idx) {
            const mWheel = document.getElementById('wheelMonths');
            if (mWheel) {
                mWheel.scrollTo({ top: idx * 40, behavior: 'smooth' });
            }
            onMonthWheelSettled(idx);
        }

        function selectWheelYear(idx) {
            const yWheel = document.getElementById('wheelYears');
            if (yWheel) {
                yWheel.scrollTo({ top: idx * 40, behavior: 'smooth' });
            }
            onYearWheelSettled(idx);
        }

        function onMonthWheelSettled(idx) {
            tempPeriodMonth = MONTH_LIST[idx]?.val || 'all';
            updateWheelStyles();
            updatePeriodPreview();
        }

        function onYearWheelSettled(idx) {
            tempPeriodYear = YEAR_LIST[idx]?.val || 'all';
            updateWheelStyles();
            updatePeriodPreview();
        }

        function updateWheelStyles() {
            const mWheel = document.getElementById('wheelMonths');
            const yWheel = document.getElementById('wheelYears');

            if (mWheel) {
                const items = mWheel.querySelectorAll('.wheel-item');
                items.forEach(el => {
                    if (el.dataset.val === tempPeriodMonth) {
                        el.className = 'wheel-item flex h-10 items-center justify-center text-sm font-bold text-ink scale-105 cursor-pointer transition-all duration-150 select-none';
                    } else {
                        el.className = 'wheel-item flex h-10 items-center justify-center text-xs font-medium text-neutral-400 hover:text-neutral-600 cursor-pointer transition-all duration-150 select-none';
                    }
                });
            }

            if (yWheel) {
                const items = yWheel.querySelectorAll('.wheel-item');
                items.forEach(el => {
                    if (el.dataset.val === tempPeriodYear) {
                        el.className = 'wheel-item flex h-10 items-center justify-center text-sm font-bold text-ink scale-105 cursor-pointer transition-all duration-150 select-none';
                    } else {
                        el.className = 'wheel-item flex h-10 items-center justify-center text-xs font-medium text-neutral-400 hover:text-neutral-600 cursor-pointer transition-all duration-150 select-none';
                    }
                });
            }
        }

        function updatePeriodPreview() {
            const prevEl = document.getElementById('periodPreviewText');
            if (!prevEl) return;

            const mObj = MONTH_LIST.find(m => m.val === tempPeriodMonth);
            const yObj = YEAR_LIST.find(y => y.val === tempPeriodYear);

            if (tempPeriodMonth === 'all' && tempPeriodYear === 'all') {
                prevEl.textContent = 'Semua Periode';
            } else if (tempPeriodMonth !== 'all' && tempPeriodYear === 'all') {
                prevEl.textContent = mObj ? mObj.label : 'Bulan';
            } else if (tempPeriodMonth === 'all' && tempPeriodYear !== 'all') {
                prevEl.textContent = 'Tahun ' + tempPeriodYear;
            } else {
                prevEl.textContent = (mObj ? mObj.label : '') + ' ' + tempPeriodYear;
            }
        }

        function syncWheelsTo(monthVal, yearVal) {
            tempPeriodMonth = monthVal;
            tempPeriodYear = yearVal;

            const mIdx = Math.max(0, MONTH_LIST.findIndex(m => m.val === monthVal));
            const yIdx = Math.max(0, YEAR_LIST.findIndex(y => y.val === yearVal));

            const mWheel = document.getElementById('wheelMonths');
            const yWheel = document.getElementById('wheelYears');

            if (mWheel) mWheel.scrollTop = mIdx * 40;
            if (yWheel) yWheel.scrollTop = yIdx * 40;

            updateWheelStyles();
            updatePeriodPreview();
        }

        function closeAllCustomSelects() {
            document.querySelectorAll('.custom-select-menu:not(.hidden)').forEach(m => {
                m.classList.add('hidden');
                const wrap = m.closest('.custom-select-wrapper');
                if (wrap) {
                    const trg = wrap.querySelector('.custom-select-trigger');
                    const chv = wrap.querySelector('.custom-select-chevron');
                    if (trg) trg.setAttribute('aria-expanded', 'false');
                    if (chv) chv.classList.remove('rotate-180');
                }
            });
        }

        function togglePeriodPicker(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            const popover = document.getElementById('periodPickerPopover');
            const chevron = document.getElementById('periodPickerChevron');
            const btn = document.getElementById('periodPickerBtn');
            if (!popover) return;

            // Tutup semua custom select lain beserta reset chevron
            closeAllCustomSelects();

            const willOpen = popover.classList.contains('hidden');
            if (willOpen) {
                popover.classList.remove('hidden');
                if (chevron) chevron.classList.add('rotate-180');
                if (btn) btn.setAttribute('aria-expanded', 'true');
                isPeriodPickerOpen = true;
                syncWheelsTo(selectedPeriodMonth, selectedPeriodYear);
            } else {
                closePeriodPicker();
            }
        }

        function closePeriodPicker() {
            const popover = document.getElementById('periodPickerPopover');
            const chevron = document.getElementById('periodPickerChevron');
            const btn = document.getElementById('periodPickerBtn');
            if (!popover) return;

            popover.classList.add('hidden');
            if (chevron) chevron.classList.remove('rotate-180');
            if (btn) btn.setAttribute('aria-expanded', 'false');
            isPeriodPickerOpen = false;
        }

        window.closePeriodPicker = closePeriodPicker;

        function resetPeriodPicker(e) {
            if (e) e.stopPropagation();
            selectedPeriodMonth = 'all';
            selectedPeriodYear = 'all';
            syncWheelsTo('all', 'all');
            updatePeriodTriggerLabel();
            applyFilters();
            closePeriodPicker();
        }

        function applyPeriodPicker(e) {
            if (e) e.stopPropagation();
            selectedPeriodMonth = tempPeriodMonth;
            selectedPeriodYear = tempPeriodYear;
            updatePeriodTriggerLabel();
            applyFilters();
            closePeriodPicker();
        }

        function updatePeriodTriggerLabel() {
            const labelEl = document.getElementById('periodPickerBtnLabel');
            if (!labelEl) return;

            const mObj = MONTH_LIST.find(m => m.val === selectedPeriodMonth);
            const yObj = YEAR_LIST.find(y => y.val === selectedPeriodYear);

            if (selectedPeriodMonth === 'all' && selectedPeriodYear === 'all') {
                labelEl.textContent = 'Periode';
            } else if (selectedPeriodMonth !== 'all' && selectedPeriodYear === 'all') {
                labelEl.textContent = mObj ? mObj.short : 'Bulan';
            } else if (selectedPeriodMonth === 'all' && selectedPeriodYear !== 'all') {
                labelEl.textContent = selectedPeriodYear;
            } else {
                labelEl.textContent = (mObj ? mObj.short : '') + ' ' + selectedPeriodYear;
            }
        }

        // Filter & Sort Engine
        function applyFilters() {
            const searchQuery = document.getElementById('orderSearch').value.trim().toLowerCase();
            const typeFilter = document.getElementById('typeFilter').value;
            const statusFilter = document.getElementById('statusFilter').value;
            const sortFilter = document.getElementById('sortFilter').value;

            // 1. Search, Type, Status, & Period Filtering
            filteredOrders = ALL_ORDERS.filter(order => {
                const matchSearch = !searchQuery ||
                    (order.code && order.code.toLowerCase().includes(searchQuery)) ||
                    (order.customer_name && order.customer_name.toLowerCase().includes(searchQuery)) ||
                    (order.customer_phone && order.customer_phone.toLowerCase().includes(searchQuery)) ||
                    (order.product_name && order.product_name.toLowerCase().includes(searchQuery)) ||
                    (order.product_type && order.product_type.toLowerCase().includes(searchQuery)) ||
                    (order.color && order.color.toLowerCase().includes(searchQuery)) ||
                    (order.storage && order.storage.toLowerCase().includes(searchQuery));

                const matchType = (typeFilter === 'all') || ((order.product_type || 'Baru') === typeFilter);

                const matchStatus = (statusFilter === 'all') || (order.status === statusFilter);

                const orderDateStr = order.created_at || order.pickup_date || '';
                const orderYear = orderDateStr.length >= 4 ? orderDateStr.slice(0, 4) : '';
                const orderMonth = orderDateStr.length >= 7 ? orderDateStr.slice(5, 7) : '';

                const matchMonth = (selectedPeriodMonth === 'all') || (orderMonth === selectedPeriodMonth);
                const matchYear = (selectedPeriodYear === 'all') || (orderYear === selectedPeriodYear);
                const matchPeriod = matchMonth && matchYear;

                return matchSearch && matchType && matchStatus && matchPeriod;
            });

            // 2. Sorting
            filteredOrders.sort((a, b) => {
                if (sortFilter === 'newest') {
                    return new Date(b.created_at || 0) - new Date(a.created_at || 0);
                } else if (sortFilter === 'oldest') {
                    return new Date(a.created_at || 0) - new Date(b.created_at || 0);
                } else if (sortFilter === 'price_desc') {
                    return Number(b.price || 0) - Number(a.price || 0);
                } else if (sortFilter === 'price_asc') {
                    return Number(a.price || 0) - Number(b.price || 0);
                }
                return 0;
            });

            // Reset ke halaman 1 saat filter berubah
            currentPage = 1;
            renderTable();
        }

        // Render Table & Pagination
        function renderTable() {
            const tbody = document.getElementById('orderTableBody');
            const emptyState = document.getElementById('emptyOrderState');
            const paginationContainer = document.getElementById('paginationContainer');
            const totalCount = filteredOrders.length;

            if (totalCount === 0) {
                tbody.innerHTML = '';
                emptyState.classList.remove('hidden');
                paginationContainer.classList.add('hidden');
                return;
            }

            emptyState.classList.add('hidden');
            paginationContainer.classList.remove('hidden');

            const totalPages = Math.ceil(totalCount / ITEMS_PER_PAGE) || 1;
            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            const startIndex = (currentPage - 1) * ITEMS_PER_PAGE;
            const endIndex = Math.min(startIndex + ITEMS_PER_PAGE, totalCount);
            const pageItems = filteredOrders.slice(startIndex, endIndex);

            // Render Rows (Status Badge: Menunggu cream, Selesai emerald, Batal red)
            tbody.innerHTML = pageItems.map(order => {
                const cleanPhone = (order.customer_phone || '').replace(/[^0-9]/g, '');

                // Status Badge
                const st = (order.status || 'Menunggu').toLowerCase();
                let statusBadgeHtml = '';
                if (st === 'selesai') {
                    statusBadgeHtml = `<span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 border border-emerald-200/80">Terjual</span>`;
                } else if (st === 'batal') {
                    statusBadgeHtml = `<span class="inline-flex items-center rounded-full bg-red-50 px-2.5 py-0.5 text-[11px] font-semibold text-red-700 border border-red-200/80">Batal</span>`;
                } else {
                    statusBadgeHtml = `<span class="inline-flex items-center rounded-full bg-cream px-2.5 py-0.5 text-[11px] font-semibold text-neutral-800 border border-silver-300">Dipesan</span>`;
                }

                return `
                    <tr class="hover:bg-silver-100/50 transition">
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <p class="font-semibold text-ink text-sm">${escapeHtml(order.code)}</p>
                            <p class="text-[11px] text-neutral-400 mt-0.5">${formatDate(order.created_at)}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-medium text-ink text-sm">${escapeHtml(order.customer_name)}</p>
                            ${cleanPhone ? `<a href="https://wa.me/${cleanPhone}" target="_blank" class="text-xs text-neutral-400 hover:text-ink underline">${escapeHtml(order.customer_phone)}</a>` : ''}
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-medium text-ink text-sm">${escapeHtml(order.product_name)}</p>
                            <p class="text-xs text-neutral-400 mt-0.5">${escapeHtml(order.storage)} · ${escapeHtml(order.color)}</p>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                            <span class="font-medium ${order.product_type === 'Second' ? 'text-neutral-600' : 'text-ink'}">${escapeHtml(order.product_type || 'Baru')}</span>
                        </td>
                        <td class="px-5 py-3.5 font-bold text-ink whitespace-nowrap text-sm">
                            ${formatRp(order.price)}
                        </td>
                        <td class="px-5 py-3.5 text-xs whitespace-nowrap">
                            <p class="font-medium text-ink">${formatPickupDate(order.pickup_date)}</p>
                            <p class="text-neutral-400 mt-0.5">${escapeHtml(order.pickup_time || '—')}</p>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            ${statusBadgeHtml}
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <a href="${DETAIL_BASE_URL}?code=${encodeURIComponent(order.code)}" class="rounded-full border border-silver-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-neutral-700 shadow-2xs transition hover:border-ink hover:text-ink hover:bg-silver-100">
                                Detail
                            </a>
                        </td>
                    </tr>
                `;
            }).join('');

            // Update Info Pagination
            document.getElementById('pageStart').textContent = totalCount > 0 ? startIndex + 1 : 0;
            document.getElementById('pageEnd').textContent = endIndex;
            document.getElementById('totalFiltered').textContent = totalCount;

            // Render Pagination Buttons
            renderPaginationButtons(totalPages);
        }

        function renderPaginationButtons(totalPages) {
            const nav = document.getElementById('paginationNav');
            if (totalPages <= 1) {
                nav.innerHTML = '';
                return;
            }

            let buttonsHtml = '';

            // Tombol Sebelumnya
            const prevDisabled = currentPage === 1;
            buttonsHtml += `
                <button
                    type="button"
                    onclick="goToPage(${currentPage - 1})"
                    ${prevDisabled ? 'disabled' : ''}
                    class="rounded-xl border border-silver-200 bg-white px-3 py-1.5 text-xs font-semibold ${prevDisabled ? 'opacity-40 cursor-not-allowed text-neutral-400' : 'text-neutral-700 hover:border-ink hover:text-ink cursor-pointer'} transition shadow-2xs"
                >
                    ← Sebelumnya
                </button>
            `;

            // Tombol Nomor Halaman
            for (let i = 1; i <= totalPages; i++) {
                const isActive = i === currentPage;
                buttonsHtml += `
                    <button
                        type="button"
                        onclick="goToPage(${i})"
                        class="h-8 w-8 rounded-xl text-xs font-semibold transition ${isActive ? 'bg-ink text-white font-bold' : 'border border-silver-200 bg-white text-neutral-600 hover:border-ink hover:text-ink shadow-2xs'} cursor-pointer"
                    >
                        ${i}
                    </button>
                `;
            }

            // Tombol Berikutnya
            const nextDisabled = currentPage === totalPages;
            buttonsHtml += `
                <button
                    type="button"
                    onclick="goToPage(${currentPage + 1})"
                    ${nextDisabled ? 'disabled' : ''}
                    class="rounded-xl border border-silver-200 bg-white px-3 py-1.5 text-xs font-semibold ${nextDisabled ? 'opacity-40 cursor-not-allowed text-neutral-400' : 'text-neutral-700 hover:border-ink hover:text-ink cursor-pointer'} transition shadow-2xs"
                >
                    Berikutnya →
                </button>
            `;

            nav.innerHTML = buttonsHtml;
        }

        function goToPage(page) {
            currentPage = page;
            renderTable();
        }

        // Fitur Export Excel (CSV dengan UTF-8 BOM untuk Microsoft Excel & Google Sheets)
        function exportToExcel() {
            if (!filteredOrders || filteredOrders.length === 0) {
                alert('Tidak ada data pemesanan untuk diexport.');
                return;
            }

            const headers = [
                'Kode Pesanan',
                'Tanggal Pesan',
                'Nama Customer',
                'No WhatsApp',
                'Email',
                'Unit iPhone',
                'Tipe Produk',
                'Kapasitas',
                'Warna',
                'Total Tagihan (Rp)',
                'Jadwal Pickup',
                'Jam Pickup',
                'Status',
                'Catatan'
            ];

            const rows = filteredOrders.map(o => [
                o.code || '',
                o.created_at || '',
                o.customer_name || '',
                o.customer_phone || '',
                o.customer_email || '',
                o.product_name || '',
                o.product_type || 'Baru',
                o.storage || '',
                o.color || '',
                Number(o.price || 0),
                o.pickup_date || '',
                o.pickup_time || '',
                o.status || '',
                (o.note || '').replace(/[\r\n]+/g, ' ')
            ]);

            // Escape CSV cell value
            const csvContent = [headers, ...rows]
                .map(row => row.map(val => {
                    const str = String(val ?? '');
                    if (str.includes(',') || str.includes('"') || str.includes('\n')) {
                        return `"${str.replace(/"/g, '""')}"`;
                    }
                    return str;
                }).join(','))
                .join('\r\n');

            // Prepend UTF-8 BOM (\uFEFF) agar Microsoft Excel langsung membaca teks & aksen dengan benar
            const blob = new Blob(['\uFEFF' + csvContent], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const now = new Date().toISOString().slice(0, 10);
            const a = document.createElement('a');
            a.href = url;
            a.download = `pemesanan-nafaistore-${now}.csv`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }

        // Modal Konfirmasi Export Excel
        const modalExportConfirm = document.getElementById('modalExportConfirm');
        const backdropExportConfirm = document.getElementById('backdropExportConfirm');
        const btnCancelExport = document.getElementById('btnCancelExport');
        const btnConfirmExport = document.getElementById('btnConfirmExport');
        const exportModalTitle = document.getElementById('exportModalTitle');
        const exportModalDesc = document.getElementById('exportModalDesc');

        function openExportModal() {
            if (!modalExportConfirm) return;
            const totalExport = filteredOrders ? filteredOrders.length : 0;
            if (totalExport === 0) {
                if (exportModalTitle) exportModalTitle.textContent = 'Data Pesanan Kosong';
                if (exportModalDesc) exportModalDesc.textContent = 'Tidak ada data pemesanan yang sesuai filter untuk diexport.';
                if (btnConfirmExport) btnConfirmExport.classList.add('hidden');
            } else {
                if (exportModalTitle) exportModalTitle.textContent = 'Export Data Pesanan?';
                if (exportModalDesc) exportModalDesc.textContent = `Sebanyak ${totalExport} data pemesanan akan diunduh ke file Excel (.csv).`;
                if (btnConfirmExport) btnConfirmExport.classList.remove('hidden');
            }
            modalExportConfirm.classList.remove('hidden');
            modalExportConfirm.classList.add('flex');
        }

        function closeExportModal() {
            if (!modalExportConfirm) return;
            modalExportConfirm.classList.add('hidden');
            modalExportConfirm.classList.remove('flex');
        }

        if (btnCancelExport) btnCancelExport.addEventListener('click', closeExportModal);
        if (backdropExportConfirm) backdropExportConfirm.addEventListener('click', closeExportModal);
        if (btnConfirmExport) {
            btnConfirmExport.addEventListener('click', () => {
                closeExportModal();
                exportToExcel();
            });
        }

        // Event Listeners
        document.getElementById('orderSearch').addEventListener('input', applyFilters);
        document.getElementById('typeFilter').addEventListener('change', applyFilters);
        document.getElementById('statusFilter').addEventListener('change', applyFilters);
        document.getElementById('sortFilter').addEventListener('change', applyFilters);
        document.getElementById('btnExportExcel').addEventListener('click', openExportModal);

        // Outside click listeners to close period picker popover
        document.addEventListener('click', e => {
            const wrap = document.getElementById('periodPickerWrap');
            if (wrap && !wrap.contains(e.target)) {
                closePeriodPicker();
            }
        }, true);

        // Outside pointerdown listener (instant response on desktop & mobile touch)
        document.addEventListener('pointerdown', e => {
            const wrap = document.getElementById('periodPickerWrap');
            if (wrap && !wrap.contains(e.target)) {
                closePeriodPicker();
            }
        }, true);

        // Close on Escape key
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                closePeriodPicker();
                closeAllCustomSelects();
                closeExportModal();
            }
        });

        // Inisialisasi awal
        initPeriodWheels();
        applyFilters();
    </script>
</body>
</html>

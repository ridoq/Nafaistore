<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/user-model.php';
require_once APP_ROOT . '/views/includes/blacklist-model.php';

// Otoritas: Super Admin dan Admin toko
require_auth();
$is_super_admin = is_super_admin();

// Tab aktif ('customer' atau 'admin', default 'customer')
// Admin biasa dipaksa selalu 'customer'
$active_tab = $_GET['tab'] ?? 'customer';
if (!$is_super_admin || !in_array($active_tab, ['customer', 'admin'], true)) {
    $active_tab = 'customer';
}

// Filter status customer ('semua' atau 'blacklist', default 'semua')
$active_status = $_GET['status'] ?? 'semua';
if (!in_array($active_status, ['semua', 'blacklist'], true)) {
    $active_status = 'semua';
}

$page_heading = (!$is_super_admin || $active_tab !== 'admin') ? 'Kelola Customer' : 'Kelola Admin';
$page_subheading = (!$is_super_admin || $active_tab !== 'admin') 
    ? 'Daftar pelanggan, riwayat kontak, dan kontrol status blacklist.' 
    : 'Kelola akun administrator toko dan hierarki hak akses sistem.';
$page_title = $page_heading . ' — ' . ($is_super_admin ? 'Super Admin' : 'Admin') . ' NAFA iSTORE';
$admin_page = 'users';

$current_user_id = $_SESSION['user_id'] ?? 0;

// Data Customer & Admin (Admin biasa tidak boleh melihat data akun admin)
$customers = get_all_customers();
$admins = $is_super_admin ? get_admin_users() : [];

$total_customers = count($customers);
$total_admins = count($admins);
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

    <!-- Sidebar -->
    <?php require_once APP_ROOT . '/views/includes/sidebar-admin.php'; ?>

    <div class="flex flex-1 flex-col overflow-hidden w-full">
        <?php require_once APP_ROOT . '/views/includes/topbar-admin.php'; ?>

        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto p-6 sm:p-8 w-full">
            <div class="admin-content-container w-full">
                <!-- Header Halaman -->
                <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between w-full">
                    <div>
                        <h1 id="pageHeading" class="text-2xl font-bold tracking-tight text-ink sm:text-3xl"><?= $page_heading ?></h1>
                        <p id="pageSubheading" class="mt-1 text-sm text-neutral-500"><?= $page_subheading ?></p>
                    </div>
                    <?php if ($is_super_admin): ?>
                    <!-- Tombol Tambah Admin Baru (hanya tampil saat switch Admin aktif) -->
                    <a id="btnTambahAdmin" href="<?= base_url('views/admin/users/tambah.php') ?>" class="<?= $active_tab === 'admin' ? 'inline-flex' : 'hidden' ?> items-center gap-2 rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 self-start sm:self-auto cursor-pointer">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 4v16m8-8H4"/></svg>
                        Tambah Admin Baru
                    </a>
                    <?php endif; ?>
                </div>

                <!-- Flash Notification -->
                <?php if (!empty($_GET['msg'])): ?>
                    <div class="mb-6 rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-xs font-semibold text-emerald-800 flex items-center justify-between">
                        <span class="flex items-center gap-2">
                            <span>✓</span>
                            <?= htmlspecialchars($_GET['msg']) ?>
                        </span>
                        <a href="<?= base_url('views/admin/users/index.php?tab=' . $active_tab) ?>" class="text-neutral-400 hover:text-ink">×</a>
                    </div>
                <?php endif; ?>

                <?php if (!empty($_GET['error'])): ?>
                    <div class="mb-6 rounded-2xl bg-red-50 border border-red-200 p-4 text-xs font-semibold text-red-700 flex items-center justify-between">
                        <span class="flex items-center gap-2">
                            <span>⚠️</span>
                            <?= htmlspecialchars($_GET['error']) ?>
                        </span>
                        <a href="<?= base_url('views/admin/users/index.php?tab=' . $active_tab) ?>" class="text-neutral-400 hover:text-ink">×</a>
                    </div>
                <?php endif; ?>

                <!-- Stat Summary Cards -->
                <div class="mb-6 grid grid-cols-1 gap-4 <?= $is_super_admin ? 'sm:grid-cols-2' : '' ?>">
                    <div class="rounded-2xl border border-silver-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wider text-neutral-400">Total Customer</p>
                        <p class="mt-3 text-2xl font-bold text-ink"><?= $total_customers ?> <span class="text-xs font-normal text-neutral-500">orang</span></p>
                    </div>
                    <?php if ($is_super_admin): ?>
                    <div class="rounded-2xl border border-silver-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wider text-neutral-400">Admin Toko</p>
                        <p class="mt-3 text-2xl font-bold text-neutral-700"><?= $total_admins ?> <span class="text-xs font-normal text-neutral-500">akun</span></p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Baris Switch (Hanya Super Admin) & Filter / Pencarian -->
                <div class="mb-5 flex flex-wrap items-center <?= $is_super_admin ? 'justify-between' : 'justify-end' ?> gap-4">
                    <?php if ($is_super_admin): ?>
                    <!-- Switch Pill Container (Kiri - Hanya Super Admin) -->
                    <div class="inline-flex items-center rounded-full border border-silver-200 bg-white p-1 shadow-2xs">
                        <button
                            type="button"
                            id="switchCustomerBtn"
                            onclick="switchTab('customer')"
                            class="rounded-full px-5 py-2 text-xs font-semibold transition cursor-pointer <?= $active_tab === 'customer' ? 'bg-ink text-white shadow-2xs' : 'text-neutral-600 hover:text-ink' ?>"
                        >
                            Customer
                        </button>
                        <button
                            type="button"
                            id="switchAdminBtn"
                            onclick="switchTab('admin')"
                            class="rounded-full px-5 py-2 text-xs font-semibold transition cursor-pointer <?= $active_tab === 'admin' ? 'bg-ink text-white shadow-2xs' : 'text-neutral-600 hover:text-ink' ?>"
                        >
                            Admin
                        </button>
                    </div>
                    <?php endif; ?>

                    <!-- Kanan: Kontrol Customer (Search Input + Dropdown Status) -->
                    <div id="customerControlsWrap" class="<?= ($active_tab === 'customer' || !$is_super_admin) ? 'flex' : 'hidden' ?> flex-wrap items-center gap-2.5">
                        <!-- Search Input Customer di sebelah kiri filter status -->
                        <div class="relative w-48 sm:w-60">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                            <input
                                type="text"
                                id="customerSearchInput"
                                oninput="filterCustomers()"
                                placeholder="Cari nama, email, whatsapp..."
                                class="h-9 w-full rounded-full border border-silver-200 bg-white pl-9 pr-3.5 text-xs text-ink placeholder:text-neutral-400 focus:border-ink focus:outline-none transition shadow-2xs"
                            />
                        </div>

                        <!-- Dropdown Filter Status Customer -->
                        <div class="relative inline-block text-left" id="statusDropdownContainer">
                            <button
                                type="button"
                                id="statusDropdownBtn"
                                onclick="toggleStatusDropdown(event)"
                                class="inline-flex h-9 items-center gap-2 rounded-full border border-silver-200 bg-white px-4 text-xs font-semibold text-neutral-800 shadow-2xs transition hover:border-ink hover:text-ink cursor-pointer select-none"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                            >
                                <span id="statusDropdownLabel"><?= $active_status === 'blacklist' ? 'Blacklist' : 'Status' ?></span>
                                <svg id="statusDropdownChevron" class="h-3.5 w-3.5 text-neutral-400 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </button>

                            <!-- Dropdown Menu: Option Judul 'Status' tidak dimunculkan di sini, hanya 'Semua' (selected) dan 'Blacklist' -->
                            <div
                                id="statusDropdownMenu"
                                class="absolute right-0 top-full mt-2 hidden w-40 rounded-2xl border border-silver-200 bg-white p-1.5 shadow-xl ring-1 ring-black/5 z-30 transition-all origin-top-right"
                                role="listbox"
                            >
                                <!-- Option: Semua -->
                                <button
                                    type="button"
                                    id="optStatusSemua"
                                    onclick="selectCustomerStatus('semua')"
                                    class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-xs transition cursor-pointer <?= $active_status === 'semua' ? 'bg-silver-100 text-ink font-semibold' : 'text-neutral-600 hover:bg-silver-100 hover:text-ink font-medium' ?>"
                                    role="option"
                                    aria-selected="<?= $active_status === 'semua' ? 'true' : 'false' ?>"
                                >
                                    <span>Semua</span>
                                    <svg id="checkSemua" class="<?= $active_status === 'semua' ? '' : 'hidden' ?> h-3.5 w-3.5 text-ink" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                                    </svg>
                                </button>

                                <!-- Option: Blacklist -->
                                <button
                                    type="button"
                                    id="optStatusBlacklist"
                                    onclick="selectCustomerStatus('blacklist')"
                                    class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-xs transition cursor-pointer <?= $active_status === 'blacklist' ? 'bg-silver-100 text-ink font-semibold' : 'text-neutral-600 hover:bg-silver-100 hover:text-ink font-medium' ?>"
                                    role="option"
                                    aria-selected="<?= $active_status === 'blacklist' ? 'true' : 'false' ?>"
                                >
                                    <span>Blacklist</span>
                                    <svg id="checkBlacklist" class="<?= $active_status === 'blacklist' ? '' : 'hidden' ?> h-3.5 w-3.5 text-ink" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <?php if ($is_super_admin): ?>
                    <!-- Kanan: Kontrol Admin (Search Admin Sejajar dengan Switch) -->
                    <div id="adminControlsWrap" class="<?= $active_tab === 'admin' ? 'flex' : 'hidden' ?> items-center gap-2.5">
                        <div class="relative w-48 sm:w-64">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                            <input
                                type="text"
                                id="adminSearchInput"
                                oninput="filterAdmins()"
                                placeholder="Cari nama, email, whatsapp..."
                                class="h-9 w-full rounded-full border border-silver-200 bg-white pl-9 pr-3.5 text-xs text-ink placeholder:text-neutral-400 focus:border-ink focus:outline-none transition shadow-2xs"
                            />
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- ══════════ TAB 1: CUSTOMER TABLE ══════════ -->
                <div id="customerTableWrap" class="<?= $active_tab === 'customer' ? '' : 'hidden' ?> rounded-3xl border border-silver-200 bg-white p-6 shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-silver-200 text-xs uppercase tracking-wider text-neutral-400">
                                <tr>
                                    <th class="pb-3 font-semibold">Nama Lengkap</th>
                                    <th class="pb-3 font-semibold">Email</th>
                                    <th class="pb-3 font-semibold">WhatsApp</th>
                                    <th class="pb-3 font-semibold">Status</th>
                                    <th class="pb-3 font-semibold">Terdaftar</th>
                                    <th class="pb-3 font-semibold text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="customerTableBody" class="divide-y divide-silver-200 text-neutral-600">
                                <?php if (empty($customers)): ?>
                                    <tr>
                                        <td colspan="6" class="py-12 text-center text-neutral-400">Belum ada data customer terdaftar.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($customers as $c):
                                        $phone = $c['no_whatsapp'] ?? '';
                                        $email = $c['email'] ?? '';
                                        $is_bl = is_blacklisted($phone, $email);
                                        $statusType = $is_bl ? 'blacklist' : 'aktif';
                                    ?>
                                    <tr class="customer-row transition hover:bg-silver-100/60" data-status="<?= $statusType ?>" data-name="<?= htmlspecialchars(strtolower($c['nama_lengkap'])) ?>" data-email="<?= htmlspecialchars(strtolower($email)) ?>" data-phone="<?= htmlspecialchars(strtolower($phone)) ?>">
                                        <td class="py-4 font-semibold text-ink">
                                            <?= htmlspecialchars($c['nama_lengkap']) ?>
                                        </td>
                                        <td class="py-4 text-xs text-neutral-500">
                                            <?= htmlspecialchars($email ?: '—') ?>
                                        </td>
                                        <td class="py-4 text-xs font-mono">
                                            <?= htmlspecialchars($phone ?: '—') ?>
                                        </td>
                                        <td class="py-4">
                                            <?php if ($is_bl): ?>
                                                <span class="text-xs font-semibold text-red-600">
                                                    Blacklist
                                                </span>
                                            <?php else: ?>
                                                <span class="text-xs font-medium text-neutral-600">
                                                    Aktif
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-4 text-xs text-neutral-400">
                                            <?= htmlspecialchars(substr($c['created_at'] ?? '-', 0, 10)) ?>
                                        </td>
                                        <td class="py-4 text-right">
                                            <?php if (!$is_bl): ?>
                                                <!-- Tombol Blacklist (bg hitam) -->
                                                <a
                                                    href="<?= base_url('controllers/UserController.php?action=toggle_blacklist&act=blacklist&phone=' . urlencode($phone) . '&name=' . urlencode($c['nama_lengkap']) . '&email=' . urlencode($email)) ?>"
                                                    data-blacklist-action="blacklist"
                                                    data-customer-name="<?= htmlspecialchars($c['nama_lengkap'], ENT_QUOTES) ?>"
                                                    class="btn-blacklist-action inline-flex items-center rounded-full bg-ink px-4 py-1.5 text-xs font-semibold text-white transition hover:bg-neutral-800 shadow-2xs"
                                                >
                                                    Blacklist
                                                </a>
                                            <?php else: ?>
                                                <!-- Tombol Hapus Blacklist (bg putih, hover bg merah) -->
                                                <a
                                                    href="<?= base_url('controllers/UserController.php?action=toggle_blacklist&act=unblacklist&phone=' . urlencode($phone) . '&name=' . urlencode($c['nama_lengkap'])) ?>"
                                                    data-blacklist-action="unblacklist"
                                                    data-customer-name="<?= htmlspecialchars($c['nama_lengkap'], ENT_QUOTES) ?>"
                                                    class="btn-blacklist-action inline-flex items-center rounded-full border border-silver-300 bg-white px-4 py-1.5 text-xs font-semibold text-neutral-700 transition hover:bg-red-50 hover:text-red-600 hover:border-red-200 shadow-2xs"
                                                >
                                                    Hapus Blacklist
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <tr id="emptyCustomerFilterRow" class="hidden">
                                    <td colspan="6" class="py-12 text-center text-neutral-400">Tidak ada pelanggan yang sesuai dengan filter atau pencarian.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php if ($is_super_admin): ?>
                <!-- ══════════ TAB 2: ADMIN TABLE (Tanpa Kolom Hak Akses & Tanpa Super Admin) ══════════ -->
                <div id="adminTableWrap" class="<?= $active_tab === 'admin' ? '' : 'hidden' ?> rounded-3xl border border-silver-200 bg-white p-6 shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-silver-200 text-xs uppercase tracking-wider text-neutral-400">
                                <tr>
                                    <th class="pb-3 font-semibold">Nama Lengkap</th>
                                    <th class="pb-3 font-semibold">Email</th>
                                    <th class="pb-3 font-semibold">WhatsApp</th>
                                    <th class="pb-3 font-semibold">Terdaftar</th>
                                    <th class="pb-3 font-semibold text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-silver-200 text-neutral-600">
                                <?php if (empty($admins)): ?>
                                    <tr>
                                        <td colspan="5" class="py-12 text-center text-neutral-400">Belum ada akun admin toko yang ditambahkan.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($admins as $u):
                                        $is_self = ((int)$u['id'] === (int)$current_user_id);
                                    ?>
                                    <tr class="admin-row transition hover:bg-silver-100/60" data-name="<?= htmlspecialchars(strtolower($u['nama_lengkap'])) ?>" data-email="<?= htmlspecialchars(strtolower($u['email'])) ?>" data-phone="<?= htmlspecialchars(strtolower($u['no_whatsapp'])) ?>">
                                        <td class="py-4 font-semibold text-ink">
                                            <?= htmlspecialchars($u['nama_lengkap']) ?>
                                            <?php if ($is_self): ?>
                                                <span class="ml-1.5 text-xs font-normal text-neutral-400">(Anda)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-4 text-xs text-neutral-500">
                                            <?= htmlspecialchars($u['email']) ?>
                                        </td>
                                        <td class="py-4 text-xs font-mono">
                                            <?= htmlspecialchars($u['no_whatsapp']) ?>
                                        </td>
                                        <td class="py-4 text-xs text-neutral-400">
                                            <?= htmlspecialchars(substr($u['created_at'] ?? '-', 0, 10)) ?>
                                        </td>
                                        <td class="py-4 text-right space-x-2">
                                            <a href="<?= base_url('views/admin/users/edit.php?id=' . $u['id']) ?>" class="inline-flex items-center rounded-full border border-silver-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-neutral-700 transition hover:border-ink hover:text-ink shadow-2xs">
                                                Edit
                                            </a>
                                            <?php if (!$is_self): ?>
                                                <a href="<?= base_url('controllers/UserController.php?action=delete&id=' . $u['id']) ?>" data-delete-admin-name="<?= htmlspecialchars($u['nama_lengkap'], ENT_QUOTES) ?>" class="btn-delete-admin-action inline-flex items-center rounded-full border border-red-200 bg-red-50/50 px-3.5 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 hover:text-red-700 transition">
                                                    Hapus
                                                </a>
                                            <?php else: ?>
                                                <span class="inline-flex items-center rounded-full border border-silver-200 px-3.5 py-1.5 text-xs font-semibold text-neutral-300 cursor-not-allowed" title="Tidak dapat menghapus akun sendiri">
                                                    Hapus
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <tr id="emptyAdminFilterRow" class="hidden">
                                    <td colspan="5" class="py-12 text-center text-neutral-400">Tidak ada admin yang sesuai dengan pencarian.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Script Tab Switching, Search & Status Filtering -->
    <script>
    const isSuperAdmin = <?= json_encode($is_super_admin) ?>;
    let currentTab = '<?= $active_tab ?>';
    let currentCustomerStatus = '<?= $active_status ?>';

    function switchTab(tab) {
        if (!isSuperAdmin && tab === 'admin') return;
        currentTab = tab;
        const heading = document.getElementById('pageHeading');
        const subheading = document.getElementById('pageSubheading');
        const btnCustomer = document.getElementById('switchCustomerBtn');
        const btnAdmin = document.getElementById('switchAdminBtn');
        const customerTable = document.getElementById('customerTableWrap');
        const adminTable = document.getElementById('adminTableWrap');
        const customerControls = document.getElementById('customerControlsWrap');
        const adminControls = document.getElementById('adminControlsWrap');
        const btnAddAdmin = document.getElementById('btnTambahAdmin');

        if (tab === 'customer') {
            if (heading) heading.textContent = 'Kelola Customer';
            if (subheading) subheading.textContent = 'Daftar pelanggan, riwayat kontak, dan kontrol status blacklist.';
            if (btnCustomer) btnCustomer.className = 'rounded-full px-5 py-2 text-xs font-semibold transition cursor-pointer bg-ink text-white shadow-2xs';
            if (btnAdmin) btnAdmin.className = 'rounded-full px-5 py-2 text-xs font-semibold transition cursor-pointer text-neutral-600 hover:text-ink';
            if (customerTable) customerTable.classList.remove('hidden');
            if (adminTable) adminTable.classList.add('hidden');
            if (customerControls) {
                customerControls.classList.remove('hidden');
                customerControls.classList.add('flex');
            }
            if (adminControls) {
                adminControls.classList.add('hidden');
                adminControls.classList.remove('flex');
            }
            if (btnAddAdmin) {
                btnAddAdmin.classList.add('hidden');
                btnAddAdmin.classList.remove('inline-flex');
            }
        } else if (isSuperAdmin) {
            if (heading) heading.textContent = 'Kelola Admin';
            if (subheading) subheading.textContent = 'Kelola akun administrator toko dan hierarki hak akses sistem.';
            if (btnAdmin) btnAdmin.className = 'rounded-full px-5 py-2 text-xs font-semibold transition cursor-pointer bg-ink text-white shadow-2xs';
            if (btnCustomer) btnCustomer.className = 'rounded-full px-5 py-2 text-xs font-semibold transition cursor-pointer text-neutral-600 hover:text-ink';
            if (adminTable) adminTable.classList.remove('hidden');
            if (customerTable) customerTable.classList.add('hidden');
            if (adminControls) {
                adminControls.classList.remove('hidden');
                adminControls.classList.add('flex');
            }
            if (customerControls) {
                customerControls.classList.add('hidden');
                customerControls.classList.remove('flex');
            }
            closeStatusDropdown();
            if (btnAddAdmin) {
                btnAddAdmin.classList.remove('hidden');
                btnAddAdmin.classList.add('inline-flex');
            }
        }

        // Sync URL query state tanpa reload
        const url = new URL(window.location);
        url.searchParams.set('tab', tab);
        if (tab === 'customer') {
            url.searchParams.set('status', currentCustomerStatus);
        } else {
            url.searchParams.delete('status');
        }
        window.history.replaceState({}, '', url);
    }

    function toggleStatusDropdown(e) {
        if (e) e.stopPropagation();
        const menu = document.getElementById('statusDropdownMenu');
        const btn = document.getElementById('statusDropdownBtn');
        const chevron = document.getElementById('statusDropdownChevron');
        if (!menu) return;

        const isHidden = menu.classList.contains('hidden');
        if (isHidden) {
            menu.classList.remove('hidden');
            if (btn) btn.setAttribute('aria-expanded', 'true');
            if (chevron) chevron.classList.add('rotate-180');
        } else {
            closeStatusDropdown();
        }
    }

    function closeStatusDropdown() {
        const menu = document.getElementById('statusDropdownMenu');
        const btn = document.getElementById('statusDropdownBtn');
        const chevron = document.getElementById('statusDropdownChevron');
        if (menu) menu.classList.add('hidden');
        if (btn) btn.setAttribute('aria-expanded', 'false');
        if (chevron) chevron.classList.remove('rotate-180');
    }

    // Menutup dropdown saat klik di luar container
    document.addEventListener('click', (e) => {
        const container = document.getElementById('statusDropdownContainer');
        if (container && !container.contains(e.target)) {
            closeStatusDropdown();
        }
    });

    // Menutup dropdown saat tombol Escape ditekan
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeStatusDropdown();
        }
    });

    function selectCustomerStatus(status) {
        currentCustomerStatus = status;
        const label = document.getElementById('statusDropdownLabel');
        const optSemua = document.getElementById('optStatusSemua');
        const optBlacklist = document.getElementById('optStatusBlacklist');
        const checkSemua = document.getElementById('checkSemua');
        const checkBlacklist = document.getElementById('checkBlacklist');

        if (status === 'semua') {
            if (label) label.textContent = 'Status';
            if (optSemua) {
                optSemua.className = 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-xs transition cursor-pointer bg-silver-100 text-ink font-semibold';
                optSemua.setAttribute('aria-selected', 'true');
            }
            if (optBlacklist) {
                optBlacklist.className = 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-xs transition cursor-pointer text-neutral-600 hover:bg-silver-100 hover:text-ink font-medium';
                optBlacklist.setAttribute('aria-selected', 'false');
            }
            if (checkSemua) checkSemua.classList.remove('hidden');
            if (checkBlacklist) checkBlacklist.classList.add('hidden');
        } else {
            if (label) label.textContent = 'Blacklist';
            if (optBlacklist) {
                optBlacklist.className = 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-xs transition cursor-pointer bg-silver-100 text-ink font-semibold';
                optBlacklist.setAttribute('aria-selected', 'true');
            }
            if (optSemua) {
                optSemua.className = 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-xs transition cursor-pointer text-neutral-600 hover:bg-silver-100 hover:text-ink font-medium';
                optSemua.setAttribute('aria-selected', 'false');
            }
            if (checkBlacklist) checkBlacklist.classList.remove('hidden');
            if (checkSemua) checkSemua.classList.add('hidden');
        }

        closeStatusDropdown();
        filterCustomers();

        // Sync URL query state
        const url = new URL(window.location);
        url.searchParams.set('status', status);
        window.history.replaceState({}, '', url);
    }

    // Live search & status filtering untuk data customer
    function filterCustomers() {
        const searchInput = document.getElementById('customerSearchInput');
        const query = (searchInput ? searchInput.value : '').toLowerCase().trim();
        const rows = document.querySelectorAll('.customer-row');
        const emptyRow = document.getElementById('emptyCustomerFilterRow');
        let visibleCount = 0;

        rows.forEach(r => {
            const isBl = r.getAttribute('data-status') === 'blacklist';
            const matchStatus = (currentCustomerStatus === 'semua') || isBl;

            const name = r.getAttribute('data-name') || '';
            const email = r.getAttribute('data-email') || '';
            const phone = r.getAttribute('data-phone') || '';
            const matchQuery = !query || name.includes(query) || email.includes(query) || phone.includes(query);

            if (matchStatus && matchQuery) {
                r.classList.remove('hidden');
                visibleCount++;
            } else {
                r.classList.add('hidden');
            }
        });

        if (emptyRow) {
            emptyRow.classList.toggle('hidden', visibleCount > 0);
        }
    }

    // Live search untuk data admin
    function filterAdmins() {
        const searchInput = document.getElementById('adminSearchInput');
        const query = (searchInput ? searchInput.value : '').toLowerCase().trim();
        const rows = document.querySelectorAll('.admin-row');
        const emptyRow = document.getElementById('emptyAdminFilterRow');
        let visibleCount = 0;

        rows.forEach(r => {
            const name = r.getAttribute('data-name') || '';
            const email = r.getAttribute('data-email') || '';
            const phone = r.getAttribute('data-phone') || '';
            const matchQuery = !query || name.includes(query) || email.includes(query) || phone.includes(query);

            if (matchQuery) {
                r.classList.remove('hidden');
                visibleCount++;
            } else {
                r.classList.add('hidden');
            }
        });

        if (emptyRow) {
            emptyRow.classList.toggle('hidden', visibleCount > 0);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (currentTab === 'customer' && currentCustomerStatus === 'blacklist') {
            selectCustomerStatus('blacklist');
        }
    });
    </script>

    <!-- Modal Konfirmasi Blacklist / Hapus Blacklist -->
    <div id="modalBlacklistConfirm" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="blacklistModalTitle">
        <div id="backdropBlacklistConfirm" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <div class="relative z-10 w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all" onclick="event.stopPropagation()">
            <div id="blacklistModalIconWrap" class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600">
                <svg id="blacklistModalIconSvg" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"></svg>
            </div>
            <h3 id="blacklistModalTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Konfirmasi Blacklist</h3>
            <p id="blacklistModalDesc" class="mt-2 text-center text-sm font-normal leading-relaxed text-neutral-500"></p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" id="btnCancelBlacklistConfirm" class="rounded-full border border-silver-300 bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95 cursor-pointer">
                    Batal
                </button>
                <button type="button" id="btnOkBlacklistConfirm" class="inline-flex items-center justify-center rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 disabled:opacity-50 active:scale-95 cursor-pointer">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <script>
    (function () {
        const modal = document.getElementById('modalBlacklistConfirm');
        const backdrop = document.getElementById('backdropBlacklistConfirm');
        const iconWrap = document.getElementById('blacklistModalIconWrap');
        const iconSvg = document.getElementById('blacklistModalIconSvg');
        const titleEl = document.getElementById('blacklistModalTitle');
        const descEl = document.getElementById('blacklistModalDesc');
        const btnCancel = document.getElementById('btnCancelBlacklistConfirm');
        const btnOk = document.getElementById('btnOkBlacklistConfirm');
        let pendingUrl = '';

        function closeBlacklistModal() {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
            pendingUrl = '';
            if (btnOk) btnOk.disabled = false;
        }

        function openBlacklistModal(actionType, customerName, targetUrl) {
            if (!modal) return;
            pendingUrl = targetUrl;
            const isBlacklist = (actionType === 'blacklist');
            const isDeleteAdmin = (actionType === 'delete_admin');

            if (iconWrap) {
                iconWrap.className = (isBlacklist || isDeleteAdmin)
                    ? 'mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600'
                    : 'mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600';
            }
            if (iconSvg) {
                if (isDeleteAdmin) {
                    iconSvg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3"/>';
                } else if (isBlacklist) {
                    iconSvg.innerHTML = '<circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="m6.5 6.5 11 11"/>';
                } else {
                    iconSvg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>';
                }
            }
            if (titleEl) {
                if (isDeleteAdmin) {
                    titleEl.textContent = 'Hapus Akun Admin?';
                } else {
                    titleEl.textContent = isBlacklist ? 'Masukkan ke Blacklist?' : 'Hapus dari Blacklist?';
                }
            }
            if (descEl) {
                if (isDeleteAdmin) {
                    descEl.textContent = `Akun admin "${customerName}" akan dihapus permanen dan tidak lagi memiliki akses ke panel admin.`;
                } else {
                    descEl.textContent = isBlacklist
                        ? `Pelanggan "${customerName}" akan dimasukkan ke daftar hitam (blacklist) dan tidak dapat melakukan pemesanan.`
                        : `Pelanggan "${customerName}" akan dihapus dari daftar hitam (blacklist) dan diaktifkan kembali.`;
                }
            }
            if (btnOk) {
                btnOk.className = (isBlacklist || isDeleteAdmin)
                    ? 'inline-flex items-center justify-center rounded-full bg-red-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700 disabled:opacity-50 active:scale-95 cursor-pointer'
                    : 'inline-flex items-center justify-center rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 disabled:opacity-50 active:scale-95 cursor-pointer';
                if (isDeleteAdmin) {
                    btnOk.textContent = 'Ya, Hapus';
                } else {
                    btnOk.textContent = isBlacklist ? 'Ya, Blacklist' : 'Ya, Hapus';
                }
                btnOk.disabled = false;
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        document.querySelectorAll('.btn-blacklist-action').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const actionType = btn.getAttribute('data-blacklist-action') || 'blacklist';
                const customerName = btn.getAttribute('data-customer-name') || 'Pelanggan';
                openBlacklistModal(actionType, customerName, btn.href);
            });
        });

        document.querySelectorAll('.btn-delete-admin-action').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const adminName = btn.getAttribute('data-delete-admin-name') || 'Admin';
                openBlacklistModal('delete_admin', adminName, btn.href);
            });
        });

        if (btnCancel) btnCancel.addEventListener('click', closeBlacklistModal);
        if (backdrop) backdrop.addEventListener('click', closeBlacklistModal);
        if (btnOk) {
            btnOk.addEventListener('click', () => {
                if (!pendingUrl) return;
                btnOk.disabled = true;
                btnOk.textContent = 'Memproses...';
                window.location.href = pendingUrl;
            });
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeBlacklistModal();
            }
        });
    })();
    </script>
</body>
</html>

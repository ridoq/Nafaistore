<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/blacklist-model.php';

require_auth();

$blacklist = get_blacklist();
$page_title = 'Daftar Hitam Tamu — Admin NAFA iSTORE';
$admin_page = 'pesanan';
$query = trim($_GET['q'] ?? '');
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
            <div class="admin-content-container w-full space-y-6">
                <!-- Header Halaman -->
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between w-full">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Daftar Hitam Tamu (Guest)</h1>
                        <p class="mt-1 text-sm text-neutral-500">Kelola nomor WhatsApp dan email pelanggan yang dibatasi dari reservasi pickup.</p>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <a href="<?= base_url('views/admin/pesanan/index.php') ?>" class="inline-flex items-center gap-1.5 rounded-full border border-silver-200 bg-white px-4 py-2.5 text-xs font-semibold text-neutral-600 shadow-2xs transition hover:border-ink hover:text-ink">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                            Kembali ke Pemesanan
                        </a>
                        <button type="button" id="btnOpenAddModal" class="inline-flex items-center gap-2 rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                            Tambah Blacklist
                        </button>
                    </div>
                </div>

                <!-- Toast Notifikasi (Jika ada pesan) -->
                <div id="actionToast" class="hidden rounded-2xl border border-silver-200 bg-white p-4 shadow-sm text-xs font-medium text-ink transition"></div>

                <!-- Kontrol Filter & Search -->
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between rounded-3xl border border-silver-200 bg-white p-4 sm:p-5 shadow-2xs">
                    <div class="relative flex-1 max-w-md">
                        <input 
                            type="text" 
                            id="searchBlacklist" 
                            value="<?= htmlspecialchars($query) ?>"
                            placeholder="Cari nama, nomor WhatsApp, email, atau alasan..."
                            class="w-full rounded-full border border-silver-200 bg-silver-100/70 py-2.5 pl-10 pr-4 text-xs font-medium text-ink placeholder:text-neutral-400 focus:border-ink focus:bg-white focus:outline-none transition"
                        />
                        <svg class="absolute left-3.5 top-3 h-4 w-4 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </div>
                    <div class="text-xs text-neutral-500 font-medium self-end sm:self-auto">
                        Total: <span id="blacklistCount" class="font-bold text-ink"><?= count($blacklist) ?></span> tamu dibatasi
                    </div>
                </div>

                <!-- Tabel Blacklist -->
                <div class="rounded-3xl border border-silver-200 bg-white shadow-2xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-silver-200 bg-silver-100/60 text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                                <tr>
                                    <th class="px-5 py-3.5 whitespace-nowrap">ID & Tanggal</th>
                                    <th class="px-5 py-3.5">Nama Tamu</th>
                                    <th class="px-5 py-3.5">WhatsApp & Email</th>
                                    <th class="px-5 py-3.5">Alasan / Catatan</th>
                                    <th class="px-5 py-3.5">Petugas Admin</th>
                                    <th class="px-5 py-3.5 text-right whitespace-nowrap">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="blacklistTableBody" class="divide-y divide-silver-100 text-xs text-neutral-600">
                                <!-- Baris dirender via JavaScript agar search instan -->
                            </tbody>
                        </table>
                    </div>

                    <!-- State Kosong -->
                    <div id="emptyBlacklistState" class="hidden py-14 text-center">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl border border-silver-200 bg-cream text-neutral-400">
                            <svg class="h-6 w-6 text-neutral-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h3 class="mt-3 text-sm font-semibold text-ink">Tidak ada data daftar hitam</h3>
                        <p class="mt-1 text-xs text-neutral-400">Semua customer guest dapat melakukan reservasi normal.</p>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL 1: KONFIRMASI HAPUS DARI BLACKLIST                       -->
    <!-- ============================================================== -->
    <div id="modalDeleteBlacklist" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
        <!-- Backdrop hitam tipis transparansi 0.1 dengan blur halus -->
        <div id="backdropDeleteBlacklist" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <div class="relative w-full max-w-md rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all">
            <div class="flex items-start gap-4">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-silver-200 bg-cream text-ink">
                    <svg class="h-5 w-5 text-neutral-800" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                    </svg>
                </div>
                <div class="flex-1">
                    <h3 id="deleteModalTitle" class="text-lg font-bold tracking-tight text-ink">Hapus dari Daftar Hitam?</h3>
                    <p class="mt-1 text-xs text-neutral-500 leading-relaxed">
                        Tamu <span id="deleteTargetName" class="font-semibold text-ink"></span> (<span id="deleteTargetPhone" class="font-semibold text-ink"></span>) akan dipulihkan dari daftar hitam dan diizinkan melakukan reservasi kembali.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2.5">
                <button type="button" id="btnCancelDelete" class="rounded-full border border-silver-200 bg-white px-5 py-2.5 text-xs font-semibold text-neutral-600 shadow-2xs transition hover:border-ink hover:text-ink">
                    Batal
                </button>
                <button type="button" id="btnConfirmDelete" class="inline-flex items-center gap-1.5 rounded-full bg-red-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700 disabled:opacity-50">
                    <span id="btnDeleteText">Ya, Hapus Blacklist</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL 2: FORM TAMBAH BLACKLIST MANUAL                          -->
    <!-- ============================================================== -->
    <div id="modalAddBlacklist" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="addModalTitle">
        <!-- Backdrop hitam tipis transparansi 0.1 dengan blur halus -->
        <div id="backdropAddBlacklist" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

        <div class="relative w-full max-w-lg rounded-3xl border border-silver-200 bg-white p-6 sm:p-8 shadow-2xl shadow-ink/5 transition-all">
            <div class="flex items-start gap-4">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-silver-200 bg-cream text-ink">
                    <svg class="h-5 w-5 text-neutral-800" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                </div>
                <div class="flex-1">
                    <h3 id="addModalTitle" class="text-lg font-bold tracking-tight text-ink">Tambah ke Daftar Hitam</h3>
                    <p class="mt-0.5 text-xs text-neutral-500">Masukkan kontak customer guest yang ingin diblokir dari reservasi.</p>
                </div>
            </div>

            <form id="formAddBlacklist" class="mt-5 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-neutral-600 mb-1">Nama Tamu (Guest) <span class="text-red-500">*</span></label>
                    <input type="text" id="addName" required placeholder="Contoh: Dimas Pratama" class="w-full rounded-2xl border border-silver-200 bg-silver-100/50 px-4 py-2.5 text-xs text-ink focus:border-ink focus:bg-white focus:outline-none transition" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-600 mb-1">Nomor WhatsApp <span class="text-red-500">*</span></label>
                        <input type="text" id="addPhone" required placeholder="0812-xxxx-xxxx" class="w-full rounded-2xl border border-silver-200 bg-silver-100/50 px-4 py-2.5 text-xs text-ink focus:border-ink focus:bg-white focus:outline-none transition" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-600 mb-1">Alamat Email (Opsional)</label>
                        <input type="email" id="addEmail" placeholder="guest@example.com" class="w-full rounded-2xl border border-silver-200 bg-silver-100/50 px-4 py-2.5 text-xs text-ink focus:border-ink focus:bg-white focus:outline-none transition" />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-neutral-600 mb-1">Kode Pesanan Terkait (Opsional)</label>
                    <input type="text" id="addOrderCode" placeholder="Contoh: NF-261101-004" class="w-full rounded-2xl border border-silver-200 bg-silver-100/50 px-4 py-2.5 text-xs text-ink focus:border-ink focus:bg-white focus:outline-none transition" />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-neutral-600 mb-1">Alasan Pembatasan / Blacklist <span class="text-red-500">*</span></label>
                    <textarea id="addReason" required rows="3" placeholder="Jelaskan alasan pemblokiran..." class="w-full rounded-2xl border border-silver-200 bg-silver-100/50 p-3 text-xs text-ink focus:border-ink focus:bg-white focus:outline-none transition"></textarea>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2.5 pt-2">
                    <button type="button" id="btnCancelAdd" class="rounded-full border border-silver-200 bg-white px-5 py-2.5 text-xs font-semibold text-neutral-600 shadow-2xs transition hover:border-ink hover:text-ink">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitAdd" class="inline-flex items-center gap-1.5 rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 disabled:opacity-50">
                        <span id="btnAddText">Simpan ke Blacklist</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const initialData = <?= json_encode($blacklist, JSON_UNESCAPED_UNICODE) ?>;
        let blacklistData = [...initialData];
        let pendingDeleteId = null;

        const tableBody = document.getElementById('blacklistTableBody');
        const emptyState = document.getElementById('emptyBlacklistState');
        const searchInput = document.getElementById('searchBlacklist');
        const countSpan = document.getElementById('blacklistCount');
        const actionToast = document.getElementById('actionToast');

        // Modal Delete
        const modalDelete = document.getElementById('modalDeleteBlacklist');
        const backdropDelete = document.getElementById('backdropDeleteBlacklist');
        const btnCancelDelete = document.getElementById('btnCancelDelete');
        const btnConfirmDelete = document.getElementById('btnConfirmDelete');
        const btnDeleteText = document.getElementById('btnDeleteText');
        const deleteTargetName = document.getElementById('deleteTargetName');
        const deleteTargetPhone = document.getElementById('deleteTargetPhone');

        // Modal Add
        const modalAdd = document.getElementById('modalAddBlacklist');
        const backdropAdd = document.getElementById('backdropAddBlacklist');
        const btnOpenAddModal = document.getElementById('btnOpenAddModal');
        const btnCancelAdd = document.getElementById('btnCancelAdd');
        const formAdd = document.getElementById('formAddBlacklist');
        const btnSubmitAdd = document.getElementById('btnSubmitAdd');
        const btnAddText = document.getElementById('btnAddText');

        function showToast(message, isSuccess = true) {
            if (!actionToast) return;
            actionToast.textContent = message;
            actionToast.className = `rounded-2xl border p-4 text-xs font-medium transition ${isSuccess ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-800'}`;
            actionToast.classList.remove('hidden');
            setTimeout(() => actionToast.classList.add('hidden'), 4000);
        }

        function escapeHtml(text) {
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return String(text ?? '').replace(/[&<>"']/g, m => map[m]);
        }

        function renderTable(dataToRender) {
            if (!tableBody) return;
            countSpan.textContent = dataToRender.length;

            if (dataToRender.length === 0) {
                tableBody.innerHTML = '';
                emptyState.classList.remove('hidden');
                return;
            }

            emptyState.classList.add('hidden');
            tableBody.innerHTML = dataToRender.map(item => {
                const cleanPhone = (item.phone || '').replace(/[^0-9]/g, '');
                return `
                    <tr class="hover:bg-silver-100/50 transition" id="row-${escapeHtml(item.id)}">
                        <td class="px-5 py-4 whitespace-nowrap">
                            <p class="font-bold text-ink">${escapeHtml(item.id)}</p>
                            <p class="text-[11px] text-neutral-400 mt-0.5">${escapeHtml(item.created_at || '—')}</p>
                        </td>
                        <td class="px-5 py-4">
                            <p class="font-semibold text-ink">${escapeHtml(item.name || 'Tamu')}</p>
                        </td>
                        <td class="px-5 py-4">
                            <p class="font-medium text-ink">
                                ${cleanPhone ? `<a href="https://wa.me/${cleanPhone}" target="_blank" class="text-ink underline hover:text-neutral-600">${escapeHtml(item.phone || '—')}</a>` : '—'}
                            </p>
                            <p class="text-[11px] text-neutral-400 mt-0.5">${escapeHtml(item.email || '—')}</p>
                        </td>
                        <td class="px-5 py-4">
                            <p class="text-xs text-neutral-700 leading-relaxed">${escapeHtml(item.reason || '—')}</p>
                            ${item.order_code && item.order_code !== '—' ? `<p class="text-[11px] text-neutral-400 mt-1">Ref: <a href="detail.php?code=${encodeURIComponent(item.order_code)}" class="underline text-neutral-500 hover:text-ink font-mono">${escapeHtml(item.order_code)}</a></p>` : ''}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-neutral-500">
                            ${escapeHtml(item.created_by || 'Admin')}
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            <button 
                                type="button" 
                                onclick="openDeleteModal('${escapeHtml(item.id)}', '${escapeHtml(item.name)}', '${escapeHtml(item.phone)}')"
                                class="rounded-full border border-silver-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-neutral-600 shadow-2xs transition hover:border-red-400 hover:text-red-600 hover:bg-red-50/50"
                            >
                                Hapus
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        // Live Search Filter
        function handleFilter() {
            const q = searchInput.value.toLowerCase().trim();
            if (!q) {
                renderTable(blacklistData);
                return;
            }
            const filtered = blacklistData.filter(item => {
                return (item.name || '').toLowerCase().includes(q) ||
                       (item.phone || '').toLowerCase().includes(q) ||
                       (item.email || '').toLowerCase().includes(q) ||
                       (item.reason || '').toLowerCase().includes(q) ||
                       (item.id || '').toLowerCase().includes(q) ||
                       (item.order_code || '').toLowerCase().includes(q);
            });
            renderTable(filtered);
        }

        if (searchInput) {
            searchInput.addEventListener('input', handleFilter);
        }

        // Modal Delete Handlers
        window.openDeleteModal = function(id, name, phone) {
            pendingDeleteId = id;
            if (deleteTargetName) deleteTargetName.textContent = name;
            if (deleteTargetPhone) deleteTargetPhone.textContent = phone;
            if (modalDelete) {
                modalDelete.classList.remove('hidden');
                modalDelete.classList.add('flex');
            }
        };

        function closeDeleteModal() {
            pendingDeleteId = null;
            if (modalDelete) {
                modalDelete.classList.add('hidden');
                modalDelete.classList.remove('flex');
            }
        }

        if (btnCancelDelete) btnCancelDelete.addEventListener('click', closeDeleteModal);
        if (backdropDelete) backdropDelete.addEventListener('click', closeDeleteModal);

        if (btnConfirmDelete) {
            btnConfirmDelete.addEventListener('click', async () => {
                if (!pendingDeleteId) return;
                btnConfirmDelete.disabled = true;
                if (btnDeleteText) btnDeleteText.textContent = 'Menghapus...';

                try {
                    const body = new URLSearchParams({
                        action: 'remove',
                        id: pendingDeleteId,
                        format: 'json',
                        csrf_token: window.CSRF_TOKEN || ''
                    });
                    const res = await fetch(<?= json_encode(base_url('controllers/OrderController.php?action=blacklist')) ?>, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-Token': window.CSRF_TOKEN || ''
                        },
                        body
                    });
                    const result = await res.json();

                    if (result && result.success) {
                        blacklistData = blacklistData.filter(item => item.id !== pendingDeleteId);
                        handleFilter();
                        closeDeleteModal();
                        showToast(result.message || 'Tamu berhasil dihapus dari daftar hitam.');
                    } else {
                        alert(result?.message || 'Gagal menghapus data.');
                    }
                } catch (err) {
                    console.error(err);
                    alert('Terjadi kesalahan saat memproses penghapusan.');
                } finally {
                    btnConfirmDelete.disabled = false;
                    if (btnDeleteText) btnDeleteText.textContent = 'Ya, Hapus Blacklist';
                }
            });
        }

        // Modal Add Handlers
        if (btnOpenAddModal) {
            btnOpenAddModal.addEventListener('click', () => {
                if (modalAdd) {
                    modalAdd.classList.remove('hidden');
                    modalAdd.classList.add('flex');
                }
            });
        }

        function closeAddModal() {
            if (modalAdd) {
                modalAdd.classList.add('hidden');
                modalAdd.classList.remove('flex');
                if (formAdd) formAdd.reset();
            }
        }

        if (btnCancelAdd) btnCancelAdd.addEventListener('click', closeAddModal);
        if (backdropAdd) backdropAdd.addEventListener('click', closeAddModal);

        if (formAdd) {
            formAdd.addEventListener('submit', async (e) => {
                e.preventDefault();
                const name = document.getElementById('addName').value.trim();
                const phone = document.getElementById('addPhone').value.trim();
                const email = document.getElementById('addEmail').value.trim();
                const order_code = document.getElementById('addOrderCode').value.trim();
                const reason = document.getElementById('addReason').value.trim();

                if (!phone && !email) {
                    alert('Mohon masukkan nomor WhatsApp atau Email.');
                    return;
                }

                btnSubmitAdd.disabled = true;
                if (btnAddText) btnAddText.textContent = 'Menyimpan...';

                try {
                    const formData = new URLSearchParams();
                    formData.append('csrf_token', window.CSRF_TOKEN || '');
                    formData.append('action', 'add');
                    formData.append('format', 'json');
                    formData.append('name', name);
                    formData.append('phone', phone);
                    formData.append('email', email);
                    formData.append('order_code', order_code);
                    formData.append('reason', reason);

                    const res = await fetch(<?= json_encode(base_url('controllers/OrderController.php?action=blacklist')) ?>, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-Token': window.CSRF_TOKEN || ''
                        },
                        body: formData
                    });
                    const result = await res.json();

                    if (result && result.success && result.entry) {
                        blacklistData.unshift(result.entry);
                        handleFilter();
                        closeAddModal();
                        showToast(result.message || 'Tamu berhasil dimasukkan ke daftar hitam.');
                    } else {
                        alert(result?.message || 'Gagal menambahkan data blacklist.');
                    }
                } catch (err) {
                    console.error(err);
                    alert('Terjadi kesalahan saat memproses penambahan.');
                } finally {
                    btnSubmitAdd.disabled = false;
                    if (btnAddText) btnAddText.textContent = 'Simpan ke Blacklist';
                }
            });
        }

        // ESC handler
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (modalDelete && !modalDelete.classList.contains('hidden')) closeDeleteModal();
                if (modalAdd && !modalAdd.classList.contains('hidden')) closeAddModal();
            }
        });

        // Initial render
        renderTable(blacklistData);
        if (searchInput.value) handleFilter();
    </script>
</body>
</html>

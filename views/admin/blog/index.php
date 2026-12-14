<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/blog-model.php';

require_auth();

$page_title = 'Artikel Blog — Admin NAFA iSTORE';
$admin_page = 'blog';

// Pencarian judul artikel
$search_query = trim($_GET['q'] ?? '');

// Ambil HANYA artikel yang sudah PUBLISH
$posts = get_blog_posts('published', $search_query ?: null);
$status_counts = count_blog_posts_by_status();

// Pesan notifikasi aksi
$msg = $_GET['msg'] ?? '';
$alertData = null;
if ($msg === 'published_created') {
    $alertData = ['type' => 'success', 'text' => 'Artikel baru berhasil diterbitkan dan langsung tampil di website.'];
} elseif ($msg === 'published_updated') {
    $alertData = ['type' => 'success', 'text' => 'Perubahan artikel berhasil disimpan.'];
} elseif ($msg === 'published_toggled') {
    $alertData = ['type' => 'success', 'text' => 'Artikel berhasil dipublikasikan ke website.'];
} elseif ($msg === 'draft_toggled') {
    $alertData = ['type' => 'info', 'text' => 'Artikel berhasil dialihkan ke Draft dan disembunyikan dari publik.'];
} elseif ($msg === 'deleted') {
    $alertData = ['type' => 'warning', 'text' => 'Artikel berhasil dihapus.'];
} elseif ($msg === 'not_found') {
    $alertData = ['type' => 'error', 'text' => 'Artikel tidak ditemukan.'];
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

                <!-- Alert Notifikasi Flash -->
                <?php if ($alertData): ?>
                <div class="flex items-center justify-between rounded-xl border px-4 py-3 text-sm shadow-2xs transition-all <?= 
                    $alertData['type'] === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 
                    ($alertData['type'] === 'warning' ? 'border-amber-200 bg-amber-50 text-amber-800' : 
                    ($alertData['type'] === 'error' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-neutral-200 bg-neutral-50 text-neutral-800')) 
                ?>">
                    <div class="flex items-center gap-2.5">
                        <?php if ($alertData['type'] === 'success'): ?>
                            <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <?php elseif ($alertData['type'] === 'warning'): ?>
                            <svg class="h-4 w-4 shrink-0 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
                        <?php else: ?>
                            <svg class="h-4 w-4 shrink-0 text-neutral-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" /></svg>
                        <?php endif; ?>
                        <span class="font-medium"><?= htmlspecialchars($alertData['text']) ?></span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-neutral-400 hover:text-ink transition p-1">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                <?php endif; ?>

                <!-- Header Halaman -->
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Artikel Blog</h1>
                        <p class="mt-1 text-sm text-neutral-500">Kelola artikel edukasi, panduan, dan tips seputar produk Apple.</p>
                    </div>
                    <a href="<?= base_url('views/admin/blog/tambah.php') ?>" class="inline-flex items-center gap-2 rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 self-start sm:self-auto cursor-pointer">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        Tulis Artikel Baru
                    </a>
                </div>

                <!-- Bar Filter: Search & Tombol Draft di samping kanannya -->
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-1 flex-wrap items-center gap-2.5">
                        <!-- Input Pencarian -->
                        <form action="<?= base_url('views/admin/blog/index.php') ?>" method="GET" class="relative flex-1 sm:max-w-xs min-w-[200px]">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                            <input
                                type="text"
                                name="q"
                                value="<?= htmlspecialchars($search_query) ?>"
                                placeholder="Cari judul artikel..."
                                class="h-10 w-full rounded-xl border border-silver-200 bg-white pl-10 pr-8 text-xs text-ink placeholder:text-neutral-400 focus:border-ink focus:outline-none focus:ring-1 focus:ring-ink transition"
                            />
                            <?php if ($search_query): ?>
                                <a href="<?= base_url('views/admin/blog/index.php') ?>" class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-neutral-400 hover:text-ink">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                </a>
                            <?php endif; ?>
                        </form>

                        <!-- Tombol Draft dengan Icon di samping kanan Search -->
                        <a href="<?= base_url('views/admin/blog/draft.php') ?>" class="inline-flex h-10 items-center gap-2 rounded-xl border border-silver-200 bg-white px-4 text-xs font-semibold text-neutral-700 shadow-2xs transition hover:border-ink hover:text-ink hover:bg-silver-50 shrink-0">
                            <svg class="h-4 w-4 text-neutral-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                            </svg>
                            <span>Draft</span>
                            <?php if ($status_counts['draft'] > 0): ?>
                                <span class="rounded-full bg-silver-100 px-2 py-0.5 text-[10px] font-bold text-neutral-600 border border-silver-200"><?= $status_counts['draft'] ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>

                <!-- Card Tabel Artikel Publish (Tanpa Kolom Status & Tanpa Badge Pill) -->
                <div class="rounded-3xl border border-silver-200 bg-white p-4 sm:p-6 shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[600px] text-left text-sm">
                            <thead class="border-b border-silver-200 text-xs uppercase tracking-wider text-neutral-400">
                                <tr>
                                    <th class="pb-3.5 font-semibold">Artikel</th>
                                    <th class="pb-3.5 font-semibold">Kategori</th>
                                    <th class="pb-3.5 font-semibold">Diperbarui</th>
                                    <th class="pb-3.5 font-semibold text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-silver-200 text-neutral-600">
                                <?php if (!empty($posts)): ?>
                                    <?php foreach ($posts as $p): ?>
                                        <?php 
                                            $coverImg = !empty($p['cover_image']) ? $p['cover_image'] : 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=400&q=80&auto=format&fit=crop';
                                            if (!str_starts_with($coverImg, 'http') && !str_starts_with($coverImg, '/')) {
                                                $coverImg = base_url($coverImg);
                                            }
                                        ?>
                                        <tr class="hover:bg-silver-100/60 transition group">
                                            <!-- Artikel Thumbnail & Info -->
                                            <td class="py-4 pr-4">
                                                <div class="flex items-center gap-3.5">
                                                    <div class="h-12 w-12 shrink-0 overflow-hidden rounded-xl border border-silver-200 bg-cream">
                                                        <img src="<?= htmlspecialchars($coverImg) ?>" alt="<?= htmlspecialchars($p['title']) ?>" class="h-full w-full object-cover transition duration-300 group-hover:scale-105" onerror="this.src='https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=200&q=80&auto=format&fit=crop';" />
                                                    </div>
                                                    <div class="min-w-0 max-w-md">
                                                        <a href="<?= base_url('views/admin/blog/edit.php?id=' . $p['id']) ?>" class="font-semibold text-ink line-clamp-1 hover:underline text-sm">
                                                             <?= htmlspecialchars($p['title']) ?>
                                                        </a>
                                                        <p class="mt-0.5 text-xs text-neutral-400 line-clamp-1">
                                                            <?= htmlspecialchars($p['excerpt'] ?: strip_tags($p['content'])) ?>
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>

                                            <!-- Kategori (Teks Biasa Tanpa Badge Pill) -->
                                            <td class="py-4 whitespace-nowrap text-xs font-medium text-neutral-600">
                                                <?= htmlspecialchars($p['category']) ?>
                                            </td>

                                            <!-- Tanggal Update -->
                                            <td class="py-4 whitespace-nowrap text-xs text-neutral-500">
                                                <?= format_date_indonesia($p['updated_at'] ?? $p['created_at'], false) ?>
                                            </td>

                                            <!-- Aksi: Tombol Titik 3 (Trigger Floating Menu) -->
                                            <td class="py-4 text-right whitespace-nowrap">
                                                <button
                                                    type="button"
                                                    onclick="openBlogActionMenu(event, <?= $p['id'] ?>, '<?= addslashes(htmlspecialchars($p['title'])) ?>')"
                                                    class="blog-action-trigger grid h-8 w-8 place-items-center rounded-full border border-silver-200 bg-white text-neutral-500 shadow-2xs transition hover:border-ink hover:text-ink hover:bg-silver-50 focus:outline-none cursor-pointer inline-flex ml-auto"
                                                    aria-label="Menu Aksi"
                                                    title="Menu Aksi"
                                                    data-id="<?= $p['id'] ?>"
                                                >
                                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                                        <circle cx="12" cy="5" r="1.75"/>
                                                        <circle cx="12" cy="12" r="1.75"/>
                                                        <circle cx="12" cy="19" r="1.75"/>
                                                    </svg>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="py-16 text-center">
                                            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-silver-100 text-neutral-400">
                                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                                            </div>
                                            <h3 class="mt-4 text-sm font-semibold text-ink">Belum ada artikel publish</h3>
                                            <p class="mt-1 text-xs text-neutral-400">
                                                <?php if ($search_query): ?>
                                                    Tidak ada artikel publish yang cocok dengan "<?= htmlspecialchars($search_query) ?>".
                                                <?php else: ?>
                                                    Saat ini belum ada artikel yang dipublikasikan ke website.
                                                <?php endif; ?>
                                            </p>
                                            <div class="mt-5">
                                                <?php if ($search_query): ?>
                                                    <a href="<?= base_url('views/admin/blog/index.php') ?>" class="rounded-full border border-silver-200 bg-white px-4 py-2 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink">
                                                        Reset Pencarian
                                                    </a>
                                                <?php else: ?>
                                                    <a href="<?= base_url('views/admin/blog/tambah.php') ?>" class="rounded-full bg-ink px-5 py-2 text-xs font-semibold text-white transition hover:bg-neutral-800">
                                                        Tulis Artikel Sekarang
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <?php
    $js_posts_map = [];
    if (!empty($posts)) {
        foreach ($posts as $p) {
            $coverImg = !empty($p['cover_image']) ? $p['cover_image'] : 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=800&q=80&auto=format&fit=crop';
            if (!str_starts_with($coverImg, 'http') && !str_starts_with($coverImg, '/')) {
                $coverImg = base_url($coverImg);
            }
            $js_posts_map[$p['id']] = [
                'id' => (int)$p['id'],
                'title' => $p['title'],
                'category' => $p['category'],
                'author' => $p['author_name'] ?? 'Admin NAFA iSTORE',
                'cover_image' => $coverImg,
                'excerpt' => $p['excerpt'] ?: strip_tags($p['content']),
                'content' => $p['content'],
                'read_time' => $p['read_time'] ?? calculate_read_time($p['content'] ?? ''),
                'formatted_date' => format_date_indonesia($p['updated_at'] ?? $p['created_at'], false),
                'edit_url' => base_url('views/admin/blog/edit.php?id=' . $p['id']),
            ];
        }
    }
    ?>

    <!-- ══════════ MODAL PREVIEW ARTIKEL BLOG (INTERNAL ADMIN) ══════════ -->
    <div id="modalPreviewBlog" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="previewTitle">
        <!-- Backdrop -->
        <div id="backdropPreviewBlog" onclick="closePreviewModal()" class="fixed inset-0 bg-black/40 backdrop-blur-sm transition-opacity duration-200 cursor-pointer"></div>

        <!-- Modal Dialog Window -->
        <div class="relative z-10 flex flex-col w-full max-w-3xl max-h-[90vh] rounded-3xl border border-silver-200 bg-white shadow-2xl overflow-hidden animate-fade-in">
            <!-- Modal Header (Sticky) -->
            <div class="flex items-center justify-between border-b border-silver-200 bg-white/95 px-6 py-4 sm:px-8 backdrop-blur-md shrink-0">
                <div class="flex items-center gap-3">
                    <span id="previewCategory" class="text-xs font-semibold uppercase tracking-wider text-neutral-500"></span>
                    <span class="text-neutral-300">•</span>
                    <span id="previewDate" class="text-xs text-neutral-400"></span>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        onclick="closePreviewModal()"
                        class="grid h-8 w-8 place-items-center rounded-full border border-silver-200 bg-white text-neutral-400 transition hover:border-ink hover:text-ink cursor-pointer focus:outline-none"
                        title="Tutup Preview (Esc)"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Modal Body (Scrollable) -->
            <div class="flex-1 overflow-y-auto p-6 sm:p-8 space-y-6">
                <!-- Judul Artikel -->
                <h2 id="previewTitle" class="text-2xl font-bold tracking-tight text-ink sm:text-3xl leading-snug"></h2>

                <!-- Author & Read Time (Plain text minimalis) -->
                <div class="flex items-center gap-2 text-xs text-neutral-500">
                    <span class="font-medium text-ink" id="previewAuthor">Admin NAFA iSTORE</span>
                    <span>•</span>
                    <span id="previewReadTime"></span>
                </div>

                <!-- Cover Image -->
                <div class="w-full overflow-hidden rounded-2xl border border-silver-200 bg-cream max-h-[400px]">
                    <img id="previewImage" src="" alt="Cover Artikel" class="w-full h-full object-cover max-h-[400px]" />
                </div>

                <!-- Isi Lengkap Konten Artikel -->
                <div id="previewContent" class="text-sm leading-relaxed text-neutral-700 space-y-4 pt-2"></div>
            </div>

            <!-- Modal Footer (Sticky) -->
            <div class="flex items-center justify-between border-t border-silver-200 bg-silver-50 px-6 py-4 sm:px-8 shrink-0">
                <span class="text-xs font-medium text-neutral-400">Preview Internal Admin</span>
                <div class="flex items-center gap-2.5">
                    <button
                        type="button"
                        onclick="closePreviewModal()"
                        class="rounded-full border border-silver-200 bg-white px-5 py-2 text-xs font-semibold text-neutral-600 shadow-2xs transition hover:border-ink hover:text-ink cursor-pointer"
                    >
                        Tutup
                    </button>
                    <a
                        id="previewEditLink"
                        href="#"
                        class="inline-flex items-center gap-1.5 rounded-full bg-ink px-5 py-2 text-xs font-semibold text-white shadow-2xs transition hover:bg-neutral-800 cursor-pointer"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" /></svg>
                        Edit Artikel
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ══════════ FLOATING ACTION MENU (PORTAL KE BODY) ══════════ -->
    <div
        id="blogFloatingActionMenu"
        class="fixed hidden w-44 rounded-2xl border border-silver-200 bg-white p-1.5 shadow-xl ring-1 ring-black/5 z-50 transition-all text-left"
        role="menu"
    >
        <!-- 1. Lihat (Preview internal admin) -->
        <button
            type="button"
            id="btnActionPreview"
            class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-neutral-700 transition hover:bg-silver-100 hover:text-ink cursor-pointer"
            role="menuitem"
        >
            <svg class="h-4 w-4 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span>Lihat</span>
        </button>

        <!-- 2. Jadikan Draft -->
        <a
            id="btnActionToggleStatus"
            href="#"
            class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-neutral-700 transition hover:bg-silver-100 hover:text-ink cursor-pointer"
            role="menuitem"
        >
            <svg class="h-4 w-4 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
            </svg>
            <span id="labelActionToggleStatus">Jadikan Draft</span>
        </a>

        <!-- 3. Edit -->
        <a
            id="btnActionEdit"
            href="#"
            class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-neutral-700 transition hover:bg-silver-100 hover:text-ink cursor-pointer"
            role="menuitem"
        >
            <svg class="h-4 w-4 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
            </svg>
            <span>Edit</span>
        </a>

        <!-- 4. Hapus -->
        <div class="my-1 border-t border-silver-200"></div>
        <a
            id="btnActionDelete"
            href="#"
            class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 hover:text-rose-700 cursor-pointer"
            role="menuitem"
        >
            <svg class="h-4 w-4 text-rose-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
            </svg>
            <span>Hapus</span>
        </a>
    </div>

    <?php require_once APP_ROOT . '/views/includes/blog-confirm-modal.php'; ?>

    <script src="<?= asset('js/components/custom-select.js') ?>?v=<?= time() ?>"></script>
    <script>
    const BLOG_POSTS_DATA = <?= json_encode($js_posts_map, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
    let currentActivePostId = null;

    // Buka Floating Dropdown Menu (Fixed Positioning - Bebas dari table overflow)
    function openBlogActionMenu(event, postId, postTitle) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        const menu = document.getElementById('blogFloatingActionMenu');
        const trigger = event.currentTarget || event.target.closest('.blog-action-trigger');
        if (!menu || !trigger) return;

        // Toggle jika tombol yang sama diklik
        if (!menu.classList.contains('hidden') && currentActivePostId === postId) {
            closeBlogActionMenu();
            return;
        }

        currentActivePostId = postId;

        // Pasang target link & handler aksi
        const btnPreview = document.getElementById('btnActionPreview');
        if (btnPreview) {
            btnPreview.onclick = () => {
                closeBlogActionMenu();
                openPreviewModal(postId);
            };
        }

        const btnToggle = document.getElementById('btnActionToggleStatus');
        if (btnToggle) {
            const toggleUrl = `<?= base_url('controllers/BlogController.php?action=toggle_status') ?>`;
            btnToggle.href = '#';
            btnToggle.onclick = (e) => {
                e.preventDefault();
                const titleText = (BLOG_POSTS_DATA[postId] && BLOG_POSTS_DATA[postId].title) || postTitle || 'ini';
                closeBlogActionMenu();
                window.openBlogConfirmModal({
                    mode: 'draft',
                    title: 'Jadikan Draft?',
                    description: `Artikel "${titleText}" akan dialihkan ke Draft dan disembunyikan dari website publik.`,
                    confirmLabel: 'Ya, Jadikan Draft',
                    onConfirm: () => {
                        window.submitPostForm(toggleUrl, { id: postId });
                    }
                });
            };
        }

        const btnEdit = document.getElementById('btnActionEdit');
        if (btnEdit) {
            btnEdit.href = `<?= base_url('views/admin/blog/edit.php?id=') ?>${postId}`;
        }

        const btnDelete = document.getElementById('btnActionDelete');
        if (btnDelete) {
            const deleteUrl = `<?= base_url('controllers/BlogController.php?action=delete') ?>`;
            btnDelete.href = '#';
            btnDelete.onclick = (e) => {
                e.preventDefault();
                const titleText = (BLOG_POSTS_DATA[postId] && BLOG_POSTS_DATA[postId].title) || postTitle || 'ini';
                closeBlogActionMenu();
                window.openBlogConfirmModal({
                    mode: 'delete',
                    title: 'Hapus Artikel?',
                    description: `Artikel "${titleText}" akan dihapus permanen dari daftar blog.`,
                    confirmLabel: 'Ya, Hapus',
                    onConfirm: () => {
                        window.submitPostForm(deleteUrl, { id: postId });
                    }
                });
            };
        }

        // Tampilkan dan posisikan floating menu
        menu.classList.remove('hidden');

        const triggerRect = trigger.getBoundingClientRect();
        const menuWidth = 176;
        const menuHeight = menu.offsetHeight || 160;

        let left = triggerRect.right - menuWidth;
        if (left < 10) left = 10;

        let top = triggerRect.bottom + 6;
        if (top + menuHeight > window.innerHeight - 10) {
            top = triggerRect.top - menuHeight - 6;
        }

        menu.style.top = `${Math.round(top)}px`;
        menu.style.left = `${Math.round(left)}px`;
    }

    function closeBlogActionMenu() {
        const menu = document.getElementById('blogFloatingActionMenu');
        if (menu) menu.classList.add('hidden');
        currentActivePostId = null;
    }

    // Tutup floating menu saat scroll atau klik di luar
    window.addEventListener('scroll', closeBlogActionMenu, true);
    window.addEventListener('resize', closeBlogActionMenu);
    document.addEventListener('click', (e) => {
        const menu = document.getElementById('blogFloatingActionMenu');
        if (menu && !menu.contains(e.target) && !e.target.closest('.blog-action-trigger')) {
            closeBlogActionMenu();
        }
    });

    // Helper render markdown/HTML konten artikel
    function renderMarkdownContent(content) {
        if (!content) return '<p class="text-neutral-400 italic">Konten artikel belum diisi.</p>';
        // Jika sudah mengandung markup HTML dari editor
        if (/<(?:p|h[1-6]|ul|ol|li|div|blockquote)[\s>]/i.test(content)) {
            return typeof window.sanitizeHTML === 'function' ? window.sanitizeHTML(content) : escapeHtml(content);
        }

        const paragraphs = content.split(/\n\n+/);
        return paragraphs.map(par => {
            const trimmed = par.trim();
            if (!trimmed) return '';
            if (trimmed.startsWith('## ')) {
                return `<h3 class="text-lg font-bold text-ink mt-6 mb-2">${escapeHtml(trimmed.replace('## ', ''))}</h3>`;
            }
            if (trimmed.startsWith('### ')) {
                return `<h4 class="text-base font-semibold text-ink mt-4 mb-1.5">${escapeHtml(trimmed.replace('### ', ''))}</h4>`;
            }
            if (trimmed.startsWith('- ') || trimmed.startsWith('* ')) {
                const items = trimmed.split(/\n/).map(li => `<li>${escapeHtml(li.replace(/^[-*]\s*/, ''))}</li>`).join('');
                return `<ul class="list-disc pl-5 space-y-1 text-neutral-600">${items}</ul>`;
            }
            return `<p class="leading-relaxed text-neutral-600">${escapeHtml(trimmed).replace(/\n/g, '<br>')}</p>`;
        }).filter(Boolean).join('');
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Modal Preview Handlers
    function openPreviewModal(id) {
        const post = BLOG_POSTS_DATA[id];
        if (!post) return;

        document.getElementById('previewTitle').textContent = post.title;
        document.getElementById('previewCategory').textContent = post.category;
        document.getElementById('previewDate').textContent = post.formatted_date;
        document.getElementById('previewAuthor').textContent = post.author || 'Admin NAFA iSTORE';
        document.getElementById('previewReadTime').textContent = post.read_time;

        const imgEl = document.getElementById('previewImage');
        imgEl.src = post.cover_image;
        imgEl.alt = post.title;

        const contentEl = document.getElementById('previewContent');
        contentEl.innerHTML = renderMarkdownContent(post.content);

        const editLink = document.getElementById('previewEditLink');
        if (editLink) editLink.href = post.edit_url;

        const modal = document.getElementById('modalPreviewBlog');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    }

    function closePreviewModal() {
        const modal = document.getElementById('modalPreviewBlog');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }
    }

    // Keyboard Escape Listener
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closePreviewModal();
            closeBlogActionMenu();
        }
    });
    </script>
</body>
</html>

<?php
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';
require_once APP_ROOT . '/views/includes/blog-model.php';

require_auth();

$id = (int)($_GET['id'] ?? 1);
$post = get_blog_post_by_id($id);

if (!$post) {
    header('Location: ' . base_url('views/admin/blog/index.php?msg=not_found'));
    exit;
}

$page_title = 'Edit Artikel — Admin NAFA iSTORE';
$admin_page = 'blog';
$error_msg = $_GET['error'] ?? null;
$isDraft = ($post['status'] ?? '') === 'draft';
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
    <link rel="stylesheet" href="<?= asset('css/components/file-upload.css') ?>?v=<?= time() ?>" />
    <link rel="stylesheet" href="<?= asset('css/components/rich-editor.css') ?>?v=<?= time() ?>" />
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
                        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Edit Artikel Blog</h1>
                        <p class="mt-1 text-sm text-neutral-500">Perbarui konten edukasi, kategori, dan kontrol status publikasi artikel.</p>
                    </div>
                    <a href="<?= base_url('views/admin/blog/index.php') ?>" class="inline-flex items-center gap-1.5 rounded-full border border-silver-200 bg-white px-4 py-2 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink self-start sm:self-auto shadow-2xs">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        Kembali ke Blog
                    </a>
                </div>

                <?php if ($error_msg): ?>
                <div class="mb-6 flex items-center justify-between rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-2xs">
                    <div class="flex items-center gap-2">
                        <svg class="h-4 w-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
                        <span class="font-medium"><?= htmlspecialchars($error_msg) ?></span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-rose-400 hover:text-rose-600 transition">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                <?php endif; ?>

                <form id="blogEditForm" action="<?= base_url('controllers/BlogController.php?action=update&id=' . urlencode($id)) ?>" method="POST" enctype="multipart/form-data" class="w-full rounded-3xl border border-silver-200 bg-white p-6 sm:p-8 shadow-sm space-y-6">
                    <?= csrf_field() ?>
                    <input type="hidden" name="status" id="blogStatusInput" value="<?= $isDraft ? 'draft' : 'published' ?>" />

                    <!-- Judul Artikel -->
                    <div>
                        <label class="text-xs font-semibold text-neutral-700">Judul Artikel <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" value="<?= htmlspecialchars($post['title'] ?? '') ?>" required class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                    </div>

                    <!-- Kategori Artikel & Saran Kategori Cepat -->
                    <div>
                        <label class="text-xs font-semibold text-neutral-700">Kategori Artikel <span class="text-rose-500">*</span></label>
                        <input type="text" id="categoryInput" name="category" value="<?= htmlspecialchars($post['category'] ?? 'Panduan') ?>" required placeholder="Contoh: Panduan, Tips & Trik, Perawatan" class="mt-1.5 w-full rounded-2xl border border-silver-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-ink" />
                        
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="text-xs text-neutral-400">Pilihan cepat:</span>
                            <?php foreach (['Panduan', 'Perawatan', 'Tips & Trik', 'Edukasi', 'Berita'] as $chip): ?>
                                <button type="button" onclick="document.getElementById('categoryInput').value = '<?= $chip ?>'" class="text-xs text-neutral-500 hover:text-ink underline decoration-neutral-300 transition cursor-pointer">
                                    <?= $chip ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Input File Thumbnail Artikel -->
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1.5">Foto Thumbnail <span class="text-rose-500">*</span></label>
                        <input type="hidden" name="existing_thumbnail" value="<?= htmlspecialchars($post['cover_image'] ?? '') ?>" />
                        
                        <?php 
                            $coverImg = !empty($post['cover_image']) ? $post['cover_image'] : 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=800&q=80&auto=format&fit=crop';
                            if (!str_starts_with($coverImg, 'http') && !str_starts_with($coverImg, '/')) {
                                $coverImg = base_url($coverImg);
                            }
                            $thumbName = basename($post['cover_image'] ?? 'thumbnail.webp');
                        ?>

                        <div class="theme-file-upload">
                            <div class="file-input-bar">
                                <input type="file" id="thumbUpload" name="thumbnail_file" accept="image/*" class="sr-only file-upload-input" />
                                <button type="button" class="btn-choose-file">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                    Ganti Foto
                                </button>
                                <span class="file-upload-label text-xs text-ink font-semibold truncate flex-1"><?= htmlspecialchars($thumbName) ?></span>
                            </div>
                            <div class="file-preview-box mt-2.5">
                                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border border-silver-200 bg-white p-1 overflow-hidden shadow-2xs">
                                    <img src="<?= htmlspecialchars($coverImg) ?>" alt="Preview" class="h-full w-full object-cover" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="file-preview-name text-xs font-semibold text-ink truncate"><?= htmlspecialchars($thumbName) ?></p>
                                    <p class="mt-0.5 text-[11px] text-neutral-400">Pratinjau gambar thumbnail aktif</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-2 text-xs text-neutral-400 flex flex-col sm:flex-row sm:items-center gap-1.5">
                            <span class="shrink-0">Atau ganti dengan URL gambar:</span>
                            <input type="url" name="cover_image_url" placeholder="https://images.unsplash.com/..." class="w-full sm:flex-1 rounded-xl border border-silver-200 px-3 py-1.5 text-xs outline-none focus:border-ink" />
                        </div>
                    </div>

                    <!-- Kolom Konten Artikel (Apple Rich Text Editor) -->
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold text-neutral-700">Konten Artikel <span class="text-rose-500">*</span></label>
                            <span class="text-[11px] text-neutral-400">Gunakan heading ## untuk sub-judul</span>
                        </div>
                        <div class="mt-1.5">
                            <textarea id="articleContent" name="content" data-rich-editor required placeholder="Tulis isi artikel edukasi di sini..."><?= htmlspecialchars($post['content'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Tombol Aksi Simpan Draft & Perbarui -->
                    <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 border-t border-silver-200">
                        <a href="<?= base_url('views/admin/blog/index.php') ?>" class="inline-flex justify-center rounded-full border border-silver-200 bg-white px-6 py-3 text-xs font-semibold text-neutral-600 transition hover:border-ink hover:text-ink">
                            Batal
                        </a>

                        <!-- Simpan sebagai Draft -->
                        <button type="button" id="btnSaveDraftBlog" data-blog-submit-status="draft" class="inline-flex items-center justify-center gap-2 rounded-full border border-silver-300 bg-white px-6 py-3 text-xs font-semibold text-neutral-700 transition hover:border-ink hover:text-ink hover:bg-silver-50 cursor-pointer shadow-2xs">
                            <svg class="h-4 w-4 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                            Simpan sebagai Draft
                        </button>

                        <!-- Simpan & Publikasikan -->
                        <button type="button" id="btnPublishBlog" data-blog-submit-status="published" class="inline-flex items-center justify-center gap-2 rounded-full bg-ink px-8 py-3 text-xs font-semibold text-white transition hover:bg-neutral-800 shadow-sm cursor-pointer">
                            <svg class="h-4 w-4 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            Simpan & Publikasikan
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <?php require_once APP_ROOT . '/views/includes/blog-confirm-modal.php'; ?>

    <!-- Script Custom Select, File Upload & Rich Editor -->
    <script src="<?= asset('js/components/custom-select.js') ?>?v=<?= time() ?>"></script>
    <script src="<?= asset('js/components/file-upload.js') ?>?v=<?= time() ?>"></script>
    <script src="<?= asset('js/components/rich-editor.js') ?>?v=<?= time() ?>"></script>
    <script>
        window.setupBlogFormConfirm('blogEditForm', {
            draft: {
                title: 'Simpan sebagai Draft?',
                description: 'Perubahan pada artikel {title} akan disimpan sebagai Draft dan tidak tampil di website publik.',
                confirmLabel: 'Ya, Simpan Draft'
            },
            published: {
                title: 'Simpan & Publikasikan?',
                description: 'Perubahan pada artikel {title} akan disimpan dan dipublikasikan ke website.',
                confirmLabel: 'Ya, Publikasikan'
            }
        });
    </script>
</body>
</html>

<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/blog-model.php';

// Cek apakah artikel berstatus draft
$reqId = $_GET['id'] ?? '';
$targetPost = $reqId ? get_blog_post_by_id($reqId) : null;
$isTargetDraft = $targetPost && (($targetPost['status'] ?? '') === 'draft' || empty($targetPost['is_published']));
$page_title = ($targetPost && !$isTargetDraft) ? ($targetPost['title'] . ' — NAFA iSTORE') : 'Artikel Blog — NAFA iSTORE';
$current_page = 'blog';
$js_blog_posts = get_published_blog_posts_for_js();

require_once APP_ROOT . '/views/includes/header.php';
require_once APP_ROOT . '/views/includes/navbar.php';
?>

  <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <!-- Breadcrumb -->
    <nav class="flex items-center text-xs text-neutral-400">
      <a href="<?= base_url('index.php') ?>" class="hover:text-ink">Beranda</a>
      <span class="mx-2">/</span>
      <a href="<?= base_url('index.php?page=blog') ?>" class="hover:text-ink">Blog</a>
      <span class="mx-2">/</span>
      <span class="truncate max-w-[10rem] text-ink sm:max-w-xs" id="bcTitle">…</span>
    </nav>

    <?php if ($isTargetDraft): ?>
      <!-- Tampilan Khusus Jika Artikel Masih Berstatus DRAFT -->
      <div class="py-24 text-center max-w-lg mx-auto">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-silver-100 text-neutral-500 mb-4">
          <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-silver-200 px-3 py-1 text-xs font-semibold text-neutral-600 mb-3">
          <span class="h-2 w-2 rounded-full bg-neutral-400"></span>
          Status: Draft
        </span>
        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Artikel Belum Dipublikasikan</h1>
        <p class="mt-2 text-sm text-neutral-500">Artikel "<?= htmlspecialchars($targetPost['title'] ?? '') ?>" saat ini masih berstatus draf internal dan belum tersedia untuk publik.</p>
        <div class="mt-6 flex items-center justify-center gap-3">
          <a href="<?= base_url('index.php?page=blog') ?>" class="inline-flex rounded-full bg-ink px-7 py-3 text-xs font-semibold text-white transition hover:bg-neutral-800">Kembali ke Blog</a>
        </div>
      </div>
    <?php else: ?>
      <!-- Empty state kalau id tidak valid -->
      <div id="notFound" class="hidden py-32 text-center">
        <h1 class="text-xl font-semibold">Artikel tidak ditemukan</h1>
        <p class="mt-2 text-neutral-500">Artikel yang kamu cari mungkin sudah dipindahkan atau dihapus.</p>
        <a href="<?= base_url('index.php?page=blog') ?>" class="mt-6 inline-block rounded-full bg-ink px-8 py-3.5 text-sm font-semibold text-cream transition hover:bg-neutral-800">Kembali ke Blog</a>
      </div>

      <article id="articleWrap" class="mt-8">
        <div class="mx-auto max-w-3xl">
          <div class="flex flex-wrap items-center gap-3 text-xs text-neutral-400">
            <span id="aCat" class="rounded-full bg-cream px-3 py-1 font-semibold text-ink"></span>
            <span id="aDate"></span>
          </div>
          <h1 id="aTitle" class="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl"></h1>
          <p id="aExcerpt" class="mt-4 text-neutral-500"></p>
        </div>

        <div class="mx-auto max-w-3xl">
          <img id="aImg" src="" alt="" class="mt-8 aspect-[16/9] w-full rounded-4xl border border-silver-200 bg-cream object-cover" />
        </div>

        <div id="aBody" class="mx-auto mt-10 max-w-3xl space-y-5 leading-relaxed text-neutral-600"></div>

        <!-- CTA bantuan -->
        <div class="mx-auto mt-14 max-w-3xl rounded-3xl bg-cream p-8 text-center sm:p-10">
          <p class="text-lg font-semibold text-ink">Butuh bantuan langsung?</p>
          <p class="mt-1 text-sm text-neutral-500">Tim NAFA iSTORE siap bantu lewat WhatsApp.</p>
          <a href="https://wa.me/<?= APP_WA ?>" target="_blank" rel="noopener noreferrer" class="mt-5 inline-block rounded-full bg-ink px-7 py-3.5 text-sm font-semibold text-cream transition hover:bg-neutral-800">Chat Sekarang</a>
        </div>
      </article>

      <!-- Artikel lainnya -->
      <section id="relatedWrap" class="mt-20 border-t border-silver-200 pt-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
          <h2 class="text-2xl font-semibold tracking-tight sm:text-3xl">Artikel lainnya</h2>
          <a href="<?= base_url('index.php?page=blog') ?>" class="text-sm font-semibold underline decoration-neutral-300 underline-offset-8 transition hover:decoration-ink">Semua artikel →</a>
        </div>
        <div id="relatedGrid" class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"></div>
      </section>
    <?php endif; ?>
  </main>

<?php
$extra_scripts = '<script>window.INITIAL_BLOG_POST = ' . json_encode($isTargetDraft ? null : $targetPost, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . ';</script>'
               . '<script>window.NAFA_BLOG_POSTS = ' . json_encode($js_blog_posts, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . ';</script>'
               . '<script src="' . asset_v('js/data-blog.js') . '"></script>'
               . '<script src="' . asset_v('js/pages/blog-detail.js') . '"></script>';
require_once APP_ROOT . '/views/includes/footer.php';
?>

<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/blog-model.php';

$page_title = 'Blog & Panduan Edukasi — NAFA iSTORE';
$current_page = 'blog';
$js_blog_posts = get_published_blog_posts_for_js();

require_once APP_ROOT . '/views/includes/header.php';
require_once APP_ROOT . '/views/includes/navbar.php';
?>

  <main class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
    <div class="reveal max-w-xl">
      <p class="text-xs font-semibold uppercase tracking-[0.25em] text-neutral-500">Blog Edukasi</p>
      <h1 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">Tips & panduan dari toko</h1>
      <p class="mt-3 text-neutral-500">Belajar merawat iPhone, trik tersembunyi, dan panduan beli-pilih langsung dari tim kami.</p>
    </div>

    <!-- Filter kategori -->
    <div class="reveal mt-8 flex flex-wrap gap-2">
      <button data-cat="semua" class="catBtn rounded-full border border-silver-200 px-5 py-2.5 text-sm font-semibold transition">Semua</button>
      <button data-cat="Perawatan" class="catBtn rounded-full border border-silver-200 px-5 py-2.5 text-sm font-semibold transition">Perawatan</button>
      <button data-cat="Tips & Trik" class="catBtn rounded-full border border-silver-200 px-5 py-2.5 text-sm font-semibold transition">Tips & Trik</button>
      <button data-cat="Panduan" class="catBtn rounded-full border border-silver-200 px-5 py-2.5 text-sm font-semibold transition">Panduan</button>
    </div>

    <!-- Grid artikel -->
    <div id="blogGrid" class="reveal mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"></div>
    <p id="emptyBlog" class="hidden py-20 text-center text-neutral-400">Tidak ada artikel di kategori ini.</p>
  </main>

<?php
$extra_scripts = '<script>window.NAFA_BLOG_POSTS = ' . json_encode($js_blog_posts, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . ';</script>'
               . '<script src="' . asset_v('js/data-blog.js') . '"></script>'
               . '<script src="' . asset_v('js/pages/blog.js') . '"></script>';
require_once APP_ROOT . '/views/includes/footer.php';
?>

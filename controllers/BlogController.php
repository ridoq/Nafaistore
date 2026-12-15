<?php
/**
 * NAFA iSTORE — Blog Controller (Backend CRUD)
 * Menangani logika data & aksi CRUD untuk artikel blog edukasi,
 * dengan pemisahan artikel Publish & Draft sesuai arahan desain.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../views/includes/helpers.php';
require_once __DIR__ . '/../views/includes/auth-guard.php';
require_once __DIR__ . '/../views/includes/blog-model.php';

class BlogController {

    public function __construct() {
        require_auth();
    }

    /**
     * Tampilkan daftar artikel blog yang SUDAH PUBLISH
     */
    public function index() {
        $page_title = 'Artikel Blog — Admin NAFA iSTORE';
        $admin_page = 'blog';
        $search_query = trim($_GET['q'] ?? '');

        // Tampilkan hanya artikel yang berstatus published
        $posts = get_blog_posts('published', $search_query ?: null);
        $status_counts = count_blog_posts_by_status();

        require __DIR__ . '/../views/admin/blog/index.php';
    }

    /**
     * Tampilkan daftar artikel blog yang berstatus DRAFT
     */
    public function draft() {
        $page_title = 'Draft Artikel Blog — Admin NAFA iSTORE';
        $admin_page = 'blog';
        $search_query = trim($_GET['q'] ?? '');

        // Tampilkan hanya artikel yang berstatus draft
        $posts = get_blog_posts('draft', $search_query ?: null);
        $status_counts = count_blog_posts_by_status();

        require __DIR__ . '/../views/admin/blog/draft.php';
    }

    /**
     * Tampilkan form tulis artikel baru
     */
    public function create() {
        $page_title = 'Tulis Artikel Edukasi — Admin NAFA iSTORE';
        $admin_page = 'blog';
        require __DIR__ . '/../views/admin/blog/tambah.php';
    }

    /**
     * Simpan artikel baru ke database / data store
     */
    public function store() {
        require_post_and_csrf(false);

        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'Panduan');
        $content = trim($_POST['content'] ?? '');
        
        // Status: 'published' atau 'draft'
        $status = trim($_POST['status'] ?? 'published');
        if ($status !== 'draft' && $status !== 'published') {
            $status = 'published';
        }

        if (empty($title) || empty($content)) {
            header('Location: ' . base_url('views/admin/blog/tambah.php?error=' . urlencode('Judul dan konten artikel wajib diisi.')));
            exit;
        }

        // Upload thumbnail jika ada file baru
        $coverImage = '';
        $uploadErr = null;
        $uploaded = handle_image_upload($_FILES['thumbnail_file'] ?? null, 'assets/img/blog', null, $uploadErr);
        if ($uploadErr !== null) {
            header('Location: ' . base_url('views/admin/blog/tambah.php?error=' . rawurlencode($uploadErr)));
            exit;
        }
        if ($uploaded !== '') {
            $coverImage = $uploaded;
        }

        if (empty($coverImage) && !empty($_POST['cover_image_url'])) {
            $coverImage = trim($_POST['cover_image_url']);
        }

        $saved = save_blog_post([
            'title' => $title,
            'category' => $category,
            'content' => $content,
            'cover_image' => $coverImage,
            'status' => $status
        ]);

        if ($status === 'draft') {
            header('Location: ' . base_url('views/admin/blog/draft.php?msg=draft_created'));
        } else {
            header('Location: ' . base_url('views/admin/blog/index.php?msg=published_created'));
        }
        exit;
    }

    /**
     * Tampilkan form edit artikel berdasarkan ID
     */
    public function edit($id = null) {
        $id = (int)($id ?? $_GET['id'] ?? 1);
        $post = get_blog_post_by_id($id);

        if (!$post) {
            header('Location: ' . base_url('views/admin/blog/index.php?msg=not_found'));
            exit;
        }

        $page_title = 'Edit Artikel — Admin NAFA iSTORE';
        $admin_page = 'blog';
        require __DIR__ . '/../views/admin/blog/edit.php';
    }

    /**
     * Perbarui data artikel yang diedit
     */
    public function update($id = null) {
        require_post_and_csrf(false);
        $id = (int)($id ?? $_POST['id'] ?? $_GET['id'] ?? 1);

        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'Panduan');
        $content = trim($_POST['content'] ?? '');
        
        // Status: 'published' atau 'draft'
        $status = trim($_POST['status'] ?? 'published');
        if ($status !== 'draft' && $status !== 'published') {
            $status = 'published';
        }

        if (empty($title) || empty($content)) {
            header('Location: ' . base_url('views/admin/blog/edit.php?id=' . $id . '&error=' . urlencode('Judul dan konten wajib diisi.')));
            exit;
        }

        $coverImage = trim($_POST['existing_thumbnail'] ?? '');
        $uploadErr = null;
        $uploaded = handle_image_upload($_FILES['thumbnail_file'] ?? null, 'assets/img/blog', null, $uploadErr);
        if ($uploadErr !== null) {
            header('Location: ' . base_url('views/admin/blog/edit.php?id=' . $id . '&error=' . rawurlencode($uploadErr)));
            exit;
        }
        if ($uploaded !== '') {
            $coverImage = $uploaded;
        }

        if (empty($coverImage) && !empty($_POST['cover_image_url'])) {
            $coverImage = trim($_POST['cover_image_url']);
        }

        save_blog_post([
            'title' => $title,
            'category' => $category,
            'content' => $content,
            'cover_image' => $coverImage,
            'status' => $status
        ], $id);

        if ($status === 'draft') {
            header('Location: ' . base_url('views/admin/blog/draft.php?msg=draft_updated'));
        } else {
            header('Location: ' . base_url('views/admin/blog/index.php?msg=published_updated'));
        }
        exit;
    }

    /**
     * Toggle cepat status artikel: Published <-> Draft
     */
    public function toggleStatus($id = null) {
        require_post_and_csrf(false);
        $id = (int)($id ?? $_POST['id'] ?? $_GET['id'] ?? 0);
        $redirect = $_POST['redirect'] ?? $_GET['redirect'] ?? '';

        if ($id > 0) {
            $newStatus = toggle_blog_status($id);
            if ($newStatus === 'published') {
                // Berhasil dipublish
                if ($redirect === 'draft') {
                    header('Location: ' . base_url('views/admin/blog/draft.php?msg=published_toggled'));
                } else {
                    header('Location: ' . base_url('views/admin/blog/index.php?msg=published_toggled'));
                }
            } else {
                // Berhasil dijadikan draft
                header('Location: ' . base_url('views/admin/blog/index.php?msg=draft_toggled'));
            }
            exit;
        }

        header('Location: ' . base_url('views/admin/blog/index.php'));
        exit;
    }

    /**
     * Hapus artikel blog berdasarkan ID
     */
    public function delete($id = null) {
        require_post_and_csrf(false);
        $id = (int)($id ?? $_POST['id'] ?? $_GET['id'] ?? 0);
        $redirect = $_POST['redirect'] ?? $_GET['redirect'] ?? '';

        if ($id > 0) {
            delete_blog_post($id);
        }

        if ($redirect === 'draft') {
            header('Location: ' . base_url('views/admin/blog/draft.php?msg=deleted'));
        } else {
            header('Location: ' . base_url('views/admin/blog/index.php?msg=deleted'));
        }
        exit;
    }
}

// Router terpusat dengan middleware autentikasi staf & CSRF
$idArg = static fn(): array => [$_POST['id'] ?? $_GET['id'] ?? null];
dispatch_controller_routes(BlogController::class, __FILE__, [
    'index'         => ['handler' => 'index'],
    'draft'         => ['handler' => 'draft'],
    'create'        => ['handler' => 'store', 'post' => true, 'csrf' => true],
    'store'         => ['handler' => 'store', 'post' => true, 'csrf' => true],
    'update'        => ['handler' => 'update', 'post' => true, 'csrf' => true, 'args' => $idArg],
    'edit'          => ['handler' => 'update', 'post' => true, 'csrf' => true, 'args' => $idArg],
    'toggle_status' => ['handler' => 'toggleStatus', 'post' => true, 'csrf' => true, 'args' => $idArg],
    'delete'        => ['handler' => 'delete', 'post' => true, 'csrf' => true, 'args' => $idArg],
], 'index', ['auth' => ['super_admin', 'admin']]);

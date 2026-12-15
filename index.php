<?php
/**
 * NAFA iSTORE — Front Controller & Centralized Web Router
 * PBL Semester 3 D4 Sistem Informasi Bisnis (SIB) — Politeknik Negeri Malang
 *
 * Arsitektur: Front Controller + Declarative Middleware Pipeline
 * Mengkonsolidasikan rute publik, autentikasi staf, seluruh halaman panel admin (`?page=admin/...`),
 * serta gateway action controller (`?page=action&controller=...`) dalam satu tabel rute terpusat.
 */

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/views/includes/helpers.php';

$routes = [
    // 1. Beranda & Katalog Produk Publik
    'home'          => ['view' => 'views/public/home.php', 'auth' => false],
    'beranda'       => ['view' => 'views/public/home.php', 'auth' => false],
    'iphone'        => ['view' => 'views/public/iphone.php', 'auth' => false],
    'produk'        => ['view' => 'views/public/iphone.php', 'auth' => false],
    'iphone-baru'   => ['view' => 'views/public/iphone.php', 'auth' => false],
    'katalog'       => ['view' => 'views/public/katalog.php', 'auth' => false],
    'iphone-second' => ['view' => 'views/public/katalog.php', 'auth' => false],
    'second'        => ['view' => 'views/public/katalog.php', 'auth' => false],
    'detail-produk' => ['view' => 'views/public/detail-produk.php', 'auth' => false],
    'produk-detail' => ['view' => 'views/public/detail-produk.php', 'auth' => false],
    'detail'        => ['view' => 'views/public/detail-produk.php', 'auth' => false],

    // 2. Transaksi & Checkout Publik
    'checkout'      => ['view' => 'views/public/checkout.php', 'auth' => false],
    'pickup'        => ['view' => 'views/public/pickup.php', 'auth' => false],

    // 3. Edukasi & Informasi Gerai
    'blog'          => ['view' => 'views/public/blog.php', 'auth' => false],
    'blog-detail'   => ['view' => 'views/public/blog-detail.php', 'auth' => false],
    'detail-blog'   => ['view' => 'views/public/blog-detail.php', 'auth' => false],
    'kontak'        => ['view' => 'views/public/kontak.php', 'auth' => false],
    'hubungi-kami'  => ['view' => 'views/public/kontak.php', 'auth' => false],

    // 4. Autentikasi Staf
    'login'         => ['view' => 'views/auth/login.php', 'auth' => false],
    'register'      => ['view' => 'views/auth/register.php', 'auth' => false],
    'logout'        => [
        'auth' => false,
        'post' => true,
        'csrf' => true,
        'callable' => static function (): void {
            require_once __DIR__ . '/controllers/AuthController.php';
            (new AuthController())->logout();
        },
    ],

    // 5. Panel Admin Terpusat (Middleware Auth & Role Guard)
    'admin'                    => ['view' => 'views/admin/index.php', 'auth' => ['super_admin', 'admin']],
    'dashboard'                => ['view' => 'views/admin/index.php', 'auth' => ['super_admin', 'admin']],
    'admin/pesanan'            => ['view' => 'views/admin/pesanan/index.php', 'auth' => ['super_admin', 'admin']],
    'admin/pesanan/detail'     => ['view' => 'views/admin/pesanan/detail.php', 'auth' => ['super_admin', 'admin']],
    'admin/pesanan/blacklist'  => ['view' => 'views/admin/pesanan/blacklist.php', 'auth' => ['super_admin', 'admin']],
    'admin/produk'             => ['view' => 'views/admin/produk/index.php', 'auth' => ['super_admin', 'admin']],
    'admin/produk/baru'        => ['view' => 'views/admin/produk/baru.php', 'auth' => ['super_admin', 'admin']],
    'admin/produk/tambah'      => ['view' => 'views/admin/produk/tambah.php', 'auth' => ['super_admin', 'admin']],
    'admin/produk/tambah-baru' => ['view' => 'views/admin/produk/tambah-baru.php', 'auth' => ['super_admin', 'admin']],
    'admin/produk/edit'        => ['view' => 'views/admin/produk/edit.php', 'auth' => ['super_admin', 'admin']],
    'admin/produk/varian-baru' => ['view' => 'views/admin/produk/varian-baru.php', 'auth' => ['super_admin', 'admin']],
    'admin/produk/second'      => ['view' => 'views/admin/produk/second.php', 'auth' => ['super_admin', 'admin']],
    'admin/produk/tambah-second' => ['view' => 'views/admin/produk/tambah-second.php', 'auth' => ['super_admin', 'admin']],
    'admin/produk/edit-second'   => ['view' => 'views/admin/produk/edit-second.php', 'auth' => ['super_admin', 'admin']],
    'admin/produk/detail-second' => ['view' => 'views/admin/produk/detail-second.php', 'auth' => ['super_admin', 'admin']],
    'admin/produk/second-terjual'=> ['view' => 'views/admin/produk/second-terjual.php', 'auth' => ['super_admin', 'admin']],
    'admin/blog'               => ['view' => 'views/admin/blog/index.php', 'auth' => ['super_admin', 'admin']],
    'admin/blog/draft'         => ['view' => 'views/admin/blog/draft.php', 'auth' => ['super_admin', 'admin']],
    'admin/blog/tambah'        => ['view' => 'views/admin/blog/tambah.php', 'auth' => ['super_admin', 'admin']],
    'admin/blog/edit'          => ['view' => 'views/admin/blog/edit.php', 'auth' => ['super_admin', 'admin']],
    'admin/users'              => ['view' => 'views/admin/users/index.php', 'auth' => ['super_admin', 'admin']],
    'admin/users/tambah'       => ['view' => 'views/admin/users/tambah.php', 'auth' => ['super_admin']],
    'admin/users/edit'         => ['view' => 'views/admin/users/edit.php', 'auth' => ['super_admin']],
    'admin/profil-toko'        => ['view' => 'views/admin/profil-toko/index.php', 'auth' => ['super_admin']],
    'admin/profil-akun'        => ['view' => 'views/admin/profil-akun/index.php', 'auth' => ['super_admin', 'admin']],

    // 6. Gateway Action Controller Terpusat (?page=action&controller=<nama>&action=<aksi>)
    'action' => [
        'auth' => false, // Middleware per-aksi ditegakkan oleh dispatch_controller_routes masing-masing controller
        'callable' => static function (): void {
            $controllerMap = [
                'auth'          => 'AuthController.php',
                'blog'          => 'BlogController.php',
                'dashboard'     => 'DashboardController.php',
                'order'         => 'OrderController.php',
                'product'       => 'ProductController.php',
                'store-profile' => 'StoreProfileController.php',
                'user'          => 'UserController.php',
            ];
            $key = strtolower(trim((string)($_GET['controller'] ?? $_POST['controller'] ?? '')));
            if ($key === '' || !isset($controllerMap[$key])) {
                send_middleware_error(404, 'Controller tujuan tidak ditemukan.', is_json_request());
            }
            defined('APP_FRONT_DISPATCH_CONTROLLER') || define('APP_FRONT_DISPATCH_CONTROLLER', true);
            require_once __DIR__ . '/controllers/' . $controllerMap[$key];
        },
    ],
];

dispatch_front_controller($routes);

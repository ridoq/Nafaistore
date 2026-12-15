<?php
/**
 * NAFA iSTORE — Dashboard Controller
 * Menghitung metrik performa toko, inventori stok, dan pesanan terbaru.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../views/includes/helpers.php';
require_once __DIR__ . '/../views/includes/auth-guard.php';
require_once __DIR__ . '/../views/includes/order-model.php';

class DashboardController {

    public function __construct() {
        require_auth();
    }

    /**
     * Tampilkan halaman utama Dashboard Admin
     */
    public function index() {
        $page_title = 'Admin Dashboard — NAFA iSTORE';
        $admin_page = 'dashboard';
        require __DIR__ . '/../views/admin/index.php';
    }
}

dispatch_controller_routes(DashboardController::class, __FILE__, [
    'index' => ['handler' => 'index'],
], 'index', ['auth' => ['super_admin', 'admin']]);

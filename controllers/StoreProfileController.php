<?php
/**
 * NAFA iSTORE — Store Profile Controller
 * Menangani pembaruan identitas, kontak, dan jam operasional toko oleh Super Admin.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../views/includes/helpers.php';
require_once __DIR__ . '/../views/includes/auth-guard.php';
require_once __DIR__ . '/../views/includes/store-profile-model.php';

class StoreProfileController {

    public function __construct() {
        require_super_admin();
    }

    /**
     * Tampilkan halaman kelola profil toko
     */
    public function index() {
        header('Location: ' . base_url('views/admin/profil-toko/index.php'));
        exit;
    }

    /**
     * Simpan perubahan profil toko
     */
    public function update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('views/admin/profil-toko/index.php'));
            exit;
        }

        $current = get_store_profile();
        $store_name = trim($_POST['store_name'] ?? ($current['store_name'] ?? 'NAFA iSTORE'));
        if (empty($store_name)) {
            $store_name = 'NAFA iSTORE';
        }

        $whatsapp = trim($_POST['whatsapp'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $maps_url = trim($_POST['maps_url'] ?? '');
        $maps_embed = trim($_POST['maps_embed'] ?? '');
        $hours_weekday = trim($_POST['hours_weekday'] ?? '');
        $hours_weekend = trim($_POST['hours_weekend'] ?? '');
        $hours_holiday = trim($_POST['hours_holiday'] ?? '');
        $instagram = trim($_POST['instagram'] ?? '');
        $tokopedia = trim($_POST['tokopedia'] ?? '');

        // Sanitasi nomor WhatsApp (hanya digit)
        $cleanWa = preg_replace('/[^0-9]/', '', $whatsapp);
        if (str_starts_with($cleanWa, '0')) {
            $cleanWa = '62' . substr($cleanWa, 1);
        }

        $data = [
            'store_name' => $store_name,
            'whatsapp' => $cleanWa ?: $whatsapp,
            'email' => $email,
            'address' => $address,
            'maps_url' => $maps_url,
            'maps_embed' => $maps_embed,
            'hours_weekday' => $hours_weekday,
            'hours_weekend' => $hours_weekend,
            'hours_holiday' => $hours_holiday,
            'instagram' => $instagram,
            'tokopedia' => $tokopedia,
            'updated_at' => date('Y-m-d H:i:s'),
            'updated_by' => $_SESSION['user_nama'] ?? $_SESSION['user_name'] ?? 'Super Admin'
        ];

        $saved = save_store_profile($data);

        if ($saved) {
            header('Location: ' . base_url('views/admin/profil-toko/index.php?msg=' . urlencode('Profil toko berhasil diperbarui.')));
            exit;
        } else {
            header('Location: ' . base_url('views/admin/profil-toko/index.php?error=' . urlencode('Gagal menyimpan profil toko.')));
            exit;
        }
    }

    /**
     * Dispatcher proses request
     */
    public function proses() {
        $action = $_GET['action'] ?? $_POST['action'] ?? '';
        if ($action === 'update' || $_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->update();
        } else {
            $this->index();
        }
    }
}

// Router langsung jika controller dipanggil melalui HTTP endpoint
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'StoreProfileController.php') {
    $controller = new StoreProfileController();
    $controller->proses();
}

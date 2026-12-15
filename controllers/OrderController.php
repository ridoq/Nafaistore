<?php
/**
 * NAFA iSTORE — Order Controller (Backend CRUD & Status)
 * Menangani alur pesanan, rincian reservasi pickup, dan daftar hitam (blacklist).
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../views/includes/helpers.php';
require_once __DIR__ . '/../views/includes/auth-guard.php';
require_once __DIR__ . '/../views/includes/order-model.php';
require_once __DIR__ . '/../views/includes/blacklist-model.php';

class OrderController {

    /**
     * Tampilkan daftar pesanan & statistik filter
     */
    public function index() {
        require_auth();
        $page_title = 'Pemesanan — Admin NAFA iSTORE';
        $admin_page = 'pesanan';
        require __DIR__ . '/../views/admin/pesanan/index.php';
    }

    /**
     * Tampilkan detail pesanan berdasarkan kode
     */
    public function detail($code = null) {
        require_auth();
        $code = $code ?? $_GET['code'] ?? $_GET['id'] ?? '';
        $page_title = 'Detail Pesanan ' . htmlspecialchars($code) . ' — Admin NAFA iSTORE';
        $admin_page = 'pesanan';
        require __DIR__ . '/../views/admin/pesanan/detail.php';
    }

    /**
     * Update status pesanan (Menunggu / Selesai / Batal)
     */
    public function updateStatus() {
        require_auth();
        $code = $_POST['code'] ?? $_GET['code'] ?? $_GET['id'] ?? '';
        $statusParam = $_POST['status'] ?? $_GET['status'] ?? '';
        $format = $_POST['format'] ?? $_GET['format'] ?? '';
        $isAjax = ($format === 'json') || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'));
        require_post_and_csrf($isAjax);

        $status = 'Menunggu';
        $updated = false;

        if (!empty($code) && !empty($statusParam)) {
            if ($statusParam === 'selesai' || $statusParam === 'selesai-beli') {
                $status = 'Selesai';
            } elseif ($statusParam === 'batal') {
                $status = 'Batal';
            } elseif ($statusParam === 'menunggu') {
                $status = 'Menunggu';
            }
            $staffId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
            $updated = update_order_status($code, $status, $staffId);
        }

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            if ($updated) {
                echo json_encode([
                    'success' => true,
                    'code' => $code,
                    'status' => $status,
                    'message' => 'Status pesanan berhasil diperbarui menjadi ' . $status . '.'
                ]);
            } else {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'code' => $code,
                    'message' => 'Gagal memperbarui status pesanan.'
                ]);
            }
            exit;
        }

        $redirectUrl = (!empty($_GET['redirect'])) ? $_GET['redirect'] : base_url('views/admin/pesanan/detail.php?code=' . urlencode($code));
        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * Tampilkan daftar hitam tamu (Blacklist)
     */
    public function blacklist() {
        require_auth();
        $page_title = 'Daftar Hitam Tamu — Admin NAFA iSTORE';
        $admin_page = 'pesanan';
        require __DIR__ . '/../views/admin/pesanan/blacklist.php';
    }

    /**
     * Aksi tambah/hapus data dari daftar hitam
     */
    public function blacklistAction() {
        require_auth();
        $action = $_POST['action'] ?? $_GET['action'] ?? '';
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
            || (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'))
            || (($_GET['format'] ?? '') === 'json')
            || (($_POST['format'] ?? '') === 'json');
        require_post_and_csrf($isAjax);

        if ($action === 'add') {
            $phone = $_POST['phone'] ?? $_GET['phone'] ?? '';
            $email = $_POST['email'] ?? $_GET['email'] ?? '';
            $name = $_POST['name'] ?? $_GET['name'] ?? '';
            $reason = $_POST['reason'] ?? $_GET['reason'] ?? '';
            $orderCode = $_POST['order_code'] ?? $_GET['order_code'] ?? '';

            if (empty($phone) && empty($email)) {
                if ($isAjax) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Nomor WhatsApp atau Email wajib diisi.']);
                    exit;
                }
                header('Location: ' . base_url('views/admin/pesanan/blacklist.php?error=empty_fields'));
                exit;
            }

            $entry = add_to_blacklist([
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
                'reason' => !empty($reason) ? $reason : 'Pesanan dibatalkan / melanggar ketentuan reservasi',
                'order_code' => $orderCode,
                'created_by' => $_SESSION['user_nama'] ?? 'Admin'
            ]);

            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => true,
                    'message' => 'Tamu berhasil dimasukkan ke Daftar Hitam.',
                    'entry' => $entry
                ]);
                exit;
            }

            header('Location: ' . base_url('views/admin/pesanan/blacklist.php?msg=added'));
            exit;
        }

        if ($action === 'remove') {
            $id = $_POST['id'] ?? $_GET['id'] ?? '';
            $success = remove_from_blacklist($id);

            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => $success,
                    'message' => $success ? 'Tamu berhasil dihapus dari Daftar Hitam.' : 'Gagal menghapus data.'
                ]);
                exit;
            }

            header('Location: ' . base_url('views/admin/pesanan/blacklist.php?msg=removed'));
            exit;
        }

        header('Location: ' . base_url('views/admin/pesanan/blacklist.php'));
        exit;
    }

    /**
     * Memproses pesanan pickup dari tamu/pengunjung toko
     */
    public function prosesOrder() {
        header('Content-Type: application/json; charset=utf-8');
        require_post_and_csrf(true);

        $raw = file_get_contents('php://input');
        $input = json_decode($raw, true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        $name = trim($input['name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $email = trim($input['email'] ?? '');
        $note = trim($input['note'] ?? '');
        $date = trim($input['date'] ?? '');
        $time = trim($input['time'] ?? '');
        $productName = trim($input['product_name'] ?? '');
        $storage = trim($input['storage'] ?? '');
        $color = trim($input['color'] ?? '');
        $rawQty = $input['qty'] ?? 1;
        if (!is_numeric($rawQty) || (int)$rawQty < 1 || (int)$rawQty > 100) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Jumlah unit pesanan harus antara 1 sampai 100 unit.']);
            exit;
        }
        $qty = (int)$rawQty;

        if (mb_strlen($name) < 3) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Nama lengkap minimal 3 karakter.']);
            exit;
        }

        $cleanPhone = preg_replace('/[\s\-]/', '', $phone);
        if (!preg_match('/^[0-9]{9,15}$/', $cleanPhone)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Nomor WhatsApp tidak valid (9–15 digit angka).']);
            exit;
        }

        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Format email tidak valid.']);
            exit;
        }

        if (empty($date) || empty($time)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Jadwal pengambilan (tanggal & jam) wajib diisi.']);
            exit;
        }

        // Validasi format tanggal Y-m-d & whitelist slot sesi jam gerai + minimal 6 jam (WIB)
        $tz = new \DateTimeZone('Asia/Jakarta');
        $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, $tz);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Format tanggal pengambilan tidak valid (wajib YYYY-MM-DD).']);
            exit;
        }

        $canonicalSlot = normalize_pickup_slot($time);
        if ($canonicalSlot === null || preg_match('/^(\d{2}):(\d{2})/', $canonicalSlot, $mTime) !== 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Slot jam pengambilan tidak valid. Pilih salah satu sesi jam gerai resmi.']);
            exit;
        }
        $time = $canonicalSlot;

        $nowSolid = (new \DateTimeImmutable('now', $tz))->setTime((int)(new \DateTimeImmutable('now', $tz))->format('H'), 0, 0);
        $minAllowed = $nowSolid->modify('+6 hours');
        $slotHour = (int)$mTime[1];
        $chosenDt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', sprintf('%s %02d:00:00', $date, $slotHour), $tz);

        if (!$chosenDt || $chosenDt < $minAllowed) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Jadwal pengambilan minimal 6 jam dari jam pemesanan (paling cepat ' . $minAllowed->format('d/m/Y H:00') . ' WIB).'
            ]);
            exit;
        }

        if (is_blacklisted($phone, $email)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Mohon maaf, nomor WhatsApp atau email Anda tercatat dalam daftar pembatasan layanan toko (blacklist). Silakan hubungi admin toko jika ini kekeliruan.'
            ]);
            exit;
        }

        $newOrder = save_order([
            'customer_name' => $name,
            'customer_phone' => $phone,
            'customer_email' => $email,
            'note' => $note,
            'pickup_date' => $date,
            'pickup_time' => $time,
            'product_id' => trim((string)($input['product_id'] ?? $_POST['product_id'] ?? '')),
            'variant_id' => (int)($input['variant_id'] ?? $_POST['variant_id'] ?? 0),
            'used_id' => (int)($input['used_id'] ?? $_POST['used_id'] ?? 0),
            'condition' => trim((string)($input['condition'] ?? $_POST['condition'] ?? '')),
            'product_name' => $productName,
            'storage' => $storage,
            'color' => $color,
            'qty' => $qty
        ]);

        if (!empty($newOrder['__conflict'])) {
            http_response_code((int)($newOrder['http_status'] ?? 409));
            echo json_encode([
                'success' => false,
                'message' => $newOrder['message'] ?? 'Unit atau varian ini sedang tidak tersedia.'
            ]);
            exit;
        }

        $formattedPrice = 'Rp ' . number_format($newOrder['price'], 0, ',', '.');
        $dateFormatted = format_date_indonesia($newOrder['pickup_date'], true);

        $waText = "Halo Admin " . APP_NAME . ", saya ingin konfirmasi pesanan *Pickup in Store*:\n\n"
                . "🧾 *INVOICE PEMBELIAN PICKUP*\n"
                . "• *No. Pesanan:* " . $newOrder['code'] . "\n"
                . "• *Nama Pelanggan:* " . $newOrder['customer_name'] . "\n"
                . "• *No. WhatsApp:* " . $newOrder['customer_phone'] . "\n"
                . (!empty($newOrder['customer_email']) ? "• *Email:* " . $newOrder['customer_email'] . "\n\n" : "\n")
                . "📱 *Unit Perangkat:*\n"
                . "• " . $newOrder['product_name'] . " (" . $newOrder['storage'] . " - " . $newOrder['color'] . " × " . ($newOrder['qty'] ?? $qty) . " unit)\n"
                . "• *Total Harga:* " . $formattedPrice . "\n"
                . "• *Metode:* Ambil di Toko (Pickup in Store)\n\n"
                . "🏬 *Jadwal Pengambilan di Gerai:*\n"
                . "• Tanggal: " . $dateFormatted . "\n"
                . "• Jam: " . $newOrder['pickup_time'] . "\n"
                . "• Lokasi: " . APP_ADDRESS . "\n"
                . (!empty($newOrder['note']) ? "• *Catatan:* " . $newOrder['note'] . "\n\n" : "\n")
                . "Mohon simpan stok unit ini ya min. Terima kasih!";

        $adminWa = defined('APP_WA') ? APP_WA : '6281234567890';
        $waUrl = 'https://wa.me/' . $adminWa . '?text=' . rawurlencode($waText);

        echo json_encode([
            'success' => true,
            'message' => 'Pesanan berhasil dikonfirmasi!',
            'order' => $newOrder,
            'wa_url' => $waUrl
        ]);
        exit;
    }

    /**
     * Cek apakah nomor WhatsApp sudah terdaftar di tabel `customers`
     */
    public function checkCustomer() {
        header('Content-Type: application/json; charset=utf-8');

        $raw = file_get_contents('php://input');
        $input = json_decode($raw, true);
        if (!is_array($input)) {
            $input = $_REQUEST;
        }

        $phone = trim((string)($input['phone'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));
        $normPhone = normalize_phone($phone);

        if ($normPhone === '') {
            echo json_encode(['success' => true, 'exists' => false]);
            exit;
        }

        if (is_blacklisted($phone, $email)) {
            echo json_encode([
                'success' => true,
                'exists' => true,
                'blacklisted' => true,
                'message' => 'Mohon maaf, nomor WhatsApp atau email Anda tercatat dalam daftar pembatasan layanan toko (blacklist). Silakan hubungi admin toko jika ini kekeliruan.'
            ]);
            exit;
        }

        $pdo = getDB();
        if ($pdo instanceof PDO) {
            try {
                $stmt = $pdo->prepare("
                    SELECT id, nama_lengkap, is_blacklisted
                    FROM customers
                    WHERE REGEXP_REPLACE(REGEXP_REPLACE(no_whatsapp, '[^0-9]', '', 'g'), '^62', '0') = :norm_wa
                       OR no_whatsapp = :raw_wa
                    ORDER BY id ASC
                    LIMIT 1
                ");
                $stmt->execute([
                    ':norm_wa' => $normPhone,
                    ':raw_wa' => $phone
                ]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($row) {
                    echo json_encode([
                        'success' => true,
                        'exists' => true,
                        'blacklisted' => !empty($row['is_blacklisted']),
                        'customer' => [
                            'name' => $row['nama_lengkap'] ?? 'Pelanggan'
                        ]
                    ]);
                    exit;
                }
            } catch (\Throwable $e) {}
        }

        echo json_encode(['success' => true, 'exists' => false]);
        exit;
    }

    /**
     * Menghapus riwayat pesanan dari database (khusus status Terjual / Batal)
     */
    public function delete_order() {
        require_auth();
        require_post_and_csrf(false);
        $code = trim($_POST['code'] ?? $_GET['code'] ?? '');
        if ($code !== '') {
            delete_order($code);
        }
        header('Location: ' . base_url('views/admin/pesanan/index.php?msg=deleted'));
        exit;
    }
}

// Router terpusat dengan middleware autentikasi, role, HTTP method, & CSRF
dispatch_controller_routes(OrderController::class, __FILE__, [
    'index'            => ['handler' => 'index'],
    'detail'           => ['handler' => 'detail'],
    'update_status'    => ['handler' => 'updateStatus', 'post' => true, 'csrf' => true],
    'blacklist'        => ['handler' => 'blacklistAction', 'post' => true, 'csrf' => true],
    'blacklist_action' => ['handler' => 'blacklistAction', 'post' => true, 'csrf' => true],
    'delete_order'     => ['handler' => 'delete_order', 'post' => true, 'csrf' => true, 'json' => false],
    'create_order'     => ['handler' => 'prosesOrder', 'auth' => false, 'post' => true, 'csrf' => true, 'json' => true],
    'proses_order'     => ['handler' => 'prosesOrder', 'auth' => false, 'post' => true, 'csrf' => true, 'json' => true],
    'check_customer'   => ['handler' => 'checkCustomer', 'auth' => false, 'json' => true],
], 'index', ['auth' => ['super_admin', 'admin']]);

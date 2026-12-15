<?php
/**
 * NAFA iSTORE — Model Data Pesanan / Pembelian Pickup In Store
 * PBL SMT3 SIB Polinema
 * 
 * Terhubung langsung dengan database PostgreSQL "PBL" melalui View `v_orders_summary`,
 * Tabel `orders`, `order_items`, dan `customers`.
 */

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/blacklist-model.php';

// Pure PostgreSQL Database Model — No JSON file dependency

/**
 * Mengambil semua pesanan dari database PBL (fallback ke JSON jika DB tidak terhubung)
 */
function get_orders(): array
{
    $pdo = getDB();

    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->query("
                SELECT 
                    s.order_id,
                    s.order_code,
                    s.customer_nama,
                    s.customer_whatsapp,
                    s.customer_email,
                    s.tipe_pemesanan,
                    s.tanggal_kunjungan,
                    s.sesi_jam,
                    s.status,
                    s.catatan,
                    s.user_id,
                    s.staff_nama,
                    s.staff_role,
                    s.created_at,
                    s.updated_at,
                    s.total_qty,
                    s.total_item_lines,
                    s.total_harga,
                    oi.product_id,
                    oi.variant_id,
                    oi.used_product_id,
                    oi.qty,
                    oi.unit_price,
                    oi.item_type,
                    p.name AS product_name,
                    COALESCE(pv.storage, up.storage, '128GB') AS storage,
                    COALESCE(pv.color_name, up.color_name, 'Standard') AS color
                FROM v_orders_summary s
                LEFT JOIN LATERAL (
                    SELECT oi.product_id, oi.variant_id, oi.used_product_id, oi.qty, oi.unit_price, oi.item_type
                    FROM order_items oi
                    WHERE oi.order_id = s.order_id
                    ORDER BY oi.id ASC
                    LIMIT 1
                ) oi ON TRUE
                LEFT JOIN products p ON oi.product_id = p.id
                LEFT JOIN product_variants pv ON oi.variant_id = pv.id
                LEFT JOIN used_products up ON oi.used_product_id = up.id
                ORDER BY s.created_at DESC
            ");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $orders = [];
                foreach ($rows as $r) {
                    $code = $r['order_code'] ?? ('NF-' . $r['order_id']);
                    $orders[] = [
                        'id' => (int)$r['order_id'],
                        'code' => $code,
                        'customer_name' => $r['customer_nama'] ?? 'Pelanggan',
                        'customer_phone' => $r['customer_whatsapp'] ?? '',
                        'customer_email' => $r['customer_email'] ?? '',
                        'product_id' => !empty($r['product_id']) ? (int)$r['product_id'] : null,
                        'variant_id' => !empty($r['variant_id']) ? (int)$r['variant_id'] : null,
                        'used_product_id' => !empty($r['used_product_id']) ? (int)$r['used_product_id'] : null,
                        'product_name' => $r['product_name'] ?? 'iPhone',
                        'storage' => $r['storage'] ?? '128GB',
                        'color' => $r['color'] ?? 'Standard',
                        'item_type' => $r['item_type'] ?? 'Baru',
                        'price' => (float) ($r['total_harga'] ?? 0),
                        'unit_price' => (float) ($r['unit_price'] ?? $r['total_harga'] ?? 0),
                        'qty' => (int) ($r['total_qty'] ?? $r['qty'] ?? 1),
                        'item_lines' => (int) ($r['total_item_lines'] ?? 1),
                        'pickup_date' => $r['tanggal_kunjungan'] ?? date('Y-m-d'),
                        'pickup_time' => $r['sesi_jam'] ?? '14:00 – 15:00',
                        'tipe_pemesanan' => $r['tipe_pemesanan'] ?? 'store_pickup',
                        'note' => $r['catatan'] ?? '',
                        'status' => $r['status'] ?? 'Menunggu',
                        'user_id' => !empty($r['user_id']) ? (int)$r['user_id'] : null,
                        'staff_nama' => $r['staff_nama'] ?? null,
                        'staff_role' => $r['staff_role'] ?? null,
                        'created_at' => $r['created_at'] ?? date('Y-m-d H:i:s'),
                        'updated_at' => $r['updated_at'] ?? ($r['created_at'] ?? date('Y-m-d H:i:s'))
                    ];
                }
                return $orders;
            }
        } catch (\Throwable $e) {}
    }

    return [];
}

/**
 * Mencari pesanan berdasarkan kode order atau ID
 */
function get_order_by_code(string $code): ?array
{
    $orders = get_orders();
    $target = trim($code);
    foreach ($orders as $order) {
        if (strcasecmp($order['code'] ?? '', $target) === 0 || strcasecmp((string)($order['id'] ?? ''), $target) === 0) {
            return $order;
        }
    }
    return null;
}

/**
 * Mencocokkan baris master produk aktif dari slug/ID/nama secara presisi tanpa fallback produk lain
 */
function resolve_order_product_row(PDO $pdo, string $rawProductId, string $productName): ?array
{
    $rawProductId = trim($rawProductId);
    $productName = trim($productName);

    if ($rawProductId !== '' && ctype_digit($rawProductId)) {
        $stmt = $pdo->prepare("SELECT id, name FROM products WHERE id = :pid AND is_active = TRUE LIMIT 1");
        $stmt->execute([':pid' => (int)$rawProductId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $row;
        }
    }

    if ($rawProductId !== '') {
        $slug = strtolower($rawProductId);
        $stmt = $pdo->prepare("
            SELECT id, name
            FROM products
            WHERE is_active = TRUE
              AND LOWER(TRIM(BOTH '-' FROM REGEXP_REPLACE(name, '[^a-zA-Z0-9]+', '-', 'g'))) = :slug
            LIMIT 1
        ");
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $row;
        }
    }

    if ($productName !== '') {
        $stmt = $pdo->prepare("
            SELECT id, name
            FROM products
            WHERE is_active = TRUE
              AND LOWER(TRIM(name)) = LOWER(TRIM(:pname))
            LIMIT 1
        ");
        $stmt->execute([':pname' => $productName]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $row;
        }
    }

    return null;
}

/**
 * Menyimpan pesanan baru (Langsung ke PostgreSQL tabel `customers`, `orders`, & `order_items`)
 * Seluruh nominal harga dan ketersediaan stok diambil langsung dari database (anti price-tampering).
 */
function save_order(array $data): array
{
    $pdo = getDB();
    if (!($pdo instanceof PDO)) {
        return [
            '__conflict' => true,
            'http_status' => 503,
            'message' => 'Koneksi database tidak tersedia. Silakan coba lagi beberapa saat.'
        ];
    }

    $code = 'NF-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    $rawQty = (int) ($data['qty'] ?? 1);
    $reqQty = max(1, $rawQty);

    $newOrder = [
        'code' => $code,
        'customer_name' => trim($data['customer_name'] ?? 'Guest'),
        'customer_phone' => trim($data['customer_phone'] ?? ''),
        'customer_email' => trim($data['customer_email'] ?? ''),
        'product_name' => trim($data['product_name'] ?? ''),
        'storage' => trim($data['storage'] ?? ''),
        'color' => trim($data['color'] ?? ''),
        'qty' => $reqQty,
        'price' => 0.0,
        'pickup_date' => trim($data['pickup_date'] ?? date('Y-m-d')),
        'pickup_time' => trim($data['pickup_time'] ?? '14:00 – 15:00'),
        'tipe_pemesanan' => trim($data['tipe_pemesanan'] ?? 'store_pickup'),
        'note' => trim($data['note'] ?? ''),
        'status' => 'Menunggu',
        'created_at' => date('Y-m-d H:i:s')
    ];

    try {
        $pdo->beginTransaction();

        // 1. Resolusi Produk, Kunci Baris Stok/Unit (FOR UPDATE), & Hitung Harga Resmi dari PostgreSQL
        $rawProductSlug = trim((string)($data['product_id'] ?? ''));
        $explicitUsedId = (int)($data['used_id'] ?? 0);
        $explicitVariantId = (int)($data['variant_id'] ?? 0);
        $condParam = trim((string)($data['condition'] ?? ''));

        $isSecondOrder = (
            $explicitUsedId > 0 ||
            strcasecmp($condParam, 'Second') === 0 ||
            preg_match('/-bekas(?:-(\d+))?$/i', $rawProductSlug, $bekasMatch) === 1
        );

        if ($isSecondOrder && $explicitUsedId <= 0 && !empty($bekasMatch[1])) {
            $explicitUsedId = (int)$bekasMatch[1];
        }

        $prodId = 0;
        $usedProductId = null;
        $variantId = null;
        $itemType = $isSecondOrder ? 'Second' : 'Baru';
        $unitPrice = 0.0;

        if ($isSecondOrder) {
            if ($rawQty !== 1) {
                $pdo->rollBack();
                return [
                    '__conflict' => true,
                    'http_status' => 400,
                    'message' => 'Unit second bersifat unik dan hanya dapat dipesan 1 unit per transaksi.'
                ];
            }

            $usedRow = null;
            if ($explicitUsedId > 0) {
                $stmtUsed = $pdo->prepare("
                    SELECT u.id, u.product_id, u.storage, u.color_name, u.price, u.status, u.is_displayed,
                           p.name AS product_name, p.is_active
                    FROM used_products u
                    JOIN products p ON p.id = u.product_id
                    WHERE u.id = :uid
                    LIMIT 1
                    FOR UPDATE OF u
                ");
                $stmtUsed->execute([':uid' => $explicitUsedId]);
                $usedRow = $stmtUsed->fetch(PDO::FETCH_ASSOC);
            }

            if (!$usedRow) {
                $baseSlug = preg_replace('/-bekas(?:-\d+)?$/i', '', $rawProductSlug);
                $prodRow = resolve_order_product_row($pdo, (string)$baseSlug, $newOrder['product_name']);
                if ($prodRow) {
                    $stmtUsed = $pdo->prepare("
                        SELECT u.id, u.product_id, u.storage, u.color_name, u.price, u.status, u.is_displayed,
                               p.name AS product_name, p.is_active
                        FROM used_products u
                        JOIN products p ON p.id = u.product_id
                        WHERE u.product_id = :pid
                          AND LOWER(TRIM(u.storage)) = LOWER(TRIM(:stg))
                          AND (LOWER(TRIM(u.color_name)) = LOWER(TRIM(:col)) OR :col_raw IN ('', 'Standard', 'Default'))
                        ORDER BY u.id ASC
                        LIMIT 1
                        FOR UPDATE OF u
                    ");
                    $stmtUsed->execute([
                        ':pid' => (int)$prodRow['id'],
                        ':stg' => $newOrder['storage'],
                        ':col' => $newOrder['color'],
                        ':col_raw' => $newOrder['color'],
                    ]);
                    $usedRow = $stmtUsed->fetch(PDO::FETCH_ASSOC);
                }
            }

            if (!$usedRow || empty($usedRow['is_active']) || strtolower((string)$usedRow['status']) !== 'tersedia' || empty($usedRow['is_displayed'])) {
                $pdo->rollBack();
                return [
                    '__conflict' => true,
                    'http_status' => 409,
                    'message' => 'Maaf, unit second ini sudah dipesan oleh pelanggan lain atau sedang tidak tersedia.'
                ];
            }

            $unitPrice = (float)$usedRow['price'];
            if ($unitPrice <= 0) {
                $pdo->rollBack();
                return [
                    '__conflict' => true,
                    'http_status' => 400,
                    'message' => 'Harga resmi unit second belum dikonfigurasi dengan valid.'
                ];
            }

            $prodId = (int)$usedRow['product_id'];
            $usedProductId = (int)$usedRow['id'];
            $newOrder['product_name'] = (string)$usedRow['product_name'];
            $newOrder['storage'] = (string)$usedRow['storage'];
            $newOrder['color'] = (string)$usedRow['color_name'];
            $newOrder['qty'] = 1;
            $newOrder['price'] = $unitPrice;

            $stmtLockUsed = $pdo->prepare("
                UPDATE used_products
                SET status = 'dipesan', is_displayed = FALSE, updated_at = NOW()
                WHERE id = :uid
            ");
            $stmtLockUsed->execute([':uid' => $usedProductId]);
        } else {
            $prodRow = resolve_order_product_row($pdo, $rawProductSlug, $newOrder['product_name']);
            if (!$prodRow) {
                $pdo->rollBack();
                return [
                    '__conflict' => true,
                    'http_status' => 404,
                    'message' => 'Produk yang dipilih tidak ditemukan atau sudah tidak tersedia di katalog.'
                ];
            }

            $prodId = (int)$prodRow['id'];
            $varRow = null;

            if ($explicitVariantId > 0) {
                $stmtVarById = $pdo->prepare("
                    SELECT id, storage, color_name, price, stock
                    FROM product_variants
                    WHERE id = :vid AND product_id = :pid
                    LIMIT 1
                    FOR UPDATE
                ");
                $stmtVarById->execute([
                    ':vid' => $explicitVariantId,
                    ':pid' => $prodId,
                ]);
                $candidate = $stmtVarById->fetch(PDO::FETCH_ASSOC);
                if ($candidate) {
                    $stgOk = ($newOrder['storage'] === '' || strcasecmp(trim((string)$candidate['storage']), $newOrder['storage']) === 0);
                    $colOk = ($newOrder['color'] === '' || strcasecmp(trim((string)$candidate['color_name']), $newOrder['color']) === 0);
                    if ($stgOk && $colOk) {
                        $varRow = $candidate;
                    }
                }
            }

            if (!$varRow) {
                $stmtVar = $pdo->prepare("
                    SELECT id, storage, color_name, price, stock
                    FROM product_variants
                    WHERE product_id = :pid
                      AND LOWER(TRIM(storage)) = LOWER(TRIM(:stg))
                      AND LOWER(TRIM(color_name)) = LOWER(TRIM(:col))
                    LIMIT 1
                    FOR UPDATE
                ");
                $stmtVar->execute([
                    ':pid' => $prodId,
                    ':stg' => $newOrder['storage'],
                    ':col' => $newOrder['color'],
                ]);
                $varRow = $stmtVar->fetch(PDO::FETCH_ASSOC);
            }

            if (!$varRow) {
                $pdo->rollBack();
                return [
                    '__conflict' => true,
                    'http_status' => 404,
                    'message' => 'Varian kapasitas atau warna yang dipilih tidak ditemukan.'
                ];
            }

            $variantId = (int)$varRow['id'];
            $availStock = (int)$varRow['stock'];
            if ($availStock < $reqQty) {
                $pdo->rollBack();
                return [
                    '__conflict' => true,
                    'http_status' => 409,
                    'message' => $availStock <= 0
                        ? 'Maaf, stok varian ini sudah habis.'
                        : "Maaf, stok varian ini tidak mencukupi (tersisa {$availStock} unit)."
                ];
            }

            $unitPrice = (float)$varRow['price'];
            if ($unitPrice <= 0) {
                $pdo->rollBack();
                return [
                    '__conflict' => true,
                    'http_status' => 400,
                    'message' => 'Harga resmi varian produk belum valid.'
                ];
            }

            $stmtDeduct = $pdo->prepare("UPDATE product_variants SET stock = stock - :qty WHERE id = :vid");
            $stmtDeduct->execute([':qty' => $reqQty, ':vid' => $variantId]);

            $newOrder['product_name'] = (string)$prodRow['name'];
            $newOrder['storage'] = (string)$varRow['storage'];
            $newOrder['color'] = (string)$varRow['color_name'];
            $newOrder['qty'] = $reqQty;
            $newOrder['price'] = $unitPrice * $reqQty;
        }

        // 2. Simpan / Dapatkan Customer (Unique berdasarkan nomor WhatsApp ternormalisasi;
        //    jika nomor sudah ada, pakai customer_id & nama saat pertama kali memesan)
        $normPhone = normalize_phone($newOrder['customer_phone']);
        $stmtCust = $pdo->prepare("
            SELECT id, nama_lengkap, email FROM customers 
            WHERE REGEXP_REPLACE(REGEXP_REPLACE(no_whatsapp, '[^0-9]', '', 'g'), '^62', '0') = :norm_wa
               OR no_whatsapp = :raw_wa
            ORDER BY id ASC
            LIMIT 1
        ");
        $stmtCust->execute([
            ':norm_wa' => $normPhone,
            ':raw_wa' => $newOrder['customer_phone']
        ]);
        $existingCust = $stmtCust->fetch(PDO::FETCH_ASSOC);
        $custId = $existingCust['id'] ?? null;

        if ($existingCust) {
            if (!empty($existingCust['nama_lengkap'])) {
                $newOrder['customer_name'] = $existingCust['nama_lengkap'];
            }
        } else {
            $stmtInsCust = $pdo->prepare("
                INSERT INTO customers (nama_lengkap, no_whatsapp, email, created_at, updated_at)
                VALUES (:nama, :wa, :email, NOW(), NOW())
                ON CONFLICT (no_whatsapp) DO UPDATE SET updated_at = customers.updated_at
                RETURNING id
            ");
            $stmtInsCust->execute([
                ':nama' => $newOrder['customer_name'],
                ':wa' => $normPhone !== '' ? $normPhone : $newOrder['customer_phone'],
                ':email' => $newOrder['customer_email'] ?: null
            ]);
            $custId = $stmtInsCust->fetchColumn();
        }

        // 3. Simpan Order (termasuk snapshot nama & email per pesanan agar pemesanan tetap akurat
        //    meski nomor HP sama di tabel customers memakai data berbeda)
        $stmtOrd = $pdo->prepare("
            INSERT INTO orders (order_code, customer_id, customer_name, customer_email, user_id, tipe_pemesanan, tanggal_kunjungan, sesi_jam, status, catatan, created_at, updated_at)
            VALUES (:code, :cust_id, :cust_name, :cust_email, NULL, :tipe, :tgl, :sesi, 'Menunggu', :catatan, NOW(), NOW())
            RETURNING id
        ");
        $stmtOrd->execute([
            ':code' => $code,
            ':cust_id' => $custId ?: null,
            ':cust_name' => $newOrder['customer_name'] ?: null,
            ':cust_email' => $newOrder['customer_email'] ?: null,
            ':tipe' => $newOrder['tipe_pemesanan'],
            ':tgl' => $newOrder['pickup_date'] ?: null,
            ':sesi' => $newOrder['pickup_time'] ?: null,
            ':catatan' => $newOrder['note'] ?: null
        ]);
        $orderId = $stmtOrd->fetchColumn();

        // 4. Simpan Order Items menggunakan harga satuan resmi dari database
        $qty = $newOrder['qty'];
        $stmtItem = $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, variant_id, used_product_id, item_type, qty, unit_price)
            VALUES (:order_id, :prod_id, :var_id, :used_id, :item_type, :qty, :price)
        ");
        $stmtItem->execute([
            ':order_id' => $orderId,
            ':prod_id' => $prodId,
            ':var_id' => $variantId,
            ':used_id' => $usedProductId,
            ':item_type' => $itemType,
            ':qty' => $qty,
            ':price' => $unitPrice
        ]);

        $pdo->commit();
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[NAFA iSTORE save_order] ' . $e->getMessage());
        return [
            '__conflict' => true,
            'http_status' => 500,
            'message' => 'Terjadi kesalahan saat menyimpan pesanan ke database. Silakan coba lagi.'
        ];
    }

    return $newOrder;
}

/**
 * Update status pesanan (Menunggu / Selesai / Batal)
 */
function update_order_status(string $code, string $newStatus, ?int $staffUserId = null): bool
{
    $pdo = getDB();

    if ($pdo instanceof PDO) {
        try {
            $pdo->beginTransaction();

            $stmtPrev = $pdo->prepare("SELECT status FROM orders WHERE order_code = :code LIMIT 1 FOR UPDATE");
            $stmtPrev->execute([':code' => $code]);
            $prevStatus = strtolower(trim((string)$stmtPrev->fetchColumn()));

            if ($staffUserId === null && session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['user_id'])) {
                $staffUserId = (int)$_SESSION['user_id'];
            }
            $resolvedStaffId = null;
            if ($staffUserId !== null && $staffUserId > 0) {
                $stmtUsr = $pdo->prepare("SELECT id FROM users WHERE id = :uid LIMIT 1");
                $stmtUsr->execute([':uid' => $staffUserId]);
                $foundUid = $stmtUsr->fetchColumn();
                if ($foundUid !== false) {
                    $resolvedStaffId = (int)$foundUid;
                }
            }

            $nowWib = date('Y-m-d H:i:sP');
            $setUserSql = $resolvedStaffId !== null ? ", user_id = :user_id" : "";
            $stmt = $pdo->prepare("UPDATE orders SET status = :status{$setUserSql}, updated_at = :updated_at WHERE order_code = :code");
            $params = [
                ':status' => $newStatus,
                ':updated_at' => $nowWib,
                ':code' => $code
            ];
            if ($resolvedStaffId !== null) {
                $params[':user_id'] = $resolvedStaffId;
            }
            $stmt->execute($params);

            if ($newStatus === 'Batal' && $prevStatus !== 'batal') {
                $stmtVarItems = $pdo->prepare("
                    SELECT oi.variant_id, oi.qty
                    FROM order_items oi
                    JOIN orders o ON o.id = oi.order_id
                    WHERE o.order_code = :code AND oi.variant_id IS NOT NULL
                ");
                $stmtVarItems->execute([':code' => $code]);
                $varItems = $stmtVarItems->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($varItems)) {
                    $stmtRestore = $pdo->prepare("UPDATE product_variants SET stock = stock + :qty WHERE id = :vid");
                    foreach ($varItems as $vi) {
                        $stmtRestore->execute([':qty' => max(1, (int)$vi['qty']), ':vid' => (int)$vi['variant_id']]);
                    }
                }
            }

            $stmtUsedIds = $pdo->prepare("
                SELECT oi.used_product_id
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id
                WHERE o.order_code = :code AND oi.used_product_id IS NOT NULL
            ");
            $stmtUsedIds->execute([':code' => $code]);
            $usedIds = $stmtUsedIds->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($usedIds)) {
                if ($newStatus === 'Selesai') {
                    $stmtUpdUsed = $pdo->prepare("UPDATE used_products SET status = 'terjual', is_displayed = FALSE, updated_at = NOW() WHERE id = :uid");
                    foreach ($usedIds as $uid) {
                        $stmtUpdUsed->execute([':uid' => (int)$uid]);
                    }
                } elseif ($newStatus === 'Batal') {
                    $stmtUpdUsed = $pdo->prepare("UPDATE used_products SET status = 'tersedia', is_displayed = TRUE, updated_at = NOW() WHERE id = :uid");
                    foreach ($usedIds as $uid) {
                        $stmtUpdUsed->execute([':uid' => (int)$uid]);
                    }
                }
            }

            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return false;
        }
    }

    return false;
}

/**
 * Menghapus pesanan
 */
function delete_order(string $code): bool
{
    $pdo = getDB();

    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("DELETE FROM orders WHERE order_code = :code");
            return $stmt->execute([':code' => $code]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    return false;
}

/**
 * Menghitung ringkasan statistik pembelian dari database PBL
 */
function get_order_stats(): array
{
    $pdo = getDB();
    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->query("
                SELECT 
                    COUNT(DISTINCT o.id) AS total_orders,
                    COUNT(DISTINCT CASE WHEN o.status = 'Menunggu' THEN o.id END) AS total_menunggu,
                    COUNT(DISTINCT CASE WHEN o.status = 'Selesai' THEN o.id END) AS total_selesai,
                    COUNT(DISTINCT CASE WHEN o.status = 'Batal' THEN o.id END) AS total_batal,
                    COALESCE(SUM(CASE WHEN o.status = 'Selesai' THEN oi.qty * oi.unit_price ELSE 0 END), 0) AS total_omset
                FROM orders o
                LEFT JOIN order_items oi ON o.id = oi.order_id
            ");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return [
                    'total' => (int) $row['total_orders'],
                    'menunggu' => (int) $row['total_menunggu'],
                    'selesai' => (int) $row['total_selesai'],
                    'batal' => (int) $row['total_batal'],
                    'omset' => (float) $row['total_omset']
                ];
            }
        } catch (\Throwable $e) {}
    }

    $orders = get_orders();
    $total = count($orders);
    $menunggu = 0;
    $selesai = 0;
    $batal = 0;
    $omset = 0;

    foreach ($orders as $o) {
        $st = strtolower($o['status'] ?? 'menunggu');
        if (in_array($st, ['menunggu', 'baru', 'pending'], true)) {
            $menunggu++;
        } elseif (in_array($st, ['selesai', 'dikonfirmasi', 'lunas'], true)) {
            $selesai++;
            $omset += (float) ($o['price'] ?? 0);
        } elseif ($st === 'batal') {
            $batal++;
        }
    }

    return [
        'total' => $total,
        'menunggu' => $menunggu,
        'selesai' => $selesai,
        'batal' => $batal,
        'omset' => $omset
    ];
}

/**
 * Mencari data produk (termasuk foto utama & kategori) yang cocok dengan order
 */
function get_order_product_info(array $order): array
{
    require_once __DIR__ . '/product-model.php';
    static $products = null;
    if ($products === null) {
        $products = get_db_products();
    }

    $orderProd = strtolower(preg_replace('/[^a-z0-9]/', '', $order['product_name'] ?? ''));

    foreach ($products as $p) {
        $cleanP = strtolower(preg_replace('/[^a-z0-9]/', '', $p['name'] ?? ''));
        if ($cleanP === $orderProd) {
            return [
                'name' => $p['name'],
                'category' => $p['cat'] ?? 'iPhone Series',
                'img' => $p['img'] ?? 'assets/img/AsetProdukBaru/iphone-16-pro-max-desert-titanium.webp',
                'condition' => $p['condition'] ?? 'Baru'
            ];
        }
    }

    foreach ($products as $p) {
        $cleanP = strtolower(preg_replace('/[^a-z0-9]/', '', $p['name'] ?? ''));
        if (!empty($cleanP) && (str_contains($orderProd, $cleanP) || str_contains($cleanP, $orderProd))) {
            return [
                'name' => $p['name'],
                'category' => $p['cat'] ?? 'iPhone Series',
                'img' => $p['img'] ?? 'assets/img/AsetProdukBaru/iphone-16-pro-max-desert-titanium.webp',
                'condition' => $p['condition'] ?? 'Baru'
            ];
        }
    }

    return [
        'name' => $order['product_name'] ?? 'iPhone',
        'category' => 'Apple iPhone',
        'img' => 'assets/img/AsetProdukBaru/iphone-16-pro-max-desert-titanium.webp',
        'condition' => $order['item_type'] ?? 'Baru'
    ];
}

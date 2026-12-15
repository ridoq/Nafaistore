<?php
/**
 * NAFA iSTORE — Product Model (Database PostgreSQL "PBL")
 * PBL SMT3 SIB Polinema
 * 
 * Pengelola data katalog produk baru, varian, unit second, spesifikasi, dan kategori.
 */

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/helpers.php';

// Pure PostgreSQL Database Model — No JSON file dependency

/**
 * Mengambil semua kategori dari database PBL
 */
function get_db_categories(): array {
    $pdo = getDB();
    if (!$pdo) return [];
    try {
        $stmt = $pdo->query("SELECT id, nama_kategori, deskripsi FROM categories ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (\Throwable $e) {
        return [];
    }
}

/**
 * Mengambil seluruh katalog produk (Baru & Second) dari PostgreSQL PBL
 * Format diselaraskan untuk kebutuhan frontend dan backend admin.
 */
function get_db_products(): array {
    $pdo = getDB();
    if (!$pdo) {
        return [];
    }

    try {
        $stmt = $pdo->query("
            SELECT 
                p.id, p.category_id, p.name, p.thumbnail_image, p.desc_text, p.tokopedia_url, p.is_active,
                c.nama_kategori AS cat_name,
                ps.display_size, ps.chipset, ps.camera_rear, ps.display_resolution,
                ps.ram, ps.camera_front, ps.battery_info, ps.dimensions_weight,
                ps.os_version, ps.connectivity, ps.water_resistance
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN product_specifications ps ON p.id = ps.product_id
            WHERE p.is_active = TRUE
            ORDER BY p.id ASC
        ");
        $masterProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Ambil varian baru
        $stmtVar = $pdo->query("SELECT * FROM product_variants ORDER BY product_id, price ASC");
        $variantsByProduct = [];
        while ($v = $stmtVar->fetch(PDO::FETCH_ASSOC)) {
            $variantsByProduct[$v['product_id']][] = $v;
        }

        // Ambil unit second
        $stmtUsed = $pdo->query("SELECT * FROM used_products ORDER BY product_id, id ASC");
        $usedByProduct = [];
        while ($u = $stmtUsed->fetch(PDO::FETCH_ASSOC)) {
            $usedByProduct[$u['product_id']][] = $u;
        }

        $result = [];

        // 1. Model Produk Baru
        foreach ($masterProducts as $p) {
            $pId = (int)$p['id'];
            $vars = $variantsByProduct[$pId] ?? [];

            $specs = [];
            if (!empty($p['display_size'])) $specs['Ukuran Layar'] = $p['display_size'];
            if (!empty($p['display_resolution'])) $specs['Resolusi Layar'] = $p['display_resolution'];
            if (!empty($p['chipset'])) $specs['Chipset'] = $p['chipset'];
            if (!empty($p['ram'])) $specs['RAM'] = $p['ram'];
            if (!empty($p['camera_rear'])) $specs['Kamera Belakang'] = $p['camera_rear'];
            if (!empty($p['camera_front'])) $specs['Kamera Depan'] = $p['camera_front'];
            if (!empty($p['battery_info'])) $specs['Baterai'] = $p['battery_info'];
            if (!empty($p['dimensions_weight'])) $specs['Dimensi & Berat'] = $p['dimensions_weight'];
            if (!empty($p['os_version'])) $specs['Sistem Operasi'] = $p['os_version'];
            if (!empty($p['connectivity'])) $specs['Konektivitas'] = $p['connectivity'];
            if (!empty($p['water_resistance'])) $specs['Ketahanan Air & Debu'] = $p['water_resistance'];

            $cleanSlug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $p['name']), '-'));
            $rawTokped = trim((string)($p['tokopedia_url'] ?? ''));
            $tokpedUrl = $rawTokped !== '' ? $rawTokped : null;

            if (!empty($vars)) {
                $colors = [];
                $colorImages = [];
                $colorStock = [];
                $storagesMap = [];
                $variantStock = [];
                $variantPrices = [];
                $variantImages = [];
                $variantsList = [];
                $minPrice = null;

                foreach ($vars as $v) {
                    $cName = $v['color_name'];
                    $sLabel = $v['storage'];
                    $vPrice = (float)$v['price'];
                    $vStock = (int)$v['stock'];
                    $vImg = $v['variant_image'] ?: $p['thumbnail_image'];

                    if (!in_array($cName, $colors, true)) {
                        $colors[] = $cName;
                    }
                    if (!isset($colorImages[$cName])) {
                        $colorImages[$cName] = $vImg;
                    }
                    $colorStock[$cName] = ($colorStock[$cName] ?? 0) + $vStock;

                    if (!isset($storagesMap[$sLabel]) || $vPrice < $storagesMap[$sLabel]) {
                        $storagesMap[$sLabel] = $vPrice;
                    }

                    $key = "{$sLabel}_{$cName}";
                    $variantStock[$key] = $vStock;
                    $variantPrices[$key] = $vPrice;
                    $variantImages[$key] = $vImg;
                    $variantsList[] = [
                        'id' => (int)$v['id'],
                        'storage' => $sLabel,
                        'color' => $cName,
                        'price' => $vPrice,
                        'stock' => $vStock,
                        'image' => $vImg,
                    ];

                    if ($minPrice === null || $vPrice < $minPrice) {
                        $minPrice = $vPrice;
                    }
                }

                $storages = [];
                foreach ($storagesMap as $lbl => $prc) {
                    $storages[] = ['label' => $lbl, 'price' => $prc];
                }

                $firstStorage = $storages[0]['label'] ?? '128GB';
                $firstColor = $colors[0] ?? 'Standard';

                $result[] = [
                    'id' => $cleanSlug,
                    'product_id' => $pId,
                    'name' => $p['name'],
                    'cat' => $p['cat_name'] ?: 'Standard / Base Model',
                    'condition' => 'Baru',
                    'spec' => "{$firstStorage} · {$firstColor}",
                    'price' => $minPrice ?: 0,
                    'badge' => ($pId <= 2) ? 'Terbaru' : 'Official Reseller',
                    'rating' => 4.9,
                    'sold' => 100 + $pId * 15,
                    'img' => $p['thumbnail_image'],
                    'colors' => $colors,
                    'colorImages' => $colorImages,
                    'colorStock' => $colorStock,
                    'variantStock' => $variantStock,
                    'variantPrices' => $variantPrices,
                    'variantImages' => $variantImages,
                    'variants' => $variantsList,
                    'storages' => $storages,
                    'desc' => $p['desc_text'] ?: ($p['name'] . ' unit baru garansi resmi.'),
                    'specs' => $specs,
                    'tokopedia' => $tokpedUrl,
                    'tokopedia_url' => $tokpedUrl,
                ];
            }

            // 2. Unit Second
            $usedUnits = $usedByProduct[$pId] ?? [];
            foreach ($usedUnits as $u) {
                $uId = (int)$u['id'];
                $uPrice = (float)$u['price'];
                $usedSlug = $cleanSlug . '-bekas' . ($uId > 1 ? "-{$uId}" : '');

                $angleImages = array_filter([
                    $u['img_depan'],
                    $u['img_belakang'],
                    $u['img_sisi'],
                    $u['img_port'],
                    $u['img_battery']
                ]);
                if (empty($angleImages)) {
                    $angleImages = [$p['thumbnail_image']];
                }

                $result[] = [
                    'id' => $usedSlug,
                    'product_id' => $pId,
                    'used_id' => $uId,
                    'name' => $p['name'],
                    'cat' => $p['cat_name'] ?: 'Standard / Base Model',
                    'condition' => 'Second',
                    'status' => $u['status'], // 'tersedia', 'dipesan', 'terjual'
                    'is_displayed' => array_key_exists('is_displayed', $u) ? (bool)$u['is_displayed'] : true,
                    'spec' => "{$u['storage']} · {$u['color_name']} · {$u['kondisi']}",
                    'price' => $uPrice,
                    'badge' => 'Mulus ' . $u['kondisi'],
                    'rating' => 4.8,
                    'sold' => ($u['status'] === 'terjual' ? 1 : 0),
                    'img' => $u['img_depan'] ?: $p['thumbnail_image'],
                    'colors' => [$u['color_name']],
                    'colorImages' => [$u['color_name'] => ($u['img_depan'] ?: $p['thumbnail_image'])],
                    'storages' => [['label' => $u['storage'], 'price' => $uPrice]],
                    'desc' => $u['physical_notes'] ?: ($p['name'] . ' second kondisi ' . $u['kondisi'] . ', battery health ' . $u['battery_health'] . '.'),
                    'specs' => $specs,
                    'tokopedia' => $tokpedUrl,
                    'tokopedia_url' => $tokpedUrl,
                    'angleImages' => array_values($angleImages),
                    'imei_or_serial' => $u['imei_or_serial'],
                    'storage' => $u['storage'],
                    'color_name' => $u['color_name'],
                    'condition_grade' => $u['kondisi'],
                    'battery_health' => $u['battery_health'],
                    'completeness' => $u['kelengkapan'],
                ];
            }
        }

        return $result;
    } catch (\Throwable $e) {
        return [];
    }
}

/**
 * Helper kompatibilitas — tidak lagi menggunakan file JSON lokal
 */
function get_products_from_json(): array {
    return [];
}

function sync_products_to_json(): bool {
    return true;
}

/**
 * Mencari satu produk berdasarkan ID (slug atau ID numerik)
 */
function get_db_product_by_id(string $id): ?array {
    $products = get_db_products();
    $target = strtolower(trim($id));
    foreach ($products as $p) {
        $pId = strtolower(trim((string)($p['id'] ?? '')));
        $prodId = strtolower(trim((string)($p['product_id'] ?? '')));
        $usedId = strtolower(trim((string)($p['used_id'] ?? '')));
        if ($pId === $target || $prodId === $target || ($p['condition'] === 'Second' && $usedId === $target)) {
            return $p;
        }
    }
    return null;
}

/**
 * Mengambil daftar unit second dari tabel used_products
 * @param string|null $status 'tersedia', 'terjual', 'dipesan', atau null untuk semua
 */
function get_db_used_products(?string $status = null): array {
    $pdo = getDB();
    if (!$pdo) return [];

    try {
        $sql = "
            SELECT 
                up.*,
                p.name AS product_name,
                c.nama_kategori AS category_name
            FROM used_products up
            JOIN products p ON up.product_id = p.id
            LEFT JOIN categories c ON p.category_id = c.id
        ";
        $params = [];
        if ($status !== null) {
            $sql .= " WHERE up.status = :status";
            $params['status'] = $status;
        }
        $sql .= " ORDER BY up.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (\Throwable $e) {
        return [];
    }
}

/**
 * Mendapatkan category_id berdasarkan nama kategori
 */
function get_or_create_category_id(PDO $pdo, string $catName): int {
    $catName = trim($catName);
    if (empty($catName)) $catName = 'Standard / Base Model';

    $stmt = $pdo->prepare("SELECT id FROM categories WHERE nama_kategori ILIKE :cat LIMIT 1");
    $stmt->execute([':cat' => $catName]);
    $catId = $stmt->fetchColumn();

    if ($catId) return (int)$catId;

    $stmtIns = $pdo->prepare("INSERT INTO categories (nama_kategori, deskripsi, created_at, updated_at) VALUES (:cat, :desc, NOW(), NOW()) RETURNING id");
    $stmtIns->execute([':cat' => $catName, ':desc' => 'Kategori ' . $catName]);
    return (int)$stmtIns->fetchColumn();
}

/**
 * Menemukan product_id numerik dari ID slug atau string
 */
function resolve_product_id(string $idOrSlug): ?int {
    $p = get_db_product_by_id($idOrSlug);
    if ($p && !empty($p['product_id'])) {
        return (int)$p['product_id'];
    }
    if (is_numeric($idOrSlug)) {
        return (int)$idOrSlug;
    }
    $pdo = getDB();
    if ($pdo) {
        try {
            $cleanName = str_replace(['-bekas', '-second', '-'], ['%', '%', ' '], strtolower($idOrSlug));
            $stmt = $pdo->prepare("SELECT id FROM products WHERE LOWER(name) ILIKE :name LIMIT 1");
            $stmt->execute([':name' => '%' . trim($cleanName) . '%']);
            $id = $stmt->fetchColumn();
            if ($id) return (int)$id;
        } catch (\Throwable $e) {}
    }
    return null;
}

/**
 * Menemukan used_products.id numerik dari ID slug atau string
 */
function resolve_used_id(string $idOrSlug): ?int {
    $p = get_db_product_by_id($idOrSlug);
    if ($p && !empty($p['used_id'])) {
        return (int)$p['used_id'];
    }
    if (is_numeric($idOrSlug)) {
        return (int)$idOrSlug;
    }
    return null;
}

/**
 * Menyimpan model produk baru ke database PBL
 */
function db_create_product_baru(array $data): ?int {
    $pdo = getDB();
    if (!$pdo) return null;

    try {
        $pdo->beginTransaction();

        $catName = $data['cat'] ?? 'Standard / Base Model';
        $catId = get_or_create_category_id($pdo, $catName);
        $name = trim($data['name'] ?? '');
        $thumb = !empty($data['thumbnail_image'])
            ? $data['thumbnail_image']
            : (!empty($data['img']) ? $data['img'] : 'assets/img/AsetProdukBaru/iphone-16-pro-max-desert-titanium.webp');
        $desc = $data['desc'] ?? ($name . ' unit baru garansi resmi.');
        $tokped = !empty($data['tokopedia_url']) ? trim($data['tokopedia_url']) : (!empty($data['tokopedia']) ? trim($data['tokopedia']) : null);

        $stmtProd = $pdo->prepare("
            INSERT INTO products (category_id, name, thumbnail_image, desc_text, tokopedia_url, is_active, created_at, updated_at)
            VALUES (:cat_id, :name, :thumb, :desc, :tokped, TRUE, NOW(), NOW())
            RETURNING id
        ");
        $stmtProd->execute([
            ':cat_id' => $catId,
            ':name' => $name,
            ':thumb' => $thumb,
            ':desc' => $desc,
            ':tokped' => $tokped
        ]);
        $productId = (int)$stmtProd->fetchColumn();

        // 2. Simpan Spesifikasi
        $specs = $data['specs'] ?? [];
        $stmtSpec = $pdo->prepare("
            INSERT INTO product_specifications (
                product_id, display_size, chipset, camera_rear, display_resolution,
                ram, camera_front, battery_info, dimensions_weight, os_version,
                connectivity, water_resistance
            ) VALUES (
                :pid, :d_size, :chip, :cam_r, :d_res,
                :ram, :cam_f, :batt, :dim, :os,
                :conn, :water
            )
        ");
        $stmtSpec->execute([
            ':pid' => $productId,
            ':d_size' => $specs['Ukuran Layar'] ?? '6.1 inci Super Retina XDR OLED',
            ':chip' => $specs['Chipset'] ?? 'Apple A-Series Bionic / Pro',
            ':cam_r' => $specs['Kamera Belakang'] ?? '48MP Main Camera',
            ':d_res' => $specs['Resolusi Layar'] ?? '2556 x 1179 piksel',
            ':ram' => $specs['RAM'] ?? '8GB Unified Memory',
            ':cam_f' => $specs['Kamera Depan'] ?? '12MP TrueDepth Camera',
            ':batt' => $specs['Baterai'] ?? 'Hingga 22 jam pemutaran video',
            ':dim' => $specs['Dimensi & Berat'] ?? '147.6 x 71.6 x 7.80 mm, 171 g',
            ':os' => $specs['Sistem Operasi'] ?? 'iOS 18',
            ':conn' => $specs['Konektivitas'] ?? '5G, Wi-Fi 7, Bluetooth 5.3, USB-C',
            ':water' => $specs['Ketahanan Air & Debu'] ?? 'IP68 (hingga 6m selama 30 menit)'
        ]);

        // 3. Simpan Varian Produk
        $storages = $data['storages'] ?? [];
        $colors = $data['colors'] ?? ['Default'];
        $colorImages = $data['colorImages'] ?? [];

        $stmtVar = $pdo->prepare("
            INSERT INTO product_variants (product_id, storage, color_name, price, stock, variant_image, created_at)
            VALUES (:pid, :stg, :col, :price, :stock, :img, NOW())
        ");

        foreach ($storages as $stg) {
            $sLabel = is_array($stg) ? ($stg['label'] ?? '128GB') : $stg;
            $sPrice = is_array($stg) ? ((float)($stg['price'] ?? 0)) : ((float)($data['price'] ?? 0));

            foreach ($colors as $col) {
                $cImg = $colorImages[$col] ?? $thumb;
                $stmtVar->execute([
                    ':pid' => $productId,
                    ':stg' => $sLabel,
                    ':col' => $col,
                    ':price' => $sPrice,
                    ':stock' => 15,
                    ':img' => $cImg
                ]);
            }
        }

        $pdo->commit();
        sync_products_to_json();
        return $productId;
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return null;
    }
}

/**
 * Update produk baru di database PBL
 */
function _cleanup_product_images(PDO $pdo, array $paths): void {
    if (!function_exists('delete_unused_uploaded_image') && file_exists(__DIR__ . '/helpers.php')) {
        require_once __DIR__ . '/helpers.php';
    }
    if (!function_exists('delete_unused_uploaded_image')) {
        return;
    }
    foreach (array_unique(array_filter(array_map('strval', $paths))) as $imgPath) {
        delete_unused_uploaded_image($pdo, $imgPath);
    }
}

function db_update_product_baru(string $idOrSlug, array $data): bool {
    $productId = resolve_product_id($idOrSlug);
    if (!$productId) return false;

    $pdo = getDB();
    if (!$pdo) return false;

    try {
        $pdo->beginTransaction();

        $name = trim($data['name'] ?? '');
        $catName = trim($data['cat'] ?? '');
        $thumb = trim($data['thumbnail_image'] ?? '');
        $desc = trim($data['desc'] ?? '');

        $oldImgsToClean = [];
        $stmtOldThumb = $pdo->prepare("SELECT thumbnail_image FROM products WHERE id = :pid LIMIT 1");
        $stmtOldThumb->execute([':pid' => $productId]);
        $prevThumb = (string)($stmtOldThumb->fetchColumn() ?: '');
        if ($prevThumb !== '' && $thumb !== '' && $prevThumb !== $thumb) {
            $oldImgsToClean[] = $prevThumb;
        }

        $sqlProd = "UPDATE products SET updated_at = NOW()";
        $params = [':pid' => $productId];

        if ($name !== '') {
            $sqlProd .= ", name = :name";
            $params[':name'] = $name;
        }
        if ($thumb !== '') {
            $sqlProd .= ", thumbnail_image = :thumb";
            $params[':thumb'] = $thumb;
        }
        if ($desc !== '') {
            $sqlProd .= ", desc_text = :desc";
            $params[':desc'] = $desc;
        }
        if ($catName !== '') {
            $catId = get_or_create_category_id($pdo, $catName);
            $sqlProd .= ", category_id = :cat_id";
            $params[':cat_id'] = $catId;
        }
        if (array_key_exists('tokopedia_url', $data) || array_key_exists('tokopedia', $data)) {
            $tokpedVal = trim($data['tokopedia_url'] ?? ($data['tokopedia'] ?? ''));
            $sqlProd .= ", tokopedia_url = :tokped";
            $params[':tokped'] = ($tokpedVal !== '') ? $tokpedVal : null;
        }
        $sqlProd .= " WHERE id = :pid";

        $stmt = $pdo->prepare($sqlProd);
        $stmt->execute($params);

        // Update spesifikasi jika ada
        if (!empty($data['specs']) && is_array($data['specs'])) {
            $s = $data['specs'];
            $specFields = [
                'Ukuran Layar' => 'display_size',
                'Resolusi Layar' => 'display_resolution',
                'Chipset' => 'chipset',
                'RAM' => 'ram',
                'Kamera Belakang' => 'camera_rear',
                'Kamera Depan' => 'camera_front',
                'Baterai' => 'battery_info',
                'Dimensi & Berat' => 'dimensions_weight',
                'Sistem Operasi' => 'os_version',
                'Konektivitas' => 'connectivity',
                'Ketahanan Air & Debu' => 'water_resistance',
            ];
            $specUpdates = [];
            $specParams = [':pid' => $productId];
            foreach ($specFields as $label => $col) {
                if (isset($s[$label]) && $s[$label] !== '') {
                    $specUpdates[] = "{$col} = :{$col}";
                    $specParams[":{$col}"] = $s[$label];
                }
            }
            if ($specUpdates) {
                $specSql = "UPDATE product_specifications SET " . implode(', ', $specUpdates) . " WHERE product_id = :pid";
                $stmtSpec = $pdo->prepare($specSql);
                $stmtSpec->execute($specParams);
            }
        }

        // Update harga varian jika ada storages baru
        if (!empty($data['storages']) && is_array($data['storages'])) {
            foreach ($data['storages'] as $stg) {
                $lbl = is_array($stg) ? ($stg['label'] ?? '') : '';
                $prc = is_array($stg) ? (float)($stg['price'] ?? 0) : 0;
                if ($lbl !== '' && $prc > 0) {
                    $stmtPrice = $pdo->prepare("UPDATE product_variants SET price = :prc WHERE product_id = :pid AND storage = :stg");
                    $stmtPrice->execute([':prc' => $prc, ':pid' => $productId, ':stg' => $lbl]);
                }
            }
        }

        // Update foto varian warna jika ada
        if (!empty($data['colorImages']) && is_array($data['colorImages'])) {
            $stmtOldCol = $pdo->prepare("SELECT variant_image FROM product_variants WHERE product_id = :pid AND color_name = :col");
            $stmtColorImg = $pdo->prepare("UPDATE product_variants SET variant_image = :img WHERE product_id = :pid AND color_name = :col");
            foreach ($data['colorImages'] as $colName => $colImgPath) {
                $colTrim = trim((string)$colName);
                $imgTrim = trim((string)$colImgPath);
                if ($colTrim !== '' && $imgTrim !== '') {
                    $stmtOldCol->execute([':pid' => $productId, ':col' => $colTrim]);
                    foreach ($stmtOldCol->fetchAll(PDO::FETCH_COLUMN) as $prevColImg) {
                        if ($prevColImg && $prevColImg !== $imgTrim) {
                            $oldImgsToClean[] = (string)$prevColImg;
                        }
                    }
                    $stmtColorImg->execute([
                        ':img' => $imgTrim,
                        ':pid' => $productId,
                        ':col' => $colTrim
                    ]);
                }
            }
        }

        $pdo->commit();
        _cleanup_product_images($pdo, $oldImgsToClean);
        sync_products_to_json();
        return true;
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return false;
    }
}

/**
 * Menyimpan unit second ke database PBL tabel used_products
 */
function db_create_product_second(array $data): ?int {
    $pdo = getDB();
    if (!$pdo) return null;

    try {
        $name = trim($data['name'] ?? '');
        $stmtFind = $pdo->prepare("
            SELECT id FROM products
            WHERE LOWER(TRIM(name)) = LOWER(TRIM(:exact))
               OR :raw_name ILIKE (TRIM(name) || ' %')
            ORDER BY CASE WHEN LOWER(TRIM(name)) = LOWER(TRIM(:exact2)) THEN 0 ELSE 1 END,
                     LENGTH(TRIM(name)) DESC
            LIMIT 1
        ");
        $stmtFind->execute([':exact' => $name, ':raw_name' => $name, ':exact2' => $name]);
        $prodId = $stmtFind->fetchColumn();

        if (!$prodId) {
            $catId = get_or_create_category_id($pdo, $data['cat'] ?? 'Standard / Base Model');
            $stmtNewProd = $pdo->prepare("
                INSERT INTO products (category_id, name, thumbnail_image, is_active, created_at, updated_at)
                VALUES (:cat_id, :name, :thumb, TRUE, NOW(), NOW())
                RETURNING id
            ");
            $stmtNewProd->execute([
                ':cat_id' => $catId,
                ':name' => $name,
                ':thumb' => $data['img_depan'] ?? 'assets/img/AsetProdukBaru/iphone-14-blue.webp'
            ]);
            $prodId = (int)$stmtNewProd->fetchColumn();
        }

        $stmtUsed = $pdo->prepare("
            INSERT INTO used_products (
                product_id, storage, color_name, price, status,
                kondisi, battery_health, kelengkapan, imei_or_serial,
                physical_notes, img_depan, img_belakang, img_sisi, img_port, img_battery,
                created_at, updated_at
            ) VALUES (
                :pid, :stg, :col, :price, :status,
                :kondisi, :bh, :kel, :imei,
                :notes, :img_d, :img_b, :img_s, :img_p, :img_bt,
                NOW(), NOW()
            )
            RETURNING id
        ");
        $stmtUsed->execute([
            ':pid' => $prodId,
            ':stg' => $data['storage'] ?? '128GB',
            ':col' => $data['color_name'] ?? 'Blue',
            ':price' => (float)($data['price'] ?? 0),
            ':status' => $data['status'] ?? 'tersedia',
            ':kondisi' => $data['kondisi'] ?? '99%',
            ':bh' => $data['battery_health'] ?? '90%',
            ':kel' => $data['kelengkapan'] ?? 'Fullset Box + Cable',
            ':imei' => $data['imei_or_serial'] ?? ('NF-SN-' . strtoupper(substr(uniqid(), -6))),
            ':notes' => $data['physical_notes'] ?? '',
            ':img_d' => $data['img_depan'] ?? null,
            ':img_b' => $data['img_belakang'] ?? null,
            ':img_s' => $data['img_sisi'] ?? null,
            ':img_p' => $data['img_port'] ?? null,
            ':img_bt' => $data['img_battery'] ?? null,
        ]);
        $usedId = (int)$stmtUsed->fetchColumn();

        sync_products_to_json();
        return $usedId;
    } catch (\Throwable $e) {
        return null;
    }
}

/**
 * Update unit second di database PBL
 */
function db_update_product_second(string $idOrSlug, array $data): bool {
    $usedId = resolve_used_id($idOrSlug);
    if (!$usedId) return false;

    $pdo = getDB();
    if (!$pdo) return false;

    try {
        $fields = [];
        $params = [':uid' => $usedId];

        if (isset($data['storage']) && $data['storage'] !== '') {
            $fields[] = "storage = :storage";
            $params[':storage'] = $data['storage'];
        }
        if (isset($data['color_name']) && $data['color_name'] !== '') {
            $fields[] = "color_name = :color_name";
            $params[':color_name'] = $data['color_name'];
        }
        if (isset($data['price']) && (float)$data['price'] > 0) {
            $fields[] = "price = :price";
            $params[':price'] = (float)$data['price'];
        }
        if (isset($data['status']) && $data['status'] !== '') {
            $fields[] = "status = :status";
            $params[':status'] = $data['status'];
        }
        if (isset($data['kondisi']) && $data['kondisi'] !== '') {
            $fields[] = "kondisi = :kondisi";
            $params[':kondisi'] = $data['kondisi'];
        }
        if (isset($data['battery_health']) && $data['battery_health'] !== '') {
            $fields[] = "battery_health = :bh";
            $params[':bh'] = $data['battery_health'];
        }
        if (isset($data['kelengkapan']) && $data['kelengkapan'] !== '') {
            $fields[] = "kelengkapan = :kel";
            $params[':kel'] = $data['kelengkapan'];
        }
        if (isset($data['physical_notes'])) {
            $fields[] = "physical_notes = :notes";
            $params[':notes'] = $data['physical_notes'];
        }
        $imgColMap = [
            'img_depan'    => ':img_d',
            'img_belakang' => ':img_b',
            'img_sisi'     => ':img_s',
            'img_port'     => ':img_p',
            'img_battery'  => ':img_bt',
        ];
        $stmtOldImgs = $pdo->prepare("SELECT img_depan, img_belakang, img_sisi, img_port, img_battery FROM used_products WHERE id = :uid LIMIT 1");
        $stmtOldImgs->execute([':uid' => $params[':uid']]);
        $oldRow = $stmtOldImgs->fetch(PDO::FETCH_ASSOC) ?: [];
        $oldImgsToClean = [];

        foreach ($imgColMap as $col => $paramKey) {
            if (!empty($data[$col])) {
                $fields[] = "{$col} = {$paramKey}";
                $params[$paramKey] = $data[$col];
                if (!empty($oldRow[$col]) && $oldRow[$col] !== $data[$col]) {
                    $oldImgsToClean[] = $oldRow[$col];
                }
            }
        }

        $fields[] = "updated_at = NOW()";

        $sql = "UPDATE used_products SET " . implode(', ', $fields) . " WHERE id = :uid";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        _cleanup_product_images($pdo, $oldImgsToClean);
        sync_products_to_json();
        return true;
    } catch (\Throwable $e) {
        return false;
    }
}

/**
 * Menghapus model produk atau unit second dari database PBL dengan pengecekan relasi ketat (ON DELETE RESTRICT)
 * @return array{ok:bool, reason:string, message:string}
 */
function db_delete_product_detailed(string $idOrSlug): array {
    $pdo = getDB();
    if (!$pdo) {
        return ['ok' => false, 'reason' => 'db_error', 'message' => 'Koneksi database tidak tersedia.'];
    }

    try {
        $usedId = resolve_used_id($idOrSlug);
        if ($usedId) {
            $stmtActiveUsed = $pdo->prepare("
                SELECT COUNT(*)
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id
                WHERE oi.used_product_id = :uid AND LOWER(TRIM(o.status)) IN ('menunggu', 'dipesan', 'dikonfirmasi', 'siap_ambil', 'diproses')
            ");
            $stmtActiveUsed->execute([':uid' => $usedId]);
            if ((int)$stmtActiveUsed->fetchColumn() > 0) {
                return [
                    'ok' => false,
                    'reason' => 'active_order',
                    'message' => 'Unit sedang dipesan dalam status menunggu, sehingga tidak dapat diedit atau dihapus.'
                ];
            }

            $stmtOldUsed = $pdo->prepare("SELECT img_depan, img_belakang, img_sisi, img_port, img_battery FROM used_products WHERE id = :id LIMIT 1");
            $stmtOldUsed->execute([':id' => $usedId]);
            $oldUsedImgs = $stmtOldUsed->fetch(PDO::FETCH_NUM) ?: [];

            $stmt = $pdo->prepare("DELETE FROM used_products WHERE id = :id");
            $stmt->execute([':id' => $usedId]);
            _cleanup_product_images($pdo, $oldUsedImgs);
            sync_products_to_json();
            return ['ok' => true, 'reason' => 'deleted', 'message' => 'Unit iPhone second berhasil dihapus.'];
        }

        $productId = resolve_product_id($idOrSlug);
        if ($productId) {
            // 1. Tolak jika masih ada pesanan aktif (Dipesan / Menunggu)
            $stmtActive = $pdo->prepare("
                SELECT COUNT(*)
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id
                WHERE oi.product_id = :pid AND LOWER(TRIM(o.status)) IN ('menunggu', 'dipesan', 'dikonfirmasi', 'siap_ambil', 'diproses')
            ");
            $stmtActive->execute([':pid' => $productId]);
            if ((int)$stmtActive->fetchColumn() > 0) {
                return [
                    'ok' => false,
                    'reason' => 'active_order',
                    'message' => 'Model tidak dapat dihapus karena masih memiliki pesanan aktif.'
                ];
            }

            // 2. Tolak jika masih terhubung riwayat pesanan (Selesai/Batal) atau unit second (ON DELETE RESTRICT)
            $stmtOrderHistory = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = :pid");
            $stmtOrderHistory->execute([':pid' => $productId]);
            $orderCount = (int)$stmtOrderHistory->fetchColumn();

            $stmtUsedRef = $pdo->prepare("SELECT COUNT(*) FROM used_products WHERE product_id = :pid");
            $stmtUsedRef->execute([':pid' => $productId]);
            $usedCount = (int)$stmtUsedRef->fetchColumn();

            if ($orderCount > 0 || $usedCount > 0) {
                return [
                    'ok' => false,
                    'reason' => 'restricted',
                    'message' => 'Model tidak dapat dihapus karena masih terhubung dengan riwayat pesanan atau unit second (hapus riwayat terkait terlebih dahulu).'
                ];
            }

            // 3. Belum pernah dipesan & tidak dipakai unit second -> DELETE permanen
            $oldProdImgs = [];
            $stmtOldThumb = $pdo->prepare("SELECT thumbnail_image FROM products WHERE id = :id LIMIT 1");
            $stmtOldThumb->execute([':id' => $productId]);
            if ($tImg = $stmtOldThumb->fetchColumn()) {
                $oldProdImgs[] = $tImg;
            }
            $stmtOldVar = $pdo->prepare("SELECT DISTINCT variant_image FROM product_variants WHERE product_id = :id AND variant_image IS NOT NULL AND variant_image != ''");
            $stmtOldVar->execute([':id' => $productId]);
            foreach ($stmtOldVar->fetchAll(PDO::FETCH_COLUMN) as $vImg) {
                $oldProdImgs[] = $vImg;
            }

            $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
            $stmt->execute([':id' => $productId]);
            _cleanup_product_images($pdo, $oldProdImgs);
            sync_products_to_json();
            return ['ok' => true, 'reason' => 'deleted', 'message' => 'Model produk berhasil dihapus.'];
        }

        return ['ok' => false, 'reason' => 'not_found', 'message' => 'Model produk tidak ditemukan.'];
    } catch (\PDOException $e) {
        if ($e->getCode() === '23503') {
            return [
                'ok' => false,
                'reason' => 'restricted',
                'message' => 'Model tidak dapat dihapus karena masih terhubung dengan riwayat pesanan atau unit second (hapus riwayat terkait terlebih dahulu).'
            ];
        }
        return ['ok' => false, 'reason' => 'exception', 'message' => 'Gagal menghapus produk dari database.'];
    } catch (\Throwable $e) {
        return ['ok' => false, 'reason' => 'exception', 'message' => 'Gagal menghapus produk dari database.'];
    }
}

/**
 * Menghapus model produk atau unit second dari database PBL (boolean wrapper)
 */
function db_delete_product(string $idOrSlug): bool {
    $res = db_delete_product_detailed($idOrSlug);
    return !empty($res['ok']);
}

/**
 * Kelola varian kapasitas, warna, harga & stok di tabel product_variants (AJAX)
 * @return array{ok:bool, msg:string}
 */
function db_update_variant(string $idOrSlug, string $action, string $storage, string $color, float $price, int $stock, ?string $image = null, ?string $oldStorage = null, ?string $oldColor = null, int $variantId = 0): array {
    $productId = resolve_product_id($idOrSlug);
    if (!$productId) {
        return ['ok' => false, 'msg' => 'Produk tidak ditemukan di database.'];
    }

    $pdo = getDB();
    if (!$pdo) {
        return ['ok' => false, 'msg' => 'Koneksi database tidak tersedia.'];
    }

    try {
        $msg = 'Varian berhasil diperbarui.';

        if ($action === 'delete') {
            $deleted = 0;
            $oldVarImgs = [];
            if ($variantId > 0) {
                $stmtSel = $pdo->prepare("SELECT variant_image FROM product_variants WHERE id = :vid AND product_id = :pid");
                $stmtSel->execute([':vid' => $variantId, ':pid' => $productId]);
                $oldVarImgs = $stmtSel->fetchAll(PDO::FETCH_COLUMN) ?: [];

                $stmt = $pdo->prepare("DELETE FROM product_variants WHERE id = :vid AND product_id = :pid");
                $stmt->execute([':vid' => $variantId, ':pid' => $productId]);
                $deleted = $stmt->rowCount();
            }
            if ($deleted === 0) {
                $stmtSel = $pdo->prepare("SELECT variant_image FROM product_variants WHERE product_id = :pid AND storage = :stg AND color_name = :col");
                $stmtSel->execute([':pid' => $productId, ':stg' => $storage, ':col' => $color]);
                $oldVarImgs = $stmtSel->fetchAll(PDO::FETCH_COLUMN) ?: [];

                $stmt = $pdo->prepare("DELETE FROM product_variants WHERE product_id = :pid AND storage = :stg AND color_name = :col");
                $stmt->execute([':pid' => $productId, ':stg' => $storage, ':col' => $color]);
                $deleted = $stmt->rowCount();
            }
            if ($deleted === 0) {
                return ['ok' => false, 'msg' => 'Varian tidak ditemukan atau sudah dihapus.'];
            }
            _cleanup_product_images($pdo, $oldVarImgs);
            $msg = "Varian {$storage} · {$color} berhasil dihapus.";
        } elseif ($action === 'update') {
            $searchStg = ($oldStorage !== null && $oldStorage !== '') ? $oldStorage : $storage;
            $searchCol = ($oldColor !== null && $oldColor !== '') ? $oldColor : $color;

            $targetVid = 0;
            $oldVarImg = '';
            if ($variantId > 0) {
                $stmtFind = $pdo->prepare("SELECT id, variant_image FROM product_variants WHERE id = :vid AND product_id = :pid LIMIT 1");
                $stmtFind->execute([':vid' => $variantId, ':pid' => $productId]);
                $foundRow = $stmtFind->fetch(PDO::FETCH_ASSOC);
                if ($foundRow) {
                    $targetVid = (int)$foundRow['id'];
                    $oldVarImg = (string)($foundRow['variant_image'] ?? '');
                }
            }
            if ($targetVid <= 0) {
                $stmtFind = $pdo->prepare("SELECT id, variant_image FROM product_variants WHERE product_id = :pid AND storage = :old_stg AND color_name = :old_col LIMIT 1");
                $stmtFind->execute([':pid' => $productId, ':old_stg' => $searchStg, ':old_col' => $searchCol]);
                $foundRow = $stmtFind->fetch(PDO::FETCH_ASSOC);
                if ($foundRow) {
                    $targetVid = (int)$foundRow['id'];
                    $oldVarImg = (string)($foundRow['variant_image'] ?? '');
                }
            }
            if ($targetVid <= 0) {
                return ['ok' => false, 'msg' => 'Varian yang ingin diubah tidak ditemukan di database.'];
            }

            $stmtDup = $pdo->prepare("SELECT id FROM product_variants WHERE product_id = :pid AND storage = :new_stg AND color_name = :new_col AND id <> :vid LIMIT 1");
            $stmtDup->execute([':pid' => $productId, ':new_stg' => $storage, ':new_col' => $color, ':vid' => $targetVid]);
            if ($stmtDup->fetchColumn()) {
                return ['ok' => false, 'msg' => "Varian {$storage} · {$color} sudah terdaftar pada baris lain."];
            }

            $newImg = ($image !== null && $image !== '') ? $image : null;
            $stmt = $pdo->prepare("
                UPDATE product_variants
                SET storage = :new_stg, color_name = :new_col, price = :price, stock = :stock,
                    variant_image = COALESCE(:img, variant_image)
                WHERE id = :vid AND product_id = :pid
            ");
            $stmt->execute([
                ':new_stg' => $storage,
                ':new_col' => $color,
                ':price' => $price,
                ':stock' => $stock,
                ':img' => $newImg,
                ':vid' => $targetVid,
                ':pid' => $productId,
            ]);
            if ($newImg !== null && $oldVarImg !== '' && $oldVarImg !== $newImg) {
                _cleanup_product_images($pdo, [$oldVarImg]);
            }
            $msg = "Perubahan varian {$storage} · {$color} berhasil disimpan.";
        } elseif ($action === 'create') {
            $stmtCheck = $pdo->prepare("SELECT id, variant_image FROM product_variants WHERE product_id = :pid AND storage = :stg AND color_name = :col LIMIT 1");
            $stmtCheck->execute([':pid' => $productId, ':stg' => $storage, ':col' => $color]);
            $existingRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            $existingId = $existingRow ? (int)$existingRow['id'] : 0;
            $oldVarImg = $existingRow ? (string)($existingRow['variant_image'] ?? '') : '';

            if ($existingId > 0) {
                $newImg = ($image !== null && $image !== '') ? $image : null;
                $stmtUpd = $pdo->prepare("UPDATE product_variants SET price = :price, stock = :stock, variant_image = COALESCE(:img, variant_image) WHERE id = :id");
                $stmtUpd->execute([
                    ':price' => $price,
                    ':stock' => $stock,
                    ':img' => $newImg,
                    ':id' => $existingId,
                ]);
                if ($newImg !== null && $oldVarImg !== '' && $oldVarImg !== $newImg) {
                    _cleanup_product_images($pdo, [$oldVarImg]);
                }
                $msg = "Varian {$storage} · {$color} sudah ada, harga dan stok berhasil diperbarui.";
            } else {
                $stmtIns = $pdo->prepare("INSERT INTO product_variants (product_id, storage, color_name, price, stock, variant_image, created_at) VALUES (:pid, :stg, :col, :price, :stock, :img, NOW())");
                $stmtIns->execute([
                    ':pid' => $productId,
                    ':stg' => $storage,
                    ':col' => $color,
                    ':price' => $price,
                    ':stock' => $stock,
                    ':img' => ($image !== null && $image !== '') ? $image : null,
                ]);
                $msg = "Varian {$storage} · {$color} berhasil ditambahkan.";
            }
        } else {
            return ['ok' => false, 'msg' => 'Aksi varian tidak dikenali.'];
        }

        $pdo->prepare("UPDATE products SET updated_at = NOW() WHERE id = :pid")->execute([':pid' => $productId]);
        sync_products_to_json();
        return ['ok' => true, 'msg' => $msg];
    } catch (\Throwable $e) {
        return ['ok' => false, 'msg' => 'Gagal memperbarui varian di database.'];
    }
}

/**
 * Update cepat stok varian di product_variants
 */
function db_update_stock(string $idOrSlug, string $color, string $storage, int $stock): bool {
    $productId = resolve_product_id($idOrSlug);
    if (!$productId) return false;

    $pdo = getDB();
    if (!$pdo) return false;

    try {
        if (!empty($storage)) {
            $stmt = $pdo->prepare("UPDATE product_variants SET stock = :stk WHERE product_id = :pid AND storage = :stg AND color_name = :col");
            $stmt->execute([':stk' => $stock, ':pid' => $productId, ':stg' => $storage, ':col' => $color]);
        } else {
            $stmt = $pdo->prepare("UPDATE product_variants SET stock = :stk WHERE product_id = :pid AND color_name = :col");
            $stmt->execute([':stk' => $stock, ':pid' => $productId, ':col' => $color]);
        }
        sync_products_to_json();
        return true;
    } catch (\Throwable $e) {
        return false;
    }
}

/**
 * Menentukan status aktual unit second ('tersedia', 'dipesan', atau 'terjual')
 * secara presisi berbasis kolom status database dan relasi FK used_product_id.
 */
function get_second_unit_status(array $product, array $orders = []): string {
    $rawStatus = strtolower(trim((string)($product['status'] ?? '')));
    if (in_array($rawStatus, ['terjual', 'sold'], true)) {
        return 'terjual';
    }
    if (in_array($rawStatus, ['dipesan', 'menunggu', 'booked', 'pending'], true)) {
        return 'dipesan';
    }
    if (in_array($rawStatus, ['tersedia', 'available'], true)) {
        return 'tersedia';
    }

    $usedId = (int)($product['used_id'] ?? 0);
    if ($usedId <= 0) {
        return 'tersedia';
    }

    $computed = 'tersedia';
    foreach ($orders as $o) {
        if ((int)($o['used_product_id'] ?? 0) !== $usedId) {
            continue;
        }
        $oStatus = strtolower(trim((string)($o['status'] ?? '')));
        if (in_array($oStatus, ['menunggu', 'dikonfirmasi', 'siap_ambil', 'diproses'], true)) {
            return 'dipesan';
        }
        if ($oStatus === 'selesai') {
            $computed = 'terjual';
        }
    }

    return $computed;
}

/**
 * Mencari pesanan terkait milik unit second berdasarkan order_code atau FK used_product_id.
 */
function find_order_for_second_unit(array $product, array $orders, ?string $targetStatus = null): ?array {
    $relatedOrderCode = trim((string)($product['order_code'] ?? ''));
    if ($relatedOrderCode !== '') {
        foreach ($orders as $o) {
            if (($o['code'] ?? '') === $relatedOrderCode) {
                return $o;
            }
        }
    }

    $usedId = (int)($product['used_id'] ?? 0);
    if ($usedId <= 0) {
        return null;
    }

    foreach ($orders as $o) {
        if ((int)($o['used_product_id'] ?? 0) !== $usedId) {
            continue;
        }
        $oStatus = strtolower(trim((string)($o['status'] ?? '')));
        if ($targetStatus === 'dipesan' && in_array($oStatus, ['menunggu', 'dikonfirmasi', 'siap_ambil', 'diproses'], true)) {
            return $o;
        }
        if ($targetStatus === 'terjual' && $oStatus === 'selesai') {
            return $o;
        }
        if ($targetStatus === null && in_array($oStatus, ['menunggu', 'dikonfirmasi', 'siap_ambil', 'diproses', 'selesai'], true)) {
            return $o;
        }
    }

    return null;
}

/**
 * Mengambil katalog produk khusus halaman publik:
 * Produk Second hanya tampil jika is_displayed = true dan status = 'tersedia'.
 */
function get_public_db_products(): array {
    return array_values(array_filter(get_db_products(), static function ($p) {
        if (($p['condition'] ?? 'Baru') !== 'Second') {
            return true;
        }
        $isDisplayed = $p['is_displayed'] ?? true;
        $status = strtolower(trim((string)($p['status'] ?? 'tersedia')));
        return $isDisplayed && $status === 'tersedia';
    }));
}

/**
 * Mencari satu produk yang sah tampil secara publik berdasarkan slug, product_id, atau used_id.
 */
function find_public_product_by_id(string $reqId, ?array $publicProducts = null): ?array {
    $reqLower = strtolower(trim($reqId));
    if ($reqLower === '') {
        return null;
    }
    $list = $publicProducts ?? get_public_db_products();
    foreach ($list as $pub) {
        if (strtolower(trim((string)($pub['id'] ?? ''))) === $reqLower) {
            return $pub;
        }
    }
    foreach ($list as $pub) {
        $prodId = strtolower(trim((string)($pub['product_id'] ?? '')));
        $usedId = strtolower(trim((string)($pub['used_id'] ?? '')));
        if ($prodId === $reqLower || (($pub['condition'] ?? '') === 'Second' && $usedId === $reqLower)) {
            return $pub;
        }
    }
    return null;
}

/**
 * Mengubah visibilitas tampil/sembunyi unit second di katalog publik.
 */
function db_toggle_used_display(string $idOrSlug, bool $isDisplayed): bool {
    $usedId = resolve_used_id($idOrSlug);
    if (!$usedId) return false;

    $pdo = getDB();
    if (!$pdo) return false;

    try {
        $stmt = $pdo->prepare("UPDATE used_products SET is_displayed = :disp, updated_at = NOW() WHERE id = :uid");
        $ok = $stmt->execute([':disp' => $isDisplayed ? 'true' : 'false', ':uid' => $usedId]);
        sync_products_to_json();
        return $ok;
    } catch (\Throwable $e) {
        return false;
    }
}

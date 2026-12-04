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
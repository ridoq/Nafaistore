<?php
/**
 * NAFA iSTORE — Product Controller (Backend CRUD & Varian)
 * Menangani pengelolaan katalog iPhone Baru, iPhone Second, Varian SKU, dan Stok.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../views/includes/helpers.php';
require_once __DIR__ . '/../views/includes/auth-guard.php';
require_once __DIR__ . '/../views/includes/product-model.php';
require_once __DIR__ . '/../views/includes/order-model.php';

class ProductController {

    public function __construct() {
        require_auth();
    }

    /**
     * Halaman index produk (default ke katalog baru)
     */
    public function index() {
        header('Location: ' . base_url('views/admin/produk/baru.php'));
        exit;
    }

    /**
     * Tampilkan katalog model produk baru
     */
    public function baru() {
        $page_title = 'Katalog Produk Baru — Admin NAFA iSTORE';
        $admin_page = 'produk_baru';
        require __DIR__ . '/../views/admin/produk/baru.php';
    }

    /**
     * Tampilkan katalog unit second tersedia
     */
    public function second() {
        $page_title = 'Unit Second Tersedia — Admin NAFA iSTORE';
        $admin_page = 'produk_second';
        require __DIR__ . '/../views/admin/produk/second.php';
    }

    /**
     * Tampilkan unit second yang sudah terjual
     */
    public function secondTerjual() {
        $page_title = 'Unit Second Terjual — Admin NAFA iSTORE';
        $admin_page = 'produk_second';
        require __DIR__ . '/../views/admin/produk/second-terjual.php';
    }

    /**
     * Tampilkan form tambah model baru
     */
    public function createBaru() {
        $page_title = 'Tambah Model Produk Baru — Admin NAFA iSTORE';
        $admin_page = 'produk_baru';
        require __DIR__ . '/../views/admin/produk/tambah-baru.php';
    }

    /**
     * Tampilkan form tambah unit second
     */
    public function createSecond() {
        $page_title = 'Tambah Unit Second — Admin NAFA iSTORE';
        $admin_page = 'produk_second';
        require __DIR__ . '/../views/admin/produk/tambah-second.php';
    }

    /**
     * Tampilkan form edit model baru
     */
    public function editBaru($id = null) {
        $id = $id ?? $_GET['id'] ?? '';
        $page_title = 'Edit Produk — Admin NAFA iSTORE';
        $admin_page = 'produk_baru';
        require __DIR__ . '/../views/admin/produk/edit.php';
    }

    /**
     * Tampilkan form edit unit second
     */
    public function editSecond($id = null) {
        $id = $id ?? $_GET['id'] ?? '';
        $page_title = 'Edit Unit Second — Admin NAFA iSTORE';
        $admin_page = 'produk_second';
        require __DIR__ . '/../views/admin/produk/edit-second.php';
    }

    /**
     * Tampilkan rincian inspeksi unit second
     */
    public function detailSecond($id = null) {
        $id = $id ?? $_GET['id'] ?? '';
        $page_title = 'Detail Inspeksi Unit Second — Admin NAFA iSTORE';
        $admin_page = 'produk_second';
        require __DIR__ . '/../views/admin/produk/detail-second.php';
    }

    /**
     * Kelola varian kapasitas, warna & harga untuk model baru
     */
    public function varianBaru($id = null) {
        $id = $id ?? $_GET['id'] ?? '';
        $page_title = 'Kelola Varian & Stok — Admin NAFA iSTORE';
        $admin_page = 'produk_baru';
        require __DIR__ . '/../views/admin/produk/varian-baru.php';
    }

    /**
     * Memproses aksi CRUD pembuatan & pembaruan produk (Baru & Second)
     */
    public function proses() {
        require_post_and_csrf(false);
        $action = $_GET['action'] ?? $_POST['action'] ?? '';
        $products = get_db_products();

        $generateUniqueId = function($name, $isSecond, $existingProducts) {
            $baseId = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
            $baseId = trim($baseId, '-');
            if ($isSecond && !str_ends_with($baseId, '-bekas') && !str_ends_with($baseId, '-second')) {
                $baseId .= '-bekas';
            }
            $id = $baseId;
            $counter = 1;
            while (count(array_filter($existingProducts, static fn($p) => ($p['id'] ?? '') === $id)) > 0) {
                $id = $baseId . '-' . (++$counter);
            }
            return $id;
        };

        // CREATE PRODUK BARU
        if (($action === 'create_baru' || ($action === 'create' && ($_POST['condition'] ?? 'Baru') === 'Baru')) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $cat = trim($_POST['cat'] ?? 'Standard / Base Model');
            $tokopediaUrl = trim($_POST['tokopedia_url'] ?? '');
            $newUploads = [];
            $uploadErr = null;
            $thumbnailImage = trim($_POST['thumbnail_image'] ?? $_POST['existing_thumbnail_image'] ?? '');
            $uploadedThumb = handle_image_upload($_FILES['thumbnail_file'] ?? null, 'assets/img/productNew', null, $uploadErr);
            if ($uploadErr !== null) {
                header('Location: ' . base_url('views/admin/produk/tambah-baru.php?error=' . rawurlencode($uploadErr)));
                exit;
            }
            if ($uploadedThumb !== '') {
                $thumbnailImage = $uploadedThumb;
                $newUploads[] = $uploadedThumb;
            } elseif (empty($thumbnailImage)) {
                $thumbnailImage = 'assets/img/AsetProdukBaru/iphone-16-pro-max-desert-titanium.webp';
            }
            $desc = trim($_POST['desc'] ?? '');
            $tokopediaUrl = trim($_POST['tokopedia_url'] ?? '');

            $rawColors = $_POST['colors'] ?? [];
            $rawColorImages = $_POST['color_images'] ?? [];
            $rawStorageLabels = $_POST['storage_labels'] ?? [];
            $rawStoragePrices = $_POST['storage_prices'] ?? [];

            $colors = [];
            $colorImages = [];
            $colorStock = [];

            foreach ($rawColors as $i => $colName) {
                $cName = trim($colName);
                if ($cName === '') continue;
                $colors[] = $cName;
                $colErr = null;
                $uploadedCol = handle_array_image_upload($_FILES['color_files'] ?? null, $i, 'assets/img/productNew', null, $colErr);
                if ($colErr !== null) {
                    $this->cleanupAbortedUploads($newUploads);
                    header('Location: ' . base_url('views/admin/produk/tambah-baru.php?error=' . rawurlencode($colErr)));
                    exit;
                }
                if ($uploadedCol !== '') {
                    $newUploads[] = $uploadedCol;
                }
                $img = $uploadedCol ?: (trim($rawColorImages[$i] ?? '') ?: $thumbnailImage);
                $colorImages[$cName] = $img;
                $colorStock[$cName] = 0;
            }

            if (empty($colors)) {
                $colors = ['Default'];
                $colorImages['Default'] = $thumbnailImage;
                $colorStock['Default'] = 0;
            }

            $storages = [];
            foreach ($rawStorageLabels as $i => $label) {
                $label = trim((string)$label);
                $storagePrice = max(0, (int)($rawStoragePrices[$i] ?? 0));
                if ($label === '' || $storagePrice < 1) continue;
                $storages[] = ['label' => $label, 'price' => $storagePrice];
            }
            $prices = array_column($storages, 'price');
            $price = $prices ? min($prices) : 0;
            $mainImg = $thumbnailImage ?: (reset($colorImages) ?: 'assets/img/AsetProdukBaru/iphone-16-pro-max-desert-titanium.webp');

            $specFieldMap = [
                'spec_display_size' => 'Ukuran Layar',
                'spec_display_resolution' => 'Resolusi Layar',
                'spec_chipset' => 'Chipset',
                'spec_ram' => 'RAM',
                'spec_camera_rear' => 'Kamera Belakang',
                'spec_camera_front' => 'Kamera Depan',
                'spec_battery_info' => 'Baterai',
                'spec_dimensions_weight' => 'Dimensi & Berat',
                'spec_os_version' => 'Sistem Operasi',
                'spec_connectivity' => 'Konektivitas',
                'spec_water_resistance' => 'Ketahanan Air & Debu',
            ];
            $specs = [];
            foreach ($specFieldMap as $field => $label) {
                $value = trim($_POST[$field] ?? '');
                if ($value !== '') $specs[$label] = $value;
            }
            $requiredSpecsPresent = isset($specs['Ukuran Layar'], $specs['Chipset'], $specs['Kamera Belakang']);

            if ($name !== '' && $thumbnailImage !== '' && $price > 0 && $storages && $requiredSpecsPresent) {
                $id = $generateUniqueId($name, false, $products);

                $newProduct = [
                    'id' => $id,
                    'name' => $name,
                    'cat' => $cat,
                    'condition' => 'Baru',
                    'spec' => $storages[0]['label'] . ' · ' . $colors[0],
                    'price' => $price,
                    'badge' => 'Terbaru',
                    'rating' => 5,
                    'sold' => 0,
                    'img' => $mainImg,
                    'thumbnail_image' => $mainImg,
                    'colors' => $colors,
                    'colorImages' => $colorImages,
                    'colorStock' => $colorStock,
                    'variantStock' => [],
                    'storages' => $storages,
                    'desc' => $desc ?: ($name . ' unit baru segel resmi bergaransi 1 tahun di NAFA iSTORE.'),
                    'tokopedia' => $tokopediaUrl ?: null,
                    'tokopedia_url' => $tokopediaUrl ?: null,
                    'specs' => array_merge([
                        'Kondisi' => 'Baru (BNIB / Segel Resmi)',
                        'Garansi' => 'Garansi Resmi 1 Tahun',
                        'Kelengkapan' => 'Original Sealed Box'
                    ], $specs)
                ];

                // Simpan langsung ke PostgreSQL database "PBL"
                db_create_product_baru($newProduct);
            }

            header('Location: ' . base_url('views/admin/produk/baru.php?msg=created'));
            exit;
        }

        // CREATE PRODUK SECOND
        if (($action === 'create_second' || ($action === 'create' && ($_POST['condition'] ?? '') === 'Second')) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $cat = trim($_POST['cat'] ?? 'Standard / Base Model');
            $price = (int)($_POST['price'] ?? 0);
            $storage = trim($_POST['storage'] ?? '128GB');
            $color_name = trim($_POST['color_name'] ?? '');
            $spec = trim($_POST['spec'] ?? '');
            if ($spec === '') {
                $spec = trim($storage . ($color_name !== '' ? ' · ' . $color_name : ''));
            }
            $desc = trim($_POST['desc'] ?? '');
            $tokopediaUrl = trim($_POST['tokopedia_url'] ?? '');

            $kondisi = trim($_POST['kondisi'] ?? '99%');
            $battery_health = trim($_POST['battery_health'] ?? '90%');
            $kelengkapan = trim($_POST['kelengkapan'] ?? 'Fullset Box + Cable');

            $angles = $this->uploadSecondAngleImages('views/admin/produk/tambah-second.php?error=');
            $angle_depan = $angles['values']['angle_depan'];
            $angle_belakang = $angles['values']['angle_belakang'];
            $angle_sisi = $angles['values']['angle_sisi'];
            $angle_port = $angles['values']['angle_port'];
            $angle_battery = $angles['values']['angle_battery'];
            $newSecondUploads = $angles['uploads'];

            $mainImg = $angle_depan ?: 'assets/img/AsetProdukBaru/iphone-14-blue.webp';

            $angleImages = [
                ['label' => 'Tampak Depan (Layar)', 'url' => $angle_depan ?: $mainImg],
                ['label' => 'Tampak Belakang (Bodi & Kamera)', 'url' => $angle_belakang ?: $mainImg],
                ['label' => 'Sisi Bezel & Frame', 'url' => $angle_sisi ?: $mainImg],
                ['label' => 'Port Lightning / USB-C & Speaker', 'url' => $angle_port ?: $mainImg],
                ['label' => 'Indikator Battery Health', 'url' => $angle_battery ?: $mainImg]
            ];

            if ($name !== '' && $price > 0) {
                $id = $generateUniqueId($name, true, $products);

                $newProduct = [
                    'id' => $id,
                    'name' => $name,
                    'cat' => $cat,
                    'condition' => 'Second',
                    'status' => 'tersedia',
                    'storage' => $storage,
                    'color_name' => $color_name,
                    'spec' => $spec,
                    'price' => $price,
                    'badge' => $kondisi,
                    'rating' => 4.8,
                    'sold' => 0,
                    'img' => $mainImg,
                    'thumbnail_image' => $mainImg,
                    'angleImages' => $angleImages,
                    'colors' => [$color_name ?: 'Default'],
                    'storages' => [
                        ['label' => $storage, 'price' => $price]
                    ],
                    'desc' => $desc ?: ($name . ' unit fisik second terawat lolos inspeksi 30 titik dengan garansi toko 14 hari.'),
                    'specs' => [
                        'Kapasitas' => $storage,
                        'Warna Fisik' => $color_name,
                        'Kondisi Fisik' => $kondisi,
                        'Kondisi' => $kondisi,
                        'Battery Health' => $battery_health,
                        'Kelengkapan' => $kelengkapan,
                        'Garansi' => 'Garansi toko 14 hari tukar unit'
                    ]
                ];

                // Simpan langsung ke PostgreSQL database "PBL"
                db_create_product_second([
                    'name' => $name,
                    'cat' => $cat,
                    'price' => $price,
                    'storage' => $storage,
                    'color_name' => $color_name,
                    'status' => 'tersedia',
                    'kondisi' => $kondisi,
                    'battery_health' => $battery_health,
                    'kelengkapan' => $kelengkapan,
                    'physical_notes' => $desc,
                    'img_depan' => $angle_depan ?: $mainImg,
                    'img_belakang' => $angle_belakang,
                    'img_sisi' => $angle_sisi,
                    'img_port' => $angle_port,
                    'img_battery' => $angle_battery,
                ]);
            } else {
                $this->cleanupAbortedUploads($newSecondUploads);
            }

            header('Location: ' . base_url('views/admin/produk/second.php?msg=created'));
            exit;
        }

        // UPDATE PRODUK BARU
        if (($action === 'update_baru' || ($action === 'update' && ($_POST['condition'] ?? 'Baru') === 'Baru')) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_GET['id'] ?? $_POST['id'] ?? '';
            $name = trim($_POST['name'] ?? '');
            $cat = trim($_POST['cat'] ?? '');
            $price = (int)($_POST['price'] ?? 0);
            $spec = trim($_POST['spec'] ?? '');
            $desc = trim($_POST['desc'] ?? '');
            $tokopediaUrl = trim($_POST['tokopedia_url'] ?? '');
            $newUploads = [];
            $uploadErr = null;
            $thumbnailImage = trim($_POST['thumbnail_image'] ?? '');
            $up_thumb = handle_image_upload($_FILES['thumbnail_file'] ?? null, 'assets/img/productNew', null, $uploadErr);
            if ($uploadErr !== null) {
                header('Location: ' . base_url('views/admin/produk/edit.php?id=' . rawurlencode((string)$id) . '&error=' . rawurlencode($uploadErr)));
                exit;
            }
            if ($up_thumb !== '') {
                $thumbnailImage = $up_thumb;
                $newUploads[] = $up_thumb;
            } elseif ($thumbnailImage === '' && !empty($_POST['existing_thumbnail_image'])) {
                $thumbnailImage = trim($_POST['existing_thumbnail_image']);
            }

            $storageLabels = $_POST['storage_labels'] ?? [];
            $storagePrices = $_POST['storage_prices'] ?? [];
            $specFieldMap = [
                'spec_display_size' => 'Ukuran Layar', 'spec_display_resolution' => 'Resolusi Layar',
                'spec_chipset' => 'Chipset', 'spec_ram' => 'RAM', 'spec_camera_rear' => 'Kamera Belakang',
                'spec_camera_front' => 'Kamera Depan', 'spec_battery_info' => 'Baterai',
                'spec_dimensions_weight' => 'Dimensi & Berat', 'spec_os_version' => 'Sistem Operasi',
                'spec_connectivity' => 'Konektivitas', 'spec_water_resistance' => 'Ketahanan Air & Debu',
            ];
            $technicalSpecs = [];
            foreach ($specFieldMap as $field => $label) {
                $value = trim($_POST[$field] ?? '');
                if ($value !== '') $technicalSpecs[$label] = $value;
            }

            $rawColors = $_POST['colors'] ?? null;
            $rawColorImages = $_POST['color_images'] ?? null;
            $rawExistingImages = $_POST['existing_color_images'] ?? [];
            $rawColorStocks = $_POST['color_stocks'] ?? null;
            $updatedColorImages = [];

            foreach ($products as &$p) {
                if (($p['id'] ?? '') === $id) {
                    if ($name !== '') $p['name'] = $name;
                    if ($cat !== '') $p['cat'] = $cat;
                    unset($p['series']);
                    $p['condition'] = 'Baru';
                    if ($price > 0) {
                        $p['price'] = $price;
                        if (!empty($p['storages'])) {
                            $p['storages'][0]['price'] = $price;
                        }
                    }
                    if ($spec !== '') $p['spec'] = $spec;
                    if ($desc !== '') $p['desc'] = $desc;
                    if ($thumbnailImage !== '') $p['img'] = $thumbnailImage;
                    $p['tokopedia'] = $tokopediaUrl ?: null;
                    $p['tokopedia_url'] = $tokopediaUrl ?: null;
                    if (is_array($storageLabels) && is_array($storagePrices)) {
                        $updatedStorages = [];
                        foreach ($storageLabels as $i => $label) {
                            $label = trim((string)$label);
                            $storagePrice = max(0, (int)($storagePrices[$i] ?? 0));
                            if ($label !== '' && $storagePrice > 0) $updatedStorages[] = ['label' => $label, 'price' => $storagePrice];
                        }
                        if ($updatedStorages) {
                            $p['storages'] = $updatedStorages;
                            $p['price'] = min(array_column($updatedStorages, 'price'));
                        }
                    }
                    $p['specs'] = array_merge(array_diff_key($p['specs'] ?? [], array_flip(array_values($specFieldMap))), $technicalSpecs);

                    if ($rawColors && is_array($rawColors)) {
                        $colors = [];
                        $colorImages = [];
                        $colorStock = [];
                        foreach ($rawColors as $i => $c) {
                            $cName = trim($c);
                            if ($cName === '') continue;
                            $colors[] = $cName;
                            $colErr = null;
                            $upColor = handle_array_image_upload($_FILES['color_files'] ?? null, $i, 'assets/img/productNew', null, $colErr);
                            if ($colErr !== null) {
                                $this->cleanupAbortedUploads($newUploads);
                                header('Location: ' . base_url('views/admin/produk/edit.php?id=' . rawurlencode((string)$id) . '&error=' . rawurlencode($colErr)));
                                exit;
                            }
                            if ($upColor !== '') {
                                $newUploads[] = $upColor;
                                $colorImages[$cName] = $upColor;
                            } elseif (!empty($rawExistingImages[$i])) {
                                $colorImages[$cName] = trim($rawExistingImages[$i]);
                            } elseif (!empty($rawColorImages[$i])) {
                                $colorImages[$cName] = trim($rawColorImages[$i]);
                            } else {
                                $colorImages[$cName] = $thumbnailImage ?: ($p['img'] ?? '');
                            }

                            if (isset($rawColorStocks[$i])) {
                                $colorStock[$cName] = max(0, (int)$rawColorStocks[$i]);
                            }
                        }
                        if (!empty($colors)) {
                            $p['colors'] = $colors;
                            $p['colorImages'] = $colorImages;
                            $updatedColorImages = $colorImages;
                            foreach ($colors as $colorName) {
                                if (!isset($colorStock[$colorName])) $colorStock[$colorName] = 0;
                            }
                            $p['colorStock'] = $colorStock;
                            $firstImg = reset($colorImages);
                            if ($firstImg) $p['img'] = $firstImg;
                        }
                    }
                    break;
                }
            }
            unset($p);

            // Simpan langsung ke PostgreSQL database "PBL"
            db_update_product_baru($id, [
                'name' => $name,
                'cat' => $cat,
                'thumbnail_image' => $thumbnailImage,
                'desc' => $desc,
                'tokopedia_url' => $tokopediaUrl,
                'specs' => $technicalSpecs,
                'storages' => $updatedStorages ?? [],
                'colorImages' => $updatedColorImages
            ]);

            header('Location: ' . base_url('views/admin/produk/baru.php?msg=updated'));
            exit;
        }

        // UPDATE PRODUK SECOND
        if (($action === 'update_second' || ($action === 'update' && ($_POST['condition'] ?? '') === 'Second')) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_GET['id'] ?? $_POST['id'] ?? '';
            $existingUnit = get_db_product_by_id((string)$id);
            if ($existingUnit && ($existingUnit['condition'] ?? '') === 'Second') {
                $existingUnitStatus = get_second_unit_status($existingUnit, get_orders());
                if ($existingUnitStatus === 'dipesan') {
                    header('Location: ' . base_url('views/admin/produk/detail-second.php?id=' . rawurlencode($existingUnit['id']) . '&error=unit-booked'));
                    exit;
                }
                if ($existingUnitStatus === 'terjual') {
                    header('Location: ' . base_url('views/admin/produk/detail-second.php?id=' . rawurlencode($existingUnit['id']) . '&error=unit-sold'));
                    exit;
                }
            }
            $name = trim($_POST['name'] ?? '');
            $cat = trim($_POST['cat'] ?? '');
            $price = (int)($_POST['price'] ?? 0);
            $storage = trim($_POST['storage'] ?? '');
            $color_name = trim($_POST['color_name'] ?? '');
            $spec = trim($_POST['spec'] ?? '');
            if ($spec === '' && ($storage !== '' || $color_name !== '')) {
                $spec = trim($storage . ($color_name !== '' ? ' · ' . $color_name : ''));
            }
            $desc = trim($_POST['desc'] ?? '');
            $tokopediaUrl = trim($_POST['tokopedia_url'] ?? '');

            $kondisi = trim($_POST['kondisi'] ?? '');
            $battery_health = trim($_POST['battery_health'] ?? '');
            $kelengkapan = trim($_POST['kelengkapan'] ?? '');

            $angles = $this->uploadSecondAngleImages('views/admin/produk/edit-second.php?id=' . rawurlencode((string)$id) . '&error=');
            $angle_depan = $angles['values']['angle_depan'];
            $angle_belakang = $angles['values']['angle_belakang'];
            $angle_sisi = $angles['values']['angle_sisi'];
            $angle_port = $angles['values']['angle_port'];
            $angle_battery = $angles['values']['angle_battery'];

            foreach ($products as &$p) {
                if (($p['id'] ?? '') === $id) {
                    if ($name !== '') $p['name'] = $name;
                    if ($cat !== '') $p['cat'] = $cat;
                    $p['condition'] = 'Second';
                    if ($price > 0) {
                        $p['price'] = $price;
                        if (!empty($p['storages'])) {
                            $p['storages'][0]['price'] = $price;
                        }
                    }
                    if ($storage !== '') {
                        $p['storage'] = $storage;
                        $p['storages'] = [
                            ['label' => $storage, 'price' => ($price > 0 ? $price : ($p['price'] ?? 0))]
                        ];
                        if (!isset($p['specs']) || !is_array($p['specs'])) $p['specs'] = [];
                        $p['specs']['Kapasitas'] = $storage;
                    }
                    if ($color_name !== '') {
                        $p['color_name'] = $color_name;
                        $p['colors'] = [$color_name];
                        if (!isset($p['specs']) || !is_array($p['specs'])) $p['specs'] = [];
                        $p['specs']['Warna Fisik'] = $color_name;
                    }
                    if ($spec !== '') $p['spec'] = $spec;
                    if ($desc !== '') $p['desc'] = $desc;

                    if ($angle_depan !== '') $p['img'] = $angle_depan;

                    if ($angle_depan !== '' || $angle_belakang !== '' || $angle_sisi !== '' || $angle_port !== '') {
                        $p['angleImages'] = [
                            ['label' => 'Tampak Depan (Layar)', 'url' => $angle_depan ?: ($p['img'] ?? '')],
                            ['label' => 'Tampak Belakang (Bodi & Kamera)', 'url' => $angle_belakang ?: ($p['img'] ?? '')],
                            ['label' => 'Sisi Bezel & Frame', 'url' => $angle_sisi ?: ($p['img'] ?? '')],
                            ['label' => 'Port Lightning / USB-C & Speaker', 'url' => $angle_port ?: ($p['img'] ?? '')],
                            ['label' => 'Indikator Battery Health', 'url' => $angle_battery ?: ($p['img'] ?? '')]
                        ];
                    }

                    if (!isset($p['specs']) || !is_array($p['specs'])) {
                        $p['specs'] = [];
                    }
                    if ($kondisi !== '') {
                        $p['condition_grade'] = $kondisi;
                        $p['badge'] = $kondisi;
                        $p['specs']['Kondisi Fisik'] = $kondisi;
                        $p['specs']['Kondisi'] = $kondisi;
                    }
                    if ($battery_health !== '') {
                        $p['battery_health'] = $battery_health;
                        $p['specs']['Battery Health'] = $battery_health;
                    }
                    if ($kelengkapan !== '') {
                        $p['completeness'] = $kelengkapan;
                        $p['specs']['Kelengkapan'] = $kelengkapan;
                    }

                    break;
                }
            }
            unset($p);

            // Simpan langsung ke PostgreSQL database "PBL"
            db_update_product_second($id, [
                'storage' => $storage,
                'color_name' => $color_name,
                'price' => $price,
                'kondisi' => $kondisi,
                'battery_health' => $battery_health,
                'kelengkapan' => $kelengkapan,
                'physical_notes' => $desc,
                'img_depan' => $angle_depan,
                'img_belakang' => $angle_belakang,
                'img_sisi' => $angle_sisi,
                'img_port' => $angle_port,
                'img_battery' => $angle_battery
            ]);

            header('Location: ' . base_url('views/admin/produk/second.php?msg=updated'));
            exit;
        }

        header('Location: ' . base_url('views/admin/produk/baru.php'));
        exit;
    }

    private function cleanupAbortedUploads(array $paths): void {
        $root = dirname(__DIR__);
        foreach ($paths as $relPath) {
            $rel = ltrim((string)$relPath, '/');
            if ($rel !== '' && function_exists('is_managed_upload_path') && is_managed_upload_path($rel)) {
                $full = $root . '/' . $rel;
                if (is_file($full)) {
                    @unlink($full);
                }
            }
        }
    }

    private function uploadSecondAngleImages(string $errorRedirect): array {
        $angleInputs = [
            'angle_depan'    => 'angle_depan_file',
            'angle_belakang' => 'angle_belakang_file',
            'angle_sisi'     => 'angle_sisi_file',
            'angle_port'     => 'angle_port_file',
            'angle_battery'  => 'angle_battery_file',
        ];
        $values = [];
        $newUploads = [];
        foreach ($angleInputs as $postKey => $fileKey) {
            $value = trim($_POST[$postKey] ?? '');
            $uploadErr = null;
            $uploaded = handle_image_upload($_FILES[$fileKey] ?? null, 'assets/img/productSecond', null, $uploadErr);
            if ($uploadErr !== null) {
                $this->cleanupAbortedUploads($newUploads);
                header('Location: ' . base_url($errorRedirect . rawurlencode($uploadErr)));
                exit;
            }
            if ($uploaded !== '') {
                $value = $uploaded;
                $newUploads[] = $uploaded;
            }
            $values[$postKey] = $value;
        }
        return ['values' => $values, 'uploads' => $newUploads];
    }

    /**
     * Memproses aksi CRUD varian produk (AJAX)
     */
    public function varianAction() {
        header('Content-Type: application/json; charset=utf-8');
        require_post_and_csrf(true);

        $id = trim($_POST['id'] ?? '');
        $action = trim($_POST['action'] ?? '');
        $storage = trim($_POST['storage'] ?? '');
        $color = trim($_POST['color'] ?? '');
        $image = trim($_POST['image'] ?? '');
        $uploadErr = null;
        $uploadedVariant = handle_image_upload($_FILES['variant_file'] ?? null, 'assets/img/productNew', null, $uploadErr);
        if ($uploadErr !== null) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => $uploadErr], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($uploadedVariant !== '') {
            $image = $uploadedVariant;
        }
        $price = max(0, (int)($_POST['price'] ?? 0));
        $stock = max(0, (int)($_POST['stock'] ?? 0));
        $old_storage = trim($_POST['old_storage'] ?? $storage);
        $old_color = trim($_POST['old_color'] ?? $color);
        $variant_id = max(0, (int)($_POST['variant_id'] ?? 0));

        if ($id === '' || !in_array($action, ['create', 'update', 'delete'], true) || $storage === '' || $color === '' || ($action !== 'delete' && $price < 1)) {
            $this->cleanupAbortedUploads([$uploadedVariant]);
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => 'Data varian belum lengkap atau tidak valid.']);
            exit;
        }

        $product = get_db_product_by_id($id);
        if (!$product || ($product['condition'] ?? 'Baru') !== 'Baru') {
            $this->cleanupAbortedUploads([$uploadedVariant]);
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => 'Produk tidak ditemukan.']);
            exit;
        }

        // Simpan langsung ke PostgreSQL database "PBL"
        $res = db_update_variant($id, $action, $storage, $color, $price, $stock, $image, $old_storage, $old_color, $variant_id);
        if (empty($res['ok'])) {
            $this->cleanupAbortedUploads([$uploadedVariant]);
            http_response_code(422);
        }

        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Memproses update stok cepat (AJAX)
     */
    public function updateStok() {
        header('Content-Type: application/json; charset=utf-8');
        require_post_and_csrf(true);

        $id = trim($_POST['id'] ?? '');
        $color = trim($_POST['color'] ?? '');
        $storage = trim($_POST['storage'] ?? '');
        $stock = isset($_POST['stock']) ? max(0, (int)$_POST['stock']) : null;

        if ($id === '' || $color === '' || $stock === null || ($storage !== '' && preg_match('/^.{1,20}$/u', $storage) !== 1)) {
            echo json_encode(['ok' => false, 'msg' => 'Parameter tidak lengkap.']);
            exit;
        }

        $product = get_db_product_by_id($id);
        if (!$product) {
            echo json_encode(['ok' => false, 'msg' => 'Produk tidak ditemukan.']);
            exit;
        }

        // Update langsung ke PostgreSQL database "PBL"
        $ok = db_update_stock($id, $color, $storage, (int)$stock);

        echo json_encode(['ok' => $ok, 'msg' => $ok ? 'Stok berhasil diperbarui.' : 'Gagal memperbarui stok di database.']);
        exit;
    }

    /**
     * Memproses penghapusan produk
     */
    public function hapus() {
        require_post_and_csrf(false);
        $id = trim($_POST['id'] ?? $_GET['id'] ?? '');
        $product = get_db_product_by_id($id);
        $isSecond = false;
        if ($product) {
            $isSecond = (($product['condition'] ?? '') === 'Second');
            if ($isSecond && get_second_unit_status($product, get_orders()) === 'dipesan') {
                header('Location: ' . base_url('views/admin/produk/detail-second.php?id=' . rawurlencode($product['id']) . '&error=unit-booked'));
                exit;
            }
        }

        if ($id === '') {
            $fallback = $isSecond ? base_url('views/admin/produk/second.php') : base_url('views/admin/produk/baru.php');
            header('Location: ' . $fallback);
            exit;
        }

        // Hapus dari PostgreSQL database "PBL" dengan validasi ketat ON DELETE RESTRICT
        $delRes = db_delete_product_detailed($id);
        if (empty($delRes['ok'])) {
            if ($isSecond && ($delRes['reason'] ?? '') === 'active_order' && $product) {
                header('Location: ' . base_url('views/admin/produk/detail-second.php?id=' . rawurlencode($product['id']) . '&error=unit-booked'));
                exit;
            }
            $errTarget = $isSecond
                ? base_url('views/admin/produk/second.php?error=' . urlencode($delRes['message'] ?? 'Gagal menghapus unit second.'))
                : base_url('views/admin/produk/baru.php?error=' . urlencode($delRes['message'] ?? 'Gagal menghapus model produk.'));
            header('Location: ' . $errTarget);
            exit;
        }

        $target = $isSecond ? base_url('views/admin/produk/second.php?msg=deleted') : base_url('views/admin/produk/baru.php?msg=deleted');
        header('Location: ' . $target);
        exit;
    }

    /**
     * Toggle visibilitas tampil/sembunyi unit second di katalog publik
     */
    public function toggleDisplaySecond() {
        require_post_and_csrf(false);
        $id = trim($_POST['id'] ?? '');
        $isDisplayed = (($_POST['is_displayed'] ?? '1') === '1');
        $product = get_db_product_by_id($id);

        if (!$product || ($product['condition'] ?? '') !== 'Second') {
            header('Location: ' . base_url('views/admin/produk/second.php?error=not-found'));
            exit;
        }

        if (get_second_unit_status($product, get_orders()) === 'terjual') {
            header('Location: ' . base_url('views/admin/produk/detail-second.php?id=' . rawurlencode($product['id']) . '&error=unit-sold'));
            exit;
        }

        db_toggle_used_display($id, $isDisplayed);
        header('Location: ' . base_url('views/admin/produk/detail-second.php?id=' . rawurlencode($product['id']) . '&msg=display_updated'));
        exit;
    }
}

// Router terpusat dengan pemisahan API publik & endpoint mutasi admin terproteksi
$publicGetProducts = static function (): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => true, 'data' => get_public_db_products()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
};
$publicGetProduct = static function (): void {
    header('Content-Type: application/json; charset=utf-8');
    $reqId = trim((string)($_GET['id'] ?? ''));
    $publicProducts = get_public_db_products();
    $p = $reqId === ''
        ? (!empty($publicProducts) ? $publicProducts[0] : null)
        : find_public_product_by_id($reqId, $publicProducts);
    echo json_encode(['success' => (bool)$p, 'data' => $p], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
};

dispatch_controller_routes(ProductController::class, __FILE__, [
    'get_products'          => ['callable' => $publicGetProducts, 'auth' => false, 'json' => true],
    'api_products'          => ['callable' => $publicGetProducts, 'auth' => false, 'json' => true],
    'get_product'           => ['callable' => $publicGetProduct, 'auth' => false, 'json' => true],
    'index'                 => ['handler' => 'index'],
    'baru'                  => ['handler' => 'baru'],
    'second'                => ['handler' => 'second'],
    'second_terjual'        => ['handler' => 'secondTerjual'],
    'create_baru'           => ['handler' => 'proses', 'post' => true, 'csrf' => true, 'json' => false],
    'create_second'         => ['handler' => 'proses', 'post' => true, 'csrf' => true, 'json' => false],
    'update_baru'           => ['handler' => 'proses', 'post' => true, 'csrf' => true, 'json' => false],
    'update_second'         => ['handler' => 'proses', 'post' => true, 'csrf' => true, 'json' => false],
    'proses'                => ['handler' => 'proses', 'post' => true, 'csrf' => true, 'json' => false],
    'hapus'                 => ['handler' => 'hapus', 'post' => true, 'csrf' => true, 'json' => false],
    'delete'                => ['handler' => 'hapus', 'post' => true, 'csrf' => true, 'json' => false],
    'update_stok'           => ['handler' => 'updateStok', 'post' => true, 'csrf' => true, 'json' => true],
    'varian_action'         => ['handler' => 'varianAction', 'post' => true, 'csrf' => true, 'json' => true],
    'toggle_display_second' => ['handler' => 'toggleDisplaySecond', 'post' => true, 'csrf' => true, 'json' => false],
], 'index', ['auth' => ['super_admin', 'admin']]);

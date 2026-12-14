<?php
/**
 * NAFA iSTORE — Kumpulan Fungsi Pembantu (Helpers)
 * PBL SMT3 SIB Polinema
 */

require_once dirname(__DIR__, 2) . '/config/app.php';

/**
 * Mengembalikan URL dasar dengan path opsional
 */
function base_url($path = '') {
    return BASE_URL . ltrim($path, '/');
}

/**
 * Mengembalikan path aset publik (css, js, img)
 */
function asset($path = '') {
    $clean = ltrim((string)$path, '/');
    $url = BASE_URL . 'assets/' . $clean;
    if ($clean !== '' && preg_match('/\.(css|js)$/i', $clean)) {
        $fullPath = dirname(__DIR__, 2) . '/assets/' . $clean;
        if (file_exists($fullPath)) {
            $url .= '?v=' . filemtime($fullPath);
        }
    }
    return $url;
}

/**
 * Sama seperti asset(), tapi menyertakan nomor versi (?v=)
 * supaya cache browser otomatis kadaluarsa saat versi naik.
 */
function asset_v($path = '') {
    $fullPath = dirname(__DIR__, 2) . '/assets/' . ltrim($path, '/');
    $ver = file_exists($fullPath) ? filemtime($fullPath) : APP_ASSET_VER;
    return asset($path) . '?v=' . $ver;
}

/**
 * Format angka ke mata uang Rupiah
 */
function format_rupiah($nominal) {
    return 'Rp ' . number_format((float)$nominal, 0, ',', '.');
}

/**
 * Format angka Rupiah ringkas (Jt / M)
 */
function format_rupiah_short($nominal) {
    $amount = (float)$nominal;
    if ($amount >= 1000000000) {
        return 'Rp ' . number_format($amount / 1000000000, 1, ',', '.') . ' M';
    }
    if ($amount >= 1000000) {
        return 'Rp ' . number_format($amount / 1000000, 1, ',', '.') . ' Jt';
    }
    if ($amount >= 1000) {
        return 'Rp ' . number_format($amount / 1000, 0, ',', '.') . ' Rb';
    }
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Format tanggal ke bahasa Indonesia (opsional dengan nama hari)
 * Contoh: "Selasa, 27 Oktober 2026" atau "27 Oktober 2026"
 */
function format_date_indonesia($dateStr, $with_day = true, $short_month = false) {
    if (empty($dateStr) || $dateStr === '—') {
        return '—';
    }
    $timestamp = is_numeric($dateStr) ? (int)$dateStr : strtotime($dateStr);
    if (!$timestamp) {
        return $dateStr;
    }

    $days = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];

    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    $monthsShort = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];

    $dayNameEn = date('l', $timestamp);
    $dayNameId = $days[$dayNameEn] ?? $dayNameEn;
    $dayNumber = date('j', $timestamp);
    $monthNumber = (int)date('n', $timestamp);
    $monthNameId = $short_month ? ($monthsShort[$monthNumber] ?? '') : ($months[$monthNumber] ?? '');
    $year = date('Y', $timestamp);

    if ($with_day) {
        return "{$dayNameId}, {$dayNumber} {$monthNameId} {$year}";
    }

    return "{$dayNumber} {$monthNameId} {$year}";
}

/**
 * Cek apakah halaman aktif untuk styling navigasi
 */
function is_active($targetPage, $currentPage, $activeClass = 'font-semibold text-ink', $inactiveClass = 'transition hover:text-ink') {
    return ($targetPage === $currentPage) ? $activeClass : $inactiveClass;
}

/**
 * Sanitasi string masukan form untuk mencegah XSS
 */
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim((string)$input), ENT_QUOTES, 'UTF-8');
}

defined('MAX_IMAGE_UPLOAD_BYTES') || define('MAX_IMAGE_UPLOAD_BYTES', 2 * 1024 * 1024);

/**
 * Daftar folder upload gambar yang dikelola oleh CRUD aplikasi.
 */
function get_managed_upload_subdirs(): array {
    return [
        'assets/img/productNew',
        'assets/img/productSecond',
        'assets/img/blog',
    ];
}

/**
 * Cek apakah path relatif termasuk file upload CRUD yang aman untuk dibersihkan.
 */
function is_managed_upload_path(?string $relPath): bool {
    $raw = trim((string)$relPath);
    if ($raw === '' || str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, '//')) {
        return false;
    }

    $normalized = ltrim(str_replace('\\', '/', $raw), '/');
    if (str_contains($normalized, '..') || str_contains($normalized, "\0")) {
        return false;
    }

    foreach (get_managed_upload_subdirs() as $dir) {
        if (str_starts_with($normalized, $dir . '/')) {
            return true;
        }
    }
    return false;
}

/**
 * Menghapus file fisik gambar upload lama apabila tidak lagi direferensikan oleh tabel mana pun.
 */
function delete_unused_uploaded_image(?PDO $pdo, ?string $relPath): bool {
    if (!is_managed_upload_path($relPath)) {
        return false;
    }

    $normalized = ltrim(str_replace('\\', '/', trim((string)$relPath)), '/');
    $webRoot = defined('APP_ROOT') ? APP_ROOT : realpath(dirname(__DIR__, 2));
    $targetFile = $webRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);

    $realFile = realpath($targetFile);
    if ($realFile === false || !is_file($realFile)) {
        return false;
    }

    // Pastikan realpath file benar-benar berada di dalam salah satu direktori upload yang diizinkan
    $insideManagedDir = false;
    foreach (get_managed_upload_subdirs() as $dir) {
        $dirPath = realpath($webRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $dir));
        if ($dirPath !== false && str_starts_with($realFile, $dirPath . DIRECTORY_SEPARATOR)) {
            $insideManagedDir = true;
            break;
        }
    }
    if (!$insideManagedDir) {
        return false;
    }

    // Jangan hapus jika masih ada baris database yang memakai path file ini
    if ($pdo instanceof PDO) {
        try {
            $candidates = [$normalized, '/' . $normalized];
            $stmtRef = $pdo->prepare("
                SELECT (
                    (SELECT COUNT(*) FROM products WHERE thumbnail_image IN (?, ?)) +
                    (SELECT COUNT(*) FROM product_variants WHERE variant_image IN (?, ?)) +
                    (SELECT COUNT(*) FROM used_products WHERE img_depan IN (?, ?) OR img_belakang IN (?, ?) OR img_sisi IN (?, ?) OR img_port IN (?, ?) OR img_battery IN (?, ?)) +
                    (SELECT COUNT(*) FROM blog_posts WHERE cover_image IN (?, ?))
                ) AS total_refs
            ");
            $params = array_merge(
                $candidates,
                $candidates,
                $candidates, $candidates, $candidates, $candidates, $candidates,
                $candidates
            );
            $stmtRef->execute($params);
            if ((int)$stmtRef->fetchColumn() > 0) {
                return false;
            }
        } catch (\Throwable $e) {
            return false;
        }
    }

    return @unlink($realFile);
}

/**
 * Helper untuk upload file gambar produk/blog secara aman & seragam (validasi ukuran, ekstensi, MIME finfo, & header gambar)
 * @param array|null $fileArray $_FILES['key']
 * @param string $targetSubdir Folder tujuan relatif dari web root
 * @param string|null $fallbackPath Path gambar default / lama jika tidak ada file baru diunggah
 * @param string|null $errorMsg Output parameter pesan error bila file yg dipilih tidak valid
 * @return string Path relatif untuk disimpan ke Database (cth: 'assets/img/productNew/nama-file.webp')
 */
function handle_image_upload($fileArray, $targetSubdir = 'assets/img/productNew', $fallbackPath = null, ?string &$errorMsg = null) {
    $errorMsg = null;

    // Lindungi folder asset tetap agar tidak pernah dipakai untuk upload CRUD
    $normalizedSubdir = trim(str_replace('\\', '/', $targetSubdir), '/');
    if ($normalizedSubdir === 'assets/img/AsetProdukBaru' || !in_array($normalizedSubdir, get_managed_upload_subdirs(), true)) {
        $normalizedSubdir = 'assets/img/productNew';
    }
    $targetSubdir = $normalizedSubdir;

    if (empty($fileArray) || !is_array($fileArray)) {
        return $fallbackPath ?: '';
    }

    $uploadError = $fileArray['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($uploadError === UPLOAD_ERR_NO_FILE) {
        return $fallbackPath ?: '';
    }

    if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
        $errorMsg = 'Ukuran file gambar melebihi batas maksimal 2 MB.';
        return $fallbackPath ?: '';
    }

    if ($uploadError !== UPLOAD_ERR_OK) {
        $errorMsg = 'Gagal mengunggah file gambar (kode error: ' . (int)$uploadError . ').';
        return $fallbackPath ?: '';
    }

    $tmpPath = $fileArray['tmp_name'] ?? '';
    $originalName = $fileArray['name'] ?? '';
    $fileSize = (int)($fileArray['size'] ?? 0);

    if (empty($tmpPath) || !is_uploaded_file($tmpPath)) {
        $errorMsg = 'Sumber file upload tidak valid.';
        return $fallbackPath ?: '';
    }

    if ($fileSize <= 0 || $fileSize > MAX_IMAGE_UPLOAD_BYTES) {
        $errorMsg = 'Ukuran file gambar maksimal 2 MB.';
        return $fallbackPath ?: '';
    }

    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'avif'];
    if (!in_array($ext, $allowedExts, true)) {
        $errorMsg = 'Format file harus JPG, JPEG, PNG, WEBP, atau AVIF.';
        return $fallbackPath ?: '';
    }

    // Validasi MIME type sesungguhnya via finfo (jika tersedia)
    $allowedMimeMap = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
        'avif' => ['image/avif'],
    ];

    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo ? @finfo_file($finfo, $tmpPath) : false;
        if ($finfo) @finfo_close($finfo);
        if (!$detectedMime || !in_array($detectedMime, $allowedMimeMap[$ext] ?? [], true)) {
            $errorMsg = 'Isi file bukan gambar ' . strtoupper($ext) . ' yang valid.';
            return $fallbackPath ?: '';
        }
    }

    // Validasi struktur header piksel gambar dengan getimagesize()
    $imgInfo = @getimagesize($tmpPath);
    $expectedImgTypes = [
        'jpg'  => [IMAGETYPE_JPEG],
        'jpeg' => [IMAGETYPE_JPEG],
        'png'  => [IMAGETYPE_PNG],
        'webp' => [IMAGETYPE_WEBP],
        'avif' => defined('IMAGETYPE_AVIF') ? [IMAGETYPE_AVIF] : [],
    ];
    if ($ext !== 'avif' || defined('IMAGETYPE_AVIF')) {
        if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1]) || !in_array($imgInfo[2] ?? 0, $expectedImgTypes[$ext] ?? [], true)) {
            $errorMsg = 'File yang diunggah rusak atau bukan gambar yang sah.';
            return $fallbackPath ?: '';
        }
    }

    $baseName = pathinfo($originalName, PATHINFO_FILENAME);
    $cleanSlug = strtolower(trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $baseName), '-'));
    if ($cleanSlug === '') $cleanSlug = 'unit';

    $webRoot = defined('APP_ROOT') ? APP_ROOT : realpath(dirname(__DIR__, 2));
    $targetDir = $webRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $targetSubdir);
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0755, true);
    }

    $uniqueName = $cleanSlug . '-' . time() . '-' . mt_rand(100, 999) . '.' . $ext;
    $destPath = $targetDir . DIRECTORY_SEPARATOR . $uniqueName;

    if (@move_uploaded_file($tmpPath, $destPath)) {
        return trim($targetSubdir, '/\\') . '/' . $uniqueName;
    }

    $errorMsg = 'Gagal menyimpan file gambar ke direktori tujuan.';
    return $fallbackPath ?: '';
}

/**
 * Helper untuk upload file gambar dari input array (e.g. $_FILES['colors_files'])
 */
function handle_array_image_upload($fileArray, $index, $targetSubdir = 'assets/img/productNew', $fallbackPath = null, ?string &$errorMsg = null) {
    $errorMsg = null;
    if (empty($fileArray) || !is_array($fileArray) || !isset($fileArray['name'][$index])) {
        return $fallbackPath ?: '';
    }

    $single = [
        'name' => $fileArray['name'][$index] ?? '',
        'type' => $fileArray['type'][$index] ?? '',
        'tmp_name' => $fileArray['tmp_name'][$index] ?? '',
        'error' => $fileArray['error'][$index] ?? UPLOAD_ERR_NO_FILE,
        'size' => $fileArray['size'][$index] ?? 0,
    ];

    return handle_image_upload($single, $targetSubdir, $fallbackPath, $errorMsg);
}

/**
 * Memetakan kategori produk menjadi tipe model seragam untuk filter & form admin
 * (Pro Max Model, Pro Model, Plus Model, Standard / Base Model, SE Series)
 */
function get_model_category_type(array $product): string {
    $rawCat = trim((string)($product['cat'] ?? ''));
    $map = [
        'Pro Max Model' => 'Pro Max Model',
        'Pro Max' => 'Pro Max Model',
        'Pro Model' => 'Pro Model',
        'Pro' => 'Pro Model',
        'Plus Model' => 'Plus Model',
        'Plus' => 'Plus Model',
        'SE Series' => 'SE Series',
        'SE' => 'SE Series',
        'Standard / Base Model' => 'Standard / Base Model',
        'Standard' => 'Standard / Base Model',
        'Standar' => 'Standard / Base Model',
    ];
    if (isset($map[$rawCat])) {
        return $map[$rawCat];
    }

    $name = strtolower(trim((string)($product['name'] ?? '')));
    if (str_contains($name, 'pro max') || str_contains($name, 'xs max')) return 'Pro Max Model';
    if (str_contains($name, 'pro')) return 'Pro Model';
    if (str_contains($name, 'plus')) return 'Plus Model';
    if (preg_match('/\bse\b/', $name)) return 'SE Series';
    return 'Standard / Base Model';
}

/**
 * Mengambil atau membuat CSRF token acak per sesi
 */
function csrf_token(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Menghasilkan input hidden CSRF token untuk form HTML POST
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '" />';
}

/**
 * Memverifikasi CSRF token dari body POST atau header X-CSRF-Token
 */
function verify_csrf_token(?string $token = null): bool {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '') {
        return false;
    }
    $submitted = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (!is_string($submitted) || $submitted === '') {
        return false;
    }
    return hash_equals($sessionToken, $submitted);
}

/**
 * Menegakkan metode HTTP POST dan validasi CSRF token pada endpoint mutasi
 */
function require_post_and_csrf(bool $forceJson = false): void {
    $isAjax = $forceJson
        || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
        || (($_POST['format'] ?? $_GET['format'] ?? '') === 'json');

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => false,
                'success' => false,
                'msg' => 'Metode request tidak diizinkan (wajib POST).',
                'message' => 'Metode request tidak diizinkan (wajib POST).',
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo 'Metode request tidak diizinkan. Aksi perubahan data wajib dikirim melalui metode HTTP POST.';
        }
        exit;
    }

    if (!verify_csrf_token()) {
        http_response_code(403);
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => false,
                'success' => false,
                'msg' => 'Token keamanan (CSRF) tidak valid atau sesi kedaluwarsa. Muat ulang halaman.',
                'message' => 'Token keamanan (CSRF) tidak valid atau sesi kedaluwarsa. Muat ulang halaman.',
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo 'Token keamanan (CSRF) tidak valid atau sesi kedaluwarsa. Silakan kembali dan muat ulang halaman.';
        }
        exit;
    }
}

/**
 * Meng-encode data PHP menjadi JSON aman untuk disisipkan langsung ke tag script HTML
 */
function json_for_js($data): string {
    return (string)json_encode(
        $data,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );
}

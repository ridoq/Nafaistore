<?php
/**
 * NAFA iSTORE — Kumpulan Fungsi Pembantu (Helpers)
 * PBL SMT3 SIB Polinema
 */

require_once dirname(__DIR__, 2) . '/config/app.php';

/**
 * Cek apakah string sudah berupa URL penuh (http/https/protocol-relative/data URI).
 */
function is_external_media_url(string $path): bool {
    return preg_match('#^(https?://|//|data:)#i', trim($path)) === 1;
}

/**
 * Mengembalikan URL dasar dengan path opsional (URL eksternal dikembalikan langsung).
 */
function base_url($path = '') {
    $raw = trim((string)$path);
    if ($raw !== '' && is_external_media_url($raw)) {
        return $raw;
    }
    return BASE_URL . ltrim((string)$path, '/');
}

/**
 * Mengembalikan path aset publik (css, js, img) atau URL CDN eksternal apa adanya.
 */
function asset($path = '') {
    $raw = trim((string)$path);
    if ($raw !== '' && is_external_media_url($raw)) {
        return $raw;
    }
    $clean = ltrim($raw, '/');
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
    $raw = trim((string)$path);
    if ($raw !== '' && is_external_media_url($raw)) {
        return $raw;
    }
    $resolved = asset($path);
    if (str_contains($resolved, '?v=')) {
        return $resolved;
    }
    $fullPath = dirname(__DIR__, 2) . '/assets/' . ltrim((string)$path, '/');
    $ver = file_exists($fullPath) ? filemtime($fullPath) : APP_ASSET_VER;
    return $resolved . '?v=' . $ver;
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
 * Ambil token Vercel Blob dari environment jika aplikasi berjalan di cloud Vercel.
 */
function get_vercel_blob_token(): string {
    if (function_exists('env')) {
        return trim((string)env('BLOB_READ_WRITE_TOKEN', ''));
    }
    return trim((string)($_ENV['BLOB_READ_WRITE_TOKEN'] ?? getenv('BLOB_READ_WRITE_TOKEN') ?: ''));
}

/**
 * Cek apakah URL berasal dari Vercel Blob CDN publik.
 */
function is_vercel_blob_url(?string $url): bool {
    return preg_match('#^https://[a-z0-9.-]+\.public\.blob\.vercel-storage\.com/#i', trim((string)$url)) === 1;
}

/**
 * Hitung berapa baris database yang masih mereferensikan path atau URL gambar ini.
 */
function count_uploaded_image_references(PDO $pdo, array $candidates): int {
    $candidates = array_values(array_unique(array_filter(array_map('strval', $candidates), static fn($v) => $v !== '')));
    if (empty($candidates)) {
        return 0;
    }

    $in = implode(',', array_fill(0, count($candidates), '?'));
    $stmtRef = $pdo->prepare("
        SELECT (
            (SELECT COUNT(*) FROM products WHERE thumbnail_image IN ({$in})) +
            (SELECT COUNT(*) FROM product_variants WHERE variant_image IN ({$in})) +
            (SELECT COUNT(*) FROM used_products WHERE img_depan IN ({$in}) OR img_belakang IN ({$in}) OR img_sisi IN ({$in}) OR img_port IN ({$in}) OR img_battery IN ({$in})) +
            (SELECT COUNT(*) FROM blog_posts WHERE cover_image IN ({$in}))
        ) AS total_refs
    ");
    $params = array_merge(
        $candidates,
        $candidates,
        $candidates, $candidates, $candidates, $candidates, $candidates,
        $candidates
    );
    $stmtRef->execute($params);
    return (int)$stmtRef->fetchColumn();
}

/**
 * Upload binary file ke Vercel Blob Storage melalui REST API (PUT https://blob.vercel-storage.com/...).
 */
function upload_file_to_vercel_blob(string $tmpPath, string $pathname, string $mimeType, string $token, ?string &$errorMsg = null): ?string {
    $binary = @file_get_contents($tmpPath);
    if ($binary === false || $binary === '') {
        $errorMsg = 'Gagal membaca file upload sementara.';
        return null;
    }

    $encodedPath = implode('/', array_map('rawurlencode', array_filter(explode('/', ltrim($pathname, '/')), static fn($s) => $s !== '')));
    $endpoint = 'https://blob.vercel-storage.com/' . $encodedPath;
    $headers = [
        'Authorization: Bearer ' . $token,
        'x-api-version: 7',
        'x-content-type: ' . $mimeType,
        'x-add-random-suffix: 0',
        'Content-Type: ' . $mimeType,
    ];

    $statusCode = 0;
    $respBody = '';

    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => 'PUT',
            CURLOPT_POSTFIELDS     => $binary,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 25,
        ]);
        $raw = curl_exec($ch);
        $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $respBody = is_string($raw) ? $raw : '';
        curl_close($ch);
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method'        => 'PUT',
                'header'        => implode("\r\n", $headers),
                'content'       => $binary,
                'timeout'       => 25,
                'ignore_errors' => true,
            ],
        ]);
        $raw = @file_get_contents($endpoint, false, $ctx);
        $respBody = is_string($raw) ? $raw : '';
        if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $statusCode = (int)$m[1];
        }
    }

    $decoded = json_decode($respBody, true);
    if ($statusCode >= 200 && $statusCode < 300 && is_array($decoded) && !empty($decoded['url'])) {
        return (string)$decoded['url'];
    }

    $apiErr = is_array($decoded) ? ($decoded['error']['message'] ?? $decoded['message'] ?? '') : '';
    $errorMsg = 'Gagal mengunggah gambar ke Vercel Blob' . ($apiErr !== '' ? ': ' . $apiErr : '.');
    return null;
}

/**
 * Hapus URL file dari Vercel Blob Storage melalui REST API.
 */
function delete_from_vercel_blob(string $blobUrl, string $token): bool {
    $payload = json_encode(['urls' => [$blobUrl]], JSON_UNESCAPED_SLASHES);
    if ($payload === false) {
        return false;
    }

    $headers = [
        'Authorization: Bearer ' . $token,
        'x-api-version: 7',
        'Content-Type: application/json',
    ];
    $endpoint = 'https://blob.vercel-storage.com/delete';
    $statusCode = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
        ]);
        curl_exec($ch);
        $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => implode("\r\n", $headers),
                'content'       => $payload,
                'timeout'       => 15,
                'ignore_errors' => true,
            ],
        ]);
        @file_get_contents($endpoint, false, $ctx);
        if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $statusCode = (int)$m[1];
        }
    }

    return $statusCode >= 200 && $statusCode < 300;
}

/**
 * Menghapus file fisik gambar upload lama (lokal atau Vercel Blob) apabila tidak lagi direferensikan DB.
 */
function delete_unused_uploaded_image(?PDO $pdo, ?string $relPath): bool {
    $raw = trim((string)$relPath);
    if ($raw === '') {
        return false;
    }

    if (is_vercel_blob_url($raw)) {
        $blobToken = get_vercel_blob_token();
        if ($blobToken === '') {
            return false;
        }
        if ($pdo instanceof PDO) {
            try {
                if (count_uploaded_image_references($pdo, [$raw]) > 0) {
                    return false;
                }
            } catch (\Throwable $e) {
                return false;
            }
        }
        return delete_from_vercel_blob($raw, $blobToken);
    }

    if (!is_managed_upload_path($raw)) {
        return false;
    }

    $normalized = ltrim(str_replace('\\', '/', $raw), '/');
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
            if (count_uploaded_image_references($pdo, [$normalized, '/' . $normalized]) > 0) {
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

    $uniqueName = $cleanSlug . '-' . time() . '-' . mt_rand(100, 999) . '.' . $ext;
    $relTargetPath = trim($targetSubdir, '/\\') . '/' . $uniqueName;

    // Jika BLOB_READ_WRITE_TOKEN tersedia (Vercel Blob), simpan gambar secara permanen di cloud
    $blobToken = get_vercel_blob_token();
    if ($blobToken !== '') {
        $detectedContentType = $allowedMimeMap[$ext][0] ?? 'application/octet-stream';
        $blobUrl = upload_file_to_vercel_blob($tmpPath, $relTargetPath, $detectedContentType, $blobToken, $errorMsg);
        if ($blobUrl !== null) {
            return $blobUrl;
        }
        return $fallbackPath ?: '';
    }

    $webRoot = defined('APP_ROOT') ? APP_ROOT : realpath(dirname(__DIR__, 2));
    $targetDir = $webRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $targetSubdir);
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0755, true);
    }

    $destPath = $targetDir . DIRECTORY_SEPARATOR . $uniqueName;

    if (@move_uploaded_file($tmpPath, $destPath)) {
        return $relTargetPath;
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
    $isAjax = is_json_request($forceJson);

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        $msg = $isAjax
            ? 'Metode request tidak diizinkan (wajib POST).'
            : 'Metode request tidak diizinkan. Aksi perubahan data wajib dikirim melalui metode HTTP POST.';
        send_middleware_error(405, $msg, $isAjax);
    }

    if (!verify_csrf_token()) {
        $msg = $isAjax
            ? 'Token keamanan (CSRF) tidak valid atau sesi kedaluwarsa. Muat ulang halaman.'
            : 'Token keamanan (CSRF) tidak valid atau sesi kedaluwarsa. Silakan kembali dan muat ulang halaman.';
        send_middleware_error(403, $msg, $isAjax);
    }
}

/**
 * Daftar slot jam pickup resmi gerai (sumber tunggal frontend & validasi backend)
 */
function get_allowed_pickup_slots(): array {
    return [
        '10:00 – 11:00',
        '11:00 – 12:00',
        '13:00 – 14:00',
        '14:00 – 15:00',
        '15:00 – 16:00',
        '16:00 – 17:00',
        '19:00 – 20:00',
    ];
}

/**
 * Menormalkan input sesi jam pickup dan mencocokkannya dengan whitelist gerai resmi
 */
function normalize_pickup_slot(string $rawTime): ?string {
    $normalized = preg_replace('/\s*[-–—]\s*/u', ' – ', trim($rawTime));
    if (!is_string($normalized) || $normalized === '') {
        return null;
    }
    $allowed = get_allowed_pickup_slots();
    return in_array($normalized, $allowed, true) ? $normalized : null;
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

require_once __DIR__ . '/request-middleware.php';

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

/**
 * Helper untuk upload file gambar produk secara aman & seragam
 * @param array $fileArray $_FILES['key']
 * @param string $targetSubdir Folder tujuan relatif dari web root
 * @param string|null $fallbackPath Path gambar default / lama jika tidak ada file baru diunggah
 * @return string Path relatif untuk disimpan ke JSON / Database (cth: 'assets/img/productNew/nama-file.webp')
 */
function handle_image_upload($fileArray, $targetSubdir = 'assets/img/productNew', $fallbackPath = null) {
    // Lindungi folder asset tetap agar tidak pernah dipakai untuk upload CRUD
    $normalizedSubdir = trim(str_replace('\\', '/', $targetSubdir), '/');
    if ($normalizedSubdir === 'assets/img/AsetProdukBaru') {
        $normalizedSubdir = 'assets/img/productNew';
    }
    $targetSubdir = $normalizedSubdir;

    if (empty($fileArray) || !is_array($fileArray) || ($fileArray['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return $fallbackPath ?: '';
    }

    $tmpPath = $fileArray['tmp_name'] ?? '';
    $originalName = $fileArray['name'] ?? '';
    if (empty($tmpPath) || !is_uploaded_file($tmpPath)) {
        return $fallbackPath ?: '';
    }

    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'avif'];
    if (!in_array($ext, $allowedExts, true)) {
        return $fallbackPath ?: '';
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

    return $fallbackPath ?: '';
}

/**
 * Helper untuk upload file gambar dari input array (e.g. $_FILES['colors_files'])
 */
function handle_array_image_upload($fileArray, $index, $targetSubdir = 'assets/img/productNew', $fallbackPath = null) {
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

    return handle_image_upload($single, $targetSubdir, $fallbackPath);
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

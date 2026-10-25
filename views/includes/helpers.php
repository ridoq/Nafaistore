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
    return BASE_URL . 'assets/' . ltrim($path, '/');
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


<?php
/**
 * NAFA iSTORE — Model Data Daftar Hitam Tamu (Blacklist Guest)
 * PBL SMT3 SIB Polinema
 * 
 * Terhubung langsung dengan tabel `customers` di PostgreSQL database "PBL".
 */

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

// Pure PostgreSQL Database Model — No JSON file dependency

/**
 * Normalisasi nomor telepon untuk perbandingan akurat
 */
function normalize_phone(?string $phone): string
{
    if (empty($phone)) return '';
    $clean = preg_replace('/[^0-9]/', '', $phone);
    if (str_starts_with($clean, '62')) {
        $clean = '0' . substr($clean, 2);
    }
    return $clean;
}

/**
 * Normalisasi email
 */
function normalize_email(?string $email): string
{
    return strtolower(trim((string)$email));
}

/**
 * Mengambil semua data daftar hitam dari PostgreSQL tabel `customers`
 */
function get_blacklist(): array
{
    $pdo = getDB();
    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->query("
                SELECT id, nama_lengkap AS name, no_whatsapp AS phone, email, alasan_blacklist AS reason, created_at 
                FROM customers 
                WHERE is_blacklisted = TRUE 
                ORDER BY id DESC
            ");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                return array_map(static function($r) {
                    return [
                        'id' => 'BLK-' . $r['id'],
                        'customer_id' => (int)$r['id'],
                        'name' => $r['name'],
                        'phone' => $r['phone'],
                        'email' => $r['email'] ?? '',
                        'reason' => $r['reason'] ?? 'Dibatalkan sepihak / bermasalah',
                        'created_at' => $r['created_at'] ?? date('Y-m-d H:i:s'),
                        'order_code' => '—',
                        'created_by' => 'Admin NAFA iSTORE'
                    ];
                }, $rows);
            }
        } catch (\Throwable $e) {}
    }

    return [];
}

/**
 * Cek apakah nomor telepon atau email masuk dalam daftar hitam
 */
function is_blacklisted(?string $phone, ?string $email = null): bool
{
    $list = get_blacklist();
    $normPhone = normalize_phone($phone);
    $normEmail = normalize_email($email);

    foreach ($list as $item) {
        $itemPhone = normalize_phone($item['phone'] ?? '');
        $itemEmail = normalize_email($item['email'] ?? '');

        if (!empty($normPhone) && !empty($itemPhone) && $normPhone === $itemPhone) {
            return true;
        }
        if (!empty($normEmail) && !empty($itemEmail) && $normEmail === $itemEmail) {
            return true;
        }
    }
    return false;
}

/**
 * Mencari satu entri blacklist berdasarkan ID atau telepon/email
 */
function find_blacklist_entry(string $query): ?array
{
    $list = get_blacklist();
    $normQuery = normalize_phone($query);
    $normEmail = normalize_email($query);

    foreach ($list as $item) {
        if (strcasecmp($item['id'] ?? '', $query) === 0) {
            return $item;
        }
        $itemPhone = normalize_phone($item['phone'] ?? '');
        if (!empty($normQuery) && !empty($itemPhone) && $normQuery === $itemPhone) {
            return $item;
        }
        $itemEmail = normalize_email($item['email'] ?? '');
        if (!empty($normEmail) && !empty($itemEmail) && $normEmail === $itemEmail) {
            return $item;
        }
    }
    return null;
}

/**
 * Menambahkan tamu ke daftar hitam
 */
function add_to_blacklist(array $data): array
{
    $pdo = getDB();

    $phone = trim($data['phone'] ?? '');
    $email = trim($data['email'] ?? '');
    $name = trim($data['name'] ?? 'Tamu (Guest)');
    $reason = trim($data['reason'] ?? 'Pesanan dibatalkan / tidak hadir verifikasi');
    $orderCode = trim($data['order_code'] ?? '—');
    $createdBy = trim($data['created_by'] ?? ($_SESSION['user_name'] ?? 'Admin'));

    if ($pdo instanceof PDO) {
        try {
            $normPhone = normalize_phone($phone);
            $stmt = $pdo->prepare("
                SELECT id FROM customers 
                WHERE REGEXP_REPLACE(REGEXP_REPLACE(no_whatsapp, '[^0-9]', '', 'g'), '^62', '0') = :norm_phone
                   OR no_whatsapp = :phone
                ORDER BY id ASC
                LIMIT 1
            ");
            $stmt->execute([':norm_phone' => $normPhone, ':phone' => $phone]);
            $custId = $stmt->fetchColumn();

            if ($custId) {
                $stmtUpd = $pdo->prepare("UPDATE customers SET is_blacklisted = TRUE, alasan_blacklist = :reason, updated_at = NOW() WHERE id = :id");
                $stmtUpd->execute([':reason' => $reason, ':id' => $custId]);
            } else {
                $stmtIns = $pdo->prepare("
                    INSERT INTO customers (nama_lengkap, no_whatsapp, email, is_blacklisted, alasan_blacklist, created_at, updated_at) 
                    VALUES (:name, :phone, :email, TRUE, :reason, NOW(), NOW())
                ");
                $stmtIns->execute([
                    ':name' => $name,
                    ':phone' => $normPhone !== '' ? $normPhone : $phone,
                    ':email' => $email ?: null,
                    ':reason' => $reason
                ]);
            }
        } catch (\Throwable $e) {}
    }

    $list = get_blacklist();
    $id = 'BLK-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -3));

    $newEntry = [
        'id' => $id,
        'name' => $name,
        'phone' => $phone,
        'email' => $email,
        'order_code' => $orderCode,
        'reason' => $reason,
        'created_by' => $createdBy,
        'created_at' => date('Y-m-d H:i:s')
    ];

    return $newEntry;
}

/**
 * Menghapus tamu dari daftar hitam di PostgreSQL
 */
function remove_from_blacklist(string $idOrIdentifier): bool
{
    $pdo = getDB();

    if ($pdo instanceof PDO) {
        try {
            // Bisa berupa ID numerik (misal 4 dari BLK-4), nomor telepon, atau email
            $cleanId = preg_replace('/^BLK-/', '', trim($idOrIdentifier));
            if (is_numeric($cleanId)) {
                $stmt = $pdo->prepare("UPDATE customers SET is_blacklisted = FALSE, alasan_blacklist = NULL, updated_at = NOW() WHERE id = :id");
                return $stmt->execute([':id' => (int)$cleanId]);
            } else {
                $stmt = $pdo->prepare("UPDATE customers SET is_blacklisted = FALSE, alasan_blacklist = NULL, updated_at = NOW() WHERE no_whatsapp = :id OR email = :id");
                return $stmt->execute([':id' => $idOrIdentifier]);
            }
        } catch (\Throwable $e) {
            return false;
        }
    }

    return false;
}

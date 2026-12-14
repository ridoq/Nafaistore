<?php
/**
 * NAFA iSTORE — Store Profile Model
 * Model pengelola profil, kontak, alamat, dan operasional toko.
 * Terhubung 100% langsung dengan database PostgreSQL "PBL" tabel `store_profiles`.
 */

require_once __DIR__ . '/helpers.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

function get_store_profile(): array {
    $default = [
        'store_name' => 'NAFA iSTORE',
        'tagline' => 'World From Device',
        'description' => 'Destinasi terpercaya untuk iPhone original baru maupun second bergaransi resmi. Kualitas terinspeksi, transparan, dan terpercaya di Malang.',
        'phone' => '0812-3030-5530',
        'whatsapp' => '6281230305530',
        'email' => 'nafaistore@gmail.com',
        'address' => 'Taman Niaga, Jl. Lap. Brawijaya No.3, Kesatrian, Kec. Blimbing, Kota Malang, Jawa Timur 65126',
        'maps_url' => 'https://maps.google.com/?q=Lowokwaru+Malang',
        'maps_embed' => 'https://maps.google.com/maps?q=Lowokwaru%20Malang&z=14&output=embed',
        'hours_weekday' => '09.00–21.00',
        'hours_weekend' => '09.00–21.00',
        'hours_holiday' => '10.00–18.00',
        'instagram' => '@nafaistore',
        'tokopedia' => 'https://www.tokopedia.com/nafa-istore',
        'tiktok' => '@nafaistore',
        'updated_at' => date('Y-m-d'),
        'updated_by' => 'Super Admin'
    ];

    $pdo = getDB();
    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->query("SELECT * FROM store_profiles WHERE id = 1 LIMIT 1");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return [
                    'store_name' => $row['nama_toko'] ?? $default['store_name'],
                    'tagline' => $row['tagline'] ?? $default['tagline'],
                    'description' => $row['deskripsi'] ?? $default['description'],
                    'phone' => $row['no_telepon'] ?? ($row['no_whatsapp'] ?? $default['phone']),
                    'whatsapp' => $row['no_whatsapp'] ?? $default['whatsapp'],
                    'email' => $row['email_toko'] ?? $default['email'],
                    'address' => $row['alamat'] ?? $default['address'],
                    'maps_url' => !empty($row['maps_url']) ? $row['maps_url'] : $default['maps_url'],
                    'maps_embed' => !empty($row['maps_embed']) ? $row['maps_embed'] : $default['maps_embed'],
                    'hours_weekday' => !empty($row['hours_weekday']) ? $row['hours_weekday'] : (!empty($row['jam_operasional']) ? trim(str_ireplace(['Setiap Hari:', 'WIB'], '', (string)$row['jam_operasional'])) : '09.00–21.00'),
                    'hours_weekend' => !empty($row['hours_weekend']) ? $row['hours_weekend'] : '09.00–21.00',
                    'hours_holiday' => !empty($row['hours_holiday']) ? $row['hours_holiday'] : '10.00–18.00',
                    'instagram' => $row['instagram'] ?? $default['instagram'],
                    'tokopedia' => $row['tokopedia_url'] ?? $default['tokopedia'],
                    'tiktok' => $row['tiktok'] ?? $default['tiktok'],
                    'updated_at' => $row['updated_at'] ?? $default['updated_at'],
                    'updated_by' => !empty($row['updated_by']) ? $row['updated_by'] : $default['updated_by']
                ];
            }
        } catch (\Throwable $e) {}
    }

    return $default;
}

function save_store_profile(array $data): bool {
    $pdo = getDB();
    if (!$pdo instanceof PDO) {
        return false;
    }

    $current = get_store_profile();
    $updated = array_merge($current, $data);

    try {
        $stmt = $pdo->prepare("
            UPDATE store_profiles 
            SET nama_toko = :name, no_whatsapp = :wa, email_toko = :email, alamat = :addr, 
                jam_operasional = :jam, hours_weekday = :hw, hours_weekend = :hwe, hours_holiday = :hhol,
                maps_url = :murl, maps_embed = :memb, updated_by = :uby,
                instagram = :ig, tokopedia_url = :toped, updated_at = NOW()
            WHERE id = 1
        ");
        return $stmt->execute([
            ':name' => $updated['store_name'],
            ':wa' => $updated['whatsapp'] ?? '',
            ':email' => $updated['email'] ?? '',
            ':addr' => $updated['address'] ?? '',
            ':jam' => trim((string)($updated['hours_weekday'] ?? '09.00–21.00')) . ' WIB',
            ':hw' => trim((string)($updated['hours_weekday'] ?? '09.00–21.00')),
            ':hwe' => trim((string)($updated['hours_weekend'] ?? '09.00–21.00')),
            ':hhol' => trim((string)($updated['hours_holiday'] ?? '10.00–18.00')),
            ':murl' => $updated['maps_url'] ?? '',
            ':memb' => $updated['maps_embed'] ?? '',
            ':uby' => $updated['updated_by'] ?? 'Super Admin',
            ':ig' => $updated['instagram'] ?? '',
            ':toped' => $updated['tokopedia'] ?? ''
        ]);
    } catch (\Throwable $e) {
        return false;
    }
}

function store_info(string $key, string $default = ''): string {
    $profile = get_store_profile();
    return (string) ($profile[$key] ?? $default);
}

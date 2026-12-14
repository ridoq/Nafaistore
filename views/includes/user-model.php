<?php
/**
 * NAFA iSTORE — Model Pengguna & Role (Super Admin & Admin)
 * PBL SMT3 SIB Polinema
 * 
 * Terhubung 100% langsung dengan database PostgreSQL "PBL" tabel `users` & `customers`.
 */

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/helpers.php';

function is_production_environment(): bool {
    return defined('APP_ENV') && strtolower((string)APP_ENV) === 'production';
}

function default_fallback_users(): array {
    if (is_production_environment()) {
        return [];
    }
    return [
        [
            'id' => 1,
            'nama_lengkap' => 'Super Admin NAFA iSTORE',
            'email' => 'superadmin@nafaistore.com',
            'no_whatsapp' => '081234567899',
            'password_hash' => '$2y$10$F2AoQenk2qs4rszBcMp46upLMY54uuBBIKl.N9PZv0FKOlMAYnwIC', // admin123
            'role' => 'super_admin',
            'created_at' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 2,
            'nama_lengkap' => 'Admin NAFA iSTORE',
            'email' => 'admin@nafaistore.com',
            'no_whatsapp' => '081234567890',
            'password_hash' => '$2y$10$F2AoQenk2qs4rszBcMp46upLMY54uuBBIKl.N9PZv0FKOlMAYnwIC', // admin123
            'role' => 'admin',
            'created_at' => date('Y-m-d H:i:s')
        ]
    ];
}

function init_default_users(): array {
    return default_fallback_users();
}

function get_all_users(): array {
    $db = getDB();
    if ($db instanceof PDO) {
        try {
            $stmt = $db->query("SELECT id, nama_lengkap, email, no_whatsapp, role, COALESCE(must_change_password, FALSE) AS must_change_password, created_at FROM users WHERE role IN ('super_admin', 'admin') ORDER BY id ASC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return is_array($rows) ? $rows : [];
        } catch (\Throwable $e) {}
    }
    return is_production_environment() ? [] : default_fallback_users();
}

function get_admin_users(): array {
    $all = get_all_users();
    return array_values(array_filter($all, static function($u) {
        return ($u['role'] ?? '') === 'admin';
    }));
}

function get_all_customers(): array {
    $db = getDB();
    if ($db instanceof PDO) {
        try {
            $stmt = $db->query("SELECT id, nama_lengkap, no_whatsapp, email, is_blacklisted, alasan_blacklist, created_at FROM customers ORDER BY id DESC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($rows && count($rows) > 0) return $rows;
        } catch (\Throwable $e) {}
    }
    return [];
}

function find_user_by_id($id): ?array {
    $db = getDB();
    if ($db instanceof PDO) {
        try {
            $stmt = $db->prepare("SELECT * FROM users WHERE id = :id AND role IN ('super_admin', 'admin') LIMIT 1");
            $stmt->execute(['id' => (int)$id]);
            $u = $stmt->fetch(PDO::FETCH_ASSOC);
            return $u ?: null;
        } catch (\Throwable $e) {}
    }

    if (is_production_environment()) {
        return null;
    }

    $users = default_fallback_users();
    foreach ($users as $u) {
        if ((int)$u['id'] === (int)$id) {
            return $u;
        }
    }
    return null;
}

function find_user_by_login(string $input): ?array {
    $inputTrim = trim($input);
    $inputLower = strtolower($inputTrim);

    $db = getDB();
    if ($db instanceof PDO) {
        try {
            $stmt = $db->prepare("SELECT * FROM users WHERE (LOWER(email) = :input OR no_whatsapp = :inputRaw) AND role IN ('super_admin', 'admin') LIMIT 1");
            $stmt->execute(['input' => $inputLower, 'inputRaw' => $inputTrim]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            return $user ?: null;
        } catch (\Throwable $e) {}
    }

    if (is_production_environment()) {
        return null;
    }

    $users = default_fallback_users();
    foreach ($users as $u) {
        if (strtolower($u['email']) === $inputLower || $u['no_whatsapp'] === $inputTrim) {
            return $u;
        }
    }
    return null;
}

function generate_temp_password(int $length = 8): string {
    $length = max(8, $length);
    $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $lower = 'abcdefghijkmnopqrstuvwxyz';
    $digits = '23456789';
    $all = $upper . $lower . $digits;

    $chars = [
        $upper[random_int(0, strlen($upper) - 1)],
        $lower[random_int(0, strlen($lower) - 1)],
        $digits[random_int(0, strlen($digits) - 1)],
    ];
    for ($i = count($chars); $i < $length; $i++) {
        $chars[] = $all[random_int(0, strlen($all) - 1)];
    }
    for ($i = count($chars) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        $tmp = $chars[$i];
        $chars[$i] = $chars[$j];
        $chars[$j] = $tmp;
    }
    return implode('', $chars);
}

function create_user(string $nama, string $email, string $wa, ?string $password = null, string $role = 'admin', bool $mustChangePassword = true): array {
    $role = ($role === 'super_admin') ? 'super_admin' : 'admin';
    $email = strtolower(trim($email));
    $nama = trim($nama);
    $wa = trim($wa);
    $plainPassword = ($password !== null && trim($password) !== '') ? $password : generate_temp_password(8);
    $hash = password_hash($plainPassword, PASSWORD_DEFAULT);
    $mustChangeLiteral = $mustChangePassword ? 'TRUE' : 'FALSE';

    $db = getDB();
    if ($db instanceof PDO) {
        try {
            $stmtCheck = $db->prepare("SELECT id FROM users WHERE LOWER(email) = :email LIMIT 1");
            $stmtCheck->execute([':email' => $email]);
            if ($stmtCheck->fetchColumn()) {
                return ['success' => false, 'error' => 'Email sudah terdaftar untuk pengguna lain.'];
            }

            $stmt = $db->prepare("INSERT INTO users (nama_lengkap, email, no_whatsapp, password_hash, role, must_change_password, created_at, updated_at) VALUES (?, ?, ?, ?, ?, {$mustChangeLiteral}, NOW(), NOW()) RETURNING id");
            $stmt->execute([$nama, $email, $wa, $hash, $role]);
            $newId = $stmt->fetchColumn();

            $newUser = [
                'id' => (int)$newId,
                'nama_lengkap' => $nama,
                'email' => $email,
                'no_whatsapp' => $wa,
                'role' => $role,
                'must_change_password' => $mustChangePassword,
                'created_at' => date('Y-m-d H:i:s')
            ];
            return ['success' => true, 'user' => $newUser, 'temp_password' => $plainPassword];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Gagal menyimpan ke database: ' . $e->getMessage()];
        }
    }

    return ['success' => false, 'error' => 'Koneksi database PostgreSQL tidak tersedia.'];
}

function reset_admin_password($targetUserId, $actorUserId): array {
    if ((int)$targetUserId === (int)$actorUserId) {
        return ['success' => false, 'error' => 'Gunakan menu Profil & Ganti Password untuk memperbarui password akun Anda sendiri.'];
    }

    $targetUser = find_user_by_id($targetUserId);
    if (!$targetUser) {
        return ['success' => false, 'error' => 'Akun admin yang dipilih tidak ditemukan.'];
    }
    if (($targetUser['role'] ?? '') !== 'admin') {
        return ['success' => false, 'error' => 'Reset password hanya dapat dilakukan untuk akun ber-role Admin.'];
    }

    $tempPassword = generate_temp_password(8);
    $newHash = password_hash($tempPassword, PASSWORD_DEFAULT);

    $db = getDB();
    if ($db instanceof PDO) {
        try {
            $stmt = $db->prepare("UPDATE users SET password_hash = ?, must_change_password = TRUE, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$newHash, (int)$targetUserId]);
            return ['success' => true, 'user' => $targetUser, 'temp_password' => $tempPassword];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Gagal me-reset password admin: ' . $e->getMessage()];
        }
    }

    return ['success' => false, 'error' => 'Koneksi database PostgreSQL tidak tersedia.'];
}

function update_own_profile($userId, string $nama, string $email, string $wa): array {
    $nama = trim($nama);
    $email = strtolower(trim($email));
    $wa = trim($wa);
    $digitsWa = preg_replace('/\D/', '', $wa);

    if (mb_strlen($nama) < 3) {
        return ['success' => false, 'error' => 'Nama lengkap minimal terdiri dari 3 karakter.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Format alamat email tidak valid.'];
    }
    if (strlen($digitsWa) < 9 || strlen($digitsWa) > 15) {
        return ['success' => false, 'error' => 'Nomor WhatsApp tidak valid (9–15 digit angka).'];
    }

    $db = getDB();
    if ($db instanceof PDO) {
        try {
            $stmtCheck = $db->prepare("SELECT id FROM users WHERE LOWER(email) = :email AND id != :id LIMIT 1");
            $stmtCheck->execute([':email' => $email, ':id' => (int)$userId]);
            if ($stmtCheck->fetchColumn()) {
                return ['success' => false, 'error' => 'Email tersebut sudah digunakan oleh akun lain.'];
            }

            $stmt = $db->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_whatsapp = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$nama, $email, $wa, (int)$userId]);
            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Gagal memperbarui profil: ' . $e->getMessage()];
        }
    }

    return ['success' => false, 'error' => 'Koneksi database PostgreSQL tidak tersedia.'];
}

function update_user($id, string $nama, string $email, string $wa, string $role, ?string $newPassword = null): array {
    $role = ($role === 'super_admin') ? 'super_admin' : 'admin';
    $email = strtolower(trim($email));
    $nama = trim($nama);
    $wa = trim($wa);

    $db = getDB();
    if ($db instanceof PDO) {
        try {
            $stmtCheck = $db->prepare("SELECT id FROM users WHERE LOWER(email) = :email AND id != :id LIMIT 1");
            $stmtCheck->execute([':email' => $email, ':id' => (int)$id]);
            if ($stmtCheck->fetchColumn()) {
                return ['success' => false, 'error' => 'Email tersebut sudah digunakan oleh user lain.'];
            }

            if (!empty($newPassword)) {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_whatsapp = ?, role = ?, password_hash = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$nama, $email, $wa, $role, $hash, (int)$id]);
            } else {
                $stmt = $db->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_whatsapp = ?, role = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$nama, $email, $wa, $role, (int)$id]);
            }

            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Gagal memperbarui pengguna: ' . $e->getMessage()];
        }
    }

    return ['success' => false, 'error' => 'Koneksi database PostgreSQL tidak tersedia.'];
}

function delete_user($id, $currentUserId): array {
    if ((int)$id === (int)$currentUserId) {
        return ['success' => false, 'error' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.'];
    }

    $db = getDB();
    if ($db instanceof PDO) {
        try {
            $targetUser = find_user_by_id($id);
            if (!$targetUser) {
                return ['success' => false, 'error' => 'User yang ingin dihapus tidak ditemukan.'];
            }

            if (($targetUser['role'] ?? '') === 'super_admin') {
                $stmtCount = $db->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin'");
                $superAdminCount = (int)$stmtCount->fetchColumn();
                if ($superAdminCount <= 1) {
                    return ['success' => false, 'error' => 'Tidak dapat menghapus satu-satunya Super Admin dalam sistem.'];
                }
            }

            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([(int)$id]);

            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Gagal menghapus pengguna: ' . $e->getMessage()];
        }
    }

    return ['success' => false, 'error' => 'Koneksi database PostgreSQL tidak tersedia.'];
}

/**
 * Verifikasi password admin/super_admin terhadap hash DB.
 * Fallback seeded hanya berlaku jika password_hash masih placeholder bawaan seeder.
 */
function verify_user_password(array $user, string $password): bool {
    $hash = (string)($user['password_hash'] ?? '');
    if ($hash !== '' && password_verify($password, $hash)) {
        return true;
    }

    if (!is_production_environment()) {
        $legacySeedHash = '$2y$10$F2AoQenk2qs4rszBcMp46upLMY54uuBBIKl.N9PZv0FKOlMAYnwIC';
        if ($hash === $legacySeedHash) {
            return in_array($password, ['admin123', 'password', 'admin'], true);
        }
    }

    return false;
}

/**
 * Ganti password akun admin/super_admin yang sedang login.
 */
function change_user_password($userId, string $currentPassword, string $newPassword, string $confirmPassword): array {
    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        return ['success' => false, 'error' => 'Semua kolom password wajib diisi.'];
    }
    if (strlen($newPassword) < 6) {
        return ['success' => false, 'error' => 'Password baru minimal terdiri dari 6 karakter.'];
    }
    if ($newPassword !== $confirmPassword) {
        return ['success' => false, 'error' => 'Konfirmasi password baru tidak cocok.'];
    }
    if ($newPassword === $currentPassword) {
        return ['success' => false, 'error' => 'Password baru tidak boleh sama dengan password saat ini.'];
    }

    $user = find_user_by_id($userId);
    if (!$user || !in_array($user['role'] ?? '', ['super_admin', 'admin'], true)) {
        return ['success' => false, 'error' => 'Akun pengguna tidak ditemukan.'];
    }

    if (!verify_user_password($user, $currentPassword)) {
        return ['success' => false, 'error' => 'Password saat ini tidak sesuai.'];
    }

    $db = getDB();
    if ($db instanceof PDO) {
        try {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password_hash = ?, must_change_password = FALSE, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$newHash, (int)$userId]);
            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Gagal memperbarui password: ' . $e->getMessage()];
        }
    }

    return ['success' => false, 'error' => 'Koneksi database PostgreSQL tidak tersedia.'];
}

<?php
/**
 * NAFA iSTORE — Model Data Artikel Blog Edukasi
 * PBL SMT3 SIB Polinema
 * 
 * Terhubung 100% langsung dengan database PostgreSQL "PBL" tabel `blog_posts`.
 */

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/helpers.php';

/**
 * Generate slug ramah URL dari judul artikel
 */
function make_blog_slug(string $title): string {
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug ?: ('artikel-' . time());
}

/**
 * Menghitung perkiraan waktu baca dari konten artikel
 */
function calculate_read_time(string $content): string {
    $wordCount = str_word_count(strip_tags($content));
    $minutes = ceil($wordCount / 180);
    if ($minutes < 1) $minutes = 1;
    return $minutes . ' menit baca';
}

/**
 * Helper kompatibilitas lama
 */
function get_blog_posts_from_json(): array {
    return [];
}

function save_blog_posts_to_json(array $posts): bool {
    return true;
}

/**
 * Mengambil daftar artikel blog dengan dukungan filter status & pencarian dari PostgreSQL
 */
function get_blog_posts(?string $status = null, ?string $search = null): array {
    $pdo = getDB();
    if (!$pdo instanceof PDO) {
        return [];
    }

    try {
        $sql = "SELECT * FROM blog_posts";
        $where = [];
        $params = [];

        if ($status === 'published') {
            $where[] = "is_published = TRUE";
        } elseif ($status === 'draft') {
            $where[] = "is_published = FALSE";
        }

        if (!empty($search)) {
            $where[] = "(title ILIKE ? OR category ILIKE ? OR content ILIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }
        $sql .= " ORDER BY created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return [];
        }

        return array_map(static function($r) {
            $isPublished = (bool)($r['is_published'] ?? true);
            return [
                'id' => (int) $r['id'],
                'author_id' => 1,
                'author_name' => 'Admin NAFA iSTORE',
                'title' => $r['title'] ?? '',
                'slug' => make_blog_slug($r['title'] ?? ''),
                'category' => $r['category'] ?? 'Panduan',
                'status' => $isPublished ? 'published' : 'draft',
                'is_published' => $isPublished,
                'cover_image' => $r['cover_image'] ?? 'assets/img/blog/default.webp',
                'excerpt' => mb_substr(strip_tags($r['content'] ?? ''), 0, 160) . '...',
                'content' => $r['content'] ?? '',
                'read_time' => calculate_read_time($r['content'] ?? ''),
                'created_at' => $r['created_at'] ?? date('Y-m-d H:i:s'),
                'updated_at' => $r['updated_at'] ?? date('Y-m-d H:i:s'),
            ];
        }, $rows);
    } catch (\Throwable $e) {
        return [];
    }
}

/**
 * Mencari artikel berdasarkan ID numerik atau slug dari PostgreSQL
 */
function get_blog_post_by_id($id): ?array {
    $pdo = getDB();
    if (!$pdo instanceof PDO) {
        return null;
    }

    $idStr = trim((string)$id);
    $legacyMap = [
        'perawatan-baterai' => 1,
        'cek-iphone-second' => 2,
        'optimasi-storage' => 3,
        'ios-update-atau-tunda' => 4,
        'membersihkan-iphone' => 5,
    ];
    if (isset($legacyMap[$idStr])) {
        $idStr = (string)$legacyMap[$idStr];
    }

    try {
        if (is_numeric($idStr)) {
            $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE id = ? LIMIT 1");
            $stmt->execute([(int)$idStr]);
        } else {
            $cleanTitle = str_replace('-', ' ', $idStr);
            $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE title ILIKE ? LIMIT 1");
            $stmt->execute(['%' . $cleanTitle . '%']);
        }

        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($r) {
            $isPublished = (bool)($r['is_published'] ?? true);
            return [
                'id' => (int) $r['id'],
                'author_id' => 1,
                'author_name' => 'Admin NAFA iSTORE',
                'title' => $r['title'] ?? '',
                'slug' => make_blog_slug($r['title'] ?? ''),
                'category' => $r['category'] ?? 'Panduan',
                'status' => $isPublished ? 'published' : 'draft',
                'is_published' => $isPublished,
                'cover_image' => $r['cover_image'] ?? 'assets/img/blog/default.webp',
                'excerpt' => mb_substr(strip_tags($r['content'] ?? ''), 0, 160) . '...',
                'content' => $r['content'] ?? '',
                'read_time' => calculate_read_time($r['content'] ?? ''),
                'created_at' => $r['created_at'] ?? date('Y-m-d H:i:s'),
                'updated_at' => $r['updated_at'] ?? date('Y-m-d H:i:s'),
            ];
        }
    } catch (\Throwable $e) {}

    return null;
}

/**
 * Menghitung jumlah total artikel, artikel published, dan artikel draft dari PostgreSQL
 */
function count_blog_posts_by_status(): array {
    $pdo = getDB();
    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->query("
                SELECT 
                    COUNT(*) AS all_posts,
                    COUNT(CASE WHEN is_published = TRUE THEN 1 END) AS published,
                    COUNT(CASE WHEN is_published = FALSE THEN 1 END) AS draft
                FROM blog_posts
            ");
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($res) {
                return [
                    'all' => (int)$res['all_posts'],
                    'published' => (int)$res['published'],
                    'draft' => (int)$res['draft']
                ];
            }
        } catch (\Throwable $e) {}
    }

    return [
        'all' => 0,
        'published' => 0,
        'draft' => 0,
    ];
}

/**
 * Menyimpan artikel baru atau memperbarui artikel yang sudah ada di PostgreSQL
 */
function save_blog_post(array $data, ?int $id = null): array {
    $pdo = getDB();
    $status = ($data['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $isPublished = ($status === 'published');
    $title = trim($data['title'] ?? 'Tanpa Judul');
    $category = trim($data['category'] ?? 'Panduan');
    $content = trim($data['content'] ?? '');
    $excerpt = trim($data['excerpt'] ?? '');

    if (empty($excerpt)) {
        $cleanContent = preg_replace('/[#*`\n]+/', ' ', strip_tags($content));
        $excerpt = mb_substr(trim($cleanContent), 0, 140) . (mb_strlen($cleanContent) > 140 ? '...' : '');
    }

    $coverImage = trim($data['cover_image'] ?? '');
    if (empty($coverImage)) {
        $coverImage = 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=1200&q=80&auto=format&fit=crop';
    }

    $savedPost = [
        'id' => $id,
        'author_id' => 1,
        'author_name' => 'Admin NAFA iSTORE',
        'title' => $title,
        'slug' => make_blog_slug($title),
        'category' => $category,
        'status' => $status,
        'is_published' => $isPublished,
        'cover_image' => $coverImage,
        'excerpt' => $excerpt,
        'content' => $content,
        'read_time' => calculate_read_time($content),
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s'),
    ];

    if ($pdo instanceof PDO) {
        try {
            $isPubBool = $isPublished ? true : false;
            if ($id !== null && $id > 0) {
                $stmtOld = $pdo->prepare("SELECT cover_image FROM blog_posts WHERE id = ? LIMIT 1");
                $stmtOld->execute([$id]);
                $oldCover = (string)($stmtOld->fetchColumn() ?: '');

                $stmt = $pdo->prepare("UPDATE blog_posts SET title = ?, category = ?, content = ?, cover_image = ?, is_published = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$title, $category, $content, $coverImage, $isPubBool ? 'true' : 'false', $id]);

                if ($oldCover !== '' && $oldCover !== $coverImage && function_exists('delete_unused_uploaded_image')) {
                    delete_unused_uploaded_image($pdo, $oldCover);
                }
            } else {
                $stmt = $pdo->prepare("INSERT INTO blog_posts (title, category, is_published, cover_image, content, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW()) RETURNING id");
                $stmt->execute([$title, $category, $isPubBool ? 'true' : 'false', $coverImage, $content]);
                $newId = $stmt->fetchColumn();
                if ($newId) {
                    $savedPost['id'] = (int)$newId;
                }
            }
        } catch (\Throwable $e) {}
    }

    return $savedPost;
}

/**
 * Toggle cepat status artikel: Published <-> Draft di PostgreSQL
 */
function toggle_blog_status(int $id): string {
    $pdo = getDB();
    $newStatus = 'published';

    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("SELECT is_published FROM blog_posts WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $current = $stmt->fetchColumn();
            $newBool = ($current === true || $current === 't' || $current === 1 || $current === '1') ? false : true;
            $newStatus = $newBool ? 'published' : 'draft';

            $stmtUpd = $pdo->prepare("UPDATE blog_posts SET is_published = ?, updated_at = NOW() WHERE id = ?");
            $stmtUpd->execute([$newBool ? 'true' : 'false', $id]);
        } catch (\Throwable $e) {}
    }

    return $newStatus;
}

/**
 * Menghapus artikel berdasarkan ID di PostgreSQL
 */
function delete_blog_post(int $id): bool {
    $pdo = getDB();
    if ($pdo instanceof PDO) {
        try {
            $stmtOld = $pdo->prepare("SELECT cover_image FROM blog_posts WHERE id = ? LIMIT 1");
            $stmtOld->execute([$id]);
            $oldCover = (string)($stmtOld->fetchColumn() ?: '');

            $stmt = $pdo->prepare("DELETE FROM blog_posts WHERE id = ?");
            $ok = $stmt->execute([$id]);
            if ($ok && $oldCover !== '' && function_exists('delete_unused_uploaded_image')) {
                delete_unused_uploaded_image($pdo, $oldCover);
            }
            return $ok;
        } catch (\Throwable $e) {}
    }
    return false;
}

/**
 * Format artikel berstatus published untuk konsumsi JavaScript frontend
 */
function get_published_blog_posts_for_js(): array {
    $posts = get_blog_posts('published');
    return array_map(static function($p) {
        $img = $p['cover_image'] ?? '';
        if (!empty($img) && !str_starts_with($img, 'http') && !str_starts_with($img, '/')) {
            $img = base_url($img);
        }
        $body = !empty($p['content']) ? explode("\n\n", $p['content']) : [];
        return [
            'id' => (int)($p['id'] ?? 0),
            'numeric_id' => (int)($p['id'] ?? 0),
            'slug' => $p['slug'] ?? '',
            'title' => $p['title'] ?? '',
            'cat' => $p['category'] ?? 'Panduan',
            'date' => format_date_indonesia($p['created_at'], false, true),
            'read' => $p['read_time'] ?? '5 menit baca',
            'img' => $img ?: 'https://images.unsplash.com/photo-1605236453806-6ff36851218e?w=1200&q=80&auto=format&fit=crop',
            'excerpt' => $p['excerpt'] ?? '',
            'body' => $body,
            'status' => 'published',
            'is_published' => true
        ];
    }, $posts);
}

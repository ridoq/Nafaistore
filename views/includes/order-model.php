<?php
/**
 * NAFA iSTORE — Model Data Pesanan / Pembelian Pickup In Store
 * PBL SMT3 SIB Polinema
 * 
 * Terhubung langsung dengan database PostgreSQL "PBL" melalui View `v_orders_summary`,
 * Tabel `orders`, `order_items`, dan `customers`.
 */

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/blacklist-model.php';

// Pure PostgreSQL Database Model — No JSON file dependency

/**
 * Mengambil semua pesanan dari database PBL (fallback ke JSON jika DB tidak terhubung)
 */
function get_orders(): array
{
    $pdo = getDB();

    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->query("
                SELECT 
                    s.order_id,
                    s.order_code,
                    s.customer_nama,
                    s.customer_whatsapp,
                    s.customer_email,
                    s.tipe_pemesanan,
                    s.tanggal_kunjungan,
                    s.sesi_jam,
                    s.status,
                    s.catatan,
                    s.created_at,
                    s.updated_at,
                    s.total_harga,
                    oi.qty,
                    oi.unit_price,
                    oi.item_type,
                    p.name AS product_name,
                    COALESCE(pv.storage, up.storage, '128GB') AS storage,
                    COALESCE(pv.color_name, up.color_name, 'Standard') AS color
                FROM v_orders_summary s
                LEFT JOIN order_items oi ON s.order_id = oi.order_id
                LEFT JOIN products p ON oi.product_id = p.id
                LEFT JOIN product_variants pv ON oi.variant_id = pv.id
                LEFT JOIN used_products up ON oi.used_product_id = up.id
                ORDER BY s.created_at DESC
            ");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $orders = [];
                foreach ($rows as $r) {
                    $code = $r['order_code'] ?? ('NF-' . $r['order_id']);
                    $orders[] = [
                        'id' => (int)$r['order_id'],
                        'code' => $code,
                        'customer_name' => $r['customer_nama'] ?? 'Pelanggan',
                        'customer_phone' => $r['customer_whatsapp'] ?? '',
                        'customer_email' => $r['customer_email'] ?? '',
                        'product_name' => $r['product_name'] ?? 'iPhone',
                        'storage' => $r['storage'] ?? '128GB',
                        'color' => $r['color'] ?? 'Standard',
                        'item_type' => $r['item_type'] ?? 'Baru',
                        'price' => (float) ($r['total_harga'] ?? 0),
                        'unit_price' => (float) ($r['unit_price'] ?? $r['total_harga'] ?? 0),
                        'qty' => (int) ($r['qty'] ?? 1),
                        'pickup_date' => $r['tanggal_kunjungan'] ?? date('Y-m-d'),
                        'pickup_time' => $r['sesi_jam'] ?? '14:00 – 15:00',
                        'tipe_pemesanan' => $r['tipe_pemesanan'] ?? 'store_pickup',
                        'note' => $r['catatan'] ?? '',
                        'status' => $r['status'] ?? 'Menunggu',
                        'created_at' => $r['created_at'] ?? date('Y-m-d H:i:s'),
                        'updated_at' => $r['updated_at'] ?? ($r['created_at'] ?? date('Y-m-d H:i:s'))
                    ];
                }
                return $orders;
            }
        } catch (\Throwable $e) {}
    }

    return [];
}

/**
 * Mencari pesanan berdasarkan kode order atau ID
 */
function get_order_by_code(string $code): ?array
{
    $orders = get_orders();
    $target = trim($code);
    foreach ($orders as $order) {
        if (strcasecmp($order['code'] ?? '', $target) === 0 || strcasecmp((string)($order['id'] ?? ''), $target) === 0) {
            return $order;
        }
    }
    return null;
}

/**
 * Menyimpan pesanan baru (Langsung ke PostgreSQL tabel `customers`, `orders`, & `order_items`)
 */


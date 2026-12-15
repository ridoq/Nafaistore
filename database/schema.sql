-- =====================================================================
-- SKEMA BASIS DATA: NAFA iSTORE MALANG
-- Engine : PostgreSQL 12+ / 14+ / 16+
-- Model  : DDL Lengkap (Tables, Indexes, Views, Materialized Views & Functions)
-- Catatan: Tanpa Trigger (Sesuai Permintaan)
-- =====================================================================

-- ---------------------------------------------------------------------
-- 0. CLEANUP (Drop objek jika sudah ada agar idempoten dan bersih)
-- ---------------------------------------------------------------------
DROP MATERIALIZED VIEW IF EXISTS mv_best_selling_products CASCADE;
DROP MATERIALIZED VIEW IF EXISTS mv_monthly_sales_report CASCADE;
DROP VIEW IF EXISTS v_used_products_detail CASCADE;
DROP VIEW IF EXISTS v_product_catalog CASCADE;
DROP VIEW IF EXISTS v_orders_summary CASCADE;

DROP FUNCTION IF EXISTS fn_calculate_inventory_valuation() CASCADE;
DROP FUNCTION IF EXISTS fn_calculate_product_stock_total(INT) CASCADE;
DROP FUNCTION IF EXISTS fn_calculate_monthly_revenue(INT, INT) CASCADE;
DROP FUNCTION IF EXISTS fn_calculate_customer_spending(INT) CASCADE;
DROP FUNCTION IF EXISTS fn_calculate_order_total(INT) CASCADE;

DROP TABLE IF EXISTS blog_posts CASCADE;
DROP TABLE IF EXISTS order_items CASCADE;
DROP TABLE IF EXISTS orders CASCADE;
DROP TABLE IF EXISTS used_products CASCADE;
DROP TABLE IF EXISTS product_variants CASCADE;
DROP TABLE IF EXISTS product_specifications CASCADE;
DROP TABLE IF EXISTS products CASCADE;
DROP TABLE IF EXISTS categories CASCADE;
DROP TABLE IF EXISTS customers CASCADE;
DROP TABLE IF EXISTS store_profiles CASCADE;
DROP TABLE IF EXISTS users CASCADE;

-- ---------------------------------------------------------------------
-- 1. TABEL: users (Aktor Backoffice: Super Admin & Admin)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    no_whatsapp VARCHAR(30) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'admin' CONSTRAINT chk_users_role CHECK (role IN ('super_admin', 'admin')), -- 'super_admin', 'admin'
    must_change_password BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- 2. TABEL: store_profiles (Profil Gerai Toko — 1:1 Super Admin)
-- ---------------------------------------------------------------------
CREATE TABLE store_profiles (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    nama_toko VARCHAR(100) NOT NULL DEFAULT 'NAFA iSTORE',
    no_whatsapp VARCHAR(30) NOT NULL DEFAULT '6281234567890',
    email_toko VARCHAR(100) NOT NULL DEFAULT 'halo@nafaistore.id',
    alamat VARCHAR(255) NOT NULL DEFAULT 'Jl. Teknologi No. 88, Lowokwaru, Kota Malang, Jawa Timur',
    jam_operasional VARCHAR(100) NOT NULL DEFAULT 'Setiap Hari: 09:00 – 21:00 WIB',
    hours_weekday VARCHAR(100) NULL DEFAULT '09.00–21.00',
    hours_weekend VARCHAR(100) NULL DEFAULT '09.00–21.00',
    hours_holiday VARCHAR(100) NULL DEFAULT '10.00–18.00',
    maps_url TEXT NULL,
    maps_embed TEXT NULL,
    updated_by VARCHAR(100) NULL DEFAULT 'Super Admin',
    instagram VARCHAR(100) NULL DEFAULT '@nafaistore.malang',
    tokopedia_url VARCHAR(255) NULL DEFAULT 'https://www.tokopedia.com/nafaistore',
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- 3. TABEL: customers (Data Master Pelanggan / Guest)
-- ---------------------------------------------------------------------
CREATE TABLE customers (
    id SERIAL PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    no_whatsapp VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(100) NULL,
    is_blacklisted BOOLEAN NOT NULL DEFAULT FALSE,
    alasan_blacklist TEXT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- 4. TABEL: categories (Kategori / Lini Generasi iPhone)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id SERIAL PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    deskripsi TEXT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- 5. TABEL: products (Master Model Induk: iPhone 18 Pro Max, dll.)
-- ---------------------------------------------------------------------
CREATE TABLE products (
    id SERIAL PRIMARY KEY,
    category_id INT NULL REFERENCES categories(id) ON DELETE SET NULL ON UPDATE CASCADE,
    name VARCHAR(100) NOT NULL,
    thumbnail_image VARCHAR(255) NULL,
    desc_text TEXT NULL,
    tokopedia_url VARCHAR(255) NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- 6. TABEL: product_specifications (Spesifikasi Teknis 1:1 per Model)
-- ---------------------------------------------------------------------
CREATE TABLE product_specifications (
    id SERIAL PRIMARY KEY,
    product_id INT UNIQUE NOT NULL REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE,
    display_size VARCHAR(100) NOT NULL,
    chipset VARCHAR(100) NOT NULL,
    camera_rear VARCHAR(255) NOT NULL,
    display_resolution VARCHAR(100) NULL,
    ram VARCHAR(50) NULL,
    camera_front VARCHAR(100) NULL,
    battery_info VARCHAR(150) NULL,
    dimensions_weight VARCHAR(100) NULL,
    os_version VARCHAR(50) NULL,
    connectivity VARCHAR(150) NULL,
    water_resistance VARCHAR(100) NULL
);


CREATE TABLE product_variants (
    id SERIAL PRIMARY KEY,
    product_id INT NOT NULL REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE,
    storage VARCHAR(20) NOT NULL,
    color_name VARCHAR(50) NOT NULL,
    color_hex VARCHAR(20) NULL,
    price NUMERIC(15, 2) NOT NULL CONSTRAINT chk_product_variants_price CHECK (price > 0),
    stock INT NOT NULL DEFAULT 0 CONSTRAINT chk_product_variants_stock CHECK (stock >= 0),
    variant_image VARCHAR(255) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_product_variants_combo UNIQUE (product_id, storage, color_name)
);

CREATE TABLE used_products (
    id SERIAL PRIMARY KEY,
    product_id INT NOT NULL REFERENCES products(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    storage VARCHAR(20) NOT NULL,       
    color_name VARCHAR(50) NOT NULL,    -- e.g. 'Blue'
    price NUMERIC(15, 2) NOT NULL CONSTRAINT chk_used_products_price CHECK (price > 0),      -- e.g. 9499000
    status VARCHAR(30) NOT NULL DEFAULT 'tersedia' CONSTRAINT chk_used_products_status CHECK (status IN ('tersedia', 'dipesan', 'terjual')), -- 'tersedia', 'dipesan', 'terjual'
    is_displayed BOOLEAN NOT NULL DEFAULT TRUE,    -- kontrol tampil/sembunyi di katalog publik
    kondisi VARCHAR(50) NOT NULL,       -- e.g. '99%'
    battery_health VARCHAR(20) NOT NULL,-- e.g. '92%'
    kelengkapan VARCHAR(100) NOT NULL,  -- e.g. 'Fullset Box + Cable'
    imei_or_serial VARCHAR(50) UNIQUE NULL,
    physical_notes TEXT NULL,
    img_depan VARCHAR(255) NULL,
    img_belakang VARCHAR(255) NULL,
    img_sisi VARCHAR(255) NULL,
    img_port VARCHAR(255) NULL,
    img_battery VARCHAR(255) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- 9. TABEL: orders (Dokumen Pemesanan / Reservasi Pickup In Store)
-- ---------------------------------------------------------------------
CREATE TABLE orders (
    id SERIAL PRIMARY KEY,
    order_code VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT NULL REFERENCES customers(id) ON DELETE SET NULL ON UPDATE CASCADE,
    customer_name VARCHAR(100) NULL,
    customer_email VARCHAR(100) NULL,
    user_id INT NULL REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    tipe_pemesanan VARCHAR(30) NOT NULL DEFAULT 'store_pickup' CONSTRAINT chk_orders_tipe_pemesanan CHECK (tipe_pemesanan IN ('online_delivery', 'store_pickup', 'store_visit')), -- 'online_delivery', 'store_pickup', 'store_visit'
    tanggal_kunjungan DATE NULL,
    sesi_jam VARCHAR(30) NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Menunggu' CONSTRAINT chk_orders_status CHECK (status IN ('Menunggu', 'Selesai', 'Batal')), -- 'Menunggu', 'Selesai', 'Batal'
    catatan TEXT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- 10. TABEL: order_items (Rincian Item yang Dipesan)
-- ---------------------------------------------------------------------
CREATE TABLE order_items (
    id SERIAL PRIMARY KEY,
    order_id INT NOT NULL REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
    product_id INT NOT NULL REFERENCES products(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    variant_id INT NULL REFERENCES product_variants(id) ON DELETE SET NULL ON UPDATE CASCADE,
    used_product_id INT NULL REFERENCES used_products(id) ON DELETE SET NULL ON UPDATE CASCADE,
    item_type VARCHAR(20) NOT NULL DEFAULT 'Baru' CONSTRAINT chk_order_items_item_type CHECK (item_type IN ('Baru', 'Second')), -- 'Baru', 'Second'
    qty INT NOT NULL DEFAULT 1 CONSTRAINT chk_order_items_qty CHECK (qty > 0),
    unit_price NUMERIC(15, 2) NOT NULL CONSTRAINT chk_order_items_unit_price CHECK (unit_price >= 0)
);

-- ---------------------------------------------------------------------
-- 11. TABEL: blog_posts (Artikel Edukasi & Berita Teknologi)
-- ---------------------------------------------------------------------
CREATE TABLE blog_posts (
    id SERIAL PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    category VARCHAR(50) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'published' CONSTRAINT chk_blog_posts_status CHECK (status IN ('published', 'draft')), -- 'published', 'draft'
    is_published BOOLEAN NOT NULL DEFAULT TRUE,
    cover_image VARCHAR(255) NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================================
-- 12. INDEXES (Optimasi Kinerja Query, Filter & Relasi Foreign Key)
-- =====================================================================

-- Foreign Key & Filter Tabel products
CREATE INDEX idx_products_category_id ON products(category_id);
CREATE INDEX idx_products_is_active ON products(is_active);

-- Foreign Key & Filter Tabel product_variants
CREATE INDEX idx_product_variants_product_id ON product_variants(product_id);
CREATE INDEX idx_product_variants_price ON product_variants(price);
CREATE INDEX idx_product_variants_stock ON product_variants(stock);

-- Foreign Key & Filter Tabel used_products
CREATE INDEX idx_used_products_product_id ON used_products(product_id);
CREATE INDEX idx_used_products_status ON used_products(status);
CREATE INDEX idx_used_products_price ON used_products(price);

-- Foreign Key & Filter Tabel orders
CREATE INDEX idx_orders_customer_id ON orders(customer_id);
CREATE INDEX idx_orders_user_id ON orders(user_id);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_created_at ON orders(created_at DESC);
CREATE INDEX idx_orders_tanggal_kunjungan ON orders(tanggal_kunjungan);

-- Foreign Key Tabel order_items
CREATE INDEX idx_order_items_order_id ON order_items(order_id);
CREATE INDEX idx_order_items_product_id ON order_items(product_id);
CREATE INDEX idx_order_items_variant_id ON order_items(variant_id);
CREATE INDEX idx_order_items_used_product_id ON order_items(used_product_id);

-- Filter Tabel blog_posts
CREATE INDEX idx_blog_posts_status ON blog_posts(status);
CREATE INDEX idx_blog_posts_created_at ON blog_posts(created_at DESC);

-- =====================================================================
-- 13. VIEWS (Real-Time Virtual Tables untuk Kemudahan Query Aplikasi)
-- =====================================================================

-- ---------------------------------------------------------------------
-- View 1: v_orders_summary
-- Menggabungkan pesanan dengan customer, staf admin, dan kalkulasi dinamis
-- total harga & kuantitas (menghindari query join rumit di sisi PHP)
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_orders_summary AS
SELECT 
    o.id AS order_id,
    o.order_code,
    o.tipe_pemesanan,
    o.tanggal_kunjungan,
    o.sesi_jam,
    o.status,
    o.catatan,
    o.created_at,
    o.updated_at,
    c.id AS customer_id,
    COALESCE(o.customer_name, c.nama_lengkap) AS customer_nama,
    c.no_whatsapp AS customer_whatsapp,
    COALESCE(o.customer_email, c.email) AS customer_email,
    c.is_blacklisted AS customer_blacklisted,
    u.id AS user_id,
    u.nama_lengkap AS staff_nama,
    u.role AS staff_role,
    COUNT(oi.id) AS total_item_lines,
    COALESCE(SUM(oi.qty), 0) AS total_qty,
    COALESCE(SUM(oi.qty * oi.unit_price), 0.00) AS total_harga
FROM orders o
LEFT JOIN customers c ON o.customer_id = c.id
LEFT JOIN users u ON o.user_id = u.id
LEFT JOIN order_items oi ON o.id = oi.order_id
GROUP BY o.id, c.id, u.id;

-- ---------------------------------------------------------------------
-- View 2: v_product_catalog
-- Katalog ringkasan produk baru & second lengkap dengan rentang harga,
-- total varian, total stok baru, dan jumlah ketersediaan unit second
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_product_catalog AS
SELECT 
    p.id AS product_id,
    p.name AS product_name,
    p.thumbnail_image,
    p.desc_text,
    p.tokopedia_url,
    p.is_active,
    p.created_at,
    c.id AS category_id,
    c.nama_kategori AS category_name,
    ps.display_size,
    ps.chipset,
    ps.camera_rear,
    ps.ram,
    ps.battery_info,
    COALESCE(MIN(pv.price), MIN(up.price), 0.00) AS min_price,
    COALESCE(MAX(pv.price), MAX(up.price), 0.00) AS max_price,
    COUNT(DISTINCT pv.id) AS total_variants,
    COALESCE(SUM(pv.stock), 0) AS total_stock_baru,
    COUNT(DISTINCT CASE WHEN up.status = 'tersedia' THEN up.id END) AS total_unit_second_tersedia
FROM products p
LEFT JOIN categories c ON p.category_id = c.id
LEFT JOIN product_specifications ps ON p.id = ps.product_id
LEFT JOIN product_variants pv ON p.id = pv.product_id
LEFT JOIN used_products up ON p.id = up.product_id
GROUP BY p.id, c.id, ps.id;

-- ---------------------------------------------------------------------
-- View 3: v_used_products_detail
-- Detail unit iPhone second lengkap dengan model induk, kategori & foto
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_used_products_detail AS
SELECT 
    up.id AS used_product_id,
    up.product_id,
    p.name AS model_name,
    c.nama_kategori AS category_name,
    up.storage,
    up.color_name,
    up.price,
    up.status,
    up.kondisi,
    up.battery_health,
    up.kelengkapan,
    up.imei_or_serial,
    up.physical_notes,
    up.img_depan,
    up.img_belakang,
    up.img_sisi,
    up.img_port,
    up.img_battery,
    up.created_at,
    up.updated_at
FROM used_products up
JOIN products p ON up.product_id = p.id
LEFT JOIN categories c ON p.category_id = c.id;

-- =====================================================================
-- 14. MATERIALIZED VIEWS (Agregasi Data Siap Pakai & Laporan Kinerja)
-- =====================================================================

-- ---------------------------------------------------------------------
-- Materialized View 1: mv_monthly_sales_report
-- Laporan penjualan bulanan: total pesanan, pesanan sukses, omset & rata-rata
-- Refresh berkala: REFRESH MATERIALIZED VIEW mv_monthly_sales_report;
-- ---------------------------------------------------------------------
CREATE MATERIALIZED VIEW mv_monthly_sales_report AS
SELECT 
    TO_CHAR(o.created_at, 'YYYY-MM') AS periode_bulan,
    EXTRACT(YEAR FROM o.created_at)::INT AS tahun,
    EXTRACT(MONTH FROM o.created_at)::INT AS bulan,
    COUNT(DISTINCT o.id) AS total_pesanan,
    COUNT(DISTINCT CASE WHEN o.status = 'Selesai' THEN o.id END) AS pesanan_selesai,
    COUNT(DISTINCT CASE WHEN o.status = 'Batal' THEN o.id END) AS pesanan_batal,
    COALESCE(SUM(CASE WHEN o.status = 'Selesai' THEN oi.qty ELSE 0 END), 0) AS total_unit_terjual,
    COALESCE(SUM(CASE WHEN o.status = 'Selesai' THEN oi.qty * oi.unit_price ELSE 0.00 END), 0.00) AS total_pendapatan,
    ROUND(COALESCE(AVG(CASE WHEN o.status = 'Selesai' THEN oi.qty * oi.unit_price END), 0.00), 2) AS rata_rata_nilai_pesanan
FROM orders o
LEFT JOIN order_items oi ON o.id = oi.order_id
GROUP BY TO_CHAR(o.created_at, 'YYYY-MM'), EXTRACT(YEAR FROM o.created_at), EXTRACT(MONTH FROM o.created_at)
ORDER BY periode_bulan DESC;

CREATE UNIQUE INDEX idx_mv_monthly_sales_periode ON mv_monthly_sales_report(periode_bulan);

-- ---------------------------------------------------------------------
-- Materialized View 2: mv_best_selling_products
-- Pemeringkatan produk terlaris berdasarkan unit terjual dan total omset
-- Refresh berkala: REFRESH MATERIALIZED VIEW mv_best_selling_products;
-- ---------------------------------------------------------------------
CREATE MATERIALIZED VIEW mv_best_selling_products AS
SELECT 
    p.id AS product_id,
    p.name AS product_name,
    c.nama_kategori AS category_name,
    COALESCE(SUM(CASE WHEN o.status = 'Selesai' THEN oi.qty ELSE 0 END), 0) AS total_terjual,
    COALESCE(SUM(CASE WHEN o.status = 'Selesai' THEN oi.qty * oi.unit_price ELSE 0.00 END), 0.00) AS total_omset,
    COUNT(DISTINCT CASE WHEN o.status = 'Selesai' THEN o.id END) AS total_transaksi
FROM products p
LEFT JOIN categories c ON p.category_id = c.id
LEFT JOIN order_items oi ON p.id = oi.product_id
LEFT JOIN orders o ON oi.order_id = o.id
GROUP BY p.id, c.nama_kategori
ORDER BY total_terjual DESC, total_omset DESC;

CREATE UNIQUE INDEX idx_mv_best_selling_product_id ON mv_best_selling_products(product_id);

-- =====================================================================
-- 15. FUNCTIONS (Fungsi Perhitungan / Kalkulasi Bisnis Toko)
-- =====================================================================

-- ---------------------------------------------------------------------
-- Function 1: fn_calculate_order_total
-- Menghitung total nominal pesanan berdasarkan id pesanan dari order_items
-- Contoh pemanggilan: SELECT fn_calculate_order_total(1);
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_calculate_order_total(p_order_id INT)
RETURNS NUMERIC(15, 2)
LANGUAGE plpgsql
AS $$
DECLARE
    v_total NUMERIC(15, 2);
BEGIN
    SELECT COALESCE(SUM(qty * unit_price), 0.00)
    INTO v_total
    FROM order_items
    WHERE order_id = p_order_id;

    RETURN v_total;
END;
$$;

-- ---------------------------------------------------------------------
-- Function 2: fn_calculate_customer_spending
-- Menghitung akumulasi total belanja seorang customer untuk order 'Selesai'
-- Berguna untuk penentuan customer loyalitas / reward / VIP status
-- Contoh pemanggilan: SELECT fn_calculate_customer_spending(1);
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_calculate_customer_spending(p_customer_id INT)
RETURNS NUMERIC(15, 2)
LANGUAGE plpgsql
AS $$
DECLARE
    v_total_spending NUMERIC(15, 2);
BEGIN
    SELECT COALESCE(SUM(oi.qty * oi.unit_price), 0.00)
    INTO v_total_spending
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    WHERE o.customer_id = p_customer_id
      AND o.status = 'Selesai';

    RETURN v_total_spending;
END;
$$;

-- ---------------------------------------------------------------------
-- Function 3: fn_calculate_monthly_revenue
-- Menghitung total omset pendapatan gerai pada tahun dan bulan tertentu
-- Contoh pemanggilan: SELECT fn_calculate_monthly_revenue(2026, 10);
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_calculate_monthly_revenue(p_year INT, p_month INT)
RETURNS NUMERIC(15, 2)
LANGUAGE plpgsql
AS $$
DECLARE
    v_revenue NUMERIC(15, 2);
BEGIN
    SELECT COALESCE(SUM(oi.qty * oi.unit_price), 0.00)
    INTO v_revenue
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    WHERE o.status = 'Selesai'
      AND EXTRACT(YEAR FROM o.updated_at) = p_year
      AND EXTRACT(MONTH FROM o.updated_at) = p_month;

    RETURN v_revenue;
END;
$$;

-- ---------------------------------------------------------------------
-- Function 4: fn_calculate_product_stock_total
-- Menghitung total jumlah stok seluruh varian baru untuk suatu model iPhone
-- Contoh pemanggilan: SELECT fn_calculate_product_stock_total(1);
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_calculate_product_stock_total(p_product_id INT)
RETURNS INT
LANGUAGE plpgsql
AS $$
DECLARE
    v_total_stock INT;
BEGIN
    SELECT COALESCE(SUM(stock), 0)
    INTO v_total_stock
    FROM product_variants
    WHERE product_id = p_product_id;

    RETURN v_total_stock;
END;
$$;

-- ---------------------------------------------------------------------
-- Function 5: fn_calculate_inventory_valuation
-- Menghitung valuasi total aset barang toko saat ini (Unit Baru + Unit Second)
-- Contoh pemanggilan: SELECT fn_calculate_inventory_valuation();
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_calculate_inventory_valuation()
RETURNS NUMERIC(15, 2)
LANGUAGE plpgsql
AS $$
DECLARE
    v_new_valuation NUMERIC(15, 2);
    v_used_valuation NUMERIC(15, 2);
BEGIN
    -- Valuasi inventaris unit baru (stok * harga)
    SELECT COALESCE(SUM(stock * price), 0.00)
    INTO v_new_valuation
    FROM product_variants;

    -- Valuasi inventaris unit second yang berstatus 'tersedia'
    SELECT COALESCE(SUM(price), 0.00)
    INTO v_used_valuation
    FROM used_products
    WHERE status = 'tersedia';

    RETURN (v_new_valuation + v_used_valuation);
END;
$$;

-- =====================================================================
-- 16. VERIFICATION QUERIES (Cek Indexes, Views, Materialized Views & Functions)
-- =====================================================================

-- A. Cek seluruh Index pada schema public
SELECT
    tablename,
    indexname,
    indexdef
FROM pg_indexes
WHERE schemaname = 'public'
ORDER BY tablename, indexname;

-- B. Cek seluruh View & Materialized View pada schema public
SELECT
    table_name AS view_name,
    'VIEW' AS view_type
FROM information_schema.views
WHERE table_schema = 'public'
UNION ALL
SELECT
    matviewname AS view_name,
    'MATERIALIZED VIEW' AS view_type
FROM pg_matviews
WHERE schemaname = 'public'
ORDER BY view_type, view_name;

-- C. Cek seluruh Stored Function pada schema public
SELECT
    p.proname AS function_name,
    pg_get_function_identity_arguments(p.oid) AS arguments,
    pg_get_function_result(p.oid) AS return_type
FROM pg_proc p
JOIN pg_namespace n ON n.oid = p.pronamespace
WHERE n.nspname = 'public'
ORDER BY p.proname;

-- D. Contoh uji pemanggilan View, Materialized View & Function (jalankan setelah seeders.sql):
-- SELECT * FROM v_orders_summary ORDER BY created_at DESC LIMIT 5;
-- SELECT * FROM v_product_catalog ORDER BY product_id ASC LIMIT 5;
-- SELECT * FROM v_used_products_detail ORDER BY used_product_id ASC LIMIT 5;
-- REFRESH MATERIALIZED VIEW mv_monthly_sales_report;
-- SELECT * FROM mv_monthly_sales_report;
-- REFRESH MATERIALIZED VIEW mv_best_selling_products;
-- SELECT * FROM mv_best_selling_products LIMIT 5;
-- SELECT fn_calculate_order_total(1) AS order_total;
-- SELECT fn_calculate_customer_spending(1) AS customer_spending;
-- SELECT fn_calculate_monthly_revenue(2026, 11) AS monthly_revenue;
-- SELECT fn_calculate_product_stock_total(1) AS product_stock_total;
-- SELECT fn_calculate_inventory_valuation() AS inventory_valuation;

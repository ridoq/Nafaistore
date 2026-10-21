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
    role VARCHAR(20) NOT NULL DEFAULT 'admin', -- 'super_admin', 'admin'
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
    price NUMERIC(15, 2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    variant_image VARCHAR(255) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE used_products (
    id SERIAL PRIMARY KEY,
    product_id INT NOT NULL REFERENCES products(id) ON DELETE RESTRICT ON UPDATE CASCADE,

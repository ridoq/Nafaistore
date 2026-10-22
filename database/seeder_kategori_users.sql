-- =====================================================================
-- SEED DATA AWAL: NAFA iSTORE MALANG (PBL SMT3 SIB Polinema)
-- Engine : PostgreSQL 12+ / 14+ / 16+
-- Model  : Pure DDL Aligned (11 Tabel Sesuai schema.sql)
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. TABEL: categories (10 Lini & Generasi iPhone)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, nama_kategori, deskripsi) VALUES
    (1, 'iPhone 18 Series', 'Lini Flagship Masa Depan dengan Chip Apple Silicon A20 Pro & kamera periskop quad-pixel.'),
    (2, 'iPhone 17 Series', 'Lini iPhone Generasi Tipis & Ringan dengan chip A19 Pro Bionic.'),
    (3, 'iPhone 16 Series', 'Lini Apple Intelligence dengan tombol Camera Control inovatif dan chip A18 cepat.'),
    (4, 'iPhone 15 Series', 'Lini iPhone sasis Titanium, port universal Type-C, dan Dynamic Island.'),
    (5, 'iPhone 14 Series', 'Lini iPhone dengan Photonic Engine stabil dan Action Mode kamera sinematik.'),
    (6, 'iPhone 13 Series', 'Lini iPhone ProMotion 120Hz pertama dan daya tahan baterai legendaris.'),
    (7, 'iPhone 12 Series', 'Lini iPhone flat-edge pertama berlayar OLED Super Retina & konektivitas 5G.'),
    (8, 'iPhone 11 Series', 'Lini iPhone dual-camera & triple-camera yang tangguh, terjangkau, dan handal.'),
    (9, 'iPhone SE Series', 'Lini iPhone ringkas dengan tombol Home Touch ID dan performa chip flagship.'),
    (10, 'iPhone X Series', 'Lini iPhone legendaris pengusung layar bezel-less OLED dan sensor Face ID.')
ON CONFLICT (id) DO UPDATE SET nama_kategori = EXCLUDED.nama_kategori, deskripsi = EXCLUDED.deskripsi;

-- ---------------------------------------------------------------------
-- 2. TABEL: users (Super Admin & Admin Staf Gerai)
-- ---------------------------------------------------------------------
INSERT INTO users (id, nama_lengkap, email, no_whatsapp, password_hash, role) VALUES
    (1, 'Super Admin NAFA iSTORE', 'superadmin@nafaistore.com', '081234567899', '$2y$10$F2AoQenk2qs4rszBcMp46upLMY54uuBBIKl.N9PZv0FKOlMAYnwIC', 'super_admin'),
    (2, 'Admin NAFA iSTORE', 'admin@nafaistore.com', '081234567890', '$2y$10$F2AoQenk2qs4rszBcMp46upLMY54uuBBIKl.N9PZv0FKOlMAYnwIC', 'admin'),
    (3, 'Taufiqi Ridho Maulana', 'ridho@student.polinema.ac.id', '085700001122', '$2y$10$F2AoQenk2qs4rszBcMp46upLMY54uuBBIKl.N9PZv0FKOlMAYnwIC', 'admin')
ON CONFLICT (id) DO UPDATE SET nama_lengkap = EXCLUDED.nama_lengkap, email = EXCLUDED.email, no_whatsapp = EXCLUDED.no_whatsapp, role = EXCLUDED.role;

-- ---------------------------------------------------------------------
-- 3. TABEL: store_profiles (Profil Resmi Gerai Toko — 1:1 Super Admin)
-- ---------------------------------------------------------------------
INSERT INTO store_profiles (id, user_id, nama_toko, no_whatsapp, email_toko, alamat, jam_operasional, instagram, tokopedia_url) VALUES
(1, 1, 'NAFA iSTORE', '6281234567890', 'halo@nafaistore.id', 'Jl. Teknologi No. 88, Lowokwaru, Kota Malang, Jawa Timur', 'Setiap Hari: 09:00 – 21:00 WIB', '@nafaistore.malang', 'https://www.tokopedia.com/nafaistore')
ON CONFLICT (id) DO UPDATE SET nama_toko = EXCLUDED.nama_toko, no_whatsapp = EXCLUDED.no_whatsapp, email_toko = EXCLUDED.email_toko, alamat = EXCLUDED.alamat, jam_operasional = EXCLUDED.jam_operasional, instagram = EXCLUDED.instagram, tokopedia_url = EXCLUDED.tokopedia_url;

-- ---------------------------------------------------------------------
-- 4. TABEL: customers (Data Master Pelanggan / Guest Gerai)
-- ---------------------------------------------------------------------
INSERT INTO customers (id, nama_lengkap, no_whatsapp, email, is_blacklisted, alasan_blacklist) VALUES
    (1, 'Taufiqi Ridho', '0857-0000-1122', 'ridho@student.polinema.ac.id', FALSE, NULL),
    (2, 'Budi Santoso', '0812-9988-7711', 'budi.santoso@gmail.com', FALSE, NULL),
    (3, 'Nabila Putri', '0821-4455-6677', 'nabila.p@gmail.com', FALSE, NULL),
    (4, 'Dimas Pratama', '0813-2233-4455', 'dimas.pratama@gmail.com', TRUE, 'Pesanan dibatalkan sepihak / nomor tidak merespons konfirmasi pickup'),
    (5, 'Siti Nurhaliza', '0856-7788-9900', 'siti.nurhaliza@yahoo.com', FALSE, NULL),
    (6, 'Farhan Kurnia', '0878-1122-3344', 'farhan.kurnia@outlook.com', FALSE, NULL),
    (7, 'Alya Maharani', '0812-3344-5566', 'alya.m@gmail.com', FALSE, NULL),
    (8, 'Rizky Ramadhan', '0896-5566-7788', 'rizky.ramadhan@gmail.com', FALSE, NULL),
    (9, 'Kevin Wijaya', '0813-8899-0011', 'kevin.wijaya@gmail.com', FALSE, NULL),
    (10, 'Dewi Sartika', '0852-6677-8899', 'dewi.sartika@gmail.com', FALSE, NULL),
    (11, 'Bayu Anggoro', '0812-4455-6677', 'bayu.anggoro@gmail.com', FALSE, NULL),
    (12, 'Tiara Andini', '0877-3344-5566', 'tiara.andini@yahoo.com', FALSE, NULL),
    (13, 'Hendro Susilo', '0813-1122-9988', 'hendro.susilo@gmail.com', FALSE, NULL),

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
INSERT INTO users (id, nama_lengkap, email, no_whatsapp, password_hash, role, must_change_password) VALUES
    (1, 'Super Admin NAFA iSTORE', 'superadmin@nafaistore.com', '081234567899', '$2y$10$F2AoQenk2qs4rszBcMp46upLMY54uuBBIKl.N9PZv0FKOlMAYnwIC', 'super_admin', FALSE),
    (2, 'Admin NAFA iSTORE', 'admin@nafaistore.com', '081234567890', '$2y$10$F2AoQenk2qs4rszBcMp46upLMY54uuBBIKl.N9PZv0FKOlMAYnwIC', 'admin', FALSE),
    (3, 'Taufiqi Ridho Maulana', 'ridho@student.polinema.ac.id', '085700001122', '$2y$10$F2AoQenk2qs4rszBcMp46upLMY54uuBBIKl.N9PZv0FKOlMAYnwIC', 'admin', FALSE)
ON CONFLICT (id) DO UPDATE SET nama_lengkap = EXCLUDED.nama_lengkap, email = EXCLUDED.email, no_whatsapp = EXCLUDED.no_whatsapp, role = EXCLUDED.role, must_change_password = EXCLUDED.must_change_password;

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
    (14, 'Grace Natalia', '0857-8899-1122', 'grace.natalia@gmail.com', FALSE, NULL),
    (15, 'Anugrah Pratama', '0821-9988-3344', 'anugrah.p@gmail.com', FALSE, NULL),
    (16, 'Fajar Ramadhan', '0877-5544-3322', 'fajar.ramadhan@yahoo.com', TRUE, 'Tidak hadir saat sesi reservasi dan nomor tidak aktif saat dihubungi')
ON CONFLICT (id) DO UPDATE SET nama_lengkap = EXCLUDED.nama_lengkap, no_whatsapp = EXCLUDED.no_whatsapp, email = EXCLUDED.email, is_blacklisted = EXCLUDED.is_blacklisted, alasan_blacklist = EXCLUDED.alasan_blacklist;

-- ---------------------------------------------------------------------
-- 5. TABEL: products (28 Master Model iPhone)
-- ---------------------------------------------------------------------
INSERT INTO products (id, category_id, name, thumbnail_image, desc_text, tokopedia_url, is_active) VALUES
    (1, 1, 'iPhone 18 Pro Max', 'assets/img/productNew/iphone-18-pro-max-deep-crimson.webp', 'Flagship masa depan dengan bodi Titanium generasi baru, chip Apple Silicon A20 Pro, sistem quad-camera periskop dan layar ProMotion 144Hz.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (2, 1, 'iPhone 18 Pro', 'assets/img/productNew/iphone-18-pro-deep-crimson.webp', 'Kekuatan Pro dalam genggaman kompak. Dilengkapi chip A20 Pro bertenaga AI Neural generasi terdepan dan kamera pro 48MP triple system.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (3, 2, 'iPhone 17 Pro Max', 'assets/img/productNew/iphone-17-pro-max-cosmic-amber.webp', 'Layar 6.9 inci memukau dengan bezel tertipis di kelasnya, chip A19 Pro, dan tombol Camera Control sentuhan presisi.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (4, 2, 'iPhone 17 Pro', 'assets/img/productNew/iphone-17-pro-cosmic-amber.webp', 'Desain ringkas 6.3 inci dengan kekuatan chip A19 Pro. Ketahanan bodi Titanium dengan pendinginan vapor chamber mutakhir.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (5, 2, 'iPhone 17 Air', 'assets/img/productNew/iphone-17-air-cloud-blue.webp', 'iPhone tertipis yang pernah ada. Bodi 5.6mm yang sangat ringan dengan layar besar 6.6 inci dan chip A19 yang super efisien.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (6, 2, 'iPhone 17', 'assets/img/productNew/iphone-17-black.webp', 'iPhone 17 standar hadir dengan refresh rate 120Hz ProMotion pertama di seri reguler, kamera ganda 48MP dan chip A19.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (7, 3, 'iPhone 16 Pro Max', 'assets/img/productNew/iphone-16-pro-max-black-titanium.webp', 'Layar 6.9 inci terbesar, tombol Camera Control baru, chip A18 Pro, dan baterai paling awet di seluruh lini iPhone.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (8, 3, 'iPhone 16 Pro', 'assets/img/productNew/iphone-16-pro-black-titanium.webp', 'Ukuran pas 6.3 inci, performa maksimal chip A18 Pro, tombol Camera Control, dan kemampuan video 4K 120fps Dolby Vision.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (9, 3, 'iPhone 16', 'assets/img/productNew/iphone-16-ultramarine.webp', 'Kamera ganda vertikal dengan fitur Spatial Capture, tombol Action & Camera Control baru, serta chip A18 super kencang.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (10, 3, 'iPhone 16e', 'assets/img/productNew/iphone-16e-white.webp', 'iPhone modern berlayar OLED bezel-less paling terjangkau dengan chip A18, modem 5G Apple C1, dan kamera tunggal 48MP.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (11, 4, 'iPhone 15 Pro Max', 'assets/img/productNew/iphone-15-pro-max-natural-titanium.webp', 'Pelopor bodi Titanium dengan lensa telephoto 5x tetraprism, chip A17 Pro 3nm untuk gaming konsol AAA, dan port USB-C 10Gbps.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (12, 4, 'iPhone 15 Pro', 'assets/img/productNew/iphone-15-pro-natural-titanium.webp', 'Bodi Titanium ringan dengan tombol Action serbaguna, chip A17 Pro, dan kamera utama 48MP dengan beragam focal length pro.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (13, 4, 'iPhone 15 Plus', 'assets/img/productNew/iphone-15-plus-pink.webp', 'Layar 6.7 inci yang besar dengan baterai luar biasa awet, Dynamic Island, dan kamera utama 48MP dengan 2x optical quality zoom.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (14, 4, 'iPhone 15', 'assets/img/productNew/iphone-15-black.webp', 'Hadir dengan Dynamic Island, kamera 48MP beresolusi super tinggi, port USB-C universal, dan kaca belakang frosted yang elegan.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (15, 5, 'iPhone 14 Pro Max', 'assets/img/productNew/iphone-14-pro-max-deep-purple.webp', 'Generasi pertama yang memperkenalkan Dynamic Island dan Always-On Display. Kamera 48MP Pro dan bodi baja tahan karat berkilau.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (16, 5, 'iPhone 14 Plus', 'assets/img/productNew/iphone-14-blue.webp', 'Unit second mulus 99% Ex-Garansi Resmi iBox. Layar 6.7 inci luas dan baterai sangat sehat 92%+, lolos inspeksi 30 titik toko.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (17, 5, 'iPhone 14', 'assets/img/productNew/iphone-14-midnight.webp', 'Pilihan terpercaya dengan chip A15 Bionic 5-core GPU, stabilisasi video Action Mode, dan deteksi benturan darurat.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (18, 6, 'iPhone 13 Pro Max', 'assets/img/productNew/iphone-13-pro-max-sierra-blue.webp', 'Layar 120Hz ProMotion pertama dengan baterai super tahan lama, mode sinematik Dolby Vision, dan kamera macro photography.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (19, 6, 'iPhone 13 Pro', 'assets/img/productNew/iphone-13-pro-max-sierra-blue.webp', 'iPhone 13 Pro second kondisi terawat 98%. Layar mulus 120Hz ProMotion, kamera 3x optical zoom tajam, battery health 88%.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (20, 6, 'iPhone 13', 'assets/img/productNew/iphone-13-midnight.webp', 'iPhone paling value-for-money. Kamera sensor-shift OIS diagonal, baterai jauh lebih tahan lama, dan notch layar 20% lebih kecil.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (21, 7, 'iPhone 12 Pro Max', 'assets/img/productNew/iphone-12-pro-max-pacific-blue.webp', 'iPhone flat-edge pertama berlayar 6.7 inci dengan konektivitas 5G, pemindai LiDAR untuk augmented reality, dan format Apple ProRAW.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (22, 7, 'iPhone 12', 'assets/img/productNew/iphone-12-black.webp', 'Layar Super Retina XDR OLED tajam, perlindungan Ceramic Shield 4x lebih tahan jatuh, MagSafe wireless charging, dan 5G kencang.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (23, 8, 'iPhone 11 Pro Max', 'assets/img/productNew/iphone-11-pro-midnight-green.webp', 'Legenda tiga kamera iPhone pertama. Kaca buram bertekstur premium dengan Midnight Green ikonik dan layar Super Retina XDR 6.5 inci.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (24, 8, 'iPhone 11', 'assets/img/productNew/iphone-11-black.webp', 'iPhone terpopuler sepanjang masa. Dual kamera dengan Night Mode spektakuler, chip A13 Bionic, dan baterai awet seharian.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (25, 9, 'iPhone SE (Gen 3)', 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=800&q=80&auto=format&fit=crop', 'Desain ikonik klasik dengan tombol Touch ID Home, diperkuat chip A15 Bionic secepat iPhone 13 dan koneksi 5G.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (26, 10, 'iPhone XS Max', 'https://images.unsplash.com/photo-1585060544812-6b45742d762f?w=800&q=80&auto=format&fit=crop', 'Seri flagship layar besar 6.5 inci OLED Super Retina dengan bodi stainless steel gold mewah dan dual kamera portrait mode.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (27, 10, 'iPhone XR', 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=800&q=80&auto=format&fit=crop', 'iPhone terlaris berlayar 6.1 Liquid Retina dengan daya tahan baterai legendaris. Face ID normal dan sinyal lancar all operator.', 'https://www.tokopedia.com/nafaistore', TRUE),
    (28, 10, 'iPhone X', 'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?w=800&q=80&auto=format&fit=crop', 'iPhone edisi ulang tahun ke-10 yang merevolusi smartphone modern dengan layar OLED bezel-less dan Face ID pertama di dunia.', 'https://www.tokopedia.com/nafaistore', TRUE)
ON CONFLICT (id) DO UPDATE SET category_id = EXCLUDED.category_id, name = EXCLUDED.name, thumbnail_image = EXCLUDED.thumbnail_image, desc_text = EXCLUDED.desc_text, tokopedia_url = EXCLUDED.tokopedia_url, is_active = EXCLUDED.is_active;

-- ---------------------------------------------------------------------
-- 6. TABEL: product_specifications (1:1 Spesifikasi Teknis Master Model)
-- ---------------------------------------------------------------------
INSERT INTO product_specifications (id, product_id, display_size, chipset, camera_rear, display_resolution, ram, camera_front, battery_info, dimensions_weight, os_version, connectivity, water_resistance) VALUES
    (1, 1, '6.9" Super Retina XDR OLED 144Hz ProMotion', 'Apple Silicon A20 Pro Bionic', '48MP Quad-Pixel + 48MP Ultra Wide + 48MP Periscope Telephoto 10x', '2868 x 1320 px, 144Hz ProMotion, 2000 nits', '12GB Unified Memory', '12MP TrueDepth with Autofocus', 'Hingga 36 jam pemutaran video', '163 x 77.6 x 8.25 mm, 227g', 'iOS 19', '5G, Wi-Fi 7, Bluetooth 5.4, USB-C 3.0', 'Titanium Armor, IP68 (6 meter s.d. 30 menit)'),
    (2, 2, '6.3" Super Retina XDR OLED 144Hz ProMotion', 'Apple Silicon A20 Pro Bionic', '48MP Main + 48MP Ultra Wide + 48MP Telephoto 5x', '2622 x 1206 px, 144Hz ProMotion, 2000 nits', '12GB Unified Memory', '12MP TrueDepth with Autofocus', 'Hingga 30 jam pemutaran video', '149.6 x 71.5 x 8.25 mm, 199g', 'iOS 19', '5G, Wi-Fi 7, Bluetooth 5.4, USB-C 3.0', 'Titanium Armor, IP68 (6 meter s.d. 30 menit)'),
    (3, 3, '6.9" Super Retina XDR, ProMotion 120Hz', 'Apple Silicon A19 Pro Bionic', '48MP Fusion + 48MP Ultra Wide + 48MP Telephoto', '2868 x 1320 px, 120Hz ProMotion', '8GB', '12MP TrueDepth', 'Hingga 34 jam pemutaran video', '163 x 77.6 x 8.25 mm, 225g', 'iOS 19', '5G, Wi-Fi 7, Bluetooth 5.4, USB-C 3.0', 'Titanium Aerospace, IP68'),
    (4, 4, '6.3" Super Retina XDR, ProMotion 120Hz', 'Apple Silicon A19 Pro Bionic', '48MP Fusion + 48MP Ultra Wide + 48MP Telephoto', '2622 x 1206 px, 120Hz ProMotion', '8GB', '12MP TrueDepth', 'Hingga 28 jam pemutaran video', '149.6 x 71.5 x 8.25 mm, 197g', 'iOS 19', '5G, Wi-Fi 7, Bluetooth 5.4, USB-C 3.0', 'Titanium Aerospace, IP68'),
    (5, 5, '6.6" Super Retina XDR ProMotion 120Hz', 'Apple Silicon A19 Bionic', '48MP Fusion Camera dengan 2x Optical Telephoto', '2740 x 1260 px, 120Hz', '8GB', '12MP TrueDepth', 'Hingga 25 jam pemutaran video', '158 x 75.2 x 5.8 mm, 155g', 'iOS 19', '5G, Wi-Fi 7, Bluetooth 5.4, USB-C', 'Aluminum Ultra-Light, IP68'),
    (6, 6, '6.1" Super Retina XDR ProMotion 120Hz', 'Apple Silicon A19 Bionic', '48MP Dual Fusion + 48MP Ultra Wide', '2556 x 1179 px, 120Hz ProMotion', '8GB', '12MP TrueDepth', 'Hingga 26 jam pemutaran video', '147.6 x 71.6 x 7.8 mm, 171g', 'iOS 19', '5G, Wi-Fi 7, Bluetooth 5.4, USB-C', 'Ceramic Shield gen 3, IP68'),
    (7, 7, '6.9" Super Retina XDR, ProMotion 120Hz', 'Apple Silicon A18 Pro Bionic', '48MP Main + 48MP Ultra Wide + 12MP 5x Telephoto', '2868 x 1320 px, 120Hz ProMotion', '8GB', '12MP TrueDepth', 'Hingga 33 jam pemutaran video', '163 x 77.6 x 8.25 mm, 227g', 'iOS 18', '5G, Wi-Fi 7, Bluetooth 5.3, USB-C 3.0', 'Ceramic Shield, IP68'),
    (8, 8, '6.3" Super Retina XDR, ProMotion 120Hz', 'Apple Silicon A18 Pro Bionic', '48MP Main + 48MP Ultra Wide + 12MP 5x Telephoto', '2622 x 1206 px, 120Hz ProMotion', '8GB', '12MP TrueDepth', 'Hingga 27 jam pemutaran video', '149.6 x 71.5 x 8.25 mm, 199g', 'iOS 18', '5G, Wi-Fi 7, Bluetooth 5.3, USB-C 3.0', 'Ceramic Shield, IP68'),
    (9, 9, '6.1" Super Retina XDR OLED', 'Apple Silicon A18 Bionic', '48MP Fusion + 12MP Ultra Wide (Camera Control)', '2556 x 1179 px, 2000 nits', '8GB', '12MP TrueDepth', 'Hingga 22 jam pemutaran video', '147.6 x 71.6 x 7.80 mm, 170g', 'iOS 18', '5G, Wi-Fi 7, Bluetooth 5.3, USB-C', 'Ceramic Shield, IP68'),
    (10, 10, '6.1" OLED Super Retina', 'Apple Silicon A18 Bionic', '48MP Fusion Camera OIS', '2532 x 1170 px', '8GB', '12MP TrueDepth', 'Hingga 20 jam pemutaran video', '146.7 x 71.5 x 7.8 mm, 168g', 'iOS 18', '5G, Wi-Fi 6E, Bluetooth 5.3, USB-C', 'IP68'),
    (11, 11, '6.7" Super Retina XDR, ProMotion 120Hz', 'Apple Silicon A17 Pro Bionic', '48MP Main + 12MP Ultra Wide + 12MP 5x Telephoto', '2796 x 1290 px, 120Hz ProMotion', '8GB', '12MP TrueDepth', 'Hingga 29 jam pemutaran video', '159.9 x 76.7 x 8.25 mm, 221g', 'iOS 17', '5G, Wi-Fi 6E, Bluetooth 5.3, USB-C 3.0', 'Titanium, IP68'),
    (12, 12, '6.1" Super Retina XDR, ProMotion 120Hz', 'Apple Silicon A17 Pro Bionic', '48MP Main + 12MP Ultra Wide + 12MP 3x Telephoto', '2556 x 1179 px, 120Hz ProMotion', '8GB', '12MP TrueDepth', 'Hingga 23 jam pemutaran video', '146.6 x 70.6 x 8.25 mm, 187g', 'iOS 17', '5G, Wi-Fi 6E, Bluetooth 5.3, USB-C 3.0', 'Titanium, IP68'),
    (13, 13, '6.7" Super Retina XDR, Dynamic Island', 'Apple Silicon A16 Bionic', '48MP Main + 12MP Ultra Wide', '2796 x 1290 px', '6GB', '12MP TrueDepth', 'Hingga 26 jam pemutaran video', '160.9 x 77.8 x 7.80 mm, 201g', 'iOS 17', '5G, Wi-Fi 6, Bluetooth 5.3, USB-C', 'Ceramic Shield, IP68'),
    (14, 14, '6.1" Super Retina XDR, Dynamic Island', 'Apple Silicon A16 Bionic', '48MP Main + 12MP Ultra Wide', '2556 x 1179 px', '6GB', '12MP TrueDepth', 'Hingga 20 jam pemutaran video', '147.6 x 71.6 x 7.80 mm, 171g', 'iOS 17', '5G, Wi-Fi 6, Bluetooth 5.3, USB-C', 'Ceramic Shield, IP68'),
    (15, 15, '6.7" Super Retina XDR, Dynamic Island 120Hz', 'Apple Silicon A16 Bionic', '48MP Main + 12MP Ultra Wide + 12MP 3x Telephoto', '2796 x 1290 px, 120Hz ProMotion', '6GB', '12MP TrueDepth', 'Hingga 29 jam pemutaran video', '160.7 x 77.6 x 7.85 mm, 240g', 'iOS 16', '5G, Wi-Fi 6, Bluetooth 5.3, Lightning', 'Stainless Steel, IP68'),
    (16, 16, '6.7" Super Retina XDR OLED', 'Apple Silicon A15 Bionic (5-core GPU)', '12MP Main + 12MP Ultra Wide Photonic Engine', '2778 x 1284 px', '6GB', '12MP TrueDepth', 'Hingga 26 jam pemutaran video', '160.8 x 78.1 x 7.80 mm, 203g', 'iOS 16', '5G, Wi-Fi 6, Bluetooth 5.3, Lightning', 'Ceramic Shield, IP68'),
    (17, 17, '6.1" Super Retina XDR OLED', 'Apple Silicon A15 Bionic (5-core GPU)', '12MP Main + 12MP Ultra Wide Photonic Engine', '2532 x 1170 px', '6GB', '12MP TrueDepth', 'Hingga 20 jam pemutaran video', '146.7 x 71.5 x 7.80 mm, 172g', 'iOS 16', '5G, Wi-Fi 6, Bluetooth 5.3, Lightning', 'Ceramic Shield, IP68'),
    (18, 18, '6.7" Super Retina XDR ProMotion 120Hz', 'Apple Silicon A15 Bionic (5-core GPU)', '12MP Main + 12MP Ultra Wide + 12MP 3x Telephoto', '2778 x 1284 px, 120Hz ProMotion', '6GB', '12MP TrueDepth', 'Hingga 28 jam pemutaran video', '160.8 x 78.1 x 7.65 mm, 238g', 'iOS 15', '5G, Wi-Fi 6, Bluetooth 5.0, Lightning', 'Stainless Steel, IP68'),
    (19, 19, '6.1" Super Retina XDR ProMotion 120Hz', 'Apple Silicon A15 Bionic (5-core GPU)', '12MP Pro Triple System (Telephoto, Wide, Ultra Wide)', '2532 x 1170 px, 120Hz ProMotion', '6GB', '12MP TrueDepth', 'Hingga 22 jam pemutaran video', '146.7 x 71.5 x 7.65 mm, 204g', 'iOS 15', '5G, Wi-Fi 6, Bluetooth 5.0, Lightning', 'Ceramic Shield, IP68'),
    (20, 20, '6.1" Super Retina XDR OLED', 'Apple Silicon A15 Bionic (4-core GPU)', '12MP Main (Sensor-shift OIS) + 12MP Ultra Wide', '2532 x 1170 px', '4GB', '12MP TrueDepth', 'Hingga 19 jam pemutaran video', '146.7 x 71.5 x 7.65 mm, 173g', 'iOS 15', '5G, Wi-Fi 6, Bluetooth 5.0, Lightning', 'Ceramic Shield, IP68'),
    (21, 21, '6.7" Super Retina XDR OLED', 'Apple Silicon A14 Bionic', '12MP Triple System + LiDAR Scanner', '2778 x 1284 px', '6GB', '12MP TrueDepth', 'Hingga 20 jam pemutaran video', '160.8 x 78.1 x 7.4 mm, 226g', 'iOS 14', '5G, Wi-Fi 6, Bluetooth 5.0, Lightning', 'Ceramic Shield, IP68'),
    (22, 22, '6.1" Super Retina XDR OLED', 'Apple Silicon A14 Bionic', '12MP Dual Ultra Wide & Wide', '2532 x 1170 px', '4GB', '12MP TrueDepth', 'Hingga 17 jam pemutaran video', '146.7 x 71.5 x 7.4 mm, 162g', 'iOS 14', '5G, Wi-Fi 6, Bluetooth 5.0, Lightning', 'Ceramic Shield, IP68'),
    (23, 23, '6.5" Super Retina XDR OLED', 'Apple Silicon A13 Bionic', '12MP Triple Camera (Ultra Wide, Wide, Telephoto)', '2688 x 1242 px', '4GB', '12MP TrueDepth', 'Hingga 20 jam pemutaran video', '158 x 77.8 x 8.1 mm, 226g', 'iOS 13', '4G LTE Advanced, Wi-Fi 6, Bluetooth 5.0', 'IP68'),
    (24, 24, '6.1" Liquid Retina HD', 'Apple Silicon A13 Bionic', '12MP Dual Ultra Wide & Wide', '1792 x 828 px', '4GB', '12MP TrueDepth', 'Hingga 17 jam pemutaran video', '150.9 x 75.7 x 8.3 mm, 194g', 'iOS 13', '4G LTE Advanced, Wi-Fi 6, Bluetooth 5.0', 'IP68'),
    (25, 25, '4.7" Retina HD', 'Apple Silicon A15 Bionic', '12MP Wide Camera Smart HDR 4', '1334 x 750 px', '4GB', '7MP FaceTime HD', 'Hingga 15 jam pemutaran video', '138.4 x 67.3 x 7.3 mm, 144g', 'iOS 15', '5G, Wi-Fi 6, Bluetooth 5.0', 'IP67'),
    (26, 26, '6.5" Super Retina OLED', 'Apple Silicon A12 Bionic', '12MP Dual Camera (Wide & Telephoto)', '2688 x 1242 px', '4GB', '7MP TrueDepth', 'Hingga 15 jam pemutaran video', '157.5 x 77.4 x 7.7 mm, 208g', 'iOS 12', '4G LTE Advanced, Wi-Fi 5, Bluetooth 5.0', 'IP68'),
    (27, 27, '6.1" Liquid Retina HD', 'Apple Silicon A12 Bionic', '12MP Wide Camera Portrait Mode', '1792 x 828 px', '3GB', '7MP TrueDepth', 'Hingga 16 jam pemutaran video', '150.9 x 75.7 x 8.3 mm, 194g', 'iOS 12', '4G LTE Advanced, Wi-Fi 5, Bluetooth 5.0', 'IP67'),
    (28, 28, '5.8" Super Retina OLED', 'Apple Silicon A11 Bionic', '12MP Dual Camera (Wide & Telephoto) Dual OIS', '2436 x 1125 px', '3GB', '7MP TrueDepth', 'Hingga 13 jam pemutaran video', '143.6 x 70.9 x 7.7 mm, 174g', 'iOS 11', '4G LTE, Wi-Fi 5, Bluetooth 5.0', 'IP67')
ON CONFLICT (id) DO UPDATE SET display_size = EXCLUDED.display_size, chipset = EXCLUDED.chipset, camera_rear = EXCLUDED.camera_rear;

-- ---------------------------------------------------------------------
-- 7. TABEL: product_variants (Kombinasi Kapasitas, Warna, Harga & Stok Baru)
-- ---------------------------------------------------------------------
INSERT INTO product_variants (id, product_id, storage, color_name, color_hex, price, stock, variant_image) VALUES
    (1, 1, '256GB', 'Deep Crimson', '#581845', 25999000, 13, 'assets/img/productNew/iphone-18-pro-max-deep-crimson.webp'),
    (2, 1, '512GB', 'Deep Crimson', '#581845', 28999000, 13, 'assets/img/productNew/iphone-18-pro-max-deep-crimson.webp'),
    (3, 1, '1TB', 'Deep Crimson', '#581845', 32999000, 26, 'assets/img/productNew/iphone-18-pro-max-deep-crimson.webp'),
    (4, 1, '128GB', 'Deep Crimson', '#581845', 24999000, 26, 'assets/img/productNew/iphone-18-pro-max-deep-crimson.webp'),
    (5, 1, '256GB', 'Ice Blue', '#A8BDD4', 25999000, 20, 'assets/img/productNew/iphone-18-pro-max-ice-blue-titanium.webp'),
    (6, 1, '512GB', 'Ice Blue', '#A8BDD4', 28999000, 20, 'assets/img/productNew/iphone-18-pro-max-ice-blue-titanium.webp'),
    (7, 1, '1TB', 'Ice Blue', '#A8BDD4', 32999000, 20, 'assets/img/productNew/iphone-18-pro-max-ice-blue-titanium.webp'),
    (8, 1, '128GB', 'Ice Blue', '#A8BDD4', 24999000, 20, 'assets/img/productNew/iphone-18-pro-max-ice-blue-titanium.webp'),
    (9, 1, '256GB', 'Platinum', '#D5D4D0', 25999000, 12, 'assets/img/productNew/iphone-18-pro-max-platinum-titanium.webp'),
    (10, 1, '512GB', 'Platinum', '#D5D4D0', 28999000, 6, 'assets/img/productNew/iphone-18-pro-max-platinum-titanium.webp'),
    (11, 1, '1TB', 'Platinum', '#D5D4D0', 32999000, 6, 'assets/img/productNew/iphone-18-pro-max-platinum-titanium.webp'),
    (12, 1, '128GB', 'Platinum', '#D5D4D0', 24999000, 6, 'assets/img/productNew/iphone-18-pro-max-platinum-titanium.webp'),
    (13, 1, '256GB', 'Obsidian Black', '#202022', 25999000, 12, 'assets/img/productNew/iphone-18-pro-max-obsidian-black.webp'),
    (14, 1, '512GB', 'Obsidian Black', '#202022', 28999000, 6, 'assets/img/productNew/iphone-18-pro-max-obsidian-black.webp'),
    (15, 1, '1TB', 'Obsidian Black', '#202022', 32999000, 6, 'assets/img/productNew/iphone-18-pro-max-obsidian-black.webp'),
    (16, 1, '128GB', 'Obsidian Black', '#202022', 24999000, 6, 'assets/img/productNew/iphone-18-pro-max-obsidian-black.webp'),
    (17, 2, '128GB', 'Deep Crimson', '#581845', 22499000, 21, 'assets/img/productNew/iphone-18-pro-deep-crimson.webp'),
    (18, 2, '256GB', 'Deep Crimson', '#581845', 24499000, 21, 'assets/img/productNew/iphone-18-pro-deep-crimson.webp'),
    (19, 2, '512GB', 'Deep Crimson', '#581845', 27999000, 21, 'assets/img/productNew/iphone-18-pro-deep-crimson.webp'),
    (20, 2, '128GB', 'Ice Blue', '#A8BDD4', 22499000, 8, 'assets/img/productNew/iphone-18-pro-ice-blue-titanium.webp'),
    (21, 2, '256GB', 'Ice Blue', '#A8BDD4', 24499000, 8, 'assets/img/productNew/iphone-18-pro-ice-blue-titanium.webp'),
    (22, 2, '512GB', 'Ice Blue', '#A8BDD4', 27999000, 8, 'assets/img/productNew/iphone-18-pro-ice-blue-titanium.webp'),
    (23, 2, '128GB', 'Platinum', '#D5D4D0', 22499000, 15, 'assets/img/productNew/iphone-18-pro-platinum-titanium.webp'),
    (24, 2, '256GB', 'Platinum', '#D5D4D0', 24499000, 15, 'assets/img/productNew/iphone-18-pro-platinum-titanium.webp'),
    (25, 2, '512GB', 'Platinum', '#D5D4D0', 27999000, 15, 'assets/img/productNew/iphone-18-pro-platinum-titanium.webp'),
    (26, 2, '128GB', 'Obsidian Black', '#202022', 22499000, 22, 'assets/img/productNew/iphone-18-pro-obsidian-black.webp'),
    (27, 2, '256GB', 'Obsidian Black', '#202022', 24499000, 22, 'assets/img/productNew/iphone-18-pro-obsidian-black.webp'),
    (28, 2, '512GB', 'Obsidian Black', '#202022', 27999000, 22, 'assets/img/productNew/iphone-18-pro-obsidian-black.webp'),
    (29, 3, '256GB', 'Cosmic Amber', '#2F2F31', 23999000, 18, 'assets/img/productNew/iphone-17-pro-max-cosmic-amber.webp'),
    (30, 3, '512GB', 'Cosmic Amber', '#2F2F31', 26999000, 18, 'assets/img/productNew/iphone-17-pro-max-cosmic-amber.webp'),
    (31, 3, '1TB', 'Cosmic Amber', '#2F2F31', 30999000, 18, 'assets/img/productNew/iphone-17-pro-max-cosmic-amber.webp'),
    (32, 3, '256GB', 'Deep Blue', '#2F2F31', 23999000, 5, 'assets/img/productNew/iphone-17-pro-max-deep-blue-titanium.webp'),
    (33, 3, '512GB', 'Deep Blue', '#2F2F31', 26999000, 5, 'assets/img/productNew/iphone-17-pro-max-deep-blue-titanium.webp'),
    (34, 3, '1TB', 'Deep Blue', '#2F2F31', 30999000, 5, 'assets/img/productNew/iphone-17-pro-max-deep-blue-titanium.webp'),
    (35, 3, '256GB', 'Silver', '#E3E4E5', 23999000, 12, 'assets/img/productNew/iphone-17-pro-max-silver-titanium.webp'),
    (36, 3, '512GB', 'Silver', '#E3E4E5', 26999000, 12, 'assets/img/productNew/iphone-17-pro-max-silver-titanium.webp'),
    (37, 3, '1TB', 'Silver', '#E3E4E5', 30999000, 12, 'assets/img/productNew/iphone-17-pro-max-silver-titanium.webp'),
    (38, 4, '128GB', 'Cosmic Amber', '#2F2F31', 20499000, 18, 'assets/img/productNew/iphone-17-pro-cosmic-amber.webp'),
    (39, 4, '256GB', 'Cosmic Amber', '#2F2F31', 22499000, 18, 'assets/img/productNew/iphone-17-pro-cosmic-amber.webp'),
    (40, 4, '512GB', 'Cosmic Amber', '#2F2F31', 25499000, 18, 'assets/img/productNew/iphone-17-pro-cosmic-amber.webp'),
    (41, 4, '128GB', 'Deep Blue', '#2F2F31', 20499000, 5, 'assets/img/productNew/iphone-17-pro-deep-blue-titanium.webp'),
    (42, 4, '256GB', 'Deep Blue', '#2F2F31', 22499000, 5, 'assets/img/productNew/iphone-17-pro-deep-blue-titanium.webp'),
    (43, 4, '512GB', 'Deep Blue', '#2F2F31', 25499000, 5, 'assets/img/productNew/iphone-17-pro-deep-blue-titanium.webp'),
    (44, 4, '128GB', 'Silver', '#E3E4E5', 20499000, 12, 'assets/img/productNew/iphone-17-pro-silver-titanium.webp'),
    (45, 4, '256GB', 'Silver', '#E3E4E5', 22499000, 12, 'assets/img/productNew/iphone-17-pro-silver-titanium.webp'),
    (46, 4, '512GB', 'Silver', '#E3E4E5', 25499000, 12, 'assets/img/productNew/iphone-17-pro-silver-titanium.webp'),
    (47, 5, '128GB', 'Cloud Blue', '#2F2F31', 16999000, 18, 'assets/img/productNew/iphone-17-air-cloud-blue.webp'),
    (48, 5, '256GB', 'Cloud Blue', '#2F2F31', 18499000, 18, 'assets/img/productNew/iphone-17-air-cloud-blue.webp'),
    (49, 5, '512GB', 'Cloud Blue', '#2F2F31', 20999000, 18, 'assets/img/productNew/iphone-17-air-cloud-blue.webp'),
    (50, 5, '128GB', 'Starlight', '#F5F2EB', 16999000, 5, 'assets/img/productNew/iphone-17-air-starlight.webp'),
    (51, 5, '256GB', 'Starlight', '#F5F2EB', 18499000, 5, 'assets/img/productNew/iphone-17-air-starlight.webp'),
    (52, 5, '512GB', 'Starlight', '#F5F2EB', 20999000, 5, 'assets/img/productNew/iphone-17-air-starlight.webp'),
    (53, 5, '128GB', 'Space Black', '#242426', 16999000, 12, 'assets/img/productNew/iphone-17-air-space-black.webp'),
    (54, 5, '256GB', 'Space Black', '#242426', 18499000, 12, 'assets/img/productNew/iphone-17-air-space-black.webp'),
    (55, 5, '512GB', 'Space Black', '#242426', 20999000, 12, 'assets/img/productNew/iphone-17-air-space-black.webp'),
    (56, 6, '128GB', 'Black', '#1F2024', 15499000, 24, 'assets/img/productNew/iphone-17-black.webp'),
    (57, 6, '256GB', 'Black', '#1F2024', 16999000, 24, 'assets/img/productNew/iphone-17-black.webp'),
    (58, 6, '512GB', 'Black', '#1F2024', 19499000, 24, 'assets/img/productNew/iphone-17-black.webp'),
    (59, 6, '128GB', 'White', '#F9F6EF', 15499000, 11, 'assets/img/productNew/iphone-17-white.webp'),
    (60, 6, '256GB', 'White', '#F9F6EF', 16999000, 11, 'assets/img/productNew/iphone-17-white.webp'),
    (61, 6, '512GB', 'White', '#F9F6EF', 19499000, 11, 'assets/img/productNew/iphone-17-white.webp'),
    (62, 6, '128GB', 'Lavender', '#2F2F31', 15499000, 18, 'assets/img/productNew/iphone-17-lavender.webp'),
    (63, 6, '256GB', 'Lavender', '#2F2F31', 16999000, 18, 'assets/img/productNew/iphone-17-lavender.webp'),
    (64, 6, '512GB', 'Lavender', '#2F2F31', 19499000, 18, 'assets/img/productNew/iphone-17-lavender.webp'),
    (65, 6, '128GB', 'Mist Blue', '#2F2F31', 15499000, 5, 'assets/img/productNew/iphone-17-mist-blue.webp'),
    (66, 6, '256GB', 'Mist Blue', '#2F2F31', 16999000, 5, 'assets/img/productNew/iphone-17-mist-blue.webp'),
    (67, 6, '512GB', 'Mist Blue', '#2F2F31', 19499000, 5, 'assets/img/productNew/iphone-17-mist-blue.webp'),
    (68, 6, '128GB', 'Sage Green', '#2F2F31', 15499000, 12, 'assets/img/productNew/iphone-17-sage-green.webp'),
    (69, 6, '256GB', 'Sage Green', '#2F2F31', 16999000, 12, 'assets/img/productNew/iphone-17-sage-green.webp'),
    (70, 6, '512GB', 'Sage Green', '#2F2F31', 19499000, 12, 'assets/img/productNew/iphone-17-sage-green.webp'),
    (71, 7, '256GB', 'Black Titanium', '#2F2F31', 21999000, 11, 'assets/img/productNew/iphone-16-pro-max-black-titanium.webp'),
    (72, 7, '512GB', 'Black Titanium', '#2F2F31', 24999000, 11, 'assets/img/productNew/iphone-16-pro-max-black-titanium.webp'),
    (73, 7, '1TB', 'Black Titanium', '#2F2F31', 27999000, 11, 'assets/img/productNew/iphone-16-pro-max-black-titanium.webp'),
    (74, 7, '256GB', 'White Titanium', '#F2F1ED', 21999000, 18, 'assets/img/productNew/iphone-16-pro-max-white-titanium.webp'),
    (75, 7, '512GB', 'White Titanium', '#F2F1ED', 24999000, 18, 'assets/img/productNew/iphone-16-pro-max-white-titanium.webp'),
    (76, 7, '1TB', 'White Titanium', '#F2F1ED', 27999000, 18, 'assets/img/productNew/iphone-16-pro-max-white-titanium.webp'),
    (77, 7, '256GB', 'Desert Titanium', '#C4A582', 21999000, 5, 'assets/img/productNew/iphone-16-pro-max-desert-titanium.webp'),
    (78, 7, '512GB', 'Desert Titanium', '#C4A582', 24999000, 5, 'assets/img/productNew/iphone-16-pro-max-desert-titanium.webp'),
    (79, 7, '1TB', 'Desert Titanium', '#C4A582', 27999000, 5, 'assets/img/productNew/iphone-16-pro-max-desert-titanium.webp'),
    (80, 7, '256GB', 'Natural Titanium', '#8F8A81', 21999000, 12, 'assets/img/productNew/iphone-16-pro-max-natural-titanium.webp'),
    (81, 7, '512GB', 'Natural Titanium', '#8F8A81', 24999000, 12, 'assets/img/productNew/iphone-16-pro-max-natural-titanium.webp'),
    (82, 7, '1TB', 'Natural Titanium', '#8F8A81', 27999000, 12, 'assets/img/productNew/iphone-16-pro-max-natural-titanium.webp'),
    (83, 8, '128GB', 'Black Titanium', '#2F2F31', 18499000, 6, 'assets/img/productNew/iphone-16-pro-black-titanium.webp'),
    (84, 8, '256GB', 'Black Titanium', '#2F2F31', 19999000, 6, 'assets/img/productNew/iphone-16-pro-black-titanium.webp'),
    (85, 8, '512GB', 'Black Titanium', '#2F2F31', 22999000, 6, 'assets/img/productNew/iphone-16-pro-black-titanium.webp'),
    (86, 8, '128GB', 'White Titanium', '#F2F1ED', 18499000, 13, 'assets/img/productNew/iphone-16-pro-white-titanium.webp'),
    (87, 8, '256GB', 'White Titanium', '#F2F1ED', 19999000, 13, 'assets/img/productNew/iphone-16-pro-white-titanium.webp'),
    (88, 8, '512GB', 'White Titanium', '#F2F1ED', 22999000, 13, 'assets/img/productNew/iphone-16-pro-white-titanium.webp'),
    (89, 8, '128GB', 'Desert Titanium', '#C4A582', 18499000, 20, 'assets/img/productNew/iphone-16-pro-desert-titanium.webp'),
    (90, 8, '256GB', 'Desert Titanium', '#C4A582', 19999000, 20, 'assets/img/productNew/iphone-16-pro-desert-titanium.webp'),
    (91, 8, '512GB', 'Desert Titanium', '#C4A582', 22999000, 20, 'assets/img/productNew/iphone-16-pro-desert-titanium.webp'),
    (92, 8, '128GB', 'Natural Titanium', '#8F8A81', 18499000, 7, 'assets/img/productNew/iphone-16-pro-natural-titanium.webp'),
    (93, 8, '256GB', 'Natural Titanium', '#8F8A81', 19999000, 7, 'assets/img/productNew/iphone-16-pro-natural-titanium.webp'),
    (94, 8, '512GB', 'Natural Titanium', '#8F8A81', 22999000, 7, 'assets/img/productNew/iphone-16-pro-natural-titanium.webp'),
    (95, 9, '128GB', 'Ultramarine', '#50638E', 13999000, 6, 'assets/img/productNew/iphone-16-ultramarine.webp'),
    (96, 9, '256GB', 'Ultramarine', '#50638E', 15499000, 6, 'assets/img/productNew/iphone-16-ultramarine.webp'),
    (97, 9, '512GB', 'Ultramarine', '#50638E', 17999000, 6, 'assets/img/productNew/iphone-16-ultramarine.webp'),
    (98, 9, '128GB', 'Teal', '#A0C5C5', 13999000, 13, 'assets/img/productNew/iphone-16-teal.webp'),
    (99, 9, '256GB', 'Teal', '#A0C5C5', 15499000, 13, 'assets/img/productNew/iphone-16-teal.webp'),
    (100, 9, '512GB', 'Teal', '#A0C5C5', 17999000, 13, 'assets/img/productNew/iphone-16-teal.webp'),
    (101, 9, '128GB', 'Pink', '#E8C5C8', 13999000, 20, 'assets/img/productNew/iphone-16-pink.webp'),
    (102, 9, '256GB', 'Pink', '#E8C5C8', 15499000, 20, 'assets/img/productNew/iphone-16-pink.webp'),
    (103, 9, '512GB', 'Pink', '#E8C5C8', 17999000, 20, 'assets/img/productNew/iphone-16-pink.webp'),
    (104, 9, '128GB', 'White', '#F9F6EF', 13999000, 7, 'assets/img/productNew/iphone-16-white.webp'),
    (105, 9, '256GB', 'White', '#F9F6EF', 15499000, 7, 'assets/img/productNew/iphone-16-white.webp'),
    (106, 9, '512GB', 'White', '#F9F6EF', 17999000, 7, 'assets/img/productNew/iphone-16-white.webp'),
    (107, 9, '128GB', 'Black', '#1F2024', 13999000, 14, 'assets/img/productNew/iphone-16-black.webp'),
    (108, 9, '256GB', 'Black', '#1F2024', 15499000, 14, 'assets/img/productNew/iphone-16-black.webp'),
    (109, 9, '512GB', 'Black', '#1F2024', 17999000, 14, 'assets/img/productNew/iphone-16-black.webp'),
    (110, 10, '128GB', 'Starlight', '#F5F2EB', 9999000, 23, 'assets/img/productNew/iphone-16e-white.webp'),
    (111, 10, '256GB', 'Starlight', '#F5F2EB', 11499000, 23, 'assets/img/productNew/iphone-16e-white.webp'),
    (112, 10, '128GB', 'Midnight', '#1B242F', 9999000, 10, 'assets/img/productNew/iphone-16e-black.webp'),
    (113, 10, '256GB', 'Midnight', '#1B242F', 11499000, 10, 'assets/img/productNew/iphone-16e-black.webp'),
    (114, 11, '256GB', 'Natural Titanium', '#8F8A81', 19499000, 20, 'assets/img/productNew/iphone-15-pro-max-natural-titanium.webp'),
    (115, 11, '512GB', 'Natural Titanium', '#8F8A81', 22499000, 20, 'assets/img/productNew/iphone-15-pro-max-natural-titanium.webp'),
    (116, 11, '1TB', 'Natural Titanium', '#8F8A81', 25499000, 20, 'assets/img/productNew/iphone-15-pro-max-natural-titanium.webp'),
    (117, 11, '256GB', 'Blue Titanium', '#3B444C', 19499000, 7, 'assets/img/productNew/iphone-15-pro-max-blue-titanium.webp'),
    (118, 11, '512GB', 'Blue Titanium', '#3B444C', 22499000, 7, 'assets/img/productNew/iphone-15-pro-max-blue-titanium.webp'),
    (119, 11, '1TB', 'Blue Titanium', '#3B444C', 25499000, 7, 'assets/img/productNew/iphone-15-pro-max-blue-titanium.webp'),
    (120, 11, '256GB', 'White Titanium', '#F2F1ED', 19499000, 14, 'assets/img/productNew/iphone-15-pro-max-white-titanium.webp'),
    (121, 11, '512GB', 'White Titanium', '#F2F1ED', 22499000, 14, 'assets/img/productNew/iphone-15-pro-max-white-titanium.webp'),
    (122, 11, '1TB', 'White Titanium', '#F2F1ED', 25499000, 14, 'assets/img/productNew/iphone-15-pro-max-white-titanium.webp'),
    (123, 11, '256GB', 'Black Titanium', '#2F2F31', 19499000, 21, 'assets/img/productNew/iphone-15-pro-max-black-titanium.webp'),
    (124, 11, '512GB', 'Black Titanium', '#2F2F31', 22499000, 21, 'assets/img/productNew/iphone-15-pro-max-black-titanium.webp'),
    (125, 11, '1TB', 'Black Titanium', '#2F2F31', 25499000, 21, 'assets/img/productNew/iphone-15-pro-max-black-titanium.webp'),
    (126, 12, '128GB', 'Natural Titanium', '#8F8A81', 16499000, 14, 'assets/img/productNew/iphone-15-pro-natural-titanium.webp'),
    (127, 12, '256GB', 'Natural Titanium', '#8F8A81', 18499000, 14, 'assets/img/productNew/iphone-15-pro-natural-titanium.webp'),
    (128, 12, '512GB', 'Natural Titanium', '#8F8A81', 21499000, 14, 'assets/img/productNew/iphone-15-pro-natural-titanium.webp'),
    (129, 12, '128GB', 'Blue Titanium', '#3B444C', 16499000, 21, 'assets/img/productNew/iphone-15-pro-blue-titanium.webp'),
    (130, 12, '256GB', 'Blue Titanium', '#3B444C', 18499000, 21, 'assets/img/productNew/iphone-15-pro-blue-titanium.webp'),
    (131, 12, '512GB', 'Blue Titanium', '#3B444C', 21499000, 21, 'assets/img/productNew/iphone-15-pro-blue-titanium.webp'),
    (132, 12, '128GB', 'White Titanium', '#F2F1ED', 16499000, 8, 'assets/img/productNew/iphone-15-pro-white-titanium.webp'),
    (133, 12, '256GB', 'White Titanium', '#F2F1ED', 18499000, 8, 'assets/img/productNew/iphone-15-pro-white-titanium.webp'),
    (134, 12, '512GB', 'White Titanium', '#F2F1ED', 21499000, 8, 'assets/img/productNew/iphone-15-pro-white-titanium.webp'),
    (135, 12, '128GB', 'Black Titanium', '#2F2F31', 16499000, 15, 'assets/img/productNew/iphone-15-pro-black-titanium.webp'),
    (136, 12, '256GB', 'Black Titanium', '#2F2F31', 18499000, 15, 'assets/img/productNew/iphone-15-pro-black-titanium.webp'),
    (137, 12, '512GB', 'Black Titanium', '#2F2F31', 21499000, 15, 'assets/img/productNew/iphone-15-pro-black-titanium.webp'),
    (138, 13, '128GB', 'Pink', '#E8C5C8', 13499000, 18, 'assets/img/productNew/iphone-15-plus-pink.webp'),
    (139, 13, '256GB', 'Pink', '#E8C5C8', 14999000, 18, 'assets/img/productNew/iphone-15-plus-pink.webp'),
    (140, 13, '512GB', 'Pink', '#E8C5C8', 17499000, 18, 'assets/img/productNew/iphone-15-plus-pink.webp'),
    (141, 13, '128GB', 'Black', '#1F2024', 13499000, 5, 'assets/img/productNew/iphone-15-black.webp'),
    (142, 13, '256GB', 'Black', '#1F2024', 14999000, 5, 'assets/img/productNew/iphone-15-black.webp'),
    (143, 13, '512GB', 'Black', '#1F2024', 17499000, 5, 'assets/img/productNew/iphone-15-black.webp'),
    (144, 13, '128GB', 'Blue', '#A0B4C8', 13499000, 12, 'assets/img/productNew/iphone-15-blue.webp'),
    (145, 13, '256GB', 'Blue', '#A0B4C8', 14999000, 12, 'assets/img/productNew/iphone-15-blue.webp'),
    (146, 13, '512GB', 'Blue', '#A0B4C8', 17499000, 12, 'assets/img/productNew/iphone-15-blue.webp'),
    (147, 13, '128GB', 'Green', '#D1DEC9', 13499000, 19, 'assets/img/productNew/iphone-15-green.webp'),
    (148, 13, '256GB', 'Green', '#D1DEC9', 14999000, 19, 'assets/img/productNew/iphone-15-green.webp'),
    (149, 13, '512GB', 'Green', '#D1DEC9', 17499000, 19, 'assets/img/productNew/iphone-15-green.webp'),
    (150, 13, '128GB', 'Yellow', '#F5E488', 13499000, 6, 'assets/img/productNew/iphone-15-yellow.webp'),
    (151, 13, '256GB', 'Yellow', '#F5E488', 14999000, 6, 'assets/img/productNew/iphone-15-yellow.webp'),
    (152, 13, '512GB', 'Yellow', '#F5E488', 17499000, 6, 'assets/img/productNew/iphone-15-yellow.webp'),
    (153, 14, '128GB', 'Black', '#1F2024', 11499000, 16, 'assets/img/productNew/iphone-15-black.webp'),
    (154, 14, '256GB', 'Black', '#1F2024', 12999000, 16, 'assets/img/productNew/iphone-15-black.webp'),
    (155, 14, '512GB', 'Black', '#1F2024', 15499000, 16, 'assets/img/productNew/iphone-15-black.webp'),
    (156, 14, '128GB', 'Blue', '#A0B4C8', 11499000, 23, 'assets/img/productNew/iphone-15-blue.webp'),
    (157, 14, '256GB', 'Blue', '#A0B4C8', 12999000, 23, 'assets/img/productNew/iphone-15-blue.webp'),
    (158, 14, '512GB', 'Blue', '#A0B4C8', 15499000, 23, 'assets/img/productNew/iphone-15-blue.webp'),
    (159, 14, '128GB', 'Green', '#D1DEC9', 11499000, 10, 'assets/img/productNew/iphone-15-green.webp'),
    (160, 14, '256GB', 'Green', '#D1DEC9', 12999000, 10, 'assets/img/productNew/iphone-15-green.webp'),
    (161, 14, '512GB', 'Green', '#D1DEC9', 15499000, 10, 'assets/img/productNew/iphone-15-green.webp'),
    (162, 14, '128GB', 'Yellow', '#F5E488', 11499000, 17, 'assets/img/productNew/iphone-15-yellow.webp'),
    (163, 14, '256GB', 'Yellow', '#F5E488', 12999000, 17, 'assets/img/productNew/iphone-15-yellow.webp'),
    (164, 14, '512GB', 'Yellow', '#F5E488', 15499000, 17, 'assets/img/productNew/iphone-15-yellow.webp'),
    (165, 14, '128GB', 'Pink', '#E8C5C8', 11499000, 24, 'assets/img/productNew/iphone-15-pink.webp'),
    (166, 14, '256GB', 'Pink', '#E8C5C8', 12999000, 24, 'assets/img/productNew/iphone-15-pink.webp'),
    (167, 14, '512GB', 'Pink', '#E8C5C8', 15499000, 24, 'assets/img/productNew/iphone-15-pink.webp'),
    (168, 15, '128GB', 'Deep Purple', '#473F4F', 16999000, 5, 'assets/img/productNew/iphone-14-pro-max-deep-purple.webp'),
    (169, 15, '256GB', 'Deep Purple', '#473F4F', 18999000, 5, 'assets/img/productNew/iphone-14-pro-max-deep-purple.webp'),
    (170, 15, '512GB', 'Deep Purple', '#473F4F', 21999000, 5, 'assets/img/productNew/iphone-14-pro-max-deep-purple.webp'),
    (171, 15, '128GB', 'Space Black', '#242426', 16999000, 12, 'assets/img/productNew/iphone-14-pro-max-space-black.webp'),
    (172, 15, '256GB', 'Space Black', '#242426', 18999000, 12, 'assets/img/productNew/iphone-14-pro-max-space-black.webp'),
    (173, 15, '512GB', 'Space Black', '#242426', 21999000, 12, 'assets/img/productNew/iphone-14-pro-max-space-black.webp'),
    (174, 15, '128GB', 'Gold', '#F3E5C8', 16999000, 19, 'assets/img/productNew/iphone-14-pro-max-gold.webp'),
    (175, 15, '256GB', 'Gold', '#F3E5C8', 18999000, 19, 'assets/img/productNew/iphone-14-pro-max-gold.webp'),
    (176, 15, '512GB', 'Gold', '#F3E5C8', 21999000, 19, 'assets/img/productNew/iphone-14-pro-max-gold.webp'),
    (177, 15, '128GB', 'Silver', '#E3E4E5', 16999000, 6, 'assets/img/productNew/iphone-14-pro-max-silver.webp'),
    (178, 15, '256GB', 'Silver', '#E3E4E5', 18999000, 6, 'assets/img/productNew/iphone-14-pro-max-silver.webp'),
    (179, 15, '512GB', 'Silver', '#E3E4E5', 21999000, 6, 'assets/img/productNew/iphone-14-pro-max-silver.webp'),
    (180, 17, '128GB', 'Midnight', '#1B242F', 9999000, 14, 'assets/img/productNew/iphone-14-midnight.webp'),
    (181, 17, '256GB', 'Midnight', '#1B242F', 11499000, 14, 'assets/img/productNew/iphone-14-midnight.webp'),
    (182, 17, '128GB', 'Starlight', '#F5F2EB', 9999000, 21, 'assets/img/productNew/iphone-14-starlight.webp'),
    (183, 17, '256GB', 'Starlight', '#F5F2EB', 11499000, 21, 'assets/img/productNew/iphone-14-starlight.webp'),
    (184, 17, '128GB', 'Blue', '#A0B4C8', 9999000, 8, 'assets/img/productNew/iphone-14-blue.webp'),
    (185, 17, '256GB', 'Blue', '#A0B4C8', 11499000, 8, 'assets/img/productNew/iphone-14-blue.webp'),
    (186, 17, '128GB', 'Purple', '#BDB3CB', 9999000, 15, 'assets/img/productNew/iphone-14-purple.webp'),
    (187, 17, '256GB', 'Purple', '#BDB3CB', 11499000, 15, 'assets/img/productNew/iphone-14-purple.webp'),
    (188, 17, '128GB', 'Yellow', '#F5E488', 9999000, 22, 'assets/img/productNew/iphone-14-yellow.webp'),
    (189, 17, '256GB', 'Yellow', '#F5E488', 11499000, 22, 'assets/img/productNew/iphone-14-yellow.webp'),
    (190, 17, '128GB', '(PRODUCT)RED', '#2F2F31', 9999000, 9, 'assets/img/productNew/iphone-14-red.webp'),
    (191, 17, '256GB', '(PRODUCT)RED', '#2F2F31', 11499000, 9, 'assets/img/productNew/iphone-14-red.webp'),
    (192, 18, '128GB', 'Sierra Blue', '#9BB5CE', 14499000, 6, 'assets/img/productNew/iphone-13-pro-max-sierra-blue.webp'),
    (193, 18, '256GB', 'Sierra Blue', '#9BB5CE', 15999000, 6, 'assets/img/productNew/iphone-13-pro-max-sierra-blue.webp'),
    (194, 18, '512GB', 'Sierra Blue', '#9BB5CE', 17999000, 6, 'assets/img/productNew/iphone-13-pro-max-sierra-blue.webp'),
    (195, 18, '128GB', 'Graphite', '#54524F', 14499000, 13, 'assets/img/productNew/iphone-13-pro-max-graphite.webp'),
    (196, 18, '256GB', 'Graphite', '#54524F', 15999000, 13, 'assets/img/productNew/iphone-13-pro-max-graphite.webp'),
    (197, 18, '512GB', 'Graphite', '#54524F', 17999000, 13, 'assets/img/productNew/iphone-13-pro-max-graphite.webp'),
    (198, 18, '128GB', 'Gold', '#F3E5C8', 14499000, 20, 'assets/img/productNew/iphone-13-pro-max-gold.webp'),
    (199, 18, '256GB', 'Gold', '#F3E5C8', 15999000, 20, 'assets/img/productNew/iphone-13-pro-max-gold.webp'),
    (200, 18, '512GB', 'Gold', '#F3E5C8', 17999000, 20, 'assets/img/productNew/iphone-13-pro-max-gold.webp'),
    (201, 18, '128GB', 'Silver', '#E3E4E5', 14499000, 7, 'assets/img/productNew/iphone-13-pro-max-silver.webp'),
    (202, 18, '256GB', 'Silver', '#E3E4E5', 15999000, 7, 'assets/img/productNew/iphone-13-pro-max-silver.webp'),
    (203, 18, '512GB', 'Silver', '#E3E4E5', 17999000, 7, 'assets/img/productNew/iphone-13-pro-max-silver.webp'),
    (204, 20, '128GB', 'Midnight', '#1B242F', 8499000, 15, 'assets/img/productNew/iphone-13-midnight.webp'),
    (205, 20, '256GB', 'Midnight', '#1B242F', 9999000, 15, 'assets/img/productNew/iphone-13-midnight.webp'),
    (206, 20, '128GB', 'Starlight', '#F5F2EB', 8499000, 22, 'assets/img/productNew/iphone-13-starlight.webp'),
    (207, 20, '256GB', 'Starlight', '#F5F2EB', 9999000, 22, 'assets/img/productNew/iphone-13-starlight.webp'),
    (208, 20, '128GB', 'Blue', '#A0B4C8', 8499000, 9, 'assets/img/productNew/iphone-13-blue.webp'),
    (209, 20, '256GB', 'Blue', '#A0B4C8', 9999000, 9, 'assets/img/productNew/iphone-13-blue.webp'),
    (210, 20, '128GB', 'Pink', '#E8C5C8', 8499000, 16, 'assets/img/productNew/iphone-13-pink.webp'),
    (211, 20, '256GB', 'Pink', '#E8C5C8', 9999000, 16, 'assets/img/productNew/iphone-13-pink.webp'),
    (212, 20, '128GB', 'Green', '#D1DEC9', 8499000, 23, 'assets/img/productNew/iphone-13-green.webp'),
    (213, 20, '256GB', 'Green', '#D1DEC9', 9999000, 23, 'assets/img/productNew/iphone-13-green.webp'),
    (214, 20, '128GB', '(PRODUCT)RED', '#2F2F31', 8499000, 10, 'assets/img/productNew/iphone-13-red.webp'),
    (215, 20, '256GB', '(PRODUCT)RED', '#2F2F31', 9999000, 10, 'assets/img/productNew/iphone-13-red.webp'),
    (216, 21, '128GB', 'Pacific Blue', '#2D4B5A', 12499000, 23, 'assets/img/productNew/iphone-12-pro-max-pacific-blue.webp'),
    (217, 21, '256GB', 'Pacific Blue', '#2D4B5A', 13999000, 23, 'assets/img/productNew/iphone-12-pro-max-pacific-blue.webp'),
    (218, 21, '128GB', 'Graphite', '#54524F', 12499000, 10, 'assets/img/productNew/iphone-12-pro-max-graphite.webp'),
    (219, 21, '256GB', 'Graphite', '#54524F', 13999000, 10, 'assets/img/productNew/iphone-12-pro-max-graphite.webp'),
    (220, 21, '128GB', 'Silver', '#E3E4E5', 12499000, 17, 'assets/img/productNew/iphone-12-pro-max-silver.webp'),
    (221, 21, '256GB', 'Silver', '#E3E4E5', 13999000, 17, 'assets/img/productNew/iphone-12-pro-max-silver.webp'),
    (222, 21, '128GB', 'Gold', '#F3E5C8', 12499000, 24, 'assets/img/productNew/iphone-12-pro-max-gold.webp'),
    (223, 21, '256GB', 'Gold', '#F3E5C8', 13999000, 24, 'assets/img/productNew/iphone-12-pro-max-gold.webp'),
    (224, 22, '64GB', 'Black', '#1F2024', 6999000, 13, 'assets/img/productNew/iphone-12-black.webp'),
    (225, 22, '128GB', 'Black', '#1F2024', 7999000, 13, 'assets/img/productNew/iphone-12-black.webp'),
    (226, 22, '64GB', 'White', '#F9F6EF', 6999000, 20, 'assets/img/productNew/iphone-12-white.webp'),
    (227, 22, '128GB', 'White', '#F9F6EF', 7999000, 20, 'assets/img/productNew/iphone-12-white.webp'),
    (228, 22, '64GB', 'Blue', '#A0B4C8', 6999000, 7, 'assets/img/productNew/iphone-12-blue.webp'),
    (229, 22, '128GB', 'Blue', '#A0B4C8', 7999000, 7, 'assets/img/productNew/iphone-12-blue.webp'),
    (230, 22, '64GB', 'Green', '#D1DEC9', 6999000, 14, 'assets/img/productNew/iphone-12-green.webp'),
    (231, 22, '128GB', 'Green', '#D1DEC9', 7999000, 14, 'assets/img/productNew/iphone-12-green.webp'),
    (232, 22, '64GB', 'Purple', '#BDB3CB', 6999000, 21, 'assets/img/productNew/iphone-12-purple.webp'),
    (233, 22, '128GB', 'Purple', '#BDB3CB', 7999000, 21, 'assets/img/productNew/iphone-12-purple.webp'),
    (234, 22, '64GB', '(PRODUCT)RED', '#2F2F31', 6999000, 8, 'assets/img/productNew/iphone-12-red.webp'),
    (235, 22, '128GB', '(PRODUCT)RED', '#2F2F31', 7999000, 8, 'assets/img/productNew/iphone-12-red.webp'),
    (236, 23, '64GB', 'Midnight Green', '#2F2F31', 9499000, 24, 'assets/img/productNew/iphone-11-pro-midnight-green.webp'),
    (237, 23, '256GB', 'Midnight Green', '#2F2F31', 10999000, 24, 'assets/img/productNew/iphone-11-pro-midnight-green.webp'),
    (238, 23, '64GB', 'Space Grey', '#535150', 9499000, 11, 'assets/img/productNew/iphone-11-pro-max-space-grey.webp'),
    (239, 23, '256GB', 'Space Grey', '#535150', 10999000, 11, 'assets/img/productNew/iphone-11-pro-max-space-grey.webp'),
    (240, 23, '64GB', 'Silver', '#E3E4E5', 9499000, 18, 'assets/img/productNew/iphone-11-pro-max-silver.webp'),
    (241, 23, '256GB', 'Silver', '#E3E4E5', 10999000, 18, 'assets/img/productNew/iphone-11-pro-max-silver.webp'),
    (242, 23, '64GB', 'Gold', '#F3E5C8', 9499000, 5, 'assets/img/productNew/iphone-11-pro-max-gold.webp'),
    (243, 23, '256GB', 'Gold', '#F3E5C8', 10999000, 5, 'assets/img/productNew/iphone-11-pro-max-gold.webp')
ON CONFLICT (id) DO UPDATE SET storage = EXCLUDED.storage, color_name = EXCLUDED.color_name, color_hex = EXCLUDED.color_hex, price = EXCLUDED.price, stock = EXCLUDED.stock, variant_image = EXCLUDED.variant_image;

-- ---------------------------------------------------------------------
-- 8. TABEL: used_products (Inventaris Unit Fisik Second Hand Terinspeksi)
-- ---------------------------------------------------------------------
INSERT INTO used_products (id, product_id, storage, color_name, price, status, kondisi, battery_health, kelengkapan, imei_or_serial, physical_notes, img_depan, img_belakang, img_sisi, img_port, img_battery) VALUES
    (1, 16, '128GB', 'Blue', 9499000, 'tersedia', '99%', '92%', 'Fullset OEM Box + Cable', '354921098452101', 'Unit istimewa pemakaian tangan pertama, bodi mulus tanpa lecet/dent, tombol klik responsif, fungsi 100% normal lolos tes 30 titik.', 'assets/img/productSecond/iphone-14-blue.webp', 'assets/img/productSecond/iphone-14-blue.webp', 'assets/img/productSecond/iphone-14-blue.webp', 'assets/img/productSecond/iphone-14-blue.webp', 'assets/img/productSecond/iphone-14-blue.webp'),
    (2, 19, '128GB', 'Sierra Blue', 9999000, 'terjual', '98%', '88%', 'Unit + Box original', '358912048591781', 'Bodi stainless steel terawat mulus 98%, layar ProMotion 120Hz bening tanpa shadow/scratch, kamera 3x jernih optimal.', 'assets/img/productSecond/iphone-13-pro-max-sierra-blue.webp', 'assets/img/productSecond/iphone-13-pro-max-sierra-blue.webp', 'assets/img/productSecond/iphone-13-pro-max-sierra-blue.webp', 'assets/img/productSecond/iphone-13-pro-max-sierra-blue.webp', 'assets/img/productSecond/iphone-13-pro-max-sierra-blue.webp'),
    (3, 21, '128GB', 'Graphite', 8299000, 'dipesan', '97%', '86%', 'Unit + Fast Charger 20W', '359102847592813', 'Micro scratch halus pemakaian wajar pada bezel, fungsi Face ID, kamera LiDAR, dan wireless charging normal lancar.', 'assets/img/productSecond/iphone-12-pro-max-graphite.webp', 'assets/img/productSecond/iphone-12-pro-max-graphite.webp', 'assets/img/productSecond/iphone-12-pro-max-graphite.webp', 'assets/img/productSecond/iphone-12-pro-max-graphite.webp', 'assets/img/productSecond/iphone-12-pro-max-graphite.webp'),
    (4, 26, '64GB', 'Gold', 4999000, 'tersedia', '97%', '85%', 'Unit Only + Bonus Tempered Glass', '352910485729104', 'Layar Super Retina OLED original bening, TrueTone & Face ID aktif normal, housing gold mulus terawat.', 'https://images.unsplash.com/photo-1585060544812-6b45742d762f?w=800&q=80&auto=format&fit=crop', 'https://images.unsplash.com/photo-1585060544812-6b45742d762f?w=800&q=80&auto=format&fit=crop', 'https://images.unsplash.com/photo-1585060544812-6b45742d762f?w=800&q=80&auto=format&fit=crop', 'https://images.unsplash.com/photo-1585060544812-6b45742d762f?w=800&q=80&auto=format&fit=crop', 'https://images.unsplash.com/photo-1585060544812-6b45742d762f?w=800&q=80&auto=format&fit=crop'),
    (5, 27, '64GB', 'Black', 3699000, 'tersedia', '96%', '84%', 'Unit + Kabel Charger', '351092837482910', 'Single camera tajam, baterai awet seharian, bodi aluminium kokoh tidak ada bekas jatuh.', 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=800&q=80&auto=format&fit=crop', 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=800&q=80&auto=format&fit=crop', 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=800&q=80&auto=format&fit=crop', 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=800&q=80&auto=format&fit=crop', 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=800&q=80&auto=format&fit=crop'),
    (6, 28, '64GB', 'Space Grey', 3199000, 'tersedia', '95%', '83%', 'Unit Only', '350192837492811', 'Face ID aktif responsif, layar OLED original, pemakaian normal, sinyal all-operator aman selamanya.', 'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?w=800&q=80&auto=format&fit=crop', 'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?w=800&q=80&auto=format&fit=crop', 'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?w=800&q=80&auto=format&fit=crop', 'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?w=800&q=80&auto=format&fit=crop', 'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?w=800&q=80&auto=format&fit=crop'),
    (7, 24, '64GB', 'Black', 4499000, 'tersedia', '98%', '89%', 'Fullset Box + Cable', '353910847291845', 'Unit mulus no dent garansi resmi iBox. Dual camera jernih, battery health 89% awet, lolos inspeksi 30 titik gerai.', 'assets/img/productSecond/iphone-11-black.webp', 'assets/img/productSecond/iphone-11-black.webp', 'assets/img/productSecond/iphone-11-black.webp', 'assets/img/productSecond/iphone-11-black.webp', 'assets/img/productSecond/iphone-11-black.webp')
ON CONFLICT (id) DO UPDATE SET price = EXCLUDED.price, status = EXCLUDED.status, kondisi = EXCLUDED.kondisi, battery_health = EXCLUDED.battery_health, kelengkapan = EXCLUDED.kelengkapan, imei_or_serial = EXCLUDED.imei_or_serial, physical_notes = EXCLUDED.physical_notes;

-- ---------------------------------------------------------------------
-- 9. TABEL: orders (Transaksi Pemesanan / Pickup In Store Aktif)
-- ---------------------------------------------------------------------
INSERT INTO orders (id, order_code, customer_id, user_id, tipe_pemesanan, tanggal_kunjungan, sesi_jam, status, catatan, created_at, updated_at) VALUES
    (1, 'NF-261031-001', 1, 3, 'store_pickup', '2026-10-31', '14:00 – 15:00', 'Selesai', 'Minta disiapkan unit segel baru garansi resmi iBox.', '2026-10-31 09:30:00', '2026-10-31 09:30:00'),
    (2, 'NF-261030-002', 2, 3, 'store_pickup', '2026-10-30', '16:00 – 17:00', 'Selesai', 'Unit second mulus kondisi prima.', '2026-10-30 14:15:00', '2026-10-30 14:15:00'),
    (3, 'NF-261029-003', 3, 3, 'store_pickup', '2026-10-29', '19:00 – 20:00', 'Selesai', 'Pembayaran lunas pakai QRIS di kasir gerai.', '2026-10-29 18:40:00', '2026-10-29 18:40:00'),
    (4, 'NF-261101-004', 4, NULL, 'store_pickup', '2026-11-02', '13:00 – 14:00', 'Menunggu', 'Tolong siapkan nota fisik resmi toko.', '2026-11-01 10:15:00', '2026-11-01 10:15:00'),
    (5, 'NF-261101-005', 5, NULL, 'store_pickup', '2026-11-02', '15:00 – 16:00', 'Menunggu', 'Sekalian pasang tempered glass.', '2026-11-01 11:45:00', '2026-11-01 11:45:00'),
    (6, 'NF-261028-006', 6, 3, 'store_pickup', '2026-10-28', '11:00 – 12:00', 'Selesai', 'Unit second BH 88% mulus no dent.', '2026-10-28 09:10:00', '2026-10-28 09:10:00'),
    (7, 'NF-261027-007', 7, 3, 'store_pickup', '2026-10-27', '14:00 – 15:00', 'Selesai', 'Beli untuk kado ulang tahun adik.', '2026-10-27 10:20:00', '2026-10-27 10:20:00'),
    (8, 'NF-261026-008', 8, NULL, 'store_pickup', '2026-11-09', '18:00 – 19:00', 'Menunggu', 'Unit second dipesan, menunggu pengambilan di gerai.', '2026-11-08 13:00:00', '2026-11-08 13:00:00'),
    (9, 'NF-261025-009', 9, 3, 'store_pickup', '2026-10-25', '16:00 – 17:00', 'Selesai', 'Paket bundling adapter 20W original.', '2026-10-25 11:30:00', '2026-10-25 11:30:00'),
    (10, 'NF-261024-010', 10, 3, 'store_pickup', '2026-10-24', '13:00 – 14:00', 'Selesai', 'Diambil saat jam istirahat kantor.', '2026-10-24 09:40:00', '2026-10-24 09:40:00'),
    (11, 'NF-261023-011', 11, 3, 'store_pickup', '2026-10-23', '17:00 – 18:00', 'Selesai', 'Unit second garansi iBox aktif.', '2026-10-23 15:10:00', '2026-10-23 15:10:00'),
    (12, 'NF-261022-012', 12, 3, 'store_pickup', '2026-10-22', '14:00 – 15:00', 'Selesai', 'Pelanggan sudah bayar via transfer BCA.', '2026-10-22 10:05:00', '2026-10-22 10:05:00'),
    (13, 'NF-261021-013', 13, 3, 'store_pickup', '2026-10-21', '11:00 – 12:00', 'Batal', 'Batal karena salah pilih kapasitas.', '2026-10-21 08:30:00', '2026-10-21 08:30:00'),
    (14, 'NF-261020-014', 14, 3, 'store_pickup', '2026-10-20', '15:00 – 16:00', 'Selesai', 'Pengambilan langsung oleh yang bersangkutan.', '2026-10-20 12:50:00', '2026-10-20 12:50:00'),
    (15, 'NF-261019-015', 15, 3, 'store_pickup', '2026-10-19', '16:00 – 17:00', 'Selesai', 'Unit second mulus ex garansi resmi.', '2026-10-19 14:00:00', '2026-10-19 14:00:00')
ON CONFLICT (id) DO UPDATE SET status = EXCLUDED.status, catatan = EXCLUDED.catatan;

-- ---------------------------------------------------------------------
-- 10. TABEL: order_items (Item Rincian Pesanan)
-- ---------------------------------------------------------------------
INSERT INTO order_items (id, order_id, product_id, variant_id, used_product_id, item_type, qty, unit_price) VALUES
    (1, 1, 1, 1, NULL, 'Baru', 1, 25999000.00),
    (2, 2, 12, 126, NULL, 'Baru', 1, 14799000.00),
    (3, 3, 16, NULL, 1, 'Second', 1, 11499000.00),
    (4, 4, 7, 71, NULL, 'Baru', 1, 24999000.00),
    (5, 5, 9, 98, NULL, 'Baru', 1, 16499000.00),
    (6, 6, 19, NULL, 2, 'Second', 1, 10999000.00),
    (7, 7, 14, 165, NULL, 'Baru', 1, 13999000.00),
    (8, 8, 21, NULL, 3, 'Second', 1, 8299000.00),
    (9, 9, 4, 39, NULL, 'Baru', 1, 21999000.00),
    (10, 10, 17, 180, NULL, 'Baru', 1, 11999000.00),
    (11, 11, 24, 224, NULL, 'Baru', 1, 5499000.00),
    (12, 12, 9, 96, NULL, 'Baru', 1, 18499000.00),
    (13, 13, 25, NULL, NULL, 'Baru', 1, 6999000.00),
    (14, 14, 11, 115, NULL, 'Baru', 1, 23999000.00),
    (15, 15, 20, 210, NULL, 'Baru', 1, 9999000.00)
ON CONFLICT (id) DO UPDATE SET qty = EXCLUDED.qty, unit_price = EXCLUDED.unit_price;

-- ---------------------------------------------------------------------
-- 11. TABEL: blog_posts (Artikel Edukasi, Panduan & Tips)
-- ---------------------------------------------------------------------
INSERT INTO blog_posts (id, title, category, status, is_published, cover_image, content, created_at, updated_at) VALUES
    (1, 'Cara Merawat Battery Health iPhone Biar Awet Lebih dari 2 Tahun', 'Perawatan', 'published', TRUE, 'https://images.unsplash.com/photo-1605236453806-6ff36851218e?w=1200&q=80&auto=format&fit=crop', 'Baterai iPhone memang dirancang untuk bertahan lama, tapi cara kita menggunakannya menentukan seberapa cepat Battery Health-nya turun. Berikut kebiasaan yang kami rekomendasikan ke semua pelanggan:

## 1. Jaga suhu, jangan sampai panas
Musuh terbesar baterai lithium-ion adalah panas ekstrem. Hindari meninggalkan iPhone di dashboard mobil atau di bawah terik matahari langsung. Saat mengecas sambil main game berat, lepas casing pelindung agar pelepasan panas optimal.

## 2. Pertahankan level baterai antara 20–80%
Baterai lithium-ion bekerja paling ideal pada rentang daya tengah. Tidak perlu selalu memaksakan hingga 100% setiap saat. Jika sering mengecas semalaman (overnight charging), pastikan fitur Optimized Battery Charging aktif di menu Pengaturan Baterai.

## 3. Gunakan adaptor charger original atau bersertifikasi MFi
Charger murahan tanpa sertifikasi resmi seringkali menyuplai voltase yang tidak stabil. Selalu gunakan kabel dan adaptor original Apple atau yang telah lolos sertifikasi MFi (Made for iPhone).

## 4. Aktifkan Low Power Mode lebih awal
Jangan menunggu baterai sekarat di bawah 20% baru panik. Menyalakan Low Power Mode saat sisa baterai 30-40% terbukti memperpanjang ketahanan harian sekaligus menekan siklus pengisian (battery cycle).

## 5. Update iOS secara teratur
Apple secara rutin menyertakan optimasi manajemen daya pada setiap pembaruan software. Pembaruan iOS terbaru umumnya membuat sistem pengelolaan daya bekerja lebih pintar dan efisien.', '2025-01-12 10:00:00', '2025-01-12 10:00:00'),
    (2, 'Panduan Cek iPhone Second: Kondisi Fisik, Fungsi & Anti-Bypass', 'Panduan', 'published', TRUE, 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=1200&q=80&auto=format&fit=crop', 'Membeli iPhone second bisa jadi jalan paling cerdas untuk menikmati ekosistem Apple dengan harga hemat — asalkan Anda memahami cara mengujinya secara cermat. Berikut checklist inspeksi yang kami terapkan di NAFA iSTORE:

## 1. Cek IMEI Kemenperin & Status iCloud
Pastikan nomor IMEI terdaftar resmi pada database Kemenperin atau Bea Cukai agar sinyal operator di Indonesia aman permanen. Pastikan akun iCloud pemilik sebelumnya sudah benar-benar logout dan fitur Find My iPhone nonaktif.

## 2. Periksa Battery Health
Buka Pengaturan → Baterai → Kesehatan Baterai. Nilai di atas 80% umumnya masih sangat layak pakai. Jika sudah di bawah 80%, pertimbangkan unit tersebut untuk segera diganti baterainya.

## 3. Uji Fungsi TrueTone & Face ID
Face ID dan TrueTone adalah komponen sensor canggih yang terhubung langsung dengan logic board. Pastikan Face ID dapat mendeteksi wajah dengan lancar dan slider kecerahan layar mendukung TrueTone.

## 4. Periksa Riwayat Komponen (Parts & Service History)
Pada perangkat iOS modern, riwayat penggantian layar, kamera, atau baterai akan tercatat di menu Pengaturan Mengenai. Pastikan komponen berlabel Original Apple Component.

## 5. Beli dari Gerai Terpercaya Bergaransi
Pilihan teraman adalah membeli dari toko fisik terpercaya seperti NAFA iSTORE yang memberikan jaminan 30 titik inspeksi ketat serta garansi tukar unit.', '2025-01-08 14:30:00', '2025-01-08 14:30:00'),
    (3, 'Optimalkan Penyimpanan iPhone: Hapus Ini, Jangan Itu', 'Tips & Trik', 'published', TRUE, 'https://images.unsplash.com/photo-1616348436168-de43ad0db179?w=1200&q=80&auto=format&fit=crop', 'Penyimpanan iPhone yang hampir penuh tidak hanya membuat Anda gagal mengambil foto baru, tapi juga membuat performa iOS tersendat. Sebelum berpikir ganti ponsel, lakukan langkah optimasi berikut:

## 1. Periksa Penggunaan Memori di Pengaturan
Buka Pengaturan → Umum → Penyimpanan iPhone. Cermati aplikasi apa saja yang memakan porsi terbesar (biasanya WhatsApp, TikTok, dan Galeri Foto).

## 2. Manfaatkan Fitur Offload App
Fitur ''Keluarkan App'' menghapus aplikasi sementara waktu tanpa menghapus data atau dokumen pribadi Anda. Begitu dipasang kembali, data langsung utuh seperti sedia kala.

## 3. Bersihkan Cache Media WhatsApp
Buka WhatsApp → Pengaturan → Penyimpanan dan Data → Kelola Penyimpanan. Hapus file berukuran lebih dari 5MB dan media yang sering diteruskan berkali-kali.

## 4. Hapus Foto dan Video Duplikat
Aplikasi Foto di iOS kini memiliki folder Duplikat cerdas di album Utilitas. Cukup sentuh Gabungkan untuk menghemat beberapa gigabyte dalam hitungan detik.', '2025-01-03 09:15:00', '2025-01-03 09:15:00'),
    (4, 'iOS Update atau Tunda Dulu? Ini Panduannya', 'Panduan', 'published', TRUE, 'https://images.unsplash.com/photo-1585060544812-6b45742d762f?w=1200&q=80&auto=format&fit=crop', 'Pertanyaan yang paling sering ditanyakan pelanggan ke toko: apakah aman langsung update ke iOS terbaru? Jawabannya tergantung jenis rilis yang diluncurkan oleh Apple.

## Pembaruan Minor (.1, .2, dst)
Jika pembaruan berupa point release minor, segera pasang. Pembaruan ini biasanya berfokus pada penambalan celah keamanan genting dan perbaikan bug sistem yang sudah stabil.

## Pembaruan Major Versi Baru (.0)
Untuk rilis besar versi perdana tahunan, kami sarankan menunggu 1–2 minggu atau hingga versi stabil berikutnya dirilis. Hal ini memberi ruang bagi developer aplikasi untuk menyempurnakan kompatibilitas aplikasi mereka.

## Selalu Lakukan Cadangan (Backup) Terlebih Dahulu
Sebelum menekan tombol update, pastikan data penting Anda telah dicadangkan ke iCloud atau komputer. Hubungkan iPhone ke jaringan Wi-Fi stabil dan pastikan baterai terisi minimal 50%.', '2024-12-28 11:00:00', '2024-12-28 11:00:00'),
    (5, 'Bocoran Fitur iOS 19: Era Baru Siri dengan Integrasi AI Tercanggih', 'Tips & Trik', 'draft', FALSE, 'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?w=1200&q=80&auto=format&fit=crop', 'Artikel ini masih dalam proses penulisan draf oleh tim editorial NAFA iSTORE.

Apple dikabarkan sedang menyiapkan pembaruan kecerdasan buatan komprehensif untuk Siri dengan pemahaman konteks layar penuh dan integrasi aplikasi pihak ketiga secara instan tanpa perlu perintah suara kaku.

Nantikan ulasan mendalam dan konfirmasi jadwal rilis resminya segera!', '2025-01-15 16:40:00', '2026-11-16 19:58:39')
ON CONFLICT (id) DO UPDATE SET title = EXCLUDED.title, category = EXCLUDED.category, status = EXCLUDED.status, is_published = EXCLUDED.is_published, cover_image = EXCLUDED.cover_image, content = EXCLUDED.content;

-- ---------------------------------------------------------------------
-- 12. SINKRONISASI SEQUENCE AUTO-INCREMENT POSTGRESQL
-- ---------------------------------------------------------------------
SELECT setval('users_id_seq', COALESCE((SELECT MAX(id) FROM users), 1));
SELECT setval('store_profiles_id_seq', COALESCE((SELECT MAX(id) FROM store_profiles), 1));
SELECT setval('customers_id_seq', COALESCE((SELECT MAX(id) FROM customers), 1));
SELECT setval('categories_id_seq', COALESCE((SELECT MAX(id) FROM categories), 1));
SELECT setval('products_id_seq', COALESCE((SELECT MAX(id) FROM products), 1));
SELECT setval('product_specifications_id_seq', COALESCE((SELECT MAX(id) FROM product_specifications), 1));
SELECT setval('product_variants_id_seq', COALESCE((SELECT MAX(id) FROM product_variants), 1));
SELECT setval('used_products_id_seq', COALESCE((SELECT MAX(id) FROM used_products), 1));
SELECT setval('orders_id_seq', COALESCE((SELECT MAX(id) FROM orders), 1));
SELECT setval('order_items_id_seq', COALESCE((SELECT MAX(id) FROM order_items), 1));
SELECT setval('blog_posts_id_seq', COALESCE((SELECT MAX(id) FROM blog_posts), 1));

-- ---------------------------------------------------------------------
-- 13. REFRESH MATERIALIZED VIEWS (Populasikan Data Ringkasan)
-- ---------------------------------------------------------------------
REFRESH MATERIALIZED VIEW mv_monthly_sales_report;
REFRESH MATERIALIZED VIEW mv_best_selling_products;


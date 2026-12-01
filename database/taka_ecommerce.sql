-- =====================================================================
-- TAKA - Teknik Adikarya Abadi
-- Database: taka_ecommerce
-- STEP 1 - Struktur dasar + migrasi data existing (produk, kategori,
--          portofolio, kontak/sosial, pengaturan situs).
--
-- Cara import (XAMPP):
-- 1. Buka phpMyAdmin (http://localhost/phpmyadmin)
-- 2. Klik "New" / "Baru" untuk buat database baru, ATAU biarkan saja
--    karena file ini sudah membuat database-nya sendiri (lihat di bawah)
-- 3. Klik tab "Import", pilih file ini, klik "Go" / "Kirim"
--    (atau lewat CLI: mysql -u root -p < taka_ecommerce.sql)
-- =====================================================================

-- PENTING: paksa koneksi pakai utf8mb4 supaya karakter khusus (·, –, ±, ©, dst)
-- di data produk/deskripsi TIDAK rusak/ter-double-encode, apa pun charset
-- default client mysql yang dipakai untuk import (CLI, phpMyAdmin, dll).
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `taka_ecommerce`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `taka_ecommerce`;

-- ---------------------------------------------------------------------
-- Tabel: users  (akun untuk login admin)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) DEFAULT NULL,
  `role` ENUM('admin') NOT NULL DEFAULT 'admin',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: categories  (dulu hardcode di js/app.js -> const CATS)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(50) NOT NULL COMMENT 'contoh: plat, besi, nonlogam, aksesoris - dipakai di app.js & ?cat=',
  `name` VARCHAR(100) NOT NULL COMMENT 'label tampil, contoh: Plat & Lembaran',
  `icon` VARCHAR(50) DEFAULT NULL COMMENT 'dulu: CATS[key].icon (square/beam/tri/dot), belum dipakai render saat ini',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: products  (dulu hardcode di js/app.js -> const PRODUCTS)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_code` VARCHAR(30) NOT NULL COMMENT 'dulu field "id" di PRODUCTS, contoh: PLT-001',
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `spec` VARCHAR(255) DEFAULT NULL COMMENT 'spesifikasi/ukuran singkat, tampil di kartu produk',
  `description` TEXT DEFAULT NULL COMMENT 'dulu field "desc", tampil di modal detail produk',
  `price` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `unit` VARCHAR(30) NOT NULL DEFAULT 'pcs' COMMENT 'satuan jual: lembar/batang/set/kaleng/dll',
  `tone` ENUM('ink','steel','light','gold') NOT NULL DEFAULT 'steel' COMMENT 'warna ilustrasi fallback kalau belum ada foto',
  `image` VARCHAR(255) DEFAULT NULL COMMENT 'path relatif ke file foto, contoh: assets/products/cat-anti-karat.jpg',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_code` (`product_code`),
  KEY `fk_products_category` (`category_id`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`)
    REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: portfolio  (dulu hardcode sebagai markup+SVG langsung di index.html)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `portfolio` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `subtitle` VARCHAR(150) DEFAULT NULL COMMENT 'contoh: Laser Cutting - Besi Hollow',
  `image` VARCHAR(255) DEFAULT NULL COMMENT 'path foto asli, NULL = masih pakai ilustrasi SVG bawaan frontend',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: banners  (belum ada di frontend existing, disiapkan untuk step berikutnya)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `banners` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `link_url` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: social_links  (dulu hardcode: link wa.me, email, dsb tersebar di HTML)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `social_links` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `platform` VARCHAR(50) NOT NULL COMMENT 'contoh: whatsapp, email, instagram',
  `label` VARCHAR(100) DEFAULT NULL,
  `value` VARCHAR(255) NOT NULL COMMENT 'nomor/alamat/URL, contoh: 6280000000000 atau hello@taka-cutting.co.id',
  `url` VARCHAR(255) DEFAULT NULL COMMENT 'URL siap pakai, contoh: https://wa.me/6280000000000',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: site_settings  (dulu hardcode tersebar di index/katalog/belanja.html)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `site_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_site_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: orders  (belum terhubung ke frontend di Step 1 - baru struktur)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_code` VARCHAR(30) NOT NULL COMMENT 'contoh: TAKA-123456, sesuai format placeOrder() di app.js',
  `customer_name` VARCHAR(150) NOT NULL,
  `customer_phone` VARCHAR(30) NOT NULL,
  `customer_address` TEXT DEFAULT NULL,
  `shipping_method` ENUM('pickup','local','cargo') NOT NULL DEFAULT 'pickup',
  `shipping_cost` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `subtotal` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `total` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `status` ENUM('baru','diproses','dikirim','selesai','batal') NOT NULL DEFAULT 'baru',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_code` (`order_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: order_items
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `product_name` VARCHAR(150) NOT NULL COMMENT 'snapshot nama produk saat order dibuat',
  `product_price` DECIMAL(14,2) NOT NULL COMMENT 'snapshot harga saat order dibuat',
  `qty` INT UNSIGNED NOT NULL DEFAULT 1,
  `note` VARCHAR(255) DEFAULT NULL COMMENT 'catatan opsional dari cart, contoh ukuran custom',
  PRIMARY KEY (`id`),
  KEY `fk_order_items_order` (`order_id`),
  KEY `fk_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`)
    REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`)
    REFERENCES `products` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- SEED DATA - migrasi data existing dari js/app.js dan HTML
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1 akun admin DEVELOPMENT saja (bukan data asli/produksi)
-- username: admin
-- password: taka12345   (WAJIB diganti sebelum dipakai di server nyata)
-- ---------------------------------------------------------------------
INSERT INTO `users` (`username`, `password_hash`, `full_name`, `role`) VALUES
('admin', '$2y$10$L4YhMzd6c609llibfK8rO.Aelkq4p3kzC29QjIV1rVibyw4NFXoOy', 'Admin TAKA (Development)', 'admin');

-- ---------------------------------------------------------------------
-- categories  (persis dari const CATS di js/app.js)
-- ---------------------------------------------------------------------
INSERT INTO `categories` (`slug`, `name`, `icon`, `sort_order`) VALUES
('plat',      'Plat & Lembaran', 'square', 1),
('besi',      'Besi & Baja',     'beam',   2),
('nonlogam',  'Non-Logam',       'tri',    3),
('aksesoris', 'Aksesoris',       'dot',    4);

-- ---------------------------------------------------------------------
-- products  (persis dari const PRODUCTS di js/app.js, 16 produk, tidak dikurangi)
-- ---------------------------------------------------------------------
INSERT INTO `products` (`product_code`, `category_id`, `name`, `spec`, `description`, `price`, `unit`, `tone`, `image`, `sort_order`) VALUES
('PLT-001', (SELECT id FROM categories WHERE slug='plat'),      'Plat Besi Hitam',        'Tebal 3mm · 1200x2400mm',      'Plat besi hitam hot rolled, cocok untuk konstruksi berat, rangka mesin, dan kebutuhan fabrikasi umum. Bisa dipotong sesuai ukuran custom menggunakan laser cutting.', 685000.00,  'lembar', 'steel', NULL, 1),
('PLT-002', (SELECT id FROM categories WHERE slug='plat'),      'Plat Stainless 304',     'Tebal 1.2mm · 1220x2440mm',    'Plat stainless steel grade 304, tahan karat dan cocok untuk kebutuhan food grade, railing, hingga interior. Permukaan finish 2B (halus buram).', 1450000.00, 'lembar', 'light', NULL, 2),
('PLT-003', (SELECT id FROM categories WHERE slug='plat'),      'Plat Aluminium',         'Tebal 2mm · 1000x2000mm',      'Plat aluminium ringan dan tahan korosi, cocok untuk signage, panel, hingga komponen otomotif ringan.', 980000.00, 'lembar', 'light', NULL, 3),
('PLT-004', (SELECT id FROM categories WHERE slug='plat'),      'Galvalum Lembaran',      'Tebal 0.35mm · 1000x2000mm',   'Lembaran galvalum lapis anti karat, umum dipakai untuk atap, talang, dan rangka ringan bangunan.', 410000.00, 'lembar', 'steel', NULL, 4),
('BSI-001', (SELECT id FROM categories WHERE slug='besi'),      'Besi Hollow Galvanis',   '40x40x1.6mm · 6m',             'Besi hollow galvanis untuk rangka pagar, kanopi, partisi, dan konstruksi ringan lainnya. Tahan karat lebih lama dibanding hollow hitam biasa.', 245000.00, 'batang', 'ink', NULL, 1),
('BSI-002', (SELECT id FROM categories WHERE slug='besi'),      'Besi Siku',              '40x40x4mm · 6m',               'Besi siku serbaguna untuk rangka, bracket, dan konstruksi ringan-menengah. Kuat dan mudah dilas.', 198000.00, 'batang', 'ink', NULL, 2),
('BSI-003', (SELECT id FROM categories WHERE slug='besi'),      'Wiremesh M6',            '2.1x5.4m · Jarak 15cm',        'Wiremesh untuk tulangan cor beton (dak, lantai kerja, jalan). Diameter kawat 6mm dengan jarak grid 15cm.', 365000.00, 'lembar', 'steel', NULL, 3),
('BSI-004', (SELECT id FROM categories WHERE slug='besi'),      'Baja Ringan Kanal C',    '75x35mm · Tebal 0.75mm',       'Baja ringan profil kanal C untuk rangka atap dan plafon. Ringan, anti rayap, dan anti karat.', 112000.00, 'batang', 'steel', NULL, 4),
('NLG-001', (SELECT id FROM categories WHERE slug='nonlogam'),  'Akrilik Bening',         'Tebal 5mm · 1220x2440mm',      'Akrilik bening kualitas cast, cocok untuk signage, display, partisi, dan kerajinan laser cutting/CNC router.', 735000.00, 'lembar', 'gold', NULL, 1),
('NLG-002', (SELECT id FROM categories WHERE slug='nonlogam'),  'MDF Board',              'Tebal 18mm · 1220x2440mm',     'MDF board padat dan halus, ideal untuk furniture, kitchen set, dan produk custom cutting CNC router.', 410000.00, 'lembar', 'ink', NULL, 2),
('NLG-003', (SELECT id FROM categories WHERE slug='nonlogam'),  'PVC Foam Board',         'Tebal 10mm · 1220x2440mm',     'PVC foam board ringan dan tahan air, cocok untuk signage indoor/outdoor dan partisi ringan.', 520000.00, 'lembar', 'light', NULL, 3),
('NLG-004', (SELECT id FROM categories WHERE slug='nonlogam'),  'Multiplek Meranti',      'Tebal 12mm · 1220x2440mm',     'Multiplek meranti kokoh untuk furniture, cetakan cor, dan konstruksi ringan.', 265000.00, 'lembar', 'gold', NULL, 4),
('AKS-001', (SELECT id FROM categories WHERE slug='aksesoris'), 'Baut Baja Set',          'M8 x 40mm · isi 50pcs',        'Baut baja galvanis lengkap dengan mur, cocok untuk kebutuhan konstruksi umum.', 65000.00, 'set', 'ink', NULL, 1),
('AKS-002', (SELECT id FROM categories WHERE slug='aksesoris'), 'Bracket Siku Besi',      '50x50x50mm · isi 10pcs',       'Bracket siku untuk penyambung rangka besi/kayu, finishing galvanis anti karat.', 88000.00, 'set', 'steel', NULL, 2),
('AKS-003', (SELECT id FROM categories WHERE slug='aksesoris'), 'Engsel Berat',           '4 inch · isi 4pcs',            'Engsel berat untuk pintu/pagar besi, kuat menahan beban berat dengan pelumasan bearing.', 54000.00, 'set', 'steel', NULL, 3),
('AKS-004', (SELECT id FROM categories WHERE slug='aksesoris'), 'Cat Anti Karat',         'Kaleng 1kg · Hitam Doff',      'Cat besi anti karat finishing doff, melindungi hasil potong/las dari korosi sekaligus mempercantik tampilan.', 78000.00, 'kaleng', 'ink', 'assets/products/cat-anti-karat.jpg', 4);

-- ---------------------------------------------------------------------
-- portfolio  (persis dari 6 kartu portofolio hardcode di index.html)
-- ---------------------------------------------------------------------
INSERT INTO `portfolio` (`title`, `subtitle`, `image`, `sort_order`) VALUES
('Pagar BRC Custom',          'Laser Cutting · Besi Hollow',   NULL, 1),
('Signage Akrilik LED',       'CNC Router · Akrilik',          NULL, 2),
('Tangga Besi Hollow',        'Fabrikasi & Instalasi',         NULL, 3),
('Partisi Ruang',             'Laser Cutting · Plat Besi',     NULL, 4),
('Railing Tangga Stainless',  'Laser Cutting · Stainless',     NULL, 5),
('Kanopi Rangka Baja',        'Fabrikasi · Baja Ringan',       NULL, 6);

-- ---------------------------------------------------------------------
-- social_links  (dari href="https://wa.me/..." dan email yang berulang di HTML)
-- ---------------------------------------------------------------------
INSERT INTO `social_links` (`platform`, `label`, `value`, `url`, `sort_order`) VALUES
('whatsapp', 'WhatsApp',       '6280000000000',            'https://wa.me/6280000000000', 1),
('email',    'Email',          'hello@taka-cutting.co.id', 'mailto:hello@taka-cutting.co.id', 2),
('phone',    'Telepon',        '+62 800-0000-000',         NULL, 3);

-- ---------------------------------------------------------------------
-- site_settings  (info yang tersebar di topbar/hero/footer index.html dkk)
-- ---------------------------------------------------------------------
INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('company_name',        'TAKA — Teknik Adikarya Abadi'),
('company_address',     'Kabupaten Bekasi, Jawa Barat'),
('company_hours',       'Senin–Sabtu, 08.00–17.00'),
('ticker_text',         'Gratis ongkir area Kab. Bekasi & sekitarnya · Custom cutting sesuai gambar teknik (DXF/DWG) · Konsultasi & estimasi gratis'),
('hero_stat_1_value',   '±0.1mm'),
('hero_stat_1_label',   'TOLERANSI POTONG'),
('hero_stat_2_value',   '24 JAM'),
('hero_stat_2_label',   'ESTIMASI PENGERJAAN'),
('hero_stat_3_value',   '500+'),
('hero_stat_3_label',   'PROYEK SELESAI'),
('shipping_cost_local', '0'),
('shipping_cost_cargo', '150000'),
('footer_copyright',    '© 2026 TAKA Teknik Adikarya Abadi. Seluruh hak cipta dilindungi.');

-- Selesai. Tidak ada baris di orders/order_items/banners -
-- memang belum ada data existing untuk itu (lihat PROJECT_AUDIT.md).

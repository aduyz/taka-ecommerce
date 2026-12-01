-- =====================================================================
-- TAKA - Teknik Adikarya Abadi
-- STEP 5 - Akun pelanggan, alamat & lokasi, kurir, pelacakan pesanan,
--          ulasan. (Pembayaran TETAP via WhatsApp, tidak berubah.)
--
-- Murni tambahan & idempotent (aman dijalankan berkali-kali).
-- Membutuhkan MariaDB (bawaan XAMPP) karena memakai "ADD COLUMN IF NOT EXISTS".
--
-- URUTAN IMPORT:
-- 1. database/taka_ecommerce.sql
-- 2. database/step2_admin_cms.sql
-- 3. database/step4_final.sql
-- 4. database/step5_customer.sql   (file ini)
-- =====================================================================

SET NAMES utf8mb4;
USE `taka_ecommerce`;

-- ---------------------------------------------------------------------
-- customers: akun pelanggan (email+password atau Google)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) DEFAULT NULL COMMENT 'NULL untuk akun yang hanya login via Google',
  `phone` VARCHAR(30) DEFAULT NULL COMMENT 'No. WhatsApp pelanggan',
  `gender` ENUM('L','P') DEFAULT NULL,
  `birth_date` DATE DEFAULT NULL,
  `company_name` VARCHAR(150) DEFAULT NULL COMMENT 'Opsional: nama perusahaan / proyek (pelanggan B2B)',
  `auth_provider` ENUM('email','google') NOT NULL DEFAULT 'email',
  `google_id` VARCHAR(100) DEFAULT NULL,
  `avatar_url` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customers_email` (`email`),
  UNIQUE KEY `uq_customers_google` (`google_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- customer_addresses: buku alamat (banyak alamat per pelanggan) + titik peta
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `customer_addresses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `label` VARCHAR(40) NOT NULL DEFAULT 'Rumah' COMMENT 'Rumah / Kantor / Proyek / dll',
  `recipient_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `province` VARCHAR(80) NOT NULL,
  `city` VARCHAR(100) NOT NULL COMMENT 'Kota / Kabupaten',
  `district` VARCHAR(100) NOT NULL COMMENT 'Kecamatan',
  `village` VARCHAR(100) DEFAULT NULL COMMENT 'Kelurahan / Desa',
  `postal_code` VARCHAR(10) DEFAULT NULL,
  `street` VARCHAR(255) NOT NULL COMMENT 'Nama jalan, no. rumah, RT/RW, gedung',
  `notes` VARCHAR(255) DEFAULT NULL COMMENT 'Patokan / catatan untuk kurir',
  `latitude` DECIMAL(10,7) DEFAULT NULL,
  `longitude` DECIMAL(10,7) DEFAULT NULL,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_addr_customer` (`customer_id`),
  CONSTRAINT `fk_addr_customer` FOREIGN KEY (`customer_id`)
    REFERENCES `customers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- couriers: pilihan jasa kirim yang diatur admin (tarif simulasi flat)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `couriers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `service` VARCHAR(80) NOT NULL DEFAULT '',
  `method` ENUM('pickup','local','cargo') NOT NULL DEFAULT 'cargo'
    COMMENT 'pickup=ambil sendiri (tanpa alamat), local=area sekitar, cargo=luar kota',
  `cost` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `eta` VARCHAR(60) DEFAULT NULL COMMENT 'Estimasi tiba, contoh: 2-3 hari',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_courier_code_service` (`code`, `service`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `couriers` (`code`, `name`, `service`, `method`, `cost`, `eta`, `sort_order`) VALUES
('pickup',   'Ambil di Workshop',      'Gratis',           'pickup', 0,      'Siap sesuai estimasi',  1),
('taka',     'Kurir TAKA',             'Area Kab. Bekasi', 'local',  0,      '1 hari',                2),
('gojek',    'Gojek / Grab Instant',   'Instant (1 kota)', 'local',  45000,  '2-4 jam',               3),
('jne',      'JNE',                    'Reguler',          'cargo',  28000,  '2-3 hari',              4),
('jnt',      'J&T Express',            'EZ',               'cargo',  26000,  '2-3 hari',              5),
('sicepat',  'SiCepat',                'REG',              'cargo',  24000,  '2-4 hari',              6),
('anteraja', 'AnterAja',               'Reguler',          'cargo',  25000,  '2-4 hari',              7),
('pos',      'POS Indonesia',          'Kilat Khusus',     'cargo',  22000,  '3-5 hari',              8),
('jne',      'JNE Trucking',           'JTR (Kargo besar)','cargo',  150000, '3-6 hari',              9);

-- ---------------------------------------------------------------------
-- orders: hubungkan ke pelanggan, kurir, alamat detail + titik peta, resi
-- ---------------------------------------------------------------------
ALTER TABLE `orders`
  ADD COLUMN IF NOT EXISTS `customer_id` INT UNSIGNED NULL AFTER `order_code`,
  ADD COLUMN IF NOT EXISTS `courier_name` VARCHAR(80) NULL AFTER `shipping_method`,
  ADD COLUMN IF NOT EXISTS `courier_service` VARCHAR(80) NULL AFTER `courier_name`,
  ADD COLUMN IF NOT EXISTS `courier_eta` VARCHAR(60) NULL AFTER `courier_service`,
  ADD COLUMN IF NOT EXISTS `tracking_number` VARCHAR(80) NULL AFTER `courier_eta`,
  ADD COLUMN IF NOT EXISTS `ship_recipient` VARCHAR(150) NULL,
  ADD COLUMN IF NOT EXISTS `ship_phone` VARCHAR(30) NULL,
  ADD COLUMN IF NOT EXISTS `ship_province` VARCHAR(80) NULL,
  ADD COLUMN IF NOT EXISTS `ship_city` VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS `ship_district` VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS `ship_village` VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS `ship_postal_code` VARCHAR(10) NULL,
  ADD COLUMN IF NOT EXISTS `ship_street` VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS `ship_notes` VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS `ship_lat` DECIMAL(10,7) NULL,
  ADD COLUMN IF NOT EXISTS `ship_lng` DECIMAL(10,7) NULL,
  ADD COLUMN IF NOT EXISTS `cancel_reason` VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS `paid_at` DATETIME NULL,
  ADD COLUMN IF NOT EXISTS `shipped_at` DATETIME NULL,
  ADD COLUMN IF NOT EXISTS `completed_at` DATETIME NULL;

ALTER TABLE `orders`
  ADD KEY IF NOT EXISTS `idx_orders_customer` (`customer_id`);

-- Status pesanan gaya marketplace:
--   belum_bayar -> dikemas -> dikirim -> selesai   (atau batal)
-- Pesanan lama: baru -> belum_bayar, diproses -> dikemas.
ALTER TABLE `orders`
  MODIFY `status` ENUM('baru','diproses','belum_bayar','dikemas','dikirim','selesai','batal')
  NOT NULL DEFAULT 'belum_bayar';
UPDATE `orders` SET `status` = 'belum_bayar' WHERE `status` = 'baru';
UPDATE `orders` SET `status` = 'dikemas'     WHERE `status` = 'diproses';
ALTER TABLE `orders`
  MODIFY `status` ENUM('belum_bayar','dikemas','dikirim','selesai','batal')
  NOT NULL DEFAULT 'belum_bayar';

-- FK orders.customer_id (dibuat terpisah supaya aman dijalankan ulang)
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'
              AND CONSTRAINT_NAME = 'fk_orders_customer');
SET @sql := IF(@fk = 0,
  'ALTER TABLE `orders` ADD CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- order_tracking: riwayat perjalanan pesanan (tampil sebagai timeline)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_tracking` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `status` VARCHAR(30) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `note` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tracking_order` (`order_id`),
  CONSTRAINT `fk_tracking_order` FOREIGN KEY (`order_id`)
    REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- order_reviews: penilaian pelanggan setelah pesanan selesai
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `customer_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` VARCHAR(1000) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_review_order` (`order_id`),
  KEY `idx_review_customer` (`customer_id`),
  CONSTRAINT `fk_review_order` FOREIGN KEY (`order_id`)
    REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_review_customer` FOREIGN KEY (`customer_id`)
    REFERENCES `customers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- login_attempts: pembatas percobaan login (anti tebak-password)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attempt_lookup` (`email`, `ip`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Nomor WhatsApp perusahaan (nomor simulasi untuk prototipe):
-- 0856-0750-8549  ->  format internasional 6285607508549
-- ---------------------------------------------------------------------
UPDATE `site_settings` SET `setting_value` = '6285607508549' WHERE `setting_key` = 'company_whatsapp';
UPDATE `social_links`
   SET `value` = '6285607508549', `url` = 'https://wa.me/6285607508549', `is_active` = 1
 WHERE `platform` = 'whatsapp';
UPDATE `social_links`
   SET `value` = '+62 856-0750-8549'
 WHERE `platform` = 'phone';

-- Selesai.

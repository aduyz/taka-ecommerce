-- =====================================================================
-- TAKA - Teknik Adikarya Abadi
-- STEP 4 - Migrasi final: Theme Settings, Website Packages, Order Mgmt
--
-- File ini TIDAK menimpa database/taka_ecommerce.sql atau
-- database/step2_admin_cms.sql. Murni tambahan idempotent - aman
-- dijalankan berkali-kali.
--
-- CARA PAKAI (urutan WAJIB):
-- 1. database/taka_ecommerce.sql       (Step 1)
-- 2. database/step2_admin_cms.sql      (Step 2)
-- 3. database/step4_final.sql          (Step 4 - file ini)
--    mysql -u root taka_ecommerce < database/step4_final.sql
-- =====================================================================

SET NAMES utf8mb4;
USE `taka_ecommerce`;

-- ---------------------------------------------------------------------
-- Theme Settings: warna & radius tombol, disimpan di site_settings
-- (tabel key-value yang sama seperti pengaturan lain) supaya tidak perlu
-- tabel baru untuk sesuatu yang sederhana. Nilai default = tema TAKA
-- yang sudah ada sekarang - tampilan situs TIDAK berubah kalau owner
-- belum pernah membuka menu Theme Settings.
-- ---------------------------------------------------------------------
INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('theme_primary_color',    '#c09a5c'),
('theme_secondary_color',  '#131315'),
('theme_accent_color',     '#8a6a37'),
('theme_background_color', '#eeefee'),
('theme_text_color',       '#131315'),
('theme_button_radius',    '2px')
ON DUPLICATE KEY UPDATE setting_key = VALUES(setting_key);

-- ---------------------------------------------------------------------
-- Website Packages: paket layanan yang bisa diatur admin (nama, harga,
-- estimasi waktu, fitur, status) - tidak ada harga hardcode di kode.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `packages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL COMMENT 'contoh: Basic, Business, Custom',
  `price` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `duration_estimate` VARCHAR(100) DEFAULT NULL COMMENT 'contoh: 3-5 hari kerja',
  `features` TEXT DEFAULT NULL COMMENT 'satu fitur per baris (newline-separated)',
  `is_highlighted` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'tandai sebagai paket paling direkomendasikan',
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tidak ada seed data paket dummy di sini dengan sengaja - owner mengisi
-- paketnya sendiri lewat Admin > Website Packages sesuai kebutuhan bisnis
-- masing-masing (tidak boleh ada harga fiktif yang terlihat seperti data asli).

-- ---------------------------------------------------------------------
-- Orders: tidak perlu ALTER apa pun - kolom status (baru/diproses/
-- dikirim/selesai/batal) sudah dibuat sejak Step 1 dan sudah cukup
-- untuk mencakup New/Processing/Completed/Cancelled yang diminta Step 4
-- (dengan tambahan "dikirim" sebagai tahap opsional di antaranya).
-- ---------------------------------------------------------------------

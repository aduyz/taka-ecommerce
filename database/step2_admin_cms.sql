-- =====================================================================
-- TAKA - Teknik Adikarya Abadi
-- STEP 2 - Migrasi tambahan untuk Admin CMS
--
-- File ini TIDAK menimpa/menulis ulang database/taka_ecommerce.sql
-- (Step 1). Ini murni penambahan kolom & data yang dibutuhkan oleh
-- fitur CMS Step 2 (Portfolio tanggal/deskripsi, Banner subtitle/tombol/
-- tipe link, kelengkapan platform Social Media, kelengkapan key untuk
-- Website Settings seperti logo/favicon/deskripsi bisnis).
--
-- CARA PAKAI:
-- 1. Pastikan database/taka_ecommerce.sql (Step 1) SUDAH di-import lebih dulu.
-- 2. Baru import file ini setelahnya:
--    mysql -u root taka_ecommerce < database/step2_admin_cms.sql
--    (atau lewat phpMyAdmin -> tab Import, database taka_ecommerce sudah aktif)
--
-- File ini aman dijalankan ulang (idempotent) - kolom yang sudah ada
-- tidak akan dibuat dua kali, data yang sudah ada tidak akan diduplikasi.
-- =====================================================================

-- PENTING: paksa koneksi pakai utf8mb4 (lihat catatan yang sama di
-- database/taka_ecommerce.sql) supaya karakter khusus tidak rusak.
SET NAMES utf8mb4;

USE `taka_ecommerce`;

-- ---------------------------------------------------------------------
-- portfolio: tambah deskripsi & tanggal (dibutuhkan form Portfolio Step 2)
-- ---------------------------------------------------------------------
ALTER TABLE `portfolio`
  ADD COLUMN IF NOT EXISTS `description` TEXT NULL AFTER `subtitle`,
  ADD COLUMN IF NOT EXISTS `event_date` DATE NULL AFTER `description`;

-- ---------------------------------------------------------------------
-- banners: tambah subtitle, button_text, link_type (dibutuhkan form Banner Step 2)
-- ---------------------------------------------------------------------
ALTER TABLE `banners`
  ADD COLUMN IF NOT EXISTS `subtitle` VARCHAR(150) NULL AFTER `title`,
  ADD COLUMN IF NOT EXISTS `button_text` VARCHAR(50) NULL AFTER `subtitle`,
  ADD COLUMN IF NOT EXISTS `link_type` ENUM(
    'internal','whatsapp','instagram','facebook','tiktok','youtube','marketplace','external'
  ) NOT NULL DEFAULT 'external' AFTER `link_url`;

-- ---------------------------------------------------------------------
-- social_links: tambahkan UNIQUE KEY di kolom platform.
-- WAJIB ada supaya fitur "Simpan Semua" di admin/social_media.php (yang
-- pakai "INSERT ... ON DUPLICATE KEY UPDATE") benar-benar meng-update
-- baris yang sudah ada, bukan malah menambah baris baru/duplikat setiap
-- kali disimpan.
-- ---------------------------------------------------------------------
ALTER TABLE `social_links`
  ADD UNIQUE KEY IF NOT EXISTS `uq_social_platform` (`platform`);

-- ---------------------------------------------------------------------
-- social_links: lengkapi platform yang belum ada di seed Step 1
-- (Step 1 baru mengisi whatsapp/email/phone dari data existing di HTML).
-- Step 2 butuh instagram/tiktok/facebook/youtube/website supaya admin
-- tinggal mengisi nilainya, tidak perlu insert baris baru sendiri.
-- ---------------------------------------------------------------------
INSERT INTO `social_links` (`platform`, `label`, `value`, `url`, `is_active`, `sort_order`)
SELECT * FROM (SELECT 'instagram' AS a, 'Instagram' AS b, '' AS c, NULL AS d, 0 AS e, 4 AS f) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `social_links` WHERE `platform` = 'instagram');

INSERT INTO `social_links` (`platform`, `label`, `value`, `url`, `is_active`, `sort_order`)
SELECT * FROM (SELECT 'tiktok' AS a, 'TikTok' AS b, '' AS c, NULL AS d, 0 AS e, 5 AS f) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `social_links` WHERE `platform` = 'tiktok');

INSERT INTO `social_links` (`platform`, `label`, `value`, `url`, `is_active`, `sort_order`)
SELECT * FROM (SELECT 'facebook' AS a, 'Facebook' AS b, '' AS c, NULL AS d, 0 AS e, 6 AS f) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `social_links` WHERE `platform` = 'facebook');

INSERT INTO `social_links` (`platform`, `label`, `value`, `url`, `is_active`, `sort_order`)
SELECT * FROM (SELECT 'youtube' AS a, 'YouTube' AS b, '' AS c, NULL AS d, 0 AS e, 7 AS f) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `social_links` WHERE `platform` = 'youtube');

INSERT INTO `social_links` (`platform`, `label`, `value`, `url`, `is_active`, `sort_order`)
SELECT * FROM (SELECT 'website' AS a, 'Website' AS b, '' AS c, NULL AS d, 1 AS e, 8 AS f) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `social_links` WHERE `platform` = 'website');

-- ---------------------------------------------------------------------
-- site_settings: lengkapi key baru yang dibutuhkan form Settings Step 2
-- (logo, favicon, deskripsi bisnis). Key lain sudah ada dari Step 1.
-- ---------------------------------------------------------------------
INSERT INTO `site_settings` (`setting_key`, `setting_value`)
SELECT * FROM (SELECT 'business_description' AS a,
  'TAKA — Teknik Adikarya Abadi bergerak di bidang jasa pemotongan material logam dan non-logam menggunakan teknologi CNC laser cutting dan CNC router.' AS b) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `site_settings` WHERE `setting_key` = 'business_description');

INSERT INTO `site_settings` (`setting_key`, `setting_value`)
SELECT * FROM (SELECT 'logo_path' AS a, '' AS b) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `site_settings` WHERE `setting_key` = 'logo_path');

INSERT INTO `site_settings` (`setting_key`, `setting_value`)
SELECT * FROM (SELECT 'favicon_path' AS a, '' AS b) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `site_settings` WHERE `setting_key` = 'favicon_path');

INSERT INTO `site_settings` (`setting_key`, `setting_value`)
SELECT * FROM (SELECT 'company_email' AS a, 'hello@taka-cutting.co.id' AS b) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `site_settings` WHERE `setting_key` = 'company_email');

INSERT INTO `site_settings` (`setting_key`, `setting_value`)
SELECT * FROM (SELECT 'company_whatsapp' AS a, '6280000000000' AS b) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `site_settings` WHERE `setting_key` = 'company_whatsapp');

-- Selesai migrasi Step 2.

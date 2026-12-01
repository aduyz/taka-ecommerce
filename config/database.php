<?php
/**
 * config/database.php
 * -------------------------------------------------------------------
 * Satu-satunya tempat konfigurasi koneksi database untuk seluruh
 * project TAKA. JANGAN taruh kredensial database di file lain -
 * semua file backend (admin, actions, dll) wajib require file ini.
 *
 * Default di bawah sudah cocok untuk instalasi XAMPP standar
 * (MySQL via port 3306, user root, tanpa password).
 * Cukup ubah 4 konstanta ini kalau environment Anda berbeda.
 * -------------------------------------------------------------------
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'taka_ecommerce');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * getDBConnection()
 * Mengembalikan instance PDO yang sudah terkonfigurasi (prepared
 * statements aktif, error dilempar sebagai exception, hasil fetch
 * default berupa associative array).
 *
 * Dipanggil ulang di banyak file, tapi koneksi dibuat sekali saja
 * per request (static cache) supaya tidak connect berkali-kali.
 */
function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Pesan error disederhanakan untuk pengguna, detail asli tetap di-log.
        error_log('DB Connection Error: ' . $e->getMessage());
        die('Koneksi database gagal. Pastikan MySQL di XAMPP sudah berjalan dan '
            . 'database "' . DB_NAME . '" sudah di-import dari database/taka_ecommerce.sql.');
    }

    return $pdo;
}

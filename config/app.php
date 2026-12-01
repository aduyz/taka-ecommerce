<?php
/**
 * config/app.php
 * -------------------------------------------------------------------
 * Pengaturan aplikasi (selain koneksi database).
 *
 * GOOGLE_CLIENT_ID
 *   Kosong ('')  -> tombol "Masuk dengan Google" berjalan dalam MODE SIMULASI
 *                   (cocok untuk localhost/demo: pelanggan mengisi nama & email
 *                   Google-nya, akun dibuat/ditautkan tanpa memanggil Google).
 *   Terisi       -> memakai Google Identity Services sungguhan. Token dari
 *                   Google diverifikasi di server (api/auth.php) sebelum akun
 *                   dibuat. Cara mendapatkan Client ID: Google Cloud Console ->
 *                   APIs & Services -> Credentials -> OAuth client ID (Web),
 *                   tambahkan http://localhost ke "Authorized JavaScript origins".
 * -------------------------------------------------------------------
 */
define('GOOGLE_CLIENT_ID', '');

// Batas percobaan login gagal per email+IP dalam 15 menit
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_WINDOW_MINUTES', 15);

// Maksimal pesanan baru per pelanggan per jam (anti spam)
define('ORDER_MAX_PER_HOUR', 10);

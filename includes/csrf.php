<?php
/**
 * includes/csrf.php
 * -------------------------------------------------------------------
 * Proteksi CSRF sederhana untuk semua form admin (native PHP, tanpa
 * library luar). Token disimpan di session, dicocokkan pakai
 * hash_equals() supaya aman dari timing attack.
 * -------------------------------------------------------------------
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Ambil token CSRF aktif, generate kalau belum ada. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Cetak <input type="hidden"> siap pakai di dalam <form>. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/** True kalau token yang dikirim via POST cocok dengan token di session. */
function csrf_verify(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return !empty($_SESSION['csrf_token']) && is_string($sent)
        && hash_equals($_SESSION['csrf_token'], $sent);
}

<?php
/**
 * includes/auth.php
 * -------------------------------------------------------------------
 * Helper session & proteksi login untuk area admin.
 * Semua halaman di dalam admin/ (kecuali login.php) wajib
 * require file ini lalu panggil requireAdminLogin() di baris paling atas.
 * -------------------------------------------------------------------
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Redirect ke halaman login kalau belum login sebagai admin.
 * Panggil ini di paling atas setiap halaman admin yang dilindungi.
 */
function requireAdminLogin(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * True kalau sedang login sebagai admin.
 */
function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_id']);
}

/**
 * Simpan data admin yang login ke dalam session.
 */
function loginAdminSession(array $user): void
{
    session_regenerate_id(true); // cegah session fixation
    $_SESSION['admin_id']       = $user['id'];
    $_SESSION['admin_username'] = $user['username'];
    $_SESSION['admin_name']     = $user['full_name'] ?: $user['username'];
}

/**
 * Hapus seluruh data session admin (dipakai saat logout).
 */
function destroyAdminSession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

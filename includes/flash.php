<?php
/**
 * includes/flash.php
 * -------------------------------------------------------------------
 * Notifikasi sukses/gagal ala "flash message" - disimpan sebentar di
 * session, tampil sekali setelah redirect (pola Post/Redirect/Get),
 * lalu otomatis hilang.
 * -------------------------------------------------------------------
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Simpan pesan untuk ditampilkan di request berikutnya. */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Ambil & hapus pesan flash (dipanggil sekali di halaman tujuan). */
function flash_get(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/** Cetak HTML box notifikasi kalau ada flash message tersimpan. */
function flash_render(): void
{
    $f = flash_get();
    if (!$f) return;
    $cls = $f['type'] === 'success' ? 'success' : 'error';
    echo '<div class="alert ' . $cls . '">' . htmlspecialchars($f['message'], ENT_QUOTES, 'UTF-8') . '</div>';
}

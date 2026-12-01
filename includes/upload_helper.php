<?php
/**
 * includes/upload_helper.php
 * -------------------------------------------------------------------
 * Helper upload gambar yang dipakai bersama oleh Produk, Portofolio,
 * Banner, dan Settings (logo/favicon). Validasi ganda: ekstensi file
 * DAN tipe MIME asli (bukan cuma percaya nama file), ukuran maksimum,
 * lalu simpan dengan nama file baru yang aman & unik supaya tidak
 * bentrok/mengganti file lain dan tidak bisa dipakai untuk path traversal.
 * -------------------------------------------------------------------
 */

const UPLOAD_MAX_BYTES = 2 * 1024 * 1024; // 2MB
const UPLOAD_ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'webp'];
const UPLOAD_ALLOWED_MIME = [
    'image/jpeg' => true,
    'image/png'  => true,
    'image/webp' => true,
];

/**
 * Proses satu file dari $_FILES[$field] dan simpan ke assets/{destSubDir}/.
 * $destSubDir contoh: 'products', 'portfolio', 'banners', 'site'.
 *
 * Return: ['ok'=>bool, 'path'=>string|null (relatif dari root project), 'error'=>string|null]
 */
function handleImageUpload(string $field, string $destSubDir): array
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        // Tidak ada file diupload - bukan error, hanya "tidak ada perubahan gambar"
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    $file = $_FILES[$field];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'Upload gagal (kode error: ' . $file['error'] . ').'];
    }

    if ($file['size'] <= 0 || $file['size'] > UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'path' => null, 'error' => 'Ukuran file maksimal 2MB.'];
    }

    // Validasi ekstensi (case-insensitive)
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, UPLOAD_ALLOWED_EXT, true)) {
        return ['ok' => false, 'path' => null, 'error' => 'Format file harus JPG, JPEG, PNG, atau WebP.'];
    }

    // Validasi MIME type ASLI dari isi file (bukan cuma nama/ekstensi klaim browser)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $realMime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (empty(UPLOAD_ALLOWED_MIME[$realMime])) {
        return ['ok' => false, 'path' => null, 'error' => 'Isi file bukan gambar JPG/PNG/WebP yang valid.'];
    }

    // Pastikan benar-benar file upload (bukan disisipkan lewat cara lain)
    if (!is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'path' => null, 'error' => 'Upload tidak valid.'];
    }

    $destSubDir = trim($destSubDir, '/');
    $destDirAbs = __DIR__ . '/../assets/' . $destSubDir;
    if (!is_dir($destDirAbs)) {
        mkdir($destDirAbs, 0775, true);
    }

    // Nama file baru: aman & unik, tidak bergantung nama asli sama sekali
    // supaya tidak ada risiko path traversal / karakter aneh / bentrok nama.
    $newName = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destPathAbs = $destDirAbs . '/' . $newName;

    if (!move_uploaded_file($file['tmp_name'], $destPathAbs)) {
        return ['ok' => false, 'path' => null, 'error' => 'Gagal menyimpan file ke server.'];
    }

    $relativePath = 'assets/' . $destSubDir . '/' . $newName;
    return ['ok' => true, 'path' => $relativePath, 'error' => null];
}

/**
 * Hapus file lama secara best-effort (dipakai saat gambar diganti/dihapus).
 * Diam-diam gagal kalau file tidak ada - tidak boleh menghentikan proses CRUD.
 */
function deleteManagedFile(?string $relativePath): void
{
    if (!$relativePath) return;
    // Hanya izinkan hapus file di dalam folder assets/ milik project ini.
    if (strpos($relativePath, 'assets/') !== 0) return;
    $full = __DIR__ . '/../' . $relativePath;
    if (is_file($full)) {
        @unlink($full);
    }
}

<?php
/**
 * actions/category_actions.php — proses create/update/delete/toggle kategori.
 * Selalu redirect kembali ke admin/categories.php dengan flash message.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();

function backToList(): void
{
    header('Location: ../admin/categories.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    backToList();
}

if (!csrf_verify()) {
    flash_set('error', 'Sesi form kedaluwarsa, silakan coba lagi.');
    backToList();
}

$pdo    = getDBConnection();
$action = $_POST['action'] ?? '';
$id     = isset($_POST['id']) ? (int)$_POST['id'] : 0;

try {
    if ($action === 'create' || $action === 'update') {
        $name      = trim($_POST['name'] ?? '');
        $slug      = strtolower(trim($_POST['slug'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '' || $slug === '') {
            flash_set('error', 'Nama dan slug wajib diisi.');
            backToList();
        }
        if (!preg_match('/^[a-z0-9\-]+$/', $slug)) {
            flash_set('error', 'Slug hanya boleh huruf kecil, angka, dan tanda strip.');
            backToList();
        }

        // Cek slug unik (kecuali dirinya sendiri saat update)
        $check = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug AND id != :id');
        $check->execute(['slug' => $slug, 'id' => $id]);
        if ($check->fetch()) {
            flash_set('error', 'Slug "' . $slug . '" sudah dipakai kategori lain.');
            backToList();
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare(
                'INSERT INTO categories (slug, name, sort_order, is_active) VALUES (:slug, :name, :sort_order, :is_active)'
            );
            $stmt->execute(['slug' => $slug, 'name' => $name, 'sort_order' => $sortOrder, 'is_active' => $isActive]);
            flash_set('success', 'Kategori "' . $name . '" berhasil ditambahkan.');
        } else {
            $stmt = $pdo->prepare(
                'UPDATE categories SET slug = :slug, name = :name, sort_order = :sort_order, is_active = :is_active WHERE id = :id'
            );
            $stmt->execute(['slug' => $slug, 'name' => $name, 'sort_order' => $sortOrder, 'is_active' => $isActive, 'id' => $id]);
            flash_set('success', 'Kategori "' . $name . '" berhasil diperbarui.');
        }
    } elseif ($action === 'toggle') {
        $stmt = $pdo->prepare('UPDATE categories SET is_active = NOT is_active WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash_set('success', 'Status kategori berhasil diubah.');
    } elseif ($action === 'delete') {
        $countStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM products WHERE category_id = :id');
        $countStmt->execute(['id' => $id]);
        $productCount = (int)$countStmt->fetch()['c'];

        if ($productCount > 0) {
            flash_set('error', "Kategori tidak bisa dihapus karena masih dipakai oleh {$productCount} produk. Pindahkan atau hapus produk tersebut dulu.");
        } else {
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
            $stmt->execute(['id' => $id]);
            flash_set('success', 'Kategori berhasil dihapus.');
        }
    } else {
        flash_set('error', 'Aksi tidak dikenali.');
    }
} catch (Throwable $e) {
    error_log('Category action error: ' . $e->getMessage());
    flash_set('error', 'Terjadi kesalahan sistem. Coba lagi.');
}

backToList();

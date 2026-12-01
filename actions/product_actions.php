<?php
/**
 * actions/product_actions.php — proses create/update/delete/toggle produk,
 * termasuk validasi & penyimpanan upload foto produk.
 * Selalu redirect kembali ke admin/products.php dengan flash message.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/upload_helper.php';

requireAdminLogin();

function backToProducts(): void
{
    header('Location: ../admin/products.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    backToProducts();
}

if (!csrf_verify()) {
    flash_set('error', 'Sesi form kedaluwarsa, silakan coba lagi.');
    backToProducts();
}

$pdo    = getDBConnection();
$action = $_POST['action'] ?? '';
$id     = isset($_POST['id']) ? (int)$_POST['id'] : 0;

try {
    if ($action === 'create' || $action === 'update') {
        $code        = trim($_POST['product_code'] ?? '');
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $spec        = trim($_POST['spec'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price       = (float)($_POST['price'] ?? 0);
        $unit        = trim($_POST['unit'] ?? '');
        $tone        = $_POST['tone'] ?? 'steel';
        $sortOrder   = (int)($_POST['sort_order'] ?? 0);
        $isActive    = isset($_POST['is_active']) ? 1 : 0;

        if ($code === '' || $name === '' || $unit === '' || $categoryId <= 0 || $price < 0) {
            flash_set('error', 'Kode produk, nama, kategori, harga, dan satuan wajib diisi dengan benar.');
            backToProducts();
        }
        if (!in_array($tone, ['ink', 'steel', 'light', 'gold'], true)) {
            $tone = 'steel';
        }

        // Cek kode produk unik (kecuali dirinya sendiri saat update)
        $check = $pdo->prepare('SELECT id FROM products WHERE product_code = :code AND id != :id');
        $check->execute(['code' => $code, 'id' => $id]);
        if ($check->fetch()) {
            flash_set('error', 'Kode produk "' . $code . '" sudah dipakai produk lain.');
            backToProducts();
        }

        // Upload foto (opsional - kalau tidak ada file baru, gambar lama dipertahankan)
        $upload = handleImageUpload('image', 'products');
        if (!$upload['ok']) {
            flash_set('error', $upload['error']);
            backToProducts();
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare(
                'INSERT INTO products (product_code, category_id, name, spec, description, price, unit, tone, image, is_active, sort_order)
                 VALUES (:code, :cat, :name, :spec, :desc, :price, :unit, :tone, :image, :active, :sort)'
            );
            $stmt->execute([
                'code' => $code, 'cat' => $categoryId, 'name' => $name, 'spec' => $spec,
                'desc' => $description, 'price' => $price, 'unit' => $unit, 'tone' => $tone,
                'image' => $upload['path'], 'active' => $isActive, 'sort' => $sortOrder,
            ]);
            flash_set('success', 'Produk "' . $name . '" berhasil ditambahkan.');
        } else {
            // Ambil gambar lama dulu (buat dihapus kalau ada gambar baru)
            $old = $pdo->prepare('SELECT image FROM products WHERE id = :id');
            $old->execute(['id' => $id]);
            $oldImage = $old->fetchColumn();

            $newImage = $upload['path'] ?? $oldImage; // kalau tidak upload baru, pakai yang lama

            $stmt = $pdo->prepare(
                'UPDATE products SET product_code=:code, category_id=:cat, name=:name, spec=:spec,
                 description=:desc, price=:price, unit=:unit, tone=:tone, image=:image,
                 is_active=:active, sort_order=:sort WHERE id=:id'
            );
            $stmt->execute([
                'code' => $code, 'cat' => $categoryId, 'name' => $name, 'spec' => $spec,
                'desc' => $description, 'price' => $price, 'unit' => $unit, 'tone' => $tone,
                'image' => $newImage, 'active' => $isActive, 'sort' => $sortOrder, 'id' => $id,
            ]);

            if ($upload['path'] && $oldImage && $oldImage !== $upload['path']) {
                deleteManagedFile($oldImage);
            }
            flash_set('success', 'Produk "' . $name . '" berhasil diperbarui.');
        }
    } elseif ($action === 'toggle') {
        $stmt = $pdo->prepare('UPDATE products SET is_active = NOT is_active WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash_set('success', 'Status produk berhasil diubah.');
    } elseif ($action === 'delete') {
        $old = $pdo->prepare('SELECT image, name FROM products WHERE id = :id');
        $old->execute(['id' => $id]);
        $row = $old->fetch();

        $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);

        if ($row) {
            deleteManagedFile($row['image']);
            flash_set('success', 'Produk "' . $row['name'] . '" berhasil dihapus.');
        } else {
            flash_set('success', 'Produk berhasil dihapus.');
        }
    } else {
        flash_set('error', 'Aksi tidak dikenali.');
    }
} catch (Throwable $e) {
    error_log('Product action error: ' . $e->getMessage());
    flash_set('error', 'Terjadi kesalahan sistem. Coba lagi.');
}

backToProducts();

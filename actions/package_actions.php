<?php
/**
 * actions/package_actions.php — proses create/update/delete/toggle paket.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();

function backToPackages(): void
{
    header('Location: ../admin/packages.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    backToPackages();
}
if (!csrf_verify()) {
    flash_set('error', 'Sesi form kedaluwarsa, silakan coba lagi.');
    backToPackages();
}

$pdo    = getDBConnection();
$action = $_POST['action'] ?? '';
$id     = isset($_POST['id']) ? (int)$_POST['id'] : 0;

try {
    if ($action === 'create' || $action === 'update') {
        $name       = trim($_POST['name'] ?? '');
        $price      = (float)($_POST['price'] ?? 0);
        $duration   = trim($_POST['duration_estimate'] ?? '');
        $features   = trim($_POST['features'] ?? '');
        $highlight  = isset($_POST['is_highlighted']) ? 1 : 0;
        $status     = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $sortOrder  = (int)($_POST['sort_order'] ?? 0);

        if ($name === '' || $price < 0) {
            flash_set('error', 'Nama paket dan harga wajib diisi dengan benar.');
            backToPackages();
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare(
                'INSERT INTO packages (name, price, duration_estimate, features, is_highlighted, status, sort_order)
                 VALUES (:name, :price, :duration, :features, :highlight, :status, :sort)'
            );
            $stmt->execute([
                'name' => $name, 'price' => $price, 'duration' => $duration ?: null,
                'features' => $features ?: null, 'highlight' => $highlight, 'status' => $status, 'sort' => $sortOrder,
            ]);
            flash_set('success', 'Paket "' . $name . '" berhasil ditambahkan.');
        } else {
            $stmt = $pdo->prepare(
                'UPDATE packages SET name=:name, price=:price, duration_estimate=:duration, features=:features,
                 is_highlighted=:highlight, status=:status, sort_order=:sort WHERE id=:id'
            );
            $stmt->execute([
                'name' => $name, 'price' => $price, 'duration' => $duration ?: null,
                'features' => $features ?: null, 'highlight' => $highlight, 'status' => $status,
                'sort' => $sortOrder, 'id' => $id,
            ]);
            flash_set('success', 'Paket "' . $name . '" berhasil diperbarui.');
        }
    } elseif ($action === 'toggle') {
        $stmt = $pdo->prepare("UPDATE packages SET status = IF(status='active','inactive','active') WHERE id = :id");
        $stmt->execute(['id' => $id]);
        flash_set('success', 'Status paket berhasil diubah.');
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM packages WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash_set('success', 'Paket berhasil dihapus.');
    } else {
        flash_set('error', 'Aksi tidak dikenali.');
    }
} catch (Throwable $e) {
    error_log('Package action error: ' . $e->getMessage());
    flash_set('error', 'Terjadi kesalahan sistem. Coba lagi.');
}

backToPackages();

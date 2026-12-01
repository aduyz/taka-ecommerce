<?php
/**
 * actions/courier_actions.php — create/update/toggle/delete jasa kirim.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();

function backToCouriers(): void { header('Location: ../admin/couriers.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') backToCouriers();
if (!csrf_verify()) {
    flash_set('error', 'Sesi form kedaluwarsa, silakan coba lagi.');
    backToCouriers();
}

$pdo    = getDBConnection();
$action = $_POST['action'] ?? '';
$id     = isset($_POST['id']) ? (int)$_POST['id'] : 0;

try {
    if ($action === 'create' || $action === 'update') {
        $name    = trim((string)($_POST['name'] ?? ''));
        $service = trim((string)($_POST['service'] ?? ''));
        $code    = strtolower(trim((string)($_POST['code'] ?? '')));
        $method  = in_array($_POST['method'] ?? '', ['pickup', 'local', 'cargo'], true) ? $_POST['method'] : 'cargo';
        $cost    = max(0, (float)($_POST['cost'] ?? 0));
        $eta     = trim((string)($_POST['eta'] ?? ''));
        $sort    = (int)($_POST['sort_order'] ?? 0);
        $active  = ($_POST['is_active'] ?? '1') === '0' ? 0 : 1;

        if ($name === '' || !preg_match('/^[a-z0-9_\-]{1,30}$/', $code)) {
            flash_set('error', 'Nama dan kode kurir wajib diisi dengan benar.');
            backToCouriers();
        }
        $p = ['name' => $name, 'service' => $service, 'code' => $code, 'method' => $method,
              'cost' => $cost, 'eta' => $eta ?: null, 'sort' => $sort, 'active' => $active];
        if ($action === 'create') {
            $pdo->prepare('INSERT INTO couriers (code, name, service, method, cost, eta, sort_order, is_active)
                           VALUES (:code, :name, :service, :method, :cost, :eta, :sort, :active)')->execute($p);
            flash_set('success', 'Jasa kirim ditambahkan.');
        } else {
            $pdo->prepare('UPDATE couriers SET code=:code, name=:name, service=:service, method=:method, cost=:cost,
                           eta=:eta, sort_order=:sort, is_active=:active WHERE id=:id')->execute($p + ['id' => $id]);
            flash_set('success', 'Jasa kirim diperbarui.');
        }
    } elseif ($action === 'toggle') {
        $pdo->prepare('UPDATE couriers SET is_active = 1 - is_active WHERE id = :id')->execute(['id' => $id]);
        flash_set('success', 'Status jasa kirim diubah.');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM couriers WHERE id = :id')->execute(['id' => $id]);
        flash_set('success', 'Jasa kirim dihapus.');
    } else {
        flash_set('error', 'Aksi tidak dikenali.');
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash_set('error', 'Kombinasi kode dan layanan sudah ada. Gunakan kode / layanan yang berbeda.');
    } else {
        error_log('Courier action error: ' . $e->getMessage());
        flash_set('error', 'Terjadi kesalahan sistem. Coba lagi.');
    }
} catch (Throwable $e) {
    error_log('Courier action error: ' . $e->getMessage());
    flash_set('error', 'Terjadi kesalahan sistem. Coba lagi.');
}
backToCouriers();

<?php
/**
 * actions/customer_actions.php — admin mengaktifkan / menonaktifkan akun pelanggan.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$back = $id > 0 ? '../admin/customer_detail.php?id=' . $id : '../admin/customers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . $back); exit; }
if (!csrf_verify()) {
    flash_set('error', 'Sesi form kedaluwarsa, silakan coba lagi.');
    header('Location: ' . $back); exit;
}

try {
    if (($_POST['action'] ?? '') === 'toggle') {
        getDBConnection()->prepare('UPDATE customers SET is_active = 1 - is_active WHERE id = :id')->execute(['id' => $id]);
        flash_set('success', 'Status akun pelanggan diperbarui.');
    } else {
        flash_set('error', 'Aksi tidak dikenali.');
    }
} catch (Throwable $e) {
    error_log('Customer action error: ' . $e->getMessage());
    flash_set('error', 'Terjadi kesalahan sistem. Coba lagi.');
}
header('Location: ' . $back);
exit;

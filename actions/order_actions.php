<?php
/**
 * actions/order_actions.php — admin mengubah status pesanan.
 * Alur: belum_bayar -> dikemas (pembayaran WhatsApp dikonfirmasi admin)
 *       -> dikirim (+ nomor resi) -> selesai, atau batal.
 * Setiap perubahan otomatis masuk ke timeline pelacakan pelanggan.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/order_helper.php';

requireAdminLogin();

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$back = ($_POST['back'] ?? '') === 'detail' && $id > 0 ? '../admin/order_detail.php?id=' . $id : '../admin/orders.php';

function goBack(string $to): void
{
    header('Location: ' . $to);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    goBack($back);
}
if (!csrf_verify()) {
    flash_set('error', 'Sesi form kedaluwarsa, silakan coba lagi.');
    goBack($back);
}

$pdo    = getDBConnection();
$action = $_POST['action'] ?? '';

try {
    if ($action === 'update_status') {
        $status = (string)($_POST['status'] ?? '');
        if (!in_array($status, ORDER_STATUSES, true)) {
            flash_set('error', 'Status tidak valid.');
            goBack($back);
        }
        $tracking = isset($_POST['tracking_number']) ? trim((string)$_POST['tracking_number']) : null;
        $note     = isset($_POST['note']) ? trim((string)$_POST['note']) : null;

        $pdo->beginTransaction();
        $changed = setOrderStatus(
            $pdo, $id, $status, $note, $tracking,
            $status === 'batal' ? ($note !== '' && $note !== null ? $note : 'Dibatalkan oleh admin') : null
        );
        $pdo->commit();
        flash_set('success', $changed ? 'Status pesanan berhasil diperbarui.' : 'Tidak ada perubahan.');
    } else {
        flash_set('error', 'Aksi tidak dikenali.');
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Order action error: ' . $e->getMessage());
    flash_set('error', 'Terjadi kesalahan sistem. Coba lagi.');
}

goBack($back);

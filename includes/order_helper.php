<?php
/**
 * includes/order_helper.php
 * -------------------------------------------------------------------
 * Logika status pesanan yang dipakai bersama oleh API pelanggan dan
 * panel admin, supaya timeline pelacakan selalu konsisten.
 *
 *   belum_bayar -> dikemas -> dikirim -> selesai      (atau batal)
 * -------------------------------------------------------------------
 */

if (!function_exists('h')) {
    /** Escape HTML singkat untuk template admin. */
    function h($v): string
    {
        return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

const ORDER_STATUSES = ['belum_bayar', 'dikemas', 'dikirim', 'selesai', 'batal'];

const ORDER_STATUS_LABELS = [
    'belum_bayar' => 'Belum Bayar',
    'dikemas'     => 'Dikemas',
    'dikirim'     => 'Dikirim',
    'selesai'     => 'Selesai',
    'batal'       => 'Dibatalkan',
];

const ORDER_STATUS_TITLES = [
    'belum_bayar' => 'Pesanan dibuat, menunggu pembayaran',
    'dikemas'     => 'Pembayaran dikonfirmasi, pesanan sedang dikemas',
    'dikirim'     => 'Pesanan diserahkan ke kurir',
    'selesai'     => 'Pesanan selesai diterima',
    'batal'       => 'Pesanan dibatalkan',
];

function addTrackingEvent(PDO $pdo, int $orderId, string $status, ?string $title = null, ?string $note = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO order_tracking (order_id, status, title, note) VALUES (:o, :s, :t, :n)'
    );
    $stmt->execute([
        'o' => $orderId,
        's' => $status,
        't' => $title ?: (ORDER_STATUS_TITLES[$status] ?? $status),
        'n' => ($note !== null && trim($note) !== '') ? mb_substr(trim($note), 0, 255) : null,
    ]);
}

/**
 * Ubah status pesanan + catat timeline + isi tanggal terkait.
 * $tracking (nomor resi) opsional - biasanya dikirim saat status "dikirim".
 * Mengembalikan false kalau status tidak valid / tidak berubah.
 */
function setOrderStatus(PDO $pdo, int $orderId, string $newStatus, ?string $note = null, ?string $tracking = null, ?string $cancelReason = null): bool
{
    if (!in_array($newStatus, ORDER_STATUSES, true)) {
        return false;
    }
    $cur = $pdo->prepare('SELECT status, tracking_number FROM orders WHERE id = :id FOR UPDATE');
    $cur->execute(['id' => $orderId]);
    $row = $cur->fetch();
    if (!$row) {
        return false;
    }

    $sets = ['status = :status'];
    $params = ['status' => $newStatus, 'id' => $orderId];

    if ($newStatus === 'dikemas')  { $sets[] = 'paid_at = COALESCE(paid_at, NOW())'; }
    if ($newStatus === 'dikirim')  { $sets[] = 'shipped_at = COALESCE(shipped_at, NOW())'; $sets[] = 'paid_at = COALESCE(paid_at, NOW())'; }
    if ($newStatus === 'selesai')  { $sets[] = 'completed_at = COALESCE(completed_at, NOW())'; }
    if ($newStatus === 'batal' && $cancelReason !== null) {
        $sets[] = 'cancel_reason = :reason';
        $params['reason'] = mb_substr($cancelReason, 0, 255);
    }
    $trackingChanged = false;
    if ($tracking !== null && trim($tracking) !== '' && trim($tracking) !== (string)$row['tracking_number']) {
        $sets[] = 'tracking_number = :trk';
        $params['trk'] = mb_substr(trim($tracking), 0, 80);
        $trackingChanged = true;
    }

    $statusChanged = $row['status'] !== $newStatus;
    if (!$statusChanged && !$trackingChanged) {
        return false;
    }

    $pdo->prepare('UPDATE orders SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($params);

    if ($statusChanged) {
        $extra = $note;
        if ($newStatus === 'dikirim' && $trackingChanged) {
            $extra = trim(($note ? $note . ' · ' : '') . 'No. resi: ' . $params['trk']);
        }
        if ($newStatus === 'batal' && $cancelReason) {
            $extra = $cancelReason;
        }
        addTrackingEvent($pdo, $orderId, $newStatus, null, $extra);
    } else {
        addTrackingEvent($pdo, $orderId, $newStatus, 'Nomor resi diperbarui', 'No. resi: ' . $params['trk']);
    }
    return true;
}

/** Format alamat pengiriman satu baris untuk ditampilkan / dikirim ke WhatsApp. */
function formatShipAddress(array $o): string
{
    $parts = array_filter([
        $o['ship_street'] ?? '',
        !empty($o['ship_village']) ? 'Kel/Desa ' . $o['ship_village'] : '',
        !empty($o['ship_district']) ? 'Kec. ' . $o['ship_district'] : '',
        $o['ship_city'] ?? '',
        $o['ship_province'] ?? '',
        $o['ship_postal_code'] ?? '',
    ], fn($v) => trim((string)$v) !== '');
    return implode(', ', $parts);
}

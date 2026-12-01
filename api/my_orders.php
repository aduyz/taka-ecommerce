<?php
/**
 * api/my_orders.php — "Pesanan Saya" milik pelanggan yang sedang login.
 *   GET  ?status=semua|belum_bayar|dikemas|dikirim|beri_nilai|selesai|batal
 *   GET  ?code=TAKA-123456            -> detail + timeline pelacakan
 *   POST action=cancel                -> batalkan (hanya saat belum bayar)
 *   POST action=confirm_received      -> "Pesanan Diterima" (hanya saat dikirim)
 *   POST action=review                -> beri nilai (hanya saat selesai, sekali per pesanan)
 * Pembayaran tetap dilakukan lewat WhatsApp; admin yang mengonfirmasi
 * pembayaran (status Belum Bayar -> Dikemas) dari panel admin.
 */
require_once __DIR__ . '/../includes/customer_auth.php';
require_once __DIR__ . '/../includes/order_helper.php';

$pdo  = getDBConnection();
$cust = requireCustomer();
$cid  = (int)$cust['id'];

function loadItems(PDO $pdo, array $orderIds): array
{
    if (!$orderIds) return [];
    $in = implode(',', array_map('intval', $orderIds));
    $rows = $pdo->query(
        "SELECT oi.order_id, oi.product_name, oi.product_price, oi.qty, oi.note, p.product_code
         FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id IN ($in) ORDER BY oi.id"
    )->fetchAll();
    $by = [];
    foreach ($rows as $r) {
        $by[(int)$r['order_id']][] = [
            'name' => $r['product_name'], 'price' => (float)$r['product_price'], 'qty' => (int)$r['qty'],
            'note' => $r['note'], 'product_code' => $r['product_code'],
        ];
    }
    return $by;
}

function shapeOrder(array $o, array $items, ?array $review): array
{
    return [
        'code' => $o['order_code'], 'status' => $o['status'],
        'status_label' => ORDER_STATUS_LABELS[$o['status']] ?? $o['status'],
        'needs_review' => $o['status'] === 'selesai' && $review === null,
        'subtotal' => (float)$o['subtotal'], 'shipping_cost' => (float)$o['shipping_cost'], 'total' => (float)$o['total'],
        'shipping_method' => $o['shipping_method'],
        'courier_name' => $o['courier_name'], 'courier_service' => $o['courier_service'], 'courier_eta' => $o['courier_eta'],
        'tracking_number' => $o['tracking_number'],
        'ship_recipient' => $o['ship_recipient'], 'ship_phone' => $o['ship_phone'],
        'ship_address' => $o['shipping_method'] === 'pickup' ? null : formatShipAddress($o),
        'ship_notes' => $o['ship_notes'],
        'ship_lat' => $o['ship_lat'] !== null ? (float)$o['ship_lat'] : null,
        'ship_lng' => $o['ship_lng'] !== null ? (float)$o['ship_lng'] : null,
        'cancel_reason' => $o['cancel_reason'],
        'created_at' => $o['created_at'], 'paid_at' => $o['paid_at'],
        'shipped_at' => $o['shipped_at'], 'completed_at' => $o['completed_at'],
        'items' => $items,
        'review' => $review,
    ];
}

function loadReviews(PDO $pdo, array $orderIds): array
{
    if (!$orderIds) return [];
    $in = implode(',', array_map('intval', $orderIds));
    $out = [];
    foreach ($pdo->query("SELECT order_id, rating, comment, created_at FROM order_reviews WHERE order_id IN ($in)") as $r) {
        $out[(int)$r['order_id']] = ['rating' => (int)$r['rating'], 'comment' => $r['comment'], 'created_at' => $r['created_at']];
    }
    return $out;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // ---- detail satu pesanan
        if (isset($_GET['code'])) {
            $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_code = :c AND customer_id = :cid');
            $stmt->execute(['c' => (string)$_GET['code'], 'cid' => $cid]);
            $o = $stmt->fetch();
            if (!$o) {
                respond(false, ['error' => 'Pesanan tidak ditemukan.'], 404);
            }
            $items = loadItems($pdo, [(int)$o['id']]);
            $rev   = loadReviews($pdo, [(int)$o['id']]);
            $tr = $pdo->prepare('SELECT status, title, note, created_at FROM order_tracking WHERE order_id = :id ORDER BY id DESC');
            $tr->execute(['id' => $o['id']]);
            $order = shapeOrder($o, $items[(int)$o['id']] ?? [], $rev[(int)$o['id']] ?? null);
            $order['tracking'] = $tr->fetchAll();
            respond(true, ['order' => $order]);
        }

        // ---- daftar pesanan (per kategori)
        $filter = (string)($_GET['status'] ?? 'semua');
        $sql = 'SELECT o.* FROM orders o LEFT JOIN order_reviews r ON r.order_id = o.id WHERE o.customer_id = :cid';
        if (in_array($filter, ORDER_STATUSES, true)) {
            $sql .= ' AND o.status = ' . $pdo->quote($filter);
        } elseif ($filter === 'beri_nilai') {
            $sql .= ' AND o.status = "selesai" AND r.id IS NULL';
        }
        $sql .= ' ORDER BY o.created_at DESC, o.id DESC LIMIT 200';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['cid' => $cid]);
        $rows = $stmt->fetchAll();
        $ids  = array_map(fn($r) => (int)$r['id'], $rows);
        $items = loadItems($pdo, $ids);
        $revs  = loadReviews($pdo, $ids);
        $list = [];
        foreach ($rows as $o) {
            $list[] = shapeOrder($o, $items[(int)$o['id']] ?? [], $revs[(int)$o['id']] ?? null);
        }
        respond(true, ['orders' => $list]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(false, ['error' => 'Metode tidak diizinkan.'], 405);
    }
    requireCsrf();
    $in = jsonInput();
    $action = (string)($in['action'] ?? '');
    $code   = (string)($in['code'] ?? '');

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_code = :c AND customer_id = :cid FOR UPDATE');
    $stmt->execute(['c' => $code, 'cid' => $cid]);
    $o = $stmt->fetch();
    if (!$o) {
        $pdo->rollBack();
        respond(false, ['error' => 'Pesanan tidak ditemukan.'], 404);
    }
    $oid = (int)$o['id'];

    if ($action === 'cancel') {
        if ($o['status'] !== 'belum_bayar') {
            $pdo->rollBack();
            respond(false, ['error' => 'Pesanan yang sudah dibayar tidak bisa dibatalkan sendiri. Hubungi kami via WhatsApp.'], 409);
        }
        setOrderStatus($pdo, $oid, 'batal', null, null, 'Dibatalkan oleh pelanggan');
        $pdo->commit();
        respond(true, []);
    }

    if ($action === 'confirm_received') {
        if ($o['status'] !== 'dikirim') {
            $pdo->rollBack();
            respond(false, ['error' => 'Pesanan ini belum berstatus Dikirim.'], 409);
        }
        setOrderStatus($pdo, $oid, 'selesai', 'Dikonfirmasi diterima oleh pelanggan');
        $pdo->commit();
        respond(true, []);
    }

    if ($action === 'review') {
        if ($o['status'] !== 'selesai') {
            $pdo->rollBack();
            respond(false, ['error' => 'Penilaian hanya bisa diberikan setelah pesanan selesai.'], 409);
        }
        $rating = (int)($in['rating'] ?? 0);
        if ($rating < 1 || $rating > 5) {
            $pdo->rollBack();
            respond(false, ['error' => 'Pilih nilai bintang 1 sampai 5.'], 422);
        }
        $comment = mb_substr(trim((string)($in['comment'] ?? '')), 0, 1000);
        $exists = $pdo->prepare('SELECT id FROM order_reviews WHERE order_id = :o');
        $exists->execute(['o' => $oid]);
        if ($exists->fetch()) {
            $pdo->rollBack();
            respond(false, ['error' => 'Pesanan ini sudah dinilai.'], 409);
        }
        $pdo->prepare('INSERT INTO order_reviews (order_id, customer_id, rating, comment) VALUES (:o, :c, :r, :m)')
            ->execute(['o' => $oid, 'c' => $cid, 'r' => $rating, 'm' => $comment !== '' ? $comment : null]);
        $pdo->commit();
        respond(true, []);
    }

    $pdo->rollBack();
    respond(false, ['error' => 'Aksi tidak dikenali.'], 400);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('my_orders.php error: ' . $e->getMessage());
    respond(false, ['error' => 'Terjadi kesalahan sistem. Coba lagi.'], 500);
}

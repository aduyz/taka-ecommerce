<?php
/**
 * admin/order_detail.php — rincian & pengelolaan satu pesanan:
 * data pelanggan, alamat + titik peta, kurir, status/resi, timeline, ulasan.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/order_helper.php';

requireAdminLogin();
$pdo = getDBConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare(
    'SELECT o.*, c.full_name AS cust_name, c.email AS cust_email, c.phone AS cust_phone
     FROM orders o LEFT JOIN customers c ON c.id = o.customer_id WHERE o.id = :id'
);
$stmt->execute(['id' => $id]);
$order = $stmt->fetch();
if (!$order) {
    flash_set('error', 'Pesanan tidak ditemukan.');
    header('Location: orders.php');
    exit;
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :id');
$itemsStmt->execute(['id' => $id]);
$items = $itemsStmt->fetchAll();

$trStmt = $pdo->prepare('SELECT * FROM order_tracking WHERE order_id = :id ORDER BY id DESC');
$trStmt->execute(['id' => $id]);
$tracking = $trStmt->fetchAll();

$rvStmt = $pdo->prepare('SELECT * FROM order_reviews WHERE order_id = :id');
$rvStmt->execute(['id' => $id]);
$review = $rvStmt->fetch();

$pickup = $order['shipping_method'] === 'pickup';
$hasPin = $order['ship_lat'] !== null && $order['ship_lng'] !== null;

$pageTitle  = 'Detail Pesanan ' . $order['order_code'];
$activeMenu = 'orders';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2>Pesanan <span class="mono"><?= h($order['order_code']) ?></span> <span class="pill <?= h($order['status']) ?>"><?= h(ORDER_STATUS_LABELS[$order['status']] ?? $order['status']) ?></span></h2>
    <p>Dibuat <?= date('d M Y H:i', strtotime($order['created_at'])) ?><?= $order['paid_at'] ? ' · Dibayar ' . date('d M Y H:i', strtotime($order['paid_at'])) : '' ?></p>
  </div>
  <a href="orders.php" class="btn secondary">← Kembali</a>
</div>

<div class="grid-2">
  <div class="panel">
    <h3>Ubah Status</h3>
    <form method="post" action="../actions/order_actions.php" class="mini-form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_status">
      <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
      <input type="hidden" name="back" value="detail">
      <div class="field">
        <label>Status</label>
        <select name="status">
          <?php foreach (ORDER_STATUS_LABELS as $val => $label): ?>
            <option value="<?= $val ?>" <?= $order['status'] === $val ? 'selected' : '' ?>><?= h($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>No. Resi <?= $pickup ? '(tidak perlu)' : '' ?></label>
        <input type="text" name="tracking_number" maxlength="80" value="<?= h($order['tracking_number']) ?>" placeholder="Isi saat status Dikirim" <?= $pickup ? 'disabled' : '' ?>>
      </div>
      <div class="field full">
        <label>Catatan untuk pelanggan (tampil di timeline)</label>
        <input type="text" name="note" maxlength="255" placeholder="Contoh: Pembayaran via WhatsApp sudah kami terima">
      </div>
      <div class="full"><button class="btn" type="submit">Simpan Status</button></div>
    </form>
    <p style="margin-top:12px;">Alur: <b>Belum Bayar</b> → (pembayaran WhatsApp dikonfirmasi) <b>Dikemas</b> → <b>Dikirim</b> → <b>Selesai</b>. Pelanggan juga bisa menekan "Pesanan Diterima" sendiri.</p>
  </div>

  <div class="panel">
    <h3>Pelacakan (tampil ke pelanggan)</h3>
    <ul class="tl">
      <?php foreach ($tracking as $t): ?>
        <li><b><?= h($t['title']) ?></b><?php if ($t['note']): ?><small><?= h($t['note']) ?></small><?php endif; ?><small><?= date('d M Y H:i', strtotime($t['created_at'])) ?></small></li>
      <?php endforeach; if (!$tracking): ?><li>Belum ada riwayat.</li><?php endif; ?>
    </ul>
  </div>
</div>

<div class="grid-2">
  <div class="panel">
    <h3>Pelanggan</h3>
    <dl class="kv">
      <dt>Akun</dt><dd><?php if ($order['customer_id']): ?><a href="customer_detail.php?id=<?= (int)$order['customer_id'] ?>"><?= h($order['cust_name']) ?></a><br><?= h($order['cust_email']) ?><?php else: ?>Tanpa akun (pesanan lama)<?php endif; ?></dd>
      <dt>Penerima</dt><dd><?= h($order['ship_recipient'] ?? $order['customer_name']) ?></dd>
      <dt>WhatsApp</dt><dd><a href="https://wa.me/<?= h(preg_replace('/[^0-9]/', '', $order['customer_phone'])) ?>" target="_blank" rel="noopener noreferrer"><?= h($order['customer_phone']) ?></a></dd>
    </dl>
  </div>
  <div class="panel">
    <h3>Pengiriman</h3>
    <dl class="kv">
      <dt>Jasa kirim</dt><dd><?= h(trim(($order['courier_name'] ?? ucfirst($order['shipping_method'])) . ' ' . ($order['courier_service'] ?? ''))) ?><?= $order['courier_eta'] ? ' · est. ' . h($order['courier_eta']) : '' ?></dd>
      <dt>No. resi</dt><dd class="mono"><?= h($order['tracking_number'] ?: '-') ?></dd>
      <dt>Alamat</dt>
      <dd><?php if ($pickup): ?>Ambil di workshop<?php else: ?>
        <?= h($order['ship_street'] ?: $order['customer_address']) ?><br>
        <?= h(implode(', ', array_filter([
            $order['ship_village'] ? 'Kel/Desa ' . $order['ship_village'] : '', $order['ship_district'] ? 'Kec. ' . $order['ship_district'] : '',
            $order['ship_city'], $order['ship_province'], $order['ship_postal_code']]))) ?>
      <?php endif; ?></dd>
      <?php if ($order['ship_notes']): ?><dt>Patokan</dt><dd><?= h($order['ship_notes']) ?></dd><?php endif; ?>
      <?php if ($hasPin): ?><dt>Titik peta</dt><dd><a href="https://www.google.com/maps?q=<?= h($order['ship_lat']) ?>,<?= h($order['ship_lng']) ?>" target="_blank" rel="noopener noreferrer">📍 <?= h($order['ship_lat']) ?>, <?= h($order['ship_lng']) ?></a></dd><?php endif; ?>
    </dl>
  </div>
</div>

<div class="table-wrap">
  <table class="admin-table">
    <thead><tr><th>Produk</th><th>Harga Satuan</th><th>Qty</th><th>Catatan</th><th>Subtotal</th></tr></thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= h($it['product_name']) ?></td>
          <td>Rp <?= number_format((float)$it['product_price'], 0, ',', '.') ?></td>
          <td><?= (int)$it['qty'] ?></td>
          <td><?= h($it['note'] ?: '-') ?></td>
          <td>Rp <?= number_format((float)$it['product_price'] * (int)$it['qty'], 0, ',', '.') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="panel" style="margin-top:18px;">
  <p style="display:flex; justify-content:space-between;"><span>Subtotal</span><b>Rp <?= number_format((float)$order['subtotal'], 0, ',', '.') ?></b></p>
  <p style="display:flex; justify-content:space-between;"><span>Ongkos Kirim</span><b>Rp <?= number_format((float)$order['shipping_cost'], 0, ',', '.') ?></b></p>
  <p style="display:flex; justify-content:space-between; font-size:16px; border-top:1px solid var(--line); padding-top:10px;"><span>Total</span><b>Rp <?= number_format((float)$order['total'], 0, ',', '.') ?></b></p>
</div>

<?php if ($review): ?>
<div class="panel">
  <h3>Penilaian Pelanggan</h3>
  <p><span class="stars-a"><?php for ($i = 1; $i <= 5; $i++): ?><span class="<?= $i <= (int)$review['rating'] ? '' : 'off' ?>">★</span><?php endfor; ?></span>
     · <?= date('d M Y H:i', strtotime($review['created_at'])) ?></p>
  <?php if ($review['comment']): ?><p style="color:var(--ink);"><?= nl2br(h($review['comment'])) ?></p><?php endif; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

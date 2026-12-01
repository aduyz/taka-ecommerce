<?php
/**
 * admin/orders.php — daftar pesanan, difilter per status (tab) + pencarian.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/order_helper.php';

requireAdminLogin();
$pdo = getDBConnection();

$statusFilter = $_GET['status'] ?? '';
$q = trim((string)($_GET['q'] ?? ''));

$counts = array_fill_keys(ORDER_STATUSES, 0);
foreach ($pdo->query('SELECT status, COUNT(*) c FROM orders GROUP BY status') as $r) {
    $counts[$r['status']] = (int)$r['c'];
}
$allCount = array_sum($counts);

$sql = 'SELECT o.*, c.full_name AS cust_name, c.email AS cust_email FROM orders o LEFT JOIN customers c ON c.id = o.customer_id WHERE 1=1';
$params = [];
if (in_array($statusFilter, ORDER_STATUSES, true)) {
    $sql .= ' AND o.status = :status';
    $params['status'] = $statusFilter;
}
if ($q !== '') {
    $sql .= ' AND (o.order_code LIKE :q OR o.customer_name LIKE :q OR o.customer_phone LIKE :q OR c.email LIKE :q)';
    $params['q'] = '%' . $q . '%';
}
$sql .= ' ORDER BY o.created_at DESC, o.id DESC LIMIT 500';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$pageTitle  = 'Pesanan';
$activeMenu = 'orders';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2>Pesanan Masuk</h2>
    <p>Pelanggan membayar lewat WhatsApp. Setelah pembayaran dikonfirmasi, ubah status ke <b>Dikemas</b>, lalu <b>Dikirim</b> (isi nomor resi), lalu <b>Selesai</b>.</p>
  </div>
</div>

<div class="tabs-bar">
  <a href="orders.php<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>" class="<?= $statusFilter === '' ? 'on' : '' ?>">Semua <em><?= $allCount ?></em></a>
  <?php foreach (ORDER_STATUS_LABELS as $val => $label): ?>
    <a href="orders.php?status=<?= $val ?><?= $q !== '' ? '&q=' . urlencode($q) : '' ?>" class="<?= $statusFilter === $val ? 'on' : '' ?>"><?= h($label) ?> <em><?= $counts[$val] ?></em></a>
  <?php endforeach; ?>
</div>

<form method="get" action="orders.php" class="filter-bar">
  <?php if ($statusFilter): ?><input type="hidden" name="status" value="<?= h($statusFilter) ?>"><?php endif; ?>
  <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cari Order ID / nama / WhatsApp / email…">
  <button class="btn xs" type="submit">Cari</button>
  <?php if ($q !== ''): ?><a href="orders.php<?= $statusFilter ? '?status=' . h($statusFilter) : '' ?>" class="btn secondary xs">Reset</a><?php endif; ?>
</form>

<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr><th>Order ID</th><th>Pelanggan</th><th>WhatsApp</th><th>Jasa Kirim</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
      <?php if (empty($orders)): ?>
        <tr class="empty-row"><td colspan="8">Belum ada pesanan.</td></tr>
      <?php else: foreach ($orders as $o): ?>
        <tr>
          <td class="mono"><?= h($o['order_code']) ?></td>
          <td>
            <?= h($o['customer_name']) ?>
            <?php if ($o['customer_id']): ?><br><a href="customer_detail.php?id=<?= (int)$o['customer_id'] ?>" style="font-size:11.5px;"><?= h($o['cust_email']) ?></a><?php endif; ?>
          </td>
          <td><a href="https://wa.me/<?= h(preg_replace('/[^0-9]/', '', $o['customer_phone'])) ?>" target="_blank" rel="noopener noreferrer"><?= h($o['customer_phone']) ?></a></td>
          <td><?= h(trim(($o['courier_name'] ?? ucfirst($o['shipping_method'])) . ' ' . ($o['courier_service'] ?? ''))) ?>
              <?php if ($o['tracking_number']): ?><br><small class="mono"><?= h($o['tracking_number']) ?></small><?php endif; ?></td>
          <td><?= date('d M Y H:i', strtotime($o['created_at'])) ?></td>
          <td>Rp <?= number_format((float)$o['total'], 0, ',', '.') ?></td>
          <td><span class="pill <?= h($o['status']) ?>"><?= h(ORDER_STATUS_LABELS[$o['status']] ?? $o['status']) ?></span></td>
          <td><a href="order_detail.php?id=<?= (int)$o['id'] ?>" class="btn secondary xs">Kelola</a></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

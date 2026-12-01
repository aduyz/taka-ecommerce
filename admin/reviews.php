<?php
/**
 * admin/reviews.php — ulasan & rating dari pelanggan.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/order_helper.php';

requireAdminLogin();
$pdo = getDBConnection();
$rows = $pdo->query(
    'SELECT r.*, o.order_code, o.id AS oid, c.full_name, c.id AS cid FROM order_reviews r
     JOIN orders o ON o.id = r.order_id JOIN customers c ON c.id = r.customer_id ORDER BY r.created_at DESC LIMIT 500'
)->fetchAll();
$avg = $rows ? array_sum(array_column($rows, 'rating')) / count($rows) : 0;

$pageTitle  = 'Ulasan';
$activeMenu = 'reviews';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2>Ulasan Pelanggan</h2>
    <p><?= count($rows) ?> ulasan<?= $rows ? ' · rata-rata <b>' . number_format($avg, 1, ',', '.') . ' / 5</b>' : '' ?></p>
  </div>
</div>

<div class="table-wrap">
  <table class="admin-table">
    <thead><tr><th>Tanggal</th><th>Pelanggan</th><th>Order</th><th>Nilai</th><th>Ulasan</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr class="empty-row"><td colspan="5">Belum ada ulasan.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= date('d M Y H:i', strtotime($r['created_at'])) ?></td>
          <td><a href="customer_detail.php?id=<?= (int)$r['cid'] ?>"><?= h($r['full_name']) ?></a></td>
          <td><a class="mono" href="order_detail.php?id=<?= (int)$r['oid'] ?>"><?= h($r['order_code']) ?></a></td>
          <td><span class="stars-a"><?= str_repeat('★', (int)$r['rating']) ?><span class="off"><?= str_repeat('★', 5 - (int)$r['rating']) ?></span></span></td>
          <td><?= $r['comment'] ? nl2br(h($r['comment'])) : '<small>(tanpa komentar)</small>' ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

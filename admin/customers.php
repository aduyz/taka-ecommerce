<?php
/**
 * admin/customers.php — daftar akun pelanggan (data diri tersimpan di database perusahaan).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/order_helper.php';

requireAdminLogin();
$pdo = getDBConnection();
$q = trim((string)($_GET['q'] ?? ''));

$sql = 'SELECT c.*,
          (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS order_count,
          (SELECT COALESCE(SUM(o.total),0) FROM orders o WHERE o.customer_id = c.id AND o.status <> "batal") AS spent,
          (SELECT COUNT(*) FROM customer_addresses a WHERE a.customer_id = c.id) AS addr_count
        FROM customers c WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (c.full_name LIKE :q OR c.email LIKE :q OR c.phone LIKE :q OR c.company_name LIKE :q)';
    $params['q'] = '%' . $q . '%';
}
$sql .= ' ORDER BY c.created_at DESC LIMIT 500';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle  = 'Pelanggan';
$activeMenu = 'customers';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2>Pelanggan</h2>
    <p>Akun yang dibuat pelanggan di situs, lengkap dengan data diri, alamat, dan riwayat pesanan.</p>
  </div>
</div>

<form method="get" action="customers.php" class="filter-bar">
  <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cari nama / email / WhatsApp / perusahaan…">
  <button class="btn xs" type="submit">Cari</button>
  <?php if ($q !== ''): ?><a href="customers.php" class="btn secondary xs">Reset</a><?php endif; ?>
</form>

<div class="table-wrap">
  <table class="admin-table">
    <thead><tr><th>Nama</th><th>Email</th><th>WhatsApp</th><th>Daftar via</th><th>Alamat</th><th>Pesanan</th><th>Total Belanja</th><th>Terdaftar</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr class="empty-row"><td colspan="10">Belum ada pelanggan terdaftar.</td></tr>
      <?php else: foreach ($rows as $c): ?>
        <tr>
          <td><?= h($c['full_name']) ?><?php if ($c['company_name']): ?><br><small><?= h($c['company_name']) ?></small><?php endif; ?></td>
          <td><?= h($c['email']) ?></td>
          <td><?php if ($c['phone']): ?><a href="https://wa.me/<?= h($c['phone']) ?>" target="_blank" rel="noopener noreferrer">+<?= h($c['phone']) ?></a><?php else: ?>-<?php endif; ?></td>
          <td><?= $c['auth_provider'] === 'google' ? 'Google' : 'Email' ?></td>
          <td><?= (int)$c['addr_count'] ?></td>
          <td><?= (int)$c['order_count'] ?></td>
          <td>Rp <?= number_format((float)$c['spent'], 0, ',', '.') ?></td>
          <td><?= date('d M Y', strtotime($c['created_at'])) ?></td>
          <td><span class="badge <?= $c['is_active'] ? 'on' : 'off' ?>"><?= $c['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td><a href="customer_detail.php?id=<?= (int)$c['id'] ?>" class="btn secondary xs">Detail</a></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

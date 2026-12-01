<?php
/**
 * admin/customer_detail.php — profil lengkap satu pelanggan (data diri, alamat, pesanan).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/order_helper.php';

requireAdminLogin();
$pdo = getDBConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT * FROM customers WHERE id = :id');
$stmt->execute(['id' => $id]);
$c = $stmt->fetch();
if (!$c) {
    flash_set('error', 'Pelanggan tidak ditemukan.');
    header('Location: customers.php');
    exit;
}

$addrs = $pdo->prepare('SELECT * FROM customer_addresses WHERE customer_id = :id ORDER BY is_default DESC, id DESC');
$addrs->execute(['id' => $id]);
$addresses = $addrs->fetchAll();

$ords = $pdo->prepare(
    'SELECT o.*, r.rating FROM orders o LEFT JOIN order_reviews r ON r.order_id = o.id
     WHERE o.customer_id = :id ORDER BY o.created_at DESC'
);
$ords->execute(['id' => $id]);
$orders = $ords->fetchAll();
$spent = 0;
foreach ($orders as $o) { if ($o['status'] !== 'batal') $spent += (float)$o['total']; }

$gender = ['L' => 'Laki-laki', 'P' => 'Perempuan'][$c['gender']] ?? '-';

$pageTitle  = 'Pelanggan: ' . $c['full_name'];
$activeMenu = 'customers';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2><?= h($c['full_name']) ?> <span class="badge <?= $c['is_active'] ? 'on' : 'off' ?>"><?= $c['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></h2>
    <p>Terdaftar <?= date('d M Y H:i', strtotime($c['created_at'])) ?><?= $c['last_login_at'] ? ' · Login terakhir ' . date('d M Y H:i', strtotime($c['last_login_at'])) : '' ?></p>
  </div>
  <a href="customers.php" class="btn secondary">← Kembali</a>
</div>

<div class="grid-2">
  <div class="panel">
    <h3>Data Diri</h3>
    <dl class="kv">
      <dt>Nama</dt><dd><?= h($c['full_name']) ?></dd>
      <dt>Email</dt><dd><?= h($c['email']) ?></dd>
      <dt>WhatsApp</dt><dd><?php if ($c['phone']): ?><a href="https://wa.me/<?= h($c['phone']) ?>" target="_blank" rel="noopener noreferrer">+<?= h($c['phone']) ?></a><?php else: ?>-<?php endif; ?></dd>
      <dt>Perusahaan</dt><dd><?= h($c['company_name'] ?: '-') ?></dd>
      <dt>Jenis kelamin</dt><dd><?= h($gender) ?></dd>
      <dt>Tanggal lahir</dt><dd><?= $c['birth_date'] ? date('d M Y', strtotime($c['birth_date'])) : '-' ?></dd>
      <dt>Daftar via</dt><dd><?= $c['auth_provider'] === 'google' ? 'Google' : 'Email & password' ?></dd>
    </dl>
  </div>
  <div class="panel">
    <h3>Ringkasan</h3>
    <dl class="kv">
      <dt>Jumlah pesanan</dt><dd><?= count($orders) ?></dd>
      <dt>Total belanja</dt><dd>Rp <?= number_format($spent, 0, ',', '.') ?> <small>(tidak termasuk batal)</small></dd>
      <dt>Alamat tersimpan</dt><dd><?= count($addresses) ?></dd>
    </dl>
    <form method="post" action="../actions/customer_actions.php" style="margin-top:14px;"
          onsubmit="return confirm('<?= $c['is_active'] ? 'Nonaktifkan akun ini? Pelanggan tidak bisa login.' : 'Aktifkan kembali akun ini?' ?>');">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="toggle">
      <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
      <button class="btn <?= $c['is_active'] ? 'danger' : '' ?> xs" type="submit"><?= $c['is_active'] ? 'Nonaktifkan Akun' : 'Aktifkan Akun' ?></button>
    </form>
  </div>
</div>

<div class="panel">
  <h3>Alamat Tersimpan</h3>
  <?php if (!$addresses): ?><p>Belum ada alamat.</p><?php endif; ?>
  <?php foreach ($addresses as $a): ?>
    <dl class="kv" style="padding:10px 0; border-top:1px solid var(--line);">
      <dt><?= h($a['label']) ?><?= $a['is_default'] ? ' (utama)' : '' ?></dt>
      <dd>
        <b><?= h($a['recipient_name']) ?></b> · +<?= h($a['phone']) ?><br>
        <?= h($a['street']) ?>, <?= h(implode(', ', array_filter([$a['village'] ? 'Kel/Desa ' . $a['village'] : '', 'Kec. ' . $a['district'], $a['city'], $a['province'], $a['postal_code']]))) ?>
        <?php if ($a['notes']): ?><br><small>Patokan: <?= h($a['notes']) ?></small><?php endif; ?>
        <?php if ($a['latitude'] !== null): ?><br><a href="https://www.google.com/maps?q=<?= h($a['latitude']) ?>,<?= h($a['longitude']) ?>" target="_blank" rel="noopener noreferrer">📍 Lihat titik di peta</a><?php endif; ?>
      </dd>
    </dl>
  <?php endforeach; ?>
</div>

<div class="table-wrap">
  <table class="admin-table">
    <thead><tr><th>Order ID</th><th>Tanggal</th><th>Jasa Kirim</th><th>Total</th><th>Status</th><th>Nilai</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php if (!$orders): ?><tr class="empty-row"><td colspan="7">Belum ada pesanan.</td></tr><?php endif; ?>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td class="mono"><?= h($o['order_code']) ?></td>
          <td><?= date('d M Y H:i', strtotime($o['created_at'])) ?></td>
          <td><?= h(trim(($o['courier_name'] ?? '') . ' ' . ($o['courier_service'] ?? ''))) ?></td>
          <td>Rp <?= number_format((float)$o['total'], 0, ',', '.') ?></td>
          <td><span class="pill <?= h($o['status']) ?>"><?= h(ORDER_STATUS_LABELS[$o['status']] ?? $o['status']) ?></span></td>
          <td><?= $o['rating'] ? '<span class="stars-a">' . str_repeat('★', (int)$o['rating']) . '<span class="off">' . str_repeat('★', 5 - (int)$o['rating']) . '</span></span>' : '-' ?></td>
          <td><a href="order_detail.php?id=<?= (int)$o['id'] ?>" class="btn secondary xs">Kelola</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

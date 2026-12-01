<?php
/**
 * admin/couriers.php — kelola pilihan jasa kirim & tarif (tarif simulasi flat per layanan).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/order_helper.php';

requireAdminLogin();
$rows = getDBConnection()->query('SELECT * FROM couriers ORDER BY sort_order, id')->fetchAll();
$methodLabel = ['pickup' => 'Ambil sendiri', 'local' => 'Area sekitar', 'cargo' => 'Luar kota'];

$pageTitle  = 'Jasa Kirim';
$activeMenu = 'couriers';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2>Jasa Kirim</h2>
    <p>Pilihan yang muncul di checkout. Tarif di sini bersifat tetap (flat) per layanan — cocok untuk prototipe; bisa diganti kalkulator ongkir API di tahap berikutnya.</p>
  </div>
  <a href="courier_form.php" class="btn">+ Tambah Jasa Kirim</a>
</div>

<div class="table-wrap">
  <table class="admin-table">
    <thead><tr><th>Urut</th><th>Kurir</th><th>Layanan</th><th>Jenis</th><th>Tarif</th><th>Estimasi</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $c): ?>
        <tr>
          <td><?= (int)$c['sort_order'] ?></td>
          <td><b><?= h($c['name']) ?></b></td>
          <td><?= h($c['service']) ?></td>
          <td><?= h($methodLabel[$c['method']] ?? $c['method']) ?></td>
          <td><?= $c['cost'] > 0 ? 'Rp ' . number_format((float)$c['cost'], 0, ',', '.') : 'Gratis' ?></td>
          <td><?= h($c['eta'] ?: '-') ?></td>
          <td><span class="badge <?= $c['is_active'] ? 'on' : 'off' ?>"><?= $c['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td style="white-space:nowrap;">
            <a href="courier_form.php?id=<?= (int)$c['id'] ?>" class="btn secondary xs">Edit</a>
            <form method="post" action="../actions/courier_actions.php" style="display:inline;">
              <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <button class="btn secondary xs" type="submit"><?= $c['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
            </form>
            <form method="post" action="../actions/courier_actions.php" style="display:inline;" onsubmit="return confirm('Hapus jasa kirim ini? Pesanan lama tetap menyimpan nama kurirnya.');">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <button class="btn danger xs" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

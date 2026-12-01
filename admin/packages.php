<?php
/**
 * admin/packages.php — daftar paket website/layanan (Basic/Business/Custom, dst).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();
$pdo = getDBConnection();

$packages = $pdo->query('SELECT * FROM packages ORDER BY sort_order ASC, id ASC')->fetchAll();

$pageTitle  = 'Paket Website';
$activeMenu = 'packages';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2>Paket Website / Layanan</h2>
    <p>Kelola paket yang ditawarkan ke pelanggan (contoh: Basic, Business, Custom). Tidak ada harga hardcode - semua diatur di sini.</p>
  </div>
  <a href="package_form.php" class="btn">+ Tambah Paket</a>
</div>

<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr>
        <th>Nama Paket</th>
        <th>Harga</th>
        <th>Estimasi Waktu</th>
        <th>Unggulan</th>
        <th>Urutan</th>
        <th>Status</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($packages)): ?>
        <tr class="empty-row"><td colspan="7">Belum ada paket. Klik "+ Tambah Paket" untuk membuat yang pertama.</td></tr>
      <?php else: foreach ($packages as $p): ?>
        <tr>
          <td><b><?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?></b></td>
          <td>Rp <?= number_format((float)$p['price'], 0, ',', '.') ?></td>
          <td><?= htmlspecialchars($p['duration_estimate'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= $p['is_highlighted'] ? '⭐ Ya' : '-' ?></td>
          <td><?= (int)$p['sort_order'] ?></td>
          <td><span class="badge <?= $p['status'] === 'active' ? 'on' : 'off' ?>"><?= $p['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td>
            <div class="actions">
              <a href="package_form.php?id=<?= (int)$p['id'] ?>" class="btn secondary xs">Edit</a>
              <form method="post" action="../actions/package_actions.php" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button type="submit" class="btn secondary xs"><?= $p['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
              </form>
              <form method="post" action="../actions/package_actions.php" style="display:inline;"
                    onsubmit="return confirm('Hapus paket &quot;<?= htmlspecialchars(addslashes($p['name']), ENT_QUOTES, 'UTF-8') ?>&quot;?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button type="submit" class="btn danger xs">Hapus</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

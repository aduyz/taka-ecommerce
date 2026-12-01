<?php
/**
 * admin/categories.php — daftar kategori + tombol tambah/edit/hapus/toggle.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();
$pdo = getDBConnection();

$categories = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
     FROM categories c ORDER BY c.sort_order ASC, c.id ASC'
)->fetchAll();

$pageTitle  = 'Kategori';
$activeMenu = 'categories';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2>Kategori Produk</h2>
    <p>Kelola kategori yang dipakai untuk mengelompokkan produk di katalog.</p>
  </div>
  <a href="category_form.php" class="btn">+ Tambah Kategori</a>
</div>

<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr>
        <th>Urutan</th>
        <th>Nama</th>
        <th>Slug</th>
        <th>Jumlah Produk</th>
        <th>Status</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($categories)): ?>
        <tr class="empty-row"><td colspan="6">Belum ada kategori.</td></tr>
      <?php else: foreach ($categories as $c): ?>
        <tr>
          <td><?= (int)$c['sort_order'] ?></td>
          <td><b><?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?></b></td>
          <td class="mono"><?= htmlspecialchars($c['slug'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= (int)$c['product_count'] ?> produk</td>
          <td><span class="badge <?= $c['is_active'] ? 'on' : 'off' ?>"><?= $c['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td>
            <div class="actions">
              <a href="category_form.php?id=<?= (int)$c['id'] ?>" class="btn secondary xs">Edit</a>
              <form method="post" action="../actions/category_actions.php" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                <button type="submit" class="btn secondary xs"><?= $c['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
              </form>
              <form method="post" action="../actions/category_actions.php" style="display:inline;"
                    onsubmit="return confirm('Hapus kategori &quot;<?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?>&quot;? Kategori yang masih punya produk tidak bisa dihapus.');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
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

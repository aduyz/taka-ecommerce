<?php
/**
 * admin/products.php — daftar produk + tombol tambah/edit/hapus/toggle.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();
$pdo = getDBConnection();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY sort_order, name')->fetchAll();

$filterCat = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$search     = trim($_GET['q'] ?? '');

$sql = 'SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE 1=1';
$params = [];
if ($filterCat > 0) {
    $sql .= ' AND p.category_id = :cat';
    $params['cat'] = $filterCat;
}
if ($search !== '') {
    $sql .= ' AND (p.name LIKE :q OR p.product_code LIKE :q)';
    $params['q'] = '%' . $search . '%';
}
$sql .= ' ORDER BY p.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle  = 'Produk';
$activeMenu = 'products';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2>Produk</h2>
    <p>Kelola produk yang tampil di Katalog &amp; Belanja.</p>
  </div>
  <a href="product_form.php" class="btn">+ Tambah Produk</a>
</div>

<form method="get" action="products.php" class="filter-bar">
  <select name="cat" onchange="this.form.submit()">
    <option value="0">Semua Kategori</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= $filterCat === (int)$c['id'] ? 'selected' : '' ?>>
        <?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?>
      </option>
    <?php endforeach; ?>
  </select>
  <input type="text" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Cari nama/kode produk…">
  <button type="submit" class="btn secondary xs">Cari</button>
  <?php if ($filterCat || $search): ?><a href="products.php" class="btn secondary xs">Reset</a><?php endif; ?>
</form>

<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr>
        <th>Foto</th>
        <th>Kode</th>
        <th>Nama</th>
        <th>Kategori</th>
        <th>Harga</th>
        <th>Status</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($products)): ?>
        <tr class="empty-row"><td colspan="7">Belum ada produk yang cocok.</td></tr>
      <?php else: foreach ($products as $p): ?>
        <tr>
          <td>
            <?php if (!empty($p['image'])): ?>
              <img class="thumb" src="../<?= htmlspecialchars($p['image'], ENT_QUOTES, 'UTF-8') ?>" alt="">
            <?php else: ?>
              <div class="thumb" style="display:flex;align-items:center;justify-content:center;color:var(--steel-500);font-size:10px;">No Foto</div>
            <?php endif; ?>
          </td>
          <td class="mono"><?= htmlspecialchars($p['product_code'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><b><?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?></b><br>
              <span style="color:var(--steel-700); font-size:11.5px;"><?= htmlspecialchars($p['spec'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></td>
          <td><?= htmlspecialchars($p['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
          <td>Rp <?= number_format((float)$p['price'], 0, ',', '.') ?><br>
              <span style="color:var(--steel-700); font-size:11.5px;">/<?= htmlspecialchars($p['unit'], ENT_QUOTES, 'UTF-8') ?></span></td>
          <td><span class="badge <?= $p['is_active'] ? 'on' : 'off' ?>"><?= $p['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td>
            <div class="actions">
              <a href="product_form.php?id=<?= (int)$p['id'] ?>" class="btn secondary xs">Edit</a>
              <form method="post" action="../actions/product_actions.php" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button type="submit" class="btn secondary xs"><?= $p['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
              </form>
              <form method="post" action="../actions/product_actions.php" style="display:inline;"
                    onsubmit="return confirm('Hapus produk &quot;<?= htmlspecialchars(addslashes($p['name']), ENT_QUOTES, 'UTF-8') ?>&quot;? Tindakan ini tidak bisa dibatalkan.');">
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

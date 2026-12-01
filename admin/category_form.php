<?php
/**
 * admin/category_form.php — form tambah/edit kategori.
 * Mode edit kalau ada ?id= di URL, mode tambah kalau tidak.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();
$pdo = getDBConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$category = ['id' => 0, 'slug' => '', 'name' => '', 'icon' => '', 'sort_order' => 0, 'is_active' => 1];
$isEdit = false;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $found = $stmt->fetch();
    if ($found) {
        $category = $found;
        $isEdit = true;
    } else {
        flash_set('error', 'Kategori tidak ditemukan.');
        header('Location: categories.php');
        exit;
    }
}

$pageTitle  = $isEdit ? 'Edit Kategori' : 'Tambah Kategori';
$activeMenu = 'categories';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2><?= $isEdit ? 'Edit Kategori' : 'Tambah Kategori Baru' ?></h2>
    <p>Slug dipakai di URL katalog (contoh: <span class="mono">katalog.html?cat=plat</span>) — gunakan huruf kecil tanpa spasi.</p>
  </div>
  <a href="categories.php" class="btn secondary">← Kembali</a>
</div>

<div class="form-card">
  <form method="post" action="../actions/category_actions.php">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int)$category['id'] ?>"><?php endif; ?>

    <div class="form-grid">
      <div class="field full">
        <label>Nama Kategori</label>
        <input type="text" name="name" required value="<?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Plat & Lembaran">
      </div>
      <div class="field">
        <label>Slug (kunci unik)</label>
        <input type="text" name="slug" required pattern="[a-z0-9\-]+" title="Huruf kecil, angka, dan tanda strip saja"
               value="<?= htmlspecialchars($category['slug'], ENT_QUOTES, 'UTF-8') ?>" placeholder="contoh: plat">
        <small class="helper">Huruf kecil, angka, strip saja. Tidak boleh sama dengan kategori lain.</small>
      </div>
      <div class="field">
        <label>Urutan Tampil</label>
        <input type="number" name="sort_order" value="<?= (int)$category['sort_order'] ?>" min="0">
      </div>
      <div class="field full checkbox-row">
        <input type="checkbox" id="is_active" name="is_active" value="1" <?= $category['is_active'] ? 'checked' : '' ?>>
        <label for="is_active">Aktif (tampil di situs)</label>
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn"><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
      <a href="categories.php" class="btn secondary">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

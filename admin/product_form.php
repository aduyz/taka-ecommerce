<?php
/**
 * admin/product_form.php — form tambah/edit produk (dengan upload gambar).
 * Mode edit kalau ada ?id= di URL, mode tambah kalau tidak.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();
$pdo = getDBConnection();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY sort_order, name')->fetchAll();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = [
    'id' => 0, 'product_code' => '', 'category_id' => $categories[0]['id'] ?? 0,
    'name' => '', 'spec' => '', 'description' => '', 'price' => '', 'unit' => 'pcs',
    'tone' => 'steel', 'image' => null, 'is_active' => 1, 'sort_order' => 0,
];
$isEdit = false;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $found = $stmt->fetch();
    if ($found) {
        $product = $found;
        $isEdit = true;
    } else {
        flash_set('error', 'Produk tidak ditemukan.');
        header('Location: products.php');
        exit;
    }
}

$pageTitle  = $isEdit ? 'Edit Produk' : 'Tambah Produk';
$activeMenu = 'products';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2><?= $isEdit ? 'Edit Produk' : 'Tambah Produk Baru' ?></h2>
    <p>Kode produk harus unik, contoh: <span class="mono">PLT-005</span>.</p>
  </div>
  <a href="products.php" class="btn secondary">← Kembali</a>
</div>

<div class="form-card">
  <form method="post" action="../actions/product_actions.php" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int)$product['id'] ?>"><?php endif; ?>

    <div class="form-grid">
      <div class="field">
        <label>Kode Produk</label>
        <input type="text" name="product_code" required value="<?= htmlspecialchars($product['product_code'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: PLT-005">
      </div>
      <div class="field">
        <label>Kategori</label>
        <select name="category_id" required>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= (int)$product['category_id'] === (int)$c['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field full">
        <label>Nama Produk</label>
        <input type="text" name="name" required value="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Plat Besi Hitam">
      </div>

      <div class="field">
        <label>Harga (Rp)</label>
        <input type="number" name="price" required min="0" step="1" value="<?= htmlspecialchars((string)$product['price'], ENT_QUOTES, 'UTF-8') ?>" placeholder="685000">
      </div>
      <div class="field">
        <label>Satuan</label>
        <input type="text" name="unit" required value="<?= htmlspecialchars($product['unit'], ENT_QUOTES, 'UTF-8') ?>" placeholder="lembar / batang / set / kaleng">
      </div>

      <div class="field full">
        <label>Spesifikasi Singkat</label>
        <input type="text" name="spec" value="<?= htmlspecialchars($product['spec'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Tebal 3mm · 1200x2400mm">
      </div>

      <div class="field full">
        <label>Deskripsi Lengkap</label>
        <textarea name="description" rows="4" placeholder="Deskripsi lengkap yang tampil di detail produk…"><?= htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
      </div>

      <div class="field">
        <label>Warna Ilustrasi (kalau belum ada foto)</label>
        <select name="tone">
          <?php foreach (['ink' => 'Ink (gelap)', 'steel' => 'Steel (abu)', 'light' => 'Light (terang)', 'gold' => 'Gold (kuning)'] as $val => $label): ?>
            <option value="<?= $val ?>" <?= $product['tone'] === $val ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>Urutan Tampil</label>
        <input type="number" name="sort_order" value="<?= (int)$product['sort_order'] ?>" min="0">
      </div>

      <div class="field full">
        <label>Foto Produk</label>
        <?php if (!empty($product['image'])): ?>
          <img class="current-img" src="../<?= htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8') ?>" alt="">
        <?php endif; ?>
        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        <small class="helper">Format JPG, JPEG, PNG, atau WebP. Maksimal 2MB. Kosongkan kalau tidak ingin mengganti foto. Kalau belum ada foto, kartu produk otomatis pakai ilustrasi warna di atas.</small>
      </div>

      <div class="field full checkbox-row">
        <input type="checkbox" id="is_active" name="is_active" value="1" <?= $product['is_active'] ? 'checked' : '' ?>>
        <label for="is_active">Aktif (tampil di situs)</label>
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn"><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Produk' ?></button>
      <a href="products.php" class="btn secondary">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

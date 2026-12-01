<?php
/**
 * admin/package_form.php — form tambah/edit paket website/layanan.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();
$pdo = getDBConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pkg = [
    'id' => 0, 'name' => '', 'price' => '', 'duration_estimate' => '',
    'features' => '', 'is_highlighted' => 0, 'status' => 'active', 'sort_order' => 0,
];
$isEdit = false;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM packages WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $found = $stmt->fetch();
    if ($found) {
        $pkg = $found;
        $isEdit = true;
    } else {
        flash_set('error', 'Paket tidak ditemukan.');
        header('Location: packages.php');
        exit;
    }
}

$pageTitle  = $isEdit ? 'Edit Paket' : 'Tambah Paket';
$activeMenu = 'packages';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2><?= $isEdit ? 'Edit Paket' : 'Tambah Paket Baru' ?></h2>
    <p>Satu fitur per baris pada kolom "Fitur" - akan ditampilkan sebagai daftar.</p>
  </div>
  <a href="packages.php" class="btn secondary">← Kembali</a>
</div>

<div class="form-card">
  <form method="post" action="../actions/package_actions.php">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int)$pkg['id'] ?>"><?php endif; ?>

    <div class="form-grid">
      <div class="field full">
        <label>Nama Paket</label>
        <input type="text" name="name" required value="<?= htmlspecialchars($pkg['name'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Basic / Business / Custom">
      </div>

      <div class="field">
        <label>Harga (Rp)</label>
        <input type="number" name="price" required min="0" step="1" value="<?= htmlspecialchars((string)$pkg['price'], ENT_QUOTES, 'UTF-8') ?>" placeholder="1500000">
      </div>
      <div class="field">
        <label>Estimasi Waktu</label>
        <input type="text" name="duration_estimate" value="<?= htmlspecialchars($pkg['duration_estimate'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: 3-5 hari kerja">
      </div>

      <div class="field full">
        <label>Fitur (satu per baris)</label>
        <textarea name="features" rows="5" placeholder="Contoh:&#10;5 halaman&#10;Desain responsif&#10;1x revisi"><?= htmlspecialchars($pkg['features'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
      </div>

      <div class="field">
        <label>Urutan Tampil</label>
        <input type="number" name="sort_order" value="<?= (int)$pkg['sort_order'] ?>" min="0">
      </div>
      <div class="field">
        <label>Status</label>
        <select name="status">
          <option value="active" <?= $pkg['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
          <option value="inactive" <?= $pkg['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
      </div>

      <div class="field full checkbox-row">
        <input type="checkbox" id="is_highlighted" name="is_highlighted" value="1" <?= $pkg['is_highlighted'] ? 'checked' : '' ?>>
        <label for="is_highlighted">Tandai sebagai paket paling direkomendasikan (highlight)</label>
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn"><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Paket' ?></button>
      <a href="packages.php" class="btn secondary">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

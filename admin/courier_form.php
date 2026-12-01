<?php
/**
 * admin/courier_form.php — tambah / ubah jasa kirim.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/order_helper.php';

requireAdminLogin();
$pdo = getDBConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$c = ['id' => 0, 'code' => '', 'name' => '', 'service' => '', 'method' => 'cargo', 'cost' => 0, 'eta' => '', 'is_active' => 1, 'sort_order' => 0];
$isEdit = false;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM couriers WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash_set('error', 'Jasa kirim tidak ditemukan.');
        header('Location: couriers.php');
        exit;
    }
    $c = $found;
    $isEdit = true;
}

$pageTitle  = $isEdit ? 'Edit Jasa Kirim' : 'Tambah Jasa Kirim';
$activeMenu = 'couriers';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div><h2><?= $isEdit ? 'Edit Jasa Kirim' : 'Tambah Jasa Kirim' ?></h2></div>
  <a href="couriers.php" class="btn secondary">← Kembali</a>
</div>

<div class="form-card">
  <form method="post" action="../actions/courier_actions.php">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><?php endif; ?>
    <div class="form-grid">
      <div class="field"><label>Nama Kurir</label><input type="text" name="name" required maxlength="80" value="<?= h($c['name']) ?>" placeholder="Contoh: JNE"></div>
      <div class="field"><label>Layanan</label><input type="text" name="service" maxlength="80" value="<?= h($c['service']) ?>" placeholder="Contoh: Reguler"></div>
      <div class="field"><label>Kode (huruf kecil, tanpa spasi)</label><input type="text" name="code" required maxlength="30" pattern="[a-z0-9_\-]+" value="<?= h($c['code']) ?>" placeholder="jne"></div>
      <div class="field">
        <label>Jenis</label>
        <select name="method">
          <option value="pickup" <?= $c['method'] === 'pickup' ? 'selected' : '' ?>>Ambil sendiri di workshop (tanpa alamat)</option>
          <option value="local" <?= $c['method'] === 'local' ? 'selected' : '' ?>>Kirim area sekitar</option>
          <option value="cargo" <?= $c['method'] === 'cargo' ? 'selected' : '' ?>>Kirim luar kota</option>
        </select>
      </div>
      <div class="field"><label>Tarif (Rp)</label><input type="number" name="cost" min="0" step="1" required value="<?= h((int)$c['cost']) ?>"><small class="helper">0 = gratis.</small></div>
      <div class="field"><label>Estimasi tiba</label><input type="text" name="eta" maxlength="60" value="<?= h($c['eta']) ?>" placeholder="2-3 hari"></div>
      <div class="field"><label>Urutan tampil</label><input type="number" name="sort_order" value="<?= (int)$c['sort_order'] ?>"></div>
      <div class="field"><label>Status</label>
        <select name="is_active"><option value="1" <?= $c['is_active'] ? 'selected' : '' ?>>Aktif</option><option value="0" <?= !$c['is_active'] ? 'selected' : '' ?>>Nonaktif</option></select></div>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn"><?= $isEdit ? 'Simpan Perubahan' : 'Tambah' ?></button>
      <a href="couriers.php" class="btn secondary">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

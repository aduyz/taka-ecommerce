<?php
/**
 * admin/portfolio_form.php — form tambah/edit portofolio.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();
$pdo = getDBConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$item = [
    'id' => 0, 'title' => '', 'subtitle' => '', 'description' => '',
    'event_date' => '', 'image' => null, 'sort_order' => 0, 'is_active' => 1,
];
$isEdit = false;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM portfolio WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $found = $stmt->fetch();
    if ($found) {
        $item = $found;
        $isEdit = true;
    } else {
        flash_set('error', 'Portofolio tidak ditemukan.');
        header('Location: portfolio.php');
        exit;
    }
}

$pageTitle  = $isEdit ? 'Edit Portofolio' : 'Tambah Portofolio';
$activeMenu = 'portfolio';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2><?= $isEdit ? 'Edit Portofolio' : 'Tambah Portofolio Baru' ?></h2>
    <p>Kalau foto tidak diupload, kartu portofolio memakai ilustrasi bawaan seperti sekarang.</p>
  </div>
  <a href="portfolio.php" class="btn secondary">← Kembali</a>
</div>

<div class="form-card">
  <form method="post" action="../actions/portfolio_actions.php" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><?php endif; ?>

    <div class="form-grid">
      <div class="field full">
        <label>Judul</label>
        <input type="text" name="title" required value="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Pagar BRC Custom">
      </div>
      <div class="field">
        <label>Subjudul / Teknik</label>
        <input type="text" name="subtitle" value="<?= htmlspecialchars($item['subtitle'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Laser Cutting · Besi Hollow">
      </div>
      <div class="field">
        <label>Tanggal Proyek</label>
        <input type="date" name="event_date" value="<?= htmlspecialchars($item['event_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
      </div>

      <div class="field full">
        <label>Deskripsi (opsional)</label>
        <textarea name="description" rows="3" placeholder="Ceritakan sedikit tentang proyek ini…"><?= htmlspecialchars($item['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
      </div>

      <div class="field">
        <label>Urutan Tampil</label>
        <input type="number" name="sort_order" value="<?= (int)$item['sort_order'] ?>" min="0">
      </div>

      <div class="field full">
        <label>Foto</label>
        <?php if (!empty($item['image'])): ?>
          <img class="current-img" src="../<?= htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8') ?>" alt="">
        <?php endif; ?>
        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        <small class="helper">Format JPG, JPEG, PNG, atau WebP. Maksimal 2MB. Kosongkan kalau tidak ingin mengganti foto.</small>
      </div>

      <div class="field full checkbox-row">
        <input type="checkbox" id="is_active" name="is_active" value="1" <?= $item['is_active'] ? 'checked' : '' ?>>
        <label for="is_active">Aktif (tampil di situs)</label>
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn"><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Portofolio' ?></button>
      <a href="portfolio.php" class="btn secondary">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

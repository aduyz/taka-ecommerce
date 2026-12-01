<?php
/**
 * admin/banner_form.php — form tambah/edit banner/iklan.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();
$pdo = getDBConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$banner = [
    'id' => 0, 'title' => '', 'subtitle' => '', 'button_text' => '',
    'image' => null, 'link_url' => '', 'link_type' => 'external',
    'sort_order' => 0, 'is_active' => 1,
];
$isEdit = false;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM banners WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $found = $stmt->fetch();
    if ($found) {
        $banner = $found;
        $isEdit = true;
    } else {
        flash_set('error', 'Banner tidak ditemukan.');
        header('Location: banners.php');
        exit;
    }
}

$linkTypeLabels = [
    'internal'    => 'Halaman Internal (contoh: katalog.html)',
    'whatsapp'    => 'WhatsApp',
    'instagram'   => 'Instagram',
    'facebook'    => 'Facebook',
    'tiktok'      => 'TikTok',
    'youtube'     => 'YouTube',
    'marketplace' => 'Marketplace',
    'external'    => 'URL Eksternal Lainnya',
];

$pageTitle  = $isEdit ? 'Edit Banner' : 'Tambah Banner';
$activeMenu = 'banners';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2><?= $isEdit ? 'Edit Banner' : 'Tambah Banner Baru' ?></h2>
    <p>Untuk WhatsApp/Instagram/Facebook/TikTok/YouTube/Marketplace/URL luar, link otomatis dibuka aman di tab baru saat diuji atau ditampilkan.</p>
  </div>
  <a href="banners.php" class="btn secondary">← Kembali</a>
</div>

<div class="form-card">
  <form method="post" action="../actions/banner_actions.php" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int)$banner['id'] ?>"><?php endif; ?>

    <div class="form-grid">
      <div class="field full">
        <label>Judul</label>
        <input type="text" name="title" value="<?= htmlspecialchars($banner['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Promo Akhir Tahun">
      </div>
      <div class="field">
        <label>Subtitle</label>
        <input type="text" name="subtitle" value="<?= htmlspecialchars($banner['subtitle'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Kalimat pendukung singkat">
      </div>
      <div class="field">
        <label>Teks Tombol</label>
        <input type="text" name="button_text" value="<?= htmlspecialchars($banner['button_text'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Lihat Promo">
      </div>

      <div class="field">
        <label>Tujuan Link</label>
        <select name="link_type">
          <?php foreach ($linkTypeLabels as $val => $label): ?>
            <option value="<?= $val ?>" <?= $banner['link_type'] === $val ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>URL Tujuan</label>
        <input type="text" name="link_url" value="<?= htmlspecialchars($banner['link_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="katalog.html atau https://wa.me/62… atau https://instagram.com/…">
        <small class="helper">Untuk halaman internal isi path relatif (contoh: <span class="mono">katalog.html</span>). Untuk yang lain isi URL lengkap.</small>
      </div>

      <div class="field">
        <label>Urutan Tampil</label>
        <input type="number" name="sort_order" value="<?= (int)$banner['sort_order'] ?>" min="0">
      </div>

      <div class="field full">
        <label>Gambar Banner</label>
        <?php if (!empty($banner['image'])): ?>
          <img class="current-img" src="../<?= htmlspecialchars($banner['image'], ENT_QUOTES, 'UTF-8') ?>" alt="">
        <?php endif; ?>
        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        <small class="helper">Format JPG, JPEG, PNG, atau WebP. Maksimal 2MB. Kosongkan kalau tidak ingin mengganti gambar.</small>
      </div>

      <div class="field full checkbox-row">
        <input type="checkbox" id="is_active" name="is_active" value="1" <?= $banner['is_active'] ? 'checked' : '' ?>>
        <label for="is_active">Aktif (tampil di situs)</label>
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn"><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Banner' ?></button>
      <a href="banners.php" class="btn secondary">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

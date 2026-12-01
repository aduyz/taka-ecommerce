<?php
/**
 * admin/settings.php — pengaturan umum website (satu form, satu sumber data
 * di tabel site_settings). Social media diatur terpisah di menu Social Media
 * supaya tidak duplikat.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();
$pdo = getDBConnection();

$settings = [];
foreach ($pdo->query('SELECT setting_key, setting_value FROM site_settings') as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$get = fn(string $key, string $default = '') => $settings[$key] ?? $default;

$pageTitle  = 'Settings';
$activeMenu = 'settings';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2>Website Settings</h2>
    <p>Info bisnis inti yang dipakai di seluruh situs. Untuk link sosial media, buka menu <a href="social_media.php">Social Media</a>.</p>
  </div>
</div>

<div class="form-card" style="max-width:720px;">
  <form method="post" action="../actions/settings_actions.php" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="form-grid">
      <div class="field full">
        <label>Nama Bisnis</label>
        <input type="text" name="company_name" value="<?= htmlspecialchars($get('company_name'), ENT_QUOTES, 'UTF-8') ?>">
      </div>

      <div class="field">
        <label>Logo</label>
        <?php if ($get('logo_path')): ?>
          <img class="current-img" src="../<?= htmlspecialchars($get('logo_path'), ENT_QUOTES, 'UTF-8') ?>" alt="">
        <?php endif; ?>
        <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        <small class="helper">JPG/PNG/WebP, maks 2MB. Kosongkan kalau tidak ingin mengganti.</small>
      </div>
      <div class="field">
        <label>Favicon</label>
        <?php if ($get('favicon_path')): ?>
          <img class="current-img" src="../<?= htmlspecialchars($get('favicon_path'), ENT_QUOTES, 'UTF-8') ?>" alt="" style="width:40px;height:40px;">
        <?php endif; ?>
        <input type="file" name="favicon" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        <small class="helper">JPG/PNG/WebP, maks 2MB. Sebaiknya gambar persegi.</small>
      </div>

      <div class="field full">
        <label>Deskripsi Singkat Bisnis</label>
        <textarea name="business_description" rows="3"><?= htmlspecialchars($get('business_description'), ENT_QUOTES, 'UTF-8') ?></textarea>
      </div>

      <div class="field full">
        <label>Alamat</label>
        <input type="text" name="company_address" value="<?= htmlspecialchars($get('company_address'), ENT_QUOTES, 'UTF-8') ?>">
      </div>

      <div class="field">
        <label>Nomor WhatsApp</label>
        <input type="text" name="company_whatsapp" value="<?= htmlspecialchars($get('company_whatsapp'), ENT_QUOTES, 'UTF-8') ?>" placeholder="62812xxxxxxx">
      </div>
      <div class="field">
        <label>Email</label>
        <input type="email" name="company_email" value="<?= htmlspecialchars($get('company_email'), ENT_QUOTES, 'UTF-8') ?>">
      </div>

      <div class="field full">
        <label>Jam Operasional</label>
        <input type="text" name="company_hours" value="<?= htmlspecialchars($get('company_hours'), ENT_QUOTES, 'UTF-8') ?>" placeholder="Senin–Sabtu, 08.00–17.00">
      </div>

      <div class="field full">
        <label>Teks Footer</label>
        <input type="text" name="footer_copyright" value="<?= htmlspecialchars($get('footer_copyright'), ENT_QUOTES, 'UTF-8') ?>">
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn">Simpan Pengaturan</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

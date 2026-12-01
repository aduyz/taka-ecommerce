<?php
/**
 * admin/theme.php — pengaturan tampilan (warna, radius tombol, logo, favicon).
 * Disimpan sebagai key-value di site_settings (prefix "theme_"), dibaca
 * oleh js/app.js lalu diterapkan sebagai CSS custom properties di :root.
 * Kalau owner belum pernah membuka halaman ini, situs tetap memakai
 * tema TAKA yang sudah ada (nilai default sudah diisi lewat migrasi SQL).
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

$radiusOptions = [
    '2px'   => 'Kotak (default TAKA)',
    '8px'   => 'Rounded',
    '999px' => 'Pill / bulat penuh',
];

$pageTitle  = 'Theme Settings';
$activeMenu = 'theme';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2>Theme Settings</h2>
    <p>Ubah tampilan visual situs (warna &amp; bentuk tombol) tanpa perlu sentuh kode. Kosongkan/reset ke nilai default kapan saja untuk kembali ke tema TAKA.</p>
  </div>
</div>

<div class="form-card" style="max-width:640px;">
  <form method="post" action="../actions/theme_actions.php" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="form-grid">
      <div class="field">
        <label>Primary Color (tombol utama, aksen)</label>
        <div style="display:flex; gap:10px; align-items:center;">
          <input type="color" name="theme_primary_color" value="<?= htmlspecialchars($get('theme_primary_color', '#c09a5c'), ENT_QUOTES, 'UTF-8') ?>" style="width:48px; height:38px; padding:2px; border:1px solid var(--line);">
          <input type="text" data-pair="theme_primary_color" value="<?= htmlspecialchars($get('theme_primary_color', '#c09a5c'), ENT_QUOTES, 'UTF-8') ?>" style="flex:1;" placeholder="#c09a5c">
        </div>
      </div>
      <div class="field">
        <label>Secondary Color (topbar, footer, menu gelap)</label>
        <div style="display:flex; gap:10px; align-items:center;">
          <input type="color" name="theme_secondary_color" value="<?= htmlspecialchars($get('theme_secondary_color', '#131315'), ENT_QUOTES, 'UTF-8') ?>" style="width:48px; height:38px; padding:2px; border:1px solid var(--line);">
          <input type="text" data-pair="theme_secondary_color" value="<?= htmlspecialchars($get('theme_secondary_color', '#131315'), ENT_QUOTES, 'UTF-8') ?>" style="flex:1;" placeholder="#131315">
        </div>
      </div>
      <div class="field">
        <label>Accent Color (hover, highlight)</label>
        <div style="display:flex; gap:10px; align-items:center;">
          <input type="color" name="theme_accent_color" value="<?= htmlspecialchars($get('theme_accent_color', '#8a6a37'), ENT_QUOTES, 'UTF-8') ?>" style="width:48px; height:38px; padding:2px; border:1px solid var(--line);">
          <input type="text" data-pair="theme_accent_color" value="<?= htmlspecialchars($get('theme_accent_color', '#8a6a37'), ENT_QUOTES, 'UTF-8') ?>" style="flex:1;" placeholder="#8a6a37">
        </div>
      </div>
      <div class="field">
        <label>Background Color (latar halaman)</label>
        <div style="display:flex; gap:10px; align-items:center;">
          <input type="color" name="theme_background_color" value="<?= htmlspecialchars($get('theme_background_color', '#eeefee'), ENT_QUOTES, 'UTF-8') ?>" style="width:48px; height:38px; padding:2px; border:1px solid var(--line);">
          <input type="text" data-pair="theme_background_color" value="<?= htmlspecialchars($get('theme_background_color', '#eeefee'), ENT_QUOTES, 'UTF-8') ?>" style="flex:1;" placeholder="#eeefee">
        </div>
      </div>
      <div class="field">
        <label>Text Color (warna teks utama)</label>
        <div style="display:flex; gap:10px; align-items:center;">
          <input type="color" name="theme_text_color" value="<?= htmlspecialchars($get('theme_text_color', '#131315'), ENT_QUOTES, 'UTF-8') ?>" style="width:48px; height:38px; padding:2px; border:1px solid var(--line);">
          <input type="text" data-pair="theme_text_color" value="<?= htmlspecialchars($get('theme_text_color', '#131315'), ENT_QUOTES, 'UTF-8') ?>" style="flex:1;" placeholder="#131315">
        </div>
      </div>
      <div class="field">
        <label>Button Style (border radius)</label>
        <select name="theme_button_radius">
          <?php $curRadius = $get('theme_button_radius', '2px'); foreach ($radiusOptions as $val => $label): ?>
            <option value="<?= $val ?>" <?= $curRadius === $val ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>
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
    </div>

    <div class="form-actions">
      <button type="submit" class="btn">Simpan Theme</button>
      <button type="submit" name="reset_default" value="1" class="btn secondary" onclick="return confirm('Kembalikan semua warna ke tema TAKA default?');">Reset ke Default TAKA</button>
    </div>
  </form>
</div>

<script>
// Sinkronkan color-picker dengan input teks hex di sebelahnya (dua arah)
document.querySelectorAll('input[type="color"]').forEach(function(colorInput){
  var name = colorInput.getAttribute('name');
  var textInput = document.querySelector('input[data-pair="'+name+'"]');
  if(!textInput) return;
  colorInput.addEventListener('input', function(){ textInput.value = colorInput.value; });
  textInput.addEventListener('input', function(){
    if(/^#[0-9a-fA-F]{6}$/.test(textInput.value)) colorInput.value = textInput.value;
  });
  textInput.addEventListener('change', function(){
    // pastikan value yang benar-benar terkirim di form adalah dari color-input yang tersinkron
    colorInput.value = /^#[0-9a-fA-F]{6}$/.test(textInput.value) ? textInput.value : colorInput.value;
  });
});
</script>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

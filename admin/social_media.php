<?php
/**
 * admin/social_media.php — satu form untuk mengatur semua link sosial media.
 * Ini SATU-SATUNYA tempat sumber data sosial media (tabel social_links) -
 * supaya URL tidak hardcode berulang di banyak file.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();
$pdo = getDBConnection();

$platforms = [
    'instagram' => ['label' => 'Instagram', 'placeholder' => 'https://instagram.com/nama_akun'],
    'tiktok'    => ['label' => 'TikTok',     'placeholder' => 'https://tiktok.com/@nama_akun'],
    'facebook'  => ['label' => 'Facebook',   'placeholder' => 'https://facebook.com/nama_halaman'],
    'youtube'   => ['label' => 'YouTube',    'placeholder' => 'https://youtube.com/@nama_channel'],
    'whatsapp'  => ['label' => 'WhatsApp',   'placeholder' => 'https://wa.me/62812xxxxxxx'],
    'website'   => ['label' => 'Website',    'placeholder' => 'https://taka-cutting.co.id'],
];

$byPlatform = [];
foreach ($pdo->query('SELECT * FROM social_links') as $r) {
    $byPlatform[$r['platform']] = $r;
}

$pageTitle  = 'Social Media';
$activeMenu = 'social';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2>Social Media</h2>
    <p>Atur link sosial media &amp; website di sini. Satu sumber data untuk semua kebutuhan situs — tidak perlu ubah manual di banyak file.</p>
  </div>
</div>

<div class="form-card" style="max-width:640px;">
  <form method="post" action="../actions/social_actions.php">
    <?= csrf_field() ?>
    <div class="form-grid">
      <?php foreach ($platforms as $key => $meta): $row = $byPlatform[$key] ?? null; ?>
        <div class="field full" style="border-bottom:1px solid var(--line); padding-bottom:14px; margin-bottom:2px;">
          <label><?= htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8') ?></label>
          <div style="display:flex; gap:10px; align-items:center;">
            <input type="text" name="url_<?= $key ?>" style="flex:1;"
                   value="<?= htmlspecialchars($row['url'] ?? $row['value'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="<?= htmlspecialchars($meta['placeholder'], ENT_QUOTES, 'UTF-8') ?>">
            <label class="checkbox-row" style="white-space:nowrap;">
              <input type="checkbox" name="active_<?= $key ?>" value="1" <?= (!$row || $row['is_active']) ? 'checked' : '' ?>>
              Aktif
            </label>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn">Simpan Semua</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

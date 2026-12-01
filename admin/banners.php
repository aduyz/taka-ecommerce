<?php
/**
 * admin/banners.php — daftar banner/iklan + tombol tambah/edit/hapus/toggle.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();
$pdo = getDBConnection();

$banners = $pdo->query('SELECT * FROM banners ORDER BY sort_order ASC, id ASC')->fetchAll();

$linkTypeLabels = [
    'internal'    => 'Halaman Internal',
    'whatsapp'    => 'WhatsApp',
    'instagram'   => 'Instagram',
    'facebook'    => 'Facebook',
    'tiktok'      => 'TikTok',
    'youtube'     => 'YouTube',
    'marketplace' => 'Marketplace',
    'external'    => 'URL Eksternal',
];
// Tipe yang WAJIB dibuka aman di tab baru (bukan halaman internal situs sendiri)
$externalTypes = ['whatsapp', 'instagram', 'facebook', 'tiktok', 'youtube', 'marketplace', 'external'];

$pageTitle  = 'Banner / Iklan';
$activeMenu = 'banners';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2>Banner / Iklan</h2>
    <p>Kelola banner promosi. Link ke sosial media/marketplace/URL luar otomatis dibuka aman di tab baru.</p>
  </div>
  <a href="banner_form.php" class="btn">+ Tambah Banner</a>
</div>

<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr>
        <th>Gambar</th>
        <th>Judul</th>
        <th>Tombol</th>
        <th>Tujuan Link</th>
        <th>Urutan</th>
        <th>Status</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($banners)): ?>
        <tr class="empty-row"><td colspan="7">Belum ada banner.</td></tr>
      <?php else: foreach ($banners as $b): ?>
        <tr>
          <td>
            <?php if (!empty($b['image'])): ?>
              <img class="thumb" src="../<?= htmlspecialchars($b['image'], ENT_QUOTES, 'UTF-8') ?>" alt="">
            <?php else: ?>
              <div class="thumb" style="display:flex;align-items:center;justify-content:center;color:var(--steel-500);font-size:9px;">No Gambar</div>
            <?php endif; ?>
          </td>
          <td><b><?= htmlspecialchars($b['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></b><br>
              <span style="color:var(--steel-700); font-size:11.5px;"><?= htmlspecialchars($b['subtitle'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></td>
          <td><?= htmlspecialchars($b['button_text'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
          <td>
            <span class="badge off"><?= htmlspecialchars($linkTypeLabels[$b['link_type']] ?? $b['link_type'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php if (!empty($b['link_url'])): ?>
              <br>
              <?php if (in_array($b['link_type'], $externalTypes, true)): ?>
                <a href="<?= htmlspecialchars($b['link_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" style="font-size:11.5px;">Uji link ↗</a>
              <?php else: ?>
                <span class="mono" style="font-size:11px; color:var(--steel-700);"><?= htmlspecialchars($b['link_url'], ENT_QUOTES, 'UTF-8') ?></span>
              <?php endif; ?>
            <?php endif; ?>
          </td>
          <td><?= (int)$b['sort_order'] ?></td>
          <td><span class="badge <?= $b['is_active'] ? 'on' : 'off' ?>"><?= $b['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td>
            <div class="actions">
              <a href="banner_form.php?id=<?= (int)$b['id'] ?>" class="btn secondary xs">Edit</a>
              <form method="post" action="../actions/banner_actions.php" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                <button type="submit" class="btn secondary xs"><?= $b['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
              </form>
              <form method="post" action="../actions/banner_actions.php" style="display:inline;"
                    onsubmit="return confirm('Hapus banner ini?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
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

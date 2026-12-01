<?php
/**
 * admin/portfolio.php — daftar portofolio + tombol tambah/edit/hapus/toggle.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();
$pdo = getDBConnection();

$items = $pdo->query('SELECT * FROM portfolio ORDER BY sort_order ASC, id ASC')->fetchAll();

$pageTitle  = 'Portofolio';
$activeMenu = 'portfolio';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="page-head">
  <div>
    <h2>Portofolio</h2>
    <p>Kelola kartu portofolio yang tampil di halaman utama (section "Proyek yang sudah kami kerjakan").</p>
  </div>
  <a href="portfolio_form.php" class="btn">+ Tambah Portofolio</a>
</div>

<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr>
        <th>Foto</th>
        <th>Judul</th>
        <th>Subjudul</th>
        <th>Tanggal</th>
        <th>Urutan</th>
        <th>Status</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($items)): ?>
        <tr class="empty-row"><td colspan="7">Belum ada portofolio.</td></tr>
      <?php else: foreach ($items as $it): ?>
        <tr>
          <td>
            <?php if (!empty($it['image'])): ?>
              <img class="thumb" src="../<?= htmlspecialchars($it['image'], ENT_QUOTES, 'UTF-8') ?>" alt="">
            <?php else: ?>
              <div class="thumb" style="display:flex;align-items:center;justify-content:center;color:var(--steel-500);font-size:9px;text-align:center;">Ilustrasi bawaan</div>
            <?php endif; ?>
          </td>
          <td><b><?= htmlspecialchars($it['title'], ENT_QUOTES, 'UTF-8') ?></b></td>
          <td><?= htmlspecialchars($it['subtitle'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= $it['event_date'] ? date('d M Y', strtotime($it['event_date'])) : '—' ?></td>
          <td><?= (int)$it['sort_order'] ?></td>
          <td><span class="badge <?= $it['is_active'] ? 'on' : 'off' ?>"><?= $it['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td>
            <div class="actions">
              <a href="portfolio_form.php?id=<?= (int)$it['id'] ?>" class="btn secondary xs">Edit</a>
              <form method="post" action="../actions/portfolio_actions.php" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                <button type="submit" class="btn secondary xs"><?= $it['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
              </form>
              <form method="post" action="../actions/portfolio_actions.php" style="display:inline;"
                    onsubmit="return confirm('Hapus portofolio &quot;<?= htmlspecialchars(addslashes($it['title']), ENT_QUOTES, 'UTF-8') ?>&quot;?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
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

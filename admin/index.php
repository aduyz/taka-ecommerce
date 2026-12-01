<?php
/**
 * admin/index.php
 * Dashboard admin — ringkasan jumlah data. Step 2: sekarang pakai
 * layout sidebar bersama (includes/admin_layout_top.php) supaya
 * konsisten dengan halaman CRUD lainnya.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();

$pdo = getDBConnection();

function countRows(PDO $pdo, string $table): int
{
    try {
        $stmt = $pdo->query('SELECT COUNT(*) AS c FROM ' . $table);
        return (int)$stmt->fetch()['c'];
    } catch (Throwable $e) {
        error_log("Count error on {$table}: " . $e->getMessage());
        return 0;
    }
}

$totalProducts   = countRows($pdo, 'products');
$totalCategories = countRows($pdo, 'categories');
$totalPortfolio  = countRows($pdo, 'portfolio');
$totalBanners    = countRows($pdo, 'banners');
$totalOrders     = countRows($pdo, 'orders');
$totalPackages   = countRows($pdo, 'packages');
$totalCustomers  = countRows($pdo, 'customers');
$pending = ['belum_bayar' => 0, 'dikemas' => 0, 'dikirim' => 0];
try {
    foreach ($pdo->query('SELECT status, COUNT(*) c FROM orders GROUP BY status') as $r) {
        if (isset($pending[$r['status']])) $pending[$r['status']] = (int)$r['c'];
    }
} catch (Throwable $e) { error_log('Dashboard status count: ' . $e->getMessage()); }

$pageTitle  = 'Dashboard';
$activeMenu = 'dashboard';
require __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="admin-head" style="margin-bottom:22px;">
  <p style="color:var(--steel-700); font-size:13px;">Ringkasan data TAKA yang tersimpan di database.</p>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Produk</div>
    <div class="stat-value accent"><?= $totalProducts ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Kategori</div>
    <div class="stat-value accent"><?= $totalCategories ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Portofolio</div>
    <div class="stat-value accent"><?= $totalPortfolio ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Banner</div>
    <div class="stat-value accent"><?= $totalBanners ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pesanan</div>
    <div class="stat-value accent"><?= $totalOrders ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Paket Website</div>
    <div class="stat-value accent"><?= $totalPackages ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pelanggan</div>
    <div class="stat-value accent"><?= $totalCustomers ?></div>
  </div>
</div>

<div class="panel">
  <h3>Pesanan Perlu Tindakan</h3>
  <div class="stat-grid" style="margin-top:10px;">
    <a class="stat-card" href="orders.php?status=belum_bayar"><div class="stat-label">Belum Bayar (tunggu konfirmasi WA)</div><div class="stat-value accent"><?= $pending['belum_bayar'] ?></div></a>
    <a class="stat-card" href="orders.php?status=dikemas"><div class="stat-label">Dikemas (siap kirim)</div><div class="stat-value accent"><?= $pending['dikemas'] ?></div></a>
    <a class="stat-card" href="orders.php?status=dikirim"><div class="stat-label">Dikirim (menunggu diterima)</div><div class="stat-value accent"><?= $pending['dikirim'] ?></div></a>
  </div>
</div>

<div class="panel">
  <h3>Kelola Website TAKA</h3>
  <p>Gunakan menu di sidebar untuk mengelola produk, pesanan, pelanggan, jasa kirim, banner, social media,
     tema, dan pengaturan website. Semua perubahan langsung tampil di situs publik setelah halaman di-refresh.</p>
</div>

<?php require __DIR__ . '/../includes/admin_layout_bottom.php'; ?>

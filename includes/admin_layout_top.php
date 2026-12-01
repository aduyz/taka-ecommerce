<?php
/**
 * includes/admin_layout_top.php
 * -------------------------------------------------------------------
 * Layout bersama (sidebar + topbar) untuk semua halaman admin.
 * Setiap halaman admin cukup set $pageTitle & $activeMenu lalu:
 *   require __DIR__.'/../includes/admin_layout_top.php';
 *   ... isi halaman ...
 *   require __DIR__.'/../includes/admin_layout_bottom.php';
 *
 * Variabel yang WAJIB di-set sebelum include ini:
 *   $pageTitle   (string) - judul halaman, tampil di <title> & header
 *   $activeMenu  (string) - salah satu: dashboard, products, categories,
 *                           portfolio, banners, orders, customers, reviews,
 *                           couriers, packages, social, theme, settings
 * -------------------------------------------------------------------
 */

$pageTitle  = $pageTitle ?? 'Admin';
$activeMenu = $activeMenu ?? '';
$adminName  = $_SESSION['admin_name'] ?? 'Admin';

$menuItems = [
    ['key' => 'dashboard',  'label' => 'Dashboard',     'href' => 'index.php'],
    ['key' => 'products',   'label' => 'Produk',        'href' => 'products.php'],
    ['key' => 'categories', 'label' => 'Kategori',      'href' => 'categories.php'],
    ['key' => 'portfolio',  'label' => 'Portofolio',    'href' => 'portfolio.php'],
    ['key' => 'banners',    'label' => 'Banner / Iklan','href' => 'banners.php'],
    ['key' => 'orders',     'label' => 'Pesanan',       'href' => 'orders.php'],
    ['key' => 'customers',  'label' => 'Pelanggan',     'href' => 'customers.php'],
    ['key' => 'reviews',    'label' => 'Ulasan',        'href' => 'reviews.php'],
    ['key' => 'couriers',   'label' => 'Jasa Kirim',    'href' => 'couriers.php'],
    ['key' => 'packages',   'label' => 'Paket Website', 'href' => 'packages.php'],
    ['key' => 'social',     'label' => 'Social Media',  'href' => 'social_media.php'],
    ['key' => 'theme',      'label' => 'Theme Settings','href' => 'theme.php'],
    ['key' => 'settings',   'label' => 'Settings',      'href' => 'settings.php'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> — Admin TAKA</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/admin.css">
</head>
<body class="admin-body">

<div class="admin-shell">
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand">
      <img src="../assets/logo-small.jpg" alt="TAKA logo">
      <div><b>TAKA</b><span>ADMIN CMS</span></div>
    </div>
    <nav class="sidebar-nav">
      <?php foreach ($menuItems as $item): ?>
        <a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"
           class="sidebar-link <?= $activeMenu === $item['key'] ? 'active' : '' ?>">
          <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <a href="logout.php" class="sidebar-logout">Logout</a>
    </div>
  </aside>

  <div class="admin-content-wrap">
    <div class="admin-topbar2">
      <button class="mobile-toggle" onclick="document.getElementById('adminSidebar').classList.toggle('open')" aria-label="Menu">☰</button>
      <div class="admin-topbar2-title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></div>
      <div class="admin-user">Halo, <?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></div>
    </div>

    <div class="admin-main2">
      <?php flash_render(); ?>

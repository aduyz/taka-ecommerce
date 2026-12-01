<?php
/**
 * api/bootstrap.php
 * -------------------------------------------------------------------
 * Endpoint PUBLIK (tanpa login) yang dipanggil oleh js/app.js di setiap
 * halaman (index.html, katalog.html, belanja.html) untuk mengambil
 * SEMUA data yang dulunya hardcode: kategori, produk, info bisnis,
 * social media, portofolio, dan banner.
 *
 * Bentuk JSON "categories" dan "products" SENGAJA dibuat sama persis
 * dengan struktur CATS/PRODUCTS lama di app.js, supaya seluruh fungsi
 * render yang sudah ada (renderProducts, renderShopList, cart, dst)
 * tetap berjalan tanpa perlu ditulis ulang - hanya sumber datanya yang
 * berubah dari array statis menjadi hasil fetch ini.
 * -------------------------------------------------------------------
 */

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = getDBConnection();

    // ---- Categories: object {slug: {label, icon}} (sama seperti CATS lama) ----
    $categories = [];
    foreach (
        $pdo->query('SELECT slug, name, icon FROM categories WHERE is_active = 1 ORDER BY sort_order, name')
        as $c
    ) {
        $categories[$c['slug']] = ['label' => $c['name'], 'icon' => $c['icon']];
    }

    // ---- Products: array {id, cat, name, spec, desc, price, unit, tone, image} ----
    // "id" diisi dari product_code (mis. "PLT-001") supaya cocok dengan cara
    // frontend existing mencari produk lewat PRODUCTS.find(p=>p.id===...).
    $products = [];
    $stmt = $pdo->query(
        'SELECT p.product_code, c.slug AS cat, p.name, p.spec, p.description, p.price, p.unit, p.tone, p.image
         FROM products p
         JOIN categories c ON c.id = p.category_id
         WHERE p.is_active = 1 AND c.is_active = 1
         ORDER BY p.sort_order, p.id'
    );
    foreach ($stmt as $p) {
        $products[] = [
            'id'    => $p['product_code'],
            'cat'   => $p['cat'],
            'name'  => $p['name'],
            'spec'  => $p['spec'] ?? '',
            'desc'  => $p['description'] ?? '',
            'price' => (float)$p['price'],
            'unit'  => $p['unit'],
            'tone'  => $p['tone'],
            'image' => $p['image'] ?: null,
        ];
    }

    // ---- Settings: object flat key => value ----
    $settings = [];
    foreach ($pdo->query('SELECT setting_key, setting_value FROM site_settings') as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    // ---- Social: object {platform: {value, url, active}} ----
    $social = [];
    foreach ($pdo->query('SELECT platform, value, url, is_active FROM social_links') as $row) {
        $social[$row['platform']] = [
            'value'  => $row['value'],
            'url'    => $row['url'],
            'active' => (bool)$row['is_active'],
        ];
    }

    // ---- Portfolio: hanya yang aktif, urut sort_order ----
    $portfolio = [];
    foreach (
        $pdo->query('SELECT id, title, subtitle, description, event_date, image, sort_order
                     FROM portfolio WHERE is_active = 1 ORDER BY sort_order, id')
        as $row
    ) {
        $portfolio[] = [
            'id'          => (int)$row['id'],
            'title'       => $row['title'],
            'subtitle'    => $row['subtitle'],
            'description' => $row['description'],
            'event_date'  => $row['event_date'],
            'image'       => $row['image'] ?: null,
        ];
    }

    // ---- Banners: hanya yang aktif, urut sort_order ----
    $banners = [];
    foreach (
        $pdo->query('SELECT id, title, subtitle, button_text, image, link_url, link_type, sort_order
                     FROM banners WHERE is_active = 1 ORDER BY sort_order, id')
        as $row
    ) {
        $banners[] = [
            'id'          => (int)$row['id'],
            'title'       => $row['title'],
            'subtitle'    => $row['subtitle'],
            'button_text' => $row['button_text'],
            'image'       => $row['image'] ?: null,
            'link_url'    => $row['link_url'],
            'link_type'   => $row['link_type'],
        ];
    }

    // ---- Packages: hanya yang aktif, urut sort_order ----
    // Dibungkus try/catch sendiri supaya kalau database/step4_final.sql
    // belum di-import, endpoint ini tetap jalan (packages kosong saja),
    // tidak membuat seluruh bootstrap.php gagal.
    $packages = [];
    try {
        foreach (
            $pdo->query('SELECT id, name, price, duration_estimate, features, is_highlighted
                         FROM packages WHERE status = "active" ORDER BY sort_order, id')
            as $row
        ) {
            $packages[] = [
                'id'                => (int)$row['id'],
                'name'              => $row['name'],
                'price'             => (float)$row['price'],
                'duration_estimate' => $row['duration_estimate'],
                'features'          => $row['features'] ? array_values(array_filter(array_map('trim', explode("\n", $row['features'])))) : [],
                'is_highlighted'    => (bool)$row['is_highlighted'],
            ];
        }
    } catch (Throwable $e) {
        error_log('bootstrap.php: packages table not ready yet - ' . $e->getMessage());
    }

    // ---- Couriers: pilihan jasa kirim aktif (dipakai checkout) ----
    // Dibungkus try/catch supaya situs tetap jalan kalau step5_customer.sql belum diimpor.
    $couriers = [];
    try {
        foreach (
            $pdo->query('SELECT id, code, name, service, method, cost, eta FROM couriers WHERE is_active = 1 ORDER BY sort_order, id')
            as $row
        ) {
            $couriers[] = [
                'id' => (int)$row['id'], 'code' => $row['code'], 'name' => $row['name'], 'service' => $row['service'],
                'method' => $row['method'], 'cost' => (float)$row['cost'], 'eta' => $row['eta'],
            ];
        }
    } catch (Throwable $e) {
        error_log('bootstrap.php: couriers table not ready yet - ' . $e->getMessage());
    }

    require_once __DIR__ . '/../config/app.php';

    echo json_encode([
        'ok'         => true,
        'categories' => $categories,
        'products'   => $products,
        'settings'   => $settings,
        'social'     => $social,
        'portfolio'  => $portfolio,
        'banners'    => $banners,
        'packages'   => $packages,
        'couriers'   => $couriers,
        'google_client_id' => GOOGLE_CLIENT_ID,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('bootstrap.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Gagal memuat data situs.']);
}

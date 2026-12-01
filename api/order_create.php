<?php
/**
 * api/order_create.php
 * -------------------------------------------------------------------
 * Endpoint checkout (wajib login pelanggan). Dipanggil js/app.js
 * (placeOrder()) saat pelanggan menekan "Pesan via WhatsApp".
 *
 * Yang dikirim browser: id produk + qty + catatan, id kurir, id alamat
 * tersimpan (kecuali kurir "Ambil di Workshop"). Harga, ongkir, dan
 * alamat SELALU dibaca ulang dari database - tidak ada angka/alamat yang
 * dipercaya dari browser. Pesanan lahir berstatus "belum_bayar"; pembayaran
 * dilakukan lewat WhatsApp dan dikonfirmasi admin.
 * -------------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/customer_auth.php';
require_once __DIR__ . '/../includes/order_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, ['error' => 'Metode tidak diizinkan.'], 405);
}

$cust = requireCustomer();
requireCsrf();
$cid = (int)$cust['id'];

$input = jsonInput();
if (!$input) {
    respond(false, ['error' => 'Data pesanan tidak valid.'], 400);
}

$items     = is_array($input['items'] ?? null) ? $input['items'] : [];
$courierId = (int)($input['courier_id'] ?? 0);
$addressId = (int)($input['address_id'] ?? 0);
$phoneIn   = trim((string)($input['customer_phone'] ?? ''));

if (empty($items)) {
    respond(false, ['error' => 'Keranjang kosong.'], 400);
}

$pdo = getDBConnection();

try {
    // Anti spam: batasi jumlah pesanan baru per jam
    $recent = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE customer_id = :c AND created_at > (NOW() - INTERVAL 1 HOUR)');
    $recent->execute(['c' => $cid]);
    if ((int)$recent->fetchColumn() >= ORDER_MAX_PER_HOUR) {
        respond(false, ['error' => 'Terlalu banyak pesanan dalam satu jam. Coba lagi nanti.'], 429);
    }

    // Kurir (ongkir dari database)
    $cs = $pdo->prepare('SELECT * FROM couriers WHERE id = :id AND is_active = 1');
    $cs->execute(['id' => $courierId]);
    $courier = $cs->fetch();
    if (!$courier) {
        respond(false, ['error' => 'Pilih jasa pengiriman yang tersedia.'], 400);
    }
    $isPickup = $courier['method'] === 'pickup';

    // Alamat (dari buku alamat milik pelanggan ini saja)
    $addr = null;
    if (!$isPickup) {
        $as = $pdo->prepare('SELECT * FROM customer_addresses WHERE id = :id AND customer_id = :c');
        $as->execute(['id' => $addressId, 'c' => $cid]);
        $addr = $as->fetch();
        if (!$addr) {
            respond(false, ['error' => 'Pilih atau isi alamat pengiriman terlebih dahulu.'], 400);
        }
    }

    // Nama & WhatsApp penerima
    if ($addr) {
        $recipient = $addr['recipient_name'];
        $phone     = $addr['phone'];
    } else {
        $recipient = $cust['full_name'];
        $phone     = normalizePhone($phoneIn !== '' ? $phoneIn : (string)$cust['phone']);
        if ($phone === '') {
            respond(false, ['error' => 'Isi nomor WhatsApp yang valid untuk pengambilan di workshop.'], 422);
        }
    }

    $pdo->beginTransaction();

    $subtotal = 0.0;
    $validated = [];
    $priceStmt = $pdo->prepare('SELECT id, name, price FROM products WHERE product_code = :code AND is_active = 1');
    foreach ($items as $it) {
        $code = trim((string)($it['id'] ?? ''));
        $qty  = min(9999, max(1, (int)($it['qty'] ?? 1)));
        $note = mb_substr(trim((string)($it['note'] ?? '')), 0, 255);
        if ($code === '') continue;
        $priceStmt->execute(['code' => $code]);
        $prod = $priceStmt->fetch();
        if (!$prod) continue; // produk sudah dihapus/dinonaktifkan sejak masuk keranjang
        $subtotal += (float)$prod['price'] * $qty;
        $validated[] = [
            'product_id' => $prod['id'], 'name' => $prod['name'], 'price' => (float)$prod['price'],
            'qty' => $qty, 'note' => $note !== '' ? $note : null,
        ];
    }
    if (empty($validated)) {
        $pdo->rollBack();
        respond(false, ['error' => 'Produk di keranjang sudah tidak tersedia. Silakan muat ulang halaman.'], 400);
    }

    $shippingCost = (float)$courier['cost'];
    $total = $subtotal + $shippingCost;

    $checkCode = $pdo->prepare('SELECT id FROM orders WHERE order_code = :code');
    do {
        $orderCode = 'TAKA-' . str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $checkCode->execute(['code' => $orderCode]);
    } while ($checkCode->fetch());

    $legacyAddress = $addr
        ? formatShipAddress([
            'ship_street' => $addr['street'], 'ship_village' => $addr['village'], 'ship_district' => $addr['district'],
            'ship_city' => $addr['city'], 'ship_province' => $addr['province'], 'ship_postal_code' => $addr['postal_code'],
        ])
        : 'Ambil di Workshop';

    $pdo->prepare(
        'INSERT INTO orders (order_code, customer_id, customer_name, customer_phone, customer_address,
            shipping_method, courier_name, courier_service, courier_eta, shipping_cost, subtotal, total, status,
            ship_recipient, ship_phone, ship_province, ship_city, ship_district, ship_village, ship_postal_code,
            ship_street, ship_notes, ship_lat, ship_lng)
         VALUES (:code, :cid, :name, :phone, :addr, :method, :cname, :cservice, :ceta, :shipcost, :subtotal, :total, "belum_bayar",
            :r, :rp, :prov, :city, :dist, :vil, :zip, :street, :notes, :lat, :lng)'
    )->execute([
        'code' => $orderCode, 'cid' => $cid, 'name' => $recipient, 'phone' => $phone, 'addr' => $legacyAddress,
        'method' => $courier['method'], 'cname' => $courier['name'], 'cservice' => $courier['service'], 'ceta' => $courier['eta'],
        'shipcost' => $shippingCost, 'subtotal' => $subtotal, 'total' => $total,
        'r' => $recipient, 'rp' => $phone,
        'prov' => $addr['province'] ?? null, 'city' => $addr['city'] ?? null, 'dist' => $addr['district'] ?? null,
        'vil' => $addr['village'] ?? null, 'zip' => $addr['postal_code'] ?? null, 'street' => $addr['street'] ?? null,
        'notes' => $addr['notes'] ?? null, 'lat' => $addr['latitude'] ?? null, 'lng' => $addr['longitude'] ?? null,
    ]);
    $orderId = (int)$pdo->lastInsertId();

    $insItem = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, product_price, qty, note)
         VALUES (:oid, :pid, :pname, :pprice, :qty, :note)'
    );
    foreach ($validated as $vi) {
        $insItem->execute([
            'oid' => $orderId, 'pid' => $vi['product_id'], 'pname' => $vi['name'],
            'pprice' => $vi['price'], 'qty' => $vi['qty'], 'note' => $vi['note'],
        ]);
    }

    addTrackingEvent($pdo, $orderId, 'belum_bayar', null, 'Selesaikan pembayaran lewat WhatsApp');
    $pdo->commit();

    respond(true, [
        'order_code'    => $orderCode,
        'subtotal'      => $subtotal,
        'shipping_cost' => $shippingCost,
        'total'         => $total,
        'items'         => array_map(fn($v) => ['name' => $v['name'], 'price' => $v['price'], 'qty' => $v['qty'], 'note' => $v['note']], $validated),
        'courier'       => trim($courier['name'] . ' - ' . $courier['service'], ' -'),
        'courier_eta'   => $courier['eta'],
        'recipient'     => $recipient,
        'phone'         => $phone,
        'address'       => $isPickup ? null : $legacyAddress,
        'notes'         => $addr['notes'] ?? null,
        'lat'           => isset($addr['latitude']) && $addr['latitude'] !== null ? (float)$addr['latitude'] : null,
        'lng'           => isset($addr['longitude']) && $addr['longitude'] !== null ? (float)$addr['longitude'] : null,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('order_create.php error: ' . $e->getMessage());
    respond(false, ['error' => 'Terjadi kesalahan sistem saat menyimpan pesanan. Coba lagi.'], 500);
}

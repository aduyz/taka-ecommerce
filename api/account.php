<?php
/**
 * api/account.php — profil & buku alamat pelanggan (wajib login).
 *   GET                       -> profil + daftar alamat + ringkasan jumlah pesanan per status
 *   POST action=update_profile
 *   POST action=change_password
 *   POST action=address_save   (id kosong = baru, id terisi = ubah)
 *   POST action=address_delete
 *   POST action=address_default
 */
require_once __DIR__ . '/../includes/customer_auth.php';
require_once __DIR__ . '/../includes/order_helper.php';

$pdo = getDBConnection();
$cust = requireCustomer();
$cid  = (int)$cust['id'];

function loadAddresses(PDO $pdo, int $cid): array
{
    $stmt = $pdo->prepare('SELECT * FROM customer_addresses WHERE customer_id = :c ORDER BY is_default DESC, id DESC');
    $stmt->execute(['c' => $cid]);
    $out = [];
    foreach ($stmt->fetchAll() as $a) {
        $out[] = [
            'id' => (int)$a['id'], 'label' => $a['label'], 'recipient_name' => $a['recipient_name'],
            'phone' => $a['phone'], 'province' => $a['province'], 'city' => $a['city'],
            'district' => $a['district'], 'village' => $a['village'], 'postal_code' => $a['postal_code'],
            'street' => $a['street'], 'notes' => $a['notes'],
            'latitude' => $a['latitude'] !== null ? (float)$a['latitude'] : null,
            'longitude' => $a['longitude'] !== null ? (float)$a['longitude'] : null,
            'is_default' => (bool)$a['is_default'],
        ];
    }
    return $out;
}

/** Hitung pesanan per kategori ala marketplace (untuk badge ikon "Pesanan Saya"). */
function orderCounts(PDO $pdo, int $cid): array
{
    $counts = ['belum_bayar' => 0, 'dikemas' => 0, 'dikirim' => 0, 'beri_nilai' => 0, 'selesai' => 0, 'batal' => 0, 'semua' => 0];
    $stmt = $pdo->prepare('SELECT status, COUNT(*) c FROM orders WHERE customer_id = :c GROUP BY status');
    $stmt->execute(['c' => $cid]);
    foreach ($stmt->fetchAll() as $r) {
        $counts[$r['status']] = (int)$r['c'];
        $counts['semua'] += (int)$r['c'];
    }
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM orders o LEFT JOIN order_reviews r ON r.order_id = o.id
         WHERE o.customer_id = :c AND o.status = "selesai" AND r.id IS NULL'
    );
    $stmt->execute(['c' => $cid]);
    $counts['beri_nilai'] = (int)$stmt->fetchColumn();
    return $counts;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    respond(true, [
        'customer'  => publicCustomer($cust),
        'addresses' => loadAddresses($pdo, $cid),
        'counts'    => orderCounts($pdo, $cid),
    ]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, ['error' => 'Metode tidak diizinkan.'], 405);
}

requireCsrf();
$in = jsonInput();
$action = (string)($in['action'] ?? '');

function str(array $in, string $k, int $max): string
{
    return mb_substr(trim((string)($in[$k] ?? '')), 0, $max);
}

try {
    if ($action === 'update_profile') {
        $name = str($in, 'full_name', 150);
        if (mb_strlen($name) < 2) {
            respond(false, ['error' => 'Nama lengkap minimal 2 karakter.'], 422);
        }
        $phone = null;
        $phoneRaw = str($in, 'phone', 30);
        if ($phoneRaw !== '') {
            $phone = normalizePhone($phoneRaw);
            if ($phone === '') {
                respond(false, ['error' => 'Nomor WhatsApp tidak valid. Contoh: 0856-0750-8549.'], 422);
            }
        }
        $gender = $in['gender'] ?? '';
        $gender = in_array($gender, ['L', 'P'], true) ? $gender : null;
        $birth = str($in, 'birth_date', 10);
        if ($birth !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $birth);
            if (!$d || $d->format('Y-m-d') !== $birth || $d > new DateTime('today') || $d < new DateTime('1900-01-01')) {
                respond(false, ['error' => 'Tanggal lahir tidak valid.'], 422);
            }
        } else {
            $birth = null;
        }
        $company = str($in, 'company_name', 150);
        $pdo->prepare(
            'UPDATE customers SET full_name = :n, phone = :p, gender = :g, birth_date = :b, company_name = :c WHERE id = :id'
        )->execute(['n' => $name, 'p' => $phone, 'g' => $gender, 'b' => $birth, 'c' => $company !== '' ? $company : null, 'id' => $cid]);

        $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = :id');
        $stmt->execute(['id' => $cid]);
        respond(true, ['customer' => publicCustomer($stmt->fetch())]);
    }

    if ($action === 'change_password') {
        $old = (string)($in['old_password'] ?? '');
        $new = (string)($in['new_password'] ?? '');
        if (strlen($new) < 8) {
            respond(false, ['error' => 'Password baru minimal 8 karakter.'], 422);
        }
        if (!empty($cust['password_hash']) && !password_verify($old, $cust['password_hash'])) {
            respond(false, ['error' => 'Password lama salah.'], 422);
        }
        $pdo->prepare('UPDATE customers SET password_hash = :p WHERE id = :id')
            ->execute(['p' => password_hash($new, PASSWORD_DEFAULT), 'id' => $cid]);
        respond(true, []);
    }

    if ($action === 'address_save') {
        $id = (int)($in['id'] ?? 0);
        $f = [
            'label' => str($in, 'label', 40) ?: 'Rumah',
            'recipient_name' => str($in, 'recipient_name', 150),
            'phone' => normalizePhone(str($in, 'phone', 30)),
            'province' => str($in, 'province', 80),
            'city' => str($in, 'city', 100),
            'district' => str($in, 'district', 100),
            'village' => str($in, 'village', 100) ?: null,
            'postal_code' => str($in, 'postal_code', 10) ?: null,
            'street' => str($in, 'street', 255),
            'notes' => str($in, 'notes', 255) ?: null,
        ];
        foreach (['recipient_name' => 'Nama penerima', 'province' => 'Provinsi', 'city' => 'Kota/Kabupaten',
                  'district' => 'Kecamatan', 'street' => 'Alamat jalan'] as $k => $lbl) {
            if ($f[$k] === '') respond(false, ['error' => $lbl . ' wajib diisi.'], 422);
        }
        if ($f['phone'] === '') {
            respond(false, ['error' => 'Nomor WhatsApp penerima tidak valid.'], 422);
        }
        if ($f['postal_code'] !== null && !preg_match('/^[0-9]{5}$/', $f['postal_code'])) {
            respond(false, ['error' => 'Kode pos harus 5 digit angka.'], 422);
        }
        $lat = $in['latitude'] ?? null; $lng = $in['longitude'] ?? null;
        if ($lat !== null && $lat !== '' && $lng !== null && $lng !== '') {
            $lat = (float)$lat; $lng = (float)$lng;
            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                respond(false, ['error' => 'Koordinat lokasi tidak valid.'], 422);
            }
        } else {
            $lat = null; $lng = null;
        }

        $pdo->beginTransaction();
        if ($id > 0) {
            $own = $pdo->prepare('SELECT id FROM customer_addresses WHERE id = :id AND customer_id = :c');
            $own->execute(['id' => $id, 'c' => $cid]);
            if (!$own->fetch()) {
                $pdo->rollBack();
                respond(false, ['error' => 'Alamat tidak ditemukan.'], 404);
            }
            $pdo->prepare(
                'UPDATE customer_addresses SET label=:label, recipient_name=:recipient_name, phone=:phone,
                   province=:province, city=:city, district=:district, village=:village, postal_code=:postal_code,
                   street=:street, notes=:notes, latitude=:lat, longitude=:lng WHERE id=:id AND customer_id=:c'
            )->execute($f + ['lat' => $lat, 'lng' => $lng, 'id' => $id, 'c' => $cid]);
        } else {
            $n = $pdo->prepare('SELECT COUNT(*) FROM customer_addresses WHERE customer_id = :c');
            $n->execute(['c' => $cid]);
            $existing = (int)$n->fetchColumn();
            if ($existing >= 10) {
                $pdo->rollBack();
                respond(false, ['error' => 'Maksimal 10 alamat tersimpan. Hapus salah satu terlebih dahulu.'], 422);
            }
            $makeDefault = $existing === 0 || !empty($in['is_default']);
            if ($makeDefault) {
                $pdo->prepare('UPDATE customer_addresses SET is_default = 0 WHERE customer_id = :c')->execute(['c' => $cid]);
            }
            $pdo->prepare(
                'INSERT INTO customer_addresses (customer_id, label, recipient_name, phone, province, city, district,
                   village, postal_code, street, notes, latitude, longitude, is_default)
                 VALUES (:c, :label, :recipient_name, :phone, :province, :city, :district, :village, :postal_code,
                   :street, :notes, :lat, :lng, :def)'
            )->execute($f + ['c' => $cid, 'lat' => $lat, 'lng' => $lng, 'def' => $makeDefault ? 1 : 0]);
            $id = (int)$pdo->lastInsertId();
        }
        if ($id > 0 && !empty($in['is_default'])) {
            $pdo->prepare('UPDATE customer_addresses SET is_default = (id = :id) WHERE customer_id = :c')
                ->execute(['id' => $id, 'c' => $cid]);
        }
        $pdo->commit();
        respond(true, ['address_id' => $id, 'addresses' => loadAddresses($pdo, $cid)]);
    }

    if ($action === 'address_delete' || $action === 'address_default') {
        $id = (int)($in['id'] ?? 0);
        $own = $pdo->prepare('SELECT id, is_default FROM customer_addresses WHERE id = :id AND customer_id = :c');
        $own->execute(['id' => $id, 'c' => $cid]);
        $addr = $own->fetch();
        if (!$addr) {
            respond(false, ['error' => 'Alamat tidak ditemukan.'], 404);
        }
        if ($action === 'address_default') {
            $pdo->prepare('UPDATE customer_addresses SET is_default = (id = :id) WHERE customer_id = :c')
                ->execute(['id' => $id, 'c' => $cid]);
        } else {
            $pdo->prepare('DELETE FROM customer_addresses WHERE id = :id AND customer_id = :c')->execute(['id' => $id, 'c' => $cid]);
            if ($addr['is_default']) {
                // alamat terbaru yang tersisa jadi utama
                $pdo->prepare(
                    'UPDATE customer_addresses SET is_default = 1 WHERE customer_id = :c ORDER BY id DESC LIMIT 1'
                )->execute(['c' => $cid]);
            }
        }
        respond(true, ['addresses' => loadAddresses($pdo, $cid)]);
    }

    respond(false, ['error' => 'Aksi tidak dikenali.'], 400);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('account.php error: ' . $e->getMessage());
    respond(false, ['error' => 'Terjadi kesalahan sistem. Coba lagi.'], 500);
}

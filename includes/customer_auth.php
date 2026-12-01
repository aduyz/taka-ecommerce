<?php
/**
 * includes/customer_auth.php
 * -------------------------------------------------------------------
 * Session & helper umum untuk API pelanggan (api/auth.php, api/account.php,
 * api/my_orders.php, api/order_create.php).
 * Sesi pelanggan memakai kunci 'customer_id' - terpisah dari sesi admin
 * ('admin_id'), jadi login/logout salah satunya tidak mengganggu yang lain.
 * -------------------------------------------------------------------
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(bool $ok, array $data = [], int $code = 200): void
{
    http_response_code($code);
    echo json_encode(array_merge(['ok' => $ok], $data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Body JSON dari request (POST). */
function jsonInput(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : [];
}

function cust_csrf_token(): string
{
    if (empty($_SESSION['cust_csrf'])) {
        $_SESSION['cust_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['cust_csrf'];
}

/** Semua request POST wajib membawa header X-CSRF-Token yang cocok. */
function requireCsrf(): void
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['cust_csrf']) || !is_string($sent) || !hash_equals($_SESSION['cust_csrf'], $sent)) {
        respond(false, ['error' => 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.', 'code' => 'csrf'], 403);
    }
}

function currentCustomerId(): int
{
    return (int)($_SESSION['customer_id'] ?? 0);
}

/** Wajib login sebagai pelanggan; mengembalikan baris customers. */
function requireCustomer(): array
{
    $id = currentCustomerId();
    if ($id > 0) {
        $stmt = getDBConnection()->prepare('SELECT * FROM customers WHERE id = :id AND is_active = 1');
        $stmt->execute(['id' => $id]);
        $c = $stmt->fetch();
        if ($c) {
            return $c;
        }
        unset($_SESSION['customer_id']);
    }
    respond(false, ['error' => 'Silakan masuk ke akun Anda terlebih dahulu.', 'code' => 'auth'], 401);
}

/** Data pelanggan yang aman dikirim ke browser (tanpa hash password). */
function publicCustomer(array $c): array
{
    return [
        'id'            => (int)$c['id'],
        'full_name'     => $c['full_name'],
        'email'         => $c['email'],
        'phone'         => $c['phone'],
        'gender'        => $c['gender'],
        'birth_date'    => $c['birth_date'],
        'company_name'  => $c['company_name'],
        'auth_provider' => $c['auth_provider'],
        'avatar_url'    => $c['avatar_url'],
        'has_password'  => !empty($c['password_hash']),
        'created_at'    => $c['created_at'],
    ];
}

function clientIp(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/** Normalisasi nomor HP Indonesia ke format 62xxxxxxxx. Kosong jika tidak valid. */
function normalizePhone(string $raw): string
{
    $d = preg_replace('/[^0-9]/', '', $raw);
    if ($d === '') return '';
    if (strpos($d, '0') === 0)  $d = '62' . substr($d, 1);
    elseif (strpos($d, '8') === 0) $d = '62' . $d;
    if (strpos($d, '62') !== 0 || strlen($d) < 10 || strlen($d) > 15) return '';
    return $d;
}

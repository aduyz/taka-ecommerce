<?php
/**
 * api/auth.php — autentikasi pelanggan.
 *   GET  ?action=me        -> data pelanggan yang sedang login (atau null) + token CSRF
 *   POST action=register   -> daftar akun baru (email + password)
 *   POST action=login      -> masuk
 *   POST action=logout     -> keluar
 *   POST action=google     -> masuk / daftar lewat Google
 *                             (mode simulasi bila GOOGLE_CLIENT_ID kosong, lihat config/app.php)
 */
require_once __DIR__ . '/../includes/customer_auth.php';

$pdo    = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $me = null;
    if (currentCustomerId() > 0) {
        $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = :id AND is_active = 1');
        $stmt->execute(['id' => currentCustomerId()]);
        $row = $stmt->fetch();
        if ($row) {
            $me = publicCustomer($row);
        } else {
            unset($_SESSION['customer_id']);
        }
    }
    respond(true, ['customer' => $me, 'csrf' => cust_csrf_token()]);
}

if ($method !== 'POST') {
    respond(false, ['error' => 'Metode tidak diizinkan.'], 405);
}

requireCsrf();
$in     = jsonInput();
$action = (string)($in['action'] ?? '');

/** Mulai sesi login untuk pelanggan. */
function startCustomerSession(PDO $pdo, array $c): void
{
    $csrf = $_SESSION['cust_csrf'] ?? null;
    session_regenerate_id(true);
    $_SESSION['customer_id'] = (int)$c['id'];
    $_SESSION['cust_csrf']   = $csrf ?: bin2hex(random_bytes(32));
    $pdo->prepare('UPDATE customers SET last_login_at = NOW() WHERE id = :id')->execute(['id' => $c['id']]);
}

function validEmail(string $e): bool
{
    return strlen($e) <= 190 && filter_var($e, FILTER_VALIDATE_EMAIL) !== false;
}

try {
    // ------------------------------------------------------------ REGISTER
    if ($action === 'register') {
        $name  = trim((string)($in['full_name'] ?? ''));
        $email = strtolower(trim((string)($in['email'] ?? '')));
        $pass  = (string)($in['password'] ?? '');
        $phoneRaw = trim((string)($in['phone'] ?? ''));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            respond(false, ['error' => 'Nama lengkap minimal 2 karakter.'], 422);
        }
        if (!validEmail($email)) {
            respond(false, ['error' => 'Format email tidak valid.'], 422);
        }
        if (strlen($pass) < 8) {
            respond(false, ['error' => 'Password minimal 8 karakter.'], 422);
        }
        $phone = null;
        if ($phoneRaw !== '') {
            $phone = normalizePhone($phoneRaw);
            if ($phone === '') {
                respond(false, ['error' => 'Nomor WhatsApp tidak valid. Contoh: 0856-0750-8549.'], 422);
            }
        }

        $chk = $pdo->prepare('SELECT id FROM customers WHERE email = :e');
        $chk->execute(['e' => $email]);
        if ($chk->fetch()) {
            respond(false, ['error' => 'Email sudah terdaftar. Silakan masuk.'], 409);
        }

        $ins = $pdo->prepare(
            'INSERT INTO customers (full_name, email, password_hash, phone, auth_provider)
             VALUES (:n, :e, :p, :ph, "email")'
        );
        $ins->execute(['n' => $name, 'e' => $email, 'p' => password_hash($pass, PASSWORD_DEFAULT), 'ph' => $phone]);

        $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = :id');
        $stmt->execute(['id' => $pdo->lastInsertId()]);
        $c = $stmt->fetch();
        startCustomerSession($pdo, $c);
        respond(true, ['customer' => publicCustomer($c), 'csrf' => cust_csrf_token()]);
    }

    // --------------------------------------------------------------- LOGIN
    if ($action === 'login') {
        $email = strtolower(trim((string)($in['email'] ?? '')));
        $pass  = (string)($in['password'] ?? '');
        $ip    = clientIp();

        $pdo->prepare('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)')->execute();
        $cnt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE email = :e AND ip = :ip AND created_at > (NOW() - INTERVAL ' . (int)LOGIN_WINDOW_MINUTES . ' MINUTE)'
        );
        $cnt->execute(['e' => $email, 'ip' => $ip]);
        if ((int)$cnt->fetchColumn() >= LOGIN_MAX_ATTEMPTS) {
            respond(false, ['error' => 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . LOGIN_WINDOW_MINUTES . ' menit.'], 429);
        }

        $stmt = $pdo->prepare('SELECT * FROM customers WHERE email = :e');
        $stmt->execute(['e' => $email]);
        $c = $stmt->fetch();

        $ok = $c && !empty($c['password_hash']) && password_verify($pass, $c['password_hash']);
        if (!$ok) {
            $pdo->prepare('INSERT INTO login_attempts (email, ip) VALUES (:e, :ip)')->execute(['e' => $email, 'ip' => $ip]);
            if ($c && empty($c['password_hash'])) {
                respond(false, ['error' => 'Akun ini terdaftar lewat Google. Gunakan tombol "Masuk dengan Google".'], 401);
            }
            respond(false, ['error' => 'Email atau password salah.'], 401);
        }
        if (!(int)$c['is_active']) {
            respond(false, ['error' => 'Akun dinonaktifkan. Hubungi admin.'], 403);
        }
        $pdo->prepare('DELETE FROM login_attempts WHERE email = :e AND ip = :ip')->execute(['e' => $email, 'ip' => $ip]);
        startCustomerSession($pdo, $c);
        respond(true, ['customer' => publicCustomer($c), 'csrf' => cust_csrf_token()]);
    }

    // -------------------------------------------------------------- LOGOUT
    if ($action === 'logout') {
        unset($_SESSION['customer_id']);
        session_regenerate_id(true);
        respond(true, ['csrf' => cust_csrf_token()]);
    }

    // -------------------------------------------------------------- GOOGLE
    if ($action === 'google') {
        $gid = ''; $email = ''; $name = ''; $avatar = null;

        if (GOOGLE_CLIENT_ID !== '') {
            // Mode sungguhan: verifikasi ID token ke Google
            $cred = (string)($in['credential'] ?? '');
            if ($cred === '') {
                respond(false, ['error' => 'Token Google tidak ditemukan.'], 400);
            }
            $url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($cred);
            $body = false;
            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8]);
                $body = curl_exec($ch);
                curl_close($ch);
            } else {
                $body = @file_get_contents($url);
            }
            $info = is_string($body) ? json_decode($body, true) : null;
            if (!is_array($info) || ($info['aud'] ?? '') !== GOOGLE_CLIENT_ID
                || !in_array($info['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)
                || ($info['email_verified'] ?? 'false') !== 'true') {
                respond(false, ['error' => 'Verifikasi akun Google gagal.'], 401);
            }
            $gid    = (string)$info['sub'];
            $email  = strtolower((string)($info['email'] ?? ''));
            $name   = (string)($info['name'] ?? $email);
            $avatar = $info['picture'] ?? null;
        } else {
            // Mode simulasi (localhost/demo): tidak memanggil Google.
            if (empty($in['simulate'])) {
                respond(false, ['error' => 'Login Google belum dikonfigurasi.'], 400);
            }
            $email = strtolower(trim((string)($in['email'] ?? '')));
            $name  = trim((string)($in['full_name'] ?? ''));
            if (!validEmail($email) || mb_strlen($name) < 2) {
                respond(false, ['error' => 'Isi nama dan email Google dengan benar.'], 422);
            }
            $gid = 'sim-' . hash('sha256', $email);
        }

        // Cari berdasarkan google_id, lalu berdasarkan email (tautkan akun yang sudah ada)
        $stmt = $pdo->prepare('SELECT * FROM customers WHERE google_id = :g');
        $stmt->execute(['g' => $gid]);
        $c = $stmt->fetch();
        if (!$c) {
            $stmt = $pdo->prepare('SELECT * FROM customers WHERE email = :e');
            $stmt->execute(['e' => $email]);
            $c = $stmt->fetch();
            if ($c) {
                $pdo->prepare('UPDATE customers SET google_id = :g, avatar_url = COALESCE(avatar_url, :a) WHERE id = :id')
                    ->execute(['g' => $gid, 'a' => $avatar, 'id' => $c['id']]);
            } else {
                $pdo->prepare(
                    'INSERT INTO customers (full_name, email, auth_provider, google_id, avatar_url)
                     VALUES (:n, :e, "google", :g, :a)'
                )->execute(['n' => mb_substr($name, 0, 150), 'e' => $email, 'g' => $gid, 'a' => $avatar]);
                $stmt = $pdo->prepare('SELECT id FROM customers WHERE google_id = :g');
                $stmt->execute(['g' => $gid]);
                $c = ['id' => $stmt->fetchColumn()];
            }
            $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = :id');
            $stmt->execute(['id' => $c['id']]);
            $c = $stmt->fetch();
        }
        if (!(int)$c['is_active']) {
            respond(false, ['error' => 'Akun dinonaktifkan. Hubungi admin.'], 403);
        }
        startCustomerSession($pdo, $c);
        respond(true, ['customer' => publicCustomer($c), 'csrf' => cust_csrf_token()]);
    }

    respond(false, ['error' => 'Aksi tidak dikenali.'], 400);
} catch (Throwable $e) {
    error_log('auth.php error: ' . $e->getMessage());
    respond(false, ['error' => 'Terjadi kesalahan sistem. Coba lagi.'], 500);
}

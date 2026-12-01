<?php
/**
 * admin/login.php
 * Halaman login admin. Password diverifikasi dengan password_verify()
 * terhadap hash yang tersimpan di tabel users (password_hash()).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Kalau sudah login, langsung ke dashboard.
if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare(
                'SELECT id, username, password_hash, full_name FROM users
                 WHERE username = :username AND is_active = 1 LIMIT 1'
            );
            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                // update last_login_at (best effort, tidak menggagalkan login kalau error)
                try {
                    $upd = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
                    $upd->execute(['id' => $user['id']]);
                } catch (Throwable $e) {
                    // abaikan, tidak kritikal
                }

                loginAdminSession($user);
                header('Location: index.php');
                exit;
            }

            $error = 'Username atau password salah.';
        } catch (Throwable $e) {
            error_log('Login error: ' . $e->getMessage());
            $error = 'Terjadi kesalahan sistem. Coba lagi nanti.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — TAKA Teknik Adikarya Abadi</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="brand-row">
      <img src="../assets/logo-small.jpg" alt="TAKA logo">
      <div class="word"><b>TAKA</b><span>TEKNIK ADIKARYA ABADI</span></div>
    </div>
    <h2>Admin Login</h2>
    <p class="sub">Masuk untuk mengelola data TAKA.</p>

    <?php if ($error): ?>
      <div class="alert error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" autocomplete="off">
      <div class="field">
        <label>Username</label>
        <input type="text" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required autofocus>
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" name="password" required>
      </div>
      <button type="submit" class="btn full">Masuk</button>
    </form>

    <div class="hint-box">
      Akun ini adalah akun <b>development</b> yang dibuat lewat
      <span class="mono">database/taka_ecommerce.sql</span> untuk keperluan testing Step 1.
      Ganti password ini sebelum dipakai di server produksi.
    </div>
  </div>
</div>
</body>
</html>

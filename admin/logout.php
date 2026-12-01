<?php
/**
 * admin/logout.php
 * Menghapus session admin lalu kembali ke halaman login.
 */
require_once __DIR__ . '/../includes/auth.php';

destroyAdminSession();

header('Location: login.php');
exit;

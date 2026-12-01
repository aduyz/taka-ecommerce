<?php
/**
 * actions/settings_actions.php — simpan pengaturan umum website (upsert
 * per key ke tabel site_settings), termasuk upload logo & favicon.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/upload_helper.php';

requireAdminLogin();

function backToSettings(): void
{
    header('Location: ../admin/settings.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    backToSettings();
}
if (!csrf_verify()) {
    flash_set('error', 'Sesi form kedaluwarsa, silakan coba lagi.');
    backToSettings();
}

$pdo = getDBConnection();

function upsertSetting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO site_settings (setting_key, setting_value) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute(['k' => $key, 'v' => $value]);
}

function currentSetting(PDO $pdo, string $key): ?string
{
    $stmt = $pdo->prepare('SELECT setting_value FROM site_settings WHERE setting_key = :k');
    $stmt->execute(['k' => $key]);
    $val = $stmt->fetchColumn();
    return $val === false ? null : $val;
}

try {
    $textFields = [
        'company_name', 'business_description', 'company_address',
        'company_whatsapp', 'company_email', 'company_hours', 'footer_copyright',
    ];
    foreach ($textFields as $field) {
        upsertSetting($pdo, $field, trim($_POST[$field] ?? ''));
    }

    // Upload logo (opsional)
    $logoUpload = handleImageUpload('logo', 'site');
    if (!$logoUpload['ok']) {
        flash_set('error', $logoUpload['error']);
        backToSettings();
    }
    if ($logoUpload['path']) {
        $oldLogo = currentSetting($pdo, 'logo_path');
        upsertSetting($pdo, 'logo_path', $logoUpload['path']);
        if ($oldLogo) deleteManagedFile($oldLogo);
    }

    // Upload favicon (opsional)
    $faviconUpload = handleImageUpload('favicon', 'site');
    if (!$faviconUpload['ok']) {
        flash_set('error', $faviconUpload['error']);
        backToSettings();
    }
    if ($faviconUpload['path']) {
        $oldFavicon = currentSetting($pdo, 'favicon_path');
        upsertSetting($pdo, 'favicon_path', $faviconUpload['path']);
        if ($oldFavicon) deleteManagedFile($oldFavicon);
    }

    flash_set('success', 'Pengaturan website berhasil disimpan.');
} catch (Throwable $e) {
    error_log('Settings action error: ' . $e->getMessage());
    flash_set('error', 'Terjadi kesalahan sistem. Coba lagi.');
}

backToSettings();

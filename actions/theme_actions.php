<?php
/**
 * actions/theme_actions.php — simpan Theme Settings (warna, radius, logo, favicon).
 * Mendukung "reset_default" untuk mengembalikan ke tema TAKA bawaan.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/upload_helper.php';

requireAdminLogin();

function backToTheme(): void
{
    header('Location: ../admin/theme.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    backToTheme();
}
if (!csrf_verify()) {
    flash_set('error', 'Sesi form kedaluwarsa, silakan coba lagi.');
    backToTheme();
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

// Nilai default tema TAKA - dipakai kalau owner klik "Reset ke Default TAKA"
const TAKA_DEFAULT_THEME = [
    'theme_primary_color'    => '#c09a5c',
    'theme_secondary_color'  => '#131315',
    'theme_accent_color'     => '#8a6a37',
    'theme_background_color' => '#eeefee',
    'theme_text_color'       => '#131315',
    'theme_button_radius'    => '2px',
];

try {
    if (!empty($_POST['reset_default'])) {
        foreach (TAKA_DEFAULT_THEME as $key => $val) {
            upsertSetting($pdo, $key, $val);
        }
        flash_set('success', 'Theme berhasil dikembalikan ke default TAKA.');
        backToTheme();
    }

    $hexPattern = '/^#[0-9a-fA-F]{6}$/';
    $colorFields = ['theme_primary_color', 'theme_secondary_color', 'theme_accent_color', 'theme_background_color', 'theme_text_color'];
    foreach ($colorFields as $field) {
        $val = trim($_POST[$field] ?? '');
        if (!preg_match($hexPattern, $val)) {
            flash_set('error', 'Format warna tidak valid untuk ' . $field . '. Gunakan format #rrggbb.');
            backToTheme();
        }
        upsertSetting($pdo, $field, $val);
    }

    $radius = $_POST['theme_button_radius'] ?? '2px';
    if (!in_array($radius, ['2px', '8px', '999px'], true)) {
        $radius = '2px';
    }
    upsertSetting($pdo, 'theme_button_radius', $radius);

    // Upload logo (opsional)
    $logoUpload = handleImageUpload('logo', 'site');
    if (!$logoUpload['ok']) {
        flash_set('error', $logoUpload['error']);
        backToTheme();
    }
    if ($logoUpload['path']) {
        $old = currentSetting($pdo, 'logo_path');
        upsertSetting($pdo, 'logo_path', $logoUpload['path']);
        if ($old) deleteManagedFile($old);
    }

    // Upload favicon (opsional)
    $faviconUpload = handleImageUpload('favicon', 'site');
    if (!$faviconUpload['ok']) {
        flash_set('error', $faviconUpload['error']);
        backToTheme();
    }
    if ($faviconUpload['path']) {
        $old = currentSetting($pdo, 'favicon_path');
        upsertSetting($pdo, 'favicon_path', $faviconUpload['path']);
        if ($old) deleteManagedFile($old);
    }

    flash_set('success', 'Theme berhasil disimpan.');
} catch (Throwable $e) {
    error_log('Theme action error: ' . $e->getMessage());
    flash_set('error', 'Terjadi kesalahan sistem. Coba lagi.');
}

backToTheme();

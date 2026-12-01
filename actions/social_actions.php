<?php
/**
 * actions/social_actions.php — simpan semua link social media sekaligus
 * (upsert per platform supaya admin/social_media.php selalu ada barisnya).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

requireAdminLogin();

function backToSocial(): void
{
    header('Location: ../admin/social_media.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    backToSocial();
}
if (!csrf_verify()) {
    flash_set('error', 'Sesi form kedaluwarsa, silakan coba lagi.');
    backToSocial();
}

$pdo = getDBConnection();

$labels = [
    'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'facebook' => 'Facebook',
    'youtube' => 'YouTube', 'whatsapp' => 'WhatsApp', 'website' => 'Website',
];

try {
    $stmt = $pdo->prepare(
        'INSERT INTO social_links (platform, label, value, url, is_active)
         VALUES (:platform, :label, :value, :url, :active)
         ON DUPLICATE KEY UPDATE label = VALUES(label), value = VALUES(value),
                                  url = VALUES(url), is_active = VALUES(is_active)'
    );

    foreach ($labels as $platform => $label) {
        $url    = trim($_POST['url_' . $platform] ?? '');
        $active = isset($_POST['active_' . $platform]) ? 1 : 0;

        // Validasi ringan: kalau diisi, harus terlihat seperti URL/nomor yang wajar.
        if ($url !== '') {
            $looksLikeUrl = (bool)preg_match('#^https?://#i', $url);
            $looksLikePhone = (bool)preg_match('/^\+?[0-9]{8,15}$/', $url);
            if ($platform === 'whatsapp') {
                if (!$looksLikeUrl && !$looksLikePhone) {
                    flash_set('error', 'Isi WhatsApp dengan link https://wa.me/… atau nomor angka saja.');
                    backToSocial();
                }
            } elseif (!$looksLikeUrl) {
                flash_set('error', 'Link ' . $label . ' harus diawali http:// atau https://');
                backToSocial();
            }
        }

        $stmt->execute([
            'platform' => $platform, 'label' => $label, 'value' => $url,
            'url' => $url ?: null, 'active' => $active,
        ]);
    }

    flash_set('success', 'Link social media berhasil disimpan.');
} catch (Throwable $e) {
    error_log('Social action error: ' . $e->getMessage());
    flash_set('error', 'Terjadi kesalahan sistem. Coba lagi.');
}

backToSocial();

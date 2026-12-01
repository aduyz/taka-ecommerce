<?php
/**
 * actions/banner_actions.php — proses create/update/delete/toggle banner/iklan.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/upload_helper.php';

requireAdminLogin();

const BANNER_LINK_TYPES = ['internal', 'whatsapp', 'instagram', 'facebook', 'tiktok', 'youtube', 'marketplace', 'external'];

function backToBanners(): void
{
    header('Location: ../admin/banners.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    backToBanners();
}
if (!csrf_verify()) {
    flash_set('error', 'Sesi form kedaluwarsa, silakan coba lagi.');
    backToBanners();
}

$pdo    = getDBConnection();
$action = $_POST['action'] ?? '';
$id     = isset($_POST['id']) ? (int)$_POST['id'] : 0;

try {
    if ($action === 'create' || $action === 'update') {
        $title      = trim($_POST['title'] ?? '');
        $subtitle   = trim($_POST['subtitle'] ?? '');
        $buttonText = trim($_POST['button_text'] ?? '');
        $linkType   = $_POST['link_type'] ?? 'external';
        $linkUrl    = trim($_POST['link_url'] ?? '');
        $sortOrder  = (int)($_POST['sort_order'] ?? 0);
        $isActive   = isset($_POST['is_active']) ? 1 : 0;

        if (!in_array($linkType, BANNER_LINK_TYPES, true)) {
            $linkType = 'external';
        }

        $upload = handleImageUpload('image', 'banners');
        if (!$upload['ok']) {
            flash_set('error', $upload['error']);
            backToBanners();
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare(
                'INSERT INTO banners (title, subtitle, button_text, image, link_url, link_type, sort_order, is_active)
                 VALUES (:title, :subtitle, :btn, :image, :url, :type, :sort, :active)'
            );
            $stmt->execute([
                'title' => $title ?: null, 'subtitle' => $subtitle ?: null, 'btn' => $buttonText ?: null,
                'image' => $upload['path'], 'url' => $linkUrl ?: null, 'type' => $linkType,
                'sort' => $sortOrder, 'active' => $isActive,
            ]);
            flash_set('success', 'Banner berhasil ditambahkan.');
        } else {
            $old = $pdo->prepare('SELECT image FROM banners WHERE id = :id');
            $old->execute(['id' => $id]);
            $oldImage = $old->fetchColumn();
            $newImage = $upload['path'] ?? $oldImage;

            $stmt = $pdo->prepare(
                'UPDATE banners SET title=:title, subtitle=:subtitle, button_text=:btn, image=:image,
                 link_url=:url, link_type=:type, sort_order=:sort, is_active=:active WHERE id=:id'
            );
            $stmt->execute([
                'title' => $title ?: null, 'subtitle' => $subtitle ?: null, 'btn' => $buttonText ?: null,
                'image' => $newImage, 'url' => $linkUrl ?: null, 'type' => $linkType,
                'sort' => $sortOrder, 'active' => $isActive, 'id' => $id,
            ]);

            if ($upload['path'] && $oldImage && $oldImage !== $upload['path']) {
                deleteManagedFile($oldImage);
            }
            flash_set('success', 'Banner berhasil diperbarui.');
        }
    } elseif ($action === 'toggle') {
        $stmt = $pdo->prepare('UPDATE banners SET is_active = NOT is_active WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash_set('success', 'Status banner berhasil diubah.');
    } elseif ($action === 'delete') {
        $old = $pdo->prepare('SELECT image FROM banners WHERE id = :id');
        $old->execute(['id' => $id]);
        $row = $old->fetch();

        $stmt = $pdo->prepare('DELETE FROM banners WHERE id = :id');
        $stmt->execute(['id' => $id]);

        if ($row) {
            deleteManagedFile($row['image']);
        }
        flash_set('success', 'Banner berhasil dihapus.');
    } else {
        flash_set('error', 'Aksi tidak dikenali.');
    }
} catch (Throwable $e) {
    error_log('Banner action error: ' . $e->getMessage());
    flash_set('error', 'Terjadi kesalahan sistem. Coba lagi.');
}

backToBanners();

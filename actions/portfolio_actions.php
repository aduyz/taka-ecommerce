<?php
/**
 * actions/portfolio_actions.php — proses create/update/delete/toggle portofolio.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/upload_helper.php';

requireAdminLogin();

function backToPortfolio(): void
{
    header('Location: ../admin/portfolio.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    backToPortfolio();
}
if (!csrf_verify()) {
    flash_set('error', 'Sesi form kedaluwarsa, silakan coba lagi.');
    backToPortfolio();
}

$pdo    = getDBConnection();
$action = $_POST['action'] ?? '';
$id     = isset($_POST['id']) ? (int)$_POST['id'] : 0;

try {
    if ($action === 'create' || $action === 'update') {
        $title       = trim($_POST['title'] ?? '');
        $subtitle    = trim($_POST['subtitle'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $eventDate   = trim($_POST['event_date'] ?? '');
        $sortOrder   = (int)($_POST['sort_order'] ?? 0);
        $isActive    = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '') {
            flash_set('error', 'Judul portofolio wajib diisi.');
            backToPortfolio();
        }
        // Validasi format tanggal sederhana (kosong = NULL, atau harus YYYY-MM-DD valid)
        $eventDateValue = null;
        if ($eventDate !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $eventDate);
            if ($d && $d->format('Y-m-d') === $eventDate) {
                $eventDateValue = $eventDate;
            } else {
                flash_set('error', 'Format tanggal tidak valid.');
                backToPortfolio();
            }
        }

        $upload = handleImageUpload('image', 'portfolio');
        if (!$upload['ok']) {
            flash_set('error', $upload['error']);
            backToPortfolio();
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare(
                'INSERT INTO portfolio (title, subtitle, description, event_date, image, sort_order, is_active)
                 VALUES (:title, :subtitle, :desc, :date, :image, :sort, :active)'
            );
            $stmt->execute([
                'title' => $title, 'subtitle' => $subtitle ?: null, 'desc' => $description ?: null,
                'date' => $eventDateValue, 'image' => $upload['path'], 'sort' => $sortOrder, 'active' => $isActive,
            ]);
            flash_set('success', 'Portofolio "' . $title . '" berhasil ditambahkan.');
        } else {
            $old = $pdo->prepare('SELECT image FROM portfolio WHERE id = :id');
            $old->execute(['id' => $id]);
            $oldImage = $old->fetchColumn();
            $newImage = $upload['path'] ?? $oldImage;

            $stmt = $pdo->prepare(
                'UPDATE portfolio SET title=:title, subtitle=:subtitle, description=:desc, event_date=:date,
                 image=:image, sort_order=:sort, is_active=:active WHERE id=:id'
            );
            $stmt->execute([
                'title' => $title, 'subtitle' => $subtitle ?: null, 'desc' => $description ?: null,
                'date' => $eventDateValue, 'image' => $newImage, 'sort' => $sortOrder, 'active' => $isActive, 'id' => $id,
            ]);

            if ($upload['path'] && $oldImage && $oldImage !== $upload['path']) {
                deleteManagedFile($oldImage);
            }
            flash_set('success', 'Portofolio "' . $title . '" berhasil diperbarui.');
        }
    } elseif ($action === 'toggle') {
        $stmt = $pdo->prepare('UPDATE portfolio SET is_active = NOT is_active WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash_set('success', 'Status portofolio berhasil diubah.');
    } elseif ($action === 'delete') {
        $old = $pdo->prepare('SELECT image, title FROM portfolio WHERE id = :id');
        $old->execute(['id' => $id]);
        $row = $old->fetch();

        $stmt = $pdo->prepare('DELETE FROM portfolio WHERE id = :id');
        $stmt->execute(['id' => $id]);

        if ($row) {
            deleteManagedFile($row['image']);
            flash_set('success', 'Portofolio "' . $row['title'] . '" berhasil dihapus.');
        } else {
            flash_set('success', 'Portofolio berhasil dihapus.');
        }
    } else {
        flash_set('error', 'Aksi tidak dikenali.');
    }
} catch (Throwable $e) {
    error_log('Portfolio action error: ' . $e->getMessage());
    flash_set('error', 'Terjadi kesalahan sistem. Coba lagi.');
}

backToPortfolio();

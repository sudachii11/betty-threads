<?php
/**
 * Action to handle manual deletion of a backup record and its CSV file.
 * Only authenticated Admins can delete.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/backup_service.php';

require_login();

if (($_SESSION['user']['user_type'] ?? '') !== 'admin') {
    redirect_with_message('dashboard.php', 'Access denied. Admins only.', 'error');
}

$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
$clearFailed = isset($_POST['clear_failed']) || isset($_GET['clear_failed']);

try {
    init_backup_system($pdo);

    if ($clearFailed) {
        $failedRecords = fetch_all($pdo, "SELECT file_path FROM backups WHERE status = 'Failed'");
        foreach ($failedRecords as $rec) {
            if (!empty($rec['file_path']) && file_exists($rec['file_path'])) {
                @unlink($rec['file_path']);
            }
        }
        $pdo->exec("DELETE FROM backups WHERE status = 'Failed'");
        redirect_with_message('settings.php?tab=system#backup-history', 'Cleared all failed backup logs.', 'success');
    }

    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM backups WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $bk = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($bk) {
            if (!empty($bk['file_path']) && file_exists($bk['file_path'])) {
                @unlink($bk['file_path']);
            }
            $del = $pdo->prepare("DELETE FROM backups WHERE id = ?");
            $del->execute([$id]);

            try {
                log_activity($pdo, 'Backup Deleted', "Admin deleted backup record #{$id} ({$bk['file_name']})", 'delete');
            } catch (Throwable $t) {}

            redirect_with_message('settings.php?tab=system#backup-history', 'Backup removed successfully.', 'success');
        }
    }

    redirect_with_message('settings.php?tab=system#backup-history', 'Backup not found.', 'error');

} catch (Throwable $e) {
    redirect_with_message('settings.php?tab=system#backup-history', 'Failed to delete backup: ' . $e->getMessage(), 'error');
}


<?php
/**
 * Action to manually trigger an immediate full backup from the Admin Dashboard.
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

try {
    init_backup_system($pdo);
    $adminName = $_SESSION['user']['full_name'] ?? 'Admin';
    $results = run_full_backup($pdo, "Manual ({$adminName})");

    $failedList = [];
    foreach ($results['results'] as $cat => $res) {
        if (empty($res['success'])) {
            $failedList[] = ucfirst($cat) . ' (' . ($res['error'] ?? 'Failed') . ')';
        }
    }

    if (!empty($failedList)) {
        redirect_with_message('settings.php?tab=system#backup-history', 'Some backups failed: ' . implode(', ', $failedList), 'error');
    }

    log_activity($pdo, 'Manual Backup Executed', "Admin {$adminName} created a full CSV backup (Sales, Transactions, Inventory).", 'backup');

    $msg = 'Successfully generated new CSV backups for Sales, Transactions, and Inventory!';
    if (!empty($results['email_status']['success'])) {
        $msg .= ' A copy with all 3 CSV attachments was sent to ' . htmlspecialchars($results['email_status']['recipient']) . '.';
    }

    redirect_with_message('settings.php?tab=system#backup-history', $msg, 'success');
} catch (Throwable $e) {
    redirect_with_message('settings.php?tab=system#backup-history', 'Failed to generate backup: ' . $e->getMessage(), 'error');
}


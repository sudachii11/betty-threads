<?php
/**
 * CLI / Server-side Scheduled Cron Job for Automated Weekly Backup
 * Schedule: Every Saturday at 7:00 PM (19:00) Philippine Time
 *
 * Windows Task Scheduler command:
 *   php.exe "C:\xampp\htdocs\betty-threads\cron\weekly_backup.php"
 *
 * Linux/cPanel crontab:
 *   0 0 * * 6 php /path/to/betty-threads/cron/weekly_backup.php > /dev/null 2>&1
 */

// Allow CLI execution or secure token access
$isCli = (php_sapi_name() === 'cli' || defined('STDIN'));
$cronToken = $_GET['token'] ?? '';
$secretKey = 'betty_threads_backup_key_2026';

if (!$isCli && $cronToken !== $secretKey) {
    // If not CLI and no valid secret key, only allow logged-in lead admin / admin
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../includes/functions.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['user']) || (($_SESSION['user']['user_type'] ?? '') !== 'admin')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Unauthorized access.']);
        exit;
    }
}

date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/backup_service.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $now = date('Y-m-d H:i:s');
    $force = isset($_GET['force']) || (isset($argv[1]) && $argv[1] === '--force');

    if (!$force) {
        // Enforce Saturday check if not forced
        $dayOfWeek = (int)date('w'); // 6 is Saturday
        if ($dayOfWeek !== 6) {
            echo json_encode([
                'success' => false,
                'message' => 'Today is not Saturday. Backup is scheduled for Saturdays at 7:00 PM PHT. Pass --force or ?force=1 to test.',
                'current_day' => date('l'),
                'timestamp' => $now
            ], JSON_PRETTY_PRINT);
            exit;
        }
    }

    $triggeredBy = $isCli ? 'Server Task Scheduler (CLI)' : 'Cron / Admin Web Trigger';
    $results = run_full_backup($pdo, $triggeredBy);

    // Record in schedule logs
    $todayDate = date('Y-m-d');
    $logStmt = $pdo->prepare("INSERT INTO backup_schedule_logs (last_run_date, status) VALUES (?, 'Completed') ON DUPLICATE KEY UPDATE status = 'Completed'");
    $logStmt->execute([$todayDate]);

    // Also log to activity_logs
    try {
        log_activity($pdo, 'Automated Weekly Backup', "Generated 3 CSV backups for Sales, Transactions, and Inventory.", 'backup');
    } catch (Throwable $t) {}

    echo json_encode([
        'success' => true,
        'message' => 'Weekly automated backup completed successfully.',
        'details' => $results
    ], JSON_PRETTY_PRINT);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}


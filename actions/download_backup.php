<?php
/**
 * Action to handle manual download of a backup CSV file.
 * Only authenticated Admins can download.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/backup_service.php';

require_login();

if (($_SESSION['user']['user_type'] ?? '') !== 'admin') {
    http_response_code(403);
    die('Access denied: Admins only.');
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    die('Invalid backup ID.');
}

init_backup_system($pdo);

$stmt = $pdo->prepare("SELECT * FROM backups WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$backup = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$backup) {
    http_response_code(404);
    die('Backup record not found.');
}

$filePath = $backup['file_path'];

// Fallback check if path differs by directory separator or was moved
if (!file_exists($filePath)) {
    $fallbackPath = BACKUP_DIR . DIRECTORY_SEPARATOR . $backup['file_name'];
    if (file_exists($fallbackPath)) {
        $filePath = $fallbackPath;
    } else {
        http_response_code(404);
        die('The backup CSV file no longer exists on the server.');
    }
}

// Log download activity
try {
    log_activity($pdo, 'Backup Downloaded', "Admin downloaded {$backup['file_name']}", 'download');
} catch (Throwable $e) {}

// Serve the file
header('Content-Description: File Transfer');
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($filePath));

// Clear output buffer
if (ob_get_level()) {
    ob_end_clean();
}

readfile($filePath);
exit;


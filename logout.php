<?php
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

if (isset($_SESSION['user']['id'])) {
    $reason = $_GET['reason'] ?? 'manual';
    if ($reason === 'timeout') {
        log_audit($pdo, $_SESSION['user']['id'], 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Triggered via client-side inactivity tracker');
    } else {
        log_audit($pdo, $_SESSION['user']['id'], 'LOGOUT', 'User logged out intentionally');
    }
    
    try {
        $pdo->prepare("UPDATE users SET session_token = NULL WHERE id = ?")->execute([$_SESSION['user']['id']]);
    } catch (\Throwable $e) {}
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'] ?: '/', $params['domain'] ?: '', $params['secure'] ?? false, $params['httponly'] ?? true);
}
session_destroy();

if (isset($_GET['reason']) && $_GET['reason'] === 'timeout') {
    header('Location: login.php?message=' . urlencode('Your session has expired due to inactivity. Please log in again.') . '&type=error');
} else {
    header('Location: login.php?message=' . urlencode('You have been logged out successfully.'));
}
exit;

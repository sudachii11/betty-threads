<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

if (!empty($_POST['cancel'])) {
    unset($_SESSION['pending_login_user'], $_SESSION['pending_login_remember']);
    header('Location: ../login.php');
    exit;
}

if (empty($_SESSION['pending_login_user'])) {
    header('Location: ../login.php');
    exit;
}

$user = $_SESSION['pending_login_user'];
$remember = $_SESSION['pending_login_remember'] ?? false;
$userType = strtolower(trim((string) ($user['user_type'] ?? '')));

unset($_SESSION['pending_login_user'], $_SESSION['pending_login_remember']);

session_regenerate_id(true);

login_user($user);
$_SESSION['cart'] ??= [];
$_SESSION['user_type'] = $userType;

$newToken = bin2hex(random_bytes(32));
try {
    $pdo->prepare("UPDATE users SET session_token = ? WHERE id = ?")->execute([$newToken, $user['id']]);
    $_SESSION['session_token'] = $newToken;
    
    // Log the forced login
    log_audit($pdo, $user['id'], 'LOGIN', 'User forced login', 'Terminated previous session');
} catch (\Throwable $e) {}

if ($remember) {
    $params = session_get_cookie_params();

    setcookie(session_name(), session_id(), [
        'expires' => time() + (86400 * 30),
        'path' => $params['path'] ?: '/',
        'domain' => $params['domain'] ?: '',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => $params['samesite'] ?? 'Lax',
    ]);
}

switch ($userType) {
    case 'admin':
        header('Location: ../dashboard.php');
        exit;
    case 'staff':
        header('Location: ../staff_dashboard.php');
        exit;
    case 'customer':
        header('Location: ../customer_dashboard.php');
        exit;
    default:
        header('Location: ../dashboard.php');
        exit;
}

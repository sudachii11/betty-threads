<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once '../config/database.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

$username = strtolower(trim($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$remember = isset($_POST['remember']);

if ($username === '' || $password === '') {
    header('Location: ../login.php?message=' . urlencode('Please enter your username/email and password.') . '&type=error');
    exit;
}

$user = fetch_one(
    $pdo,
    'SELECT * 
     FROM users 
     WHERE LOWER(TRIM(email)) = ?
        OR LOWER(TRIM(username)) = ?
     LIMIT 1',
    [$username, $username]
);

if (!$user) {
    header('Location: ../login.php?message=' . urlencode('User not found.') . '&type=error');
    exit;
}

if (!isset($user['password_hash']) || trim((string)$user['password_hash']) === '') {
    header('Location: ../login.php?message=' . urlencode('No password found for this account.') . '&type=error');
    exit;
}

$userType = strtolower(trim((string) ($user['user_type'] ?? '')));

if (isset($user['is_active']) && (int)$user['is_active'] === 0) {
    header('Location: ../login.php?message=' . urlencode('This account has been deactivated. Please contact an administrator.') . '&type=error');
    exit;
}

if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
    $remainingSeconds = strtotime($user['locked_until']) - time();
    $remainingMinutes = ceil($remainingSeconds / 60);
    header('Location: ../login.php?message=' . urlencode("Account locked due to too many failed attempts. Please try again in {$remainingMinutes} minute(s).") . '&type=error');
    exit;
}

if (!password_verify($password, $user['password_hash'])) {
    $failedAttempts = (int)($user['failed_login_attempts'] ?? 0) + 1;
    
    if ($failedAttempts >= 5) {
        $lockedUntil = date('Y-m-d H:i:s', time() + 300); // 5 minutes from now
        try {
            $stmt = $pdo->prepare('UPDATE users SET failed_login_attempts = ?, locked_until = ? WHERE id = ?');
            $stmt->execute([$failedAttempts, $lockedUntil, $user['id']]);
        } catch (\Throwable $e) {}
        header('Location: ../login.php?message=' . urlencode('Account locked due to 5 failed attempts. Please try again in 5 minutes.') . '&type=error');
    } else {
        try {
            $stmt = $pdo->prepare('UPDATE users SET failed_login_attempts = ? WHERE id = ?');
            $stmt->execute([$failedAttempts, $user['id']]);
        } catch (\Throwable $e) {}
        $remainingAttempts = 5 - $failedAttempts;
        header('Location: ../login.php?message=' . urlencode("Invalid password. {$remainingAttempts} attempt(s) remaining.") . '&type=error');
    }
    exit;
}

try {
    $stmt = $pdo->prepare('UPDATE users SET failed_login_attempts = 0, locked_until = NULL WHERE id = ?');
    $stmt->execute([$user['id']]);
} catch (\Throwable $e) {}

$storedToken = trim((string)($user['session_token'] ?? ''));
if ($storedToken !== '' && strlen($storedToken) >= 32 && empty($_POST['force_login'])) {
    $_SESSION['pending_login_user'] = $user;
    $_SESSION['pending_login_remember'] = $remember;
    header('Location: ../login.php?already_logged_in=1');
    exit;
} elseif ($storedToken !== '' && strlen($storedToken) < 32) {
    // Stale/invalid token — clear it silently so it doesn't block future logins
    try {
        $pdo->prepare("UPDATE users SET session_token = NULL WHERE id = ?")->execute([$user['id']]);
    } catch (\Throwable $e) {}
}

if (!empty($user['force_password_reset'])) {
    session_regenerate_id(true);
    $_SESSION['pending_force_reset'] = $user['id'];
    header('Location: ../force_reset_password.php');
    exit;
}

session_regenerate_id(true);

login_user($user);
$_SESSION['cart'] ??= [];
$_SESSION['user_type'] = $userType;

$newToken = bin2hex(random_bytes(32));
try {
    $pdo->prepare("UPDATE users SET session_token = ? WHERE id = ?")->execute([$newToken, $user['id']]);
    $_SESSION['session_token'] = $newToken;
    
    // Log the successful login
    log_audit($pdo, $user['id'], 'LOGIN', 'User logged in successfully', 'Standard login');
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

switch ($_SESSION['user_type']) {
    case 'admin':
        header('Location: ../dashboard.php');
        exit;

    case 'customer':
    header('Location: ../customer_dashboard.php');
    exit;

    case 'staff':
        header('Location: ../staff_dashboard.php');
        exit;

    default:
        session_unset();
        session_destroy();

        header('Location: ../login.php?message=' . urlencode('Unknown user role.') . '&type=error');
        exit;
}
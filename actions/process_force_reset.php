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

$pendingUserId = $_SESSION['pending_force_reset'] ?? null;
if (!$pendingUserId) {
    header('Location: ../login.php');
    exit;
}

$user = fetch_one($pdo, 'SELECT * FROM users WHERE id = ?', [$pendingUserId]);
if (!$user || empty($user['force_password_reset'])) {
    unset($_SESSION['pending_force_reset']);
    header('Location: ../login.php');
    exit;
}

$newPassword = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

$passwordValidation = validate_password($newPassword);
if ($passwordValidation !== true) {
    header('Location: ../force_reset_password.php?message=' . urlencode($passwordValidation) . '&type=error');
    exit;
}

if ($newPassword !== $confirmPassword) {
    header('Location: ../force_reset_password.php?message=' . urlencode('Passwords do not match.') . '&type=error');
    exit;
}

// Enforce password history: prevent reusing current temporary password or last 5 used passwords
$historyCheck = check_password_history($pdo, (int)$user['id'], $newPassword);
if ($historyCheck !== true) {
    header('Location: ../force_reset_password.php?message=' . urlencode($historyCheck) . '&type=error');
    exit;
}

// 1. Record current temporary password into history before changing it
if (!empty($user['password_hash'])) {
    record_password_history($pdo, (int)$user['id'], $user['password_hash']);
}

// Success - change password, clear force_password_reset flag, and generate new session token
$hashed = password_hash($newPassword, PASSWORD_DEFAULT);
$newToken = bin2hex(random_bytes(32));
$stmt = $pdo->prepare("UPDATE users SET password_hash = ?, force_password_reset = 0, session_token = ? WHERE id = ?");
$stmt->execute([$hashed, $newToken, $user['id']]);

// Log audit event
log_audit($pdo, (int)$user['id'], 'FORCE_PASSWORD_RESET', 'Staff reset temporary password successfully', 'First-time login force reset');

unset($_SESSION['pending_force_reset']);

session_regenerate_id(true);
$user['password_hash'] = $hashed;
$user['force_password_reset'] = 0;
$user['session_token'] = $newToken;
login_user($user);
$_SESSION['session_token'] = $newToken;
$_SESSION['cart'] ??= [];
$_SESSION['user_type'] = strtolower(trim((string) ($user['user_type'] ?? '')));

$redirect = '../dashboard.php';
if ($_SESSION['user_type'] === 'staff') {
    $redirect = '../staff_dashboard.php';
} elseif ($_SESSION['user_type'] === 'customer') {
    $redirect = '../customer_dashboard.php';
}

header('Location: ' . $redirect . '?message=' . urlencode('Password updated successfully. Welcome!') . '&type=success');
exit;

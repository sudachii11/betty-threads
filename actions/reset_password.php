<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../forgot_password.php');
    exit;
}

$account = trim($_POST['account'] ?? '');
$newPassword = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if ($account === '' || $newPassword === '' || $confirmPassword === '') {
    header('Location: ../forgot_password.php?message=' . urlencode('Please fill in all fields.') . '&type=error');
    exit;
}

if ($newPassword !== $confirmPassword) {
    header('Location: ../forgot_password.php?message=' . urlencode('Passwords do not match.') . '&type=error');
    exit;
}

$passwordValidation = validate_password($newPassword);
if ($passwordValidation !== true) {
    header('Location: ../forgot_password.php?message=' . urlencode($passwordValidation) . '&type=error');
    exit;
}

$lookup = strtolower($account);

$user = fetch_one(
    $pdo,
    "SELECT id, full_name, email, password_hash, is_active, user_type FROM users 
     WHERE LOWER(TRIM(email)) = ? 
        OR LOWER(TRIM(username)) = ? 
        OR LOWER(TRIM(full_name)) = ?
        OR LOWER(TRIM(first_name)) = ?
        OR LOWER(TRIM(last_name)) = ?
        OR TRIM(phone) = ?
     LIMIT 1",
    [$lookup, $lookup, $lookup, $lookup, $lookup, $account]
);

if (!$user) {
    header('Location: ../forgot_password.php?message=' . urlencode('Account not found.') . '&type=error');
    exit;
}

if (strtolower($user['user_type']) !== 'customer') {
    header('Location: ../forgot_password.php?message=' . urlencode('Staff must contact their admin to reset passwords.') . '&type=error');
    exit;
}

if (isset($user['is_active']) && (int)$user['is_active'] === 0) {
    header('Location: ../forgot_password.php?message=' . urlencode('This account has been deactivated. Please contact an administrator.') . '&type=error');
    exit;
}

// Check password history (current password + last 5 used passwords)
$historyCheck = check_password_history($pdo, (int)$user['id'], $newPassword);
if ($historyCheck !== true) {
    header('Location: ../forgot_password.php?message=' . urlencode($historyCheck) . '&type=error');
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$otp = sprintf('%06d', random_int(0, 999999));
$_SESSION['pending_forgot_password'] = [
    'user_id' => $user['id'],
    'full_name' => $user['full_name'] ?? 'Customer',
    'email' => $user['email'],
    'new_password' => $newPassword,
    'otp' => $otp,
    'otp_expires' => time() + 600, // 10 minutes
    'attempts' => 0
];

send_otp_email($user['email'], $otp, $user['full_name'] ?? 'Customer');

header('Location: ../verify_forgot_password_otp.php?message=' . urlencode('A 6-digit verification code has been sent to your registered email.') . '&type=success');
exit;
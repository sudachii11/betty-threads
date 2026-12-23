<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

$firstName = trim($_POST['first_name'] ?? '');
$lastName = trim($_POST['last_name'] ?? '');
$fullName = trim($firstName . ' ' . $lastName);
$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if ($firstName === '' || $lastName === '' || $username === '' || $email === '' || $password === '' || $confirmPassword === '') {
    header('Location: ../login.php?message=' . urlencode('Please fill in all fields.') . '&type=error');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../login.php?message=' . urlencode('Please enter a valid email address.') . '&type=error');
    exit;
}

if ($password !== $confirmPassword) {
    header('Location: ../login.php?message=' . urlencode('Passwords do not match.') . '&type=error');
    exit;
}

$passwordValidation = validate_password($password);
if ($passwordValidation !== true) {
    header('Location: ../login.php?message=' . urlencode($passwordValidation) . '&type=error');
    exit;
}

$existing = fetch_one(
    $pdo,
    "SELECT id FROM users WHERE LOWER(TRIM(email)) = LOWER(?) OR LOWER(TRIM(username)) = LOWER(?) LIMIT 1",
    [$email, $username]
);

if ($existing) {
    header('Location: ../login.php?message=' . urlencode('Email or username already exists.') . '&type=error');
    exit;
}

// Generate OTP and store pending user data in session
$otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$_SESSION['pending_user'] = [
    'full_name' => $fullName,
    'username' => $username,
    'email' => $email,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    'otp' => $otp,
    'otp_expires' => time() + 600 // 10 minutes
];

// Send OTP email (uses send_otp_email defined in includes/functions.php)
if (!send_otp_email($email, $otp, $fullName)) {
    header('Location: ../login.php?message=' . urlencode('Failed to send verification email.') . '&type=error');
    exit;
}

// Redirect to OTP verification page
header('Location: ../verify_otp.php');
exit;
?>
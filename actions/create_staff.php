<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user']) || (($_SESSION['user']['user_type'] ?? '') !== 'admin')) {
    header('Location: ../login.php?message=' . urlencode('Access denied.') . '&type=error');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../accounts.php');
    exit;
}

$returnPage = $_POST['return_page'] ?? '../accounts.php';

// ── Name Fields ──
$lastName   = ucwords(strtolower(trim($_POST['last_name'] ?? '')));
$firstName  = ucwords(strtolower(trim($_POST['first_name'] ?? '')));
$middleName = ucwords(strtolower(trim($_POST['middle_name'] ?? '')));
$fullName   = trim($firstName . ' ' . ($middleName ? $middleName . ' ' : '') . $lastName);

// ── Other fields ──
$userType = strtolower(trim($_POST['user_type'] ?? 'staff'));

// Restrict creating admin accounts to Lead Admin only
if ($userType === 'admin') {
    $creatorId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
    $creator = $creatorId > 0 ? fetch_one($pdo, "SELECT id, email, username, user_type, role FROM users WHERE id = ?", [$creatorId]) : null;
    if (!is_lead_admin($creator ?: ($_SESSION['user'] ?? null))) {
        header('Location: ../create_account.php?message=' . urlencode('Only the Lead Admin can create Admin accounts.') . '&type=error');
        exit;
    }
}
$role     = trim($_POST['role'] ?? ucfirst($userType));
$birthday = $_POST['birthday'] ?? '';
$birthday = ($birthday !== '') ? $birthday : null;
$address  = trim($_POST['address'] ?? '');

// ── Phone: strip spaces, prepend +63 ──
$rawPhone = trim($_POST['phone'] ?? '');
$phoneDigits = preg_replace('/\D/', '', $rawPhone);
$phone = '';
if ($phoneDigits !== '') {
    // Ensure 10 digits (9XX XXX XXXX without leading 0)
    if (strlen($phoneDigits) === 10) {
        $phone = '+63' . $phoneDigits;
    } elseif (strlen($phoneDigits) === 11 && $phoneDigits[0] === '0') {
        $phone = '+63' . substr($phoneDigits, 1);
    } else {
        header('Location: ../create_account.php?message=' . urlencode('Invalid phone number format.') . '&type=error');
        exit;
    }
}

// ── Validation ──
if ($lastName === '' || $firstName === '') {
    header('Location: ../create_account.php?message=' . urlencode('Last Name and First Name are required.') . '&type=error');
    exit;
}

$username = trim($_POST['username'] ?? '');

if ($username === '') {
    header('Location: ../create_account.php?message=' . urlencode('Username is required.') . '&type=error');
    exit;
}

// ── Generate Auto ID (System ID) ──
$prefix = ($userType === 'admin') ? 'BTA' : 'BTS';
$stmt = $pdo->prepare("SELECT system_id FROM users WHERE system_id LIKE ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$prefix . '%']);
$lastSystemId = $stmt->fetchColumn();

if ($lastSystemId) {
    $lastNum = (int) substr($lastSystemId, strlen($prefix));
    $newNum  = $lastNum + 1;
} else {
    $newNum = 1;
}
$systemId = $prefix . str_pad($newNum, 4, '0', STR_PAD_LEFT);

// ── Generate Email ──
$email = strtolower(trim($_POST['email'] ?? ''));
if ($email === '') {
    $email = null;
}

// ── Require email for admin accounts ──
if ($userType === 'admin' && $email === null) {
    header('Location: ../create_account.php?message=' . urlencode('Email is required for Admin accounts.') . '&type=error');
    exit;
}
if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../create_account.php?message=' . urlencode('Invalid email format.') . '&type=error');
    exit;
}
// ── Check uniqueness ──
if ($email !== null) {
    $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1");
    $checkStmt->execute([$email, $username]);
} else {
    $checkStmt = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    $checkStmt->execute([$username]);
}

if ($checkStmt->fetch()) {
    header('Location: ../create_account.php?message=' . urlencode('Username or Email already exists. Please try again.') . '&type=error');
    exit;
}

// ── Password Handling ──
$customPassword = trim($_POST['password'] ?? '');
if ($customPassword !== '') {
    $validation = validate_password($customPassword);
    if ($validation !== true) {
        header('Location: ../create_account.php?message=' . urlencode($validation) . '&type=error');
        exit;
    }
    $password = $customPassword;
} else {
    // ── Generate Strong Password ──
    $chars    = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%&*';
    $password = '';
    for ($i = 0; $i < 12; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    // Ensure at least 1 of each: uppercase, lowercase, digit, symbol
    $password[0] = 'ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 23)];
    $password[1] = 'abcdefghjkmnpqrstuvwxyz'[random_int(0, 22)];
    $password[2] = '23456789'[random_int(0, 7)];
    $password[3] = '!@#$%&*'[random_int(0, 6)];
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$backupEmail = strtolower(trim($_POST['backup_email'] ?? ''));
if ($backupEmail === '' || $userType !== 'admin') {
    $backupEmail = null;
} elseif (!filter_var($backupEmail, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../create_account.php?message=' . urlencode('Invalid backup email format.') . '&type=error');
    exit;
} elseif ($email !== null && strtolower($email) === strtolower($backupEmail)) {
    header('Location: ../create_account.php?message=' . urlencode('Backup email cannot match primary email.') . '&type=error');
    exit;
}

// ── Insert ──
$stmt = $pdo->prepare("
    INSERT INTO users (system_id, last_name, first_name, middle_name, full_name, username, email, backup_email, backup_email_verified, phone, address, birthday, password_hash, user_type, role, created_at, is_active, force_password_reset)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, NOW(), 1, 1)
");

$stmt->execute([
    $systemId, $lastName, $firstName, $middleName, $fullName,
    $username, $email, $backupEmail, $phone, $address, $birthday,
    $hashedPassword, $userType, $role
]);

$newUserId = (int)$pdo->lastInsertId();

if ($backupEmail !== null) {
    // Generate verification code and send email
    $otp = sprintf('%06d', random_int(100000, 999999));
    $expiresAt = date('Y-m-d H:i:s', time() + 900);

    $pdo->prepare("INSERT INTO backup_email_verifications (user_id, backup_email, otp_code, attempts, expires_at) VALUES (?, ?, ?, 0, ?)")
        ->execute([$newUserId, $backupEmail, $otp, $expiresAt]);

    send_backup_email_verification_otp($backupEmail, $otp, $fullName);
    log_audit($pdo, $newUserId, 'BACKUP_EMAIL_ASSIGNED', "Admin account #{$newUserId} created with backup email {$backupEmail} (verification pending).");
}

log_audit($pdo, (int)($_SESSION['user']['id'] ?? 1), 'ACCOUNT_CREATED', "Created new {$userType} account: {$username} (#{$systemId}).");

// ── Store credentials in session to show ONCE ──
$_SESSION['new_account_credentials'] = [
    'user_id'  => $newUserId,
    'name'     => $fullName,
    'username' => $username,
    'email'    => $email,
    'backup_email' => $backupEmail,
    'password' => $password,
    'is_reset' => false
];

header('Location: ../accounts.php');
exit;
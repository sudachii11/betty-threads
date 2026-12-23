<?php
/**
 * AJAX endpoint: Verify or resend backup-email OTP
 * Called from the inline modal in settings.php
 * Returns JSON { success: bool, message: string }
 */
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Must be logged-in admin
if (!is_logged_in() || strtolower($_SESSION['user']['user_type'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$userId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
$action = trim($_POST['action'] ?? 'verify');

// ─────────────────────────────────────────────────────────────────────────────
// RESEND
// ─────────────────────────────────────────────────────────────────────────────
if ($action === 'resend') {
    // Rate limit: once per 60 seconds
    $lastSent = $_SESSION['last_backup_otp_resend'] ?? 0;
    if (time() - $lastSent < 60) {
        $wait = 60 - (time() - $lastSent);
        echo json_encode(['success' => false, 'message' => "Please wait {$wait}s before requesting a new code."]);
        exit;
    }

    $user = fetch_one($pdo, 'SELECT * FROM users WHERE id = ?', [$userId]);
    if (!$user || empty($user['backup_email'])) {
        echo json_encode(['success' => false, 'message' => 'No backup email configured.']);
        exit;
    }

    if (!empty($user['backup_email_verified'])) {
        echo json_encode(['success' => false, 'message' => 'Backup email is already verified.']);
        exit;
    }

    $otp       = sprintf('%06d', random_int(100000, 999999));
    $expiresAt = date('Y-m-d H:i:s', time() + 900); // 15 mins

    $pdo->prepare("DELETE FROM backup_email_verifications WHERE user_id = ?")->execute([$userId]);
    $pdo->prepare("INSERT INTO backup_email_verifications (user_id, backup_email, otp_code, attempts, expires_at) VALUES (?, ?, ?, 0, ?)")
        ->execute([$userId, $user['backup_email'], $otp, $expiresAt]);

    send_backup_email_verification_otp($user['backup_email'], $otp, $user['full_name']);
    $_SESSION['last_backup_otp_resend'] = time();

    log_audit($pdo, $userId, 'BACKUP_EMAIL_OTP_RESENT', "Verification OTP resent to {$user['backup_email']}.");
    echo json_encode(['success' => true, 'message' => 'A new code has been sent.']);
    exit;
}

// ─────────────────────────────────────────────────────────────────────────────
// VERIFY
// ─────────────────────────────────────────────────────────────────────────────
$inputOtp = trim($_POST['otp'] ?? '');

if (!preg_match('/^\d{6}$/', $inputOtp)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid 6-digit code.']);
    exit;
}

$record = fetch_one($pdo,
    'SELECT * FROM backup_email_verifications WHERE user_id = ? ORDER BY id DESC LIMIT 1',
    [$userId]
);

if (!$record) {
    echo json_encode(['success' => false, 'message' => 'No active verification request. Please resend the code.']);
    exit;
}

if (strtotime($record['expires_at']) < time()) {
    echo json_encode(['success' => false, 'message' => 'This code has expired. Please click Resend Code.']);
    exit;
}

if ((int)$record['attempts'] >= 5) {
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please resend a new code.']);
    exit;
}

if ($inputOtp !== (string)$record['otp_code']) {
    $pdo->prepare("UPDATE backup_email_verifications SET attempts = attempts + 1 WHERE id = ?")
        ->execute([$record['id']]);
    $left = max(0, 4 - (int)$record['attempts']);
    log_audit($pdo, $userId, 'BACKUP_EMAIL_OTP_FAILED', "Failed OTP attempt for backup email verification.");
    echo json_encode(['success' => false, 'message' => "Incorrect code. {$left} attempt(s) remaining."]);
    exit;
}

// ✅ Correct OTP
$now = date('Y-m-d H:i:s');
$pdo->prepare("UPDATE users SET backup_email_verified = 1, backup_email_verified_at = ? WHERE id = ?")
    ->execute([$now, $userId]);
$pdo->prepare("DELETE FROM backup_email_verifications WHERE user_id = ?")
    ->execute([$userId]);

// Update session
$_SESSION['user']['backup_email_verified'] = 1;
unset($_SESSION['pending_backup_verification']);

log_audit($pdo, $userId, 'BACKUP_EMAIL_VERIFIED', "Administrator #{$userId} verified backup email: {$record['backup_email']}.");
log_activity($pdo, 'Backup Email Verified', "Admin backup email ({$record['backup_email']}) was successfully verified.", 'security');

echo json_encode(['success' => true, 'message' => 'Backup email verified successfully!']);

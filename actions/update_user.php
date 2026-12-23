<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

if (strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? '')) !== 'admin') {
    redirect_with_message('../accounts.php', 'Access denied. Admin only.', 'error');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_with_message('../accounts.php', 'Invalid request method.', 'error');
}

$id       = (int)($_POST['user_id'] ?? 0);
$lastName  = ucwords(strtolower(trim($_POST['last_name'] ?? '')));
$firstName = ucwords(strtolower(trim($_POST['first_name'] ?? '')));
$middleName = ucwords(strtolower(trim($_POST['middle_name'] ?? '')));
$name      = trim($firstName . ' ' . ($middleName ? $middleName . ' ' : '') . $lastName);
$username  = trim($_POST['username'] ?? '');
$email     = trim($_POST['email'] ?? '');
if ($email === '') {
    $email = null;
}
$type      = trim($_POST['user_type'] ?? '');
$role      = trim($_POST['role'] ?? '');

if (!$id || $lastName === '' || $firstName === '' || $username === '' || !in_array(strtolower($type), ['admin', 'staff'])) {
    redirect_with_message('accounts.php', 'Missing required fields.', 'error');
}

// Verify permission to edit target user
$targetUser = fetch_one($pdo, "SELECT id, user_type, role, email, backup_email, backup_email_verified FROM users WHERE id = ?", [$id]);
if (!$targetUser) {
    redirect_with_message('../accounts.php', 'Account not found.', 'error');
}

$currentUserId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
$currentUser = $currentUserId > 0 ? fetch_one($pdo, "SELECT id, email, username, user_type, role FROM users WHERE id = ?", [$currentUserId]) : null;
$isCurrentLeadCurator = is_lead_admin($currentUser ?: ($_SESSION['user'] ?? null));

$currentUserEmail = strtolower(trim($_SESSION['user']['email'] ?? ''));
$isTargetAdmin = (strtolower($targetUser['user_type'] ?? '') === 'admin');
$isSelf = ($currentUserId > 0 && (int)$targetUser['id'] === $currentUserId) || ($currentUserEmail !== '' && strtolower(trim($targetUser['email'] ?? '')) === $currentUserEmail);

if ($isTargetAdmin && !$isSelf && !$isCurrentLeadCurator) {
    redirect_with_message('../accounts.php', 'Only the Lead Admin can edit other admin accounts.', 'error');
}

// Only Lead Admin can promote an account to admin or change account type
if (strtolower($type) === 'admin' && strtolower($targetUser['user_type']) !== 'admin' && !$isCurrentLeadCurator) {
    redirect_with_message('../edit_account.php?id=' . $id, 'Only the Lead Admin can assign the Admin account type.', 'error');
}

$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$birthday = $_POST['birthday'] ?? '';
$birthday = ($birthday !== '') ? $birthday : null;

// Backup email handling for Admin accounts
$rawBackupEmail = trim($_POST['backup_email'] ?? '');
$newBackupEmail = ($rawBackupEmail !== '' && strtolower($type) === 'admin') ? strtolower($rawBackupEmail) : null;

if ($newBackupEmail !== null && !filter_var($newBackupEmail, FILTER_VALIDATE_EMAIL)) {
    redirect_with_message('../edit_account.php?id=' . $id, 'Invalid backup email format.', 'error');
}

if ($newBackupEmail !== null && $email !== null && strtolower($newBackupEmail) === strtolower($email)) {
    redirect_with_message('../edit_account.php?id=' . $id, 'Backup email cannot be identical to primary email.', 'error');
}

$oldBackupEmail = strtolower(trim($targetUser['backup_email'] ?? ''));
$backupChanged = ($newBackupEmail !== ($oldBackupEmail !== '' ? $oldBackupEmail : null));
$backupVerified = (int)($targetUser['backup_email_verified'] ?? 0);
$backupVerifiedAt = $targetUser['backup_email_verified_at'] ?? null;
$sendVerificationOtp = false;

if ($backupChanged) {
    if ($newBackupEmail === null) {
        $backupVerified = 0;
        $backupVerifiedAt = null;
        log_audit($pdo, $id, 'BACKUP_EMAIL_REMOVED', "Backup email removed for user #{$id} by admin #{$currentUserId}.");
    } else {
        $backupVerified = 0;
        $backupVerifiedAt = null;
        $sendVerificationOtp = true;
        log_audit($pdo, $id, 'BACKUP_EMAIL_UPDATED', "Backup email updated to {$newBackupEmail} for user #{$id} by admin #{$currentUserId}.");
    }
}

try {
    // Check for username/email conflict
    if ($email !== null) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?');
        $stmt->execute([$username, $email, $id]);
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
        $stmt->execute([$username, $id]);
    }
    if ($stmt->fetch()) {
        redirect_with_message('../edit_account.php?id=' . $id, 'Username or email is already taken.', 'error');
    }

    $stmt = $pdo->prepare('UPDATE users SET last_name = ?, first_name = ?, middle_name = ?, full_name = ?, username = ?, email = ?, backup_email = ?, backup_email_verified = ?, backup_email_verified_at = ?, phone = ?, address = ?, birthday = ?, user_type = ?, role = ? WHERE id = ?');
    $stmt->execute([$lastName, $firstName, $middleName, $name, $username, $email, $newBackupEmail, $backupVerified, $backupVerifiedAt, $phone, $address, $birthday, strtolower($type), $role, $id]);

    if ($sendVerificationOtp && $newBackupEmail !== null) {
        $otp = sprintf('%06d', random_int(100000, 999999));
        $expiresAt = date('Y-m-d H:i:s', time() + 900);
        $pdo->prepare("DELETE FROM backup_email_verifications WHERE user_id = ?")->execute([$id]);
        $pdo->prepare("INSERT INTO backup_email_verifications (user_id, backup_email, otp_code, attempts, expires_at) VALUES (?, ?, ?, 0, ?)")
            ->execute([$id, $newBackupEmail, $otp, $expiresAt]);

        send_backup_email_verification_otp($newBackupEmail, $otp, $name);
    }
    
    $newPassword = trim($_POST['new_password'] ?? '');
    if ($newPassword !== '') {
        $validation = validate_password($newPassword);
        if ($validation !== true) {
            redirect_with_message('../edit_account.php?id=' . $id, $validation, 'error');
        }
        $forceReset = isset($_POST['force_password_reset']) ? 1 : 0;
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $pwdStmt = $pdo->prepare('UPDATE users SET password_hash = ?, force_password_reset = ? WHERE id = ?');
        $pwdStmt->execute([$hashed, $forceReset, $id]);

        $_SESSION['new_account_credentials'] = [
            'user_id'  => $id,
            'name'     => $name,
            'username' => $username,
            'email'    => $email,
            'password' => $newPassword,
            'is_reset' => true
        ];
    }

    log_activity($pdo, 'Account Updated', "Admin updated user details for #$id ($username)" . ($newPassword !== '' ? ' including password' : '') . '.', 'admin');
    redirect_with_message('accounts.php', 'Account updated successfully.');
} catch (Exception $e) {
    redirect_with_message('accounts.php', 'Error updating account: ' . $e->getMessage(), 'error');
}

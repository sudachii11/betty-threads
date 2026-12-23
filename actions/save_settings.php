<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$user = current_user();
$userId = (int)($user['id'] ?? 1);
$isLeadAdmin = is_lead_admin($user);

// If not lead admin, active tab must be restricted to profile
if (!$isLeadAdmin && $activeTab !== 'profile') {
    $activeTab = 'profile';
}

$fullName = trim($_POST['full_name'] ?? 'Admin User');
$email = trim($_POST['email'] ?? 'curator@bettythreads.com');
$role = trim($_POST['role'] ?? 'Lead Curator');

$language = trim($_POST['language'] ?? 'English');
$timezone = trim($_POST['timezone'] ?? 'Asia/Manila');
$theme = strtolower(trim($_POST['theme'] ?? 'light'));
$newCategory = trim($_POST['new_category'] ?? '');
$activeTab = trim($_POST['active_tab'] ?? 'profile');

if (!in_array($theme, ['light', 'dark'], true)) {
    $theme = 'light';
}

$allowedLanguages = ['English', 'Filipino'];
if (!in_array($language, $allowedLanguages, true)) {
    $language = 'English';
}

$allowedTimezones = ['Asia/Manila', 'USA'];
if (!in_array($timezone, $allowedTimezones, true)) {
    $timezone = 'Asia/Manila';
}

if ($fullName === '') {
    redirect_with_message('settings.php', 'Full name is required.', 'error');
}

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect_with_message('settings.php', 'Please enter a valid email address.', 'error');
}

$allowedRoles = ['Lead Curator', 'Inventory Manager', 'Sales Associate'];
if (!in_array($role, $allowedRoles, true)) {
    $role = 'Lead Curator';
}

$avatarUrl = null;
$removeAvatar = isset($_POST['avatar_remove']) && $_POST['avatar_remove'] === '1';

if (!$removeAvatar && isset($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    if ($_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        redirect_with_message('settings.php', 'Failed to upload avatar.', 'error');
    }

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    $tmpName = $_FILES['avatar']['tmp_name'] ?? '';
    $fileInfo = @getimagesize($tmpName);
    $mimeType = $fileInfo['mime'] ?? '';

    if (!isset($allowedMimeTypes[$mimeType])) {
        redirect_with_message('settings.php', 'Only JPG and PNG files are allowed.', 'error');
    }

    if (($_FILES['avatar']['size'] ?? 0) > 10 * 1024 * 1024) {
        redirect_with_message('settings.php', 'Avatar must be 10MB or smaller.', 'error');
    }

    $uploadDir = '../uploads/avatars/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $extension = $allowedMimeTypes[$mimeType];
    $fileName = 'avatar_' . $userId . '_' . time() . '.' . $extension;
    $destination = $uploadDir . $fileName;

    if (!move_uploaded_file($tmpName, $destination)) {
        redirect_with_message('settings.php', 'Could not save the uploaded avatar.', 'error');
    }

    $avatarUrl = 'uploads/avatars/' . $fileName;
}

// Fetch existing user data
$existingUser = fetch_one($pdo, 'SELECT * FROM users WHERE id = ?', [$userId]);
$oldBackupEmail = strtolower(trim($existingUser['backup_email'] ?? ''));

$rawBackupEmail = trim($_POST['backup_email'] ?? '');
$newBackupEmail = ($rawBackupEmail !== '') ? strtolower($rawBackupEmail) : null;

if ($newBackupEmail !== null && !filter_var($newBackupEmail, FILTER_VALIDATE_EMAIL)) {
    redirect_with_message('settings.php?tab=' . urlencode($activeTab), 'Please provide a valid backup email address.', 'error');
}

// Ensure backup email is not the same as primary email
if ($newBackupEmail !== null && strtolower($email) === strtolower($newBackupEmail)) {
    redirect_with_message('settings.php?tab=' . urlencode($activeTab), 'Backup email cannot be the same as your primary account email.', 'error');
}

$backupEmailChanged = ($newBackupEmail !== ($oldBackupEmail !== '' ? $oldBackupEmail : null));
$backupEmailVerified = (int)($existingUser['backup_email_verified'] ?? 0);
$backupVerifiedAt = $existingUser['backup_email_verified_at'] ?? null;
$needsOtpVerification = false;

if ($backupEmailChanged) {
    if ($newBackupEmail === null) {
        $backupEmailVerified = 0;
        $backupVerifiedAt = null;
        log_audit($pdo, $userId, 'BACKUP_EMAIL_REMOVED', "Administrator #{$userId} removed their backup/recovery email.");
        log_activity($pdo, 'Backup Email Removed', "Admin removed their backup recovery email.", 'security');
    } else {
        $backupEmailVerified = 0; // Must be verified
        $backupVerifiedAt = null;
        $needsOtpVerification = true;
        log_audit($pdo, $userId, 'BACKUP_EMAIL_UPDATED', "Administrator #{$userId} set backup email to {$newBackupEmail} (pending verification).");
        log_activity($pdo, 'Backup Email Updated', "Admin updated backup email to {$newBackupEmail} (verification required).", 'security');
    }
}

if ($removeAvatar) {
    $pdo->prepare(
        'UPDATE users SET full_name = ?, email = ?, role = ?, backup_email = ?, backup_email_verified = ?, backup_email_verified_at = ?, avatar_url = NULL WHERE id = ?'
    )->execute([
        $fullName,
        $email,
        $role,
        $newBackupEmail,
        $backupEmailVerified,
        $backupVerifiedAt,
        $userId,
    ]);
} elseif ($avatarUrl !== null) {
    $pdo->prepare(
        'UPDATE users SET full_name = ?, email = ?, role = ?, backup_email = ?, backup_email_verified = ?, backup_email_verified_at = ?, avatar_url = ? WHERE id = ?'
    )->execute([
        $fullName,
        $email,
        $role,
        $newBackupEmail,
        $backupEmailVerified,
        $backupVerifiedAt,
        $avatarUrl,
        $userId,
    ]);
} else {
    $pdo->prepare(
        'UPDATE users SET full_name = ?, email = ?, role = ?, backup_email = ?, backup_email_verified = ?, backup_email_verified_at = ? WHERE id = ?'
    )->execute([
        $fullName,
        $email,
        $role,
        $newBackupEmail,
        $backupEmailVerified,
        $backupVerifiedAt,
        $userId,
    ]);
}

if ($needsOtpVerification && $newBackupEmail !== null) {
    // Generate secure 6-digit OTP
    $otp = sprintf('%06d', random_int(100000, 999999));
    $expiresAt = date('Y-m-d H:i:s', time() + 900); // 15 mins

    // Invalidate previous verification tokens for this user
    $pdo->prepare("DELETE FROM backup_email_verifications WHERE user_id = ?")->execute([$userId]);

    $insStmt = $pdo->prepare("INSERT INTO backup_email_verifications (user_id, backup_email, otp_code, attempts, expires_at) VALUES (?, ?, ?, 0, ?)");
    $insStmt->execute([$userId, $newBackupEmail, $otp, $expiresAt]);

    // Send verification email
    send_backup_email_verification_otp($newBackupEmail, $otp, $fullName);

    $_SESSION['pending_backup_verification'] = [
        'user_id' => $userId,
        'email' => $newBackupEmail,
        'sent_at' => time()
    ];
}


if ($isLeadAdmin) {
    $settings = [
        'timezone' => $timezone,
        'theme' => $theme,
        'language' => $language,
        'email_alerts' => isset($_POST['email_alerts']) ? '1' : '0',
        'stock_alerts' => isset($_POST['stock_alerts']) ? '1' : '0',
    ];

    if (isset($_POST['session_timeout_minutes'])) {
        $timeoutMins = (int)$_POST['session_timeout_minutes'];
        if ($timeoutMins < 1) $timeoutMins = 1;
        if ($timeoutMins > 1440) $timeoutMins = 1440;
        $settings['session_timeout_minutes'] = (string)$timeoutMins;
    }

    if (isset($_POST['admin_verification_password'])) {
        $adminVerifPass = trim($_POST['admin_verification_password']);
        if ($adminVerifPass !== '') {
            $settings['admin_verification_password'] = $adminVerifPass;
        }
    }

    // Business Profile Settings Processing
    $businessName = trim($_POST['business_name'] ?? '');
    $businessAddress = trim($_POST['business_address'] ?? '');
    $businessEmail = trim($_POST['business_email'] ?? '');
    $businessPhone = trim($_POST['business_phone'] ?? '');
    $businessDescription = trim($_POST['business_description'] ?? '');

    $businessLogoUrl = null;
    $removeBusinessLogo = isset($_POST['business_logo_remove']) && $_POST['business_logo_remove'] === '1';

    if (!$removeBusinessLogo && isset($_FILES['business_logo']) && ($_FILES['business_logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['business_logo']['error'] !== UPLOAD_ERR_OK) {
            redirect_with_message('settings.php?tab=business', 'Failed to upload business logo.', 'error');
        }

        $allowedMimeTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        $tmpName = $_FILES['business_logo']['tmp_name'] ?? '';
        $fileInfo = @getimagesize($tmpName);
        $mimeType = $fileInfo['mime'] ?? '';

        if (!isset($allowedMimeTypes[$mimeType])) {
            redirect_with_message('settings.php?tab=business', 'Only JPG, PNG, and WEBP files are allowed for business logo.', 'error');
        }

        if (($_FILES['business_logo']['size'] ?? 0) > 10 * 1024 * 1024) {
            redirect_with_message('settings.php?tab=business', 'Business logo must be 10MB or smaller.', 'error');
        }

        $uploadDir = '../uploads/business/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $extension = $allowedMimeTypes[$mimeType];
        $fileName = 'logo_' . time() . '.' . $extension;
        $destination = $uploadDir . $fileName;

        if (!move_uploaded_file($tmpName, $destination)) {
            redirect_with_message('settings.php?tab=business', 'Could not save uploaded business logo.', 'error');
        }

        $businessLogoUrl = 'uploads/business/' . $fileName;
    }

    if ($businessName !== '') $settings['business_name'] = $businessName;
    if ($businessAddress !== '') $settings['business_address'] = $businessAddress;
    if ($businessEmail !== '') $settings['business_email'] = $businessEmail;
    if ($businessPhone !== '') $settings['business_phone'] = $businessPhone;
    if ($businessDescription !== '') $settings['business_description'] = $businessDescription;
    if (isset($_POST['business_tin'])) $settings['business_tin'] = trim($_POST['business_tin']);
    if (isset($_POST['vat_registration_info'])) {
        $vatReg = trim($_POST['vat_registration_info']);
        $settings['vat_registration_info'] = ($vatReg !== '') ? $vatReg : 'VAT-Registered';
    }

    if ($removeBusinessLogo) {
        $settings['business_logo'] = 'assets/images/bettylogo.png';
    } elseif ($businessLogoUrl !== null) {
        $settings['business_logo'] = $businessLogoUrl;
    }

    // GCash QR Code Processing
    $gcashQrUrl = null;
    $removeGcashQr = isset($_POST['gcash_qr_remove']) && $_POST['gcash_qr_remove'] === '1';

    if (!$removeGcashQr && isset($_FILES['gcash_qr_image']) && ($_FILES['gcash_qr_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['gcash_qr_image']['error'] !== UPLOAD_ERR_OK) {
            redirect_with_message('settings.php?tab=business', 'Failed to upload GCash QR Code.', 'error');
        }

        $allowedMimeTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        $tmpName = $_FILES['gcash_qr_image']['tmp_name'] ?? '';
        $fileInfo = @getimagesize($tmpName);
        $mimeType = $fileInfo['mime'] ?? '';

        if (!isset($allowedMimeTypes[$mimeType])) {
            redirect_with_message('settings.php?tab=business', 'Only JPG, PNG, and WEBP files are allowed for GCash QR.', 'error');
        }

        if (($_FILES['gcash_qr_image']['size'] ?? 0) > 10 * 1024 * 1024) {
            redirect_with_message('settings.php?tab=business', 'GCash QR must be 10MB or smaller.', 'error');
        }

        $uploadDir = '../uploads/business/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $extension = $allowedMimeTypes[$mimeType];
        $fileName = 'gcash_qr_' . time() . '.' . $extension;
        $destination = $uploadDir . $fileName;

        if (!move_uploaded_file($tmpName, $destination)) {
            redirect_with_message('settings.php?tab=business', 'Could not save uploaded GCash QR.', 'error');
        }

        $gcashQrUrl = 'uploads/business/' . $fileName;
    }

    if ($removeGcashQr) {
        $settings['gcash_qr_image'] = 'assets/images/betty_QR.jpg';
    } elseif ($gcashQrUrl !== null) {
        $settings['gcash_qr_image'] = $gcashQrUrl;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO system_settings (setting_key, setting_value)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );

    foreach ($settings as $key => $value) {
        $stmt->execute([$key, $value]);
    }

    if ($newCategory !== '') {
        $newCategory = ucwords(strtolower(trim(preg_replace('/\s+/', ' ', $newCategory))));

        if ($newCategory !== '') {
            $checkStmt = $pdo->prepare('SELECT id FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1');
            $checkStmt->execute([$newCategory]);
            $existingCategory = $checkStmt->fetch();

            if (!$existingCategory) {
                $insertCategory = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
                $insertCategory->execute([$newCategory]);

                log_activity($pdo, 'Category Added', 'New category "' . $newCategory . '" was added in Settings.', 'category');
            } else {
                redirect_with_message('settings.php', 'category already exist', 'error');
            }
        }
    }

    $_SESSION['theme'] = $theme;
}
$_SESSION['user']['full_name'] = $fullName;
$_SESSION['user']['email'] = $email;
$_SESSION['user']['role'] = $role;
$_SESSION['user']['backup_email'] = $newBackupEmail;
$_SESSION['user']['backup_email_verified'] = $backupEmailVerified;

if ($removeAvatar) {
    $_SESSION['user']['avatar_url'] = null;
} elseif ($avatarUrl !== null) {
    $_SESSION['user']['avatar_url'] = $avatarUrl;
}

log_activity($pdo, 'Settings Updated', 'System preferences were updated.', 'settings');

if ($needsOtpVerification && $newBackupEmail !== null) {
    redirect_with_message('settings.php?tab=profile&verify_otp=1', 'A 6-digit verification code has been sent to ' . htmlspecialchars($newBackupEmail) . '. Enter it below to activate recovery.', 'success');
}

redirect_with_message('settings.php?tab=' . urlencode($activeTab), 'Settings updated successfully.');
?>
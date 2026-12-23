<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$userId = current_user()['id'] ?? 0;

$activeTab = trim($_POST['active_tab'] ?? 'profile');
if (!in_array($activeTab, ['profile', 'system', 'notifications'], true)) {
    $activeTab = 'profile';
}

$fullName = trim($_POST['full_name'] ?? 'staff User');
$email = trim($_POST['email'] ?? 'staff@bettythreads.com');
$role = trim($_POST['role'] ?? 'staff');

$language = trim($_POST['language'] ?? 'English');
$timezone = trim($_POST['timezone'] ?? 'Asia/Manila');
$theme = strtolower(trim($_POST['theme'] ?? 'light'));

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
    redirect_with_message('staff_settings.php?tab=' . urlencode($activeTab), 'Full name is required.', 'error');
}

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect_with_message('staff_settings.php?tab=' . urlencode($activeTab), 'Please enter a valid email address.', 'error');
}



$existingUser = fetch_one(
    $pdo,
    'SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1',
    [$email, $userId]
);

if ($existingUser) {
    redirect_with_message('staff_settings.php?tab=' . urlencode($activeTab), 'That email address is already used by another account.', 'error');
}

$allowedRoles = ['staff'];
if (!in_array($role, $allowedRoles, true)) {
    $role = 'staff';
}

$avatarUrl = null;
$removeAvatar = isset($_POST['avatar_remove']) && $_POST['avatar_remove'] === '1';

if (
    !$removeAvatar &&
    isset($_FILES['avatar']) &&
    ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
) {
    if ($_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        redirect_with_message('staff_settings.php?tab=' . urlencode($activeTab), 'Failed to upload avatar.', 'error');
    }

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    $tmpName = $_FILES['avatar']['tmp_name'] ?? '';
    $fileInfo = @getimagesize($tmpName);
    $mimeType = $fileInfo['mime'] ?? '';

    if (!isset($allowedMimeTypes[$mimeType])) {
        redirect_with_message('staff_settings.php?tab=' . urlencode($activeTab), 'Only JPG and PNG files are allowed.', 'error');
    }

    if (($_FILES['avatar']['size'] ?? 0) > 10 * 1024 * 1024) {
        redirect_with_message('staff_settings.php?tab=' . urlencode($activeTab), 'Avatar must be 10MB or smaller.', 'error');
    }

    $uploadDir = '../uploads/avatars/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $extension = $allowedMimeTypes[$mimeType];
    $fileName = 'avatar_' . $userId . '_' . time() . '.' . $extension;
    $destination = $uploadDir . $fileName;

    if (!move_uploaded_file($tmpName, $destination)) {
        redirect_with_message('staff_settings.php?tab=' . urlencode($activeTab), 'Could not save the uploaded avatar.', 'error');
    }

    $avatarUrl = 'uploads/avatars/' . $fileName;
}

try {
    if ($removeAvatar) {
        $pdo->prepare(
            'UPDATE users SET full_name = ?, email = ?, role = ?, avatar_url = NULL WHERE id = ?'
        )->execute([
            $fullName,
            $email,
            $role,
            $userId,
        ]);
    } elseif ($avatarUrl !== null) {
        $pdo->prepare(
            'UPDATE users SET full_name = ?, email = ?, role = ?, avatar_url = ? WHERE id = ?'
        )->execute([
            $fullName,
            $email,
            $role,
            $avatarUrl,
            $userId,
        ]);
    } else {
        $pdo->prepare(
            'UPDATE users SET full_name = ?, email = ?, role = ? WHERE id = ?'
        )->execute([
            $fullName,
            $email,
            $role,
            $userId,
        ]);
    }
} catch (PDOException $e) {
    redirect_with_message('staff_settings.php?tab=' . urlencode($activeTab), 'Unable to save settings.', 'error');
}

$settings = [
    'timezone' => $timezone,
    'theme' => $theme,
    'language' => $language,
    'email_alerts' => isset($_POST['email_alerts']) ? '1' : '0',
    'stock_alerts' => isset($_POST['stock_alerts']) ? '1' : '0',
];

$stmt = $pdo->prepare(
    'INSERT INTO system_settings (setting_key, setting_value)
     VALUES (?, ?)
     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
);

foreach ($settings as $key => $value) {
    $stmt->execute([$key, $value]);
}

$_SESSION['theme'] = $theme;
$_SESSION['user']['full_name'] = $fullName;
$_SESSION['user']['email'] = $email;
$_SESSION['user']['role'] = $role;

if ($removeAvatar) {
    $_SESSION['user']['avatar_url'] = null;
} elseif ($avatarUrl !== null) {
    $_SESSION['user']['avatar_url'] = $avatarUrl;
}

log_activity($pdo, 'Settings Updated', 'System preferences were updated.', 'settings');
redirect_with_message('staff_settings.php?tab=' . urlencode($activeTab), 'Settings updated successfully.');
?>
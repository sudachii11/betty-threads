<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$user = current_user();
$userId = (int)($user['id'] ?? 0);

if (($user['user_type'] ?? '') !== 'customer') {
    header('Location: ../login.php?message=' . urlencode('Access denied. Customer only.') . '&type=error&type_tab=customer');
    exit;
}

function upload_customer_avatar(array $file): ?string
{
    if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Failed to upload avatar.');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($ext, $allowedExt, true)) {
        throw new RuntimeException('Invalid image format. Please upload JPG, PNG, or WEBP.');
    }

    $dir = '../uploads/avatars';

    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $filename = 'customer_' . $GLOBALS['userId'] . '_' . time() . '.' . $ext;
    $target = $dir . '/' . $filename;

    $tmp = $file['tmp_name'] ?? '';
    if (!move_uploaded_file($tmp, $target)) {
        throw new RuntimeException('Could not save avatar file.');
    }

    return 'uploads/avatars/' . $filename;
}

try {
    // SAVE PROFILE
    if (isset($_POST['save_profile'])) {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($fullName === '') {
            redirect_with_message('customer_settings.php', 'Full name is required.', 'error');
        }

        $avatarUrl = null;
        if (isset($_FILES['avatar'])) {
            $avatarUrl = upload_customer_avatar($_FILES['avatar']);
        }

        if ($avatarUrl) {
            $stmt = $pdo->prepare("
                UPDATE users
                SET full_name = ?, phone = ?, avatar_url = ?
                WHERE id = ?
            ");
            $stmt->execute([$fullName, $phone, $avatarUrl, $userId]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE users
                SET full_name = ?, phone = ?
                WHERE id = ?
            ");
            $stmt->execute([$fullName, $phone, $userId]);
        }

        $_SESSION['user']['full_name'] = $fullName;
        $_SESSION['user']['phone'] = $phone;

        if ($avatarUrl) {
            $_SESSION['user']['avatar_url'] = $avatarUrl;
        }

        redirect_with_message('customer_settings.php', 'Profile updated successfully.');
    }

    // CHANGE PASSWORD
    if (isset($_POST['change_password'])) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($newPassword !== $confirmPassword) {
            redirect_with_message('customer_settings.php', 'New passwords do not match.', 'error');
        }

        $passwordValidation = validate_password($newPassword);
        if ($passwordValidation !== true) {
            redirect_with_message('customer_settings.php', $passwordValidation, 'error');
        }

        $account = fetch_one($pdo, "SELECT password_hash, email FROM users WHERE id = ? LIMIT 1", [$userId]);
        $isGoogleUser = !empty($_SESSION['google_auth']);

        // For Google users, skip current-password check (they never had one).
        // For regular users, verify current password.
        if (!$isGoogleUser) {
            if (!$account || !password_verify($currentPassword, $account['password_hash'] ?? '')) {
                redirect_with_message('customer_settings.php', 'Current password is incorrect.', 'error');
            }
        }

        $otp = sprintf('%06d', random_int(0, 999999));
        $_SESSION['pending_settings_action'] = [
            'type' => 'change_password',
            'new_password' => $newPassword,
            'otp' => $otp,
            'otp_expires' => time() + 600,
            'email' => $account['email']
        ];

        send_otp_email($account['email'], $otp);

        header('Location: ../verify_settings_otp.php?message=' . urlencode('An OTP has been sent to your email.') . '&type=success');
        exit;
    }
    
    // CHANGE EMAIL
    if (isset($_POST['change_email'])) {
        $newEmail = strtolower(trim($_POST['new_email'] ?? ''));
        $currentPassword = $_POST['current_password'] ?? '';

        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            redirect_with_message('customer_settings.php', 'Invalid email format.', 'error');
        }

        if ($newEmail === strtolower($user['email'])) {
            redirect_with_message('customer_settings.php', 'This is already your email address.', 'error');
        }

        // Check if new email is taken
        $emailExists = fetch_one($pdo, "SELECT id FROM users WHERE email = ? AND id != ?", [$newEmail, $userId]);
        if ($emailExists) {
            redirect_with_message('customer_settings.php', 'This email is already in use by another account.', 'error');
        }

        $account = fetch_one($pdo, "SELECT password_hash, email FROM users WHERE id = ? LIMIT 1", [$userId]);
        $isGoogleUser = !empty($_SESSION['google_auth']);

        // Verify password
        if (!$isGoogleUser) {
            if (!$account || !password_verify($currentPassword, $account['password_hash'] ?? '')) {
                redirect_with_message('customer_settings.php', 'Current password is incorrect.', 'error');
            }
        }

        $otp = sprintf('%06d', random_int(0, 999999));
        $_SESSION['pending_settings_action'] = [
            'type' => 'change_email',
            'new_email' => $newEmail,
            'otp' => $otp,
            'otp_expires' => time() + 600,
            'email' => $newEmail, 
            'old_email' => $account['email']
        ];

        send_otp_email($newEmail, $otp);

        header('Location: ../verify_settings_otp.php?message=' . urlencode('An OTP has been sent to your new email.') . '&type=success');
        exit;
    }

    // SAVE NOTIFICATIONS
    if (isset($_POST['save_notifications'])) {
        $emailNotifications = (int)($_POST['email_notifications'] ?? 0);
        $orderNotifications = (int)($_POST['order_notifications'] ?? 0);
        $promoNotifications = (int)($_POST['promo_notifications'] ?? 0);

        $stmt = $pdo->prepare("
            UPDATE users
            SET order_notifications = ?
            WHERE id = ?
        ");
        $stmt->execute([$orderNotifications, $userId]);

        redirect_with_message('customer_settings.php', 'Notification settings saved.');
    }

    // SAVE THEME
    if (isset($_POST['save_theme'])) {
        $theme = strtolower(trim($_POST['theme'] ?? 'light'));
        if (!in_array($theme, ['light', 'dark'], true)) {
            $theme = 'light';
        }

        $_SESSION['theme'] = $theme;

        redirect_with_message('customer_settings.php', 'Theme updated successfully.');
    }

    // SAVE ADDRESS
    if (isset($_POST['save_address'])) {
        $addressId = (int)($_POST['address_id'] ?? 0);
        $returnTo = trim($_POST['return_to'] ?? '');
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $province = trim($_POST['province'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $barangay = trim($_POST['barangay'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $postalCode = trim($_POST['postal_code'] ?? '');
        $latitude = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float)$_POST['latitude'] : null;
        $longitude = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float)$_POST['longitude'] : null;
        $pinLocation = trim($_POST['pin_location'] ?? '');
        $isDefault = (int)($_POST['is_default'] ?? 0);

        if ($firstName === '' || $lastName === '' || $phone === '' || $address === '' || $province === '' || $city === '' || $barangay === '') {
            $errRedirect = $returnTo === 'checkout' ? 'customer_settings.php?return=checkout&add_address=1' : 'customer_settings.php';
            redirect_with_message($errRedirect, 'Please fill in all required address fields.', 'error');
        }

        // Validate Philippine mobile number (starts with 09, exactly 11 digits, numeric only)
        if (!preg_match('/^09\d{9}$/', $phone)) {
            $errRedirect = $returnTo === 'checkout' ? 'customer_settings.php?return=checkout&add_address=1' : 'customer_settings.php';
            redirect_with_message($errRedirect, 'Please enter a valid Philippine mobile number starting with 09 (11 digits).', 'error');
        }

        // Validate postal code: exactly 4 numeric digits
        if (!preg_match('/^\d{4}$/', $postalCode)) {
            $errRedirect = $returnTo === 'checkout' ? 'customer_settings.php?return=checkout&add_address=1' : 'customer_settings.php';
            redirect_with_message($errRedirect, 'Postal code must be exactly 4 digits.', 'error');
        }

        if ($isDefault) {
            $stmt = $pdo->prepare("UPDATE customer_addresses SET is_default = 0 WHERE customer_id = ?");
            $stmt->execute([$userId]);
        }

        if ($addressId > 0) {
            $stmt = $pdo->prepare("
                UPDATE customer_addresses
                SET first_name = ?, last_name = ?, phone = ?, address = ?, province = ?, city = ?, barangay = ?, postal_code = ?, latitude = ?, longitude = ?, pin_location = ?, is_default = ?
                WHERE id = ? AND customer_id = ?
            ");
            $stmt->execute([$firstName, $lastName, $phone, $address, $province, $city, $barangay, $postalCode, $latitude, $longitude, $pinLocation, $isDefault, $addressId, $userId]);
            $msg = 'Address updated successfully.';
            $savedId = $addressId;
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO customer_addresses (customer_id, first_name, last_name, phone, address, province, city, barangay, postal_code, latitude, longitude, pin_location, is_default)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $firstName, $lastName, $phone, $address, $province, $city, $barangay, $postalCode, $latitude, $longitude, $pinLocation, $isDefault]);
            $savedId = (int)$pdo->lastInsertId();
            $msg = 'Address added successfully.';
        }

        if ($returnTo === 'checkout') {
            redirect_with_message('customer_cart.php?reopen_checkout=1&select_address=' . $savedId, $msg);
        }

        redirect_with_message('customer_settings.php', $msg);
    }

    // SET DEFAULT ADDRESS
    if (isset($_POST['set_default_address'])) {
        $addressId = (int)($_POST['address_id'] ?? 0);
        $returnTo = trim($_POST['return_to'] ?? '');
        if ($addressId > 0) {
            $stmt = $pdo->prepare("UPDATE customer_addresses SET is_default = 0 WHERE customer_id = ?");
            $stmt->execute([$userId]);

            $stmt = $pdo->prepare("UPDATE customer_addresses SET is_default = 1 WHERE id = ? AND customer_id = ?");
            $stmt->execute([$addressId, $userId]);

            $redirectPage = $returnTo === 'checkout' ? 'customer_settings.php?return=checkout' : 'customer_settings.php';
            redirect_with_message($redirectPage, 'Default address updated.');
        }
    }

    // DELETE ADDRESS
    if (isset($_POST['delete_address'])) {
        $addressId = (int)($_POST['address_id'] ?? 0);
        $returnTo = trim($_POST['return_to'] ?? '');
        if ($addressId > 0) {
            $stmt = $pdo->prepare("DELETE FROM customer_addresses WHERE id = ? AND customer_id = ?");
            $stmt->execute([$addressId, $userId]);
            $redirectPage = $returnTo === 'checkout' ? 'customer_settings.php?return=checkout' : 'customer_settings.php';
            redirect_with_message($redirectPage, 'Address deleted successfully.');
        }
    }

    // DELETE ACCOUNT
    if (isset($_POST['delete_account'])) {
        $deletePassword = $_POST['delete_password'] ?? '';

        $account = fetch_one($pdo, "SELECT password_hash, email FROM users WHERE id = ? LIMIT 1", [$userId]);
        $isGoogleUser = !empty($_SESSION['google_auth']);

        // For Google users, skip password check.
        if (!$isGoogleUser) {
            if (!$account || !password_verify($deletePassword, $account['password_hash'] ?? '')) {
                redirect_with_message('customer_settings.php', 'Incorrect password. Account not deleted.', 'error');
            }
        }

        $otp = sprintf('%06d', random_int(0, 999999));
        $_SESSION['pending_settings_action'] = [
            'type' => 'delete_account',
            'otp' => $otp,
            'otp_expires' => time() + 600,
            'email' => $account['email']
        ];

        send_otp_email($account['email'], $otp);

        header('Location: ../verify_settings_otp.php?message=' . urlencode('An OTP has been sent to your email to confirm deletion.') . '&type=success');
        exit;
    }

    redirect_with_message('customer_settings.php', 'No changes were submitted.', 'error');

} catch (Throwable $e) {
    redirect_with_message('customer_settings.php', 'Error: ' . $e->getMessage(), 'error');
}
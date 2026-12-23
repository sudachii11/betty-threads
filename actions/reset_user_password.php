<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

$isAjax = isset($_POST['ajax']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

function respond($isAjax, $success, $message, $extra = []) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
        exit;
    }
    redirect_with_message('accounts.php', $message, $success ? 'success' : 'error');
}

if (strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? '')) !== 'admin') {
    respond($isAjax, false, 'Access denied. Admin only.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond($isAjax, false, 'Invalid request method.');
}

$id = (int)($_POST['user_id'] ?? 0);
$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$customPassword = trim($_POST['password'] ?? '');
$forceReset = isset($_POST['force_reset']) ? (int)$_POST['force_reset'] : 1;

try {
    $user = null;
    if ($id > 0) {
        $userStmt = $pdo->prepare("SELECT id, email, full_name, username, user_type FROM users WHERE id = ?");
        $userStmt->execute([$id]);
        $user = $userStmt->fetch();
    } elseif ($username !== '') {
        $userStmt = $pdo->prepare("SELECT id, email, full_name, username, user_type FROM users WHERE username = ?");
        $userStmt->execute([$username]);
        $user = $userStmt->fetch();
    } elseif ($email !== '') {
        $userStmt = $pdo->prepare("SELECT id, email, full_name, username, user_type FROM users WHERE email = ?");
        $userStmt->execute([$email]);
        $user = $userStmt->fetch();
    }

    if (!$user) {
        respond($isAjax, false, 'User account not found.');
    }

    $id = (int)$user['id'];

    // Permission checks:
    // - Regular admin can only reset password for staff or their own account.
    // - Lead Curator can reset password for staff and other admins.
    $currentAdminId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
    $currentAdminUser = $currentAdminId > 0 ? fetch_one($pdo, "SELECT id, email, username, user_type, role FROM users WHERE id = ?", [$currentAdminId]) : null;
    $isCurrentLeadCurator = is_lead_admin($currentAdminUser ?: ($_SESSION['user'] ?? null));

    $currentAdminEmail = strtolower(trim($_SESSION['user']['email'] ?? ''));
    $isSelf = ($currentAdminId > 0 && $id === $currentAdminId) || ($currentAdminEmail !== '' && strtolower(trim($user['email'] ?? '')) === $currentAdminEmail);

    $targetUserType = strtolower(trim($user['user_type'] ?? ''));
    $isTargetAdmin = ($targetUserType === 'admin');

    if ($isTargetAdmin && !$isSelf && !$isCurrentLeadCurator) {
        respond($isAjax, false, 'Only the Lead Admin can reset passwords for other administrator accounts.');
    }

    if ($customPassword !== '') {
        $validation = validate_password($customPassword);
        if ($validation !== true) {
            respond($isAjax, false, $validation);
        }
        $password = $customPassword;
    } else {
        // Generate Strong Temporary Password
        $chars    = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%&*';
        $password = '';
        for ($i = 0; $i < 12; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }
        // Ensure at least 1 of each required character type
        $password[0] = 'ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 23)];
        $password[1] = 'abcdefghjkmnpqrstuvwxyz'[random_int(0, 22)];
        $password[2] = '23456789'[random_int(0, 7)];
        $password[3] = '!@#$%&*'[random_int(0, 6)];
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare('UPDATE users SET password_hash = ?, force_password_reset = ? WHERE id = ?');
    $stmt->execute([$hashed, $forceReset, $id]);

    log_activity($pdo, 'Password Reset', "Admin updated password for user #$id ({$user['username']}).", 'admin');
    
    // Store credentials in session to show ONCE
    $_SESSION['new_account_credentials'] = [
        'user_id'  => $id,
        'name'     => $user['full_name'],
        'username' => $user['username'],
        'email'    => $user['email'],
        'password' => $password,
        'is_reset' => true
    ];

    respond($isAjax, true, 'Password reset successfully.', [
        'user_id'  => $id,
        'username' => $user['username'],
        'email'    => $user['email'],
        'password' => $password
    ]);
} catch (Exception $e) {
    respond($isAjax, false, 'Error resetting password: ' . $e->getMessage());
}

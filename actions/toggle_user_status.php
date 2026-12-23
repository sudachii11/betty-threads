<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

if (strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? '')) !== 'admin') {
    redirect_with_message('accounts.php', 'Access denied. Admin only.', 'error');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_with_message('accounts.php', 'Invalid request method.', 'error');
}

$id = (int)($_POST['user_id'] ?? 0);
$newStatus = (int)($_POST['new_status'] ?? 0);

if (!$id) {
    redirect_with_message('accounts.php', 'Invalid user ID.', 'error');
}

if ($id === (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0)) {
    redirect_with_message('accounts.php', 'You cannot deactivate your own account.', 'error');
}

// Extra protection: Never allow deactivation of the primary admin
if ($id === 1 && $newStatus === 0) {
    redirect_with_message('accounts.php', 'The primary administrator account cannot be deactivated.', 'error');
}

// Fetch target user to check user_type
$targetUser = fetch_one($pdo, "SELECT id, email, user_type, role FROM users WHERE id = ?", [$id]);
if (!$targetUser) {
    redirect_with_message('accounts.php', 'User account not found.', 'error');
}

$isTargetAdmin = (strtolower($targetUser['user_type'] ?? '') === 'admin');

if ($isTargetAdmin) {
    $currentAdminId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
    $currentAdminUser = $currentAdminId > 0 ? fetch_one($pdo, "SELECT id, email, username, user_type, role FROM users WHERE id = ?", [$currentAdminId]) : null;
    $isCurrentLeadCurator = is_lead_admin($currentAdminUser ?: ($_SESSION['user'] ?? null));

    if (!$isCurrentLeadCurator) {
        redirect_with_message('accounts.php', 'Only the Lead Admin can activate or deactivate other administrator accounts.', 'error');
    }
}

try {
    $stmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
    $stmt->execute([$newStatus, $id]);
    
    $statusText = $newStatus === 1 ? 'activated' : 'deactivated';
    log_activity($pdo, 'Account Status Changed', "Admin $statusText user account #$id.", 'admin');
    
    $redirect = $_POST['redirect_to'] ?? 'accounts.php';
    // Let's also strip ../ if it comes from the form
    $redirect = str_replace('../', '', $redirect);
    $parsedPath = parse_url($redirect, PHP_URL_PATH) ?? '';
    if (!in_array($redirect, ['accounts.php', 'archived.php', 'archived_accounts.php'], true) && !in_array($parsedPath, ['accounts.php', 'archived.php', 'archived_accounts.php'], true)) {
        $redirect = 'accounts.php';
    }
    
    redirect_with_message($redirect, 'Account has been ' . $statusText . '.');
} catch (Exception $e) {
    redirect_with_message('accounts.php', 'Error updating status: ' . $e->getMessage(), 'error');
}

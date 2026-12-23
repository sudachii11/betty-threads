<?php
// JSON header MUST come first — before any redirect or output
// so that even error cases always return valid JSON to the AJAX caller.
ob_start();

require_once '../config/database.php';
require_once '../includes/functions.php';

// Discard any accidental output (notices, warnings, etc.)
ob_end_clean();

header('Content-Type: application/json');

try {
    // Manual login check — never redirect, always return JSON
    if (!is_logged_in()) {
        echo json_encode(['success' => false, 'message' => 'Session expired. Please log in again.']);
        exit;
    }

    // Only staff need this verification gate
    $userType = strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? ''));
    if ($userType !== 'staff') {
        echo json_encode(['success' => false, 'message' => 'Access denied. Staff only.']);
        exit;
    }

    $password = trim($_POST['password'] ?? '');
    $action   = trim($_POST['action']   ?? '');

    // Map action → session flag to grant
    $allowedActions = [
        'bulk_restock' => 'staff_bulk_restock_verified',
        'add_item'     => 'staff_add_item_verified',
    ];

    // Grace period: 20 minutes (in seconds)
    define('STAFF_VERIFY_GRACE', 20 * 60);

    if (!isset($allowedActions[$action])) {
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
        exit;
    }

    if ($password === '') {
        echo json_encode(['success' => false, 'message' => 'Please enter the admin password.']);
        exit;
    }

    // 1. Check custom verification password configured in System Settings
    $configVerifRow = fetch_one($pdo, "SELECT setting_value FROM system_settings WHERE setting_key = 'admin_verification_password' LIMIT 1");
    $configuredPassword = trim($configVerifRow['setting_value'] ?? '');

    $valid = false;
    if ($configuredPassword !== '' && hash_equals($configuredPassword, $password)) {
        $valid = true;
    }

    // 2. If not matched, verify against any admin user accounts
    if (!$valid) {
        $admins = fetch_all($pdo, "
            SELECT password_hash FROM users
            WHERE LOWER(user_type) = 'admin'
        ");

        foreach ($admins as $admin) {
            if (!empty($admin['password_hash']) && password_verify($password, $admin['password_hash'])) {
                $valid = true;
                break;
            }
        }
    }

    // 3. Fallback: default key if no custom setting exists
    if (!$valid && ($configuredPassword === '' || $configuredPassword === 'bettyadmin123') && $password === 'bettyadmin123') {
        $valid = true;
    }

    if ($valid) {
        $flagKey = $allowedActions[$action];
        $_SESSION[$flagKey]                   = true;
        $_SESSION[$flagKey . '_at']           = time();   // record grant time
        echo json_encode(['success' => true, 'grace_seconds' => STAFF_VERIFY_GRACE]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid Admin Password. Access Denied.']);
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}

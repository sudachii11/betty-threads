<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

// Restrict editing permissions to Lead Admin only
$user = current_user();
$currentAdminId = (int)($user['id'] ?? 0);

if (!$user || !is_lead_admin($user)) {
    redirect_with_message('settings.php?tab=terms', 'Access denied. Only the Lead Admin can modify Terms & Conditions.', 'error');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_with_message('settings.php?tab=terms', 'Invalid request method.', 'error');
}

$content = $_POST['terms_content'] ?? '';
$content = trim($content);

if (empty($content) || $content === '<p><br></p>') {
    redirect_with_message('settings.php?tab=terms', 'Terms & Conditions content cannot be empty.', 'error');
}

try {
    // Check if record exists
    $existing = fetch_one($pdo, 'SELECT id FROM terms_and_conditions ORDER BY id ASC LIMIT 1');

    if ($existing) {
        $stmt = $pdo->prepare('UPDATE terms_and_conditions SET content = ?, updated_by = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$content, $currentAdminId, $existing['id']]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO terms_and_conditions (content, is_published, updated_by, updated_at) VALUES (?, 1, ?, NOW())');
        $stmt->execute([$content, $currentAdminId]);
    }

    log_activity($pdo, 'Terms Updated', 'Lead Admin updated the system Terms & Conditions.', 'gavel');

    redirect_with_message('settings.php?tab=terms', 'Terms & Conditions updated successfully.', 'success');
} catch (Exception $e) {
    redirect_with_message('settings.php?tab=terms', 'Failed to save Terms & Conditions: ' . $e->getMessage(), 'error');
}

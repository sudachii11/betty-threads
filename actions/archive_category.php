<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_GET['ajax']) && $_GET['ajax'] === '1') || (isset($_POST['ajax']) && $_POST['ajax'] === '1');

if ($isAjax) {
    header('Content-Type: application/json');
}

require_action_login();

$user = current_user();
if (!$user || !is_lead_admin($user)) {
    if ($isAjax) { echo json_encode(['success' => false, 'message' => 'Access denied: Only the Lead Admin can archive categories.']); exit; }
    redirect_with_message('settings.php', 'Access denied: Only the Lead Admin can archive categories.', 'error');
}

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if (!$id) {
    if ($isAjax) { echo json_encode(['success' => false, 'message' => 'Invalid category.']); exit; }
    redirect_with_message('settings.php', 'Invalid category.', 'error');
}

$category = fetch_one($pdo, 'SELECT * FROM categories WHERE id = ?', [$id]);
if (!$category) {
    if ($isAjax) { echo json_encode(['success' => false, 'message' => 'Category not found.']); exit; }
    redirect_with_message('settings.php', 'Category not found.', 'error');
}

$pdo->beginTransaction();
try {
    $pdo->prepare('UPDATE categories SET is_archived = 1 WHERE id = ?')->execute([$id]);
    $pdo->prepare("UPDATE products SET is_archived = 1, archive_reason = 'Category Archived', archived_at = NOW() WHERE LOWER(category) = LOWER(?) AND is_archived = 0")->execute([$category['name']]);

    log_activity($pdo, 'Category Archived', 'Category "' . $category['name'] . '" was archived, hiding its products.', 'folder');

    $pdo->commit();

    if ($isAjax) { echo json_encode(['success' => true]); exit; }
    redirect_with_message('settings.php', 'Category archived successfully. All active products inside it have been archived.');
} catch (Exception $e) {
    $pdo->rollBack();
    if ($isAjax) { echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']); exit; }
    redirect_with_message('settings.php', 'An error occurred while archiving the category.', 'error');
}

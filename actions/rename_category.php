<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_POST['ajax']) && $_POST['ajax'] === '1');

if ($isAjax) {
    header('Content-Type: application/json');
}

require_action_login();

$user = current_user();
if (!$user || !is_lead_admin($user)) {
    if ($isAjax) { echo json_encode(['success' => false, 'message' => 'Access denied: Only the Lead Admin can modify categories.']); exit; }
    redirect_with_message('settings.php?tab=categories', 'Access denied: Only the Lead Admin can modify categories.', 'error');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) { echo json_encode(['success' => false, 'message' => 'Invalid request.']); exit; }
    redirect_with_message('settings.php?tab=categories', 'Invalid request.', 'error');
}

$id      = (int)($_POST['id'] ?? 0);
$newName = trim($_POST['new_name'] ?? '');

if (!$id || $newName === '') {
    if ($isAjax) { echo json_encode(['success' => false, 'message' => 'Category name cannot be empty.']); exit; }
    redirect_with_message('settings.php?tab=categories', 'Category name cannot be empty.', 'error');
}

if (strlen($newName) > 100) {
    if ($isAjax) { echo json_encode(['success' => false, 'message' => 'Category name is too long (max 100 characters).']); exit; }
    redirect_with_message('settings.php?tab=categories', 'Category name is too long (max 100 characters).', 'error');
}

$category = fetch_one($pdo, 'SELECT * FROM categories WHERE id = ? AND is_archived = 0', [$id]);
if (!$category) {
    if ($isAjax) { echo json_encode(['success' => false, 'message' => 'Category not found.']); exit; }
    redirect_with_message('settings.php?tab=categories', 'Category not found.', 'error');
}

$oldName = $category['name'];

if (strtolower($oldName) === strtolower($newName)) {
    if ($isAjax) { echo json_encode(['success' => true, 'name' => $oldName, 'message' => 'No change.']); exit; }
    redirect_with_message('settings.php?tab=categories', 'No change — name is the same.', 'info');
}

// Duplicate check
$existing = fetch_one($pdo, 'SELECT id FROM categories WHERE LOWER(name) = LOWER(?) AND id != ? AND is_archived = 0', [$newName, $id]);
if ($existing) {
    if ($isAjax) { echo json_encode(['success' => false, 'message' => "A category named \"$newName\" already exists."]); exit; }
    redirect_with_message('settings.php?tab=categories', 'A category with that name already exists.', 'error');
}

$pdo->beginTransaction();
try {
    $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?')->execute([$newName, $id]);
    $pdo->prepare("UPDATE products SET category = ? WHERE LOWER(category) = LOWER(?)")->execute([$newName, $oldName]);

    log_activity($pdo, 'Category Renamed', "Category \"{$oldName}\" was renamed to \"{$newName}\".", 'label');

    $pdo->commit();

    if ($isAjax) { echo json_encode(['success' => true, 'name' => $newName]); exit; }
    redirect_with_message('settings.php?tab=categories', "Category renamed from \"{$oldName}\" to \"{$newName}\" successfully.");
} catch (Exception $e) {
    $pdo->rollBack();
    if ($isAjax) { echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']); exit; }
    redirect_with_message('settings.php?tab=categories', 'An error occurred while renaming the category.', 'error');
}

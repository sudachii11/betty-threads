<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$user = current_user();
if (!$user || !is_lead_admin($user)) {
    redirect_with_message('archived.php', 'Access denied: Only the Lead Admin can restore categories.', 'error');
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    redirect_with_message('archived.php', 'Invalid category.', 'error');
}

$return = trim($_GET['return'] ?? 'archived.php');
if (!in_array(parse_url($return, PHP_URL_PATH) ?? '', ['archived.php', 'settings.php'], true) && $return !== 'archived.php') {
    $return = 'archived.php';
}

$category = fetch_one($pdo, 'SELECT * FROM categories WHERE id = ?', [$id]);
if (!$category) {
    redirect_with_message($return, 'Category not found.', 'error');
}

$pdo->beginTransaction();
try {
    $pdo->prepare('UPDATE categories SET is_archived = 0 WHERE id = ?')->execute([$id]);
    
    log_activity($pdo, 'Category Restored', 'Category "' . $category['name'] . '" was restored.', 'folder_open');
    
    $pdo->commit();
    redirect_with_message($return, 'Category restored successfully. You can now manually restore its products from the list below.');
} catch (Exception $e) {
    $pdo->rollBack();
    redirect_with_message($return, 'An error occurred while restoring the category.', 'error');
}

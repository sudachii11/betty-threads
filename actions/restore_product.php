<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();
$id = (int)($_GET['id'] ?? 0);
$return = trim($_GET['return'] ?? 'archived.php');
$product = fetch_one($pdo, 'SELECT * FROM products WHERE id = ?', [$id]);
if (!$product) redirect_with_message($return, 'Product not found.', 'error');

// Check if category is archived
$catName = $product['category'];
$category = fetch_one($pdo, 'SELECT * FROM categories WHERE LOWER(name) = LOWER(?)', [$catName]);
if ($category && (int)($category['is_archived'] ?? 0) === 1) {
    redirect_with_message($return, 'Cannot restore product. Its category is currently hidden. Please restore the category first.', 'error');
}

$stmt = $pdo->prepare('UPDATE products SET is_archived = 0, archive_reason = NULL, archived_at = NULL WHERE id = ?');
$stmt->execute([$id]);
log_activity($pdo, 'Product Restored', $product['name'] . ' was restored to inventory.', 'settings_backup_restore');
redirect_with_message($return, 'Product restored successfully.');

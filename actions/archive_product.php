<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$id = (int)($_GET['id'] ?? 0);
$return = trim($_GET['return'] ?? 'inventory.php');

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_GET['ajax']);

$product = fetch_one($pdo, 'SELECT * FROM products WHERE id = ?', [$id]);

if (!$product) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Product not found.']);
        exit;
    }
    redirect_with_message($return, 'Product not found.', 'error');
}

$stockQuantity = (int)($product['stock_quantity'] ?? 0);

if ($stockQuantity !== 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Only zero stock products can be archived.']);
        exit;
    }
    redirect_with_message($return, 'Only zero stock products can be archived.', 'error');
}

$stmt = $pdo->prepare("
    UPDATE products
    SET is_archived = 1,
        archive_reason = 'Discontinued',
        archived_at = NOW()
    WHERE id = ?
");
$stmt->execute([$id]);

log_activity($pdo, 'Item Archived', $product['name'] . ' was archived from inventory.', 'archive');

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Product archived successfully.', 'id' => $id]);
    exit;
}

redirect_with_message($return, 'Product archived successfully.');
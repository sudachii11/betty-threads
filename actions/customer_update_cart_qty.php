<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_action_login();

if (($_SESSION['user_type'] ?? '') !== 'customer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user = current_user();
$userId = (int)($user['id'] ?? 0);

$cartId = (int)($_POST['cart_id'] ?? 0);
$change = (int)($_POST['change'] ?? 0);
$requestedQty = isset($_POST['qty']) ? (int)$_POST['qty'] : null;

if ($cartId <= 0 || ($requestedQty === null && $change === 0) || ($requestedQty !== null && $requestedQty < 1)) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

// Fetch current item
$item = fetch_one($pdo, "SELECT qty, product_id FROM cart_items WHERE id = ? AND customer_id = ?", [$cartId, $userId]);

if (!$item) {
    echo json_encode(['success' => false, 'message' => 'Item not found in cart']);
    exit;
}

$newQty = $requestedQty !== null ? $requestedQty : (int)$item['qty'] + $change;

if ($newQty <= 0) {
    $newQty = 1;
}

// Hard cap per item: max 100
if ($newQty > 100) {
    $newQty = 100;
}

// Check stock
$product = fetch_one($pdo, "SELECT stock_quantity FROM products WHERE id = ?", [$item['product_id']]);
if ($product && $newQty > (int)$product['stock_quantity']) {
    echo json_encode(['success' => false, 'message' => 'Not enough stock available']);
    exit;
}

// Enforce overall cart total limit of 100
$currentItemQty = (int)$item['qty'];
$totalInCart = (int)(fetch_one($pdo, "SELECT SUM(qty) as total FROM cart_items WHERE customer_id = ?", [$userId])['total'] ?? 0);
$projectedTotal = $totalInCart - $currentItemQty + $newQty;
if ($projectedTotal > 100) {
    $canSet = max(1, 100 - ($totalInCart - $currentItemQty));
    echo json_encode(['success' => false, 'message' => "Cart limit is 100 items total. You can set this item to at most {$canSet}."]);
    exit;
}

// Update
$stmt = $pdo->prepare("UPDATE cart_items SET qty = ? WHERE id = ? AND customer_id = ?");
$success = $stmt->execute([$newQty, $cartId, $userId]);

if ($success) {
    // Fetch updated price info
    $updatedInfo = fetch_one($pdo, "
        SELECT c.qty, p.price 
        FROM cart_items c 
        JOIN products p ON p.id = c.product_id 
        WHERE c.id = ?
    ", [$cartId]);

    echo json_encode([
        'success' => true,
        'new_qty' => (int)$newQty,
        'new_line_total' => ((float)$updatedInfo['price']) * (int)$newQty
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update quantity']);
}

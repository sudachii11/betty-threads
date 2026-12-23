<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
    || (isset($_POST['ajax']) && $_POST['ajax'] === '1');

if (($_SESSION['user_type'] ?? '') !== 'customer') {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Access denied. Customer only.']);
        exit;
    }
    redirect_with_message('login.php?type_tab=customer', 'Access denied. Customer only.', 'error');
}

$customerId = (int)($_SESSION['user']['id'] ?? 0);
$cartId = (int)($_POST['cart_key'] ?? 0);

if ($customerId <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Please log in first.']);
        exit;
    }
    redirect_with_message('login.php?type_tab=customer', 'Please log in first.', 'error');
}

if ($cartId <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Cart item not found.']);
        exit;
    }
    redirect_with_message('customer_cart.php', 'Cart item not found.', 'error');
}

$stmt = $pdo->prepare("DELETE FROM cart_items WHERE id = ? AND customer_id = ?");
$stmt->execute([$cartId, $customerId]);

if ($isAjax) {
    // Return remaining cart items count and total
    $remainingItems = (int)(fetch_one($pdo, "SELECT COUNT(*) as cnt FROM cart_items WHERE customer_id = ?", [$customerId])['cnt'] ?? 0);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Product removed from cart.',
        'removed_key' => $cartId,
        'remaining_count' => $remainingItems
    ]);
    exit;
}

redirect_with_message('customer_cart.php', 'Product removed from cart.');
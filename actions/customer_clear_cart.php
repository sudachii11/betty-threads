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

if ($customerId <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Please log in first.']);
        exit;
    }
    redirect_with_message('login.php?type_tab=customer', 'Please log in first.', 'error');
}

$mode = $_POST['mode'] ?? 'all'; // 'all' or 'selected'

if ($mode === 'selected') {
    $selectedKeys = $_POST['selected_keys'] ?? '';
    $ids = array_filter(array_map('intval', explode(',', $selectedKeys)));
    if (empty($ids)) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'No items selected to remove.']);
            exit;
        }
        redirect_with_message('customer_cart.php', 'No items selected to remove.', 'error');
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $params = array_merge($ids, [$customerId]);
    $stmt = $pdo->prepare("DELETE FROM cart_items WHERE id IN ($placeholders) AND customer_id = ?");
    $stmt->execute($params);
    $removed = $stmt->rowCount();

    if ($isAjax) {
        $remainingItems = (int)(fetch_one($pdo, "SELECT COUNT(*) as cnt FROM cart_items WHERE customer_id = ?", [$customerId])['cnt'] ?? 0);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => $removed . ' item(s) removed from your cart.',
            'mode' => 'selected',
            'removed_keys' => $ids,
            'removed_count' => $removed,
            'remaining_count' => $remainingItems
        ]);
        exit;
    }
    redirect_with_message('customer_cart.php', $removed . ' item(s) removed from your cart.');
} else {
    $stmt = $pdo->prepare("DELETE FROM cart_items WHERE customer_id = ?");
    $stmt->execute([$customerId]);

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Your cart has been cleared.',
            'mode' => 'all',
            'remaining_count' => 0
        ]);
        exit;
    }
    redirect_with_message('customer_cart.php', 'Your cart has been cleared.');
}

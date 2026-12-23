<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

// Restrict void actions to authenticated staff
if (($_SESSION['user_type'] ?? '') !== 'staff') {
    header('Location: ../login.php?message=' . urlencode('Access denied. Staff only.') . '&type=error&type_tab=staff');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../staff_products.php');
    exit;
}

$reason = trim((string)($_POST['reason'] ?? ''));
if ($reason === '') {
    $reason = 'Sale voided by staff';
}

$cartSession = $_SESSION['staff_cart'] ?? [];

if (!empty($cartSession)) {
    $totalUnits = 0;
    $totalAmount = 0.0;
    $itemSummaries = [];

    // Collect product IDs for product details
    $productIds = [];
    foreach ($cartSession as $row) {
        if (!empty($row['product_id'])) {
            $productIds[] = (int)$row['product_id'];
        }
    }
    $productIds = array_values(array_unique(array_filter($productIds)));
    $productMap = [];

    if (!empty($productIds)) {
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $rows = fetch_all($pdo, "SELECT id, name, price FROM products WHERE id IN ($placeholders)", $productIds);
        foreach ($rows as $r) {
            $productMap[(int)$r['id']] = $r;
        }
    }

    foreach ($cartSession as $row) {
        $pId = (int)($row['product_id'] ?? 0);
        $qty = (int)($row['qty'] ?? 1);
        $prod = $productMap[$pId] ?? null;
        $price = isset($row['price']) ? (float)$row['price'] : (float)($prod['price'] ?? 0);
        
        $totalUnits += $qty;
        $totalAmount += ($price * $qty);

        $name = $prod['name'] ?? ('Item #' . $pId);
        $itemSummaries[] = "{$qty}x {$name}";
    }

    $summaryText = implode(', ', array_slice($itemSummaries, 0, 3));
    if (count($itemSummaries) > 3) {
        $summaryText .= ' +' . (count($itemSummaries) - 3) . ' more';
    }

    // Record action in existing Activity Log
    $logTitle = 'Sale Voided';
    $logDetails = "Staff voided current sale ({$totalUnits} items, " . money($totalAmount) . " - {$summaryText}). Reason: {$reason}";
    log_activity($pdo, $logTitle, $logDetails, 'remove_shopping_cart');

    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax']);

    // Clear the current sale cart
    $_SESSION['staff_cart'] = [];

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success'         => true,
            'message'         => 'Current sale was successfully voided.',
            'cartItems'       => [],
            'total'           => 0,
            'total_formatted' => money(0),
        ]);
        exit;
    }

    header('Location: ../staff_products.php?message=' . urlencode('Current sale was successfully voided.') . '&type=success');
    exit;
} else {
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax']);
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Current sale is already empty.']);
        exit;
    }
    header('Location: ../staff_products.php?message=' . urlencode('Current sale is already empty.') . '&type=error');
    exit;
}

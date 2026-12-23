<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$userType = strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? ''));
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
    || (isset($_POST['ajax']) && $_POST['ajax'] === '1');

if ($userType !== 'admin') {
    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied.']);
        exit;
    }
    redirect_with_message('price_management.php', 'Access denied.', 'error');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
        exit;
    }
    redirect_with_message('price_management.php', 'Invalid request method.', 'error');
}

$prices = $_POST['prices'] ?? [];
if (!is_array($prices) || empty($prices)) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'No price changes were submitted.']);
        exit;
    }
    redirect_with_message('price_management.php', 'No price changes were submitted.', 'error');
}

$updatedCount = 0;
$updatedProducts = [];
$stmt = $pdo->prepare('UPDATE products SET price = ? WHERE id = ? AND is_archived = 0');

foreach ($prices as $id => $newPriceVal) {
    $id = (int)$id;
    if ($id <= 0) continue;

    $newPriceVal = trim((string)$newPriceVal);
    if ($newPriceVal === '' || !is_numeric($newPriceVal)) continue;

    $newPrice = (float)$newPriceVal;
    if ($newPrice < 0 || $newPrice > 999.99) continue;

    // Fetch current price to check if changed
    $currentProd = fetch_one($pdo, 'SELECT name, price FROM products WHERE id = ? AND is_archived = 0', [$id]);
    if (!$currentProd) continue;

    $currentPrice = (float)$currentProd['price'];
    $productName = $currentProd['name'];

    // Only update if price actually changed
    if (abs($currentPrice - $newPrice) > 0.001) {
        $stmt->execute([$newPrice, $id]);
        
        $adminName = $_SESSION['user']['full_name'] ?? $_SESSION['user']['username'] ?? 'Admin';
        $oldPriceFormatted = number_format($currentPrice, 2);
        $newPriceFormatted = number_format($newPrice, 2);
        $logMessage = "Price of \"{$productName}\" updated from ₱{$oldPriceFormatted} to ₱{$newPriceFormatted} by {$adminName}.";
        log_activity($pdo, 'Price Updated', $logMessage, 'inventory');
        
        $updatedCount++;
        $updatedProducts[] = [
            'id' => $id,
            'name' => $productName,
            'old_price' => $currentPrice,
            'new_price' => $newPrice,
            'formatted_new_price' => number_format($newPrice, 2)
        ];
    }
}

if ($isAjax) {
    header('Content-Type: application/json');
    if ($updatedCount > 0) {
        echo json_encode([
            'success' => true,
            'message' => "Successfully updated prices for {$updatedCount} product(s).",
            'updated_count' => $updatedCount,
            'updated_products' => $updatedProducts
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'message' => 'No price changes detected.',
            'updated_count' => 0,
            'updated_products' => []
        ]);
    }
    exit;
}

if ($updatedCount > 0) {
    redirect_with_message('price_management.php', "Successfully updated prices for {$updatedCount} product(s).");
} else {
    redirect_with_message('price_management.php', 'No price changes detected.');
}

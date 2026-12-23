<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

$userType = strtolower((string)($_SESSION['user_type'] ?? ($_SESSION['user']['user_type'] ?? '')));
if ($userType !== 'staff') {
    redirect_with_message('staff_inventory.php', 'Access denied. Staff only.', 'error');
}

$returnPage = trim($_POST['return_page'] ?? 'staff_inventory.php');
if ($returnPage === '') {
    $returnPage = 'staff_inventory.php';
}

$id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
$addedStock = max(1, (int)($_POST['added_stock'] ?? 0));
$updateTotalStocks = (int)($_POST['update_total_stocks'] ?? 0) === 1;

if (!$id) {
    redirect_with_message($returnPage, 'Invalid product ID.', 'error');
}

try {
    $product = fetch_one($pdo, 'SELECT * FROM products WHERE id = ?', [$id]);

    if (!$product) {
        redirect_with_message($returnPage, 'Product not found.', 'error');
    }

    $currentStock = (int)$product['stock_quantity'];
    $currentMaxStock = (int)$product['max_stock'];

    // Enforce restock cap of 100 for Accessories and Supplies
    if (in_array(strtolower($product['category'] ?? ''), ['accessories', 'supplies'])) {
        $addedStock = min($addedStock, 100);
    }

    $newStock = $currentStock + $addedStock;
    $newMaxStock = $currentMaxStock;

    if ($updateTotalStocks && $newStock > $currentMaxStock) {
        $newMaxStock = $newStock;
    }

    $stmt = $pdo->prepare('
        UPDATE products
        SET stock_quantity = ?, max_stock = ?
        WHERE id = ?
    ');

    $stmt->execute([
        $newStock,
        $newMaxStock,
        $id
    ]);

    // Save detailed restocking record
    $userId = $_SESSION['user']['id'] ?? null;
    $userName = $_SESSION['user']['full_name'] ?? ($_SESSION['user']['username'] ?? 'Staff');
    $historyStmt = $pdo->prepare('
        INSERT INTO restocking_history (product_id, previous_stock, quantity_added, updated_stock, user_id, user_type, recorded_by, notes, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ');
    $historyStmt->execute([
        $id,
        $currentStock,
        $addedStock,
        $newStock,
        $userId,
        'staff',
        $userName,
        'Staff Restock'
    ]);

    log_activity($pdo, 'Product Restocked', 'Staff added ' . $addedStock . ' units to "' . $product['name'] . '".', 'inventory_2');

    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax']) || isset($_GET['ajax']);
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Successfully restocked ' . $addedStock . ' units to ' . $product['name'] . '.',
            'id' => $id,
            'added_stock' => $addedStock,
            'stock_quantity' => $newStock,
            'max_stock' => $newMaxStock
        ]);
        exit;
    }

    redirect_with_message($returnPage, 'Successfully restocked ' . $addedStock . ' units to ' . $product['name'] . '.');

} catch (Throwable $e) {
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax']) || isset($_GET['ajax']);
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unable to restock product: ' . $e->getMessage()]);
        exit;
    }
    redirect_with_message($returnPage, 'Unable to restock product: ' . $e->getMessage(), 'error');
}

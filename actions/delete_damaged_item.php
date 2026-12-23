<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax']) || isset($_GET['ajax']);

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    try {
        $pdo->beginTransaction();

        $item = fetch_one($pdo, "SELECT * FROM damaged_items WHERE id = ? FOR UPDATE", [$id]);
        if (!$item) {
            throw new Exception("Damaged item record not found.");
        }

        // If this damaged item came from inventory and was deducted, restore stock when deleted
        if ($item['inventory_status'] === 'In Inventory' && !empty($item['product_id'])) {
            $productId = (int)$item['product_id'];
            $qty = (int)$item['stock'];

            $prod = fetch_one($pdo, "SELECT * FROM products WHERE id = ? FOR UPDATE", [$productId]);
            if ($prod) {
                $newStock = (int)$prod['stock_quantity'] + $qty;
                $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?")->execute([$newStock, $productId]);
                
                log_activity(
                    $pdo,
                    'Stock Restored (Damaged Deleted)',
                    "Restored {$qty} units back to \"{$prod['name']}\" (ID: #{$productId}) inventory stock following deletion of damaged record #{$id}.",
                    'info'
                );
            }
        }

        $stmt = $pdo->prepare("DELETE FROM damaged_items WHERE id = ?");
        $stmt->execute([$id]);

        $pdo->commit();
        
        $msg = 'Record deleted permanently' . ($item['inventory_status'] === 'In Inventory' ? ' and stock restored.' : '.');
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => $msg]);
            exit;
        }
        redirect_with_message('damaged_inventory.php?status=Archived', $msg, 'success');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error deleting record: ' . $e->getMessage()]);
            exit;
        }
        redirect_with_message('damaged_inventory.php?status=Archived', 'Error deleting record: ' . $e->getMessage(), 'error');
    }
} else {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
        exit;
    }
    redirect_with_message('damaged_inventory.php', 'Invalid request.', 'error');
}

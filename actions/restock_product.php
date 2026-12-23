<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

$userType = strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? ''));
if ($userType !== 'admin' && $userType !== 'staff') {
    $fallback = ($userType === 'staff') ? 'staff_inventory.php' : 'inventory.php';
    redirect_with_message($fallback, 'Access denied.', 'error');
}

$returnPage = trim($_POST['return_page'] ?? '');
if ($returnPage === '') $returnPage = ($userType === 'staff') ? 'staff_inventory.php' : 'inventory.php';

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax']) || isset($_GET['ajax']);

$isBulk = isset($_POST['bulk_mode']) && (int)$_POST['bulk_mode'] === 1;

try {
    if ($isBulk) {
        $rows = $_POST['rows'] ?? [];
        if (empty($rows)) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'No products were submitted.']);
                exit;
            }
            redirect_with_message($returnPage, 'No products were submitted.', 'error');
        }

        $restockedNames = [];
        foreach ($rows as $row) {
            $rawStock = $row['added_stock'] ?? '';
            if (is_numeric($rawStock) && floor((float)$rawStock) != (float)$rawStock) {
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'Restock quantities cannot have decimals.']);
                    exit;
                }
                redirect_with_message($returnPage, 'Restock quantities cannot have decimals.', 'error');
            }
            $id = isset($row['id']) && $row['id'] !== '' ? (int)$row['id'] : null;
            $addedStock = max(1, (int)($row['added_stock'] ?? 0));
            $updateTotalStocks = (int)($row['update_total_stocks'] ?? 0) === 1;

            if (!$id) continue;

            $product = fetch_one($pdo, 'SELECT * FROM products WHERE id = ?', [$id]);
            if (!$product) continue;

            // Enforce restock cap of 100 for Accessories and Supplies
            if (in_array(strtolower($product['category'] ?? ''), ['accessories', 'supplies'])) {
                $addedStock = min($addedStock, 100);
            }

            $previousStock = (int)$product['stock_quantity'];
            $newStock = $previousStock + $addedStock;
            $newMaxStock = (int)$product['max_stock'];
            if ($updateTotalStocks && $newStock > $newMaxStock) {
                $newMaxStock = $newStock;
            }

            $stmt = $pdo->prepare('UPDATE products SET stock_quantity = ?, max_stock = ? WHERE id = ?');
            $stmt->execute([$newStock, $newMaxStock, $id]);

            // Save detailed restocking record
            $userId = $_SESSION['user']['id'] ?? null;
            $userName = $_SESSION['user']['full_name'] ?? ($_SESSION['user']['username'] ?? ($userType === 'staff' ? 'Staff' : 'Admin'));
            $historyStmt = $pdo->prepare('
                INSERT INTO restocking_history (product_id, previous_stock, quantity_added, updated_stock, user_id, user_type, recorded_by, notes, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ');
            $historyStmt->execute([
                $id,
                $previousStock,
                $addedStock,
                $newStock,
                $userId,
                $userType,
                $userName,
                'Bulk Restock'
            ]);

            log_activity($pdo, 'Product Restocked', ucfirst($userType) . ' added ' . $addedStock . ' units to "' . $product['name'] . '" via Bulk Restock.', 'inventory_2');
            $restockedNames[] = $product['name'] . ' (+' . $addedStock . ')';
        }

        $summary = count($restockedNames) . ' product(s) restocked: ' . implode(', ', $restockedNames);
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => $summary,
                'count' => count($restockedNames)
            ]);
            exit;
        }
        redirect_with_message($returnPage, $summary);

    } else {
        // Single restock
        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
        $addedStock = max(1, (int)($_POST['added_stock'] ?? 0));
        $updateTotalStocks = (int)($_POST['update_total_stocks'] ?? 0) === 1;

        if (!$id) {
            redirect_with_message($returnPage, 'Invalid product ID.', 'error');
        }

        $product = fetch_one($pdo, 'SELECT * FROM products WHERE id = ?', [$id]);
        if (!$product) {
            redirect_with_message($returnPage, 'Product not found.', 'error');
        }

        // Enforce restock cap of 100 for Accessories and Supplies
        if (in_array(strtolower($product['category'] ?? ''), ['accessories', 'supplies'])) {
            $addedStock = min($addedStock, 100);
        }

        $previousStock = (int)$product['stock_quantity'];
        $newStock = $previousStock + $addedStock;
        $newMaxStock = (int)$product['max_stock'];
        if ($updateTotalStocks && $newStock > $newMaxStock) {
            $newMaxStock = $newStock;
        }

        $stmt = $pdo->prepare('UPDATE products SET stock_quantity = ?, max_stock = ? WHERE id = ?');
        $stmt->execute([$newStock, $newMaxStock, $id]);

        // Save detailed restocking record
        $userId = $_SESSION['user']['id'] ?? null;
        $userName = $_SESSION['user']['full_name'] ?? ($_SESSION['user']['username'] ?? ($userType === 'staff' ? 'Staff' : 'Admin'));
        $historyStmt = $pdo->prepare('
            INSERT INTO restocking_history (product_id, previous_stock, quantity_added, updated_stock, user_id, user_type, recorded_by, notes, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ');
        $historyStmt->execute([
            $id,
            $previousStock,
            $addedStock,
            $newStock,
            $userId,
            $userType,
            $userName,
            'Single Restock'
        ]);

        log_activity($pdo, 'Product Restocked', ucfirst($userType) . ' added ' . $addedStock . ' units to "' . $product['name'] . '".', 'inventory_2');
        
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
    }

} catch (Throwable $e) {
    if (!empty($isAjax)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unable to restock: ' . $e->getMessage()]);
        exit;
    }
    redirect_with_message($returnPage, 'Unable to restock: ' . $e->getMessage(), 'error');
}


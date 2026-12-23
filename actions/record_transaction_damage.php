<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
          || isset($_POST['ajax']);

$id = (int)($_POST['id'] ?? 0);
$damagedProducts = $_POST['damaged_products'] ?? [];

if (!$id || empty($damagedProducts)) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'No items selected for damage reporting.']);
        exit;
    }
    header('Location: ../transactions.php?message=' . urlencode('No items selected for damage reporting.') . '&type=error');
    exit;
}

try {
    $pdo->beginTransaction();

    $txn = fetch_one($pdo, "SELECT * FROM transactions WHERE id = ?", [$id]);
    if (!$txn) {
        throw new Exception("Transaction not found.");
    }

    $saleInfo = fetch_one($pdo, "SELECT sale_code FROM sales WHERE id = ?", [$txn['sale_id']]);
    $saleCode = $saleInfo ? $saleInfo['sale_code'] : 'Unknown';

    $replacementSummary = [];

    foreach ($damagedProducts as $productId) {
        $productId = (int)$productId;
        $qty = (int)($_POST["qty_$productId"] ?? 1);
        $reason = trim($_POST["reason_$productId"] ?? 'Returned damaged from order');
        $replacementId = (int)($_POST["replacement_$productId"] ?? 0);

        if ($qty <= 0) continue;

        // Fetch original product info
        $product = fetch_one($pdo, "SELECT id, name, category, color, size, price, image_url FROM products WHERE id = ?", [$productId]);
        if (!$product) continue;

        // Fetch replacement product info
        $replProduct = null;
        if ($replacementId > 0) {
            $replProduct = fetch_one($pdo, "SELECT id, name, color, size, price, stock_quantity FROM products WHERE id = ?", [$replacementId]);
            if (!$replProduct) {
                throw new Exception("Replacement product not found.");
            }

            // REPLACEMENT POLICY: Enforce SAME-PRICE REPLACEMENT ONLY
            $oldPricePerUnit = (float)$product['price'];
            $newPricePerUnit = (float)$replProduct['price'];
            if (abs($newPricePerUnit - $oldPricePerUnit) >= 0.001) {
                throw new Exception(
                    "Replacement Policy Violation: Only same-price replacements are allowed for damaged items. " .
                    "Replacement item \"{$replProduct['name']}\" (₱" . number_format($newPricePerUnit, 2) . ") " .
                    "does not match the original item price (₱" . number_format($oldPricePerUnit, 2) . ")."
                );
            }

            if ($replProduct['stock_quantity'] < $qty) {
                throw new Exception("Insufficient stock for replacement item: {$replProduct['name']}. Available: {$replProduct['stock_quantity']}");
            }
        }

        // 1. Insert into damaged_items (item stays off regular shelf, goes to Damaged Inventory)
        $variationStr = trim(($product['color'] ? $product['color'] . ' ' : '') . ($product['size'] ? $product['size'] : ''));
        $stmt = $pdo->prepare("
            INSERT INTO damaged_items (
                product_id, 
                item_name, 
                original_price, 
                sale_price, 
                stock, 
                reason_damaged, 
                item_condition, 
                image_url, 
                status, 
                source_transaction,
                category,
                variation,
                created_at
            ) VALUES (?, ?, ?, 0.00, ?, ?, 'Returned Damaged', ?, 'Available', ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $productId, 
            $product['name'], 
            $product['price'], 
            $qty, 
            $reason, 
            $product['image_url'],
            $saleCode,
            $product['category'] ?? null,
            $variationStr ?: null
        ]);
        $damagedItemId = (int)$pdo->lastInsertId();

        // 2. Find matching original sale record
        $saleItemId = (int)($_POST["sale_item_id_$productId"] ?? 0);
        if ($saleItemId > 0) {
            $origSale = fetch_one($pdo, "SELECT * FROM sales WHERE id = ? LIMIT 1", [$saleItemId]);
        } else {
            $origSale = fetch_one($pdo, "SELECT * FROM sales WHERE sale_code = ? AND product_id = ? AND status != 'Exchanged' LIMIT 1", [$saleCode, $productId]);
        }
        if (!$origSale) {
            $origSale = fetch_one($pdo, "SELECT * FROM sales WHERE sale_code = ? AND product_id = ? LIMIT 1", [$saleCode, $productId]);
        }

        // 3. Replacement is handled as an inventory & damaged items adjustment; the original
        // sales record remains intact as completed sales history, and no duplicate/0.00 sales rows are created.
        if ($replProduct) {
            // Deduct replacement stock
            $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?")
                ->execute([$qty, $replacementId]);

            // Save replacement reference onto the damaged_items row
            if ($damagedItemId > 0) {
                $pdo->prepare("
                    UPDATE damaged_items
                    SET replacement_product_id = ?,
                        replacement_qty        = ?,
                        replacement_date       = NOW()
                    WHERE id = ?
                ")->execute([$replacementId, $qty, $damagedItemId]);
            }

            // Record replacement summary and activity log (same-price replacement)
            $replacementSummary[] = "{$qty}x {$product['name']} → {$replProduct['name']} (Same-price: ₱" . number_format($newPricePerUnit, 2) . ")";

            log_activity($pdo, 'Stock Deducted', "{$qty}x {$replProduct['name']} deducted from stock as replacement for damaged item in Order #{$saleCode}.", 'info');
        }

        $prodName = $product['name'];
        log_activity($pdo, 'Item Returned Damaged', "{$qty}x {$prodName} from Order #{$saleCode} was added to Damaged Inventory (Reason: {$reason}).", 'warning');
    }

    // Set replacement_status to 'Replacement Completed', ensuring replacement_type is 'damage'
    $pdo->prepare("
        UPDATE transactions 
        SET replacement_type = COALESCE(replacement_type, 'damage'), 
            replacement_status = 'Replacement Completed' 
        WHERE id = ?
    ")->execute([$id]);

    // Also update any pending/active customer_requests for this order to Completed/Approved
    $pdo->prepare("
        UPDATE customer_requests 
        SET status = 'Approved', admin_notes = COALESCE(admin_notes, 'Replacement completed in-store.') 
        WHERE (transaction_id = ? OR sale_code = ?) AND request_type = 'damage'
    ")->execute([$id, $saleCode]);

    // Also log the general replacement for the transaction
    log_activity($pdo, 'Order Replacement', "Replacement for damage processed for Order #{$saleCode}. " . implode('; ', $replacementSummary), 'info');

    send_admin_notification_email(
        'Damage Reported & Replaced',
        "Damage has been reported and replacements assigned for items in an order.",
        [
            'Order' => $saleCode,
            'Damaged Products' => count($damagedProducts),
            'Replacements' => implode(', ', $replacementSummary) ?: 'Recorded'
        ],
        'Warning',
        'View Damaged Inventory',
        '../damaged_inventory.php'
    );

    $pdo->commit();
    $msg = 'Damage recorded and replacement completed (Same-price replacement).';

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => $msg]);
        exit;
    }
    header('Location: ../transactions.php?message=' . urlencode($msg));
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
    header('Location: ../transactions.php?message=' . urlencode('Error: ' . $e->getMessage()) . '&type=error');
    exit;
}

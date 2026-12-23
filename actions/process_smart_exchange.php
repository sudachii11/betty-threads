<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
          || isset($_POST['ajax']);

$id = (int)($_POST['id'] ?? 0);
$replacedItems = $_POST['replaced_items'] ?? [];

if (!$id || empty($replacedItems)) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'No items selected for exchange.']);
        exit;
    }
    header('Location: ../transactions.php?message=' . urlencode('No items selected for exchange.') . '&type=error');
    exit;
}

try {
    $pdo->beginTransaction();

    $txn = fetch_one($pdo, "SELECT * FROM transactions WHERE id = ?", [$id]);
    if (!$txn) {
        throw new Exception("Transaction not found.");
    }

    // Fetch the sale_code via the sale that matches sale_id
    $saleInfo = fetch_one($pdo, "SELECT * FROM sales WHERE id = ?", [$txn['sale_id']]);
    if (!$saleInfo) {
        throw new Exception("Associated sale record not found.");
    }
    $saleCode = $saleInfo['sale_code'];

    $exchangeDetailsList = [];

    foreach ($replacedItems as $oldProductId) {
        $oldProductId = (int)$oldProductId;
        $newVariantId = (int)($_POST["new_variant_$oldProductId"] ?? 0);
        $qty          = (int)($_POST["qty_$oldProductId"] ?? 1);

        if (!$newVariantId || $qty <= 0) continue;

        // 1. Fetch the original sale line item for this product
        $oldSaleItem = fetch_one($pdo, "
            SELECT id, product_id, quantity, unit_price, total_amount, customer_id, customer_name,
                   payment_method, sale_date, selected_color, selected_size, status
            FROM sales
            WHERE sale_code = ? AND product_id = ? AND status != 'Exchanged'
            LIMIT 1
        ", [$saleCode, $oldProductId]);

        if (!$oldSaleItem) {
            // Item already exchanged or not found — skip silently
            continue;
        }

        // 2. Fetch product details for logging and price comparison
        $oldProd = fetch_one($pdo, "SELECT name, color, size, price FROM products WHERE id = ?", [$oldProductId]);
        $newProd = fetch_one($pdo, "SELECT id, name, color, size, price, stock_quantity FROM products WHERE id = ?", [$newVariantId]);

        if (!$oldProd || !$newProd) continue;

        // 3. Clamp qty to what was actually purchased (can't exchange more than bought)
        $qty = min($qty, (int)$oldSaleItem['quantity']);

        // 4. EXCHANGE POLICY: Enforce SAME-PRICE EXCHANGE ONLY
        $oldUnitPrice = (float)$oldSaleItem['unit_price'];
        $newUnitPrice = (float)$newProd['price'];
        if (abs($newUnitPrice - $oldUnitPrice) >= 0.001) {
            throw new Exception(
                "Exchange Policy Violation: Only same-price exchanges are allowed. " .
                "Replacement item \"{$newProd['name']}\" (₱" . number_format($newUnitPrice, 2) . ") " .
                "does not match the original item price (₱" . number_format($oldUnitPrice, 2) . ")."
            );
        }

        // 5. Check stock for the replacement variant
        if ($newProd['stock_quantity'] < $qty) {
            throw new Exception(
                "Not enough stock for {$newProd['name']}" .
                ($newProd['color'] ? " ({$newProd['color']})" : "") .
                ($newProd['size']  ? " [{$newProd['size']}]"  : "") .
                ". Available: {$newProd['stock_quantity']}"
            );
        }

        // 6. Update Inventory: Restock returned items
        $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?")
            ->execute([$qty, $oldProductId]);

        // 7. Update Inventory: Deduct replacement items
        $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?")
            ->execute([$qty, $newVariantId]);

        // 8. Mark the old sale line item as 'Exchanged'
        $pdo->prepare("UPDATE sales SET status = 'Exchanged' WHERE id = ?")
            ->execute([$oldSaleItem['id']]);

        // 9. Insert a new sale row for the replacement product (inheriting original payment method)
        $pdo->prepare("
            INSERT INTO sales (
                sale_code, product_id, customer_id, customer_name,
                quantity, unit_price, total_amount,
                payment_method, status, sale_date,
                selected_color, selected_size
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Completed', NOW(), ?, ?)
        ")->execute([
            $saleCode,
            $newVariantId,
            $oldSaleItem['customer_id'],
            $oldSaleItem['customer_name'],
            $qty,
            $newUnitPrice,
            $newUnitPrice * $qty,
            $oldSaleItem['payment_method'],
            $newProd['color'] ?: '',
            $newProd['size']  ?: '',
        ]);

        // Build description strings for logging
        $oldDesc = "{$oldProd['name']}" . ($oldProd['color'] ? " ({$oldProd['color']})" : "") . ($oldProd['size'] ? " [{$oldProd['size']}]" : "");
        $newDesc = "{$newProd['name']}" . ($newProd['color'] ? " ({$newProd['color']})" : "") . ($newProd['size'] ? " [{$newProd['size']}]" : "");
        $exchangeDetailsList[] = "{$qty}x {$oldDesc} → {$newDesc} (Same-Price Exchange: ₱" . number_format($newUnitPrice, 2) . ")";

        $logMsg = "Exchanged {$qty}x {$oldDesc} for {$newDesc} in Order #{$saleCode} (Same-price exchange: ₱" . number_format($newUnitPrice, 2) . ").";
        log_activity($pdo, 'Product Exchange', $logMsg, 'info');
    }

    // 10. Set replacement_type = 'exchange' and replacement_status = 'Replacement Completed'
    $pdo->prepare("
        UPDATE transactions 
        SET replacement_type   = COALESCE(NULLIF(replacement_type, ''), 'exchange'),
            replacement_status = 'Replacement Completed'
        WHERE id = ?
    ")->execute([$id]);

    // 11. Approve any pending online customer exchange requests for this order
    $pdo->prepare("
        UPDATE customer_requests 
        SET status     = 'Approved',
            admin_notes = COALESCE(NULLIF(admin_notes, ''), 'Replacement completed in-store.')
        WHERE (transaction_id = ? OR sale_code = ?) AND request_type = 'exchange'
          AND status NOT IN ('Approved', 'Rejected')
    ")->execute([$id, $saleCode]);

    $pdo->commit();

    $msg = 'Smart Exchange completed successfully (Same-price exchange).';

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

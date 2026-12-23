<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_action_login();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax']) || isset($_GET['ajax']);

function ajax_json($success, $message, $extra = []) {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $inventoryStatus = trim($_POST['inventory_status'] ?? 'In Inventory');
    if ($inventoryStatus !== 'Not Yet in Inventory') {
        $inventoryStatus = 'In Inventory';
    }

    $uploadDir = '../uploads/damaged/';
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    try {
        $pdo->beginTransaction();

        if ($id > 0) {
            // =========================================================================
            // EDIT EXISTING DAMAGED RECORD (Single edit)
            // =========================================================================
            $condition = trim($_POST['item_condition'] ?? '');
            $reason = trim($_POST['reason_damaged'] ?? '');
            $stock = max(1, (int)($_POST['stock'] ?? 1));
            $salePrice = 0.00;
            $customCategory = trim($_POST['category'] ?? '');
            $customVariation = trim($_POST['variation'] ?? '');
            $deliverySource = trim($_POST['delivery_source'] ?? '');

            $oldRecord = fetch_one($pdo, "SELECT * FROM damaged_items WHERE id = ? FOR UPDATE", [$id]);
            if (!$oldRecord) {
                throw new Exception("Damaged item record not found.");
            }

            $oldStock = (int)$oldRecord['stock'];
            $oldInvStatus = $oldRecord['inventory_status'];
            $targetProductId = $oldRecord['product_id'];

            // Stock adjustment logic for "In Inventory" items
            if ($oldInvStatus === 'In Inventory' && $targetProductId) {
                $targetProd = fetch_one($pdo, "SELECT * FROM products WHERE id = ? FOR UPDATE", [$targetProductId]);
                if ($targetProd) {
                    $stockDiff = $stock - $oldStock;
                    if ($stockDiff > 0 && (int)$targetProd['stock_quantity'] < $stockDiff) {
                        throw new Exception("Cannot increase damaged quantity by {$stockDiff}. Only {$targetProd['stock_quantity']} available in inventory.");
                    }
                    $newStockQty = max(0, (int)$targetProd['stock_quantity'] - $stockDiff);
                    $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?")->execute([$newStockQty, $targetProductId]);

                    if ($stockDiff !== 0) {
                        log_activity(
                            $pdo,
                            'Stock Adjusted (Damage Correction)',
                            "Adjusted damaged stock for \"{$targetProd['name']}\" (ID: #{$targetProductId}) from {$oldStock} to {$stock}. Inventory available stock updated to {$newStockQty}.",
                            'warning'
                        );
                    }
                }
            }

            $imageUrl = $oldRecord['image_url'];
            if (!empty($_FILES['image']['name'])) {
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, $allowedExts, true)) {
                    $fileName = 'damaged_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $fileName)) {
                        $imageUrl = 'uploads/damaged/' . $fileName;
                    }
                }
            }

            $category = $customCategory ?: $oldRecord['category'];
            $customSize = trim($_POST['size'] ?? '');
            
            $catLower = strtolower($category);
            if ($catLower === 'supplies') {
                $variation = $customSize !== '' ? $customSize : ($customVariation !== '' ? $customVariation : $oldRecord['variation']);
            } else {
                $parts = [];
                if ($customVariation !== '') $parts[] = $customVariation;
                if ($customSize !== '') $parts[] = $customSize;
                if (!empty($parts)) {
                    $variation = implode(' / ', $parts);
                } else {
                    $variation = $oldRecord['variation'];
                }
            }

            $sql = "UPDATE damaged_items 
                    SET sale_price = ?, stock = ?, item_condition = ?, reason_damaged = ?, image_url = ?, delivery_source = ?, variation = ?, category = ? 
                    WHERE id = ?";
            $pdo->prepare($sql)->execute([
                $salePrice,
                $stock,
                $condition,
                $reason,
                $imageUrl,
                $deliverySource,
                $variation,
                $category,
                $id
            ]);

            $pdo->commit();

            send_admin_notification_email(
                'Damaged Item Updated',
                "A damaged item record has been updated.",
                [
                    'Item' => $oldRecord['item_name'],
                    'Quantity' => $stock,
                    'Condition' => $condition,
                    'Reason' => $reason,
                    'Inventory Status' => $oldInvStatus
                ],
                'Normal',
                'View Damaged Inventory',
                '../damaged_inventory.php'
            );

            if ($isAjax) ajax_json(true, 'Damaged item record updated successfully.');
            redirect_with_message('damaged_inventory.php', 'Damaged item record updated successfully.', 'success');

        } else {
            // =========================================================================
            // NEW RECORD(S) - MULTI-ITEM OR SINGLE ITEM
            // =========================================================================
            $rawItems = $_POST['items'] ?? null;
            $itemsList = [];

            if (is_array($rawItems) && !empty($rawItems)) {
                $itemsList = $rawItems;
            } else {
                // Backward-compatible single item structure
                $itemsList = [
                    0 => [
                        'product_id'     => $_POST['product_id'] ?? '',
                        'custom_name'    => $_POST['custom_name'] ?? '',
                        'category'       => $_POST['category'] ?? '',
                        'variation'      => $_POST['variation'] ?? '',
                        'item_condition' => $_POST['item_condition'] ?? '',
                        'stock'          => $_POST['stock'] ?? 1,
                        'reason_damaged' => $_POST['reason_damaged'] ?? '',
                        'delivery_source'=> $_POST['delivery_source'] ?? ''
                    ]
                ];
            }

            if (empty($itemsList)) {
                throw new Exception("Please add at least one damaged item entry.");
            }

            // Step 1: Client/Input Validation & Accumulate Required Stock per Product
            $productDemand = []; // [product_id => total_demanded_stock]
            $validatedItems = [];
            $entryIndex = 0;

            foreach ($itemsList as $idx => $entry) {
                $entryIndex++;
                $label = "Item #{$entryIndex}";

                $cond = trim($entry['item_condition'] ?? '');
                if ($cond === '') $cond = 'Other';

                $qty = (int)($entry['stock'] ?? 0);
                if ($qty <= 0) {
                    throw new Exception("{$label}: Quantity must be at least 1.");
                }

                $reason = trim($entry['reason_damaged'] ?? '');
                if ($reason === '') {
                    throw new Exception("{$label}: Please provide a damage reason or description.");
                }

                $pId = !empty($entry['product_id']) ? (int)$entry['product_id'] : null;
                $customName = trim($entry['custom_name'] ?? '');
                $customCategory = trim($entry['category'] ?? '');
                $customVariation = trim($entry['variation'] ?? '');
                $customSize = trim($entry['size'] ?? '');
                $deliverySource = trim($entry['delivery_source'] ?? '');

                if ($inventoryStatus === 'In Inventory') {
                    if (!$pId) {
                        throw new Exception("{$label}: Please select a product from inventory.");
                    }
                    if (!isset($productDemand[$pId])) {
                        $productDemand[$pId] = 0;
                    }
                    $productDemand[$pId] += $qty;
                } else {
                    // Not Yet in Inventory
                    if ($customName === '') {
                        throw new Exception("{$label}: Product name is required for newly delivered items.");
                    }
                }

                $validatedItems[] = [
                    'orig_key'        => $idx,
                    'label'           => $label,
                    'product_id'      => $pId,
                    'custom_name'     => $customName,
                    'custom_category' => $customCategory,
                    'custom_variation'=> $customVariation,
                    'custom_size'     => $customSize,
                    'condition'       => $cond,
                    'stock'           => $qty,
                    'reason'          => $reason,
                    'delivery_source' => $deliverySource
                ];
            }

            // Step 2: Lock & Validate Inventory Products Stock Limits
            $productsById = [];
            if ($inventoryStatus === 'In Inventory' && !empty($productDemand)) {
                $uniquePids = array_keys($productDemand);
                // Sort product IDs to prevent deadlocks when locking rows
                sort($uniquePids, SORT_NUMERIC);

                foreach ($uniquePids as $checkPid) {
                    $prod = fetch_one($pdo, "SELECT * FROM products WHERE id = ? FOR UPDATE", [$checkPid]);
                    if (!$prod) {
                        throw new Exception("A selected product (ID #{$checkPid}) was not found in inventory.");
                    }
                    $needed = $productDemand[$checkPid];
                    $available = (int)$prod['stock_quantity'];
                    if ($available < $needed) {
                        throw new Exception("Insufficient stock for \"{$prod['name']}\"! Total damaged requested: {$needed}, but only {$available} available in inventory.");
                    }
                    $productsById[$checkPid] = $prod;
                }
            }

            // Step 3: Handle Files & Perform Atomic Deductions & Inserts
            $insertStmt = $pdo->prepare("
                INSERT INTO damaged_items (
                    product_id, item_name, original_price, sale_price, stock, 
                    item_condition, reason_damaged, image_url, inventory_status, 
                    category, variation, delivery_source, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Available')
            ");
            $updateStockStmt = $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");

            $savedCount = 0;
            $itemsSummary = [];

            foreach ($validatedItems as $vItem) {
                $origKey = $vItem['orig_key'];
                $stock = $vItem['stock'];
                $condition = $vItem['condition'];
                $reason = $vItem['reason'];
                $deliverySource = $vItem['delivery_source'];

                if ($inventoryStatus === 'In Inventory') {
                    $prod = $productsById[$vItem['product_id']];
                    $productId = (int)$prod['id'];
                    $itemName = $prod['name'];
                    $originalPrice = (float)$prod['price'];
                    $category = $prod['category'];
                    
                    // Format variation accurately from product's saved color and size attributes
                    $hasColor = !empty($prod['color']) && $prod['color'] !== 'N/A';
                    $hasSize = !empty($prod['size']) && $prod['size'] !== 'N/A';
                    $catLower = strtolower((string)$category);
                    
                    if ($catLower === 'supplies') {
                        $variation = $hasSize ? $prod['size'] : ($hasColor ? $prod['color'] : '');
                    } elseif ($hasColor && $hasSize) {
                        $variation = $prod['color'] . ' / ' . $prod['size'];
                    } elseif ($hasColor) {
                        $variation = $prod['color'];
                    } elseif ($hasSize) {
                        $variation = $prod['size'];
                    } else {
                        $variation = '';
                    }

                    $defaultImage = $prod['image_url'] ?: 'assets/img/cotton.png';

                    // Deduct stock once per entry
                    $currentQty = (int)$prod['stock_quantity'];
                    $newStockQty = max(0, $currentQty - $stock);
                    $productsById[$productId]['stock_quantity'] = $newStockQty; // Keep in-memory copy updated
                    $updateStockStmt->execute([$newStockQty, $productId]);

                    log_activity(
                        $pdo,
                        'Stock Deducted (Damaged)',
                        "{$stock}x \"{$itemName}\" (ID: #{$productId}) deducted from available inventory due to damage ({$condition}). Remaining stock: {$newStockQty}.",
                        'assignment_late'
                    );
                } else {
                    $productId = null;
                    $itemName = ucwords(strtolower($vItem['custom_name']));
                    $originalPrice = 0.00;
                    $category = $vItem['custom_category'] ?: 'Uncategorized';
                    $customVar = $vItem['custom_variation'];
                    $customSz  = $vItem['custom_size'];
                    
                    $catLower = strtolower($category);
                    if ($catLower === 'supplies') {
                        // Supplies: Size / Length / Dimension only
                        $variation = $customSz !== '' ? $customSz : $customVar;
                    } else {
                        // Threads & Accessories: Variation/Color and Size / Length / Dimension
                        $parts = [];
                        if ($customVar !== '') $parts[] = $customVar;
                        if ($customSz !== '') $parts[] = $customSz;
                        $variation = implode(' / ', $parts);
                    }

                    $defaultImage = 'assets/img/cotton.png';

                    log_activity(
                        $pdo,
                        'Damaged Item Logged (Pre-Inventory)',
                        "Recorded {$stock}x damaged newly delivered item: \"{$itemName}\" ({$condition}) from source: {$deliverySource}. Not deducted from active stock.",
                        'info'
                    );
                }

                // Check file upload for this specific item entry
                $imageUrl = $defaultImage;
                $fileUploaded = false;

                // Support both items[key][image] and fallback single image
                if (isset($_FILES['items']['name'][$origKey]['image']) && !empty($_FILES['items']['name'][$origKey]['image'])) {
                    $fileNameTmp = $_FILES['items']['tmp_name'][$origKey]['image'];
                    $fileNameOrig = $_FILES['items']['name'][$origKey]['image'];
                    $ext = strtolower(pathinfo($fileNameOrig, PATHINFO_EXTENSION));
                    if (in_array($ext, $allowedExts, true)) {
                        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                        $savedName = 'damaged_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                        if (move_uploaded_file($fileNameTmp, $uploadDir . $savedName)) {
                            $imageUrl = 'uploads/damaged/' . $savedName;
                            $fileUploaded = true;
                        }
                    }
                } elseif (!empty($_FILES['image']['name']) && count($validatedItems) === 1) {
                    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, $allowedExts, true)) {
                        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                        $savedName = 'damaged_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $savedName)) {
                            $imageUrl = 'uploads/damaged/' . $savedName;
                        }
                    }
                }

                $insertStmt->execute([
                    $productId,
                    $itemName,
                    $originalPrice,
                    0.00,
                    $stock,
                    $condition,
                    $reason,
                    $imageUrl,
                    $inventoryStatus,
                    $category,
                    $variation,
                    $deliverySource
                ]);

                $savedCount++;
                $itemsSummary[] = "{$itemName} (" . ($variation ? $variation . ', ' : '') . "Qty: {$stock}, {$condition})";
            }

            $pdo->commit();

            // Send notification summary
            $adminMsg = count($itemsSummary) === 1 
                ? "A new damaged item has been logged in the system: " . $itemsSummary[0] 
                : "{$savedCount} damaged items have been recorded in the system:\n• " . implode("\n• ", $itemsSummary);

            send_admin_notification_email(
                $savedCount > 1 ? "{$savedCount} Damaged Items Recorded" : 'Damaged Item Recorded',
                $adminMsg,
                [
                    'Total Items'      => $savedCount,
                    'Inventory Status' => $inventoryStatus,
                    'Details'          => implode('; ', $itemsSummary)
                ],
                'Warning',
                'View Damaged Inventory',
                '../damaged_inventory.php'
            );

            $succMsg = $savedCount > 1 
                ? "{$savedCount} damaged items recorded successfully." . ($inventoryStatus === 'In Inventory' ? ' Available inventory stocks automatically deducted.' : '')
                : "Damaged item recorded successfully." . ($inventoryStatus === 'In Inventory' ? ' Available inventory stock automatically deducted.' : '');

            if ($isAjax) ajax_json(true, $succMsg, ['saved_count' => $savedCount]);
            redirect_with_message('damaged_inventory.php', $succMsg, 'success');
        }

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($isAjax) ajax_json(false, $e->getMessage());
        redirect_with_message('damaged_inventory.php', $e->getMessage(), 'error');
    }
} else {
    if ($isAjax) ajax_json(false, 'Invalid request method.');
    redirect_with_message('damaged_inventory.php', 'Invalid request method.', 'error');
}

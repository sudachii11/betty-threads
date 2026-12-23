<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$saleCode = $_GET['sale_code'] ?? '';
$userId = (int)($_SESSION['user']['id'] ?? 0);

if (!$saleCode) {
    echo json_encode(['success' => false, 'message' => 'Missing sale code']);
    exit;
}

try {
    $isPrivileged = in_array(($_SESSION['user']['user_type'] ?? ''), ['admin', 'staff'], true);

    if ($isPrivileged) {
        $items = fetch_all(
            $pdo,
            "SELECT s.*, s.id as sale_item_id, p.name as product_name, p.image_url, 
                    COALESCE(NULLIF(s.selected_color, ''), p.color) as color, 
                    COALESCE(NULLIF(s.selected_size, ''), p.size) as size 
             FROM sales s 
             LEFT JOIN products p ON p.id = s.product_id 
             WHERE s.sale_code = ?",
            [$saleCode]
        );
    } else {
        $items = fetch_all(
            $pdo,
            "SELECT s.*, s.id as sale_item_id, p.name as product_name, p.image_url, 
                    COALESCE(NULLIF(s.selected_color, ''), p.color) as color, 
                    COALESCE(NULLIF(s.selected_size, ''), p.size) as size 
             FROM sales s 
             LEFT JOIN products p ON p.id = s.product_id 
             WHERE s.sale_code = ? AND (s.customer_id = ? OR s.id IN (SELECT sale_id FROM transactions WHERE customer_id = ?))",
            [$saleCode, $userId, $userId]
        );
    }

    if (!$items) {
        echo json_encode(['success' => false, 'message' => 'No items found']);
        exit;
    }

    // Fetch full transaction details (customer info, address, shipping, payment, proof, message)
    $txnId = (int)($_GET['txn_id'] ?? 0);
    $txn = null;

    if ($txnId > 0) {
        $txn = fetch_one($pdo, "SELECT * FROM transactions WHERE id = ?", [$txnId]);
    }
    if (!$txn && !empty($items[0]['id'])) {
        // Fallback by sale_id or customer_id
        $firstSaleId = (int)$items[0]['id'];
        $txn = fetch_one($pdo, "SELECT * FROM transactions WHERE sale_id = ? ORDER BY id DESC LIMIT 1", [$firstSaleId]);
    }
    if (!$txn && !empty($items[0]['customer_id'])) {
        $cId = (int)$items[0]['customer_id'];
        $txn = fetch_one($pdo, "SELECT * FROM transactions WHERE customer_id = ? ORDER BY id DESC LIMIT 1", [$cId]);
    }

    // Customer fallback data if older transaction or missing columns
    $customerInfo = [
        'full_name' => $txn['customer_name'] ?? $items[0]['customer_name'] ?? null,
        'phone' => $txn['customer_phone'] ?? null,
        'shipping_method' => $txn['shipping_method'] ?? 'pickup',
        'delivery_address' => $txn['delivery_address'] ?? null,
        'province' => $txn['province'] ?? null,
        'city' => $txn['city'] ?? null,
        'barangay' => $txn['barangay'] ?? null,
        'postal_code' => $txn['postal_code'] ?? null,
        'latitude' => $txn['latitude'] ?? null,
        'longitude' => $txn['longitude'] ?? null,
        'seller_message' => $txn['seller_message'] ?? null,
        'payment_method' => $items[0]['payment_method'] ?? 'GCash',
        'reference_no' => $txn['reference_no'] ?? null,
        'proof_path' => $txn['proof_path'] ?? null,
        'amount' => $txn['amount'] ?? null,
        'status' => $txn['status'] ?? $items[0]['status'] ?? 'Pending',
        'fulfillment_status' => $txn['fulfillment_status'] ?? null,
        'replacement_type' => $txn['replacement_type'] ?? null,
        'replacement_status' => $txn['replacement_status'] ?? null,
        'transaction_date' => $txn['transaction_date'] ?? $items[0]['sale_date'] ?? null,
    ];

    // Fallback phone/address from user profile if not saved on transaction
    $customerId = (int)($txn['customer_id'] ?? $items[0]['customer_id'] ?? 0);
    if ($customerId > 0) {
        $userRow = fetch_one($pdo, "SELECT full_name, phone, address FROM users WHERE id = ?", [$customerId]);
        if ($userRow) {
            if (empty($customerInfo['full_name']) && !empty($userRow['full_name'])) {
                $customerInfo['full_name'] = $userRow['full_name'];
            }
            if (empty($customerInfo['phone']) && !empty($userRow['phone'])) {
                $customerInfo['phone'] = $userRow['phone'];
            }
            if ($customerInfo['shipping_method'] === 'delivery' && empty($customerInfo['delivery_address']) && !empty($userRow['address'])) {
                $customerInfo['delivery_address'] = $userRow['address'];
            }
        }

        // Also check customer_addresses for delivery details if still empty
        if ($customerInfo['shipping_method'] === 'delivery' && (empty($customerInfo['delivery_address']) || empty($customerInfo['province']))) {
            $savedAddr = fetch_one($pdo, "SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC LIMIT 1", [$customerId]);
            if ($savedAddr) {
                if (empty($customerInfo['delivery_address'])) $customerInfo['delivery_address'] = $savedAddr['address'] ?? null;
                if (empty($customerInfo['province'])) $customerInfo['province'] = $savedAddr['province'] ?? null;
                if (empty($customerInfo['city'])) $customerInfo['city'] = $savedAddr['city'] ?? null;
                if (empty($customerInfo['barangay'])) $customerInfo['barangay'] = $savedAddr['barangay'] ?? null;
                if (empty($customerInfo['postal_code'])) $customerInfo['postal_code'] = $savedAddr['postal_code'] ?? null;
                if ($customerInfo['latitude'] === null && !empty($savedAddr['latitude'])) $customerInfo['latitude'] = $savedAddr['latitude'];
                if ($customerInfo['longitude'] === null && !empty($savedAddr['longitude'])) $customerInfo['longitude'] = $savedAddr['longitude'];
                if (empty($customerInfo['phone']) && !empty($savedAddr['phone'])) $customerInfo['phone'] = $savedAddr['phone'];
            }
        }
    }

    // Fetch related activity logs for this order (Exchanges, Refunds, Damage Reports)
    $logs = [];
    if (!empty($txn['transaction_date'])) {
        $logs = fetch_all(
            $pdo,
            "SELECT title, details, created_at, icon 
             FROM activity_logs 
             WHERE details LIKE ? AND created_at >= ?
             ORDER BY created_at ASC",
            ['%' . $saleCode . '%', $txn['transaction_date']]
        );
    } else {
        $logs = fetch_all(
            $pdo,
            "SELECT title, details, created_at, icon 
             FROM activity_logs 
             WHERE details LIKE ? 
             ORDER BY created_at ASC",
            ['%' . $saleCode . '%']
        );
    }

    // Fetch customer requests (exchanges and damage reports)
    $requests = [];
    if (!empty($txnId) || !empty($saleCode)) {
        $rawRequests = fetch_all(
            $pdo,
            "SELECT cr.*, p.name AS product_name, p.image_url AS product_image, p.price AS product_fallback_price,
                    s.selected_color AS original_color, s.selected_size AS original_size, s.quantity, s.unit_price
             FROM customer_requests cr
             LEFT JOIN products p ON p.id = cr.product_id
             LEFT JOIN sales s ON s.id = cr.sale_item_id
             WHERE (cr.transaction_id = ? OR cr.sale_code = ?)
             ORDER BY cr.created_at DESC",
            [$txnId, $saleCode]
        );

        foreach ($rawRequests as $r) {
            if ($r['request_type'] === 'exchange') {
                $qty = (int)($r['quantity'] ?: 1);
                $origPrice = (float)($r['original_price'] > 0 ? $r['original_price'] : ($r['unit_price'] ?: $r['product_fallback_price']));
                $r['original_price'] = $origPrice;

                // Lookup replacement variant
                $where = ["name = ?", "is_archived = 0"];
                $params = [$r['product_name']];
                if (!empty($r['requested_color'])) {
                    $where[] = "color = ?";
                    $params[] = $r['requested_color'];
                }
                if (!empty($r['requested_size'])) {
                    $where[] = "size = ?";
                    $params[] = $r['requested_size'];
                }
                $repl = fetch_one($pdo, "SELECT id, name, color, size, price, stock_quantity FROM products WHERE " . implode(' AND ', $where) . " LIMIT 1", $params);
                if ($repl) {
                    $r['replacement_product_id'] = (int)$repl['id'];
                    $r['replacement_price'] = (float)$repl['price'];
                    $r['replacement_stock'] = (int)$repl['stock_quantity'];
                } else {
                    $r['replacement_price'] = (float)($r['replacement_price'] ?: $origPrice);
                    $r['replacement_stock'] = 0;
                }

                $unitDiff = $r['replacement_price'] - $origPrice;
                $r['unit_diff'] = $unitDiff;
                $r['is_lower_priced'] = ($unitDiff < -0.001);
                // Always recompute price_difference from resolved prices so old records
                // with a bad stored value (stored as full replacement price instead of delta)
                // display correctly. price_difference = additional payment = repl - orig.
                $r['price_difference'] = max(0, $unitDiff * $qty);
                $r['payment_status'] = $r['payment_status'] ?: ($r['price_difference'] > 0 ? 'Pending' : 'None');
            } elseif ($r['request_type'] === 'damage') {
                $purchasedQty = (int)($r['quantity'] ?: 1);
                $damagedQty = !empty($r['damaged_quantity']) ? (int)$r['damaged_quantity'] : 1;
                if ($damagedQty > $purchasedQty) {
                    $damagedQty = $purchasedQty;
                }
                $r['purchased_quantity'] = $purchasedQty;
                $r['damaged_quantity'] = $damagedQty;
                $r['undamaged_quantity'] = max(0, $purchasedQty - $damagedQty);

                $unitPrice = (float)($r['original_price'] > 0 ? $r['original_price'] : ($r['unit_price'] ?: $r['product_fallback_price']));
                $r['unit_price'] = $unitPrice;
                $r['replacement_value'] = $unitPrice * $damagedQty;
            }
            $requests[] = $r;
        }
    }

    echo json_encode([
        'success' => true, 
        'data' => $items,
        'transaction' => $customerInfo,
        'history' => $logs,
        'requests' => $requests
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

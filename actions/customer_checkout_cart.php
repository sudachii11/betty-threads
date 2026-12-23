 <?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

if (($_SESSION['user_type'] ?? '') !== 'customer') {
    redirect_with_message('login.php?type_tab=customer', 'Access denied. Customer only.', 'error');
}

$userId = (int)($_SESSION['user']['id'] ?? 0);
$user = function_exists('current_user') ? current_user() : null;

$customerName = trim((string)(
    $user['full_name']
    ?? $_SESSION['user']['full_name']
    ?? $_SESSION['username']
    ?? 'Customer'
));

$sellerMessage = trim($_POST['seller_message'] ?? '');

$paymentMethod = 'GCash';
$shippingMethod = in_array($_POST['shipping_method'] ?? '', ['pickup', 'delivery']) ? $_POST['shipping_method'] : 'pickup';

if ($shippingMethod === 'delivery') {
    // For Delivery: automatically use the contact number from the selected delivery address
    $deliveryPhone = trim($_POST['delivery_phone'] ?? '');
    if ($deliveryPhone === '') {
        // Fallback to customer's default address phone if available
        $defaultAddr = fetch_one($pdo, "SELECT phone FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC LIMIT 1", [$userId]);
        $deliveryPhone = trim($defaultAddr['phone'] ?? '');
    }
    $phone = $deliveryPhone !== '' ? $deliveryPhone : trim($_POST['phone_number'] ?? '');
    
    // Validate Philippine mobile number (starts with 09, exactly 11 digits, numeric only)
    if (!preg_match('/^09\d{9}$/', $phone)) {
        redirect_with_message('customer_cart.php', 'Please enter a valid Philippine mobile number starting with 09 (11 digits).', 'error');
    }
} else {
    // For Pick-up: require customer entered contact number
    $phone = trim($_POST['phone_number'] ?? '');
    // Validate Philippine mobile number (starts with 09, exactly 11 digits, numeric only)
    if (!preg_match('/^09\d{9}$/', $phone)) {
        redirect_with_message('customer_cart.php', 'Please enter a valid Philippine mobile number starting with 09 (11 digits).', 'error');
    }
}

$province = '';
$city = '';
$barangay = '';
$postalCode = '';
$streetAddress = '';
$latitude = null;
$longitude = null;

if ($shippingMethod === 'delivery') {
    $province = trim($_POST['province'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $barangay = trim($_POST['barangay'] ?? '');
    $postalCode = trim($_POST['postal_code'] ?? '');
    $streetAddress = trim($_POST['address'] ?? '');
    $latInput = trim($_POST['latitude'] ?? '');
    $lngInput = trim($_POST['longitude'] ?? '');
    $latitude = ($latInput !== '' && is_numeric($latInput)) ? (float)$latInput : null;
    $longitude = ($lngInput !== '' && is_numeric($lngInput)) ? (float)$lngInput : null;

    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    if ($firstName !== '' || $lastName !== '') {
        $customerName = trim($firstName . ' ' . $lastName);
    }
}


$referenceNo = trim($_POST['reference_no'] ?? '');

if ($referenceNo === '') {
    redirect_with_message('customer_cart.php', 'Reference number is required for GCash payment.', 'error');
}
if (strlen($referenceNo) > 21) {
    redirect_with_message('customer_cart.php', 'Reference number cannot exceed 21 characters.', 'error');
}

// Ensure reference number has not been used already in another order
$existingTxn = fetch_one($pdo, "SELECT id FROM transactions WHERE LOWER(TRIM(reference_no)) = LOWER(TRIM(?)) AND status != 'Rejected' LIMIT 1", [$referenceNo]);
if ($existingTxn) {
    redirect_with_message('customer_cart.php', 'The reference number (' . htmlspecialchars($referenceNo) . ') has already been used in another order. Please upload a unique receipt.', 'error');
}

$proofPath = null;
if (!empty($_FILES['proof_of_payment']['name'])) {
    $uploadDir = '../uploads/payment_proofs/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Support single file upload or array format if legacy client sends array
    $rawName = $_FILES['proof_of_payment']['name'];
    $rawTmp  = $_FILES['proof_of_payment']['tmp_name'];
    $rawErr  = $_FILES['proof_of_payment']['error'];

    $fileName = is_array($rawName) ? ($rawName[0] ?? '') : $rawName;
    $tmpName  = is_array($rawTmp) ? ($rawTmp[0] ?? '') : $rawTmp;
    $fileErr  = is_array($rawErr) ? ($rawErr[0] ?? UPLOAD_ERR_NO_FILE) : $rawErr;

    if ($fileErr === UPLOAD_ERR_OK && !empty($tmpName) && is_uploaded_file($tmpName)) {
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($extension, $allowed, true)) {
            $newFileName = 'proof_' . time() . '_' . mt_rand(1000, 9999) . '.' . $extension;
            if (move_uploaded_file($tmpName, $uploadDir . $newFileName)) {
                $proofPath = 'uploads/payment_proofs/' . $newFileName;
            }
        }
    }
}

if (empty($proofPath)) {
    redirect_with_message('customer_cart.php', 'Proof of payment photo is required (JPG, PNG, or WEBP only).', 'error');
}

if ($userId <= 0) {
    redirect_with_message('../login.php?type_tab=customer', 'Please log in first.', 'error');
}

$selectedIdsRaw = trim($_POST['selected_ids'] ?? '');
if ($selectedIdsRaw === '') {
    redirect_with_message('customer_cart.php', 'No items selected for checkout.', 'error');
}

$selectedIds = array_filter(array_map('intval', explode(',', $selectedIdsRaw)));
if (empty($selectedIds)) {
    redirect_with_message('customer_cart.php', 'Invalid selection.', 'error');
}

$placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
$cartRows = fetch_all(
    $pdo,
    "SELECT
        c.id AS cart_id,
        c.product_id,
        c.qty,
        c.selected_color,
        c.selected_size,
        p.name,
        p.price,
        p.stock_quantity
     FROM cart_items c
     INNER JOIN products p ON p.id = c.product_id
     WHERE c.customer_id = ? AND c.id IN ($placeholders)
     ORDER BY c.id ASC",
    array_merge([$userId], $selectedIds)
);

if (!$cartRows) {
    redirect_with_message('customer_cart.php', 'Your selection is empty or already processed.', 'error');
}

$pdo->beginTransaction();

try {
    // Generate sale code once for the entire order
    $saleCode = generateOrderID($pdo);

    $overallTotal = 0;
    $firstSaleId = null;

    foreach ($cartRows as $item) {
        $qty = (int)$item['qty'];

        $fresh = fetch_one(
            $pdo,
            'SELECT * FROM products WHERE id = ? AND is_archived = 0 FOR UPDATE',
            [(int)$item['product_id']]
        );

        if (!$fresh) {
            throw new RuntimeException('Product not found: ' . $item['name']);
        }

        if ((int)$fresh['stock_quantity'] < $qty) {
            throw new RuntimeException('Not enough stock for ' . $item['name']);
        }

        $total = (float)$item['price'] * $qty;
        $overallTotal += $total;

        $pdo->prepare(
            "INSERT INTO sales (
                sale_code,
                product_id,
                customer_id,
                customer_name,
                quantity,
                unit_price,
                total_amount,
                payment_method,
                status,
                sale_date
            ) VALUES (?,?,?,?,?,?,?,?, 'Pending', NOW())"
        )->execute([
            $saleCode,
            (int)$item['product_id'],
            $userId,
            $customerName,
            $qty,
            (float)$item['price'],
            $total,
            $paymentMethod
        ]);

        $currentSaleId = (int)$pdo->lastInsertId();
        if ($firstSaleId === null) {
            $firstSaleId = $currentSaleId;
        }
    }

    // Server-side OCR validation — soft check: only verify amount if OCR text is present
    if ($paymentMethod === 'GCash') {
        $ocrText = strtolower($_POST['ocr_text'] ?? '');
        if ($ocrText !== '') {
            $amountStr = (string)(float)$overallTotal;
            $amountFormatted = number_format($overallTotal, 2, '.', '');
            $normalizedOcr = str_replace(',', '', $ocrText);
            if (strpos($normalizedOcr, $amountStr) === false && strpos($normalizedOcr, $amountFormatted) === false) {
                throw new RuntimeException('The checkout total (₱' . $amountFormatted . ') does not match the amount on the uploaded receipt.');
            }
        }
        // Note: if OCR text is empty it means Tesseract could not scan the image;
        // proof image was still uploaded and will be verified manually by the admin.
    }

    // Insert ONE transaction for the entire order
    $reference = 'REF-' . strtoupper(substr(md5(uniqid((string)$userId, true)), 0, 10));
    $insertTransaction = $pdo->prepare(
        "INSERT INTO transactions (
            sale_id,
            customer_id,
            customer_name,
            customer_phone,
            reference_no,
            amount,
            proof_path,
            proof_label,
            shipping_method,
            delivery_address,
            province,
            city,
            barangay,
            postal_code,
            latitude,
            longitude,
            seller_message,
            fulfillment_status,
            status,
            transaction_date
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'Verified','Pending', NOW())"
    );

    $insertTransaction->execute([
        $firstSaleId,
        $userId,
        $customerName,
        $phone !== '' ? $phone : null,
        $referenceNo !== '' ? $referenceNo : $reference,
        $overallTotal,
        $proofPath,
        $proofLabel,
        $shippingMethod,
        $streetAddress !== '' ? $streetAddress : null,
        $province !== '' ? $province : null,
        $city !== '' ? $city : null,
        $barangay !== '' ? $barangay : null,
        $postalCode !== '' ? $postalCode : null,
        $latitude,
        $longitude,
        $sellerMessage !== '' ? $sellerMessage : null
    ]);

    $pdo->prepare("DELETE FROM cart_items WHERE customer_id = ? AND id IN ($placeholders)")->execute(array_merge([$userId], $selectedIds));

    // Optionally save the new delivery address to the customer's address book
    if ($shippingMethod === 'delivery' && ($_POST['save_new_address'] ?? '0') === '1'
        && !empty($streetAddress) && !empty($city)) {
        $addrFirstName = $firstName ?? trim($_POST['first_name'] ?? '');
        $addrLastName  = $lastName  ?? trim($_POST['last_name']  ?? '');
        $dupCheck = $pdo->prepare(
            "SELECT id FROM customer_addresses WHERE customer_id = ? AND address = ? AND city = ? AND barangay = ? LIMIT 1"
        );
        $dupCheck->execute([$userId, $streetAddress, $city, $barangay]);
        if (!$dupCheck->fetch()) {
            $pdo->prepare(
                "INSERT INTO customer_addresses
                 (customer_id, first_name, last_name, phone, address, province, city, barangay, postal_code, latitude, longitude, is_default)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)"
            )->execute([
                $userId, $addrFirstName, $addrLastName, $phone,
                $streetAddress, $province, $city, $barangay, $postalCode,
                $latitude, $longitude
            ]);
        }
    }

    log_activity($pdo, 'Sale Confirmed', 'Customer checkout was completed by system.', 'payments');

    // Notify Admin of new payment
    add_system_notification(
        $pdo,
        'admin',
        'New Payment Verification',
        "Customer {$user['full_name']} submitted payment for Order {$saleCode}. Please verify.",
        'payment',
        $saleCode
    );
    
    send_admin_notification_email(
        'New Customer Order & Payment',
        "Customer {$user['full_name']} submitted payment for an order. Please verify.",
        [
            'Customer Name' => $user['full_name'],
            'Order' => $saleCode,
            'Total Amount' => money($overallTotal)
        ],
        'Normal',
        'Review Payment',
        '../sales.php'
    );

    // Notify Customer of order receipt/confirmation
    add_notification(
        $pdo,
        $userId,
        'Order Received',
        "Thank you for your order ({$saleCode})! We have received your payment submission and will verify it shortly.",
        'order',
        $saleCode
    );

    $pdo->commit();

    redirect_with_message('customer_order.php', 'Transaction completed successfully.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    redirect_with_message('customer_cart.php', 'Checkout failed: ' . $e->getMessage(), 'error');
}
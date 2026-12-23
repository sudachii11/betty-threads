<?php
require_once 'config/database.php';
require_once 'includes/layout.php';
require_once 'includes/invoice_helper.php';

if (session_status() === PHP_SESSION_NONE) session_start();

require_login();

$userType = strtolower($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? '');
if (!in_array($userType, ['admin', 'staff', 'customer'])) {
    redirect_with_message('login.php', 'Access denied.', 'error');
}

$saleCode = trim($_GET['sale_code'] ?? '');
$txnId = (int)($_GET['id'] ?? $_GET['txn_id'] ?? 0);

if (!$saleCode && $txnId > 0) {
    $txnRow = fetch_one($pdo, "
        SELECT s.sale_code 
        FROM transactions t
        LEFT JOIN sales s ON s.id = t.sale_id
        WHERE t.id = ?
        LIMIT 1
    ", [$txnId]);
    if ($txnRow && !empty($txnRow['sale_code'])) {
        $saleCode = $txnRow['sale_code'];
    }
}

if (!$saleCode) {
    redirect_with_message($userType === 'customer' ? 'customer_order.php' : ($userType === 'staff' ? 'staff_products.php' : 'products.php'), 'No invoice found.', 'error');
}

// Fetch all items for this sale
$saleItems = fetch_all($pdo,
    "SELECT s.*, p.name AS product_name, p.image_url, p.color, p.size
     FROM sales s
     LEFT JOIN products p ON p.id = s.product_id
     WHERE s.sale_code = ?
     ORDER BY s.id ASC",
    [$saleCode]
);

if (empty($saleItems)) {
    redirect_with_message($userType === 'customer' ? 'customer_order.php' : ($userType === 'staff' ? 'staff_products.php' : 'products.php'), 'Invoice not found.', 'error');
}

// Ensure customer can only view their own invoice
if ($userType === 'customer' && (int)$saleItems[0]['customer_id'] !== (int)($_SESSION['user']['id'] ?? 0)) {
    redirect_with_message('customer_order.php', 'Access denied to this invoice.', 'error');
}

// Fetch transaction details (by direct link or through any sale item with matching sale_code)
$transaction = fetch_one($pdo,
    "SELECT t.* FROM transactions t
     WHERE t.sale_id IN (SELECT id FROM sales WHERE sale_code = ?)
     LIMIT 1",
    [$saleCode]
);

// Deterministic, centralized invoice numbering
$invoiceNumber = get_invoice_number_for_sale($pdo, $saleCode);

// Registered business information from settings
$businessInfo = get_invoice_business_info($pdo);

// Separate sale items by exchange status
$exchangedItems  = array_filter($saleItems, fn($i) => strtolower($i['status']) === 'exchanged');
$regularItems    = array_filter($saleItems, fn($i) => strtolower($i['status']) !== 'exchanged');
$hasExchangeItems = !empty($exchangedItems);
// Has replacements when there are both returned (Exchanged) and current (Completed) rows
$hasReplacements  = $hasExchangeItems && !empty($regularItems);

$firstItem     = $saleItems[0];
$customerName  = $firstItem['customer_name'] ?? 'Walk-in Customer';
$paymentMethod = $firstItem['payment_method'] ?? 'Cash';
$saleDate      = $firstItem['sale_date'] ?? date('Y-m-d H:i:s');
$reference     = $transaction['reference_no'] ?? 'N/A';
$status        = $firstItem['status'] ?? 'Completed';

// Customer details (address, phone if transaction row has them)
$customerPhone   = !empty($transaction['customer_phone']) ? trim($transaction['customer_phone']) : '';
$deliveryAddress = !empty($transaction['delivery_address']) ? trim($transaction['delivery_address']) : '';

// Calculate totals — exclude 'Exchanged' rows (returned items) to avoid double-counting
$grossTotal = 0.0;
foreach ($saleItems as $item) {
    if (strtolower($item['status']) !== 'exchanged') {
        $grossTotal += (float)$item['total_amount'];
    }
}

// VAT breakdown (12% standard Philippine VAT rate, VAT-inclusive pricing)
$vatBreakdown = calculate_vat_breakdown($grossTotal, 0.12);
$vatableSales = $vatBreakdown['vatable_sales'];
$vatAmount    = $vatBreakdown['vat_amount'];
$totalDue     = $vatBreakdown['total_due'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Invoice <?= htmlspecialchars($invoiceNumber) ?> | Betty Threads</title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png" />
    <link rel="shortcut icon" href="assets/images/favicon.png" type="image/x-icon" />
    <link rel="apple-touch-icon" href="assets/images/favicon.png" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f1f5f9;
            color: #000;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 2rem 1rem;
        }

        /* ── Screen-only controls ── */
        .screen-controls {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            max-width: 480px;
            margin-bottom: 1.25rem;
            gap: 1rem;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.8rem;
            font-weight: 700;
            color: #333;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            background: #e2e8f0;
            transition: background 0.15s;
        }
        .back-btn:hover { background: #cbd5e1; }

        .print-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            font-weight: 800;
            color: #fff;
            background: #000;
            padding: 0.6rem 1.4rem;
            border-radius: 9999px;
            border: 1px solid #000;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(0,0,0,0.15);
            transition: transform 0.15s, box-shadow 0.15s;
            letter-spacing: 0.02em;
        }
        .print-btn:hover { transform: translateY(-1px); background: #222; }
        .print-btn:active { transform: scale(0.97); }

        /* ── Invoice card (Black and White Professional Thermal-Compatible) ── */
        .invoice-card {
            width: 100%;
            max-width: 480px;
            background: #fff;
            color: #000;
            border: 1px solid #000;
            border-radius: 0.75rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
            overflow: hidden;
            padding: 1.75rem 1.5rem;
        }

        /* Header */
        .invoice-header {
            text-align: center;
            padding-bottom: 1rem;
            border-bottom: 1.5px solid #000;
        }
        .invoice-header .business-name {
            font-size: 1.4rem;
            font-weight: 900;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            line-height: 1.2;
        }
        .invoice-header .business-meta {
            font-size: 0.72rem;
            font-weight: 500;
            color: #222;
            line-height: 1.45;
            margin-top: 0.35rem;
        }
        .invoice-header .tax-reg-badge {
            display: inline-block;
            margin-top: 0.4rem;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            border: 1px solid #000;
            padding: 0.15rem 0.6rem;
            border-radius: 4px;
        }
        .invoice-header .doc-title-wrap {
            margin-top: 0.85rem;
            padding-top: 0.6rem;
            border-top: 1px dashed #666;
        }
        .invoice-header .doc-title {
            font-size: 1.15rem;
            font-weight: 900;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }
        .invoice-header .invoice-no-box {
            font-size: 0.95rem;
            font-weight: 800;
            font-family: monospace;
            margin-top: 0.2rem;
            letter-spacing: 0.05em;
        }

        /* Body metadata */
        .invoice-body {
            padding-top: 1rem;
        }
        .meta-grid {
            border-bottom: 1px dashed #666;
            padding-bottom: 0.85rem;
            margin-bottom: 1rem;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 0.5rem;
            padding: 0.2rem 0;
            font-size: 0.78rem;
        }
        .meta-label {
            font-weight: 600;
            color: #333;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            flex-shrink: 0;
            font-size: 0.72rem;
        }
        .meta-value {
            font-weight: 700;
            color: #000;
            text-align: right;
            word-break: break-word;
        }
        .meta-value.mono {
            font-family: monospace;
        }

        /* Items section */
        .section-header {
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #000;
            margin-bottom: 0.5rem;
            border-bottom: 1px solid #000;
            padding-bottom: 0.25rem;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.78rem;
            margin-bottom: 0.85rem;
        }
        .items-table th {
            font-size: 0.68rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #000;
            padding: 0.35rem 0.25rem;
            border-bottom: 1px solid #000;
            text-align: left;
        }
        .items-table th.text-center, .items-table td.text-center { text-align: center; }
        .items-table th.text-right, .items-table td.text-right { text-align: right; }
        .items-table td {
            padding: 0.45rem 0.25rem;
            vertical-align: top;
            color: #000;
            border-bottom: 1px dotted #ccc;
        }
        .items-table .item-name {
            font-weight: 700;
            display: block;
            line-height: 1.25;
        }
        .items-table .item-variant {
            font-size: 0.68rem;
            color: #444;
            margin-top: 0.1rem;
        }

        /* Returned / Exchanged rows */
        .item-returned td {
            text-decoration: line-through;
            color: #555;
        }
        .item-badge {
            text-decoration: none;
            display: inline-block;
            font-size: 0.6rem;
            font-weight: 800;
            border: 1px solid #000;
            padding: 0.05rem 0.35rem;
            border-radius: 3px;
            margin-left: 0.25rem;
            text-transform: uppercase;
            vertical-align: middle;
        }

        /* Totals & Tax Box */
        .tax-summary-box {
            border-top: 1.5px solid #000;
            border-bottom: 1.5px solid #000;
            padding: 0.65rem 0;
            margin-top: 0.85rem;
            margin-bottom: 0.85rem;
        }
        .tax-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.78rem;
            padding: 0.2rem 0;
            color: #111;
        }
        .tax-row.bold {
            font-weight: 700;
            color: #000;
        }
        .tax-row.total-due {
            border-top: 1px dashed #000;
            margin-top: 0.4rem;
            padding-top: 0.5rem;
            font-size: 0.95rem;
            font-weight: 900;
            color: #000;
        }

        /* Footer */
        .invoice-footer {
            text-align: center;
            padding-top: 0.85rem;
            border-top: 1px dashed #666;
            margin-top: 0.5rem;
        }
        .invoice-footer .thank-you {
            font-size: 0.82rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-bottom: 0.25rem;
        }
        .invoice-footer .footer-note {
            font-size: 0.65rem;
            color: #333;
            line-height: 1.45;
        }
        .invoice-footer .claim-disclaimer {
            font-size: 0.6rem;
            color: #555;
            margin-top: 0.5rem;
            font-style: italic;
        }

        /* ── Print styles (Clean Black and White, Thermal & Sheet Compatible) ── */
        @media print {
            @page {
                margin: 5mm;
                size: auto;
            }
            body {
                background: #fff !important;
                color: #000 !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .screen-controls {
                display: none !important;
            }
            .invoice-card {
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                max-width: 100% !important;
                padding: 0 !important;
                width: 100% !important;
            }
            .invoice-header, .tax-summary-box, .section-header, .items-table th {
                border-color: #000 !important;
            }
        }
    </style>
</head>
<body>

<?php $isModal = !empty($_GET['modal']); ?>
<?php if (!$isModal): ?>
<!-- Screen-only controls -->
<div class="screen-controls">
    <a href="<?= $userType === 'customer' ? 'customer_order.php' : ($userType === 'staff' ? 'staff_products.php' : 'products.php') ?>" class="back-btn">
        ← Back to <?= $userType === 'customer' ? 'Orders' : ($userType === 'staff' ? 'Sales' : 'Products') ?>
    </a>
    <button class="print-btn" onclick="window.print()">
        🖨 Print Invoice
    </button>
</div>
<?php endif; ?>

<!-- Sales Invoice Card -->
<div class="invoice-card">

    <!-- Business & Document Header -->
    <div class="invoice-header">
        <div class="business-name"><?= htmlspecialchars($businessInfo['business_name']) ?></div>
        <div class="business-meta">
            <?= htmlspecialchars($businessInfo['business_address']) ?><br>
            <?php if (!empty($businessInfo['business_phone'])): ?>
                Tel/Mobile: <?= htmlspecialchars($businessInfo['business_phone']) ?><br>
            <?php endif; ?>
            <?php if (!empty($businessInfo['business_tin'])): ?>
                TIN: <?= htmlspecialchars($businessInfo['business_tin']) ?> · 
            <?php endif; ?>
            <?= htmlspecialchars($businessInfo['vat_registration_info']) ?>
        </div>

        <div class="doc-title-wrap">
            <div class="doc-title">SALES INVOICE</div>
            <div class="invoice-no-box">NO: <?= htmlspecialchars($invoiceNumber) ?></div>
        </div>
    </div>

    <!-- Invoice Details & Customer Info -->
    <div class="invoice-body">
        <div class="meta-grid">
            <div class="meta-row">
                <span class="meta-label">Date & Time</span>
                <span class="meta-value"><?= date('F d, Y — h:i A', strtotime($saleDate)) ?></span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Customer</span>
                <span class="meta-value"><?= htmlspecialchars($customerName) ?></span>
            </div>
            <?php if ($customerPhone): ?>
            <div class="meta-row">
                <span class="meta-label">Contact No.</span>
                <span class="meta-value"><?= htmlspecialchars($customerPhone) ?></span>
            </div>
            <?php endif; ?>
            <?php if ($deliveryAddress): ?>
            <div class="meta-row">
                <span class="meta-label">Address</span>
                <span class="meta-value"><?= htmlspecialchars($deliveryAddress) ?></span>
            </div>
            <?php endif; ?>
            <div class="meta-row">
                <span class="meta-label">Sale Code (Ref)</span>
                <span class="meta-value mono"><?= htmlspecialchars($saleCode) ?></span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Payment Method</span>
                <span class="meta-value"><?= htmlspecialchars($paymentMethod) ?></span>
            </div>
            <?php if (!empty($reference) && $reference !== 'N/A'): ?>
            <div class="meta-row">
                <span class="meta-label">Payment Ref.</span>
                <span class="meta-value mono"><?= htmlspecialchars($reference) ?></span>
            </div>
            <?php endif; ?>
            <div class="meta-row">
                <span class="meta-label">Status</span>
                <span class="meta-value"><?= htmlspecialchars($status) ?></span>
            </div>
        </div>

        <!-- Purchased Products -->
        <div class="section-header">Purchased Products</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width:50%;">Description</th>
                    <th class="text-center" style="width:14%;">Qty</th>
                    <th class="text-right" style="width:18%;">Unit Price</th>
                    <th class="text-right" style="width:18%;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Variant label builder
                $buildVariant = function(array $item): string {
                    $vAttrs = [];
                    $pColor = trim($item['color'] ?? $item['selected_color'] ?? '');
                    $pSize  = trim($item['size']  ?? $item['selected_size']  ?? '');
                    if ($pColor !== '' && strtolower($pColor) !== 'undecided') $vAttrs[] = ucfirst($pColor);
                    if ($pSize !== '') $vAttrs[] = $pSize;
                    return implode(' · ', $vAttrs);
                };

                // Split items into original vs exchanged
                $nonExchanged = array_values(array_filter($saleItems, fn($i) => strtolower($i['status']) !== 'exchanged'));
                $exchanged    = array_values(array_filter($saleItems, fn($i) => strtolower($i['status']) === 'exchanged'));
                $isExchangeOrder = !empty($exchanged);

                $minExchangeId  = $isExchangeOrder ? min(array_column($exchanged, 'id')) : PHP_INT_MAX;
                $baseItems      = $isExchangeOrder ? array_filter($nonExchanged, fn($i) => (int)$i['id'] < $minExchangeId) : $nonExchanged;
                $replacements   = $isExchangeOrder ? array_filter($nonExchanged, fn($i) => (int)$i['id'] >= $minExchangeId) : [];
                ?>

                <?php foreach ($baseItems as $item): ?>
                <tr>
                    <td>
                        <span class="item-name"><?= htmlspecialchars($item['product_name'] ?? 'Item') ?></span>
                        <?php $variant = $buildVariant($item); ?>
                        <?php if ($variant): ?>
                            <span class="item-variant"><?= htmlspecialchars($variant) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center"><?= (int)$item['quantity'] ?></td>
                    <td class="text-right">₱<?= number_format((float)$item['unit_price'], 2) ?></td>
                    <td class="text-right">₱<?= number_format((float)$item['total_amount'], 2) ?></td>
                </tr>
                <?php endforeach; ?>

                <?php if ($isExchangeOrder): ?>
                    <?php foreach ($exchanged as $item): ?>
                    <tr class="item-returned">
                        <td>
                            <span class="item-name">
                                <?= htmlspecialchars($item['product_name'] ?? 'Item') ?>
                                <span class="item-badge">Returned</span>
                            </span>
                            <?php $variant = $buildVariant($item); ?>
                            <?php if ($variant): ?>
                                <span class="item-variant"><?= htmlspecialchars($variant) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center"><?= (int)$item['quantity'] ?></td>
                        <td class="text-right">₱<?= number_format((float)$item['unit_price'], 2) ?></td>
                        <td class="text-right">₱<?= number_format((float)$item['total_amount'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ($isExchangeOrder && !empty($replacements)): ?>
        <div class="section-header" style="margin-top:0.75rem;">Exchange / Replacement Items</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width:50%;">Replacement Item</th>
                    <th class="text-center" style="width:14%;">Qty</th>
                    <th class="text-right" style="width:18%;">Unit Price</th>
                    <th class="text-right" style="width:18%;">Net Adj.</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($replacements as $item): ?>
                <tr>
                    <td>
                        <span class="item-name">
                            <?= htmlspecialchars($item['product_name'] ?? 'Item') ?>
                            <span class="item-badge">Replacement</span>
                        </span>
                        <?php $variant = $buildVariant($item); ?>
                        <?php if ($variant): ?>
                            <span class="item-variant"><?= htmlspecialchars($variant) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center"><?= (int)$item['quantity'] ?></td>
                    <td class="text-right">₱<?= number_format((float)$item['unit_price'], 2) ?></td>
                    <td class="text-right"><?php
                        $adj = (float)$item['total_amount'];
                        if ($adj > 0)      echo '+₱' . number_format($adj, 2);
                        elseif ($adj < 0)  echo '−₱' . number_format(abs($adj), 2);
                        else               echo '₱0.00';
                    ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <!-- Tax & VAT Breakdown (Philippine Standard 12% VAT) -->
        <div class="tax-summary-box">
            <div class="tax-row">
                <span>VATable Sales</span>
                <span>₱<?= number_format($vatableSales, 2) ?></span>
            </div>
            <div class="tax-row">
                <span>VAT-Exempt Sales</span>
                <span>₱0.00</span>
            </div>
            <div class="tax-row">
                <span>Zero-Rated Sales</span>
                <span>₱0.00</span>
            </div>
            <div class="tax-row bold">
                <span>VAT (12%)</span>
                <span>₱<?= number_format($vatAmount, 2) ?></span>
            </div>
            <div class="tax-row total-due">
                <span>TOTAL AMOUNT DUE</span>
                <span>₱<?= number_format($totalDue, 2) ?></span>
            </div>
        </div>

    </div><!-- /.invoice-body -->

    <!-- Footer -->
    <div class="invoice-footer">
        <p class="thank-you">Thank you for your business!</p>
    </div>

</div><!-- /.invoice-card -->

</body>
</html>

<?php
date_default_timezone_set('Asia/Manila');

require_once 'config/database.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

// Admin access only
$userType = strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? ''));
if ($userType !== 'admin') {
    header('Location: login.php?message=' . urlencode('Access denied. Admin only.') . '&type=error&type_tab=admin');
    exit;
}

$type = trim($_GET['type'] ?? 'stock_summary');
if (!in_array($type, ['stock_summary', 'daily_restock'], true)) {
    $type = 'stock_summary';
}

$selectedDate = trim($_GET['date'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
    $selectedDate = date('Y-m-d');
}

$exportFormat = trim($_GET['export'] ?? '');

$generatedBy = $_SESSION['user']['full_name'] ?? 'Admin';
$generatedAt = date('F d, Y h:i A');



// ==========================================
// 1. DATA GATHERING: STOCK SUMMARY REPORT
// ==========================================
if ($type === 'stock_summary') {
    $pageTitle = 'Stock Summary Report';
    $reportTitle = 'INVENTORY STOCK SUMMARY REPORT';
    $reportSubtitle = 'Admin Portal — Current Inventory & Stock Status';

    $products = fetch_all($pdo, "
        SELECT id, product_id_code, item_code, name, category, color, size, details, price, stock_quantity, max_stock
        FROM products
        WHERE is_archived = 0
        ORDER BY category ASC, name ASC, id ASC
    ");

    $totalProducts = count($products);
    $totalStockUnits = 0;
    $availableStockCount = 0;
    $sufficientStockCount = 0;
    $lowStockCount = 0;
    $criticalStockCount = 0;
    $outOfStockCount = 0;

    foreach ($products as &$p) {
        $qty = (int)($p['stock_quantity'] ?? 0);
        $totalStockUnits += $qty;
        $status = stock_status($p);
        $p['computed_status'] = $status;

        if ($qty > 0) {
            $availableStockCount++;
        }
        match ($status) {
            'Out of Stock' => $outOfStockCount++,
            'Critical'     => $criticalStockCount++,
            'Low'          => $lowStockCount++,
            default        => $sufficientStockCount++, // 'Efficient'
        };
    }
    unset($p);
}

// ==========================================
// 2. DATA GATHERING: DAILY RESTOCKING REPORT
// ==========================================
else {
    $pageTitle = 'Daily Inventory / Restocking Report';
    $reportTitle = 'DAILY INVENTORY & RESTOCKING REPORT';
    $reportSubtitle = 'Admin Portal — Restock Activity for ' . date('F d, Y', strtotime($selectedDate));

    // Fetch restock records for the selected date from restocking_history
    $historyRows = fetch_all($pdo, "
        SELECT r.id, r.product_id, r.previous_stock, r.quantity_added, r.updated_stock,
               r.user_id, r.user_type, r.recorded_by, r.notes, r.created_at,
               p.product_id_code, p.item_code, p.name AS product_name, p.category, p.color, p.size,
               u.full_name AS user_full_name, u.username AS user_username
        FROM restocking_history r
        LEFT JOIN products p ON r.product_id = p.id
        LEFT JOIN users u ON r.user_id = u.id
        WHERE DATE(r.created_at) = ?
        ORDER BY r.created_at ASC, r.id ASC
    ", [$selectedDate]);

    $restockItems = [];
    $totalRestockRecords = 0;
    $totalQuantityAdded = 0;

    if (!empty($historyRows)) {
        foreach ($historyRows as $row) {
            $recorder = !empty($row['recorded_by'])
                ? $row['recorded_by']
                : (!empty($row['user_full_name'])
                    ? $row['user_full_name']
                    : (!empty($row['user_username'])
                        ? $row['user_username']
                        : ucfirst($row['user_type'] ?? 'Admin')));

            $qtyAdded = (int)$row['quantity_added'];
            $prevStock = (int)$row['previous_stock'];
            $updStock = (int)$row['updated_stock'];

            $restockItems[] = [
                'time'          => date('h:i A', strtotime($row['created_at'])),
                'product_id'    => $row['product_id_code'] ?? '—',
                'item_code'     => $row['item_code'] ?? '—',
                'name'          => $row['product_name'] ?? 'Unknown Product',
                'category'      => $row['category'] ?? 'General',
                'color'         => $row['color'] ?? '',
                'size'          => $row['size'] ?? '',
                'previous_stock'=> $prevStock,
                'qty_added'     => $qtyAdded,
                'updated_stock' => $updStock,
                'recorded_by'   => $recorder,
            ];

            $totalRestockRecords++;
            $totalQuantityAdded += $qtyAdded;
        }
    } else {
        // Fallback for legacy dates prior to restocking_history table
        $logs = fetch_all($pdo, "
            SELECT a.id, a.user_id, a.user_type, a.title, a.details, a.created_at,
                   u.full_name AS recorder_name, u.system_id AS recorder_system_id
            FROM activity_logs a
            LEFT JOIN users u ON a.user_id = u.id
            WHERE DATE(a.created_at) = ?
              AND a.title = 'Product Restocked'
            ORDER BY a.created_at ASC, a.id ASC
        ", [$selectedDate]);

        foreach ($logs as $log) {
            $detailsText = (string)$log['details'];
            // Pattern: (Admin|Staff) added (\d+) units to "([^"]+)"
            if (preg_match('/added\s+(\d+)\s+units\s+to\s+"([^"]+)"/i', $detailsText, $m)) {
                $qtyAdded = (int)$m[1];
                $prodName = trim($m[2]);

                $pInfo = fetch_one($pdo, "
                    SELECT id, product_id_code, item_code, name, category, color, size, stock_quantity, max_stock
                    FROM products
                    WHERE LOWER(TRIM(name)) = LOWER(TRIM(?))
                    LIMIT 1
                ", [$prodName]);

                $recorder = !empty($log['recorder_name'])
                    ? $log['recorder_name']
                    : (ucfirst($log['user_type'] ?? 'Admin'));

                $currentStock = (int)($pInfo['stock_quantity'] ?? 0);
                $previousStock = max(0, $currentStock - $qtyAdded);
                $updatedStock = $currentStock;

                $restockItems[] = [
                    'time'          => date('h:i A', strtotime($log['created_at'])),
                    'product_id'    => $pInfo['product_id_code'] ?? '—',
                    'item_code'     => $pInfo['item_code'] ?? '—',
                    'name'          => $prodName,
                    'category'      => $pInfo['category'] ?? 'General',
                    'color'         => $pInfo['color'] ?? '',
                    'size'          => $pInfo['size'] ?? '',
                    'previous_stock'=> $previousStock,
                    'qty_added'     => $qtyAdded,
                    'updated_stock' => $updatedStock,
                    'recorded_by'   => $recorder,
                ];

                $totalRestockRecords++;
                $totalQuantityAdded += $qtyAdded;
            }
        }
    }
}

// ==========================================
// 3. EXCEL EXPORT (Server-side header handler)
// ==========================================
if ($exportFormat === 'excel') {
    $filename = ($type === 'stock_summary')
        ? 'stock_summary_report_' . date('Y-m-d') . '.xls'
        : 'daily_restock_report_' . $selectedDate . '.xls';

    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($pageTitle) ?> &mdash; Betty Threads</title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png" />
    <link rel="shortcut icon" href="assets/images/favicon.png" type="image/x-icon" />
    <link rel="apple-touch-icon" href="assets/images/favicon.png" />
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            color: #000;
            background: #e8e8e8;
        }

        /* ── SCREEN TOOLBAR ── */
        .toolbar {
            background: #fff;
            border-bottom: 2px solid #000;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            position: sticky;
            top: 0;
            z-index: 50;
            flex-wrap: wrap;
        }

        .toolbar-title {
            font-size: 13px;
            font-weight: bold;
            letter-spacing: .5px;
            min-width: 0;
        }

        .toolbar-actions { 
            display: flex; 
            gap: 8px; 
            align-items: center; 
            flex-wrap: wrap; 
        }

        .btn {
            font-family: Arial, sans-serif;
            font-size: 11px;
            font-weight: bold;
            padding: 8px 14px;
            border: 2px solid #000;
            background: #fff;
            cursor: pointer;
            text-decoration: none;
            color: #000;
            letter-spacing: .3px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border-radius: 0;
            transition: opacity .15s;
            white-space: nowrap;
        }

        .btn:hover { opacity: .8; }

        .btn-primary {
            background: #000;
            color: #fff;
        }

        .btn-excel {
            background: #107c41;
            border-color: #107c41;
            color: #fff;
        }

        /* ── PAGE WRAPPER ── */
        .page-wrap {
            max-width: 1040px;
            margin: 24px auto 60px;
            padding: 0 16px;
            width: 100%;
        }

        /* ── REPORT SHEET ── */
        .sheet {
            background: #fff;
            border: 1px solid #bbb;
            padding: 40px 48px;
            box-shadow: 0 4px 20px rgba(0,0,0,.08);
            box-sizing: border-box;
            width: 100%;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        /* ── TABLE RESPONSIVE WRAPPER ── */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 24px;
            display: block;
        }

        .table-responsive::-webkit-scrollbar {
            height: 6px;
        }
        .table-responsive::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        .table-responsive::-webkit-scrollbar-thumb {
            background: #ccc;
            border-radius: 3px;
        }

        /* ── DOCUMENT HEADER ── */
        .doc-header {
            border-bottom: 3px solid #000;
            padding-bottom: 16px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            flex-wrap: wrap;
        }

        .doc-header-left h1 {
            font-size: 22px;
            font-weight: bold;
            letter-spacing: -0.5px;
            text-transform: uppercase;
        }

        .doc-header-left p {
            font-size: 11px;
            color: #555;
            margin-top: 3px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .doc-header-right {
            text-align: right;
            font-size: 12px;
            line-height: 1.7;
        }

        .doc-header-right strong {
            display: block;
            font-size: 13px;
            font-weight: bold;
        }

        /* ── META TABLE ── */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
            font-size: 12px;
        }

        .meta-table td {
            padding: 5px 10px 5px 0;
            border-bottom: 1px solid #ddd;
        }

        .meta-table td:first-child {
            font-weight: bold;
            width: 150px;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: .5px;
            color: #555;
        }

        .meta-table tr:last-child td { border-bottom: none; }

        /* ── SECTION LABEL ── */
        .section-label {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: #555;
            border-bottom: 1px solid #000;
            padding-bottom: 5px;
            margin-bottom: 0;
        }

        /* ── SUMMARY TABLE ── */
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 28px;
            font-size: 13px;
        }

        .summary-table th {
            background: #000;
            color: #fff;
            text-align: left;
            padding: 8px 12px;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: bold;
        }

        .summary-table td {
            padding: 9px 12px;
            border-bottom: 1px solid #ddd;
        }

        .summary-table tr:last-child td { border-bottom: none; }

        .summary-table .val {
            font-weight: bold;
            font-size: 14px;
        }

        /* ── DATA TABLE ── */
        .report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
            margin-bottom: 0;
            table-layout: auto;
            min-width: 780px;
        }

        .report-table thead {
            display: table-header-group;
        }

        .report-table thead tr {
            background: #000;
            page-break-inside: avoid;
        }

        .report-table thead th {
            color: #fff;
            padding: 9px 10px;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: .8px;
            font-weight: bold;
            text-align: left;
            white-space: nowrap;
        }

        .report-table thead th.text-right { text-align: right; }
        .report-table thead th.text-center { text-align: center; }

        .report-table tbody tr {
            border-bottom: 1px solid #ddd;
            page-break-inside: avoid;
        }
        .report-table tbody tr:nth-child(even) { background: #f8f8f8; }
        .report-table tbody tr:last-child { border-bottom: 2px solid #000; }

        .report-table tbody td {
            padding: 8px 10px;
            vertical-align: middle;
            white-space: nowrap;
        }

        .report-table tbody td.text-right { text-align: right; }
        .report-table tbody td.text-center { text-align: center; }

        .report-table .num { color: #888; font-size: 10px; }
        .report-table .mono { font-family: 'Courier New', monospace; font-size: 11px; }
        .report-table .bold { font-weight: bold; }
        .report-table .sub  { font-size: 10px; color: #777; margin-top: 1px; }

        /* Status Pills (print-friendly) */
        .status-badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: .5px;
            border-radius: 3px;
            white-space: nowrap;
        }
        .status-efficient { background: #e6f7ed; color: #15803d; border: 1px solid #86efac; }
        .status-low { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
        .status-critical { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        .status-out_of_stock { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }

        /* ── GRAND TOTAL ROW ── */
        .grand-total {
            background: #000 !important;
            border-bottom: none !important;
            page-break-inside: avoid;
        }
        .grand-total td {
            color: #fff !important;
            font-weight: bold;
            font-size: 12px;
            padding: 10px 8px;
            border-bottom: none !important;
        }
        .grand-total td.text-right {
            text-align: right;
            font-size: 13px;
        }

        /* ── DOCUMENT FOOTER ── */
        .doc-footer {
            margin-top: 28px;
            border-top: 2px solid #000;
            padding-top: 14px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            page-break-inside: avoid;
        }

        .doc-footer-note { font-size: 10px; color: #555; line-height: 1.7; }
        .doc-footer-sig { text-align: right; font-size: 11px; white-space: nowrap; }
        .doc-footer-sig .sig-line {
            margin-top: 32px;
            border-top: 1px solid #000;
            padding-top: 4px;
            font-size: 10px;
            color: #555;
        }

        /* ── EMPTY STATE ── */
        .empty { padding: 40px; text-align: center; color: #777; font-size: 13px; }

        /* ── RESPONSIVE MEDIA QUERIES (SCREEN) ── */
        @media screen and (max-width: 768px) {
            body {
                font-size: 12px;
                background: #f0f0f0;
                overflow-x: hidden;
            }
            .page-wrap {
                margin: 10px auto 30px;
                padding: 0 4px;
                width: 100%;
                box-sizing: border-box;
            }
            .sheet {
                padding: 16px 10px;
                border-radius: 6px;
                width: 100%;
                box-sizing: border-box;
            }
            .table-responsive {
                width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                margin-left: 0;
                margin-right: 0;
            }
            .report-table {
                min-width: 780px !important;
            }
            .doc-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            .doc-header-right {
                text-align: left;
            }
            .doc-footer {
                flex-direction: column;
                gap: 16px;
            }
            .doc-footer-sig {
                text-align: left;
            }
            .summary-table {
                font-size: 12px;
            }
            .summary-table th, .summary-table td {
                padding: 7px 8px;
            }
        }

        /* ── PRINT STYLES ── */
        /*
           Do NOT hardcode a paper size or orientation in @page.
           Using 'size: auto;' allows the browser print dialog to dictate
           the selected paper size (A4, Letter, Legal, A5, etc.),
           orientation (Portrait or Landscape), margins, and printer options.
        */
        @page {
            size: auto;
            margin: 10mm;
        }

        @media print {
            html, body {
                background: #fff !important;
                font-size: 11px !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }
            .toolbar { display: none !important; }
            .page-wrap {
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
            }
            .sheet {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }
            .report-table tbody tr:nth-child(even) { background: #f8f8f8 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .report-table thead tr, .grand-total { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .summary-table th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .status-badge { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            table { page-break-inside: auto; width: 100% !important; }
            tr { page-break-inside: avoid; page-break-after: auto; }
            thead { display: table-header-group !important; }
            tfoot { display: table-footer-group !important; }
            .table-responsive {
                overflow: visible !important;
                display: block !important;
                width: 100% !important;
                margin-bottom: 0 !important;
            }
            .report-table {
                min-width: 100% !important;
            }
            .report-table thead th,
            .report-table tbody td {
                white-space: normal !important;
                word-break: break-word !important;
            }
            .doc-header, .meta-table, .summary-table, .doc-footer, .section-label {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

<!-- SCREEN-ONLY TOOLBAR -->
<div class="toolbar">
    <div class="toolbar-title">BETTY THREADS &mdash; <?= htmlspecialchars(strtoupper($reportTitle)) ?></div>
    <div class="toolbar-actions">
        <a class="btn" href="inventory.php">&larr; Back to Inventory</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">&#128438; Print / Save PDF</button>
    </div>
</div>

<!-- REPORT SHEET -->
<div class="page-wrap">
<div class="sheet" id="reportSheet">

    <!-- DOCUMENT HEADER -->
    <div class="doc-header">
        <div class="doc-header-left">
            <h1>Betty Threads</h1>
            <p><?= htmlspecialchars($reportSubtitle) ?></p>
        </div>
        <div class="doc-header-right">
            <strong><?= htmlspecialchars($reportTitle) ?></strong>
            <?php if ($type === 'daily_restock'): ?>
            Selected Date: <?= date('F d, Y', strtotime($selectedDate)) ?><br>
            <?php endif; ?>
            Generated: <?= htmlspecialchars($generatedAt) ?>
        </div>
    </div>

    <!-- REPORT META -->
    <table class="meta-table">
        <tr>
            <td>Report Type</td>
            <td><strong><?= $type === 'stock_summary' ? 'Stock Summary Report' : 'Daily Inventory / Restocking Report' ?></strong></td>
        </tr>
        <tr>
            <td>Generated By</td>
            <td><?= htmlspecialchars($generatedBy) ?></td>
        </tr>

        <?php if ($type === 'daily_restock'): ?>
        <tr>
            <td>Restock Date</td>
            <td><strong><?= date('F d, Y', strtotime($selectedDate)) ?></strong></td>
        </tr>
        <?php endif; ?>
    </table>

    <!-- ============================================== -->
    <!-- STOCK SUMMARY VIEW                             -->
    <!-- ============================================== -->
    <?php if ($type === 'stock_summary'): ?>

    <div class="section-label">Inventory Summary Metrics</div>
    <table class="summary-table">
        <thead>
            <tr>
                <th>Metric</th>
                <th>Count</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Total Products</td>
                <td class="val"><?= number_format($totalProducts) ?></td>
                <td>Active items cataloged in inventory</td>
            </tr>
            <tr>
                <td>Total Stock Units</td>
                <td class="val"><?= number_format($totalStockUnits) ?></td>
                <td>Cumulative on-hand stock quantity across all items</td>
            </tr>
            <tr>
                <td>Available Stock (In Stock)</td>
                <td class="val"><?= number_format($availableStockCount) ?></td>
                <td>Products currently in stock (quantity &gt; 0)</td>
            </tr>
            <tr>
                <td>Sufficient Stock (Efficient)</td>
                <td class="val"><?= number_format($sufficientStockCount) ?></td>
                <td>Healthy stock level (&gt; 50% capacity)</td>
            </tr>
            <tr>
                <td>Low Stock</td>
                <td class="val"><?= number_format($lowStockCount) ?></td>
                <td>Needs reordering soon (21% – 50% capacity)</td>
            </tr>
            <tr>
                <td>Critical Stock</td>
                <td class="val"><?= number_format($criticalStockCount) ?></td>
                <td>Urgent reorder required (&le; 20% capacity)</td>
            </tr>
            <tr>
                <td>Out of Stock</td>
                <td class="val"><?= number_format($outOfStockCount) ?></td>
                <td>Zero quantity on hand</td>
            </tr>
        </tbody>
    </table>

    <div class="section-label">Detailed Stock Records</div>

    <?php if (!empty($products)): ?>
    <div class="table-responsive">
    <table class="report-table" id="mainReportTable">
        <thead>
            <tr>
                <th style="width:26px;">#</th>
                <th>Product ID</th>
                <th>Product Name</th>
                <th>Item Code</th>
                <th>Category</th>
                <th>Color / Variation</th>
                <th>Size</th>
                <th class="text-right">Available Qty</th>
                <th class="text-right">Max Stock</th>
                <th class="text-center">Stock Status</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($products as $i => $item):
            $statusSlug = strtolower(str_replace(' ', '_', $item['computed_status']));
            $colorOrVar = trim($item['color'] ?? '');
            if ($colorOrVar === '' || strtolower($colorOrVar) === 'undecided') {
                $colorOrVar = '—';
            }
        ?>
            <tr>
                <td class="num"><?= $i + 1 ?></td>
                <td class="mono"><?= htmlspecialchars($item['product_id_code'] ?: '—') ?></td>
                <td>
                    <div class="bold"><?= htmlspecialchars($item['name']) ?></div>
                    <?php if (!empty($item['details'])): ?>
                    <div class="sub"><?= htmlspecialchars(mb_strimwidth($item['details'], 0, 50, '…')) ?></div>
                    <?php endif; ?>
                </td>
                <td class="mono"><?= htmlspecialchars($item['item_code'] ?: '—') ?></td>
                <td><?= htmlspecialchars($item['category']) ?></td>
                <td><?= htmlspecialchars($colorOrVar) ?></td>
                <td><?= htmlspecialchars($item['size'] ?: '—') ?></td>
                <td class="text-right bold"><?= number_format((int)$item['stock_quantity']) ?></td>
                <td class="text-right mono"><?= number_format((int)$item['max_stock']) ?></td>
                <td class="text-center">
                    <span class="status-badge status-<?= $statusSlug ?>">
                        <?= htmlspecialchars($item['computed_status']) ?>
                    </span>
                </td>
            </tr>
        <?php endforeach; ?>

            <!-- GRAND TOTAL -->
            <tr class="grand-total">
                <td colspan="5">GRAND TOTAL (<?= number_format($totalProducts) ?> Products)</td>
                <td colspan="2"></td>
                <td class="text-right"><?= number_format($totalStockUnits) ?></td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>
    </div>
    <?php else: ?>
    <div class="empty">No inventory items found.</div>
    <?php endif; ?>

    <!-- ============================================== -->
    <!-- DAILY RESTOCKING VIEW                          -->
    <!-- ============================================== -->
    <?php else: ?>

    <div class="section-label">Restocking Summary</div>
    <table class="summary-table">
        <thead>
            <tr>
                <th>Metric</th>
                <th>Value</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Restock Date</td>
                <td class="val"><?= date('F d, Y', strtotime($selectedDate)) ?></td>
                <td>Selected reporting period</td>
            </tr>
            <tr>
                <td>Total Restocking Records</td>
                <td class="val"><?= number_format($totalRestockRecords) ?></td>
                <td>Log entries recorded on this date</td>
            </tr>
            <tr>
                <td>Total Quantity Added</td>
                <td class="val"><?= number_format($totalQuantityAdded) ?></td>
                <td>Cumulative units replenished</td>
            </tr>
        </tbody>
    </table>

    <div class="section-label">Restocked Items List</div>

    <?php if (!empty($restockItems)): ?>
    <div class="table-responsive">
    <table class="report-table" id="mainReportTable">
        <thead>
            <tr>
                <th style="width:26px;">#</th>
                <th>Time</th>
                <th>Product ID</th>
                <th>Product Name</th>
                <th>Category</th>
                <th>Color / Variation</th>
                <th>Size</th>
                <th class="text-right">Prev. Stock</th>
                <th class="text-right">Qty Added</th>
                <th class="text-right">Updated Stock</th>
                <th>Recorded By</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($restockItems as $i => $row):
            $cVar = trim($row['color']);
            if ($cVar === '' || strtolower($cVar) === 'undecided') $cVar = '—';
        ?>
            <tr>
                <td class="num"><?= $i + 1 ?></td>
                <td class="mono"><?= htmlspecialchars($row['time']) ?></td>
                <td class="mono"><?= htmlspecialchars($row['product_id']) ?></td>
                <td class="bold"><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['category']) ?></td>
                <td><?= htmlspecialchars($cVar) ?></td>
                <td><?= htmlspecialchars($row['size'] ?: '—') ?></td>
                <td class="text-right mono"><?= number_format($row['previous_stock']) ?></td>
                <td class="text-right bold" style="color:#15803d;">+<?= number_format($row['qty_added']) ?></td>
                <td class="text-right bold"><?= number_format($row['updated_stock']) ?></td>
                <td><?= htmlspecialchars($row['recorded_by']) ?></td>
            </tr>
        <?php endforeach; ?>

            <!-- GRAND TOTAL -->
            <tr class="grand-total">
                <td colspan="6">GRAND TOTAL (<?= number_format($totalRestockRecords) ?> Restock Action<?= $totalRestockRecords !== 1 ? 's' : '' ?>)</td>
                <td colspan="2"></td>
                <td class="text-right">+<?= number_format($totalQuantityAdded) ?></td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>
    </div>
    <?php else: ?>
    <div class="empty">No restocking records found for <?= date('F d, Y', strtotime($selectedDate)) ?>.</div>
    <?php endif; ?>

    <?php endif; ?>

    <!-- DOCUMENT FOOTER -->
    <div class="doc-footer">
        <div class="doc-footer-note">
            This is an official inventory report generated by the Betty Threads Inventory Management System.<br>
            All stock records reflect system-logged inventory states. For discrepancies, contact the system administrator.<br>
            <strong>Confidential &mdash; For Internal Administrative Use Only</strong>
        </div>
        <div class="doc-footer-sig">
            <div style="font-size:11px;font-weight:bold;"><?= htmlspecialchars($generatedBy) ?></div>
            <div class="sig-line">Authorized Signatory</div>
        </div>
    </div>

</div><!-- /.sheet -->
</div><!-- /.page-wrap -->

</body>
</html>

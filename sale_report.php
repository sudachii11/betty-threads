<?php
date_default_timezone_set('Asia/Manila');

require_once 'config/database.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

if (($_SESSION['user_type'] ?? '') !== 'admin') {
    header('Location: login.php?message=' . urlencode('Access denied. Admin only.') . '&type=error&type_tab=admin');
    exit;
}

/* =======================
   FILTERS
======================= */
$dateFrom     = trim($_GET['date_from'] ?? '');
$dateTo       = trim($_GET['date_to'] ?? '');
$dateFilter   = trim($_GET['sale_date'] ?? ''); // legacy single-date compat
$selectedSort = $_GET['sort'] ?? 'newest';
$keyword      = trim($_GET['keyword'] ?? '');
$catFilter    = trim($_GET['category'] ?? '');
$amountMin    = trim($_GET['amount_min'] ?? '');
$amountMax    = trim($_GET['amount_max'] ?? '');

// Validate dates
foreach (['dateFrom', 'dateTo', 'dateFilter'] as $dv) {
    if ($$dv !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $$dv)) {
        $$dv = '';
    }
}

$allowedSorts = ['highest', 'lowest', 'newest', 'oldest'];
if (!in_array($selectedSort, $allowedSorts, true)) {
    $selectedSort = 'newest';
}

$sortSql = match ($selectedSort) {
    'lowest' => 's.total_amount ASC, s.id ASC',
    'newest' => 's.sale_date DESC, s.id DESC',
    'oldest' => 's.sale_date ASC, s.id ASC',
    default  => 's.total_amount DESC, s.id DESC',
};

// Build WHERE clauses
$conditions = ["s.status = 'Completed'"];
$params = [];

if ($dateFilter !== '') {
    $conditions[] = 'DATE(s.sale_date) = ?';
    $params[]     = $dateFilter;
} else {
    if ($dateFrom !== '') {
        $conditions[] = 'DATE(s.sale_date) >= ?';
        $params[]     = $dateFrom;
    }
    if ($dateTo !== '') {
        $conditions[] = 'DATE(s.sale_date) <= ?';
        $params[]     = $dateTo;
    }
}

if ($keyword !== '') {
    $conditions[] = '(p.name LIKE ? OR s.sale_code LIKE ?)';
    $params[]     = '%' . $keyword . '%';
    $params[]     = '%' . $keyword . '%';
}

if ($catFilter !== '') {
    $conditions[] = 'LOWER(p.category) = ?';
    $params[]     = strtolower($catFilter);
}

if ($amountMin !== '' && is_numeric($amountMin)) {
    $conditions[] = 's.total_amount >= ?';
    $params[]     = (float)$amountMin;
}

if ($amountMax !== '' && is_numeric($amountMax)) {
    $conditions[] = 's.total_amount <= ?';
    $params[]     = (float)$amountMax;
}

$whereSql = 'WHERE ' . implode(' AND ', $conditions);
$hasFilterApplied = ($dateFilter !== '' || $dateFrom !== '' || $dateTo !== '' || $keyword !== '' || $catFilter !== '' || $amountMin !== '' || $amountMax !== '');

/* =======================
   FETCH ALL DATA (no pagination for print)
======================= */
$sales = fetch_all(
    $pdo,
    "SELECT s.*, p.name AS product_name, p.image_url, p.details, p.item_code, p.color, p.size, p.category
     FROM sales s
     JOIN products p ON p.id = s.product_id
     $whereSql
     ORDER BY $sortSql",
    $params
);

$totalSales = fetch_one(
    $pdo,
    "SELECT COALESCE(SUM(s.total_amount),0) total
     FROM sales s
     JOIN products p ON p.id = s.product_id
     $whereSql",
    $params
)['total'] ?? 0;

$todaySales = fetch_one(
    $pdo,
    "SELECT COALESCE(SUM(total_amount),0) total
     FROM sales
     WHERE DATE(sale_date) = CURDATE() AND status = 'Completed'"
)['total'] ?? 0;

$yesterdaySales = fetch_one(
    $pdo,
    "SELECT COALESCE(SUM(total_amount),0) total
     FROM sales
     WHERE DATE(sale_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND status = 'Completed'"
)['total'] ?? 0;

$totalQty    = 0;
foreach ($sales as $s) { $totalQty += (int)$s['quantity']; }
$totalOrders = count($sales);

$generatedBy = $_SESSION['user']['full_name'] ?? 'Admin';
$generatedAt = date('F d, Y h:i A');

// Determine Period description
if ($dateFilter !== '') {
    $reportDate = date('F d, Y', strtotime($dateFilter));
} elseif ($dateFrom !== '' && $dateTo !== '') {
    if ($dateFrom === $dateTo) {
        $reportDate = date('F d, Y', strtotime($dateFrom));
    } else {
        $reportDate = date('M d, Y', strtotime($dateFrom)) . ' – ' . date('M d, Y', strtotime($dateTo));
    }
} elseif ($dateFrom !== '') {
    $reportDate = 'From ' . date('F d, Y', strtotime($dateFrom));
} elseif ($dateTo !== '') {
    $reportDate = 'Until ' . date('F d, Y', strtotime($dateTo));
} else {
    $reportDate = 'All Time';
}

$sortLabel = match ($selectedSort) {
    'lowest'  => 'Lowest Value First',
    'newest'  => 'Newest First',
    'oldest'  => 'Oldest First',
    default   => 'Highest Value First',
};

// Build URLs to retain existing filters
$reportParams = [];
if ($dateFilter !== '') $reportParams['sale_date'] = $dateFilter;
if ($dateFrom !== '')   $reportParams['date_from'] = $dateFrom;
if ($dateTo !== '')     $reportParams['date_to']   = $dateTo;
if ($keyword !== '')    $reportParams['keyword']   = $keyword;
if ($catFilter !== '')  $reportParams['category']  = $catFilter;
if ($amountMin !== '')  $reportParams['amount_min'] = $amountMin;
if ($amountMax !== '')  $reportParams['amount_max'] = $amountMax;
if ($selectedSort !== 'newest') $reportParams['sort'] = $selectedSort;

$backUrl = 'sales.php' . (!empty($reportParams) ? '?' . http_build_query($reportParams) : '');

$excelParams = $reportParams;
$excelParams['export'] = 'excel';
$excelUrl = 'sale_report.php?' . http_build_query($excelParams);

/* =======================
   EXCEL (.xlsx) EXPORT HANDLER
======================= */
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    require_once 'includes/SimpleXlsxWriter.php';

    $filename = 'sales_report_' . date('Ymd_His') . '.xlsx';

    $writer = new SimpleXlsxWriter();

    $rows = [];
    $merges = [];

    // Col 1..9: A..I
    // 1. Report Header
    $rows[] = [
        ['v' => 'Betty Threads', 'style' => 'title'],
        '', '', '', '',
        ['v' => 'SALES REPORT', 'style' => 'badge_right'],
        '', '', ''
    ];
    $merges[] = 'A1:E1';
    $merges[] = 'F1:I1';

    $rows[] = [
        ['v' => 'ADMIN PORTAL — SALES & REPORT SHEET', 'style' => 'subtitle'],
        '', '', '', '',
        ['v' => 'Report Period: ' . $reportDate, 'style' => 'meta_right'],
        '', '', ''
    ];
    $merges[] = 'A2:E2';
    $merges[] = 'F2:I2';

    $rows[] = [
        '', '', '', '', '',
        ['v' => 'Date Generated: ' . $generatedAt, 'style' => 'meta_right'],
        '', '', ''
    ];
    $merges[] = 'F3:I3';

    // Empty separator row 4
    $rows[] = ['', '', '', '', '', '', '', '', ''];

    // 2. Report Information
    $rIdx = count($rows) + 1; // 5
    $rows[] = [['v' => 'Report Information', 'style' => 'section_title'], '', '', '', '', '', '', '', ''];
    $merges[] = "A{$rIdx}:I{$rIdx}";

    $rIdx = count($rows) + 1;
    $rows[] = [['v' => 'Created By', 'style' => 'meta_label'], '', ['v' => $generatedBy, 'style' => 'meta_val'], '', '', '', '', '', ''];
    $merges[] = "A{$rIdx}:B{$rIdx}";
    $merges[] = "C{$rIdx}:I{$rIdx}";

    $rIdx = count($rows) + 1;
    $rows[] = [['v' => 'Report Period', 'style' => 'meta_label'], '', ['v' => $reportDate, 'style' => 'meta_val'], '', '', '', '', '', ''];
    $merges[] = "A{$rIdx}:B{$rIdx}";
    $merges[] = "C{$rIdx}:I{$rIdx}";

    if ($catFilter !== '') {
        $rIdx = count($rows) + 1;
        $rows[] = [['v' => 'Category Filter', 'style' => 'meta_label'], '', ['v' => ucfirst($catFilter), 'style' => 'meta_val'], '', '', '', '', '', ''];
        $merges[] = "A{$rIdx}:B{$rIdx}";
        $merges[] = "C{$rIdx}:I{$rIdx}";
    }

    if ($keyword !== '') {
        $rIdx = count($rows) + 1;
        $rows[] = [['v' => 'Search Keyword', 'style' => 'meta_label'], '', ['v' => '"' . $keyword . '"', 'style' => 'meta_val'], '', '', '', '', '', ''];
        $merges[] = "A{$rIdx}:B{$rIdx}";
        $merges[] = "C{$rIdx}:I{$rIdx}";
    }

    if ($amountMin !== '' || $amountMax !== '') {
        $amtStr = '';
        if ($amountMin !== '' && $amountMax !== '') $amtStr = '₱' . number_format((float)$amountMin, 2) . ' – ₱' . number_format((float)$amountMax, 2);
        elseif ($amountMin !== '') $amtStr = 'Min ₱' . number_format((float)$amountMin, 2);
        else $amtStr = 'Max ₱' . number_format((float)$amountMax, 2);

        $rIdx = count($rows) + 1;
        $rows[] = [['v' => 'Amount Range', 'style' => 'meta_label'], '', ['v' => $amtStr, 'style' => 'meta_val'], '', '', '', '', '', ''];
        $merges[] = "A{$rIdx}:B{$rIdx}";
        $merges[] = "C{$rIdx}:I{$rIdx}";
    }

    $rIdx = count($rows) + 1;
    $rows[] = [['v' => 'Sort By', 'style' => 'meta_label'], '', ['v' => $sortLabel, 'style' => 'meta_val'], '', '', '', '', '', ''];
    $merges[] = "A{$rIdx}:B{$rIdx}";
    $merges[] = "C{$rIdx}:I{$rIdx}";

    $rIdx = count($rows) + 1;
    $rows[] = [['v' => 'Date Created', 'style' => 'meta_label'], '', ['v' => $generatedAt, 'style' => 'meta_val'], '', '', '', '', '', ''];
    $merges[] = "A{$rIdx}:B{$rIdx}";
    $merges[] = "C{$rIdx}:I{$rIdx}";

    // Empty separator row
    $rows[] = ['', '', '', '', '', '', '', '', ''];

    // 3. Sales Summary
    $rIdx = count($rows) + 1;
    $rows[] = [['v' => 'Sales Summary', 'style' => 'section_title'], '', '', '', '', '', '', '', ''];
    $merges[] = "A{$rIdx}:I{$rIdx}";

    $rIdx = count($rows) + 1;
    $rows[] = [
        ['v' => 'Metric', 'style' => 'th_left'], '', '',
        ['v' => 'Value', 'style' => 'th_right'], '',
        ['v' => 'Remarks', 'style' => 'th_left'], '', '', ''
    ];
    $merges[] = "A{$rIdx}:C{$rIdx}";
    $merges[] = "D{$rIdx}:E{$rIdx}";
    $merges[] = "F{$rIdx}:I{$rIdx}";

    $rIdx = count($rows) + 1;
    $rows[] = [
        ['v' => 'Total Revenue' . ($hasFilterApplied ? ' (Filtered)' : ''), 'style' => 'td_left'], '', '',
        ['v' => (float)$totalSales, 'style' => 'td_currency', 'type' => 'currency'], '',
        ['v' => $hasFilterApplied ? 'Filtered completed sales (' . $reportDate . ')' : 'All completed sales', 'style' => 'td_left'], '', '', ''
    ];
    $merges[] = "A{$rIdx}:C{$rIdx}";
    $merges[] = "D{$rIdx}:E{$rIdx}";
    $merges[] = "F{$rIdx}:I{$rIdx}";

    $rIdx = count($rows) + 1;
    $rows[] = [
        ['v' => 'Total Orders', 'style' => 'td_left'], '', '',
        ['v' => (int)$totalOrders, 'style' => 'td_num', 'type' => 'number'], '',
        ['v' => 'Completed transactions', 'style' => 'td_left'], '', '', ''
    ];
    $merges[] = "A{$rIdx}:C{$rIdx}";
    $merges[] = "D{$rIdx}:E{$rIdx}";
    $merges[] = "F{$rIdx}:I{$rIdx}";

    $rIdx = count($rows) + 1;
    $rows[] = [
        ['v' => 'Total Units Sold', 'style' => 'td_left'], '', '',
        ['v' => (int)$totalQty, 'style' => 'td_num', 'type' => 'number'], '',
        ['v' => 'Items dispatched', 'style' => 'td_left'], '', '', ''
    ];
    $merges[] = "A{$rIdx}:C{$rIdx}";
    $merges[] = "D{$rIdx}:E{$rIdx}";
    $merges[] = "F{$rIdx}:I{$rIdx}";

    $rIdx = count($rows) + 1;
    $rows[] = [
        ['v' => 'Today\'s Sales', 'style' => 'td_left'], '', '',
        ['v' => (float)$todaySales, 'style' => 'td_currency', 'type' => 'currency'], '',
        ['v' => date('F d, Y'), 'style' => 'td_left'], '', '', ''
    ];
    $merges[] = "A{$rIdx}:C{$rIdx}";
    $merges[] = "D{$rIdx}:E{$rIdx}";
    $merges[] = "F{$rIdx}:I{$rIdx}";

    $rIdx = count($rows) + 1;
    $rows[] = [
        ['v' => 'Yesterday\'s Sales', 'style' => 'td_left'], '', '',
        ['v' => (float)$yesterdaySales, 'style' => 'td_currency', 'type' => 'currency'], '',
        ['v' => date('F d, Y', strtotime('-1 day')), 'style' => 'td_left'], '', '', ''
    ];
    $merges[] = "A{$rIdx}:C{$rIdx}";
    $merges[] = "D{$rIdx}:E{$rIdx}";
    $merges[] = "F{$rIdx}:I{$rIdx}";

    // Empty separator row
    $rows[] = ['', '', '', '', '', '', '', '', ''];

    // 4. Detailed Transactions
    $rIdx = count($rows) + 1;
    $rows[] = [['v' => 'Detailed Transactions', 'style' => 'section_title'], '', '', '', '', '', '', '', ''];
    $merges[] = "A{$rIdx}:I{$rIdx}";

    $rows[] = [
        ['v' => '#', 'style' => 'th_center'],
        ['v' => 'Order ID', 'style' => 'th_left'],
        ['v' => 'Product', 'style' => 'th_left'],
        ['v' => 'Item Code', 'style' => 'th_left'],
        ['v' => 'Qty', 'style' => 'th_right'],
        ['v' => 'Unit Price', 'style' => 'th_right'],
        ['v' => 'Date & Time', 'style' => 'th_left'],
        ['v' => 'Status', 'style' => 'th_center'],
        ['v' => 'Total Amount', 'style' => 'th_right'],
    ];

    if (!empty($sales)) {
        foreach ($sales as $i => $sale) {
            $unitPrice = ($sale['quantity'] > 0)
                ? ((float)$sale['total_amount'] / (int)$sale['quantity'])
                : 0;

            $rAttrs = [];
            if (!empty($sale['color']) && strtolower(trim($sale['color'])) !== 'undecided') {
                $rAttrs[] = ucfirst($sale['color']);
            }
            if (!empty($sale['size'])) {
                $rAttrs[] = $sale['size'];
            }
            if (!empty($sale['details'])) {
                $rAttrs[] = $sale['details'];
            }
            $productDesc = $sale['product_name'];
            if (!empty($rAttrs)) {
                $productDesc .= ' (' . implode(' · ', $rAttrs) . ')';
            }

            $dateFormatted = date('M d, Y h:i A', strtotime($sale['sale_date']));

            $rows[] = [
                ['v' => $i + 1, 'style' => 'td_center', 'type' => 'number'],
                ['v' => '#' . $sale['sale_code'], 'style' => 'td_left', 'type' => 'string'],
                ['v' => $productDesc, 'style' => 'td_left', 'type' => 'string'],
                ['v' => (string)($sale['item_code'] ?? '—'), 'style' => 'td_left', 'type' => 'string'],
                ['v' => (int)$sale['quantity'], 'style' => 'td_num', 'type' => 'number'],
                ['v' => (float)$unitPrice, 'style' => 'td_currency', 'type' => 'currency'],
                ['v' => $dateFormatted, 'style' => 'td_left', 'type' => 'string'],
                ['v' => $sale['status'], 'style' => 'td_center', 'type' => 'string'],
                ['v' => (float)$sale['total_amount'], 'style' => 'td_currency', 'type' => 'currency'],
            ];
        }

        // Grand Total Row
        $rIdx = count($rows) + 1;
        $rows[] = [
            ['v' => 'GRAND TOTAL', 'style' => 'total_label'],
            '', '', '',
            ['v' => (int)$totalQty, 'style' => 'total_num', 'type' => 'number'],
            '',
            ['v' => $totalOrders . ' order' . ($totalOrders !== 1 ? 's' : ''), 'style' => 'total_label'],
            '',
            ['v' => (float)$totalSales, 'style' => 'total_currency', 'type' => 'currency'],
        ];
        $merges[] = "A{$rIdx}:D{$rIdx}";
    } else {
        $rIdx = count($rows) + 1;
        $rows[] = [
            ['v' => 'No completed sales records found' . ($hasFilterApplied ? ' for ' . $reportDate : '') . '.', 'style' => 'td_center'],
            '', '', '', '', '', '', '', ''
        ];
        $merges[] = "A{$rIdx}:I{$rIdx}";
    }

    // Empty separator row
    $rows[] = ['', '', '', '', '', '', '', '', ''];

    // 5. Document Footer
    $rIdx = count($rows) + 1;
    $footerNoteText = "This is an official sales report generated by the Betty Threads Inventory Management System.\nAll amounts are in Philippine Peso (PHP — ₱). For discrepancies, contact the system administrator.\nConfidential — For Internal Use Only";
    $rows[] = [
        ['v' => $footerNoteText, 'style' => 'footer_note'],
        '', '', '', '', '',
        ['v' => $generatedBy . "\nAuthorized Signatory", 'style' => 'signatory'],
        '', ''
    ];
    $merges[] = "A{$rIdx}:F{$rIdx}";
    $merges[] = "G{$rIdx}:I{$rIdx}";

    // Column widths (1-based index)
    $colWidths = [
        1 => 6,   // #
        2 => 14,  // Order ID
        3 => 32,  // Product
        4 => 16,  // Item Code
        5 => 10,  // Qty
        6 => 16,  // Unit Price
        7 => 22,  // Date & Time
        8 => 14,  // Status
        9 => 18,  // Total Amount
    ];

    $writer->addSheet('Sales Report', $rows, $colWidths, $merges);
    $writer->download($filename);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Sales Report &mdash; Betty Threads</title>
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
            padding: 12px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .toolbar-title {
            font-size: 14px;
            font-weight: bold;
            letter-spacing: .5px;
        }

        .toolbar-actions { display: flex; gap: 10px; align-items: center; }

        .btn {
            font-family: Arial, sans-serif;
            font-size: 12px;
            font-weight: bold;
            padding: 8px 18px;
            border: 2px solid #000;
            background: #fff;
            cursor: pointer;
            text-decoration: none;
            color: #000;
            letter-spacing: .3px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-primary {
            background: #000;
            color: #fff;
        }

        .btn:hover { opacity: .8; }

        /* ── PAGE WRAPPER ── */
        .page-wrap {
            max-width: 900px;
            margin: 30px auto 60px;
            padding: 0 20px;
        }

        /* ── REPORT SHEET ── */
        .sheet {
            background: #fff;
            border: 1px solid #bbb;
            padding: 48px 56px;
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
            font-size: 14px;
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
            width: 140px;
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
            padding: 10px 12px;
            border-bottom: 1px solid #ddd;
        }

        .summary-table tr:last-child td { border-bottom: none; }

        .summary-table .val {
            font-weight: bold;
            font-size: 15px;
        }

        /* ── TRANSACTIONS TABLE ── */
        .tx-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin-bottom: 0;
        }

        .tx-table thead tr { background: #000; }

        .tx-table thead th {
            color: #fff;
            padding: 9px 10px;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: bold;
            text-align: left;
            white-space: nowrap;
        }

        .tx-table thead th:last-child { text-align: right; }

        .tx-table tbody tr { border-bottom: 1px solid #ddd; }
        .tx-table tbody tr:nth-child(even) { background: #f8f8f8; }
        .tx-table tbody tr:last-child { border-bottom: 2px solid #000; }

        .tx-table tbody td {
            padding: 9px 10px;
            vertical-align: middle;
        }

        .tx-table tbody td:last-child { text-align: right; }

        .tx-table .num { color: #888; font-size: 10px; }
        .tx-table .mono { font-family: 'Courier New', monospace; font-size: 11px; }
        .tx-table .bold { font-weight: bold; }
        .tx-table .sub  { font-size: 10px; color: #777; margin-top: 1px; }

        /* ── GRAND TOTAL ROW ── */
        .grand-total { background: #000 !important; border-bottom: none !important; }
        .grand-total td {
            color: #fff !important;
            font-weight: bold;
            font-size: 13px;
            padding: 11px 10px;
            border-bottom: none !important;
        }
        .grand-total td:last-child {
            text-align: right;
            font-size: 15px;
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
        }

        .doc-footer-note { font-size: 10px; color: #555; line-height: 1.7; }
        .doc-footer-sig { text-align: right; font-size: 11px; }
        .doc-footer-sig .sig-line {
            margin-top: 32px;
            border-top: 1px solid #000;
            padding-top: 4px;
            font-size: 10px;
            color: #555;
        }

        /* ── EMPTY STATE ── */
        .empty { padding: 40px; text-align: center; color: #777; font-size: 13px; }

        /* ── PRINT STYLES ── */

        /* Setting @page margin to 0 collapses the browser's header/footer
           area — this is what holds the URL and date text. Content margins
           are then handled via padding on .sheet inside @media print. */
        @page {
            size: auto;
            margin: 0mm;
        }

        @media print {
            body { background: #fff; font-size: 12px; margin: 0; }
            .toolbar { display: none !important; }
            .page-wrap { margin: 0; padding: 0; max-width: 100%; }
            /* Restore comfortable content padding now that @page margin is 0 */
            .sheet { border: none; padding: 36px 48px; }
            .tx-table tbody tr:nth-child(even) { background: #f8f8f8; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .tx-table thead tr, .grand-total { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .summary-table th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            table { page-break-inside: auto; }
            tr { page-break-inside: avoid; }
            thead { display: table-header-group; }
        }
    </style>
</head>
<body>

<!-- SCREEN-ONLY TOOLBAR -->
<div class="toolbar">
    <div class="toolbar-title">BETTY THREADS &mdash; SALES REPORT</div>
    <div class="toolbar-actions">
        <a class="btn" href="<?= e($backUrl) ?>">
            &larr; Back to Sales
        </a>
        <a class="btn" style="background:#107c41; color:#fff; border-color:#107c41;" href="<?= e($excelUrl) ?>">
            &#128190; Download Excel (.xlsx)
        </a>
        <button class="btn btn-primary" onclick="window.print()">&#128438; Print / Save PDF</button>
    </div>
</div>

<!-- REPORT SHEET -->
<div class="page-wrap">
<div class="sheet">

    <!-- DOCUMENT HEADER -->
    <div class="doc-header">
        <div class="doc-header-left">
            <h1>Betty Threads</h1>
            <p>Admin Portal &mdash; Sales &amp; Report Sheet</p>
        </div>
        <div class="doc-header-right">
            <strong>SALES REPORT</strong>
            Period: <?= e($reportDate) ?><br>
            Created: <?= e($generatedAt) ?>
        </div>
    </div>

    <!-- REPORT META -->
    <table class="meta-table">
        <tr>
            <td>Created By</td>
            <td><?= e($generatedBy) ?></td>
        </tr>
        <tr>
            <td>Report Period</td>
            <td><?= e($reportDate) ?></td>
        </tr>
        <?php if ($catFilter !== ''): ?>
        <tr>
            <td>Category Filter</td>
            <td><?= e(ucfirst($catFilter)) ?></td>
        </tr>
        <?php endif; ?>
        <?php if ($keyword !== ''): ?>
        <tr>
            <td>Search Keyword</td>
            <td>&ldquo;<?= e($keyword) ?>&rdquo;</td>
        </tr>
        <?php endif; ?>
        <?php if ($amountMin !== '' || $amountMax !== ''): ?>
        <tr>
            <td>Amount Range</td>
            <td>
                <?php
                    $amtStr = '';
                    if ($amountMin !== '' && $amountMax !== '') $amtStr = '₱' . number_format((float)$amountMin, 2) . ' – ₱' . number_format((float)$amountMax, 2);
                    elseif ($amountMin !== '') $amtStr = 'Min ₱' . number_format((float)$amountMin, 2);
                    else $amtStr = 'Max ₱' . number_format((float)$amountMax, 2);
                    echo e($amtStr);
                ?>
            </td>
        </tr>
        <?php endif; ?>
        <tr>
            <td>Sort By</td>
            <td><?= e($sortLabel) ?></td>
        </tr>
        <tr>
            <td>Date Created</td>
            <td><?= e($generatedAt) ?></td>
        </tr>
    </table>

    <!-- SUMMARY -->
    <div class="section-label" style="margin-bottom:0;">Sales Summary</div>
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
                <td>Total Revenue<?= $hasFilterApplied ? ' (Filtered)' : '' ?></td>
                <td class="val"><?= money($totalSales) ?></td>
                <td><?= $hasFilterApplied ? 'Filtered completed sales (' . e($reportDate) . ')' : 'All completed sales' ?></td>
            </tr>
            <tr>
                <td>Total Orders</td>
                <td class="val"><?= number_format($totalOrders) ?></td>
                <td>Completed transactions</td>
            </tr>
            <tr>
                <td>Total Units Sold</td>
                <td class="val"><?= number_format($totalQty) ?></td>
                <td>Items dispatched</td>
            </tr>
            <tr>
                <td>Today&rsquo;s Sales</td>
                <td class="val"><?= money($todaySales) ?></td>
                <td><?= date('F d, Y') ?></td>
            </tr>
            <tr>
                <td>Yesterday&rsquo;s Sales</td>
                <td class="val"><?= money($yesterdaySales) ?></td>
                <td><?= date('F d, Y', strtotime('-1 day')) ?></td>
            </tr>
        </tbody>
    </table>

    <!-- TRANSACTIONS -->
    <div class="section-label" style="margin-bottom:0;">Detailed Transactions</div>

    <?php if (!empty($sales)): ?>
    <table class="tx-table">
        <thead>
            <tr>
                <th style="width:30px;">#</th>
                <th>Order ID</th>
                <th>Product</th>
                <th>Item Code</th>
                <th>Qty</th>
                <th>Unit Price</th>
                <th>Date &amp; Time</th>
                <th>Status</th>
                <th>Total Amount</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($sales as $i => $sale):
            $unitPrice = ($sale['quantity'] > 0)
                ? ((float)$sale['total_amount'] / (int)$sale['quantity'])
                : 0;
        ?>
            <tr>
                <td class="num"><?= $i + 1 ?></td>
                <td class="mono">#<?= e($sale['sale_code']) ?></td>
                <td>
                    <div class="bold"><?= e($sale['product_name']) ?></div>
                    <?php
                        $rAttrs = [];
                        if (!empty($sale['color']) && strtolower(trim($sale['color'])) !== 'undecided') {
                            $rAttrs[] = ucfirst($sale['color']);
                        }
                        if (!empty($sale['size'])) {
                            $rAttrs[] = $sale['size'];
                        }
                        if (!empty($sale['details'])) {
                            $rAttrs[] = $sale['details'];
                        }
                    ?>
                    <?php if (!empty($rAttrs)): ?>
                    <div class="sub"><?= e(implode(' · ', $rAttrs)) ?></div>
                    <?php endif; ?>
                </td>
                <td class="mono"><?= e($sale['item_code'] ?? '—') ?></td>
                <td><?= str_pad((string)$sale['quantity'], 2, '0', STR_PAD_LEFT) ?></td>
                <td><?= money($unitPrice) ?></td>
                <td>
                    <?= date('M d, Y', strtotime($sale['sale_date'])) ?><br>
                    <span style="font-size:10px;color:#777;"><?= date('h:i A', strtotime($sale['sale_date'])) ?></span>
                </td>
                <td><?= e($sale['status']) ?></td>
                <td class="bold"><?= money($sale['total_amount']) ?></td>
            </tr>
        <?php endforeach; ?>

            <!-- GRAND TOTAL -->
            <tr class="grand-total">
                <td colspan="4">GRAND TOTAL</td>
                <td><?= number_format($totalQty) ?> units</td>
                <td></td>
                <td><?= number_format($totalOrders) ?> order<?= $totalOrders !== 1 ? 's' : '' ?></td>
                <td></td>
                <td><?= money($totalSales) ?></td>
            </tr>
        </tbody>
    </table>

    <?php else: ?>
    <div class="empty">No completed sales records found<?= $hasFilterApplied ? ' for ' . e($reportDate) : '' ?>.</div>
    <?php endif; ?>

    <!-- DOCUMENT FOOTER -->
    <div class="doc-footer">
        <div class="doc-footer-note">
            This is an official sales report generated by the Betty Threads Inventory Management System.<br>
            All amounts are in Philippine Peso (PHP &mdash; &#8369;). For discrepancies, contact the system administrator.<br>
            <strong>Confidential &mdash; For Internal Use Only</strong>
        </div>
        <div class="doc-footer-sig">
            <div style="font-size:11px;font-weight:bold;"><?= e($generatedBy) ?></div>
            <div class="sig-line">Authorized Signatory</div>
        </div>
    </div>

</div><!-- /.sheet -->
</div><!-- /.page-wrap -->

</body>
</html>

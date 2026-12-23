<?php
require_once 'config/database.php';
require_once 'includes/layout.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

if (($_SESSION['user_type'] ?? '') !== 'admin') {
    header('Location: login.php?message=' . urlencode('Access denied. Admin only.') . '&type=error&type_tab=admin');
    exit;
}

/* =======================
   FILTERS & PARAMETERS
======================= */
$dateFrom   = trim($_GET['date_from'] ?? '');
$dateTo     = trim($_GET['date_to'] ?? '');
$category   = trim($_GET['category'] ?? '');
$payMethod  = trim($_GET['payment_method'] ?? '');
$preset     = trim($_GET['preset'] ?? '30days'); // 7days, 30days, this_month, last_month, year, custom

// Validate dates
if ($dateFrom !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) $dateFrom = '';
if ($dateTo   !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo))   $dateTo = '';

// Quick Preset Handling
if ($preset === '7days') {
    $dateFrom = date('Y-m-d', strtotime('-7 days'));
    $dateTo   = date('Y-m-d');
} elseif ($preset === '30days') {
    $dateFrom = date('Y-m-d', strtotime('-30 days'));
    $dateTo   = date('Y-m-d');
} elseif ($preset === 'this_month') {
    $dateFrom = date('Y-m-01');
    $dateTo   = date('Y-m-t');
} elseif ($preset === 'last_month') {
    $dateFrom = date('Y-m-01', strtotime('first day of last month'));
    $dateTo   = date('Y-m-t', strtotime('last day of last month'));
} elseif ($preset === 'year') {
    $dateFrom = date('Y-01-01');
    $dateTo   = date('Y-12-31');
}

// Build WHERE SQL
$conditions = ["s.status = 'Completed'"];
$params = [];

if ($dateFrom !== '') {
    $conditions[] = 'DATE(s.sale_date) >= ?';
    $params[]     = $dateFrom;
}
if ($dateTo !== '') {
    $conditions[] = 'DATE(s.sale_date) <= ?';
    $params[]     = $dateTo;
}
if ($category !== '') {
    $conditions[] = 'LOWER(p.category) = ?';
    $params[]     = strtolower($category);
}
if ($payMethod !== '') {
    $conditions[] = 's.payment_method = ?';
    $params[]     = $payMethod;
}

$whereSql = 'WHERE ' . implode(' AND ', $conditions);

// Categories for filter
$allCategories = fetch_all($pdo, 'SELECT DISTINCT LOWER(category) AS cat FROM products WHERE is_archived = 0 ORDER BY cat ASC');

/* =======================
   EXCEL EXPORT HANDLER
======================= */
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $exportSql = "SELECT s.sale_code, s.sale_date, p.name AS product_name, p.category, p.color, p.size, s.quantity, s.unit_price, s.total_amount, s.payment_method
                  FROM sales s
                  JOIN products p ON p.id = s.product_id
                  $whereSql
                  ORDER BY s.sale_date DESC";
    $exportRows = fetch_all($pdo, $exportSql, $params);

    $filename = 'sales_analysis_' . date('Ymd_His') . '.xls';

    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'></head><body>";
    echo "<table border='1' style='border-collapse:collapse; font-family:Arial, sans-serif;'>";
    echo "<tr style='background-color:#4f46e5; color:#ffffff; font-weight:bold;'>";
    echo "<th>Order Code</th><th>Date & Time</th><th>Product Name</th><th>Category</th><th>Size</th><th>Qty</th><th>Unit Price (PHP)</th><th>Total Amount (PHP)</th><th>Payment Method</th>";
    echo "</tr>";

    $grandTotal = 0;
    $grandQty = 0;

    foreach ($exportRows as $row) {
        $grandTotal += (float)$row['total_amount'];
        $grandQty   += (int)$row['quantity'];
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['sale_code']) . "</td>";
        echo "<td>" . htmlspecialchars($row['sale_date']) . "</td>";
        echo "<td>" . htmlspecialchars($row['product_name']) . "</td>";
        echo "<td>" . htmlspecialchars(ucwords($row['category'])) . "</td>";
        echo "<td>" . htmlspecialchars($row['size']) . "</td>";
        echo "<td align='right'>" . (int)$row['quantity'] . "</td>";
        echo "<td align='right'>" . number_format((float)$row['unit_price'], 2) . "</td>";
        echo "<td align='right'>" . number_format((float)$row['total_amount'], 2) . "</td>";
        echo "<td>" . htmlspecialchars($row['payment_method']) . "</td>";
        echo "</tr>";
    }

    echo "<tr style='background-color:#f1f5f9; font-weight:bold;'>";
    echo "<td colspan='5' align='right'>TOTAL SUMMARY</td>";
    echo "<td align='right'>" . $grandQty . "</td>";
    echo "<td></td>";
    echo "<td align='right'>" . number_format($grandTotal, 2) . "</td>";
    echo "<td></td>";
    echo "</tr>";

    echo "</table></body></html>";
    exit;
}

/* =======================
   SUMMARY KPI METRICS
======================= */
$kpi = fetch_one(
    $pdo,
    "SELECT 
        COALESCE(SUM(s.total_amount), 0) AS total_revenue,
        COALESCE(SUM(s.quantity), 0) AS total_units_sold,
        COUNT(DISTINCT s.sale_code) AS total_orders,
        COALESCE(AVG(s.total_amount), 0) AS avg_order_value
     FROM sales s
     JOIN products p ON p.id = s.product_id
     $whereSql",
    $params
);

/* =======================
   DAILY SALES TREND DATA (FOR CHART)
======================= */
$trendSql = "SELECT DATE(s.sale_date) AS sale_day, 
                    COALESCE(SUM(s.total_amount), 0) AS daily_revenue,
                    COALESCE(SUM(s.quantity), 0) AS daily_units
             FROM sales s
             JOIN products p ON p.id = s.product_id
             $whereSql
             GROUP BY DATE(s.sale_date)
             ORDER BY sale_day ASC";
$trendData = fetch_all($pdo, $trendSql, $params);

$chartLabels = array_column($trendData, 'sale_day');
$chartRevenues = array_map('floatval', array_column($trendData, 'daily_revenue'));
$chartUnits = array_map('intval', array_column($trendData, 'daily_units'));

/* =======================
   TOP SELLING PRODUCTS
======================= */
$topProductsSql = "SELECT p.name AS product_name, p.category, 
                          SUM(s.quantity) AS total_qty, 
                          SUM(s.total_amount) AS total_revenue
                   FROM sales s
                   JOIN products p ON p.id = s.product_id
                   $whereSql
                   GROUP BY s.product_id
                   ORDER BY total_revenue DESC
                   LIMIT 5";
$topProducts = fetch_all($pdo, $topProductsSql, $params);

/* =======================
   CATEGORY BREAKDOWN
======================= */
$catBreakdownSql = "SELECT p.category, 
                           SUM(s.total_amount) AS revenue,
                           SUM(s.quantity) AS qty
                    FROM sales s
                    JOIN products p ON p.id = s.product_id
                    $whereSql
                    GROUP BY p.category
                    ORDER BY revenue DESC";
$catBreakdown = fetch_all($pdo, $catBreakdownSql, $params);

/* =======================
   PAYMENT METHOD BREAKDOWN
======================= */
$payBreakdownSql = "SELECT s.payment_method, 
                           SUM(s.total_amount) AS revenue,
                           COUNT(*) AS count
                    FROM sales s
                    JOIN products p ON p.id = s.product_id
                    $whereSql
                    GROUP BY s.payment_method
                    ORDER BY revenue DESC";
$payBreakdown = fetch_all($pdo, $payBreakdownSql, $params);

/* =======================
   PAGINATED DETAILED SALES TABLE
======================= */
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$totalRecords = fetch_one(
    $pdo,
    "SELECT COUNT(*) AS total FROM sales s JOIN products p ON p.id = s.product_id $whereSql",
    $params
)['total'] ?? 0;
$totalPages = ceil($totalRecords / $limit);

$tableSales = fetch_all(
    $pdo,
    "SELECT s.*, p.name AS product_name, p.category, p.color, p.size
     FROM sales s
     JOIN products p ON p.id = s.product_id
     $whereSql
     ORDER BY s.sale_date DESC, s.id DESC
     LIMIT $limit OFFSET $offset",
    $params
);

/* =======================
   AJAX RESPONSE BRANCH
======================= */
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
          || isset($_GET['ajax']);

if ($isAjax) {
    // Category breakdown HTML
    ob_start();
    if (!empty($catBreakdown)) {
        foreach ($catBreakdown as $cb) {
            $pct = $kpi['total_revenue'] > 0 ? ($cb['revenue'] / $kpi['total_revenue']) * 100 : 0;
            echo '<div>';
            echo '<div class="flex justify-between text-xs font-semibold mb-1">';
            echo '<span class="text-slate-800 capitalize">' . e($cb['category']) . '</span>';
            echo '<span class="text-primary font-bold">' . money($cb['revenue']) . '</span>';
            echo '</div>';
            echo '<div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">';
            echo '<div class="h-full bg-primary rounded-full" style="width:' . min(100, max(2, $pct)) . '%"></div>';
            echo '</div></div>';
        }
    } else {
        echo '<p class="text-xs text-slate-400 py-4 text-center">No category data for this period.</p>';
    }
    $catHtml = ob_get_clean();

    // Payment breakdown HTML
    ob_start();
    if (!empty($payBreakdown)) {
        foreach ($payBreakdown as $pb) {
            echo '<div class="p-4 bg-slate-50 rounded-2xl border border-slate-100 text-center">';
            echo '<span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">' . e($pb['payment_method']) . '</span>';
            echo '<p class="text-lg font-bold text-slate-900">' . money($pb['revenue']) . '</p>';
            echo '<span class="text-[11px] text-slate-500 font-medium">' . $pb['count'] . ' transactions</span>';
            echo '</div>';
        }
    } else {
        echo '<p class="text-xs text-slate-400 py-4 text-center col-span-2">No payment data for this period.</p>';
    }
    $payHtml = ob_get_clean();

    // Table rows HTML
    ob_start();
    if (!empty($tableSales)) {
        foreach ($tableSales as $ts) {
            $mc = $ts['payment_method'] === 'GCash' ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700';
            echo '<tr class="hover:bg-slate-50 transition">';
            echo '<td class="px-5 py-3 font-mono font-bold text-slate-800">' . e($ts['sale_code']) . '</td>';
            echo '<td class="px-5 py-3 text-slate-600 whitespace-nowrap">' . date('M d, Y h:i A', strtotime($ts['sale_date'])) . '</td>';
            echo '<td class="px-5 py-3 font-bold text-slate-900">' . e($ts['product_name']) . '</td>';
            echo '<td class="px-5 py-3 text-slate-600 capitalize">' . e($ts['category']) . '</td>';
            echo '<td class="px-5 py-3 font-bold text-slate-800">' . (int)$ts['quantity'] . '</td>';
            echo '<td class="px-5 py-3 text-slate-600">' . money($ts['unit_price']) . '</td>';
            echo '<td class="px-5 py-3 font-bold text-primary">' . money($ts['total_amount']) . '</td>';
            echo '<td class="px-5 py-3"><span class="px-2.5 py-1 rounded-full text-[10px] font-bold ' . $mc . '">' . e($ts['payment_method']) . '</span></td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="8" class="px-5 py-8 text-center text-slate-400 font-medium">No sales records found matching the active filters.</td></tr>';
    }
    $tableHtml = ob_get_clean();

    // Pagination HTML
    ob_start();
    if ($totalPages > 1) {
        $pd = $page <= 1 ? 'opacity-40 pointer-events-none' : '';
        $nd = $page >= $totalPages ? 'opacity-40 pointer-events-none' : '';
        echo '<div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-between items-center text-xs">';
        echo '<span class="text-slate-500 font-medium">Page ' . $page . ' of ' . $totalPages . ' (' . $totalRecords . ' total records)</span>';
        echo '<div class="flex gap-1">';
        echo '<button type="button" data-page="' . max(1,$page-1) . '" class="analysis-page-btn px-3 py-1.5 border-2 border-[#EC1760] text-[#EC1760] rounded-lg font-bold bg-white hover:bg-[#EC1760] hover:text-white transition ' . $pd . '">Prev</button>';
        echo '<button type="button" data-page="' . min($totalPages,$page+1) . '" class="analysis-page-btn px-3 py-1.5 border-2 border-[#EC1760] text-[#EC1760] rounded-lg font-bold bg-white hover:bg-[#EC1760] hover:text-white transition ' . $nd . '">Next</button>';
        echo '</div></div>';
    }
    $paginationHtml = ob_get_clean();

    // Export URL
    $eq = $_GET; $eq['export'] = 'excel';
    $exportUrl = 'sales_analysis.php?' . http_build_query($eq);

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success'          => true,
        'kpi'              => [
            'total_revenue'    => money($kpi['total_revenue']),
            'total_units_sold' => number_format($kpi['total_units_sold']),
            'total_orders'     => number_format($kpi['total_orders']),
            'avg_order_value'  => money($kpi['avg_order_value']),
        ],
        'chart'            => [
            'labels'  => $chartLabels,
            'revenue' => $chartRevenues,
            'units'   => $chartUnits,
            'points'  => count($trendData),
        ],
        'html_categories'  => $catHtml,
        'html_payments'    => $payHtml,
        'html_table_rows'  => $tableHtml,
        'html_pagination'  => $paginationHtml,
        'export_url'       => $exportUrl,
        'current_page'     => (int)$page,
        'total_pages'      => (int)$totalPages,
        'preset'           => $preset,
        'date_from'        => $dateFrom,
        'date_to'          => $dateTo,
    ]);
    exit;
}

$exportQueryParams = $_GET;
$exportQueryParams['export'] = 'excel';
$excelUrl = 'sales_analysis.php?' . http_build_query($exportQueryParams);

$skeletonType = 'dashboard';
render_head('Sales Analysis & Trends | Betty Threads');
render_sidebar('sales_analysis.php');
?>

<main class="content-shell">
    <?php render_topbar('', true); ?>

    <div class="p-4 md:p-8 max-w-[1380px] mx-auto">
        <?php render_flash(); ?>

        <!-- Page Header & Action Controls -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
            <div>
                <nav class="flex items-center gap-2 text-xs font-medium text-slate-400 mb-1">
                    <a href="sales.php" class="hover:text-primary transition flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">payments</span>
                        Sales
                    </a>
                    <span class="material-symbols-outlined text-xs">chevron_right</span>
                    <span class="text-slate-700 font-semibold">Data Analysis & Trends</span>
                </nav>
                <h1 class="font-headline text-3xl md:text-4xl font-bold text-slate-900">Sales Analytics & Trends</h1>
                <p class="text-slate-500 text-xs md:text-sm mt-1"></p>
            </div>

            <!-- Export to Excel Button & Sales Link -->
            <div class="flex items-center gap-3">
                <a href="sales.php" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 font-semibold text-xs hover:bg-slate-50 transition flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    Back to Sales List
                </a>
                <a href="<?= e($excelUrl) ?>" id="excelExportBtn"
                   class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-5 py-2.5 rounded-xl shadow-md shadow-[#EC1760]/20 transition hover:scale-[1.02] active:scale-95 flex items-center gap-2 text-xs">
                    <span class="material-symbols-outlined text-base">table_view</span>
                    Export Excel Table (.xls)
                </a>
            </div>
        </div>

        <!-- FILTER & TIMEFRAME BAR -->
        <div class="panel p-5 mb-8 bg-slate-50/80 border border-slate-200 rounded-2xl">
            <form id="analyticsFilterForm" class="space-y-4">
                <!-- Presets Quick Bar -->
                <div class="flex items-center justify-between gap-2 flex-wrap border-b border-slate-200/80 pb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">date_range</span> Timeframe Presets:
                    </span>
                    <div class="flex flex-wrap gap-1.5" id="presetBtnsContainer">
                        <?php
                        $presetDefs = [
                            '7days'      => 'Last 7 Days',
                            '30days'     => 'Last 30 Days',
                            'this_month' => 'This Month',
                            'last_month' => 'Last Month',
                            'year'       => 'This Year',
                        ];
                        foreach ($presetDefs as $pk => $pl):
                            $pa = $preset === $pk;
                        ?>
                        <button type="button" data-preset="<?= $pk ?>"
                            class="preset-btn px-3 py-1.5 rounded-lg text-xs font-bold transition <?= $pa ? 'bg-[#EC1760] text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-[#EC1760]/10 hover:text-[#EC1760] border border-slate-200' ?>">
                            <?= $pl ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <!-- Hidden preset field -->
                <input type="hidden" name="preset" id="presetField" value="<?= e($preset) ?>">
                <!-- Custom Filter Inputs -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Date From</label>
                        <input type="date" name="date_from" id="dateFromInput" value="<?= e($dateFrom) ?>" class="form-input text-xs py-2 bg-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Date To</label>
                        <input type="date" name="date_to" id="dateToInput" value="<?= e($dateTo) ?>" class="form-input text-xs py-2 bg-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Category</label>
                        <select name="category" class="form-select text-xs py-2 bg-white">
                            <option value="">All Categories</option>
                            <?php foreach ($allCategories as $c): ?>
                                <option value="<?= e($c['cat']) ?>" <?= strtolower($category) === strtolower($c['cat']) ? 'selected' : '' ?>><?= e(ucwords($c['cat'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Payment Method</label>
                        <select name="payment_method" class="form-select text-xs py-2 bg-white">
                            <option value="">All Payment Methods</option>
                            <option value="Cash" <?= $payMethod === 'Cash' ? 'selected' : '' ?>>Cash</option>
                            <option value="GCash" <?= $payMethod === 'GCash' ? 'selected' : '' ?>>GCash</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" id="resetAnalyticsBtn" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-500 hover:text-slate-800 transition">Reset Filters</button>
                    <button type="submit" class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-6 py-2 rounded-xl text-xs shadow-md shadow-[#EC1760]/20 transition hover:scale-105">
                        Apply Analytics Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- 4 MINIMAL SUMMARY KPI CARDS -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="panel p-4 bg-white border border-slate-200/80 rounded-2xl shadow-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Total Revenue</span>
                <h3 class="text-xl font-headline font-bold text-slate-900" id="kpiRevenue"><?= money($kpi['total_revenue']) ?></h3>
            </div>
            <div class="panel p-4 bg-white border border-slate-200/80 rounded-2xl shadow-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Units Sold</span>
                <h3 class="text-xl font-headline font-bold text-slate-900" id="kpiUnits"><?= number_format($kpi['total_units_sold']) ?> <span class="text-xs font-normal text-slate-500">items</span></h3>
            </div>
            <div class="panel p-4 bg-white border border-slate-200/80 rounded-2xl shadow-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Total Orders</span>
                <h3 class="text-xl font-headline font-bold text-slate-900" id="kpiOrders"><?= number_format($kpi['total_orders']) ?> <span class="text-xs font-normal text-slate-500">orders</span></h3>
            </div>
            <div class="panel p-4 bg-white border border-slate-200/80 rounded-2xl shadow-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Avg. Order Value</span>
                <h3 class="text-xl font-headline font-bold text-slate-900" id="kpiAvg"><?= money($kpi['avg_order_value']) ?></h3>
            </div>
        </div>

        <!-- REVENUE & TREND CHART PANEL -->
        <div class="panel p-6 mb-8 shadow-xs border border-slate-200/80" id="chartPanel" style="position:relative;">
            <div id="chartLoadingOverlay" class="hidden absolute inset-0 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs z-20 flex-col justify-between rounded-3xl p-6 pointer-events-none space-y-4">
                <div class="flex items-center justify-between">
                    <div class="w-48 h-6 rounded-lg skeleton-shimmer"></div>
                    <div class="w-24 h-5 rounded-full skeleton-shimmer"></div>
                </div>
                <div class="h-64 w-full rounded-2xl skeleton-shimmer"></div>
            </div>
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="font-headline text-xl font-bold text-slate-900">Revenue Trend Chart</h2>
                    <p class="text-slate-500 text-xs">Visual timeline of daily revenue and units sold.</p>
                </div>
                <span class="text-xs font-bold px-3 py-1 bg-slate-100 text-slate-600 rounded-full" id="chartDataPoints"><?= count($trendData) ?> data points</span>
            </div>
            <div class="w-full h-80 relative">
                <canvas id="salesTrendChart"></canvas>
            </div>
        </div>

        <!-- CATEGORY & PAYMENT METHOD BREAKDOWNS (Full Width Grid) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <!-- Category Revenue Breakdown -->
            <div class="panel p-6 border border-slate-200/80">
                <h3 class="font-headline text-base font-bold text-slate-900 mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-lg">category</span> Category Breakdown
                </h3>
                <div class="space-y-3" id="categoryBreakdownContainer">
                    <?php if (!empty($catBreakdown)): ?>
                        <?php foreach ($catBreakdown as $cb):
                            $pct = $kpi['total_revenue'] > 0 ? ($cb['revenue'] / $kpi['total_revenue']) * 100 : 0;
                        ?>
                        <div>
                            <div class="flex justify-between text-xs font-semibold mb-1">
                                <span class="text-slate-800 capitalize"><?= e($cb['category']) ?></span>
                                <span class="text-primary font-bold"><?= money($cb['revenue']) ?></span>
                            </div>
                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-primary rounded-full" style="width: <?= min(100, max(2, $pct)) ?>%"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-xs text-slate-400 py-4 text-center">No category data for this period.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Payment Method Split -->
            <div class="panel p-6 border border-slate-200/80">
                <h3 class="font-headline text-base font-bold text-slate-900 mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-lg">account_balance_wallet</span> Payment Method Split
                </h3>
                <div class="grid grid-cols-2 gap-3" id="paymentBreakdownContainer">
                    <?php foreach ($payBreakdown as $pb): ?>
                        <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100 text-center">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1"><?= e($pb['payment_method']) ?></span>
                            <p class="text-lg font-bold text-slate-900"><?= money($pb['revenue']) ?></p>
                            <span class="text-[11px] text-slate-500 font-medium"><?= $pb['count'] ?> transactions</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- DETAILED CONVERTIBLE TABLE PREVIEW -->
        <div id="sales-table" class="panel overflow-hidden border border-slate-200/80 shadow-sm" style="position:relative;">
            <div id="tableLoadingOverlay" class="hidden absolute inset-0 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs z-20 flex-col justify-start rounded-2xl p-6 pointer-events-none space-y-3">
                <div class="h-10 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 rounded-xl">
                    <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-40 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                    <div class="ml-auto w-24 h-4 rounded skeleton-shimmer"></div>
                </div>
                <div class="space-y-2">
                    <div class="h-12 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-48 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
                    </div>
                    <div class="h-12 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-36 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
                    </div>
                    <div class="h-12 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-40 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
                    </div>
                </div>
            </div>
            <div class="p-5 bg-slate-50/80 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-headline font-bold text-base text-slate-900">Filtered Sales Data Table</h3>
                    <p class="text-xs text-slate-500">Preview of rows included in the Excel download.</p>
                </div>
                <a href="<?= e($excelUrl) ?>" id="tableExcelBtn" class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-4 py-2 rounded-xl text-xs shadow shadow-[#EC1760]/20 transition flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm">download</span> Download Full Excel Sheet
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100/70 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3 font-bold text-slate-700 uppercase tracking-wider">Order ID</th>
                            <th class="px-5 py-3 font-bold text-slate-700 uppercase tracking-wider">Date & Time</th>
                            <th class="px-5 py-3 font-bold text-slate-700 uppercase tracking-wider">Product Name</th>
                            <th class="px-5 py-3 font-bold text-slate-700 uppercase tracking-wider">Category</th>
                            <th class="px-5 py-3 font-bold text-slate-700 uppercase tracking-wider">Qty</th>
                            <th class="px-5 py-3 font-bold text-slate-700 uppercase tracking-wider">Unit Price</th>
                            <th class="px-5 py-3 font-bold text-slate-700 uppercase tracking-wider">Total Amount</th>
                            <th class="px-5 py-3 font-bold text-slate-700 uppercase tracking-wider">Method</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" id="analyticsTableBody">
                        <?php foreach ($tableSales as $ts): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-5 py-3 font-mono font-bold text-slate-800"><?= e($ts['sale_code']) ?></td>
                                <td class="px-5 py-3 text-slate-600 whitespace-nowrap"><?= date('M d, Y h:i A', strtotime($ts['sale_date'])) ?></td>
                                <td class="px-5 py-3 font-bold text-slate-900"><?= e($ts['product_name']) ?></td>
                                <td class="px-5 py-3 text-slate-600 capitalize"><?= e($ts['category']) ?></td>
                                <td class="px-5 py-3 font-bold text-slate-800"><?= (int)$ts['quantity'] ?></td>
                                <td class="px-5 py-3 text-slate-600"><?= money($ts['unit_price']) ?></td>
                                <td class="px-5 py-3 font-bold text-primary"><?= money($ts['total_amount']) ?></td>
                                <td class="px-5 py-3">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= $ts['payment_method'] === 'GCash' ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700' ?>">
                                        <?= e($ts['payment_method']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$tableSales): ?>
                            <tr>
                                <td colspan="8" class="px-5 py-8 text-center text-slate-400 font-medium">
                                    No sales records found matching the active filters.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Table Pagination -->
            <div id="analysisPaginationWrap">
            <?php if ($totalPages > 1): ?>
                <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-between items-center text-xs">
                    <span class="text-slate-500 font-medium">Page <?= $page ?> of <?= $totalPages ?> (<?= $totalRecords ?> total records)</span>
                    <div class="flex gap-1">
                        <button type="button" data-page="<?= max(1, $page - 1) ?>" class="analysis-page-btn px-3 py-1.5 border-2 border-[#EC1760] text-[#EC1760] rounded-lg font-bold bg-white hover:bg-[#EC1760] hover:text-white transition <?= $page <= 1 ? 'opacity-40 pointer-events-none' : '' ?>">Prev</button>
                        <button type="button" data-page="<?= min($totalPages, $page + 1) ?>" class="analysis-page-btn px-3 py-1.5 border-2 border-[#EC1760] text-[#EC1760] rounded-lg font-bold bg-white hover:bg-[#EC1760] hover:text-white transition <?= $page >= $totalPages ? 'opacity-40 pointer-events-none' : '' ?>">Next</button>
                    </div>
                </div>
            <?php endif; ?>
            </div>
        </div>

    </div>
</main>

<!-- CHART.JS LIBRARY -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
/* ================================================================
   SALES ANALYSIS PAGE - AJAX ENGINE
   Preset buttons, filter form, reset, pagination -> no page reload
   Chart updates in-place. Export Excel stays as normal link.
================================================================ */
document.addEventListener('DOMContentLoaded', function () {

    /* ---- Chart init ---- */
    const ctx = document.getElementById('salesTrendChart').getContext('2d');
    let salesChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [
                {
                    label: 'Revenue (\u20b1)',
                    data: <?= json_encode($chartRevenues) ?>,
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79,70,229,0.08)',
                    fill: true, tension: 0.3, borderWidth: 3,
                    pointBackgroundColor: '#4f46e5', pointRadius: 4,
                    yAxisID: 'y'
                },
                {
                    label: 'Units Sold',
                    data: <?= json_encode($chartUnits) ?>,
                    borderColor: '#10b981', backgroundColor: 'transparent',
                    borderDash: [5,5], tension: 0.3, borderWidth: 2,
                    pointBackgroundColor: '#10b981', pointRadius: 3,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'top', labels: { font: { family: 'Inter, sans-serif', weight: 'bold', size: 11 } } } },
            scales: {
                x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                y: { type: 'linear', display: true, position: 'left', ticks: { callback: v => '\u20b1' + v.toLocaleString(), font: { size: 10 } } },
                y1: { type: 'linear', display: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { font: { size: 10 } } }
            }
        }
    });

    /* ---- DOM refs ---- */
    const form               = document.getElementById('analyticsFilterForm');
    const presetField        = document.getElementById('presetField');
    const dateFromInput      = document.getElementById('dateFromInput');
    const dateToInput        = document.getElementById('dateToInput');
    const tableBody          = document.getElementById('analyticsTableBody');
    const paginationWrap     = document.getElementById('analysisPaginationWrap');
    const catContainer       = document.getElementById('categoryBreakdownContainer');
    const payContainer       = document.getElementById('paymentBreakdownContainer');
    const kpiRevenue         = document.getElementById('kpiRevenue');
    const kpiUnits           = document.getElementById('kpiUnits');
    const kpiOrders          = document.getElementById('kpiOrders');
    const kpiAvg             = document.getElementById('kpiAvg');
    const chartDataPoints    = document.getElementById('chartDataPoints');
    const chartLoadingOverlay= document.getElementById('chartLoadingOverlay');
    const tableLoadingOverlay= document.getElementById('tableLoadingOverlay');
    const excelExportBtn     = document.getElementById('excelExportBtn');
    const tableExcelBtn      = document.getElementById('tableExcelBtn');
    const resetBtn           = document.getElementById('resetAnalyticsBtn');

    /* ---- Loading ---- */
    function showLoading() {
        if (chartLoadingOverlay) { chartLoadingOverlay.classList.remove('hidden'); chartLoadingOverlay.classList.add('flex'); }
        if (tableLoadingOverlay) { tableLoadingOverlay.classList.remove('hidden'); tableLoadingOverlay.classList.add('flex'); }
    }
    function hideLoading() {
        if (chartLoadingOverlay) { chartLoadingOverlay.classList.add('hidden'); chartLoadingOverlay.classList.remove('flex'); }
        if (tableLoadingOverlay) { tableLoadingOverlay.classList.add('hidden'); tableLoadingOverlay.classList.remove('flex'); }
    }

    /* ---- Toast ---- */
    function showToast(msg, type) {
        const colors = { success: 'bg-emerald-600', error: 'bg-red-600', info: 'bg-slate-700' };
        const t = document.createElement('div');
        t.className = 'fixed bottom-5 right-5 z-[200] px-5 py-3 rounded-2xl text-white text-sm font-semibold shadow-xl flex items-center gap-2 ' + (colors[type] || colors.info) + ' transition-all duration-300 translate-y-4 opacity-0';
        const icon = type === 'success' ? 'check_circle' : type === 'error' ? 'error' : 'info';
        t.innerHTML = '<span class="material-symbols-outlined text-base">' + icon + '</span>' + msg;
        document.body.appendChild(t);
        requestAnimationFrame(() => t.classList.remove('translate-y-4','opacity-0'));
        setTimeout(() => { t.classList.add('translate-y-4','opacity-0'); setTimeout(() => t.remove(), 300); }, 3500);
    }

    /* ---- Params from form ---- */
    function getParams(overrides) {
        overrides = overrides || {};
        const fd = new FormData(form);
        const params = {};
        for (const [k, v] of fd.entries()) { if (v.trim()) params[k] = v.trim(); }
        return Object.assign(params, overrides);
    }

    /* ---- Preset highlight ---- */
    function highlightPreset(active) {
        document.querySelectorAll('.preset-btn').forEach(b => {
            const on = b.dataset.preset === active;
            b.className = 'preset-btn px-3 py-1.5 rounded-lg text-xs font-bold transition ' +
                (on ? 'bg-[#EC1760] text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-[#EC1760]/10 hover:text-[#EC1760] border border-slate-200');
        });
    }

    /* ---- Bind pagination ---- */
    function bindPagination() {
        document.querySelectorAll('.analysis-page-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const pg = parseInt(this.dataset.page, 10);
                if (!isNaN(pg)) fetchAnalytics(getParams({ page: pg }));
            });
        });
    }

    /* ---- Core AJAX fetch ---- */
    let controller = null;
    function fetchAnalytics(params, push) {
        push = push !== false;
        if (controller) controller.abort();
        controller = new AbortController();
        const qs = new URLSearchParams(params).toString();
        showLoading();
        fetch('sales_analysis.php?' + qs, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            signal: controller.signal
        })
        .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(data => {
            hideLoading();
            if (!data.success) { showToast(data.message || 'Error loading analytics.', 'error'); return; }
            /* KPIs */
            if (kpiRevenue) kpiRevenue.innerHTML = data.kpi.total_revenue;
            if (kpiUnits)   kpiUnits.innerHTML   = data.kpi.total_units_sold + ' <span class="text-xs font-normal text-slate-500">items</span>';
            if (kpiOrders)  kpiOrders.innerHTML  = data.kpi.total_orders + ' <span class="text-xs font-normal text-slate-500">orders</span>';
            if (kpiAvg)     kpiAvg.innerHTML     = data.kpi.avg_order_value;
            /* Chart */
            if (salesChart) {
                salesChart.data.labels = data.chart.labels;
                salesChart.data.datasets[0].data = data.chart.revenue;
                salesChart.data.datasets[1].data = data.chart.units;
                salesChart.update('active');
            }
            if (chartDataPoints) chartDataPoints.textContent = data.chart.points + ' data points';
            /* Breakdowns */
            if (catContainer) catContainer.innerHTML = data.html_categories;
            if (payContainer) payContainer.innerHTML = data.html_payments;
            /* Table */
            if (tableBody) tableBody.innerHTML = data.html_table_rows;
            /* Pagination */
            if (paginationWrap) { paginationWrap.innerHTML = data.html_pagination; bindPagination(); }
            /* Export links */
            if (excelExportBtn) excelExportBtn.href = data.export_url;
            if (tableExcelBtn)  tableExcelBtn.href  = data.export_url;
            /* Preset highlight */
            highlightPreset(data.preset);
            /* Restore date inputs */
            if (dateFromInput && data.date_from) dateFromInput.value = data.date_from;
            if (dateToInput   && data.date_to)   dateToInput.value   = data.date_to;
            /* History */
            if (push) window.history.pushState({ ap: params }, '', 'sales_analysis.php?' + qs);
        })
        .catch(err => {
            hideLoading();
            if (err.name !== 'AbortError') showToast('Failed to load analytics. Please try again.', 'error');
        });
    }

    /* ---- Preset buttons ---- */
    document.querySelectorAll('.preset-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const p = this.dataset.preset;
            if (presetField)   presetField.value   = p;
            if (dateFromInput) dateFromInput.value = '';
            if (dateToInput)   dateToInput.value   = '';
            fetchAnalytics(getParams({ preset: p, page: '1' }));
        });
    });

    /* ---- Form submit ---- */
    if (form) form.addEventListener('submit', e => { e.preventDefault(); fetchAnalytics(getParams({ page: '1' })); });

    /* ---- Reset ---- */
    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            if (form) form.reset();
            if (presetField)   presetField.value   = '30days';
            if (dateFromInput) dateFromInput.value = '';
            if (dateToInput)   dateToInput.value   = '';
            highlightPreset('30days');
            fetchAnalytics({ preset: '30days', page: '1' });
        });
    }

    /* ---- Init pagination ---- */
    bindPagination();

    /* ---- Popstate ---- */
    window.addEventListener('popstate', e => {
        const params = (e.state && e.state.ap) ? e.state.ap : { preset: '30days' };
        fetchAnalytics(params, false);
        if (form) {
            ['date_from','date_to','category','payment_method'].forEach(k => {
                const el = form.querySelector('[name="' + k + '"]');
                if (el) el.value = params[k] || '';
            });
            if (presetField) presetField.value = params.preset || '30days';
            highlightPreset(params.preset || '30days');
        }
    });

});
</script>

<?php render_footer(); ?>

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
foreach (['dateFrom','dateTo','dateFilter'] as $dv) {
    if ($$dv !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $$dv)) $$dv = '';
}

$allowedSorts = ['highest', 'lowest', 'newest', 'oldest'];
if (!in_array($selectedSort, $allowedSorts, true)) $selectedSort = 'newest';

$sortSql = match ($selectedSort) {
    'lowest' => 's.total_amount ASC, s.id ASC',
    'newest' => 's.sale_date DESC, s.id DESC',
    'oldest' => 's.sale_date ASC, s.id ASC',
    default  => 's.total_amount DESC, s.id DESC',
};

// Build WHERE clauses
$conditions = ["s.status = 'Completed'"];
$params = [];

// Legacy single date or new date range
if ($dateFilter !== '') {
    $conditions[] = 'DATE(s.sale_date) = ?';
    $params[]     = $dateFilter;
} else {
    if ($dateFrom !== '') { $conditions[] = 'DATE(s.sale_date) >= ?'; $params[] = $dateFrom; }
    if ($dateTo   !== '') { $conditions[] = 'DATE(s.sale_date) <= ?'; $params[] = $dateTo; }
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

// Check if any advanced filter is active
$hasAdvanced = $keyword !== '' || $catFilter !== '' || $amountMin !== '' || $amountMax !== '' || $dateFrom !== '' || $dateTo !== '';

// Fetch all categories for filter dropdown
$allCategories = fetch_all($pdo, 'SELECT DISTINCT LOWER(category) AS cat FROM products WHERE is_archived = 0 ORDER BY cat ASC');

// Fetch all product names for autocomplete suggestions
$productSuggestions = fetch_all($pdo, 'SELECT DISTINCT name FROM products WHERE is_archived = 0 ORDER BY name ASC');
$suggestionNames = array_column($productSuggestions, 'name');


/* =======================
   PAGINATION
======================= */
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

/* =======================
   FETCH DATA
======================= */
$totalEntries = fetch_one(
    $pdo,
    "SELECT COUNT(*) as total
     FROM sales s
     JOIN products p ON p.id = s.product_id
     $whereSql",
    $params
)['total'] ?? 0;

$totalPages = ceil($totalEntries / $perPage);

$sales = fetch_all(
    $pdo,
    "SELECT s.*, p.name AS product_name, p.category, p.image_url, p.details, p.color, p.size
     FROM sales s
     JOIN products p ON p.id = s.product_id
     $whereSql
     ORDER BY $sortSql
     LIMIT $perPage OFFSET $offset",
    $params
);

$salesTotals = fetch_one(
    $pdo,
    "SELECT 
        COALESCE(SUM(s.total_amount),0) as total_revenue,
        COALESCE(SUM(p.cost_price * s.quantity),0) as total_cogs
     FROM sales s
     JOIN products p ON p.id = s.product_id
     $whereSql",
    $params
);
$totalSales = $salesTotals['total_revenue'] ?? 0;
$totalCogs  = $salesTotals['total_cogs'] ?? 0;

$vatRate    = 0.12;
$vatBase    = $totalSales / (1 + $vatRate);
$vatAmount  = $totalSales - $vatBase;
$netRevenue = $vatBase;
$grossProfit = $netRevenue - $totalCogs;
$profitMargin = $netRevenue > 0 ? ($grossProfit / $netRevenue) * 100 : 0;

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

$weekSales = fetch_all(
    $pdo,
    "SELECT DATE(sale_date) sale_day, COALESCE(SUM(total_amount),0) total
     FROM sales
     WHERE status = 'Completed' " . ($dateFilter !== '' ? "AND DATE(sale_date) = ?" : "") . "
     GROUP BY DATE(sale_date)
     ORDER BY sale_day DESC
     LIMIT 30",
    $dateFilter !== '' ? [$dateFilter] : []
);


/* =======================
   AJAX RESPONSE BRANCH
   Returns JSON fragments when requested via XHR
======================= */
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
          || isset($_GET['ajax']);

if ($isAjax) {
    // ----- Build active filter tags HTML -----
    $ajaxActiveTags = [];
    if ($dateFrom !== '' || $dateTo !== '') {
        $t = '';
        if ($dateFrom !== '' && $dateTo !== '') $t = date('M d, Y', strtotime($dateFrom)) . ' – ' . date('M d, Y', strtotime($dateTo));
        elseif ($dateFrom !== '') $t = 'From ' . date('M d, Y', strtotime($dateFrom));
        else $t = 'Until ' . date('M d, Y', strtotime($dateTo));
        $ajaxActiveTags[] = ['icon' => 'calendar_today', 'label' => $t];
    }
    if ($dateFilter !== '') $ajaxActiveTags[] = ['icon' => 'calendar_today', 'label' => date('M d, Y', strtotime($dateFilter))];
    if ($keyword !== '')   $ajaxActiveTags[] = ['icon' => 'search',        'label' => '"' . $keyword . '"'];
    if ($catFilter !== '') $ajaxActiveTags[] = ['icon' => 'category',       'label' => ucfirst($catFilter)];
    if ($amountMin !== '' || $amountMax !== '') {
        $rl = '₱';
        if ($amountMin !== '') $rl .= number_format((float)$amountMin, 2);
        $rl .= ' – ';
        if ($amountMax !== '') $rl .= '₱' . number_format((float)$amountMax, 2);
        $ajaxActiveTags[] = ['icon' => 'payments', 'label' => $rl];
    }
    $tagsHtml = '';
    if (!empty($ajaxActiveTags)) {
        $tagsHtml .= '<div class="flex flex-wrap items-center gap-2">';
        $tagsHtml .= '<span class="text-xs font-bold text-secondary uppercase tracking-widest">Active:</span>';
        foreach ($ajaxActiveTags as $tag) {
            $tagsHtml .= '<span class="flex items-center gap-1.5 text-xs font-bold bg-primary/10 text-primary px-3 py-1.5 rounded-full">';
            $tagsHtml .= '<span class="material-symbols-outlined text-sm">' . $tag['icon'] . '</span>';
            $tagsHtml .= e($tag['label']);
            $tagsHtml .= '</span>';
        }
        $tagsHtml .= '</div>';
    }

    // ----- Build financial summary HTML -----
    $profitColor  = $grossProfit >= 0 ? 'border-emerald-500 bg-emerald-50' : 'border-red-500 bg-red-50';
    $profitText   = $grossProfit >= 0 ? 'text-emerald-700' : 'text-red-700';
    $profitPct    = $grossProfit >= 0 ? 'text-emerald-600' : 'text-red-600';
    $summaryLabel = $dateFilter !== '' ? 'Showing for ' . e($dateFilter) : 'Filtered Results';
    $summaryHtml  = '';
    $summaryHtml .= '<div class="flex items-center justify-between mb-4">';
    $summaryHtml .= '<h3 class="font-headline text-xl font-bold">Financial Summary</h3>';
    $summaryHtml .= '<p class="text-secondary text-xs">' . $summaryLabel . '</p>';
    $summaryHtml .= '</div>';
    $summaryHtml .= '<div class="grid grid-cols-2 gap-4">';
    $summaryHtml .= '<div class="bg-surface-container-low p-4 rounded-2xl"><p class="text-[10px] uppercase tracking-widest text-secondary font-bold mb-1">Total Sales (Inc. VAT)</p><p class="text-xl md:text-2xl font-headline font-bold text-slate-900">' . money($totalSales) . '</p></div>';
    $summaryHtml .= '<div class="bg-surface-container-low p-4 rounded-2xl"><p class="text-[10px] uppercase tracking-widest text-secondary font-bold mb-1">VAT Collected (12%)</p><p class="text-xl md:text-2xl font-headline font-bold text-slate-900">' . money($vatAmount) . '</p></div>';
    $summaryHtml .= '<div class="bg-surface-container-low p-4 rounded-2xl"><p class="text-[10px] uppercase tracking-widest text-secondary font-bold mb-1">Cost of Goods (COGS)</p><p class="text-xl md:text-2xl font-headline font-bold text-slate-900">' . money($totalCogs) . '</p></div>';
    $summaryHtml .= '<div class="bg-surface-container-low p-4 rounded-2xl border-l-4 ' . $profitColor . '"><p class="text-[10px] uppercase tracking-widest text-secondary font-bold mb-1">Gross Profit</p><div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5"><p class="text-xl md:text-2xl font-headline font-bold ' . $profitText . '">' . money($grossProfit) . '</p><span class="text-xs font-bold ' . $profitPct . '">(' . number_format($profitMargin, 1) . '%)</span></div></div>';
    $summaryHtml .= '</div>';

    // ----- Build table rows HTML -----
    ob_start();
    if (!empty($sales)) {
        foreach ($sales as $sale) {
            $attrs = [];
            $displayColor = !empty($sale['color']) && strtolower(trim($sale['color'])) !== 'undecided' ? $sale['color'] : ($sale['selected_color'] ?? '');
            $displaySize  = !empty($sale['size']) ? $sale['size'] : ($sale['selected_size'] ?? '');
            if (!empty($displayColor) && strtolower(trim($displayColor)) !== 'undecided') {
                $attrs[] = '<span class="inline-flex items-center text-[10px] font-bold uppercase tracking-widest bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full">' . e($displayColor) . '</span>';
            }
            if (!empty($displaySize)) {
                $attrs[] = '<span class="inline-flex items-center text-[10px] font-bold uppercase tracking-widest bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full">' . e($displaySize) . '</span>';
            }
            if (!empty($sale['details'])) {
                $attrs[] = '<span class="text-[11px] text-secondary">' . e($sale['details']) . '</span>';
            }
            ?>
            <tr data-search-row>
                <td class="px-3 sm:px-4 md:px-7 py-3.5 sm:py-4 md:py-6 font-mono text-xs sm:text-sm whitespace-nowrap">
                    <a href="#" class="receipt-link text-primary hover:underline inline-flex items-center gap-1 font-bold bg-slate-100 hover:bg-slate-200/80 px-2 py-1 rounded-lg transition" data-sale-code="<?= e($sale['sale_code']) ?>" title="View Sales Invoice">
                        #<?= e($sale['sale_code']) ?>
                        <span class="material-symbols-outlined text-[13px] sm:text-[14px]">receipt_long</span>
                    </a>
                    <button type="button" onclick="viewSaleOrderDetails('<?= e(addslashes($sale['sale_code'])) ?>')" class="mt-1 text-[10px] sm:text-[11px] text-[#EC1760] font-bold hover:underline flex items-center gap-1 whitespace-nowrap" title="View Order &amp; Customer Details">
                        <span class="material-symbols-outlined text-[12px]">list_alt</span>VIEW DETAILS
                    </button>
                </td>
                <td class="px-4 md:px-7 py-6 whitespace-nowrap">
                    <div class="flex items-center gap-3">
                        <img src="<?= e(product_image($sale['image_url'])) ?>" alt="<?= e($sale['product_name']) ?>" class="w-12 h-12 rounded-lg object-cover" onerror="this.onerror=null;this.src='assets/images/placeholder.png';">
                        <div class="min-w-0">
                            <p class="font-semibold"><?= e($sale['product_name']) ?></p>
                            <?php if (!empty($attrs)): ?>
                            <div class="flex flex-wrap items-center gap-1 mt-1"><?= implode('', $attrs) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </td>
                <td class="px-4 md:px-5 py-6 font-semibold"><?= str_pad((string)$sale['quantity'], 2, '0', STR_PAD_LEFT) ?> Unit(s)</td>
                <td class="px-4 md:px-5 py-6 font-semibold"><?= money($sale['total_amount']) ?></td>
                <td class="px-4 md:px-5 py-6 text-secondary"><?= date('M d, H:i', strtotime($sale['sale_date'])) ?></td>
                <td class="px-4 md:px-7 py-6 text-right">
                    <span class="status-pill <?= status_badge($sale['status']) ?>"><?= e($sale['status']) ?></span>
                </td>
            </tr>
            <?php
        }
    } else {
        $parts = [];
        if ($keyword !== '') $parts[] = 'matching "' . e($keyword) . '"';
        if ($catFilter !== '') $parts[] = 'in ' . ucfirst(e($catFilter));
        if ($dateFrom !== '' || $dateTo !== '') {
            if ($dateFrom !== '' && $dateTo !== '') $parts[] = 'from ' . date('M d', strtotime($dateFrom)) . ' to ' . date('M d, Y', strtotime($dateTo));
            elseif ($dateFrom !== '') $parts[] = 'from ' . date('M d, Y', strtotime($dateFrom));
            else $parts[] = 'until ' . date('M d, Y', strtotime($dateTo));
        }
        if ($dateFilter !== '') $parts[] = 'for ' . date('M d, Y', strtotime($dateFilter));
        echo '<tr><td colspan="6" class="px-4 md:px-7 py-10 text-center text-secondary">No sales found' . (!empty($parts) ? ' ' . implode(', ', $parts) : '') . '.</td></tr>';
    }
    $tableRowsHtml = ob_get_clean();

    // ----- Build pagination HTML -----
    if (!function_exists('getPageUrl')) {
        function getPageUrl($p, $params) {
            $params['page'] = $p;
            return 'sales.php?' . http_build_query($params);
        }
    }
    $qp = $_GET;
    ob_start();
    if ($totalPages > 1) {
        $startPage = max(1, $page - 2);
        $endPage   = min($totalPages, $startPage + 4);
        if ($endPage - $startPage < 4) $startPage = max(1, $endPage - 4);
        echo '<div class="px-7 py-5 bg-slate-50/50 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-center gap-4"><div class="flex items-center gap-2">';
        // prev
        if ($page > 1) echo '<a href="' . getPageUrl($page - 1, $qp) . '" data-page="' . ($page - 1) . '" class="ajax-page w-10 h-10 flex items-center justify-center rounded-xl bg-white border border-slate-200 text-slate-600 hover:border-primary hover:text-primary transition shadow-sm"><span class="material-symbols-outlined text-lg">chevron_left</span></a>';
        else          echo '<div class="w-10 h-10 flex items-center justify-center rounded-xl bg-slate-100 border border-slate-100 text-slate-300 cursor-not-allowed"><span class="material-symbols-outlined text-lg">chevron_left</span></div>';
        // page numbers
        echo '<div class="flex items-center gap-1">';
        for ($i = $startPage; $i <= $endPage; $i++) {
            $cls = $i === $page ? 'bg-[#EC1760] text-white shadow-[#EC1760]/20' : 'bg-white border border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]';
            echo '<a href="' . getPageUrl($i, $qp) . '" data-page="' . $i . '" class="ajax-page w-10 h-10 flex items-center justify-center rounded-xl font-bold text-xs transition shadow-sm ' . $cls . '">' . $i . '</a>';
        }
        echo '</div>';
        // next
        if ($page < $totalPages) echo '<a href="' . getPageUrl($page + 1, $qp) . '" data-page="' . ($page + 1) . '" class="ajax-page w-10 h-10 flex items-center justify-center rounded-xl bg-white border border-slate-200 text-slate-600 hover:border-primary hover:text-primary transition shadow-sm"><span class="material-symbols-outlined text-lg">chevron_right</span></a>';
        else                     echo '<div class="w-10 h-10 flex items-center justify-center rounded-xl bg-slate-100 border border-slate-100 text-slate-300 cursor-not-allowed"><span class="material-symbols-outlined text-lg">chevron_right</span></div>';
        echo '</div></div>';
    } elseif ($totalEntries > 0) {
        echo '<div class="px-7 py-5 bg-slate-50/50 border-t border-slate-100 text-center"><div class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]">End of Records</div></div>';
    }
    $paginationHtml = ob_get_clean();

    // ----- Build report URL -----
    $ajaxReportUrl = 'sale_report.php';
    $ajaxReportParams = [];
    if ($dateFilter !== '') $ajaxReportParams['sale_date'] = $dateFilter;
    if ($dateFrom !== '')   $ajaxReportParams['date_from'] = $dateFrom;
    if ($dateTo !== '')     $ajaxReportParams['date_to']   = $dateTo;
    if ($keyword !== '')    $ajaxReportParams['keyword']   = $keyword;
    if ($catFilter !== '')  $ajaxReportParams['category']  = $catFilter;
    if ($amountMin !== '')  $ajaxReportParams['amount_min'] = $amountMin;
    if ($amountMax !== '')  $ajaxReportParams['amount_max'] = $amountMax;
    if ($selectedSort !== 'newest') $ajaxReportParams['sort'] = $selectedSort;
    if (!empty($ajaxReportParams)) $ajaxReportUrl .= '?' . http_build_query($ajaxReportParams);

    $ajaxExcelParams = $ajaxReportParams;
    $ajaxExcelParams['export'] = 'excel';
    $ajaxExcelUrl = 'sale_report.php?' . http_build_query($ajaxExcelParams);

    $hasFilters = $hasAdvanced || $dateFilter !== '' || $dateFrom !== '' || $dateTo !== '';

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success'          => true,
        'html_tags'        => $tagsHtml,
        'html_summary'     => $summaryHtml,
        'html_rows'        => $tableRowsHtml,
        'html_pager'       => $paginationHtml,
        'report_url'       => $ajaxReportUrl,
        'report_excel_url' => $ajaxExcelUrl,
        'has_filters'      => $hasFilters,
        'total_entries'    => (int)$totalEntries,
        'current_page'     => (int)$page,
        'total_pages'      => (int)$totalPages,
    ]);
    exit;
}

/* =======================
   LAYOUT
======================= */
$skeletonType = 'table';
render_head('Sales | Betty Threads');
render_sidebar('sales.php');
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<main class="content-shell">
<?php render_topbar('', true); ?>

<div class="p-4 md:p-8 max-w-[1180px] mx-auto">
<?php render_flash(); ?>

<div class="flex flex-col gap-5 mb-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
        <div>
            <h2 class="font-headline text-3xl md:text-5xl font-bold">Sales</h2>
        </div>
        <div class="flex items-center gap-2">
            <span id="filtersActiveBadge" class="text-xs font-bold text-primary bg-primary/10 px-3 py-1.5 rounded-full <?= ($hasAdvanced || $dateFilter !== '' || $dateFrom !== '' || $dateTo !== '') ? '' : 'hidden' ?>">Filters Active</span>
            <button type="button" id="toggleFilterBtn"
                class="flex items-center gap-2 px-5 py-3 bg-white border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white font-bold text-sm rounded-2xl transition">
                <span class="material-symbols-outlined text-base">tune</span>
                <span id="toggleFilterLabel">Show Filters</span>
            </button>
            <a href="sales.php" id="resetFiltersBtn" class="px-5 py-3 bg-white border border-slate-200 rounded-2xl text-sm font-semibold hover:bg-red-50 hover:text-red-600 hover:border-red-200 transition">
                Reset All
            </a>
        </div>
    </div>

    <!-- FILTER PANEL -->
    <div id="filterPanel" class="panel p-5 md:p-7 <?= ($hasAdvanced || $dateFilter !== '' || $dateFrom !== '' || $dateTo !== '') ? '' : 'hidden' ?>">
        <form method="GET" id="salesFilterForm">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5 mb-5">

                <!-- Keyword with Autocomplete -->
                <div>
                    <label class="form-label" for="keywordInput">Search Product / Order ID</label>
                    <div class="relative" id="keywordWrapper">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg pointer-events-none">search</span>
                        <input
                            type="text"
                            name="keyword"
                            id="keywordInput"
                            value="<?= e($keyword) ?>"
                            placeholder="e.g. Black Thread, #ORD-001"
                            class="form-input pl-10"
                            autocomplete="off">
                        <!-- Suggestions dropdown -->
                        <ul id="keywordSuggestions"
                            class="absolute z-50 left-0 right-0 top-full mt-1 bg-white rounded-2xl shadow-xl border border-outline-variant/30 overflow-hidden max-h-56 overflow-y-auto hidden">
                        </ul>
                    </div>
                </div>

                <!-- Category -->
                <div>
                    <label class="form-label">Category</label>
                    <select name="category" class="form-input">
                        <option value="">All Categories</option>
                        <?php foreach ($allCategories as $cat): ?>
                            <option value="<?= e($cat['cat']) ?>" <?= strtolower($catFilter) === $cat['cat'] ? 'selected' : '' ?>>
                                <?= e(ucfirst($cat['cat'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Sort -->
                <div>
                    <label class="form-label">Sort By</label>
                    <select name="sort" class="form-input">
                        <option value="newest" <?= $selectedSort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                        <option value="oldest" <?= $selectedSort === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                        <option value="highest" <?= $selectedSort === 'highest' ? 'selected' : '' ?>>Highest Amount</option>
                        <option value="lowest" <?= $selectedSort === 'lowest' ? 'selected' : '' ?>>Lowest Amount</option>
                    </select>
                </div>

                <!-- Date From -->
                <div>
                    <label class="form-label">Date From</label>
                    <input type="date" name="date_from" value="<?= e($dateFrom) ?>" class="form-input">
                </div>

                <!-- Date To -->
                <div>
                    <label class="form-label">Date To</label>
                    <input type="date" name="date_to" value="<?= e($dateTo) ?>" class="form-input">
                </div>

                <!-- Amount Range -->
                <div>
                    <label class="form-label">Amount Range (₱)</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="amount_min" value="<?= e($amountMin) ?>" placeholder="Min" min="0" class="form-input w-full">
                        <span class="text-secondary font-bold text-sm">–</span>
                        <input type="number" name="amount_max" value="<?= e($amountMax) ?>" placeholder="Max" min="0" class="form-input w-full">
                    </div>
                </div>

            </div>

            <!-- Quick Date Shortcuts -->
            <div class="flex flex-wrap gap-2 mb-5">
                <span class="text-xs font-bold text-secondary uppercase tracking-widest self-center">Quick:</span>
                <?php
                $quickDates = [
                    'Today'      => [date('Y-m-d'), date('Y-m-d')],
                    'Yesterday'  => [date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))],
                    'This Week'  => [date('Y-m-d', strtotime('monday this week')), date('Y-m-d')],
                    'This Month' => [date('Y-m-01'), date('Y-m-d')],
                    'This Year'  => [date('Y-01-01'), date('Y-m-d')],
                ];
                foreach ($quickDates as $label => [$from, $to]):
                    $isActive = $dateFrom === $from && $dateTo === $to;
                ?>
                <button type="button"
                    class="quick-date text-xs font-bold px-4 py-2 rounded-xl border transition <?= $isActive ? 'bg-[#EC1760] text-white border-[#EC1760]' : 'bg-white border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]' ?>"
                    data-from="<?= $from ?>" data-to="<?= $to ?>">
                    <?= $label ?>
                </button>
                <?php endforeach; ?>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="sales.php" class="px-6 py-3 rounded-xl border border-slate-200 text-slate-600 font-semibold text-sm hover:bg-slate-50 transition">Clear Filters</a>
                <button type="submit" class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-3 px-8 rounded-xl text-sm flex items-center gap-2 shadow-lg shadow-[#EC1760]/20 transition-colors">
                    <span class="material-symbols-outlined text-base">search</span>
                    Apply Filters
                </button>
            </div>
        </form>
    </div>

    <!-- ACTIVE FILTER TAGS -->
    <?php
    $activeTags = [];
    if ($dateFrom !== '' || $dateTo !== '') {
        $tagText = '';
        if ($dateFrom !== '' && $dateTo !== '') $tagText = date('M d, Y', strtotime($dateFrom)) . ' – ' . date('M d, Y', strtotime($dateTo));
        elseif ($dateFrom !== '') $tagText = 'From ' . date('M d, Y', strtotime($dateFrom));
        else $tagText = 'Until ' . date('M d, Y', strtotime($dateTo));
        $activeTags[] = ['icon' => 'calendar_today', 'label' => $tagText];
    }
    if ($dateFilter !== '') $activeTags[] = ['icon' => 'calendar_today', 'label' => date('M d, Y', strtotime($dateFilter))];
    if ($keyword !== '') $activeTags[] = ['icon' => 'search', 'label' => '"' . $keyword . '"'];
    if ($catFilter !== '') $activeTags[] = ['icon' => 'category', 'label' => ucfirst($catFilter)];
    if ($amountMin !== '' || $amountMax !== '') {
        $rangeLabel = '₱';
        if ($amountMin !== '') $rangeLabel .= number_format((float)$amountMin, 2);
        $rangeLabel .= ' – ';
        if ($amountMax !== '') $rangeLabel .= '₱' . number_format((float)$amountMax, 2);
        $activeTags[] = ['icon' => 'payments', 'label' => $rangeLabel];
    }
    ?>
    <div id="activeFilterTagsContainer">
    <?php if (!empty($activeTags)): ?>
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-bold text-secondary uppercase tracking-widest">Active:</span>
        <?php foreach ($activeTags as $tag): ?>
        <span class="flex items-center gap-1.5 text-xs font-bold bg-primary/10 text-primary px-3 py-1.5 rounded-full">
            <span class="material-symbols-outlined text-sm"><?= $tag['icon'] ?></span>
            <?= e($tag['label']) ?>
        </span>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    </div>
</div>

<script>
(function(){
    const btn = document.getElementById('toggleFilterBtn');
    const panel = document.getElementById('filterPanel');
    const label = document.getElementById('toggleFilterLabel');
    const isOpen = !panel.classList.contains('hidden');
    label.textContent = isOpen ? 'Hide Filters' : 'Show Filters';

    btn.addEventListener('click', () => {
        panel.classList.toggle('hidden');
        label.textContent = panel.classList.contains('hidden') ? 'Show Filters' : 'Hide Filters';
    });

    // Quick date buttons
    document.querySelectorAll('.quick-date').forEach(qBtn => {
        qBtn.addEventListener('click', () => {
            document.querySelector('[name="date_from"]').value = qBtn.dataset.from;
            document.querySelector('[name="date_to"]').value = qBtn.dataset.to;
        });
    });

    // Autocomplete for Keyword
    const input = document.getElementById('keywordInput');
    const suggestionsBox = document.getElementById('keywordSuggestions');
    const products = <?= json_encode($suggestionNames) ?>;

    if (input && suggestionsBox && products.length > 0) {
        input.addEventListener('input', function() {
            const val = this.value.trim().toLowerCase();
            suggestionsBox.innerHTML = '';
            
            if (val.length === 0) {
                suggestionsBox.classList.add('hidden');
                return;
            }
            
            const matches = products.filter(p => p.toLowerCase().includes(val)).slice(0, 8); // Max 8 suggestions
            
            if (matches.length > 0) {
                matches.forEach(match => {
                    const li = document.createElement('li');
                    li.className = 'px-4 py-3 hover:bg-slate-50 cursor-pointer text-sm border-b border-slate-100 last:border-0 transition';
                    
                    // Highlight match
                    const regex = new RegExp(`(${val})`, 'gi');
                    li.innerHTML = match.replace(regex, '<span class="font-bold text-primary">$1</span>');
                    
                    li.addEventListener('click', () => {
                        input.value = match;
                        suggestionsBox.classList.add('hidden');
                    });
                    
                    suggestionsBox.appendChild(li);
                });
                suggestionsBox.classList.remove('hidden');
            } else {
                suggestionsBox.classList.add('hidden');
            }
        });

        // Hide suggestions when clicking outside
        document.addEventListener('click', function(e) {
            if (!input.contains(e.target) && !suggestionsBox.contains(e.target)) {
                suggestionsBox.classList.add('hidden');
            }
        });
        
        // Show suggestions on focus if there's text
        input.addEventListener('focus', function() {
            if (this.value.trim().length > 0) {
                const event = new Event('input');
                this.dispatchEvent(event);
            }
        });
    }
})();
</script>


<div class="grid grid-cols-1 xl:grid-cols-[1.7fr_.8fr] gap-8 mb-8">
    <div class="panel p-6 md:p-8 min-h-[260px] flex flex-col justify-center" id="financialSummaryPanel">
        <div id="financialSummaryContainer">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-headline text-xl font-bold">Financial Summary</h3>
            <p class="text-secondary text-xs">
                <?= $dateFilter !== '' ? 'Showing for ' . e($dateFilter) : 'Filtered Results' ?>
            </p>
        </div>
        
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-surface-container-low p-4 rounded-2xl">
                <p class="text-[10px] uppercase tracking-widest text-secondary font-bold mb-1">Total Sales (Inc. VAT)</p>
                <p class="text-xl md:text-2xl font-headline font-bold text-slate-900"><?= money($totalSales) ?></p>
            </div>
            <div class="bg-surface-container-low p-4 rounded-2xl">
                <p class="text-[10px] uppercase tracking-widest text-secondary font-bold mb-1">VAT Collected (12%)</p>
                <p class="text-xl md:text-2xl font-headline font-bold text-slate-900"><?= money($vatAmount) ?></p>
            </div>
            <div class="bg-surface-container-low p-4 rounded-2xl">
                <p class="text-[10px] uppercase tracking-widest text-secondary font-bold mb-1">Cost of Goods (COGS)</p>
                <p class="text-xl md:text-2xl font-headline font-bold text-slate-900"><?= money($totalCogs) ?></p>
            </div>
            <div class="bg-surface-container-low p-4 rounded-2xl border-l-4 <?= $grossProfit >= 0 ? 'border-emerald-500 bg-emerald-50' : 'border-red-500 bg-red-50' ?>">
                <p class="text-[10px] uppercase tracking-widest text-secondary font-bold mb-1">Gross Profit</p>
                <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                    <p class="text-xl md:text-2xl font-headline font-bold <?= $grossProfit >= 0 ? 'text-emerald-700' : 'text-red-700' ?>">
                        <?= money($grossProfit) ?>
                    </p>
                    <span class="text-xs font-bold <?= $grossProfit >= 0 ? 'text-emerald-600' : 'text-red-600' ?>">
                        (<?= number_format($profitMargin, 1) ?>%)
                    </span>
                </div>
            </div>
        </div>
        </div><!-- /financialSummaryContainer -->
    </div>

    <div class="panel p-6">
        <div class="flex items-center justify-between mb-6">
            <h4 class="font-headline text-xl md:text-2xl font-bold">Daily Sales Summary</h4>
        </div>

        <div class="space-y-4 max-h-[320px] overflow-y-auto pr-2">
            <?php 
            $today = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            
            $displaySales = [];
            $displaySales[$today] = $todaySales;
            $displaySales[$yesterday] = $yesterdaySales;
            
            foreach ($weekSales as $ws) {
                if ($ws['sale_day'] !== $today && $ws['sale_day'] !== $yesterday) {
                    $displaySales[$ws['sale_day']] = $ws['total'];
                }
            }
            
            foreach ($displaySales as $day => $total): 
                $isToday = $day === $today;
                $isYesterday = $day === $yesterday;
                
                $label = $isToday ? 'Today' : ($isYesterday ? 'Yesterday' : date('l', strtotime($day)));
                $bgClass = $isToday ? 'bg-surface-container-lowest' : '';
            ?>
            <div class="rounded-2xl <?= $bgClass ?> p-4 flex justify-between items-center gap-4">
                <div>
                    <p class="font-semibold"><?= $label ?></p>
                    <p class="text-sm text-secondary"><?= date('M d, Y', strtotime($day)) ?></p>
                </div>
                <p class="font-bold text-lg md:text-xl text-right"><?= money($total) ?></p>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-4">
            <button type="button" id="openSalesHistoryModal" class="small-link uppercase tracking-widest text-xs">
                View History
            </button>
        </div>
    </div>
</div>

<section class="panel overflow-hidden table-wrap" id="transactionsTablePanel">
    <!-- Loading overlay with realistic skeleton rows -->
    <div id="salesLoadingOverlay" class="hidden absolute inset-0 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs z-20 flex-col justify-start rounded-3xl p-6 pointer-events-none space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
            <div class="h-6 w-44 rounded-lg skeleton-shimmer"></div>
            <div class="h-5 w-24 rounded-full skeleton-shimmer"></div>
        </div>
        <div class="space-y-3 pt-1">
            <div class="h-12 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-48 h-4 rounded skeleton-shimmer"></div>
                <div class="w-12 h-4 rounded skeleton-shimmer"></div>
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
            </div>
            <div class="h-12 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-40 h-4 rounded skeleton-shimmer"></div>
                <div class="w-12 h-4 rounded skeleton-shimmer"></div>
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
            </div>
            <div class="h-12 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-52 h-4 rounded skeleton-shimmer"></div>
                <div class="w-12 h-4 rounded skeleton-shimmer"></div>
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
            </div>
            <div class="h-12 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-36 h-4 rounded skeleton-shimmer"></div>
                <div class="w-12 h-4 rounded skeleton-shimmer"></div>
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
            </div>
            <div class="h-12 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-44 h-4 rounded skeleton-shimmer"></div>
                <div class="w-12 h-4 rounded skeleton-shimmer"></div>
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
            </div>
        </div>
    </div>
    <div class="px-4 md:px-7 py-4 md:py-6 flex items-center justify-between">
        <h3 class="font-headline text-xl md:text-[2rem] font-semibold">Detailed Transactions</h3>
        <div class="flex gap-2">
            <?php
            $reportUrl = 'sale_report.php';
            $reportParams = [];
            if ($dateFilter !== '') $reportParams['sale_date'] = $dateFilter;
            if ($dateFrom !== '') $reportParams['date_from'] = $dateFrom;
            if ($dateTo !== '') $reportParams['date_to'] = $dateTo;
            if ($keyword !== '') $reportParams['keyword'] = $keyword;
            if ($catFilter !== '') $reportParams['category'] = $catFilter;
            if ($amountMin !== '') $reportParams['amount_min'] = $amountMin;
            if ($amountMax !== '') $reportParams['amount_max'] = $amountMax;
            if ($selectedSort !== 'newest') $reportParams['sort'] = $selectedSort;
            if (!empty($reportParams)) $reportUrl .= '?' . http_build_query($reportParams);
            ?>
            <a href="<?= e($reportUrl) ?>" target="_blank" id="reportDownloadBtn"
               title="Print Sales Report"
               class="w-10 h-10 rounded-xl bg-surface-container-low flex items-center justify-center hover:bg-primary hover:text-white transition-colors duration-200">
                <span class="material-symbols-outlined">download</span>
            </a>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[700px] md:min-w-[900px] lg:min-w-full text-left">
            <thead class="bg-surface-container-low/60">
                <tr>
                    <th class="px-3 sm:px-4 md:px-7 py-3 sm:py-4 text-[10px] sm:text-[11px] uppercase tracking-wider whitespace-nowrap">Order ID</th>
                    <th class="px-3 sm:px-4 md:px-7 py-3 sm:py-4 text-[10px] sm:text-[11px] uppercase tracking-wider">Product</th>
                    <th class="px-3 sm:px-4 md:px-5 py-3 sm:py-4 text-[10px] sm:text-[11px] uppercase tracking-wider">Qty</th>
                    <th class="px-3 sm:px-4 md:px-5 py-3 sm:py-4 text-[10px] sm:text-[11px] uppercase tracking-wider">Total</th>
                    <th class="px-3 sm:px-4 md:px-5 py-3 sm:py-4 text-[10px] sm:text-[11px] uppercase tracking-wider whitespace-nowrap">Date</th>
                    <th class="px-3 sm:px-4 md:px-7 py-3 sm:py-4 text-[10px] sm:text-[11px] uppercase tracking-wider text-right">Status</th>
                </tr>
            </thead>
            <tbody id="salesTableBody">
            <?php if (!empty($sales)): ?>
                <?php foreach ($sales as $sale): ?>
                <tr data-search-row>
                    <td class="px-3 sm:px-4 md:px-7 py-3.5 sm:py-4 md:py-6 font-mono text-xs sm:text-sm whitespace-nowrap">
                        <a href="#" class="receipt-link text-primary hover:underline inline-flex items-center gap-1 font-bold bg-slate-100 hover:bg-slate-200/80 px-2 py-1 rounded-lg transition" data-sale-code="<?= e($sale['sale_code']) ?>" title="View Sales Invoice">
                            #<?= e($sale['sale_code']) ?>
                            <span class="material-symbols-outlined text-[13px] sm:text-[14px]">receipt_long</span>
                        </a>
                        <button type="button" onclick="viewSaleOrderDetails('<?= e(addslashes($sale['sale_code'])) ?>')" class="mt-1 text-[10px] sm:text-[11px] text-[#EC1760] font-bold hover:underline flex items-center gap-1 whitespace-nowrap" title="View Order &amp; Customer Details">
                            <span class="material-symbols-outlined text-[12px]">list_alt</span>VIEW DETAILS
                        </button>
                    </td>
                    <td class="px-4 md:px-7 py-6 whitespace-nowrap">
                        <div class="flex items-center gap-3">
                            <img
                                src="<?= e(product_image($sale['image_url'])) ?>"
                                alt="<?= e($sale['product_name']) ?>"
                                class="w-12 h-12 rounded-lg object-cover"
                                onerror="this.onerror=null;this.src='assets/images/placeholder.png';"
                            >
                            <div class="min-w-0">
                                <p class="font-semibold"><?= e($sale['product_name']) ?></p>
                                <?php
                                    $attrs = [];
                                    $displayColor = !empty($sale['color']) && strtolower(trim($sale['color'])) !== 'undecided' ? $sale['color'] : ($sale['selected_color'] ?? '');
                                    $displaySize  = !empty($sale['size']) ? $sale['size'] : ($sale['selected_size'] ?? '');
                                    if (!empty($displayColor) && strtolower(trim($displayColor)) !== 'undecided') {
                                        $attrs[] = '<span class="inline-flex items-center text-[10px] font-bold uppercase tracking-widest bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full">'
                                            . e($displayColor) . '</span>';
                                    }
                                    if (!empty($displaySize)) {
                                        $attrs[] = '<span class="inline-flex items-center text-[10px] font-bold uppercase tracking-widest bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full">'
                                            . e($displaySize) . '</span>';
                                    }
                                    if (!empty($sale['details'])) {
                                        $attrs[] = '<span class="text-[11px] text-secondary">' . e($sale['details']) . '</span>';
                                    }
                                ?>
                                <?php if (!empty($attrs)): ?>
                                <div class="flex flex-wrap items-center gap-1 mt-1">
                                    <?= implode('', $attrs) ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 md:px-5 py-6 font-semibold"><?= str_pad((string)$sale['quantity'], 2, '0', STR_PAD_LEFT) ?> Unit(s)</td>
                    <td class="px-4 md:px-5 py-6 font-semibold"><?= money($sale['total_amount']) ?></td>
                    <td class="px-4 md:px-5 py-6 text-secondary"><?= date('M d, H:i', strtotime($sale['sale_date'])) ?></td>
                    <td class="px-4 md:px-7 py-6 text-right">
                        <span class="status-pill <?= status_badge($sale['status']) ?>"><?= e($sale['status']) ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="px-4 md:px-7 py-10 text-center text-secondary">
                        No sales found<?php
                            $parts = [];
                            if ($keyword !== '') $parts[] = 'matching "' . e($keyword) . '"';
                            if ($catFilter !== '') $parts[] = 'in ' . ucfirst(e($catFilter));
                            if ($dateFrom !== '' || $dateTo !== '') {
                                if ($dateFrom !== '' && $dateTo !== '') $parts[] = 'from ' . date('M d', strtotime($dateFrom)) . ' to ' . date('M d, Y', strtotime($dateTo));
                                elseif ($dateFrom !== '') $parts[] = 'from ' . date('M d, Y', strtotime($dateFrom));
                                else $parts[] = 'until ' . date('M d, Y', strtotime($dateTo));
                            }
                            if ($dateFilter !== '') $parts[] = 'for ' . date('M d, Y', strtotime($dateFilter));
                            echo !empty($parts) ? ' ' . implode(', ', $parts) : '';
                        ?>.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- PAGINATION FOOTER -->
    <div id="salesPaginationFooter">
    <?php
    if (!function_exists('getPageUrl')) {
        function getPageUrl($p, $params) {
            $params['page'] = $p;
            return 'sales.php?' . http_build_query($params);
        }
    }
    $queryParams = $_GET;
    ?>
    <?php if ($totalPages > 1): ?>
        <div class="px-7 py-5 bg-slate-50/50 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-center gap-4">
            <div class="flex items-center gap-2">
                <!-- PREVIOUS -->
                <?php if ($page > 1): ?>
                    <a href="<?= getPageUrl($page - 1, $queryParams) ?>" data-page="<?= $page - 1 ?>" class="ajax-page w-10 h-10 flex items-center justify-center rounded-xl bg-white border border-slate-200 text-slate-600 hover:border-primary hover:text-primary transition shadow-sm">
                        <span class="material-symbols-outlined text-lg">chevron_left</span>
                    </a>
                <?php else: ?>
                    <div class="w-10 h-10 flex items-center justify-center rounded-xl bg-slate-100 border border-slate-100 text-slate-300 cursor-not-allowed">
                        <span class="material-symbols-outlined text-lg">chevron_left</span>
                    </div>
                <?php endif; ?>

                <!-- PAGE NUMBERS -->
                <div class="flex items-center gap-1">
                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $startPage + 4);
                    if ($endPage - $startPage < 4) $startPage = max(1, $endPage - 4);
                    for ($i = $startPage; $i <= $endPage; $i++):
                    ?>
                        <a href="<?= getPageUrl($i, $queryParams) ?>" data-page="<?= $i ?>" 
                           class="ajax-page w-10 h-10 flex items-center justify-center rounded-xl font-bold text-xs transition shadow-sm <?= $i === $page ? 'bg-[#EC1760] text-white shadow-[#EC1760]/20' : 'bg-white border border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </div>

                <!-- NEXT -->
                <?php if ($page < $totalPages): ?>
                    <a href="<?= getPageUrl($page + 1, $queryParams) ?>" data-page="<?= $page + 1 ?>" class="ajax-page w-10 h-10 flex items-center justify-center rounded-xl bg-white border border-slate-200 text-slate-600 hover:border-primary hover:text-primary transition shadow-sm">
                        <span class="material-symbols-outlined text-lg">chevron_right</span>
                    </a>
                <?php else: ?>
                    <div class="w-10 h-10 flex items-center justify-center rounded-xl bg-slate-100 border border-slate-100 text-slate-300 cursor-not-allowed">
                        <span class="material-symbols-outlined text-lg">chevron_right</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php elseif ($totalEntries > 0): ?>
        <div class="px-7 py-5 bg-slate-50/50 border-t border-slate-100 text-center">
            <div class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]">End of Records</div>
        </div>
    <?php endif; ?>
    </div><!-- /salesPaginationFooter -->
</section>

<div id="salesHistoryModal" class="modal-shell fixed inset-0 z-[90] items-center justify-center bg-slate-900/60 backdrop-blur-sm p-2 sm:p-4 md:p-6 overflow-y-auto">
    <div class="w-full max-w-2xl lg:max-w-3xl bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl shadow-2xl overflow-hidden flex flex-col max-h-[85vh] sm:max-h-[90vh] my-auto border border-slate-200/60 dark:border-slate-800">
        <!-- Header -->
        <div class="flex items-center justify-between px-4 sm:px-6 md:px-8 py-3.5 sm:py-5 border-b border-outline-variant/15 dark:border-slate-800 shrink-0 bg-white dark:bg-slate-900 z-10 gap-3">
            <div class="min-w-0">
                <h3 class="font-headline text-lg sm:text-2xl font-bold text-slate-900 dark:text-white leading-tight truncate">Daily Sales History</h3>
                <p class="text-xs sm:text-sm text-secondary dark:text-slate-400 mt-0.5 truncate">Recorded daily totals across all transactions</p>
            </div>
            <button type="button" class="w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-surface-container-low dark:bg-slate-800 hover:bg-surface-container dark:hover:bg-slate-700 text-slate-600 dark:text-slate-200 flex items-center justify-center shrink-0 transition-colors" id="closeSalesHistoryModal" aria-label="Close modal">
                <span class="material-symbols-outlined text-lg sm:text-xl">close</span>
            </button>
        </div>

        <!-- Scrollable Body with Sticky Header Table -->
        <div class="flex-1 overflow-y-auto overscroll-contain p-3 sm:p-5 md:p-6 min-h-0">
            <div class="overflow-x-auto rounded-xl sm:rounded-2xl border border-outline-variant/15 dark:border-slate-800">
                <table class="w-full text-left min-w-[300px] sm:min-w-[460px]">
                    <thead class="bg-surface-container-low dark:bg-slate-800 sticky top-0 z-10 shadow-xs">
                        <tr>
                            <th class="px-3.5 sm:px-5 py-2.5 sm:py-3.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-widest text-slate-600 dark:text-slate-300">Day</th>
                            <th class="px-3.5 sm:px-5 py-2.5 sm:py-3.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-widest text-slate-600 dark:text-slate-300">Date</th>
                            <th class="px-3.5 sm:px-5 py-2.5 sm:py-3.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-widest text-right text-slate-600 dark:text-slate-300">Total Sales</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/10 dark:divide-slate-800">
                        <?php foreach ($weekSales as $day): ?>
                        <tr class="hover:bg-surface-container-lowest dark:hover:bg-slate-800/50 transition-colors">
                            <td class="px-3.5 sm:px-5 py-3 sm:py-4 font-semibold text-xs sm:text-sm text-slate-900 dark:text-white"><?= date('l', strtotime($day['sale_day'])) ?></td>
                            <td class="px-3.5 sm:px-5 py-3 sm:py-4 text-xs sm:text-sm text-secondary dark:text-slate-400 whitespace-nowrap"><?= date('M d, Y', strtotime($day['sale_day'])) ?></td>
                            <td class="px-3.5 sm:px-5 py-3 sm:py-4 font-bold text-xs sm:text-base text-right text-slate-900 dark:text-white whitespace-nowrap"><?= money($day['total']) ?></td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if (!$weekSales): ?>
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-secondary dark:text-slate-400 text-sm">No daily sales history found.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Footer -->
        <div class="flex items-center justify-end px-4 sm:px-6 py-3 sm:py-4 border-t border-outline-variant/15 dark:border-slate-800 bg-surface-container-lowest dark:bg-slate-900 shrink-0">
            <button type="button" id="closeSalesHistoryModalFooter" class="w-full sm:w-auto px-6 py-2 sm:py-2.5 rounded-xl border border-outline-variant dark:border-slate-700 hover:bg-surface-container-low dark:hover:bg-slate-800 text-on-surface-variant dark:text-slate-200 font-semibold text-xs sm:text-sm transition-colors">
                Close
            </button>
        </div>
    </div>
</div>

<?php render_product_modal(); ?>
</div>
</main>

<!-- SALES ORDER DETAILS MODAL -->
<div id="salesOrderDetailsModal" class="fixed inset-0 z-[200] hidden items-center justify-center bg-black/60 backdrop-blur-sm px-4 py-6">
    <div class="w-full max-w-2xl bg-white rounded-3xl shadow-2xl flex flex-col max-h-[92vh] overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-[#EC1760]/10 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[#EC1760] text-xl">receipt_long</span>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Order Details</h3>
                    <p class="text-xs text-slate-500 font-medium" id="salesModalSaleCode"></p>
                </div>
            </div>
            <button type="button" onclick="closeSaleOrderDetailsModal()" class="w-9 h-9 rounded-full bg-slate-100 hover:bg-red-50 hover:text-red-500 flex items-center justify-center transition text-slate-500">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-6" id="salesOrderDetailsContent">
            <div class="flex flex-col items-center justify-center py-16 gap-3">
                <div class="w-10 h-10 border-4 border-[#EC1760] border-t-transparent rounded-full animate-spin"></div>
                <p class="text-xs font-semibold text-slate-500">Loading order & customer details...</p>
            </div>
        </div>
    </div>
</div>

<script>
let _salesDetailMap = null;

function closeSaleOrderDetailsModal() {
    const modal = document.getElementById('salesOrderDetailsModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
    if (_salesDetailMap) {
        try { _salesDetailMap.remove(); } catch(e) {}
        _salesDetailMap = null;
    }
}

async function viewSaleOrderDetails(saleCode) {
    const modal = document.getElementById('salesOrderDetailsModal');
    const content = document.getElementById('salesOrderDetailsContent');
    const codeSpan = document.getElementById('salesModalSaleCode');
    if (!modal || !content || !codeSpan) return;

    codeSpan.textContent = '#' + saleCode;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';

    content.innerHTML = `
        <div class="flex flex-col items-center justify-center py-16 gap-3">
            <div class="w-10 h-10 border-4 border-[#EC1760] border-t-transparent rounded-full animate-spin"></div>
            <p class="text-xs font-semibold text-slate-500">Loading order & customer details...</p>
        </div>`;

    try {
        const response = await fetch(`actions/get_order_details.php?sale_code=${encodeURIComponent(saleCode)}`);
        const result = await response.json();

        if (!result.success) {
            content.innerHTML = `<div class="p-8 text-center text-red-500 font-semibold">${result.message || 'Failed to load details.'}</div>`;
            return;
        }

        const txn = result.transaction || {};
        const items = result.data || [];
        const isDelivery = (txn.shipping_method === 'delivery');
        const hasCoords = (txn.latitude !== null && txn.longitude !== null && !isNaN(parseFloat(txn.latitude)) && !isNaN(parseFloat(txn.longitude)));

        let fullAddressParts = [];
        if (txn.delivery_address) fullAddressParts.push(txn.delivery_address);
        if (txn.barangay) fullAddressParts.push('Brgy. ' + txn.barangay);
        if (txn.city) fullAddressParts.push(txn.city);
        if (txn.province) fullAddressParts.push(txn.province);
        if (txn.postal_code) fullAddressParts.push(txn.postal_code);
        const completeAddress = fullAddressParts.length > 0 ? fullAddressParts.join(', ') : 'Not provided';

        const np = (v) => (v && String(v).trim() !== '') ? String(v).replace(/</g,'&lt;').replace(/>/g,'&gt;') : '<span class="italic text-slate-400">Not provided</span>';

        let grandTotal = 0;
        let itemsHtml = '';
        items.forEach(item => {
            const total = parseFloat(item.total_amount || 0);
            grandTotal += total;
            const image = item.image_url ? item.image_url : 'assets/images/placeholder.png';
            itemsHtml += `
                <div class="flex items-center gap-4 p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:border-slate-300 transition">
                    <div class="w-14 h-14 rounded-xl overflow-hidden bg-slate-50 border border-slate-100 flex-shrink-0">
                        <img src="${image}" class="w-full h-full object-cover" onerror="this.src='assets/images/placeholder.png'">
                    </div>
                    <div class="flex-1 min-w-0">
                        <h4 class="font-bold text-slate-900 truncate">${item.product_name || 'Item'}</h4>
                        <div class="flex flex-wrap gap-1.5 mt-1">
                            ${item.color ? `<span class="px-2 py-0.5 bg-slate-100 text-slate-700 text-[10px] font-bold rounded uppercase">Color: ${item.color}</span>` : ''}
                            ${item.size ? `<span class="px-2 py-0.5 bg-slate-100 text-slate-700 text-[10px] font-bold rounded uppercase">Size: ${item.size}</span>` : ''}
                        </div>
                        <p class="text-xs text-slate-500 mt-1">₱${parseFloat(item.unit_price).toFixed(2)} × ${item.quantity}</p>
                    </div>
                    <p class="font-black text-slate-900">₱${total.toFixed(2)}</p>
                </div>`;
        });

        let proofHtml = txn.proof_path && txn.proof_path.trim() !== ''
            ? txn.proof_path.split(',').map(p => p.trim()).filter(Boolean).map(p =>
                `<div class="w-20 h-20 rounded-xl overflow-hidden border border-slate-200 bg-slate-100 cursor-zoom-in" onclick="window.open('${p}','_blank')">
                    <img src="${p}" class="w-full h-full object-cover" onerror="this.src='assets/images/placeholder.png'">
                </div>`).join('')
            : '<p class="text-xs text-slate-400 italic">No payment proof uploaded</p>';
        if (txn.proof_path && txn.proof_path.trim() !== '')
            proofHtml = '<div class="flex flex-wrap gap-2.5">' + proofHtml + '</div>';

        const txnDate = txn.transaction_date ? new Date(txn.transaction_date).toLocaleString('en-PH', {dateStyle:'medium',timeStyle:'short'}) : 'N/A';

        content.innerHTML = `
        <div class="space-y-5">
            <!-- Customer Info + Payment -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="p-5 rounded-3xl bg-slate-50 border border-slate-200/80">
                    <div class="flex items-center gap-2 mb-3 text-slate-900 font-bold text-sm">
                        <span class="material-symbols-outlined text-[#EC1760] text-xl">person</span> Customer Information
                    </div>
                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-200/60">
                            <span class="text-slate-500">Full Name</span><span class="font-bold">${np(txn.full_name)}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-200/60">
                            <span class="text-slate-500">Phone</span><span class="font-bold">${np(txn.phone)}</span>
                        </div>
                        <div class="flex justify-between py-1">
                            <span class="text-slate-500">Shipping</span>
                            <span class="inline-flex items-center gap-1 font-bold ${isDelivery ? 'text-indigo-600' : 'text-emerald-600'}">
                                <span class="material-symbols-outlined text-sm">${isDelivery ? 'local_shipping' : 'storefront'}</span>
                                ${isDelivery ? 'Delivery' : 'Store Pick-up'}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="p-5 rounded-3xl bg-slate-50 border border-slate-200/80">
                    <div class="flex items-center gap-2 mb-3 text-slate-900 font-bold text-sm">
                        <span class="material-symbols-outlined text-[#EC1760] text-xl">payments</span> Payment & Status
                    </div>
                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-200/60">
                            <span class="text-slate-500">Method</span><span class="font-bold">${np(txn.payment_method)}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-200/60">
                            <span class="text-slate-500">Reference No.</span><span class="font-mono font-bold text-[#EC1760]">${np(txn.reference_no)}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-200/60">
                            <span class="text-slate-500">Order Date</span><span class="font-bold">${txnDate}</span>
                        </div>
                        <div class="flex justify-between py-1">
                            <span class="text-slate-500">Status</span>
                            <span class="font-bold uppercase tracking-wider text-[11px] px-2 py-0.5 rounded-full ${txn.status === 'Completed' ? 'bg-emerald-100 text-emerald-800' : (txn.status === 'Rejected' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800')}">${txn.status || 'Pending'}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Delivery Address -->
            ${isDelivery ? `
            <div class="p-5 rounded-3xl bg-slate-50 border border-slate-200/80">
                <div class="flex items-center gap-2 mb-3 text-slate-900 font-bold text-sm">
                    <span class="material-symbols-outlined text-[#EC1760] text-xl">location_on</span> Delivery Address
                </div>
                <p class="text-xs text-slate-700 leading-relaxed font-medium mb-3">${completeAddress}</p>
                ${hasCoords ? `
                    <div class="rounded-2xl overflow-hidden border border-slate-200">
                        <div id="salesDetailMapContainer" style="width:100%;height:200px;z-index:10;"></div>
                    </div>
                    <p class="text-[10px] text-slate-400 mt-1.5 flex items-center gap-1">
                        <span class="material-symbols-outlined text-xs">pin_drop</span>
                        Coordinates: ${parseFloat(txn.latitude).toFixed(6)}, ${parseFloat(txn.longitude).toFixed(6)}
                    </p>` : `
                    <div class="p-3 bg-white rounded-xl border border-dashed border-slate-200 text-center">
                        <p class="text-xs text-slate-400 italic">No pinned map location provided.</p>
                    </div>`}
            </div>` : `
            <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-100 flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-lg">store</span>
                </div>
                <div class="text-xs">
                    <p class="font-bold text-emerald-900">In-Store Pick-up Order</p>
                    <p class="text-emerald-700">Delivery address details are hidden for store pick-up orders.</p>
                </div>
            </div>`}

            <!-- Message for Seller -->
            <div class="p-5 rounded-3xl bg-slate-50 border border-slate-200/80">
                <div class="flex items-center gap-2 mb-2 text-slate-900 font-bold text-sm">
                    <span class="material-symbols-outlined text-[#EC1760] text-xl">chat_bubble</span> Message for Seller
                </div>
                ${txn.seller_message && txn.seller_message.trim() !== ''
                    ? `<div class="p-4 rounded-2xl bg-white border border-slate-200/80 text-xs text-slate-700 leading-relaxed">${String(txn.seller_message).replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>')}</div>`
                    : `<p class="text-xs text-slate-400 italic">No special instructions provided.</p>`}
            </div>

            <!-- Payment Proof -->
            <div class="p-5 rounded-3xl bg-slate-50 border border-slate-200/80">
                <div class="flex items-center gap-2 mb-3 text-slate-900 font-bold text-sm">
                    <span class="material-symbols-outlined text-[#EC1760] text-xl">image</span> Payment Proof
                </div>
                ${proofHtml}
            </div>

            <!-- Order Items -->
            <div class="p-5 rounded-3xl bg-slate-50 border border-slate-200/80">
                <div class="flex items-center gap-2 mb-3 text-slate-900 font-bold text-sm">
                    <span class="material-symbols-outlined text-[#EC1760] text-xl">inventory_2</span> Ordered Items (${items.length})
                </div>
                <div class="space-y-3">${itemsHtml}</div>
                <div class="mt-4 pt-4 border-t border-dashed border-slate-300 flex justify-between items-center px-1">
                    <span class="text-sm font-bold text-slate-700">Total Order Amount</span>
                    <span class="text-2xl font-black text-[#EC1760]">₱${parseFloat(txn.amount || grandTotal).toFixed(2)}</span>
                </div>
            </div>
        </div>`;

        // Initialize Leaflet map if delivery & coordinates available
        if (isDelivery && hasCoords && window.L) {
            setTimeout(() => {
                const mapContainer = document.getElementById('salesDetailMapContainer');
                if (!mapContainer) return;
                if (_salesDetailMap) {
                    try { _salesDetailMap.remove(); } catch(e) {}
                    _salesDetailMap = null;
                }
                const lat = parseFloat(txn.latitude);
                const lng = parseFloat(txn.longitude);
                _salesDetailMap = L.map('salesDetailMapContainer', { center: [lat, lng], zoom: 15, zoomControl: true, attributionControl: false });
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(_salesDetailMap);
                L.marker([lat, lng]).addTo(_salesDetailMap).bindPopup(`<strong>${txn.full_name || 'Delivery Point'}</strong><br>${completeAddress}`).openPopup();
                _salesDetailMap.invalidateSize();
            }, 250);
        }

    } catch(e) {
        content.innerHTML = `<div class="p-8 text-center text-red-500 font-semibold">Failed to load order details: ${e.message}</div>`;
    }
}

// Backdrop click & Escape close
document.addEventListener('DOMContentLoaded', () => {
    const sodModal = document.getElementById('salesOrderDetailsModal');
    if (sodModal) {
        sodModal.addEventListener('click', (e) => { if (e.target === sodModal) closeSaleOrderDetailsModal(); });
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sodModal && sodModal.classList.contains('flex')) closeSaleOrderDetailsModal();
    });
});
</script>

<!-- SALES INVOICE MODAL (Sales inline viewer) -->
<div id="salesReceiptModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-black/60 backdrop-blur-sm px-4">
    <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl relative overflow-hidden flex flex-col h-[85vh]">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between shrink-0 bg-white z-10">
            <h3 class="text-lg font-headline font-bold text-slate-900 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">receipt_long</span> Sales Invoice
            </h3>
            <div class="flex items-center gap-2">
                <button type="button" id="salesReceiptPrintBtn" class="text-slate-600 hover:text-primary hover:bg-primary/10 p-1.5 rounded-xl transition flex items-center" title="Print Invoice">
                    <span class="material-symbols-outlined text-[20px]">print</span>
                </button>
                <button type="button" onclick="closeSalesReceiptModal()" class="text-slate-400 hover:text-red-500 text-2xl font-bold p-1 leading-none">&times;</button>
            </div>
        </div>
        <div class="flex-1 bg-slate-50 relative w-full">
            <iframe id="salesReceiptIframe" src="" class="w-full h-full border-0 absolute inset-0"></iframe>
        </div>
        <div class="px-5 py-4 border-t border-slate-100 bg-white shrink-0 z-10 flex gap-3">
            <button type="button" id="salesReceiptPrintBtn2" class="flex-1 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-3.5 rounded-xl hover:scale-[1.02] active:scale-95 transition-transform text-sm flex justify-center items-center gap-2 shadow-lg shadow-[#EC1760]/20">
                <span class="material-symbols-outlined text-lg">print</span> Print Invoice
            </button>
            <button type="button" onclick="closeSalesReceiptModal()" class="flex-1 bg-white border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white font-bold py-3.5 rounded-xl transition-colors text-sm">
                Close
            </button>
        </div>
    </div>
</div>

<script>
function closeSalesReceiptModal() {
    const m = document.getElementById('salesReceiptModal');
    if (m) {
        m.classList.add('hidden');
        m.classList.remove('flex');
        document.body.style.overflow = '';
        const iframe = document.getElementById('salesReceiptIframe');
        if (iframe) setTimeout(() => { iframe.src = ''; }, 300);
    }
}
</script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const salesHistoryModal = document.getElementById('salesHistoryModal');
    const openSalesHistoryModal = document.getElementById('openSalesHistoryModal');
    const closeSalesHistoryModal = document.getElementById('closeSalesHistoryModal');
    const closeSalesHistoryModalFooter = document.getElementById('closeSalesHistoryModalFooter');

    const openModal = () => {
        if (!salesHistoryModal) return;
        salesHistoryModal.classList.add('show');
        document.body.style.overflow = 'hidden';
    };

    const closeModal = () => {
        if (!salesHistoryModal) return;
        salesHistoryModal.classList.remove('show');
        document.body.style.overflow = '';
    };

    if (openSalesHistoryModal) {
        openSalesHistoryModal.addEventListener('click', openModal);
    }

    if (closeSalesHistoryModal) {
        closeSalesHistoryModal.addEventListener('click', closeModal);
    }

    if (closeSalesHistoryModalFooter) {
        closeSalesHistoryModalFooter.addEventListener('click', closeModal);
    }

    if (salesHistoryModal) {
        salesHistoryModal.addEventListener('click', (e) => {
            if (e.target === salesHistoryModal) closeModal();
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && salesHistoryModal && salesHistoryModal.classList.contains('show')) {
            closeModal();
        }
    });
});


/* ============================================================
   SALES PAGE — AJAX ENGINE
   Handles: filter form, reset, quick-date, pagination, receipts
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {

    /* ---- DOM refs ---- */
    const form                   = document.getElementById('salesFilterForm');
    const tableBody              = document.getElementById('salesTableBody');
    const pagerWrap              = document.getElementById('salesPaginationFooter');
    const summaryContainer       = document.getElementById('financialSummaryContainer');
    const activeTagsContainer    = document.getElementById('activeFilterTagsContainer');
    const filtersActiveBadge     = document.getElementById('filtersActiveBadge');
    const reportDownloadBtn      = document.getElementById('reportDownloadBtn');
    const tablePanel             = document.getElementById('transactionsTablePanel');
    const loadingOverlay         = document.getElementById('salesLoadingOverlay');
    const receiptModal           = document.getElementById('salesReceiptModal');
    const receiptIframe          = document.getElementById('salesReceiptIframe');
    const receiptPrintBtn        = document.getElementById('salesReceiptPrintBtn');
    const receiptPrintBtn2       = document.getElementById('salesReceiptPrintBtn2');
    const resetBtn               = document.getElementById('resetFiltersBtn');

    /* ---- Loading helpers ---- */
    function showLoading() {
        if (!tablePanel || !loadingOverlay) return;
        tablePanel.style.position = 'relative';
        loadingOverlay.classList.remove('hidden');
        loadingOverlay.classList.add('flex');
    }
    function hideLoading() {
        if (!loadingOverlay) return;
        loadingOverlay.classList.add('hidden');
        loadingOverlay.classList.remove('flex');
    }

    /* ---- Toast helper ---- */
    function showToast(msg, type = 'info') {
        const t = document.createElement('div');
        const colors = { success: 'bg-emerald-600', error: 'bg-red-600', info: 'bg-slate-700' };
        t.className = `fixed bottom-5 right-5 z-[200] px-5 py-3 rounded-2xl text-white text-sm font-semibold shadow-xl flex items-center gap-2 ${colors[type] || colors.info} transition-all duration-300 translate-y-4 opacity-0`;
        t.innerHTML = `<span class="material-symbols-outlined text-base">${type === 'success' ? 'check_circle' : type === 'error' ? 'error' : 'info'}</span>${msg}`;
        document.body.appendChild(t);
        requestAnimationFrame(() => { t.classList.remove('translate-y-4', 'opacity-0'); });
        setTimeout(() => {
            t.classList.add('translate-y-4', 'opacity-0');
            setTimeout(() => t.remove(), 300);
        }, 3000);
    }

    /* ---- Core AJAX fetch ---- */
    let currentController = null;
    function fetchSales(params, pushState = true) {
        if (currentController) currentController.abort();
        currentController = new AbortController();

        const qs = new URLSearchParams(params).toString();
        showLoading();

        fetch('sales.php?' + qs, {
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            signal: currentController.signal,
        })
        .then(r => { if (!r.ok) throw new Error('Server error ' + r.status); return r.json(); })
        .then(data => {
            hideLoading();
            if (!data.success) { showToast(data.message || 'Error fetching sales.', 'error'); return; }

            /* Swap DOM fragments */
            if (summaryContainer)    summaryContainer.innerHTML    = data.html_summary;
            if (activeTagsContainer) activeTagsContainer.innerHTML  = data.html_tags;
            if (tableBody)           tableBody.innerHTML            = data.html_rows;
            if (pagerWrap)           pagerWrap.innerHTML            = data.html_pager;
            if (reportDownloadBtn)   reportDownloadBtn.href         = data.report_url;

            /* Filters Active badge */
            if (filtersActiveBadge) {
                filtersActiveBadge.classList.toggle('hidden', !data.has_filters);
            }

            /* Re-bind dynamic event listeners */
            bindReceiptLinks();
            bindPaginationLinks();

            /* Push browser history */
            if (pushState) {
                const newUrl = 'sales.php' + (qs ? '?' + qs : '');
                window.history.pushState({ salesParams: params }, '', newUrl);
            }
        })
        .catch(err => {
            hideLoading();
            if (err.name !== 'AbortError') showToast('Failed to load sales data.', 'error');
        });
    }

    /* ---- Build params from form ---- */
    function getFormParams(overrides = {}) {
        if (!form) return overrides;
        const fd = new FormData(form);
        const params = {};
        for (const [k, v] of fd.entries()) { if (v.trim() !== '') params[k] = v.trim(); }
        return Object.assign(params, overrides);
    }

    /* ---- Form submit ---- */
    if (form) {
        form.addEventListener('submit', e => {
            e.preventDefault();
            fetchSales(getFormParams({ page: '1' }));
        });
    }

    /* ---- Reset All button ---- */
    if (resetBtn) {
        resetBtn.addEventListener('click', e => {
            e.preventDefault();
            if (form) form.reset();
            // Clear quick-date button highlights
            document.querySelectorAll('.quick-date').forEach(b => {
                b.classList.remove('bg-[#EC1760]', 'text-white', 'border-[#EC1760]');
                b.classList.add('bg-white', 'border-slate-200', 'text-slate-600');
            });
            fetchSales({});
        });
    }

    /* ---- Quick-date buttons ---- */
    document.querySelectorAll('.quick-date').forEach(qBtn => {
        qBtn.addEventListener('click', () => {
            const from = qBtn.dataset.from;
            const to   = qBtn.dataset.to;
            if (form) {
                const fromInput = form.querySelector('[name="date_from"]');
                const toInput   = form.querySelector('[name="date_to"]');
                if (fromInput) fromInput.value = from;
                if (toInput)   toInput.value   = to;
            }
            // Visual highlight
            document.querySelectorAll('.quick-date').forEach(b => {
                b.classList.remove('bg-[#EC1760]', 'text-white', 'border-[#EC1760]');
                b.classList.add('bg-white', 'border-slate-200', 'text-slate-600');
            });
            qBtn.classList.add('bg-[#EC1760]', 'text-white', 'border-[#EC1760]');
            qBtn.classList.remove('bg-white', 'border-slate-200', 'text-slate-600');

            fetchSales(getFormParams({ date_from: from, date_to: to, page: '1' }));
        });
    });

    /* ---- Receipt modal logic ---- */
    function openSalesReceiptModal(saleCode) {
        if (!receiptModal || !receiptIframe) return;
        receiptIframe.src = 'receipt.php?modal=1&sale_code=' + encodeURIComponent(saleCode);
        receiptModal.classList.remove('hidden');
        receiptModal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }

    if (receiptPrintBtn)  receiptPrintBtn.addEventListener('click',  () => receiptIframe && receiptIframe.contentWindow && receiptIframe.contentWindow.print());
    if (receiptPrintBtn2) receiptPrintBtn2.addEventListener('click', () => receiptIframe && receiptIframe.contentWindow && receiptIframe.contentWindow.print());

    if (receiptModal) {
        receiptModal.addEventListener('click', e => { if (e.target === receiptModal) closeSalesReceiptModal(); });
    }

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && receiptModal && receiptModal.classList.contains('flex')) {
            closeSalesReceiptModal();
        }
    });

    /* ---- Bind receipt links (called on init + after each AJAX swap) ---- */
    function bindReceiptLinks() {
        document.querySelectorAll('.receipt-link').forEach(link => {
            link.addEventListener('click', e => {
                e.preventDefault();
                const code = link.dataset.saleCode;
                if (code) openSalesReceiptModal(code);
            });
        });
    }

    /* ---- Bind pagination links (called on init + after each AJAX swap) ---- */
    function bindPaginationLinks() {
        document.querySelectorAll('.ajax-page').forEach(a => {
            a.addEventListener('click', e => {
                e.preventDefault();
                const pg = a.dataset.page;
                if (pg) fetchSales(getFormParams({ page: pg }));
            });
        });
    }

    /* ---- Browser back/forward ---- */
    window.addEventListener('popstate', e => {
        const params = e.state && e.state.salesParams ? e.state.salesParams : {};
        fetchSales(params, false);
        // Restore form fields from params
        if (form) {
            ['keyword','category','sort','date_from','date_to','amount_min','amount_max'].forEach(k => {
                const el = form.querySelector(`[name="${k}"]`);
                if (el) el.value = params[k] || '';
            });
        }
    });

    /* ---- Init ---- */
    bindReceiptLinks();
    bindPaginationLinks();

});


document.addEventListener('DOMContentLoaded', () => {
    const logHistoryModal = document.getElementById('logHistoryModal');
    const openLogHistoryModal = document.getElementById('openLogHistoryModal');
    const closeLogHistoryModal = document.getElementById('closeLogHistoryModal');
    const closeLogHistoryModalFooter = document.getElementById('closeLogHistoryModalFooter');

    const openModal = () => {
        if (!logHistoryModal) return;
        logHistoryModal.classList.add('show');
        document.body.style.overflow = 'hidden';
    };

    const closeModal = () => {
        if (!logHistoryModal) return;
        logHistoryModal.classList.remove('show');
        document.body.style.overflow = '';
    };

    if (openLogHistoryModal) {
        openLogHistoryModal.addEventListener('click', openModal);
    }

    if (closeLogHistoryModal) {
        closeLogHistoryModal.addEventListener('click', closeModal);
    }

    if (closeLogHistoryModalFooter) {
        closeLogHistoryModalFooter.addEventListener('click', closeModal);
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function renderNotifications(items) {
        if (!notificationList) return;

        if (!items || items.length === 0) {
            notificationList.innerHTML = `
                <div class="px-5 py-4 text-secondary text-sm">
                    No low stock or critical alerts.
                </div>
            `;
            return;
        }

        notificationList.innerHTML = items.map(item => {
            let badgeClass = 'bg-secondary-container text-on-secondary-container';
            let badgeText = '';
            let message = '';

            if (item.notif_type === 'critical') {
                badgeClass = 'bg-red-100 text-red-700';
                badgeText = 'CRITICAL STOCK';
                message = `${escapeHtml(item.name)} is critical.`;
            } else if (item.notif_type === 'low_stock') {
                badgeClass = 'bg-orange-100 text-orange-700';
                badgeText = 'LOW STOCK';
                message = `${escapeHtml(item.name)} is low on stock.`;
            } else if (item.notif_type === 'out_of_stock') {
                badgeClass = 'bg-slate-200 text-slate-700';
                badgeText = 'OUT OF STOCK';
                message = `${escapeHtml(item.name)} is out of stock.`;
            }

            return `
                <div class="px-5 py-4 border-b border-outline-variant/10 last:border-b-0">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="font-semibold text-sm">${escapeHtml(item.name)}</div>
                            <div class="text-xs text-secondary mt-1">ID: ${escapeHtml(item.item_code ?? '')}</div>
                        </div>
                        <span class="status-pill ${badgeClass}">${badgeText}</span>
                    </div>
                    <div class="text-sm mt-3">${message}</div>
                    <div class="text-xs text-secondary mt-2">
                        Qty: ${escapeHtml(item.stock_quantity ?? 0)}${item.size ? ` • Size: ${escapeHtml(item.size)}` : ''}
                    </div>
                </div>
            `;
        }).join('');
    }
});
</script>

<?php render_footer(); ?>
<?php
require_once 'config/database.php';
require_once 'includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();

require_login();

if (($_SESSION['user_type'] ?? '') !== 'staff') {
    header('Location: login.php?message=' . urlencode('Access denied. Staff only.') . '&type=error&type_tab=staff');
    exit;
}

$staffId = (int)($_SESSION['user']['id'] ?? 0);
if ($staffId <= 0) {
    header('Location: login.php?message=' . urlencode('Session invalid. Please log in again.') . '&type=error&type_tab=staff');
    exit;
}

/*
|--------------------------------------------------------------------------
| FILTERS
|--------------------------------------------------------------------------
*/
$dateFrom     = trim($_GET['date_from'] ?? '');
$dateTo       = trim($_GET['date_to'] ?? '');
$keyword      = trim($_GET['keyword'] ?? '');
$catFilter    = trim($_GET['category'] ?? '');
$amountMin    = trim($_GET['amount_min'] ?? '');
$amountMax    = trim($_GET['amount_max'] ?? '');
$selectedSort = $_GET['sort'] ?? 'newest';
$dateTab      = $_GET['date'] ?? '';   // quick-tab (today/yesterday/week/all)

// Validate dates
foreach (['dateFrom', 'dateTo'] as $dv) {
    if ($$dv !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $$dv)) $$dv = '';
}

$allowedSorts = ['newest', 'oldest', 'highest', 'lowest'];
if (!in_array($selectedSort, $allowedSorts, true)) $selectedSort = 'newest';

$sortSql = match ($selectedSort) {
    'lowest'  => 't.amount ASC, t.id ASC',
    'highest' => 't.amount DESC, t.id DESC',
    'oldest'  => 't.transaction_date ASC, t.id ASC',
    default   => 't.transaction_date DESC, t.id DESC',
};

$hasAdvanced = $keyword !== '' || $catFilter !== '' || $amountMin !== '' || $amountMax !== '' || $dateFrom !== '' || $dateTo !== '';

// Build WHERE conditions — strictly scoped to logged-in staff
$conditions = ["t.processed_by = ?"];
$params     = [$staffId];

// Date: advanced range takes priority over quick tab
if ($dateFrom !== '' || $dateTo !== '') {
    if ($dateFrom !== '') { $conditions[] = 'DATE(t.transaction_date) >= ?'; $params[] = $dateFrom; }
    if ($dateTo   !== '') { $conditions[] = 'DATE(t.transaction_date) <= ?'; $params[] = $dateTo; }
} elseif ($dateTab !== '' && $dateTab !== 'all') {
    $conditions[] = match($dateTab) {
        'yesterday' => 'DATE(t.transaction_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)',
        'week'      => 't.transaction_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)',
        default     => 'DATE(t.transaction_date) = CURDATE()',
    };
} elseif ($dateTab === '') {
    // Default to today when nothing is set
    $conditions[] = 'DATE(t.transaction_date) = CURDATE()';
}

// Keyword: customer name, sale code, or product name
if ($keyword !== '') {
    $conditions[] = '(t.customer_name LIKE ? OR s.sale_code LIKE ? OR EXISTS (
        SELECT 1 FROM sales sx JOIN products px ON px.id = sx.product_id
        WHERE sx.sale_code = s.sale_code AND px.name LIKE ?
    ))';
    $params[] = '%' . $keyword . '%';
    $params[] = '%' . $keyword . '%';
    $params[] = '%' . $keyword . '%';
}

// Category
if ($catFilter !== '') {
    $conditions[] = 'EXISTS (
        SELECT 1 FROM sales sx JOIN products px ON px.id = sx.product_id
        WHERE sx.sale_code = s.sale_code AND LOWER(px.category) = ?
    )';
    $params[] = strtolower($catFilter);
}

// Amount range
if ($amountMin !== '' && is_numeric($amountMin)) { $conditions[] = 't.amount >= ?'; $params[] = (float)$amountMin; }
if ($amountMax !== '' && is_numeric($amountMax)) { $conditions[] = 't.amount <= ?'; $params[] = (float)$amountMax; }

$whereSql = 'WHERE ' . implode(' AND ', $conditions);

/*
|--------------------------------------------------------------------------
| FETCH DATA
|--------------------------------------------------------------------------
*/
$allCategories      = fetch_all($pdo, 'SELECT DISTINCT LOWER(category) AS cat FROM products WHERE is_archived = 0 ORDER BY cat ASC');
$productSuggestions = fetch_all($pdo, 'SELECT DISTINCT name FROM products WHERE is_archived = 0 ORDER BY name ASC');
$suggestionNames    = array_column($productSuggestions, 'name');

$orders = fetch_all(
    $pdo,
    "SELECT
        t.id AS txn_id,
        t.customer_name,
        t.amount,
        t.status AS txn_status,
        t.fulfillment_status,
        t.shipping_method,
        t.transaction_date,
        s.sale_code,
        SUM(s2.quantity) AS total_qty,
        GROUP_CONCAT(DISTINCT p.name ORDER BY p.name SEPARATOR ', ') AS products,
        GROUP_CONCAT(DISTINCT p.image_url ORDER BY p.name SEPARATOR '|') AS images
     FROM transactions t
     LEFT JOIN sales s ON s.id = t.sale_id
     LEFT JOIN sales s2 ON s2.sale_code = s.sale_code
     LEFT JOIN products p ON p.id = s2.product_id
     JOIN users u ON u.id = t.processed_by
     $whereSql
     GROUP BY t.id
     ORDER BY $sortSql",
    $params
);

// Fixed summary stats — scoped to the logged-in staff member
$todaySales = fetch_one($pdo,
    "SELECT COALESCE(SUM(t.amount),0) AS total FROM transactions t
     WHERE DATE(t.transaction_date)=CURDATE() AND t.status='Verified' AND t.processed_by = ?",
    [$staffId]
)['total'] ?? 0;

$yesterdaySales = fetch_one($pdo,
    "SELECT COALESCE(SUM(t.amount),0) AS total FROM transactions t
     WHERE DATE(t.transaction_date)=DATE_SUB(CURDATE(),INTERVAL 1 DAY) AND t.status='Verified' AND t.processed_by = ?",
    [$staffId]
)['total'] ?? 0;

$weekSales = fetch_all($pdo,
    "SELECT DATE(t.transaction_date) AS sale_day, COALESCE(SUM(t.amount),0) AS total FROM transactions t
     WHERE t.status='Verified' AND t.processed_by = ?
     GROUP BY DATE(t.transaction_date) ORDER BY sale_day DESC LIMIT 30",
    [$staffId]
);

/*
|--------------------------------------------------------------------------
| AJAX RESPONSE BRANCH — returns JSON fragments for in-place DOM swap
|--------------------------------------------------------------------------
*/
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
          || isset($_GET['ajax']);

if ($isAjax) {
    // Build active filter tags HTML
    $activeTags = [];
    if ($dateFrom !== '' || $dateTo !== '') {
        if ($dateFrom !== '' && $dateTo !== '') $t = date('M d, Y', strtotime($dateFrom)) . ' – ' . date('M d, Y', strtotime($dateTo));
        elseif ($dateFrom !== '') $t = 'From ' . date('M d, Y', strtotime($dateFrom));
        else $t = 'Until ' . date('M d, Y', strtotime($dateTo));
        $activeTags[] = ['icon' => 'calendar_today', 'label' => $t];
    }
    if ($keyword   !== '') $activeTags[] = ['icon' => 'search',   'label' => '"' . $keyword . '"'];
    if ($catFilter !== '') $activeTags[] = ['icon' => 'category', 'label' => ucfirst($catFilter)];
    if ($amountMin !== '' || $amountMax !== '') {
        $rl = '₱';
        if ($amountMin !== '') $rl .= number_format((float)$amountMin, 2);
        $rl .= ' – ';
        if ($amountMax !== '') $rl .= '₱' . number_format((float)$amountMax, 2);
        $activeTags[] = ['icon' => 'payments', 'label' => $rl];
    }

    $tagsHtml = '';
    if (!empty($activeTags)) {
        $tagsHtml .= '<div class="flex flex-wrap items-center gap-2">';
        $tagsHtml .= '<span class="text-xs font-bold text-secondary uppercase tracking-widest">Active:</span>';
        foreach ($activeTags as $tag) {
            $tagsHtml .= '<span class="flex items-center gap-1.5 text-xs font-bold bg-primary/10 text-primary px-3 py-1.5 rounded-full">';
            $tagsHtml .= '<span class="material-symbols-outlined text-sm">' . $tag['icon'] . '</span>';
            $tagsHtml .= e($tag['label']) . '</span>';
        }
        $tagsHtml .= '</div>';
    }

    // Build table rows HTML
    ob_start();
    foreach ($orders as $o) {
        $fs = $o['fulfillment_status'] ?? 'Verified';
        $isDelivery = ($o['shipping_method'] ?? '') === 'delivery';
        $isGeneric  = stripos($o['customer_name'], 'Walk-in') !== false || stripos($o['customer_name'], 'Online Customer') !== false;
        $fulfilLabel = match($fs) {
            'Verified'  => 'To Prepare',
            'Preparing' => 'Preparing',
            'Ready'     => $isDelivery ? 'Out for Delivery' : 'Ready for Pick-up',
            'Completed' => 'Received',
            default     => $fs,
        };
        $fulfilClass = match($fs) {
            'Verified'  => 'bg-blue-100 text-blue-700',
            'Preparing' => 'bg-amber-100 text-amber-700',
            'Ready'     => 'bg-violet-100 text-violet-700',
            'Completed' => 'bg-emerald-100 text-emerald-700',
            default     => 'bg-slate-100 text-slate-600',
        };
        ?>
        <tr class="border-b border-outline-variant/10 hover:bg-surface-container-lowest/50 transition" data-search-row>
            <td class="px-6 py-5">
                <a href="receipt.php?sale_code=<?= urlencode($o['sale_code']) ?>" class="text-primary hover:underline flex items-center gap-1 font-bold" title="View Sales Invoice">
                    <p class="font-mono font-bold text-xs">#<?= e($o['sale_code']) ?></p>
                    <span class="material-symbols-outlined text-[14px]">receipt_long</span>
                </a>
            </td>
            <td class="px-6 py-5 font-medium"><?= e($o['customer_name']) ?></td>
            <td class="px-6 py-5">
                <button onclick="viewOrderDetails('<?= e($o['sale_code']) ?>', '<?= (int)$o['txn_id'] ?>')" class="text-left group">
                    <p class="text-secondary max-w-[200px] truncate group-hover:text-primary transition-colors" title="<?= e($o['products']) ?>"><?= e($o['products'] ?? '—') ?></p>
                    <span class="text-[10px] font-bold text-primary flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                        <span class="material-symbols-outlined text-xs">visibility</span>View Items
                    </span>
                </button>
            </td>
            <td class="px-6 py-5 font-semibold"><?= (int)$o['total_qty'] ?></td>
            <td class="px-6 py-5 font-bold"><?= money($o['amount']) ?></td>
            <td class="px-6 py-5"><span class="status-pill <?= status_badge($o['txn_status']) ?>"><?= e($o['txn_status']) ?></span></td>
            <td class="px-6 py-5 text-secondary text-xs"><?= date('M d, g:i A', strtotime($o['transaction_date'])) ?></td>
        </tr>
        <?php
    }
    if (empty($orders)) {
        echo '<tr><td colspan="7" class="px-6 py-12 text-center text-secondary">No transactions found' . ($hasAdvanced ? ' matching your filters' : ' for this period') . '.</td></tr>';
    }
    $rowsHtml = ob_get_clean();

    // Build tabs HTML
    $tabs = ['today' => 'Today', 'yesterday' => 'Yesterday', 'week' => 'Last 7 Days', 'all' => 'All Time'];
    $activeTab = $dateTab ?: 'today';
    $tabsHtml = '';
    if (!$hasAdvanced) {
        $tabsHtml .= '<div id="staffTabsContainer" class="flex gap-2 flex-wrap">';
        foreach ($tabs as $key => $tabLabel) {
            $cls = $activeTab === $key ? 'bg-primary text-white shadow' : 'bg-surface-container-low hover:bg-surface-container';
            $tabsHtml .= '<a href="?date=' . $key . '" data-tab="' . $key . '" class="staff-tab px-4 py-2 rounded-full text-sm font-semibold transition ' . $cls . '">' . $tabLabel . '</a>';
        }
        $tabsHtml .= '</div>';
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success'      => true,
        'html_rows'    => $rowsHtml,
        'html_tags'    => $tagsHtml,
        'html_tabs'    => $tabsHtml,
        'order_count'  => count($orders),
        'has_advanced' => $hasAdvanced,
        'has_filters'  => $hasAdvanced || ($dateTab !== '' && $dateTab !== 'today'),
    ]);
    exit;
}

/*
|--------------------------------------------------------------------------
| FULL PAGE RENDER
|--------------------------------------------------------------------------
*/
$skeletonType = 'table';
render_head('Staff Sales | Betty Threads');
render_sidebar('staff_sales.php');
?>

<main class="content-shell">
    <?php render_topbar('Search sales...'); ?>

    <div class="p-4 md:p-6 xl:p-8 max-w-[1380px] mx-auto">
        <?php render_flash(); ?>

        <!-- HEADER -->
        <div class="flex flex-col gap-5 mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
                <div>
                    <h1 class="font-headline text-3xl md:text-5xl font-bold">Staff Sales</h1>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span id="filtersActiveBadge" class="text-xs font-bold text-primary bg-primary/10 px-3 py-1.5 rounded-full <?= $hasAdvanced ? '' : 'hidden' ?>">Filters Active</span>
                    <button type="button" id="toggleFilterBtn"
                        class="flex items-center gap-2 px-5 py-3 bg-white border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white font-bold text-sm rounded-2xl transition">
                        <span class="material-symbols-outlined text-base">tune</span>
                        <span id="toggleFilterLabel">Show Filters</span>
                    </button>
                    <a href="staff_sales.php" id="resetFiltersBtn" class="px-5 py-3 bg-white border border-slate-200 rounded-2xl text-sm font-semibold hover:bg-red-50 hover:text-red-600 hover:border-red-200 transition">
                        Reset All
                    </a>
                </div>
            </div>

            <!-- FILTER PANEL -->
            <div id="filterPanel" class="panel p-5 md:p-7 <?= $hasAdvanced ? '' : 'hidden' ?>">
                <form method="GET" id="staffSalesFilterForm">
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5 mb-5">

                        <!-- Keyword with Autocomplete -->
                        <div>
                            <label class="form-label" for="keywordInput">Search Customer / Order ID / Product</label>
                            <div class="relative" id="keywordWrapper">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg pointer-events-none">search</span>
                                <input type="text" name="keyword" id="keywordInput" value="<?= e($keyword) ?>"
                                    placeholder="e.g. Black Thread, John, #ORD-001" class="form-input pl-10" autocomplete="off">
                                <ul id="keywordSuggestions" class="absolute z-50 left-0 right-0 top-full mt-1 bg-white rounded-2xl shadow-xl border border-outline-variant/30 overflow-hidden max-h-56 overflow-y-auto hidden"></ul>
                            </div>
                        </div>

                        <!-- Category -->
                        <div>
                            <label class="form-label">Category</label>
                            <select name="category" class="form-input">
                                <option value="">All Categories</option>
                                <?php foreach ($allCategories as $cat): ?>
                                    <option value="<?= e($cat['cat']) ?>" <?= strtolower($catFilter) === $cat['cat'] ? 'selected' : '' ?>><?= e(ucfirst($cat['cat'])) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Sort -->
                        <div>
                            <label class="form-label">Sort By</label>
                            <select name="sort" class="form-input">
                                <option value="newest"  <?= $selectedSort === 'newest'  ? 'selected' : '' ?>>Newest First</option>
                                <option value="oldest"  <?= $selectedSort === 'oldest'  ? 'selected' : '' ?>>Oldest First</option>
                                <option value="highest" <?= $selectedSort === 'highest' ? 'selected' : '' ?>>Highest Amount</option>
                                <option value="lowest"  <?= $selectedSort === 'lowest'  ? 'selected' : '' ?>>Lowest Amount</option>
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
                            data-from="<?= $from ?>" data-to="<?= $to ?>"><?= $label ?></button>
                        <?php endforeach; ?>
                    </div>

                    <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                        <a href="staff_sales.php" id="clearFiltersBtn" class="px-6 py-3 rounded-xl border border-slate-200 text-slate-600 font-semibold text-sm hover:bg-slate-50 transition">Clear Filters</a>
                        <button type="submit" class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-3 px-8 rounded-xl text-sm flex items-center gap-2 shadow-lg shadow-[#EC1760]/20 transition-colors">
                            <span class="material-symbols-outlined text-base">search</span>Apply Filters
                        </button>
                    </div>
                </form>
            </div>

            <!-- ACTIVE FILTER TAGS -->
            <div id="activeFilterTagsContainer">
                <?php
                $activeTags = [];
                if ($dateFrom !== '' || $dateTo !== '') {
                    if ($dateFrom !== '' && $dateTo !== '') $tagText = date('M d, Y', strtotime($dateFrom)) . ' – ' . date('M d, Y', strtotime($dateTo));
                    elseif ($dateFrom !== '') $tagText = 'From ' . date('M d, Y', strtotime($dateFrom));
                    else $tagText = 'Until ' . date('M d, Y', strtotime($dateTo));
                    $activeTags[] = ['icon' => 'calendar_today', 'label' => $tagText];
                }
                if ($keyword   !== '') $activeTags[] = ['icon' => 'search',   'label' => '"' . $keyword . '"'];
                if ($catFilter !== '') $activeTags[] = ['icon' => 'category', 'label' => ucfirst($catFilter)];
                if ($amountMin !== '' || $amountMax !== '') {
                    $rl = '₱';
                    if ($amountMin !== '') $rl .= number_format((float)$amountMin, 2);
                    $rl .= ' – ';
                    if ($amountMax !== '') $rl .= '₱' . number_format((float)$amountMax, 2);
                    $activeTags[] = ['icon' => 'payments', 'label' => $rl];
                }
                if (!empty($activeTags)): ?>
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

            <!-- QUICK DATE TABS (hidden when advanced filters active) -->
            <div id="staffTabsContainer" class="<?= $hasAdvanced ? 'hidden' : '' ?>">
                <div class="flex gap-2 flex-wrap">
                    <?php
                    $tabs = ['today' => 'Today', 'yesterday' => 'Yesterday', 'week' => 'Last 7 Days', 'all' => 'All Time'];
                    $activeTab = $dateTab ?: 'today';
                    foreach ($tabs as $key => $tabLabel): ?>
                        <a href="?date=<?= $key ?>" data-tab="<?= $key ?>"
                           class="staff-tab px-4 py-2 rounded-full text-sm font-semibold transition <?= $activeTab === $key ? 'bg-primary text-white shadow' : 'bg-surface-container-low hover:bg-surface-container' ?>">
                            <?= $tabLabel ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- SUMMARY CARDS (always unfiltered — global today/yesterday) -->
        <div class="grid grid-cols-1 xl:grid-cols-[1.7fr_.8fr] gap-8 mb-8">
            <div class="metric-card p-6 md:p-8 min-h-[220px] flex flex-col justify-between border-l-4 border-emerald-500">
                <div>
                    <p class="text-xs uppercase tracking-widest text-secondary font-bold">Today's Verified Sales</p>
                    <h3 class="text-5xl md:text-6xl font-headline font-bold mt-2 text-black"><?= money($todaySales) ?></h3>
                </div>
                <div class="flex gap-4 mt-6">
                    <div class="flex-1 bg-surface-container-lowest rounded-2xl p-4">
                        <p class="text-xs text-secondary">Yesterday</p>
                        <p class="font-bold text-lg mt-0.5"><?= money($yesterdaySales) ?></p>
                    </div>
                    <div class="flex-1 bg-surface-container-lowest rounded-2xl p-4">
                        <p class="text-xs text-secondary">Orders Today</p>
                        <p class="font-bold text-lg mt-0.5"><?= count(array_filter($orders, fn($o) => date('Y-m-d', strtotime($o['transaction_date'])) === date('Y-m-d'))) ?></p>
                    </div>
                </div>
            </div>

            <div class="panel p-6">
                <div class="flex items-center justify-between mb-6">
                    <h4 class="font-headline text-2xl font-bold">Daily Totals</h4>
                </div>
                <div class="space-y-3 max-h-[320px] overflow-y-auto overscroll-contain pr-2">
                    <?php foreach ($weekSales as $day): ?>
                        <div class="rounded-2xl bg-surface-container-lowest p-3 flex justify-between items-center">
                            <div>
                                <p class="font-semibold text-sm"><?= date('l', strtotime($day['sale_day'])) ?></p>
                                <p class="text-xs text-secondary"><?= date('M d, Y', strtotime($day['sale_day'])) ?></p>
                            </div>
                            <p class="font-bold"><?= money($day['total']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="text-center mt-4">
                    <button type="button" id="openSalesHistoryModal" class="small-link uppercase tracking-widest text-xs">View Full History</button>
                </div>
            </div>
        </div>

        <!-- ORDERS TABLE -->
        <section class="panel overflow-hidden" id="staffTableSection" style="position:relative;">
            <!-- Loading overlay with realistic skeleton rows -->
            <div id="staffLoadingOverlay" class="hidden absolute inset-0 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs z-20 flex-col justify-start rounded-3xl p-6 pointer-events-none space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div class="h-6 w-36 rounded-lg skeleton-shimmer"></div>
                    <div class="h-5 w-24 rounded-full skeleton-shimmer"></div>
                </div>
                <div class="space-y-3 pt-1">
                    <div class="h-12 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-44 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
                    </div>
                    <div class="h-12 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-36 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
                    </div>
                    <div class="h-12 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-48 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
                    </div>
                    <div class="h-12 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-40 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
                    </div>
                </div>
            </div>

            <div class="px-7 py-6 flex items-center justify-between border-b border-outline-variant/10">
                <h3 class="font-headline text-2xl font-semibold">Transactions</h3>
                <p class="text-sm text-secondary" id="staffOrderCount"><?= count($orders) ?> order(s)<?= $hasAdvanced ? ' · <span class="text-primary font-bold">Filtered</span>' : '' ?></p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface-container-low/60">
                        <tr>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest">Order</th>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest">Customer</th>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest">Items</th>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest">Qty</th>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest">Total</th>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest">Payment</th>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest">Date</th>
                        </tr>
                    </thead>
                    <tbody id="staffTableBody">
                        <?php foreach ($orders as $o): ?>
                        <tr class="border-b border-outline-variant/10 hover:bg-surface-container-lowest/50 transition" data-search-row>
                            <td class="px-6 py-5">
                                <a href="receipt.php?sale_code=<?= urlencode($o['sale_code']) ?>" class="text-primary hover:underline flex items-center gap-1 font-bold" title="View Sales Invoice">
                                    <p class="font-mono font-bold text-xs">#<?= e($o['sale_code']) ?></p>
                                    <span class="material-symbols-outlined text-[14px]">receipt_long</span>
                                </a>
                            </td>
                            <td class="px-6 py-5 font-medium"><?= e($o['customer_name']) ?></td>
                            <td class="px-6 py-5">
                                <button onclick="viewOrderDetails('<?= e($o['sale_code']) ?>', '<?= (int)$o['txn_id'] ?>')" class="text-left group">
                                    <p class="text-secondary max-w-[200px] truncate group-hover:text-primary transition-colors" title="<?= e($o['products']) ?>"><?= e($o['products'] ?? '—') ?></p>
                                    <span class="text-[10px] font-bold text-primary flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                                        <span class="material-symbols-outlined text-xs">visibility</span>View Items
                                    </span>
                                </button>
                            </td>
                            <td class="px-6 py-5 font-semibold"><?= (int)$o['total_qty'] ?></td>
                            <td class="px-6 py-5 font-bold"><?= money($o['amount']) ?></td>
                            <td class="px-6 py-5"><span class="status-pill <?= status_badge($o['txn_status']) ?>"><?= e($o['txn_status']) ?></span></td>
                            <td class="px-6 py-5 text-secondary text-xs"><?= date('M d, g:i A', strtotime($o['transaction_date'])) ?></td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if (!$orders): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-secondary">
                                    No transactions found<?= $hasAdvanced ? ' matching your filters' : ' for this period' ?>.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- SALES HISTORY MODAL -->
        <div id="salesHistoryModal" class="modal-shell fixed inset-0 z-[90] hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm p-2 sm:p-4 md:p-6 overflow-y-auto">
            <div class="w-full max-w-2xl lg:max-w-3xl bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl shadow-2xl overflow-hidden flex flex-col max-h-[85vh] sm:max-h-[90vh] my-auto border border-slate-200/60 dark:border-slate-800">
                <div class="flex items-center justify-between px-4 sm:px-6 md:px-8 py-3.5 sm:py-5 border-b border-outline-variant/15 dark:border-slate-800 shrink-0 bg-white dark:bg-slate-900 z-10 gap-3">
                    <div class="min-w-0">
                        <h3 class="font-headline text-lg sm:text-2xl font-bold text-slate-900 dark:text-white leading-tight truncate">Daily Sales History</h3>
                        <p class="text-xs sm:text-sm text-secondary dark:text-slate-400 mt-0.5 truncate">Verified sales totals per day.</p>
                    </div>
                    <button type="button" class="w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-surface-container-low dark:bg-slate-800 hover:bg-surface-container dark:hover:bg-slate-700 text-slate-600 dark:text-slate-200 flex items-center justify-center shrink-0 transition-colors" id="closeSalesHistoryModal">
                        <span class="material-symbols-outlined text-lg sm:text-xl">close</span>
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto overscroll-contain p-3 sm:p-5 md:p-6 min-h-0">
                    <div class="overflow-x-auto rounded-xl sm:rounded-2xl border border-outline-variant/15 dark:border-slate-800">
                        <table class="w-full text-left min-w-[300px] sm:min-w-[460px]">
                            <thead class="bg-surface-container-low dark:bg-slate-800 sticky top-0 z-10 shadow-xs">
                                <tr>
                                    <th class="px-3.5 sm:px-5 py-2.5 sm:py-3.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-widest text-slate-600 dark:text-slate-300">Day</th>
                                    <th class="px-3.5 sm:px-5 py-2.5 sm:py-3.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-widest text-slate-600 dark:text-slate-300">Date</th>
                                    <th class="px-3.5 sm:px-5 py-2.5 sm:py-3.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-widest text-right text-slate-600 dark:text-slate-300">Verified Sales</th>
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
                                    <tr><td colspan="3" class="px-5 py-8 text-center text-secondary dark:text-slate-400 text-sm">No history found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="flex items-center justify-end px-4 sm:px-6 py-3 sm:py-4 border-t border-outline-variant/15 dark:border-slate-800 bg-surface-container-lowest dark:bg-slate-900 shrink-0">
                    <button type="button" id="closeSalesHistoryModalFooter" class="w-full sm:w-auto px-6 py-2 sm:py-2.5 rounded-xl border border-outline-variant dark:border-slate-700 hover:bg-surface-container-low dark:hover:bg-slate-800 text-on-surface-variant dark:text-slate-200 font-semibold text-xs sm:text-sm transition-colors">Close</button>
                </div>
            </div>
        </div>

    </div><!-- /page wrap -->
</main>

<!-- ORDER DETAILS MODAL -->
<div id="orderDetailsModal" class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-950/60 px-4">
    <div class="w-full max-w-lg rounded-3xl bg-white shadow-2xl overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-xl font-bold text-slate-900">Order Items</h3>
                <p class="text-xs text-slate-500 mt-0.5">Sale Code: <span id="modalSaleCode" class="font-mono font-bold text-slate-700"></span></p>
            </div>
            <button onclick="closeDetailsModal()" class="w-10 h-10 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-400 transition-colors">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <div id="modalLoading" class="p-12 text-center">
            <div class="inline-block w-8 h-8 border-4 border-primary/20 border-t-primary rounded-full animate-spin"></div>
            <p class="text-sm text-slate-500 mt-4 font-medium">Loading items...</p>
        </div>
        <div id="modalContent" class="hidden">
            <div class="max-h-[60vh] overflow-y-auto p-6 space-y-4" id="itemsList"></div>
            <div class="p-6 bg-slate-50 border-t border-slate-100 flex justify-between items-center">
                <p class="text-sm font-bold text-slate-900">Total Amount</p>
                <p id="modalTotal" class="text-xl font-black text-primary"></p>
            </div>
        </div>
    </div>
</div>

<script>
/* ============================================================
   STAFF SALES — AJAX ENGINE
   Handles: filter form, tab links, quick-date, reset, popstate
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {

    /* ---- DOM refs ---- */
    const form               = document.getElementById('staffSalesFilterForm');
    const tableBody          = document.getElementById('staffTableBody');
    const orderCount         = document.getElementById('staffOrderCount');
    const tagsContainer      = document.getElementById('activeFilterTagsContainer');
    const tabsContainer      = document.getElementById('staffTabsContainer');
    const filtersActiveBadge = document.getElementById('filtersActiveBadge');
    const filterPanel        = document.getElementById('filterPanel');
    const toggleBtn          = document.getElementById('toggleFilterBtn');
    const toggleLabel        = document.getElementById('toggleFilterLabel');
    const resetBtn           = document.getElementById('resetFiltersBtn');
    const loadingOverlay     = document.getElementById('staffLoadingOverlay');

    /* ---- Panel open/close state ---- */
    const isPanelOpen = filterPanel && !filterPanel.classList.contains('hidden');
    if (toggleLabel) toggleLabel.textContent = isPanelOpen ? 'Hide Filters' : 'Show Filters';

    if (toggleBtn && filterPanel) {
        toggleBtn.addEventListener('click', () => {
            filterPanel.classList.toggle('hidden');
            if (toggleLabel) toggleLabel.textContent = filterPanel.classList.contains('hidden') ? 'Show Filters' : 'Hide Filters';
        });
    }

    /* ---- Loading helpers ---- */
    function showLoading() { if (loadingOverlay) { loadingOverlay.classList.remove('hidden'); loadingOverlay.classList.add('flex'); } }
    function hideLoading() { if (loadingOverlay) { loadingOverlay.classList.add('hidden'); loadingOverlay.classList.remove('flex'); } }

    /* ---- Toast ---- */
    function showToast(msg, type = 'info') {
        const colors = { success: 'bg-emerald-600', error: 'bg-red-600', info: 'bg-slate-700' };
        const t = document.createElement('div');
        t.className = `fixed bottom-5 right-5 z-[300] px-5 py-3 rounded-2xl text-white text-sm font-semibold shadow-xl flex items-center gap-2 ${colors[type] || colors.info} transition-all duration-300 translate-y-4 opacity-0`;
        t.innerHTML = `<span class="material-symbols-outlined text-base">${type === 'success' ? 'check_circle' : type === 'error' ? 'error' : 'info'}</span>${msg}`;
        document.body.appendChild(t);
        requestAnimationFrame(() => t.classList.remove('translate-y-4', 'opacity-0'));
        setTimeout(() => { t.classList.add('translate-y-4', 'opacity-0'); setTimeout(() => t.remove(), 300); }, 3500);
    }

    /* ---- Core AJAX fetch ---- */
    let currentController = null;
    function fetchOrders(params, pushState = true) {
        if (currentController) currentController.abort();
        currentController = new AbortController();

        const qs = new URLSearchParams(params).toString();
        showLoading();

        fetch('staff_sales.php?' + qs, {
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            signal: currentController.signal,
        })
        .then(r => { if (!r.ok) throw new Error('Server error ' + r.status); return r.json(); })
        .then(data => {
            hideLoading();
            if (!data.success) { showToast(data.message || 'Error fetching orders.', 'error'); return; }

            /* Swap table rows */
            if (tableBody) tableBody.innerHTML = data.html_rows;

            /* Swap order count */
            if (orderCount) {
                orderCount.innerHTML = data.order_count + ' order(s)' + (data.has_advanced ? ' · <span class="text-primary font-bold">Filtered</span>' : '');
            }

            /* Swap active filter tags */
            if (tagsContainer) tagsContainer.innerHTML = data.html_tags;

            /* Swap tab strip (hidden if advanced filters active) */
            if (tabsContainer) {
                if (data.has_advanced) {
                    tabsContainer.classList.add('hidden');
                } else {
                    tabsContainer.classList.remove('hidden');
                    tabsContainer.innerHTML = data.html_tabs;
                    // Re-bind tab clicks in the new HTML
                    bindTabLinks();
                }
            }

            /* Filters Active badge */
            if (filtersActiveBadge) filtersActiveBadge.classList.toggle('hidden', !data.has_filters);

            /* Push URL without reload */
            if (pushState) {
                const newUrl = 'staff_sales.php' + (qs ? '?' + qs : '');
                window.history.pushState({ staffParams: params }, '', newUrl);
            }
        })
        .catch(err => {
            hideLoading();
            if (err.name !== 'AbortError') showToast('Failed to load orders.', 'error');
        });
    }

    /* ---- Read params from filter form ---- */
    function getFormParams(overrides = {}) {
        if (!form) return overrides;
        const fd = new FormData(form);
        const p  = {};
        for (const [k, v] of fd.entries()) { if (v.trim() !== '') p[k] = v.trim(); }
        return Object.assign(p, overrides);
    }

    /* ---- Filter form submit (intercept → AJAX) ---- */
    if (form) {
        form.addEventListener('submit', e => {
            e.preventDefault();
            fetchOrders(getFormParams());
        });
    }

    /* ---- Reset All & Clear Filters buttons ---- */
    const clearBtn = document.getElementById('clearFiltersBtn');
    [resetBtn, clearBtn].forEach(btn => {
        if (!btn) return;
        btn.addEventListener('click', e => {
            e.preventDefault();
            if (form) form.reset();
            document.querySelectorAll('.quick-date').forEach(b => {
                b.classList.remove('bg-[#EC1760]', 'text-white', 'border-[#EC1760]');
                b.classList.add('bg-white', 'border-slate-200', 'text-slate-600');
            });
            fetchOrders({});
        });
    });

    /* ---- Quick-date shortcut buttons (inside filter panel) ---- */
    document.querySelectorAll('.quick-date').forEach(qBtn => {
        qBtn.addEventListener('click', () => {
            const from = qBtn.dataset.from;
            const to   = qBtn.dataset.to;
            if (form) {
                const fi = form.querySelector('[name="date_from"]');
                const ti = form.querySelector('[name="date_to"]');
                if (fi) fi.value = from;
                if (ti) ti.value = to;
            }
            document.querySelectorAll('.quick-date').forEach(b => {
                b.classList.remove('bg-[#EC1760]', 'text-white', 'border-[#EC1760]');
                b.classList.add('bg-white', 'border-slate-200', 'text-slate-600');
            });
            qBtn.classList.add('bg-[#EC1760]', 'text-white', 'border-[#EC1760]');
            qBtn.classList.remove('bg-white', 'border-slate-200', 'text-slate-600');
            fetchOrders(getFormParams({ date_from: from, date_to: to }));
        });
    });

    /* ---- Quick date tab links (today/yesterday/week/all) — intercept → AJAX ---- */
    function bindTabLinks() {
        document.querySelectorAll('a.staff-tab').forEach(a => {
            a.addEventListener('click', e => {
                e.preventDefault();
                const tab = a.dataset.tab || '';
                // Update tab active state immediately for feel
                document.querySelectorAll('a.staff-tab').forEach(t => {
                    t.classList.remove('bg-primary', 'text-white', 'shadow');
                    t.classList.add('bg-surface-container-low');
                });
                a.classList.add('bg-primary', 'text-white', 'shadow');
                a.classList.remove('bg-surface-container-low');
                fetchOrders(tab && tab !== 'all' ? { date: tab } : (tab === 'all' ? { date: 'all' } : {}));
            });
        });
    }
    bindTabLinks();

    /* ---- Autocomplete for Keyword ---- */
    const input          = document.getElementById('keywordInput');
    const suggestionsBox = document.getElementById('keywordSuggestions');
    const products       = <?= json_encode($suggestionNames) ?>;

    if (input && suggestionsBox && products.length > 0) {
        input.addEventListener('input', function() {
            const val = this.value.trim().toLowerCase();
            suggestionsBox.innerHTML = '';
            if (val.length === 0) { suggestionsBox.classList.add('hidden'); return; }
            const matches = products.filter(p => p.toLowerCase().includes(val)).slice(0, 8);
            if (matches.length > 0) {
                matches.forEach(match => {
                    const li = document.createElement('li');
                    li.className = 'px-4 py-3 hover:bg-slate-50 cursor-pointer text-sm border-b border-slate-100 last:border-0 transition';
                    const regex = new RegExp(`(${val.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
                    li.innerHTML = match.replace(regex, '<span class="font-bold text-primary">$1</span>');
                    li.addEventListener('click', () => { input.value = match; suggestionsBox.classList.add('hidden'); });
                    suggestionsBox.appendChild(li);
                });
                suggestionsBox.classList.remove('hidden');
            } else {
                suggestionsBox.classList.add('hidden');
            }
        });
        document.addEventListener('click', e => {
            if (!input.contains(e.target) && !suggestionsBox.contains(e.target)) suggestionsBox.classList.add('hidden');
        });
        input.addEventListener('focus', function() { if (this.value.trim().length > 0) this.dispatchEvent(new Event('input')); });
    }

    /* ---- Browser back / forward ---- */
    window.addEventListener('popstate', e => {
        const params = e.state && e.state.staffParams ? e.state.staffParams : {};
        fetchOrders(params, false);
        if (form) {
            ['keyword','category','sort','date_from','date_to','amount_min','amount_max'].forEach(k => {
                const el = form.querySelector(`[name="${k}"]`);
                if (el) el.value = params[k] || '';
            });
        }
    });

    /* ---- Sales History Modal ---- */
    const salesHistoryModal  = document.getElementById('salesHistoryModal');
    const openBtn            = document.getElementById('openSalesHistoryModal');
    const closeBtn           = document.getElementById('closeSalesHistoryModal');
    const closeFooterBtn     = document.getElementById('closeSalesHistoryModalFooter');

    const openModal  = () => { if (salesHistoryModal) { salesHistoryModal.classList.remove('hidden'); salesHistoryModal.classList.add('flex'); document.body.style.overflow = 'hidden'; } };
    const closeModal = () => { if (salesHistoryModal) { salesHistoryModal.classList.add('hidden'); salesHistoryModal.classList.remove('flex'); document.body.style.overflow = ''; } };

    if (openBtn)        openBtn.addEventListener('click', openModal);
    if (closeBtn)       closeBtn.addEventListener('click', closeModal);
    if (closeFooterBtn) closeFooterBtn.addEventListener('click', closeModal);
    if (salesHistoryModal) salesHistoryModal.addEventListener('click', e => { if (e.target === salesHistoryModal) closeModal(); });

    /* ---- Escape closes any open modal ---- */
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            closeDetailsModal();
            closeModal();
        }
    });
});

/* ---- Order Details Modal (global, also works after AJAX table swap) ---- */
async function viewOrderDetails(saleCode, txId) {
    const modal           = document.getElementById('orderDetailsModal');
    const loading         = document.getElementById('modalLoading');
    const content         = document.getElementById('modalContent');
    const list            = document.getElementById('itemsList');
    const saleCodeDisplay = document.getElementById('modalSaleCode');
    const totalDisplay    = document.getElementById('modalTotal');

    saleCodeDisplay.textContent = saleCode;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
    loading.classList.remove('hidden');
    content.classList.add('hidden');

    try {
        const response = await fetch(`actions/get_order_details.php?sale_code=${encodeURIComponent(saleCode)}&txn_id=${txId}`);
        const result   = await response.json();

        if (result.success) {
            list.innerHTML = '';
            let total = 0;
            result.data.forEach(item => {
                const subtotal = parseFloat(item.total_amount);
                total += subtotal;
                let attrs = [];
                if (item.color && item.color.trim().toLowerCase() !== 'undecided') attrs.push(`<span class="inline-flex items-center text-[10px] font-bold uppercase tracking-widest bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full">${item.color}</span>`);
                if (item.size  && item.size.trim()  !== '') attrs.push(`<span class="inline-flex items-center text-[10px] font-bold uppercase tracking-widest bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full">${item.size}</span>`);
                if (item.details && item.details.trim() !== '') attrs.push(`<span class="text-[11px] text-slate-500">${item.details}</span>`);
                list.insertAdjacentHTML('beforeend', `
                    <div class="flex items-center gap-4 bg-white p-3 rounded-2xl border border-slate-100 shadow-sm">
                        <img src="${item.image_url || 'assets/images/placeholder.png'}" class="w-16 h-16 rounded-xl object-cover shadow-sm" onerror="this.src='assets/images/placeholder.png'">
                        <div class="flex-1 min-w-0">
                            <p class="font-bold text-slate-900 truncate">${item.product_name}</p>
                            ${attrs.length > 0 ? `<div class="flex flex-wrap items-center gap-1 mt-1">${attrs.join('')}</div>` : ''}
                            <p class="text-xs text-slate-500 font-medium mt-1">${item.quantity} x ₱${parseFloat(item.unit_price).toLocaleString()}</p>
                        </div>
                        <p class="font-black text-slate-900">₱${subtotal.toLocaleString()}</p>
                    </div>
                `);
            });
            totalDisplay.textContent = `₱${total.toLocaleString()}`;
            loading.classList.add('hidden');
            content.classList.remove('hidden');
        } else {
            list.innerHTML = `<p class="text-center text-red-500 py-4">${result.message}</p>`;
            loading.classList.add('hidden');
            content.classList.remove('hidden');
        }
    } catch {
        list.innerHTML = `<p class="text-center text-red-500 py-4">Failed to load items.</p>`;
        loading.classList.add('hidden');
        content.classList.remove('hidden');
    }
}

function closeDetailsModal() {
    const modal = document.getElementById('orderDetailsModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
}

// Close order details modal on backdrop click
document.addEventListener('DOMContentLoaded', () => {
    const m = document.getElementById('orderDetailsModal');
    if (m) m.addEventListener('click', e => { if (e.target === m) closeDetailsModal(); });
});
</script>

<?php render_footer(); ?>
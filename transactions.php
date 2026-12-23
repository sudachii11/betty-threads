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

// --- FILTERING & PAGINATION LOGIC ---
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$view = $_GET['view'] ?? 'active'; // 'active' or 'all'
$statusFilter = $_GET['status'] ?? '';
$methodFilter = $_GET['method'] ?? '';
$replacementTypeFilter = $_GET['replacement_type'] ?? '';
$replacementStatusFilter = $_GET['replacement_status'] ?? '';
$search = trim($_GET['search'] ?? $_GET['q'] ?? '');

$sql = '
    SELECT t.*, s.sale_code, s.payment_method,
    (SELECT u.full_name FROM activity_logs a JOIN users u ON a.user_id = u.id WHERE a.details LIKE CONCAT("%", s.sale_code, "%") AND a.title IN ("Sale Confirmed", "Payment Verification") LIMIT 1) as processed_by_name,
    (SELECT COUNT(*) FROM activity_logs WHERE details LIKE CONCAT("%", s.sale_code, "%") AND title = "Product Exchange") as exchange_done,
    (SELECT COUNT(*) FROM activity_logs WHERE details LIKE CONCAT("%", s.sale_code, "%") AND title = "Item Returned Damaged") as damage_done,
    (SELECT COUNT(*) FROM customer_requests cr WHERE (cr.transaction_id = t.id OR cr.sale_code = s.sale_code) AND cr.request_type = "exchange") as cust_exchange_count,
    (SELECT COUNT(*) FROM customer_requests cr WHERE (cr.transaction_id = t.id OR cr.sale_code = s.sale_code) AND cr.request_type = "damage") as cust_damage_count
    FROM transactions t
    LEFT JOIN sales s ON s.id = t.sale_id
    WHERE 1=1
';
$params = [];

// View Filter: Active = Pending/Refund Requested only, All = Everything
if ($view === 'active') {
    if (empty($statusFilter)) {
        $sql .= ' AND t.status IN ("Pending", "Refund Requested")';
    }
}

if (!empty($statusFilter)) {
    $sql .= ' AND t.status = ?';
    $params[] = $statusFilter;
}

if (!empty($methodFilter)) {
    $sql .= ' AND s.payment_method = ?';
    $params[] = $methodFilter;
}

if (!empty($replacementTypeFilter)) {
    $sql .= ' AND (t.replacement_type = ? OR EXISTS (SELECT 1 FROM customer_requests cr WHERE (cr.transaction_id = t.id OR cr.sale_code = s.sale_code) AND cr.request_type = ?))';
    $params[] = $replacementTypeFilter;
    $params[] = $replacementTypeFilter;
}

if (!empty($replacementStatusFilter)) {
    if ($replacementStatusFilter === 'Completed') {
        $sql .= ' AND t.replacement_status = "Replacement Completed"';
    } else {
        $sql .= ' AND t.replacement_status = ?';
        $params[] = $replacementStatusFilter;
    }
}

if (!empty($search)) {
    $like = '%' . $search . '%';
    $sql .= ' AND (
        s.sale_code LIKE ?
        OR t.customer_name LIKE ?
        OR s.payment_method LIKE ?
        OR t.reference_no LIKE ?
        OR EXISTS (
            SELECT 1 FROM activity_logs a
            JOIN users u ON a.user_id = u.id
            WHERE a.details LIKE CONCAT("%", s.sale_code, "%")
              AND a.title IN ("Sale Confirmed", "Payment Verification")
              AND u.full_name LIKE ?
            LIMIT 1
        )
    )';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

// Count for pagination
$countSql = "SELECT COUNT(*) as total FROM (" . $sql . ") as sub";
$totalItems = fetch_one($pdo, $countSql, $params)['total'] ?? 0;
$totalPages = ceil($totalItems / $limit);

// Final Fetch with Pagination
$sql .= ' ORDER BY t.transaction_date DESC, t.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
$transactions = fetch_all($pdo, $sql, $params);

$pendingCount = fetch_one($pdo, "SELECT COUNT(*) total FROM transactions WHERE status='Pending'")['total'] ?? 0;

/* =======================
   AJAX RESPONSE BRANCH
======================= */
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
          || isset($_GET['ajax']);

if ($isAjax) {
    // Build table rows HTML
    ob_start();
    foreach ($transactions as $txn) {
        $statusBadge = status_badge($txn['status']);
        $saleCode = e($txn['sale_code'] ?? ('#BT-' . str_pad((string)$txn['id'], 4, '0', STR_PAD_LEFT)));
        $rawSaleCode = $txn['sale_code'] ?? '';
        $mc = '';
        if (in_array($txn['status'], ['Pending', 'Refund Requested', 'Verified', 'Refunded'])) {
            $mc = 'action';
        } elseif ($txn['status'] === 'Rejected') {
            $mc = 'rejected';
        }
        echo '<tr data-search-row id="order-' . (int)$txn['id'] . '" class="transition-colors duration-1000">';
        // Order ID
        echo '<td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-6 whitespace-nowrap"><div class="flex flex-col gap-0.5">';
        echo '<span class="font-mono font-bold text-xs sm:text-sm text-slate-900 bg-slate-100 px-2 py-1 rounded-lg inline-block">' . $saleCode . '</span>';
        echo '</div></td>';
        // Customer
        echo '<td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-6"><div class="flex items-center gap-2.5 sm:gap-3"><div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center font-bold text-xs shrink-0">' . e(initials($txn['customer_name'])) . '</div><div class="min-w-0"><p class="font-medium text-xs sm:text-sm truncate max-w-[120px] sm:max-w-none">' . e($txn['customer_name']) . '</p><p class="text-[10px] sm:text-[11px] text-secondary">Individual Curator</p></div></div></td>';
        // Processed By
        echo '<td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-6 whitespace-nowrap"><div class="flex items-center gap-1.5 sm:gap-2"><span class="material-symbols-outlined text-sm text-primary">badge</span><div><p class="font-bold text-xs text-slate-900">' . e($txn['processed_by_name'] ?? 'Store Cashier / Admin') . '</p><p class="text-[9px] sm:text-[10px] text-slate-400 font-semibold uppercase tracking-wider">Authorized Staff</p></div></div></td>';
        // Payment
        echo '<td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-6 whitespace-nowrap"><span class="inline-flex items-center rounded-full bg-surface-container-low px-2.5 py-0.5 sm:px-3 sm:py-1 text-[11px] sm:text-xs font-semibold">' . e($txn['payment_method'] ?? 'Cash') . '</span></td>';
        // Reference
        echo '<td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-6 font-mono text-[11px] sm:text-xs text-secondary whitespace-nowrap">' . e($txn['reference_no']) . '</td>';
        // Proof
        echo '<td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-6 whitespace-nowrap space-y-1">';
        if (!empty($txn['proof_path'])) {
            echo '<button type="button" onclick="viewProofModal(\'' . (int)$txn['id'] . '\', \'' . e(addslashes($txn['proof_path'])) . '\', \'' . e(addslashes($txn['reference_no'])) . '\', \'' . e(addslashes($txn['status'])) . '\', \'Payment Proof\')" class="text-[#EC1760] text-[10px] font-bold flex items-center gap-1.5 hover:underline uppercase tracking-wider"><span class="material-symbols-outlined text-sm">payments</span>Payment Proof</button>';
        }
        if (!empty($txn['refund_proof_path'])) {
            echo '<button type="button" onclick="viewProofModal(\'' . (int)$txn['id'] . '\', \'' . e(addslashes($txn['refund_proof_path'])) . '\', \'' . e(addslashes($txn['refund_reference_no'] ?? '')) . '\', \'' . e(addslashes($txn['status'])) . '\', \'Refund Proof\', \'' . e(addslashes($txn['rejection_reason'] ?? '')) . '\')" class="text-amber-600 text-[10px] font-bold flex items-center gap-1.5 hover:underline uppercase tracking-wider"><span class="material-symbols-outlined text-sm">assignment_return</span>Refund Proof</button>';
        }
        if (empty($txn['proof_path']) && empty($txn['refund_proof_path'])) {
            echo '<span class="text-secondary text-xs italic">No attachments</span>';
        }
        echo '</td>';
        // Status
        echo '<td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-6 whitespace-nowrap"><div class="flex flex-col gap-1.5">';
        echo '<span class="status-pill ' . $statusBadge . '">' . e($txn['status']) . '</span>';
        if (!empty($txn['replacement_status'])) {
            $rSt = $txn['replacement_status'];
            if ($rSt === 'Awaiting In-Store Exchange') {
                echo '<span class="inline-flex items-center gap-1 text-[10px] font-bold text-blue-700 bg-blue-50 border border-blue-200/80 rounded-full px-2 py-0.5 shadow-sm"><span class="material-symbols-outlined text-xs text-blue-600">sync</span>Awaiting In-Store Exchange</span>';
            } elseif ($rSt === 'Awaiting In-Store Replacement') {
                echo '<span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#EC1760] bg-pink-50 border border-pink-200/80 rounded-full px-2 py-0.5 shadow-sm"><span class="material-symbols-outlined text-xs text-[#EC1760]">assignment_late</span>Awaiting In-Store Replacement</span>';
            } elseif ($rSt === 'Replacement Completed') {
                echo '<span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/80 rounded-full px-2 py-0.5 shadow-sm"><span class="material-symbols-outlined text-xs text-emerald-600">task_alt</span>Replacement Completed</span>';
            }
        }
        echo '</div></td>';
        // Action
        echo '<td class="px-6 py-6 text-right">';
        echo '<div class="relative inline-block"><button type="button" class="action-menu-btn w-9 h-9 rounded-full bg-slate-100 hover:bg-[#EC1760]/10 hover:text-[#EC1760] transition flex items-center justify-center text-slate-600" data-id="' . (int)$txn['id'] . '" data-salecode="' . e($txn['sale_code']) . '" data-status="' . e($txn['status']) . '" data-refundref="' . e($txn['refund_reference_no'] ?? '') . '" data-refundreason="' . e($txn['rejection_reason'] ?? '') . '" data-exchange="' . (int)($txn['exchange_done'] ?? 0) . '" data-damage="' . (int)($txn['damage_done'] ?? 0) . '" data-cust-exchange="' . (int)($txn['cust_exchange_count'] ?? 0) . '" data-cust-damage="' . (int)($txn['cust_damage_count'] ?? 0) . '" data-repl-status="' . e($txn['replacement_status'] ?? '') . '" data-repl-type="' . e($txn['replacement_type'] ?? '') . '" title="Actions"><span class="material-symbols-outlined text-lg">more_vert</span></button></div>';
        echo '</td>';
        echo '</tr>';
    }
    if (empty($transactions)) {
        echo '<tr><td colspan="8"><div class="p-12 text-center"><div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4"><span class="material-symbols-outlined text-4xl text-slate-300">payments</span></div><h4 class="font-bold text-slate-800">No transactions found</h4></div></td></tr>';
    }
    $tableHtml = ob_get_clean();

    // Build pagination HTML
    ob_start();
    if ($totalPages > 1) {
        $qp = $_GET;
        unset($qp['message'], $qp['type']);
        echo '<div class="flex flex-col sm:flex-row justify-between items-center gap-4 mt-2 px-2">';
        echo '<div class="text-xs font-medium text-secondary">Showing <span class="text-slate-900 font-bold">' . min($totalItems, $offset + 1) . '</span> to <span class="text-slate-900 font-bold">' . min($totalItems, $offset + $limit) . '</span> of <span class="text-slate-900 font-bold">' . $totalItems . '</span> transactions</div>';
        echo '<div class="flex items-center gap-1">';
        // Prev
        $prevDis = $page <= 1 ? 'opacity-30 pointer-events-none' : 'hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5';
        echo '<button type="button" data-page="' . max(1, $page - 1) . '" class="txn-page-btn w-10 h-10 rounded-xl border flex items-center justify-center transition ' . $prevDis . '"><span class="material-symbols-outlined text-xl">chevron_left</span></button>';
        // Numbered pages
        for ($i = 1; $i <= $totalPages; $i++) {
            if ($i === 1 || $i === $totalPages || ($i >= $page - 1 && $i <= $page + 1)) {
                $active = $i === $page ? 'bg-[#EC1760] text-white border-[#EC1760] shadow-lg shadow-[#EC1760]/20' : 'hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5';
                echo '<button type="button" data-page="' . $i . '" class="txn-page-btn w-10 h-10 rounded-xl border flex items-center justify-center text-sm font-bold transition ' . $active . '">' . $i . '</button>';
            } elseif ($i === $page - 2 || $i === $page + 2) {
                echo '<span class="w-10 text-center text-slate-400">...</span>';
            }
        }
        // Next
        $nextDis = $page >= $totalPages ? 'opacity-30 pointer-events-none' : 'hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5';
        echo '<button type="button" data-page="' . min($totalPages, $page + 1) . '" class="txn-page-btn w-10 h-10 rounded-xl border flex items-center justify-center transition ' . $nextDis . '"><span class="material-symbols-outlined text-xl">chevron_right</span></button>';
        echo '</div></div>';
    }
    $paginationHtml = ob_get_clean();

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success'         => true,
        'html_rows'       => $tableHtml,
        'html_pagination' => $paginationHtml,
        'total_items'     => (int)$totalItems,
        'total_pages'     => (int)$totalPages,
        'current_page'    => (int)$page,
        'pending_count'   => (int)$pendingCount,
        'view'            => $view,
        'search'          => $search,
    ]);
    exit;
}

$skeletonType = 'table';
render_head('Transactions | Betty Threads');
render_sidebar('transactions.php');
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<main class="content-shell">
<?php render_topbar('Search orders, customers, or references...', true); ?>

<div class="p-4 md:p-8 max-w-[1320px] mx-auto">
<?php render_flash(); ?>

<!-- Page Header -->
<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
    <div>
        <h2 class="font-headline text-3xl md:text-4xl font-bold text-slate-900">Payment Verification</h2>
        <p class="text-xs text-secondary mt-1"></p>
    </div>

    <!-- Toggle active/all view -->
    <div class="flex w-full sm:w-auto p-1 bg-slate-100 rounded-2xl shadow-inner border border-slate-200/50">
        <button type="button" data-view="active"
           class="view-tab-btn flex-1 sm:flex-initial text-center px-4 sm:px-5 py-2 text-xs font-bold rounded-xl transition-all duration-200 <?= $view === 'active' ? 'bg-[#EC1760] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
            Active Transactions
        </button>
        <button type="button" data-view="all"
           class="view-tab-btn flex-1 sm:flex-initial text-center px-4 sm:px-5 py-2 text-xs font-bold rounded-xl transition-all duration-200 <?= $view === 'all' ? 'bg-[#EC1760] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
            All Transactions
        </button>
    </div>
</div>

<!-- Filters Toolbar -->
<div class="bg-white rounded-2xl border border-slate-200/80 p-3 sm:p-4 mb-6 shadow-sm">
    <form id="txnFilterForm" class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <input type="hidden" name="view" id="txnViewField" value="<?= e($view) ?>">
        <input type="hidden" name="search" id="txnSearchField" value="<?= e($search) ?>">

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-center gap-2.5 sm:gap-3 flex-1">
            <div class="flex items-center gap-1.5 text-xs font-bold text-slate-400 uppercase tracking-wider col-span-1 sm:col-span-2 lg:col-span-1 mr-1">
                <span class="material-symbols-outlined text-base text-[#EC1760]">filter_list</span>
                <span>Filters:</span>
            </div>

            <!-- Method Filter -->
            <div class="relative w-full lg:w-auto">
                <select name="method" id="txnMethodSelect" class="w-full lg:w-auto h-10 pl-3 pr-8 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 outline-none focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] transition cursor-pointer appearance-none">
                    <option value="">All Methods</option>
                    <option value="Cash" <?= $methodFilter === 'Cash' ? 'selected' : '' ?>>Cash</option>
                    <option value="GCash" <?= $methodFilter === 'GCash' ? 'selected' : '' ?>>GCash</option>
                </select>
                <span class="material-symbols-outlined text-sm text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none">expand_more</span>
            </div>

            <!-- Payment Status Filter -->
            <div class="relative w-full lg:w-auto">
                <select name="status" id="txnStatusSelect" class="w-full lg:w-auto h-10 pl-3 pr-8 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 outline-none focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] transition cursor-pointer appearance-none">
                    <option value="">All Payment Status</option>
                    <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Verified" <?= $statusFilter === 'Verified' ? 'selected' : '' ?>>Verified</option>
                    <option value="Refund Requested" <?= $statusFilter === 'Refund Requested' ? 'selected' : '' ?>>Refund Requested</option>
                    <option value="Rejected" <?= $statusFilter === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                    <option value="Refunded" <?= $statusFilter === 'Refunded' ? 'selected' : '' ?>>Refunded</option>
                </select>
                <span class="material-symbols-outlined text-sm text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none">expand_more</span>
            </div>

            <!-- Replacement Type Filter -->
            <div class="relative w-full lg:w-auto">
                <select name="replacement_type" id="txnReplTypeSelect" class="w-full lg:w-auto h-10 pl-3 pr-8 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 outline-none focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] transition cursor-pointer appearance-none">
                    <option value="">All Replacement Types</option>
                    <option value="exchange" <?= $replacementTypeFilter === 'exchange' ? 'selected' : '' ?>>Size/Color Exchange</option>
                    <option value="damage" <?= $replacementTypeFilter === 'damage' ? 'selected' : '' ?>>Damaged Item Replacement</option>
                </select>
                <span class="material-symbols-outlined text-sm text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none">expand_more</span>
            </div>

            <!-- Replacement Status Filter -->
            <div class="relative w-full lg:w-auto">
                <select name="replacement_status" id="txnReplStatusSelect" class="w-full lg:w-auto h-10 pl-3 pr-8 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 outline-none focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] transition cursor-pointer appearance-none">
                    <option value="">All Replacement Statuses</option>
                    <option value="Awaiting In-Store Exchange" <?= $replacementStatusFilter === 'Awaiting In-Store Exchange' ? 'selected' : '' ?>>Awaiting In-Store Exchange</option>
                    <option value="Awaiting In-Store Replacement" <?= $replacementStatusFilter === 'Awaiting In-Store Replacement' ? 'selected' : '' ?>>Awaiting In-Store Replacement</option>
                    <option value="Completed" <?= ($replacementStatusFilter === 'Completed' || $replacementStatusFilter === 'Replacement Completed') ? 'selected' : '' ?>>Replacement Completed</option>
                </select>
                <span class="material-symbols-outlined text-sm text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none">expand_more</span>
            </div>
        </div>

        <button type="button" id="txnClearBtn" class="h-10 px-4 rounded-xl bg-slate-100 hover:bg-[#EC1760]/10 hover:text-[#EC1760] text-slate-600 text-xs font-bold transition flex items-center justify-center gap-1.5 w-full sm:w-auto lg:w-auto lg:ml-auto self-stretch sm:self-end lg:self-auto" title="Clear Filters">
            <span class="material-symbols-outlined text-base">filter_alt_off</span>
            <span>Reset</span>
        </button>
    </form>
</div>

<!-- Table with loading overlay -->
<div class="panel overflow-hidden table-wrap mb-8" id="txnTablePanel" style="position:relative;">
    <!-- Loading overlay with realistic skeleton rows -->
    <div id="txnLoadingOverlay" class="hidden absolute inset-0 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs z-20 flex-col justify-start rounded-2xl p-6 pointer-events-none space-y-3">
        <div class="h-11 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 rounded-xl">
            <div class="w-20 h-4 rounded skeleton-shimmer"></div>
            <div class="w-36 h-4 rounded skeleton-shimmer"></div>
            <div class="w-28 h-4 rounded skeleton-shimmer"></div>
            <div class="w-20 h-4 rounded skeleton-shimmer"></div>
            <div class="w-24 h-4 rounded skeleton-shimmer"></div>
            <div class="w-16 h-4 rounded skeleton-shimmer"></div>
            <div class="ml-auto w-20 h-4 rounded skeleton-shimmer"></div>
        </div>
        <div class="space-y-2.5">
            <div class="h-12 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800/60">
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-36 h-4 rounded skeleton-shimmer"></div>
                <div class="w-28 h-4 rounded skeleton-shimmer"></div>
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-12 h-6 rounded-lg skeleton-shimmer"></div>
                <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
            </div>
            <div class="h-12 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800/60">
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-40 h-4 rounded skeleton-shimmer"></div>
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-12 h-6 rounded-lg skeleton-shimmer"></div>
                <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
            </div>
            <div class="h-12 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800/60">
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-32 h-4 rounded skeleton-shimmer"></div>
                <div class="w-28 h-4 rounded skeleton-shimmer"></div>
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-12 h-6 rounded-lg skeleton-shimmer"></div>
                <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
            </div>
            <div class="h-12 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800/60">
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-44 h-4 rounded skeleton-shimmer"></div>
                <div class="w-28 h-4 rounded skeleton-shimmer"></div>
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-12 h-6 rounded-lg skeleton-shimmer"></div>
                <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
            </div>
            <div class="h-12 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800/60">
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-36 h-4 rounded skeleton-shimmer"></div>
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-12 h-6 rounded-lg skeleton-shimmer"></div>
                <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
            </div>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead class="bg-surface-container-low/60">
                <tr>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5 text-[10px] sm:text-xs uppercase tracking-wider whitespace-nowrap">Order ID</th>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5 text-[10px] sm:text-xs uppercase tracking-wider">Customer</th>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5 text-[10px] sm:text-xs uppercase tracking-wider whitespace-nowrap">Processed By</th>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5 text-[10px] sm:text-xs uppercase tracking-wider whitespace-nowrap">Payment</th>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5 text-[10px] sm:text-xs uppercase tracking-wider whitespace-nowrap">Reference No.</th>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5 text-[10px] sm:text-xs uppercase tracking-wider whitespace-nowrap">Proof</th>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5 text-[10px] sm:text-xs uppercase tracking-wider whitespace-nowrap">Status</th>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5 text-[10px] sm:text-xs uppercase tracking-wider text-right whitespace-nowrap">Action</th>
                </tr>
            </thead>

            <tbody id="txnTableBody">
                <?php foreach ($transactions as $txn): ?>
                <tr data-search-row id="order-<?= (int)$txn['id'] ?>" class="transition-colors duration-1000">
                    <td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-6 whitespace-nowrap">
                        <div class="flex flex-col gap-0.5">
                            <span class="font-mono font-bold text-xs sm:text-sm text-slate-900 bg-slate-100 px-2 py-1 rounded-lg inline-block"><?= e($txn['sale_code'] ?? ('#BT-' . str_pad((string)$txn['id'], 4, '0', STR_PAD_LEFT))) ?></span>
                        </div>
                    </td>

                    <td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-6">
                        <div class="flex items-center gap-2.5 sm:gap-3">
                            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center font-bold text-xs shrink-0">
                                <?= e(initials($txn['customer_name'])) ?>
                            </div>
                            <div class="min-w-0">
                                <p class="font-medium text-xs sm:text-sm truncate max-w-[120px] sm:max-w-none"><?= e($txn['customer_name']) ?></p>
                                <p class="text-[10px] sm:text-[11px] text-secondary">Individual Curator</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-6 whitespace-nowrap">
                        <div class="flex items-center gap-1.5 sm:gap-2">
                            <span class="material-symbols-outlined text-sm text-primary">badge</span>
                            <div>
                                <p class="font-bold text-xs text-slate-900"><?= e($txn['processed_by_name'] ?? 'Store Cashier / Admin') ?></p>
                                <p class="text-[9px] sm:text-[10px] text-slate-400 font-semibold uppercase tracking-wider">Authorized Staff</p>
                            </div>
                        </div>
                    </td>

                    <td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-6 whitespace-nowrap">
                        <span class="inline-flex items-center rounded-full bg-surface-container-low px-2.5 py-0.5 sm:px-3 sm:py-1 text-[11px] sm:text-xs font-semibold">
                            <?= e($txn['payment_method'] ?? 'Cash') ?>
                        </span>
                    </td>

                    <td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-6 font-mono text-[11px] sm:text-xs text-secondary whitespace-nowrap">
                        <?= e($txn['reference_no']) ?>
                    </td>

                    <td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-6 whitespace-nowrap space-y-1">
                        <?php if (!empty($txn['proof_path'])): ?>
                            <button 
                                type="button"
                                onclick="viewProofModal('<?= (int)$txn['id'] ?>', '<?= e($txn['proof_path']) ?>', '<?= e($txn['reference_no']) ?>', '<?= e($txn['status']) ?>', 'Payment Proof')"
                                class="text-[#EC1760] text-[10px] font-bold flex items-center gap-1.5 hover:underline uppercase tracking-wider"
                            >
                                <span class="material-symbols-outlined text-sm">payments</span>
                                Payment Proof
                            </button>
                        <?php endif; ?>

                        <?php if (!empty($txn['refund_proof_path'])): ?>
                            <button 
                                type="button"
                                onclick="viewProofModal('<?= (int)$txn['id'] ?>', '<?= e($txn['refund_proof_path']) ?>', '<?= e($txn['refund_reference_no'] ?? '') ?>', '<?= e($txn['status']) ?>', 'Refund Proof', '<?= e(addslashes($txn['rejection_reason'] ?? '')) ?>')"
                                class="text-amber-600 text-[10px] font-bold flex items-center gap-1.5 hover:underline uppercase tracking-wider"
                            >
                                <span class="material-symbols-outlined text-sm">assignment_return</span>
                                Refund Proof
                            </button>
                        <?php endif; ?>

                        <?php if (empty($txn['proof_path']) && empty($txn['refund_proof_path'])): ?>
                            <span class="text-secondary text-xs italic">No attachments</span>
                        <?php endif; ?>
                    </td>

                    <td class="px-6 py-6">
                        <div class="flex flex-col gap-1.5">
                            <span class="status-pill <?= status_badge($txn['status']) ?>">
                                <?= e($txn['status']) ?>
                            </span>
                            <?php if (!empty($txn['replacement_status'])): 
                                $rSt = $txn['replacement_status'];
                                if ($rSt === 'Awaiting In-Store Exchange'): ?>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-blue-700 bg-blue-50 border border-blue-200/80 rounded-full px-2 py-0.5 shadow-sm">
                                        <span class="material-symbols-outlined text-xs text-blue-600">sync</span>
                                        Awaiting In-Store Exchange
                                    </span>
                                <?php elseif ($rSt === 'Awaiting In-Store Replacement'): ?>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#EC1760] bg-pink-50 border border-pink-200/80 rounded-full px-2 py-0.5 shadow-sm">
                                        <span class="material-symbols-outlined text-xs text-[#EC1760]">assignment_late</span>
                                        Awaiting In-Store Replacement
                                    </span>
                                <?php elseif ($rSt === 'Replacement Completed'): ?>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/80 rounded-full px-2 py-0.5 shadow-sm">
                                        <span class="material-symbols-outlined text-xs text-emerald-600">task_alt</span>
                                        Replacement Completed
                                    </span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>

                    <td class="px-6 py-6 text-right">
                        <div class="relative inline-block">
                            <button 
                                type="button"
                                class="action-menu-btn w-9 h-9 rounded-full bg-slate-100 hover:bg-[#EC1760]/10 hover:text-[#EC1760] transition flex items-center justify-center text-slate-600"
                                data-id="<?= (int)$txn['id'] ?>"
                                data-salecode="<?= e($txn['sale_code']) ?>"
                                data-status="<?= e($txn['status']) ?>"
                                data-refundref="<?= e($txn['refund_reference_no'] ?? '') ?>"
                                data-refundreason="<?= e($txn['rejection_reason'] ?? '') ?>"
                                data-exchange="<?= (int)($txn['exchange_done'] ?? 0) ?>"
                                data-damage="<?= (int)($txn['damage_done'] ?? 0) ?>"
                                data-cust-exchange="<?= (int)($txn['cust_exchange_count'] ?? 0) ?>"
                                data-cust-damage="<?= (int)($txn['cust_damage_count'] ?? 0) ?>"
                                data-repl-status="<?= e($txn['replacement_status'] ?? '') ?>"
                                data-repl-type="<?= e($txn['replacement_type'] ?? '') ?>"
                                title="Actions"
                            >
                                <span class="material-symbols-outlined text-lg">more_vert</span>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (empty($transactions)): ?>
        <div class="p-12 text-center">
            <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <span class="material-symbols-outlined text-4xl text-slate-300">payments</span>
            </div>
            <h4 class="font-bold text-slate-800">No transactions found</h4>
           
            <a href="transactions.php" class="inline-block mt-4 text-[#EC1760] text-xs font-bold hover:underline">Clear all filters</a>
        </div>
    <?php endif; ?>
</div>

<!-- PAGINATION -->
<div id="txnPaginationWrap">
<?php if ($totalPages > 1): ?>
<div class="flex flex-col sm:flex-row justify-between items-center gap-4 mt-2 px-2">
    <div class="text-xs font-medium text-secondary">
        Showing <span class="text-slate-900 font-bold"><?= min($totalItems, $offset + 1) ?></span> to 
        <span class="text-slate-900 font-bold"><?= min($totalItems, $offset + $limit) ?></span> of 
        <span class="text-slate-900 font-bold"><?= $totalItems ?></span> transactions
    </div>
    
    <div class="flex items-center gap-1">
        <?php 
            $prevPage = max(1, $page - 1);
            $nextPage = min($totalPages, $page + 1);
        ?>
        
        <button type="button" data-page="<?= $prevPage ?>" 
           class="txn-page-btn w-10 h-10 rounded-xl border flex items-center justify-center transition <?= $page <= 1 ? 'opacity-30 pointer-events-none' : 'hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5' ?>">
            <span class="material-symbols-outlined text-xl">chevron_left</span>
        </button>

        <?php for($i = 1; $i <= $totalPages; $i++): ?>
            <?php if($i === 1 || $i === $totalPages || ($i >= $page - 1 && $i <= $page + 1)): ?>
                <button type="button" data-page="<?= $i ?>" 
                   class="txn-page-btn w-10 h-10 rounded-xl border flex items-center justify-center text-sm font-bold transition <?= $i === $page ? 'bg-[#EC1760] text-white border-[#EC1760] shadow-lg shadow-[#EC1760]/20' : 'hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5' ?>">
                    <?= $i ?>
                </button>
            <?php elseif($i === $page - 2 || $i === $page + 2): ?>
                <span class="w-10 text-center text-slate-400">...</span>
            <?php endif; ?>
        <?php endfor; ?>

        <button type="button" data-page="<?= $nextPage ?>" 
           class="txn-page-btn w-10 h-10 rounded-xl border flex items-center justify-center transition <?= $page >= $totalPages ? 'opacity-30 pointer-events-none' : 'hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5' ?>">
            <span class="material-symbols-outlined text-xl">chevron_right</span>
        </button>
    </div>
</div>
<?php endif; ?>
</div><!-- end #txnPaginationWrap -->

<!-- ORDER DETAILS MODAL -->
<div id="orderDetailsModal" class="fixed inset-0 z-[180] hidden items-center justify-center bg-black/60 backdrop-blur-sm px-4 py-6">
    <div class="w-full max-w-2xl bg-white rounded-3xl shadow-2xl flex flex-col max-h-[92vh] overflow-hidden">
        <!-- Header -->
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-[#EC1760]/10 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[#EC1760] text-xl">receipt_long</span>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Order Details</h3>
                    <p class="text-xs text-slate-500 font-medium" id="modalSaleCode"></p>
                </div>
            </div>
            <button type="button" onclick="closeDetailsModal()" class="w-9 h-9 rounded-full bg-slate-100 hover:bg-red-50 hover:text-red-500 flex items-center justify-center transition text-slate-500">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>
        <!-- Scrollable Content -->
        <div class="flex-1 overflow-y-auto p-6" id="orderDetailsContent">
            <div class="flex flex-col items-center justify-center py-16 gap-3">
                <div class="w-10 h-10 border-4 border-[#EC1760] border-t-transparent rounded-full animate-spin"></div>
                <p class="text-xs font-semibold text-slate-500">Loading order details...</p>
            </div>
        </div>
    </div>
</div>

<?php render_product_modal(); ?>
</div>
</main>

<script>
// ================================================================
// GLOBAL TOAST NOTIFICATION (accessible from all scopes)
// ================================================================
window.showToast = function(msg, type) {
    const colors = { success: 'bg-emerald-600', error: 'bg-red-600', info: 'bg-slate-700' };
    const t = document.createElement('div');
    t.className = 'fixed bottom-5 right-5 z-[300] px-5 py-3 rounded-2xl text-white text-sm font-semibold shadow-xl flex items-center gap-2 ' + (colors[type] || colors.info) + ' transition-all duration-300 translate-y-4 opacity-0';
    const icon = type === 'success' ? 'check_circle' : (type === 'error' ? 'error' : 'info');
    t.innerHTML = '<span class="material-symbols-outlined text-base">' + icon + '</span>' + msg;
    document.body.appendChild(t);
    requestAnimationFrame(() => t.classList.remove('translate-y-4', 'opacity-0'));
    setTimeout(() => {
        t.classList.add('translate-y-4', 'opacity-0');
        setTimeout(() => t.remove(), 300);
    }, 3500);
};

window.toggleItemActionMenu = function(event, txId, saleCode, status, custExchangeCount, custDamageCount, replStatus) {
    event.stopPropagation();
    
    currentActionId = txId;
    currentActionSaleCode = saleCode;
    currentActionStatus = status;

    const cExchange = parseInt(custExchangeCount || '0', 10);
    const cDamage = parseInt(custDamageCount || '0', 10);
    const hasOnlineRequests = (cExchange > 0 || cDamage > 0);
    const rStatus = replStatus || '';

    // Update menu visibility/text
    const refundText = document.getElementById('menuRefundText');
    const verifyBtn = document.getElementById('menuVerify');
    const rejectBtn = document.getElementById('menuReject');
    const refundBtn = document.getElementById('menuRefund');
    const replaceBtn = document.getElementById('menuReplace');
    const replaceDamageBtn = document.getElementById('menuReplaceDamage');
    const custExchangeBtn = document.getElementById('menuCustExchange');
    const custDamageBtn = document.getElementById('menuCustDamage');
    const markReplDoneBtn = document.getElementById('menuMarkReplacementDone');

    // Manage Exchange / Damage Request buttons
    if (custExchangeBtn) {
        cExchange > 0 ? custExchangeBtn.classList.remove('hidden') : custExchangeBtn.classList.add('hidden');
    }
    if (custDamageBtn) {
        cDamage > 0 ? custDamageBtn.classList.remove('hidden') : custDamageBtn.classList.add('hidden');
    }

    // Mark Replacement Completed
    if (markReplDoneBtn) {
        const hasActive = rStatus && rStatus !== 'Replacement Completed';
        const hasRequestPending = hasOnlineRequests && rStatus !== 'Replacement Completed';
        if ((hasActive || hasRequestPending) && status === 'Verified') {
            markReplDoneBtn.classList.remove('hidden');
        } else {
            markReplDoneBtn.classList.add('hidden');
        }
    }

    if (status === 'Verified' || status === 'Refunded' || status === 'Refund Requested') {
        if (verifyBtn) verifyBtn.classList.add('hidden');
        if (rejectBtn) rejectBtn.classList.add('hidden');
        if (refundBtn) refundBtn.classList.remove('hidden');
        if (refundText) refundText.textContent = 'Issue Refund';
        // Record Replacement only for walk-in (no online requests)
        if (!hasOnlineRequests) {
            if (replaceBtn) replaceBtn.classList.remove('hidden');
            if (replaceDamageBtn) replaceDamageBtn.classList.remove('hidden');
        } else {
            if (replaceBtn) replaceBtn.classList.add('hidden');
            if (replaceDamageBtn) replaceDamageBtn.classList.add('hidden');
        }
    } else {
        if (verifyBtn) verifyBtn.classList.remove('hidden');
        if (rejectBtn) rejectBtn.classList.remove('hidden');
        if (refundBtn) refundBtn.classList.remove('hidden');
        if (refundText) refundText.textContent = 'Reject with Refund';
        if (replaceBtn) replaceBtn.classList.add('hidden');
        if (replaceDamageBtn) replaceDamageBtn.classList.add('hidden');
        if (custExchangeBtn) custExchangeBtn.classList.add('hidden');
        if (custDamageBtn) custDamageBtn.classList.add('hidden');
        if (markReplDoneBtn) markReplDoneBtn.classList.add('hidden');
    }

    // Position the menu
    const rect = event.currentTarget.getBoundingClientRect();
    actionMenu.classList.remove('hidden');
    
    if (rect.bottom + 200 > window.innerHeight) {
        actionMenu.style.top = (rect.top - actionMenu.offsetHeight) + 'px';
    } else {
        actionMenu.style.top = rect.bottom + 'px';
    }
    actionMenu.style.left = (rect.right - 200) + 'px';
};

let orderDetailMap = null;

async function viewOrderDetails(saleCode, txId, status) {
    const modal = document.getElementById('orderDetailsModal');
    const content = document.getElementById('orderDetailsContent');
    const codeSpan = document.getElementById('modalSaleCode');

    if (!modal || !content || !codeSpan) return;

    codeSpan.textContent = '#' + saleCode;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';

    content.innerHTML = `
        <div class="flex flex-col items-center justify-center py-16 gap-3">
            <div class="w-10 h-10 border-4 border-[#EC1760] border-t-transparent rounded-full animate-spin"></div>
            <p class="text-xs font-semibold text-slate-500">Loading order & customer details...</p>
        </div>
    `;

    try {
        const response = await fetch(`actions/get_order_details.php?sale_code=${encodeURIComponent(saleCode)}&txn_id=${encodeURIComponent(txId)}`);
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
        const completeAddress = fullAddressParts.length > 0 ? fullAddressParts.join(', ') : (txn.delivery_address || 'Not specified');

        let grandTotal = 0;
        let itemsHtml = '';

        // Compute online request counts from API response for use in item action menu
        const requests = result.requests || [];
        const modalCustExchangeCount = requests.filter(r => r.request_type === 'exchange').length;
        const modalCustDamageCount = requests.filter(r => r.request_type === 'damage').length;
        const modalReplStatus = txn.replacement_status || '';

        items.forEach(item => {
            const total = parseFloat(item.total_amount || 0);
            grandTotal += total;
            const image = item.image_url ? item.image_url : 'assets/images/placeholder.png';

            itemsHtml += `
                <div class="flex items-center gap-4 p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:border-slate-300 transition">
                    <div class="w-16 h-16 rounded-xl overflow-hidden bg-slate-50 border border-slate-100 flex-shrink-0">
                        <img src="${image}" class="w-full h-full object-cover" onerror="this.src='assets/images/placeholder.png'">
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between items-start gap-2">
                            <h4 class="font-bold text-slate-900 truncate">${item.product_name || 'Item'}</h4>
                            <div class="relative">
                                <button onclick="toggleItemActionMenu(event, '${txId}', '${saleCode}', '${status}', '${modalCustExchangeCount}', '${modalCustDamageCount}', '${modalReplStatus}')" class="w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-400" title="Item actions">
                                    <span class="material-symbols-outlined text-lg">more_vert</span>
                                </button>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-1.5 mt-1">
                            ${item.color ? `<span class="px-2 py-0.5 bg-slate-100 text-slate-700 text-[10px] font-bold rounded uppercase">Color: ${item.color}</span>` : ''}
                            ${item.size ? `<span class="px-2 py-0.5 bg-slate-100 text-slate-700 text-[10px] font-bold rounded uppercase">Size: ${item.size}</span>` : ''}
                        </div>
                        <p class="text-xs text-slate-500 mt-1 font-medium">
                            ₱${parseFloat(item.unit_price).toFixed(2)} × ${item.quantity}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="font-black text-slate-900 text-base">₱${total.toFixed(2)}</p>
                    </div>
                </div>
            `;
        });

        // Payment proof rendering
        let proofHtml = '';
        if (txn.proof_path && txn.proof_path.trim() !== '') {
            const proofs = txn.proof_path.split(',').map(p => p.trim()).filter(Boolean);
            proofHtml = `
                <div class="flex flex-wrap gap-2.5">
                    ${proofs.map((p, idx) => `
                        <div class="group relative w-24 h-24 rounded-2xl overflow-hidden border border-slate-200 bg-slate-100 cursor-zoom-in shadow-sm hover:shadow transition" onclick="viewProofModal('${txId}', '${p}', '${txn.reference_no || ''}', '${txn.status || ''}', 'Payment Proof #${idx+1}')">
                            <img src="${p}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300" onerror="this.src='assets/images/placeholder.png'">
                            <div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 flex items-center justify-center text-white transition">
                                <span class="material-symbols-outlined text-xl">zoom_in</span>
                            </div>
                        </div>
                    `).join('')}
                </div>
            `;
        } else {
            proofHtml = `<p class="text-xs text-slate-400 italic">No payment proof uploaded</p>`;
        }

        let html = `
            <div class="space-y-6">
                <!-- TOP SUMMARY CARDS -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- CUSTOMER INFO -->
                    <div class="p-5 rounded-3xl bg-slate-50 border border-slate-200/80">
                        <div class="flex items-center gap-2 mb-3 text-slate-900 font-bold text-sm">
                            <span class="material-symbols-outlined text-primary text-xl">person</span>
                            Customer Information
                        </div>
                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between py-1 border-b border-slate-200/60">
                                <span class="text-slate-500 font-medium">Full Name</span>
                                <span class="font-bold text-slate-900">${txn.full_name || '<span class="italic text-slate-400">Not provided</span>'}</span>
                            </div>
                            <div class="flex justify-between py-1 border-b border-slate-200/60">
                                <span class="text-slate-500 font-medium">Phone Number</span>
                                <span class="font-bold text-slate-900">${txn.phone || '<span class="italic text-slate-400">Not provided</span>'}</span>
                            </div>
                            <div class="flex justify-between py-1">
                                <span class="text-slate-500 font-medium">Shipping Method</span>
                                <span class="inline-flex items-center gap-1 font-bold ${isDelivery ? 'text-indigo-600' : 'text-emerald-600'}">
                                    <span class="material-symbols-outlined text-sm">${isDelivery ? 'local_shipping' : 'storefront'}</span>
                                    ${isDelivery ? 'Delivery' : 'Store Pick-up'}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- PAYMENT & ORDER DETAILS -->
                    <div class="p-5 rounded-3xl bg-slate-50 border border-slate-200/80">
                        <div class="flex items-center gap-2 mb-3 text-slate-900 font-bold text-sm">
                            <span class="material-symbols-outlined text-primary text-xl">payments</span>
                            Payment & Status
                        </div>
                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between py-1 border-b border-slate-200/60">
                                <span class="text-slate-500 font-medium">Payment Method</span>
                                <span class="font-bold text-slate-900">${txn.payment_method || 'GCash'}</span>
                            </div>
                            <div class="flex justify-between py-1 border-b border-slate-200/60">
                                <span class="text-slate-500 font-medium">Reference Number</span>
                                <span class="font-mono font-bold text-primary">${txn.reference_no || '<span class="italic text-slate-400 font-sans">None</span>'}</span>
                            </div>
                            <div class="flex justify-between py-1">
                                <span class="text-slate-500 font-medium">Order Status</span>
                                <span class="font-bold uppercase tracking-wider text-[11px] px-2 py-0.5 rounded-full ${txn.status === 'Verified' ? 'bg-emerald-100 text-emerald-800' : (txn.status === 'Rejected' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800')}">${txn.status || 'Pending'}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- DELIVERY ADDRESS & MAP (HIDDEN FOR PICKUP) -->
                ${isDelivery ? `
                    <div class="p-5 rounded-3xl bg-slate-50 border border-slate-200/80">
                        <div class="flex items-center gap-2 mb-3 text-slate-900 font-bold text-sm">
                            <span class="material-symbols-outlined text-primary text-xl">location_on</span>
                            Complete Delivery Address
                        </div>
                        <p class="text-xs text-slate-700 leading-relaxed font-medium mb-3">
                            ${completeAddress}
                        </p>
                        ${hasCoords ? `
                            <div class="rounded-2xl overflow-hidden border border-slate-200 relative">
                                <div id="orderDetailMapContainer" style="width: 100%; height: 220px; z-index: 10;"></div>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-1.5 flex items-center gap-1">
                                <span class="material-symbols-outlined text-xs">pin_drop</span>
                                Coordinates: ${parseFloat(txn.latitude).toFixed(6)}, ${parseFloat(txn.longitude).toFixed(6)}
                            </p>
                        ` : `
                            <div class="p-3 bg-white rounded-xl border border-dashed border-slate-200 text-center">
                                <p class="text-xs text-slate-400 italic">No pinned map location provided for this delivery.</p>
                            </div>
                        `}
                    </div>
                ` : `
                    <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-100 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center flex-shrink-0">
                            <span class="material-symbols-outlined text-lg">store</span>
                        </div>
                        <div class="text-xs">
                            <p class="font-bold text-emerald-900">In-Store Pick-up Order</p>
                            <p class="text-emerald-700">Delivery address details are hidden because the customer chose store pick-up.</p>
                        </div>
                    </div>
                `}

                <!-- MESSAGE FOR SELLER -->
                <div class="p-5 rounded-3xl bg-slate-50 border border-slate-200/80">
                    <div class="flex items-center gap-2 mb-2 text-slate-900 font-bold text-sm">
                        <span class="material-symbols-outlined text-primary text-xl">chat_bubble</span>
                        Message for Seller
                    </div>
                    ${txn.seller_message && txn.seller_message.trim() !== '' ? `
                        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 text-xs text-slate-700 leading-relaxed font-medium">
                            ${txn.seller_message.replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\n/g, '<br>')}
                        </div>
                    ` : `
                        <p class="text-xs text-slate-400 italic">No special instructions or message provided by the customer.</p>
                    `}
                </div>

                <!-- PAYMENT PROOF -->
                <div class="p-5 rounded-3xl bg-slate-50 border border-slate-200/80">
                    <div class="flex items-center gap-2 mb-3 text-slate-900 font-bold text-sm">
                        <span class="material-symbols-outlined text-primary text-xl">image</span>
                        Payment Proof Attachment
                    </div>
                    ${proofHtml}
                </div>

                <!-- ORDER ITEMS LIST -->
                <div class="p-5 rounded-3xl bg-slate-50 border border-slate-200/80">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2 text-slate-900 font-bold text-sm">
                            <span class="material-symbols-outlined text-primary text-xl">inventory_2</span>
                            Ordered Items (${items.length})
                        </div>
                    </div>
                    <div class="space-y-3">
                        ${itemsHtml}
                    </div>

                    <!-- TOTAL & INVOICE ACTION -->
                    <div class="mt-4 pt-4 border-t border-dashed border-slate-300 flex flex-wrap justify-between items-center gap-3 px-1">
                        <div>
                            <span class="text-xs font-bold text-slate-500 uppercase block tracking-wider">Total Order Amount</span>
                            <span class="text-2xl font-black text-primary">₱${parseFloat(txn.amount || grandTotal).toFixed(2)}</span>
                        </div>
                        <a href="receipt.php?sale_code=${encodeURIComponent(saleCode)}" target="_blank" class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                            <span class="material-symbols-outlined text-sm">receipt_long</span>
                            View / Print Sales Invoice
                        </a>
                    </div>
                </div>
            </div>
        `;

        // Append modification logs if available
        if (result.history && result.history.length > 0) {
            html += `
                <div class="mt-6 p-5 rounded-3xl bg-amber-50/50 border border-amber-200/60">
                    <h4 class="text-sm font-bold text-amber-950 mb-3 flex items-center gap-2">
                        <span class="material-symbols-outlined text-amber-600">history</span>
                        Modification History / Change Logs
                    </h4>
                    <div class="space-y-2.5">
                        ${result.history.map(log => `
                            <div class="p-3 rounded-2xl bg-white border border-amber-100 flex gap-3 text-xs">
                                <span class="material-symbols-outlined text-amber-600 text-lg flex-shrink-0">${log.icon || 'history'}</span>
                                <div class="flex-1 min-w-0">
                                    <div class="flex justify-between items-center">
                                        <p class="font-bold text-amber-950">${log.title}</p>
                                        <span class="text-[10px] text-amber-700 font-mono">${new Date(log.created_at).toLocaleString()}</span>
                                    </div>
                                    <p class="text-slate-600 mt-0.5 leading-relaxed">${log.details}</p>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
        }

        content.innerHTML = html;

        // Initialize Leaflet map if delivery & coords available
        if (isDelivery && hasCoords && window.L) {
            setTimeout(() => {
                const mapContainer = document.getElementById('orderDetailMapContainer');
                if (!mapContainer) return;

                if (orderDetailMap) {
                    try { orderDetailMap.remove(); } catch(e) {}
                    orderDetailMap = null;
                }

                const lat = parseFloat(txn.latitude);
                const lng = parseFloat(txn.longitude);
                orderDetailMap = L.map('orderDetailMapContainer', {
                    center: [lat, lng],
                    zoom: 15,
                    zoomControl: true,
                    attributionControl: false
                });

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19
                }).addTo(orderDetailMap);

                const marker = L.marker([lat, lng]).addTo(orderDetailMap);
                marker.bindPopup(`<strong>${txn.full_name || 'Delivery Point'}</strong><br>${completeAddress}`).openPopup();
                orderDetailMap.invalidateSize();
            }, 250);
        }

    } catch (e) {
        content.innerHTML = `<div class="p-8 text-center text-red-500 font-semibold">Failed to load order details: ${e.message}</div>`;
    }
}

function closeDetailsModal() {
    const modal = document.getElementById('orderDetailsModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
    if (orderDetailMap) {
        try { orderDetailMap.remove(); } catch(e) {}
        orderDetailMap = null;
    }
}

function openRejectModal(id, saleCode) {
    closeActionMenu();
    document.getElementById('rejectTxId').value = id;
    document.getElementById('rejectSaleCode').textContent = saleCode;
    const modal = document.getElementById('rejectModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeRejectModal() {
    const modal = document.getElementById('rejectModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function openRefundModal(id, saleCode) {
    closeActionMenu();
    document.getElementById('refundTxId').value = id;
    document.getElementById('refundSaleCode').textContent = saleCode;
    
    // Clear reply box
    const reasonArea = document.querySelector('#refundModal textarea[name="reason"]');
    if (reasonArea) reasonArea.value = '';
    
    const container = document.getElementById('refundProofPreviewContainer');
    const label = document.getElementById('refundProofLabel');
    if (container) {
        container.innerHTML = '';
        container.classList.add('hidden');
    }
    if (label) {
        label.classList.remove('hidden');
    }

    // Dynamic stock restoration guidance based on order status
    const restoreStockBox = document.getElementById('restoreStockCheckbox');
    const restoreStockHint = document.getElementById('restoreStockHint');
    if (restoreStockBox) {
        if (currentActionStatus === 'Pending') {
            // Pending orders have not had their stock deducted yet
            restoreStockBox.checked = false;
            if (restoreStockHint) {
                restoreStockHint.innerHTML = 'Note: This order is still <strong>Pending Verification</strong> (its stock was not deducted). Refunding will cancel the order without altering inventory.';
            }
        } else {
            // Verified or completed orders had stock deducted, so default to checked for standard returns
            restoreStockBox.checked = true;
            if (restoreStockHint) {
                restoreStockHint.innerHTML = 'Check this if the item was returned undamaged so stock can be added back to inventory. Leave unchecked for damaged items.';
            }
        }
    }
    
    const modal = document.getElementById('refundModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeRefundModal() {
    const modal = document.getElementById('refundModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

// Handle refund file selection — show image preview inside the dropzone
document.addEventListener('change', (e) => {
    if (e.target.id === 'refund_receipt_input') {
        const file = e.target.files[0];
        const label = document.getElementById('refund_file_name');
        const dropzone = e.target.closest('.relative.group')?.querySelector('div');

        if (!file) {
            if (label) label.textContent = 'Click or drag refund proof image';
            return;
        }

        if (label) label.textContent = file.name;

        // Show image preview if it's an image
        if (file.type.startsWith('image/') && dropzone) {
            const reader = new FileReader();
            reader.onload = (ev) => {
                dropzone.innerHTML = `
                    <img src="${ev.target.result}" alt="Preview" class="max-h-48 mx-auto rounded-xl object-contain shadow">
                    <p class="text-xs text-slate-500 mt-2 font-medium">${file.name}</p>
                    <p class="text-xs text-amber-500 mt-1">Click to change</p>
                `;
            };
            reader.readAsDataURL(file);
        }
    }
});

// Close orderDetailsModal on backdrop click or Escape key
document.addEventListener('DOMContentLoaded', () => {
    const odModal = document.getElementById('orderDetailsModal');
    if (odModal) {
        odModal.addEventListener('click', (e) => {
            if (e.target === odModal) closeDetailsModal();
        });
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const receiptModal = document.getElementById('dynamicReceiptModal');
            if (receiptModal) {
                // If Sales Invoice modal is open on top, close only the invoice modal
                if (typeof closeReceiptModal === 'function') {
                    closeReceiptModal();
                } else {
                    receiptModal.remove();
                }
                return;
            }
            if (odModal && odModal.classList.contains('flex')) {
                closeDetailsModal();
            }
        }
    });
});

let currentActionId = null;
let currentActionSaleCode = null;
let currentActionStatus = null;
let currentActionRefundRef = null;
let currentActionRefundReason = null;

let activeMenuBtn = null;
const actionMenu = document.createElement('div');
actionMenu.id = 'actionDropdown';
actionMenu.className = 'fixed z-[200] hidden bg-white rounded-2xl shadow-2xl border border-slate-100 py-1.5 min-w-[200px] overflow-hidden';
actionMenu.innerHTML = `
    <button onclick="handleMenuAction('view_details')" id="menuViewDetails" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition border-b border-slate-100">
        <span class="material-symbols-outlined text-base text-[#EC1760]">list_alt</span>
        View Order Details
    </button>
    <button onclick="handleMenuAction('view_invoice')" id="menuViewInvoice" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition border-b border-slate-100">
        <span class="material-symbols-outlined text-base text-[#EC1760]">receipt_long</span>
        View Sales Invoice
    </button>
    <button onclick="handleMenuAction('verify')" id="menuVerify" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-semibold text-emerald-700 hover:bg-emerald-50 transition">
        <span class="material-symbols-outlined text-base">check_circle</span>
        Verify Payment
    </button>
    <button onclick="handleMenuAction('reject')" id="menuReject" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-semibold text-red-600 hover:bg-red-50 transition">
        <span class="material-symbols-outlined text-base">cancel</span>
        Reject Payment
    </button>
    <button onclick="handleMenuAction('refund')" id="menuRefund" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-semibold text-amber-600 hover:bg-amber-50 transition">
        <span class="material-symbols-outlined text-base" id="menuRefundIcon" style="color: #f59e0b;">currency_exchange</span>
        <span id="menuRefundText">Issue Refund</span>
    </button>
    <button onclick="handleMenuAction('cust_exchange')" id="menuCustExchange" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-50 transition border-t border-slate-100">
        <span class="material-symbols-outlined text-base text-blue-600">sync</span>
        Manage Exchange Request
    </button>
    <button onclick="handleMenuAction('cust_damage')" id="menuCustDamage" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-semibold text-rose-700 hover:bg-rose-50 transition">
        <span class="material-symbols-outlined text-base text-rose-600">report_problem</span>
        Manage Damage Request
    </button>
    <button onclick="handleMenuAction('replace')" id="menuReplace" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-semibold text-blue-600 hover:bg-blue-50 transition border-t border-slate-100">
        <span class="material-symbols-outlined text-base" style="color: #2563eb;">sync</span>
        Record Replacement (Size/Color)
    </button>
    <button onclick="handleMenuAction('replace_damage')" id="menuReplaceDamage" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-semibold text-red-600 hover:bg-red-50 transition">
        <span class="material-symbols-outlined text-base" style="color: #dc2626;">assignment_late</span>
        Record Replacement (Damaged)
    </button>
    <button onclick="handleMenuAction('mark_replacement_done')" id="menuMarkReplacementDone" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-semibold text-emerald-700 hover:bg-emerald-50 transition border-t border-slate-100">
        <span class="material-symbols-outlined text-base text-emerald-600">task_alt</span>
        Mark Replacement Completed
    </button>
`;
document.body.appendChild(actionMenu);

function closeActionMenu() {
    actionMenu.classList.add('hidden');
    activeMenuBtn = null;
}

window.handleMenuAction = function(type) {
    if (!currentActionId) return;
    
    const id = currentActionId;
    const saleCode = currentActionSaleCode;
    const status = currentActionStatus;
    const refundReason = currentActionRefundReason;

    closeActionMenu();

    if (type === 'view_details') {
        viewOrderDetails(saleCode, id, status);
        return;
    }

    if (type === 'view_invoice') {
        if (typeof openReceiptModal === 'function') {
            openReceiptModal('receipt.php?sale_code=' + encodeURIComponent(saleCode) + '&modal=1', 'Sales Invoice');
        } else {
            window.open('receipt.php?sale_code=' + encodeURIComponent(saleCode), '_blank');
        }
        return;
    }

    if (type === 'verify') {
        showConfirmModal(
            'Verify Payment?',
            'Are you sure you want to verify this transaction? This will update the status and notify the customer.',
            () => {
                fetch('actions/verify_transaction.php?id=' + encodeURIComponent(id), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(r => r.json())
                .then(data => {
                    if (typeof window.closeConfirmModal === 'function') {
                        window.closeConfirmModal();
                    }
                    if (data.success) {
                        const t = document.createElement('div');
                        t.className = 'fixed bottom-5 right-5 z-[300] px-5 py-3 rounded-2xl text-white text-sm font-semibold shadow-xl flex items-center gap-2 bg-emerald-600 transition-all duration-300 translate-y-4 opacity-0';
                        t.innerHTML = '<span class="material-symbols-outlined text-base">check_circle</span>' + (data.message || 'Payment verified successfully!');
                        document.body.appendChild(t);
                        requestAnimationFrame(() => t.classList.remove('translate-y-4', 'opacity-0'));
                        setTimeout(() => {
                            t.classList.add('translate-y-4', 'opacity-0');
                            setTimeout(() => t.remove(), 300);
                        }, 3500);

                        if (typeof window._txnRefresh === 'function') {
                            window._txnRefresh();
                        } else {
                            window.location.reload();
                        }
                    } else {
                        alert('Error: ' + (data.message || 'Verification failed.'));
                    }
                })
                .catch(err => {
                    if (typeof window.closeConfirmModal === 'function') {
                        window.closeConfirmModal();
                    }
                    alert('Verification request failed. Please check your connection and try again.');
                });
            }
        );
    } else if (type === 'reject') {
        openRejectModal(id, saleCode);
    } else if (type === 'refund') {
        openRefundModal(id, saleCode);
    } else if (type === 'replace') {
        openSmartReplaceModal(id, saleCode);
    } else if (type === 'replace_damage') {
        openReplaceDamageModal(id, saleCode);
    } else if (type === 'cust_exchange') {
        openCustomerRequestReviewModal(id, saleCode, 'exchange');
    } else if (type === 'cust_damage') {
        openCustomerRequestReviewModal(id, saleCode, 'damage');
    } else if (type === 'mark_replacement_done') {
        showConfirmModal(
            'Mark Replacement Completed?',
            `Confirm that the physical in-store replacement/exchange for Order #${saleCode} has been finished? This will update the status to "Replacement Completed" while keeping payment verified.`,
            () => {
                fetch('actions/mark_replacement_completed.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: 'id=' + encodeURIComponent(id)
                })
                .then(r => r.json())
                .then(data => {
                    if (typeof window.closeConfirmModal === 'function') {
                        window.closeConfirmModal();
                    }
                    if (data.success) {
                        const t = document.createElement('div');
                        t.className = 'fixed bottom-5 right-5 z-[300] px-5 py-3 rounded-2xl text-white text-sm font-semibold shadow-xl flex items-center gap-2 bg-emerald-600 transition-all duration-300 translate-y-4 opacity-0';
                        t.innerHTML = '<span class="material-symbols-outlined text-base">task_alt</span>' + (data.message || 'Replacement completed successfully!');
                        document.body.appendChild(t);
                        requestAnimationFrame(() => t.classList.remove('translate-y-4', 'opacity-0'));
                        setTimeout(() => {
                            t.classList.add('translate-y-4', 'opacity-0');
                            setTimeout(() => t.remove(), 300);
                        }, 3500);

                        if (typeof window._txnRefresh === 'function') {
                            window._txnRefresh();
                        } else {
                            window.location.reload();
                        }
                    } else {
                        alert('Error: ' + (data.message || 'Operation failed.'));
                    }
                })
                .catch(err => {
                    if (typeof window.closeConfirmModal === 'function') {
                        window.closeConfirmModal();
                    }
                    alert('Request failed. Please check your connection.');
                });
            }
        );
    }
};

window.bindActionMenuBtns = function() {
    document.querySelectorAll('.action-menu-btn').forEach(btn => {
        if (btn._hasMenuListener) return;
        btn._hasMenuListener = true;
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            
            currentActionId = this.dataset.id;
            currentActionSaleCode = this.dataset.salecode;
            currentActionStatus = this.dataset.status;
            currentActionRefundRef = this.dataset.refundref;
            currentActionRefundReason = this.dataset.refundreason;
            const custExchangeCount = parseInt(this.dataset.custExchange || '0', 10);
            const custDamageCount = parseInt(this.dataset.custDamage || '0', 10);
            const hasOnlineRequests = (custExchangeCount > 0 || custDamageCount > 0);

            if (activeMenuBtn === this) {
                closeActionMenu();
                return;
            }
            activeMenuBtn = this;

            // Update menu text based on status
            const refundText = document.getElementById('menuRefundText');
            const verifyBtn = document.getElementById('menuVerify');
            const rejectBtn = document.getElementById('menuReject');
            const refundBtn = document.getElementById('menuRefund');
            const replaceBtn = document.getElementById('menuReplace');
            const replaceDamageBtn = document.getElementById('menuReplaceDamage');
            const custExchangeBtn = document.getElementById('menuCustExchange');
            const custDamageBtn = document.getElementById('menuCustDamage');

            const replStatus = this.dataset.replStatus || '';
            const replType = this.dataset.replType || '';
            const markReplDoneBtn = document.getElementById('menuMarkReplacementDone');

            // --- Manage Exchange / Damage Request (online requests only) ---
            // Show "Manage Exchange Request" only when customer submitted an exchange request
            if (custExchangeBtn) {
                if (custExchangeCount > 0) {
                    custExchangeBtn.classList.remove('hidden');
                } else {
                    custExchangeBtn.classList.add('hidden');
                }
            }
            // Show "Manage Damage Request" only when customer submitted a damage report
            if (custDamageBtn) {
                if (custDamageCount > 0) {
                    custDamageBtn.classList.remove('hidden');
                } else {
                    custDamageBtn.classList.add('hidden');
                }
            }

            // --- Record Replacement (walk-in / no online request) ---
            // Hide direct Record Replacement buttons when an online request already exists
            // to prevent duplicate/redundant actions
            if (hasOnlineRequests) {
                if (replaceBtn) replaceBtn.classList.add('hidden');
                if (replaceDamageBtn) replaceDamageBtn.classList.add('hidden');
            }

            // --- Mark Replacement Completed ---
            // Show when a replacement is active (any status) and not yet completed
            if (markReplDoneBtn) {
                const hasActiveReplacement = replStatus && replStatus !== 'Replacement Completed';
                const hasRequestAwaitingCompletion = hasOnlineRequests && replStatus !== 'Replacement Completed';
                if ((hasActiveReplacement || hasRequestAwaitingCompletion) && currentActionStatus === 'Verified') {
                    markReplDoneBtn.classList.remove('hidden');
                } else {
                    markReplDoneBtn.classList.add('hidden');
                }
            }

            if (currentActionStatus === 'Rejected') {
                verifyBtn.classList.add('hidden');
                rejectBtn.classList.add('hidden');
                refundBtn.classList.add('hidden');
                if (replaceBtn) replaceBtn.classList.add('hidden');
                if (replaceDamageBtn) replaceDamageBtn.classList.add('hidden');
                if (custExchangeBtn) custExchangeBtn.classList.add('hidden');
                if (custDamageBtn) custDamageBtn.classList.add('hidden');
                if (markReplDoneBtn) markReplDoneBtn.classList.add('hidden');
            } else if (currentActionStatus === 'Verified' || currentActionStatus === 'Refund Requested' || currentActionStatus === 'Refunded') {
                verifyBtn.classList.add('hidden');
                rejectBtn.classList.add('hidden');
                refundBtn.classList.remove('hidden');
                refundText.textContent = 'Issue Refund';

                // Only show Record Replacement buttons for walk-in (no online requests)
                if (!hasOnlineRequests) {
                    if (replaceBtn) replaceBtn.classList.remove('hidden');
                    if (replaceDamageBtn) replaceDamageBtn.classList.remove('hidden');
                }
            } else {
                // Pending / unverified orders: no replacement actions
                refundText.textContent = 'Reject with Refund';
                verifyBtn.classList.remove('hidden');
                rejectBtn.classList.remove('hidden');
                refundBtn.classList.remove('hidden');
                if (replaceBtn) replaceBtn.classList.add('hidden');
                if (replaceDamageBtn) replaceDamageBtn.classList.add('hidden');
                if (custExchangeBtn) custExchangeBtn.classList.add('hidden');
                if (custDamageBtn) custDamageBtn.classList.add('hidden');
                if (markReplDoneBtn) markReplDoneBtn.classList.add('hidden');
            }

            // Position the menu
            const rect = this.getBoundingClientRect();
            actionMenu.classList.remove('hidden');
            
            // Vertical positioning
            if (rect.bottom + 200 > window.innerHeight) {
                actionMenu.style.top = (rect.top - actionMenu.offsetHeight) + 'px';
            } else {
                actionMenu.style.top = rect.bottom + 'px';
            }
            actionMenu.style.left = (rect.right - 200) + 'px';
        });
    });
};
window.bindActionMenuBtns();

document.addEventListener('click', function(e) {
    if (!actionMenu.contains(e.target)) {
        closeActionMenu();
    }
});

document.addEventListener('scroll', closeActionMenu, true);

// Highlight system
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const highlightId = urlParams.get('highlight');
    if (highlightId) {
        const row = document.getElementById('order-' + highlightId);
        if (row) {
            row.scrollIntoView({ behavior: 'smooth', block: 'center' });
            row.classList.add('bg-primary/10');
            setTimeout(() => {
                row.classList.remove('bg-primary/10');
            }, 3000);
        }
    }
});

window.openReplaceDamageModal = function(id, saleCode) {
    const modal = document.getElementById('replaceDamageModal');
    const container = document.getElementById('damageItemsContainer');
    const txIdInput = document.getElementById('damageTxId');
    const saleCodeDisplay = document.getElementById('damageSaleCodeDisplay');

    txIdInput.value = id;
    saleCodeDisplay.textContent = saleCode;
    container.innerHTML = '<div class="p-8 text-center text-secondary">Loading items...</div>';
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');

    // Fetch all available threads for replacement selection
    Promise.all([
        fetch('actions/get_transaction_items.php?sale_code=' + encodeURIComponent(saleCode)).then(res => res.json()),
        fetch('actions/get_all_threads.php').then(res => res.json())
    ]).then(([itemData, threadData]) => {
        if (itemData.success && itemData.items.length > 0) {
            const threads = threadData.success ? threadData.products : [];
            
            container.innerHTML = itemData.items.map(item => {
                const oldPrice = parseFloat(item.unit_price || 0);
                const threadOptions = threads.map(t => {
                    const tPrice = parseFloat(t.price || 0);
                    const isSamePrice = Math.abs(tPrice - oldPrice) < 0.001;
                    const isDiffPrice = !isSamePrice;
                    const label = `${t.name} ${t.color ? `(${t.color})` : ''} ${t.size ? `(${t.size})` : ''} - Stock: ${t.stock_quantity} (₱${tPrice.toFixed(2)})` + (isDiffPrice ? ' — Different Price (Not Allowed)' : '');
                    // Default to the same item if possible and same price
                    const selected = (t.name === item.name && t.color === item.color && t.size === item.size && isSamePrice) ? 'selected' : '';
                    return `<option value="${t.id}" data-price="${t.price}" ${selected} ${isDiffPrice ? 'disabled class="text-slate-400"' : ''}>${label}</option>`;
                }).join('');

                return `
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-3">
                        <input type="hidden" name="sale_item_id_${item.product_id}" value="${item.sale_item_id || ''}">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-bold text-slate-800">${item.name}</p>
                                <div class="flex gap-1.5 mt-0.5 mb-1">
                                    ${item.color ? `<span class="text-[9px] bg-slate-200 px-1.5 py-0.5 rounded font-bold">${item.color}</span>` : ''}
                                    ${item.size ? `<span class="text-[9px] bg-slate-200 px-1.5 py-0.5 rounded font-bold">${item.size}</span>` : ''}
                                </div>
                                <p class="text-[10px] text-slate-400 uppercase tracking-widest">Ordered: ${item.quantity} Units</p>
                            </div>
                            <input type="checkbox" name="damaged_products[]" value="${item.product_id}" data-price="${item.unit_price}" data-name="${item.name}" class="w-5 h-5 rounded-md border-slate-300 text-red-600 focus:ring-red-500">
                        </div>
                        <div class="grid grid-cols-1 gap-3">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[10px] font-bold text-slate-400 uppercase mb-1 block">Qty Damaged</label>
                                    <input type="number" name="qty_${item.product_id}" id="damage_qty_${item.product_id}" min="1" max="${item.quantity}" value="1" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm outline-none focus:border-red-500">
                                </div>
                                <div>
                                    <label class="text-[10px] font-bold text-slate-400 uppercase mb-1 block">Damage Reason</label>
                                    <input type="text" name="reason_${item.product_id}" placeholder="e.g. Broken zipper" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm outline-none focus:border-red-500">
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="text-[10px] font-bold text-slate-400 uppercase">Replacement Item (Exchange For)</label>
                                    <div id="damage_diff_${item.product_id}" class="text-[10px]"></div>
                                </div>
                                <select name="replacement_${item.product_id}" id="damage_repl_${item.product_id}" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm outline-none focus:border-red-500">
                                    <option value="">-- Select Replacement --</option>
                                    ${threadOptions}
                                </select>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            // Attach dynamic price difference listeners for damage modal
            itemData.items.forEach(item => {
                const replSelect = document.getElementById(`damage_repl_${item.product_id}`);
                const qtyInput = document.getElementById(`damage_qty_${item.product_id}`);
                const diffDisplay = document.getElementById(`damage_diff_${item.product_id}`);
                const updateDamageDiff = () => {
                    if (!replSelect || !qtyInput || !diffDisplay) return;
                    const opt = replSelect.options[replSelect.selectedIndex];
                    if (!opt || !opt.value) {
                        diffDisplay.innerHTML = '';
                        return;
                    }
                    const newPrice = parseFloat(opt.dataset.price || 0);
                    const oldPrice = parseFloat(item.unit_price || 0);
                    const diff = newPrice - oldPrice;
                    if (Math.abs(diff) < 0.001) {
                        diffDisplay.innerHTML = `<span class="text-emerald-600 font-bold">Same-price replacement (₱0.00)</span>`;
                    } else {
                        diffDisplay.innerHTML = `<span class="text-red-500 font-bold text-[9px] uppercase">Policy: Same-price replacement only</span>`;
                    }
                };
                if (replSelect) replSelect.addEventListener('change', updateDamageDiff);
                if (qtyInput) qtyInput.addEventListener('input', updateDamageDiff);
                updateDamageDiff();
            });
        } else {
            container.innerHTML = '<div class="p-8 text-center text-red-500 font-bold">Failed to load items or no items found.</div>';
        }
    }).catch(err => {
        container.innerHTML = '<div class="p-8 text-center text-red-500 font-bold">Error loading data.</div>';
    });
};

window.closeReplaceDamageModal = function() {
    const modal = document.getElementById('replaceDamageModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
};

window.openSmartReplaceModal = function(id, saleCode) {
    const modal = document.getElementById('smartReplaceModal');
    const container = document.getElementById('smartReplaceItemsContainer');
    const txIdInput = document.getElementById('smartReplaceTxId');
    const saleCodeDisplay = document.getElementById('smartReplaceSaleCodeDisplay');

    txIdInput.value = id;
    saleCodeDisplay.textContent = saleCode;
    container.innerHTML = '<div class="p-8 text-center text-secondary">Loading items...</div>';
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');

    fetch('actions/get_transaction_items.php?sale_code=' + encodeURIComponent(saleCode))
        .then(res => res.json())
        .then(data => {
            if (data.success && data.items.length > 0) {
                container.innerHTML = '';
                data.items.forEach(item => {
                    const itemDiv = document.createElement('div');
                    itemDiv.className = 'p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-4';
                    itemDiv.innerHTML = `
                        <input type="hidden" name="sale_item_id_${item.product_id}" value="${item.sale_item_id || ''}">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-bold text-slate-800">${item.name}</p>
                                <div class="flex gap-1.5 mt-0.5 mb-1">
                                    ${item.color ? `<span class="text-[9px] bg-slate-200 px-1.5 py-0.5 rounded font-bold">${item.color}</span>` : ''}
                                    ${item.size ? `<span class="text-[9px] bg-slate-200 px-1.5 py-0.5 rounded font-bold">${item.size}</span>` : ''}
                                </div>
                                <p class="text-[10px] text-slate-400 uppercase tracking-widest">Ordered: ${item.quantity} Units &middot; &#8369;${parseFloat(item.unit_price || 0).toFixed(2)} each</p>
                            </div>
                            <label class="flex items-center gap-2 text-xs font-bold text-blue-600">
                                <input type="checkbox" name="replaced_items[]" value="${item.product_id}" data-unit-price="${item.unit_price || 0}" class="w-4 h-4 rounded border-slate-300 text-blue-600 smart-replace-cb">
                                Replace
                            </label>
                        </div>
                        <div class="grid grid-cols-1 gap-3">
                            <div>
                                <label class="text-[10px] font-bold text-slate-400 uppercase mb-1 block">Exchange for New Variant:</label>
                                <select name="new_variant_${item.product_id}" id="variants_for_${item.product_id}" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm outline-none focus:border-blue-500">
                                    <option value="">Loading variants...</option>
                                </select>
                            </div>
                            <div class="flex items-end gap-3">
                                <div class="flex-1">
                                    <label class="text-[10px] font-bold text-slate-400 uppercase mb-1 block">Qty to Swap</label>
                                    <input type="number" name="qty_${item.product_id}" id="smart_qty_${item.product_id}" min="1" max="${item.quantity}" value="1" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm outline-none focus:border-blue-500">
                                </div>
                                <div class="pb-2">
                                    <div id="price_diff_${item.product_id}" class="text-[10px]"></div>
                                </div>
                            </div>
                        </div>
                    `;
                    container.appendChild(itemDiv);

                    // Hook checkbox to update UI
                    const cb = itemDiv.querySelector('.smart-replace-cb');


                    // Load variants for this product
                    fetch(`actions/get_product_variants.php?name=${encodeURIComponent(item.name)}&category=${encodeURIComponent(item.category || '')}`)
                        .then(vRes => vRes.json())
                        .then(vData => {
                            const select = document.getElementById(`variants_for_${item.product_id}`);
                            const diffDisplay = document.getElementById(`price_diff_${item.product_id}`);
                            const qtyInput = document.getElementById(`smart_qty_${item.product_id}`);
                            const oldPrice = parseFloat(item.unit_price || 0);
                            if (vData.success) {
                                // Filter out the current item; disable variants with different prices (same-price exchange only)
                                const eligibleVariants = vData.variants.filter(v => v.id != item.product_id);
                                if (eligibleVariants.length === 0) {
                                    select.innerHTML = '<option value="">No other variants available</option>';
                                } else {
                                    select.innerHTML = '<option value="">-- Select replacement variant --</option>' +
                                        eligibleVariants.map(v => {
                                            const vPrice = parseFloat(v.price || 0);
                                            const isSamePrice = Math.abs(vPrice - oldPrice) < 0.001;
                                            const isDiffPrice = !isSamePrice;
                                            const variantText = (v.color ? v.color + ' ' : '') + (v.size ? v.size + ' ' : '') + `(₱${vPrice.toFixed(2)})` + (isDiffPrice ? ' — Different Price (Not Allowed)' : '');
                                            return `<option value="${v.id}" data-price="${v.price}" ${isDiffPrice ? 'disabled class="text-slate-400"' : ''}>${variantText}</option>`;
                                        }).join('');
                                }

                                const updateSmartDiff = () => {
                                    const selected = select.options[select.selectedIndex];
                                    if (!selected || !selected.value) {
                                        diffDisplay.innerHTML = '';
                                        return;
                                    }
                                    const newPrice = parseFloat(selected.dataset.price || 0);
                                    const diff = newPrice - oldPrice;

                                    if (Math.abs(diff) < 0.001) {
                                        diffDisplay.innerHTML = `<span class="text-emerald-600 font-bold">Same-price exchange (₱0.00)</span>`;
                                    } else {
                                        diffDisplay.innerHTML = `<span class="text-red-500 font-bold text-[9px] uppercase">Policy: Same-price exchange only</span>`;
                                    }
                                };

                                select.onchange = updateSmartDiff;
                                if (qtyInput) qtyInput.oninput = updateSmartDiff;
                                updateSmartDiff();
                            } else {
                                select.innerHTML = '<option value="">Error loading variants</option>';
                            }
                        });
                });
            } else {
                container.innerHTML = '<div class="p-8 text-center text-red-500 font-bold">Failed to load items.</div>';
            }
        });
};

window.closeSmartReplaceModal = function() {
    const modal = document.getElementById('smartReplaceModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
};


window.closeProofModal = function() {
    const modal = document.getElementById('proofModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
    document.body.style.overflow = '';
};

window.viewProofModal = function(id, path, refNo, status, title, reason = '') {
    currentActionId = id;
    const modal = document.getElementById('proofModal');
    const modalTitle = document.getElementById('modalProofTitle');
    const modalRefNo = document.getElementById('modalRefNo');
    const modalImages = document.getElementById('modalProofImages');
    const modalReasonContainer = document.getElementById('modalReasonContainer');
    const modalReasonText = document.getElementById('modalReasonText');
    const verifyBtn = document.getElementById('modalVerifyBtn');
    
    if (!modal) return;

    modalTitle.textContent = title || 'Payment Proof';
    modalRefNo.textContent = refNo || 'N/A';
    
    // Clear and build images
    modalImages.innerHTML = '';
    if (path) {
        const paths = path.split(',');
        paths.forEach(p => {
            const trimmed = p.trim();
            if (trimmed) {
                modalImages.innerHTML += `
                    <div class="rounded-2xl overflow-hidden border border-slate-200 bg-white shadow-sm">
                        <img src="${trimmed}" class="w-full h-auto object-contain cursor-zoom-in" onclick="window.open('${trimmed}', '_blank')">
                    </div>
                `;
            }
        });
    }

    // Handle Reason (for rejections/refunds)
    if (reason && reason.trim()) {
        modalReasonContainer.classList.remove('hidden');
        modalReasonText.textContent = reason;
    } else {
        modalReasonContainer.classList.add('hidden');
    }

    // Handle Verify Button inside modal
    if (status === 'Pending' && (title === 'Payment Proof' || title.startsWith('Payment Proof'))) {
        verifyBtn.classList.remove('hidden');
        verifyBtn.onclick = (e) => {
            if (e) e.preventDefault();
            closeProofModal();
            currentActionId = id;
            if (typeof handleMenuAction === 'function') {
                handleMenuAction('verify');
            }
        };
    } else {
        verifyBtn.classList.add('hidden');
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
};

// --- CUSTOMER REQUEST REVIEW MODAL (EXCHANGE / DAMAGE) ---
window.openCustomerRequestReviewModal = function(id, saleCode, filterType = 'all') {
    const modal = document.getElementById('customerRequestModal');
    const container = document.getElementById('customerRequestContent');
    const title = document.getElementById('customerRequestModalTitle');
    const subtitle = document.getElementById('customerRequestModalSubtitle');

    if (!modal || !container) return;

    if (filterType === 'exchange') {
        title.textContent = 'Size / Color Exchange Requests';
        subtitle.textContent = `Reviewing exchange requests for order #${saleCode}`;
    } else if (filterType === 'damage') {
        title.textContent = 'Damaged Item Replacement Reports';
        subtitle.textContent = `Reviewing damage reports for order #${saleCode}`;
    } else {
        title.textContent = 'Customer Requests & Reports';
        subtitle.textContent = `Order #${saleCode}`;
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';

    container.innerHTML = `
        <div class="flex flex-col items-center justify-center py-16 gap-3">
            <div class="w-10 h-10 border-4 border-primary border-t-transparent rounded-full animate-spin"></div>
            <p class="text-xs font-semibold text-slate-500">Loading customer requests...</p>
        </div>
    `;

    fetch(`actions/get_order_details.php?sale_code=${encodeURIComponent(saleCode)}&txn_id=${encodeURIComponent(id)}`)
        .then(res => res.json())
        .then(result => {
            if (!result.success) {
                container.innerHTML = `<div class="p-8 text-center text-red-500 font-semibold">${result.message || 'Failed to load requests.'}</div>`;
                return;
            }

            const allReqs = result.requests || [];
            const reqs = filterType === 'all' ? allReqs : allReqs.filter(r => r.request_type === filterType);
            const customer = result.transaction || {};

            if (reqs.length === 0) {
                container.innerHTML = `
                    <div class="p-12 text-center">
                        <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-3 text-slate-300">
                            <span class="material-symbols-outlined text-3xl">inbox</span>
                        </div>
                        <h4 class="font-bold text-slate-700">No ${filterType === 'exchange' ? 'exchange requests' : 'damage reports'} found for this order.</h4>
                    </div>
                `;
                return;
            }

            let html = `
                <!-- Customer Quick Bar -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 mb-6 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div>
                        <span class="text-slate-400 font-bold uppercase tracking-wider text-[10px]">Customer:</span>
                        <span class="font-bold text-slate-800 ml-1">${customer.full_name || 'N/A'}</span>
                        <span class="text-slate-400 mx-2">•</span>
                        <span class="text-slate-400 font-bold uppercase tracking-wider text-[10px]">Phone:</span>
                        <span class="font-bold text-slate-800 ml-1">${customer.phone || 'N/A'}</span>
                    </div>
                    <div class="text-[11px] text-amber-700 bg-amber-50 px-3 py-1 rounded-xl border border-amber-200/60 font-semibold flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-sm">storefront</span>
                        Customer must bring item to physical store
                    </div>
                </div>

                <div class="space-y-6">
            `;

            reqs.forEach((r, idx) => {
                const isExchange = (r.request_type === 'exchange');
                let badgeClass = 'bg-amber-100 text-amber-800 border-amber-200';
                if (r.status === 'Approved') badgeClass = 'bg-emerald-100 text-emerald-800 border-emerald-200';
                if (r.status === 'Under Review') badgeClass = 'bg-blue-100 text-blue-800 border-blue-200';
                if (r.status === 'Replacement Completed') badgeClass = 'bg-teal-100 text-teal-800 border-teal-200';
                if (r.status === 'Rejected') badgeClass = 'bg-red-100 text-red-800 border-red-200';

                // Proof photos
                let photosHtml = '';
                if (r.proof_images && r.proof_images.trim()) {
                    const photos = r.proof_images.split(',').map(p => p.trim()).filter(Boolean);
                    photosHtml = `
                        <div class="mt-4 pt-4 border-t border-slate-100">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-2">Attached Proof Photos (${photos.length}):</label>
                            <div class="flex flex-wrap gap-2">
                                ${photos.map(p => `
                                    <div class="relative w-24 h-24 rounded-2xl overflow-hidden border border-slate-200 bg-slate-50 cursor-pointer shadow-sm hover:opacity-90 transition group" onclick="window.open('${p}', '_blank')">
                                        <img src="${p}" class="w-full h-full object-cover">
                                        <div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 flex items-center justify-center text-white text-xs font-bold transition">
                                            <span class="material-symbols-outlined text-base">zoom_in</span>
                                        </div>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    `;
                }

                html += `
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
                            <div class="flex items-center gap-3">
                                <span class="w-9 h-9 rounded-2xl ${isExchange ? 'bg-blue-50 text-blue-600' : 'bg-rose-50 text-rose-600'} flex items-center justify-center font-bold">
                                    <span class="material-symbols-outlined text-lg">${isExchange ? 'sync' : 'report_problem'}</span>
                                </span>
                                <div>
                                    <h4 class="font-bold text-slate-900 text-sm">
                                        ${isExchange ? 'Exchange Request' : 'Damaged Item Report'} #${r.id}
                                    </h4>
                                    <p class="text-[11px] text-slate-400">Submitted on ${r.created_at || 'N/A'}</p>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-bold border ${badgeClass}">
                                ${r.status}
                            </span>
                        </div>

                        <!-- Affected Item info -->
                        <div class="py-4 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                                <label class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Affected Item</label>
                                <p class="font-bold text-slate-900 text-sm">${r.product_name || 'Original Item'}</p>
                                <div class="flex flex-wrap gap-2 mt-1 text-slate-600">
                                    ${r.original_color ? `<span>Color: <strong>${r.original_color}</strong></span>` : ''}
                                    ${r.original_size ? `<span>Size: <strong>${r.original_size}</strong></span>` : ''}
                                    <span>Qty: <strong>${r.quantity || 1}</strong></span>
                                    <span>Unit: <strong>₱${parseFloat(r.original_price || r.unit_price || 0).toFixed(2)}</strong></span>
                                </div>
                            </div>

                            ${isExchange ? `
                                <div class="p-4 rounded-2xl bg-blue-50/50 border border-blue-100">
                                    <label class="text-[10px] font-bold uppercase tracking-wider text-blue-600 block mb-1">Requested Changes</label>
                                    <div class="space-y-1 text-slate-800">
                                        <p>Requested Color: <strong class="text-blue-700">${r.requested_color || 'None specified'}</strong></p>
                                        <p>Requested Size: <strong class="text-blue-700">${r.requested_size || 'None specified'}</strong></p>
                                        <p>Replacement Price: <strong class="text-blue-900">₱${parseFloat(r.replacement_price || 0).toFixed(2)}</strong></p>
                                    </div>
                                </div>
                            ` : `
                                <div class="p-4 rounded-2xl bg-rose-50/50 border border-rose-100">
                                    <label class="text-[10px] font-bold uppercase tracking-wider text-rose-600 block mb-1">Damage Description</label>
                                    <p class="text-slate-800 leading-relaxed">${r.damage_description || 'No description provided'}</p>
                                </div>
                            `}
                        </div>

                        ${isExchange ? (() => {
                            const origP = parseFloat(r.original_price || r.unit_price || 0);
                            const replP = parseFloat(r.replacement_price || 0);
                            const diff = parseFloat(r.price_difference || 0);
                            const isLower = r.is_lower_priced || ((replP - origP) < -0.001);

                            if (isLower) {
                                return `
                                    <div class="p-3.5 mb-3 rounded-2xl bg-rose-50 border border-rose-200 text-xs text-rose-800">
                                        <div class="flex items-center gap-1.5 font-bold mb-1">
                                            <span class="material-symbols-outlined text-sm text-rose-600">block</span>
                                            <span>Shop Policy Violation: Lower-Priced Replacement</span>
                                        </div>
                                        <p class="text-[11px] text-rose-700 leading-relaxed">
                                            Replacement variant (₱${replP.toFixed(2)}) is lower-priced than the purchased item (₱${origP.toFixed(2)}). Under shop policy, exchanges for lower-priced items cannot be approved.
                                        </p>
                                    </div>
                                `;
                            } else if (diff > 0) {
                                const isPaid = (r.payment_status === 'Verified');
                                return `
                                    <div class="p-3.5 mb-3 rounded-2xl bg-amber-50 border border-amber-200 text-xs">
                                        <div class="flex flex-wrap items-center justify-between gap-3">
                                            <div>
                                                <div class="flex items-center gap-1.5 font-bold text-amber-900">
                                                    <span class="material-symbols-outlined text-sm text-amber-600">price_change</span>
                                                    <span>Price Difference: +₱${diff.toFixed(2)} (Top-up Required)</span>
                                                </div>
                                                <p class="text-[11px] text-amber-700 mt-0.5">
                                                    Original: ₱${origP.toFixed(2)} → Replacement: ₱${replP.toFixed(2)} · Balance must be collected separately
                                                </p>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                ${isPaid ? `
                                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-emerald-600 text-white font-bold text-xs shadow-sm">
                                                        <span class="material-symbols-outlined text-xs">verified</span>
                                                        Top-up Paid & Verified ✓
                                                    </span>
                                                ` : `
                                                    <span class="px-2.5 py-1 rounded-full bg-amber-200 text-amber-900 font-bold text-[11px]">
                                                        Outstanding Balance: ₱${diff.toFixed(2)}
                                                    </span>
                                                    <button type="button" onclick="verifyExchangePaymentPrompt(${r.id}, '${saleCode}', ${diff})" class="px-3.5 py-1.5 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold rounded-xl text-xs transition flex items-center gap-1 shadow-md shadow-[#EC1760]/20 hover:scale-[1.02] active:scale-95 cursor-pointer">
                                                        <span class="material-symbols-outlined text-sm">payments</span>
                                                        Verify Payment
                                                    </button>
                                                `}
                                            </div>
                                        </div>
                                    </div>
                                `;
                            } else {
                                return `
                                    <div class="p-3 mb-3 rounded-2xl bg-slate-50 border border-slate-200 text-xs flex items-center justify-between text-slate-700 font-medium">
                                        <div class="flex items-center gap-2">
                                            <span class="material-symbols-outlined text-emerald-600 text-base">check_circle</span>
                                            <span>Even Exchange (₱${origP.toFixed(2)} → ₱${replP.toFixed(2)}) · <strong>₱0.00 difference</strong></span>
                                        </div>
                                        <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">No Additional Payment</span>
                                    </div>
                                `;
                            }
                        })() : ''}

                        ${!isExchange ? (() => {
                            const purchasedQty = parseInt(r.purchased_quantity || r.quantity || 1, 10);
                            const damagedQty = parseInt(r.damaged_quantity || 1, 10);
                            const remainingQty = (r.undamaged_quantity !== undefined) ? parseInt(r.undamaged_quantity, 10) : Math.max(0, purchasedQty - damagedQty);
                            const unitP = parseFloat(r.unit_price || r.original_price || 0);
                            const replVal = parseFloat(r.replacement_value || (unitP * damagedQty));

                            return `
                                <div class="p-4 mb-3 rounded-2xl bg-rose-50/60 border border-rose-200 text-xs">
                                    <div class="flex items-center gap-1.5 font-bold text-rose-900 mb-2">
                                        <span class="material-symbols-outlined text-sm text-rose-600">inventory_2</span>
                                        <span>Damaged Item Quantity Breakdown & Replacement Value</span>
                                    </div>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-3">
                                        <div class="p-2.5 rounded-xl bg-white border border-rose-100">
                                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Purchased Qty</span>
                                            <span class="text-sm font-bold text-slate-800">${purchasedQty}</span>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-red-100/60 border border-red-200">
                                            <span class="text-[10px] uppercase font-bold text-red-600 block">Damaged Qty</span>
                                            <span class="text-sm font-extrabold text-red-700">${damagedQty}</span>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200">
                                            <span class="text-[10px] uppercase font-bold text-emerald-600 block">Remaining Undamaged</span>
                                            <span class="text-sm font-bold text-emerald-800">${remainingQty}</span>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-white border border-rose-100">
                                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Replacement Value</span>
                                            <span class="text-sm font-extrabold text-rose-600">₱${replVal.toFixed(2)}</span>
                                        </div>
                                    </div>
                                    <p class="text-[11px] text-rose-700 leading-relaxed">
                                        <strong class="font-bold">Note:</strong> When approved and completed in-store, only <strong>${damagedQty} unit(s)</strong> will be deducted from inventory and logged into Damaged Items. The remaining <strong>${remainingQty} unit(s)</strong> and original sale/payment remain intact.
                                    </p>
                                </div>
                            `;
                        })() : ''}

                        ${isExchange && r.reason ? `
                            <div class="px-4 py-3 rounded-2xl bg-slate-50 border border-slate-100 text-xs mb-3">
                                <strong class="text-slate-500 font-bold uppercase text-[10px] block mb-0.5">Reason:</strong>
                                <p class="text-slate-800">${r.reason}</p>
                            </div>
                        ` : ''}

                        ${photosHtml}

                        <!-- Admin Review Section -->
                        <div class="mt-5 pt-4 border-t border-slate-100">
                            <form onsubmit="submitCustomerRequestStatus(event, ${r.id}, '${saleCode}', '${filterType}')" class="space-y-3">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="sm:col-span-1">
                                        <label class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block mb-1">Status</label>
                                        <select name="status" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-bold outline-none focus:border-primary">
                                            <option value="Pending" ${r.status === 'Pending' ? 'selected' : ''}>Pending</option>
                                            <option value="Under Review" ${r.status === 'Under Review' ? 'selected' : ''}>Under Review</option>
                                            <option value="Approved" ${r.status === 'Approved' ? 'selected' : ''} ${r.is_lower_priced ? 'disabled class="text-slate-400"' : ''}>Approved ${r.is_lower_priced ? '(Policy Block)' : ''}</option>
                                            <option value="Replacement Completed" ${r.status === 'Replacement Completed' ? 'selected' : ''} ${r.is_lower_priced ? 'disabled class="text-slate-400"' : ''}>Replacement Completed ${r.is_lower_priced ? '(Policy Block)' : ''}</option>
                                            <option value="Rejected" ${r.status === 'Rejected' ? 'selected' : ''}>Rejected</option>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block mb-1">Admin Notes / Instructions</label>
                                        <input type="text" name="admin_notes" value="${r.admin_notes ? r.admin_notes.replace(/"/g, '&quot;') : ''}" placeholder="e.g. Please bring original receipt to branch before Friday..." class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs outline-none focus:border-primary">
                                    </div>
                                </div>
                                <div class="flex justify-end pt-1">
                                    <button type="submit" class="px-5 py-2.5 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold rounded-xl text-xs transition shadow-md shadow-[#EC1760]/20 hover:scale-[1.02] active:scale-95 cursor-pointer">
                                        Update Request Status
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                `;
            });

            html += `</div>`;
            container.innerHTML = html;
        })
        .catch(err => {
            container.innerHTML = `<div class="p-8 text-center text-red-500 font-semibold">Error fetching request data.</div>`;
        });
};

window.closeCustomerRequestModal = function() {
    const modal = document.getElementById('customerRequestModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }
};

window.submitCustomerRequestStatus = function(e, requestId, saleCode, filterType) {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="inline-block animate-spin mr-1">⟳</span> Saving...';

    const formData = new FormData(form);
    formData.append('request_id', requestId);

    fetch('actions/update_customer_request_status.php', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        if (data.success) {
            showToast(data.message || 'Request status updated successfully.', 'success');
            // Refresh modal list
            openCustomerRequestReviewModal(currentActionId, saleCode, filterType);
            if (typeof window._txnRefresh === 'function') {
                window._txnRefresh();
            }
        } else {
            showToast(data.message || 'Failed to update request status.', 'error');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        showToast('Connection error. Please try again.', 'error');
    });
};

window.verifyExchangePaymentPrompt = function(requestId, saleCode, amount) {
    showConfirmModal(
        'Verify In-Store Top-up Payment?',
        `Confirm that the customer has paid the outstanding balance of ₱${parseFloat(amount).toFixed(2)} for Order #${saleCode}? This will record the payment as collected revenue.`,
        () => {
            fetch('actions/verify_exchange_payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: `request_id=${encodeURIComponent(requestId)}&payment_method=Cash`
            })
            .then(res => res.json())
            .then(data => {
                if (typeof window.closeConfirmModal === 'function') window.closeConfirmModal();
                if (data.success) {
                    showToast(data.message || 'Payment verified successfully!', 'success');
                    openCustomerRequestReviewModal(currentActionId, saleCode, 'exchange');
                    if (typeof window._txnRefresh === 'function') window._txnRefresh();
                } else {
                    showToast(data.message || 'Failed to verify payment.', 'error');
                }
            })
            .catch(err => {
                if (typeof window.closeConfirmModal === 'function') window.closeConfirmModal();
                showToast('Connection error. Please try again.', 'error');
            });
        }
    );
};

</script>

<!-- CUSTOMER REQUEST REVIEW MODAL -->
<div id="customerRequestModal" class="fixed inset-0 z-[115] hidden items-center justify-center bg-slate-950/60 px-4">
    <div class="w-full max-w-3xl rounded-3xl bg-white shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
        <div class="flex items-center justify-between px-6 py-5 border-b border-slate-200">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                    <span class="material-symbols-outlined text-2xl">published_with_changes</span>
                </div>
                <div>
                    <h3 class="text-xl font-bold text-slate-900" id="customerRequestModalTitle">Customer Requests</h3>
                    <p class="text-xs text-slate-500 font-mono" id="customerRequestModalSubtitle"></p>
                </div>
            </div>
            <button type="button" onclick="closeCustomerRequestModal()" class="text-slate-400 hover:text-slate-700 text-2xl leading-none">&times;</button>
        </div>

        <div id="customerRequestContent" class="p-6 overflow-y-auto">
            <!-- Loaded dynamically -->
        </div>

        <div class="p-6 border-t border-slate-200 bg-slate-50 flex justify-end gap-3">
            <button type="button" onclick="closeCustomerRequestModal()" class="px-6 py-2.5 rounded-xl border-2 border-slate-300 text-slate-700 font-bold hover:bg-slate-200 transition cursor-pointer">Close</button>
        </div>
    </div>
</div>


<!-- REJECT REASON MODAL -->
<div id="rejectModal" class="fixed inset-0 z-[110] hidden items-center justify-center bg-slate-950/60 px-4">
    <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xl font-bold text-red-600">Reject Payment</h3>
            <button onclick="closeRejectModal()" class="text-2xl">&times;</button>
        </div>
        <form id="rejectTransactionForm" action="actions/reject_transaction.php" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="id" id="rejectTxId">
            <p class="text-sm text-slate-600">Please provide a reason why this payment for Order <span id="rejectSaleCode" class="font-bold"></span> is being rejected:</p>
            
            <textarea 
                name="reason" 
                required 
                rows="4" 
                class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-red-500/20 focus:border-red-500 outline-none transition"
                placeholder="e.g. Reference number not found, Blurred photo, Wrong amount sent..."
            ></textarea>

            <div class="pt-4 flex gap-3">
                <button type="submit" class="flex-1 px-6 py-3 bg-red-500 text-white font-bold rounded-xl hover:bg-red-600 transition shadow-md">Confirm Reject</button>
                <button type="button" onclick="closeRejectModal()" class="px-6 py-3 bg-white border rounded-xl font-bold">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- REFUND MODAL -->
<div id="refundModal" class="fixed inset-0 z-[110] hidden items-center justify-center bg-slate-950/60 px-4">
    <div class="w-full max-w-lg rounded-3xl bg-white shadow-2xl overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-xl font-bold text-amber-600">Reject with Refund</h3>
                <p class="text-sm text-slate-500 mt-0.5">Order: <span id="refundSaleCode" class="font-bold text-slate-700"></span></p>
            </div>
            <button onclick="closeRefundModal()" class="text-2xl text-slate-400 hover:text-slate-700">&times;</button>
        </div>
        <form id="refundTransactionForm" action="actions/refund_transaction.php" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
            <input type="hidden" name="id" id="refundTxId">

            <div>
                <label class="block text-sm font-semibold mb-2">Upload Refund Receipt / Proof:</label>
                <div class="relative group">
                    <input 
                        type="file" 
                        name="refund_receipt" 
                        id="refund_receipt_input"
                        accept="image/*" 
                        required
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                    >
                    <div class="border-2 border-dashed border-slate-200 rounded-2xl p-8 text-center group-hover:border-amber-400 group-hover:bg-amber-50 transition-all">
                        <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center mx-auto mb-3">
                            <span class="material-symbols-outlined">receipt_long</span>
                        </div>
                        <p id="refund_file_name" class="text-sm font-bold text-slate-700">Click or drag refund proof image</p>
                        <p class="text-xs text-slate-400 mt-1">PNG, JPG or WEBP supported</p>
                    </div>
                </div>
            </div>

            <div class="bg-slate-50 rounded-xl p-4 border border-slate-200 flex items-start gap-3">
                <span class="material-symbols-outlined text-slate-500 text-sm mt-0.5">inventory_2</span>
                <div class="flex-1">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="restore_stock" value="1" id="restoreStockCheckbox" class="w-4 h-4 rounded accent-primary">
                        <span class="text-sm font-bold text-slate-700">Restore items back to stock</span>
                    </label>
                    <p id="restoreStockHint" class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                        Check this <strong>only</strong> if the return is <strong>not</strong> due to damage (e.g. wrong item, size issue). 
                        For damaged returns, leave unchecked — the item goes to Damaged Inventory and stays off the shelf.
                    </p>
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" data-loading-text="Submitting refund..." class="flex-1 px-6 py-3 bg-amber-500 text-white font-bold rounded-xl hover:bg-amber-600 transition shadow-md">Complete &amp; Inform Customer</button>
                <button type="button" onclick="closeRefundModal()" class="px-6 py-3 bg-white border rounded-xl font-bold text-slate-700">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- REPLACE FOR DAMAGE MODAL -->
<div id="replaceDamageModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-950/60 px-4">
    <div class="w-full max-w-lg rounded-3xl bg-white shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-6 py-5 border-b border-slate-200 bg-red-50/50">
            <div>
                <h3 class="text-xl font-bold text-red-800">Record Damaged Items</h3>
                <p class="text-xs text-red-600 font-medium">Order: <span id="damageSaleCodeDisplay"></span></p>
            </div>
            <button type="button" onclick="closeReplaceDamageModal()" class="text-slate-500 hover:text-slate-800 text-2xl leading-none">&times;</button>
        </div>

        <form id="replaceDamageForm" action="actions/record_transaction_damage.php" method="POST" class="p-6" onsubmit="return validateReplacementPrices(this)">
            <input type="hidden" name="id" id="damageTxId">
            
            <p class="text-xs text-slate-500 mb-5 leading-relaxed">
                Select the items that were returned as damaged. Replacements are permitted for variants with exactly the same price only (Same-Price Replacement Policy). These will be added to your **Damaged Inventory** automatically and a replacement log will be created.
            </p>

            <div id="damageItemsContainer" class="space-y-4 max-h-[350px] overflow-y-auto pr-2 custom-scrollbar mb-6">
                <!-- Items will be loaded here via JS -->
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeReplaceDamageModal()" class="flex-1 px-6 py-3.5 rounded-2xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 transition active:scale-95">
                    Cancel
                </button>
                <button type="submit" class="flex-1 bg-red-600 text-white font-bold px-6 py-3.5 rounded-2xl shadow-lg shadow-red-200 hover:bg-red-700 transition active:scale-95">
                    Record & Replace
                </button>
            </div>
        </form>
    </div>
</div>

<!-- SMART REPLACE / EXCHANGE MODAL -->
<div id="smartReplaceModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-950/60 px-4">
    <div class="w-full max-w-lg rounded-3xl bg-white shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-6 py-5 border-b border-slate-200 bg-blue-50/50">
            <div>
                <h3 class="text-xl font-bold text-blue-800">Smart Exchange</h3>
                <p class="text-xs text-blue-600 font-medium">Order: <span id="smartReplaceSaleCodeDisplay"></span></p>
            </div>
            <button type="button" onclick="closeSmartReplaceModal()" class="text-slate-500 hover:text-slate-800 text-2xl leading-none">&times;</button>
        </div>

        <form action="actions/process_smart_exchange.php" method="POST" class="p-6">
            <input type="hidden" name="id" id="smartReplaceTxId">
            
            <p class="text-xs text-slate-500 mb-5 leading-relaxed">
                Select items to exchange. Exchanges are permitted for variants with exactly the same price as the original item only (Same-Price Exchange Policy).
            </p>

            <div id="smartReplaceItemsContainer" class="space-y-4 max-h-[320px] overflow-y-auto pr-2 custom-scrollbar mb-4">
                <!-- Items will be loaded here via JS -->
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeSmartReplaceModal()" class="flex-1 px-6 py-3.5 rounded-2xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 transition active:scale-95">
                    Cancel
                </button>
                <button type="submit" id="smartExchangeSubmitBtn" class="flex-1 bg-blue-600 text-white font-bold px-6 py-3.5 rounded-2xl shadow-lg shadow-blue-200 hover:bg-blue-700 transition active:scale-95">
                    Process Exchange
                </button>
            </div>
        </form>
    </div>
</div>

<!-- CUSTOM CONFIRMATION MODAL -->
<div id="confirmationModal" class="fixed inset-0 z-[200] hidden items-center justify-center bg-slate-950/70 px-4">
    <div class="w-full max-w-sm bg-white rounded-[2rem] shadow-2xl overflow-hidden p-8 text-center">
        <div class="w-20 h-20 rounded-full bg-[#EC1760]/10 flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-4xl text-[#EC1760]">help</span>
        </div>
        
        <h3 id="confirmTitle" class="text-2xl font-bold text-slate-900 mb-2">Are you sure?</h3>
        <p id="confirmMessage" class="text-secondary text-sm leading-relaxed mb-8">This action cannot be undone. Please confirm to proceed.</p>
        
        <div class="flex flex-col gap-3">
            <button onclick="handleConfirm()" class="w-full py-4 bg-[#EC1760] text-white font-bold rounded-2xl hover:bg-[#d61355] transition shadow-lg shadow-[#EC1760]/20">
                Confirm and Proceed
            </button>
            <button onclick="closeConfirm()" class="w-full py-4 bg-slate-50 text-slate-600 font-bold rounded-2xl hover:bg-slate-100 transition">
                Cancel
            </button>
        </div>
    </div>
</div>

<!-- PROOF MODAL -->
<div id="proofModal" class="fixed inset-0 z-[200] hidden items-center justify-center bg-slate-950/80 px-4">
    <div class="w-full max-w-3xl bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div>
                <h3 id="modalProofTitle" class="text-lg font-bold">Proof of Payment</h3>
                <p id="modalRefContainer" class="text-xs text-secondary mt-0.5">Reference No: <span id="modalRefNo" class="font-mono font-bold text-slate-900"></span></p>
            </div>
            <button onclick="closeProofModal()" class="w-8 h-8 rounded-full bg-white border flex items-center justify-center hover:bg-slate-50 transition">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>

        <div id="modalProofContent" class="flex-1 overflow-y-auto p-6 bg-slate-100/50 flex flex-col gap-6 min-h-[300px]">
            <div id="modalProofImages" class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                <!-- Images will be injected here -->
            </div>
            
            <div id="modalReasonContainer" class="hidden">
                <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-2 ml-1">Customer Reason:</h4>
                <div id="modalReasonText" class="p-4 bg-white rounded-2xl border border-slate-200 text-sm text-slate-700 leading-relaxed shadow-sm italic">
                    <!-- Reason text here -->
                </div>
            </div>
        </div>

        <div class="p-6 bg-white border-t border-slate-100 flex items-center justify-between gap-4">
            <button type="button" onclick="closeProofModal()" class="px-6 py-2.5 bg-slate-100 text-slate-700 rounded-xl font-bold hover:bg-slate-200 transition cursor-pointer">Close</button>
            
            <button type="button" id="modalVerifyBtn" class="hidden px-8 py-2.5 bg-[#EC1760] text-white rounded-xl font-bold hover:bg-[#d61355] transition shadow-md shadow-[#EC1760]/20 flex items-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-base">check_circle</span>
                Verify Payment
            </button>
        </div>
    </div>
</div>

<script>
function showErrorModal(title, message) {
    // Reusing the confirmation modal structure for errors if no dedicated error modal exists
    const modal = document.getElementById('confirmationModal');
    if (!modal) {
        alert(message);
        return;
    }
    document.getElementById('confirmTitle').textContent = title;
    document.getElementById('confirmMessage').textContent = message;
    
    // Hide confirm button, show only close/cancel
    const confirmBtn = modal.querySelector('button[onclick="handleConfirm()"]');
    if (confirmBtn) confirmBtn.classList.add('hidden');
    
    const cancelBtn = modal.querySelector('button[onclick="closeConfirm()"]');
    if (cancelBtn) cancelBtn.textContent = 'Understood';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

// Ensure closeConfirm resets the modal buttons
const originalCloseConfirm = window.closeConfirm;
window.closeConfirm = function() {
    const modal = document.getElementById('confirmationModal');
    const confirmBtn = modal.querySelector('button[onclick="handleConfirm()"]');
    if (confirmBtn) confirmBtn.classList.remove('hidden');
    
    const cancelBtn = modal.querySelector('button[onclick="closeConfirm()"]');
    if (cancelBtn) cancelBtn.textContent = 'Cancel';
    
    originalCloseConfirm();
};
function validateReplacementPrices(form) {
    const checkedItems = form.querySelectorAll('input[name="damaged_products[]"]:checked');
    
    if (checkedItems.length === 0) {
        showErrorModal('No Items Selected', 'Please select at least one item to record as damaged.');
        return false;
    }

    for (let checkbox of checkedItems) {
        const productId = checkbox.value;
        const productName = checkbox.dataset.name || 'Item';
        const originalPrice = parseFloat(checkbox.dataset.price || 0);
        const replacementSelect = form.querySelector(`select[name="replacement_${productId}"]`);
        
        if (replacementSelect) {
            const selectedOption = replacementSelect.options[replacementSelect.selectedIndex];
            if (!selectedOption || !selectedOption.value) {
                showErrorModal('Replacement Required', `Please select a replacement item for "${productName}".`);
                return false;
            }
            const replacementPrice = parseFloat(selectedOption.dataset.price || 0);
            if (Math.abs(replacementPrice - originalPrice) >= 0.001) {
                showErrorModal('Policy Violation', `Replacement Policy: Same-price replacement only. The replacement for "${productName}" (₱${replacementPrice.toFixed(2)}) must have the exact same price as the original item (₱${originalPrice.toFixed(2)}).`);
                return false;
            }
        }
    }
    
    return true;
}

// ================================================================
// TRANSACTIONS PAGE — AJAX ENGINE & FILTERING
// ================================================================
document.addEventListener('DOMContentLoaded', () => {
    const tableBody       = document.getElementById('txnTableBody');
    const paginationWrap  = document.getElementById('txnPaginationWrap');
    const loadingOverlay  = document.getElementById('txnLoadingOverlay');
    const filterForm      = document.getElementById('txnFilterForm');
    const viewField       = document.getElementById('txnViewField');
    const searchField     = document.getElementById('txnSearchField');
    const methodSelect    = document.getElementById('txnMethodSelect');
    const statusSelect    = document.getElementById('txnStatusSelect');
    const replTypeSelect  = document.getElementById('txnReplTypeSelect');
    const replStatusSelect= document.getElementById('txnReplStatusSelect');
    const clearBtn        = document.getElementById('txnClearBtn');
    const searchInput     = document.querySelector('[data-search-input]');

    let currentParams = {};
    let ajaxController = null;

    // Initialize current params from current page URL & form values
    const initialUrlParams = new URLSearchParams(window.location.search);
    initialUrlParams.forEach((val, key) => {
        if (val) currentParams[key] = val;
    });
    if (!currentParams.view && viewField) {
        currentParams.view = viewField.value || 'active';
    }

    function showLoading() {
        if (loadingOverlay) {
            loadingOverlay.classList.remove('hidden');
            loadingOverlay.classList.add('flex');
        }
    }

    function hideLoading() {
        if (loadingOverlay) {
            loadingOverlay.classList.add('hidden');
            loadingOverlay.classList.remove('flex');
        }
    }

    // Use the global showToast defined at the top of the script block
    function showToast(msg, type) { window.showToast(msg, type); }

    function getFormFilters(overrides) {
        const params = {};
        if (filterForm) {
            const fd = new FormData(filterForm);
            for (const [k, v] of fd.entries()) {
                const val = (v || '').toString().trim();
                if (val !== '') params[k] = val;
            }
        }
        return Object.assign({}, params, overrides || {});
    }

    function updateViewTabHighlight(activeView) {
        document.querySelectorAll('.view-tab-btn').forEach(btn => {
            const isActive = btn.dataset.view === activeView;
            btn.className = 'view-tab-btn px-5 py-2 text-xs font-bold rounded-xl transition-all duration-200 ' +
                (isActive ? 'bg-[#EC1760] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900');
        });
    }

    function bindPaginationBtns() {
        document.querySelectorAll('.txn-page-btn').forEach(btn => {
            if (btn._hasPageListener) return;
            btn._hasPageListener = true;
            btn.addEventListener('click', function() {
                const pageNum = parseInt(this.dataset.page, 10);
                if (!isNaN(pageNum) && pageNum > 0) {
                    fetchTransactions(getFormFilters({ page: pageNum.toString() }));
                }
            });
        });
    }

    function fetchTransactions(params, pushHistory) {
        if (pushHistory === undefined) pushHistory = true;

        if (ajaxController) {
            ajaxController.abort();
        }
        ajaxController = new AbortController();

        const qs = new URLSearchParams(params).toString();
        currentParams = Object.assign({}, params);
        showLoading();

        fetch('transactions.php?' + qs, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            signal: ajaxController.signal
        })
        .then(res => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(data => {
            hideLoading();
            if (!data.success) {
                showToast(data.message || 'Failed to load transactions.', 'error');
                return;
            }

            if (tableBody) {
                tableBody.innerHTML = data.html_rows;
            }
            if (paginationWrap) {
                paginationWrap.innerHTML = data.html_pagination;
            }

            // Sync hidden inputs and view highlights
            if (data.view) {
                if (viewField) viewField.value = data.view;
                updateViewTabHighlight(data.view);
            }

            // Re-bind dynamic listeners
            if (typeof window.bindActionMenuBtns === 'function') {
                window.bindActionMenuBtns();
            }
            bindPaginationBtns();

            // Push state for smooth back/forward browser navigation
            if (pushHistory) {
                const newUrl = qs ? ('transactions.php?' + qs) : 'transactions.php';
                window.history.pushState({ txnParams: currentParams }, '', newUrl);
            }
        })
        .catch(err => {
            hideLoading();
            if (err.name !== 'AbortError') {
                showToast('Failed to load transactions. Please check your connection.', 'error');
            }
        });
    }

    // Expose fetchTransactions globally for verification & actions
    window._txnFetch = fetchTransactions;
    window._txnRefresh = function() {
        fetchTransactions(currentParams);
    };

    // View tab buttons (Active vs Pending Verification)
    document.querySelectorAll('.view-tab-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const targetView = this.dataset.view;
            if (viewField) viewField.value = targetView;
            fetchTransactions(getFormFilters({ view: targetView, page: '1' }));
        });
    });

    // Dropdown filters (Method, Status, Replacement Type & Status)
    if (methodSelect) {
        methodSelect.addEventListener('change', () => {
            fetchTransactions(getFormFilters({ page: '1' }));
        });
    }
    if (statusSelect) {
        statusSelect.addEventListener('change', () => {
            fetchTransactions(getFormFilters({ page: '1' }));
        });
    }
    if (replTypeSelect) {
        replTypeSelect.addEventListener('change', () => {
            fetchTransactions(getFormFilters({ page: '1' }));
        });
    }
    if (replStatusSelect) {
        replStatusSelect.addEventListener('change', () => {
            fetchTransactions(getFormFilters({ page: '1' }));
        });
    }

    // Clear filters button
    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            const currentView = viewField ? (viewField.value || 'active') : 'active';
            if (filterForm) filterForm.reset();
            if (viewField) viewField.value = currentView;
            if (searchField) searchField.value = '';
            if (searchInput) searchInput.value = '';
            updateViewTabHighlight(currentView);
            fetchTransactions({ view: currentView, page: '1' });
        });
    }

    // Topbar search input integration — live debounced search
    if (searchInput) {
        const currentSearchVal = <?= json_encode($search) ?>;
        if (currentSearchVal) {
            searchInput.value = currentSearchVal;
        }

        let searchDebounceTimer = null;

        function doSearch(q) {
            const trimmed = (q || '').trim();
            if (searchField) searchField.value = trimmed;
            fetchTransactions(getFormFilters({ search: trimmed, page: '1' }));
        }

        // Live search: fire after 400ms idle
        searchInput.addEventListener('input', () => {
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(() => {
                doSearch(searchInput.value);
            }, 400);
        });

        // Instant search on Enter; clear on Escape
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(searchDebounceTimer);
                doSearch(searchInput.value);
            } else if (e.key === 'Escape') {
                clearTimeout(searchDebounceTimer);
                searchInput.value = '';
                doSearch('');
            }
        });
    }

    // Handle browser popstate (back / forward navigation)
    window.addEventListener('popstate', (e) => {
        const stateParams = (e.state && e.state.txnParams) ? e.state.txnParams : { view: 'active' };
        if (viewField) viewField.value = stateParams.view || 'active';
        if (methodSelect) methodSelect.value = stateParams.method || '';
        if (statusSelect) statusSelect.value = stateParams.status || '';
        if (searchField) searchField.value = stateParams.search || '';
        if (searchInput) searchInput.value = stateParams.search || '';
        if (replTypeSelect) replTypeSelect.value = stateParams.replacement_type || '';
        if (replStatusSelect) replStatusSelect.value = stateParams.replacement_status || '';
        updateViewTabHighlight(stateParams.view || 'active');
        fetchTransactions(stateParams, false);
    });

    // Handle AJAX Refund Modal Form Submission
    const refundForm = document.getElementById('refundTransactionForm');
    if (refundForm) {
        refundForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const submitBtn = refundForm.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="inline-block animate-spin mr-2">⟳</span>Processing...';
            }

            const formData = new FormData(refundForm);
            formData.append('ajax', '1');

            fetch(refundForm.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
                if (data.success) {
                    closeRefundModal();
                    refundForm.reset();
                    showToast(data.message || 'Transaction refunded successfully.', 'success');
                    if (typeof window._txnRefresh === 'function') {
                        window._txnRefresh();
                    }
                } else {
                    showToast(data.message || 'Refund failed.', 'error');
                }
            })
            .catch(err => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
                showToast('Refund request failed. Please check your connection.', 'error');
            });
        });
    }

    // Handle AJAX Reject Modal Form Submission
    const rejectForm = document.getElementById('rejectTransactionForm');
    if (rejectForm) {
        rejectForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const submitBtn = rejectForm.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="inline-block animate-spin mr-2">⟳</span>Rejecting...';
            }

            const formData = new FormData(rejectForm);
            formData.append('ajax', '1');

            fetch(rejectForm.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
                if (data.success) {
                    closeRejectModal();
                    rejectForm.reset();
                    showToast(data.message || 'Transaction rejected successfully.', 'success');
                    if (typeof window._txnRefresh === 'function') {
                        window._txnRefresh();
                    }
                } else {
                    showToast(data.message || 'Rejection failed.', 'error');
                }
            })
            .catch(err => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
                showToast('Reject request failed. Please check your connection.', 'error');
            });
        });
    }

    // Handle AJAX Smart Exchange Form Submission
    const smartExchangeForm = document.querySelector('#smartReplaceModal form');
    if (smartExchangeForm) {
        smartExchangeForm.addEventListener('submit', function(e) {
            e.preventDefault();

            // Validate at least one item is checked
            const checked = smartExchangeForm.querySelectorAll('input[name="replaced_items[]"]:checked');
            if (checked.length === 0) {
                showToast('Please select at least one item to exchange.', 'error');
                return;
            }

            // Validate: same-price replacements only (shop policy)
            let hasPriceDifference = false;
            checked.forEach(cb => {
                const productId = cb.value;
                const select = document.getElementById(`variants_for_${productId}`);
                if (!select || !select.value) return;
                const newPrice = parseFloat(select.options[select.selectedIndex]?.dataset?.price || 0);
                const oldPrice = parseFloat(cb.dataset.unitPrice || 0);
                if (Math.abs(newPrice - oldPrice) >= 0.001) hasPriceDifference = true;
            });
            if (hasPriceDifference) {
                showToast('Exchange Policy: Same-price exchanges only. Items can only be exchanged for variants with the exact same price.', 'error');
                return;
            }

            // Validate: all checked items must have a variant selected
            let missingVariant = false;
            checked.forEach(cb => {
                const productId = cb.value;
                const select = document.getElementById(`variants_for_${productId}`);
                if (!select || !select.value) missingVariant = true;
            });
            if (missingVariant) {
                showToast('Please select a replacement variant for each checked item.', 'error');
                return;
            }

            const submitBtn = smartExchangeForm.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="inline-block animate-spin mr-2">⟳</span>Processing...';
            }

            const formData = new FormData(smartExchangeForm);
            formData.append('ajax', '1');


            fetch(smartExchangeForm.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
                if (data.success) {
                    window.closeSmartReplaceModal();
                    showToast(data.message || 'Exchange processed successfully.', 'success');
                    if (typeof window._txnRefresh === 'function') {
                        window._txnRefresh();
                    }
                } else {
                    showToast(data.message || 'Exchange failed. Please try again.', 'error');
                }
            })
            .catch(err => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
                showToast('Exchange request failed. Please check your connection.', 'error');
            });
        });
    }

    // Handle AJAX Replace for Damage Form Submission
    const replaceDamageForm = document.getElementById('replaceDamageForm');
    if (replaceDamageForm) {
        replaceDamageForm.addEventListener('submit', function(e) {
            e.preventDefault();

            if (!validateReplacementPrices(this)) {
                return;
            }

            const submitBtn = replaceDamageForm.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="inline-block animate-spin mr-2">⟳</span>Processing...';
            }

            const formData = new FormData(replaceDamageForm);
            formData.append('ajax', '1');

            fetch(replaceDamageForm.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
                if (data.success) {
                    window.closeReplaceDamageModal();
                    showToast(data.message || 'Damage and replacement recorded successfully.', 'success');
                    if (typeof window._txnRefresh === 'function') {
                        window._txnRefresh();
                    }
                } else {
                    showToast(data.message || 'Action failed. Please try again.', 'error');
                }
            })
            .catch(err => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
                showToast('Replacement request failed. Please check your connection.', 'error');
            });
        });
    }

    // Initial binding of pagination buttons on DOM load
    bindPaginationBtns();
});

</script>

<?php 
render_footer(); 
?>
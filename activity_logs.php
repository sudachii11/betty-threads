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

$from = $_GET['from'] ?? '';
$upto = $_GET['upto'] ?? '';
$viewAll = (isset($_GET['view_all']) && $_GET['view_all'] === '1');
$filterType = $_GET['user_filter'] ?? 'all';
$userIdFilter = (int)($_GET['user_id'] ?? 0);

$sql = 'SELECT a.*, u.full_name as creator_name, u.system_id as creator_system_id FROM activity_logs a LEFT JOIN users u ON a.user_id = u.id WHERE 1=1';
$params = [];

if ($filterType !== 'all') {
    $sql .= ' AND a.user_type = ?';
    $params[] = $filterType;
}

if ($userIdFilter > 0) {
    $sql .= ' AND a.user_id = ?';
    $params[] = $userIdFilter;
}

if ($viewAll) {
    // No extra filters for view all
} elseif ($from !== '' || $upto !== '') {
    if ($from !== '') {
        $sql .= ' AND DATE(a.created_at) >= ?';
        $params[] = $from;
    }
    if ($upto !== '') {
        $sql .= ' AND DATE(a.created_at) <= ?';
        $params[] = $upto;
    }
} else {
    $sql .= ' AND DATE(a.created_at) = CURDATE()';
}

$sql .= ' ORDER BY a.created_at DESC, a.id DESC';
$activityLogs = fetch_all($pdo, $sql, $params);

// Fetch users for the person dropdown (only when a type is selected)
$usersList = [];
if ($filterType !== 'all') {
    $usersList = fetch_all($pdo, 
        'SELECT DISTINCT u.id, u.full_name FROM activity_logs a JOIN users u ON a.user_id = u.id WHERE a.user_type = ? ORDER BY u.full_name ASC',
        [$filterType]
    );
}

// Pagination Logic
$itemsPerPage = 10;
$totalItems = count($activityLogs);
$totalPages = ceil($totalItems / $itemsPerPage);
$currentPage = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
$offset = ($currentPage - 1) * $itemsPerPage;
$pagedLogs = array_slice($activityLogs, $offset, $itemsPerPage);

// If partial view requested via AJAX, return only the dynamic activity section
if (isset($_GET['ajax_partial'])) {
    header('Content-Type: text/html; charset=UTF-8');
    ?>
    <div id="activityLogsDynamicSection">
        <div class="flex flex-col md:flex-row justify-between gap-4 md:items-end mb-8">
            <div>
                <h2 class="font-headline text-3xl md:text-5xl font-bold">Activity Logs</h2>
                <p class="text-secondary mt-2 text-sm md:text-base">
                    <?= $viewAll ? '' : ($from || $upto ? 'Viewing records from ' . e($from ?: 'Beginning') . ' up to ' . e($upto ?: 'Today') . '.' : '') ?>
                </p>
            </div>

            <form id="activityFilterForm" action="activity_logs.php" method="GET" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="view_all" id="viewAllInput" value="<?= $viewAll ? '1' : '0' ?>">
                <input type="hidden" name="user_filter" id="userFilterInput" value="<?= e($filterType) ?>">
                <input type="hidden" name="user_id" id="userIdInput" value="<?= $userIdFilter > 0 ? $userIdFilter : '' ?>">
                
                <div class="flex flex-col gap-1.5 mr-2">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-secondary ml-1">Type</label>
                    <div class="flex p-1 bg-surface-container-low rounded-xl border border-surface-container-high">
                        <a href="activity_logs.php?user_filter=all&from=<?= urlencode($from) ?>&upto=<?= urlencode($upto) ?>&view_all=<?= $viewAll ? '1' : '0' ?>&user_id=" 
                           data-activity-type="all"
                           class="px-4 py-1.5 rounded-lg text-xs font-bold transition <?= $filterType === 'all' ? 'bg-white shadow-sm text-primary' : 'text-secondary hover:text-on-surface' ?>">All</a>
                        <a href="activity_logs.php?user_filter=admin&from=<?= urlencode($from) ?>&upto=<?= urlencode($upto) ?>&view_all=<?= $viewAll ? '1' : '0' ?>&user_id=" 
                           data-activity-type="admin"
                           class="px-4 py-1.5 rounded-lg text-xs font-bold transition <?= $filterType === 'admin' ? 'bg-white shadow-sm text-primary' : 'text-secondary hover:text-on-surface' ?>">Admin</a>
                        <a href="activity_logs.php?user_filter=staff&from=<?= urlencode($from) ?>&upto=<?= urlencode($upto) ?>&view_all=<?= $viewAll ? '1' : '0' ?>&user_id=" 
                           data-activity-type="staff"
                           class="px-4 py-1.5 rounded-lg text-xs font-bold transition <?= $filterType === 'staff' ? 'bg-white shadow-sm text-primary' : 'text-secondary hover:text-on-surface' ?>">Staff</a>
                    </div>
                </div>

                <?php if ($filterType !== 'all' && !empty($usersList)): ?>
                <div class="flex flex-col gap-1.5">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-secondary ml-1">
                        <?= ucfirst($filterType) ?> Name
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[18px] pointer-events-none">person</span>
                        <select
                            name="user_id"
                            id="userSelect"
                            class="pl-9 pr-8 py-2.5 rounded-xl border border-surface-container-high bg-white text-sm font-semibold focus:ring-2 focus:ring-primary/20 transition appearance-none min-w-[180px] cursor-pointer">
                            <option value="">All <?= ucfirst($filterType) ?>s</option>
                            <?php foreach ($usersList as $u): ?>
                            <option value="<?= (int)$u['id'] ?>" <?= $userIdFilter === (int)$u['id'] ? 'selected' : '' ?>>
                                <?= e($u['full_name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-[18px] pointer-events-none">expand_more</span>
                    </div>
                </div>
                <?php endif; ?>

                <div class="flex flex-col gap-1.5">
                    <label for="from" class="text-[10px] font-bold uppercase tracking-widest text-secondary ml-1">From</label>
                    <input type="date" name="from" id="from" value="<?= e($from) ?>" 
                           class="px-4 py-2.5 rounded-xl border border-surface-container-high bg-white text-sm font-semibold focus:ring-2 focus:ring-primary/20 transition">
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="upto" class="text-[10px] font-bold uppercase tracking-widest text-secondary ml-1">Up To</label>
                    <input type="date" name="upto" id="upto" value="<?= e($upto) ?>" 
                           class="px-4 py-2.5 rounded-xl border border-surface-container-high bg-white text-sm font-semibold focus:ring-2 focus:ring-primary/20 transition">
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="w-11 h-11 flex items-center justify-center rounded-xl bg-primary text-white shadow-lg shadow-primary/20 hover:scale-105 transition" title="Filter Records">
                        <span class="material-symbols-outlined text-xl">filter_list</span>
                    </button>

                    <a href="activity_logs.php?user_filter=<?= urlencode($filterType) ?>&from=<?= urlencode($from) ?>&upto=<?= urlencode($upto) ?>&view_all=<?= $viewAll ? '0' : '1' ?>&user_id=<?= $userIdFilter > 0 ? $userIdFilter : '' ?>" 
                       data-toggle-view-all="<?= $viewAll ? '0' : '1' ?>"
                       class="h-11 px-6 flex items-center justify-center rounded-xl <?= $viewAll ? 'bg-secondary text-white' : 'bg-surface-container-high text-on-surface' ?> text-sm font-bold transition">
                        <?= $viewAll ? 'Show Today' : 'View All' ?>
                    </a>
                </div>
            </form>
        </div>

        <section class="panel overflow-hidden table-wrap">
            <div class="px-4 md:px-7 py-4 md:py-6 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
                <h3 class="font-headline text-xl md:text-[2rem] font-semibold">
                    <?= $viewAll ? 'All History' : ($from || $upto ? 'Custom Range' : 'Today\'s Activity') ?>
                </h3>
                <div class="text-xs uppercase tracking-widest text-secondary font-bold">
                    Total: <?= e((string)count($activityLogs)) ?>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1000px] text-left">
                    <thead class="bg-surface-container-low/60">
                        <tr>
                            <th class="px-4 md:px-5 py-3 md:py-4 text-[11px] uppercase tracking-widest">Icon</th>
                            <th class="px-4 md:px-5 py-3 md:py-4 text-[11px] uppercase tracking-widest">Staff Name</th>
                            <th class="px-4 md:px-5 py-3 md:py-4 text-[11px] uppercase tracking-widest">System ID</th>
                            <th class="px-4 md:px-5 py-3 md:py-4 text-[11px] uppercase tracking-widest">Action</th>
                            <th class="px-4 md:px-5 py-3 md:py-4 text-[11px] uppercase tracking-widest">Date/Time</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (!empty($pagedLogs)): ?>
                            <?php foreach ($pagedLogs as $log): ?>
                                <tr data-search-row class="border-b border-outline-variant/10 hover:bg-surface-container-lowest/50 transition">
                                    <td class="px-4 md:px-5 py-3 md:py-4">
                                        <div class="w-9 h-9 md:w-10 md:h-10 rounded-full bg-primary text-white flex items-center justify-center text-sm">
                                            <span class="material-symbols-outlined text-lg"><?= e($log['icon']) ?></span>
                                        </div>
                                    </td>
                                    <td class="px-4 md:px-5 py-3 md:py-4 font-semibold text-sm whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full <?= strtolower($log['user_type']) === 'admin' ? 'bg-primary' : 'bg-secondary' ?>"></span>
                                            <?= e($log['creator_name'] ?? 'System / Unknown') ?>
                                        </div>
                                    </td>
                                    <td class="px-4 md:px-5 py-3 md:py-4 font-mono font-bold text-slate-500 text-sm whitespace-nowrap">
                                        <?= e($log['creator_system_id'] ?? 'SYS') ?>
                                    </td>
                                    <td class="px-4 md:px-5 py-3 md:py-4 text-sm md:text-base">
                                        <span class="font-semibold text-slate-900"><?= e($log['title']) ?></span>
                                        <?php if (!empty($log['details'])): ?>
                                            <span class="text-secondary ml-1">— <?= e($log['details']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 md:px-5 py-3 md:py-4 text-secondary text-sm md:text-base whitespace-nowrap">
                                        <?= e(date('M d, Y h:i A', strtotime($log['created_at']))) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="px-4 md:px-5 py-10 text-center text-secondary">
                                    No activity logs found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- PAGINATION -->
        <?php if ($totalPages > 1): ?>
        <div class="mt-6 flex items-center justify-center bg-white px-6 py-5 rounded-[2rem] border border-surface-container-high shadow-sm">
            <div class="flex gap-2">
                <?php if ($currentPage > 1): ?>
                    <a href="activity_logs.php?user_filter=<?= urlencode($filterType) ?>&from=<?= urlencode($from) ?>&upto=<?= urlencode($upto) ?>&view_all=<?= $viewAll ? '1' : '0' ?>&user_id=<?= $userIdFilter > 0 ? $userIdFilter : '' ?>&page=<?= $currentPage - 1 ?>" 
                       data-activity-page="<?= $currentPage - 1 ?>"
                       class="w-10 h-10 flex items-center justify-center rounded-xl border border-surface-container-high hover:bg-surface-container-low transition">
                        <span class="material-symbols-outlined text-xl">chevron_left</span>
                    </a>
                <?php endif; ?>

                <?php
                $startPage = max(1, $currentPage - 2);
                $endPage = min($totalPages, $currentPage + 2);
                for ($i = $startPage; $i <= $endPage; $i++):
                ?>
                    <a href="activity_logs.php?user_filter=<?= urlencode($filterType) ?>&from=<?= urlencode($from) ?>&upto=<?= urlencode($upto) ?>&view_all=<?= $viewAll ? '1' : '0' ?>&user_id=<?= $userIdFilter > 0 ? $userIdFilter : '' ?>&page=<?= $i ?>" 
                       data-activity-page="<?= $i ?>"
                       class="w-10 h-10 flex items-center justify-center rounded-xl border <?= $i === $currentPage ? 'bg-primary text-white border-primary' : 'border-surface-container-high hover:bg-surface-container-low' ?> font-bold transition">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>

                <?php if ($currentPage < $totalPages): ?>
                    <a href="activity_logs.php?user_filter=<?= urlencode($filterType) ?>&from=<?= urlencode($from) ?>&upto=<?= urlencode($upto) ?>&view_all=<?= $viewAll ? '1' : '0' ?>&user_id=<?= $userIdFilter > 0 ? $userIdFilter : '' ?>&page=<?= $currentPage + 1 ?>" 
                       data-activity-page="<?= $currentPage + 1 ?>"
                       class="w-10 h-10 flex items-center justify-center rounded-xl border border-surface-container-high hover:bg-surface-container-low transition">
                        <span class="material-symbols-outlined text-xl">chevron_right</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php
    exit;
}

$skeletonType = 'table';
render_head('Activity Logs | Betty Threads');
render_sidebar('activity_logs.php');
?>

<main class="content-shell">
    <?php render_topbar('Search activity logs...', true); ?>

    <div class="p-4 md:p-8 max-w-[1280px] mx-auto">
        <?php render_flash(); ?>

        <div id="activityLogsDynamicSection">
            <div class="flex flex-col md:flex-row justify-between gap-4 md:items-end mb-8">
                <div>
                    <h2 class="font-headline text-3xl md:text-5xl font-bold">Activity Logs</h2>
                    <p class="text-secondary mt-2 text-sm md:text-base">
                        <?= $viewAll ? '' : ($from || $upto ? 'Viewing records from ' . e($from ?: 'Beginning') . ' up to ' . e($upto ?: 'Today') . '.' : '') ?>
                    </p>
                </div>

                <form id="activityFilterForm" action="activity_logs.php" method="GET" class="flex flex-wrap items-end gap-3">
                    <input type="hidden" name="view_all" id="viewAllInput" value="<?= $viewAll ? '1' : '0' ?>">
                    <input type="hidden" name="user_filter" id="userFilterInput" value="<?= e($filterType) ?>">
                    <input type="hidden" name="user_id" id="userIdInput" value="<?= $userIdFilter > 0 ? $userIdFilter : '' ?>">
                    
                    <div class="flex flex-col gap-1.5 mr-2">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-secondary ml-1">Type</label>
                        <div class="flex p-1 bg-surface-container-low rounded-xl border border-surface-container-high">
                            <a href="activity_logs.php?user_filter=all&from=<?= urlencode($from) ?>&upto=<?= urlencode($upto) ?>&view_all=<?= $viewAll ? '1' : '0' ?>&user_id=" 
                               data-activity-type="all"
                               class="px-4 py-1.5 rounded-lg text-xs font-bold transition <?= $filterType === 'all' ? 'bg-white shadow-sm text-primary' : 'text-secondary hover:text-on-surface' ?>">All</a>
                            <a href="activity_logs.php?user_filter=admin&from=<?= urlencode($from) ?>&upto=<?= urlencode($upto) ?>&view_all=<?= $viewAll ? '1' : '0' ?>&user_id=" 
                               data-activity-type="admin"
                               class="px-4 py-1.5 rounded-lg text-xs font-bold transition <?= $filterType === 'admin' ? 'bg-white shadow-sm text-primary' : 'text-secondary hover:text-on-surface' ?>">Admin</a>
                            <a href="activity_logs.php?user_filter=staff&from=<?= urlencode($from) ?>&upto=<?= urlencode($upto) ?>&view_all=<?= $viewAll ? '1' : '0' ?>&user_id=" 
                               data-activity-type="staff"
                               class="px-4 py-1.5 rounded-lg text-xs font-bold transition <?= $filterType === 'staff' ? 'bg-white shadow-sm text-primary' : 'text-secondary hover:text-on-surface' ?>">Staff</a>
                        </div>
                    </div>

                    <?php if ($filterType !== 'all' && !empty($usersList)): ?>
                    <div class="flex flex-col gap-1.5">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-secondary ml-1">
                            <?= ucfirst($filterType) ?> Name
                        </label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[18px] pointer-events-none">person</span>
                            <select
                                name="user_id"
                                id="userSelect"
                                class="pl-9 pr-8 py-2.5 rounded-xl border border-surface-container-high bg-white text-sm font-semibold focus:ring-2 focus:ring-primary/20 transition appearance-none min-w-[180px] cursor-pointer">
                                <option value="">All <?= ucfirst($filterType) ?>s</option>
                                <?php foreach ($usersList as $u): ?>
                                <option value="<?= (int)$u['id'] ?>" <?= $userIdFilter === (int)$u['id'] ? 'selected' : '' ?>>
                                    <?= e($u['full_name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-[18px] pointer-events-none">expand_more</span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="flex flex-col gap-1.5">
                        <label for="from" class="text-[10px] font-bold uppercase tracking-widest text-secondary ml-1">From</label>
                        <input type="date" name="from" id="from" value="<?= e($from) ?>" 
                               class="px-4 py-2.5 rounded-xl border border-surface-container-high bg-white text-sm font-semibold focus:ring-2 focus:ring-primary/20 transition">
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="upto" class="text-[10px] font-bold uppercase tracking-widest text-secondary ml-1">Up To</label>
                        <input type="date" name="upto" id="upto" value="<?= e($upto) ?>" 
                               class="px-4 py-2.5 rounded-xl border border-surface-container-high bg-white text-sm font-semibold focus:ring-2 focus:ring-primary/20 transition">
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="w-11 h-11 flex items-center justify-center rounded-xl bg-primary text-white shadow-lg shadow-primary/20 hover:scale-105 transition" title="Filter Records">
                            <span class="material-symbols-outlined text-xl">filter_list</span>
                        </button>

                        <a href="activity_logs.php?user_filter=<?= urlencode($filterType) ?>&from=<?= urlencode($from) ?>&upto=<?= urlencode($upto) ?>&view_all=<?= $viewAll ? '0' : '1' ?>&user_id=<?= $userIdFilter > 0 ? $userIdFilter : '' ?>" 
                           data-toggle-view-all="<?= $viewAll ? '0' : '1' ?>"
                           class="h-11 px-6 flex items-center justify-center rounded-xl <?= $viewAll ? 'bg-secondary text-white' : 'bg-surface-container-high text-on-surface' ?> text-sm font-bold transition">
                            <?= $viewAll ? 'Show Today' : 'View All' ?>
                        </a>
                    </div>
                </form>
            </div>

            <section class="panel overflow-hidden table-wrap">
                <div class="px-4 md:px-7 py-4 md:py-6 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
                    <h3 class="font-headline text-xl md:text-[2rem] font-semibold">
                        <?= $viewAll ? 'All History' : ($from || $upto ? 'Custom Range' : 'Today\'s Activity') ?>
                    </h3>
                    <div class="text-xs uppercase tracking-widest text-secondary font-bold">
                        Total: <?= e((string)count($activityLogs)) ?>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1000px] text-left">
                        <thead class="bg-surface-container-low/60">
                            <tr>
                                <th class="px-4 md:px-5 py-3 md:py-4 text-[11px] uppercase tracking-widest">Icon</th>
                                <th class="px-4 md:px-5 py-3 md:py-4 text-[11px] uppercase tracking-widest">Staff Name</th>
                                <th class="px-4 md:px-5 py-3 md:py-4 text-[11px] uppercase tracking-widest">System ID</th>
                                <th class="px-4 md:px-5 py-3 md:py-4 text-[11px] uppercase tracking-widest">Action</th>
                                <th class="px-4 md:px-5 py-3 md:py-4 text-[11px] uppercase tracking-widest">Date/Time</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (!empty($pagedLogs)): ?>
                                <?php foreach ($pagedLogs as $log): ?>
                                    <tr data-search-row class="border-b border-outline-variant/10 hover:bg-surface-container-lowest/50 transition">
                                        <td class="px-4 md:px-5 py-3 md:py-4">
                                            <div class="w-9 h-9 md:w-10 md:h-10 rounded-full bg-primary text-white flex items-center justify-center text-sm">
                                                <span class="material-symbols-outlined text-lg"><?= e($log['icon']) ?></span>
                                            </div>
                                        </td>
                                        <td class="px-4 md:px-5 py-3 md:py-4 font-semibold text-sm whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <span class="w-2 h-2 rounded-full <?= strtolower($log['user_type']) === 'admin' ? 'bg-primary' : 'bg-secondary' ?>"></span>
                                                <?= e($log['creator_name'] ?? 'System / Unknown') ?>
                                            </div>
                                        </td>
                                        <td class="px-4 md:px-5 py-3 md:py-4 font-mono font-bold text-slate-500 text-sm whitespace-nowrap">
                                            <?= e($log['creator_system_id'] ?? 'SYS') ?>
                                        </td>
                                        <td class="px-4 md:px-5 py-3 md:py-4 text-sm md:text-base">
                                            <span class="font-semibold text-slate-900"><?= e($log['title']) ?></span>
                                            <?php if (!empty($log['details'])): ?>
                                                <span class="text-secondary ml-1">— <?= e($log['details']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 md:px-5 py-3 md:py-4 text-secondary text-sm md:text-base whitespace-nowrap">
                                            <?= e(date('M d, Y h:i A', strtotime($log['created_at']))) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="px-4 md:px-5 py-10 text-center text-secondary">
                                        No activity logs found.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- PAGINATION -->
            <?php if ($totalPages > 1): ?>
            <div class="mt-6 flex items-center justify-center bg-white px-6 py-5 rounded-[2rem] border border-surface-container-high shadow-sm">
                <div class="flex gap-2">
                    <?php if ($currentPage > 1): ?>
                        <a href="activity_logs.php?user_filter=<?= urlencode($filterType) ?>&from=<?= urlencode($from) ?>&upto=<?= urlencode($upto) ?>&view_all=<?= $viewAll ? '1' : '0' ?>&user_id=<?= $userIdFilter > 0 ? $userIdFilter : '' ?>&page=<?= $currentPage - 1 ?>" 
                           data-activity-page="<?= $currentPage - 1 ?>"
                           class="w-10 h-10 flex items-center justify-center rounded-xl border border-surface-container-high hover:bg-surface-container-low transition">
                            <span class="material-symbols-outlined text-xl">chevron_left</span>
                        </a>
                    <?php endif; ?>

                    <?php
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($totalPages, $currentPage + 2);
                    for ($i = $startPage; $i <= $endPage; $i++):
                    ?>
                        <a href="activity_logs.php?user_filter=<?= urlencode($filterType) ?>&from=<?= urlencode($from) ?>&upto=<?= urlencode($upto) ?>&view_all=<?= $viewAll ? '1' : '0' ?>&user_id=<?= $userIdFilter > 0 ? $userIdFilter : '' ?>&page=<?= $i ?>" 
                           data-activity-page="<?= $i ?>"
                           class="w-10 h-10 flex items-center justify-center rounded-xl border <?= $i === $currentPage ? 'bg-primary text-white border-primary' : 'border-surface-container-high hover:bg-surface-container-low' ?> font-bold transition">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($currentPage < $totalPages): ?>
                        <a href="activity_logs.php?user_filter=<?= urlencode($filterType) ?>&from=<?= urlencode($from) ?>&upto=<?= urlencode($upto) ?>&view_all=<?= $viewAll ? '1' : '0' ?>&user_id=<?= $userIdFilter > 0 ? $userIdFilter : '' ?>&page=<?= $currentPage + 1 ?>" 
                           data-activity-page="<?= $currentPage + 1 ?>"
                           class="w-10 h-10 flex items-center justify-center rounded-xl border border-surface-container-high hover:bg-surface-container-low transition">
                            <span class="material-symbols-outlined text-xl">chevron_right</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php render_product_modal(); ?>
    </div>
</main>



<script>
// Toast notification helper
if (typeof window.showToast === 'undefined') {
    window.showToast = function(msg, type = 'success') {
        const t = document.createElement('div');
        t.className = 'fixed bottom-6 right-6 z-[200] px-5 py-3 rounded-xl shadow-xl text-white text-sm font-semibold transition-all '
            + (type === 'error' ? 'bg-red-500' : 'bg-emerald-500');
        t.textContent = msg;
        document.body.appendChild(t);
        setTimeout(() => t.remove(), 3500);
    };
}

let activeActivityFilters = {
    user_filter: '<?= addslashes($filterType) ?>',
    user_id: '<?= $userIdFilter > 0 ? (string)$userIdFilter : '' ?>',
    from: '<?= addslashes($from) ?>',
    upto: '<?= addslashes($upto) ?>',
    view_all: '<?= $viewAll ? '1' : '0' ?>',
    page: '<?= (int)$currentPage ?>'
};

function getActivityQueryString(overrideParams = {}) {
    const params = new URLSearchParams({ ...activeActivityFilters, ...overrideParams });
    return params.toString();
}

function refreshActivityLogs(updateHistory = true) {
    const qs = getActivityQueryString();
    if (updateHistory) {
        const newUrl = 'activity_logs.php?' + qs;
        window.history.pushState(activeActivityFilters, '', newUrl);
    }

    const partialUrl = 'activity_logs.php?' + qs + '&ajax_partial=1';
    return fetch(partialUrl, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.text())
    .then(html => {
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');

        const newSection = doc.getElementById('activityLogsDynamicSection');
        const currentSection = document.getElementById('activityLogsDynamicSection');
        if (newSection && currentSection) {
            currentSection.innerHTML = newSection.innerHTML;
        }

        // Apply instant filter if search input has text
        const searchInput = document.querySelector('[data-search-input]');
        if (searchInput && searchInput.value.trim() !== '') {
            const q = searchInput.value.trim().toLowerCase();
            document.querySelectorAll('[data-search-row]').forEach((row) => {
                row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        }
    })
    .catch(err => {
        console.error('Failed to reload activity logs:', err);
        showToast('Error updating activity logs view.', 'error');
    });
}

// Browser Back / Forward support without page refresh
window.addEventListener('popstate', (e) => {
    if (e.state) {
        activeActivityFilters = { ...e.state };
    } else {
        const sp = new URLSearchParams(window.location.search);
        activeActivityFilters = {
            user_filter: sp.get('user_filter') || 'all',
            user_id: sp.get('user_id') || '',
            from: sp.get('from') || '',
            upto: sp.get('upto') || '',
            view_all: sp.get('view_all') || '0',
            page: sp.get('page') || '1'
        };
    }
    refreshActivityLogs(false);
});

// Event delegation for links: Filter Types, View All toggle, and Pagination
document.addEventListener('click', function(e) {
    // 1. User Type Filter tabs (All / Admin / Staff)
    const typeLink = e.target.closest('[data-activity-type]');
    if (typeLink) {
        e.preventDefault();
        activeActivityFilters.user_filter = typeLink.getAttribute('data-activity-type');
        activeActivityFilters.user_id = ''; // reset specific person when changing group
        activeActivityFilters.page = '1';
        refreshActivityLogs(true);
        return;
    }

    // 2. View All / Show Today toggle
    const viewAllLink = e.target.closest('[data-toggle-view-all]');
    if (viewAllLink) {
        e.preventDefault();
        activeActivityFilters.view_all = viewAllLink.getAttribute('data-toggle-view-all');
        activeActivityFilters.page = '1';
        refreshActivityLogs(true);
        return;
    }

    // 3. Pagination links
    const pageLink = e.target.closest('[data-activity-page]');
    if (pageLink) {
        e.preventDefault();
        activeActivityFilters.page = pageLink.getAttribute('data-activity-page');
        refreshActivityLogs(true);
        return;
    }
});

// Event delegation for form submission & dropdown change
document.addEventListener('submit', function(e) {
    if (e.target && e.target.id === 'activityFilterForm') {
        e.preventDefault();
        const form = e.target;
        const fromInput = form.querySelector('#from');
        const uptoInput = form.querySelector('#upto');
        const userSelect = form.querySelector('#userSelect');

        activeActivityFilters.from = fromInput ? fromInput.value.trim() : '';
        activeActivityFilters.upto = uptoInput ? uptoInput.value.trim() : '';
        if (userSelect) {
            activeActivityFilters.user_id = userSelect.value.trim();
        }
        activeActivityFilters.view_all = '0'; // Custom date filter overrides view_all
        activeActivityFilters.page = '1';

        refreshActivityLogs(true);
    }
});

document.addEventListener('change', function(e) {
    if (e.target && e.target.id === 'userSelect') {
        activeActivityFilters.user_id = e.target.value.trim();
        activeActivityFilters.page = '1';
        refreshActivityLogs(true);
    }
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
});
</script>

<?php render_footer(); ?>
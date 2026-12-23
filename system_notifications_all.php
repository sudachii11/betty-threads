<?php
require_once 'config/database.php';
require_once 'includes/layout.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

$user = current_user();
$userType = $user['user_type'] ?? '';

if (!in_array($userType, ['admin', 'staff'])) {
    header('Location: login.php?message=' . urlencode('Access denied.') . '&type=error');
    exit;
}

// Ensure stock alert evaluations run for admin & staff so alerts are always fresh
if (function_exists('check_and_notify_stock_alerts')) {
    try {
        check_and_notify_stock_alerts($pdo);
    } catch (Throwable $e) {}
}

// Mark all non-chat notifications as read when visiting this page
if ($userType === 'staff') {
    $pdo->prepare("UPDATE system_notifications SET is_read = 1 WHERE (target_role = 'staff' OR target_role = 'all') AND title != 'New Payment Verification' AND title != 'New Support Message' AND is_read = 0")->execute();
    $notifications = fetch_all(
        $pdo,
        "SELECT * FROM system_notifications WHERE (target_role = 'staff' OR target_role = 'all') AND title != 'New Payment Verification' AND title != 'New Support Message' ORDER BY created_at DESC"
    );
} else {
    $pdo->prepare("UPDATE system_notifications SET is_read = 1 WHERE (target_role = ? OR target_role = 'all') AND title != 'New Support Message' AND is_read = 0")->execute([$userType]);
    $notifications = fetch_all(
        $pdo,
        "SELECT * FROM system_notifications WHERE (target_role = ? OR target_role = 'all') AND title != 'New Support Message' ORDER BY created_at DESC",
        [$userType]
    );
}

$skeletonType = 'notifications';
render_head('System Notifications | Betty Threads');
render_sidebar('system_notifications_all.php');
?>

<main class="content-shell">
    <?php render_topbar('Search notifications...'); ?>

    <div class="p-4 md:p-6 xl:p-8 max-w-[1000px] mx-auto">
        <div class="mb-6 md:mb-8 flex items-center justify-between">
            <div>
                <h1 class="text-3xl md:text-5xl font-bold mb-2">System Alerts</h1>
                <p class="text-secondary text-sm md:text-lg">View your history of system alerts and action requests.</p>
            </div>
            
        </div>

        <!-- Filter Tabs -->
        <div class="mb-6 flex flex-wrap items-center gap-1.5 sm:gap-2">
            <button type="button" onclick="filterSystemPageNotifications('all')" data-page-filter="all" class="sys-tab active px-3 py-1.5 sm:px-4 sm:py-2 rounded-xl text-xs sm:text-sm font-bold transition-all text-white bg-[#EC1760] shadow-xs">
                All
            </button>
            <button type="button" onclick="filterSystemPageNotifications('stock_alerts')" data-page-filter="stock_alerts" class="sys-tab px-3 py-1.5 sm:px-4 sm:py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all text-secondary bg-surface-container-low hover:bg-surface-container-high hover:text-on-surface">
                Stock Alerts
            </button>
            <?php if ($userType === 'staff'): ?>
            <button type="button" onclick="filterSystemPageNotifications('order_preparation')" data-page-filter="order_preparation" class="sys-tab px-3 py-1.5 sm:px-4 sm:py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all text-secondary bg-surface-container-low hover:bg-surface-container-high hover:text-on-surface">
                Order Preparation
            </button>
            <?php else: ?>
            <button type="button" onclick="filterSystemPageNotifications('online_payments')" data-page-filter="online_payments" class="sys-tab px-3 py-1.5 sm:px-4 sm:py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all text-secondary bg-surface-container-low hover:bg-surface-container-high hover:text-on-surface">
                Online Payments
            </button>
            <button type="button" onclick="filterSystemPageNotifications('orders')" data-page-filter="orders" class="sys-tab px-3 py-1.5 sm:px-4 sm:py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all text-secondary bg-surface-container-low hover:bg-surface-container-high hover:text-on-surface">
                Orders
            </button>
            <button type="button" onclick="filterSystemPageNotifications('customers')" data-page-filter="customers" class="sys-tab px-3 py-1.5 sm:px-4 sm:py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all text-secondary bg-surface-container-low hover:bg-surface-container-high hover:text-on-surface">
                Customers
            </button>
            <?php endif; ?>
        </div>

        <div class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
            <?php if ($notifications): ?>
                <div class="divide-y divide-outline-variant/10" id="systemNotificationsContainer">
                    <?php foreach ($notifications as $n): ?>
                        <?php
                            $t = strtolower($n['type'] ?? '');
                            $ti = strtolower($n['title'] ?? '');
                            $m = strtolower($n['message'] ?? '');
                            
                            // 1. Stock Alerts
                            if ($t === 'stock_alert' || $t === 'inventory' || $t === 'out_of_stock' || $t === 'low_stock' || $t === 'critical' || strpos($ti, 'stock') !== false || strpos($ti, 'inventory') !== false || strpos($ti, 'critical') !== false || strpos($m, 'stock') !== false || strpos($m, 'remaining') !== false || strpos($m, 'inventory') !== false) {
                                $cat = 'stock_alerts';

                            // 2. Order Preparation (for Staff)
                            } elseif ($userType === 'staff' && (strpos($ti, 'prepare') !== false || strpos($ti, 'preparation') !== false || strpos($m, 'prepare') !== false || strpos($m, 'preparation') !== false || strpos($ti, 'order') !== false || $t === 'order')) {
                                $cat = 'order_preparation';

                            // 3. Online Payments
                            } elseif ($t === 'payment' || strpos($ti, 'payment') !== false || strpos($ti, 'paid') !== false || strpos($m, 'submitted payment') !== false || strpos($m, 'verify payment') !== false) {
                                $cat = ($userType === 'staff') ? 'order_preparation' : 'online_payments';

                            // 4. Orders: New orders, order completed, order status updates, replacements, exchanges, returns
                            } elseif (
                                $t === 'order' || 
                                strpos($ti, 'order') !== false || 
                                strpos($ti, 'replacement') !== false || 
                                strpos($ti, 'exchange') !== false || 
                                strpos($ti, 'damage') !== false || 
                                strpos($ti, 'refund') !== false || 
                                strpos($ti, 'preparation') !== false || 
                                strpos($ti, 'fulfillment') !== false || 
                                strpos($ti, 'shipped') !== false || 
                                strpos($ti, 'delivered') !== false || 
                                strpos($ti, 'ready') !== false || 
                                strpos($m, 'order #') !== false || 
                                strpos($m, 'order ') !== false || 
                                strpos($m, 'confirmed receipt') !== false || 
                                strpos($m, 'prepared') !== false || 
                                strpos($m, 'preparing') !== false
                            ) {
                                $cat = ($userType === 'staff') ? 'order_preparation' : 'orders';

                            // 5. Customers: Customer registrations and account updates
                            } elseif (
                                $t === 'account' || 
                                $t === 'customer' || 
                                $t === 'deactivation' || 
                                strpos($ti, 'customer') !== false || 
                                strpos($ti, 'account') !== false || 
                                strpos($ti, 'registration') !== false || 
                                strpos($ti, 'registered') !== false || 
                                strpos($ti, 'profile') !== false || 
                                strpos($ti, 'user') !== false || 
                                strpos($m, 'account') !== false || 
                                strpos($m, 'registered') !== false || 
                                strpos($m, 'deactivate') !== false
                            ) {
                                $cat = 'customers';
                            } else {
                                $cat = ($userType === 'staff') ? 'order_preparation' : 'orders';
                            }

                            // ── Determine Icon and Visual Styling ─────────
                            $iconBg = 'bg-primary/10';
                            $iconColor = 'text-primary';
                            $icon = 'info';
                            $stockBadge = '';
                            $stockBadgeClass = '';
                            $stockTitleColor = '';

                            if ($t === 'stock_alert') {
                                $icon = 'inventory_2';
                                $titleUpper = strtoupper($n['title'] ?? '');
                                $msgUpper = strtoupper($n['message'] ?? '');

                                if (strpos($titleUpper, 'OUT OF STOCK') !== false || strpos($msgUpper, 'OUT OF STOCK') !== false) {
                                    $iconBg = 'bg-slate-100';
                                    $iconColor = 'text-slate-500';
                                    $stockBadge = 'OUT OF STOCK';
                                    $stockBadgeClass = 'bg-slate-200 text-slate-700';
                                    $stockTitleColor = 'text-slate-700 dark:text-slate-200';
                                } elseif (strpos($titleUpper, 'CRITICAL') !== false || strpos($msgUpper, 'CRITICAL') !== false) {
                                    $iconBg = 'bg-red-100';
                                    $iconColor = 'text-red-600';
                                    $stockBadge = 'CRITICAL STOCK';
                                    $stockBadgeClass = 'bg-red-100 text-red-700';
                                    $stockTitleColor = 'text-red-600 dark:text-red-400';
                                } else {
                                    // Low Stock
                                    $iconBg = 'bg-orange-100';
                                    $iconColor = 'text-orange-600';
                                    $stockBadge = 'LOW STOCK';
                                    $stockBadgeClass = 'bg-orange-100 text-orange-700';
                                    $stockTitleColor = 'text-orange-600 dark:text-orange-400';
                                }
                            } elseif (strpos($ti, 'completed') !== false) {
                                $icon = 'check_circle';
                                $iconBg = 'bg-emerald-100';
                                $iconColor = 'text-emerald-600';
                            } elseif ($t === 'payment' || strpos($ti, 'payment') !== false || strpos($ti, 'paid') !== false) {
                                $icon = 'payments';
                                $iconBg = 'bg-blue-100';
                                $iconColor = 'text-blue-600';
                            } elseif ($t === 'order' || strpos($ti, 'order') !== false) {
                                $icon = 'local_shipping';
                                $iconBg = 'bg-primary/10';
                                $iconColor = 'text-primary';
                            } elseif ($t === 'account' || $t === 'customer' || strpos($ti, 'customer') !== false) {
                                $icon = 'person';
                                $iconBg = 'bg-purple-100';
                                $iconColor = 'text-purple-600';
                            }

                            // ── Determine Destination Link ─────────
                            $link = '';
                            $saleCode = $n['related_id'] ?? '';
                            if ($t === 'stock_alert') {
                                $link = !empty($saleCode)
                                    ? 'view_inventory_item.php?id=' . (int)$saleCode
                                    : 'inventory.php';
                            } elseif ($t === 'account' || $t === 'deactivation' || stripos($ti, 'account deactivation') !== false) {
                                $link = 'accounts.php' . (!empty($saleCode) ? '?highlight=' . urlencode($saleCode) : '');
                            } elseif ($userType === 'admin') {
                                $params = [];
                                if (strpos($ti, 'exchange') !== false) {
                                    $params['replacement_type'] = 'exchange';
                                    $params['replacement_status'] = 'Awaiting In-Store Exchange';
                                    $params['view'] = 'all';
                                    if ($saleCode) $params['search'] = $saleCode;
                                } elseif (strpos($ti, 'damage') !== false || strpos($ti, 'damaged') !== false || strpos($ti, 'replacement') !== false) {
                                    $params['replacement_type'] = 'damage';
                                    $params['replacement_status'] = 'Awaiting In-Store Replacement';
                                    $params['view'] = 'all';
                                    if ($saleCode) $params['search'] = $saleCode;
                                } elseif (strpos($ti, 'refund') !== false) {
                                    $params['status'] = 'Refund Requested';
                                    $params['view'] = 'all';
                                    if ($saleCode) $params['search'] = $saleCode;
                                } elseif (strpos($ti, 'payment verification') !== false || strpos($ti, 'new payment') !== false || strpos($ti, 'new order') !== false) {
                                    $params['status'] = 'Pending';
                                    $params['view'] = 'active';
                                    if ($saleCode) $params['search'] = $saleCode;
                                } elseif ($t === 'order' || $t === 'payment' || strpos($ti, 'order') !== false) {
                                    $params['view'] = 'all';
                                    if ($saleCode) $params['search'] = $saleCode;
                                } else {
                                    if ($saleCode) $params['search'] = $saleCode;
                                }
                                $link = 'transactions.php' . (!empty($params) ? '?' . http_build_query($params) : '');
                            } else {
                                // staff
                                $link = 'staff_pickup_delivery.php' . (!empty($saleCode) ? '?search=' . urlencode($saleCode) : '');
                            }
                        ?>
                        <div class="system-notif-row p-6 md:p-8 hover:bg-surface-container-low transition-colors" data-category="<?= $cat ?>">
                            <div class="flex gap-4 md:gap-6">
                                <div class="w-12 h-12 rounded-2xl <?= $iconBg ?> flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined <?= $iconColor ?>">
                                        <?= $icon ?>
                                    </span>
                                </div>
                                <div class="flex-1">
                                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 mb-2">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h3 class="text-lg font-bold <?= $stockTitleColor ? e($stockTitleColor) : '' ?>">
                                                <?php if ($link): ?>
                                                    <a href="<?= e($link) ?>" class="hover:text-primary transition-colors"><?= e($n['title']) ?></a>
                                                <?php else: ?>
                                                    <?= e($n['title']) ?>
                                                <?php endif; ?>
                                            </h3>
                                            <?php if ($stockBadge): ?>
                                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $stockBadgeClass ?> uppercase">
                                                    <?= e($stockBadge) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-xs text-secondary font-medium">
                                            <?= date('M d, Y • g:i A', strtotime($n['created_at'])) ?>
                                        </span>
                                    </div>
                                    <p class="text-secondary leading-relaxed mb-4"><?= e($n['message']) ?></p>
                                    
                                    <?php if ($link): ?>
                                        <a href="<?= e($link) ?>" 
                                           class="inline-flex items-center gap-2 px-4 py-2 bg-surface-container-high rounded-xl text-xs font-bold hover:bg-primary hover:text-white transition-all">
                                            <span class="material-symbols-outlined text-sm">visibility</span>
                                            View Details
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div id="noFilteredSystemAlerts" class="hidden p-20 text-center">
                    <span class="material-symbols-outlined text-6xl text-slate-200 mb-4">notifications_off</span>
                    <p class="text-secondary font-medium">No notifications in this category.</p>
                </div>

                <!-- PAGINATION FOOTER -->
                <div id="sysNotifPagination" class="hidden flex flex-col sm:flex-row items-center justify-between gap-4 px-6 py-4 border-t border-outline-variant/10 bg-slate-50/50">
                    <div class="text-xs text-slate-500 font-medium" id="sysNotifPageInfo">
                        Showing <span class="font-bold text-slate-700" id="sysNotifRangeStart">1</span> to <span class="font-bold text-slate-700" id="sysNotifRangeEnd">10</span> of <span class="font-bold text-slate-700" id="sysNotifTotalCount">0</span> alerts
                    </div>
                    <div class="flex items-center gap-1" id="sysNotifPageButtons">
                        <!-- Dynamic page buttons injected by JS -->
                    </div>
                </div>
            <?php else: ?>
                <div class="p-20 text-center">
                    <span class="material-symbols-outlined text-6xl text-slate-200 mb-4">notifications_off</span>
                    <p class="text-secondary font-medium">You don't have any system notifications yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
let currentNotifFilter = 'all';
let currentNotifPage = 1;
const notifsPerPage = 10;

function renderNotifPagination() {
    const rows = Array.from(document.querySelectorAll('.system-notif-row'));
    const filteredRows = rows.filter(row => {
        return currentNotifFilter === 'all' || row.dataset.category === currentNotifFilter;
    });

    const totalCount = filteredRows.length;
    const totalPages = Math.max(1, Math.ceil(totalCount / notifsPerPage));

    if (currentNotifPage > totalPages) {
        currentNotifPage = totalPages;
    }
    if (currentNotifPage < 1) {
        currentNotifPage = 1;
    }

    const startIndex = (currentNotifPage - 1) * notifsPerPage;
    const endIndex = Math.min(startIndex + notifsPerPage, totalCount);

    // Hide all rows first
    rows.forEach(r => r.style.display = 'none');

    // Show only rows for current page
    filteredRows.slice(startIndex, endIndex).forEach(r => {
        r.style.display = '';
    });

    // Handle empty state
    const emptyBox = document.getElementById('noFilteredSystemAlerts');
    if (emptyBox) {
        if (totalCount === 0 && rows.length > 0) {
            emptyBox.classList.remove('hidden');
        } else {
            emptyBox.classList.add('hidden');
        }
    }

    // Pagination container
    const paginContainer = document.getElementById('sysNotifPagination');
    if (!paginContainer) return;

    if (totalCount <= notifsPerPage && totalCount <= 0) {
        paginContainer.classList.add('hidden');
        return;
    }

    paginContainer.classList.remove('hidden');

    // Update range labels
    const rangeStart = document.getElementById('sysNotifRangeStart');
    const rangeEnd = document.getElementById('sysNotifRangeEnd');
    const totalCountEl = document.getElementById('sysNotifTotalCount');
    if (rangeStart) rangeStart.textContent = totalCount > 0 ? (startIndex + 1).toLocaleString() : '0';
    if (rangeEnd) rangeEnd.textContent = endIndex.toLocaleString();
    if (totalCountEl) totalCountEl.textContent = totalCount.toLocaleString();

    // Render page buttons
    const btnContainer = document.getElementById('sysNotifPageButtons');
    if (!btnContainer) return;

    if (totalPages <= 1) {
        btnContainer.innerHTML = '';
        return;
    }

    let btnsHtml = '';

    // Previous Button
    const prevDisabled = (currentNotifPage <= 1);
    btnsHtml += `
        <button type="button" onclick="setNotifPage(${currentNotifPage - 1})" 
                class="w-9 h-9 rounded-xl border flex items-center justify-center transition text-slate-600 ${prevDisabled ? 'opacity-30 pointer-events-none border-slate-200' : 'border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5'}" 
                title="Previous Page">
            <span class="material-symbols-outlined text-lg">chevron_left</span>
        </button>
    `;

    // Numbered page links
    for (let p = 1; p <= totalPages; p++) {
        if (totalPages > 7) {
            if (p !== 1 && p !== totalPages && Math.abs(p - currentNotifPage) > 1) {
                if (p === 2 && currentNotifPage > 3) {
                    btnsHtml += `<span class="px-1 text-slate-400 text-xs">…</span>`;
                    continue;
                }
                if (p === totalPages - 1 && currentNotifPage < totalPages - 2) {
                    btnsHtml += `<span class="px-1 text-slate-400 text-xs">…</span>`;
                    continue;
                }
                if (Math.abs(p - currentNotifPage) > 1) {
                    continue;
                }
            }
        }

        const isActive = (p === currentNotifPage);
        btnsHtml += `
            <button type="button" onclick="setNotifPage(${p})" 
                    class="w-9 h-9 rounded-xl text-xs font-bold transition flex items-center justify-center ${isActive ? 'bg-[#EC1760] text-white shadow-xs' : 'border border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5'}">
                ${p}
            </button>
        `;
    }

    // Next Button
    const nextDisabled = (currentNotifPage >= totalPages);
    btnsHtml += `
        <button type="button" onclick="setNotifPage(${currentNotifPage + 1})" 
                class="w-9 h-9 rounded-xl border flex items-center justify-center transition text-slate-600 ${nextDisabled ? 'opacity-30 pointer-events-none border-slate-200' : 'border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5'}" 
                title="Next Page">
            <span class="material-symbols-outlined text-lg">chevron_right</span>
        </button>
    `;

    btnContainer.innerHTML = btnsHtml;
}

function setNotifPage(page) {
    currentNotifPage = page;
    renderNotifPagination();
    const container = document.getElementById('systemNotificationsContainer');
    if (container) {
        container.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function filterSystemPageNotifications(category) {
    currentNotifFilter = category;
    currentNotifPage = 1;

    const tabs = document.querySelectorAll('[data-page-filter]');
    tabs.forEach(tab => {
        if (tab.dataset.pageFilter === category) {
            tab.classList.add('active', 'text-white', 'bg-[#EC1760]', 'shadow-xs');
            tab.classList.remove('text-secondary', 'bg-surface-container-low', 'hover:bg-surface-container-high', 'hover:text-on-surface');
        } else {
            tab.classList.remove('active', 'text-white', 'bg-[#EC1760]', 'shadow-xs');
            tab.classList.add('text-secondary', 'bg-surface-container-low', 'hover:bg-surface-container-high', 'hover:text-on-surface');
        }
    });

    renderNotifPagination();
}

document.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(window.location.search);
    const filter = params.get('filter') || params.get('tab') || params.get('category') || 'all';
    const page = parseInt(params.get('page') || '1', 10);
    if (!isNaN(page) && page > 1) {
        currentNotifPage = page;
    }
    filterSystemPageNotifications(filter);
});
</script>

<?php render_footer(); ?>

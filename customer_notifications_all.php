<?php
require_once 'config/database.php';
require_once 'includes/layout.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

$user = current_user();
$userId = (int)($user['id'] ?? 0);

if (($user['user_type'] ?? '') !== 'customer') {
    header('Location: login.php?message=' . urlencode('Access denied.') . '&type=error');
    exit;
}

// Mark all non-chat notifications as read when visiting this page
$pdo->prepare("UPDATE customer_notifications SET is_read = 1 WHERE customer_id = ? AND title != 'Support Reply' AND is_read = 0")->execute([$userId]);

// Fetch all non-chat notifications
$notifications = fetch_all(
    $pdo,
    "SELECT * FROM customer_notifications WHERE customer_id = ? AND title != 'Support Reply' ORDER BY created_at DESC",
    [$userId]
);

$skeletonType = 'notifications';
render_head('All Notifications | Betty Threads');
render_sidebar('customer_notifications_all.php'); // Sidebar will highlight nothing or we can handle it
?>

<main class="content-shell">
    <?php render_topbar('Search notifications...'); ?>

    <div class="p-4 md:p-6 xl:p-8 max-w-[1000px] mx-auto">
        <div class="mb-6 md:mb-8 flex items-center justify-between">
            <div>
                <h1 class="text-3xl md:text-5xl font-bold mb-2">Notifications</h1>
                <p class="text-secondary text-sm md:text-lg">View your complete history of order updates and alerts.</p>
            </div>
            <span class="material-symbols-outlined text-5xl text-primary opacity-20">notifications</span>
        </div>

        <!-- Filter Tabs -->
        <div class="mb-6 flex flex-wrap items-center gap-1.5 sm:gap-2">
            <button type="button" onclick="filterCustomerPageNotifications('all')" data-cust-filter="all" class="cust-tab active px-3 py-1.5 sm:px-4 sm:py-2 rounded-xl text-xs sm:text-sm font-bold transition-all text-white bg-[#EC1760] shadow-xs">
                All
            </button>
            <button type="button" onclick="filterCustomerPageNotifications('orders')" data-cust-filter="orders" class="cust-tab px-3 py-1.5 sm:px-4 sm:py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all text-secondary bg-surface-container-low hover:bg-surface-container-high hover:text-on-surface">
                Orders
            </button>
            <button type="button" onclick="filterCustomerPageNotifications('online_payments')" data-cust-filter="online_payments" class="cust-tab px-3 py-1.5 sm:px-4 sm:py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all text-secondary bg-surface-container-low hover:bg-surface-container-high hover:text-on-surface">
                Online Payments
            </button>
        </div>

        <div class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
            <?php if ($notifications): ?>
                <div class="divide-y divide-outline-variant/10">
                    <?php foreach ($notifications as $n): ?>
                        <?php
                            $t  = strtolower($n['type']    ?? '');
                            $ti = strtolower($n['title']   ?? '');
                            $m  = strtolower($n['message'] ?? '');

                            // ── Category for tab filtering ──────────────────────────────
                            $cat = 'orders';
                            if ($t === 'payment' || strpos($ti, 'payment') !== false || strpos($m, 'payment') !== false || strpos($ti, 'paid') !== false) {
                                $cat = 'online_payments';
                            } elseif ($t === 'order' || $t === 'refund' || strpos($ti, 'order') !== false || strpos($m, 'order') !== false) {
                                $cat = 'orders';
                            }

                            // ── Icon, colour, badge per notification type/title ─────────
                            $icon        = 'package_2';
                            $iconBg      = 'bg-primary/10';
                            $iconColor   = 'text-primary';
                            $badge       = '';
                            $badgeClass  = '';

                            if ($ti === 'payment verified!' || ($t === 'payment' && strpos($ti, 'verified') !== false)) {
                                $icon       = 'check_circle';
                                $iconBg     = 'bg-emerald-100';
                                $iconColor  = 'text-emerald-600';
                                $badge      = 'Payment Verified ✓';
                                $badgeClass = 'bg-emerald-100 text-emerald-700';

                            } elseif ($ti === 'payment rejected' || ($t === 'payment' && strpos($ti, 'reject') !== false)) {
                                $icon       = 'cancel';
                                $iconBg     = 'bg-red-100';
                                $iconColor  = 'text-red-600';
                                $badge      = 'Payment Rejected ✗';
                                $badgeClass = 'bg-red-100 text-red-700';

                            } elseif (strpos($ti, 'payment') !== false || $t === 'payment') {
                                $icon       = 'payments';
                                $iconBg     = 'bg-blue-100';
                                $iconColor  = 'text-blue-600';
                                $badge      = 'Online Payment';
                                $badgeClass = 'bg-blue-100 text-blue-700';

                            } elseif ($ti === 'order preparing') {
                                $icon       = 'manufacturing';
                                $iconBg     = 'bg-amber-100';
                                $iconColor  = 'text-amber-600';
                                $badge      = 'Preparing';
                                $badgeClass = 'bg-amber-100 text-amber-700';

                            } elseif ($ti === 'order ready!' && strpos($m, 'delivery') !== false) {
                                $icon       = 'local_shipping';
                                $iconBg     = 'bg-indigo-100';
                                $iconColor  = 'text-indigo-600';
                                $badge      = 'Out for Delivery 🚚';
                                $badgeClass = 'bg-indigo-100 text-indigo-700';

                            } elseif ($ti === 'order ready!' && strpos($m, 'pick-up') !== false) {
                                $icon       = 'store';
                                $iconBg     = 'bg-violet-100';
                                $iconColor  = 'text-violet-600';
                                $badge      = 'Ready for Pick-up 🏬';
                                $badgeClass = 'bg-violet-100 text-violet-700';

                            } elseif ($ti === 'order ready!') {
                                $icon       = 'done_all';
                                $iconBg     = 'bg-teal-100';
                                $iconColor  = 'text-teal-600';
                                $badge      = 'Order Ready';
                                $badgeClass = 'bg-teal-100 text-teal-700';

                            } elseif ($t === 'refund' || strpos($ti, 'refund') !== false) {
                                $icon       = 'undo';
                                $iconBg     = 'bg-slate-100';
                                $iconColor  = 'text-slate-500';
                                $badge      = 'Refunded';
                                $badgeClass = 'bg-slate-100 text-slate-600';

                            } elseif (strpos($ti, 'received') !== false || strpos($ti, 'placed') !== false) {
                                $icon       = 'shopping_bag';
                                $iconBg     = 'bg-primary/10';
                                $iconColor  = 'text-primary';
                                $badge      = 'Order Received';
                                $badgeClass = 'bg-pink-100 text-pink-700';

                            } elseif (strpos($ti, 'replacement') !== false || strpos($ti, 'exchange') !== false) {
                                $icon       = 'swap_horiz';
                                $iconBg     = 'bg-orange-100';
                                $iconColor  = 'text-orange-600';
                                $badge      = 'Replacement / Exchange';
                                $badgeClass = 'bg-orange-100 text-orange-700';
                            }

                            $isUnread = !$n['is_read'];
                        ?>
                        <div class="customer-notif-row <?= $isUnread ? 'bg-primary/[0.03]' : '' ?> p-6 md:p-8 hover:bg-surface-container-low transition-colors" data-category="<?= $cat ?>">
                            <div class="flex gap-4 md:gap-6">
                                <!-- Icon -->
                                <div class="w-12 h-12 rounded-2xl <?= $iconBg ?> flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined <?= $iconColor ?>"><?= $icon ?></span>
                                </div>

                                <div class="flex-1 min-w-0">
                                    <!-- Title row -->
                                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-1 mb-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <?php if ($isUnread): ?>
                                                <span class="w-2 h-2 rounded-full bg-[#EC1760] inline-block shrink-0"></span>
                                            <?php endif; ?>
                                            <h3 class="text-base font-bold <?= $isUnread ? 'text-on-surface' : 'text-secondary' ?>">
                                                <?= e($n['title']) ?>
                                            </h3>
                                            <?php if ($badge): ?>
                                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $badgeClass ?>">
                                                    <?= htmlspecialchars($badge) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-xs text-secondary font-medium whitespace-nowrap shrink-0">
                                            <?= date('M d, Y • g:i A', strtotime($n['created_at'])) ?>
                                        </span>
                                    </div>

                                    <!-- Message -->
                                    <p class="text-sm text-secondary leading-relaxed mb-3 <?= $isUnread ? 'text-on-surface/80' : '' ?>">
                                        <?= e($n['message']) ?>
                                    </p>

                                    <!-- View Order link -->
                                    <?php if ($n['sale_code']): ?>
                                        <a href="customer_order.php?highlight=<?= e($n['sale_code']) ?>"
                                           class="inline-flex items-center gap-2 px-4 py-2 bg-surface-container-high rounded-xl text-xs font-bold hover:bg-primary hover:text-white transition-all">
                                            <span class="material-symbols-outlined text-sm">visibility</span>
                                            View Order Details
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div id="noFilteredCustomerAlerts" class="hidden p-20 text-center">
                    <span class="material-symbols-outlined text-6xl text-slate-200 mb-4">notifications_off</span>
                    <p class="text-secondary font-medium">No notifications in this category.</p>
                </div>
            <?php else: ?>
                <div class="p-20 text-center">
                    <span class="material-symbols-outlined text-6xl text-slate-200 mb-4">notifications_off</span>
                    <p class="text-secondary font-medium">You don't have any notifications yet.</p>
                    <a href="customer_product.php" class="text-primary font-bold hover:underline mt-2 inline-block">Start shopping</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
function filterCustomerPageNotifications(category) {
    const tabs = document.querySelectorAll('[data-cust-filter]');
    tabs.forEach(tab => {
        if (tab.dataset.custFilter === category) {
            tab.classList.add('active', 'text-white', 'bg-[#EC1760]', 'shadow-xs');
            tab.classList.remove('text-secondary', 'bg-surface-container-low', 'hover:bg-surface-container-high', 'hover:text-on-surface');
        } else {
            tab.classList.remove('active', 'text-white', 'bg-[#EC1760]', 'shadow-xs');
            tab.classList.add('text-secondary', 'bg-surface-container-low', 'hover:bg-surface-container-high', 'hover:text-on-surface');
        }
    });

    const rows = document.querySelectorAll('.customer-notif-row');
    let visibleCount = 0;
    rows.forEach(row => {
        if (category === 'all' || row.dataset.category === category) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    const emptyBox = document.getElementById('noFilteredCustomerAlerts');
    if (emptyBox) {
        if (visibleCount === 0 && rows.length > 0) {
            emptyBox.classList.remove('hidden');
        } else {
            emptyBox.classList.add('hidden');
        }
    }
}
</script>

<?php render_footer(); ?>

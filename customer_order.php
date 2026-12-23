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
    header('Location: login.php?message=' . urlencode('Access denied. Customer only.') . '&type=error&type_tab=customer');
    exit;
}

$dbUser = fetch_one(
    $pdo,
    "SELECT terms_accepted FROM users WHERE id = ? LIMIT 1",
    [$userId]
);

if (($user['user_type'] ?? '') === 'customer' && (int)($dbUser['terms_accepted'] ?? 0) !== 1) {
    header('Location: customer_terms.php');
    exit;
}

$customerColumn = 's.customer_id';
$orders = [];
$queryError = '';

try {
    $orders = fetch_all(
        $pdo,
        "SELECT t.*, s.sale_code, s.payment_method,
                (SELECT COUNT(*) FROM customer_requests cr WHERE cr.transaction_id = t.id AND cr.request_type = 'exchange' AND cr.status IN ('Pending', 'Under Review')) AS active_exchange_count,
                (SELECT COUNT(*) FROM customer_requests cr WHERE cr.transaction_id = t.id AND cr.request_type = 'damage' AND cr.status IN ('Pending', 'Under Review')) AS active_damage_count,
                (SELECT COUNT(*) FROM customer_requests cr WHERE cr.transaction_id = t.id) AS total_requests_count
         FROM transactions t
         LEFT JOIN sales s ON s.id = t.sale_id
         WHERE {$customerColumn} = ?
         ORDER BY t.transaction_date DESC, t.id DESC",
        [$userId]
    );
} catch (PDOException $e) {
    $queryError = $e->getMessage();
}

$totalOrders = count($orders);
$activeOrders = 0;

foreach ($orders as $row) {
    if (($row['fulfillment_status'] ?? '') !== 'Completed') {
        $activeOrders++;
    }
}

// Support AJAX partial reload of orders table without full page refresh
if (isset($_GET['partial']) && $_GET['partial'] === 'orders_table') {
    header('Content-Type: text/html; charset=UTF-8');
    ?>
    <!-- STATS_UPDATE:{"active":<?= (int)$activeOrders ?>,"total":<?= (int)$totalOrders ?>} -->
    <?php if ($orders): ?>
        <?php foreach ($orders as $order): 
            $rawCode = $order['sale_code'] ?? ('ORD-' . $order['id']);
            $idCode = preg_replace('/[^A-Za-z0-9_-]/', '', $rawCode);
            $status = $order['status'] ?? 'Pending';
            $fs = $order['fulfillment_status'] ?? '';
            $isActive = ($fs !== 'Completed');
        ?>
            <tr data-search-row id="order-<?= e($idCode) ?>" 
                data-sale-code="<?= e($rawCode) ?>" 
                data-active="<?= $isActive ? 'true' : 'false' ?>"
                data-status="<?= e($status) ?>"
                data-fulfillment="<?= e($fs) ?>"
                class="order-row border-b border-slate-100 hover:bg-slate-50/60 transition-colors duration-150">
                <td class="px-4 md:px-6 py-3 md:py-4 font-bold text-sm text-[#0B141B]">
                    <?= e($order['sale_code'] ?? ('ORD-' . $order['id'])) ?>
                </td>

                <td class="px-4 md:px-6 py-3 md:py-4 text-sm text-slate-500">
                    <?= e(date('M d, Y', strtotime($order['transaction_date'] ?? 'now'))) ?>
                </td>

                <td class="px-4 md:px-6 py-3 md:py-4">
                    <div class="flex flex-col gap-1">
                        <span class="text-sm text-slate-600"><?= e($order['payment_method'] ?? 'N/A') ?></span>
                        <?php if (!empty($order['reference_no'])): ?>
                            <button 
                                onclick="viewProof('<?= e($order['reference_no']) ?>', '<?= e($order['proof_path'] ?? '') ?>')"
                                class="text-[10px] text-primary font-bold hover:underline inline-flex items-center gap-0.5"
                            >
                                <span class="material-symbols-outlined text-sm">receipt_long</span>
                                View Proof
                            </button>
                        <?php endif; ?>
                    </div>
                </td>

                <td class="px-4 md:px-6 py-3 md:py-4 font-bold text-sm text-[#0B141B]">
                    <?= money($order['amount'] ?? 0) ?>
                </td>

                <td class="px-4 md:px-6 py-3 md:py-4">
                    <div class="flex flex-col gap-1.5">
                        <span class="status-pill <?= status_badge($order['status'] ?? 'Pending') ?>">
                            <?= e($order['status'] ?? 'Pending') ?>
                        </span>

                        <?php
                        $fs = $order['fulfillment_status'] ?? '';
                        $isDelivery = ($order['shipping_method'] ?? '') === 'delivery';

                        if ($order['status'] === 'Verified' && $fs === 'Preparing'):
                        ?>
                            <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-amber-600 bg-amber-50 rounded-full px-2 py-0.5">
                                <span class="material-symbols-outlined text-xs">manufacturing</span>
                                Preparing your order...
                            </span>
                        <?php elseif ($order['status'] === 'Verified' && $fs === 'Ready'): ?>
                            <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-violet-700 bg-violet-50 rounded-full px-2 py-0.5">
                                <span class="material-symbols-outlined text-xs"><?= $isDelivery ? 'local_shipping' : 'storefront' ?></span>
                                <?= $isDelivery ? 'Out for Delivery!' : 'Ready for Pick-up!' ?>
                            </span>
                        <?php elseif ($order['status'] === 'Verified' && $fs === 'Completed'): ?>
                            <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-700 bg-emerald-50 rounded-full px-2 py-0.5">
                                <span class="material-symbols-outlined text-xs">check_circle</span>
                                Order Received
                            </span>
                        <?php elseif ($order['status'] === 'Rejected' && !empty($order['rejection_reason'])): ?>
                            <p class="text-[10px] text-red-500 font-medium italic max-w-[150px]">
                                Reason: <?= e($order['rejection_reason']) ?>
                            </p>
                        <?php elseif ($order['status'] === 'Refunded'): ?>
                            <p class="text-[10px] text-amber-600 font-medium italic max-w-[150px]">
                                Order cancelled. Refund issued.
                            </p>
                            <?php if (!empty($order['rejection_reason'])): ?>
                                <p class="text-[10px] text-slate-500 italic max-w-[150px]">
                                    <?= e($order['rejection_reason']) ?>
                                </p>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php
                        $replStatus = $order['replacement_status'] ?? '';
                        if ($replStatus === 'Awaiting In-Store Exchange'):
                        ?>
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-blue-700 bg-blue-50 border border-blue-200/80 rounded-full px-2.5 py-0.5 shadow-sm">
                                <span class="material-symbols-outlined text-xs text-blue-600">sync</span>
                                Awaiting In-Store Exchange
                            </span>
                        <?php elseif ($replStatus === 'Awaiting In-Store Replacement'): ?>
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#EC1760] bg-pink-50 border border-pink-200/80 rounded-full px-2.5 py-0.5 shadow-sm">
                                <span class="material-symbols-outlined text-xs text-[#EC1760]">assignment_late</span>
                                Awaiting In-Store Replacement
                            </span>
                        <?php elseif ($replStatus === 'Replacement Completed'): ?>
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/80 rounded-full px-2.5 py-0.5 shadow-sm">
                                <span class="material-symbols-outlined text-xs text-emerald-600">task_alt</span>
                                Replacement Completed
                            </span>
                        <?php endif; ?>
                    </div>
                </td>
                <td class="px-4 md:px-6 py-3 md:py-4 text-right">
                    <div class="flex items-center justify-end gap-2">
                        <button 
                            onclick="viewOrderDetails('<?= e($order['sale_code']) ?>', '<?= (int)$order['id'] ?>')"
                            class="text-primary hover:text-primary-container font-bold text-xs inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl hover:bg-primary/5 transition"
                        >
                            <span class="material-symbols-outlined text-base">visibility</span>
                            View Items
                        </button>

                        <?php
                        $fs = $order['fulfillment_status'] ?? '';
                        $isReceived = ($order['status'] === 'Verified' && $fs === 'Completed');
                        $canRequestPostOrder = $isReceived && !in_array($order['status'], ['Refunded', 'Refund Requested'], true);
                        ?>

                        <!-- Kebab Menu Trigger -->
                        <div class="relative inline-block text-left customer-kebab-container">
                            <button 
                                type="button" 
                                class="customer-kebab-btn w-8 h-8 rounded-full bg-slate-100 hover:bg-primary/10 hover:text-primary text-slate-600 flex items-center justify-center transition"
                                data-tx-id="<?= (int)$order['id'] ?>"
                                data-sale-code="<?= e($order['sale_code']) ?>"
                                data-is-received="<?= $isReceived ? '1' : '0' ?>"
                                data-can-request="<?= $canRequestPostOrder ? '1' : '0' ?>"
                                data-has-refund="<?= ($order['status'] === 'Refunded' && !empty($order['refund_reference_no'])) ? '1' : '0' ?>"
                                data-refund-ref="<?= e($order['refund_reference_no'] ?? '') ?>"
                                data-refund-proof="<?= e($order['refund_proof_path'] ?? '') ?>"
                                data-is-rejected="<?= ($order['status'] === 'Rejected') ? '1' : '0' ?>"
                                data-is-ready="<?= ($order['status'] === 'Verified' && $fs === 'Ready') ? '1' : '0' ?>"
                                title="Order Options"
                            >
                                <span class="material-symbols-outlined text-lg">more_vert</span>
                            </button>
                        </div>
                    </div>

                    <?php if ($order['status'] === 'Verified' && $fs === 'Ready'): ?>
                        <div class="mt-2 flex justify-end">
                            <form action="actions/customer_order_received.php" method="POST"
                                  class="inline-block order-received-form">
                                <input type="hidden" name="txn_id" value="<?= (int)$order['id'] ?>">
                                <button type="submit"
                                    class="order-received-btn px-3 py-1.5 bg-emerald-600 text-white rounded-lg font-bold text-[10px] hover:bg-emerald-700 transition flex items-center gap-1 shadow-md shadow-emerald-500/20">
                                    <span class="material-symbols-outlined text-xs">check_circle</span>
                                    Order Received
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr>
            <td colspan="6" class="px-4 md:px-6 py-10 text-center text-secondary text-sm">
                No orders found.
            </td>
        </tr>
    <?php endif; ?>
    <?php
    exit;
}

$skeletonType = 'table';
render_head('Customer Orders | Betty Threads');
render_sidebar('customer_order.php');
?>

<main class="content-shell">
<?php render_topbar('Search orders...', true); ?>

    <div class="p-4 md:p-6 xl:p-8 max-w-[1380px] mx-auto">
        <?php 
        $flashMsg = (string)($_GET['message'] ?? '');
        $flashType = $_GET['type'] ?? 'success';
        $isOrderReceivedSuccess = ($flashType === 'success' && (
            stripos($flashMsg, 'order has been marked as received') !== false ||
            stripos($flashMsg, 'Order successfully marked as received') !== false
        ));
        $isCheckoutSuccess = ($flashType === 'success' && (
            stripos($flashMsg, 'Transaction completed successfully') !== false ||
            stripos($flashMsg, 'order has been placed successfully') !== false
        ));
        if ($isOrderReceivedSuccess): 
            // Suppress the default full modal for order received success, and display green toast
        ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    if (typeof showOrderReceivedToast === 'function') {
                        showOrderReceivedToast('Order successfully marked as received!');
                    }
                    if (window.history.replaceState) {
                        const url = new URL(window.location.href);
                        url.searchParams.delete('message');
                        url.searchParams.delete('type');
                        window.history.replaceState({}, document.title, url.toString());
                    }
                });
            </script>
        <?php elseif ($isCheckoutSuccess): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    if (typeof showCheckoutSuccessToast === 'function') {
                        showCheckoutSuccessToast('Transaction Successful!', 'Your order has been placed successfully.');
                    }
                    if (window.history.replaceState) {
                        const url = new URL(window.location.href);
                        url.searchParams.delete('message');
                        url.searchParams.delete('type');
                        window.history.replaceState({}, document.title, url.toString());
                    }
                });
            </script>
        <?php else: ?>
            <?php render_flash(); ?>
        <?php endif; ?>

        <?php if ($queryError): ?>
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 text-red-700 px-4 py-3">
                Query error: <?= e($queryError) ?><br>
                Update <strong>$customerColumn</strong> in <strong>customer_order.php</strong> to the correct database column.
            </div>
        <?php endif; ?>

        <!-- HEADER -->
        <div class="mb-8 md:mb-12 flex flex-col md:flex-row md:items-end justify-between gap-4 md:gap-6">
            <div class="max-w-2xl">
               
                <h1 class="text-3xl md:text-5xl font-bold mb-3 md:mb-4">Order History</h1>
               
            </div>

            <div class="flex flex-col xl:flex-row gap-4 items-center">
                <!-- Filter Bar -->
                <div class="flex flex-wrap bg-surface-container-low p-1 rounded-2xl gap-1" data-no-morph>
                    <button data-filter="active" class="filter-btn px-4 py-2 rounded-xl text-xs font-bold text-secondary hover:text-on-surface transition-all">Active</button>
                    <button data-filter="completed" class="filter-btn px-4 py-2 rounded-xl text-xs font-bold text-secondary hover:text-on-surface transition-all">Completed</button>
                    <button data-filter="cancelled" class="filter-btn px-4 py-2 rounded-xl text-xs font-bold text-secondary hover:text-on-surface transition-all">Cancelled</button>
                    <button data-filter="all" class="filter-btn px-4 py-2 rounded-xl text-xs font-bold bg-white text-on-surface shadow-sm transition-all">All</button>
                </div>

                <a href="customer_product.php"
                   class="px-4 md:px-8 py-3 bg-[#EC1760] hover:bg-[#d61355] text-white rounded-full text-sm md:text-base font-bold text-center shadow-lg shadow-[#EC1760]/20 hover:scale-[1.01] active:scale-95 transition-all">
                    Browse Products
                </a>
            </div>
        </div>

        <!-- STATS -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8 md:mb-12">
            <div class="metric-card border-l-4 border-emerald-500 bg-surface-container-low rounded-xl p-4 md:p-6">
                <span class="text-[10px] uppercase text-secondary font-bold">Active Orders</span>
                <h3 id="statActiveOrders" class="text-xl md:text-2xl font-bold mt-2"><?= (int)$activeOrders ?></h3>
            </div>

            <div class="metric-card border-l-4 border-primary bg-surface-container-low rounded-xl p-4 md:p-6">
                <span class="text-[10px] uppercase text-secondary font-bold">Total Orders</span>
                <h3 id="statTotalOrders" class="text-xl md:text-2xl font-bold mt-2"><?= (int)$totalOrders ?></h3>
            </div>

            <div class="metric-card border-l-4 border-amber-500 bg-surface-container-low rounded-xl p-4 md:p-6">
                <span class="text-[10px] uppercase text-secondary font-bold">Profile</span>
                <h3 class="text-xl md:text-2xl font-bold mt-2"><?= e($user['full_name'] ?? 'Customer') ?></h3>
            </div>
        </div>

        <!-- TABLE -->
        <div class="panel bg-white rounded-2xl border border-slate-100 overflow-hidden">
            <div class="bg-white rounded-xl overflow-hidden">

                <div class="px-5 py-4 md:px-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100">
                    <h2 class="text-lg md:text-xl font-bold text-[#0B141B]">Order List</h2>
                </div>

                <div class="overflow-x-auto" data-no-morph>
                    <table class="w-full text-left">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/50">
                                <th class="px-4 md:px-6 py-3 text-[10px] uppercase text-secondary font-bold">Order ID</th>
                                <th class="px-4 md:px-6 py-3 text-[10px] uppercase text-secondary font-bold">Date</th>
                                <th class="px-4 md:px-6 py-3 text-[10px] uppercase text-secondary font-bold">Payment</th>
                                <th class="px-4 md:px-6 py-3 text-[10px] uppercase text-secondary font-bold">Amount</th>
                                <th class="px-4 md:px-6 py-3 text-[10px] uppercase text-secondary font-bold">Status</th>
                                <th class="px-4 md:px-6 py-3 text-[10px] uppercase text-secondary font-bold text-right">Action</th>
                            </tr>
                        </thead>

                        <tbody id="ordersTableBody">
                            <?php if ($orders): ?>
                                <?php foreach ($orders as $order): 
                                    $rawCode = $order['sale_code'] ?? ('ORD-' . $order['id']);
                                    $idCode = preg_replace('/[^A-Za-z0-9_-]/', '', $rawCode);
                                    $status = $order['status'] ?? 'Pending';
                                    $fs = $order['fulfillment_status'] ?? '';
                                    // Archived only when 'Completed' (which means Order Received).
                                    $isActive = ($fs !== 'Completed');
                                ?>
                                    <tr data-search-row id="order-<?= e($idCode) ?>" 
                                        data-sale-code="<?= e($rawCode) ?>" 
                                        data-active="<?= $isActive ? 'true' : 'false' ?>"
                                        data-status="<?= e($status) ?>"
                                        data-fulfillment="<?= e($fs) ?>"
                                        class="order-row border-b border-slate-100 hover:bg-slate-50/60 transition-colors duration-150">
                                        <td class="px-4 md:px-6 py-3 md:py-4 font-bold text-sm text-[#0B141B]">
                                            <?= e($order['sale_code'] ?? ('ORD-' . $order['id'])) ?>
                                        </td>

                                        <td class="px-4 md:px-6 py-3 md:py-4 text-sm text-slate-500">
                                            <?= e(date('M d, Y', strtotime($order['transaction_date'] ?? 'now'))) ?>
                                        </td>

                                        <td class="px-4 md:px-6 py-3 md:py-4">
                                            <div class="flex flex-col gap-1">
                                                <span class="text-sm text-slate-600"><?= e($order['payment_method'] ?? 'N/A') ?></span>
                                                <?php if (!empty($order['reference_no'])): ?>
                                                    <button 
                                                        onclick="viewProof('<?= e($order['reference_no']) ?>', '<?= e($order['proof_path'] ?? '') ?>')"
                                                        class="text-[10px] text-primary font-bold hover:underline inline-flex items-center gap-0.5"
                                                    >
                                                        <span class="material-symbols-outlined text-sm">receipt_long</span>
                                                        View Proof
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>

                                        <td class="px-4 md:px-6 py-3 md:py-4 font-bold text-sm text-[#0B141B]">
                                            <?= money($order['amount'] ?? 0) ?>
                                        </td>

                                        <td class="px-4 md:px-6 py-3 md:py-4">
                                            <div class="flex flex-col gap-1.5">
                                                <span class="status-pill <?= status_badge($order['status'] ?? 'Pending') ?>">
                                                    <?= e($order['status'] ?? 'Pending') ?>
                                                </span>

                                                <?php
                                                $fs = $order['fulfillment_status'] ?? '';
                                                $isDelivery = ($order['shipping_method'] ?? '') === 'delivery';

                                                if ($order['status'] === 'Verified' && $fs === 'Preparing'):
                                                ?>
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-amber-600 bg-amber-50 rounded-full px-2 py-0.5">
                                                        <span class="material-symbols-outlined text-xs">manufacturing</span>
                                                        Preparing your order...
                                                    </span>
                                                <?php elseif ($order['status'] === 'Verified' && $fs === 'Ready'): ?>
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-violet-700 bg-violet-50 rounded-full px-2 py-0.5">
                                                        <span class="material-symbols-outlined text-xs"><?= $isDelivery ? 'local_shipping' : 'storefront' ?></span>
                                                        <?= $isDelivery ? 'Out for Delivery!' : 'Ready for Pick-up!' ?>
                                                    </span>
                                                <?php elseif ($order['status'] === 'Verified' && $fs === 'Completed'): ?>
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-700 bg-emerald-50 rounded-full px-2 py-0.5">
                                                        <span class="material-symbols-outlined text-xs">check_circle</span>
                                                        Order Received
                                                    </span>
                                                <?php elseif ($order['status'] === 'Rejected' && !empty($order['rejection_reason'])): ?>
                                                    <p class="text-[10px] text-red-500 font-medium italic max-w-[150px]">
                                                        Reason: <?= e($order['rejection_reason']) ?>
                                                    </p>
                                                <?php elseif ($order['status'] === 'Refunded'): ?>
                                                    <p class="text-[10px] text-amber-600 font-medium italic max-w-[150px]">
                                                        Order cancelled. Refund issued.
                                                    </p>
                                                    <?php if (!empty($order['rejection_reason'])): ?>
                                                        <p class="text-[10px] text-slate-500 italic max-w-[150px]">
                                                            <?= e($order['rejection_reason']) ?>
                                                        </p>
                                                    <?php endif; ?>
                                                <?php endif; ?>

                                                <?php
                                                $replStatus = $order['replacement_status'] ?? '';
                                                if ($replStatus === 'Awaiting In-Store Exchange'):
                                                ?>
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-blue-700 bg-blue-50 border border-blue-200/80 rounded-full px-2.5 py-0.5 shadow-sm">
                                                        <span class="material-symbols-outlined text-xs text-blue-600">sync</span>
                                                        Awaiting In-Store Exchange
                                                    </span>
                                                <?php elseif ($replStatus === 'Awaiting In-Store Replacement'): ?>
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#EC1760] bg-pink-50 border border-pink-200/80 rounded-full px-2.5 py-0.5 shadow-sm">
                                                        <span class="material-symbols-outlined text-xs text-[#EC1760]">assignment_late</span>
                                                        Awaiting In-Store Replacement
                                                    </span>
                                                <?php elseif ($replStatus === 'Replacement Completed'): ?>
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/80 rounded-full px-2.5 py-0.5 shadow-sm">
                                                        <span class="material-symbols-outlined text-xs text-emerald-600">task_alt</span>
                                                        Replacement Completed
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="px-4 md:px-6 py-3 md:py-4 text-right">
                                            <div class="flex items-center justify-end gap-2">
                                                <button 
                                                    onclick="viewOrderDetails('<?= e($order['sale_code']) ?>', '<?= (int)$order['id'] ?>')"
                                                    class="text-primary hover:text-primary-container font-bold text-xs inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl hover:bg-primary/5 transition"
                                                >
                                                    <span class="material-symbols-outlined text-base">visibility</span>
                                                    View Items
                                                </button>

                                                <?php
                                                $fs = $order['fulfillment_status'] ?? '';
                                                $isReceived = ($order['status'] === 'Verified' && $fs === 'Completed');
                                                $canRequestPostOrder = $isReceived && !in_array($order['status'], ['Refunded', 'Refund Requested'], true);
                                                ?>

                                                <!-- Kebab Menu Trigger -->
                                                <div class="relative inline-block text-left customer-kebab-container">
                                                    <button 
                                                        type="button" 
                                                        class="customer-kebab-btn w-8 h-8 rounded-full bg-slate-100 hover:bg-primary/10 hover:text-primary text-slate-600 flex items-center justify-center transition"
                                                        data-tx-id="<?= (int)$order['id'] ?>"
                                                        data-sale-code="<?= e($order['sale_code']) ?>"
                                                        data-is-received="<?= $isReceived ? '1' : '0' ?>"
                                                        data-can-request="<?= $canRequestPostOrder ? '1' : '0' ?>"
                                                        data-has-refund="<?= ($order['status'] === 'Refunded' && !empty($order['refund_reference_no'])) ? '1' : '0' ?>"
                                                        data-refund-ref="<?= e($order['refund_reference_no'] ?? '') ?>"
                                                        data-refund-proof="<?= e($order['refund_proof_path'] ?? '') ?>"
                                                        data-is-rejected="<?= ($order['status'] === 'Rejected') ? '1' : '0' ?>"
                                                        data-is-ready="<?= ($order['status'] === 'Verified' && $fs === 'Ready') ? '1' : '0' ?>"
                                                        title="Order Options"
                                                    >
                                                        <span class="material-symbols-outlined text-lg">more_vert</span>
                                                    </button>
                                                </div>
                                            </div>

                                            <?php if ($order['status'] === 'Verified' && $fs === 'Ready'): ?>
                                                <div class="mt-2 flex justify-end">
                                                    <form action="actions/customer_order_received.php" method="POST"
                                                          class="inline-block order-received-form">
                                                        <input type="hidden" name="txn_id" value="<?= (int)$order['id'] ?>">
                                                        <button type="submit"
                                                            class="order-received-btn px-3 py-1.5 bg-emerald-600 text-white rounded-lg font-bold text-[10px] hover:bg-emerald-700 transition flex items-center gap-1 shadow-md shadow-emerald-500/20">
                                                            <span class="material-symbols-outlined text-xs">check_circle</span>
                                                            Order Received
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="px-4 md:px-6 py-10 text-center text-secondary text-sm">
                                        No orders found.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div id="orderPaginationContainer" class="px-5 py-4 md:px-6 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <p id="statShowingOrders" class="text-xs text-secondary font-medium shrink-0">Showing <?= (int)$totalOrders ?> order(s)</p>
                    <div id="orderPaginationControls" class="flex items-center gap-1.5 flex-wrap justify-center"></div>
                </div>

            </div>
        </div>

    </div>

    <!-- ORDER DETAILS MODAL -->
    <div id="orderDetailsModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-950/60 px-4">
        <div class="w-full max-w-2xl rounded-3xl bg-white shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="flex items-center justify-between px-6 py-5 border-b border-slate-200">
                <h3 class="text-xl font-bold">Order Details: <span id="modalSaleCode" class="text-primary"></span></h3>
                <button type="button" onclick="closeDetailsModal()" class="text-slate-500 hover:text-slate-800 text-2xl leading-none">&times;</button>
            </div>

            <div id="orderDetailsContent" class="p-6 overflow-y-auto">
                <!-- Items will be injected here -->
                <div class="flex justify-center py-10">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
                </div>
            </div>

            <div class="p-6 border-t border-slate-200 bg-slate-50 flex justify-end">
                <button type="button" onclick="closeDetailsModal()" class="px-6 py-2.5 bg-white border border-slate-300 rounded-xl font-bold text-slate-700 hover:bg-slate-100 transition">Close</button>
            </div>
        </div>
    </div>

    <!-- PROOF PREVIEW MODAL -->
    <div id="proofModal" class="fixed inset-0 z-[110] hidden items-center justify-center bg-slate-950/60 px-4">
        <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-xl font-bold">Payment Proof</h3>
                <button onclick="closeProofModal()" class="text-2xl">&times;</button>
            </div>
            <div class="p-6">
                <div class="mb-4">
                    <p class="text-xs uppercase font-bold text-secondary mb-1">Reference Number</p>
                    <p id="proofRef" class="text-lg font-mono font-bold text-primary"></p>
                </div>
                <div id="proofImageContainer" class="rounded-xl overflow-hidden border border-slate-200 bg-slate-50">
                    <img id="proofImg" src="" class="w-full h-auto max-h-[400px] object-contain">
                </div>
                <div id="noProofMsg" class="hidden text-center py-10 text-secondary italic text-sm">
                    No photo attachment found.
                </div>
            </div>
            <div class="p-6 bg-slate-50 flex justify-end">
                <button onclick="closeProofModal()" class="px-6 py-2 bg-white border rounded-xl font-bold">Close</button>
            </div>
        </div>
    </div>

    <!-- RESEND MODAL -->
    <div id="resendModal" class="fixed inset-0 z-[110] hidden items-center justify-center bg-slate-950/60 px-4">
        <div class="w-full max-w-lg rounded-3xl bg-white shadow-2xl overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-xl font-bold">Resend Payment Proof</h3>
                <button onclick="closeResendModal()" class="text-2xl">&times;</button>
            </div>
            <form action="actions/customer_resend_payment.php" method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
                <input type="hidden" name="transaction_id" id="resendTxId">
                <input type="hidden" name="sale_code" id="resendSaleCode">
                
                <div>
                    <label class="block text-sm font-bold mb-2">New Reference Number</label>
                    <input type="text" name="reference_no" maxlength="21" required oninput="this.value = this.value.replace(/[^a-zA-Z0-9]/g, '').slice(0, 21);" class="w-full px-4 py-3 border rounded-xl" placeholder="Enter GCash Reference Number (Max 21 chars)">
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">New Proof of Payment Photo</label>
                    
                    <div id="resendPreviewContainer" class="hidden relative w-full aspect-video rounded-xl overflow-hidden border-2 border-dashed border-primary/30 bg-slate-50 mb-3">
                        <img id="resendPreviewImg" src="" class="w-full h-full object-contain">
                    </div>

                    <input type="file" name="proof_of_payment" id="resendInput" accept=".jpg,.jpeg,.png" required class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20">
                </div>

                <div class="pt-4 flex gap-3">
                    <button type="submit" class="flex-1 px-6 py-3 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold rounded-xl shadow-lg shadow-[#EC1760]/20 transition">Update & Resend</button>
                    <button type="button" onclick="closeResendModal()" class="px-6 py-3 bg-white border rounded-xl font-bold">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- REFUND REQUEST MODAL -->
    <div id="refundRequestModal" class="fixed inset-0 z-[110] hidden items-center justify-center bg-slate-950/60 px-4">
        <div class="w-full max-w-lg rounded-3xl bg-white shadow-2xl overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="text-xl font-bold text-red-600">Request Refund</h3>
                    <p class="text-sm text-slate-500 mt-0.5">Order: <span id="refundReqSaleCode" class="font-bold text-slate-700"></span></p>
                </div>
                <button onclick="closeRefundRequestModal()" class="text-2xl text-slate-400 hover:text-slate-700">&times;</button>
            </div>
            <form action="actions/customer_request_refund.php" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
                <input type="hidden" name="id" id="refundReqTxId">

                <div>
                    <label class="block text-sm font-semibold mb-1.5">Refund Item & Receipt Proof <span class="text-red-500">*</span></label>
                    <div class="flex flex-col items-center justify-center w-full min-h-[9rem] border-2 border-dashed border-red-200 rounded-2xl cursor-pointer hover:bg-red-50 transition relative overflow-hidden" id="refundReqDropzone" onclick="document.getElementById('refundReqInput').click()">
                        <div id="refundReqLabel" class="flex flex-col items-center gap-1 text-red-500 text-sm font-medium p-4">
                            <span class="material-symbols-outlined text-3xl">upload_file</span>
                            Click to upload refund proof (Multiple)
                        </div>
                        <div id="refundReqPreviewContainer" class="hidden w-full p-2 grid grid-cols-3 gap-2 bg-white" onclick="event.stopPropagation()"></div>
                        <input type="file" name="proof[]" accept="image/*" class="hidden" id="refundReqInput" required multiple>
                    </div>
                    <p class="text-[10px] text-secondary mt-1">Upload photos of the item or receipt (Max 3)</p>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1.5">Reason:</label>
                    <textarea 
                        name="reason"
                        required
                        rows="3" 
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-red-500/20 focus:border-red-500 outline-none transition"
                        placeholder="e.g. Item is defective, received wrong product..."
                    ></textarea>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="flex-1 px-6 py-3 bg-red-500 text-white font-bold rounded-xl hover:bg-red-600 transition shadow-md">Confirm Refund Request</button>
                    <button type="button" onclick="closeRefundRequestModal()" class="px-6 py-3 bg-white border rounded-xl font-bold text-slate-700">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EXCHANGE REQUEST MODAL -->
    <div id="exchangeRequestModal" class="fixed inset-0 z-[110] hidden items-center justify-center bg-slate-950/60 px-4">
        <div class="w-full max-w-lg rounded-3xl bg-white shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="px-6 py-5 border-b border-slate-200 flex items-center justify-between shrink-0 bg-blue-50/50">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-xl">sync</span>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-slate-900">Request Size / Color Exchange</h3>
                        <p class="text-xs text-slate-500 font-medium">Order: <span id="exchangeReqSaleCode" class="font-bold text-slate-700"></span></p>
                    </div>
                </div>
                <button type="button" onclick="closeExchangeModal()" class="text-2xl text-slate-400 hover:text-slate-700">&times;</button>
            </div>

            <!-- Notice Banner -->
            <div class="p-4 mx-6 mt-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs leading-relaxed flex items-start gap-2.5">
                <span class="material-symbols-outlined text-amber-600 text-lg shrink-0 mt-0.5">storefront</span>
                <div>
                    <strong class="font-bold">Important Store Policy:</strong> All exchanges must be completed <strong>in person at our physical store</strong>. Submitting this request allows our team to review availability, but does <strong>not guarantee approval</strong> until verified in store with the original receipt and unworn item.
                </div>
            </div>

            <form action="actions/customer_submit_request.php" method="POST" class="p-6 space-y-4 overflow-y-auto">
                <input type="hidden" name="transaction_id" id="exchangeTxId">
                <input type="hidden" name="sale_code" id="exchangeSaleCodeInput">
                <input type="hidden" name="request_type" value="exchange">

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Select Item to Exchange <span class="text-red-500">*</span>
                    </label>
                    <select name="product_id" id="exchangeItemSelect" required class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm font-semibold focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none">
                        <option value="">Loading items from order...</option>
                    </select>
                    <input type="hidden" name="sale_item_id" id="exchangeSaleItemId">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Requested Color <span class="text-red-500">*</span>
                        </label>
                        <select name="requested_color" id="exchangeReqColor" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none disabled:bg-slate-50 disabled:text-slate-400" disabled>
                            <option value="">Select item first</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Requested Size <span class="text-red-500">*</span>
                        </label>
                        <select name="requested_size" id="exchangeReqSize" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none disabled:bg-slate-50 disabled:text-slate-400" disabled>
                            <option value="">Select item first</option>
                        </select>
                    </div>
                </div>

                <div id="exchangeVariantStockHint" class="hidden text-xs px-3.5 py-2.5 rounded-xl border"></div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Reason for Exchange <span class="text-red-500">*</span>
                    </label>
                    <textarea name="exchange_reason" required rows="3" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none" placeholder="Explain why you would like to exchange this item (e.g. too tight, preferred different color)..."></textarea>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit" id="exchangeSubmitBtn" class="flex-1 px-6 py-3.5 bg-blue-600 hover:bg-blue-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-bold rounded-xl shadow-lg shadow-blue-500/20 transition text-sm">
                        Submit Exchange Request
                    </button>
                    <button type="button" onclick="closeExchangeModal()" class="px-6 py-3.5 bg-white border border-slate-200 rounded-xl font-bold text-slate-700 hover:bg-slate-50 text-sm">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- DAMAGED ITEM REPORT MODAL -->
    <div id="damageReportModal" class="fixed inset-0 z-[110] hidden items-center justify-center bg-slate-950/60 px-4">
        <div class="w-full max-w-lg rounded-3xl bg-white shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="px-6 py-5 border-b border-slate-200 flex items-center justify-between shrink-0 bg-red-50/50">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-xl">assignment_late</span>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-slate-900">Report Damaged Item</h3>
                        <p class="text-xs text-slate-500 font-medium">Order: <span id="damageReqSaleCode" class="font-bold text-slate-700"></span></p>
                    </div>
                </div>
                <button type="button" onclick="closeDamageModal()" class="text-2xl text-slate-400 hover:text-slate-700">&times;</button>
            </div>

            <!-- Notice Banner -->
            <div class="p-4 mx-6 mt-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs leading-relaxed flex items-start gap-2.5">
                <span class="material-symbols-outlined text-amber-600 text-lg shrink-0 mt-0.5">storefront</span>
                <div>
                    <strong class="font-bold">Important Store Policy:</strong> All replacements or exchanges for damaged items must be inspected and completed <strong>in person at our physical store</strong>. Submitting this report alerts management for review, but does <strong>not guarantee approval</strong> until physical inspection.
                </div>
            </div>

            <form action="actions/customer_submit_request.php" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 overflow-y-auto">
                <input type="hidden" name="transaction_id" id="damageTxId">
                <input type="hidden" name="sale_code" id="damageSaleCodeInput">
                <input type="hidden" name="request_type" value="damage">

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Select Damaged Item <span class="text-red-500">*</span>
                    </label>
                    <select name="product_id" id="damageItemSelect" required class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm font-semibold focus:ring-2 focus:ring-red-500/20 focus:border-red-500 outline-none">
                        <option value="">Loading items from order...</option>
                    </select>
                    <input type="hidden" name="sale_item_id" id="damageSaleItemId">
                </div>

                <!-- DAMAGED QUANTITY SELECTOR & BREAKDOWN -->
                <div id="damageQuantityContainer" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                Damaged Quantity <span class="text-red-500">*</span>
                            </label>
                            <p class="text-[11px] text-slate-500">
                                Total purchased: <strong id="dmgPurchasedQtyText" class="text-slate-800">1</strong> unit(s)
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <input 
                                type="number" 
                                name="damaged_quantity" 
                                id="damageQtyInput" 
                                min="1" 
                                max="1" 
                                value="1" 
                                required 
                                oninput="updateDamageQtyCalculations()" 
                                onchange="updateDamageQtyCalculations()"
                                class="w-24 px-3 py-2 bg-white border border-slate-300 rounded-xl text-sm font-extrabold text-center text-slate-800 focus:ring-2 focus:ring-red-500/20 focus:border-red-500 outline-none shadow-sm"
                            >
                            <span class="text-xs font-semibold text-slate-500">/ <span id="dmgPurchasedQtyMax">1</span></span>
                        </div>
                    </div>

                    <!-- Quantity Breakdown Cards -->
                    <div class="grid grid-cols-3 gap-2 text-center text-xs">
                        <div class="p-2.5 rounded-xl bg-white border border-slate-200 shadow-sm">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Purchased</span>
                            <span id="dmgPurchasedBreakdown" class="text-sm font-bold text-slate-800 mt-0.5 block">1</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-red-50 border border-red-200 shadow-sm">
                            <span class="text-[10px] uppercase font-bold text-red-600 block">Damaged</span>
                            <span id="dmgDamagedBreakdown" class="text-sm font-extrabold text-red-700 mt-0.5 block">1</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 shadow-sm">
                            <span class="text-[10px] uppercase font-bold text-emerald-700 block">Undamaged</span>
                            <span id="dmgRemainingBreakdown" class="text-sm font-bold text-emerald-800 mt-0.5 block">0</span>
                        </div>
                    </div>

                    <!-- Calculated Replacement Value -->
                    <div class="p-3 rounded-xl bg-red-50/70 border border-red-200/80 flex items-center justify-between text-xs">
                        <div>
                            <span class="font-bold text-slate-800 block">Estimated Replacement Value:</span>
                            <span class="text-[10px] text-slate-500">Based on damaged quantity only</span>
                        </div>
                        <span id="dmgReplacementValue" class="text-base font-extrabold text-red-600">₱0.00</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Description of Damage <span class="text-red-500">*</span>
                    </label>
                    <textarea name="damage_description" required rows="3" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-red-500/20 focus:border-red-500 outline-none" placeholder="Describe the defects, tears, stains, or issues found on the product..."></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Upload Supporting Photos <span class="text-red-500">*</span>
                    </label>
                    <div class="flex flex-col items-center justify-center w-full min-h-[7.5rem] border-2 border-dashed border-red-200 rounded-2xl cursor-pointer hover:bg-red-50 transition relative overflow-hidden" onclick="document.getElementById('damagePhotosInput').click()">
                        <div id="damagePhotosLabel" class="flex flex-col items-center gap-1 text-red-500 text-xs font-medium p-4">
                            <span class="material-symbols-outlined text-2xl">add_photo_alternate</span>
                            <span>Click to upload clear photos of the damaged area</span>
                            <span class="text-[10px] text-slate-400 font-normal">PNG, JPG or WEBP (Max 4 photos)</span>
                        </div>
                        <div id="damagePhotosPreview" class="hidden w-full p-2 grid grid-cols-4 gap-2 bg-white" onclick="event.stopPropagation()"></div>
                        <input type="file" name="damage_photos[]" id="damagePhotosInput" accept="image/*" class="hidden" required multiple onchange="previewDamagePhotos(this)">
                    </div>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="flex-1 px-6 py-3.5 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl shadow-lg shadow-red-500/20 transition text-sm">
                        Submit Damage Report
                    </button>
                    <button type="button" onclick="closeDamageModal()" class="px-6 py-3.5 bg-white border border-slate-200 rounded-xl font-bold text-slate-700 hover:bg-slate-50 text-sm">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    <div id="ocrLoader" class="fixed inset-0 z-[250] hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm px-4">
        <div class="w-full max-w-sm rounded-3xl bg-white shadow-2xl overflow-hidden p-8 text-center animate-in fade-in zoom-in duration-200">
            <div class="w-20 h-20 bg-emerald-50 text-emerald-500 rounded-full flex items-center justify-center mx-auto mb-6">
                <svg class="animate-spin h-10 w-10 text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
            <h3 class="text-xl font-bold mb-2 text-slate-800">Verifying Receipt</h3>
            <p id="ocrLoaderMessage" class="text-secondary text-sm leading-relaxed mb-2">Analyzing image to verify it's a GCash receipt...</p>
            <p class="text-xs text-slate-400 italic">This will take just a few seconds.</p>
        </div>
    </div>
    <!-- ORDER RECEIVED CONFIRMATION MODAL -->
    <div id="orderReceivedConfirmModal" class="fixed inset-0 z-[190] hidden items-center justify-center bg-slate-900/60 p-4 transition-opacity">
        <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl overflow-hidden p-8 text-center animate-in zoom-in duration-200">
            <h3 class="text-xl font-bold mb-2 text-slate-900">Confirm Order Receipt</h3>
            <p class="text-secondary text-sm mb-8 leading-relaxed">Have you received your order</p>
            
            <div class="flex flex-col gap-3">
                <button 
                    type="button" 
                    id="orderReceivedConfirmBtn"
                    class="w-full py-3.5 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold rounded-2xl hover:scale-[1.02] active:scale-95 transition-all shadow-lg shadow-[#EC1760]/20 text-sm"
                >
                    Confirm
                </button>
                <button 
                    type="button" 
                    id="orderReceivedCancelBtn"
                    class="w-full py-3 text-slate-500 font-bold text-sm hover:text-slate-700 transition"
                >
                    Cancel
                </button>
            </div>
        </div>
    </div>
</main>

<script>
async function viewOrderDetails(saleCode, txnId) {
    const modal = document.getElementById('orderDetailsModal');
    const content = document.getElementById('orderDetailsContent');
    const codeSpan = document.getElementById('modalSaleCode');

    codeSpan.textContent = saleCode;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';

    content.innerHTML = `
        <div class="flex justify-center py-10">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
        </div>
    `;

    try {
        const response = await fetch(`actions/get_order_details.php?sale_code=${saleCode}&txn_id=${txnId}`);
        const result = await response.json();

        if (result.success) {
            let html = '<div class="space-y-4">';
            let grandTotal = 0;

            result.data.forEach(item => {
                const total = parseFloat(item.total_amount);
                grandTotal += total;
                const image = item.image_url ? item.image_url : 'assets/images/placeholder.png';

                html += `
                    <div class="flex items-center gap-4 p-4 rounded-2xl bg-surface-container-low/50 border border-outline-variant/10">
                        <div class="w-16 h-16 rounded-xl overflow-hidden bg-white border border-outline-variant/15 flex-shrink-0">
                            <img src="${image}" class="w-full h-full object-cover">
                        </div>
                        <div class="flex-1">
                            <h4 class="font-bold text-slate-900">${item.product_name || 'Unknown Product'}</h4>
                            <p class="text-xs text-secondary mt-1">
                                Price: ₱${parseFloat(item.unit_price).toFixed(2)} × ${item.quantity}
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-slate-900">₱${total.toFixed(2)}</p>
                        </div>
                    </div>
                `;
            });

            const txInfo = result.transaction || {};
            let replBanner = '';
            if (txInfo.replacement_status) {
                let badgeColor = 'bg-blue-50 text-blue-700 border-blue-200';
                let icon = 'sync';
                if (txInfo.replacement_status === 'Awaiting In-Store Replacement') {
                    badgeColor = 'bg-pink-50 text-[#EC1760] border-pink-200';
                    icon = 'assignment_late';
                } else if (txInfo.replacement_status === 'Replacement Completed') {
                    badgeColor = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    icon = 'task_alt';
                }

                replBanner = `
                    <div class="mt-4 p-3.5 rounded-2xl border ${badgeColor} flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-lg">${icon}</span>
                            <div>
                                <span class="font-bold block">${txInfo.replacement_status}</span>
                                <span class="text-[11px] opacity-80">Replacement Type: ${txInfo.replacement_type === 'damage' ? 'Damaged Item' : 'Size/Color Exchange'}</span>
                            </div>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-white/60">Active Status</span>
                    </div>
                `;
            }

            // --- Customer Request Status Cards ---
            let requestsHtml = '';
            const reqs = result.requests || [];
            if (reqs.length > 0) {
                const statusColorMap = {
                    'Pending':              'bg-amber-50 text-amber-800 border-amber-200',
                    'Under Review':         'bg-blue-50 text-blue-800 border-blue-200',
                    'Approved':             'bg-emerald-50 text-emerald-800 border-emerald-200',
                    'Replacement Completed':'bg-teal-50 text-teal-800 border-teal-200',
                    'Rejected':             'bg-red-50 text-red-800 border-red-200',
                };
                const statusIconMap = {
                    'Pending':              'hourglass_empty',
                    'Under Review':         'manage_search',
                    'Approved':             'check_circle',
                    'Replacement Completed':'task_alt',
                    'Rejected':             'cancel',
                };
                let cardsHtml = '';
                reqs.forEach(req => {
                    const isExchange = req.request_type === 'exchange';
                    const badgeCls = statusColorMap[req.status] || 'bg-slate-50 text-slate-700 border-slate-200';
                    const statusIcon = statusIconMap[req.status] || 'info';
                    const typeLabel = isExchange ? 'Size / Color Exchange' : 'Damaged Item Replacement';
                    const typeIcon  = isExchange ? 'sync' : 'report_problem';
                    const typeColor = isExchange ? 'text-blue-600' : 'text-rose-600';
                    const typeBg    = isExchange ? 'bg-blue-50'   : 'bg-rose-50';
                    const adminNote = (req.admin_notes && req.admin_notes.trim())
                        ? `<div class="mt-2 p-2.5 rounded-xl bg-white border border-slate-200 text-[11px] text-slate-700 leading-relaxed">
                               <span class="font-bold text-slate-400 uppercase text-[9px] tracking-widest block mb-0.5">
                                   <span class="material-symbols-outlined text-[11px] align-middle">admin_panel_settings</span> Admin Note
                               </span>
                               ${req.admin_notes.replace(/</g,'&lt;').replace(/>/g,'&gt;')}
                           </div>`
                        : '';
                    let balanceInfoHtml = '';
                    if (isExchange) {
                        const origP = parseFloat(req.original_price || req.unit_price || 0);
                        const replP = parseFloat(req.replacement_price || 0);
                        const diff = parseFloat(req.price_difference || 0);
                        const origDetails = [req.original_color, req.original_size].filter(Boolean).join(' / ') || 'Standard';
                        const reqDetails = [req.requested_color, req.requested_size].filter(Boolean).join(' / ') || 'Standard';

                        let paymentBadge = '';
                        if (diff > 0) {
                            if (req.payment_status === 'Verified') {
                                paymentBadge = `
                                    <div class="mt-2.5 p-2 rounded-xl bg-emerald-50 border border-emerald-200/80 flex items-center justify-between text-xs">
                                        <span class="font-bold text-emerald-800">Additional Payment: +₱${diff.toFixed(2)}</span>
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold">Paid & Verified ✓</span>
                                    </div>
                                `;
                            } else {
                                paymentBadge = `
                                    <div class="mt-2.5 p-2 rounded-xl bg-amber-50 border border-amber-200/80 flex items-center justify-between text-xs">
                                        <div>
                                            <span class="font-bold text-amber-900 block">Outstanding Balance: +₱${diff.toFixed(2)}</span>
                                            <span class="text-[10px] text-amber-700">Please pay balance upon in-store exchange</span>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full bg-amber-200 text-amber-900 text-[10px] font-bold shrink-0">Unpaid</span>
                                    </div>
                                `;
                            }
                        } else {
                            paymentBadge = `
                                <div class="mt-2 text-[10px] font-semibold text-slate-500 bg-white/70 px-2.5 py-1 rounded-lg border border-slate-200/50">
                                    Even Exchange · No Additional Payment Required (₱0.00)
                                </div>
                            `;
                        }

                        balanceInfoHtml = `
                            <div class="mt-2 pt-2 border-t border-slate-200/50 text-[11px] space-y-1">
                                <div class="flex justify-between text-slate-600">
                                    <span>Original (${origDetails}):</span>
                                    <strong class="text-slate-800">₱${origP.toFixed(2)}</strong>
                                </div>
                                <div class="flex justify-between text-blue-700">
                                    <span>Requested (${reqDetails}):</span>
                                    <strong class="text-blue-900">₱${replP.toFixed(2)}</strong>
                                </div>
                                ${paymentBadge}
                            </div>
                        `;
                    } else {
                        const purchasedQty = parseInt(req.purchased_quantity || req.quantity || 1, 10);
                        const damagedQty = parseInt(req.damaged_quantity || 1, 10);
                        const remainingQty = (req.undamaged_quantity !== undefined) ? parseInt(req.undamaged_quantity, 10) : Math.max(0, purchasedQty - damagedQty);
                        const unitP = parseFloat(req.unit_price || req.original_price || 0);
                        const replVal = parseFloat(req.replacement_value || (unitP * damagedQty));

                        balanceInfoHtml = `
                            <div class="mt-2.5 pt-2.5 border-t border-slate-200/60 text-[11px] space-y-2">
                                <div class="grid grid-cols-3 gap-1.5 text-center">
                                    <div class="p-1.5 rounded-lg bg-white border border-slate-200/80">
                                        <span class="text-[9px] uppercase font-bold text-slate-400 block">Purchased</span>
                                        <span class="font-bold text-slate-800">${purchasedQty}</span>
                                    </div>
                                    <div class="p-1.5 rounded-lg bg-red-50 border border-red-200">
                                        <span class="text-[9px] uppercase font-bold text-red-600 block">Damaged</span>
                                        <span class="font-bold text-red-700">${damagedQty}</span>
                                    </div>
                                    <div class="p-1.5 rounded-lg bg-emerald-50 border border-emerald-200">
                                        <span class="text-[9px] uppercase font-bold text-emerald-600 block">Undamaged</span>
                                        <span class="font-bold text-emerald-800">${remainingQty}</span>
                                    </div>
                                </div>
                                <div class="p-2 rounded-xl bg-red-50/70 border border-red-200/80 flex items-center justify-between text-xs">
                                    <span class="font-bold text-slate-700">Replacement Value (${damagedQty} unit${damagedQty > 1 ? 's' : ''}):</span>
                                    <strong class="text-red-600 font-extrabold">₱${replVal.toFixed(2)}</strong>
                                </div>
                            </div>
                        `;
                    }

                    cardsHtml += `
                        <div class="p-3.5 rounded-2xl border ${badgeCls}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-7 h-7 rounded-xl ${typeBg} ${typeColor} flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-sm">${typeIcon}</span>
                                    </span>
                                    <div>
                                        <span class="font-bold text-slate-900 text-xs block leading-tight">${typeLabel}</span>
                                        <span class="text-[10px] text-slate-400">${req.product_name || 'Item'} · Request #${req.id}</span>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[10px] font-bold ${badgeCls} shrink-0">
                                    <span class="material-symbols-outlined text-[11px]">${statusIcon}</span>
                                    ${req.status}
                                </span>
                            </div>
                            ${balanceInfoHtml}
                            ${adminNote}
                        </div>
                    `;
                });
                requestsHtml = `
                    <div class="mt-5 pt-5 border-t border-dashed border-slate-200">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-3 flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm text-slate-400">published_with_changes</span>
                            My Exchange / Replacement Requests
                        </p>
                        <div class="space-y-2.5">${cardsHtml}</div>
                    </div>
                `;
            }

            html += `
                </div>
                ${replBanner}
                ${requestsHtml}
                <div class="mt-6 pt-6 border-t border-dashed border-outline-variant/20 flex flex-wrap justify-between items-center gap-3 px-2">
                    <div>
                        <span class="text-xs font-bold text-slate-500 uppercase block tracking-wider">Total Order Amount</span>
                        <span class="text-2xl font-black text-primary">₱${grandTotal.toFixed(2)}</span>
                    </div>
                    <a href="receipt.php?sale_code=${encodeURIComponent(saleCode)}" target="_blank" class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                        <span class="material-symbols-outlined text-sm">receipt_long</span>
                        View / Print Sales Invoice
                    </a>
                </div>
            `;
            content.innerHTML = html;
        } else {
            content.innerHTML = `<p class="text-center text-error py-10">${result.message}</p>`;
        }
    } catch (e) {
        content.innerHTML = `<p class="text-center text-error py-10">Failed to load details.</p>`;
    }
}


function closeDetailsModal() {
    const modal = document.getElementById('orderDetailsModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
}

function viewProof(ref, path) {
    document.getElementById('proofRef').textContent = ref;
    const img = document.getElementById('proofImg');
    const container = document.getElementById('proofImageContainer');
    const msg = document.getElementById('noProofMsg');

    if (path && path.trim() !== '') {
        img.src = path;
        container.classList.remove('hidden');
        msg.classList.add('hidden');
    } else {
        container.classList.add('hidden');
        msg.classList.remove('hidden');
    }

    const modal = document.getElementById('proofModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeProofModal() {
    document.getElementById('proofModal').classList.add('hidden');
    document.getElementById('proofModal').classList.remove('flex');
}

function openResendModal(txId, saleCode) {
    document.getElementById('resendTxId').value = txId;
    document.getElementById('resendSaleCode').value = saleCode;
    
    const modal = document.getElementById('resendModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeResendModal() {
    document.getElementById('resendModal').classList.add('hidden');
    document.getElementById('resendModal').classList.remove('flex');
}

function viewRefundDetails(refundRef, refundPath) {
    document.getElementById('refundDetailsRef').textContent = refundRef;
    const img = document.getElementById('refundDetailsImg');
    const container = document.getElementById('refundDetailsImgContainer');
    const noImgMsg = document.getElementById('refundDetailsNoImg');

    if (refundPath && refundPath.trim() !== '') {
        img.src = refundPath;
        container.classList.remove('hidden');
        noImgMsg.classList.add('hidden');
    } else {
        container.classList.add('hidden');
        noImgMsg.classList.remove('hidden');
    }

    const modal = document.getElementById('refundDetailsModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeRefundDetailsModal() {
    document.getElementById('refundDetailsModal').classList.add('hidden');
    document.getElementById('refundDetailsModal').classList.remove('flex');
}

    function extractReferenceNumber(text) {
        if (!text) return null;

        const isPhoneNumber = (str) => {
            const digits = str.replace(/\D/g, '');
            if (digits.length === 11 && digits.startsWith('09')) return true;
            if (digits.length === 12 && digits.startsWith('639')) return true;
            if (digits.length === 13 && digits.startsWith('639')) return true;
            if (digits.length === 10 && digits.startsWith('9')) return true;
            return false;
        };

        const isPureDateOrTime = (str) => {
            const digits = str.replace(/\D/g, '');
            if (digits.length === 8 && /^202[0-9](0[1-9]|1[0-2])(0[1-9]|[12][0-9]|3[01])$/.test(digits)) return true;
            if (digits.length === 14 && /^202[0-9](0[1-9]|1[0-2])(0[1-9]|[12][0-9]|3[01])\d{6}$/.test(digits)) return true;
            return false;
        };

        const strictLengths = [13, 12, 15];

        // Priority 0a: Collapsed text search — remove ALL whitespace, find exact-length digit sequences
        // Handles GCash refs split across lines (e.g. "8047\n338738829" → "8047338738829")
        const collapsed = text.replace(/\s+/g, '');
        for (const len of strictLengths) {
            const collapseRegex = new RegExp(`(?<![0-9])\\d{${len}}(?![0-9])`, 'g');
            let cm;
            while ((cm = collapseRegex.exec(collapsed)) !== null) {
                const candidate = cm[0];
                if (!isPhoneNumber(candidate) && !isPureDateOrTime(candidate)) {
                    return candidate;
                }
            }
        }

        // Priority 0b: Adjacent numeric-line joining — join consecutive digit-only lines and
        // check if concatenation reaches a valid reference number length
        const lines = text.split(/\r?\n/).map(l => l.trim()).filter(Boolean);
        let numBuf = '';
        for (let i = 0; i < lines.length; i++) {
            if (/^\d[\d\s]*$/.test(lines[i])) {
                numBuf += lines[i].replace(/\s+/g, '');
                for (const len of strictLengths) {
                    if (numBuf.length >= len) {
                        const segment = numBuf.slice(0, len);
                        if (/^\d+$/.test(segment) && !isPhoneNumber(segment) && !isPureDateOrTime(segment)) {
                            return segment;
                        }
                    }
                }
            } else {
                numBuf = '';
            }
        }

        const allMatches = text.match(/\b[A-Za-z0-9][A-Za-z0-9\s-]{3,28}[A-Za-z0-9]\b/g) || [];

        // Priority 1: Strict GCash 13-digit, Instapay/GoTyme 12-digit, or Pesonet 15-digit Reference Number
        for (let m of allMatches) {
            const cleaned = m.replace(/[^a-zA-Z0-9]/g, '');
            if ((cleaned.length === 13 || cleaned.length === 12 || cleaned.length === 15) && /^\d+$/.test(cleaned) && !isPhoneNumber(cleaned) && !isPureDateOrTime(cleaned)) {
                return cleaned;
            }
        }

        // Priority 2: Multi-line Keyword Match (for other banks, Maya, Instapay, etc.)
        const refKeywordRegex = /(?:ref\s*no|ref\.\s*no|reference\s*no|reference\s*number|reference\s*id|ref\b|reference\b|txn\s*id|txn\s*no|trans\s*id|trans\s*no|transaction\s*id|transaction\s*no|receipt\s*no|trace\s*no|trace\b|confirmation\s*no|confirmation\s*number|instapay\s*trace\s*no|control\s*no|seq\s*no)(?:\.|\s+|#|:|-)*[\r\n]*\s*([0-9A-Za-z\s-]{4,30})/gi;
        let match;

        while ((match = refKeywordRegex.exec(text)) !== null) {
            const raw = match[1];
            const firstToken = raw.trim().split(/\s+/)[0];
            const cleaned = firstToken.replace(/[^a-zA-Z0-9]/g, '');
            if (cleaned.length >= 4 && cleaned.length <= 30 && !isPhoneNumber(cleaned) && !isPureDateOrTime(cleaned)) {
                // Prevent extracting the keyword itself
                if (!['ref', 'reference', 'txn', 'trans', 'trace', 'confirmation', 'instapay', 'receipt', 'number', 'no', 'control', 'seq'].includes(cleaned.toLowerCase())) {
                    return cleaned;
                }
            }
        }

        // Priority 3: Line-by-line inspection
        for (let i = 0; i < lines.length; i++) {
            const line = lines[i].toLowerCase();
            if (line.includes('mobile') || line.includes('phone') || line.includes('sender') || line.includes('recipient') || line.includes('sent to') || line.includes('account no') || line.includes('account number')) {
                continue;
            }

            if (line.includes('ref') || line.includes('reference') || line.includes('txn') || line.includes('trans') || line.includes('trace') || line.includes('confirmation') || line.includes('instapay') || line.includes('receipt') || line.includes('control') || line.includes('seq')) {
                const combinedText = lines[i] + ' ' + (lines[i + 1] || '');
                const candidates = combinedText.match(/\b[A-Za-z0-9][A-Za-z0-9\s-]{3,28}[A-Za-z0-9]\b/g);
                if (candidates) {
                    for (let candidate of candidates) {
                        const cleaned = candidate.replace(/[^a-zA-Z0-9]/g, '');
                        if (['ref', 'reference', 'txn', 'trans', 'trace', 'confirmation', 'instapay', 'receipt', 'number', 'no', 'control', 'seq'].includes(cleaned.toLowerCase())) {
                            continue;
                        }
                        if (cleaned.length >= 4 && cleaned.length <= 30 && !isPhoneNumber(cleaned) && !isPureDateOrTime(cleaned) && /\d/.test(cleaned)) {
                            return cleaned;
                        }
                    }
                }
            }
        }

        // Priority 4: Candidates containing BOTH letters AND numbers (e.g. ITO260928012707008)
        for (let m of allMatches) {
            const cleaned = m.replace(/[^a-zA-Z0-9]/g, '');
            if (cleaned.length >= 4 && cleaned.length <= 30 && /[a-zA-Z]/.test(cleaned) && /\d/.test(cleaned) && !isPhoneNumber(cleaned) && !isPureDateOrTime(cleaned)) {
                return cleaned;
            }
        }

        // Priority 5: Any remaining numeric candidates
        for (let m of allMatches) {
            const cleaned = m.replace(/[^a-zA-Z0-9]/g, '');
            if (cleaned.length >= 4 && cleaned.length <= 30 && !isPhoneNumber(cleaned) && !isPureDateOrTime(cleaned) && /\d/.test(cleaned)) {
                return cleaned;
            }
        }

        return null;
    }

    function loadTesseract(onLoad, onError) {
        if (window.Tesseract) {
            onLoad();
            return;
        }
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
        script.onload = onLoad;
        script.onerror = onError;
        document.head.appendChild(script);
    }

    function validateGcashReceipt(file, statusElement) {
        return new Promise((resolve, reject) => {
            loadTesseract(
                () => {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const dataUrl = e.target.result;
                        Tesseract.recognize(
                            dataUrl,
                            'eng',
                            {
                                logger: m => {
                                    if (m.status === 'recognizing text' && statusElement) {
                                        const progress = Math.round(m.progress * 100);
                                        statusElement.textContent = `Scanning "${file.name}": ${progress}%`;
                                    }
                                }
                            }
                        ).then(({ data: { text } }) => {
                            const normalized = text.toLowerCase();
                            const brandMatches = normalized.match(/gcash|g-cash|g\s+cash|gcosh|maya|paymaya|gotyme|bpi|bdo|unionbank|grabpay|instapay|pesonet|seabank|metrobank|landbank|chinabank|security\s*bank|rcbc|eastwest|pnb|cimb|shopeepay/i);
                            const refMatches = normalized.match(/ref|reference|trans|txn|receipt|no\.|trace|confirmation|approval/i);
                            const amountMatches = normalized.match(/amount|php|₱|total|peso|p\s*\d/i);
                            const successMatches = normalized.match(/success|sent|paid|completed|received|acknowledg|successful|transfer|details/i);
                            
                            const keywords = ['gcash', 'g-cash', 'g cash', 'maya', 'paymaya', 'gotyme', 'bpi', 'bdo', 'unionbank', 'grabpay', 'instapay', 'pesonet', 'seabank', 'metrobank', 'landbank', 'chinabank', 'rcbc', 'eastwest', 'pnb', 'cimb', 'shopeepay', 'reference', 'ref', 'trans', 'amount', 'php', 'success', 'receipt', 'send', 'sent', 'payment', 'transfer', 'express', 'merchant', 'paid', 'total', 'no.', 'trace', 'confirmation'];
                            let matchCount = 0;
                            keywords.forEach(kw => {
                                if (normalized.includes(kw)) {
                                    matchCount++;
                                }
                            });

                            const isValid = !!brandMatches || (!!refMatches && !!amountMatches) || (!!refMatches && !!successMatches) || (matchCount >= 2);
                            resolve({ isValid, text });
                        }).catch(reject);
                    };
                    reader.onerror = reject;
                    reader.readAsDataURL(file);
                },
                () => {
                    reject(new Error("Failed to load receipt validator."));
                }
            );
        });
    }

    const resendInput = document.getElementById('resendInput');
    if (resendInput) {
        resendInput.addEventListener('change', async function() {
            const file = this.files[0];
            if (!file) return;

            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
            if (!allowedTypes.includes(file.type)) {
                if (typeof window.showErrorModal === 'function') {
                    window.showErrorModal('Invalid File Type', 'Only image files (JPG, PNG, WEBP) are allowed. PDF and other formats are not accepted.');
                } else {
                    alert('Only image files (JPG, PNG, WEBP) are allowed.');
                }
                this.value = '';
                return;
            }

            const ocrLoader = document.getElementById('ocrLoader');
            const ocrLoaderMsg = document.getElementById('ocrLoaderMessage');
            if (ocrLoader && ocrLoaderMsg) {
                ocrLoaderMsg.textContent = 'Preparing image scanner...';
                ocrLoader.classList.remove('hidden');
                ocrLoader.classList.add('flex');
            }

            try {
                const result = await validateGcashReceipt(file, ocrLoaderMsg);
                if (!result.isValid) {
                    if (typeof window.showErrorModal === 'function') {
                        window.showErrorModal('Invalid GCash Receipt', `The image "${file.name}" does not appear to be a valid GCash receipt. Please upload an official GCash receipt or screenshot containing GCash transaction details.`);
                    } else {
                        alert(`The image "${file.name}" does not appear to be a valid GCash receipt.`);
                    }
                    this.value = '';
                    document.getElementById('resendPreviewContainer').classList.add('hidden');
                    document.getElementById('resendPreviewImg').src = '';
                    if (ocrLoader) {
                        ocrLoader.classList.add('hidden');
                        ocrLoader.classList.remove('flex');
                    }
                    return;
                }
                
                // Store OCR text on input element
                resendInput.ocrText = result.text;

                // Auto-fill reference number in resend form (always update input on new scan)
                const detectedRef = extractReferenceNumber(result.text);
                const resendForm = document.querySelector('form[action="actions/customer_resend_payment.php"]');
                const txInput = resendForm ? resendForm.querySelector('input[name="transaction_id"]') : null;
                const currentTxId = txInput ? txInput.value : 0;

                if (detectedRef) {
                    if (resendForm) {
                        const refInput = resendForm.querySelector('input[name="reference_no"]');
                        if (refInput) {
                            refInput.value = detectedRef;
                            refInput.dispatchEvent(new Event('input'));
                        }
                    }

                    // Check if reference number is already used in another transaction
                    try {
                        const checkRes = await fetch(`actions/check_reference_no.php?reference_no=${encodeURIComponent(detectedRef)}&exclude_tx_id=${encodeURIComponent(currentTxId)}`);
                        const checkData = await checkRes.json();
                        if (checkData.success && checkData.is_duplicate) {
                            if (typeof window.showErrorModal === 'function') {
                                window.showErrorModal('Duplicate Reference Number', `The reference number "${detectedRef}" has already been used for another order. Each order must have a unique, unused payment receipt.`);
                            } else {
                                alert(`The reference number "${detectedRef}" has already been used for another order. Please provide a new, unused receipt.`);
                            }
                            this.value = '';
                            if (resendForm) {
                                const refInput = resendForm.querySelector('input[name="reference_no"]');
                                if (refInput) {
                                    refInput.value = '';
                                    refInput.dispatchEvent(new Event('input'));
                                }
                            }
                            document.getElementById('resendPreviewContainer').classList.add('hidden');
                            document.getElementById('resendPreviewImg').src = '';
                            if (ocrLoader) {
                                ocrLoader.classList.add('hidden');
                                ocrLoader.classList.remove('flex');
                            }
                            return;
                        }
                    } catch (checkErr) {
                        console.warn('Could not verify reference number uniqueness:', checkErr);
                    }
                }
            } catch (err) {
                console.error("OCR Verification failed:", err);
                if (typeof window.showErrorModal === 'function') {
                    window.showErrorModal('Verification Error', 'We could not verify the image at this moment. Please check your network connection and try again.');
                } else {
                    alert('We could not verify the image at this moment. Please try again.');
                }
                this.value = '';
                document.getElementById('resendPreviewContainer').classList.add('hidden');
                document.getElementById('resendPreviewImg').src = '';
                if (ocrLoader) {
                    ocrLoader.classList.add('hidden');
                    ocrLoader.classList.remove('flex');
                }
                return;
            }

            if (ocrLoader) {
                ocrLoader.classList.add('hidden');
                ocrLoader.classList.remove('flex');
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('resendPreviewImg').src = e.target.result;
                document.getElementById('resendPreviewContainer').classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        });
    }

    // --- REFUND REQUEST SYSTEM ---
    const refundReqInput = document.getElementById('refundReqInput');
    const refundReqContainer = document.getElementById('refundReqPreviewContainer');
    const refundReqLabel = document.getElementById('refundReqLabel');
    let selectedRefundReqFiles = [];

    if (refundReqInput) {
        refundReqInput.addEventListener('change', function() {
            const files = Array.from(this.files);
            if (selectedRefundReqFiles.length + files.length > 3) {
                alert('You can only upload a maximum of 3 files.');
                this.value = '';
                return;
            }
            files.forEach(file => {
                if (!selectedRefundReqFiles.some(f => f.name === file.name && f.size === file.size)) {
                    selectedRefundReqFiles.push(file);
                }
            });
            updateRefundReqPreviews();
            syncRefundReqInput();
        });
    }

    function updateRefundReqPreviews() {
        refundReqContainer.innerHTML = '';
        if (selectedRefundReqFiles.length > 0) {
            refundReqContainer.classList.remove('hidden');
            refundReqLabel.classList.add('hidden');
            selectedRefundReqFiles.forEach((file, index) => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'relative group';
                    wrapper.innerHTML = `
                        <img src="${e.target.result}" class="w-full h-24 object-cover rounded-lg border">
                        <button type="button" class="absolute -top-2 -right-2 w-6 h-6 bg-red-500 text-white rounded-full flex items-center justify-center" onclick="removeRefundReqFile(${index})">
                            <span class="material-symbols-outlined text-xs">close</span>
                        </button>
                    `;
                    refundReqContainer.appendChild(wrapper);
                };
                reader.readAsDataURL(file);
            });
            if (selectedRefundReqFiles.length < 3) {
                const addButton = document.createElement('div');
                addButton.className = 'w-full h-24 border-2 border-dashed border-red-200 rounded-lg flex flex-col items-center justify-center text-red-500 hover:bg-red-50 transition cursor-pointer';
                addButton.innerHTML = '<span class="material-symbols-outlined text-2xl">add</span>';
                addButton.onclick = (e) => { e.stopPropagation(); refundReqInput.click(); };
                refundReqContainer.appendChild(addButton);
            }
        } else {
            refundReqContainer.classList.add('hidden');
            refundReqLabel.classList.remove('hidden');
        }
    }

    window.removeRefundReqFile = function(index) {
        event.stopPropagation();
        selectedRefundReqFiles.splice(index, 1);
        updateRefundReqPreviews();
        syncRefundReqInput();
    };

    function syncRefundReqInput() {
        const dataTransfer = new DataTransfer();
        selectedRefundReqFiles.forEach(file => dataTransfer.items.add(file));
        refundReqInput.files = dataTransfer.files;
    }

    window.openRefundRequestModal = function(id, saleCode) {
        document.getElementById('refundReqTxId').value = id;
        document.getElementById('refundReqSaleCode').textContent = saleCode;
        selectedRefundReqFiles = [];
        updateRefundReqPreviews();
        syncRefundReqInput();
        const modal = document.getElementById('refundRequestModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    window.closeRefundRequestModal = function() {
        const modal = document.getElementById('refundRequestModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    // --- CUSTOMER KEBAB DROPDOWN AND EXCHANGE/DAMAGE LOGIC ---
    var activeKebabDropdown = null;

    function closeAllKebabMenus() {
        if (activeKebabDropdown) {
            activeKebabDropdown.remove();
            activeKebabDropdown = null;
        }
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.customer-kebab-container') && !e.target.closest('.customer-kebab-menu-floating')) {
            closeAllKebabMenus();
        }
    });

    window.addEventListener('scroll', closeAllKebabMenus, true);
    window.addEventListener('resize', closeAllKebabMenus);

    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.customer-kebab-btn');
        if (!btn) return;
        
        e.stopPropagation();
        const wasOpen = activeKebabDropdown && activeKebabDropdown.getAttribute('data-for-tx') === btn.dataset.txId;
        closeAllKebabMenus();
        if (wasOpen) return;

        const txId = btn.dataset.txId;
        const saleCode = btn.dataset.saleCode;
        const isReceived = btn.dataset.isReceived === '1';
        const canRequest = btn.dataset.canRequest === '1';
        const hasRefund = btn.dataset.hasRefund === '1';
        const refundRef = btn.dataset.refundRef;
        const refundProof = btn.dataset.refundProof;
        const isRejected = btn.dataset.isRejected === '1';

        const menu = document.createElement('div');
        menu.className = 'customer-kebab-menu-floating fixed z-[200] w-64 bg-white rounded-2xl shadow-2xl border border-slate-200 py-2 animate-in fade-in zoom-in-95 duration-150 text-xs font-semibold text-slate-700';
        menu.setAttribute('data-for-tx', txId);

        let menuHtml = `
            <div class="px-3 py-1.5 border-b border-slate-100 text-[10px] text-slate-400 uppercase tracking-wider font-bold">
                Order Options
            </div>
            <button type="button" class="w-full text-left px-4 py-2.5 hover:bg-slate-50 flex items-center gap-2.5 transition text-slate-700" onclick="closeAllKebabMenus(); viewOrderDetails('${saleCode}', ${txId});">
                <span class="material-symbols-outlined text-base text-slate-500">list_alt</span>
                <span>View Items & Details</span>
            </button>
            <a href="receipt.php?sale_code=${encodeURIComponent(saleCode)}" target="_blank" class="w-full text-left px-4 py-2.5 hover:bg-slate-50 flex items-center gap-2.5 transition text-slate-700" onclick="closeAllKebabMenus();">
                <span class="material-symbols-outlined text-base text-slate-500">receipt_long</span>
                <span>View / Print Sales Invoice</span>
            </a>
        `;

        // Exchange & Damage Options: Enabled ONLY when status is "Order Received" (Verified & Completed)
        if (isReceived && canRequest) {
            menuHtml += `
                <div class="my-1 border-t border-slate-100"></div>
                <button type="button" class="w-full text-left px-4 py-2.5 hover:bg-blue-50 text-blue-700 flex items-center gap-2.5 transition" onclick="closeAllKebabMenus(); openExchangeModal('${saleCode}', ${txId});">
                    <span class="material-symbols-outlined text-base text-blue-600">sync</span>
                    <span>Request Size/Color Exchange</span>
                </button>
                <button type="button" class="w-full text-left px-4 py-2.5 hover:bg-red-50 text-red-600 flex items-center gap-2.5 transition" onclick="closeAllKebabMenus(); openDamageModal('${saleCode}', ${txId});">
                    <span class="material-symbols-outlined text-base text-red-500">report_problem</span>
                    <span>Report Damaged Item</span>
                </button>
            `;
        } else if (!isReceived && !hasRefund && !isRejected) {
            menuHtml += `
                <div class="my-1 border-t border-slate-100"></div>
                <div class="px-4 py-2 text-[11px] text-slate-400 flex items-center gap-2 italic">
                    <span class="material-symbols-outlined text-sm">lock</span>
                    <span>Exchange/Report requires "Order Received"</span>
                </div>
            `;
        }

        if (canRequest && !hasRefund) {
            menuHtml += `
                <div class="my-1 border-t border-slate-100"></div>
                <button type="button" class="w-full text-left px-4 py-2.5 hover:bg-red-50 text-red-600 flex items-center gap-2.5 transition" onclick="closeAllKebabMenus(); openRefundRequestModal(${txId}, '${saleCode}');">
                    <span class="material-symbols-outlined text-base text-red-500">currency_exchange</span>
                    <span>Request Refund</span>
                </button>
            `;
        }

        if (hasRefund) {
            menuHtml += `
                <div class="my-1 border-t border-slate-100"></div>
                <button type="button" class="w-full text-left px-4 py-2.5 hover:bg-amber-50 text-amber-700 flex items-center gap-2.5 transition" onclick="closeAllKebabMenus(); viewRefundDetails('${refundRef}', '${refundProof}');">
                    <span class="material-symbols-outlined text-base text-amber-600">payments</span>
                    <span>View Refund Details</span>
                </button>
            `;
        }

        if (isRejected) {
            menuHtml += `
                <div class="my-1 border-t border-slate-100"></div>
                <button type="button" class="w-full text-left px-4 py-2.5 hover:bg-pink-50 text-primary flex items-center gap-2.5 transition" onclick="closeAllKebabMenus(); openResendModal(${txId}, '${saleCode}');">
                    <span class="material-symbols-outlined text-base text-primary">upload_file</span>
                    <span>Resend Payment Proof</span>
                </button>
            `;
        }

        menu.innerHTML = menuHtml;
        document.body.appendChild(menu);
        activeKebabDropdown = menu;

        // Positioning
        const rect = btn.getBoundingClientRect();
        const menuRect = menu.getBoundingClientRect();
        let top = rect.bottom + 6;
        let left = rect.right - menuRect.width;

        if (left < 10) left = 10;
        if (top + menuRect.height > window.innerHeight) {
            top = rect.top - menuRect.height - 6;
        }

        menu.style.top = top + 'px';
        menu.style.left = left + 'px';
    });

    // --- EXCHANGE MODAL LOGIC ---
    var currentOrderItems = [];
    var exchangeVariants = [];

    function resetExchangeVariantDropdowns(message) {
        const colorSelect = document.getElementById('exchangeReqColor');
        const sizeSelect = document.getElementById('exchangeReqSize');
        const stockHint = document.getElementById('exchangeVariantStockHint');

        if (colorSelect) {
            colorSelect.innerHTML = `<option value="">${message || 'Select item first'}</option>`;
            colorSelect.disabled = true;
        }
        if (sizeSelect) {
            sizeSelect.innerHTML = `<option value="">${message || 'Select item first'}</option>`;
            sizeSelect.disabled = true;
        }
        if (stockHint) {
            stockHint.className = 'hidden text-xs px-3.5 py-2.5 rounded-xl border';
            stockHint.innerHTML = '';
        }
        exchangeVariants = [];
    }

    async function loadExchangeVariants(productName) {
        const colorSelect = document.getElementById('exchangeReqColor');
        const sizeSelect = document.getElementById('exchangeReqSize');
        const stockHint = document.getElementById('exchangeVariantStockHint');

        colorSelect.innerHTML = '<option value="">Loading colors...</option>';
        sizeSelect.innerHTML = '<option value="">Loading sizes...</option>';
        colorSelect.disabled = true;
        sizeSelect.disabled = true;
        if (stockHint) stockHint.classList.add('hidden');

        try {
            const res = await fetch(`actions/get_product_variants.php?name=${encodeURIComponent(productName)}&available_only=1`);
            const data = await res.json();

            if (data.success && Array.isArray(data.variants) && data.variants.length > 0) {
                // Filter strictly for in-stock variants (stock_quantity > 0)
                exchangeVariants = data.variants.filter(v => (parseInt(v.stock_quantity, 10) || 0) > 0);
            } else {
                exchangeVariants = [];
            }

            if (exchangeVariants.length === 0) {
                colorSelect.innerHTML = '<option value="">No other in-stock variants</option>';
                sizeSelect.innerHTML = '<option value="">No other in-stock variants</option>';
                if (stockHint) {
                    stockHint.className = 'text-xs px-3.5 py-2.5 rounded-xl border bg-amber-50 border-amber-200 text-amber-800 flex items-center gap-2';
                    stockHint.innerHTML = '<span class="material-symbols-outlined text-sm text-amber-600">info</span> No other variants currently have available inventory.';
                }
                return;
            }

            updateExchangeDropdowns();
        } catch (err) {
            resetExchangeVariantDropdowns('Failed to load variants');
        }
    }

    function updateExchangeDropdowns(triggerSource) {
        const colorSelect = document.getElementById('exchangeReqColor');
        const sizeSelect = document.getElementById('exchangeReqSize');
        const stockHint = document.getElementById('exchangeVariantStockHint');

        const curColor = colorSelect.value;
        const curSize = sizeSelect.value;

        // If color was changed, filter available sizes
        // If size was changed, filter available colors
        // If initial load, list all available colors and sizes
        let colorFilteredVariants = exchangeVariants;
        if (curColor) {
            colorFilteredVariants = exchangeVariants.filter(v => (v.color || '') === curColor);
        }

        let sizeFilteredVariants = exchangeVariants;
        if (curSize) {
            sizeFilteredVariants = exchangeVariants.filter(v => (v.size || '') === curSize);
        }

        // Available Colors based on current size filter
        const availableColors = [...new Set(sizeFilteredVariants.map(v => v.color).filter(Boolean))];
        // Available Sizes based on current color filter
        const availableSizes = [...new Set(colorFilteredVariants.map(v => v.size).filter(Boolean))];

        // Populate Colors if not triggered by color itself
        if (triggerSource !== 'color') {
            let colorHtml = '<option value="">-- Choose Color --</option>';
            const allColors = [...new Set(exchangeVariants.map(v => v.color).filter(Boolean))];
            allColors.forEach(c => {
                const isPossible = availableColors.includes(c);
                if (isPossible) {
                    const sel = (c === curColor) ? 'selected' : '';
                    colorHtml += `<option value="${c.replace(/"/g, '&quot;')}" ${sel}>${c}</option>`;
                }
            });
            colorSelect.innerHTML = colorHtml;
            colorSelect.disabled = false;
        }

        // Populate Sizes if not triggered by size itself
        if (triggerSource !== 'size') {
            let sizeHtml = '<option value="">-- Choose Size --</option>';
            const allSizes = [...new Set(exchangeVariants.map(v => v.size).filter(Boolean))];
            allSizes.forEach(s => {
                const isPossible = availableSizes.includes(s);
                if (isPossible) {
                    const sel = (s === curSize) ? 'selected' : '';
                    sizeHtml += `<option value="${s.replace(/"/g, '&quot;')}" ${sel}>${s}</option>`;
                }
            });
            sizeSelect.innerHTML = sizeHtml;
            sizeSelect.disabled = false;
        }

        // Check if both or specific combination matches an in-stock variant
        const selectedColorVal = colorSelect.value;
        const selectedSizeVal = sizeSelect.value;
        const submitBtn = document.getElementById('exchangeSubmitBtn');
        const itemSelect = document.getElementById('exchangeItemSelect');
        const selectedItemOpt = itemSelect ? itemSelect.options[itemSelect.selectedIndex] : null;
        const origUnitPrice = selectedItemOpt ? parseFloat(selectedItemOpt.getAttribute('data-price') || 0) : 0;
        const itemQty = selectedItemOpt ? parseInt(selectedItemOpt.getAttribute('data-qty') || 1, 10) : 1;

        if (selectedColorVal || selectedSizeVal) {
            const matched = exchangeVariants.find(v => {
                const matchC = !selectedColorVal || (v.color || '') === selectedColorVal;
                const matchS = !selectedSizeVal || (v.size || '') === selectedSizeVal;
                return matchC && matchS;
            });

            if (matched) {
                const replPrice = parseFloat(matched.price || 0);
                const unitDiff = replPrice - origUnitPrice;
                const totalDiff = unitDiff * itemQty;

                if (unitDiff < -0.001) {
                    // Lower priced -> reject per shop policy
                    if (submitBtn) submitBtn.disabled = true;
                    stockHint.className = 'text-xs px-3.5 py-2.5 rounded-xl border bg-rose-50 border-rose-200 text-rose-800 flex items-start gap-2';
                    stockHint.innerHTML = `<span class="material-symbols-outlined text-sm text-rose-600 mt-0.5">block</span> <div><strong>Shop Policy Violation:</strong> This variant (₱${replPrice.toFixed(2)}) is lower-priced than your purchased item (₱${origUnitPrice.toFixed(2)}). Exchanges for lower-priced items are not allowed. Please choose an equal or higher-value variant.</div>`;
                } else if (Math.abs(unitDiff) <= 0.001) {
                    // Even exchange
                    if (submitBtn) submitBtn.disabled = false;
                    stockHint.className = 'text-xs px-3.5 py-2.5 rounded-xl border bg-emerald-50 border-emerald-200 text-emerald-800 flex items-center gap-2';
                    stockHint.innerHTML = `<span class="material-symbols-outlined text-sm text-emerald-600">check_circle</span> <strong>Even Exchange (₱0.00 difference)</strong> · In Stock: <strong>${matched.stock_quantity} available</strong>`;
                } else {
                    // Positive price difference
                    if (submitBtn) submitBtn.disabled = false;
                    stockHint.className = 'text-xs px-3.5 py-2.5 rounded-xl border bg-amber-50 border-amber-200 text-amber-900 flex items-start gap-2';
                    stockHint.innerHTML = `<span class="material-symbols-outlined text-sm text-amber-600 mt-0.5">price_change</span> <div><strong>Additional Payment Required: +₱${totalDiff.toFixed(2)}</strong> (Top-up balance due upon in-store exchange) · In Stock: <strong>${matched.stock_quantity} available</strong></div>`;
                }
            } else {
                if (submitBtn) submitBtn.disabled = true;
                stockHint.className = 'text-xs px-3.5 py-2.5 rounded-xl border bg-rose-50 border-rose-200 text-rose-800 flex items-center gap-2';
                stockHint.innerHTML = '<span class="material-symbols-outlined text-sm text-rose-600">cancel</span> This combination is currently unavailable.';
            }
        } else {
            stockHint.className = 'hidden text-xs px-3.5 py-2.5 rounded-xl border';
            stockHint.innerHTML = '';
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    async function loadOrderItemsForSelect(saleCode, txnId, selectElement, itemIdHidden, isExchange) {
        selectElement.innerHTML = '<option value="">Loading order items...</option>';
        try {
            const res = await fetch(`actions/get_order_details.php?sale_code=${encodeURIComponent(saleCode)}&txn_id=${txnId}`);
            const json = await res.json();
            if (json.success && Array.isArray(json.data) && json.data.length > 0) {
                currentOrderItems = json.data;
                let optHtml = '<option value="">-- Choose an item --</option>';
                json.data.forEach(item => {
                    const variant = [item.size, item.color].filter(Boolean).join(' / ');
                    const variantText = variant ? ` (${variant})` : '';
                    optHtml += `<option value="${item.product_id}" data-price="${item.unit_price || 0}" data-qty="${item.quantity || 1}" data-name="${(item.product_name || '').replace(/"/g, '&quot;')}" data-item-id="${item.sale_item_id || ''}" data-color="${encodeURIComponent(item.color || '')}" data-size="${encodeURIComponent(item.size || '')}">${item.product_name || 'Item'}${variantText} × ${item.quantity} (₱${parseFloat(item.unit_price || 0).toFixed(2)})</option>`;
                });
                selectElement.innerHTML = optHtml;

                selectElement.onchange = function() {
                    const selected = selectElement.options[selectElement.selectedIndex];
                    if (selected && itemIdHidden) {
                        itemIdHidden.value = selected.getAttribute('data-item-id') || '';
                    }

                    if (isExchange) {
                        const productName = selected ? selected.getAttribute('data-name') : '';
                        if (productName) {
                            loadExchangeVariants(productName);
                        } else {
                            resetExchangeVariantDropdowns('Select item first');
                        }
                    } else {
                        onDamageItemSelected(selected);
                    }
                };

                if (!isExchange) {
                    onDamageItemSelected(selectElement.options[selectElement.selectedIndex]);
                }
            } else {
                selectElement.innerHTML = '<option value="">No items found for this order</option>';
                if (isExchange) resetExchangeVariantDropdowns('No items in order');
            }
        } catch (e) {
            selectElement.innerHTML = '<option value="">Failed to load order items</option>';
            if (isExchange) resetExchangeVariantDropdowns('Failed to load items');
        }
    }

    window.openExchangeModal = function(saleCode, txnId) {
        document.getElementById('exchangeTxId').value = txnId;
        document.getElementById('exchangeSaleCodeInput').value = saleCode;
        document.getElementById('exchangeReqSaleCode').textContent = saleCode;
        
        resetExchangeVariantDropdowns('Select item first');

        const colorSelect = document.getElementById('exchangeReqColor');
        const sizeSelect = document.getElementById('exchangeReqSize');

        colorSelect.onchange = function() {
            updateExchangeDropdowns('color');
        };
        sizeSelect.onchange = function() {
            updateExchangeDropdowns('size');
        };

        const select = document.getElementById('exchangeItemSelect');
        const hiddenItemId = document.getElementById('exchangeSaleItemId');
        hiddenItemId.value = '';
        loadOrderItemsForSelect(saleCode, txnId, select, hiddenItemId, true);

        const modal = document.getElementById('exchangeRequestModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    window.closeExchangeModal = function() {
        const modal = document.getElementById('exchangeRequestModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        resetExchangeVariantDropdowns();
    };

    // --- DAMAGE MODAL LOGIC ---
    window.onDamageItemSelected = function(selected) {
        const qtyInput = document.getElementById('damageQtyInput');
        if (!selected || !selected.value) {
            if (qtyInput) {
                qtyInput.min = 1;
                qtyInput.max = 1;
                qtyInput.value = 1;
            }
            updateDamageQtyCalculations();
            return;
        }

        const purchasedQty = parseInt(selected.getAttribute('data-qty') || '1', 10);
        if (qtyInput) {
            qtyInput.min = 1;
            qtyInput.max = purchasedQty;
            let currentVal = parseInt(qtyInput.value || '1', 10);
            if (isNaN(currentVal) || currentVal < 1 || currentVal > purchasedQty) {
                currentVal = 1;
            }
            qtyInput.value = currentVal;
        }

        const purchasedText = document.getElementById('dmgPurchasedQtyText');
        const purchasedMax = document.getElementById('dmgPurchasedQtyMax');
        if (purchasedText) purchasedText.textContent = purchasedQty;
        if (purchasedMax) purchasedMax.textContent = purchasedQty;

        updateDamageQtyCalculations();
    };

    window.updateDamageQtyCalculations = function() {
        const select = document.getElementById('damageItemSelect');
        const qtyInput = document.getElementById('damageQtyInput');
        if (!select || !qtyInput) return;

        const selected = select.options[select.selectedIndex];
        const hasSelection = !!(selected && selected.value);
        const purchasedQty = hasSelection ? Math.max(1, parseInt(selected.getAttribute('data-qty') || '1', 10)) : 1;
        const unitPrice = hasSelection ? parseFloat(selected.getAttribute('data-price') || '0') : 0;

        let damagedQty = parseInt(qtyInput.value, 10);
        if (isNaN(damagedQty) || damagedQty < 1) {
            damagedQty = 1;
        }
        if (damagedQty > purchasedQty) {
            damagedQty = purchasedQty;
            qtyInput.value = purchasedQty;
        }

        const remainingQty = Math.max(0, purchasedQty - damagedQty);
        const replVal = unitPrice * damagedQty;

        const purchasedBreakdown = document.getElementById('dmgPurchasedBreakdown');
        const damagedBreakdown = document.getElementById('dmgDamagedBreakdown');
        const remainingBreakdown = document.getElementById('dmgRemainingBreakdown');
        const replValueElem = document.getElementById('dmgReplacementValue');

        if (purchasedBreakdown) purchasedBreakdown.textContent = hasSelection ? purchasedQty : '-';
        if (damagedBreakdown) damagedBreakdown.textContent = hasSelection ? damagedQty : '-';
        if (remainingBreakdown) remainingBreakdown.textContent = hasSelection ? remainingQty : '-';
        if (replValueElem) replValueElem.textContent = hasSelection ? ('₱' + replVal.toFixed(2)) : '₱0.00';
    };

    window.openDamageModal = function(saleCode, txnId) {
        document.getElementById('damageTxId').value = txnId;
        document.getElementById('damageSaleCodeInput').value = saleCode;
        document.getElementById('damageReqSaleCode').textContent = saleCode;
        const select = document.getElementById('damageItemSelect');
        const hiddenItemId = document.getElementById('damageSaleItemId');
        hiddenItemId.value = '';

        const qtyInput = document.getElementById('damageQtyInput');
        if (qtyInput) {
            qtyInput.min = 1;
            qtyInput.max = 1;
            qtyInput.value = 1;
        }
        updateDamageQtyCalculations();

        loadOrderItemsForSelect(saleCode, txnId, select, hiddenItemId, false);

        // Reset photos
        const input = document.getElementById('damagePhotosInput');
        if (input) input.value = '';
        const preview = document.getElementById('damagePhotosPreview');
        const label = document.getElementById('damagePhotosLabel');
        if (preview) {
            preview.innerHTML = '';
            preview.classList.add('hidden');
        }
        if (label) label.classList.remove('hidden');

        const modal = document.getElementById('damageReportModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    window.closeDamageModal = function() {
        const modal = document.getElementById('damageReportModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    window.previewDamagePhotos = function(input) {
        const previewContainer = document.getElementById('damagePhotosPreview');
        const label = document.getElementById('damagePhotosLabel');
        if (!previewContainer || !label) return;

        if (input.files && input.files.length > 0) {
            previewContainer.innerHTML = '';
            previewContainer.classList.remove('hidden');
            label.classList.add('hidden');

            Array.from(input.files).slice(0, 4).forEach((file) => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const div = document.createElement('div');
                    div.className = 'w-full h-20 rounded-xl overflow-hidden border border-red-200 relative shadow-sm';
                    div.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
                    previewContainer.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
        } else {
            previewContainer.classList.add('hidden');
            label.classList.remove('hidden');
        }
    };
</script>

<!-- REFUND DETAILS MODAL -->
<div id="refundDetailsModal" class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-950/60 px-4">
    <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-xl font-bold text-amber-600">Refund Details</h3>
                <p class="text-sm text-slate-500 mt-0.5">Your order has been cancelled and a refund was issued.</p>
            </div>
            <button onclick="closeRefundDetailsModal()" class="text-2xl text-slate-400 hover:text-slate-700">&times;</button>
        </div>
        <div class="p-6 space-y-5">
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-2xl">currency_exchange</span>
                </div>
                <div>
                    <p class="text-xs text-slate-500 font-medium">GCash Refund Reference No.</p>
                    <p id="refundDetailsRef" class="text-lg font-bold text-slate-800 mt-0.5"></p>
                </div>
            </div>

            <div>
                <p class="text-sm font-semibold mb-2 text-slate-700">Refund Proof</p>
                <div id="refundDetailsImgContainer" class="hidden rounded-xl overflow-hidden border border-slate-200">
                    <img id="refundDetailsImg" src="" alt="Refund Proof" class="w-full object-contain max-h-72">
                </div>
                <p id="refundDetailsNoImg" class="text-sm text-slate-400 italic">No image uploaded.</p>
            </div>

            <button 
                onclick="closeRefundDetailsModal()" 
                class="w-full py-3 bg-slate-900 text-white font-bold rounded-2xl hover:bg-slate-800 transition"
            >
                Close
            </button>
        </div>
    </div>
</div>

<style>
@keyframes highlight-pulse-intense {
    0% { background-color: transparent; }
    10% { background-color: rgba(16, 185, 129, 0.4); }
    30% { background-color: rgba(16, 185, 129, 0.1); }
    50% { background-color: rgba(16, 185, 129, 0.4); }
    70% { background-color: rgba(16, 185, 129, 0.1); }
    100% { background-color: transparent; }
}
.row-highlight {
    animation: highlight-pulse-intense 4s ease-in-out forwards;
    box-shadow: inset 4px 0 0 #10b981;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const highlightCode = urlParams.get('highlight');
    
    if (highlightCode) {
        console.log('Highlighting order:', highlightCode);
        
        // Try ID first
        let targetRow = document.getElementById('order-' + highlightCode.replace(/[^A-Za-z0-9_-]/g, ''));
        
        // Fallback: search by data attribute or text content
        if (!targetRow) {
            targetRow = Array.from(document.querySelectorAll('tr[data-sale-code]')).find(row => 
                row.getAttribute('data-sale-code') === highlightCode || 
                row.textContent.includes(highlightCode)
            );
        }

        if (targetRow) {
            // Find which page this order is on under the 'all' filter
            const allRows = Array.from(document.querySelectorAll('#ordersTableBody .order-row'));
            const rowIndex = allRows.indexOf(targetRow);
            if (rowIndex !== -1) {
                currentOrderPage = Math.floor(rowIndex / 10) + 1;
            }

            // Switch to 'All' to ensure the order is visible regardless of current filter
            filterOrders('all', true);

            setTimeout(() => {
                targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
                targetRow.classList.add('row-highlight');
                
                targetRow.style.backgroundColor = 'rgba(16, 185, 129, 0.05)';
                setTimeout(() => {
                    targetRow.style.backgroundColor = '';
                }, 5000);

                const newUrl = window.location.pathname;
                window.history.replaceState({}, document.title, newUrl);
            }, 500);
        } else {
            console.warn('Target order row not found for highlight:', highlightCode);
        }
    }

    // Pagination & Filter Logic for Customer Orders
    const filterBtns = document.querySelectorAll('.filter-btn');
    const ORDERS_PER_PAGE = 10;
    let currentActiveFilter = 'all';
    let currentOrderPage = 1;

    // Filter switcher
    function filterOrders(filterType, preservePage = false) {
        currentActiveFilter = filterType;
        if (!preservePage) {
            currentOrderPage = 1; // Reset to page 1 on filter change
        }
        
        // Update filter button styles
        filterBtns.forEach(btn => {
            if (btn.getAttribute('data-filter') === filterType) {
                btn.classList.add('bg-white', 'text-on-surface', 'shadow-sm');
                btn.classList.remove('text-secondary');
            } else {
                btn.classList.remove('bg-white', 'text-on-surface', 'shadow-sm');
                btn.classList.add('text-secondary');
            }
        });

        window.updateOrderPagination();
    }

    // Helper: Determine if a row matches the active tab filter
    function doesRowMatchFilter(row, filterType) {
        const isActive = row.getAttribute('data-active') === 'true';
        const status = row.getAttribute('data-status');
        const fulfillment = row.getAttribute('data-fulfillment');

        if (filterType === 'all') {
            return true;
        } else if (filterType === 'active') {
            return isActive;
        } else if (filterType === 'completed') {
            return (fulfillment === 'Completed');
        } else if (filterType === 'cancelled') {
            return (status === 'Refunded' || status === 'Rejected');
        }
        return true;
    }

    // Helper: Determine if a row matches the search input query
    function doesRowMatchSearch(row, searchQuery) {
        if (!searchQuery) return true;
        const text = (row.textContent || '').toLowerCase();
        return text.includes(searchQuery);
    }

    // Main Pagination & Filter rendering function
    window.updateOrderPagination = function() {
        const searchInput = document.querySelector('[data-search-input]');
        const searchQuery = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const allRows = Array.from(document.querySelectorAll('#ordersTableBody .order-row'));
        
        // Find matching rows considering both filter and search
        const matchingRows = allRows.filter(row => {
            return doesRowMatchFilter(row, currentActiveFilter) && doesRowMatchSearch(row, searchQuery);
        });

        const totalMatching = matchingRows.length;
        const totalPages = Math.max(1, Math.ceil(totalMatching / ORDERS_PER_PAGE));

        if (currentOrderPage > totalPages) {
            currentOrderPage = totalPages;
        }
        if (currentOrderPage < 1) {
            currentOrderPage = 1;
        }

        const startIndex = (currentOrderPage - 1) * ORDERS_PER_PAGE;
        const endIndex = startIndex + ORDERS_PER_PAGE;

        // Hide all rows first, then show only current page's matching rows
        allRows.forEach(row => {
            row.style.display = 'none';
            row.classList.add('hidden');
        });

        matchingRows.slice(startIndex, endIndex).forEach(row => {
            row.style.display = '';
            row.classList.remove('hidden');
        });

        // Update empty state if no rows match
        let emptyRow = document.getElementById('customerOrderEmptyRow');
        if (totalMatching === 0) {
            if (!emptyRow) {
                emptyRow = document.createElement('tr');
                emptyRow.id = 'customerOrderEmptyRow';
                emptyRow.innerHTML = '<td colspan="6" class="px-4 md:px-8 py-10 text-center text-secondary">No orders found.</td>';
                const tbody = document.getElementById('ordersTableBody');
                if (tbody) tbody.appendChild(emptyRow);
            }
            emptyRow.style.display = '';
        } else if (emptyRow) {
            emptyRow.style.display = 'none';
        }

        // Update range and total records text
        const showEl = document.getElementById('statShowingOrders');
        if (showEl) {
            if (totalMatching === 0) {
                showEl.textContent = 'Showing 0 of 0 orders';
            } else {
                const rangeStart = startIndex + 1;
                const rangeEnd = Math.min(endIndex, totalMatching);
                showEl.innerHTML = `Showing <span class="font-bold text-slate-800">${rangeStart}–${rangeEnd}</span> of <span class="font-bold text-slate-800">${totalMatching}</span> order(s) (Page <span class="font-bold text-slate-800">${currentOrderPage}</span> of <span class="font-bold text-slate-800">${totalPages}</span>)`;
            }
        }

        renderPaginationControls(totalPages);
    };

    // Render Previous, Next, Page Numbers, and Ellipses
    function renderPaginationControls(totalPages) {
        const controlsContainer = document.getElementById('orderPaginationControls');
        if (!controlsContainer) return;

        if (totalPages <= 1) {
            controlsContainer.innerHTML = '';
            return;
        }

        let html = '';

        // Previous button
        if (currentOrderPage > 1) {
            html += `
                <button type="button" 
                        onclick="window.goToOrderPage(${currentOrderPage - 1})"
                        aria-label="Previous Page"
                        class="w-9 h-9 flex items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition shadow-xs cursor-pointer">
                    <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                </button>
            `;
        } else {
            html += `
                <button type="button" disabled 
                        aria-label="Previous Page"
                        class="w-9 h-9 flex items-center justify-center rounded-xl border border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed">
                    <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                </button>
            `;
        }

        // Page numbers window (e.g. 1, ..., 4, 5, 6, ..., 10)
        const pages = [];
        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || Math.abs(p - currentOrderPage) <= 1) {
                pages.push(p);
            }
        }

        let prevP = null;
        for (const p of pages) {
            if (prevP !== null && p - prevP > 1) {
                html += `<span class="px-1 text-xs text-slate-400 font-bold select-none">…</span>`;
            }

            const isActive = (p === currentOrderPage);
            const activeClasses = 'bg-[#EC1760] text-white border-[#EC1760] shadow-sm';
            const inactiveClasses = 'bg-white border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] shadow-xs';

            html += `
                <button type="button" 
                        onclick="window.goToOrderPage(${p})"
                        class="min-w-[36px] h-9 px-2.5 rounded-xl text-xs font-bold border transition-all text-center cursor-pointer ${isActive ? activeClasses : inactiveClasses}">
                    ${p}
                </button>
            `;
            prevP = p;
        }

        // Next button
        if (currentOrderPage < totalPages) {
            html += `
                <button type="button" 
                        onclick="window.goToOrderPage(${currentOrderPage + 1})"
                        aria-label="Next Page"
                        class="w-9 h-9 flex items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition shadow-xs cursor-pointer">
                    <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                </button>
            `;
        } else {
            html += `
                <button type="button" disabled 
                        aria-label="Next Page"
                        class="w-9 h-9 flex items-center justify-center rounded-xl border border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed">
                    <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                </button>
            `;
        }

        controlsContainer.innerHTML = html;
    }

    // Navigate to a specific page
    window.goToOrderPage = function(page) {
        currentOrderPage = page;
        window.updateOrderPagination();
        const tableContainer = document.querySelector('.panel');
        if (tableContainer) {
            tableContainer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    };

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterOrders(btn.getAttribute('data-filter'));
        });
    });

    // Topbar search input integration
    const topbarSearchInput = document.querySelector('[data-search-input]');
    if (topbarSearchInput) {
        topbarSearchInput.addEventListener('input', () => {
            currentOrderPage = 1; // Reset to page 1 on search
            window.updateOrderPagination();
        });
    }

    // --- FUNCTION TO REFRESH ORDERS TABLE AND STATS DYNAMICALLY ---
    window.refreshOrdersTable = async function() {
        try {
            const tbody = document.getElementById('ordersTableBody');
            if (tbody && typeof window.renderTableSkeleton === 'function') {
                window.renderTableSkeleton(tbody, 6, 4);
            }

            const res = await fetch('customer_order.php?partial=orders_table', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const text = await res.text();
            
            // Extract stats if embedded
            const statsMatch = text.match(/<!--\s*STATS_UPDATE:(\{.*?\})\s*-->/);
            if (statsMatch) {
                try {
                    const stats = JSON.parse(statsMatch[1]);
                    const activeEl = document.getElementById('statActiveOrders');
                    const totalEl = document.getElementById('statTotalOrders');
                    if (activeEl) activeEl.textContent = stats.active;
                    if (totalEl) totalEl.textContent = stats.total;
                } catch (e) {}
            }

            // Clean text without the comment
            const cleanHtml = text.replace(/<!--\s*STATS_UPDATE:\{.*?\}\s*-->/, '').trim();
            const currentTbody = document.getElementById('ordersTableBody');
            if (currentTbody) {
                currentTbody.innerHTML = cleanHtml;
                window.updateOrderPagination();
            }
        } catch (err) {
            console.error('Failed to refresh orders table:', err);
        }
    };

    // Initialize pagination on load
    window.updateOrderPagination();

    // Helper for toast notifications
    window.showToastMessage = function(message, isSuccess = true) {
        const oldToast = document.getElementById('customerOrderDynamicToast');
        if (oldToast) oldToast.remove();

        const toast = document.createElement('div');
        toast.id = 'customerOrderDynamicToast';
        toast.className = 'fixed bottom-6 right-6 z-[300] flex items-center gap-3 px-5 py-3.5 rounded-2xl shadow-2xl text-sm font-semibold text-white transition-all duration-300 translate-y-4 opacity-0';
        toast.style.backgroundColor = isSuccess ? '#16A34A' : '#DC2626';
        toast.innerHTML = `
            <span class="material-symbols-outlined text-lg">${isSuccess ? 'check_circle' : 'error'}</span>
            <span>${message}</span>
            <button type="button" onclick="this.parentElement.remove()" class="ml-2 opacity-80 hover:opacity-100 transition leading-none">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        `;
        document.body.appendChild(toast);

        requestAnimationFrame(() => {
            toast.classList.remove('translate-y-4', 'opacity-0');
        });

        setTimeout(() => {
            toast.classList.add('translate-y-4', 'opacity-0');
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    };

    // --- RESEND PAYMENT FORM AJAX ---
    const resendForm = document.querySelector('form[action="actions/customer_resend_payment.php"]');
    if (resendForm) {
        resendForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const refInput = resendForm.querySelector('input[name="reference_no"]');
            const fileInput = document.getElementById('resendInput');
            if (refInput && fileInput && fileInput.ocrText) {
                const enteredDigits = refInput.value.replace(/[^a-zA-Z0-9]/g, '');
                const ocrDigits = fileInput.ocrText.replace(/[^a-zA-Z0-9]/g, '');
                
                if (enteredDigits.length < 4 || enteredDigits.length > 21) {
                    if (typeof window.showErrorModal === 'function') {
                        window.showErrorModal('Invalid Reference Number', 'The reference number must be between 4 and 21 characters only.');
                    } else {
                        alert('The reference number must be between 4 and 21 characters only.');
                    }
                    return false;
                }

                if (!ocrDigits.toLowerCase().includes(enteredDigits.toLowerCase())) {
                    if (typeof window.showErrorModal === 'function') {
                        window.showErrorModal('Reference Mismatch', 'The reference number you entered does not match the reference number found on the uploaded receipt image.');
                    } else {
                        alert('The reference number you entered does not match the reference number found on the uploaded receipt image.');
                    }
                    return false;
                }

                // Check amount
                const amtInput = resendForm.querySelector('input[name="total_amount"]');
                if (amtInput) {
                    const totalAmount = parseFloat(amtInput.value);
                    const normalizedOcrText = fileInput.ocrText.replace(/,/g, '');
                    let matchedAmount = false;
                    
                    if (!isNaN(totalAmount) && totalAmount > 0) {
                        const amtStr = totalAmount.toString();
                        const amtFormatted = totalAmount.toFixed(2);
                        if (normalizedOcrText.includes(amtStr) || normalizedOcrText.includes(amtFormatted)) {
                            matchedAmount = true;
                        }
                        
                        if (!matchedAmount) {
                            if (typeof window.showErrorModal === 'function') {
                                window.showErrorModal('Amount Mismatch', `The expected total (₱${totalAmount.toFixed(2)}) was not found on the uploaded receipt.`);
                            } else {
                                alert(`The expected total (₱${totalAmount.toFixed(2)}) was not found on the uploaded receipt.`);
                            }
                            return false;
                        }
                    }
                }
                
                // Add hidden input with OCR text for backend validation
                let ocrInput = document.getElementById('ocrTextInput');
                if (!ocrInput) {
                    ocrInput = document.createElement('input');
                    ocrInput.type = 'hidden';
                    ocrInput.name = 'ocr_text';
                    ocrInput.id = 'ocrTextInput';
                    resendForm.appendChild(ocrInput);
                }
                ocrInput.value = fileInput.ocrText;
            }

            const submitBtn = resendForm.querySelector('button[type="submit"]');
            const originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `
                    <div class="flex items-center justify-center gap-2">
                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Submitting...</span>
                    </div>
                `;
            }

            try {
                const formData = new FormData(resendForm);
                formData.append('ajax', '1');

                const res = await fetch('actions/customer_resend_payment.php', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();

                if (data.success) {
                    closeResendModal();
                    resendForm.reset();
                    showToastMessage(data.message || 'Payment proof resent successfully!');
                    await refreshOrdersTable();
                } else {
                    if (typeof window.showErrorModal === 'function') {
                        window.showErrorModal('Error', data.message || 'Failed to resend payment proof.');
                    } else {
                        alert(data.message || 'Failed to resend payment proof.');
                    }
                }
            } catch (err) {
                alert('A network error occurred while submitting payment proof.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnHtml;
                }
            }
        });
    }

    // --- REFUND REQUEST FORM AJAX ---
    const refundForm = document.querySelector('form[action="actions/customer_request_refund.php"]');
    if (refundForm) {
        refundForm.addEventListener('submit', async function(e) {
            e.preventDefault();

            const submitBtn = refundForm.querySelector('button[type="submit"]');
            const originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `
                    <div class="flex items-center justify-center gap-2">
                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Submitting...</span>
                    </div>
                `;
            }

            try {
                const formData = new FormData(refundForm);
                formData.append('ajax', '1');

                const res = await fetch('actions/customer_request_refund.php', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();

                if (data.success) {
                    closeRefundRequestModal();
                    refundForm.reset();
                    showToastMessage(data.message || 'Your refund request has been submitted successfully.');
                    await refreshOrdersTable();
                } else {
                    if (typeof window.showErrorModal === 'function') {
                        window.showErrorModal('Error', data.message || 'Failed to submit refund request.');
                    } else {
                        alert(data.message || 'Failed to submit refund request.');
                    }
                }
            } catch (err) {
                alert('A network error occurred while submitting refund request.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnHtml;
                }
            }
        });
    }

    // --- EXCHANGE & DAMAGE REQUEST FORMS AJAX ---
    const exchangeForm = document.querySelector('#exchangeRequestModal form[action="actions/customer_submit_request.php"]');
    if (exchangeForm) {
        exchangeForm.addEventListener('submit', async function(e) {
            e.preventDefault();

            const submitBtn = document.getElementById('exchangeSubmitBtn') || exchangeForm.querySelector('button[type="submit"]');
            const originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `
                    <div class="flex items-center justify-center gap-2">
                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Submitting...</span>
                    </div>
                `;
            }

            try {
                const formData = new FormData(exchangeForm);
                formData.append('ajax', '1');

                const res = await fetch('actions/customer_submit_request.php', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();

                if (data.success) {
                    closeExchangeModal();
                    exchangeForm.reset();
                    showToastMessage(data.message || 'Your exchange request has been submitted for review.');
                    await refreshOrdersTable();
                } else {
                    if (typeof window.showErrorModal === 'function') {
                        window.showErrorModal('Error', data.message || 'Failed to submit exchange request.');
                    } else {
                        alert(data.message || 'Failed to submit exchange request.');
                    }
                }
            } catch (err) {
                alert('A network error occurred while submitting exchange request.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnHtml;
                }
            }
        });
    }

    const damageForm = document.querySelector('#damageReportModal form[action="actions/customer_submit_request.php"]');
    if (damageForm) {
        damageForm.addEventListener('submit', async function(e) {
            e.preventDefault();

            const submitBtn = damageForm.querySelector('button[type="submit"]');
            const originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `
                    <div class="flex items-center justify-center gap-2">
                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Submitting...</span>
                    </div>
                `;
            }

            try {
                const formData = new FormData(damageForm);
                formData.append('ajax', '1');

                const res = await fetch('actions/customer_submit_request.php', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();

                if (data.success) {
                    closeDamageModal();
                    damageForm.reset();
                    showToastMessage(data.message || 'Your damage report has been submitted for review.');
                    await refreshOrdersTable();
                } else {
                    if (typeof window.showErrorModal === 'function') {
                        window.showErrorModal('Error', data.message || 'Failed to submit damage report.');
                    } else {
                        alert(data.message || 'Failed to submit damage report.');
                    }
                }
            } catch (err) {
                alert('A network error occurred while submitting damage report.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnHtml;
                }
            }
        });
    }

    // --- ORDER RECEIVED CONFIRMATION MODAL & TOAST ---
    const orderReceivedModal = document.getElementById('orderReceivedConfirmModal');
    const orderReceivedConfirmBtn = document.getElementById('orderReceivedConfirmBtn');
    const orderReceivedCancelBtn = document.getElementById('orderReceivedCancelBtn');
    let pendingOrderReceivedForm = null;

    window.showOrderReceivedToast = function(message) {
        showToastMessage(message, true);
    };

    function openOrderReceivedDialog(form) {
        pendingOrderReceivedForm = form;
        if (orderReceivedModal) {
            orderReceivedModal.classList.remove('hidden');
            orderReceivedModal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeOrderReceivedDialog() {
        pendingOrderReceivedForm = null;
        if (orderReceivedModal) {
            orderReceivedModal.classList.add('hidden');
            orderReceivedModal.classList.remove('flex');
            document.body.style.overflow = '';
        }
    }

    if (orderReceivedCancelBtn) {
        orderReceivedCancelBtn.addEventListener('click', function(e) {
            e.preventDefault();
            closeOrderReceivedDialog();
        });
    }

    if (orderReceivedModal) {
        orderReceivedModal.addEventListener('click', function(e) {
            if (e.target === orderReceivedModal) {
                closeOrderReceivedDialog();
            }
        });
    }

    if (orderReceivedConfirmBtn) {
        const originalConfirmBtnHtml = orderReceivedConfirmBtn.innerHTML;
        orderReceivedConfirmBtn.addEventListener('click', async function() {
            if (pendingOrderReceivedForm) {
                orderReceivedConfirmBtn.disabled = true;
                orderReceivedConfirmBtn.classList.add('opacity-75', 'cursor-not-allowed');
                orderReceivedConfirmBtn.innerHTML = `
                    <div class="flex items-center justify-center gap-2">
                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Updating...</span>
                    </div>
                `;

                const formToSubmit = pendingOrderReceivedForm;
                try {
                    const formData = new FormData(formToSubmit);
                    formData.append('ajax', '1');

                    const res = await fetch('actions/customer_order_received.php', {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();

                    closeOrderReceivedDialog();

                    if (data.success) {
                        showOrderReceivedToast(data.message || 'Order successfully marked as received!');
                        await refreshOrdersTable();
                    } else {
                        if (typeof window.showErrorModal === 'function') {
                            window.showErrorModal('Error', data.message || 'Failed to update order status.');
                        } else {
                            alert(data.message || 'Failed to update order status.');
                        }
                    }
                } catch (err) {
                    closeOrderReceivedDialog();
                    alert('Network error while marking order as received.');
                } finally {
                    orderReceivedConfirmBtn.disabled = false;
                    orderReceivedConfirmBtn.classList.remove('opacity-75', 'cursor-not-allowed');
                    orderReceivedConfirmBtn.innerHTML = originalConfirmBtnHtml;
                }
            }
        });
    }

    // Intercept submit on all Order Received forms using event delegation
    document.addEventListener('submit', function(e) {
        const form = e.target.closest('.order-received-form');
        if (form) {
            e.preventDefault();
            openOrderReceivedDialog(form);
        }
    });
});
</script>

<!-- CHECKOUT SUCCESS TOAST NOTIFICATION -->
<style>
@keyframes checkoutToastSlideIn {
    0% {
        opacity: 0;
        transform: translate(-50%, -20px) scale(0.96);
    }
    100% {
        opacity: 1;
        transform: translate(-50%, 0) scale(1);
    }
}
@keyframes checkoutToastSlideOut {
    0% {
        opacity: 1;
        transform: translate(-50%, 0) scale(1);
    }
    100% {
        opacity: 0;
        transform: translate(-50%, -20px) scale(0.96);
    }
}
.checkout-toast-in {
    animation: checkoutToastSlideIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
.checkout-toast-out {
    animation: checkoutToastSlideOut 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
</style>

<div id="checkoutSuccessToast" 
     role="status" 
     aria-live="polite"
     class="fixed top-6 left-1/2 -translate-x-1/2 z-[300] hidden w-[calc(100%-2rem)] max-w-md pointer-events-none">
    <div class="bg-white rounded-2xl shadow-xl shadow-slate-900/10 border border-pink-100 p-4 sm:p-5 flex items-start gap-3.5 sm:gap-4 pointer-events-auto relative overflow-hidden ring-1 ring-black/5">
        <!-- Brand Pink Left Accent Bar -->
        <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-[#EC1760]"></div>
        
        <!-- Brand Pink Icon Container & Check Icon -->
        <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-[#EC1760]/10 text-[#EC1760] flex items-center justify-center shrink-0 ml-1">
            <span class="material-symbols-outlined text-2xl sm:text-[26px]">check_circle</span>
        </div>
        
        <!-- Toast Text Content -->
        <div class="flex-1 min-w-0 pr-1">
            <h4 id="checkoutSuccessToastTitle" class="font-bold text-[#0B141B] text-sm sm:text-base leading-snug">
                Transaction Successful!
            </h4>
            <p id="checkoutSuccessToastMessage" class="text-xs sm:text-sm text-slate-500 mt-0.5 leading-relaxed">
                Your order has been placed successfully.
            </p>
        </div>
        
        <!-- Non-mandatory Close Button -->
        <button type="button" 
                onclick="hideCheckoutSuccessToast()" 
                class="text-slate-400 hover:text-[#0B141B] p-1 rounded-lg transition-colors shrink-0 -mr-1 -mt-1"
                aria-label="Dismiss notification">
            <span class="material-symbols-outlined text-lg leading-none">close</span>
        </button>
    </div>
</div>

<?php render_footer(); ?>

<script>
var checkoutToastTimer = null;
var checkoutToastExitTimer = null;

window.showCheckoutSuccessToast = function(title, message) {
    const blockingModal = document.getElementById('systemSuccessModal');
    if (blockingModal) {
        blockingModal.classList.add('hidden');
        blockingModal.classList.remove('flex');
    }

    const toast = document.getElementById('checkoutSuccessToast');
    const titleEl = document.getElementById('checkoutSuccessToastTitle');
    const msgEl = document.getElementById('checkoutSuccessToastMessage');
    if (!toast || !titleEl || !msgEl) return;

    titleEl.textContent = title || 'Transaction Successful!';
    msgEl.textContent = message || 'Your order has been placed successfully.';

    toast.classList.remove('hidden', 'checkout-toast-out');
    toast.classList.add('checkout-toast-in');

    clearTimeout(checkoutToastTimer);
    clearTimeout(checkoutToastExitTimer);
    checkoutToastTimer = setTimeout(function() {
        hideCheckoutSuccessToast();
    }, 4000);
};

window.hideCheckoutSuccessToast = function() {
    const toast = document.getElementById('checkoutSuccessToast');
    if (!toast || toast.classList.contains('hidden')) return;

    toast.classList.remove('checkout-toast-in');
    toast.classList.add('checkout-toast-out');

    clearTimeout(checkoutToastExitTimer);
    checkoutToastExitTimer = setTimeout(function() {
        toast.classList.add('hidden');
        toast.classList.remove('checkout-toast-out');
    }, 260);
};

// Also intercept showSuccessModal on customer_order.php if message is about transaction completion
var origShowSuccessModal = window.origShowSuccessModal || window.showSuccessModal;
window.origShowSuccessModal = origShowSuccessModal;
window.showSuccessModal = function(title, message) {
    if (message && (
        message.toLowerCase().includes('transaction completed') ||
        message.toLowerCase().includes('order has been placed')
    )) {
        showCheckoutSuccessToast('Transaction Successful!', 'Your order has been placed successfully.');
        return;
    }
    if (typeof origShowSuccessModal === 'function') {
        origShowSuccessModal(title, message);
    }
};
</script>
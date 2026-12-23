<?php
require_once 'config/database.php';
require_once 'includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_login();

if (($_SESSION['user_type'] ?? '') !== 'staff') {
    header('Location: login.php?message=' . urlencode('Access denied.') . '&type=error');
    exit;
}

// Only show Verified transactions (payment confirmed by admin)
$tab = $_GET['tab'] ?? 'all'; // all | pickup | delivery

$where = "t.status = 'Verified'";
if ($tab === 'pickup')   $where .= " AND t.shipping_method = 'pickup'";
if ($tab === 'delivery') $where .= " AND t.shipping_method = 'delivery'";

$orders = fetch_all($pdo,
    "SELECT t.id AS txn_id, t.customer_name, t.amount, t.shipping_method,
            t.fulfillment_status, t.transaction_date, t.status,
            s.sale_code,
            GROUP_CONCAT(DISTINCT p.name ORDER BY p.name SEPARATOR ', ') AS products
     FROM transactions t
     LEFT JOIN sales s ON s.id = t.sale_id
     LEFT JOIN sales s2 ON s2.sale_code = s.sale_code
     LEFT JOIN products p ON p.id = s2.product_id
     WHERE t.status = 'Verified' AND t.customer_id IS NOT NULL
     GROUP BY t.id
     ORDER BY t.transaction_date DESC"
);

$allVerifiedOrders = $orders;

// Count by fulfillment status (respecting active tab)
$counts = [
    'Verified'  => 0,
    'Preparing' => 0,
    'Ready'     => 0,
    'Completed' => 0,
];
foreach ($allVerifiedOrders as $o) {
    if ($tab === 'pickup' && ($o['shipping_method'] ?? '') !== 'pickup') continue;
    if ($tab === 'delivery' && ($o['shipping_method'] ?? '') !== 'delivery') continue;
    $fs = $o['fulfillment_status'] ?? 'Verified';
    if (isset($counts[$fs])) $counts[$fs]++;
}

$skeletonType = 'pos';
render_head('Staff – Pick-up & Delivery | Betty Threads');
render_sidebar('staff_pickup_delivery.php');
?>
<!-- Leaflet CSS & JS for Order Delivery Map -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<main class="content-shell">
<?php render_topbar('Search orders...'); ?>

<div class="p-4 md:p-6 xl:p-8 max-w-[1380px] mx-auto">
<?php render_flash(); ?>

<!-- Inline Toast Container for AJAX Actions -->
<div id="fulfillmentToast" class="fixed top-5 right-5 z-[200] max-w-sm hidden transition-all duration-300">
    <div class="flex items-center gap-3 px-4 py-3 rounded-2xl shadow-xl text-sm font-semibold text-white bg-slate-900 border border-slate-700/50" id="fulfillmentToastInner">
        <span class="material-symbols-outlined text-lg" id="fulfillmentToastIcon">check_circle</span>
        <span id="fulfillmentToastMessage">Action completed</span>
    </div>
</div>

<div class="mb-8 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="font-headline text-3xl md:text-5xl font-bold">Pick-up & Delivery</h1>
    </div>
    <div class="flex gap-2 flex-wrap" id="fulfillmentTabs">
        <a href="?tab=all" data-tab-btn="all" class="tab-filter-btn px-5 py-2 rounded-full text-sm font-semibold transition <?= $tab==='all' ? 'bg-primary text-white shadow' : 'bg-surface-container-low hover:bg-surface-container' ?>">All</a>
        <a href="?tab=pickup" data-tab-btn="pickup" class="tab-filter-btn px-5 py-2 rounded-full text-sm font-semibold transition <?= $tab==='pickup' ? 'bg-primary text-white shadow' : 'bg-surface-container-low hover:bg-surface-container' ?>">
            <span class="material-symbols-outlined text-sm align-middle">store</span> Pick-up
        </a>
        <a href="?tab=delivery" data-tab-btn="delivery" class="tab-filter-btn px-5 py-2 rounded-full text-sm font-semibold transition <?= $tab==='delivery' ? 'bg-primary text-white shadow' : 'bg-surface-container-low hover:bg-surface-container' ?>">
            <span class="material-symbols-outlined text-sm align-middle">local_shipping</span> Delivery
        </a>
    </div>
</div>

<!-- STAT CARDS -->
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
    <?php
    $stats = [
        ['label' => 'To Prepare',  'key' => 'Verified'],
        ['label' => 'Preparing',   'key' => 'Preparing'],
        ['label' => 'Ready / Out', 'key' => 'Ready'],
        ['label' => 'Received',    'key' => 'Completed'],
    ];
    foreach ($stats as $s): ?>
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 transition hover:border-slate-300 dark:hover:border-slate-700">
        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider"><?= $s['label'] ?></p>
        <p class="text-2xl md:text-3xl font-bold font-headline mt-1 text-slate-900 dark:text-slate-100" data-stat-key="<?= $s['key'] ?>"><?= $counts[$s['key']] ?></p>
    </div>
    <?php endforeach; ?>
</div>

<!-- ORDER TABLE -->
<div class="panel overflow-hidden relative" id="ordersPanel">
    <!-- Panel Loading Overlay with realistic skeleton rows -->
    <div id="ordersLoadingOverlay" class="hidden absolute inset-0 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs z-20 flex-col justify-start p-6 pointer-events-none space-y-3">
        <div class="h-11 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 rounded-xl">
            <div class="w-24 h-4 rounded skeleton-shimmer"></div>
            <div class="w-36 h-4 rounded skeleton-shimmer"></div>
            <div class="w-32 h-4 rounded skeleton-shimmer"></div>
            <div class="w-20 h-4 rounded skeleton-shimmer"></div>
            <div class="ml-auto w-24 h-4 rounded skeleton-shimmer"></div>
        </div>
        <div class="space-y-2.5">
            <div class="h-14 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800/60">
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-36 h-4 rounded skeleton-shimmer"></div>
                <div class="w-44 h-4 rounded skeleton-shimmer"></div>
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
            </div>
            <div class="h-14 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800/60">
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-40 h-4 rounded skeleton-shimmer"></div>
                <div class="w-36 h-4 rounded skeleton-shimmer"></div>
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
            </div>
            <div class="h-14 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800/60">
                <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                <div class="w-32 h-4 rounded skeleton-shimmer"></div>
                <div class="w-48 h-4 rounded skeleton-shimmer"></div>
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="ml-auto w-20 h-6 rounded-full skeleton-shimmer"></div>
            </div>
        </div>
    </div>

    <div class="px-6 py-5 border-b border-outline-variant/10">
        <h2 class="text-xl font-bold">Orders</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[650px] md:min-w-[850px] lg:w-full text-left text-xs sm:text-sm">
            <thead class="bg-surface-container-low sticky top-0 z-10 border-b border-outline-variant/15">
                <tr>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 text-[10px] sm:text-xs font-bold uppercase tracking-wider whitespace-nowrap">Order ID</th>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 text-[10px] sm:text-xs font-bold uppercase tracking-wider whitespace-nowrap">Customer</th>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 text-[10px] sm:text-xs font-bold uppercase tracking-wider">Items</th>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 text-[10px] sm:text-xs font-bold uppercase tracking-wider whitespace-nowrap">Amount</th>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 text-[10px] sm:text-xs font-bold uppercase tracking-wider whitespace-nowrap">Method</th>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 text-[10px] sm:text-xs font-bold uppercase tracking-wider whitespace-nowrap">Status</th>
                    <th class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 text-[10px] sm:text-xs font-bold uppercase tracking-wider text-right whitespace-nowrap">Action</th>
                </tr>
            </thead>
            <tbody id="ordersTableBody">
                <?php foreach ($orders as $o): ?>
                <?php
                    $fs = $o['fulfillment_status'] ?? 'Verified';
                    $isDelivery = $o['shipping_method'] === 'delivery';

                    $statusLabel = match($fs) {
                        'Verified'  => 'To Prepare',
                        'Preparing' => 'Preparing',
                        'Ready'     => $isDelivery ? 'Out for Delivery' : 'Ready for Pick-up',
                        'Completed' => 'Received',
                        default     => $fs
                    };

                    $statusClass = match($fs) {
                        'Verified'  => 'bg-blue-100 text-blue-700',
                        'Preparing' => 'bg-amber-100 text-amber-700',
                        'Ready'     => 'bg-violet-100 text-violet-700',
                        'Completed' => 'bg-emerald-100 text-emerald-700',
                        default     => 'bg-slate-100 text-slate-600'
                    };
                    $matchesInitialTab = ($tab === 'all' || ($o['shipping_method'] ?? '') === $tab);
                ?>
                <tr id="order-<?= (int)$o['txn_id'] ?>" 
                    data-search-row 
                    data-order-row 
                    data-shipping="<?= e($o['shipping_method'] ?? 'pickup') ?>"
                    data-fulfillment="<?= e($fs) ?>"
                    style="<?= $matchesInitialTab ? '' : 'display: none;' ?>"
                    class="border-b border-outline-variant/10 hover:bg-surface-container-lowest/50 transition duration-300 align-top">
                    <td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5 whitespace-nowrap">
                        <button type="button" onclick="viewOrderDetails('<?= e(addslashes($o['sale_code'])) ?>', '<?= (int)$o['txn_id'] ?>')" class="font-bold text-slate-900 hover:text-primary transition-colors text-left flex items-center gap-1 group">
                            <span class="font-mono bg-slate-100 hover:bg-slate-200 px-2 py-0.5 rounded-lg text-xs sm:text-sm">#<?= e($o['sale_code']) ?></span>
                            <span class="material-symbols-outlined text-[13px] opacity-0 group-hover:opacity-100 transition-opacity text-primary">open_in_new</span>
                        </button>
                        <p class="text-[10px] sm:text-xs text-secondary mt-1"><?= date('M d, g:i A', strtotime($o['transaction_date'])) ?></p>
                        <button type="button" onclick="viewOrderDetails('<?= e(addslashes($o['sale_code'])) ?>', '<?= (int)$o['txn_id'] ?>')" class="mt-1 text-[10px] sm:text-[11px] font-bold text-primary hover:underline flex items-center gap-1 whitespace-nowrap">
                            <span class="material-symbols-outlined text-[12px] sm:text-[13px]">list_alt</span>View Details
                        </button>
                    </td>
                    <td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5 font-medium text-xs sm:text-sm whitespace-nowrap max-w-[120px] sm:max-w-none truncate"><?= e($o['customer_name']) ?></td>
                    <td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5">
                        <button 
                            type="button"
                            onclick="viewOrderDetails('<?= e($o['sale_code']) ?>', '<?= (int)$o['txn_id'] ?>')"
                            class="text-left group align-top"
                        >
                            <p class="text-secondary max-w-[140px] sm:max-w-[200px] truncate text-xs sm:text-sm group-hover:text-primary transition-colors" title="<?= e($o['products']) ?>"><?= e($o['products']) ?></p>
                            <span class="text-[9px] sm:text-[10px] font-bold text-primary flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                                <span class="material-symbols-outlined text-xs">visibility</span>
                                View Full List
                            </span>
                        </button>
                    </td>
                    <td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5 font-bold text-xs sm:text-sm whitespace-nowrap"><?= money($o['amount']) ?></td>
                    <td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5 whitespace-nowrap">
                        <span class="inline-flex items-center gap-1 text-[11px] sm:text-xs font-semibold">
                            <span class="material-symbols-outlined text-sm"><?= $isDelivery ? 'local_shipping' : 'store' ?></span>
                            <?= $isDelivery ? 'Delivery' : 'Pick-up' ?>
                        </span>
                    </td>
                    <td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5 status-cell whitespace-nowrap">
                        <span class="status-pill text-[10px] sm:text-xs <?= $statusClass ?>"><?= e($statusLabel) ?></span>
                    </td>
                    <td class="px-3 sm:px-4 md:px-6 py-3 sm:py-4 md:py-5 text-right action-cell whitespace-nowrap">
                        <?php if ($fs === 'Verified'): ?>
                            <form action="actions/staff_update_fulfillment.php" method="POST" class="fulfillment-form inline-block">
                                <input type="hidden" name="txn_id" value="<?= (int)$o['txn_id'] ?>">
                                <input type="hidden" name="action" value="mark_preparing">
                                <button type="submit" class="px-4 py-2 bg-amber-500 text-white rounded-xl font-semibold text-xs hover:bg-amber-600 transition shadow-sm inline-flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-sm">manufacturing</span>
                                    <span>Start Preparing</span>
                                </button>
                            </form>
                        <?php elseif ($fs === 'Preparing'): ?>
                            <form action="actions/staff_update_fulfillment.php" method="POST" class="fulfillment-form inline-block">
                                <input type="hidden" name="txn_id" value="<?= (int)$o['txn_id'] ?>">
                                <input type="hidden" name="action" value="mark_ready">
                                <button type="submit" class="px-4 py-2 bg-violet-600 text-white rounded-xl font-semibold text-xs hover:bg-violet-700 transition shadow-sm inline-flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-sm"><?= $isDelivery ? 'local_shipping' : 'storefront' ?></span>
                                    <span><?= $isDelivery ? 'Mark Out for Delivery' : 'Mark Ready for Pick-up' ?></span>
                                </button>
                            </form>
                        <?php elseif ($fs === 'Ready'): ?>
                            <span class="text-xs text-secondary italic">Waiting for customer confirmation...</span>
                        <?php elseif ($fs === 'Completed'): ?>
                            <span class="text-xs text-emerald-600 font-semibold flex items-center justify-end gap-1">
                                <span class="material-symbols-outlined text-sm">check_circle</span> Done
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr id="emptyOrdersRow" class="<?= $orders ? 'hidden' : '' ?>">
                    <td colspan="7" class="px-4 py-10 text-center text-secondary text-xs sm:text-sm">No verified orders found.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- PAGINATION FOOTER -->
    <div id="staffPaginationContainer" class="px-4 sm:px-6 py-4 border-t border-outline-variant/15 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-surface-container-lowest/50">
        <p id="staffShowingOrders" class="text-xs text-secondary font-medium shrink-0">Showing orders...</p>
        <div id="staffPaginationControls" class="flex items-center gap-1.5 flex-wrap justify-center"></div>
    </div>
</div>

</div>
</main>

<!-- ORDER DETAILS MODAL -->
<div id="orderDetailsModal" class="fixed inset-0 z-[120] hidden items-center justify-center bg-black/60 backdrop-blur-sm px-4 py-6">
    <div class="relative w-full max-w-2xl bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden flex flex-col max-h-[90vh] animate-in fade-in zoom-in duration-200">
        <!-- Header -->
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div>
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-2xl">receipt_long</span>
                    <h3 class="text-xl font-bold text-slate-900">Order &amp; Customer Details</h3>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Order Code: <span id="modalSaleCode" class="font-mono font-bold text-slate-800"></span></p>
            </div>
            <button type="button" onclick="closeDetailsModal()" class="w-10 h-10 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition-colors">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <!-- Body -->
        <div id="orderDetailsBody" class="p-6 overflow-y-auto space-y-5">
            <div id="modalLoading" class="py-16 text-center">
                <div class="inline-block w-8 h-8 border-4 border-primary/20 border-t-primary rounded-full animate-spin"></div>
                <p class="text-xs text-slate-500 mt-3 font-medium">Loading order details...</p>
            </div>
            <div id="modalDetailsContent" class="hidden"></div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
            <span class="text-xs text-slate-400">Betty Threads Fulfillment</span>
            <button type="button" onclick="closeDetailsModal()" class="px-5 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 font-bold text-xs text-slate-700 transition">
                Close
            </button>
        </div>
    </div>
</div>

<script>
let _staffDeliveryMap = null;

async function viewOrderDetails(saleCode, txId) {
    const modal = document.getElementById('orderDetailsModal');
    const loading = document.getElementById('modalLoading');
    const content = document.getElementById('modalDetailsContent');
    const codeDisplay = document.getElementById('modalSaleCode');

    if (!modal || !loading || !content || !codeDisplay) return;

    codeDisplay.textContent = saleCode ? '#' + saleCode : 'N/A';
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';

    loading.classList.remove('hidden');
    content.classList.add('hidden');
    content.innerHTML = '';

    if (_staffDeliveryMap) {
        try { _staffDeliveryMap.remove(); } catch(e) {}
        _staffDeliveryMap = null;
    }

    try {
        const response = await fetch(`actions/get_order_details.php?sale_code=${encodeURIComponent(saleCode)}&txn_id=${encodeURIComponent(txId || 0)}`);
        const result = await response.json();

        if (!result.success) {
            content.innerHTML = `<div class="p-8 text-center text-red-500 font-semibold">${result.message || 'Failed to load details.'}</div>`;
            loading.classList.add('hidden');
            content.classList.remove('hidden');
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
                <div class="flex items-center gap-4 p-3.5 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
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
        <div class="space-y-4">
            <!-- Customer Info + Payment Summary -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                    <div class="flex items-center gap-2 mb-2.5 text-slate-900 font-bold text-sm">
                        <span class="material-symbols-outlined text-primary text-xl">person</span> Customer Information
                    </div>
                    <div class="space-y-1.5 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-200/60">
                            <span class="text-slate-500">Full Name</span><span class="font-bold">${np(txn.full_name || txn.customer_name)}</span>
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

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                    <div class="flex items-center gap-2 mb-2.5 text-slate-900 font-bold text-sm">
                        <span class="material-symbols-outlined text-primary text-xl">payments</span> Payment &amp; Status
                    </div>
                    <div class="space-y-1.5 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-200/60">
                            <span class="text-slate-500">Method</span><span class="font-bold">${np(txn.payment_method)}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-200/60">
                            <span class="text-slate-500">Reference No.</span><span class="font-mono font-bold text-primary">${np(txn.reference_no)}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-200/60">
                            <span class="text-slate-500">Order Date</span><span class="font-bold">${txnDate}</span>
                        </div>
                        <div class="flex justify-between py-1">
                            <span class="text-slate-500">Fulfillment</span>
                            <span class="font-bold uppercase tracking-wider text-[11px] px-2 py-0.5 rounded-full ${txn.fulfillment_status === 'Completed' ? 'bg-emerald-100 text-emerald-800' : (txn.fulfillment_status === 'Ready' ? 'bg-violet-100 text-violet-800' : 'bg-amber-100 text-amber-800')}">${txn.fulfillment_status || 'Verified'}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Delivery Address / Pickup note -->
            ${isDelivery ? `
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                <div class="flex items-center gap-2 mb-2 text-slate-900 font-bold text-sm">
                    <span class="material-symbols-outlined text-primary text-xl">location_on</span> Delivery Address
                </div>
                <p class="text-xs text-slate-700 leading-relaxed font-medium mb-3">${completeAddress}</p>
                ${hasCoords ? `
                    <div class="rounded-2xl overflow-hidden border border-slate-200">
                        <div id="staffDeliveryMapContainer" style="width:100%;height:200px;z-index:10;"></div>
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
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                <div class="flex items-center gap-2 mb-2 text-slate-900 font-bold text-sm">
                    <span class="material-symbols-outlined text-primary text-xl">chat_bubble</span> Message for Seller
                </div>
                ${txn.seller_message && txn.seller_message.trim() !== ''
                    ? `<div class="p-3.5 rounded-xl bg-white border border-slate-200/80 text-xs text-slate-700 leading-relaxed">${String(txn.seller_message).replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>')}</div>`
                    : `<p class="text-xs text-slate-400 italic">No special instructions provided.</p>`}
            </div>

            <!-- Payment Proof -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                <div class="flex items-center gap-2 mb-2 text-slate-900 font-bold text-sm">
                    <span class="material-symbols-outlined text-primary text-xl">image</span> Payment Proof
                </div>
                ${proofHtml}
            </div>

            <!-- Order Items -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                <div class="flex items-center gap-2 mb-2.5 text-slate-900 font-bold text-sm">
                    <span class="material-symbols-outlined text-primary text-xl">inventory_2</span> Ordered Items (${items.length})
                </div>
                <div class="space-y-2.5">${itemsHtml}</div>
                <div class="mt-4 pt-3 border-t border-dashed border-slate-300 flex justify-between items-center px-1">
                    <span class="text-sm font-bold text-slate-700">Total Order Amount</span>
                    <span class="text-xl font-black text-primary">₱${parseFloat(txn.amount || grandTotal).toFixed(2)}</span>
                </div>
            </div>
        </div>`;

        loading.classList.add('hidden');
        content.classList.remove('hidden');

        // Leaflet map init if delivery with coordinates
        if (isDelivery && hasCoords && window.L) {
            setTimeout(() => {
                const mapContainer = document.getElementById('staffDeliveryMapContainer');
                if (!mapContainer) return;
                if (_staffDeliveryMap) {
                    try { _staffDeliveryMap.remove(); } catch(e) {}
                    _staffDeliveryMap = null;
                }
                const lat = parseFloat(txn.latitude);
                const lng = parseFloat(txn.longitude);
                _staffDeliveryMap = L.map('staffDeliveryMapContainer', { center: [lat, lng], zoom: 15, zoomControl: true, attributionControl: false });
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(_staffDeliveryMap);
                L.marker([lat, lng]).addTo(_staffDeliveryMap).bindPopup(`<strong>${txn.full_name || 'Delivery Point'}</strong><br>${completeAddress}`).openPopup();
                _staffDeliveryMap.invalidateSize();
            }, 250);
        }

    } catch (e) {
        content.innerHTML = `<div class="p-8 text-center text-red-500 font-semibold">Failed to load order details: ${e.message}</div>`;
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
    if (_staffDeliveryMap) {
        try { _staffDeliveryMap.remove(); } catch(e) {}
        _staffDeliveryMap = null;
    }
}

// Close on escape or outside click
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('orderDetailsModal');
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeDetailsModal();
        });
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && modal.classList.contains('flex')) closeDetailsModal();
    });
});

// Toast notification helper
function showFulfillmentToast(message, isSuccess = true) {
    const toast = document.getElementById('fulfillmentToast');
    const toastInner = document.getElementById('fulfillmentToastInner');
    const toastIcon = document.getElementById('fulfillmentToastIcon');
    const toastMsg = document.getElementById('fulfillmentToastMessage');
    if (!toast || !toastInner || !toastIcon || !toastMsg) return;

    toastMsg.textContent = message;
    if (isSuccess) {
        toastInner.className = 'flex items-center gap-3 px-4 py-3 rounded-2xl shadow-xl text-sm font-semibold text-white bg-slate-900 border border-emerald-500/40';
        toastIcon.textContent = 'check_circle';
        toastIcon.className = 'material-symbols-outlined text-lg text-emerald-400';
    } else {
        toastInner.className = 'flex items-center gap-3 px-4 py-3 rounded-2xl shadow-xl text-sm font-semibold text-white bg-slate-900 border border-red-500/40';
        toastIcon.textContent = 'error';
        toastIcon.className = 'material-symbols-outlined text-lg text-red-400';
    }

    toast.classList.remove('hidden');
    toast.classList.add('opacity-100');

    clearTimeout(window._toastTimeout);
    window._toastTimeout = setTimeout(() => {
        toast.classList.add('hidden');
    }, 4000);
}

// Update stat cards dynamically
function updateStatCounters(counts) {
    if (!counts) return;
    document.querySelectorAll('[data-stat-key]').forEach(el => {
        const key = el.getAttribute('data-stat-key');
        if (counts[key] !== undefined) {
            el.textContent = counts[key];
        }
    });
}

// AJAX Order Fulfillment Status Updates
let isSubmittingFulfillment = false;
async function handleFulfillmentSubmit(form) {
    if (isSubmittingFulfillment) return;

    const submitBtn = form.querySelector('button[type="submit"]');
    const row = form.closest('tr[data-order-row]');
    if (!submitBtn || !row) return;

    const originalBtnHtml = submitBtn.innerHTML;
    const formData = new FormData(form);
    formData.append('ajax', '1');

    isSubmittingFulfillment = true;
    submitBtn.disabled = true;
    submitBtn.innerHTML = `
        <div class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
        <span>Processing...</span>`;

    try {
        const response = await fetch('actions/staff_update_fulfillment.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        const result = await response.json();

        if (result.success) {
            showFulfillmentToast(result.message || 'Status updated successfully.', true);

            const statusCell = row.querySelector('.status-cell');
            const actionCell = row.querySelector('.action-cell');

            if (statusCell) {
                statusCell.innerHTML = `<span class="status-pill ${result.status_class}">${result.status_label}</span>`;
            }

            row.setAttribute('data-fulfillment', result.fulfillment_status);

            const isDelivery = (result.shipping_method === 'delivery');

            if (result.fulfillment_status === 'Preparing') {
                if (actionCell) {
                    actionCell.innerHTML = `
                        <form action="actions/staff_update_fulfillment.php" method="POST" class="fulfillment-form inline-block">
                            <input type="hidden" name="txn_id" value="${result.txn_id}">
                            <input type="hidden" name="action" value="mark_ready">
                            <button type="submit" class="px-4 py-2 bg-violet-600 text-white rounded-xl font-semibold text-xs hover:bg-violet-700 transition shadow-sm inline-flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-sm">${isDelivery ? 'local_shipping' : 'storefront'}</span>
                                <span>${isDelivery ? 'Mark Out for Delivery' : 'Mark Ready for Pick-up'}</span>
                            </button>
                        </form>`;
                }
            } else if (result.fulfillment_status === 'Ready') {
                if (actionCell) {
                    actionCell.innerHTML = `<span class="text-xs text-secondary italic">Waiting for customer confirmation...</span>`;
                }
            }

            // Recalculate stat counters for active tab
            recalculateActiveCounts();

            // Row flash animation to indicate successful live update
            row.classList.add('bg-primary/10');
            setTimeout(() => row.classList.remove('bg-primary/10'), 1500);

        } else {
            showFulfillmentToast(result.message || 'Failed to update order status.', false);
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;
        }
    } catch (err) {
        showFulfillmentToast('Network error: ' + (err.message || 'Unable to update status.'), false);
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnHtml;
    } finally {
        isSubmittingFulfillment = false;
    }
}

// Global delegated submit listener for fulfillment forms
document.addEventListener('submit', (e) => {
    const form = e.target.closest('.fulfillment-form');
    if (form) {
        e.preventDefault();
        handleFulfillmentSubmit(form);
    }
});

// Recalculate counts based on active tab and row states
function recalculateActiveCounts() {
    const activeTabBtn = document.querySelector('.tab-filter-btn.bg-primary');
    const currentTab = activeTabBtn ? activeTabBtn.getAttribute('data-tab-btn') : 'all';

    const counts = {
        'Verified': 0,
        'Preparing': 0,
        'Ready': 0,
        'Completed': 0
    };

    document.querySelectorAll('tr[data-order-row]').forEach(row => {
        const shipping = row.getAttribute('data-shipping');
        if (currentTab === 'pickup' && shipping !== 'pickup') return;
        if (currentTab === 'delivery' && shipping !== 'delivery') return;

        const fs = row.getAttribute('data-fulfillment') || 'Verified';
        if (counts[fs] !== undefined) {
            counts[fs]++;
        }
    });

    updateStatCounters(counts);
}

// Pagination and Client-side Tab Switcher without Full Page Reload
let currentActiveTab = '<?= e($tab) ?>';
let currentStaffPage = 1;
const STAFF_ORDERS_PER_PAGE = 10;

function applyTabFilter(tab, updateUrl = true) {
    currentActiveTab = tab;
    currentStaffPage = 1; // Automatically return to page 1 when filter changes

    // Update tab button styles
    document.querySelectorAll('.tab-filter-btn').forEach(btn => {
        const btnTab = btn.getAttribute('data-tab-btn');
        if (btnTab === tab) {
            btn.className = 'tab-filter-btn px-5 py-2 rounded-full text-sm font-semibold transition bg-primary text-white shadow';
        } else {
            btn.className = 'tab-filter-btn px-5 py-2 rounded-full text-sm font-semibold transition bg-surface-container-low hover:bg-surface-container';
        }
    });

    // Update URL query string without reloading
    if (updateUrl && window.history.pushState) {
        const url = new URL(window.location.href);
        if (tab === 'all') {
            url.searchParams.delete('tab');
        } else {
            url.searchParams.set('tab', tab);
        }
        window.history.pushState({ tab: tab }, '', url.toString());
    }

    applyActiveFilters();
}

window.goToStaffPage = function(page) {
    currentStaffPage = page;
    applyActiveFilters();
    const tablePanel = document.getElementById('ordersPanel');
    if (tablePanel) {
        tablePanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
};

// Combined filtering & pagination: tab + search query + page slicing
function applyActiveFilters() {
    const searchInput = document.querySelector('[data-search-input]');
    const q = searchInput ? searchInput.value.trim().toLowerCase() : '';

    const allRows = Array.from(document.querySelectorAll('tr[data-order-row]'));
    
    // Find matching rows
    const matchingRows = allRows.filter(row => {
        const shipping = row.getAttribute('data-shipping') || '';
        const matchesTab = (currentActiveTab === 'all' || shipping === currentActiveTab);
        const matchesSearch = (q === '' || row.textContent.toLowerCase().includes(q));
        return matchesTab && matchesSearch;
    });

    const totalMatching = matchingRows.length;
    const totalPages = Math.max(1, Math.ceil(totalMatching / STAFF_ORDERS_PER_PAGE));

    if (currentStaffPage > totalPages) {
        currentStaffPage = totalPages;
    }
    if (currentStaffPage < 1) {
        currentStaffPage = 1;
    }

    const startIndex = (currentStaffPage - 1) * STAFF_ORDERS_PER_PAGE;
    const endIndex = startIndex + STAFF_ORDERS_PER_PAGE;

    // Hide all rows first
    allRows.forEach(row => {
        row.style.display = 'none';
    });

    // Display only records in current page
    matchingRows.slice(startIndex, endIndex).forEach(row => {
        row.style.display = '';
    });

    // Empty state handling
    const emptyRow = document.getElementById('emptyOrdersRow');
    if (emptyRow) {
        if (totalMatching === 0) {
            emptyRow.classList.remove('hidden');
        } else {
            emptyRow.classList.add('hidden');
        }
    }

    // Update records range and total count
    const showingEl = document.getElementById('staffShowingOrders');
    if (showingEl) {
        if (totalMatching === 0) {
            showingEl.textContent = 'Showing 0 of 0 orders';
        } else {
            const rangeStart = startIndex + 1;
            const rangeEnd = Math.min(endIndex, totalMatching);
            showingEl.innerHTML = `Showing <span class="font-bold text-slate-800 dark:text-slate-200">${rangeStart}–${rangeEnd}</span> of <span class="font-bold text-slate-800 dark:text-slate-200">${totalMatching}</span> orders (Page <span class="font-bold text-slate-800 dark:text-slate-200">${currentStaffPage}</span> of <span class="font-bold text-slate-800 dark:text-slate-200">${totalPages}</span>)`;
        }
    }

    renderStaffPaginationControls(totalPages);
    recalculateActiveCounts();
}

function renderStaffPaginationControls(totalPages) {
    const controlsContainer = document.getElementById('staffPaginationControls');
    if (!controlsContainer) return;

    if (totalPages <= 1) {
        controlsContainer.innerHTML = '';
        return;
    }

    let html = '';

    // Previous button
    if (currentStaffPage > 1) {
        html += `
            <button type="button" 
                    onclick="window.goToStaffPage(${currentStaffPage - 1})"
                    aria-label="Previous Page"
                    class="w-9 h-9 flex items-center justify-center rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:border-[#EC1760] hover:text-[#EC1760] transition shadow-xs cursor-pointer">
                <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
            </button>
        `;
    } else {
        html += `
            <button type="button" disabled 
                    aria-label="Previous Page"
                    class="w-9 h-9 flex items-center justify-center rounded-xl border border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 text-slate-300 dark:text-slate-600 cursor-not-allowed">
                <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
            </button>
        `;
    }

    // Page numbers with smart window / ellipses
    const pages = [];
    for (let p = 1; p <= totalPages; p++) {
        if (p === 1 || p === totalPages || Math.abs(p - currentStaffPage) <= 1) {
            pages.push(p);
        }
    }

    let prevP = null;
    for (const p of pages) {
        if (prevP !== null && p - prevP > 1) {
            html += `<span class="px-1 text-xs text-slate-400 font-bold select-none">…</span>`;
        }

        const isActive = (p === currentStaffPage);
        const activeClasses = 'bg-[#EC1760] text-white border-[#EC1760] shadow-sm';
        const inactiveClasses = 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-[#EC1760] hover:text-[#EC1760] shadow-xs';

        html += `
            <button type="button" 
                    onclick="window.goToStaffPage(${p})"
                    class="min-w-[36px] h-9 px-2.5 rounded-xl text-xs font-bold border transition-all text-center cursor-pointer ${isActive ? activeClasses : inactiveClasses}">
                ${p}
            </button>
        `;
        prevP = p;
    }

    // Next button
    if (currentStaffPage < totalPages) {
        html += `
            <button type="button" 
                    onclick="window.goToStaffPage(${currentStaffPage + 1})"
                    aria-label="Next Page"
                    class="w-9 h-9 flex items-center justify-center rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:border-[#EC1760] hover:text-[#EC1760] transition shadow-xs cursor-pointer">
                <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
            </button>
        `;
    } else {
        html += `
            <button type="button" disabled 
                    aria-label="Next Page"
                    class="w-9 h-9 flex items-center justify-center rounded-xl border border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 text-slate-300 dark:text-slate-600 cursor-not-allowed">
                <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
            </button>
        `;
    }

    controlsContainer.innerHTML = html;
}

// Tab click interception
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.tab-filter-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const targetTab = btn.getAttribute('data-tab-btn') || 'all';
            applyTabFilter(targetTab);
        });
    });

    // Search input live filter with reset to page 1
    const searchInput = document.querySelector('[data-search-input]');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            currentStaffPage = 1; // Automatically return to page 1 when search query changes
            applyActiveFilters();
        });
    }

    // Handle browser back/forward buttons
    window.addEventListener('popstate', (e) => {
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab') || 'all';
        applyTabFilter(tab, false);
    });

    // Initial run to initialize pagination
    applyActiveFilters();
});

// Highlight system
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const highlightId = urlParams.get('highlight');
    if (highlightId) {
        const targetRow = document.getElementById('order-' + highlightId);
        if (targetRow) {
            // Check if row matches current tab; if not, switch tab
            const rowShipping = targetRow.getAttribute('data-shipping') || '';
            if (currentActiveTab !== 'all' && currentActiveTab !== rowShipping) {
                currentActiveTab = 'all';
            }

            // Find index of targetRow among matching rows to calculate page
            const searchInput = document.querySelector('[data-search-input]');
            const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
            const allRows = Array.from(document.querySelectorAll('tr[data-order-row]'));
            const matchingRows = allRows.filter(row => {
                const shipping = row.getAttribute('data-shipping') || '';
                const matchesTab = (currentActiveTab === 'all' || shipping === currentActiveTab);
                const matchesSearch = (q === '' || row.textContent.toLowerCase().includes(q));
                return matchesTab && matchesSearch;
            });

            const targetIdx = matchingRows.indexOf(targetRow);
            if (targetIdx !== -1) {
                currentStaffPage = Math.floor(targetIdx / STAFF_ORDERS_PER_PAGE) + 1;
                applyActiveFilters();
            }

            targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
            targetRow.classList.add('bg-primary/10');
            setTimeout(() => {
                targetRow.classList.remove('bg-primary/10');
            }, 3000);
        }
    }
});
</script>

<?php render_footer(); ?>
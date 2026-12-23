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

$showTermsModal = ((int)($dbUser['terms_accepted'] ?? 0) !== 1);

// Fetch Terms & Conditions from database
$termsRow = fetch_one($pdo, 'SELECT content FROM terms_and_conditions WHERE is_published = 1 ORDER BY id ASC LIMIT 1');
$termsContent = $termsRow['content'] ?? '';

$orderRows = [];
$totalOrders = 0;
$pendingOrders = 0;
$queryError = '';

try {
    $orderRows = fetch_all(
        $pdo,
        "SELECT
            t.*,
            s.sale_code
         FROM transactions t
         LEFT JOIN sales s ON s.id = t.sale_id
         WHERE t.customer_id = ?
         ORDER BY t.transaction_date DESC, t.id DESC
         LIMIT 3",
        [$userId]
    );

    $totalOrders = fetch_one(
        $pdo,
        "SELECT COUNT(*) AS total
         FROM transactions t
         WHERE t.customer_id = ?",
        [$userId]
    )['total'] ?? 0;

    $pendingOrders = fetch_one(
        $pdo,
        "SELECT COUNT(*) AS total
         FROM transactions t
         WHERE t.customer_id = ?
           AND t.status IN ('Pending', 'Processing', 'In Transit')",
        [$userId]
    )['total'] ?? 0;
} catch (PDOException $e) {
    $queryError = $e->getMessage();
}

$cartCount = fetch_one(
    $pdo,
    "SELECT COUNT(*) AS total
     FROM cart_items
     WHERE customer_id = ?",
    [$userId]
)['total'] ?? 0;

// Support AJAX partial reload of recent orders and dashboard stats without full page refresh
if (isset($_GET['partial']) && $_GET['partial'] === 'recent_orders') {
    header('Content-Type: text/html; charset=UTF-8');
    ?>
    <!-- STATS_UPDATE:{"total":<?= (int)$totalOrders ?>,"pending":<?= (int)$pendingOrders ?>,"cart":<?= (int)$cartCount ?>} -->
    <?php if ($orderRows): ?>
        <?php foreach ($orderRows as $order): ?>
            <div data-search-row class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 p-4 rounded-xl bg-surface-container-low transition-all hover:bg-slate-100/70">
                <div>
                    <h4 class="font-bold text-slate-900">
                        <?= e($order['sale_code'] ?? ('ORD-' . $order['id'])) ?>
                    </h4>
                    <p class="text-xs text-secondary mt-0.5">
                        <?= e(date('M d, Y', strtotime($order['transaction_date'] ?? 'now'))) ?>
                    </p>
                    <p class="text-sm font-semibold mt-1 text-slate-800">
                        <?= money($order['amount'] ?? 0) ?>
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button"
                            onclick="viewOrderDetails('<?= e($order['sale_code'] ?? ('ORD-' . $order['id'])) ?>', <?= (int)$order['id'] ?>)"
                            class="text-xs font-bold text-primary hover:text-primary-container px-2.5 py-1.5 rounded-lg hover:bg-primary/5 transition flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">visibility</span>
                        View Items
                    </button>
                    <span class="px-3 py-1 text-[10px] font-bold rounded-full bg-primary-container/20">
                        <?= e($order['status'] ?? 'Pending') ?>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="text-center text-secondary py-8">
            No recent orders found.
        </div>
    <?php endif; ?>
    <?php
    exit;
}

$recommended = fetch_all($pdo, "
    SELECT p.*, COALESCE(SUM(s.quantity), 0) AS total_sold
    FROM products p
    LEFT JOIN sales s ON p.id = s.product_id
    WHERE p.is_archived = 0 AND p.stock_quantity > 0
    GROUP BY p.id
    ORDER BY total_sold DESC, p.id DESC
    LIMIT 4
");

$skeletonType = 'customer_dashboard';

// Determine greeting based on Philippine Time (Asia/Manila)
$phTime = new DateTime('now', new DateTimeZone('Asia/Manila'));
$currentHour = (int)$phTime->format('G'); // 0 to 23
if ($currentHour >= 5 && $currentHour < 12) {
    $timeGreeting = 'Good Morning';
} elseif ($currentHour >= 12 && $currentHour < 18) {
    $timeGreeting = 'Good Afternoon';
} else {
    $timeGreeting = 'Good Evening';
}
$customerFirstName = explode(' ', $user['full_name'] ?? 'Customer')[0];

render_head('Customer Dashboard | Betty Threads');
render_sidebar('customer_dashboard.php');
?>

<main class="content-shell">
<?php render_topbar('Search recent orders...', true); ?>

    <div class="p-4 md:p-6 xl:p-8 max-w-[1380px] mx-auto">
        <?php render_flash(); ?>

        <?php if ($queryError): ?>
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 text-red-700 px-4 py-3">
                Query error: <?= e($queryError) ?>
            </div>
        <?php endif; ?>

        <!-- HEADER -->
        <section class="mb-8 md:mb-10">
            <div class="bg-[#FFF0F5] text-[#0B141B] rounded-[2rem] p-6 md:p-10 flex flex-col md:flex-row md:justify-between md:items-center gap-6 shadow-sm border border-[#EC1760]/15 relative overflow-hidden">
                <div class="relative z-10">
                    <h1 class="text-3xl md:text-4xl lg:text-5xl font-extrabold font-headline tracking-tight mb-4 text-[#0B141B] mt-2">
                        <span id="dynamicGreeting"><?= e($timeGreeting) ?></span>, <?= e($customerFirstName) ?>!
                    </h1>
                    <div class="flex items-center gap-2 text-slate-500 text-xs md:text-sm font-bold uppercase tracking-widest">
                        <span class="material-symbols-outlined text-[18px] text-[#EC1760]">calendar_today</span>
                        <span id="liveDateTime"><?= strtoupper(date('l, F j, Y')) ?></span>
                    </div>
                </div>

                <div class="relative z-10 flex flex-col sm:flex-row gap-3 w-full md:w-auto shrink-0 mt-4 md:mt-0">
                    <a href="customer_order.php"
                       id="dashboardOrderHistoryBtn"
                       data-ajax-nav
                       class="px-8 py-3.5 bg-white border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white text-sm md:text-base font-bold rounded-xl flex items-center justify-center transition-all shadow-xs">
                        Order History
                    </a>
                    <a href="customer_product.php"
                       id="dashboardShopNowBtn"
                       data-ajax-nav
                       class="px-8 py-3.5 bg-[#EC1760] hover:bg-[#d61355] text-white text-sm md:text-base font-bold rounded-xl flex items-center justify-center shadow-lg shadow-[#EC1760]/20 hover:scale-[1.01] active:scale-95 transition-all">
                        Shop Now
                    </a>
                </div>
            </div>
        </section>



        <!-- RECENT ORDERS -->
        <div class="panel p-6 md:p-8">
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-6 md:mb-8">
                    <div class="flex items-center gap-2.5">
                        <h3 class="text-lg md:text-xl font-bold">Recent Orders</h3>
                        <button type="button"
                                id="refreshRecentOrdersBtn"
                                onclick="window.refreshDashboardRecentOrders(true)"
                                class="p-1 text-slate-400 hover:text-[#EC1760] hover:bg-pink-50 rounded-lg transition-all"
                                title="Refresh orders">
                            <span class="material-symbols-outlined text-lg leading-none" id="refreshOrdersIcon">sync</span>
                        </button>
                    </div>
                    <a href="customer_order.php" data-ajax-nav class="text-primary text-sm font-semibold hover:underline">View All</a>
                </div>

                <div id="recentOrdersContainer" class="space-y-4 md:space-y-6">
                    <?php if ($orderRows): ?>
                        <?php foreach ($orderRows as $order): ?>
                            <div data-search-row class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 p-4 rounded-xl bg-surface-container-low transition-all hover:bg-slate-100/70">

                                <div>
                                    <h4 class="font-bold text-slate-900">
                                        <?= e($order['sale_code'] ?? ('ORD-' . $order['id'])) ?>
                                    </h4>
                                    <p class="text-xs text-secondary mt-0.5">
                                        <?= e(date('M d, Y', strtotime($order['transaction_date'] ?? 'now'))) ?>
                                    </p>
                                    <p class="text-sm font-semibold mt-1 text-slate-800">
                                        <?= money($order['amount'] ?? 0) ?>
                                    </p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            onclick="viewOrderDetails('<?= e($order['sale_code'] ?? ('ORD-' . $order['id'])) ?>', <?= (int)$order['id'] ?>)"
                                            class="text-xs font-bold text-primary hover:text-primary-container px-2.5 py-1.5 rounded-lg hover:bg-primary/5 transition flex items-center gap-1">
                                        <span class="material-symbols-outlined text-sm">visibility</span>
                                        View Items
                                    </button>
                                    <span class="px-3 py-1 text-[10px] font-bold rounded-full bg-primary-container/20">
                                        <?= e($order['status'] ?? 'Pending') ?>
                                    </span>
                                </div>

                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center text-secondary py-8">
                            No recent orders found.
                        </div>
                    <?php endif; ?>
                </div>
        </div>



        <!-- RECOMMENDED -->
        <section class="mt-8 md:mt-12">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-lg md:text-xl font-bold text-amber-950 flex items-center gap-2">
                    Recommended For You
                </h2>
                <a href="customer_product.php" data-ajax-nav class="text-slate-400 text-sm font-semibold hover:text-slate-600 transition">
                    View Catalog &rarr;
                </a>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6">
                <?php foreach ($recommended as $item): ?>
                    <?php
                        $recPrice = (float)($item['price'] ?? 0);
                        $recStock = (int)($item['stock_quantity'] ?? 0);
                        $recDetails = trim((string)($item['details'] ?? ''));
                        $recName = $item['name'] ?? '';
                        $recCategory = $item['category'] ?? '';
                        $productUrl = 'customer_product.php?open=' . urlencode($recName) . '&category=' . urlencode(strtolower($recCategory));
                    ?>
                    <a href="<?= e($productUrl) ?>" data-search-row class="block group">
                        <div class="relative aspect-[4/5] rounded-2xl md:rounded-3xl overflow-hidden mb-3">
                            <img class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                                 src="<?= e(product_image($item['image_url'])) ?>"
                                 alt="<?= e($recName) ?>"
                                 onerror="this.onerror=null;this.src='assets/images/placeholder.png';">
                            <div class="absolute inset-x-0 bottom-0 h-2/3 bg-gradient-to-t from-black/80 to-transparent flex flex-col items-center justify-end pb-4 px-3 pointer-events-none gap-1">
                                <span class="flex items-center gap-1 text-white text-xs font-bold drop-shadow-md">
                                    <span class="material-symbols-outlined text-amber-400 text-[16px] drop-shadow-sm">auto_awesome</span> For You
                                </span>
                                <?php if ($recStock > 0): ?>
                                <span class="text-white/80 text-[10px] font-medium"><?= $recStock <= 5 ? 'Only ' . $recStock . ' left!' : 'In Stock' ?></span>
                                <?php else: ?>
                                <span class="text-red-300 text-[10px] font-bold">Out of Stock</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <h4 class="font-bold text-slate-800 text-sm md:text-base truncate"><?= e($recName) ?></h4>
                        <p class="text-[10px] md:text-xs font-bold text-slate-400 uppercase tracking-widest truncate mt-0.5"><?= e($recCategory) ?></p>
                        <p class="text-sm font-black text-[#EC1760] mt-1"><?= money($recPrice) ?></p>
                        <?php if ($recDetails): ?>
                        <p class="text-[11px] text-slate-500 mt-1 line-clamp-2 leading-relaxed"><?= e($recDetails) ?></p>
                        <?php endif; ?>
                        <span class="mt-2 inline-flex items-center gap-1 text-xs font-bold text-[#EC1760] group-hover:underline">
                            View &amp; Add to Cart
                            <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                        </span>
                    </a>
                <?php endforeach; ?>

                <?php if (!$recommended): ?>
                    <div class="col-span-full text-center text-secondary py-6">
                        No recommendations available.
                    </div>
                <?php endif; ?>
            </div>
        </section>

    </div>
</main>

<!-- ORDER DETAILS MODAL (DYNAMIC AJAX) -->
<div id="orderDetailsModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-950/60 px-4">
    <div class="w-full max-w-2xl rounded-3xl bg-white shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        <div class="flex items-center justify-between px-6 py-5 border-b border-slate-200">
            <h3 class="text-xl font-bold">Order Details: <span id="modalSaleCode" class="text-primary"></span></h3>
            <button type="button" onclick="closeDetailsModal()" class="text-slate-500 hover:text-slate-800 text-2xl leading-none">&times;</button>
        </div>

        <div id="orderDetailsContent" class="p-6 overflow-y-auto">
            <div class="flex justify-center py-10">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
            </div>
        </div>

        <div class="p-6 border-t border-slate-200 bg-slate-50 flex justify-end">
            <button type="button" onclick="closeDetailsModal()" class="px-6 py-2.5 bg-white border border-slate-300 rounded-xl font-bold text-slate-700 hover:bg-slate-100 transition">Close</button>
        </div>
    </div>
</div>

<?php if ($showTermsModal): ?>
<style>
.terms-modal-content h1,.terms-modal-content h2,.terms-modal-content h3,.terms-modal-content h4{font-weight:700;color:#0f172a;margin-bottom:.35rem;margin-top:.9rem}
.terms-modal-content h2,.terms-modal-content h4{font-size:.9rem}
.terms-modal-content p{margin-bottom:.45rem;line-height:1.65}
.terms-modal-content ul{list-style:disc;padding-left:1.25rem;margin-bottom:.45rem}
.terms-modal-content ol{list-style:decimal;padding-left:1.25rem;margin-bottom:.45rem}
.terms-modal-content li{margin-bottom:.2rem}
.terms-modal-content section{margin-bottom:.9rem}
</style>
    <div id="termsModal" class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/70 px-4 sm:px-6 py-4">
        <div class="w-full max-w-3xl bg-white rounded-3xl shadow-2xl overflow-hidden max-h-[85vh] flex flex-col">
            <div class="px-5 py-4 sm:px-6 sm:py-5 border-b border-slate-200 shrink-0">
                <h2 class="text-xl sm:text-2xl md:text-3xl font-bold">Terms and Conditions</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Please read first before using your customer account.
                </p>
            </div>

            <div class="px-5 pt-3 sm:px-6 sm:pt-4 flex-1 overflow-hidden flex flex-col min-h-0">
                <div class="mb-2 shrink-0">
                    <p class="text-xs sm:text-sm text-slate-600">
                        Please scroll to the bottom to accept the Terms and Conditions.
                    </p>
                </div>

                <div
                    id="termsBox"
                    class="flex-1 overflow-y-auto border border-slate-300 rounded-2xl p-4 sm:p-5 text-sm leading-6 sm:leading-7 text-slate-700 bg-slate-50 min-h-[30vh]"
                >
                    <?php if ($termsContent): ?>
                    <div class="terms-modal-content"><?= $termsContent ?></div>
                    <div class="h-8"></div>
                    <p class="font-semibold text-emerald-700">End of Terms and Conditions</p>
                    <?php else: ?>
                    <p class="text-slate-400 italic">Terms and Conditions are not available. Please contact support.</p>
                    <?php endif; ?>
                </div>

                <div class="py-4 sm:py-5 shrink-0">
                    <form action="actions/accept_customer_terms.php" method="post" id="termsForm">
                        <div class="flex items-start sm:items-center gap-3 mb-4 px-2">
                            <input type="checkbox" id="acceptCheckbox" required disabled class="mt-1 sm:mt-0 w-5 h-5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 disabled:opacity-50 disabled:cursor-not-allowed shrink-0">
                            <label for="acceptCheckbox" id="acceptLabel" class="text-sm text-slate-600 cursor-not-allowed opacity-50 select-none">
                                I have read and agree to the Terms and Conditions.
                                <span id="scrollNotice" class="text-amber-600 font-semibold sm:ml-1 block sm:inline mt-1 sm:mt-0">(Please scroll to the bottom)</span>
                            </label>
                        </div>
                        <div class="flex flex-col-reverse sm:flex-row items-center gap-3">
                            <button type="button" onclick="window.location.href='logout.php';" class="w-full sm:w-1/3 text-center rounded-2xl border border-slate-300 bg-white text-slate-700 py-3 sm:py-4 font-bold hover:bg-slate-50 transition block">
                                Decline & Logout
                            </button>
                            <button
                                id="acceptBtn"
                                type="submit"
                                disabled
                                class="w-full sm:w-2/3 rounded-2xl bg-[#EC1760] text-white py-3 sm:py-4 font-bold disabled:opacity-50 disabled:cursor-not-allowed hover:bg-[#d61355] shadow-lg shadow-[#EC1760]/20 transition"
                            >
                                Continue
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const termsBox = document.getElementById('termsBox');
        const acceptBtn = document.getElementById('acceptBtn');
        const acceptCheckbox = document.getElementById('acceptCheckbox');
        const acceptLabel = document.getElementById('acceptLabel');
        const scrollNotice = document.getElementById('scrollNotice');

        let hasScrolledBottom = false;
        let unlocked = false;

        document.body.style.overflow = 'hidden';

        function checkUnlock() {
            if (unlocked) return;

            if (hasScrolledBottom) {
                unlocked = true;
                acceptCheckbox.disabled = false;
                acceptLabel.classList.remove('cursor-not-allowed', 'opacity-50');
                acceptLabel.classList.add('cursor-pointer');
                if (scrollNotice) {
                    scrollNotice.textContent = '';
                }
            }
        }

        acceptCheckbox.addEventListener('change', function() {
            if (!unlocked) {
                this.checked = false;
                return;
            }
            acceptBtn.disabled = !this.checked;
        });

        function checkScrollBottom() {
            if (!termsBox) return;
            const scrollPosition = termsBox.scrollTop + termsBox.clientHeight;
            const scrollHeight = termsBox.scrollHeight;

            if (scrollPosition >= scrollHeight - 10) {
                hasScrolledBottom = true;
                checkUnlock();
            }
        }

        termsBox.addEventListener('scroll', checkScrollBottom);

        // Initial check in case box content does not overflow
        checkScrollBottom();
        checkUnlock();

        // AJAX Terms Form Submission without full-page reload
        const termsForm = document.getElementById('termsForm');
        if (termsForm) {
            termsForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                if (acceptBtn.disabled) return;

                const originalBtnHtml = acceptBtn.innerHTML;
                acceptBtn.disabled = true;
                acceptBtn.classList.add('opacity-75', 'cursor-not-allowed');
                acceptBtn.innerHTML = `
                    <div class="flex items-center justify-center gap-2">
                        <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Saving...</span>
                    </div>
                `;

                try {
                    const formData = new FormData(termsForm);
                    formData.append('ajax', '1');

                    const res = await fetch('actions/accept_customer_terms.php', {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();

                    if (data.success) {
                        const termsModal = document.getElementById('termsModal');
                        if (termsModal) {
                            termsModal.style.transition = 'opacity 0.25s ease';
                            termsModal.style.opacity = '0';
                            setTimeout(() => {
                                termsModal.remove();
                                document.body.style.overflow = '';
                            }, 250);
                        } else {
                            document.body.style.overflow = '';
                        }
                    } else {
                        alert(data.message || 'Failed to accept terms and conditions.');
                        acceptBtn.disabled = false;
                        acceptBtn.classList.remove('opacity-75', 'cursor-not-allowed');
                        acceptBtn.innerHTML = originalBtnHtml;
                    }
                } catch (err) {
                    alert('Network error while accepting terms.');
                    acceptBtn.disabled = false;
                    acceptBtn.classList.remove('opacity-75', 'cursor-not-allowed');
                    acceptBtn.innerHTML = originalBtnHtml;
                }
            });
        }
    });
    </script>
<?php endif; ?>

<?php render_footer(); ?>

<script>
    // --- ORDER DETAILS MODAL AJAX LOGIC ---
    async function viewOrderDetails(saleCode, txnId) {
        const modal = document.getElementById('orderDetailsModal');
        const content = document.getElementById('orderDetailsContent');
        const codeSpan = document.getElementById('modalSaleCode');
        if (!modal || !content || !codeSpan) return;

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
            const response = await fetch(`actions/get_order_details.php?sale_code=${encodeURIComponent(saleCode)}&txn_id=${txnId}`);
            const result = await response.json();

            if (result.success) {
                let html = '<div class="space-y-4">';
                let grandTotal = 0;

                result.data.forEach(item => {
                    const total = parseFloat(item.total_amount);
                    grandTotal += total;
                    const image = item.image_url ? (item.image_url.startsWith('http') || item.image_url.startsWith('uploads/') ? item.image_url : 'uploads/products/' + item.image_url) : 'assets/images/placeholder.png';

                    html += `
                        <div class="flex items-center gap-4 p-4 rounded-2xl bg-surface-container-low/50 border border-outline-variant/10">
                            <div class="w-16 h-16 rounded-xl overflow-hidden bg-white border border-outline-variant/15 flex-shrink-0">
                                <img src="${image}" class="w-full h-full object-cover" onerror="this.onerror=null;this.src='assets/images/placeholder.png';">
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

                html += `
                    </div>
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
                content.innerHTML = `<p class="text-center text-error py-10">${result.message || 'No items found'}</p>`;
            }
        } catch (e) {
            content.innerHTML = `<p class="text-center text-error py-10">Failed to load order details.</p>`;
        }
    }

    function closeDetailsModal() {
        const modal = document.getElementById('orderDetailsModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }

    // --- DYNAMIC DASHBOARD RECENT ORDERS REFRESH ---
    window.refreshDashboardRecentOrders = async function(manual = false) {
        const icon = document.getElementById('refreshOrdersIcon');
        const btn = document.getElementById('refreshRecentOrdersBtn');
        if (icon && manual) {
            icon.classList.add('animate-spin');
        }
        if (btn && manual) {
            btn.disabled = true;
        }

        if (manual) {
            const container = document.getElementById('recentOrdersContainer');
            if (container) {
                container.innerHTML = `
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
                        <div class="space-y-1.5"><div class="w-28 h-5 rounded skeleton-shimmer"></div><div class="w-20 h-3 rounded skeleton-shimmer"></div><div class="w-24 h-4 rounded skeleton-shimmer"></div></div>
                        <div class="flex items-center gap-3"><div class="w-24 h-8 rounded-lg skeleton-shimmer"></div><div class="w-20 h-6 rounded-full skeleton-shimmer"></div></div>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
                        <div class="space-y-1.5"><div class="w-28 h-5 rounded skeleton-shimmer"></div><div class="w-20 h-3 rounded skeleton-shimmer"></div><div class="w-24 h-4 rounded skeleton-shimmer"></div></div>
                        <div class="flex items-center gap-3"><div class="w-24 h-8 rounded-lg skeleton-shimmer"></div><div class="w-20 h-6 rounded-full skeleton-shimmer"></div></div>
                    </div>`;
            }
        }

        try {
            const res = await fetch('customer_dashboard.php?partial=recent_orders', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const text = await res.text();

            // Extract stats if embedded
            const statsMatch = text.match(/<!--\s*STATS_UPDATE:(\{.*?\})\s*-->/);
            if (statsMatch) {
                try {
                    const stats = JSON.parse(statsMatch[1]);
                    const cartBadge = document.querySelector('.topbar-cart-count');
                    if (cartBadge && typeof stats.cart !== 'undefined') {
                        if (stats.cart > 0) {
                            cartBadge.textContent = stats.cart;
                            cartBadge.classList.remove('hidden');
                            cartBadge.style.display = 'flex';
                        } else {
                            cartBadge.textContent = '0';
                            cartBadge.classList.add('hidden');
                            cartBadge.style.display = 'none';
                        }
                    }
                } catch (e) {}
            }

            const cleanHtml = text.replace(/<!--\s*STATS_UPDATE:\{.*?\}\s*-->/, '').trim();
            const container = document.getElementById('recentOrdersContainer');
            if (container && cleanHtml) {
                container.innerHTML = cleanHtml;
            }

            // Sync notifications if function exists
            if (typeof loadNotifications === 'function') {
                loadNotifications();
            }
        } catch (err) {
            console.error('Failed to refresh dashboard orders:', err);
        } finally {
            if (icon && manual) {
                setTimeout(() => {
                    icon.classList.remove('animate-spin');
                }, 400);
            }
            if (btn && manual) {
                btn.disabled = false;
            }
        }
    };

    // Auto-sync in background every 25 seconds & when returning to dashboard tab
    setInterval(() => {
        if (document.visibilityState === 'visible') {
            window.refreshDashboardRecentOrders(false);
        }
    }, 25000);

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            window.refreshDashboardRecentOrders(false);
        }
    });

    // Close order details modal with Escape key
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeDetailsModal();
        }
    });

    // Live Clock & Dynamic Greeting (Philippine Time / Asia/Manila)
    function updateLiveClock() {
        const now = new Date();
        
        // Format date and time for Asia/Manila timezone
        const optionsDate = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', timeZone: 'Asia/Manila' };
        const dateString = now.toLocaleDateString('en-US', optionsDate).toUpperCase();
        
        // Extract 24-hour hour in Asia/Manila
        const manilaHourStr = now.toLocaleTimeString('en-US', { hour: 'numeric', hour12: false, timeZone: 'Asia/Manila' });
        const manilaHour = parseInt(manilaHourStr, 10);
        
        // Extract 12-hour time parts in Asia/Manila for clock display
        const timeParts = now.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', second: '2-digit', hour12: true, timeZone: 'Asia/Manila' });
        
        const el = document.getElementById('liveDateTime');
        if (el) {
            el.textContent = dateString + ' • ' + timeParts;
        }

        // Dynamic time-based greeting:
        // Good Morning – 5:00 AM to 11:59 AM (hours 5 to 11)
        // Good Afternoon – 12:00 PM to 5:59 PM (hours 12 to 17)
        // Good Evening – 6:00 PM to 4:59 AM (hours 18 to 23, and 0 to 4)
        let greeting = 'Good Evening';
        if (manilaHour >= 5 && manilaHour < 12) {
            greeting = 'Good Morning';
        } else if (manilaHour >= 12 && manilaHour < 18) {
            greeting = 'Good Afternoon';
        }

        const greetingEl = document.getElementById('dynamicGreeting');
        if (greetingEl && greetingEl.textContent !== greeting) {
            greetingEl.textContent = greeting;
        }
    }
    
    setInterval(updateLiveClock, 1000);
    updateLiveClock();

    // =========================================================================
    // DYNAMIC PAGE ROUTER (ORDER HISTORY & SHOP NOW WITHOUT FULL-PAGE RELOAD)
    // =========================================================================
    function updateSidebarActive(targetPage) {
        const activeClasses = ['bg-[#e91e63]', 'text-white', 'font-bold', 'shadow-lg', 'shadow-[#e91e63]/30', 'scale-[1.02]'];
        const inactiveClasses = ['text-slate-400', 'hover:text-white', 'hover:bg-white/5'];

        document.querySelectorAll('aside a[href], #mobileSidebar a[href]').forEach(a => {
            const href = a.getAttribute('href');
            if (!href) return;
            const page = href.split('?')[0].split('/').pop();
            if (page === targetPage) {
                inactiveClasses.forEach(cls => a.classList.remove(cls));
                activeClasses.forEach(cls => a.classList.add(cls));
            } else if (page.startsWith('customer_')) {
                activeClasses.forEach(cls => a.classList.remove(cls));
                inactiveClasses.forEach(cls => a.classList.add(cls));
            }
        });
    }

    function rebindSearchInput() {
        const searchInput = document.querySelector('[data-search-input]');
        if (searchInput && !searchInput.dataset.boundSearch) {
            searchInput.dataset.boundSearch = 'true';
            searchInput.addEventListener('input', () => {
                const q = searchInput.value.trim().toLowerCase();
                document.querySelectorAll('[data-search-row], [data-product-card]').forEach((row) => {
                    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
            });
        }
    }

    let isNavigating = false;
    window.navigateToPage = async function(url, triggerBtn = null, updateHistory = true) {
        if (isNavigating) return;

        const currentPath = window.location.pathname.split('/').pop() || 'customer_dashboard.php';
        const targetPath = url.split('?')[0].split('/').pop();
        if (currentPath === targetPath && !url.includes('?') && !window.location.search) {
            return;
        }

        isNavigating = true;

        // Visual progress bar
        let progressBar = document.getElementById('pjaxProgressBar');
        if (!progressBar) {
            progressBar = document.createElement('div');
            progressBar.id = 'pjaxProgressBar';
            progressBar.style.cssText = 'position:fixed;top:0;left:0;height:3px;background:linear-gradient(90deg,#EC1760,#ff4081);z-index:99999;transition:width 0.25s ease;width:0%;box-shadow:0 0 10px rgba(236,23,96,0.6);';
            document.body.appendChild(progressBar);
        }
        requestAnimationFrame(() => {
            if (progressBar) progressBar.style.width = '35%';
        });

        // Loading state on button
        let originalBtnHtml = '';
        if (triggerBtn) {
            originalBtnHtml = triggerBtn.innerHTML;
            triggerBtn.style.pointerEvents = 'none';
            triggerBtn.style.opacity = '0.75';
        }

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (!response.ok) {
                window.location.href = url;
                return;
            }

            if (progressBar) progressBar.style.width = '75%';

            const htmlText = await response.text();
            const parser = new DOMParser();
            const newDoc = parser.parseFromString(htmlText, 'text/html');

            if (newDoc.title && newDoc.title.toLowerCase().includes('login')) {
                window.location.href = 'login.php';
                return;
            }

            // 1. Update Title
            if (newDoc.title) {
                document.title = newDoc.title;
            }

            // 2. Update Browser History
            if (updateHistory) {
                window.history.pushState({ dynamicUrl: url }, newDoc.title || document.title, url);
            }

            // 3. Update Sidebar Active Link
            updateSidebarActive(targetPath);

            // 4. Update Main Content
            const currentMain = document.querySelector('main.content-shell');
            const newMain = newDoc.querySelector('main.content-shell');
            if (currentMain && newMain) {
                currentMain.replaceWith(newMain);
            }

            // 5. Replace Page Modals (remove old page modals and inject new ones)
            document.querySelectorAll('.dynamic-page-modal, #orderDetailsModal, #proofModal, #resendModal, #refundRequestModal, #refundDetailsModal, #exchangeRequestModal, #damageReportModal, #ocrLoader, #orderReceivedConfirmModal, #checkoutSuccessToast, [id^="add-to-cart-modal-"], #cartToast, #stockAlertModal, #termsModal').forEach(el => el.remove());

            const globalExcludedIds = new Set([
                'systemErrorModal', 'systemSuccessModal', 'systemConfirmModal',
                'thread-bot-widget', 'globalLogoutModal', 'dynamicReceiptModal',
                'sessionWarningModal', 'sidebarToggle', 'mobileSidebar', 'sidebarOverlay'
            ]);

            const pageModals = Array.from(newDoc.body.children).filter(el => {
                if (['MAIN', 'HEADER', 'ASIDE', 'SCRIPT', 'STYLE'].includes(el.tagName)) {
                    return false;
                }
                if (el.id && globalExcludedIds.has(el.id)) {
                    return false;
                }
                return true;
            });

            pageModals.forEach(modalEl => {
                modalEl.classList.add('dynamic-page-modal');
                document.body.appendChild(modalEl);
            });

            // 6. External Stylesheets (e.g. Leaflet)
            newDoc.querySelectorAll('link[rel="stylesheet"]').forEach(link => {
                const href = link.getAttribute('href');
                if (href && !document.querySelector(`link[href="${href}"]`)) {
                    const l = document.createElement('link');
                    l.rel = 'stylesheet';
                    l.href = href;
                    document.head.appendChild(l);
                }
            });

            // 7. Remove previous dynamic page scripts
            document.querySelectorAll('.dynamic-page-script').forEach(el => el.remove());

            // 8. Execute new page scripts sequentially
            // Layout-level inline script fingerprints — skip re-executing these on every navigation
            const LAYOUT_SCRIPT_SIGNATURES = [
                'toggleThreadBot',           // ThreadBot widget
                'openGlobalLogoutModal',      // Logout modal
                'sessionWarningModal',        // Session inactivity IIFE
                'Session Inactivity Tracking',// Session inactivity IIFE (alt signature)
                'tailwind.config =',          // Tailwind config
                'openProductModal',           // Admin product modal (app.js)
                'openReceiptModal',           // Admin receipt modal
                'showErrorModal',             // Global modal utilities (render_footer)
                'showSuccessModal',           // Global modal utilities (render_footer)
                'showConfirmModal',           // Global modal utilities (render_footer)
                'var collapsed = true',       // Sidebar collapse IIFE
                'mobileSidebar',              // Sidebar toggle DOMContentLoaded script
            ];

            const scripts = Array.from(newDoc.querySelectorAll('script'));
            for (const oldScript of scripts) {
                const src = oldScript.getAttribute('src');
                if (src) {
                    // Skip Tailwind CDN and app.js — already loaded globally
                    if (src.includes('tailwindcss.com') || src.includes('app.js')) {
                        continue;
                    }
                    // Skip already-loaded external scripts (e.g. Leaflet)
                    if (document.querySelector(`script[src="${src}"]`)) {
                        continue;
                    }
                    await new Promise((resolve) => {
                        const s = document.createElement('script');
                        s.src = src;
                        s.className = 'dynamic-page-script';
                        s.onload = resolve;
                        s.onerror = resolve;
                        document.head.appendChild(s);
                    });
                } else {
                    const code = oldScript.textContent.trim();
                    if (!code) continue;

                    // Skip layout-level scripts that are already active
                    const isLayoutScript = LAYOUT_SCRIPT_SIGNATURES.some(sig => code.includes(sig));
                    if (isLayoutScript) continue;

                    // Execute page-specific script with isolated try/catch
                    // so one bad script never aborts navigation
                    const s = document.createElement('script');
                    s.className = 'dynamic-page-script';
                    s.textContent = `(function(){
  try {
${code}
  } catch(e) {
    console.warn('[pjax] Script error (non-fatal):', e);
  }
})();`;
                    document.body.appendChild(s);
                }
            }

            // 9. Dispatch page-ready event (lighter than DOMContentLoaded re-dispatch)
            // DOMContentLoaded can re-trigger layout scripts unintentionally;
            // use a custom event for page-specific initialisation
            document.dispatchEvent(new Event('pjax:ready'));

            // 10. Re-bind search input on new topbar
            rebindSearchInput();

            // 11. Scroll to top
            window.scrollTo(0, 0);

            if (progressBar) {
                progressBar.style.width = '100%';
                setTimeout(() => {
                    progressBar.remove();
                }, 250);
            }
        } catch (err) {
            // Log the error but do NOT fall back to full-page reload —
            // that is the exact behaviour we are preventing.
            console.error('[pjax] Navigation error (non-fatal):', err);
            if (progressBar) progressBar.remove();
        } finally {
            if (triggerBtn) {
                triggerBtn.innerHTML = originalBtnHtml;
                triggerBtn.style.pointerEvents = '';
                triggerBtn.style.opacity = '';
            }
            isNavigating = false;
        }
    };

    // Global click listener to intercept Order History, Shop Now, and other customer navigation links
    // Use capture phase (true) so this fires before any inline onclick can navigate away
    document.addEventListener('click', function(e) {
        const link = e.target.closest('#dashboardOrderHistoryBtn, #dashboardShopNowBtn, a[data-ajax-nav]');
        if (link) {
            const href = link.getAttribute('href');
            if (href && !href.startsWith('#') && !href.startsWith('javascript:')) {
                e.preventDefault();
                e.stopImmediatePropagation();
                window.navigateToPage(href, link);
            }
        }
    }, true);

    // Handle browser back and forward buttons
    window.addEventListener('popstate', function(e) {
        window.navigateToPage(window.location.href, null, false);
    });
</script>
<?php
require_once 'config/database.php';
require_once 'includes/layout.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

if (($_SESSION['user_type'] ?? '') !== 'staff') {
    header('Location: login.php?message=' . urlencode('Access denied. Staff only.') . '&type=error&type_tab=staff');
    exit;
}

$staffId = (int)($_SESSION['user']['id'] ?? 0);

/*
|--------------------------------------------------------------------------
| Live dashboard metrics
|--------------------------------------------------------------------------
*/
$todayOrders = fetch_one(
    $pdo,
    "SELECT COUNT(*) AS total
     FROM sales s
     JOIN transactions t ON t.sale_id = s.id
     WHERE DATE(s.sale_date) = CURDATE() AND t.processed_by = ?",
    [$staffId]
)['total'] ?? 0;

$pendingPickups = fetch_one(
    $pdo,
    "SELECT COUNT(*) AS total
     FROM sales s
     JOIN transactions t ON t.sale_id = s.id
     WHERE LOWER(COALESCE(s.status, '')) IN ('pending', 'pending pickup', 'for pickup') AND t.processed_by = ?",
    [$staffId]
)['total'] ?? 0;

$activePos = fetch_one(
    $pdo,
    "SELECT COUNT(DISTINCT sale_code) AS total
     FROM sales s
     JOIN transactions t ON t.sale_id = s.id
     WHERE DATE(s.sale_date) = CURDATE() AND t.processed_by = ?",
    [$staffId]
)['total'] ?? 0;

$criticalItems = 0;
$allProductsList = fetch_all($pdo, 'SELECT stock_quantity, max_stock FROM products WHERE is_archived = 0');
foreach ($allProductsList as $pItem) {
    if (stock_status($pItem) === 'Critical') {
        $criticalItems++;
    }
}

$todaySales = fetch_one(
    $pdo,
    "SELECT COALESCE(SUM(total_amount), 0) AS total
     FROM sales s
     JOIN transactions t ON t.sale_id = s.id
     WHERE DATE(s.sale_date) = CURDATE() AND t.processed_by = ?",
    [$staffId]
)['total'] ?? 0;

$recentSales = fetch_all(
    $pdo,
    "SELECT
        s.*,
        p.name AS product_name,
        p.image_url,
        p.category
     FROM sales s
     JOIN products p ON p.id = s.product_id
     JOIN transactions t ON t.sale_id = s.id
     WHERE t.processed_by = ?
     ORDER BY s.sale_date DESC, s.id DESC
     LIMIT 5",
    [$staffId]
);

$criticalProducts = fetch_all(
    $pdo,
    "SELECT *
     FROM products
     WHERE is_archived = 0
       AND stock_quantity <= reorder_level
     ORDER BY stock_quantity ASC, id ASC
     LIMIT 5"
);

$skeletonType = 'dashboard';
render_head('Staff Dashboard | Betty Threads');
render_sidebar('staff_dashboard.php');
?>

<main class="content-shell">
    <?php render_topbar('Search staff dashboard...', true); ?>

    <div class="p-4 md:p-6 xl:p-8 max-w-[1380px] mx-auto">
        <?php render_flash(); ?>

        <div class="mb-8 md:mb-10">
            <h2 class="font-headline text-3xl md:text-5xl font-bold">Staff Dashboard</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 md:gap-5 mb-8">
            <a href="staff_sales.php" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 md:p-6 transition hover:border-slate-300 dark:hover:border-slate-700 block">
                <p class="text-xs uppercase tracking-wider font-semibold text-slate-500 dark:text-slate-400">Today's Orders</p>
                <h2 class="text-3xl md:text-4xl font-headline font-bold mt-2 text-slate-900 dark:text-slate-100"><?= (int)$todayOrders ?></h2>
            </a>

            <a href="staff_pickup_delivery.php?tab=pickup" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 md:p-6 transition hover:border-slate-300 dark:hover:border-slate-700 block">
                <p class="text-xs uppercase tracking-wider font-semibold text-slate-500 dark:text-slate-400">Pending Pickups</p>
                <h2 class="text-3xl md:text-4xl font-headline font-bold mt-2 text-slate-900 dark:text-slate-100"><?= (int)$pendingPickups ?></h2>
            </a>

            <a href="staff_inventory.php?sort=critical" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 md:p-6 transition hover:border-slate-300 dark:hover:border-slate-700 block">
                <p class="text-xs uppercase tracking-wider font-semibold text-slate-500 dark:text-slate-400">Critical Items</p>
                <h2 class="text-3xl md:text-4xl font-headline font-bold mt-2 text-red-600 dark:text-red-400"><?= (int)$criticalItems ?></h2>
            </a>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-[1.15fr_.85fr] gap-8">
            <section class="panel overflow-hidden">
                <div class="px-7 py-6 border-b border-outline-variant/15 flex items-center justify-between">
                    <div>
                        <h3 class="font-headline text-3xl font-bold">Recent Sales</h3>
                      
                    </div>
                    <a href="staff_sales.php" class="small-link uppercase tracking-widest text-xs font-bold">
                        View All
                    </a>
                </div>

                <div class="rounded-2xl">
    <table class="w-full text-left">
                        <thead class="bg-surface-container-low/60 sticky top-0 z-10">
                            <tr>
                                <th class="px-7 py-4 text-[11px] uppercase tracking-widest">Order ID</th>
                                <th class="px-5 py-4 text-[11px] uppercase tracking-widest">Product</th>
                                <th class="px-5 py-4 text-[11px] uppercase tracking-widest">Qty</th>
                                <th class="px-5 py-4 text-[11px] uppercase tracking-widest">Total</th>
                                <th class="px-5 py-4 text-[11px] uppercase tracking-widest">Date</th>
                                <th class="px-7 py-4 text-[11px] uppercase tracking-widest text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentSales as $sale): ?>
                                <tr class="border-b border-outline-variant/10" data-search-row>
                                    <td class="px-7 py-5 font-mono text-sm text-secondary">
                                        #<?= e($sale['sale_code']) ?>
                                    </td>

                                    <td class="px-5 py-5">
                                        <div class="flex items-center gap-3">
                                            <img
                                                src="<?= e(product_image($sale['image_url'])) ?>"
                                                alt="<?= e($sale['product_name']) ?>"
                                                class="w-12 h-12 rounded-xl object-cover"
                                                onerror="this.onerror=null;this.src='assets/images/placeholder.png';"
                                            >
                                            <div>
                                                <p class="font-semibold"><?= e($sale['product_name']) ?></p>
                                                <p class="text-sm text-secondary"><?= e($sale['category']) ?></p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-5 py-5 font-semibold">
                                        <?= (int)$sale['quantity'] ?>
                                    </td>

                                    <td class="px-5 py-5 font-semibold">
                                        <?= money($sale['total_amount']) ?>
                                    </td>

                                    <td class="px-5 py-5 text-secondary">
                                        <?= date('M d, Y h:i A', strtotime($sale['sale_date'])) ?>
                                    </td>

                                    <td class="px-7 py-5 text-right">
                                        <span class="status-pill <?= status_badge($sale['status']) ?>">
                                            <?= e($sale['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (!$recentSales): ?>
                                <tr>
                                    <td colspan="6" class="px-7 py-8 text-center text-secondary">
                                        No recent sales found.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="space-y-8">
                <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 transition hover:border-slate-300 dark:hover:border-slate-700">
                    <p class="text-xs uppercase tracking-wider font-semibold text-slate-500 dark:text-slate-400">Today's Sales Total</p>
                    <h2 class="text-3xl md:text-4xl font-headline font-bold mt-2 text-slate-900 dark:text-slate-100"><?= money($todaySales) ?></h2>
                </section>

                <section class="panel overflow-hidden">
                    <div class="px-6 py-5 border-b border-outline-variant/15 flex items-center justify-between">
                        <div>
                            <h3 class="font-headline text-2xl font-bold">Critical Stock</h3>
                          
                        </div>
                        <a href="staff_inventory.php?sort=critical" class="small-link uppercase tracking-widest text-xs font-bold text-red-600 hover:underline">
                            View Critical Items
                        </a>
                    </div>

                    <div class="divide-y divide-outline-variant/10">
                        <?php foreach ($criticalProducts as $item): ?>
                            <div class="px-6 py-4 flex items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <p class="font-semibold truncate"><?= e($item['name']) ?></p>
                                    <p class="text-sm text-secondary">
                                        <?= e($item['category']) ?>
                                        <?php if (!empty($item['size'])): ?>
                                            • Size: <?= e($item['size']) ?>
                                        <?php endif; ?>
                                        <?php if (!empty($item['color'])): ?>
                                            • Color: <?= e($item['color']) ?>
                                        <?php endif; ?>
                                    </p>
                                </div>

                                <div class="text-right">
                                    <p class="font-bold"><?= (int)$item['stock_quantity'] ?></p>
                                    <p class="text-xs text-secondary">stock left</p>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php if (!$criticalProducts): ?>
                            <div class="px-6 py-8 text-center text-secondary">
                                No critical stock items found.
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                
            </div>
        </div>
    </div>
</main>

<?php render_footer(); ?>
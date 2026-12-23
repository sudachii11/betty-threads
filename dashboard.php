<?php
require_once 'config/database.php';
require_once 'includes/layout.php';
require_login();

$totalSales = fetch_one($pdo, "SELECT COALESCE(SUM(total_amount),0) total FROM sales WHERE status = 'Completed'")['total'] ?? 0;
$incomingOrders = fetch_one($pdo, "SELECT COUNT(*) total FROM transactions WHERE status='Pending'")['total'] ?? 0;
$criticalItems = 0;
$allProductsList = fetch_all($pdo, 'SELECT stock_quantity, max_stock FROM products WHERE is_archived = 0');
foreach ($allProductsList as $pItem) {
    if (stock_status($pItem) === 'Critical') {
        $criticalItems++;
    }
}
$alerts = fetch_all($pdo, "SELECT * FROM products WHERE is_archived = 0 AND (stock_quantity <= 0 OR (max_stock > 0 AND (stock_quantity / max_stock * 100) <= 50)) ORDER BY CASE WHEN stock_quantity <= 0 THEN 0 WHEN max_stock > 0 AND (stock_quantity / max_stock * 100) <= 20 THEN 1 ELSE 2 END, stock_quantity ASC, id ASC");
$topSelling = fetch_all($pdo, 'SELECT p.*, COALESCE(SUM(s.quantity),0) units_sold FROM products p LEFT JOIN sales s ON s.product_id = p.id WHERE p.is_archived = 0 GROUP BY p.id ORDER BY units_sold DESC, p.id ASC LIMIT 2');
$activityLogs = fetch_all($pdo, 'SELECT a.*, u.full_name as creator_name, u.system_id as creator_system_id FROM activity_logs a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 4');
$allActivityLogs = fetch_all($pdo, 'SELECT a.*, u.full_name as creator_name, u.system_id as creator_system_id FROM activity_logs a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC');
$salesByCategory = fetch_all($pdo, "SELECT p.category, COALESCE(SUM(s.quantity),0) AS units_sold, COALESCE(SUM(s.total_amount),0) AS revenue FROM products p LEFT JOIN sales s ON s.product_id = p.id AND s.status = 'Completed' WHERE p.is_archived = 0 GROUP BY p.category ORDER BY revenue DESC");

$salesTotalsDashboard = fetch_one(
    $pdo,
    "SELECT 
        COALESCE(SUM(s.total_amount),0) as total_revenue,
        COALESCE(SUM(p.cost_price * s.quantity),0) as total_cogs
     FROM sales s
     JOIN products p ON p.id = s.product_id
     WHERE s.status = 'Completed'"
);
$totalSalesCompleted = $salesTotalsDashboard['total_revenue'] ?? 0;
$totalCogs  = $salesTotalsDashboard['total_cogs'] ?? 0;

$vatRate    = 0.12;
$vatBase    = $totalSalesCompleted / (1 + $vatRate);
$vatAmount  = $totalSalesCompleted - $vatBase;
$netRevenue = $vatBase;
$grossProfit = $netRevenue - $totalCogs;
$profitMargin = $netRevenue > 0 ? ($grossProfit / $netRevenue) * 100 : 0;

$skeletonType = 'dashboard';
render_head('Betty Threads | Dashboard');
render_sidebar('dashboard.php');
?>

<main class="content-shell">
<?php render_topbar('', true); ?>

<div class="p-4 md:p-6 xl:p-8 max-w-[1380px] mx-auto">
<?php render_flash(); ?>

<!-- METRICS -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">

    <a href="sales.php" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 transition hover:border-primary/40 dark:hover:border-slate-700 block group">
        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Sales</p>
        <h2 class="text-3xl md:text-4xl font-headline font-bold mt-2 text-slate-900 dark:text-slate-100">
            <?= number_format((float)$totalSales, 0) ?>
        </h2>
        <p class="text-xs text-slate-400 dark:text-slate-500 mt-2 font-medium group-hover:text-primary transition truncate">
            View sales report · View all
        </p>
    </a>

    <a href="transactions.php?status=Pending" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 transition hover:border-primary/40 dark:hover:border-slate-700 block group">
        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Incoming Orders</p>
        <h2 class="text-3xl md:text-4xl font-headline font-bold mt-2 <?= $incomingOrders > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-slate-100' ?>">
            <?= e((string)$incomingOrders) ?>
        </h2>
        <p class="text-xs text-slate-400 dark:text-slate-500 mt-2 font-medium group-hover:text-primary transition truncate">
            <?= $incomingOrders === 0 ? 'No pending orders' : 'pending order' . ($incomingOrders > 1 ? 's' : '') . ' · View all' ?>
        </p>
    </a>

    <a href="inventory.php?sort=critical" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 transition hover:border-red-300 dark:hover:border-slate-700 block group">
        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Critical Items</p>
        <h2 class="text-3xl md:text-4xl font-headline font-bold mt-2 text-red-600 dark:text-red-400">
            <?= e((string)$criticalItems) ?>
        </h2>
        <p class="text-xs text-slate-400 dark:text-slate-500 mt-2 font-medium group-hover:text-red-500 transition truncate">
            <?= $criticalItems === 0 ? 'All stock levels OK' : 'critical item' . ($criticalItems > 1 ? 's' : '') . ' · View all' ?>
        </p>
    </a>

</div>

<!-- FINANCIAL SUMMARY -->
<div class="panel p-6 md:p-8 mb-8 flex flex-col justify-center">
    <div class="flex items-center justify-between mb-4">
        <h3 class="font-headline text-xl font-bold">Financial Summary (All-Time)</h3>
        <a href="sales.php" class="text-xs font-bold text-primary hover:underline flex items-center gap-1">
            View detailed <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
        </a>
    </div>
    
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-surface-container-low p-4 rounded-2xl">
            <p class="text-[10px] uppercase tracking-widest text-secondary font-bold mb-1">Total Sales (Inc. VAT)</p>
            <p class="text-xl md:text-2xl font-headline font-bold text-slate-900"><?= money($totalSalesCompleted) ?></p>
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
</div>

<!-- MAIN GRID -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-6 md:gap-7 items-start">

    <!-- LEFT -->
    <section class="xl:col-span-8 space-y-6 md:space-y-7">

        <!-- STOCK ALERTS -->
        <?php
        $alertCount   = count($alerts);
        $outCount     = 0;
        $critCount    = 0;
        $lowCount     = 0;
        foreach ($alerts as $a) {
            $s = stock_status($a);
            if ($s === 'Out of Stock')  $outCount++;
            elseif ($s === 'Critical')  $critCount++;
            else                        $lowCount++;
        }
        ?>
        <div class="panel overflow-hidden">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between px-4 md:px-7 py-4 md:py-5 border-b border-outline-variant/10">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center <?= $outCount > 0 ? 'bg-slate-200 text-slate-500' : ($critCount > 0 ? 'bg-red-100 text-red-500' : 'bg-yellow-100 text-yellow-600') ?>">
                        <span class="material-symbols-outlined text-[20px]">warning</span>
                    </div>
                    <div>
                        <h3 class="font-headline text-xl md:text-2xl font-semibold leading-tight">Stock Alerts</h3>
                        <?php if ($alertCount > 0): ?>
                        <p class="text-[11px] text-secondary mt-0.5">
                            <?php
                                $parts = [];
                                if ($outCount)  $parts[] = "<span class='font-bold text-slate-500'>{$outCount} out of stock</span>";
                                if ($critCount) $parts[] = "<span class='font-bold text-red-500'>{$critCount} critical</span>";
                                if ($lowCount)  $parts[] = "<span class='font-bold text-yellow-600'>{$lowCount} low</span>";
                                echo implode(', ', $parts);
                            ?>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <?php if ($alertCount > 0): ?>
                    <span class="inline-flex items-center gap-1 text-[11px] font-black px-2.5 py-1 rounded-full <?= $outCount > 0 ? 'bg-slate-200 text-slate-600' : ($critCount > 0 ? 'bg-red-100 text-red-500' : 'bg-yellow-100 text-yellow-700') ?>">
                        <span class="material-symbols-outlined text-[14px]">error</span>
                        <?= $alertCount ?> Item<?= $alertCount !== 1 ? 's' : '' ?>
                    </span>
                    <?php endif; ?>
                    <a href="inventory.php?sort=critical" class="small-link uppercase tracking-widest text-xs font-bold text-red-600 hover:underline">View Critical Items</a>
                </div>
            </div>

            <?php if (empty($alerts)): ?>
            <!-- Empty state -->
            <div class="flex flex-col items-center justify-center py-12 px-6 text-center">
                <div class="w-14 h-14 rounded-2xl bg-[#6ee7b7]/20 flex items-center justify-center mb-4">
                    <span class="material-symbols-outlined text-3xl text-[#047857]">inventory_2</span>
                </div>
                <p class="font-semibold text-base">All stocks are healthy!</p>
                <p class="text-secondary text-sm mt-1">No items are low or out of stock right now.</p>
                <a href="inventory.php" class="mt-5 px-5 py-2.5 rounded-xl border border-outline-variant/30 text-sm font-semibold hover:bg-surface-container transition">View Inventory</a>
            </div>

            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-surface-container-low/60">
                            <th class="px-4 md:px-7 py-3 text-[10px] font-black uppercase tracking-widest">Product</th>
                            <th class="px-4 md:px-5 py-3 text-[10px] font-black uppercase tracking-widest">Severity</th>
                            <th class="px-4 md:px-5 py-3 text-[10px] font-black uppercase tracking-widest">Stock Level</th>
                            <th class="px-4 md:px-5 py-3 text-[10px] font-black uppercase tracking-widest">Size</th>
                            <th class="px-4 md:px-7 py-3 text-[10px] font-black uppercase tracking-widest text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/10">
                        <?php foreach ($alerts as $item):
                            $status  = stock_status($item);
                            $qty     = (int)$item['stock_quantity'];
                            $maxStock= max(1, (int)($item['max_stock'] ?? 100));
                            $pct     = min(100, max(0, round(($qty / $maxStock) * 100)));

                            // Out of Stock = gray, Critical = red, Low = yellow
                            if ($status === 'Out of Stock') {
                                $rowBg     = 'bg-slate-100/80 border-l-4 border-slate-400';
                                $barColor  = '#94a3b8';
                                $pctClass  = 'text-slate-500';
                                $icon      = 'block';
                                $iconColor = 'text-slate-400';
                                $btnClass  = 'border-slate-300 text-slate-600 bg-slate-100 hover:bg-slate-200';
                                $badgeClass = 'bg-slate-200 text-slate-600';
                            } elseif ($status === 'Critical') {
                                $rowBg     = 'bg-red-50/70 border-l-4 border-red-500';
                                $barColor  = '#ef4444';
                                $pctClass  = 'text-red-500';
                                $icon      = 'warning';
                                $iconColor = 'text-red-500';
                                $btnClass  = 'border-red-300 text-red-600 bg-red-50 hover:bg-red-100';
                                $badgeClass = 'bg-red-100 text-red-600';
                            } else {
                                // Low = yellow
                                $rowBg     = 'bg-yellow-50/70 border-l-4 border-yellow-400';
                                $barColor  = '#eab308';
                                $pctClass  = 'text-yellow-600';
                                $icon      = 'trending_down';
                                $iconColor = 'text-yellow-500';
                                $btnClass  = 'border-yellow-300 text-yellow-700 bg-yellow-50 hover:bg-yellow-100';
                                $badgeClass = 'bg-yellow-100 text-yellow-700';
                            }
                        ?>
                        <tr data-search-row class="<?= $rowBg ?> hover:brightness-[0.97] transition-all duration-150">

                            <!-- Product -->
                            <td class="px-4 md:px-7 py-3 md:py-4">
                                <div class="flex items-center gap-3">
                                    <div class="relative shrink-0">
                                        <img src="<?= e(product_image($item['image_url'])) ?>"
                                             class="w-11 h-11 rounded-xl object-cover border border-outline-variant/20"
                                             onerror="this.onerror=null;this.src='assets/images/placeholder.png'">
                                        <span class="material-symbols-outlined absolute -top-1.5 -right-1.5 text-[15px] <?= $iconColor ?> drop-shadow-sm bg-white rounded-full p-[1px]"><?= $icon ?></span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm truncate"><?= e($item['name']) ?></p>
                                        <p class="text-[11px] text-secondary"><?= e($item['category'] ?? '') ?> &bull; <?= e($item['item_code']) ?></p>
                                    </div>
                                </div>
                            </td>

                            <!-- Severity badge -->
                            <td class="px-4 md:px-5 py-3 md:py-4">
                                <span class="status-pill <?= $badgeClass ?>"><?= e($status) ?></span>
                            </td>

                            <!-- Stock level with progress bar -->
                            <td class="px-4 md:px-5 py-3 md:py-4">
                                <div class="flex flex-col gap-1 min-w-[90px]">
                                    <div class="flex items-baseline gap-1">
                                        <span class="font-bold text-sm"><?= $qty ?></span>
                                        <span class="text-[11px] text-secondary">/ <?= $maxStock ?></span>
                                    </div>
                                    <div class="w-full h-1.5 bg-surface-container-low rounded-full overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-500"
                                             style="width:<?= $pct ?>%;background:<?= $barColor ?>"></div>
                                    </div>
                                    <span class="text-[10px] font-medium <?= $pctClass ?>"><?= $pct ?>% remaining</span>
                                </div>
                            </td>

                            <!-- Size -->
                            <td class="px-4 md:px-5 py-3 md:py-4 text-sm">
                                <?= e($item['size']) ?>
                            </td>

                            <!-- Action -->
                            <td class="px-4 md:px-7 py-3 md:py-4 text-right">
                                <a href="inventory.php?restock_id=<?= (int)$item['id'] ?>"
                                   class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold border rounded-full transition <?= $btnClass ?>">
                                    <span class="material-symbols-outlined text-[14px]">add_circle</span>
                                    Restock
                                </a>
                            </td>

                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Footer summary bar -->
            <div class="px-4 md:px-7 py-3 bg-surface-container-lowest border-t border-outline-variant/10 flex flex-wrap items-center gap-4">
                <?php if ($outCount): ?>
                <span class="flex items-center gap-1.5 text-[11px] font-bold text-slate-500">
                    <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                    <?= $outCount ?> Out of Stock
                </span>
                <?php endif; ?>
                <?php if ($critCount): ?>
                <span class="flex items-center gap-1.5 text-[11px] font-bold text-red-500">
                    <span class="w-2 h-2 rounded-full bg-red-500"></span>
                    <?= $critCount ?> Critical
                </span>
                <?php endif; ?>
                <?php if ($lowCount): ?>
                <span class="flex items-center gap-1.5 text-[11px] font-bold text-yellow-600">
                    <span class="w-2 h-2 rounded-full bg-yellow-400"></span>
                    <?= $lowCount ?> Low
                </span>
                <?php endif; ?>
                <a href="inventory.php" class="ml-auto text-[11px] font-bold text-primary hover:underline flex items-center gap-1">
                    Manage all
                    <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                </a>
            </div>
            <?php endif; ?>
        </div>

        <!-- SALES BY CATEGORY -->
        <?php
        $catLabels  = array_column($salesByCategory, 'category');
        $catUnits   = array_column($salesByCategory, 'units_sold');
        $catRevenue = array_column($salesByCategory, 'revenue');
        $totalCatUnits   = array_sum($catUnits);
        $totalCatRevenue = array_sum($catRevenue);
        $chartColors = ['#e91e63','#9c27b0','#00bcd4','#ff9800','#4caf50','#f44336','#3f51b5','#009688','#ffc107','#795548'];
        ?>
        <section class="panel overflow-hidden">
            <div class="flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between px-4 md:px-7 py-4 md:py-6">
                <div>
                    <h3 class="font-headline text-xl md:text-[2rem] font-semibold">Sales by Category</h3>
                    <p class="text-xs text-secondary mt-1">Which product types are driving demand</p>
                </div>
                <a href="sales.php" class="small-link uppercase tracking-widest text-xs">View Full Sales</a>
            </div>

            <?php if (empty($salesByCategory) || $totalCatUnits == 0): ?>
            <div class="px-7 py-10 text-center text-secondary text-sm">No sales data available yet.</div>
            <?php else: ?>
            <div class="px-4 md:px-7 pb-6 grid grid-cols-1 md:grid-cols-[auto_1fr] gap-6 md:gap-8 items-center">

                <!-- Donut Chart -->
                <div class="flex flex-col items-center gap-2">
                    <div class="relative w-44 h-44">
                        <canvas id="categoryDonutChart"></canvas>
                        <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                            <p class="text-[10px] font-black uppercase tracking-widest text-secondary">Total</p>
                            <p class="text-2xl font-headline font-bold"><?= number_format($totalCatUnits) ?></p>
                            <p class="text-[10px] text-secondary">units sold</p>
                        </div>
                    </div>
                </div>

                <!-- Category breakdown list -->
                <div class="space-y-2">
                    <?php foreach ($salesByCategory as $i => $cat): ?>
                    <?php
                        $pct = $totalCatUnits > 0 ? round(($cat['units_sold'] / $totalCatUnits) * 100, 1) : 0;
                        $color = $chartColors[$i % count($chartColors)];
                    ?>
                    <div class="flex items-center gap-3">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background:<?= $color ?>"></span>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between mb-0.5">
                                <span class="text-sm font-semibold truncate"><?= e(ucfirst($cat['category'] ?: 'Uncategorized')) ?></span>
                                <span class="text-xs font-bold text-secondary ml-2 shrink-0"><?= $pct ?>%</span>
                            </div>
                            <div class="w-full h-1.5 bg-surface-container-low rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-700" style="width:<?= $pct ?>%;background:<?= $color ?>"></div>
                            </div>
                            <div class="flex gap-3 mt-0.5">
                                <span class="text-[11px] text-secondary"><?= number_format((int)$cat['units_sold']) ?> units</span>
                                <span class="text-[11px] text-secondary">&#8369;<?= number_format((float)$cat['revenue'], 2) ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

            </div>
            <?php endif; ?>
        </section>

    </section>

    <!-- RIGHT -->
    <aside class="xl:col-span-4 space-y-6">
    
        <!-- TOP SELLING (Moved here) -->
        <div class="panel p-4 md:p-6 flex flex-col">
            <h3 class="font-headline text-xl md:text-[2rem] font-semibold mb-4 md:mb-5">
                Top Selling
            </h3>

            <div class="grid grid-cols-1 gap-4">
                <?php foreach ($topSelling as $item): ?>
                <div data-search-row class="flex items-center gap-3 md:gap-4 p-2 md:p-3 bg-surface-container-low rounded-2xl border border-surface-container-high transition hover:shadow-md">
                    <img src="<?= e(product_image($item['image_url'])) ?>" class="w-14 h-14 md:w-16 md:h-16 rounded-xl object-cover shrink-0">
                    <div class="min-w-0">
                        <h4 class="text-base md:text-lg font-semibold truncate">
                            <?= e($item['name']) ?>
                            <?php if (!empty($item['color']) || !empty($item['size'])): ?>
                                <span class="text-xs font-normal text-secondary ml-1 whitespace-nowrap">
                                    (<?= implode(' - ', array_filter([$item['color'] ?? '', $item['size'] ?? ''])) ?>)
                                </span>
                            <?php endif; ?>
                        </h4>
                        <p class="text-secondary text-xs md:text-sm font-medium"><?= (int)$item['units_sold'] ?> Units Sold</p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ACTIVITY LOGS -->
        <div class="panel p-4 md:p-6 flex flex-col">
            <h3 class="font-headline text-xl md:text-[2rem] font-semibold mb-4 md:mb-6">
                Activity Logs
            </h3>

            <div class="space-y-4 md:space-y-6">
                <?php foreach ($activityLogs as $log): ?>
                <div class="flex gap-3 md:gap-4">
                    <div class="w-8 h-8 md:w-10 md:h-10 rounded-full bg-primary text-white flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-sm md:text-lg"><?= e($log['icon']) ?></span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-bold text-sm text-slate-800"><?= e($log['creator_name'] ?? 'System') ?></span>
                            <span class="text-[10px] font-mono font-bold text-slate-400 bg-slate-100 px-1.5 rounded"><?= e($log['creator_system_id'] ?? 'SYS') ?></span>
                        </div>
                        <p class="font-semibold text-sm mt-0.5 text-slate-700"><?= e($log['title']) ?></p>
                        <?php if (!empty($log['details'])): ?>
                            <p class="text-secondary text-xs truncate mt-0.5"><?= e($log['details']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <a href="activity_logs.php" class="mt-4 w-full py-3 md:py-4 text-center border rounded-xl text-sm font-bold">
                View Full Act Logs
            </a>
        </div>

    </aside>

</div>

<?php render_product_modal(); ?>
</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // --- Sales by Category Donut Chart ---
    const donutCtx = document.getElementById('categoryDonutChart');
    if (donutCtx) {
        const catLabels  = <?= json_encode(array_map(fn($c) => ucfirst($c['category'] ?: 'Uncategorized'), $salesByCategory)) ?>;
        const catUnits   = <?= json_encode(array_map(fn($c) => (int)$c['units_sold'], $salesByCategory)) ?>;
        const chartColors = ['#e91e63','#9c27b0','#00bcd4','#ff9800','#4caf50','#f44336','#3f51b5','#009688','#ffc107','#795548'];
        const colors = catLabels.map((_, i) => chartColors[i % chartColors.length]);

        new Chart(donutCtx, {
            type: 'doughnut',
            data: {
                labels: catLabels,
                datasets: [{
                    data: catUnits,
                    backgroundColor: colors,
                    borderWidth: 3,
                    borderColor: '#ffffff',
                    hoverBorderWidth: 4,
                    hoverOffset: 6
                }]
            },
            options: {
                cutout: '72%',
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ` ${ctx.label}: ${ctx.parsed.toLocaleString()} units`
                        }
                    }
                },
                animation: { animateRotate: true, duration: 900 }
            }
        });
    }

    const logHistoryModal = document.getElementById('logHistoryModal');
    const openLogHistoryModal = document.getElementById('openLogHistoryModal');
    const closeLogHistoryModal = document.getElementById('closeLogHistoryModal');
    const closeLogHistoryModalFooter = document.getElementById('closeLogHistoryModalFooter');

    const notificationBtn = document.getElementById('notificationBtn');
    const notificationDropdown = document.getElementById('notificationDropdown');
    const notificationList = document.getElementById('notificationList');
    const notificationCount = document.getElementById('notificationCount');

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

    if (typeof loadNotifications === 'function') {
        loadNotifications();
    }
});
</script>

<?php render_footer(); ?>
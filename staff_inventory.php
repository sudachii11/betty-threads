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

// ── 20-minute grace period: expire stale flags on page load ──────────────
define('STAFF_VERIFY_GRACE', 20 * 60);
$graceActions = ['staff_add_item_verified', 'staff_bulk_restock_verified'];
foreach ($graceActions as $flag) {
    if (!empty($_SESSION[$flag])) {
        $grantedAt = (int)($_SESSION[$flag . '_at'] ?? 0);
        if ($grantedAt === 0 || (time() - $grantedAt) >= STAFF_VERIFY_GRACE) {
            unset($_SESSION[$flag], $_SESSION[$flag . '_at']);
        }
    }
}

// Remaining seconds for each action (0 = not verified / expired)
$addItemSecsLeft     = 0;
$bulkRestockSecsLeft = 0;
if (!empty($_SESSION['staff_add_item_verified'])) {
    $addItemSecsLeft = max(0, STAFF_VERIFY_GRACE - (time() - (int)$_SESSION['staff_add_item_verified_at']));
}
if (!empty($_SESSION['staff_bulk_restock_verified'])) {
    $bulkRestockSecsLeft = max(0, STAFF_VERIFY_GRACE - (time() - (int)$_SESSION['staff_bulk_restock_verified_at']));
}

$categories = fetch_all($pdo, 'SELECT * FROM categories WHERE is_archived = 0 ORDER BY name ASC');

$validCategories = ['all'];
foreach ($categories as $cat) {
    $validCategories[] = strtolower($cat['name']);
}

$category = strtolower(trim($_GET['category'] ?? 'all'));

if (!in_array($category, $validCategories, true)) {
    $category = 'all';
}

$sort = strtolower(trim($_GET['sort'] ?? 'all'));
$validSorts = ['all', 'efficient', 'low', 'critical', 'out_of_stock'];

if (!in_array($sort, $validSorts, true)) {
    $sort = 'all';
}

$search = trim($_GET['q'] ?? '');

$sql = 'SELECT * FROM products WHERE is_archived = 0';
$params = [];

if ($category !== 'all') {
    $sql .= ' AND LOWER(category) = ?';
    $params[] = strtolower($category);
}

if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR color LIKE ? OR size LIKE ? OR LOWER(category) LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = strtolower($like);
}

$sql .= ' ORDER BY id ASC';
$inventory = fetch_all($pdo, $sql, $params);

if ($sort !== 'all') {
    $inventory = array_values(array_filter($inventory, function ($item) use ($sort) {
        $status = strtolower(stock_status($item));
        $status = str_replace(' ', '_', $status);
        return $status === $sort;
    }));
}

$allStock = 0;
$outOfStockCount = 0;
$criticalCount = 0;

foreach ($inventory as $item) {
    $stockQty = (int)$item['stock_quantity'];

    $allStock += $stockQty;

    $status = stock_status($item);
    if ($status === 'Out of Stock') {
        $outOfStockCount++;
    } elseif ($status === 'Critical') {
        $criticalCount++;
    }
}

// Pagination Logic
$itemsPerPage = 10;
$totalItems = count($inventory);
$totalPages = ceil($totalItems / $itemsPerPage);
$currentPage = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
if ($totalPages < 1) $totalPages = 1;
$offset = ($currentPage - 1) * $itemsPerPage;
$pagedInventory = array_slice($inventory, $offset, $itemsPerPage);

// Column sort (needed by JS AJAX controller)
$validColSorts = ['product_id_code', 'name', 'item_code', 'category', 'color', 'size', 'details', 'stock_quantity', 'price', 'status'];
$colSort = trim($_GET['col_sort'] ?? '');
$colDir  = ($_GET['col_dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
if (!in_array($colSort, $validColSorts, true)) $colSort = '';

$skeletonType = 'table';
render_head('Staff Inventory | Betty Threads');
render_sidebar('staff_inventory.php');
?>

<main class="content-shell">
    <?php render_topbar('Search inventory...'); ?>

    <div class="p-4 md:p-6 max-w-[1380px] mx-auto">
        <?php render_flash(); ?>

        <!-- Compact toolbar -->
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <!-- Title + stat pills -->
            <div class="flex items-center gap-3 flex-wrap">
                <h2 class="font-headline text-lg font-bold text-slate-900 whitespace-nowrap">Staff Inventory</h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="stat-pill bg-slate-100 text-slate-600"><?= count($inventory) ?> items</span>
                    <span class="stat-pill bg-red-50 text-red-600"><?= $outOfStockCount ?> out of stock</span>
                    <span class="stat-pill bg-red-50 text-red-600"><?= $criticalCount ?> critical</span>
                    <span class="stat-pill bg-primary/8 text-primary"><?= number_format($allStock) ?> units</span>
                </div>
            </div>
            <!-- Action buttons -->
            <div class="flex items-center gap-2">
                <a href="print_stickers.php"
                   class="inline-flex items-center gap-1.5 border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white font-semibold px-3 py-1.5 rounded-lg transition text-[11px]">
                    <span class="material-symbols-outlined" style="font-size:15px">qr_code_2</span>
                    Print Stickers
                </a>
                <button type="button" id="bulkRestockBtn"
                        class="inline-flex items-center gap-1.5 border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white font-semibold px-3 py-1.5 rounded-lg transition text-[11px]">
                    <span class="material-symbols-outlined" style="font-size:15px">local_shipping</span>
                    Bulk Restock
                </button>
                <button type="button" data-modal-mode="create"
                        class="bg-[#EC1760] hover:bg-[#d61355] inline-flex items-center gap-1.5 text-white font-semibold px-3 py-1.5 rounded-lg shadow-md shadow-[#EC1760]/20 transition text-[11px]">
                    <span class="material-symbols-outlined" style="font-size:15px">add_circle</span>
                    Add Item
                </button>
            </div>
        </div>

        <!-- Category tabs + sort -->
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div id="staffInvCategoryTabs" class="flex flex-wrap gap-1 p-0.5 bg-slate-100 rounded-xl">
                <button type="button" data-inv-cat="all"
                   class="inv-cat-btn <?= $category === 'all' ? 'active bg-[#EC1760] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?> px-3 py-1.5 rounded-[9px] font-semibold text-[11px] uppercase tracking-wide transition">All</button>

                <?php foreach ($categories as $cat): ?>
                    <?php $catSlug = strtolower($cat['name']); ?>
                    <button type="button" data-inv-cat="<?= e($catSlug) ?>"
                       class="inv-cat-btn <?= $category === $catSlug ? 'active bg-[#EC1760] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?> px-3 py-1.5 rounded-[9px] font-semibold text-[11px] uppercase tracking-wide transition">
                       <?= e($cat['name']) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="relative inline-block">
                <button type="button" id="sortDropdownButton"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white font-semibold text-[11px] uppercase tracking-wide shadow-sm hover:border-[#EC1760] hover:text-[#EC1760] transition group">
                    <span class="material-symbols-outlined text-slate-400 group-hover:text-[#EC1760] transition" style="font-size:15px">sort</span>
                    <span id="sortDropdownLabel"><?php
                        $sortLabels = [
                            'all'          => 'Filter',
                            'efficient'    => 'Efficient',
                            'low'          => 'Low Stock',
                            'critical'     => 'Critical',
                            'out_of_stock' => 'Out of Stock',
                        ];
                        echo e($sortLabels[$sort] ?? 'Filter');
                    ?></span>
                    <span class="material-symbols-outlined text-slate-400 group-hover:text-[#EC1760] transition" style="font-size:15px">expand_more</span>
                </button>

                <div id="sortDropdownMenu"
                     class="hidden absolute right-0 mt-3 w-[200px] rounded-2xl border border-slate-100 bg-white shadow-2xl z-30 overflow-hidden py-2 animate-in fade-in slide-in-from-top-2 duration-200">
                    <div class="px-5 py-2 text-[10px] font-black text-slate-400 uppercase tracking-widest">Sort by Status</div>
                    <button type="button" data-inv-sort="all" class="inv-sort-btn w-full text-left block px-5 py-3 text-xs font-bold hover:bg-slate-50 <?= $sort === 'all' ? 'text-[#EC1760]' : 'text-slate-600' ?>">Show All</button>
                    <button type="button" data-inv-sort="efficient" class="inv-sort-btn w-full text-left block px-5 py-3 text-xs font-bold hover:bg-slate-50 <?= $sort === 'efficient' ? 'text-[#EC1760]' : 'text-slate-600' ?>">Efficient</button>
                    <button type="button" data-inv-sort="low" class="inv-sort-btn w-full text-left block px-5 py-3 text-xs font-bold hover:bg-slate-50 <?= $sort === 'low' ? 'text-[#EC1760]' : 'text-slate-600' ?>">Low Stock</button>
                    <button type="button" data-inv-sort="critical" class="inv-sort-btn w-full text-left block px-5 py-3 text-xs font-bold hover:bg-slate-50 <?= $sort === 'critical' ? 'text-[#EC1760]' : 'text-slate-600' ?>">Critical Stock</button>
                    <button type="button" data-inv-sort="out_of_stock" class="inv-sort-btn w-full text-left block px-5 py-3 text-xs font-bold hover:bg-slate-50 <?= $sort === 'out_of_stock' ? 'text-[#EC1760]' : 'text-slate-600' ?>">Out of Stock</button>
                </div>
            </div>
        </div>

        <div class="panel table-wrap mb-6 relative" id="staffInvTableWrap">
            <!-- Skeleton Loading Overlay -->
            <div id="staffInvLoadingOverlay" class="hidden absolute inset-0 z-20 flex flex-col justify-start bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs p-6 rounded-2xl pointer-events-none space-y-3">
                <div class="h-11 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 rounded-xl">
                    <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-48 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                    <div class="ml-auto w-24 h-4 rounded skeleton-shimmer"></div>
                </div>
                <div class="space-y-2.5">
                    <div class="h-14 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-xl skeleton-shimmer shrink-0"></div><div class="w-40 h-4 rounded skeleton-shimmer"></div></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-5 rounded-full skeleton-shimmer"></div>
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-12 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="ml-auto w-20 h-8 rounded-xl skeleton-shimmer"></div>
                    </div>
                    <div class="h-14 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-xl skeleton-shimmer shrink-0"></div><div class="w-36 h-4 rounded skeleton-shimmer"></div></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-5 rounded-full skeleton-shimmer"></div>
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-12 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="ml-auto w-20 h-8 rounded-xl skeleton-shimmer"></div>
                    </div>
                    <div class="h-14 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-xl skeleton-shimmer shrink-0"></div><div class="w-44 h-4 rounded skeleton-shimmer"></div></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-5 rounded-full skeleton-shimmer"></div>
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-12 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="ml-auto w-20 h-8 rounded-xl skeleton-shimmer"></div>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto overflow-y-auto max-h-[calc(100vh-280px)] min-h-[350px] rounded-2xl">
                <table class="w-full text-left border-collapse">
                    <thead id="staffInvThead" class="bg-slate-50 border-b border-slate-200 sticky top-0 z-10 text-slate-500">
                        <tr>
                            <th class="px-3 sm:px-4 py-2.5 sm:py-3 text-[9px] sm:text-[10px] uppercase font-bold tracking-wider whitespace-nowrap">Product ID</th>
                            <th class="px-3 sm:px-4 py-2.5 sm:py-3 text-[9px] sm:text-[10px] uppercase font-bold tracking-wider whitespace-nowrap">Product Name</th>
                            <th class="px-2.5 sm:px-3 py-2.5 sm:py-3 text-[9px] sm:text-[10px] uppercase font-bold tracking-wider whitespace-nowrap">Item ID</th>
                            <th class="px-3 py-3 text-[10px] uppercase font-bold tracking-wider">Category</th>
                            <th class="px-3 py-3 text-[10px] uppercase font-bold tracking-wider"><?= $category === 'all' ? 'Color' : ($category === 'accessories' ? 'Variation' : 'Color') ?></th>
                            <?php if ($category === 'all'): ?>
                                <th class="px-3 py-3 text-[10px] uppercase font-bold tracking-wider">Variation</th>
                            <?php endif; ?>
                            <th class="px-3 py-3 text-[10px] uppercase font-bold tracking-wider">Size</th>
                            <th class="px-3 py-3 text-[10px] uppercase font-bold tracking-wider">Stocks</th>
                            <th class="px-3 py-3 text-[10px] uppercase font-bold tracking-wider">Price</th>
                            <th class="px-3 py-3 text-[10px] uppercase font-bold tracking-wider">Status</th>
                            <th class="px-4 py-3 text-[10px] uppercase font-bold tracking-wider text-right">Action</th>
                        </tr>
                    </thead>

                    <tbody id="staffInvTableBody" class="divide-y divide-slate-100">
                        <?php foreach ($pagedInventory as $item): ?>
                            <?php
                                $status = stock_status($item);
                                $rowClass = '';

                                if ($status === 'Critical') {
                                    $rowClass = 'bg-red-50/50 border-l-2 border-red-500';
                                } elseif ($status === 'Out of Stock') {
                                    $rowClass = 'bg-red-50/50 border-l-2 border-red-500';
                                }
                            ?>
                            <tr data-search-row class="<?= e($rowClass) ?> hover:bg-slate-100/80 transition cursor-pointer text-xs" onclick="if(!event.target.closest('.action-btn')) { window.location.href='view_inventory_item.php?id=<?= (int)$item['id'] ?>'; }">
                                <td class="px-4 py-2.5 font-mono font-bold text-slate-700"><?= e($item['product_id_code']) ?></td>

                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <img
                                            src="<?= e(product_image($item['image_url'])) ?>"
                                            alt="<?= e($item['name']) ?>"
                                            class="w-9 h-9 rounded-lg object-cover border border-slate-200 shrink-0"
                                            onerror="this.onerror=null;this.src='assets/images/placeholder.png';"
                                        >
                                        <div>
                                            <p class="font-bold text-slate-900 line-clamp-1"><?= e($item['name']) ?></p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-2.5 sm:px-3 py-2 sm:py-2.5 font-mono whitespace-nowrap"><span class="inline-block bg-slate-100 text-slate-700 font-bold px-1.5 py-0.5 rounded text-[11px] sm:text-xs"><?= e($item['item_code']) ?></span></td>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <span class="status-pill bg-slate-100 text-slate-700 text-[10px] font-bold">
                                        <?= e($item['category']) ?>
                                    </span>
                                </td>
                                <?php if ($category === 'all'): ?>
                                    <td class="px-3 py-2.5 font-semibold text-slate-700 whitespace-nowrap"><?= (strtolower($item['category']) !== 'accessories') ? e($item['color']) : '—' ?></td>
                                    <td class="px-3 py-2.5 font-semibold text-slate-700 whitespace-nowrap"><?= (strtolower($item['category']) === 'accessories') ? e($item['color']) : '—' ?></td>
                                <?php else: ?>
                                    <td class="px-3 py-2.5 font-semibold text-slate-700 whitespace-nowrap"><?= e($item['color']) ?></td>
                                <?php endif; ?>
                                <td class="px-3 py-2.5 font-semibold text-slate-700 whitespace-nowrap"><?= e($item['size']) ?></td>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <div class="font-bold text-slate-900"><?= (int)$item['stock_quantity'] ?> <span class="text-[10px] text-slate-400 font-normal">/ <?= (int)($item['max_stock'] ?? 100) ?></span></div>
                                    <?php
                                        $max = max(1, (int)($item['max_stock'] ?? 100));
                                        $pct = min(100, ((int)$item['stock_quantity'] / $max) * 100);
                                    ?>
                                    <div class="text-[9px] font-bold mt-0.5 <?= $pct <= 20 ? 'text-red-500' : ($pct <= 50 ? 'text-orange-500' : 'text-emerald-500') ?>">
                                        <?= number_format($pct, 1) ?>%
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 font-bold text-slate-900 whitespace-nowrap"><?= money($item['price']) ?></td>

                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <span class="status-pill <?= status_badge($status) ?> text-[10px]">
                                        <?= e($status) ?>
                                    </span>
                                </td>

                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                    <div class="relative inline-block text-left">
                                        <button type="button"
                                                class="kebab-menu-btn w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 transition flex items-center justify-center text-slate-600"
                                                onclick="toggleInventoryMenu(event, this)">
                                            <span class="material-symbols-outlined text-base">more_vert</span>
                                        </button>
                                        <div class="inventory-kebab-dropdown hidden absolute right-0 mt-1 w-44 bg-white rounded-xl shadow-xl border border-slate-100 z-50 overflow-hidden py-1 text-left">
                                            <a href="view_inventory_item.php?id=<?= (int)$item['id'] ?>"
                                               class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                                <span class="material-symbols-outlined text-sm text-slate-500">visibility</span>
                                                View Item & QR
                                            </a>
                                            <button type="button"
                                                    class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition"
                                                    data-open-restock="true"
                                                    data-id="<?= (int)$item['id'] ?>"
                                                    data-name="<?= e($item['name']) ?>"
                                                    data-category="<?= e($item['category']) ?>"
                                                    data-stock-quantity="<?= (int)$item['stock_quantity'] ?>"
                                                    data-max-stock="<?= (int)($item['max_stock'] ?? 100) ?>"
                                                    onclick="closeAllInventoryMenus(); invOpenRestock(this)">
                                                <span class="material-symbols-outlined text-sm text-emerald-600">add_circle</span>
                                                Restock Quantity
                                            </button>
                                            <button type="button"
                                                    data-edit-item-id="<?= (int)$item['id'] ?>"
                                                    class="staff-edit-item-btn w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-primary hover:bg-primary/5 transition border-t border-slate-50"
                                                    onclick="closeAllInventoryMenus()">
                                                <span class="material-symbols-outlined text-sm text-primary">edit</span>
                                                Edit Details
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$pagedInventory): ?>
                            <tr>
                                <td colspan="<?= $category === 'all' ? 11 : 10 ?>" class="px-7 py-10 text-center text-secondary">
                                    No inventory found for this category.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- PAGINATION (Initial PHP render + AJAX-driven) -->
        <div id="staffInvPagination" class="mb-8">
            <?php if ($totalPages > 1): ?>
            <div class="flex items-center justify-center bg-white px-6 py-5 rounded-[2rem] border border-surface-container-high shadow-sm">
                <div class="flex gap-2">
                    <?php if ($currentPage > 1): ?>
                        <button type="button" data-ajax-page="<?= $currentPage - 1 ?>" 
                           class="w-10 h-10 flex items-center justify-center rounded-xl border-2 border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5 transition cursor-pointer">
                            <span class="material-symbols-outlined text-xl">chevron_left</span>
                        </button>
                    <?php endif; ?>

                    <?php
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($totalPages, $currentPage + 2);
                    for ($i = $startPage; $i <= $endPage; $i++):
                        $active = $i === $currentPage ? 'bg-[#EC1760] text-white border-[#EC1760] shadow-md shadow-[#EC1760]/20' : 'border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5';
                    ?>
                        <button type="button" data-ajax-page="<?= $i ?>" 
                           class="w-10 h-10 flex items-center justify-center rounded-xl border-2 <?= $active ?> font-bold transition cursor-pointer">
                            <?= $i ?>
                        </button>
                    <?php endfor; ?>

                    <?php if ($currentPage < $totalPages): ?>
                        <button type="button" data-ajax-page="<?= $currentPage + 1 ?>" 
                           class="w-10 h-10 flex items-center justify-center rounded-xl border-2 border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5 transition cursor-pointer">
                            <span class="material-symbols-outlined text-xl">chevron_right</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php render_product_modal(null, $categories); ?>
    </div>
</main>

<!-- ADMIN PASSWORD VERIFICATION MODAL -->
<div id="adminPasswordModal" class="modal-shell fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/60 p-4">
    <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl overflow-hidden p-8 text-center animate-in zoom-in duration-200">
        <div class="w-16 h-16 bg-primary/10 text-primary rounded-full flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-3xl">lock</span>
        </div>
        <h3 class="text-2xl font-bold mb-2">Verification Required</h3>
        <p id="adminPasswordModalDesc" class="text-secondary text-sm mb-6">Enter the Admin Password to continue.</p>
        
        <div class="space-y-4 text-left">
            <div>
                <label class="text-[10px] uppercase tracking-widest font-black text-slate-400 mb-2 block">Admin Password</label>
                <div class="relative">
                    <input 
                        type="password" 
                        id="admin_pass_input" 
                        class="w-full px-5 py-4 bg-slate-50 border border-slate-100 rounded-2xl focus:ring-2 focus:ring-primary/20 transition pr-12"
                        placeholder="••••••••"
                        autocomplete="current-password"
                    >
                    <button 
                        type="button" 
                        id="toggleAdminPassVisibilityBtn"
                        class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition flex items-center justify-center p-1"
                        title="Toggle password visibility"
                    >
                        <span class="material-symbols-outlined text-[20px]" id="iconAdminPassToggle">visibility</span>
                    </button>
                </div>
            </div>
            
            <div class="flex flex-col gap-3 pt-2">
                <button 
                    type="button" 
                    id="confirmAdminPassBtn"
                    class="w-full py-4 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold rounded-2xl hover:scale-[1.02] active:scale-95 transition-all shadow-lg shadow-[#EC1760]/20"
                >
                    Verify & Proceed
                </button>
                <button 
                    type="button" 
                    onclick="closePasswordModal()" 
                    class="w-full py-4 text-slate-500 font-bold text-sm hover:text-slate-700 transition"
                >
                    Cancel
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ── Grace-period state from PHP ───────────────────────────────────────────
    const GRACE_SECONDS = <?= STAFF_VERIFY_GRACE ?>;
    const graceState = {
        add_item:     { secsLeft: <?= (int)$addItemSecsLeft ?>,     loadedAt: Date.now() },
        bulk_restock: { secsLeft: <?= (int)$bulkRestockSecsLeft ?>, loadedAt: Date.now() },
    };

    function secsRemaining(action) {
        const s = graceState[action];
        if (!s || s.secsLeft <= 0) return 0;
        const elapsed = Math.floor((Date.now() - s.loadedAt) / 1000);
        return Math.max(0, s.secsLeft - elapsed);
    }

    function fmtCountdown(secs) {
        const m = Math.floor(secs / 60);
        const s = secs % 60;
        return m + ':' + String(s).padStart(2, '0');
    }

    // ── Staff Inventory AJAX Controller ──────────────────────────────────────
    const INV = {
        category: <?= json_encode($category) ?>,
        sort:     <?= json_encode($sort) ?>,
        search:   <?= json_encode($search) ?>,
        colSort:  <?= json_encode($colSort) ?>,
        colDir:   <?= json_encode($colDir) ?>,
        page:     <?= json_encode($currentPage) ?>,
        loading:  false,
    };

    const sortLabels = {
        all: 'Filter', efficient: 'Efficient', low: 'Low Stock',
        critical: 'Critical', out_of_stock: 'Out of Stock'
    };

    function buildUrl(params) {
        const url = new URL('actions/get_inventory.php', window.location.origin + window.location.pathname.replace(/[^/]*$/, ''));
        url.searchParams.set('category', params.category || 'all');
        url.searchParams.set('sort',     params.sort     || 'all');
        if (params.search) url.searchParams.set('q', params.search);
        if (params.colSort) {
            url.searchParams.set('col_sort', params.colSort);
            url.searchParams.set('col_dir',  params.colDir || 'asc');
        }
        url.searchParams.set('page', params.page || 1);
        return url.toString();
    }

    function buildPageUrl(params) {
        const url = new URL(window.location.href);
        url.searchParams.set('category', params.category || 'all');
        url.searchParams.set('sort',     params.sort     || 'all');
        if (params.search) url.searchParams.set('q', params.search); else url.searchParams.delete('q');
        if (params.colSort) { url.searchParams.set('col_sort', params.colSort); url.searchParams.set('col_dir', params.colDir || 'asc'); }
        else { url.searchParams.delete('col_sort'); url.searchParams.delete('col_dir'); }
        url.searchParams.set('page', params.page || 1);
        return url.toString();
    }

    let _loadingTimer = null;
    function showLoading(on) {
        clearTimeout(_loadingTimer);
        const ov = document.getElementById('staffInvLoadingOverlay');
        if (!on) {
            if (ov) ov.classList.add('hidden');
            INV.loading = false;
        } else {
            _loadingTimer = setTimeout(() => {
                if (ov) ov.classList.remove('hidden');
                INV.loading = true;
            }, 150);
        }
    }

    window.invLoad = invLoad;
    let _invAbortCtrl = null;

    function invLoad(extraParams, pushState) {
        if (_invAbortCtrl) { _invAbortCtrl.abort(); }
        _invAbortCtrl = new AbortController();
        const signal = _invAbortCtrl.signal;
        const params = Object.assign({}, INV, extraParams);
        Object.assign(INV, extraParams);
        showLoading(true);

        fetch(buildUrl(params), { signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    showToast(data.message || 'Failed to load inventory.', 'error');
                    showLoading(false);
                    return;
                }

                // Update table body and header
                const tbody = document.getElementById('staffInvTableBody');
                const thead = document.getElementById('staffInvThead');
                if (tbody) tbody.innerHTML = data.rows;
                if (thead) thead.innerHTML = `<tr>${data.thead}</tr>`;

                // Update pagination
                const pg = document.getElementById('staffInvPagination');
                if (pg) pg.innerHTML = data.pagination;

                // Update stat pills
                const pills = document.querySelectorAll('.stat-pill');
                if (pills[0]) pills[0].textContent = data.totalItems + ' items';
                if (pills[1]) pills[1].textContent = data.outOfStock + ' out of stock';
                if (pills[2]) pills[2].textContent = data.critical + ' critical';
                if (pills[3]) pills[3].textContent = Number(data.allStock).toLocaleString() + ' units';

                // Update category tab active state
                document.querySelectorAll('.inv-cat-btn').forEach(btn => {
                    const isActive = btn.dataset.invCat === data.category;
                    btn.classList.toggle('bg-[#EC1760]', isActive);
                    btn.classList.toggle('text-white', isActive);
                    btn.classList.toggle('shadow-sm', isActive);
                    btn.classList.toggle('text-slate-600', !isActive);
                    btn.classList.toggle('hover:text-slate-900', !isActive);
                });

                // Update sort dropdown label & active state
                const lbl = document.getElementById('sortDropdownLabel');
                if (lbl) lbl.textContent = sortLabels[data.sort] || 'Filter';
                document.querySelectorAll('.inv-sort-btn').forEach(btn => {
                    const isActive = btn.dataset.invSort === data.sort;
                    btn.classList.toggle('text-[#EC1760]', isActive);
                    btn.classList.toggle('text-slate-600', !isActive);
                });

                // Update search input (if not actively focused)
                const si = document.querySelector('[data-search-input]');
                if (si && document.activeElement !== si && si.value !== (data.search || '')) {
                    si.value = data.search || '';
                }

                // Sync URL in address bar
                if (pushState !== false) {
                    history.pushState(INV, '', buildPageUrl(INV));
                }

                showLoading(false);
            })
            .catch(err => {
                if (err.name !== 'AbortError') {
                    showToast('Network error loading inventory.', 'error');
                    showLoading(false);
                }
            });
    }

    // ── Category tabs click (delegated) ───────────────────────────────────────
    document.addEventListener('click', e => {
        const btn = e.target.closest('.inv-cat-btn');
        if (!btn) return;
        e.preventDefault();
        invLoad({ category: btn.dataset.invCat, page: 1 });
    });

    // ── Sort dropdown ─────────────────────────────────────────────────────────
    const button = document.getElementById('sortDropdownButton');
    const menu   = document.getElementById('sortDropdownMenu');

    if (button && menu) {
        button.addEventListener('click', function (event) {
            event.stopPropagation();
            menu.classList.toggle('hidden');
        });
        document.addEventListener('click', function (event) {
            if (!menu.contains(event.target) && !button.contains(event.target)) {
                menu.classList.add('hidden');
            }
        });
    }

    document.addEventListener('click', e => {
        const btn = e.target.closest('.inv-sort-btn');
        if (!btn) return;
        e.preventDefault();
        if (menu) menu.classList.add('hidden');
        invLoad({ sort: btn.dataset.invSort, page: 1 });
    });

    // ── Column sorting (delegated) ───────────────────────────────────────────
    document.addEventListener('click', e => {
        const btn = e.target.closest('[data-col-sort]');
        if (!btn) return;
        e.preventDefault();
        invLoad({ colSort: btn.dataset.colSort, colDir: btn.dataset.colDir, page: 1 });
    });

    // ── Pagination clicks (delegated) ────────────────────────────────────────
    document.addEventListener('click', e => {
        const btn = e.target.closest('[data-ajax-page]');
        if (!btn) return;
        e.preventDefault();
        invLoad({ page: parseInt(btn.dataset.ajaxPage, 10) });
    });

    // ── Server-side search wiring (debounced, AJAX) ──────────────────────────
    const searchInput = document.querySelector('[data-search-input]');
    if (searchInput) {
        searchInput.value = INV.search || '';

        let debounceTimer;
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                invLoad({ search: searchInput.value.trim(), page: 1 });
            }, 400);
        });

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                searchInput.value = '';
                invLoad({ search: '', page: 1 });
            }
        });
    }

    // ── Browser back/forward navigation ──────────────────────────────────────
    window.addEventListener('popstate', e => {
        if (e.state) {
            Object.assign(INV, e.state);
            invLoad({}, false);
        }
    });

    // ── Restock: open modal ──────────────────────────────────────────────────
    window.invOpenRestock = function(target) {
        if (!target) return;
        const isEl = typeof target.getAttribute === 'function';
        const id       = isEl ? target.dataset.id : target.id;
        const maxStock = isEl ? target.dataset.maxStock : target.max_stock;
        const qty      = isEl ? target.dataset.stockQuantity : target.stock_quantity;
        const name     = isEl ? target.dataset.name : target.name;

        const idField = document.getElementById('restock_modal_id');
        const maxStockField = document.getElementById('restock_current_max_stock');
        const currentStockField = document.getElementById('restock_current_stock');
        const nameField = document.getElementById('restock_product_name');
        const displayCurrent = document.getElementById('restock_display_current');
        const displayTotal = document.getElementById('restock_display_total');

        if (idField) idField.value = id || '';
        if (maxStockField) maxStockField.value = maxStock ?? '100';
        if (currentStockField) currentStockField.value = qty ?? '0';
        if (nameField) nameField.textContent = name || '';
        if (displayCurrent) displayCurrent.textContent = qty ?? '0';
        if (displayTotal) displayTotal.textContent = maxStock ?? '100';

        const addedInput = document.getElementById('restock_added_stock');
        if (addedInput) {
            addedInput.value = '';
            const category = (isEl ? (target.dataset.category || '') : (target.category || '')).toLowerCase().trim();
            const cap = (category === 'accessories' || category === 'supplies') ? 100 : 1000;
            addedInput.max = cap;
            addedInput.placeholder = 'Enter amount delivered (max ' + cap + ')';
        }
        const updateTotalField = document.getElementById('restock_update_total_stocks');
        if (updateTotalField) updateTotalField.value = '0';

        const modal = document.getElementById('restockModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                if (addedInput) addedInput.focus();
            }, 50);
        }
    };

    // ── Restock: close modal buttons (X and Cancel) ──────────────────────────
    document.querySelectorAll('[data-close-restock-modal]').forEach(b => {
        b.addEventListener('click', () => {
            const m = document.getElementById('restockModal');
            if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
        });
    });

    // ── Restock: AJAX submission & confirmation dialog ───────────────────────
    const restockForm = document.getElementById('restockModalForm');
    const confirmDialog = document.getElementById('restockConfirmDialog');
    if (restockForm) {
        restockForm.addEventListener('submit', e => {
            const added   = parseInt(document.getElementById('restock_added_stock')?.value || 0, 10);
            const current = parseInt(document.getElementById('restock_current_stock')?.value || 0, 10);
            const max     = parseInt(document.getElementById('restock_current_max_stock')?.value || 0, 10);
            const updateField = document.getElementById('restock_update_total_stocks');
            if (current + added > max && updateField?.value === '0') {
                e.preventDefault();
                if (confirmDialog) {
                    confirmDialog.classList.remove('hidden');
                    confirmDialog.classList.add('flex');
                }
                return;
            }
            e.preventDefault();
            submitRestock();
        });

        document.getElementById('btnRestockImprove')?.addEventListener('click', () => {
            const updateField = document.getElementById('restock_update_total_stocks');
            if (updateField) updateField.value = '1';
            if (confirmDialog) {
                confirmDialog.classList.add('hidden');
                confirmDialog.classList.remove('flex');
            }
            submitRestock();
        });

        document.getElementById('btnRestockOverstock')?.addEventListener('click', () => {
            const updateField = document.getElementById('restock_update_total_stocks');
            if (updateField) updateField.value = '0';
            if (confirmDialog) {
                confirmDialog.classList.add('hidden');
                confirmDialog.classList.remove('flex');
            }
            submitRestock();
        });

        document.getElementById('btnRestockCancel')?.addEventListener('click', () => {
            if (confirmDialog) {
                confirmDialog.classList.add('hidden');
                confirmDialog.classList.remove('flex');
            }
        });
    }

    let _isRestocking = false;
    function submitRestock() {
        if (_isRestocking) return;
        const form = document.getElementById('restockModalForm');
        const modal = document.getElementById('restockModal');
        const submitBtn = form?.querySelector('button[type="submit"]');
        _isRestocking = true;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }

        const data = new FormData(form);
        data.set('ajax', '1');

        fetch(form.action, {
            method: 'POST',
            body: data,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                if (modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
                showToast(res.message || 'Restocked successfully.', 'success');
                invLoad({}, false);
            } else {
                showToast(res.message || 'Restock failed.', 'error');
            }
        })
        .catch(() => showToast('Network error during restock.', 'error'))
        .finally(() => {
            _isRestocking = false;
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        });
    }

    // ── Toast helper ─────────────────────────────────────────────────────────
    if (typeof showToast === 'undefined') {
        window.showToast = function(msg, type) {
            const t = document.createElement('div');
            t.className = 'fixed bottom-6 right-6 z-[200] px-5 py-3 rounded-xl shadow-xl text-white text-sm font-semibold transition-all '
                + (type === 'error' ? 'bg-red-500' : 'bg-emerald-500');
            t.textContent = msg;
            document.body.appendChild(t);
            setTimeout(() => {
                t.style.opacity = '0';
                t.style.transform = 'translateY(10px)';
                setTimeout(() => t.remove(), 300);
            }, 3000);
        };
    }

    // ── Countdown badge helpers ───────────────────────────────────────────────
    const addItemBtn     = document.querySelector('[data-modal-mode="create"]');
    const bulkRestockBtn = document.getElementById('bulkRestockBtn');

    function updateBadge(btn, badgeId, action) {
        if (!btn) return;
        const secs = secsRemaining(action);
        let badge = document.getElementById(badgeId);
        if (secs > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.id = badgeId;
                badge.style.cssText = 'display:inline-flex;align-items:center;gap:2px;background:rgba(255,255,255,0.28);border-radius:999px;padding:1px 6px;font-size:9px;font-weight:700;margin-left:4px;';
                btn.appendChild(badge);
            }
            badge.innerHTML = '<span class="material-symbols-outlined" style="font-size:10px">timer</span>' + fmtCountdown(secs);
            badge.style.opacity = '1';
        } else if (badge) {
            badge.style.opacity = '0';
        }
    }

    // Tick every second
    setInterval(function () {
        updateBadge(addItemBtn,     'addItemGraceBadge',     'add_item');
        updateBadge(bulkRestockBtn, 'bulkRestockGraceBadge', 'bulk_restock');
    }, 1000);
    // Initial render
    updateBadge(addItemBtn,     'addItemGraceBadge',     'add_item');
    updateBadge(bulkRestockBtn, 'bulkRestockGraceBadge', 'bulk_restock');

    // ── Admin Password Modal ──────────────────────────────────────────────────
    const adminPasswordModal = document.getElementById('adminPasswordModal');
    const modalDesc          = document.getElementById('adminPasswordModalDesc');
    const passInput          = document.getElementById('admin_pass_input');
    const confirmBtn         = document.getElementById('confirmAdminPassBtn');

    let pendingAction = null;
    let targetEditId  = null;

    function openPasswordModal(action, description) {
        pendingAction = action;
        if (modalDesc) modalDesc.textContent = description;
        adminPasswordModal.classList.remove('hidden');
        adminPasswordModal.classList.add('flex');
        passInput.value = '';
        passInput.focus();
    }

    function navigateForAction(action) {
        if (action === 'add_item') {
            window.location.href = 'add_inventory_item.php';
        } else if (action === 'edit_item' && targetEditId) {
            window.location.href = 'add_inventory_item.php?id=' + targetEditId;
        } else if (action === 'bulk_restock') {
            window.location.href = 'bulk_restock.php';
        }
    }

    // Add New Item button
    if (addItemBtn) {
        addItemBtn.addEventListener('click', function(e) {
            e.preventDefault();
            targetEditId = null;
            if (secsRemaining('add_item') > 0) { navigateForAction('add_item'); return; }
            openPasswordModal('add_item', 'Enter the Admin Password to add a new inventory item.');
        });
    }

    // Delegated Edit Item buttons (works on initial AND dynamically replaced table rows)
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.staff-edit-item-btn');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();
        targetEditId = btn.dataset.editItemId;
        if (secsRemaining('add_item') > 0) { navigateForAction('edit_item'); return; }
        openPasswordModal('edit_item', 'Enter the Admin Password to edit this item.');
    });

    // Bulk Restock button
    if (bulkRestockBtn) {
        bulkRestockBtn.addEventListener('click', function(e) {
            e.preventDefault();
            targetEditId = null;
            if (secsRemaining('bulk_restock') > 0) { navigateForAction('bulk_restock'); return; }
            openPasswordModal('bulk_restock', 'Enter the Admin Password to access Bulk Restock.');
        });
    }

    if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
            const pass = passInput.value.trim();
            if (!pass) { passInput.focus(); return; }

            confirmBtn.disabled = true;
            confirmBtn.textContent = 'Verifying…';

            const actionParam = (pendingAction === 'edit_item') ? 'add_item' : pendingAction;

            const fd = new FormData();
            fd.append('password', pass);
            fd.append('action',   actionParam);

            fetch('actions/verify_admin_password.php', {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    graceState[actionParam] = { secsLeft: GRACE_SECONDS, loadedAt: Date.now() };
                    const actionToTake = pendingAction;
                    closePasswordModal();
                    navigateForAction(actionToTake);
                } else {
                    alert(data.message || 'Invalid Admin Password. Access Denied.');
                    passInput.value = '';
                    passInput.focus();
                }
            })
            .catch(function(err) {
                console.error('Fetch error:', err);
                alert('An error occurred. Please try again.');
            })
            .finally(function() {
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Verify & Proceed';
            });
        });

        passInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') confirmBtn.click();
        });
    }

    const togglePassBtn  = document.getElementById('toggleAdminPassVisibilityBtn');
    const togglePassIcon = document.getElementById('iconAdminPassToggle');
    if (togglePassBtn && passInput) {
        togglePassBtn.addEventListener('click', function() {
            if (passInput.type === 'password') {
                passInput.type = 'text';
                if (togglePassIcon) togglePassIcon.textContent = 'visibility_off';
            } else {
                passInput.type = 'password';
                if (togglePassIcon) togglePassIcon.textContent = 'visibility';
            }
        });
    }

    window.closePasswordModal = function() {
        adminPasswordModal.classList.add('hidden');
        adminPasswordModal.classList.remove('flex');
        if (passInput) passInput.type = 'password';
        if (togglePassIcon) togglePassIcon.textContent = 'visibility';
        pendingAction = null;
    };
});

// ── Icon action button + stat pill styles ────────────────────────────────────
const _iabStyle = document.createElement('style');
_iabStyle.textContent = `
  .icon-action-btn {
    display:inline-flex;align-items:center;justify-content:center;
    width:28px;height:28px;border-radius:8px;
    border:none;background:transparent;
    cursor:pointer;transition:background .15s,color .15s;
    flex-shrink:0;
  }
  .stat-pill {
    display:inline-flex;align-items:center;
    padding:2px 8px;border-radius:999px;
    font-size:11px;font-weight:600;white-space:nowrap;
  }
`;
document.head.appendChild(_iabStyle);

function closeAllInventoryMenus() {
    document.querySelectorAll('.inventory-kebab-dropdown').forEach(dd => dd.classList.add('hidden'));
}

function toggleInventoryMenu(e, btn) {
    e.stopPropagation();
    const dropdown = btn.nextElementSibling;
    const isHidden = dropdown.classList.contains('hidden');
    closeAllInventoryMenus();
    if (isHidden) {
        dropdown.classList.remove('hidden');
    }
}

document.addEventListener('click', (e) => {
    if (!e.target.closest('.inventory-kebab-dropdown')) {
        closeAllInventoryMenus();
    }
});
</script>

<?php render_footer(); ?>
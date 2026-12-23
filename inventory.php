<?php
require_once 'config/database.php';
require_once 'includes/layout.php';
require_login();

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
    $params[] = $category;
}

if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR color LIKE ? OR size LIKE ? OR LOWER(category) LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = strtolower($like);
}

$sql .= ' ORDER BY LOWER(name) ASC';
$inventory = fetch_all($pdo, $sql, $params);
$openEditId = (int)($_GET['open_edit'] ?? 0);
$restockId = (int)($_GET['restock_id'] ?? $openEditId);
$restockProduct = null;
if ($restockId > 0) {
    $restockProduct = fetch_one($pdo, '
        SELECT id, name, category, color, size, stock_quantity, max_stock, product_id_code, item_code
        FROM products
        WHERE id = ? AND is_archived = 0
    ', [$restockId]);
}

// Fetch all active products for bulk restock modal
$allActiveProducts = fetch_all($pdo, '
    SELECT id, name, category, color, size, stock_quantity, max_stock, product_id_code
    FROM products
    WHERE is_archived = 0
    ORDER BY LOWER(name) ASC
');

if ($sort !== 'all') {
    $inventory = array_values(array_filter($inventory, function ($item) use ($sort) {
        $status = strtolower(stock_status($item));
        $status = str_replace(' ', '_', $status);
        return $status === $sort;
    }));
}

// --- Column Sorting ---
$validColSorts = ['product_id_code', 'name', 'item_code', 'category', 'color', 'size', 'details', 'stock_quantity', 'price', 'status'];
$colSort = trim($_GET['col_sort'] ?? '');
$colDir  = ($_GET['col_dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
if (!in_array($colSort, $validColSorts, true)) {
    $colSort = '';
}

$statusOrder = ['Efficient' => 0, 'Low' => 1, 'Critical' => 2, 'Out of Stock' => 3];

if ($colSort !== '') {
    usort($inventory, function ($a, $b) use ($colSort, $colDir, $statusOrder) {
        if ($colSort === 'status') {
            $sa = stock_status($a);
            $sb = stock_status($b);
            $oa = $statusOrder[$sa] ?? 99;
            $ob = $statusOrder[$sb] ?? 99;
            $cmp = $oa <=> $ob;
        } elseif ($colSort === 'price' || $colSort === 'stock_quantity') {
            $cmp = ((float)($a[$colSort] ?? 0)) <=> ((float)($b[$colSort] ?? 0));
        } else {
            $cmp = strcasecmp((string)($a[$colSort] ?? ''), (string)($b[$colSort] ?? ''));
        }
        return $colDir === 'desc' ? -$cmp : $cmp;
    });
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
$offset = ($currentPage - 1) * $itemsPerPage;
$pagedInventory = array_slice($inventory, $offset, $itemsPerPage);

$skeletonType = 'table';
render_head('Inventory | Betty Threads');
render_sidebar('inventory.php');
?>

<main class="content-shell">
    <?php render_topbar('Search products...', true); ?>

    <div class="p-3 sm:p-4 md:p-6 max-w-[1400px] mx-auto w-full">
        <?php render_flash(); ?>

        <!-- Compact toolbar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <!-- Title + stat pills -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3">
                <h2 class="font-headline text-lg sm:text-xl font-bold text-slate-900 whitespace-nowrap">System Inventory</h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="stat-pill bg-slate-100 text-slate-600"><?= count($inventory) ?> items</span>
                    <span class="stat-pill bg-red-50 text-red-600"><?= $outOfStockCount ?> out of stock</span>
                    <span class="stat-pill bg-red-50 text-red-600"><?= $criticalCount ?> critical</span>
                    <span class="stat-pill bg-primary/8 text-primary"><?= number_format($allStock) ?> units</span>
                </div>
            </div>
            <!-- Action buttons -->
            <div class="flex items-center gap-2 flex-wrap">
                <a href="actions/export_inventory_excel.php"
                   id="btnDownloadExcelTemplate"
                   title="Download current inventory spreadsheet to edit in Excel"
                   class="inline-flex items-center justify-center gap-1.5 border-2 border-emerald-600 text-emerald-600 hover:bg-emerald-600 hover:text-white font-semibold px-2.5 sm:px-3 py-1.5 rounded-lg transition text-[11px] cursor-pointer whitespace-nowrap">
                    <span class="material-symbols-outlined" style="font-size:15px">download</span>
                    <span class="hidden xs:inline">Download</span> Excel
                </a>

                <button type="button"
                   id="btnOpenImportInventoryModal"
                   onclick="openImportInventoryModal()"
                   title="Upload edited Excel/CSV spreadsheet to automatically update inventory"
                   class="inline-flex items-center justify-center gap-1.5 border-2 border-emerald-600 text-emerald-600 hover:bg-emerald-600 hover:text-white font-semibold px-2.5 sm:px-3 py-1.5 rounded-lg transition text-[11px] cursor-pointer whitespace-nowrap">
                    <span class="material-symbols-outlined" style="font-size:15px">upload_file</span>
                    <span class="hidden xs:inline">Import</span> Excel
                </button>

                <?php if (strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? '')) === 'admin'): ?>
                <button type="button"
                   id="btnOpenInventoryReportModal"
                   onclick="openInvReportModal()"
                   class="inline-flex items-center justify-center gap-1.5 border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white font-semibold px-2.5 sm:px-3 py-1.5 rounded-lg transition text-[11px] cursor-pointer whitespace-nowrap">
                    <span class="material-symbols-outlined" style="font-size:15px">summarize</span>
                    Report
                </button>
                <?php endif; ?>

                <a href="print_stickers.php"
                   id="btnPrintStickersModal"
                   class="inline-flex items-center justify-center gap-1.5 border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white font-semibold px-2.5 sm:px-3 py-1.5 rounded-lg transition text-[11px] cursor-pointer whitespace-nowrap">
                    <span class="material-symbols-outlined" style="font-size:15px">qr_code_2</span>
                    Stickers
                </a>

                <a href="add_inventory_item.php"
                   id="btnOpenAddItemModal"
                   class="bg-[#EC1760] hover:bg-[#d61355] inline-flex items-center justify-center gap-1.5 text-white font-semibold px-3 py-1.5 rounded-lg shadow-md shadow-[#EC1760]/20 transition text-[11px] cursor-pointer whitespace-nowrap">
                    <span class="material-symbols-outlined" style="font-size:15px">add_circle</span>
                    Add Item
                </a>
            </div>
        </div>

        <!-- Category tabs + sort -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 mb-3 relative z-30">
            <div id="invCategoryTabs" class="flex items-center gap-1 p-1 bg-slate-100 rounded-xl overflow-x-auto no-scrollbar max-w-full">
                <button type="button" data-inv-cat="all"
                    class="inv-cat-btn px-3 py-1.5 rounded-[9px] font-semibold text-[11px] uppercase tracking-wide transition shrink-0 whitespace-nowrap <?= $category === 'all' ? 'bg-[#EC1760] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">All</button>

                <?php foreach ($categories as $cat): ?>
                    <?php $catSlug = strtolower($cat['name']); ?>
                    <button type="button" data-inv-cat="<?= e($catSlug) ?>"
                        class="inv-cat-btn px-3 py-1.5 rounded-[9px] font-semibold text-[11px] uppercase tracking-wide transition shrink-0 whitespace-nowrap <?= $category === $catSlug ? 'bg-[#EC1760] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
                        <?= e($cat['name']) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="relative inline-block self-end sm:self-auto">
                <button type="button" id="sortDropdownButton"
                    class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg border-2 border-slate-200 bg-white font-semibold text-[11px] uppercase tracking-wide shadow-sm hover:border-[#EC1760] hover:text-[#EC1760] transition group touch-manipulation select-none cursor-pointer"
                    aria-haspopup="true"
                    aria-expanded="false"
                    aria-label="Filter status">
                    <span class="material-symbols-outlined text-slate-400 group-hover:text-[#EC1760] transition pointer-events-none" style="font-size:15px">sort</span>
                    <span id="sortDropdownLabel" class="pointer-events-none"><?php
                        $sortLabels = ['all'=>'Filter','efficient'=>'Efficient','low'=>'Low Stock','critical'=>'Critical','out_of_stock'=>'Out of Stock'];
                        echo e($sortLabels[$sort] ?? 'Filter');
                    ?></span>
                    <span class="material-symbols-outlined text-slate-400 group-hover:text-[#EC1760] transition pointer-events-none" style="font-size:15px">expand_more</span>
                </button>

                <div id="sortDropdownMenu"
                    class="hidden absolute right-0 mt-2 w-[220px] max-w-[calc(100vw-2rem)] rounded-2xl border border-slate-100 bg-white shadow-2xl z-50 overflow-hidden py-2 animate-in fade-in slide-in-from-top-2 duration-200">
                    <div class="flex items-center justify-between px-4 py-2 border-b border-slate-100">
                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Filter by Status</span>
                        <button type="button" data-inv-sort="all" class="text-[10px] font-bold text-[#EC1760] hover:underline cursor-pointer">Reset</button>
                    </div>
                    <div class="py-1">
                        <button type="button" data-inv-sort="all"    class="inv-sort-btn flex items-center justify-between w-full text-left px-4 py-2.5 text-xs font-bold hover:bg-slate-50 transition cursor-pointer <?= $sort === 'all'          ? 'text-[#EC1760] bg-pink-50/50' : 'text-slate-600' ?>"><span>Show All</span><span class="material-symbols-outlined text-xs <?= $sort === 'all' ? 'opacity-100' : 'opacity-0' ?>">check</span></button>
                        <button type="button" data-inv-sort="efficient" class="inv-sort-btn flex items-center justify-between w-full text-left px-4 py-2.5 text-xs font-bold hover:bg-slate-50 transition cursor-pointer <?= $sort === 'efficient'    ? 'text-[#EC1760] bg-pink-50/50' : 'text-slate-600' ?>"><span>Efficient</span><span class="material-symbols-outlined text-xs <?= $sort === 'efficient' ? 'opacity-100' : 'opacity-0' ?>">check</span></button>
                        <button type="button" data-inv-sort="low"    class="inv-sort-btn flex items-center justify-between w-full text-left px-4 py-2.5 text-xs font-bold hover:bg-slate-50 transition cursor-pointer <?= $sort === 'low'          ? 'text-[#EC1760] bg-pink-50/50' : 'text-slate-600' ?>"><span>Low Stock</span><span class="material-symbols-outlined text-xs <?= $sort === 'low' ? 'opacity-100' : 'opacity-0' ?>">check</span></button>
                        <button type="button" data-inv-sort="critical" class="inv-sort-btn flex items-center justify-between w-full text-left px-4 py-2.5 text-xs font-bold hover:bg-slate-50 transition cursor-pointer <?= $sort === 'critical'     ? 'text-[#EC1760] bg-pink-50/50' : 'text-slate-600' ?>"><span>Critical Stock</span><span class="material-symbols-outlined text-xs <?= $sort === 'critical' ? 'opacity-100' : 'opacity-0' ?>">check</span></button>
                        <button type="button" data-inv-sort="out_of_stock" class="inv-sort-btn flex items-center justify-between w-full text-left px-4 py-2.5 text-xs font-bold hover:bg-slate-50 transition cursor-pointer <?= $sort === 'out_of_stock' ? 'text-[#EC1760] bg-pink-50/50' : 'text-slate-600' ?>"><span>Out of Stock</span><span class="material-symbols-outlined text-xs <?= $sort === 'out_of_stock' ? 'opacity-100' : 'opacity-0' ?>">check</span></button>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel table-wrap mb-6 relative">
            <!-- Skeleton Loading Overlay -->
            <div id="invLoadingOverlay" class="hidden absolute inset-0 z-20 flex flex-col justify-start bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs p-6 rounded-2xl pointer-events-none space-y-3">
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
                    <div class="h-14 w-full px-4 flex items-center gap-4 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-xl skeleton-shimmer shrink-0"></div><div class="w-32 h-4 rounded skeleton-shimmer"></div></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-5 rounded-full skeleton-shimmer"></div>
                        <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-12 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="ml-auto w-20 h-8 rounded-xl skeleton-shimmer"></div>
                    </div>
                </div>
            </div>
            <!-- Responsive Table Container with smooth momentum scrolling & responsive height -->
            <div class="overflow-x-auto overflow-y-auto max-h-[calc(100vh-280px)] min-h-[350px] rounded-2xl w-full -webkit-overflow-scrolling-touch">
                <table class="w-full text-left border-collapse min-w-[950px]">
                    <thead id="invThead" class="bg-slate-50 border-b border-slate-200 sticky top-0 z-10 text-slate-500">
                        <tr>
                            <?php
                            function inv_th(string $label, string $key, string $currentColSort, string $currentColDir, string $category, string $sort, string $search, string $extraClass = ''): string {
                                $nextDir     = ($currentColSort === $key && $currentColDir === 'asc') ? 'desc' : 'asc';
                                $active      = $currentColSort === $key;
                                $activeClass = $active ? 'text-[#EC1760]' : 'text-slate-500 hover:text-slate-800';
                                $icon = $active
                                    ? '<span class="material-symbols-outlined" style="font-size:12px;vertical-align:middle">' . ($currentColDir === 'asc' ? 'arrow_upward' : 'arrow_downward') . '</span>'
                                    : '<span class="material-symbols-outlined text-slate-300" style="font-size:12px;vertical-align:middle">unfold_more</span>';
                                return '<th class="px-3 py-3 text-[10px] uppercase font-bold tracking-wider whitespace-nowrap ' . $extraClass . '">'
                                     . '<button type="button" data-col-sort="' . htmlspecialchars($key) . '" data-col-dir="' . htmlspecialchars($nextDir) . '" class="inline-flex items-center gap-0.5 ' . $activeClass . ' transition cursor-pointer bg-transparent border-none p-0">'
                                     . htmlspecialchars($label) . ' ' . $icon
                                     . '</button></th>';
                            }
                            ?>
                            <?= inv_th('Product ID',   'product_id_code',  $colSort, $colDir, $category, $sort, $search, 'px-4') ?>
                            <?= inv_th('Product Name', 'name',             $colSort, $colDir, $category, $sort, $search, 'px-4') ?>
                            <?= inv_th('Item ID',      'item_code',        $colSort, $colDir, $category, $sort, $search) ?>
                            <?= inv_th('Category',     'category',         $colSort, $colDir, $category, $sort, $search) ?>
                            <?php if ($category === 'all'): ?>
                                <?= inv_th('Color',     'color', $colSort, $colDir, $category, $sort, $search) ?>
                                <?= inv_th('Variation', 'color', $colSort, $colDir, $category, $sort, $search) ?>
                            <?php else: ?>
                                <?= inv_th($category === 'accessories' ? 'Variation' : 'Color', 'color', $colSort, $colDir, $category, $sort, $search) ?>
                            <?php endif; ?>
                            <?= inv_th('Size',    'size',           $colSort, $colDir, $category, $sort, $search) ?>
                            <?= inv_th('Details', 'details',        $colSort, $colDir, $category, $sort, $search) ?>
                            <?= inv_th('Stocks',  'stock_quantity', $colSort, $colDir, $category, $sort, $search) ?>
                            <?= inv_th('Price',   'price',          $colSort, $colDir, $category, $sort, $search) ?>
                            <?= inv_th('Status',  'status',         $colSort, $colDir, $category, $sort, $search) ?>
                            <th class="px-4 py-3 text-[10px] uppercase font-bold tracking-wider text-right">Action</th>
                        </tr>
                    </thead>

                    <tbody id="invTableBody" class="divide-y divide-slate-100">
                        <?php foreach ($pagedInventory as $item): ?>
                            <?php $status = stock_status($item); ?>
                            <?php
                                $statusClass = status_badge($status);
                                $rowClass = '';
                                if ($status === 'Critical' || $status === 'Out of Stock') {
                                    $rowClass = 'bg-red-50/50 border-l-2 border-red-500';
                                } elseif ($status === 'Low') {
                                    $rowClass = 'bg-orange-50/50 border-l-2 border-orange-400';
                                }
                            ?>
                            <tr data-search-row class="<?= e($rowClass) ?> hover:bg-slate-100/80 transition cursor-pointer text-xs" onclick="if(!event.target.closest('a, button')) { window.location.href = 'view_inventory_item.php?id=<?= (int)$item['id'] ?>'; }">
                                <td class="px-4 py-2.5 font-mono font-bold text-slate-700"><?= e($item['product_id_code']) ?></td>
                                <td class="px-4 py-2.5 whitespace-nowrap"><div class="flex items-center gap-2.5">
                                    <img src="<?= e(product_image($item['image_url'])) ?>" alt="<?= e($item['name']) ?>" class="w-9 h-9 rounded-lg object-cover border border-slate-200 shrink-0" onerror="this.onerror=null;this.src='assets/images/placeholder.png';">
                                    <div><a href="view_inventory_item.php?id=<?= (int)$item['id'] ?>" class="font-bold text-slate-900 hover:text-primary transition line-clamp-1"><?= e($item['name']) ?></a></div>
                                </div></td>
                                <td class="px-3 py-2.5 font-mono text-slate-600 whitespace-nowrap"><?= e($item['item_code']) ?></td>
                                <td class="px-3 py-2.5 whitespace-nowrap"><span class="status-pill bg-slate-100 text-slate-700 text-[10px] font-bold"><?= e($item['category']) ?></span></td>
                                <?php if ($category === 'all'): ?>
                                    <td class="px-3 py-2.5 font-semibold text-slate-700 whitespace-nowrap"><?= strtolower($item['category']) !== 'accessories' ? e($item['color']) : '—' ?></td>
                                    <td class="px-3 py-2.5 font-semibold text-slate-700 whitespace-nowrap"><?= strtolower($item['category']) === 'accessories' ? e($item['color']) : '—' ?></td>
                                <?php else: ?>
                                    <td class="px-3 py-2.5 font-semibold text-slate-700 whitespace-nowrap"><?= e($item['color']) ?></td>
                                <?php endif; ?>
                                <td class="px-3 py-2.5 font-semibold text-slate-700 whitespace-nowrap"><?= e($item['size']) ?></td>
                                <td class="px-3 py-2.5 max-w-[180px]"><?php $det = trim($item['details'] ?? ''); ?><?php if ($det !== ''): ?><span class="text-[11px] text-slate-500 leading-snug line-clamp-2" title="<?= e($det) ?>"><?= e(mb_strlen($det) > 80 ? mb_substr($det, 0, 80) . '…' : $det) ?></span><?php else: ?><span class="text-[11px] text-slate-300 italic">—</span><?php endif; ?></td>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <?php $max = max(1, (int)($item['max_stock'] ?? 100)); $pct = min(100, ((int)$item['stock_quantity'] / $max) * 100); ?>
                                    <div class="font-bold text-slate-900"><?= (int)$item['stock_quantity'] ?> <span class="text-[10px] text-slate-400 font-normal">/ <?= (int)($item['max_stock'] ?? 100) ?></span></div>
                                    <div class="text-[9px] font-bold mt-0.5 <?= $pct <= 20 ? 'text-red-500' : ($pct <= 50 ? 'text-orange-500' : 'text-emerald-500') ?>"><?= number_format($pct, 1) ?>%</div>
                                </td>
                                <td class="px-3 py-2.5 font-bold text-slate-900 whitespace-nowrap"><?= money($item['price']) ?></td>
                                <td class="px-3 py-2.5 whitespace-nowrap"><span class="status-pill <?= $statusClass ?> text-[10px]"><?= e($status) ?></span></td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                    <div class="relative inline-block text-left">
                                        <button type="button" class="kebab-menu-btn w-8 h-8 rounded-full bg-slate-100 hover:bg-[#EC1760]/10 hover:text-[#EC1760] transition flex items-center justify-center text-slate-600" onclick="toggleInventoryMenu(event, this)">
                                            <span class="material-symbols-outlined text-base">more_vert</span>
                                        </button>
                                        <div class="inventory-kebab-dropdown hidden absolute right-0 mt-1 w-44 bg-white rounded-xl shadow-xl border border-slate-100 z-50 overflow-hidden py-1 text-left">
                                            <a href="view_inventory_item.php?id=<?= (int)$item['id'] ?>" class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"><span class="material-symbols-outlined text-sm text-slate-500">visibility</span>View Item &amp; QR</a>
                                            <a href="add_inventory_item.php?id=<?= (int)$item['id'] ?>" class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-[#EC1760] hover:bg-[#EC1760]/5 transition"><span class="material-symbols-outlined text-sm text-[#EC1760]">edit</span>Edit Details</a>
                                            <button type="button" class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition" data-open-restock="true" data-id="<?= (int)$item['id'] ?>" data-name="<?= e($item['name']) ?>" data-stock-quantity="<?= (int)$item['stock_quantity'] ?>" data-max-stock="<?= (int)($item['max_stock'] ?? 100) ?>" onclick="closeAllInventoryMenus(); invOpenRestock(this)"><span class="material-symbols-outlined text-sm text-emerald-600">add_circle</span>Restock Quantity</button>
                                            <button type="button" class="archive-btn w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 transition border-t border-slate-50" data-id="<?= (int)$item['id'] ?>" data-stock-quantity="<?= (int)$item['stock_quantity'] ?>" onclick="closeAllInventoryMenus(); invArchive(this)"><span class="material-symbols-outlined text-sm text-red-500">archive</span>Archive Item</button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($inventory)): ?>
                            <tr><td colspan="<?= $category === 'all' ? 12 : 11 ?>" class="px-7 py-10 text-center text-secondary font-medium">No inventory items found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- PAGINATION (Initial PHP render + AJAX-driven) -->
        <div id="invPagination">
            <?php if ($totalPages > 1): ?>
                <div class="flex items-center justify-center bg-white px-3 sm:px-6 py-3 sm:py-5 rounded-2xl sm:rounded-[2rem] border border-surface-container-high shadow-sm overflow-x-auto max-w-full">
                    <div class="flex items-center gap-1.5 sm:gap-2">
                        <?php if ($currentPage > 1): ?>
                            <button data-ajax-page="<?= $currentPage - 1 ?>" class="w-8 h-8 sm:w-10 sm:h-10 flex items-center justify-center rounded-lg sm:rounded-xl border-2 border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5 transition cursor-pointer shrink-0"><span class="material-symbols-outlined text-lg sm:text-xl">chevron_left</span></button>
                        <?php endif; ?>
                        <?php
                            $startPage = max(1, $currentPage - 2);
                            $endPage   = min($totalPages, $currentPage + 2);
                            for ($i = $startPage; $i <= $endPage; $i++):
                                $active = $i === $currentPage ? 'bg-[#EC1760] text-white border-[#EC1760] shadow-md shadow-[#EC1760]/20' : 'border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5 text-slate-700';
                        ?>
                            <button data-ajax-page="<?= $i ?>" class="w-8 h-8 sm:w-10 sm:h-10 flex items-center justify-center rounded-lg sm:rounded-xl border-2 <?= $active ?> font-bold text-xs sm:text-sm transition cursor-pointer shrink-0"><?= $i ?></button>
                        <?php endfor; ?>
                        <?php if ($currentPage < $totalPages): ?>
                            <button data-ajax-page="<?= $currentPage + 1 ?>" class="w-8 h-8 sm:w-10 sm:h-10 flex items-center justify-center rounded-lg sm:rounded-xl border-2 border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5 transition cursor-pointer shrink-0"><span class="material-symbols-outlined text-lg sm:text-xl">chevron_right</span></button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php
render_product_modal(null, $categories);
?>

<!-- ── PRINT STICKERS MODAL ────────────────────────────────────────────────── -->
<div id="printStickersModal" class="modal-shell fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/60 p-2 sm:p-4 backdrop-blur-xs">
    <div class="w-full max-w-6xl bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col h-[94vh] max-h-[94vh] border border-slate-200">
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-white shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#EC1760]/10 text-[#EC1760] flex items-center justify-center">
                    <span class="material-symbols-outlined text-lg">qr_code_2</span>
                </div>
                <div>
                    <h3 class="font-headline text-lg font-bold text-slate-900">Print QR Code Stickers</h3>
                    <p class="text-slate-400 text-xs">Configure stickers, select items, and print instantly</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="btnStickersModalPrint" onclick="printStickersIframe()"
                        class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-4 py-2 rounded-xl shadow-md shadow-[#EC1760]/20 hover:scale-[1.02] active:scale-95 transition-transform flex items-center gap-1.5 text-xs">
                    <span class="material-symbols-outlined text-sm">print</span>
                    Print Stickers
                </button>
                <button type="button" onclick="closeStickersModal()"
                        class="w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition">
                    <span class="material-symbols-outlined text-lg">close</span>
                </button>
            </div>
        </div>
        <!-- Modal Iframe Body -->
        <div class="flex-1 relative bg-slate-50 overflow-hidden">
            <div id="stickersLoadingIndicator" class="absolute inset-0 flex items-center justify-center bg-white/70 z-10">
                <div class="flex items-center gap-2 text-[#EC1760] font-semibold text-sm">
                    <svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg>
                    Loading print interface…
                </div>
            </div>
            <iframe id="stickersIframe" class="w-full h-full border-none" src="about:blank"></iframe>
        </div>
    </div>
</div>

<!-- Searchable Dropdown Styles for Bulk Restock Modal -->
<style>
#bulkRestockModal .product-dropdown-wrap {
    position: relative;
}
#bulkRestockModal .product-search-input {
    width: 100%;
    padding: 0.6rem 2.5rem 0.6rem 0.9rem;
    border: 1.5px solid #e2e8f0;
    border-radius: 0.75rem;
    font-size: 0.875rem;
    font-weight: 500;
    color: #1e293b;
    background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 0.75rem center;
    background-size: 16px;
    cursor: pointer;
    transition: border-color 0.15s, box-shadow 0.15s;
    outline: none;
    appearance: none;
}
#bulkRestockModal .product-search-input:focus {
    border-color: #EC1760;
    box-shadow: 0 0 0 3px rgba(236, 23, 96, 0.10);
}
#bulkRestockModal .product-search-input.has-value {
    background-image: none;
    padding-right: 2.5rem;
}
#bulkRestockModal .product-dropdown-list {
    display: none;
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    z-index: 200;
    background: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 0.875rem;
    box-shadow: 0 8px 30px rgba(0,0,0,0.12);
    max-height: 240px;
    overflow-y: auto;
    overflow-x: hidden;
}
#bulkRestockModal .product-dropdown-list.open {
    display: block;
}
#bulkRestockModal .product-dropdown-search {
    position: sticky;
    top: 0;
    background: #fff;
    padding: 0.55rem 0.75rem;
    border-bottom: 1px solid #f1f5f9;
    z-index: 1;
}
#bulkRestockModal .product-dropdown-search input {
    width: 100%;
    padding: 0.45rem 0.75rem 0.45rem 2rem;
    border: 1.5px solid #e2e8f0;
    border-radius: 0.6rem;
    font-size: 0.8rem;
    font-weight: 500;
    color: #1e293b;
    outline: none;
    transition: border-color 0.15s, box-shadow 0.15s;
    background: #f8fafc url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='8'/%3E%3Cline x1='21' y1='21' x2='16.65' y2='16.65'/%3E%3C/svg%3E") no-repeat 0.55rem center;
    background-size: 14px;
}
#bulkRestockModal .product-dropdown-search input:focus {
    border-color: #EC1760;
    box-shadow: 0 0 0 3px rgba(236, 23, 96, 0.10);
    background-color: #fff;
}
#bulkRestockModal .product-dropdown-item {
    padding: 0.6rem 0.9rem;
    font-size: 0.82rem;
    font-weight: 500;
    color: #334155;
    cursor: pointer;
    transition: background 0.1s, color 0.1s;
    border-radius: 0;
    line-height: 1.4;
}
#bulkRestockModal .product-dropdown-item:hover,
#bulkRestockModal .product-dropdown-item.highlighted {
    background: #fdf0f5;
    color: #EC1760;
}
#bulkRestockModal .product-dropdown-item.selected {
    background: #EC1760;
    color: #fff;
    font-weight: 700;
}
#bulkRestockModal .product-dropdown-item.no-results {
    color: #94a3b8;
    font-style: italic;
    cursor: default;
    pointer-events: none;
}
#bulkRestockModal .product-dropdown-item .item-sub {
    font-size: 0.73rem;
    opacity: 0.7;
    margin-top: 1px;
}
</style>

<!-- ── BULK RESTOCK MODAL ──────────────────────────────────────────────────── -->
<div id="bulkRestockModal" class="modal-shell fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/60 p-2 sm:p-4 backdrop-blur-xs">
    <div class="w-full max-w-4xl bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col h-[90vh] max-h-[90vh] border border-slate-200">
        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-white shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#EC1760]/10 text-[#EC1760] flex items-center justify-center">
                    <span class="material-symbols-outlined text-lg">local_shipping</span>
                </div>
                <div>
                    <h3 class="font-headline text-lg font-bold text-slate-900">Bulk Restock</h3>
                    <p class="text-slate-400 text-xs">Add delivered items and update stocks all at once without reload</p>
                </div>
            </div>
            <button type="button" onclick="closeBulkRestockModal()"
                    class="w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>

        <!-- Scrollable rows container -->
        <div class="flex-1 overflow-y-auto p-6 space-y-4 bg-slate-50/50">
            <div id="modal-bulk-rows-container" class="flex flex-col gap-4">
                <!-- Dynamically populated rows -->
            </div>

            <button type="button" id="modalAddBulkRow"
                class="flex items-center gap-2 text-sm font-bold text-[#EC1760] hover:bg-[#EC1760] hover:text-white transition px-4 py-3 rounded-2xl border-2 border-[#EC1760] w-full justify-center shadow-xs">
                <span class="material-symbols-outlined text-base">add_circle</span>
                Add Another Product
            </button>
        </div>

        <!-- Footer / Actions Bar -->
        <div class="px-6 py-4 border-t border-slate-200 bg-white flex items-center justify-between shrink-0">
            <p class="text-slate-500 text-xs font-medium"><span id="modalBulkRowCount" class="font-bold text-[#EC1760]">0</span> product(s) queued for restock</p>
            <div class="flex items-center gap-2">
                <button type="button" onclick="closeBulkRestockModal()"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold text-xs hover:bg-slate-50 transition">
                    Cancel
                </button>
                <button type="button" id="modalSubmitBulkRestock"
                    class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-2.5 px-6 rounded-xl shadow-md shadow-[#EC1760]/20 hover:scale-[1.02] active:scale-95 transition-transform flex items-center gap-1.5 text-xs disabled:opacity-40 disabled:cursor-not-allowed disabled:scale-100"
                    disabled>
                    <span class="material-symbols-outlined text-base">inventory</span>
                    Confirm All Restocks
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Bulk Restock Confirm Dialog -->
<div id="modalBulkConfirmDialog" class="modal-shell fixed inset-0 z-[110] hidden items-center justify-center bg-slate-900/60 p-4">
    <div class="w-full max-w-sm bg-white rounded-2xl shadow-2xl p-6 text-center animate-in zoom-in-95 duration-150">
        <span class="material-symbols-outlined text-5xl text-orange-500 mb-3 block">inventory</span>
        <h4 class="text-xl font-bold mb-2">Confirm Bulk Restock?</h4>
        <p class="text-secondary text-sm mb-1" id="modalBulkConfirmSummary"></p>
        <p class="text-secondary text-xs mb-6">Items with unresolved overstock notices will default to <strong>Just Overstock</strong>.</p>
        <div class="flex gap-3">
            <button type="button" id="modalBulkConfirmCancel" class="flex-1 py-2.5 rounded-xl border-2 border-[#EC1760] font-bold text-[#EC1760] hover:bg-[#EC1760] hover:text-white transition text-xs">Cancel</button>
            <button type="button" id="modalBulkConfirmProceed" class="flex-1 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-2.5 rounded-xl shadow-md shadow-[#EC1760]/20 transition text-xs">Proceed</button>
        </div>
    </div>
</div>

<!-- ── INVENTORY REPORT MODAL (ADMIN ONLY) ─────────────────────────────────── -->
<?php if (strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? '')) === 'admin'): ?>
<div id="inventoryReportModal" onclick="if(event.target === this) closeInvReportModal()" class="modal-shell fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/60 p-3 sm:p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="invReportModalTitle">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-200 animate-in zoom-in-95 duration-150">
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-white">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#EC1760]/10 text-[#EC1760] flex items-center justify-center">
                    <span class="material-symbols-outlined text-lg">assessment</span>
                </div>
                <div>
                    <h3 class="font-headline text-base font-bold text-slate-900">Generate Inventory Report</h3>
                    <p class="text-slate-400 text-xs">Select report type and options to view printable report</p>
                </div>
            </div>
            <button type="button" onclick="closeInvReportModal()"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>

        <!-- Modal Body -->
        <div class="p-6 space-y-4">
            <!-- Report Type Selection -->
            <div>
                <label class="form-label text-xs font-bold text-slate-700 block mb-2">Report Type</label>
                <div class="space-y-2">
                    <label class="flex items-start gap-3 p-3.5 border-2 rounded-2xl cursor-pointer transition report-type-card border-[#EC1760] bg-[#EC1760]/5" id="labelReportStockSummary">
                        <input type="radio" name="inv_report_type" value="stock_summary" checked class="mt-0.5 text-[#EC1760] focus:ring-[#EC1760] focus:ring-1" onchange="handleInvReportTypeChange()">
                        <div>
                            <div class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-sm text-[#EC1760]">inventory_2</span>
                                Stock Summary Report
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">All current inventory items, categories, sizes, colors, available quantities, and stock status summary.</p>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3.5 border-2 border-slate-200 rounded-2xl cursor-pointer transition report-type-card hover:border-slate-300" id="labelReportDailyRestock">
                        <input type="radio" name="inv_report_type" value="daily_restock" class="mt-0.5 text-[#EC1760] focus:ring-[#EC1760] focus:ring-1" onchange="handleInvReportTypeChange()">
                        <div>
                            <div class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-sm text-[#EC1760]">event_repeat</span>
                                Daily Inventory / Restocking Report
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">Historical restocking log for a specific date: product details, previous stock, qty added, updated stock, and recorded by.</p>
                        </div>
                    </label>
                </div>
            </div>



            <!-- Date Picker (shown only when Daily Restocking is selected) -->
            <div id="invReportDateWrap" class="hidden">
                <label for="invReportDateInput" class="form-label text-xs font-bold text-slate-700 block mb-1.5">Select Restock Date</label>
                <div class="relative">
                    <input type="date" id="invReportDateInput"
                           value="<?= date('Y-m-d') ?>"
                           max="<?= date('Y-m-d') ?>"
                           class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-medium text-slate-800 focus:outline-none focus:border-[#EC1760] focus:ring-2 focus:ring-[#EC1760]/20 transition">
                </div>
                <p class="text-[10px] text-slate-400 mt-1">Retrieves historical replenishment records for this date.</p>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-end gap-2">
            <button type="button" onclick="closeInvReportModal()"
                    class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold text-xs hover:bg-slate-100 transition">
                Cancel
            </button>
            <button type="button" onclick="generateInventoryReport()"
                    class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-2 px-5 rounded-xl shadow-md shadow-[#EC1760]/20 hover:scale-[1.02] active:scale-95 transition-transform flex items-center gap-1.5 text-xs">
                <span class="material-symbols-outlined text-base">visibility</span>
                Generate &amp; Preview
            </button>
        </div>
    </div>
</div>

<!-- ── IMPORT INVENTORY EXCEL/CSV MODAL ─────────────────────────────────────── -->
<div id="importInventoryModal" onclick="if(event.target === this) closeImportInventoryModal()" class="modal-shell fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/60 p-3 sm:p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="importInvModalTitle">
    <div class="w-full max-w-lg bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-200 animate-in zoom-in-95 duration-150">
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-white">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">upload_file</span>
                </div>
                <div>
                    <h3 id="importInvModalTitle" class="font-headline text-base font-bold text-slate-900">Import Inventory from Excel / CSV</h3>
                    <p class="text-slate-400 text-xs">Upload your edited spreadsheet to automatically apply changes</p>
                </div>
            </div>
            <button type="button" onclick="closeImportInventoryModal()"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>

        <!-- Modal Body -->
        <form id="importInventoryForm" action="actions/import_inventory_excel.php" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            <input type="hidden" name="ajax" value="1">

            <!-- Step instruction cards -->
            <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-xs text-slate-600 space-y-2">
                <div class="flex items-start gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-emerald-600 text-white font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">1</span>
                    <div>
                        <p class="font-semibold text-slate-800">Need the latest template with your products?</p>
                        <p class="text-slate-500 mt-0.5">Click <a href="actions/export_inventory_excel.php" class="text-emerald-600 font-bold hover:underline inline-flex items-center gap-0.5"><span class="material-symbols-outlined text-[13px]">download</span> Download Excel</a> to download your current inventory with all IDs and columns.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 pt-1 border-t border-slate-200/60">
                    <span class="w-5 h-5 rounded-full bg-emerald-600 text-white font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">2</span>
                    <div>
                        <p class="font-semibold text-slate-800">Edit columns in Microsoft Excel</p>
                        <p class="text-slate-500 mt-0.5">You can modify Stocks, Prices, Cost, Product Names, Colors, Sizes, or add new rows. Save the file as <strong>.xls, .xlsx, or .csv</strong>.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 pt-1 border-t border-slate-200/60">
                    <span class="w-5 h-5 rounded-full bg-emerald-600 text-white font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">3</span>
                    <div>
                        <p class="font-semibold text-slate-800">Upload and sync</p>
                        <p class="text-slate-500 mt-0.5">The system matches existing items by ID or Product Code and automatically updates all your edited values in the database.</p>
                    </div>
                </div>
            </div>

            <!-- Drag & Drop / File Input Zone -->
            <div>
                <label class="form-label text-xs font-bold text-slate-700 block mb-1.5">Choose Edited Excel/CSV File</label>
                <div id="importDropZone" class="border-2 border-dashed border-slate-300 hover:border-emerald-500 bg-slate-50/50 hover:bg-emerald-50/20 rounded-2xl p-6 text-center transition cursor-pointer flex flex-col items-center justify-center gap-2">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                        <span class="material-symbols-outlined text-2xl">table_view</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-800" id="importFileNameDisplay">Click to browse or drag and drop your file here</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Supports: .xls (Excel 97-2003 / XML), .xlsx, .csv (Max 15MB)</p>
                    </div>
                    <input type="file" id="importExcelFileInput" name="excel_file" accept=".xls,.xlsx,.csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv,text/plain" class="hidden" required>
                </div>
            </div>

            <!-- Upload progress / status message -->
            <div id="importStatusBox" class="hidden rounded-xl p-3 text-xs font-semibold"></div>

            <!-- Modal Footer Buttons -->
            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="closeImportInventoryModal()"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold text-xs hover:bg-slate-100 transition">
                    Cancel
                </button>
                <button type="submit" id="btnSubmitImportExcel"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-6 rounded-xl shadow-md shadow-emerald-600/20 hover:scale-[1.02] active:scale-95 transition-transform flex items-center gap-1.5 text-xs disabled:opacity-50 disabled:cursor-not-allowed">
                    <span class="material-symbols-outlined text-base">sync</span>
                    <span>Upload &amp; Update Inventory</span>
                </button>
            </div>
        </form>
    </div>
</div>


<script>
window.openInvReportModal = function () {
    const modal = document.getElementById('inventoryReportModal');
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex', 'show');
        document.body.style.overflow = 'hidden';
    }
};

window.closeInvReportModal = function () {
    const modal = document.getElementById('inventoryReportModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex', 'show');
        document.body.style.overflow = '';
    }
};

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('inventoryReportModal');
        if (modal && !modal.classList.contains('hidden')) {
            closeInvReportModal();
        }
    }
});

window.handleInvReportTypeChange = function () {
    const selected = document.querySelector('input[name="inv_report_type"]:checked')?.value;
    const dateWrap = document.getElementById('invReportDateWrap');
    const labelStock = document.getElementById('labelReportStockSummary');
    const labelDaily = document.getElementById('labelReportDailyRestock');

    if (selected === 'daily_restock') {
        if (dateWrap) dateWrap.classList.remove('hidden');
        if (labelDaily) {
            labelDaily.classList.add('border-[#EC1760]', 'bg-[#EC1760]/5');
            labelDaily.classList.remove('border-slate-200');
        }
        if (labelStock) {
            labelStock.classList.remove('border-[#EC1760]', 'bg-[#EC1760]/5');
            labelStock.classList.add('border-slate-200');
        }
    } else {
        if (dateWrap) dateWrap.classList.add('hidden');
        if (labelStock) {
            labelStock.classList.add('border-[#EC1760]', 'bg-[#EC1760]/5');
            labelStock.classList.remove('border-slate-200');
        }
        if (labelDaily) {
            labelDaily.classList.remove('border-[#EC1760]', 'bg-[#EC1760]/5');
            labelDaily.classList.add('border-slate-200');
        }
    }
};

window.generateInventoryReport = function () {
    const selected = document.querySelector('input[name="inv_report_type"]:checked')?.value || 'stock_summary';
    let url = 'inventory_report.php?type=' + encodeURIComponent(selected);

    if (selected === 'daily_restock') {
        const dateVal = document.getElementById('invReportDateInput')?.value || '';
        if (dateVal) {
            url += '&date=' + encodeURIComponent(dateVal);
        }
    }

    closeInvReportModal();
    window.open(url, '_blank');
};
</script>
<?php endif; ?>

<!-- Hidden product data for modal bulk restock JS -->
<script id="modal-bulk-product-data" type="application/json">
<?= json_encode(array_values($allActiveProducts)) ?>
</script>

<!-- Template for Modal Bulk Restock Row -->
<template id="modalBulkRowTemplate">
    <div class="restock-row bg-white border border-slate-200 rounded-2xl p-5 relative shadow-xs">
        <button type="button" class="remove-row absolute top-3 right-3 w-7 h-7 rounded-full bg-slate-100 hover:bg-red-50 hover:text-red-500 flex items-center justify-center transition">
            <span class="material-symbols-outlined text-sm">close</span>
        </button>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
            <div>
                <label class="form-label text-xs font-bold text-slate-700 block mb-1">Product</label>
                <div class="product-dropdown-wrap relative">
                    <input type="text" class="product-search-input" placeholder="— Search or select a product —" readonly autocomplete="off">
                    <div class="product-dropdown-list">
                        <div class="product-dropdown-search">
                            <input type="text" class="product-filter-input" placeholder="Search by name, color, size, category..." autocomplete="off">
                        </div>
                        <div class="product-items-list"></div>
                    </div>
                </div>
                <select class="product-select hidden" required aria-hidden="true"></select>
            </div>
            <div>
                <label class="form-label text-xs font-bold text-slate-700 block mb-1">Quantity to Add</label>
                <input type="number" class="form-input qty-input w-full border border-slate-200 rounded-xl px-3 py-2 text-sm font-semibold focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] outline-none" min="1" max="1000" step="1" placeholder="e.g. 50" required>
            </div>
        </div>

        <div class="stock-info hidden bg-slate-50 border border-slate-100 rounded-xl px-4 py-3">
            <div class="flex flex-wrap gap-4 text-xs font-medium text-slate-600">
                <span>Current: <strong class="current-display text-slate-900">—</strong></span>
                <span>Total Stocks: <strong class="total-display text-slate-900">—</strong></span>
                <span>After Restock: <strong class="after-display text-emerald-600 font-bold">—</strong></span>
            </div>
            <div class="exceed-warning hidden mt-3 p-3 bg-orange-50 border border-orange-200 rounded-xl">
                <p class="text-orange-700 text-xs font-semibold mb-2">
                    <span class="material-symbols-outlined text-base align-middle">warning</span>
                    New quantity exceeds Total Stocks capacity.
                </p>
                <div class="flex gap-2">
                    <button type="button" class="choice-btn improve-btn flex-1 text-xs font-bold py-1.5 px-3 rounded-lg bg-[#EC1760] hover:bg-[#d61355] text-white transition">
                        Improve Total Stocks
                    </button>
                    <button type="button" class="choice-btn overstock-btn flex-1 text-xs font-bold py-1.5 px-3 rounded-lg bg-white border border-orange-300 text-orange-700 hover:bg-orange-50 transition">
                        Just Overstock for Now
                    </button>
                </div>
                <p class="choice-status text-[10px] font-bold mt-2 text-center hidden"></p>
            </div>
        </div>

        <input type="hidden" class="hidden-id" value="">
        <input type="hidden" class="hidden-qty" value="">
        <input type="hidden" class="hidden-update-total" value="0">
    </div>
</template>

    </div>
</main>

<script>
// ── Inventory AJAX Controller ─────────────────────────────────────────────────
(function () {
    // State (initialised from PHP)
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
        // Always send category + sort (even 'all' defaults so PHP gets them)
        url.searchParams.set('category', params.category || 'all');
        url.searchParams.set('sort',     params.sort     || 'all');
        // Search: only send when non-empty ('search' key → PHP 'q' param)
        if (params.search) url.searchParams.set('q', params.search);
        // Column sort: only send when a sort column is active ('colSort' → 'col_sort', 'colDir' → 'col_dir')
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
        const ov = document.getElementById('invLoadingOverlay');
        if (!on) {
            // Hide immediately so data appears instantly
            if (ov) ov.classList.add('hidden');
            INV.loading = false;
        } else {
            // Only show overlay after 150ms — prevents flicker on fast/aborted requests
            _loadingTimer = setTimeout(() => {
                if (ov) ov.classList.remove('hidden');
                INV.loading = true;
            }, 150);
        }
    }

    window.invLoad = invLoad;

    let _invAbortCtrl = null;

    function invLoad(extraParams, pushState) {
        // Abort any in-flight request so stale results don't overwrite new ones
        if (_invAbortCtrl) { _invAbortCtrl.abort(); }
        _invAbortCtrl = new AbortController();
        const signal = _invAbortCtrl.signal;
        const params = Object.assign({}, INV, extraParams);
        Object.assign(INV, extraParams);
        showLoading(true);

        fetch(buildUrl(params), { signal })
            .then(r => r.json())
            .then(data => {
                if (!data.success) { showToast(data.message || 'Failed to load inventory.', 'error'); showLoading(false); return; }

                // Update table
                const tbody = document.getElementById('invTableBody');
                const thead = document.getElementById('invThead');
                if (tbody) tbody.innerHTML = data.rows;
                if (thead) thead.innerHTML = `<tr>${data.thead}</tr>`;

                // Update pagination
                const pg = document.getElementById('invPagination');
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

                // Update sort dropdown label & active item
                const lbl = document.getElementById('sortDropdownLabel');
                if (lbl) lbl.textContent = sortLabels[data.sort] || 'Filter';
                document.querySelectorAll('.inv-sort-btn').forEach(btn => {
                    const isActive = btn.dataset.invSort === data.sort;
                    btn.classList.toggle('text-[#EC1760]', isActive);
                    btn.classList.toggle('bg-pink-50/50', isActive);
                    btn.classList.toggle('text-slate-600', !isActive);
                    const checkIcon = btn.querySelector('.material-symbols-outlined');
                    if (checkIcon) {
                        checkIcon.classList.toggle('opacity-100', isActive);
                        checkIcon.classList.toggle('opacity-0', !isActive);
                    }
                });

                // Update search input (only if not focused – don't interrupt active typing)
                const si = document.querySelector('[data-search-input]');
                if (si && document.activeElement !== si && si.value !== (data.search || '')) si.value = data.search || '';

                // Sync URL bar & persist state for back-navigation
                if (pushState !== false) {
                    history.pushState(INV, '', buildPageUrl(INV));
                }
                // Always save latest state so returning from action pages restores correctly
                try { sessionStorage.setItem('inv_saved_state', JSON.stringify(INV)); } catch(e) {}

                showLoading(false);
            })
            .catch(err => { if (err.name !== 'AbortError') { showToast('Network error loading inventory.', 'error'); showLoading(false); } });
    }

    // ── Category tabs ────────────────────────────────────────────────────────
    document.addEventListener('click', e => {
        const btn = e.target.closest('.inv-cat-btn');
        if (!btn) return;
        invLoad({ category: btn.dataset.invCat, page: 1 });
    });

    // ── Sort dropdown ────────────────────────────────────────────────────────
    const sortBtn  = document.getElementById('sortDropdownButton');
    const sortMenu = document.getElementById('sortDropdownMenu');
    
    function positionSortMenu() {
        if (!sortBtn || !sortMenu || sortMenu.classList.contains('hidden')) return;

        const isMobile = window.innerWidth < 640;
        if (isMobile) {
            // Position fixed relative to viewport for perfect mobile responsiveness
            const rect = sortBtn.getBoundingClientRect();
            const menuWidth = Math.min(260, window.innerWidth - 32);
            sortMenu.style.width = menuWidth + 'px';
            sortMenu.style.maxWidth = 'calc(100vw - 32px)';
            sortMenu.style.position = 'fixed';
            sortMenu.style.zIndex = '9999';

            // Top: below button, but flip above if no room
            const spaceBelow = window.innerHeight - rect.bottom;
            const menuHeight = sortMenu.offsetHeight || 250;
            if (spaceBelow < menuHeight && rect.top > menuHeight) {
                sortMenu.style.top = Math.max(10, rect.top - menuHeight - 8) + 'px';
                sortMenu.style.bottom = 'auto';
            } else {
                sortMenu.style.top = (rect.bottom + 8) + 'px';
                sortMenu.style.bottom = 'auto';
            }

            // Right/Left alignment: align to button's right, clamped inside screen padding
            let rightPos = window.innerWidth - rect.right;
            if (rightPos < 16) rightPos = 16;
            if (window.innerWidth - rightPos - menuWidth < 16) {
                // If it goes past left edge, clamp left
                sortMenu.style.right = 'auto';
                sortMenu.style.left = '16px';
            } else {
                sortMenu.style.left = 'auto';
                sortMenu.style.right = rightPos + 'px';
            }
        } else {
            // Standard desktop/tablet relative placement
            sortMenu.style.position = 'absolute';
            sortMenu.style.top = '';
            sortMenu.style.bottom = '';
            sortMenu.style.left = '';
            sortMenu.style.right = '0';
            sortMenu.style.width = '220px';
            sortMenu.style.maxWidth = '';
            sortMenu.style.zIndex = '50';
        }
    }

    function toggleSortMenu(forceState) {
        if (!sortBtn || !sortMenu) return;
        const willOpen = typeof forceState === 'boolean' ? forceState : sortMenu.classList.contains('hidden');
        if (willOpen) {
            sortMenu.classList.remove('hidden');
            sortBtn.setAttribute('aria-expanded', 'true');
            positionSortMenu();
        } else {
            sortMenu.classList.add('hidden');
            sortBtn.setAttribute('aria-expanded', 'false');
        }
    }

    window.addEventListener('resize', () => {
        if (sortMenu && !sortMenu.classList.contains('hidden')) {
            positionSortMenu();
        }
    });

    window.addEventListener('scroll', () => {
        if (sortMenu && !sortMenu.classList.contains('hidden') && window.innerWidth < 640) {
            positionSortMenu();
        }
    }, { passive: true });

    if (sortBtn && sortMenu) {
        sortBtn.addEventListener('click', e => {
            e.stopPropagation();
            toggleSortMenu();
        });

        // Close when clicking or tapping outside
        ['click', 'touchstart'].forEach(evt => {
            document.addEventListener(evt, e => {
                if (!sortMenu.contains(e.target) && !sortBtn.contains(e.target)) {
                    toggleSortMenu(false);
                }
            }, { passive: true });
        });

        // Close on Escape key
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && !sortMenu.classList.contains('hidden')) {
                toggleSortMenu(false);
            }
        });
    }

    document.addEventListener('click', e => {
        const btn = e.target.closest('.inv-sort-btn');
        if (!btn) return;
        if (sortMenu) toggleSortMenu(false);
        invLoad({ sort: btn.dataset.invSort, page: 1 });
    });

    // ── Column sort (delegated – works on AJAX-replaced thead) ──────────────
    document.addEventListener('click', e => {
        const btn = e.target.closest('[data-col-sort]');
        if (!btn) return;
        invLoad({ colSort: btn.dataset.colSort, colDir: btn.dataset.colDir, page: 1 });
    });

    // ── Pagination (delegated) ───────────────────────────────────────────────
    document.addEventListener('click', e => {
        const btn = e.target.closest('[data-ajax-page]');
        if (!btn) return;
        invLoad({ page: parseInt(btn.dataset.ajaxPage, 10) });
    });

    // ── Search (debounced) ───────────────────────────────────────────────────
    const searchInput = document.querySelector('[data-search-input]');
    if (searchInput) {
        searchInput.value = INV.search;
        let debounce;
        searchInput.addEventListener('input', () => {
            clearTimeout(debounce);
            debounce = setTimeout(() => invLoad({ search: searchInput.value.trim(), page: 1 }), 500);
        });
        searchInput.addEventListener('keydown', e => {
            if (e.key === 'Escape') { searchInput.value = ''; invLoad({ search: '', page: 1 }); }
        });
    }

    // ── Browser back/forward ────────────────────────────────────────────────
    window.addEventListener('popstate', e => {
        if (e.state) { Object.assign(INV, e.state); invLoad({}, false); }
    });

    // ── Archive (AJAX, delegated) ────────────────────────────────────────────
    window.invArchive = function(btn) {
        const qty = parseInt(btn.dataset.stockQuantity || '0', 10);
        const id  = btn.dataset.id;
        if (qty !== 0) { showToast('Only zero stock products can be archived.', 'error'); return; }
        if (!confirm('Archive this item?')) return;
        fetch('actions/archive_product.php?id=' + id + '&ajax=1', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(data => {
                if (data.success) { showToast(data.message || 'Archived.', 'success'); invLoad({}); }
                else showToast(data.message || 'Failed to archive.', 'error');
            })
            .catch(() => showToast('Network error.', 'error'));
    };

    // ── Restock: open modal (works on initial AND AJAX-rendered rows, or product object) ────────
    window.invOpenRestock = function(target) {
        if (!target) return;
        const isEl = typeof target.getAttribute === 'function';
        const id       = isEl ? target.dataset.id : target.id;
        const maxStock = isEl ? target.dataset.maxStock : target.max_stock;
        const qty      = isEl ? target.dataset.stockQuantity : target.stock_quantity;
        const name     = isEl ? target.dataset.name : target.name;

        document.getElementById('restock_modal_id').value          = id || '';
        document.getElementById('restock_current_max_stock').value = maxStock ?? '100';
        document.getElementById('restock_current_stock').value     = qty ?? '0';
        document.getElementById('restock_product_name').textContent = name || '';
        document.getElementById('restock_display_current').textContent = qty ?? '0';
        document.getElementById('restock_display_total').textContent   = maxStock ?? '100';
        
        const addedInput = document.getElementById('restock_added_stock');
        if (addedInput) {
            addedInput.value = '';
            // Restock cap: 100 for Accessories / Supplies, 1000 for Threads / Fabrics
            const category = (isEl ? (target.dataset.category || '') : (target.category || '')).toLowerCase().trim();
            const cap = (category === 'accessories' || category === 'supplies') ? 100 : 1000;
            addedInput.max = cap;
            addedInput.placeholder = 'Enter amount delivered (max ' + cap + ')';
        }
        document.getElementById('restock_update_total_stocks').value = '0';
        
        const modal = document.getElementById('restockModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                if (addedInput) addedInput.focus();
            }, 50);
        }
    };

    // ── Restock: AJAX form submission ────────────────────────────────────────
    const restockForm = document.getElementById('restockModalForm');
    const confirmDialog = document.getElementById('restockConfirmDialog');
    if (restockForm) {
        restockForm.addEventListener('submit', e => {
            const added   = parseInt(document.getElementById('restock_added_stock').value || 0, 10);
            const current = parseInt(document.getElementById('restock_current_stock').value || 0, 10);
            const max     = parseInt(document.getElementById('restock_current_max_stock').value || 0, 10);
            if (current + added > max && document.getElementById('restock_update_total_stocks').value === '0') {
                e.preventDefault();
                if (confirmDialog) { confirmDialog.classList.remove('hidden'); confirmDialog.classList.add('flex'); }
                return;
            }
            e.preventDefault();
            submitRestock();
        });

        document.getElementById('btnRestockImprove')?.addEventListener('click', () => {
            document.getElementById('restock_update_total_stocks').value = '1';
            if (confirmDialog) { confirmDialog.classList.add('hidden'); confirmDialog.classList.remove('flex'); }
            submitRestock();
        });
        document.getElementById('btnRestockOverstock')?.addEventListener('click', () => {
            document.getElementById('restock_update_total_stocks').value = '0';
            if (confirmDialog) { confirmDialog.classList.add('hidden'); confirmDialog.classList.remove('flex'); }
            submitRestock();
        });
        document.getElementById('btnRestockCancel')?.addEventListener('click', () => {
            if (confirmDialog) { confirmDialog.classList.add('hidden'); confirmDialog.classList.remove('flex'); }
        });
    }

    let _isRestocking = false;
    function submitRestock() {
        if (_isRestocking) return;
        const form   = document.getElementById('restockModalForm');
        const modal  = document.getElementById('restockModal');
        const submitBtn = form?.querySelector('button[type="submit"]');
        _isRestocking = true;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }
        const data   = new FormData(form);
        data.set('ajax', '1');
        fetch(form.action, { method: 'POST', body: data, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    if (modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); }
                    showToast(res.message || 'Restocked successfully.', 'success');
                    invLoad({});
                } else {
                    showToast(res.message || 'Restock failed.', 'error');
                }
            })
            .catch(() => showToast('Network error.', 'error'))
            .finally(() => {
                _isRestocking = false;
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            });
    }

    // ── Toast helper (reuse app-wide if exists, else create inline) ──────────
    if (typeof showToast === 'undefined') {
        window.showToast = function(msg, type) {
            const t = document.createElement('div');
            t.className = 'fixed bottom-6 right-6 z-[200] px-5 py-3 rounded-xl shadow-xl text-white text-sm font-semibold transition-all '
                + (type === 'error' ? 'bg-red-500' : 'bg-emerald-500');
            t.textContent = msg;
            document.body.appendChild(t);
            setTimeout(() => t.remove(), 3500);
        };
    }

    // ── Modal close buttons (re-wire after DOM ready) ────────────────────────
    document.querySelectorAll('[data-close-restock-modal]').forEach(b => {
        b.addEventListener('click', () => {
            const m = document.getElementById('restockModal');
            if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
        });
    });

    // ── Auto-open Restock modal if requested from Dashboard or query param ────
    <?php if (!empty($restockProduct)): ?>
    try {
        const autoRestockProduct = <?= json_encode([
            'id' => (int)$restockProduct['id'],
            'name' => (string)($restockProduct['name'] . (!empty($restockProduct['color']) || !empty($restockProduct['size']) ? ' [' . implode(' / ', array_filter([$restockProduct['color'] ?? '', $restockProduct['size'] ?? ''])) . ']' : '')),
            'stock_quantity' => (int)$restockProduct['stock_quantity'],
            'max_stock' => (int)($restockProduct['max_stock'] ?? 100),
            'category' => (string)($restockProduct['category'] ?? '')
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        if (autoRestockProduct && typeof window.invOpenRestock === 'function') {
            window.invOpenRestock(autoRestockProduct);
            // Clean up the URL query params without reloading the page
            const cleanUrl = new URL(window.location.href);
            cleanUrl.searchParams.delete('restock_id');
            cleanUrl.searchParams.delete('open_edit');
            window.history.replaceState({}, document.title, cleanUrl.toString());
        }
    } catch (e) {
        console.error('Error auto-opening restock modal:', e);
    }
    <?php endif; ?>

    // ── Restore pagination state when returning from action pages ────────────
    // (view_inventory_item.php / add_inventory_item.php back buttons go to
    //  inventory.php with no params, so we restore the last-known INV state.)
    (function() {
        try {
            const raw = sessionStorage.getItem('inv_saved_state');
            if (!raw) return;
            const ref = document.referrer || '';
            const fromAction = /view_inventory_item\.php|add_inventory_item\.php/.test(ref);
            if (!fromAction) return; // only restore on back-nav from action pages
            sessionStorage.removeItem('inv_saved_state');
            const saved = JSON.parse(raw);
            if (!saved || typeof saved !== 'object') return;
            // Only restore if the current URL has no meaningful state
            // (i.e., the user landed on bare inventory.php with defaults)
            const urlParams = new URLSearchParams(window.location.search);
            const urlPage     = parseInt(urlParams.get('page') || '1', 10);
            const urlCategory = urlParams.get('category') || 'all';
            const urlSort     = urlParams.get('sort')     || 'all';
            const urlSearch   = urlParams.get('q')        || '';
            const urlHasState = urlPage > 1
                || urlCategory !== 'all'
                || urlSort !== 'all'
                || urlSearch !== '';
            if (urlHasState) return; // URL already carries state (browser back button worked)
            Object.assign(INV, {
                category: saved.category || 'all',
                sort:     saved.sort     || 'all',
                search:   saved.search   || '',
                colSort:  saved.colSort  || '',
                colDir:   saved.colDir   || 'asc',
                page:     saved.page     || 1,
            });
            history.replaceState(INV, '', buildPageUrl(INV));
            invLoad({}, false);
        } catch(e) {}
    })();

    if (typeof loadNotifications === 'function') {
        loadNotifications();
    }
})();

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
  .more-menu-dropdown a,.more-menu-dropdown button{display:flex;width:100%;cursor:pointer;border:none;background:transparent;text-align:left;}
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
        // Ensure dropdown stays in viewport on smaller screens
        const rect = dropdown.getBoundingClientRect();
        if (rect.right > window.innerWidth - 8) {
            dropdown.style.right = '0px';
        }
    }
}

document.addEventListener('click', e => {
    if (!e.target.closest('.inventory-kebab-dropdown')) closeAllInventoryMenus();
});

// ==============================================================================
// ── PRINT STICKERS MODAL CONTROLLER ───────────────────────────────────────────
// ==============================================================================
(function() {
    const printBtn   = document.getElementById('btnPrintStickersModal');
    const modal      = document.getElementById('printStickersModal');
    const iframe     = document.getElementById('stickersIframe');
    const loading    = document.getElementById('stickersLoadingIndicator');

    if (printBtn) {
        printBtn.addEventListener('click', function(e) {
            e.preventDefault();
            openStickersModal();
        });
    }

    window.openStickersModal = function() {
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';

        if (loading) loading.classList.remove('hidden');
        if (iframe && iframe.src === 'about:blank') {
            iframe.src = 'print_stickers.php?embed=1';
            iframe.onload = function() {
                if (loading) loading.classList.add('hidden');
            };
        } else if (loading) {
            loading.classList.add('hidden');
        }
    };

    window.closeStickersModal = function() {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    };

    window.printStickersIframe = function() {
        if (!iframe || !iframe.contentWindow) return;
        try {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        } catch (err) {
            console.error('Failed to trigger iframe print:', err);
        }
    };

    modal?.addEventListener('click', function(e) {
        if (e.target === modal) closeStickersModal();
    });
})();

// ==============================================================================
// ── BULK RESTOCK MODAL CONTROLLER ─────────────────────────────────────────────
// ==============================================================================
(function() {
    const bulkBtn         = document.getElementById('btnBulkRestockModal');
    const modal           = document.getElementById('bulkRestockModal');
    const container       = document.getElementById('modal-bulk-rows-container');
    const template        = document.getElementById('modalBulkRowTemplate');
    const addBtn          = document.getElementById('modalAddBulkRow');
    const submitBtn       = document.getElementById('modalSubmitBulkRestock');
    const rowCountEl      = document.getElementById('modalBulkRowCount');
    const confirmDialog   = document.getElementById('modalBulkConfirmDialog');
    const confirmSummary  = document.getElementById('modalBulkConfirmSummary');
    const confirmCancel   = document.getElementById('modalBulkConfirmCancel');
    const confirmProceed  = document.getElementById('modalBulkConfirmProceed');

    let products = [];
    const prodDataEl = document.getElementById('modal-bulk-product-data');
    if (prodDataEl) {
        try { products = JSON.parse(prodDataEl.textContent); } catch (e) { products = []; }
    }

    if (bulkBtn) {
        bulkBtn.addEventListener('click', function(e) {
            e.preventDefault();
            openBulkRestockModal();
        });
    }

    window.openBulkRestockModal = function() {
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        if (container && container.children.length === 0) {
            addBulkRow();
        }
    };

    window.closeBulkRestockModal = function() {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    };

    modal?.addEventListener('click', function(e) {
        if (e.target === modal) closeBulkRestockModal();
    });

    function buildOptions() {
        return products.map(p => {
            const label = `${p.name}${p.color ? ' — ' + p.color : ''}${p.size ? ' / ' + p.size : ''} (${p.category})`;
            return `<option value="${p.id}" data-stock="${p.stock_quantity}" data-max="${p.max_stock}" data-category="${p.category}" data-name="${p.name.replace(/"/g, '&quot;')}">${label}</option>`;
        }).join('');
    }
    const optionsHtml = buildOptions();

    function updateSummary() {
        const rows = container ? container.querySelectorAll('.restock-row') : [];
        if (rowCountEl) rowCountEl.textContent = rows.length;
        if (submitBtn) submitBtn.disabled = rows.length === 0;
    }

    function attachBulkRowLogic(row) {
        const selectEl          = row.querySelector('.product-select');
        const searchInput       = row.querySelector('.product-search-input');
        const dropdownList      = row.querySelector('.product-dropdown-list');
        const filterInput       = row.querySelector('.product-filter-input');
        const itemsList         = row.querySelector('.product-items-list');
        const qtyEl             = row.querySelector('.qty-input');
        const stockInfo         = row.querySelector('.stock-info');
        const currentDisplay    = row.querySelector('.current-display');
        const totalDisplay      = row.querySelector('.total-display');
        const afterDisplay      = row.querySelector('.after-display');
        const exceedWarning     = row.querySelector('.exceed-warning');
        const choiceStatus      = row.querySelector('.choice-status');
        const improveBtn        = row.querySelector('.improve-btn');
        const overstockBtn      = row.querySelector('.overstock-btn');
        const hiddenId          = row.querySelector('.hidden-id');
        const hiddenQty         = row.querySelector('.hidden-qty');
        const hiddenUpdateTotal = row.querySelector('.hidden-update-total');

        let selectedProductId = null;

        function renderItems(filter) {
            const q = (filter || '').toLowerCase().trim();
            itemsList.innerHTML = '';
            const filtered = q
                ? products.filter(p => {
                    const label = `${p.name} ${p.color || ''} ${p.size || ''} ${p.category}`.toLowerCase();
                    return label.includes(q);
                  })
                : products;

            if (filtered.length === 0) {
                itemsList.innerHTML = '<div class="product-dropdown-item no-results">No products found.</div>';
                return;
            }
            filtered.forEach(p => {
                const el = document.createElement('div');
                el.className = 'product-dropdown-item' + (String(p.id) === String(selectedProductId) ? ' selected' : '');
                const sub = [p.color, p.size, p.category].filter(Boolean).join(' · ');
                el.innerHTML = `<div>${p.name}</div>${sub ? '<div class="item-sub">' + sub + '</div>' : ''}`;
                el.dataset.id = p.id;
                el.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    selectProduct(p);
                    closeDropdown();
                });
                itemsList.appendChild(el);
            });
        }

        function openDropdown() {
            dropdownList.classList.add('open');
            filterInput.value = '';
            renderItems('');
            filterInput.focus();
        }

        function closeDropdown() {
            dropdownList.classList.remove('open');
        }

        function selectProduct(p) {
            selectedProductId = p.id;
            const label = `${p.name}${p.color ? ' — ' + p.color : ''}${p.size ? ' / ' + p.size : ''} (${p.category})`;
            searchInput.value = label;
            searchInput.classList.add('has-value');
            selectEl.innerHTML = `<option value="${p.id}" data-stock="${p.stock_quantity}" data-max="${p.max_stock}" data-category="${p.category}" data-name="${p.name}" selected></option>`;
            selectEl.value = p.id;
            selectEl.dispatchEvent(new Event('change'));
        }

        searchInput.addEventListener('click', () => {
            if (dropdownList.classList.contains('open')) closeDropdown();
            else openDropdown();
        });

        filterInput.addEventListener('input', () => renderItems(filterInput.value));

        document.addEventListener('mousedown', (e) => {
            if (!row.querySelector('.product-dropdown-wrap').contains(e.target)) {
                closeDropdown();
            }
        });

        selectEl.innerHTML = '<option value="">— Select a product —</option>' + optionsHtml;

        function refreshInfo() {
            const selected = selectEl.options[selectEl.selectedIndex];
            const qty = parseInt(qtyEl.value, 10);

            if (!selected || !selected.value) {
                stockInfo.classList.add('hidden');
                hiddenId.value = '';
                hiddenQty.value = '';
                return;
            }

            const current = parseInt(selected.dataset.stock, 10);
            const max = parseInt(selected.dataset.max, 10);
            const added = Math.min(isNaN(qty) ? 0 : qty, 1000);
            const afterVal = current + added;

            currentDisplay.textContent = current;
            totalDisplay.textContent = max;
            afterDisplay.textContent = added > 0 ? afterVal : '—';
            stockInfo.classList.remove('hidden');

            hiddenId.value = selected.value;
            hiddenQty.value = added > 0 ? added : '';

            if (added > 0 && afterVal > max) {
                exceedWarning.classList.remove('hidden');
                afterDisplay.className = 'after-display text-orange-600 font-bold';
            } else {
                exceedWarning.classList.add('hidden');
                hiddenUpdateTotal.value = '0';
                choiceStatus.classList.add('hidden');
                afterDisplay.className = 'after-display text-emerald-600 font-bold';
            }
        }

        selectEl.addEventListener('change', () => {
            const sel = selectEl.options[selectEl.selectedIndex];
            const cat = (sel?.dataset.category || '').toLowerCase().trim();
            const cap = (cat === 'accessories' || cat === 'supplies') ? 100 : 1000;
            qtyEl.max = cap;
            qtyEl.placeholder = `e.g. ${cap === 100 ? '10' : '50'} (max ${cap})`;
            if (parseInt(qtyEl.value, 10) > cap) qtyEl.value = cap;
            refreshInfo();
        });

        qtyEl.addEventListener('keydown', (e) => {
            if (e.key === '.' || e.key === ',' || e.key === 'e' || e.key === 'E' || e.key === '-' || e.key === '+') {
                e.preventDefault();
            }
        });

        qtyEl.addEventListener('input', () => {
            const sel = selectEl.options[selectEl.selectedIndex];
            const cat = (sel?.dataset.category || '').toLowerCase().trim();
            const cap = (cat === 'accessories' || cat === 'supplies') ? 100 : 1000;
            if (qtyEl.value.includes('.')) qtyEl.value = Math.floor(parseFloat(qtyEl.value)) || '';
            if (parseInt(qtyEl.value, 10) > cap) qtyEl.value = cap;
            refreshInfo();
        });

        improveBtn.addEventListener('click', () => {
            hiddenUpdateTotal.value = '1';
            choiceStatus.textContent = '✓ Will improve Total Stocks';
            choiceStatus.className = 'choice-status text-[10px] font-bold mt-2 text-center text-emerald-600';
            choiceStatus.classList.remove('hidden');
            improveBtn.classList.add('ring-2', 'ring-[#EC1760]');
            overstockBtn.classList.remove('ring-2', 'ring-orange-300');
        });

        overstockBtn.addEventListener('click', () => {
            hiddenUpdateTotal.value = '0';
            choiceStatus.textContent = '✓ Will keep Total Stocks as-is (overstock)';
            choiceStatus.className = 'choice-status text-[10px] font-bold mt-2 text-center text-orange-600';
            choiceStatus.classList.remove('hidden');
            overstockBtn.classList.add('ring-2', 'ring-orange-300');
            improveBtn.classList.remove('ring-2', 'ring-[#EC1760]');
        });

        row.querySelector('.remove-row').addEventListener('click', () => {
            row.remove();
            updateSummary();
        });
    }

    function addBulkRow() {
        if (!template || !container) return;
        const clone = template.content.cloneNode(true);
        const row = clone.querySelector('.restock-row');
        attachBulkRowLogic(row);
        container.appendChild(row);
        updateSummary();
    }

    addBtn?.addEventListener('click', addBulkRow);

    submitBtn?.addEventListener('click', () => {
        const rows = container.querySelectorAll('.restock-row');
        let valid = true;
        let count = 0;

        rows.forEach(row => {
            const id = row.querySelector('.hidden-id').value;
            const qty = row.querySelector('.hidden-qty').value;
            const qtyNum = parseFloat(qty);
            if (!id || !qty || parseInt(qty) < 1) {
                valid = false;
            } else if (!Number.isInteger(qtyNum)) {
                valid = false;
                const inp = row.querySelector('.qty-input');
                inp.classList.add('border-red-400', 'ring-2', 'ring-red-300');
                setTimeout(() => inp.classList.remove('border-red-400', 'ring-2', 'ring-red-300'), 2500);
            } else {
                count++;
            }
        });

        if (!valid || count === 0) {
            alert('Please select a product and enter a valid whole number quantity for each row.');
            return;
        }

        if (confirmSummary) confirmSummary.textContent = `You are about to restock ${count} product(s).`;
        if (confirmDialog) {
            confirmDialog.classList.remove('hidden');
            confirmDialog.classList.add('flex');
        }
    });

    confirmCancel?.addEventListener('click', () => {
        if (confirmDialog) {
            confirmDialog.classList.add('hidden');
            confirmDialog.classList.remove('flex');
        }
    });

    confirmProceed?.addEventListener('click', function() {
        if (this.disabled) return;
        const originalText = this.textContent;
        this.disabled = true;
        this.textContent = 'Restocking...';

        const formData = new FormData();
        formData.set('bulk_mode', '1');
        formData.set('ajax', '1');
        formData.set('return_page', 'inventory.php');

        const rows = container.querySelectorAll('.restock-row');
        let index = 0;
        rows.forEach(row => {
            const id = row.querySelector('.hidden-id').value;
            const qty = row.querySelector('.hidden-qty').value;
            const updateTotal = row.querySelector('.hidden-update-total').value;
            if (!id || !qty) return;

            formData.set(`rows[${index}][id]`, id);
            formData.set(`rows[${index}][added_stock]`, qty);
            formData.set(`rows[${index}][update_total_stocks]`, updateTotal);
            index++;
        });

        fetch('actions/restock_product.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            this.disabled = false;
            this.textContent = originalText;
            if (confirmDialog) {
                confirmDialog.classList.add('hidden');
                confirmDialog.classList.remove('flex');
            }
            if (res.success) {
                closeBulkRestockModal();
                container.innerHTML = '';
                updateSummary();
                showToast(res.message || 'Restocked successfully.', 'success');
                if (window.invLoad) window.invLoad({});
            } else {
                showToast(res.message || 'Bulk restock failed.', 'error');
            }
        })
        .catch(() => {
            this.disabled = false;
            this.textContent = originalText;
            if (confirmDialog) {
                confirmDialog.classList.add('hidden');
                confirmDialog.classList.remove('flex');
            }
            showToast('Network error during bulk restock.', 'error');
        });
    });
})();

// ==============================================================================
// ── ADD / EDIT ITEM MODAL AJAX SUBMISSION ─────────────────────────────────────
// ==============================================================================
(function() {
    const productForm = document.getElementById('productModalForm');
    if (!productForm) return;

    productForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const submitBtn = productForm.querySelector('button[type="submit"]') || productForm.querySelector('.signature-gradient');
        const originalText = submitBtn ? submitBtn.textContent : '';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Saving...';
        }

        const formData = new FormData(productForm);
        formData.set('ajax', '1');

        fetch(productForm.action, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
            if (res.success) {
                if (window.closeProductModal) window.closeProductModal();
                showToast(res.message || 'Product saved successfully.', 'success');
                if (window.invLoad) window.invLoad({});
            } else {
                showToast(res.message || 'Failed to save product.', 'error');
            }
        })
        .catch(() => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
            showToast('Network error while saving product.', 'error');
        });
    });
})();

// ==============================================================================
// ── IMPORT INVENTORY EXCEL/CSV MODAL & AJAX SUBMISSION ───────────────────────
// ==============================================================================
function openImportInventoryModal() {
    const modal = document.getElementById('importInventoryModal');
    if (!modal) return;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    const statusBox = document.getElementById('importStatusBox');
    if (statusBox) {
        statusBox.className = 'hidden';
        statusBox.textContent = '';
    }
}

function closeImportInventoryModal() {
    const modal = document.getElementById('importInventoryModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

(function() {
    const dropZone = document.getElementById('importDropZone');
    const fileInput = document.getElementById('importExcelFileInput');
    const nameDisplay = document.getElementById('importFileNameDisplay');
    const importForm = document.getElementById('importInventoryForm');
    const statusBox = document.getElementById('importStatusBox');
    const submitBtn = document.getElementById('btnSubmitImportExcel');

    if (!dropZone || !fileInput || !importForm) return;

    dropZone.addEventListener('click', () => fileInput.click());

    fileInput.addEventListener('change', () => {
        if (fileInput.files && fileInput.files[0]) {
            const f = fileInput.files[0];
            nameDisplay.textContent = 'Selected: ' + f.name + ' (' + (f.size / 1024).toFixed(1) + ' KB)';
            nameDisplay.classList.add('text-emerald-600');
        }
    });

    ['dragenter', 'dragover'].forEach(evt => {
        dropZone.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropZone.classList.add('border-emerald-600', 'bg-emerald-50/50');
        });
    });

    ['dragleave', 'drop'].forEach(evt => {
        dropZone.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropZone.classList.remove('border-emerald-600', 'bg-emerald-50/50');
        });
    });

    dropZone.addEventListener('drop', (e) => {
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
            fileInput.files = e.dataTransfer.files;
            const f = fileInput.files[0];
            nameDisplay.textContent = 'Selected: ' + f.name + ' (' + (f.size / 1024).toFixed(1) + ' KB)';
            nameDisplay.classList.add('text-emerald-600');
        }
    });

    importForm.addEventListener('submit', function(e) {
        e.preventDefault();
        if (!fileInput.files || !fileInput.files[0]) {
            showToast('Please select a CSV or Excel file to upload.', 'error');
            return;
        }

        const originalBtnHtml = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="material-symbols-outlined text-base animate-spin">refresh</span> <span>Updating Inventory...</span>';

        if (statusBox) {
            statusBox.className = 'rounded-xl p-3 text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 block';
            statusBox.innerHTML = '<span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-sm animate-spin">sync</span> Reading file and applying changes to database...</span>';
        }

        const formData = new FormData(importForm);

        fetch(importForm.action, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(async r => {
            const rawText = await r.text();
            let json;
            try {
                json = JSON.parse(rawText);
            } catch (err) {
                // Try finding JSON substring if any PHP warning got prepended
                const firstBrace = rawText.indexOf('{');
                const lastBrace = rawText.lastIndexOf('}');
                if (firstBrace !== -1 && lastBrace !== -1 && lastBrace > firstBrace) {
                    try {
                        json = JSON.parse(rawText.substring(firstBrace, lastBrace + 1));
                    } catch (e2) {}
                }
                if (!json) {
                    console.error("Raw response received:", rawText);
                    const cleanText = rawText.replace(/<[^>]*>/g, '').trim();
                    throw new Error(cleanText || ('Empty or invalid response from server (' + r.status + '). Check console for raw output.'));
                }
            }
            return json;
        })
        .then(res => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;

            if (res.success) {
                let msg = res.message || 'Inventory updated successfully!';
                if (res.details && res.details.updated !== undefined) {
                    msg += ' (' + res.details.updated + ' updated, ' + (res.details.inserted || 0) + ' added)';
                }
                if (statusBox) {
                    statusBox.className = 'rounded-xl p-3 text-xs font-semibold bg-emerald-100 text-emerald-900 border border-emerald-300 block';
                    statusBox.innerHTML = '<span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-base text-emerald-700">check_circle</span> ' + msg + '</span>';
                }
                showToast(msg, 'success');

                setTimeout(() => {
                    closeImportInventoryModal();
                    // Always reload window with clean URL (remove search/category filters so newly updated stock/status is visible)
                    window.location.href = 'inventory.php';
                }, 1600);
            } else {
                if (statusBox) {
                    statusBox.className = 'rounded-xl p-3 text-xs font-semibold bg-red-50 text-red-800 border border-red-200 block';
                    statusBox.innerHTML = '<span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-base text-red-600">error</span> ' + (res.message || 'Import failed.') + '</span>';
                }
                showToast(res.message || 'Import failed.', 'error');
            }
        })
        .catch(err => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;
            const errMsg = err && err.message ? err.message : 'Network or server error while uploading spreadsheet.';
            if (statusBox) {
                statusBox.className = 'rounded-xl p-3 text-xs font-semibold bg-red-50 text-red-800 border border-red-200 block';
                statusBox.innerHTML = '<span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-base text-red-600">error</span> ' + errMsg.slice(0, 300) + '</span>';
            }
            showToast(errMsg.slice(0, 100), 'error');
        });
    });
})();
</script>

<?php render_footer(); ?>
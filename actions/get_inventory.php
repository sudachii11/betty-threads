<?php
/**
 * AJAX endpoint for inventory listing.
 * Returns JSON with rendered HTML for the table body, pagination, column headers, and stat counts.
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user']) && empty($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$categories = fetch_all($pdo, 'SELECT * FROM categories WHERE is_archived = 0 ORDER BY name ASC');
$validCategories = ['all'];
foreach ($categories as $cat) {
    $validCategories[] = strtolower($cat['name']);
}

$category = strtolower(trim($_GET['category'] ?? 'all'));
if (!in_array($category, $validCategories, true)) $category = 'all';

$sort = strtolower(trim($_GET['sort'] ?? 'all'));
$validSorts = ['all', 'efficient', 'low', 'critical', 'out_of_stock'];
if (!in_array($sort, $validSorts, true)) $sort = 'all';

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

if ($sort !== 'all') {
    $inventory = array_values(array_filter($inventory, function ($item) use ($sort) {
        $status = strtolower(stock_status($item));
        $status = str_replace(' ', '_', $status);
        return $status === $sort;
    }));
}

// Column sort
$validColSorts = ['product_id_code', 'name', 'item_code', 'category', 'color', 'size', 'details', 'stock_quantity', 'price', 'status'];
$colSort = trim($_GET['col_sort'] ?? '');
$colDir  = ($_GET['col_dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
if (!in_array($colSort, $validColSorts, true)) $colSort = '';

$statusOrder = ['Efficient' => 0, 'Low' => 1, 'Critical' => 2, 'Out of Stock' => 3];
if ($colSort !== '') {
    usort($inventory, function ($a, $b) use ($colSort, $colDir, $statusOrder) {
        if ($colSort === 'status') {
            $oa = $statusOrder[stock_status($a)] ?? 99;
            $ob = $statusOrder[stock_status($b)] ?? 99;
            $cmp = $oa <=> $ob;
        } elseif ($colSort === 'price' || $colSort === 'stock_quantity') {
            $cmp = ((float)($a[$colSort] ?? 0)) <=> ((float)($b[$colSort] ?? 0));
        } else {
            $cmp = strcasecmp((string)($a[$colSort] ?? ''), (string)($b[$colSort] ?? ''));
        }
        return $colDir === 'desc' ? -$cmp : $cmp;
    });
}

// Stats
$allStock = 0;
$outOfStockCount = 0;
$criticalCount = 0;
foreach ($inventory as $item) {
    $allStock += (int)$item['stock_quantity'];
    $s = stock_status($item);
    if ($s === 'Out of Stock') $outOfStockCount++;
    elseif ($s === 'Critical') $criticalCount++;
}

// Pagination
$itemsPerPage = 10;
$totalItems   = count($inventory);
$totalPages   = max(1, (int)ceil($totalItems / $itemsPerPage));
$currentPage  = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
$offset       = ($currentPage - 1) * $itemsPerPage;
$pagedInventory = array_slice($inventory, $offset, $itemsPerPage);

// Render table rows
ob_start();
if (empty($inventory)) {
    $colspan = $category === 'all' ? 12 : 11;
    echo '<tr><td colspan="' . $colspan . '" class="px-7 py-10 text-center text-secondary font-medium">No inventory items found.</td></tr>';
} else {
    foreach ($pagedInventory as $item) {
        $status      = stock_status($item);
        $statusClass = status_badge($status);
        $rowClass = '';
        if ($status === 'Critical' || $status === 'Out of Stock') {
            $rowClass = 'bg-red-50/50 border-l-2 border-red-500';
        } elseif ($status === 'Low') {
            $rowClass = 'bg-orange-50/50 border-l-2 border-orange-400';
        }
        $max = max(1, (int)($item['max_stock'] ?? 100));
        $pct = min(100, ((int)$item['stock_quantity'] / $max) * 100);
        $pctClass = $pct <= 20 ? 'text-red-500' : ($pct <= 50 ? 'text-orange-500' : 'text-emerald-500');
        $det = trim($item['details'] ?? '');
        $detHtml = $det !== ''
            ? '<span class="text-[11px] text-slate-500 leading-snug line-clamp-2" title="' . e($det) . '">' . e(mb_strlen($det) > 80 ? mb_substr($det, 0, 80) . '…' : $det) . '</span>'
            : '<span class="text-[11px] text-slate-300 italic">—</span>';
        $imgSrc = e(product_image($item['image_url']));

        echo '<tr data-search-row class="' . e($rowClass) . ' hover:bg-slate-100/80 transition cursor-pointer text-xs" onclick="if(!event.target.closest(\'a, button\')) { window.location.href = \'view_inventory_item.php?id=' . (int)$item['id'] . '\'; }">';
        echo '<td class="px-4 py-2.5 font-mono font-bold text-slate-700">' . e($item['product_id_code']) . '</td>';
        echo '<td class="px-4 py-2.5 whitespace-nowrap"><div class="flex items-center gap-2.5">';
        echo '<img src="' . $imgSrc . '" alt="' . e($item['name']) . '" class="w-9 h-9 rounded-lg object-cover border border-slate-200 shrink-0" onerror="this.onerror=null;this.src=\'assets/images/placeholder.png\';">';
        echo '<div><a href="view_inventory_item.php?id=' . (int)$item['id'] . '" class="font-bold text-slate-900 hover:text-primary transition line-clamp-1">' . e($item['name']) . '</a></div>';
        echo '</div></td>';
        echo '<td class="px-2.5 sm:px-3 py-2 sm:py-2.5 font-mono whitespace-nowrap"><span class="inline-block bg-slate-100 text-slate-700 font-bold px-1.5 py-0.5 rounded text-[11px] sm:text-xs">' . e($item['item_code']) . '</span></td>';
        echo '<td class="px-3 py-2.5 whitespace-nowrap"><span class="status-pill bg-slate-100 text-slate-700 text-[10px] font-bold">' . e($item['category']) . '</span></td>';
        if ($category === 'all') {
            $colorVal = strtolower($item['category']) !== 'accessories' ? e($item['color']) : '—';
            $varVal   = strtolower($item['category']) === 'accessories'  ? e($item['color']) : '—';
            echo '<td class="px-3 py-2.5 font-semibold text-slate-700 whitespace-nowrap">' . $colorVal . '</td>';
            echo '<td class="px-3 py-2.5 font-semibold text-slate-700 whitespace-nowrap">' . $varVal . '</td>';
        } else {
            echo '<td class="px-3 py-2.5 font-semibold text-slate-700 whitespace-nowrap">' . e($item['color']) . '</td>';
        }
        echo '<td class="px-3 py-2.5 font-semibold text-slate-700 whitespace-nowrap">' . e($item['size']) . '</td>';
        echo '<td class="px-3 py-2.5 max-w-[180px]">' . $detHtml . '</td>';
        echo '<td class="px-3 py-2.5 whitespace-nowrap">';
        echo '<div class="font-bold text-slate-900">' . (int)$item['stock_quantity'] . ' <span class="text-[10px] text-slate-400 font-normal">/ ' . (int)($item['max_stock'] ?? 100) . '</span></div>';
        echo '<div class="text-[9px] font-bold mt-0.5 ' . $pctClass . '">' . number_format($pct, 1) . '%</div>';
        echo '</td>';
        echo '<td class="px-3 py-2.5 font-bold text-slate-900 whitespace-nowrap">' . money($item['price']) . '</td>';
        echo '<td class="px-3 py-2.5 whitespace-nowrap"><span class="status-pill ' . $statusClass . ' text-[10px]">' . e($status) . '</span></td>';
        $currentUserType = strtolower((string)($_SESSION['user']['user_type'] ?? ($_SESSION['user_type'] ?? 'admin')));
        echo '<td class="px-3 py-2.5 text-right whitespace-nowrap">';
        echo '<div class="relative inline-block text-left">';
        echo '<button type="button" class="kebab-menu-btn w-8 h-8 rounded-full bg-slate-100 hover:bg-[#EC1760]/10 hover:text-[#EC1760] transition flex items-center justify-center text-slate-600" onclick="toggleInventoryMenu(event, this)">';
        echo '<span class="material-symbols-outlined text-base">more_vert</span></button>';
        echo '<div class="inventory-kebab-dropdown hidden absolute right-0 mt-1 w-44 bg-white rounded-xl shadow-xl border border-slate-100 z-50 overflow-hidden py-1 text-left">';
        echo '<a href="view_inventory_item.php?id=' . (int)$item['id'] . '" class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"><span class="material-symbols-outlined text-sm text-slate-500">visibility</span>View Item &amp; QR</a>';
        
        if ($currentUserType === 'staff') {
            echo '<button type="button" class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition" data-open-restock="true" data-id="' . (int)$item['id'] . '" data-name="' . e($item['name']) . '" data-category="' . e($item['category']) . '" data-stock-quantity="' . (int)$item['stock_quantity'] . '" data-max-stock="' . (int)($item['max_stock'] ?? 100) . '" onclick="closeAllInventoryMenus(); invOpenRestock(this)"><span class="material-symbols-outlined text-sm text-emerald-600">add_circle</span>Restock Quantity</button>';
            echo '<button type="button" data-edit-item-id="' . (int)$item['id'] . '" class="staff-edit-item-btn w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-[#EC1760] hover:bg-[#EC1760]/5 transition border-t border-slate-50" onclick="closeAllInventoryMenus()"><span class="material-symbols-outlined text-sm text-[#EC1760]">edit</span>Edit Details</button>';
        } else {
            echo '<a href="add_inventory_item.php?id=' . (int)$item['id'] . '" class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-[#EC1760] hover:bg-[#EC1760]/5 transition"><span class="material-symbols-outlined text-sm text-[#EC1760]">edit</span>Edit Details</a>';
            echo '<button type="button" class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition" data-open-restock="true" data-id="' . (int)$item['id'] . '" data-name="' . e($item['name']) . '" data-stock-quantity="' . (int)$item['stock_quantity'] . '" data-max-stock="' . (int)($item['max_stock'] ?? 100) . '" onclick="closeAllInventoryMenus(); invOpenRestock(this)"><span class="material-symbols-outlined text-sm text-emerald-600">add_circle</span>Restock Quantity</button>';
            echo '<button type="button" class="archive-btn w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 transition border-t border-slate-50" data-id="' . (int)$item['id'] . '" data-stock-quantity="' . (int)$item['stock_quantity'] . '" onclick="closeAllInventoryMenus(); invArchive(this)"><span class="material-symbols-outlined text-sm text-red-500">archive</span>Archive Item</button>';
        }
        
        echo '</div></div></td>';
        echo '</tr>';
    }
}
$rowsHtml = ob_get_clean();

// Render pagination
ob_start();
if ($totalPages > 1) {
    echo '<div class="flex items-center justify-center bg-white px-6 py-5 rounded-[2rem] border border-surface-container-high shadow-sm"><div class="flex gap-2">';
    if ($currentPage > 1) {
        echo '<button data-ajax-page="' . ($currentPage - 1) . '" class="w-10 h-10 flex items-center justify-center rounded-xl border-2 border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5 transition"><span class="material-symbols-outlined text-xl">chevron_left</span></button>';
    }
    $startPage = max(1, $currentPage - 2);
    $endPage   = min($totalPages, $currentPage + 2);
    for ($i = $startPage; $i <= $endPage; $i++) {
        $active = $i === $currentPage ? 'bg-[#EC1760] text-white border-[#EC1760] shadow-md shadow-[#EC1760]/20' : 'border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5';
        echo '<button data-ajax-page="' . $i . '" class="w-10 h-10 flex items-center justify-center rounded-xl border-2 ' . $active . ' font-bold transition">' . $i . '</button>';
    }
    if ($currentPage < $totalPages) {
        echo '<button data-ajax-page="' . ($currentPage + 1) . '" class="w-10 h-10 flex items-center justify-center rounded-xl border-2 border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760] hover:bg-[#EC1760]/5 transition"><span class="material-symbols-outlined text-xl">chevron_right</span></button>';
    }
    echo '</div></div>';
}
$paginationHtml = ob_get_clean();

// Render column headers
function inv_th_ajax(string $label, string $key, string $currentColSort, string $currentColDir, string $extraClass = ''): string {
    $nextDir     = ($currentColSort === $key && $currentColDir === 'asc') ? 'desc' : 'asc';
    $active      = $currentColSort === $key;
    $activeClass = $active ? 'text-[#EC1760]' : 'text-slate-500 hover:text-slate-800';
    $icon = $active
        ? '<span class="material-symbols-outlined" style="font-size:12px;vertical-align:middle">' . ($currentColDir === 'asc' ? 'arrow_upward' : 'arrow_downward') . '</span>'
        : '<span class="material-symbols-outlined text-slate-300" style="font-size:12px;vertical-align:middle">unfold_more</span>';
    return '<th class="px-3 py-3 text-[10px] uppercase font-bold tracking-wider whitespace-nowrap ' . $extraClass . '">'
         . '<button type="button" data-col-sort="' . htmlspecialchars($key) . '" data-col-dir="' . htmlspecialchars($nextDir) . '" '
         . 'class="inline-flex items-center gap-0.5 ' . $activeClass . ' transition cursor-pointer bg-transparent border-none p-0">'
         . htmlspecialchars($label) . ' ' . $icon
         . '</button></th>';
}

ob_start();
echo inv_th_ajax('Product ID',   'product_id_code', $colSort, $colDir, 'px-4');
echo inv_th_ajax('Product Name', 'name',            $colSort, $colDir, 'px-4');
echo inv_th_ajax('Item ID',      'item_code',       $colSort, $colDir);
echo inv_th_ajax('Category',     'category',        $colSort, $colDir);
if ($category === 'all') {
    echo inv_th_ajax('Color',     'color', $colSort, $colDir);
    echo inv_th_ajax('Variation', 'color', $colSort, $colDir);
} else {
    echo inv_th_ajax($category === 'accessories' ? 'Variation' : 'Color', 'color', $colSort, $colDir);
}
echo inv_th_ajax('Size',    'size',           $colSort, $colDir);
echo inv_th_ajax('Details', 'details',        $colSort, $colDir);
echo inv_th_ajax('Stocks',  'stock_quantity', $colSort, $colDir);
echo inv_th_ajax('Price',   'price',          $colSort, $colDir);
echo inv_th_ajax('Status',  'status',         $colSort, $colDir);
echo '<th class="px-4 py-3 text-[10px] uppercase font-bold tracking-wider text-right">Action</th>';
$theadHtml = ob_get_clean();

echo json_encode([
    'success'     => true,
    'rows'        => $rowsHtml,
    'pagination'  => $paginationHtml,
    'thead'       => $theadHtml,
    'totalItems'  => $totalItems,
    'outOfStock'  => $outOfStockCount,
    'critical'    => $criticalCount,
    'allStock'    => $allStock,
    'currentPage' => $currentPage,
    'totalPages'  => $totalPages,
    'category'    => $category,
    'sort'        => $sort,
    'search'      => $search,
    'colSort'     => $colSort,
    'colDir'      => $colDir,
]);

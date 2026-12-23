<?php
require_once 'config/database.php';
require_once 'includes/layout.php';
require_login();

// --- AUTO-MIGRATION: Ensure tables and new columns exist ---
try {
    $pdo->query("SELECT 1 FROM damaged_items LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS damaged_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NULL,
        item_name VARCHAR(255) NOT NULL,
        original_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        sale_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        reason_damaged TEXT,
        item_condition VARCHAR(100),
        stock INT DEFAULT 1,
        image_url VARCHAR(255),
        status ENUM('Available', 'Sold', 'Archived') DEFAULT 'Available',
        inventory_status VARCHAR(50) NOT NULL DEFAULT 'In Inventory',
        category VARCHAR(100) NULL,
        variation VARCHAR(100) NULL,
        delivery_source VARCHAR(255) NULL,
        source_transaction VARCHAR(255) NULL DEFAULT 'Walk-in',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

// Ensure columns exist on damaged_items
try {
    $cols = [
        'inventory_status'       => "VARCHAR(50) NOT NULL DEFAULT 'In Inventory'",
        'category'               => "VARCHAR(100) NULL",
        'variation'              => "VARCHAR(100) NULL",
        'delivery_source'        => "VARCHAR(255) NULL",
        'source_transaction'     => "VARCHAR(255) NULL DEFAULT 'Walk-in'",
        'replacement_product_id' => "INT NULL DEFAULT NULL",
        'replacement_qty'        => "INT NULL DEFAULT NULL",
        'replacement_date'       => "DATETIME NULL DEFAULT NULL",
    ];
    foreach ($cols as $col => $def) {
        $check = $pdo->query("SHOW COLUMNS FROM damaged_items LIKE '$col'")->fetch();
        if (!$check) {
            $pdo->exec("ALTER TABLE damaged_items ADD COLUMN `$col` $def");
        }
    }
} catch (Exception $e) {}

$statusFilter = $_GET['status'] ?? 'Available';
if (!in_array($statusFilter, ['Available', 'Archived'], true)) {
    $statusFilter = 'Available';
}

$inventoryStatusFilter = $_GET['inv_status'] ?? 'all'; // all, in_inventory, not_in_inventory
$categoryFilter = $_GET['category'] ?? 'all';
$searchQuery = trim($_GET['q'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo   = trim($_GET['date_to']   ?? '');

// Pagination
$allowedPerPage = [10, 25, 50];
$perPage  = (int)($_GET['per_page'] ?? 10);
if (!in_array($perPage, $allowedPerPage, true)) $perPage = 10;
$page     = max(1, (int)($_GET['page'] ?? 1));

// Fetch all available categories
$categories = fetch_all($pdo, "SELECT name FROM categories WHERE is_archived = 0 ORDER BY name ASC");

$params = [$statusFilter];
$whereSql = "WHERE d.status = ?";

if ($inventoryStatusFilter === 'in_inventory') {
    $whereSql .= " AND d.inventory_status = 'In Inventory'";
} elseif ($inventoryStatusFilter === 'not_in_inventory') {
    $whereSql .= " AND d.inventory_status = 'Not Yet in Inventory'";
}

if ($categoryFilter !== 'all') {
    $whereSql .= " AND (COALESCE(p.category, d.category) = ?)";
    $params[] = $categoryFilter;
}

if ($searchQuery !== '') {
    $whereSql .= " AND (d.item_name LIKE ? OR d.reason_damaged LIKE ? OR d.source_transaction LIKE ? OR d.delivery_source LIKE ? OR d.variation LIKE ?)";
    $like = '%' . $searchQuery . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

// Date range filter on created_at
if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $whereSql .= " AND DATE(d.created_at) >= ?";
    $params[] = $dateFrom;
}
if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $whereSql .= " AND DATE(d.created_at) <= ?";
    $params[] = $dateTo;
}

// Count total filtered rows for pagination
$countSql = "SELECT COUNT(*) as c
             FROM damaged_items d
             LEFT JOIN products p ON d.product_id = p.id
             $whereSql";
$totalFiltered = (int)fetch_one($pdo, $countSql, $params)['c'];
$totalPages    = max(1, (int)ceil($totalFiltered / $perPage));
$page          = min($page, $totalPages); // clamp
$offset        = ($page - 1) * $perPage;

$sql = "SELECT d.*,
               COALESCE(p.name, d.item_name)           AS display_name,
               COALESCE(p.category, d.category, 'Uncategorized') AS display_category,
               p.color                                 AS p_color,
               p.size                                  AS p_size,
               p.stock_quantity                        AS current_inventory_stock,
               rp.name                                 AS repl_name,
               rp.category                             AS repl_category,
               rp.color                                AS repl_color,
               rp.size                                 AS repl_size,
               rp.image_url                            AS repl_image_url
        FROM damaged_items d
        LEFT JOIN products p  ON d.product_id = p.id
        LEFT JOIN products rp ON d.replacement_product_id = rp.id
        $whereSql
        ORDER BY d.created_at DESC
        LIMIT $perPage OFFSET $offset";
$damaged_items = fetch_all($pdo, $sql, $params);

// Fetch counts for stats (unfiltered by search/category)
$totalCount = (int)fetch_one($pdo, "SELECT COUNT(*) as c FROM damaged_items WHERE status = 'Available'")['c'];
$inInventoryCount = (int)fetch_one($pdo, "SELECT COUNT(*) as c FROM damaged_items WHERE status = 'Available' AND inventory_status = 'In Inventory'")['c'];
$notInInventoryCount = (int)fetch_one($pdo, "SELECT COUNT(*) as c FROM damaged_items WHERE status = 'Available' AND inventory_status = 'Not Yet in Inventory'")['c'];

// If partial view requested via AJAX, return only the dynamic section
if (isset($_GET['ajax_partial'])) {
    header('Content-Type: text/html; charset=UTF-8');
    ?>
    <div id="statsCardsContainer" class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-8">
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-100 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-2xl">assignment_late</span>
            </div>
            <div>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Total Active Records</p>
                <h3 class="text-2xl font-bold text-slate-900"><?= $totalCount ?> <span class="text-xs font-normal text-slate-400">Items</span></h3>
            </div>
        </div>

        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-100 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-2xl">sync</span>
            </div>
            <div>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Deducted from Inventory</p>
                <h3 class="text-2xl font-bold text-slate-900"><?= $inInventoryCount ?> <span class="text-xs font-normal text-slate-400">Records</span></h3>
            </div>
        </div>

        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-100 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-2xl">local_shipping</span>
            </div>
            <div>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Newly Delivered (Pre-Entry)</p>
                <h3 class="text-2xl font-bold text-slate-900"><?= $notInInventoryCount ?> <span class="text-xs font-normal text-slate-400">Records</span></h3>
            </div>
        </div>
    </div>

    <div id="filtersAndTableContainer">
        <!-- FILTERS: Inventory Status & Categories -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
            <!-- Inventory Status Tabs -->
            <div class="flex flex-wrap gap-2">
                <a href="?status=<?= urlencode($statusFilter) ?>&inv_status=all&category=<?= urlencode($categoryFilter) ?>&q=<?= urlencode($searchQuery) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>" 
                   data-damaged-filter="inv_status" data-filter-value="all"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition-all <?= $inventoryStatusFilter === 'all' ? 'bg-[#EC1760] text-white shadow-md shadow-[#EC1760]/25' : 'bg-white text-slate-600 border border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                    All Sources
                </a>
                <a href="?status=<?= urlencode($statusFilter) ?>&inv_status=in_inventory&category=<?= urlencode($categoryFilter) ?>&q=<?= urlencode($searchQuery) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>" 
                   data-damaged-filter="inv_status" data-filter-value="in_inventory"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition-all <?= $inventoryStatusFilter === 'in_inventory' ? 'bg-[#EC1760] text-white shadow-md shadow-[#EC1760]/25' : 'bg-white text-slate-600 border border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                    In Inventory (Stock Deducted)
                </a>
                <a href="?status=<?= urlencode($statusFilter) ?>&inv_status=not_in_inventory&category=<?= urlencode($categoryFilter) ?>&q=<?= urlencode($searchQuery) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>" 
                   data-damaged-filter="inv_status" data-filter-value="not_in_inventory"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition-all <?= $inventoryStatusFilter === 'not_in_inventory' ? 'bg-[#EC1760] text-white shadow-md shadow-[#EC1760]/25' : 'bg-white text-slate-600 border border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                    Not Yet in Inventory (New Deliveries)
                </a>
            </div>

            <!-- Bin Status Toggle -->
            <div class="flex items-center gap-2">
                <a href="?status=Available&inv_status=<?= urlencode($inventoryStatusFilter) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>" 
                   data-damaged-filter="status" data-filter-value="Available"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-semibold <?= $statusFilter === 'Available' ? 'bg-[#EC1760]/10 text-[#EC1760] font-bold border border-[#EC1760]/30' : 'text-slate-500 hover:text-slate-900' ?>">
                   Active Records
                </a>
                <span class="text-slate-300">|</span>
                <a href="?status=Archived&inv_status=<?= urlencode($inventoryStatusFilter) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>" 
                   data-damaged-filter="status" data-filter-value="Archived"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-semibold <?= $statusFilter === 'Archived' ? 'bg-[#EC1760]/10 text-[#EC1760] font-bold border border-[#EC1760]/30' : 'text-slate-500 hover:text-slate-900' ?>">
                   Archive Bin
                </a>
            </div>
        </div>

        <!-- DATE FILTER ROW -->
        <?php $hasDateFilter = ($dateFrom !== '' || $dateTo !== ''); ?>
        <div class="flex flex-wrap items-center gap-3 mb-5 p-4 bg-white rounded-2xl border border-slate-100 shadow-sm">
            <!-- Date icon + label -->
            <div class="flex items-center gap-1.5 text-xs font-bold text-slate-500 uppercase tracking-wider shrink-0">
                <span class="material-symbols-outlined text-[#EC1760] text-base">calendar_month</span>
                Date Range
            </div>

            <!-- Quick Presets -->
            <div class="flex flex-wrap gap-1.5">
                <button type="button" id="datePresetToday" onclick="applyDatePreset('today')"
                        class="date-preset-btn px-3 py-1.5 rounded-lg text-xs font-semibold border transition-all
                               <?= ($dateFrom === date('Y-m-d') && $dateTo === date('Y-m-d')) ? 'bg-[#EC1760] text-white border-[#EC1760]' : 'bg-white border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                    Today
                </button>
                <button type="button" id="datePreset7Days" onclick="applyDatePreset('last7')"
                        class="date-preset-btn px-3 py-1.5 rounded-lg text-xs font-semibold border transition-all
                               <?= ($dateFrom === date('Y-m-d', strtotime('-6 days')) && $dateTo === date('Y-m-d')) ? 'bg-[#EC1760] text-white border-[#EC1760]' : 'bg-white border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                    Last 7 Days
                </button>
                <button type="button" id="datePresetMonth" onclick="applyDatePreset('thisMonth')"
                        class="date-preset-btn px-3 py-1.5 rounded-lg text-xs font-semibold border transition-all
                               <?= ($dateFrom === date('Y-m-01') && $dateTo === date('Y-m-d')) ? 'bg-[#EC1760] text-white border-[#EC1760]' : 'bg-white border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                    This Month
                </button>
            </div>

            <!-- Separator -->
            <div class="hidden sm:block w-px h-5 bg-slate-200 shrink-0"></div>

            <!-- Date pickers -->
            <div class="flex items-center gap-2 flex-wrap">
                <div class="flex items-center gap-1.5">
                    <label for="filterDateFrom" class="text-xs text-slate-500 font-semibold shrink-0">From</label>
                    <input type="date" id="filterDateFrom" value="<?= e($dateFrom) ?>"
                           class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-50 border border-slate-200 rounded-lg outline-none focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] transition cursor-pointer">
                </div>
                <span class="text-slate-400 text-xs font-bold">—</span>
                <div class="flex items-center gap-1.5">
                    <label for="filterDateTo" class="text-xs text-slate-500 font-semibold shrink-0">To</label>
                    <input type="date" id="filterDateTo" value="<?= e($dateTo) ?>"
                           class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-50 border border-slate-200 rounded-lg outline-none focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] transition cursor-pointer">
                </div>
            </div>

            <!-- Clear date filter -->
            <?php if ($hasDateFilter): ?>
            <button type="button" onclick="clearDateFilter()"
                    class="flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-500 hover:bg-rose-50 border border-rose-200 hover:border-rose-400 transition-all ml-auto">
                <span class="material-symbols-outlined text-sm">close</span>
                Clear Dates
            </button>
            <?php endif; ?>
        </div>

        <!-- CATEGORY TABS -->
        <div class="flex flex-wrap gap-2 mb-6">
            <a href="?status=<?= urlencode($statusFilter) ?>&inv_status=<?= urlencode($inventoryStatusFilter) ?>&category=all&q=<?= urlencode($searchQuery) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>" 
               data-damaged-filter="category" data-filter-value="all"
               class="px-4 py-1.5 rounded-full text-xs font-semibold transition-all <?= $categoryFilter === 'all' ? 'bg-[#EC1760] text-white shadow-sm' : 'bg-white text-slate-500 border border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                All Categories
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="?status=<?= urlencode($statusFilter) ?>&inv_status=<?= urlencode($inventoryStatusFilter) ?>&category=<?= urlencode($cat['name']) ?>&q=<?= urlencode($searchQuery) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>" 
                   data-damaged-filter="category" data-filter-value="<?= e($cat['name']) ?>"
                   class="px-4 py-1.5 rounded-full text-xs font-semibold transition-all <?= $categoryFilter === $cat['name'] ? 'bg-[#EC1760] text-white shadow-sm' : 'bg-white text-slate-500 border border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                    <?= e($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- TABLE -->
        <div class="bg-white rounded-[2rem] shadow-xl shadow-slate-200/50 border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/50 border-b border-slate-100 text-slate-500">
                            <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider">Item Details</th>
                            <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider">Inventory Status & Source</th>
                            <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider">Condition / Reason</th>
                            <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-center">Damaged Qty</th>
                            <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-center">Status</th>
                            <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($damaged_items)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-20 text-center text-slate-400">
                                    <span class="material-symbols-outlined text-6xl mb-4 block opacity-20">inventory_2</span>
                                    No damaged records found for the selected criteria.
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($damaged_items as $item): ?>
                            <?php
                            $isInInventory   = ($item['inventory_status'] === 'In Inventory');
                            $itemVariation   = $item['variation'] ?: (($item['p_color'] && $item['p_color'] !== 'N/A') ? $item['p_color'] : ($item['p_size'] ?? ''));
                            $hasReplacement  = !empty($item['replacement_product_id']) && !empty($item['repl_name']);
                            $replVariation   = '';
                            if ($hasReplacement) {
                                $parts = [];
                                if (!empty($item['repl_color']) && $item['repl_color'] !== 'N/A') $parts[] = $item['repl_color'];
                                if (!empty($item['repl_size'])  && $item['repl_size']  !== 'N/A') $parts[] = $item['repl_size'];
                                $replVariation = implode(', ', $parts);
                            }
                            $rowId = 'dmgrow_' . (int)$item['id'];
                            ?>
                            <!-- MAIN DAMAGED ROW -->
                            <tr class="hover:bg-slate-50/80 transition-colors group text-sm" data-search-row>
                                <!-- Item Details -->
                                <td class="px-6 py-5">
                                    <div class="flex items-center gap-4">
                                        <div class="w-14 h-14 rounded-2xl bg-slate-100 overflow-hidden shrink-0 border border-slate-200">
                                            <img src="<?= e($item['image_url'] ?: 'assets/images/placeholder.png') ?>"
                                                 class="w-full h-full object-cover"
                                                 onerror="this.onerror=null;this.src='assets/images/placeholder.png';">
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 mb-0.5">
                                                <span class="text-[9px] font-bold px-1.5 py-0.5 bg-red-100 text-red-600 rounded uppercase tracking-wider">Damaged</span>
                                            </div>
                                            <h4 class="font-bold text-slate-900 line-clamp-1"><?= e($item['display_name']) ?></h4>
                                            <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                                <span class="text-[10px] font-bold px-2 py-0.5 bg-slate-100 text-slate-600 rounded-md uppercase tracking-wider">
                                                    <?= e($item['display_category']) ?>
                                                </span>
                                                <?php if (!empty($itemVariation)): ?>
                                                    <span class="text-[10px] font-semibold px-2 py-0.5 bg-purple-50 text-purple-700 rounded-md">
                                                        <?= e($itemVariation) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <span class="text-[10px] text-slate-400 flex items-center gap-1 ml-1">
                                                    <span class="material-symbols-outlined text-[12px]">calendar_today</span>
                                                    <?= date('M j, Y', strtotime($item['created_at'])) ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Inventory Status & Source -->
                                <td class="px-6 py-5">
                                    <div>
                                        <?php if ($isInInventory): ?>
                                            <span class="text-xs font-semibold text-slate-800">Existing Inventory</span>
                                            <div class="text-[11px] text-slate-500 mt-1">
                                                Deducted from stock
                                                <?php if ($item['product_id']): ?>
                                                    (Current: <strong class="text-slate-800"><?= (int)$item['current_inventory_stock'] ?></strong> avail.)
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-xs font-semibold text-slate-800">Pre-Inventory Record</span>
                                            <div class="text-[11px] text-slate-500 mt-1">Newly delivered item (zero deduction)</div>
                                        <?php endif; ?>
                                        <?php if (!empty($item['delivery_source'])): ?>
                                            <div class="text-[11px] text-slate-600 mt-1 font-medium">
                                                <span class="text-slate-400 font-bold uppercase tracking-wider text-[9px]">Source:</span>
                                                <?= e($item['delivery_source']) ?>
                                            </div>
                                        <?php elseif (!empty($item['source_transaction']) && $item['source_transaction'] !== 'Walk-in'): ?>
                                            <div class="text-[11px] text-[#EC1760] mt-1 font-bold">Order #<?= e($item['source_transaction']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Condition / Reason -->
                                <td class="px-6 py-5">
                                    <div class="max-w-[260px]">
                                        <span class="inline-block px-2 py-0.5 bg-red-50 text-red-600 border border-red-100 text-[10px] font-bold rounded uppercase tracking-wider mb-1">
                                            <?= e($item['item_condition'] ?: 'Damaged') ?>
                                        </span>
                                        <p class="text-xs text-slate-600 line-clamp-2 italic leading-relaxed">
                                            "<?= e($item['reason_damaged'] ?: 'No description provided') ?>"
                                        </p>
                                    </div>
                                </td>

                                <!-- Qty -->
                                <td class="px-6 py-5 text-center">
                                    <span class="font-bold text-base text-slate-800"><?= (int)$item['stock'] ?></span>
                                    <span class="text-[10px] text-slate-400 block uppercase">Units</span>
                                    <?php if ($hasReplacement): ?>
                                        <button type="button"
                                                onclick="toggleReplacement('<?= $rowId ?>')"
                                                class="mt-1.5 flex items-center gap-0.5 text-[10px] font-bold text-[#EC1760] hover:text-[#d61355] mx-auto transition"
                                                title="Toggle replacement item">
                                            <span class="material-symbols-outlined text-[13px]">swap_horiz</span>
                                            Replaced
                                        </button>
                                    <?php endif; ?>
                                </td>

                                <!-- Status -->
                                <td class="px-6 py-5 text-center">
                                    <?php
                                    $statusClass = [
                                        'Available' => 'bg-emerald-50 text-emerald-600 border-emerald-200',
                                        'Sold'      => 'bg-slate-100 text-slate-600 border-slate-200',
                                        'Archived'  => 'bg-red-50 text-red-600 border-red-200'
                                    ][$item['status']] ?? 'bg-slate-100 text-slate-600 border-slate-200';
                                    ?>
                                    <span class="px-3 py-1 rounded-full text-[10px] font-bold border <?= $statusClass ?>">
                                        <?= strtoupper($item['status']) ?>
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="px-6 py-5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <?php if ($item['status'] === 'Available'): ?>
                                            <button type="button"
                                                    class="p-2 text-slate-400 hover:text-[#EC1760] hover:bg-[#EC1760]/10 rounded-xl transition"
                                                    title="Edit Record"
                                                    onclick="editDamagedRecord(<?= htmlspecialchars(json_encode([
                                                        'id'               => (int)$item['id'],
                                                        'inventory_status' => $item['inventory_status'],
                                                        'product_id'       => (int)$item['product_id'],
                                                        'item_name'        => $item['display_name'],
                                                        'category'         => $item['display_category'],
                                                        'variation'        => $itemVariation,
                                                        'stock'            => (int)$item['stock'],
                                                        'item_condition'   => $item['item_condition'],
                                                        'reason_damaged'   => $item['reason_damaged'],
                                                        'delivery_source'  => $item['delivery_source'] ?? ''
                                                    ])) ?>)">
                                                <span class="material-symbols-outlined text-lg">edit</span>
                                            </button>
                                            <button type="button"
                                                    class="p-2 text-slate-400 hover:text-amber-600 hover:bg-amber-50 rounded-xl transition"
                                                    title="Archive Record"
                                                    onclick="confirmArchiveDamaged(<?= (int)$item['id'] ?>)">
                                                <span class="material-symbols-outlined text-lg">archive</span>
                                            </button>
                                        <?php else: ?>
                                            <button type="button"
                                                    class="p-2 text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 rounded-xl transition"
                                                    title="Restore to Active"
                                                    onclick="confirmRestoreDamaged(<?= (int)$item['id'] ?>)">
                                                <span class="material-symbols-outlined text-lg">unarchive</span>
                                            </button>
                                            <button type="button"
                                                    class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-xl transition"
                                                    title="Delete Permanently"
                                                    onclick="confirmPermanentDelete(<?= (int)$item['id'] ?>, '<?= $item['inventory_status'] ?>')">
                                                <span class="material-symbols-outlined text-lg">delete_forever</span>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                            <?php if ($hasReplacement): ?>
                            <!-- REPLACEMENT ITEM EXPANDABLE ROW -->
                            <tr id="<?= $rowId ?>" class="hidden bg-[#EC1760]/5 border-t border-[#EC1760]/15 text-sm">
                                <td colspan="6" class="px-6 py-0">
                                    <div class="py-4 flex items-start gap-6">
                                        <!-- Arrow connector -->
                                        <div class="flex flex-col items-center pt-3 shrink-0">
                                            <div class="w-5 h-5 rounded-full bg-[#EC1760] flex items-center justify-center">
                                                <span class="material-symbols-outlined text-white text-[13px]">arrow_downward</span>
                                            </div>
                                            <div class="w-0.5 h-4 bg-[#EC1760]/40"></div>
                                            <div class="w-5 h-5 rounded-full bg-[#EC1760] flex items-center justify-center">
                                                <span class="material-symbols-outlined text-white text-[13px]">swap_horiz</span>
                                            </div>
                                        </div>

                                        <!-- Replacement item card -->
                                        <div class="flex-1 bg-white border border-[#EC1760]/25 rounded-2xl p-4 shadow-sm">
                                            <p class="text-[10px] font-bold text-[#EC1760] uppercase tracking-widest mb-3 flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[13px]">published_with_changes</span>
                                                Replacement Item
                                            </p>
                                            <div class="flex items-center gap-4">
                                                <div class="w-12 h-12 rounded-xl bg-slate-100 overflow-hidden shrink-0 border border-slate-200">
                                                    <img src="<?= e($item['repl_image_url'] ?: 'assets/images/placeholder.png') ?>"
                                                         class="w-full h-full object-cover"
                                                         onerror="this.onerror=null;this.src='assets/images/placeholder.png';">
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <h5 class="font-bold text-slate-900 text-sm"><?= e($item['repl_name']) ?></h5>
                                                    <div class="flex flex-wrap gap-1.5 mt-1">
                                                        <span class="text-[10px] font-bold px-2 py-0.5 bg-[#EC1760]/10 text-[#EC1760] rounded-md uppercase tracking-wider">
                                                            <?= e($item['repl_category'] ?? 'General') ?>
                                                        </span>
                                                        <?php if (!empty($replVariation)): ?>
                                                            <span class="text-[10px] font-semibold px-2 py-0.5 bg-purple-50 text-purple-700 rounded-md">
                                                                <?= e($replVariation) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                        <span class="text-[10px] font-semibold px-2 py-0.5 bg-slate-100 text-slate-600 rounded-md">
                                                            Qty: <?= (int)$item['replacement_qty'] ?>
                                                        </span>
                                                        <?php if (!empty($item['replacement_date'])): ?>
                                                            <span class="text-[10px] text-slate-400 flex items-center gap-1">
                                                                <span class="material-symbols-outlined text-[12px]">schedule</span>
                                                                <?= date('M j, Y g:i A', strtotime($item['replacement_date'])) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="shrink-0 text-right">
                                                    <?php if (!empty($item['source_transaction']) && $item['source_transaction'] !== 'Walk-in'): ?>
                                                        <div class="text-[10px] text-slate-500 mt-1">Order #<?= e($item['source_transaction']) ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>

                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalFiltered > 0): ?>
            <!-- PAGINATION FOOTER -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                <!-- Left: record count -->
                <p class="text-xs text-slate-500 font-medium shrink-0">
                    Showing
                    <span class="font-bold text-slate-700"><?= number_format($offset + 1) ?></span>
                    –
                    <span class="font-bold text-slate-700"><?= number_format(min($offset + $perPage, $totalFiltered)) ?></span>
                    of
                    <span class="font-bold text-slate-700"><?= number_format($totalFiltered) ?></span>
                    records
                </p>

                <!-- Right: rows-per-page + page buttons -->
                <div class="flex items-center gap-3 flex-wrap justify-center">
                    <!-- Rows per page -->
                    <div class="flex items-center gap-1.5">
                        <label class="text-xs text-slate-500 font-semibold whitespace-nowrap">Rows per page:</label>
                        <select onchange="setPerPage(this.value)"
                                class="text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 outline-none focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] cursor-pointer">
                            <?php foreach ([10,25,50] as $opt): ?>
                                <option value="<?= $opt ?>" <?= $opt === $perPage ? 'selected' : '' ?>><?= $opt ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Page navigation -->
                    <div class="flex items-center gap-1">
                        <!-- Previous -->
                        <button onclick="goToPage(<?= $page - 1 ?>)" <?= $page <= 1 ? 'disabled' : '' ?>
                                class="px-2.5 py-1.5 rounded-lg text-xs font-bold border transition-all
                                       <?= $page <= 1 ? 'bg-slate-50 border-slate-100 text-slate-300 cursor-not-allowed' : 'bg-white border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                            <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                        </button>

                        <?php
                        // Smart page window: always show first, last, current ±2, with ellipsis
                        $window = [];
                        for ($p = 1; $p <= $totalPages; $p++) {
                            if ($p === 1 || $p === $totalPages || abs($p - $page) <= 2) {
                                $window[] = $p;
                            }
                        }
                        $prev = null;
                        foreach ($window as $p):
                            if ($prev !== null && $p - $prev > 1): ?>
                                <span class="px-1.5 text-xs text-slate-400 font-bold">…</span>
                            <?php endif; ?>
                            <button onclick="goToPage(<?= $p ?>)"
                                    class="min-w-[30px] px-2 py-1.5 rounded-lg text-xs font-bold border transition-all
                                           <?= $p === $page
                                               ? 'bg-[#EC1760] text-white border-[#EC1760] shadow-sm shadow-[#EC1760]/30'
                                               : 'bg-white border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                                <?= $p ?>
                            </button>
                        <?php $prev = $p; endforeach; ?>

                        <!-- Next -->
                        <button onclick="goToPage(<?= $page + 1 ?>)" <?= $page >= $totalPages ? 'disabled' : '' ?>
                                class="px-2.5 py-1.5 rounded-lg text-xs font-bold border transition-all
                                       <?= $page >= $totalPages ? 'bg-slate-50 border-slate-100 text-slate-300 cursor-not-allowed' : 'bg-white border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                            <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
    exit;
}

// Fetch all active products for the modal dropdown (grouped with variation info)
$prods = fetch_all($pdo, "
    SELECT id, name, category, color, size, price, stock_quantity, product_id_code 
    FROM products 
    WHERE is_archived = 0 
    ORDER BY LOWER(name) ASC, LOWER(color) ASC, LOWER(size) ASC
");

$skeletonType = 'table';
render_head('Damaged Inventory | Betty Threads');
render_sidebar('damaged_inventory.php');
?>

<main class="content-shell">
    <?php render_topbar('Search damaged items...', true); ?>

    <div class="p-6 xl:p-8 max-w-[1400px] mx-auto">
        <?php render_flash(); ?>

        <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-8 gap-6">
            <div>
                <h2 class="font-headline text-4xl xl:text-5xl font-bold tracking-tight text-slate-900">
                    Damaged Items Management
                </h2>
                <p class="text-secondary text-sm mt-1"></p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="actions/export_damaged_excel_template.php"
                   id="btnDownloadDamagedExcelTemplate"
                   title="Download current inventory products template formatted for damaged entry"
                   class="inline-flex items-center gap-1.5 border-2 border-slate-300 text-slate-700 hover:border-[#EC1760] hover:text-[#EC1760] bg-white font-semibold px-4 py-2.5 rounded-xl shadow-xs transition text-xs cursor-pointer">
                    <span class="material-symbols-outlined text-base">download</span>
                    <span>Download Template</span>
                </a>

                <button type="button"
                   id="btnOpenImportDamagedModal"
                   onclick="openImportDamagedModal()"
                   title="Upload edited Excel/CSV spreadsheet to record multiple damaged items"
                   class="inline-flex items-center gap-1.5 border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white bg-white font-semibold px-4 py-2.5 rounded-xl shadow-xs transition text-xs cursor-pointer">
                    <span class="material-symbols-outlined text-base">upload_file</span>
                    <span>Import Excel</span>
                </button>

                <button
                    type="button"
                    class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-5 py-2.5 rounded-xl shadow-md shadow-[#EC1760]/30 hover:scale-[1.02] active:scale-95 transition-all flex items-center gap-1.5 text-xs"
                    onclick="openDamagedModal()">
                    <span class="material-symbols-outlined text-base">add_alert</span>
                    <span>Record Damaged Item</span>
                </button>
            </div>
        </div>

        <!-- STATS CARDS -->
        <div id="statsCardsContainer" class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-8">
            <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-100 flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-2xl">assignment_late</span>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Total Active Records</p>
                    <h3 class="text-2xl font-bold text-slate-900"><?= $totalCount ?> <span class="text-xs font-normal text-slate-400">Items</span></h3>
                </div>
            </div>

            <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-100 flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-2xl">sync</span>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Deducted from Inventory</p>
                    <h3 class="text-2xl font-bold text-slate-900"><?= $inInventoryCount ?> <span class="text-xs font-normal text-slate-400">Records</span></h3>
                </div>
            </div>

            <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-100 flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-2xl">local_shipping</span>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Newly Delivered (Pre-Entry)</p>
                    <h3 class="text-2xl font-bold text-slate-900"><?= $notInInventoryCount ?> <span class="text-xs font-normal text-slate-400">Records</span></h3>
                </div>
            </div>
        </div>

        <div id="filtersAndTableContainer">
            <!-- FILTERS: Inventory Status & Categories -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
                <!-- Inventory Status Tabs -->
                <div class="flex flex-wrap gap-2">
                    <a href="?status=<?= urlencode($statusFilter) ?>&inv_status=all&category=<?= urlencode($categoryFilter) ?>&q=<?= urlencode($searchQuery) ?>" 
                       data-damaged-filter="inv_status" data-filter-value="all"
                       class="px-4 py-2 rounded-xl text-xs font-bold transition-all <?= $inventoryStatusFilter === 'all' ? 'bg-[#EC1760] text-white shadow-md shadow-[#EC1760]/25' : 'bg-white text-slate-600 border border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                        All Sources
                    </a>
                    <a href="?status=<?= urlencode($statusFilter) ?>&inv_status=in_inventory&category=<?= urlencode($categoryFilter) ?>&q=<?= urlencode($searchQuery) ?>" 
                       data-damaged-filter="inv_status" data-filter-value="in_inventory"
                       class="px-4 py-2 rounded-xl text-xs font-bold transition-all <?= $inventoryStatusFilter === 'in_inventory' ? 'bg-[#EC1760] text-white shadow-md shadow-[#EC1760]/25' : 'bg-white text-slate-600 border border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                        In Inventory (Stock Deducted)
                    </a>
                    <a href="?status=<?= urlencode($statusFilter) ?>&inv_status=not_in_inventory&category=<?= urlencode($categoryFilter) ?>&q=<?= urlencode($searchQuery) ?>" 
                       data-damaged-filter="inv_status" data-filter-value="not_in_inventory"
                       class="px-4 py-2 rounded-xl text-xs font-bold transition-all <?= $inventoryStatusFilter === 'not_in_inventory' ? 'bg-[#EC1760] text-white shadow-md shadow-[#EC1760]/25' : 'bg-white text-slate-600 border border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                        Not Yet in Inventory (New Deliveries)
                    </a>
                </div>

                <!-- Bin Status Toggle -->
                <div class="flex items-center gap-2">
                    <a href="?status=Available&inv_status=<?= urlencode($inventoryStatusFilter) ?>" 
                       data-damaged-filter="status" data-filter-value="Available"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-semibold <?= $statusFilter === 'Available' ? 'bg-[#EC1760]/10 text-[#EC1760] font-bold border border-[#EC1760]/30' : 'text-slate-500 hover:text-slate-900' ?>">
                       Active Records
                    </a>
                    <span class="text-slate-300">|</span>
                    <a href="?status=Archived&inv_status=<?= urlencode($inventoryStatusFilter) ?>" 
                       data-damaged-filter="status" data-filter-value="Archived"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-semibold <?= $statusFilter === 'Archived' ? 'bg-[#EC1760]/10 text-[#EC1760] font-bold border border-[#EC1760]/30' : 'text-slate-500 hover:text-slate-900' ?>">
                       Archive Bin
                    </a>
                </div>
            </div>

            <!-- CATEGORY TABS -->
            <div class="flex flex-wrap gap-2 mb-6">
                <a href="?status=<?= urlencode($statusFilter) ?>&inv_status=<?= urlencode($inventoryStatusFilter) ?>&category=all&q=<?= urlencode($searchQuery) ?>" 
                   data-damaged-filter="category" data-filter-value="all"
                   class="px-4 py-1.5 rounded-full text-xs font-semibold transition-all <?= $categoryFilter === 'all' ? 'bg-[#EC1760] text-white shadow-sm' : 'bg-white text-slate-500 border border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                    All Categories
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="?status=<?= urlencode($statusFilter) ?>&inv_status=<?= urlencode($inventoryStatusFilter) ?>&category=<?= urlencode($cat['name']) ?>&q=<?= urlencode($searchQuery) ?>" 
                       data-damaged-filter="category" data-filter-value="<?= e($cat['name']) ?>"
                       class="px-4 py-1.5 rounded-full text-xs font-semibold transition-all <?= $categoryFilter === $cat['name'] ? 'bg-[#EC1760] text-white shadow-sm' : 'bg-white text-slate-500 border border-slate-200 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                        <?= e($cat['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- TABLE -->
            <div class="bg-white rounded-[2rem] shadow-xl shadow-slate-200/50 border border-slate-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/50 border-b border-slate-100 text-slate-500">
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider">Item Details</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider">Inventory Status & Source</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider">Condition / Reason</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-center">Damaged Qty</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-center">Status</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($damaged_items)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-20 text-center text-slate-400">
                                        <span class="material-symbols-outlined text-6xl mb-4 block opacity-20">inventory_2</span>
                                        No damaged records found for the selected criteria.
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($damaged_items as $item): ?>
                                <?php
                                $isInInventory   = ($item['inventory_status'] === 'In Inventory');
                                $itemVariation   = $item['variation'] ?: (($item['p_color'] && $item['p_color'] !== 'N/A') ? $item['p_color'] : ($item['p_size'] ?? ''));
                                $hasReplacement  = !empty($item['replacement_product_id']) && !empty($item['repl_name']);
                                $replVariation   = '';
                                if ($hasReplacement) {
                                    $parts = [];
                                    if (!empty($item['repl_color']) && $item['repl_color'] !== 'N/A') $parts[] = $item['repl_color'];
                                    if (!empty($item['repl_size'])  && $item['repl_size']  !== 'N/A') $parts[] = $item['repl_size'];
                                    $replVariation = implode(', ', $parts);
                                }
                                $rowId = 'dmgrow_' . (int)$item['id'];
                                ?>
                                <!-- MAIN DAMAGED ROW -->
                                <tr class="hover:bg-slate-50/80 transition-colors group text-sm" data-search-row>
                                    <!-- Item Details -->
                                    <td class="px-6 py-5">
                                        <div class="flex items-center gap-4">
                                            <div class="w-14 h-14 rounded-2xl bg-slate-100 overflow-hidden shrink-0 border border-slate-200">
                                                <img src="<?= e($item['image_url'] ?: 'assets/images/placeholder.png') ?>"
                                                     class="w-full h-full object-cover"
                                                     onerror="this.onerror=null;this.src='assets/images/placeholder.png';">
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5 mb-0.5">
                                                    <span class="text-[9px] font-bold px-1.5 py-0.5 bg-red-100 text-red-600 rounded uppercase tracking-wider">Damaged</span>
                                                </div>
                                                <h4 class="font-bold text-slate-900 line-clamp-1"><?= e($item['display_name']) ?></h4>
                                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                                    <span class="text-[10px] font-bold px-2 py-0.5 bg-slate-100 text-slate-600 rounded-md uppercase tracking-wider">
                                                        <?= e($item['display_category']) ?>
                                                    </span>
                                                    <?php if (!empty($itemVariation)): ?>
                                                        <span class="text-[10px] font-semibold px-2 py-0.5 bg-purple-50 text-purple-700 rounded-md">
                                                            <?= e($itemVariation) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                    <span class="text-[10px] text-slate-400 flex items-center gap-1 ml-1">
                                                        <span class="material-symbols-outlined text-[12px]">calendar_today</span>
                                                        <?= date('M j, Y', strtotime($item['created_at'])) ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Inventory Status & Source -->
                                    <td class="px-6 py-5">
                                        <div>
                                            <?php if ($isInInventory): ?>
                                                <span class="text-xs font-semibold text-slate-800">Existing Inventory</span>
                                                <div class="text-[11px] text-slate-500 mt-1">
                                                    Deducted from stock
                                                    <?php if ($item['product_id']): ?>
                                                        (Current: <strong class="text-slate-800"><?= (int)$item['current_inventory_stock'] ?></strong> avail.)
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-xs font-semibold text-slate-800">Pre-Inventory Record</span>
                                                <div class="text-[11px] text-slate-500 mt-1">Newly delivered item (zero deduction)</div>
                                            <?php endif; ?>
                                            <?php if (!empty($item['delivery_source'])): ?>
                                                <div class="text-[11px] text-slate-600 mt-1 font-medium">
                                                    <span class="text-slate-400 font-bold uppercase tracking-wider text-[9px]">Source:</span>
                                                    <?= e($item['delivery_source']) ?>
                                                </div>
                                            <?php elseif (!empty($item['source_transaction']) && $item['source_transaction'] !== 'Walk-in'): ?>
                                                <div class="text-[11px] text-[#EC1760] mt-1 font-bold">Order #<?= e($item['source_transaction']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- Condition / Reason -->
                                    <td class="px-6 py-5">
                                        <div class="max-w-[260px]">
                                            <span class="inline-block px-2 py-0.5 bg-red-50 text-red-600 border border-red-100 text-[10px] font-bold rounded uppercase tracking-wider mb-1">
                                                <?= e($item['item_condition'] ?: 'Damaged') ?>
                                            </span>
                                            <p class="text-xs text-slate-600 line-clamp-2 italic leading-relaxed">
                                                "<?= e($item['reason_damaged'] ?: 'No description provided') ?>"
                                            </p>
                                        </div>
                                    </td>

                                    <!-- Qty -->
                                    <td class="px-6 py-5 text-center">
                                        <span class="font-bold text-base text-slate-800"><?= (int)$item['stock'] ?></span>
                                        <span class="text-[10px] text-slate-400 block uppercase">Units</span>
                                        <?php if ($hasReplacement): ?>
                                            <button type="button"
                                                    onclick="toggleReplacement('<?= $rowId ?>')"
                                                    class="mt-1.5 flex items-center gap-0.5 text-[10px] font-bold text-[#EC1760] hover:text-[#d61355] mx-auto transition"
                                                    title="Toggle replacement item">
                                                <span class="material-symbols-outlined text-[13px]">swap_horiz</span>
                                                Replaced
                                            </button>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Status -->
                                    <td class="px-6 py-5 text-center">
                                        <?php
                                        $statusClass = [
                                            'Available' => 'bg-emerald-50 text-emerald-600 border-emerald-200',
                                            'Sold'      => 'bg-slate-100 text-slate-600 border-slate-200',
                                            'Archived'  => 'bg-red-50 text-red-600 border-red-200'
                                        ][$item['status']] ?? 'bg-slate-100 text-slate-600 border-slate-200';
                                        ?>
                                        <span class="px-3 py-1 rounded-full text-[10px] font-bold border <?= $statusClass ?>">
                                            <?= strtoupper($item['status']) ?>
                                        </span>
                                    </td>

                                    <!-- Actions -->
                                    <td class="px-6 py-5 text-right whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <?php if ($item['status'] === 'Available'): ?>
                                                <button type="button"
                                                        class="p-2 text-slate-400 hover:text-[#EC1760] hover:bg-[#EC1760]/10 rounded-xl transition"
                                                        title="Edit Record"
                                                        onclick="editDamagedRecord(<?= htmlspecialchars(json_encode([
                                                            'id'               => (int)$item['id'],
                                                            'inventory_status' => $item['inventory_status'],
                                                            'product_id'       => (int)$item['product_id'],
                                                            'item_name'        => $item['display_name'],
                                                            'category'         => $item['display_category'],
                                                            'variation'        => $itemVariation,
                                                            'stock'            => (int)$item['stock'],
                                                            'item_condition'   => $item['item_condition'],
                                                            'reason_damaged'   => $item['reason_damaged'],
                                                            'delivery_source'  => $item['delivery_source'] ?? ''
                                                        ])) ?>)">
                                                    <span class="material-symbols-outlined text-lg">edit</span>
                                                </button>
                                                <button type="button"
                                                        class="p-2 text-slate-400 hover:text-amber-600 hover:bg-amber-50 rounded-xl transition"
                                                        title="Archive Record"
                                                        onclick="confirmArchiveDamaged(<?= (int)$item['id'] ?>)">
                                                    <span class="material-symbols-outlined text-lg">archive</span>
                                                </button>
                                            <?php else: ?>
                                                <button type="button"
                                                        class="p-2 text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 rounded-xl transition"
                                                        title="Restore to Active"
                                                        onclick="confirmRestoreDamaged(<?= (int)$item['id'] ?>)">
                                                    <span class="material-symbols-outlined text-lg">unarchive</span>
                                                </button>
                                                <button type="button"
                                                        class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-xl transition"
                                                        title="Delete Permanently"
                                                        onclick="confirmPermanentDelete(<?= (int)$item['id'] ?>, '<?= $item['inventory_status'] ?>')">
                                                    <span class="material-symbols-outlined text-lg">delete_forever</span>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>

                                <?php if ($hasReplacement): ?>
                                <!-- REPLACEMENT ITEM EXPANDABLE ROW -->
                                <tr id="<?= $rowId ?>" class="hidden bg-[#EC1760]/5 border-t border-[#EC1760]/15 text-sm">
                                    <td colspan="6" class="px-6 py-0">
                                        <div class="py-4 flex items-start gap-6">
                                            <!-- Arrow connector -->
                                            <div class="flex flex-col items-center pt-3 shrink-0">
                                                <div class="w-5 h-5 rounded-full bg-[#EC1760] flex items-center justify-center">
                                                    <span class="material-symbols-outlined text-white text-[13px]">arrow_downward</span>
                                                </div>
                                                <div class="w-0.5 h-4 bg-[#EC1760]/40"></div>
                                                <div class="w-5 h-5 rounded-full bg-[#EC1760] flex items-center justify-center">
                                                    <span class="material-symbols-outlined text-white text-[13px]">swap_horiz</span>
                                                </div>
                                            </div>

                                            <!-- Replacement item card -->
                                            <div class="flex-1 bg-white border border-[#EC1760]/25 rounded-2xl p-4 shadow-sm">
                                                <p class="text-[10px] font-bold text-[#EC1760] uppercase tracking-widest mb-3 flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-[13px]">published_with_changes</span>
                                                    Replacement Item
                                                </p>
                                                <div class="flex items-center gap-4">
                                                    <div class="w-12 h-12 rounded-xl bg-slate-100 overflow-hidden shrink-0 border border-slate-200">
                                                        <img src="<?= e($item['repl_image_url'] ?: 'assets/images/placeholder.png') ?>"
                                                             class="w-full h-full object-cover"
                                                             onerror="this.onerror=null;this.src='assets/images/placeholder.png';">
                                                    </div>
                                                    <div class="flex-1 min-w-0">
                                                        <h5 class="font-bold text-slate-900 text-sm"><?= e($item['repl_name']) ?></h5>
                                                        <div class="flex flex-wrap gap-1.5 mt-1">
                                                            <span class="text-[10px] font-bold px-2 py-0.5 bg-[#EC1760]/10 text-[#EC1760] rounded-md uppercase tracking-wider">
                                                                <?= e($item['repl_category'] ?? 'General') ?>
                                                            </span>
                                                            <?php if (!empty($replVariation)): ?>
                                                                <span class="text-[10px] font-semibold px-2 py-0.5 bg-purple-50 text-purple-700 rounded-md">
                                                                    <?= e($replVariation) ?>
                                                                </span>
                                                            <?php endif; ?>
                                                            <span class="text-[10px] font-semibold px-2 py-0.5 bg-slate-100 text-slate-600 rounded-md">
                                                                Qty: <?= (int)$item['replacement_qty'] ?>
                                                            </span>
                                                            <?php if (!empty($item['replacement_date'])): ?>
                                                                <span class="text-[10px] text-slate-400 flex items-center gap-1">
                                                                    <span class="material-symbols-outlined text-[12px]">schedule</span>
                                                                    <?= date('M j, Y g:i A', strtotime($item['replacement_date'])) ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <div class="shrink-0 text-right">
                                                        <?php if (!empty($item['source_transaction']) && $item['source_transaction'] !== 'Walk-in'): ?>
                                                            <div class="text-[10px] text-slate-500 mt-1">Order #<?= e($item['source_transaction']) ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endif; ?>

                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- ── IMPORT DAMAGED ITEMS EXCEL/CSV MODAL ──────────────────────────────── -->
<div id="importDamagedModal" onclick="if(event.target === this) closeImportDamagedModal()" class="modal-shell fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/60 p-3 sm:p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="importDamagedModalTitle">
    <div class="w-full max-w-lg bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-200 animate-in zoom-in-95 duration-150">
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-white">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-pink-50 text-[#EC1760] flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">upload_file</span>
                </div>
                <div>
                    <h3 id="importDamagedModalTitle" class="font-headline text-base font-bold text-slate-900">Import Damaged Items from Excel / CSV</h3>
                    <p class="text-slate-400 text-xs">Record multiple damaged products and deduct inventory stock automatically</p>
                </div>
            </div>
            <button type="button" onclick="closeImportDamagedModal()"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>

        <!-- Modal Body -->
        <form id="importDamagedForm" action="actions/import_damaged_excel.php" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            <input type="hidden" name="ajax" value="1">

            <!-- Step instruction cards -->
            <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-xs text-slate-600 space-y-2">
                <div class="flex items-start gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-[#EC1760] text-white font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">1</span>
                    <div>
                        <p class="font-semibold text-slate-800">Download formatted products template</p>
                        <p class="text-slate-500 mt-0.5">Click <a href="actions/export_damaged_excel_template.php" class="text-[#EC1760] font-bold hover:underline inline-flex items-center gap-0.5"><span class="material-symbols-outlined text-[13px]">download</span> Download Template</a> to obtain a pre-populated spreadsheet with your product IDs, names, and variations.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 pt-1 border-t border-slate-200/60">
                    <span class="w-5 h-5 rounded-full bg-[#EC1760] text-white font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">2</span>
                    <div>
                        <p class="font-semibold text-slate-800">Fill in Damaged Quantities &amp; Condition</p>
                        <p class="text-slate-500 mt-0.5">Specify <strong>Damaged Quantity</strong>, <strong>Damage Condition</strong> (e.g. Torn / Cut, Defective, Stained), and <strong>Description</strong>. Save as <strong>.xlsx, .xls, or .csv</strong>.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 pt-1 border-t border-slate-200/60">
                    <span class="w-5 h-5 rounded-full bg-[#EC1760] text-white font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">3</span>
                    <div>
                        <p class="font-semibold text-slate-800">Automatic Stock Deduction &amp; Sync</p>
                        <p class="text-slate-500 mt-0.5">The system validates all lines, records each entry, and automatically deducts the damaged quantities from inventory stock.</p>
                    </div>
                </div>
            </div>

            <!-- Drag & Drop / File Input Zone -->
            <div>
                <label class="form-label text-xs font-bold text-slate-700 block mb-1.5">Choose Edited Excel/CSV File</label>
                <div id="importDamagedDropZone" class="border-2 border-dashed border-slate-300 hover:border-[#EC1760] bg-slate-50/50 hover:bg-pink-50/20 rounded-2xl p-6 text-center transition cursor-pointer flex flex-col items-center justify-center gap-2">
                    <div class="w-12 h-12 rounded-2xl bg-pink-100 text-[#EC1760] flex items-center justify-center">
                        <span class="material-symbols-outlined text-2xl">table_view</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-800" id="importDamagedFileNameDisplay">Click to browse or drag and drop your file here</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Supports: .xlsx, .xls, .csv (Max 15MB)</p>
                    </div>
                    <input type="file" id="importDamagedFileInput" name="excel_file" accept=".xls,.xlsx,.csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv,text/plain" class="hidden" required>
                </div>
            </div>

            <!-- Upload progress / status message -->
            <div id="importDamagedStatusBox" class="hidden rounded-xl p-3 text-xs font-semibold"></div>

            <!-- Modal Footer Buttons -->
            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="closeImportDamagedModal()"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold text-xs hover:bg-slate-100 transition">
                    Cancel
                </button>
                <button type="submit" id="btnSubmitImportDamagedExcel"
                        class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-2.5 px-6 rounded-xl shadow-md shadow-[#EC1760]/20 hover:scale-[1.02] active:scale-95 transition-transform flex items-center gap-1.5 text-xs disabled:opacity-50 disabled:cursor-not-allowed">
                    <span class="material-symbols-outlined text-base">sync</span>
                    <span>Upload &amp; Record Damaged Items</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- RECORD / EDIT DAMAGED ITEM MODAL -->
<div id="damagedModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-950/60 px-4 backdrop-blur-xs">
    <div class="w-full max-w-2xl rounded-3xl bg-white shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-200 flex flex-col max-h-[90vh]">
        <div class="flex items-center justify-between px-6 py-5 border-b border-slate-100 bg-slate-50/50 shrink-0">
            <div>
                <h3 class="text-xl font-bold text-slate-900" id="modalTitle">Record Damaged Item</h3>
                <p class="text-xs text-slate-500 mt-0.5">Deduct damaged items from inventory stock.</p>
            </div>
            <button type="button" onclick="closeDamagedModal()" class="w-8 h-8 rounded-full bg-slate-200/60 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-lg leading-none transition">&times;</button>
        </div>

        <form id="damagedModalForm" action="actions/save_damaged_item.php" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 overflow-y-auto flex-1">
            <input type="hidden" name="id" id="itemId" value="">
            <input type="hidden" name="inventory_status" id="inventoryStatusInput" value="In Inventory">

            <!-- CONTAINER FOR MULTIPLE DAMAGED ITEM ENTRIES -->
            <div id="damagedEntriesContainer" class="space-y-4"></div>

            <!-- ADD ANOTHER ITEM BUTTON (Hidden in Edit Mode) -->
            <div id="addAnotherItemWrapper" class="pt-1">
                <button type="button" id="btnAddAnotherItem" onclick="addDamagedItemEntry()" 
                        class="w-full py-2.5 px-4 rounded-xl border-2 border-dashed border-[#EC1760]/30 hover:border-[#EC1760] text-[#EC1760] bg-[#EC1760]/5 hover:bg-[#EC1760]/10 font-bold text-xs transition flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-lg">add_circle</span>
                    + Add Another Item
                </button>
            </div>

            <!-- ACTIONS -->
            <div class="flex gap-3 pt-3 border-t border-slate-100">
                <button type="submit" id="saveDamagedSubmitBtn" class="flex-1 py-3.5 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold rounded-2xl transition-all shadow-lg shadow-[#EC1760]/30 hover:scale-[1.01] active:scale-95 flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-xl">check</span>
                    <span id="saveDamagedSubmitBtnText">Save Record</span>
                </button>
                <button type="button" onclick="closeDamagedModal()" class="flex-1 py-3.5 bg-white border-2 border-[#EC1760] text-[#EC1760] font-bold rounded-2xl hover:bg-[#EC1760] hover:text-white transition-all hover:scale-[1.01] active:scale-95 flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-xl">close</span>
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Toggle replacement item row visibility
function toggleReplacement(rowId) {
    const row = document.getElementById(rowId);
    if (!row) return;
    row.classList.toggle('hidden');
}

// Toast notification helper
if (typeof window.showToast === 'undefined') {
    window.showToast = function(msg, type = 'success') {
        const t = document.createElement('div');
        t.className = 'fixed bottom-6 right-6 z-[200] px-5 py-3 rounded-xl shadow-xl text-white text-sm font-semibold transition-all '
            + (type === 'error' ? 'bg-red-500' : 'bg-emerald-500');
        t.textContent = msg;
        document.body.appendChild(t);
        setTimeout(() => t.remove(), 3500);
    };
}

let activeDamagedFilters = {
    status:    '<?= addslashes($statusFilter) ?>',
    inv_status:'<?= addslashes($inventoryStatusFilter) ?>',
    category:  '<?= addslashes($categoryFilter) ?>',
    q:         '<?= addslashes($searchQuery) ?>',
    date_from: '<?= addslashes($dateFrom) ?>',
    date_to:   '<?= addslashes($dateTo) ?>',
    page:      '<?= (int)$page ?>',
    per_page:  '<?= (int)$perPage ?>'
};

function getDamagedQueryString(overrideParams = {}) {
    const params = new URLSearchParams({ ...activeDamagedFilters, ...overrideParams });
    return params.toString();
}

function refreshDamagedList(updateHistory = true) {
    const qs = getDamagedQueryString();
    if (updateHistory) {
        const newUrl = 'damaged_inventory.php?' + qs;
        window.history.pushState(activeDamagedFilters, '', newUrl);
    }

    const partialUrl = 'damaged_inventory.php?' + qs + '&ajax_partial=1';
    return fetch(partialUrl, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.text())
    .then(html => {
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');

        const newStats = doc.getElementById('statsCardsContainer');
        const currentStats = document.getElementById('statsCardsContainer');
        if (newStats && currentStats) {
            currentStats.innerHTML = newStats.innerHTML;
        }

        const newFiltersAndTable = doc.getElementById('filtersAndTableContainer');
        const currentFiltersAndTable = document.getElementById('filtersAndTableContainer');
        if (newFiltersAndTable && currentFiltersAndTable) {
            currentFiltersAndTable.innerHTML = newFiltersAndTable.innerHTML;
        }

        // Re-sync date pickers after AJAX reload (they are rendered server-side but values come from activeDamagedFilters)
        const dfFrom = document.getElementById('filterDateFrom');
        const dfTo   = document.getElementById('filterDateTo');
        if (dfFrom) dfFrom.value = activeDamagedFilters.date_from || '';
        if (dfTo)   dfTo.value   = activeDamagedFilters.date_to   || '';

        // Keep search input in sync if necessary
        const searchInput = document.querySelector('[data-search-input]');
        if (searchInput && activeDamagedFilters.q !== undefined && searchInput.value !== activeDamagedFilters.q) {
            searchInput.value = activeDamagedFilters.q;
        }
    })
    .catch(err => {
        console.error('Failed to reload damaged inventory partial:', err);
        showToast('Error updating damaged inventory view.', 'error');
    });
}

// Handle browser Back / Forward buttons without full reload
window.addEventListener('popstate', (e) => {
    if (e.state) {
        activeDamagedFilters = { ...e.state };
    } else {
        const sp = new URLSearchParams(window.location.search);
        activeDamagedFilters = {
            status:    sp.get('status')    || 'Available',
            inv_status:sp.get('inv_status')|| 'all',
            category:  sp.get('category') || 'all',
            q:         sp.get('q')        || '',
            date_from: sp.get('date_from')|| '',
            date_to:   sp.get('date_to')  || '',
            page:      sp.get('page')     || '1',
            per_page:  sp.get('per_page') || '10'
        };
    }
    refreshDamagedList(false);
});

// ── Pagination helpers ────────────────────────────────────────────────────────
function goToPage(p) {
    activeDamagedFilters.page = String(p);
    refreshDamagedList(true);
}
function setPerPage(n) {
    activeDamagedFilters.per_page = String(n);
    activeDamagedFilters.page = '1'; // reset to first page
    refreshDamagedList(true);
}

// ── Date filter helpers ───────────────────────────────────────────────────────
function padDate(d) { return String(d).padStart(2,'0'); }
function todayStr()  { const n=new Date(); return n.getFullYear()+'-'+padDate(n.getMonth()+1)+'-'+padDate(n.getDate()); }
function offsetDay(days) {
    const n = new Date();
    n.setDate(n.getDate() + days);
    return n.getFullYear()+'-'+padDate(n.getMonth()+1)+'-'+padDate(n.getDate());
}
function firstOfMonth() {
    const n = new Date();
    return n.getFullYear()+'-'+padDate(n.getMonth()+1)+'-01';
}

function applyDatePreset(preset) {
    let from = '', to = '';
    const today = todayStr();
    if (preset === 'today')     { from = today;          to = today; }
    if (preset === 'last7')     { from = offsetDay(-6);  to = today; }
    if (preset === 'thisMonth') { from = firstOfMonth(); to = today; }
    activeDamagedFilters.date_from = from;
    activeDamagedFilters.date_to   = to;
    activeDamagedFilters.page = '1'; // reset on filter change
    refreshDamagedList(true);
}

function clearDateFilter() {
    activeDamagedFilters.date_from = '';
    activeDamagedFilters.date_to   = '';
    activeDamagedFilters.page = '1'; // reset on filter change
    refreshDamagedList(true);
}

// Wire up date picker inputs (use event delegation in case DOM changes after AJAX)
document.addEventListener('change', function(e) {
    const el = e.target;
    if (el.id === 'filterDateFrom') {
        activeDamagedFilters.date_from = el.value || '';
        if (activeDamagedFilters.date_to && activeDamagedFilters.date_from > activeDamagedFilters.date_to) {
            activeDamagedFilters.date_to = activeDamagedFilters.date_from;
        }
        activeDamagedFilters.page = '1';
        refreshDamagedList(true);
    }
    if (el.id === 'filterDateTo') {
        activeDamagedFilters.date_to = el.value || '';
        if (activeDamagedFilters.date_from && activeDamagedFilters.date_to < activeDamagedFilters.date_from) {
            activeDamagedFilters.date_from = activeDamagedFilters.date_to;
        }
        activeDamagedFilters.page = '1';
        refreshDamagedList(true);
    }
});

// Event delegation for filter links (Status, Inventory Source, Category)
document.addEventListener('click', function(e) {
    const filterLink = e.target.closest('[data-damaged-filter]');
    if (!filterLink) return;

    e.preventDefault();
    const filterKey = filterLink.getAttribute('data-damaged-filter');
    const filterVal = filterLink.getAttribute('data-filter-value');

    activeDamagedFilters[filterKey] = filterVal;
    activeDamagedFilters.page = '1'; // reset to page 1 on any filter change
    refreshDamagedList(true);
});

// Realtime search integration via topbar search input
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('[data-search-input]');
    if (searchInput) {
        let debounceTimer = null;
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                activeDamagedFilters.q = searchInput.value.trim();
                activeDamagedFilters.page = '1'; // reset to page 1 on search
                refreshDamagedList(true);
            }, 300);
        });
    }

    // Available options and products data for multi-item dynamic rendering
    window.BT_PRODUCTS_DATA = <?= json_encode(array_map(function($p) {
        $varLabel = [];
        if ($p['color'] && $p['color'] !== 'N/A') $varLabel[] = $p['color'];
        if ($p['size'] && $p['size'] !== 'N/A') $varLabel[] = $p['size'];
        $varText = !empty($varLabel) ? ' [' . implode(', ', $varLabel) . ']' : '';
        return [
            'id'       => (int)$p['id'],
            'name'     => (string)$p['name'],
            'category' => (string)$p['category'],
            'price'    => (float)$p['price'],
            'stock'    => (int)$p['stock_quantity'],
            'varText'  => $varText,
            'label'    => $p['name'] . $varText . ' — Stock: ' . (int)$p['stock_quantity'] . ' (₱' . number_format((float)$p['price'], 2) . ')'
        ];
    }, $prods)) ?>;

    window.BT_CATEGORIES_DATA = <?= json_encode(array_values(array_unique(array_merge(
        ['Threads', 'Accessories', 'Supplies'],
        array_column($categories, 'name')
    )))) ?>;

    window.BT_CONDITIONS_DATA = [
        'Torn / Cut',
        'Slight Stain',
        'Loose Thread',
        'Minor Scratches',
        'Defective Zipper',
        'Crushed Packaging',
        'Defective / Broken',
        'Other'
    ];

    let damagedEntryCounter = 0;

    window.addDamagedItemEntry = function(initialData = null, isEditMode = false) {
        const container = document.getElementById('damagedEntriesContainer');
        if (!container) return;

        const idx = damagedEntryCounter++;
        const currentInvStatus = document.getElementById('inventoryStatusInput')?.value || 'In Inventory';
        const isExisting = (currentInvStatus === 'In Inventory');

        const card = document.createElement('div');
        card.className = 'damaged-item-entry panel p-5 rounded-2xl border border-slate-200/90 shadow-xs space-y-4 bg-white relative transition-all';
        card.dataset.index = idx;

        // Escape HTML helper
        const esc = s => String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');

        // Build product dropdown options
        let prodOptionsHtml = '<option value="">-- Choose Product from Inventory --</option>';
        window.BT_PRODUCTS_DATA.forEach(p => {
            const sel = (initialData && String(initialData.product_id) === String(p.id)) ? ' selected' : '';
            prodOptionsHtml += `<option value="${p.id}" data-name="${esc(p.name)}" data-stock="${p.stock}" data-price="${p.price}"${sel}>${esc(p.label)}</option>`;
        });

        // Build category dropdown options
        let catOptionsHtml = '';
        window.BT_CATEGORIES_DATA.forEach(c => {
            const sel = (initialData && initialData.category === c) ? ' selected' : '';
            catOptionsHtml += `<option value="${esc(c)}"${sel}>${esc(c)}</option>`;
        });

        // Build condition dropdown options
        let condOptionsHtml = '';
        window.BT_CONDITIONS_DATA.forEach(c => {
            const sel = (initialData && initialData.item_condition === c) ? ' selected' : '';
            condOptionsHtml += `<option value="${esc(c)}"${sel}>${esc(c)}</option>`;
        });

        const qtyVal = initialData?.stock ?? 1;
        const reasonVal = initialData?.reason_damaged ?? '';
        const customNameVal = initialData?.custom_name ?? (initialData?.item_name ?? '');
        
        // Parse variation into variation/color and size if composite or separate
        let initVarVal = initialData?.variation ?? '';
        let initSizeVal = initialData?.size ?? '';
        if (initVarVal && !initSizeVal && initVarVal.includes(' / ')) {
            const parts = initVarVal.split(' / ');
            initVarVal = parts[0] || '';
            initSizeVal = parts.slice(1).join(' / ') || '';
        }

        card.innerHTML = `
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-[#EC1760]/10 text-[#EC1760] font-bold text-xs flex items-center justify-center entry-badge">
                        ${container.children.length + 1}
                    </span>
                    <span class="text-xs font-bold text-slate-800 uppercase tracking-wider entry-title">
                        Damaged Item Entry
                    </span>
                </div>
                ${!isEditMode ? `
                    <button type="button" onclick="removeDamagedItemEntry(this)" class="entry-remove-btn text-slate-400 hover:text-rose-600 transition p-1 flex items-center gap-1 text-xs font-semibold rounded-lg hover:bg-rose-50" title="Remove this entry">
                        <span class="material-symbols-outlined text-base">delete</span>
                        <span class="hidden sm:inline">Remove</span>
                    </button>
                ` : ''}
            </div>

            <!-- In Inventory selector -->
            <div class="entry-inventory-sec space-y-1.5">
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Select Product &amp; Variation: *</label>
                <select name="items[${idx}][product_id]" required class="entry-product-select w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl outline-none focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] text-sm">
                    ${prodOptionsHtml}
                </select>
                <div class="entry-stock-hint text-[11px] text-slate-500 font-medium"></div>
            </div>

            <!-- Condition & Quantity -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Damage Condition: *</label>
                    <select name="items[${idx}][item_condition]" class="entry-condition w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl outline-none text-sm">
                        ${condOptionsHtml}
                    </select>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Damaged Quantity: *</label>
                        <span class="entry-max-stock-label text-[11px] font-bold text-slate-400"></span>
                    </div>
                    <input type="number" name="items[${idx}][stock]" value="${qtyVal}" min="1" required 
                           class="entry-stock-input w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl outline-none text-sm font-bold focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760]">
                </div>
            </div>

            <!-- Reason / Description -->
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Damage Reason / Description: *</label>
                <textarea name="items[${idx}][reason_damaged]" rows="2" required 
                          class="entry-reason w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl outline-none text-sm focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760]" 
                          placeholder="Explain what happened and details of the defect...">${esc(reasonVal)}</textarea>
            </div>

            <!-- Proof Photo -->
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Proof Photo / Image (Optional):</label>
                <input type="file" name="items[${idx}][image]" accept="image/*" 
                       class="w-full px-3 py-1.5 border border-slate-200 rounded-xl text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-[#EC1760]/10 file:text-[#EC1760] hover:file:bg-[#EC1760]/20 cursor-pointer">
            </div>
        `;

        container.appendChild(card);

        // Category-specific attribute rules handler for this card
        const catSelect = card.querySelector('.entry-custom-category');
        const varGroup = card.querySelector('.entry-var-group');
        const varLabel = card.querySelector('.entry-var-label');
        const varInput = card.querySelector('.entry-custom-variation');
        const sizeGroup = card.querySelector('.entry-size-group');
        const sizeLabel = card.querySelector('.entry-size-label');
        const sizeInput = card.querySelector('.entry-custom-size');
        const attrsGrid = card.querySelector('.entry-attrs-grid');

        const applyEntryCategoryRules = (cat) => {
            const c = (cat || '').toLowerCase().trim();
            if (sizeLabel) sizeLabel.textContent = 'Size / Length / Dimension';
            if (sizeGroup) sizeGroup.style.display = '';

            if (c === 'threads') {
                // Threads: Show Color / Variation and Size / Length / Dimension
                if (varGroup) varGroup.style.display = '';
                if (varLabel) varLabel.textContent = 'Color / Variation:';
                if (varInput) varInput.placeholder = 'e.g. Crimson Red, Navy Blue, White...';
                if (attrsGrid) {
                    attrsGrid.className = 'grid grid-cols-1 sm:grid-cols-2 gap-3 entry-attrs-grid';
                }
            } else if (c === 'accessories') {
                // Accessories: Show Variation and Size / Length / Dimension (Color in Variation only when applicable)
                if (varGroup) varGroup.style.display = '';
                if (varLabel) varLabel.textContent = 'Variation:';
                if (varInput) varInput.placeholder = 'e.g. Silver, Gold, Plastic, Metal...';
                if (attrsGrid) {
                    attrsGrid.className = 'grid grid-cols-1 sm:grid-cols-2 gap-3 entry-attrs-grid';
                }
            } else if (c === 'supplies') {
                // Supplies: Show Size / Length / Dimension only
                if (varGroup) varGroup.style.display = 'none';
                if (varInput) varInput.value = '';
                if (attrsGrid) {
                    attrsGrid.className = 'grid grid-cols-1 gap-3 entry-attrs-grid';
                }
            } else {
                if (varGroup) varGroup.style.display = '';
                if (varLabel) varLabel.textContent = 'Color / Variation:';
                if (attrsGrid) {
                    attrsGrid.className = 'grid grid-cols-1 sm:grid-cols-2 gap-3 entry-attrs-grid';
                }
            }
        };

        if (catSelect) {
            catSelect.addEventListener('change', function() {
                applyEntryCategoryRules(this.value);
            });
            applyEntryCategoryRules(catSelect.value);
        }

        // Product selection listener to show available stock cap
        const pSelect = card.querySelector('.entry-product-select');
        const stockInput = card.querySelector('.entry-stock-input');
        const hintEl = card.querySelector('.entry-stock-hint');
        const maxLabel = card.querySelector('.entry-max-stock-label');

        const updateStockHint = () => {
            const opt = pSelect.options[pSelect.selectedIndex];
            if (opt && opt.value) {
                const stock = parseInt(opt.getAttribute('data-stock') || '0', 10);
                hintEl.textContent = `Available stock in inventory: ${stock}`;
                hintEl.className = 'entry-stock-hint text-[11px] font-semibold mt-1 ' + (stock > 0 ? 'text-emerald-600' : 'text-rose-600');
                if (maxLabel) maxLabel.textContent = `Max: ${stock}`;
                stockInput.max = stock > 0 ? stock : 1;
            } else {
                hintEl.textContent = '';
                if (maxLabel) maxLabel.textContent = '';
                stockInput.removeAttribute('max');
            }
        };

        pSelect.addEventListener('change', updateStockHint);
        if (pSelect.value) updateStockHint();

        updateDamagedEntriesUI();
        return card;
    };

    window.removeDamagedItemEntry = function(btn) {
        const card = btn.closest('.damaged-item-entry');
        if (!card) return;
        const container = document.getElementById('damagedEntriesContainer');
        if (container.children.length <= 1) {
            showToast('You must have at least one damaged item entry.', 'error');
            return;
        }
        card.remove();
        updateDamagedEntriesUI();
    };

    function updateDamagedEntriesUI() {
        const container = document.getElementById('damagedEntriesContainer');
        if (!container) return;
        const entries = container.querySelectorAll('.damaged-item-entry');
        const count = entries.length;

        entries.forEach((entry, i) => {
            const badge = entry.querySelector('.entry-badge');
            if (badge) badge.textContent = i + 1;
            const title = entry.querySelector('.entry-title');
            if (title) title.textContent = count > 1 ? `Damaged Item #${i + 1}` : 'Damaged Item Entry';
            const removeBtn = entry.querySelector('.entry-remove-btn');
            if (removeBtn) {
                removeBtn.style.display = count > 1 ? 'inline-flex' : 'none';
            }
        });

        const submitBtnText = document.getElementById('saveDamagedSubmitBtnText');
        const itemId = document.getElementById('itemId')?.value;
        if (submitBtnText) {
            if (itemId) {
                submitBtnText.textContent = 'Save Changes';
            } else {
                submitBtnText.textContent = count > 1 ? `Save All Records (${count})` : 'Save Record';
            }
        }
    }

    // Modal AJAX form submission with independent validation & atomic batch handling
    const form = document.getElementById('damagedModalForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();

            const isEdit = Boolean(document.getElementById('itemId')?.value);
            const currentStatus = document.getElementById('inventoryStatusInput')?.value || 'In Inventory';
            const entries = document.querySelectorAll('#damagedEntriesContainer .damaged-item-entry');

            if (!isEdit && entries.length === 0) {
                showToast('Please add at least one damaged item entry.', 'error');
                return;
            }

            // Client-side validation per entry
            const productUsage = {}; // [product_id => total_demanded]

            for (let i = 0; i < entries.length; i++) {
                const entry = entries[i];
                const entryNum = i + 1;

                if (currentStatus === 'In Inventory') {
                    const prodSelect = entry.querySelector('.entry-product-select');
                    const pid = prodSelect?.value;
                    if (!pid) {
                        showToast(`Item #${entryNum}: Please select a product from inventory.`, 'error');
                        prodSelect?.focus();
                        return;
                    }

                    const opt = prodSelect.options[prodSelect.selectedIndex];
                    const availStock = parseInt(opt?.getAttribute('data-stock') || '0', 10);
                    const qtyInput = entry.querySelector('.entry-stock-input');
                    const qty = parseInt(qtyInput?.value || '0', 10);

                    if (qty <= 0) {
                        showToast(`Item #${entryNum}: Quantity must be at least 1.`, 'error');
                        qtyInput?.focus();
                        return;
                    }

                    if (!productUsage[pid]) productUsage[pid] = { total: 0, available: availStock, name: opt?.getAttribute('data-name') || 'Product' };
                    productUsage[pid].total += qty;

                    if (productUsage[pid].total > productUsage[pid].available && !isEdit) {
                        showToast(`Insufficient stock for "${productUsage[pid].name}"! Total requested: ${productUsage[pid].total}, Available: ${productUsage[pid].available}`, 'error');
                        qtyInput?.focus();
                        return;
                    }
                } else {
                    const customName = entry.querySelector('.entry-custom-name');
                    if (!customName || !customName.value.trim()) {
                        showToast(`Item #${entryNum}: Product name is required.`, 'error');
                        customName?.focus();
                        return;
                    }

                    const qtyInput = entry.querySelector('.entry-stock-input');
                    const qty = parseInt(qtyInput?.value || '0', 10);
                    if (qty <= 0) {
                        showToast(`Item #${entryNum}: Quantity must be at least 1.`, 'error');
                        qtyInput?.focus();
                        return;
                    }
                }

                const reason = entry.querySelector('.entry-reason');
                if (!reason || !reason.value.trim()) {
                    showToast(`Item #${entryNum}: Please provide a damage reason/description.`, 'error');
                    reason?.focus();
                    return;
                }
            }

            const submitBtn = document.getElementById('saveDamagedSubmitBtn');
            const originalHtml = submitBtn ? submitBtn.innerHTML : 'Save Record';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `
                    <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Saving...</span>
                `;
            }

            const formData = new FormData(form);
            formData.set('ajax', '1');

            fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalHtml;
                }
                if (data.success) {
                    closeDamagedModal();
                    showToast(data.message || 'Record saved successfully.', 'success');
                    refreshDamagedList(false);
                } else {
                    showToast(data.message || 'Failed to save record.', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalHtml;
                }
                showToast('Network error while saving record.', 'error');
            });
        });
    }
});

function setInventoryStatus(status) {
    const input = document.getElementById('inventoryStatusInput');
    if (input) input.value = status || 'In Inventory';
}

function openDamagedModal() {
    document.getElementById('modalTitle').textContent = 'Record Damaged Item';
    document.getElementById('itemId').value = '';
    
    // Clear and reset entries container
    const container = document.getElementById('damagedEntriesContainer');
    if (container) container.innerHTML = '';

    // Show add another button
    document.getElementById('addAnotherItemWrapper')?.classList.remove('hidden');

    setInventoryStatus('In Inventory');

    // Add first clean item entry
    addDamagedItemEntry();

    const modal = document.getElementById('damagedModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeDamagedModal() {
    const modal = document.getElementById('damagedModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

window.editDamagedRecord = function(data) {
    document.getElementById('modalTitle').textContent = 'Edit Record: ' + (data.item_name || 'Damaged Item');
    document.getElementById('itemId').value = data.id;

    // Hide + Add button while editing single record
    document.getElementById('addAnotherItemWrapper')?.classList.add('hidden');

    const container = document.getElementById('damagedEntriesContainer');
    if (container) container.innerHTML = '';

    const invStatus = data.inventory_status || 'In Inventory';
    setInventoryStatus(invStatus);

    // Render single card populated with data in edit mode
    addDamagedItemEntry(data, true);

    const modal = document.getElementById('damagedModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
};

window.confirmArchiveDamaged = function(id) {
    showConfirmModal(
        'Archive Record?',
        'This will move the damaged record to the Archive Bin. Inventory stock is not altered.',
        () => {
            fetch('actions/archive_damaged_item.php?id=' + encodeURIComponent(id) + '&ajax=1', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(res => {
                closeConfirmModal();
                if (res.success) {
                    showToast(res.message || 'Record moved to Archive Bin.', 'success');
                    refreshDamagedList(false);
                } else {
                    showToast(res.message || 'Error archiving record.', 'error');
                }
            })
            .catch(() => {
                closeConfirmModal();
                showToast('Network error while archiving record.', 'error');
            });
        }
    );
};

window.confirmRestoreDamaged = function(id) {
    showConfirmModal(
        'Restore Record?',
        'Bring this damaged record back to the Active list?',
        () => {
            fetch('actions/restore_damaged_item.php?id=' + encodeURIComponent(id) + '&ajax=1', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(res => {
                closeConfirmModal();
                if (res.success) {
                    showToast(res.message || 'Record restored successfully.', 'success');
                    refreshDamagedList(false);
                } else {
                    showToast(res.message || 'Error restoring record.', 'error');
                }
            })
            .catch(() => {
                closeConfirmModal();
                showToast('Network error while restoring record.', 'error');
            });
        }
    );
};

window.confirmPermanentDelete = function(id, invStatus) {
    const msg = (invStatus === 'In Inventory')
        ? 'Permanently delete this damaged record? Because this item was deducted from inventory, the damaged quantity will be restored back to available stock.'
        : 'This action is irreversible. The pre-inventory damaged record will be deleted permanently.';

    showConfirmModal(
        'Permanent Delete?',
        msg,
        () => {
            fetch('actions/delete_damaged_item.php?id=' + encodeURIComponent(id) + '&ajax=1', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(res => {
                closeConfirmModal();
                if (res.success) {
                    showToast(res.message || 'Record deleted permanently.', 'success');
                    refreshDamagedList(false);
                } else {
                    showToast(res.message || 'Error deleting record.', 'error');
                }
            })
            .catch(() => {
                closeConfirmModal();
                showToast('Network error while deleting record.', 'error');
            });
        }
    );
};
// ==============================================================================
// ── IMPORT DAMAGED ITEMS EXCEL/CSV MODAL & AJAX SUBMISSION ────────────────────
// ==============================================================================
window.openImportDamagedModal = function() {
    const modal = document.getElementById('importDamagedModal');
    if (!modal) return;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    const statusBox = document.getElementById('importDamagedStatusBox');
    if (statusBox) {
        statusBox.className = 'hidden';
        statusBox.innerHTML = '';
    }
};

window.closeImportDamagedModal = function() {
    const modal = document.getElementById('importDamagedModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
};

(function() {
    const dropZone = document.getElementById('importDamagedDropZone');
    const fileInput = document.getElementById('importDamagedFileInput');
    const nameDisplay = document.getElementById('importDamagedFileNameDisplay');
    const importForm = document.getElementById('importDamagedForm');
    const statusBox = document.getElementById('importDamagedStatusBox');
    const submitBtn = document.getElementById('btnSubmitImportDamagedExcel');

    if (!dropZone || !fileInput || !importForm) return;

    dropZone.addEventListener('click', () => fileInput.click());

    fileInput.addEventListener('change', () => {
        if (fileInput.files && fileInput.files[0]) {
            const f = fileInput.files[0];
            nameDisplay.textContent = 'Selected: ' + f.name + ' (' + (f.size / 1024).toFixed(1) + ' KB)';
            nameDisplay.classList.add('text-[#EC1760]');
        }
    });

    ['dragenter', 'dragover'].forEach(evt => {
        dropZone.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropZone.classList.add('border-[#EC1760]', 'bg-pink-50/50');
        });
    });

    ['dragleave', 'drop'].forEach(evt => {
        dropZone.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropZone.classList.remove('border-[#EC1760]', 'bg-pink-50/50');
        });
    });

    dropZone.addEventListener('drop', (e) => {
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
            fileInput.files = e.dataTransfer.files;
            const f = fileInput.files[0];
            nameDisplay.textContent = 'Selected: ' + f.name + ' (' + (f.size / 1024).toFixed(1) + ' KB)';
            nameDisplay.classList.add('text-[#EC1760]');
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
        submitBtn.innerHTML = '<span class="material-symbols-outlined text-base animate-spin">refresh</span> <span>Recording Damaged Items...</span>';

        if (statusBox) {
            statusBox.className = 'rounded-xl p-3 text-xs font-semibold bg-pink-50 text-pink-800 border border-pink-200 block';
            statusBox.innerHTML = '<span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-sm animate-spin">sync</span> Reading file and deducting inventory stocks...</span>';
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
                const firstBrace = rawText.indexOf('{');
                const lastBrace = rawText.lastIndexOf('}');
                if (firstBrace !== -1 && lastBrace !== -1 && lastBrace > firstBrace) {
                    try {
                        json = JSON.parse(rawText.substring(firstBrace, lastBrace + 1));
                    } catch (e2) {}
                }
                if (!json) {
                    const cleanText = rawText.replace(/<[^>]*>/g, '').trim();
                    throw new Error(cleanText || ('Empty or invalid response from server (' + r.status + ').'));
                }
            }
            return json;
        })
        .then(res => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;

            if (res.success) {
                let msg = res.message || 'Damaged items imported successfully!';
                if (statusBox) {
                    statusBox.className = 'rounded-xl p-3 text-xs font-semibold bg-emerald-100 text-emerald-900 border border-emerald-300 block';
                    statusBox.innerHTML = '<span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-base text-emerald-700">check_circle</span> ' + msg + '</span>';
                }
                showToast(msg, 'success');

                setTimeout(() => {
                    closeImportDamagedModal();
                    refreshDamagedList(false);
                    // Also reload stats or page if needed
                    window.location.reload();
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
            if (statusBox) {
                statusBox.className = 'rounded-xl p-3 text-xs font-semibold bg-red-50 text-red-800 border border-red-200 block';
                statusBox.innerHTML = '<span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-base text-red-600">error</span> ' + err.message + '</span>';
            }
            showToast(err.message, 'error');
        });
    });
})();
</script>

<?php render_footer(); ?>


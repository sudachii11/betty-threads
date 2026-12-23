<?php
require_once 'config/database.php';
require_once 'includes/layout.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

if (($_SESSION['user_type'] ?? '') !== 'admin') {
    header('Location: login.php?message=' . urlencode('Access denied. Admin only.') . '&type=error&type_tab=admin');
    exit;
}


/* =======================
   ALLOWED LIMITS & HELPERS
======================= */
$allowedLimits = [10, 25, 50, 100];

/* =======================
   1. ARCHIVED ACCOUNTS
======================= */
$accSearch = trim((string)($_GET['acc_search'] ?? ''));
$accLimit = (int)($_GET['acc_limit'] ?? 10);
if (!in_array($accLimit, $allowedLimits, true)) {
    $accLimit = 10;
}
$accPage = max(1, (int)($_GET['acc_page'] ?? 1));

// Accounts Count Query
$accCountSql = "SELECT COUNT(*) AS total FROM users WHERE is_active = 0";
$accCountParams = [];
if ($accSearch !== '') {
    $accCountSql .= " AND (full_name LIKE ? OR username LIKE ? OR email LIKE ? OR user_type LIKE ? OR role LIKE ? OR DATE_FORMAT(created_at, '%b %d, %Y') LIKE ? OR DATE_FORMAT(created_at, '%M %d, %Y') LIKE ? OR DATE_FORMAT(created_at, '%Y-%m-%d') LIKE ?)";
    $accLike = "%{$accSearch}%";
    $accCountParams = [$accLike, $accLike, $accLike, $accLike, $accLike, $accLike, $accLike, $accLike];
}
$accTotal = (int)(fetch_one($pdo, $accCountSql, $accCountParams)['total'] ?? 0);
$accTotalPages = max(1, (int)ceil($accTotal / $accLimit));
if ($accPage > $accTotalPages) {
    $accPage = $accTotalPages;
}
$accOffset = ($accPage - 1) * $accLimit;

// Accounts Data Query
$accDataSql = "SELECT id, full_name, username, email, avatar_url, user_type, role, created_at
               FROM users 
               WHERE is_active = 0";
$accDataParams = [];
if ($accSearch !== '') {
    $accDataSql .= " AND (full_name LIKE ? OR username LIKE ? OR email LIKE ? OR user_type LIKE ? OR role LIKE ? OR DATE_FORMAT(created_at, '%b %d, %Y') LIKE ? OR DATE_FORMAT(created_at, '%M %d, %Y') LIKE ? OR DATE_FORMAT(created_at, '%Y-%m-%d') LIKE ?)";
    $accDataParams = [$accLike, $accLike, $accLike, $accLike, $accLike, $accLike, $accLike, $accLike];
}
$accDataSql .= " ORDER BY user_type ASC, full_name ASC LIMIT {$accLimit} OFFSET {$accOffset}";
$archivedAccounts = fetch_all($pdo, $accDataSql, $accDataParams);


/* =======================
   2. ARCHIVED CATEGORIES
======================= */
$catSearch = trim((string)($_GET['cat_search'] ?? ''));
$catLimit = (int)($_GET['cat_limit'] ?? 10);
if (!in_array($catLimit, $allowedLimits, true)) {
    $catLimit = 10;
}
$catPage = max(1, (int)($_GET['cat_page'] ?? 1));

// Categories Count Query
$catCountSql = "SELECT COUNT(*) AS total FROM categories WHERE is_archived = 1";
$catCountParams = [];
if ($catSearch !== '') {
    $catCountSql .= " AND (name LIKE ? OR DATE_FORMAT(created_at, '%b %d, %Y') LIKE ? OR DATE_FORMAT(created_at, '%M %d, %Y') LIKE ? OR DATE_FORMAT(created_at, '%Y-%m-%d') LIKE ?)";
    $catLike = "%{$catSearch}%";
    $catCountParams = [$catLike, $catLike, $catLike, $catLike];
}
$catTotal = (int)(fetch_one($pdo, $catCountSql, $catCountParams)['total'] ?? 0);
$catTotalPages = max(1, (int)ceil($catTotal / $catLimit));
if ($catPage > $catTotalPages) {
    $catPage = $catTotalPages;
}
$catOffset = ($catPage - 1) * $catLimit;

// Categories Data Query
$catDataSql = "SELECT id, name, is_archived, created_at FROM categories WHERE is_archived = 1";
$catDataParams = [];
if ($catSearch !== '') {
    $catDataSql .= " AND (name LIKE ? OR DATE_FORMAT(created_at, '%b %d, %Y') LIKE ? OR DATE_FORMAT(created_at, '%M %d, %Y') LIKE ? OR DATE_FORMAT(created_at, '%Y-%m-%d') LIKE ?)";
    $catDataParams = [$catLike, $catLike, $catLike, $catLike];
}
$catDataSql .= " ORDER BY name ASC LIMIT {$catLimit} OFFSET {$catOffset}";
$archivedCats = fetch_all($pdo, $catDataSql, $catDataParams);


/* =======================
   3. ARCHIVAL RECORDS (PRODUCTS)
======================= */
$allCategoriesList = fetch_all($pdo, 'SELECT * FROM categories ORDER BY name ASC');
$allowedCategories = ['all'];
$archivedCategoryNames = [];
foreach ($allCategoriesList as $c) {
    $cNameLower = strtolower(trim($c['name']));
    $allowedCategories[] = $cNameLower;
    if ((int)($c['is_archived'] ?? 0) === 1) {
        $archivedCategoryNames[] = $cNameLower;
    }
}

$selectedCategory = strtolower(trim($_GET['category'] ?? 'all'));
if (!in_array($selectedCategory, $allowedCategories, true)) {
    $selectedCategory = 'all';
}

$recSearch = trim((string)($_GET['rec_search'] ?? ''));
$recLimit = (int)($_GET['rec_limit'] ?? 10);
if (!in_array($recLimit, $allowedLimits, true)) {
    $recLimit = 10;
}
$recPage = max(1, (int)($_GET['rec_page'] ?? 1));

// Products Count Query
$prodCountSql = "SELECT COUNT(*) AS total FROM products WHERE is_archived = 1";
$prodCountParams = [];
if ($selectedCategory !== 'all') {
    $prodCountSql .= " AND LOWER(category) = ?";
    $prodCountParams[] = $selectedCategory;
}
if ($recSearch !== '') {
    $prodCountSql .= " AND (name LIKE ? OR category LIKE ? OR details LIKE ? OR archive_reason LIKE ? OR color LIKE ? OR size LIKE ? OR item_code LIKE ? OR sku LIKE ? OR product_id_code LIKE ? OR DATE_FORMAT(archived_at, '%b %d, %Y') LIKE ? OR DATE_FORMAT(archived_at, '%M %d, %Y') LIKE ? OR DATE_FORMAT(archived_at, '%Y-%m-%d') LIKE ?)";
    $recLike = "%{$recSearch}%";
    $prodCountParams = array_merge($prodCountParams, [
        $recLike, $recLike, $recLike, $recLike, $recLike,
        $recLike, $recLike, $recLike, $recLike, $recLike,
        $recLike, $recLike
    ]);
}
$prodTotal = (int)(fetch_one($pdo, $prodCountSql, $prodCountParams)['total'] ?? 0);
$prodTotalPages = max(1, (int)ceil($prodTotal / $recLimit));
if ($recPage > $prodTotalPages) {
    $recPage = $prodTotalPages;
}
$recOffset = ($recPage - 1) * $recLimit;

// Products Data Query
$prodDataSql = "SELECT * FROM products WHERE is_archived = 1";
$prodDataParams = [];
if ($selectedCategory !== 'all') {
    $prodDataSql .= " AND LOWER(category) = ?";
    $prodDataParams[] = $selectedCategory;
}
if ($recSearch !== '') {
    $prodDataSql .= " AND (name LIKE ? OR category LIKE ? OR details LIKE ? OR archive_reason LIKE ? OR color LIKE ? OR size LIKE ? OR item_code LIKE ? OR sku LIKE ? OR product_id_code LIKE ? OR DATE_FORMAT(archived_at, '%b %d, %Y') LIKE ? OR DATE_FORMAT(archived_at, '%M %d, %Y') LIKE ? OR DATE_FORMAT(archived_at, '%Y-%m-%d') LIKE ?)";
    $prodDataParams = array_merge($prodDataParams, [
        $recLike, $recLike, $recLike, $recLike, $recLike,
        $recLike, $recLike, $recLike, $recLike, $recLike,
        $recLike, $recLike
    ]);
}
$prodDataSql .= " ORDER BY archived_at DESC, id DESC LIMIT {$recLimit} OFFSET {$recOffset}";
$archived = fetch_all($pdo, $prodDataSql, $prodDataParams);

// Overall Statistics
$totalArchivedProductsAll = (int)(fetch_one($pdo, "SELECT COUNT(*) AS total FROM products WHERE is_archived = 1")['total'] ?? 0);
$totalArchivedAccountsAll = (int)(fetch_one($pdo, "SELECT COUNT(*) AS total FROM users WHERE is_active = 0")['total'] ?? 0);
$restoredCount = (int)(fetch_one($pdo, "SELECT COUNT(*) AS total FROM activity_logs WHERE title = 'Product Restored'")['total'] ?? 0);

// Helper for pagination controls URL generation
function build_archive_url(array $overrides = []): string {
    $params = $_GET;
    unset($params['message'], $params['type'], $params['title'], $params['ajax_section']);
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    $query = http_build_query($params);
    return 'archived.php' . ($query !== '' ? '?' . $query : '');
}

/* =======================
   AJAX PARTIAL HANDLER
======================= */
if (isset($_GET['ajax_section'])) {
    $requestedSection = trim((string)$_GET['ajax_section']);
    header('Content-Type: text/html; charset=UTF-8');

    if ($requestedSection === 'accounts') {
        ?>
        <div id="archived-accounts-content" class="transition-opacity duration-200">
            <?php if (!empty($archivedAccounts)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($archivedAccounts as $acc): ?>
                        <?php 
                            $accAvatar = !empty($acc['avatar_url']) ? $acc['avatar_url'] : 'https://ui-avatars.com/api/?name=' . urlencode(initials($acc['full_name'] ?? 'BT')) . '&background=0f766e&color=ffffff&size=120';
                            $returnToAcc = build_archive_url();
                        ?>
                        <div class="flex items-center justify-between px-5 py-4 rounded-2xl border border-slate-100 bg-white shadow-xs hover:border-slate-200 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <img src="<?= e($accAvatar) ?>" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
                                <div class="min-w-0">
                                    <span class="font-bold text-slate-800 block leading-tight truncate"><?= e($acc['full_name']) ?></span>
                                    <span class="text-[10px] font-black text-slate-500 uppercase tracking-widest block truncate"><?= e($acc['user_type']) ?></span>
                                </div>
                            </div>
                            
                            <form method="POST" action="actions/toggle_user_status.php" class="m-0 p-0 shrink-0" onsubmit="return confirm('Do you want to reactivate this account?');">
                                <input type="hidden" name="user_id" value="<?= $acc['id'] ?>">
                                <input type="hidden" name="new_status" value="1">
                                <input type="hidden" name="redirect_to" value="<?= e($returnToAcc) ?>">
                                <button type="submit" class="text-[10px] font-black uppercase tracking-widest text-primary hover:underline bg-primary/5 px-3 py-1.5 rounded-full hover:bg-primary/10 transition">
                                    Restore
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Accounts Pagination Footer -->
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mt-6 pt-5 border-t border-slate-100 bg-slate-50/40 rounded-xl px-4 py-3">
                    <p class="text-xs text-slate-500 font-medium shrink-0">
                        Showing
                        <span class="font-bold text-slate-700"><?= number_format($accTotal > 0 ? $accOffset + 1 : 0) ?></span>
                        –
                        <span class="font-bold text-slate-700"><?= number_format(min($accOffset + $accLimit, $accTotal)) ?></span>
                        of
                        <span class="font-bold text-slate-700"><?= number_format($accTotal) ?></span>
                        records
                    </p>

                    <div class="flex items-center gap-3 flex-wrap justify-center">
                        <!-- Limit selector -->
                        <div class="flex items-center gap-1.5">
                            <label class="text-xs text-slate-500 font-semibold whitespace-nowrap">Records per page:</label>
                            <select
                                    class="text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 outline-none focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] cursor-pointer">
                                <?php foreach ($allowedLimits as $opt): ?>
                                    <option value="<?= e(build_archive_url(['acc_limit' => $opt, 'acc_page' => 1])) ?>#archived-accounts-section" <?= $opt === $accLimit ? 'selected' : '' ?>><?= $opt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Page buttons -->
                        <div class="flex items-center gap-1">
                            <!-- Prev -->
                            <?php if ($accPage > 1): ?>
                                <a href="<?= e(build_archive_url(['acc_page' => $accPage - 1])) ?>#archived-accounts-section"
                                   class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition-all flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                                </a>
                            <?php else: ?>
                                <button disabled class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                                </button>
                            <?php endif; ?>

                            <!-- Numbers -->
                            <?php
                            $accWindow = [];
                            for ($p = 1; $p <= $accTotalPages; $p++) {
                                if ($p === 1 || $p === $accTotalPages || abs($p - $accPage) <= 1) {
                                    $accWindow[] = $p;
                                }
                            }
                            $prevP = null;
                            foreach ($accWindow as $p):
                                if ($prevP !== null && $p - $prevP > 1): ?>
                                    <span class="px-1 text-xs text-slate-400 font-bold">…</span>
                                <?php endif; ?>
                                <a href="<?= e(build_archive_url(['acc_page' => $p])) ?>#archived-accounts-section"
                                   class="min-w-[30px] px-2 py-1.5 rounded-lg text-xs font-bold border transition-all text-center <?= $p === $accPage ? 'bg-[#EC1760] text-white border-[#EC1760] shadow-xs' : 'bg-white border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                                    <?= $p ?>
                                </a>
                            <?php $prevP = $p; endforeach; ?>

                            <!-- Next -->
                            <?php if ($accPage < $accTotalPages): ?>
                                <a href="<?= e(build_archive_url(['acc_page' => $accPage + 1])) ?>#archived-accounts-section"
                                   class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition-all flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                                </a>
                            <?php else: ?>
                                <button disabled class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="p-8 text-center border-2 border-dashed border-slate-200 rounded-2xl bg-slate-50/50">
                    <p class="text-slate-400 font-bold text-sm">
                        <?= $accSearch !== '' ? 'No archived accounts matching "' . e($accSearch) . '".' : 'No accounts currently archived.' ?>
                    </p>
                    <?php if ($accSearch !== ''): ?>
                        <button type="button" onclick="window.clearArchiveSearch('accounts')" class="inline-block mt-2 text-xs font-bold text-[#EC1760] hover:underline cursor-pointer">
                            Clear account search
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        exit;
    }

    if ($requestedSection === 'categories') {
        ?>
        <div id="archived-categories-content" class="transition-opacity duration-200">
            <?php if (!empty($archivedCats)): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($archivedCats as $cat): ?>
                        <div class="flex items-center justify-between px-5 py-4 rounded-2xl border border-slate-100 bg-white shadow-xs hover:border-slate-200 transition">
                            <span class="font-bold text-slate-600 line-through italic truncate mr-2"><?= e($cat['name']) ?></span>
                            <button 
                                type="button"
                                class="text-xs font-black uppercase tracking-widest text-primary hover:underline shrink-0"
                                onclick="window.showConfirmModal('Restore Category', 'Do you want to restore the \'<?= e(addslashes($cat['name'])) ?>\' category? This makes the category active again, but products must still be restored manually.', () => window.location.href='actions/restore_category.php?id=<?= (int)$cat['id'] ?>&return=<?= urlencode(build_archive_url()) ?>')"
                            >
                                Restore
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Categories Pagination Footer -->
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mt-6 pt-5 border-t border-slate-100 bg-slate-50/40 rounded-xl px-4 py-3">
                    <p class="text-xs text-slate-500 font-medium shrink-0">
                        Showing
                        <span class="font-bold text-slate-700"><?= number_format($catTotal > 0 ? $catOffset + 1 : 0) ?></span>
                        –
                        <span class="font-bold text-slate-700"><?= number_format(min($catOffset + $catLimit, $catTotal)) ?></span>
                        of
                        <span class="font-bold text-slate-700"><?= number_format($catTotal) ?></span>
                        records
                    </p>

                    <div class="flex items-center gap-3 flex-wrap justify-center">
                        <!-- Limit selector -->
                        <div class="flex items-center gap-1.5">
                            <label class="text-xs text-slate-500 font-semibold whitespace-nowrap">Records per page:</label>
                            <select
                                    class="text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 outline-none focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] cursor-pointer">
                                <?php foreach ($allowedLimits as $opt): ?>
                                    <option value="<?= e(build_archive_url(['cat_limit' => $opt, 'cat_page' => 1])) ?>#archived-categories-section" <?= $opt === $catLimit ? 'selected' : '' ?>><?= $opt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Page buttons -->
                        <div class="flex items-center gap-1">
                            <!-- Prev -->
                            <?php if ($catPage > 1): ?>
                                <a href="<?= e(build_archive_url(['cat_page' => $catPage - 1])) ?>#archived-categories-section"
                                   class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition-all flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                                </a>
                            <?php else: ?>
                                <button disabled class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                                </button>
                            <?php endif; ?>

                            <!-- Numbers -->
                            <?php
                            $catWindow = [];
                            for ($p = 1; $p <= $catTotalPages; $p++) {
                                if ($p === 1 || $p === $catTotalPages || abs($p - $catPage) <= 1) {
                                    $catWindow[] = $p;
                                }
                            }
                            $prevCatP = null;
                            foreach ($catWindow as $p):
                                if ($prevCatP !== null && $p - $prevCatP > 1): ?>
                                    <span class="px-1 text-xs text-slate-400 font-bold">…</span>
                                <?php endif; ?>
                                <a href="<?= e(build_archive_url(['cat_page' => $p])) ?>#archived-categories-section"
                                   class="min-w-[30px] px-2 py-1.5 rounded-lg text-xs font-bold border transition-all text-center <?= $p === $catPage ? 'bg-[#EC1760] text-white border-[#EC1760] shadow-xs' : 'bg-white border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                                    <?= $p ?>
                                </a>
                            <?php $prevCatP = $p; endforeach; ?>

                            <!-- Next -->
                            <?php if ($catPage < $catTotalPages): ?>
                                <a href="<?= e(build_archive_url(['cat_page' => $catPage + 1])) ?>#archived-categories-section"
                                   class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition-all flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                                </a>
                            <?php else: ?>
                                <button disabled class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="p-8 text-center border-2 border-dashed border-slate-200 rounded-2xl bg-slate-50/50">
                    <p class="text-slate-400 font-bold text-sm">
                        <?= $catSearch !== '' ? 'No archived categories matching "' . e($catSearch) . '".' : 'No categories currently archived.' ?>
                    </p>
                    <?php if ($catSearch !== ''): ?>
                        <button type="button" onclick="window.clearArchiveSearch('categories')" class="inline-block mt-2 text-xs font-bold text-[#EC1760] hover:underline cursor-pointer">
                            Clear category search
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        exit;
    }

    if ($requestedSection === 'records') {
        ?>
        <div id="archival-records-content" class="transition-opacity duration-200">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-surface-container-low/60">
                        <tr>
                            <th class="px-3 sm:px-4 md:px-7 py-3 md:py-4 text-[10px] sm:text-[11px] uppercase tracking-wider">Product Name</th>
                            <th class="px-3 sm:px-4 md:px-5 py-3 md:py-4 text-[10px] sm:text-[11px] uppercase tracking-wider whitespace-nowrap">Archived Date</th>
                            <th class="px-3 sm:px-4 md:px-5 py-3 md:py-4 text-[10px] sm:text-[11px] uppercase tracking-wider whitespace-nowrap">Reason</th>
                            <th class="px-3 sm:px-4 md:px-7 py-3 md:py-4 text-[10px] sm:text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($archived)): ?>
                            <?php foreach ($archived as $item): ?>
                            <tr>
                                <td class="px-3 sm:px-4 md:px-7 py-3 md:py-5">
                                    <div class="flex items-center gap-2.5 sm:gap-4">
                                        <img 
                                            src="<?= e(product_image($item['image_url'])) ?>"
                                            class="w-9 h-9 sm:w-10 sm:h-10 md:w-12 md:h-12 rounded-lg object-cover shrink-0"
                                        >
                                        <div class="min-w-0">
                                            <p class="font-semibold text-xs sm:text-sm text-slate-900 truncate max-w-[130px] sm:max-w-xs md:max-w-none"><?= e($item['name']) ?></p>
                                            <p class="text-[11px] sm:text-xs text-secondary truncate max-w-[130px] sm:max-w-xs md:max-w-none"><?= e($item['details']) ?></p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-3 sm:px-4 md:px-5 py-3 md:py-5 whitespace-nowrap">
                                    <?php if (!empty($item['archived_at'])): ?>
                                        <span class="font-medium text-slate-800 text-xs sm:text-sm block leading-tight"><?= date('M d, Y', strtotime($item['archived_at'])) ?></span>
                                        <span class="text-[10px] text-slate-400 font-mono block mt-0.5"><?= date('h:i A', strtotime($item['archived_at'])) ?></span>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400">—</span>
                                    <?php endif; ?>
                                </td>

                                <td class="px-3 sm:px-4 md:px-5 py-3 md:py-5 whitespace-nowrap">
                                    <span class="status-pill text-[10px] sm:text-xs <?= status_badge($item['archive_reason'] ?: 'Archived') ?>">
                                        <?= e($item['archive_reason'] ?: 'Archived') ?>
                                    </span>
                                </td>

                                <td class="px-3 sm:px-4 md:px-7 py-3 md:py-5 text-right whitespace-nowrap">
                                    <?php 
                                        $itemCategory = strtolower(trim($item['category'] ?? ''));
                                        $isCategoryLocked = in_array($itemCategory, $archivedCategoryNames, true);
                                    ?>
                                    
                                    <?php if ($isCategoryLocked): ?>
                                        <div class="flex flex-col items-end">
                                            <span class="text-[10px] font-bold text-error uppercase tracking-tighter">Category Hidden</span>
                                            <span class="text-[9px] text-secondary">Restore category first</span>
                                        </div>
                                    <?php else: ?>
                                        <button 
                                            type="button"
                                            class="text-xs font-black uppercase tracking-widest text-primary hover:underline"
                                            onclick="window.showConfirmModal('Restore Product', 'Are you sure you want to restore \'<?= e(addslashes($item['name'])) ?>\' back to active inventory?', () => window.location.href='actions/restore_product.php?id=<?= (int)$item['id'] ?>&return=<?= urlencode(build_archive_url()) ?>')"
                                        >
                                            Restore
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="px-4 md:px-7 py-10 text-center text-secondary">
                                    <p class="text-secondary font-medium text-sm">
                                        <?= $recSearch !== '' ? 'No archived records matching "' . e($recSearch) . '".' : 'No archived products found.' ?>
                                    </p>
                                    <?php if ($recSearch !== ''): ?>
                                        <button type="button" onclick="window.clearArchiveSearch('records')" class="inline-block mt-2 text-xs font-bold text-[#EC1760] hover:underline cursor-pointer">
                                            Clear records search
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Archival Records Pagination Footer -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                <p class="text-xs text-slate-500 font-medium shrink-0">
                    Showing
                    <span class="font-bold text-slate-700"><?= number_format($prodTotal > 0 ? $recOffset + 1 : 0) ?></span>
                    –
                    <span class="font-bold text-slate-700"><?= number_format(min($recOffset + $recLimit, $prodTotal)) ?></span>
                    of
                    <span class="font-bold text-slate-700"><?= number_format($prodTotal) ?></span>
                    records
                </p>

                <div class="flex items-center gap-3 flex-wrap justify-center">
                    <!-- Limit selector -->
                    <div class="flex items-center gap-1.5">
                        <label class="text-xs text-slate-500 font-semibold whitespace-nowrap">Records per page:</label>
                        <select
                                class="text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 outline-none focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] cursor-pointer">
                            <?php foreach ($allowedLimits as $opt): ?>
                                <option value="<?= e(build_archive_url(['rec_limit' => $opt, 'rec_page' => 1])) ?>#archival-records-section" <?= $opt === $recLimit ? 'selected' : '' ?>><?= $opt ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Page navigation -->
                    <div class="flex items-center gap-1">
                        <!-- Previous -->
                        <?php if ($recPage > 1): ?>
                            <a href="<?= e(build_archive_url(['rec_page' => $recPage - 1])) ?>#archival-records-section"
                               class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition-all flex items-center justify-center">
                                <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                            </a>
                        <?php else: ?>
                            <button disabled class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed flex items-center justify-center">
                                <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                            </button>
                        <?php endif; ?>

                        <!-- Numbered pages -->
                        <?php
                        $recWindow = [];
                        for ($p = 1; $p <= $prodTotalPages; $p++) {
                            if ($p === 1 || $p === $prodTotalPages || abs($p - $recPage) <= 1) {
                                $recWindow[] = $p;
                            }
                        }
                        $prevRecP = null;
                        foreach ($recWindow as $p):
                            if ($prevRecP !== null && $p - $prevRecP > 1): ?>
                                <span class="px-1 text-xs text-slate-400 font-bold">…</span>
                            <?php endif; ?>
                            <a href="<?= e(build_archive_url(['rec_page' => $p])) ?>#archival-records-section"
                               class="min-w-[30px] px-2 py-1.5 rounded-lg text-xs font-bold border transition-all text-center <?= $p === $recPage ? 'bg-[#EC1760] text-white border-[#EC1760] shadow-xs' : 'bg-white border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                                <?= $p ?>
                            </a>
                        <?php $prevRecP = $p; endforeach; ?>

                        <!-- Next -->
                        <?php if ($recPage < $prodTotalPages): ?>
                            <a href="<?= e(build_archive_url(['rec_page' => $recPage + 1])) ?>#archival-records-section"
                               class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition-all flex items-center justify-center">
                                <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                            </a>
                        <?php else: ?>
                            <button disabled class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed flex items-center justify-center">
                                <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
        exit;
    }
}


/* =======================
   LAYOUT
======================= */
$skeletonType = 'table';
render_head('Archive | Betty Threads');
render_sidebar('archived.php');
?>

<main class="content-shell">

    <?php render_topbar('', true); ?>

    <div class="p-4 md:p-8 max-w-[1180px] mx-auto">

        <?php render_flash(); ?>

        <!-- HEADER -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-8">

            <div>
                <h2 class="font-headline text-3xl md:text-6xl font-bold">
                    Archive
                </h2>
            </div>

            <div class="flex gap-3 w-full md:w-auto">
                <form method="GET" class="w-full md:w-auto">
                    <input type="hidden" name="acc_limit" value="<?= $accLimit ?>">
                    <input type="hidden" name="cat_limit" value="<?= $catLimit ?>">
                    <input type="hidden" name="rec_limit" value="<?= $recLimit ?>">
                    <input type="hidden" name="acc_search" value="<?= e($accSearch) ?>">
                    <input type="hidden" name="cat_search" value="<?= e($catSearch) ?>">
                    <input type="hidden" name="rec_search" value="<?= e($recSearch) ?>">
                    <input type="hidden" name="acc_page" value="<?= $accPage ?>">
                    <input type="hidden" name="cat_page" value="<?= $catPage ?>">
                    <input type="hidden" name="rec_page" value="1">
                    <select
                        name="category"
                        id="records_category_filter"
                        onchange="if(window.handleCategoryFilterChange){window.handleCategoryFilterChange(this.value);}else{this.form.submit();}"
                        class="w-full md:w-auto px-4 md:px-8 py-3 md:py-5 bg-white rounded-xl border text-sm md:text-base focus:ring-2 focus:ring-primary/20 outline-none cursor-pointer"
                    >
                        <option value="all" <?= $selectedCategory === 'all' ? 'selected' : '' ?>>Category: All</option>
                        <?php foreach ($allCategoriesList as $cat): ?>
                            <?php $catSlug = strtolower($cat['name']); ?>
                            <option value="<?= e($catSlug) ?>" <?= $selectedCategory === $catSlug ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

        </div>


        <!-- STATS -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">

            <div class="panel p-6">
                <p class="text-xs uppercase tracking-widest text-secondary font-bold">Archived Items</p>
                <p class="text-3xl md:text-5xl font-headline font-bold mt-3"><?= number_format($totalArchivedProductsAll) ?></p>
            </div>

            <div class="panel p-6">
                <p class="text-xs uppercase tracking-widest text-secondary font-bold">Archived Accounts</p>
                <p class="text-3xl md:text-5xl font-headline font-bold mt-3"><?= number_format($totalArchivedAccountsAll) ?></p>
            </div>

            <div class="panel p-6">
                <p class="text-xs uppercase tracking-widest text-secondary font-bold">Restored (MTD)</p>
                <p class="text-3xl md:text-5xl font-headline font-bold mt-3"><?= number_format($restoredCount) ?></p>
            </div>

        </div>


        <!-- ARCHIVED ACCOUNTS -->
        <section class="panel p-6 md:p-8 mb-8" id="archived-accounts-section">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-slate-100 text-slate-500 rounded-full flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined">person_off</span>
                    </div>
                    <div>
                        <h3 class="font-headline text-2xl font-bold">Archived Accounts</h3>
                        <p class="text-xs text-secondary mt-0.5">Deactivated staff and customer accounts.</p>
                    </div>
                </div>

                <!-- Search form for Accounts -->
                <form method="GET" id="archive-accounts-search-form" class="flex items-center gap-2 w-full sm:w-auto" onsubmit="event.preventDefault(); window.submitArchiveSearch('accounts');">
                    <div class="relative w-full sm:w-64">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">search</span>
                        <input
                            type="text"
                            id="acc_search_input"
                            name="acc_search"
                            value="<?= e($accSearch) ?>"
                            placeholder="Search accounts..."
                            autocomplete="off"
                            class="w-full pl-9 pr-8 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] outline-none"
                        >
                        <button
                            type="button"
                            id="acc_clear_btn"
                            onclick="window.clearArchiveSearch('accounts')"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 <?= $accSearch === '' ? 'hidden' : '' ?>"
                        >
                            <span class="material-symbols-outlined text-xs">close</span>
                        </button>
                    </div>
                    <button type="submit" class="px-3.5 py-2 bg-[#EC1760] hover:bg-[#d61355] text-white text-xs font-bold rounded-xl transition shadow-xs">
                        Search
                    </button>
                </form>
            </div>
            
            <div id="archived-accounts-content" class="transition-opacity duration-200">
            <?php if (!empty($archivedAccounts)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($archivedAccounts as $acc): ?>
                        <?php 
                            $accAvatar = !empty($acc['avatar_url']) ? $acc['avatar_url'] : 'https://ui-avatars.com/api/?name=' . urlencode(initials($acc['full_name'] ?? 'BT')) . '&background=0f766e&color=ffffff&size=120';
                            $returnToAcc = build_archive_url();
                        ?>
                        <div class="flex items-center justify-between px-5 py-4 rounded-2xl border border-slate-100 bg-white shadow-xs hover:border-slate-200 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <img src="<?= e($accAvatar) ?>" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
                                <div class="min-w-0">
                                    <span class="font-bold text-slate-800 block leading-tight truncate"><?= e($acc['full_name']) ?></span>
                                    <span class="text-[10px] font-black text-slate-500 uppercase tracking-widest block truncate"><?= e($acc['user_type']) ?></span>
                                </div>
                            </div>
                            
                            <form method="POST" action="actions/toggle_user_status.php" class="m-0 p-0 shrink-0" onsubmit="return confirm('Do you want to reactivate this account?');">
                                <input type="hidden" name="user_id" value="<?= $acc['id'] ?>">
                                <input type="hidden" name="new_status" value="1">
                                <input type="hidden" name="redirect_to" value="<?= e($returnToAcc) ?>">
                                <button type="submit" class="text-[10px] font-black uppercase tracking-widest text-primary hover:underline bg-primary/5 px-3 py-1.5 rounded-full hover:bg-primary/10 transition">
                                    Restore
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Accounts Pagination Footer -->
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mt-6 pt-5 border-t border-slate-100 bg-slate-50/40 rounded-xl px-4 py-3">
                    <p class="text-xs text-slate-500 font-medium shrink-0">
                        Showing
                        <span class="font-bold text-slate-700"><?= number_format($accTotal > 0 ? $accOffset + 1 : 0) ?></span>
                        –
                        <span class="font-bold text-slate-700"><?= number_format(min($accOffset + $accLimit, $accTotal)) ?></span>
                        of
                        <span class="font-bold text-slate-700"><?= number_format($accTotal) ?></span>
                        records
                    </p>

                    <div class="flex items-center gap-3 flex-wrap justify-center">
                        <!-- Limit selector -->
                        <div class="flex items-center gap-1.5">
                            <label class="text-xs text-slate-500 font-semibold whitespace-nowrap">Records per page:</label>
                            <select
                                    class="text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 outline-none focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] cursor-pointer">
                                <?php foreach ($allowedLimits as $opt): ?>
                                    <option value="<?= e(build_archive_url(['acc_limit' => $opt, 'acc_page' => 1])) ?>#archived-accounts-section" <?= $opt === $accLimit ? 'selected' : '' ?>><?= $opt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Page buttons -->
                        <div class="flex items-center gap-1">
                            <!-- Prev -->
                            <?php if ($accPage > 1): ?>
                                <a href="<?= e(build_archive_url(['acc_page' => $accPage - 1])) ?>#archived-accounts-section"
                                   class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition-all flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                                </a>
                            <?php else: ?>
                                <button disabled class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                                </button>
                            <?php endif; ?>

                            <!-- Numbers -->
                            <?php
                            $accWindow = [];
                            for ($p = 1; $p <= $accTotalPages; $p++) {
                                if ($p === 1 || $p === $accTotalPages || abs($p - $accPage) <= 1) {
                                    $accWindow[] = $p;
                                }
                            }
                            $prevP = null;
                            foreach ($accWindow as $p):
                                if ($prevP !== null && $p - $prevP > 1): ?>
                                    <span class="px-1 text-xs text-slate-400 font-bold">…</span>
                                <?php endif; ?>
                                <a href="<?= e(build_archive_url(['acc_page' => $p])) ?>#archived-accounts-section"
                                   class="min-w-[30px] px-2 py-1.5 rounded-lg text-xs font-bold border transition-all text-center <?= $p === $accPage ? 'bg-[#EC1760] text-white border-[#EC1760] shadow-xs' : 'bg-white border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                                    <?= $p ?>
                                </a>
                            <?php $prevP = $p; endforeach; ?>

                            <!-- Next -->
                            <?php if ($accPage < $accTotalPages): ?>
                                <a href="<?= e(build_archive_url(['acc_page' => $accPage + 1])) ?>#archived-accounts-section"
                                   class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition-all flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                                </a>
                            <?php else: ?>
                                <button disabled class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="p-8 text-center border-2 border-dashed border-slate-200 rounded-2xl bg-slate-50/50">
                    <p class="text-slate-400 font-bold text-sm">
                        <?= $accSearch !== '' ? 'No archived accounts matching "' . e($accSearch) . '".' : 'No accounts currently archived.' ?>
                    </p>
                    <?php if ($accSearch !== ''): ?>
                        <button type="button" onclick="window.clearArchiveSearch('accounts')" class="inline-block mt-2 text-xs font-bold text-[#EC1760] hover:underline cursor-pointer">
                            Clear account search
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            </div>
        </section>

        <!-- ARCHIVED CATEGORIES -->
        <section class="panel p-6 md:p-8 mb-8" id="archived-categories-section">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-secondary-container text-on-secondary-container rounded-full flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined">folder_off</span>
                    </div>
                    <div>
                        <h3 class="font-headline text-2xl font-bold">Archived Categories</h3>
                        <p class="text-xs text-secondary mt-0.5">Categories hidden from inventory and product views.</p>
                    </div>
                </div>

                <!-- Search form for Categories -->
                <form method="GET" id="archive-categories-search-form" class="flex items-center gap-2 w-full sm:w-auto" onsubmit="event.preventDefault(); window.submitArchiveSearch('categories');">
                    <div class="relative w-full sm:w-64">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">search</span>
                        <input
                            type="text"
                            id="cat_search_input"
                            name="cat_search"
                            value="<?= e($catSearch) ?>"
                            placeholder="Search categories..."
                            autocomplete="off"
                            class="w-full pl-9 pr-8 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] outline-none"
                        >
                        <button
                            type="button"
                            id="cat_clear_btn"
                            onclick="window.clearArchiveSearch('categories')"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 <?= $catSearch === '' ? 'hidden' : '' ?>"
                        >
                            <span class="material-symbols-outlined text-xs">close</span>
                        </button>
                    </div>
                    <button type="submit" class="px-3.5 py-2 bg-[#EC1760] hover:bg-[#d61355] text-white text-xs font-bold rounded-xl transition shadow-xs">
                        Search
                    </button>
                </form>
            </div>
            
            <div id="archived-categories-content" class="transition-opacity duration-200">
            <?php if (!empty($archivedCats)): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($archivedCats as $cat): ?>
                        <div class="flex items-center justify-between px-5 py-4 rounded-2xl border border-slate-100 bg-white shadow-xs hover:border-slate-200 transition">
                            <span class="font-bold text-slate-600 line-through italic truncate mr-2"><?= e($cat['name']) ?></span>
                            <button 
                                type="button"
                                class="text-xs font-black uppercase tracking-widest text-primary hover:underline shrink-0"
                                onclick="window.showConfirmModal('Restore Category', 'Do you want to restore the \'<?= e(addslashes($cat['name'])) ?>\' category? This makes the category active again, but products must still be restored manually.', () => window.location.href='actions/restore_category.php?id=<?= (int)$cat['id'] ?>&return=<?= urlencode(build_archive_url()) ?>')"
                            >
                                Restore
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Categories Pagination Footer -->
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mt-6 pt-5 border-t border-slate-100 bg-slate-50/40 rounded-xl px-4 py-3">
                    <p class="text-xs text-slate-500 font-medium shrink-0">
                        Showing
                        <span class="font-bold text-slate-700"><?= number_format($catTotal > 0 ? $catOffset + 1 : 0) ?></span>
                        –
                        <span class="font-bold text-slate-700"><?= number_format(min($catOffset + $catLimit, $catTotal)) ?></span>
                        of
                        <span class="font-bold text-slate-700"><?= number_format($catTotal) ?></span>
                        records
                    </p>

                    <div class="flex items-center gap-3 flex-wrap justify-center">
                        <!-- Limit selector -->
                        <div class="flex items-center gap-1.5">
                            <label class="text-xs text-slate-500 font-semibold whitespace-nowrap">Records per page:</label>
                            <select
                                    class="text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 outline-none focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] cursor-pointer">
                                <?php foreach ($allowedLimits as $opt): ?>
                                    <option value="<?= e(build_archive_url(['cat_limit' => $opt, 'cat_page' => 1])) ?>#archived-categories-section" <?= $opt === $catLimit ? 'selected' : '' ?>><?= $opt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Page buttons -->
                        <div class="flex items-center gap-1">
                            <!-- Prev -->
                            <?php if ($catPage > 1): ?>
                                <a href="<?= e(build_archive_url(['cat_page' => $catPage - 1])) ?>#archived-categories-section"
                                   class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition-all flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                                </a>
                            <?php else: ?>
                                <button disabled class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                                </button>
                            <?php endif; ?>

                            <!-- Numbers -->
                            <?php
                            $catWindow = [];
                            for ($p = 1; $p <= $catTotalPages; $p++) {
                                if ($p === 1 || $p === $catTotalPages || abs($p - $catPage) <= 1) {
                                    $catWindow[] = $p;
                                }
                            }
                            $prevCatP = null;
                            foreach ($catWindow as $p):
                                if ($prevCatP !== null && $p - $prevCatP > 1): ?>
                                    <span class="px-1 text-xs text-slate-400 font-bold">…</span>
                                <?php endif; ?>
                                <a href="<?= e(build_archive_url(['cat_page' => $p])) ?>#archived-categories-section"
                                   class="min-w-[30px] px-2 py-1.5 rounded-lg text-xs font-bold border transition-all text-center <?= $p === $catPage ? 'bg-[#EC1760] text-white border-[#EC1760] shadow-xs' : 'bg-white border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                                    <?= $p ?>
                                </a>
                            <?php $prevCatP = $p; endforeach; ?>

                            <!-- Next -->
                            <?php if ($catPage < $catTotalPages): ?>
                                <a href="<?= e(build_archive_url(['cat_page' => $catPage + 1])) ?>#archived-categories-section"
                                   class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition-all flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                                </a>
                            <?php else: ?>
                                <button disabled class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="p-8 text-center border-2 border-dashed border-slate-200 rounded-2xl bg-slate-50/50">
                    <p class="text-slate-400 font-bold text-sm">
                        <?= $catSearch !== '' ? 'No archived categories matching "' . e($catSearch) . '".' : 'No categories currently archived.' ?>
                    </p>
                    <?php if ($catSearch !== ''): ?>
                        <button type="button" onclick="window.clearArchiveSearch('categories')" class="inline-block mt-2 text-xs font-bold text-[#EC1760] hover:underline cursor-pointer">
                            Clear category search
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            </div>
        </section>



        <!-- TABLE -->
        <section class="panel overflow-hidden table-wrap" id="archival-records-section">

            <div class="px-4 md:px-7 py-4 md:py-6 flex flex-col sm:flex-row gap-4 sm:items-center sm:justify-between border-b border-slate-100">
                <div>
                    <h3 class="font-headline text-xl md:text-[2rem] font-semibold">Archival Records</h3>
                    <p class="text-xs text-secondary mt-0.5">Inventory items that have been discontinued or hidden.</p>
                </div>

                <!-- Search form for Products -->
                <form method="GET" id="archive-records-search-form" class="flex items-center gap-2 w-full sm:w-auto" onsubmit="event.preventDefault(); window.submitArchiveSearch('records');">
                    <div class="relative w-full sm:w-64">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">search</span>
                        <input
                            type="text"
                            id="rec_search_input"
                            name="rec_search"
                            value="<?= e($recSearch) ?>"
                            placeholder="Search records..."
                            autocomplete="off"
                            class="w-full pl-9 pr-8 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] outline-none"
                        >
                        <button
                            type="button"
                            id="rec_clear_btn"
                            onclick="window.clearArchiveSearch('records')"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 <?= $recSearch === '' ? 'hidden' : '' ?>"
                        >
                            <span class="material-symbols-outlined text-xs">close</span>
                        </button>
                    </div>
                    <button type="submit" class="px-3.5 py-2 bg-[#EC1760] hover:bg-[#d61355] text-white text-xs font-bold rounded-xl transition shadow-xs">
                        Search
                    </button>
                </form>
            </div>

            <div id="archival-records-content" class="transition-opacity duration-200">
            <div class="overflow-x-auto">
                <table class="w-full text-left">

                    <thead class="bg-surface-container-low/60">
                        <tr>
                            <th class="px-3 sm:px-4 md:px-7 py-3 md:py-4 text-[10px] sm:text-[11px] uppercase tracking-wider">Product Name</th>
                            <th class="px-3 sm:px-4 md:px-5 py-3 md:py-4 text-[10px] sm:text-[11px] uppercase tracking-wider whitespace-nowrap">Archived Date</th>
                            <th class="px-3 sm:px-4 md:px-5 py-3 md:py-4 text-[10px] sm:text-[11px] uppercase tracking-wider whitespace-nowrap">Reason</th>
                            <th class="px-3 sm:px-4 md:px-7 py-3 md:py-4 text-[10px] sm:text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (!empty($archived)): ?>
                            <?php foreach ($archived as $item): ?>

                            <tr>
                                <td class="px-3 sm:px-4 md:px-7 py-3 md:py-5">
                                    <div class="flex items-center gap-2.5 sm:gap-4">
                                        <img 
                                            src="<?= e(product_image($item['image_url'])) ?>"
                                            class="w-9 h-9 sm:w-10 sm:h-10 md:w-12 md:h-12 rounded-lg object-cover shrink-0"
                                        >
                                        <div class="min-w-0">
                                            <p class="font-semibold text-xs sm:text-sm text-slate-900 truncate max-w-[130px] sm:max-w-xs md:max-w-none"><?= e($item['name']) ?></p>
                                            <p class="text-[11px] sm:text-xs text-secondary truncate max-w-[130px] sm:max-w-xs md:max-w-none"><?= e($item['details']) ?></p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-3 sm:px-4 md:px-5 py-3 md:py-5 whitespace-nowrap">
                                    <?php if (!empty($item['archived_at'])): ?>
                                        <span class="font-medium text-slate-800 text-xs sm:text-sm block leading-tight"><?= date('M d, Y', strtotime($item['archived_at'])) ?></span>
                                        <span class="text-[10px] text-slate-400 font-mono block mt-0.5"><?= date('h:i A', strtotime($item['archived_at'])) ?></span>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400">—</span>
                                    <?php endif; ?>
                                </td>

                                <td class="px-3 sm:px-4 md:px-5 py-3 md:py-5 whitespace-nowrap">
                                    <span class="status-pill text-[10px] sm:text-xs <?= status_badge($item['archive_reason'] ?: 'Archived') ?>">
                                        <?= e($item['archive_reason'] ?: 'Archived') ?>
                                    </span>
                                </td>

                                <td class="px-3 sm:px-4 md:px-7 py-3 md:py-5 text-right whitespace-nowrap">
                                    <?php 
                                        $itemCategory = strtolower(trim($item['category'] ?? ''));
                                        $isCategoryLocked = in_array($itemCategory, $archivedCategoryNames, true);
                                    ?>
                                    
                                    <?php if ($isCategoryLocked): ?>
                                        <div class="flex flex-col items-end">
                                            <span class="text-[10px] font-bold text-error uppercase tracking-tighter">Category Hidden</span>
                                            <span class="text-[9px] text-secondary">Restore category first</span>
                                        </div>
                                    <?php else: ?>
                                        <button 
                                            type="button"
                                            class="text-xs font-black uppercase tracking-widest text-primary hover:underline"
                                            onclick="window.showConfirmModal('Restore Product', 'Are you sure you want to restore \'<?= e(addslashes($item['name'])) ?>\' back to active inventory?', () => window.location.href='actions/restore_product.php?id=<?= (int)$item['id'] ?>&return=<?= urlencode(build_archive_url()) ?>')"
                                        >
                                            Restore
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="px-4 md:px-7 py-10 text-center text-secondary">
                                    <p class="text-secondary font-medium text-sm">
                                        <?= $recSearch !== '' ? 'No archived records matching "' . e($recSearch) . '".' : 'No archived products found.' ?>
                                    </p>
                                    <?php if ($recSearch !== ''): ?>
                                        <button type="button" onclick="window.clearArchiveSearch('records')" class="inline-block mt-2 text-xs font-bold text-[#EC1760] hover:underline cursor-pointer">
                                            Clear records search
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>

                </table>
            </div>

            <!-- Archival Records Pagination Footer -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                <p class="text-xs text-slate-500 font-medium shrink-0">
                    Showing
                    <span class="font-bold text-slate-700"><?= number_format($prodTotal > 0 ? $recOffset + 1 : 0) ?></span>
                    –
                    <span class="font-bold text-slate-700"><?= number_format(min($recOffset + $recLimit, $prodTotal)) ?></span>
                    of
                    <span class="font-bold text-slate-700"><?= number_format($prodTotal) ?></span>
                    records
                </p>

                <div class="flex items-center gap-3 flex-wrap justify-center">
                    <!-- Limit selector -->
                    <div class="flex items-center gap-1.5">
                        <label class="text-xs text-slate-500 font-semibold whitespace-nowrap">Records per page:</label>
                        <select
                                class="text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 outline-none focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] cursor-pointer">
                            <?php foreach ($allowedLimits as $opt): ?>
                                <option value="<?= e(build_archive_url(['rec_limit' => $opt, 'rec_page' => 1])) ?>#archival-records-section" <?= $opt === $recLimit ? 'selected' : '' ?>><?= $opt ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Page navigation -->
                    <div class="flex items-center gap-1">
                        <!-- Previous -->
                        <?php if ($recPage > 1): ?>
                            <a href="<?= e(build_archive_url(['rec_page' => $recPage - 1])) ?>#archival-records-section"
                               class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition-all flex items-center justify-center">
                                <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                            </a>
                        <?php else: ?>
                            <button disabled class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed flex items-center justify-center">
                                <span class="material-symbols-outlined text-sm leading-none">chevron_left</span>
                            </button>
                        <?php endif; ?>

                        <!-- Numbered pages -->
                        <?php
                        $recWindow = [];
                        for ($p = 1; $p <= $prodTotalPages; $p++) {
                            if ($p === 1 || $p === $prodTotalPages || abs($p - $recPage) <= 1) {
                                $recWindow[] = $p;
                            }
                        }
                        $prevRecP = null;
                        foreach ($recWindow as $p):
                            if ($prevRecP !== null && $p - $prevRecP > 1): ?>
                                <span class="px-1 text-xs text-slate-400 font-bold">…</span>
                            <?php endif; ?>
                            <a href="<?= e(build_archive_url(['rec_page' => $p])) ?>#archival-records-section"
                               class="min-w-[30px] px-2 py-1.5 rounded-lg text-xs font-bold border transition-all text-center <?= $p === $recPage ? 'bg-[#EC1760] text-white border-[#EC1760] shadow-xs' : 'bg-white border-slate-200 text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760]' ?>">
                                <?= $p ?>
                            </a>
                        <?php $prevRecP = $p; endforeach; ?>

                        <!-- Next -->
                        <?php if ($recPage < $prodTotalPages): ?>
                            <a href="<?= e(build_archive_url(['rec_page' => $recPage + 1])) ?>#archival-records-section"
                               class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition-all flex items-center justify-center">
                                <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                            </a>
                        <?php else: ?>
                            <button disabled class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed flex items-center justify-center">
                                <span class="material-symbols-outlined text-sm leading-none">chevron_right</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            </div>

        </section>

        <?php render_product_modal(); ?>
    </div>

</main>

<script>
(function() {
    const activeArchiveState = {
        category: <?= json_encode($selectedCategory) ?>,
        acc_search: <?= json_encode($accSearch) ?>,
        cat_search: <?= json_encode($catSearch) ?>,
        rec_search: <?= json_encode($recSearch) ?>,
        acc_page: <?= (int)$accPage ?>,
        cat_page: <?= (int)$catPage ?>,
        rec_page: <?= (int)$recPage ?>,
        acc_limit: <?= (int)$accLimit ?>,
        cat_limit: <?= (int)$catLimit ?>,
        rec_limit: <?= (int)$recLimit ?>
    };

    const sectionMeta = {
        accounts: {
            inputId: 'acc_search_input',
            clearBtnId: 'acc_clear_btn',
            contentId: 'archived-accounts-content',
            containerId: 'archived-accounts-section',
            searchKey: 'acc_search',
            pageKey: 'acc_page',
            limitKey: 'acc_limit',
            abortController: null
        },
        categories: {
            inputId: 'cat_search_input',
            clearBtnId: 'cat_clear_btn',
            contentId: 'archived-categories-content',
            containerId: 'archived-categories-section',
            searchKey: 'cat_search',
            pageKey: 'cat_page',
            limitKey: 'cat_limit',
            abortController: null
        },
        records: {
            inputId: 'rec_search_input',
            clearBtnId: 'rec_clear_btn',
            contentId: 'archival-records-content',
            containerId: 'archival-records-section',
            searchKey: 'rec_search',
            pageKey: 'rec_page',
            limitKey: 'rec_limit',
            abortController: null
        }
    };

    function buildArchiveQueryString(overrides = {}) {
        const merged = { ...activeArchiveState, ...overrides };
        const params = new URLSearchParams();
        for (const [key, val] of Object.entries(merged)) {
            if (val !== null && val !== undefined && val !== '') {
                params.set(key, val);
            }
        }
        return params.toString();
    }

    function syncClearButtons() {
        for (const meta of Object.values(sectionMeta)) {
            const input = document.getElementById(meta.inputId);
            const clearBtn = document.getElementById(meta.clearBtnId);
            if (input && clearBtn) {
                if (input.value.trim().length > 0) {
                    clearBtn.classList.remove('hidden');
                } else {
                    clearBtn.classList.add('hidden');
                }
            }
        }
    }

    function fetchSection(sectionName, newParams = {}, skipHistory = false) {
        const meta = sectionMeta[sectionName];
        if (!meta) return;

        // Abort previous pending fetch for this section
        if (meta.abortController) {
            meta.abortController.abort();
        }
        meta.abortController = new AbortController();

        // Update active state
        for (const [k, v] of Object.entries(newParams)) {
            activeArchiveState[k] = v;
        }

        // Always keep currently typed search query in sync if not explicitly passed
        const currentInput = document.getElementById(meta.inputId);
        if (currentInput && newParams[meta.searchKey] === undefined) {
            activeArchiveState[meta.searchKey] = currentInput.value.trim();
        }

        // Update browser URL silently without page reload
        const fullQs = buildArchiveQueryString();
        const newUrl = 'archived.php' + (fullQs ? '?' + fullQs : '');
        if (!skipHistory) {
            window.history.replaceState({ ...activeArchiveState }, '', newUrl);
        }

        const contentEl = document.getElementById(meta.contentId);
        if (contentEl) {
            contentEl.style.opacity = '0.45';
            contentEl.style.pointerEvents = 'none';
        }

        const fetchUrl = 'archived.php?' + fullQs + '&ajax_section=' + encodeURIComponent(sectionName);

        fetch(fetchUrl, {
            signal: meta.abortController.signal,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.text();
        })
        .then(html => {
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = html.trim();
            const newContent = tempDiv.querySelector('#' + meta.contentId) || tempDiv.firstElementChild;
            const targetEl = document.getElementById(meta.contentId);

            if (newContent && targetEl) {
                targetEl.innerHTML = newContent.innerHTML;
            } else if (targetEl) {
                targetEl.innerHTML = html;
            }

            // Sync input value & clear button
            const input = document.getElementById(meta.inputId);
            if (input && activeArchiveState[meta.searchKey] !== undefined) {
                input.value = activeArchiveState[meta.searchKey];
            }
            syncClearButtons();

            // Sync category filter dropdown if category was updated
            const catSelect = document.getElementById('records_category_filter');
            if (catSelect && activeArchiveState.category) {
                catSelect.value = activeArchiveState.category;
            }
        })
        .catch(err => {
            if (err.name !== 'AbortError') {
                console.error('Archive section fetch error (' + sectionName + '):', err);
            }
        })
        .finally(() => {
            const restoredEl = document.getElementById(meta.contentId);
            if (restoredEl) {
                restoredEl.style.opacity = '1';
                restoredEl.style.pointerEvents = '';
            }
            meta.abortController = null;
        });
    }

    // Debounce timer map
    const debounceTimers = {};

    function setupLiveSearch(sectionName) {
        const meta = sectionMeta[sectionName];
        if (!meta) return;

        const input = document.getElementById(meta.inputId);
        if (!input) return;

        input.addEventListener('input', () => {
            syncClearButtons();
            clearTimeout(debounceTimers[sectionName]);
            debounceTimers[sectionName] = setTimeout(() => {
                const query = input.value.trim();
                fetchSection(sectionName, {
                    [meta.searchKey]: query,
                    [meta.pageKey]: 1
                });
            }, 250);
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(debounceTimers[sectionName]);
                const query = input.value.trim();
                fetchSection(sectionName, {
                    [meta.searchKey]: query,
                    [meta.pageKey]: 1
                });
            }
        });
    }

    // Intercept clicks on pagination buttons and select changes inside sections
    function setupDelegatedControls(sectionName) {
        const meta = sectionMeta[sectionName];
        if (!meta) return;

        const container = document.getElementById(meta.containerId);
        if (!container) return;

        container.addEventListener('click', (e) => {
            const link = e.target.closest('a');
            if (!link) return;

            const href = link.getAttribute('href');
            if (!href || !href.includes('archived.php')) return;

            e.preventDefault();
            const url = new URL(link.href, window.location.href);
            const overrides = {};
            for (const [k, v] of url.searchParams.entries()) {
                overrides[k] = v;
            }

            fetchSection(sectionName, overrides);
        });

        container.addEventListener('change', (e) => {
            const select = e.target.closest('select');
            if (!select) return;

            const val = select.value;
            if (!val || !val.includes('archived.php')) return;

            e.preventDefault();
            const url = new URL(val, window.location.href);
            const overrides = {};
            for (const [k, v] of url.searchParams.entries()) {
                overrides[k] = v;
            }

            fetchSection(sectionName, overrides);
        });
    }

    // Global helper methods
    window.submitArchiveSearch = function(sectionName) {
        const meta = sectionMeta[sectionName];
        if (!meta) return;
        const input = document.getElementById(meta.inputId);
        const query = input ? input.value.trim() : '';
        clearTimeout(debounceTimers[sectionName]);
        fetchSection(sectionName, {
            [meta.searchKey]: query,
            [meta.pageKey]: 1
        });
    };

    window.clearArchiveSearch = function(sectionName) {
        const meta = sectionMeta[sectionName];
        if (!meta) return;
        const input = document.getElementById(meta.inputId);
        if (input) {
            input.value = '';
            input.focus();
        }
        syncClearButtons();
        clearTimeout(debounceTimers[sectionName]);
        fetchSection(sectionName, {
            [meta.searchKey]: '',
            [meta.pageKey]: 1
        });
    };

    window.handleCategoryFilterChange = function(newCategory) {
        fetchSection('records', {
            category: newCategory,
            rec_page: 1
        });
    };

    // Popstate handling for browser back/forward buttons
    window.addEventListener('popstate', (e) => {
        if (e.state) {
            Object.assign(activeArchiveState, e.state);
            ['accounts', 'categories', 'records'].forEach(sec => {
                const meta = sectionMeta[sec];
                const input = document.getElementById(meta.inputId);
                if (input && activeArchiveState[meta.searchKey] !== undefined) {
                    input.value = activeArchiveState[meta.searchKey];
                }
                fetchSection(sec, {}, true);
            });
            syncClearButtons();
        }
    });

    // Initialize all 3 sections
    ['accounts', 'categories', 'records'].forEach(sec => {
        setupLiveSearch(sec);
        setupDelegatedControls(sec);
    });

    syncClearButtons();
})();
</script>

<?php render_footer(); ?>
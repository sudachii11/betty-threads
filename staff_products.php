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

$categories = fetch_all($pdo, 'SELECT * FROM categories WHERE is_archived = 0 ORDER BY name ASC');

$validCategories = ['all'];
foreach ($categories as $cat) {
    $validCategories[] = strtolower($cat['name']);
}

$category = strtolower(trim($_GET['category'] ?? 'all'));
if (!in_array($category, $validCategories, true)) {
    $category = 'all';
}

/*
|--------------------------------------------------------------------------
| Product cards & Variant mapping
| Fetch all active products and group variants under each product name/category
|--------------------------------------------------------------------------
*/
$sql = '
    SELECT *
    FROM products
    WHERE is_archived = 0
    ORDER BY name ASC, id ASC
';
$rawProducts = fetch_all($pdo, $sql);

// Group variants by product name + category
$groupedProducts = [];
foreach ($rawProducts as $item) {
    $groupKey = strtolower($item['name'] . '___' . $item['category']);
    if (!isset($groupedProducts[$groupKey])) {
        $groupedProducts[$groupKey] = [
            'name' => $item['name'],
            'category' => $item['category'],
            'image_url' => $item['image_url'],
            'details' => $item['details'],
            'total_stock' => 0,
            'min_price' => (float)$item['price'],
            'max_price' => (float)$item['price'],
            'variants' => [],
        ];
    }
    
    $groupedProducts[$groupKey]['total_stock'] += (int)$item['stock_quantity'];
    $groupedProducts[$groupKey]['min_price'] = min($groupedProducts[$groupKey]['min_price'], (float)$item['price']);
    $groupedProducts[$groupKey]['max_price'] = max($groupedProducts[$groupKey]['max_price'], (float)$item['price']);
    $groupedProducts[$groupKey]['variants'][] = $item;
}

/*
|--------------------------------------------------------------------------
| Build cart display from session
|--------------------------------------------------------------------------
*/
$cartSession = $_SESSION['staff_cart'] ?? [];
$cartItems = [];
$subtotal = 0.0;

if (!empty($cartSession)) {
    $productIds = [];

    foreach ($cartSession as $row) {
        if (!empty($row['product_id'])) {
            $productIds[] = (int)$row['product_id'];
        }
    }

    $productIds = array_values(array_unique(array_filter($productIds)));

    if ($productIds) {
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $productRows = fetch_all($pdo, "SELECT * FROM products WHERE id IN ($placeholders)", $productIds);

        $productMap = [];
        foreach ($productRows as $productRow) {
            $productMap[(int)$productRow['id']] = $productRow;
        }

        foreach ($cartSession as $cartKey => $row) {
            $productId = (int)($row['product_id'] ?? 0);
            $qty = (int)($row['qty'] ?? 0);

            if ($productId <= 0 || $qty <= 0 || !isset($productMap[$productId])) {
                continue;
            }

            $product = $productMap[$productId];
            $unitPrice = isset($row['price']) ? (float)$row['price'] : (float)$product['price'];
            $lineTotal = $unitPrice * $qty;
            $subtotal += $lineTotal;

            $cartItems[] = [
                'cart_key' => $cartKey,
                'id' => $productId,
                'name' => $product['name'],
                'image_url' => $product['image_url'],
                'price' => $unitPrice,
                'cart_qty' => $qty,
                'selected_color' => $row['selected_color'] ?? '',
                'selected_size' => $row['selected_size'] ?? '',
                'category' => $product['category'],
                'line_total' => $lineTotal,
            ];
        }
    }
}

$totals = [
    'subtotal' => $subtotal,
    'total' => $subtotal,
];

$skeletonType = 'cards';
render_head('Staff Products | Betty Threads');
render_sidebar('staff_products.php');
?>
<main class="content-shell">
<?php render_topbar('Search products...', true); ?>
<div class="p-6 xl:p-8 max-w-[1700px] mx-auto">
<?php render_flash(); ?>

<!-- Inline Toast for AJAX Actions -->
<div id="staffPosToast" class="fixed top-5 right-5 z-[200] max-w-sm hidden transition-all duration-300">
    <div class="flex items-center gap-3 px-4 py-3 rounded-2xl shadow-xl text-sm font-semibold text-white bg-slate-900 border border-slate-700/50" id="staffPosToastInner">
        <span class="material-symbols-outlined text-lg" id="staffPosToastIcon">check_circle</span>
        <span id="staffPosToastMessage">Action completed</span>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_380px] gap-8 items-start products-grid-wrap">

    <!-- LEFT: Product Catalog Header & Grid -->
    <div>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-6 gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h2 class="font-headline text-3xl font-bold tracking-tight text-slate-900">Staff POS Product Catalog</h2>
                <p class="text-xs text-slate-500 font-medium">Select variation directly from card or scan item QR code to add immediately to current sale.</p>
            </div>

            <!-- Quick Action Bar: Scan QR Code -->
            <div class="flex items-center gap-3">
                <button type="button" id="openQrScanModal"
                        class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-5 py-2.5 rounded-xl shadow-md shadow-[#EC1760]/20 hover:scale-[1.02] active:scale-95 transition-transform text-sm flex items-center gap-2">
                    <span class="material-symbols-outlined text-xl">qr_code_scanner</span>
                    Scan QR
                </button>
            </div>
        </div>

        <!-- Category Filters Pill Bar -->
        <div class="flex items-center justify-between mb-6 flex-wrap gap-4 bg-slate-100/80 p-1.5 rounded-2xl border border-slate-200/60" id="categoryFilterBar">
            <div class="flex flex-wrap gap-1.5 text-xs font-bold">
                <a href="staff_products.php?category=all" 
                   data-category-btn="all"
                   class="category-filter-btn px-5 py-2.5 rounded-xl transition <?= $category === 'all' ? 'bg-white text-primary shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
                    All Products
                </a>
                <?php foreach ($categories as $cat): ?>
                    <?php $catSlug = strtolower($cat['name']); ?>
                    <a href="staff_products.php?category=<?= urlencode($catSlug) ?>" 
                       data-category-btn="<?= e($catSlug) ?>"
                       class="category-filter-btn px-5 py-2.5 rounded-xl transition <?= $category === $catSlug ? 'bg-white text-primary shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
                        <?= e($cat['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Interactive Product Catalog Grid with Drill-down Variations View -->
        <?php if (!empty($groupedProducts)): ?>
        
        <!-- Drill-down Back Header (Hidden by default, shown when viewing product variants) -->
        <div id="variantViewHeader" class="hidden items-center justify-between gap-4 mb-5 p-4 bg-slate-100/90 rounded-2xl border border-slate-200">
            <div class="flex items-center gap-3">
                <button type="button" id="backToMainCatalogBtn" 
                        class="px-4 py-2 rounded-xl bg-white text-slate-700 font-bold text-xs shadow-sm hover:bg-slate-200 transition flex items-center gap-1.5 border border-slate-200">
                    <span class="material-symbols-outlined text-base">arrow_back</span>
                    Back to Catalog
                </button>
                <div>
                    <h3 id="variantViewTitle" class="font-headline font-bold text-lg text-slate-900 leading-tight">Product Variations</h3>
                    <p id="variantViewSub" class="text-xs text-slate-500 font-medium">Select a specific variation below to add directly to sale.</p>
                </div>
            </div>
            <span id="variantCountBadge" class="text-xs font-bold px-3 py-1 bg-primary/10 text-primary rounded-full"></span>
        </div>

        <!-- MAIN PRODUCTS GRID VIEW -->
        <div id="mainProductsGrid" class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-5">
            <?php foreach ($groupedProducts as $groupKey => $item): ?>
            <?php
                $stockQty = (int)$item['total_stock'];

                if ($stockQty <= 0) {
                    $status = 'Out of Stock';
                } elseif ($stockQty <= 10) {
                    $status = 'Critical';
                } else {
                    $status = 'Sufficient';
                }

                $minPrice = (float)$item['min_price'];
                $maxPrice = (float)$item['max_price'];

                if ($minPrice === $maxPrice) {
                    $displayPrice = money($minPrice);
                } else {
                    $displayPrice = money($minPrice) . ' - ' . money($maxPrice);
                }

                $statusClass = status_badge($status);
                $statusLabel = $status === 'Out of Stock' ? 'Out' : $status;
                $variants = $item['variants'];
                $isSingleVariant = count($variants) === 1;
                $matchesInitialCategory = ($category === 'all' || strtolower($item['category']) === $category);
            ?>
            <div class="p-2.5 flex flex-col h-full bg-white hover:shadow-sm transition group border border-slate-200 rounded-lg cursor-pointer product-group-card" 
                 data-product-card 
                 data-group-key="<?= e($groupKey) ?>"
                 data-name="<?= e(strtolower($item['name'])) ?>" 
                 data-category="<?= e(strtolower($item['category'])) ?>" 
                 data-details="<?= e(strtolower((string)($item['details'] ?? ''))) ?>"
                 data-single="<?= $isSingleVariant ? '1' : '0' ?>"
                 data-variants='<?= e(json_encode($variants)) ?>'
                 style="<?= $matchesInitialCategory ? '' : 'display: none;' ?>">
                
                <!-- Product Image Header -->
                <div class="relative w-full h-40 rounded-md bg-slate-50 overflow-hidden mb-2 border border-slate-100">
                    <img
                        src="<?= e(product_image($item['image_url'])) ?>"
                        alt="<?= e($item['name']) ?>"
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                        onerror="this.onerror=null;this.src='assets/images/placeholder.png';"
                    >
                    <div class="absolute top-2.5 left-2.5 flex flex-col gap-1">
                        <span class="status-pill <?= $statusClass ?> shadow-sm text-[10px]">
                            <?= e($statusLabel) ?>
                        </span>
                    </div>
                    <div class="absolute bottom-2.5 right-2.5 bg-slate-900/80 backdrop-blur-sm text-white px-2 py-0.5 rounded text-[10px] font-bold">
                        Stock: <?= $stockQty ?>
                    </div>
                </div>

                <!-- Product Title & Price Range -->
                <div class="mb-2 flex-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">
                        <?= e($item['category']) ?>
                    </span>
                    <h4 class="text-sm font-headline font-bold text-slate-900 leading-snug line-clamp-1 mt-0.5 mb-1">
                        <?= e($item['name']) ?>
                    </h4>
                    <p class="text-sm font-bold text-gray-800">
                        <?= e($displayPrice) ?>
                    </p>
                </div>

                <!-- Action Button -->
                <div class="mt-auto pt-2.5 border-t border-slate-100">
                    <?php if ($isSingleVariant): ?>
                        <form action="actions/ajax_staff_add_to_cart.php" method="post" class="ajax-add-cart-form">
                            <input type="hidden" name="qty" value="1">
                            <input type="hidden" name="product_id" value="<?= (int)$variants[0]['id'] ?>">
                            <input type="hidden" name="selected_color" value="<?= e($variants[0]['color']) ?>">
                            <input type="hidden" name="selected_size" value="<?= e($variants[0]['size']) ?>">
                            <button
                                type="submit"
                                class="w-full py-2 rounded-lg bg-[#EC1760] hover:bg-[#d61355] text-white font-bold text-xs shadow hover:scale-[1.01] active:scale-95 transition-transform flex items-center justify-center gap-1.5 <?= ($stockQty <= 0) ? 'opacity-50 cursor-not-allowed' : '' ?>"
                                <?= ($stockQty <= 0) ? 'disabled' : '' ?>
                            >
                                <span class="material-symbols-outlined text-base">add_shopping_cart</span>
                                Add to Sale
                            </button>
                        </form>
                    <?php else: ?>
                        <button
                            type="button"
                            class="w-full py-2 rounded-lg bg-slate-50 border border-slate-200 hover:bg-slate-100 hover:border-slate-300 text-slate-700 font-bold text-xs transition flex items-center justify-center gap-1.5 shadow-sm open-variant-view-btn"
                        >
                            <span class="material-symbols-outlined text-base">grid_view</span>
                            Choose Variant (<?= count($variants) ?>)
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- DRILL-DOWN VARIATIONS GRID VIEW (Populated on card click) -->
        <div id="variantProductsGrid" class="hidden grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-5">
            <!-- Dynamically injected via JS -->
        </div>

        <div id="searchNoResults" class="panel p-10 text-center text-slate-400 font-medium hidden mt-4">
            No products matched your search keyword.
        </div>
        <?php else: ?>
        <div class="panel p-10 text-center text-slate-400 font-medium">
            No products found in this category.
        </div>
        <?php endif; ?>
    </div>

    <!-- RIGHT: Current Order POS Sidebar -->
    <aside class="current-order-panel panel p-6 sticky top-24 w-full flex flex-col max-h-[calc(100vh-6rem)] border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between mb-4 shrink-0 pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-xl">shopping_cart</span>
                <h3 class="font-headline text-xl font-bold text-slate-900">Current Sale</h3>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" 
                        id="openVoidSaleBtn" 
                        class="text-xs font-bold text-red-600 hover:text-white hover:bg-red-600 border border-red-300 hover:border-red-600 rounded-lg px-2.5 py-1 flex items-center gap-1 transition shadow-2xs <?= empty($cartItems) ? 'hidden' : '' ?>"
                        title="Void and clear current sale">
                    <span class="material-symbols-outlined text-sm">remove_shopping_cart</span>
                    Void Sale
                </button>
                <span class="text-xs bg-primary/10 text-primary px-3 py-1 rounded-full font-bold">STAFF POS</span>
            </div>
        </div>

        <!-- Cart Items List -->
        <div class="space-y-3 mb-4 min-h-[200px] flex-1 overflow-y-auto pr-1">
            <?php foreach ($cartItems as $item): ?>
            <div class="order-card p-3 bg-slate-50 border border-slate-200/80 rounded-2xl flex items-center gap-3"
                 data-cart-key="<?= e($item['cart_key']) ?>"
                 data-name="<?= e($item['name']) ?>"
                 data-category="<?= e($item['category'] ?? '') ?>"
                 data-color="<?= e($item['selected_color'] ?? '') ?>"
                 data-size="<?= e($item['selected_size'] ?? '') ?>"
                 data-unit-price="<?= (float)$item['price'] ?>"
                 data-line-total="<?= (float)$item['line_total'] ?>"
                 data-qty="<?= (int)$item['cart_qty'] ?>">
                <img src="<?= e(product_image($item['image_url'])) ?>" alt="<?= e($item['name']) ?>"
                     class="w-12 h-12 rounded-xl object-cover shrink-0 border border-slate-200">
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-slate-900 text-xs line-clamp-1"><?= e($item['name']) ?></p>
                    <?php if (!empty($item['selected_color']) || !empty($item['selected_size'])): ?>
                    <p class="text-[10px] text-slate-500 font-semibold order-item-variants mt-0.5">
                        <?= !empty($item['selected_color']) ? e($item['selected_color']) : '' ?>
                        <?= (!empty($item['selected_color']) && !empty($item['selected_size'])) ? ' • ' : '' ?>
                        <?= !empty($item['selected_size']) ? e($item['selected_size']) : '' ?>
                    </p>
                    <?php endif; ?>
                    <div class="flex items-center gap-1.5 mt-1">
                        <button type="button"
                            class="pos-qty-btn w-5 h-5 rounded bg-white text-slate-700 hover:bg-[#EC1760] hover:text-white hover:border-[#EC1760] transition flex items-center justify-center font-bold text-xs border border-slate-200"
                            data-cart-key="<?= e($item['cart_key']) ?>" data-action="minus">−</button>
                        <input type="number"
                            class="order-item-qty pos-qty-input w-10 h-5 text-center text-xs font-bold text-slate-800 border border-slate-200 rounded bg-white outline-none focus:border-[#EC1760] focus:ring-1 focus:ring-[#EC1760]/30 transition"
                            value="<?= (int)$item['cart_qty'] ?>" min="1" max="<?= (int)($item['stock_quantity'] ?? 999) ?>" data-cart-key="<?= e($item['cart_key']) ?>" data-original="<?= (int)$item['cart_qty'] ?>"
                            style="appearance:textfield;-moz-appearance:textfield;">
                        <button type="button"
                            class="pos-qty-btn w-5 h-5 rounded bg-white text-slate-700 hover:bg-[#EC1760] hover:text-white hover:border-[#EC1760] transition flex items-center justify-center font-bold text-xs border border-slate-200"
                            data-cart-key="<?= e($item['cart_key']) ?>" data-action="plus">+</button>
                        <span class="text-xs font-bold text-primary ml-1 pos-line-total"><?= money($item['line_total']) ?></span>
                    </div>
                </div>
                <div class="flex flex-col items-center gap-1 shrink-0">
                    <button type="button" 
                            class="text-slate-400 hover:text-primary transition p-1 edit-cart-item-btn"
                            data-cart-key="<?= e($item['cart_key']) ?>"
                            data-product-name="<?= e($item['name']) ?>"
                            data-category="<?= e($item['category']) ?>"
                            data-color="<?= e($item['selected_color']) ?>"
                            data-size="<?= e($item['selected_size']) ?>"
                            data-qty="<?= (int)$item['cart_qty'] ?>"
                            title="Edit Item"
                    >
                        <span class="material-symbols-outlined text-base">edit</span>
                    </button>
                    <button type="button"
                            class="p-1 text-slate-400 hover:text-red-600 transition void-item-btn"
                            data-cart-key="<?= e($item['cart_key']) ?>"
                            data-item-name="<?= e($item['name']) ?>"
                            data-item-qty="<?= (int)$item['cart_qty'] ?>"
                            data-item-total="<?= e(money($item['line_total'])) ?>"
                            data-item-variants="<?= e(implode(' • ', array_filter([$item['selected_color'] ?? '', $item['selected_size'] ?? '']))) ?>"
                            title="Void Item">
                        <span class="material-symbols-outlined text-base">delete</span>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (!$cartItems): ?>
            <div class="border-2 border-dashed border-slate-200 rounded-2xl p-8 text-center text-slate-400 text-xs font-medium flex flex-col items-center justify-center gap-2">
                <span class="material-symbols-outlined text-3xl text-slate-300">remove_shopping_cart</span>
                <span>No items added to sale yet.</span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Total Price Banner -->
        <div class="space-y-2 text-sm mb-4 pt-3 border-t border-slate-100 shrink-0">
            <div class="flex justify-between items-baseline pt-1">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Payable</span>
                <span class="text-2xl font-headline font-bold text-primary"><?= money($totals['total']) ?></span>
            </div>
        </div>

        <!-- Checkout Form -->
        <form action="actions/staff_checkout_cart.php" method="post" class="space-y-3 shrink-0" id="checkoutForm">
            <div>
                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Payment Method</label>
                <div class="grid grid-cols-2 gap-2 mb-3">
                    <label class="cursor-pointer">
                        <input type="radio" name="payment_method" value="Cash" class="peer sr-only" checked id="pmCash">
                        <div class="rounded-xl border border-slate-200 py-2.5 text-center font-bold text-xs text-slate-600 peer-checked:bg-primary/10 peer-checked:text-primary peer-checked:border-primary transition flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-base">payments</span> Cash
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="payment_method" value="GCash" class="peer sr-only" id="pmGCash">
                        <div class="rounded-xl border border-slate-200 py-2.5 text-center font-bold text-xs text-slate-600 peer-checked:bg-primary/10 peer-checked:text-primary peer-checked:border-primary transition flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-base">account_balance_wallet</span> GCash
                        </div>
                    </label>
                </div>
                
                <div id="cashInputContainer">
                    <input type="number" id="cashReceived" name="cash_received" step="0.01" class="form-input w-full text-sm py-2.5 font-semibold" placeholder="Cash Received Amount (₱)" required>
                </div>
                
                <div id="gcashInputContainer" class="hidden">
                    <input type="text" id="referenceNumber" name="reference_number" maxlength="21" oninput="this.value = this.value.replace(/[^a-zA-Z0-9]/g, '').slice(0, 21);" class="form-input w-full text-sm py-2.5 font-semibold" placeholder="GCash Reference Number (Max 21 chars)">
                </div>
            </div>

            <div id="changeDisplay" class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/80">
                <div class="flex justify-between items-center">
                    <span class="text-slate-500 font-bold text-[10px] uppercase tracking-widest">Change</span>
                    <span id="changeAmount" class="text-xl font-bold text-emerald-600">₱0.00</span>
                </div>
            </div>

            <div id="paymentError" class="hidden bg-red-50 text-red-600 text-xs font-bold p-3 rounded-xl border border-red-200"></div>

            <button type="submit" class="bg-[#EC1760] hover:bg-[#d61355] w-full text-white font-bold py-3.5 rounded-xl shadow-lg shadow-[#EC1760]/20 hover:scale-[1.01] active:scale-95 transition-transform text-sm flex items-center justify-center gap-2">
                <span class="material-symbols-outlined text-lg">check_circle</span>
                Complete Sale
            </button>
            <button type="button" 
                    id="voidSaleSecondaryBtn" 
                    class="w-full py-2.5 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 hover:border-red-300 font-bold text-xs flex items-center justify-center gap-1.5 transition <?= empty($cartItems) ? 'hidden' : '' ?>"
                    title="Void and clear current sale">
                <span class="material-symbols-outlined text-base">remove_shopping_cart</span>
                Void Sale
            </button>
        </form>
    </aside>
</div>

<!-- QR SCANNER MODAL -->
<div id="qrScanModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-sm px-4">
    <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl relative space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-xl">qr_code_scanner</span>
                <h3 class="text-lg font-headline font-bold text-slate-900">Scan Product QR / Barcode</h3>
            </div>
            <button type="button" id="closeQrScanModal" class="text-2xl font-bold text-slate-400 hover:text-slate-800 transition">&times;</button>
        </div>

        <!-- Scanner Video Container -->
        <div class="relative w-full rounded-2xl overflow-hidden bg-slate-900 border-2 border-slate-200">
            <div id="qr-reader" class="w-full min-h-[250px]"></div>
        </div>

        <!-- Scanned Product Preview Display -->
        <div id="scannedProductCard" class="hidden p-3.5 bg-slate-50 border border-slate-200 rounded-2xl flex items-center gap-3">
            <img id="scannedProdImg" src="" class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0">
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-1">
                    <h4 id="scannedProdName" class="font-headline font-bold text-xs text-slate-900 line-clamp-1"></h4>
                    <span id="scannedProdBadge" class="text-[10px] font-bold px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded-full shrink-0">Added +1</span>
                </div>
                <p id="scannedProdDetails" class="text-[10px] text-slate-500 font-semibold mt-0.5"></p>
                <p id="scannedProdPrice" class="text-xs font-bold text-primary mt-1"></p>
            </div>
        </div>

        <!-- Quantity Selector per Scan -->
        <div class="pt-1 space-y-3">
            <div class="flex items-center justify-between bg-slate-50 p-3.5 rounded-2xl border border-slate-200">
                <div>
                    <label for="scanQtyInput" class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base text-primary">add_shopping_cart</span>
                        Quantity per Scan:
                    </label>
                    <p class="text-[10px] text-slate-500 font-medium mt-0.5">Amount added to sale on each camera scan</p>
                </div>
                <div class="flex items-center gap-1.5">
                    <button type="button" id="scanQtyMinus" class="w-8 h-8 rounded-xl bg-white text-slate-700 font-bold border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-sm shadow-sm transition active:scale-95">-</button>
                    <input type="number" id="scanQtyInput" value="1" min="1" max="99" class="w-12 text-center text-sm font-bold bg-white border border-slate-200 rounded-xl py-1.5 focus:outline-none focus:border-primary shadow-inner">
                    <button type="button" id="scanQtyPlus" class="w-8 h-8 rounded-xl bg-white text-slate-700 font-bold border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-sm shadow-sm transition active:scale-95">+</button>
                </div>
            </div>
            <div id="qrScanStatus" class="text-xs font-semibold text-center text-slate-500 min-h-[20px]"></div>

            <button type="button" id="proceedToSalesBtn" class="bg-[#EC1760] hover:bg-[#d61355] w-full text-white font-bold py-3 rounded-xl shadow-lg shadow-[#EC1760]/20 hover:scale-[1.01] active:scale-95 transition-transform text-xs flex items-center justify-center gap-2 mt-2">
                <span class="material-symbols-outlined text-base">shopping_bag</span>
                Done / Proceed to Sales Checkout
            </button>
        </div>
    </div>
</div>

<div id="productOptionModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 px-4">
    <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl relative">
        <button
            type="button"
            id="closeProductModal"
            class="absolute right-4 top-3 text-2xl font-bold text-secondary hover:text-black"
        >
            &times;
        </button>

        <h3 id="modalProductTitle" class="text-2xl font-bold mb-5">Select Options</h3>

        <form action="actions/staff_add_to_cart.php" method="post" id="productOptionForm" class="space-y-4">
            <input type="hidden" name="product_id" id="modalProductId">
            <input type="hidden" name="old_cart_key" id="modalOldCartKey">

            <div id="colorField" class="hidden">
                <label for="modalColor" class="block text-sm font-medium mb-1">Color</label>
                <select id="modalColor" name="selected_color" class="form-select w-full">
                    <option value="">Select color</option>
                </select>
            </div>

            <div id="sizeField" class="hidden">
                <label for="modalSize" class="block text-sm font-medium mb-1">Size</label>
                <select id="modalSize" name="selected_size" class="form-select w-full">
                    <option value="">Select size</option>
                </select>
            </div>

            <div id="priceField">
                <label class="block text-sm font-medium mb-1">Price</label>
                <div id="modalPrice" class="form-input w-full bg-surface-container-low flex items-center">
                    ₱0.00
                </div>
            </div>

            <div id="quantityField">
                <label for="modalQty" class="block text-sm font-medium mb-1">Quantity</label>
                <input
                    type="number"
                    id="modalQty"
                    name="qty"
                    class="form-input w-full"
                    min="1"
                    max="1"
                    value="1"
                    placeholder="Enter quantity"
                >
                <p id="modalStockHelp" class="text-xs text-secondary mt-1">Available stock: 0</p>
            </div>

            <button type="submit" class="bg-[#EC1760] hover:bg-[#d61355] w-full text-white font-bold py-3 rounded-2xl shadow-lg shadow-[#EC1760]/20 transition-colors">
                Add to Sale
            </button>
        </form>
    </div>
</div>

<!-- POS CONFIRMATION MODAL -->
<div id="checkoutConfirmModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 px-4">
    <div class="w-full max-w-xl rounded-3xl bg-white shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-200">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-2xl font-bold">Review Order</h3>
            <button type="button" onclick="closeConfirmCheckout()" class="text-secondary hover:text-black text-2xl font-bold">&times;</button>
        </div>
        
        <div class="p-6">
            <div id="confirmItemsList" class="space-y-3 mb-6 max-h-[360px] overflow-y-auto pr-1">
                <!-- Items injected via JS -->
            </div>
            
            <div class="space-y-3 pt-4 border-t border-slate-100">
                <div class="flex justify-between text-secondary">
                    <span>Total Amount</span>
                    <span class="font-bold text-black" id="confirmTotal">₱0.00</span>
                </div>
                <div class="flex justify-between text-secondary">
                    <span>Payment Method</span>
                    <span class="font-bold text-black" id="confirmPaymentMethod">Cash</span>
                </div>
                <div id="confirmCashRow" class="flex justify-between text-secondary">
                    <span>Cash Received</span>
                    <span class="font-bold text-black" id="confirmCash">₱0.00</span>
                </div>
                <div id="confirmChangeRow" class="flex justify-between text-xl pt-2 font-bold text-emerald-600">
                    <span>Change</span>
                    <span id="confirmChange">₱0.00</span>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mt-8">
                <button type="button" onclick="closeConfirmCheckout()" class="py-4 rounded-2xl bg-surface-container-low font-bold hover:bg-slate-200 transition">
                    Go Back
                </button>
                <button type="button" id="finalConfirmBtn" class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-4 rounded-2xl shadow-lg shadow-[#EC1760]/20 hover:scale-[1.02] active:scale-95 transition-transform">
                    Confirm & Complete
                </button>
            </div>
        </div>
    </div>
</div>

<!-- VOID ITEM CONFIRMATION MODAL -->
<div id="voidItemModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-sm px-4">
    <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl overflow-hidden p-6 animate-in fade-in zoom-in duration-200 relative">
        <button type="button" onclick="closeVoidItemModal()" class="absolute right-4 top-4 text-slate-400 hover:text-slate-800 text-2xl font-bold leading-none">&times;</button>
        
        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-slate-100">
            <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-2xl">delete_sweep</span>
            </div>
            <div>
                <h3 class="font-headline font-bold text-lg text-slate-900 leading-tight">Void Item</h3>
                <p class="text-xs text-slate-500 font-medium">Remove item from sale & record in Activity Log</p>
            </div>
        </div>

        <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-3.5 mb-4 space-y-1">
            <div class="flex justify-between items-start">
                <p id="voidItemName" class="font-bold text-slate-900 text-sm line-clamp-1">Item Name</p>
                <span id="voidItemQtyBadge" class="text-xs font-bold px-2 py-0.5 bg-slate-200 text-slate-700 rounded-md shrink-0">Qty: 1</span>
            </div>
            <p id="voidItemVariants" class="text-xs text-slate-500 font-medium"></p>
            <p id="voidItemTotal" class="text-xs font-bold text-primary pt-0.5">₱0.00</p>
        </div>

        <form action="actions/staff_remove_from_cart.php" method="POST" id="voidItemForm" class="space-y-4">
            <input type="hidden" name="cart_key" id="voidItemCartKey">
            
            <div>
                <label for="voidItemReason" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Reason for Void <span class="text-red-500">*</span>
                </label>
                
                <!-- Quick Reason Chips -->
                <div class="flex flex-wrap gap-1.5 mb-2">
                    <button type="button" class="void-reason-chip text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Customer changed mind</button>
                    <button type="button" class="void-reason-chip text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Wrong item selected</button>
                    <button type="button" class="void-reason-chip text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Damaged / defective</button>
                    <button type="button" class="void-reason-chip text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Customer cannot pay</button>
                </div>
                
                <input type="text" 
                       id="voidItemReason" 
                       name="reason" 
                       required 
                       placeholder="Specify reason for voiding..." 
                       class="form-input w-full text-xs font-semibold py-2.5 rounded-xl border-slate-200 focus:border-red-500 focus:ring-red-500/20">
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2">
                <button type="button" onclick="closeVoidItemModal()" class="w-full py-3 bg-slate-100 text-slate-700 font-bold text-xs rounded-xl hover:bg-slate-200 transition">
                    Cancel
                </button>
                <button type="submit" class="w-full py-3 bg-red-600 hover:bg-red-700 text-white font-bold text-xs rounded-xl shadow-md shadow-red-600/20 hover:scale-[1.01] active:scale-95 transition-transform flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-base">check</span>
                    Confirm Void
                </button>
            </div>
        </form>
    </div>
</div>

<!-- VOID SALE CONFIRMATION MODAL -->
<div id="voidSaleModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-sm px-4">
    <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl overflow-hidden p-6 animate-in fade-in zoom-in duration-200 relative">
        <button type="button" onclick="closeVoidSaleModal()" class="absolute right-4 top-4 text-slate-400 hover:text-slate-800 text-2xl font-bold leading-none">&times;</button>
        
        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-slate-100">
            <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-2xl">remove_shopping_cart</span>
            </div>
            <div>
                <h3 class="font-headline font-bold text-lg text-slate-900 leading-tight">Void Entire Sale</h3>
                <p class="text-xs text-slate-500 font-medium">Clear all items from current sale & record in Activity Log</p>
            </div>
        </div>

        <div class="bg-red-50/60 border border-red-200/60 rounded-2xl p-4 mb-4 space-y-1.5">
            <div class="flex justify-between items-center text-xs text-slate-600">
                <span class="font-medium">Total Items to Void:</span>
                <span id="voidSaleItemCount" class="font-bold text-slate-900"><?= count($cartItems) ?> item(s)</span>
            </div>
            <div class="flex justify-between items-center text-xs text-slate-600">
                <span class="font-medium">Total Sale Value:</span>
                <span id="voidSaleTotalValue" class="font-bold text-primary text-sm"><?= money($totals['total']) ?></span>
            </div>
            <p class="text-[11px] text-red-600 font-medium pt-1 border-t border-red-100">
                Warning: This will clear all items from the current transaction.
            </p>
        </div>

        <form action="actions/staff_void_sale.php" method="POST" id="voidSaleForm" class="space-y-4">
            <div>
                <label for="voidSaleReason" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Reason for Void <span class="text-red-500">*</span>
                </label>
                
                <!-- Quick Reason Chips -->
                <div class="flex flex-wrap gap-1.5 mb-2">
                    <button type="button" class="void-sale-chip text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Customer cancelled order</button>
                    <button type="button" class="void-sale-chip text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Customer walked away</button>
                    <button type="button" class="void-sale-chip text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Payment declined</button>
                    <button type="button" class="void-sale-chip text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Reset / entry error</button>
                </div>
                
                <input type="text" 
                       id="voidSaleReason" 
                       name="reason" 
                       required 
                       placeholder="Specify reason for voiding entire sale..." 
                       class="form-input w-full text-xs font-semibold py-2.5 rounded-xl border-slate-200 focus:border-red-500 focus:ring-red-500/20">
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2">
                <button type="button" onclick="closeVoidSaleModal()" class="w-full py-3 bg-slate-100 text-slate-700 font-bold text-xs rounded-xl hover:bg-slate-200 transition">
                    Cancel
                </button>
                <button type="submit" class="w-full py-3 bg-red-600 hover:bg-red-700 text-white font-bold text-xs rounded-xl shadow-md shadow-red-600/20 hover:scale-[1.01] active:scale-95 transition-transform flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-base">check</span>
                    Confirm Void Sale
                </button>
            </div>
        </form>
    </div>
</div>

</div>
</main>

<script>
function formatMoney(value) {
    const num = parseFloat(value || 0);
    return '₱' + num.toFixed(2);
}

document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('productOptionModal');
    const closeModalBtn = document.getElementById('closeProductModal');
    const modalTitle = document.getElementById('modalProductTitle');
    const modalProductId = document.getElementById('modalProductId');
    const modalOldCartKey = document.getElementById('modalOldCartKey');
    const modalColor = document.getElementById('modalColor');
    const modalSize = document.getElementById('modalSize');
    const modalQty = document.getElementById('modalQty');
    const modalStockHelp = document.getElementById('modalStockHelp');
    const modalPrice = document.getElementById('modalPrice');
    const colorField = document.getElementById('colorField');
    const sizeField = document.getElementById('sizeField');
    const form = document.getElementById('productOptionForm');
    const searchInput = document.querySelector('[data-search-input]');
    const productCards = Array.from(document.querySelectorAll('[data-product-card]'));
    const searchNoResults = document.getElementById('searchNoResults');

    let currentVariants = [];

    function filterProducts() {
        if (!searchInput || !productCards.length) {
            return;
        }

        const term = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        productCards.forEach(function (card) {
            const haystack = [
                card.dataset.name || '',
                card.dataset.category || '',
                card.dataset.details || ''
            ].join(' ');

            const matches = term === '' || haystack.includes(term);
            card.style.display = matches ? '' : 'none';

            if (matches) {
                visibleCount += 1;
            }
        });

        if (searchNoResults) {
            searchNoResults.classList.toggle('hidden', visibleCount > 0 || term === '');
        }
    }

    function openModal() {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }

    function updateQtyLimit(stock, keepValue = true) {
        const safeStock = Math.max(0, parseInt(stock || 0, 10));

        modalQty.max = safeStock > 0 ? safeStock : 1;
        modalQty.disabled = safeStock <= 0;
        modalStockHelp.textContent = 'Available stock: ' + safeStock;

        if (!keepValue) {
            modalQty.value = safeStock > 0 ? 1 : 0;
            return;
        }

        let currentValue = parseInt(modalQty.value, 10);

        if (isNaN(currentValue) || currentValue < 1) {
            modalQty.value = safeStock > 0 ? 1 : 0;
        } else if (currentValue > safeStock) {
            modalQty.value = safeStock;
        }
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
        modalProductId.value = '';
        modalOldCartKey.value = '';
        currentVariants = [];
        modalColor.innerHTML = '<option value="">Select color</option>';
        modalSize.innerHTML = '<option value="">Select size</option>';
        modalColor.value = '';
        modalSize.value = '';
        colorField.classList.add('hidden');
        sizeField.classList.add('hidden');
        modalPrice.textContent = '₱0.00';
        modalQty.value = 1;
        updateQtyLimit(0, false);
    }

    function fillSelect(select, values, placeholder) {
        select.innerHTML = '<option value="">' + placeholder + '</option>';
        values.forEach(function (value) {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = value;
            select.appendChild(option);
        });
    }

    function resolveVariant(keepQty = true) {
        const selectedColor = modalColor.value.trim();
        const selectedSize = modalSize.value.trim();

        const found = currentVariants.find(function (variant) {
            const variantColor = String(variant.color || '').trim();
            const variantSize = String(variant.size || '').trim();

            if (!colorField.classList.contains('hidden') && !sizeField.classList.contains('hidden')) {
                return variantColor === selectedColor && variantSize === selectedSize;
            }

            if (colorField.classList.contains('hidden') && !sizeField.classList.contains('hidden')) {
                return variantSize === selectedSize;
            }

            if (colorField.classList.contains('hidden') && sizeField.classList.contains('hidden')) {
                return true;
            }

            return false;
        });

        if (found) {
            modalProductId.value = found.id;
            modalPrice.textContent = formatMoney(found.price);
            updateQtyLimit(found.stock_quantity, keepQty);
        } else {
            modalProductId.value = '';
            modalPrice.textContent = '₱0.00';
            updateQtyLimit(0, false);
        }
    }

    function updateAvailableOptions() {
        const selectedColor = modalColor.value.trim();
        const selectedSize = modalSize.value.trim();
        const isColorHidden = colorField.classList.contains('hidden');
        const isSizeHidden = sizeField.classList.contains('hidden');

        // Update sizes based on selected color
        if (!isSizeHidden) {
            Array.from(modalSize.options).forEach(opt => {
                if (opt.value === "") return;
                const v = currentVariants.find(v => (isColorHidden || String(v.color || '').trim() === selectedColor) && String(v.size || '').trim() === opt.value);
                if (isSizeHidden && (!v || v.stock_quantity <= 0)) {
                    opt.disabled = true;
                    opt.textContent = opt.value + (v ? ' (Out of stock)' : ' (N/A)');
                } else if (!isSizeHidden && selectedSize !== "" && (!v || v.size || '').trim() === selectedSize) {
                    opt.disabled = true;
                    opt.textContent = opt.value + (v ? ' (Out of stock)' : ' (N/A)');
                } else {
                    opt.disabled = false;
                    opt.textContent = opt.value;
                }
            });
        }

        // Update colors based on selected size
        if (!isColorHidden) {
            Array.from(modalColor.options).forEach(opt => {
                if (opt.value === "") return;
                const v = currentVariants.find(v => (isSizeHidden || String(v.size || '').trim() === selectedSize) && String(v.color || '').trim() === opt.value);
                if (isSizeHidden && (!v || v.stock_quantity <= 0)) {
                    opt.disabled = true;
                    opt.textContent = opt.value + (v ? ' (Out of stock)' : ' (N/A)');
                } else if (!isColorHidden && selectedSize !== "" && (!v || v.stock_quantity <= 0)) {
                    opt.disabled = true;
                    opt.textContent = opt.value + (v ? ' (Out of stock)' : ' (N/A)');
                } else {
                    opt.disabled = false;
                    opt.textContent = opt.value;
                }
            });
        }
    }

    modalColor.addEventListener('change', function () {
        updateAvailableOptions();
        if (modalSize.selectedOptions[0]?.disabled) {
            modalSize.value = "";
        }
        resolveVariant(false);
    });

    modalSize.addEventListener('change', function () {
        updateAvailableOptions();
        if (modalColor.selectedOptions[0]?.disabled) {
            modalColor.value = "";
        }
        resolveVariant(false);
    });

    document.querySelectorAll('.edit-cart-item-btn').forEach(function(button) {
        button.addEventListener('click', function() {
            const productName = this.dataset.productName;
            const category = this.dataset.category;
            const cartKey = this.dataset.cartKey;
            const initialColor = this.dataset.color || '';
            const initialSize = this.dataset.size || '';
            const initialQty = parseInt(this.dataset.qty, 10) || 1;

            modalTitle.textContent = 'Edit Options for ' + productName;
            modalProductId.value = '';
            modalOldCartKey.value = cartKey;
            currentVariants = [];
            modalPrice.textContent = '₱0.00';
            modalQty.value = initialQty;
            updateQtyLimit(0, false);

            fetch(
                'actions/get_product_variants.php?name=' + encodeURIComponent(productName) +
                '&category=' + encodeURIComponent(category)
            )
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (!data.success) {
                    alert(data.message || 'Unable to load product variants.');
                    return;
                }

                currentVariants = Array.isArray(data.variants) ? data.variants : [];
                const lowerCategory = String(category).toLowerCase();
                
                if (data.colors && data.colors.length > 0) {
                    colorField.classList.remove('hidden');
                    const colorLabel = colorField.querySelector('label');
                    if (colorLabel) {
                        colorLabel.textContent = (lowerCategory === 'threads') ? 'Color' : 'Type / Color';
                    }
                    fillSelect(modalColor, data.colors, (lowerCategory === 'threads') ? 'Select color' : 'Select type');
                    if (data.colors.includes(initialColor)) modalColor.value = initialColor;
                } else {
                    colorField.classList.add('hidden');
                }

                if (data.sizes && data.sizes.length > 0) {
                    sizeField.classList.remove('hidden');
                    fillSelect(modalSize, data.sizes, 'Select size');
                    if (data.sizes.includes(initialSize)) modalSize.value = initialSize;
                } else {
                    sizeField.classList.add('hidden');
                }

                if (colorField.classList.contains('hidden') && sizeField.classList.contains('hidden')) {
                    resolveVariant(false);
                }

                updateAvailableOptions();
                resolveVariant(true);

                if (modalQty.max && parseInt(modalQty.max, 10) >= initialQty) {
                    modalQty.value = initialQty;
                }

                openModal();
            })
            .catch(function () {
                alert('Unable to load product variants.');
            });
        });
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        resolveVariant(true);
        const qty = parseInt(modalQty.value, 10);
        const maxQty = parseInt(modalQty.max, 10);

        if (!modalProductId.value) {
            alert('Please select an available product option first.');
            return;
        }

        if (!qty || qty < 1) {
            alert('Please enter a valid quantity.');
            return;
        }

        if (qty > maxQty) {
            alert('Quantity cannot be greater than available stock.');
            return;
        }

        // AJAX submit – avoid full-page reload
        const formData = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Adding...'; }

        fetch('actions/ajax_staff_add_to_cart.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Add to Sale'; }
                if (!data.success) {
                    alert(data.message || 'Error adding item.');
                    return;
                }
                closeModal();
                updateCartSidebarUI(data.cartItems, data.total_formatted, data.total);
                showStaffPosToast(data.message || 'Item added to sale.', 'success');
            })
            .catch(() => {
                if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Add to Sale'; }
                alert('Server error adding item. Please try again.');
            });
    });

    if (closeModalBtn) {
        closeModalBtn.addEventListener('click', closeModal);
    }

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeModal();
        }
    });

    /* =======================
       DRILL-DOWN VARIATIONS VIEW LOGIC
    ======================= */
    const mainGrid = document.getElementById('mainProductsGrid');
    const variantGrid = document.getElementById('variantProductsGrid');
    const variantHeader = document.getElementById('variantViewHeader');
    const variantTitle = document.getElementById('variantViewTitle');
    const variantCountBadge = document.getElementById('variantCountBadge');
    const backBtn = document.getElementById('backToMainCatalogBtn');

    function formatMoneyJS(value) {
        const num = parseFloat(value || 0);
        return '₱' + num.toFixed(2);
    }

    function showMainCatalog() {
        if (!mainGrid || !variantGrid || !variantHeader) return;
        variantGrid.classList.add('hidden');
        variantGrid.innerHTML = '';
        variantHeader.classList.add('hidden');
        variantHeader.classList.remove('flex');
        mainGrid.classList.remove('hidden');
    }

    function showProductVariants(card) {
        const variantsData = card.dataset.variants;
        const name = card.dataset.name;
        const category = card.dataset.category;

        if (!variantsData || !mainGrid || !variantGrid) return;
        let variants = [];
        try { variants = JSON.parse(variantsData); } catch(e) {}

        if (!variants.length) return;

        // Render variation tiles
        variantGrid.innerHTML = '';
        variants.forEach(function(v) {
            const stock = parseInt(v.stock_quantity || 0, 10);
            const isOut = stock <= 0;
            const price = formatMoneyJS(v.price);
            
            // Build variation title (Color & Size)
            const parts = [];
            if (v.color && v.color.toLowerCase() !== 'n/a') parts.push(v.color);
            if (v.size && v.size.toLowerCase() !== 'n/a') parts.push(v.size);
            const varTitle = parts.length > 0 ? parts.join(' • ') : 'Standard Variation';
            const varImg = (v.image_url ? ('uploads/products/' + v.image_url.replace(/^uploads\/products\//, '')) : '') || (card.querySelector('img') ? card.querySelector('img').src : 'assets/images/placeholder.png');

            const tile = document.createElement('div');
            tile.className = 'p-2.5 flex flex-col h-full bg-white hover:shadow-sm transition border border-slate-200 rounded-lg';
            tile.innerHTML = `
                <div class="relative w-full h-40 rounded-md bg-slate-50 overflow-hidden mb-2 border border-slate-100">
                    <img src="${varImg}" 
                         class="w-full h-full object-cover"
                         onerror="this.onerror=null;this.src='assets/images/placeholder.png';">
                    <div class="absolute top-2 left-2">
                        <span class="status-pill ${isOut ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-800'} text-[10px]">
                            ${isOut ? 'Out of Stock' : 'In Stock'}
                        </span>
                    </div>
                    <div class="absolute bottom-2 right-2 bg-slate-900/80 text-white text-[10px] font-bold px-2 py-0.5 rounded">
                        Qty: ${stock}
                    </div>
                </div>

                <div class="mb-2 flex-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">${category}</span>
                    <h4 class="text-sm font-headline font-bold text-slate-900 leading-snug line-clamp-1 mt-0.5 mb-1">${varTitle}</h4>
                    <p class="text-sm font-bold text-gray-800">${price}</p>
                </div>

                <form action="actions/ajax_staff_add_to_cart.php" method="post" class="ajax-add-cart-form mt-auto pt-2.5 border-t border-slate-100">
                    <input type="hidden" name="qty" value="1">
                    <input type="hidden" name="product_id" value="${v.id}">
                    <button type="submit" 
                            class="w-full py-2 rounded-lg bg-[#EC1760] hover:bg-[#d61355] text-white font-bold text-xs shadow hover:scale-[1.01] active:scale-95 transition-transform flex items-center justify-center gap-1.5 ${isOut ? 'opacity-50 cursor-not-allowed' : ''}"
                            ${isOut ? 'disabled' : ''}>
                        <span class="material-symbols-outlined text-base">add_shopping_cart</span>
                        Add to Sale
                    </button>
                </form>
            `;
            variantGrid.appendChild(tile);
        });

        // Toggle Grid Displays
        mainGrid.classList.add('hidden');
        variantGrid.classList.remove('hidden');
        
        if (variantTitle) variantTitle.textContent = card.querySelector('h4') ? card.querySelector('h4').textContent : name;
        if (variantCountBadge) variantCountBadge.textContent = variants.length + ' Available Variations';
        if (variantHeader) {
            variantHeader.classList.remove('hidden');
            variantHeader.classList.add('flex');
        }
    }

    // Semi-live AJAX Cart Form Interceptor (No Page Reload)
    document.addEventListener('submit', function(e) {
        const form = e.target;
        if (!form || !form.classList.contains('ajax-add-cart-form')) return;

        e.preventDefault();
        const formData = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.7';
        }

        fetch('actions/ajax_staff_add_to_cart.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
            }
            if (!data.success) {
                alert(data.message || 'Error adding item.');
                return;
            }

            // Update Current Sale Sidebar dynamically
            updateCartSidebarUI(data.cartItems, data.total_formatted, data.total);
        })
        .catch(() => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
            }
            alert('Server error adding item to sale.');
        });
    });

    window.updateCartSidebarUI = function(items, totalFormatted, rawTotal) {
        const cartList = document.querySelector('.current-order-panel .space-y-3');
        const totalBanner = document.querySelector('.current-order-panel .text-2xl.font-headline');
        const voidSaleBtn = document.getElementById('openVoidSaleBtn');
        const voidSaleSecBtn = document.getElementById('voidSaleSecondaryBtn');
        const voidSaleCount = document.getElementById('voidSaleItemCount');
        const voidSaleTotal = document.getElementById('voidSaleTotalValue');
        
        if (totalBanner) totalBanner.textContent = totalFormatted;
        if (typeof rawTotal !== 'undefined') {
            window.currentTotalValue = parseFloat(rawTotal || 0);
            if (window.recalculatePOSChange) window.recalculatePOSChange();
        }

        const hasItems = items && items.length > 0;
        if (voidSaleBtn) voidSaleBtn.classList.toggle('hidden', !hasItems);
        if (voidSaleSecBtn) voidSaleSecBtn.classList.toggle('hidden', !hasItems);
        if (voidSaleCount) voidSaleCount.textContent = (items ? items.length : 0) + ' item(s)';
        if (voidSaleTotal) voidSaleTotal.textContent = totalFormatted;

        if (!cartList) return;

        if (!items || !items.length) {
            cartList.innerHTML = `
                <div class="border-2 border-dashed border-slate-200 rounded-2xl p-8 text-center text-slate-400 text-xs font-medium flex flex-col items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-3xl text-slate-300">remove_shopping_cart</span>
                    <span>No items added to sale yet.</span>
                </div>
            `;
            return;
        }

        cartList.innerHTML = items.map(item => {
            const variants = [item.selected_color, item.selected_size].filter(Boolean).join(' • ');
            const category = item.category || '';
            const color = item.selected_color || '';
            const size = item.selected_size || '';
            const unitPrice = parseFloat(item.price || 0);
            const lineTotal = parseFloat(item.line_total || 0);
            const qty = parseInt(item.cart_qty || 1, 10);
            return `
                <div class="order-card p-3 bg-slate-50 border border-slate-200/80 rounded-2xl flex items-center gap-3 animate-in fade-in duration-200"
                     data-cart-key="${item.cart_key || ''}"
                     data-name="${item.name || ''}"
                     data-category="${category}"
                     data-color="${color}"
                     data-size="${size}"
                     data-unit-price="${unitPrice}"
                     data-line-total="${lineTotal}"
                     data-qty="${qty}">
                    <img src="${item.image_url}" alt="${item.name}" class="w-12 h-12 rounded-xl object-cover shrink-0 border border-slate-200">
                    <div class="flex-1 min-w-0">
                        <p class="font-bold text-slate-900 text-xs line-clamp-1">${item.name}</p>
                        ${variants ? `<p class="text-[10px] text-slate-500 font-semibold mt-0.5">${variants}</p>` : ''}
                        <div class="flex items-center gap-1.5 mt-1">
                            <button type="button"
                                class="pos-qty-btn w-5 h-5 rounded bg-white text-slate-700 hover:bg-[#EC1760] hover:text-white hover:border-[#EC1760] transition flex items-center justify-center font-bold text-xs border border-slate-200"
                                data-cart-key="${item.cart_key}" data-action="minus">−</button>
                            <input type="number"
                                class="order-item-qty pos-qty-input w-10 h-5 text-center text-xs font-bold text-slate-800 border border-slate-200 rounded bg-white outline-none focus:border-[#EC1760] focus:ring-1 focus:ring-[#EC1760]/30 transition"
                                value="${item.cart_qty}" min="1" data-cart-key="${item.cart_key}" data-original="${item.cart_qty}"
                                style="appearance:textfield;-moz-appearance:textfield;">
                            <button type="button"
                                class="pos-qty-btn w-5 h-5 rounded bg-white text-slate-700 hover:bg-[#EC1760] hover:text-white hover:border-[#EC1760] transition flex items-center justify-center font-bold text-xs border border-slate-200"
                                data-cart-key="${item.cart_key}" data-action="plus">+</button>
                            <span class="text-xs font-bold text-primary ml-1 pos-line-total">${item.line_total_formatted}</span>
                        </div>
                    </div>
                    <div class="flex flex-col items-center gap-1 shrink-0">
                        <button class="p-1 text-slate-400 hover:text-red-600 transition void-item-btn" 
                                type="button" 
                                data-cart-key="${item.cart_key}"
                                data-item-name="${item.name}"
                                data-item-qty="${item.cart_qty}"
                                data-item-total="${item.line_total_formatted}"
                                data-item-variants="${variants}"
                                title="Void Item">
                            <span class="material-symbols-outlined text-base">delete</span>
                        </button>
                    </div>
                </div>
            `;
        }).join('');

        // Re-attach AJAX qty handlers after each render
        attachPosQtyHandlers();
    }

    // ── POS qty AJAX handlers ─────────────────────────────────────────────────
    function posQtyAjax(cartKey, action, qty) {
        const body = new FormData();
        body.append('cart_key', cartKey);
        body.append('action', action);
        if (action === 'set' && qty != null) body.append('qty', qty);
        return fetch('actions/ajax_staff_update_cart_qty.php', { method: 'POST', body })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    window.updateCartSidebarUI(data.cartItems, data.total_formatted, data.total);
                }
                return data;
            });
    }

    function attachPosQtyHandlers() {
        const cartList = document.querySelector('.current-order-panel .space-y-3');
        if (!cartList) return;
        cartList.querySelectorAll('.pos-qty-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                posQtyAjax(btn.dataset.cartKey, btn.dataset.action, null);
            });
        });
        cartList.querySelectorAll('.pos-qty-input').forEach(input => {
            function commit() {
                const val = parseInt(input.value, 10);
                if (isNaN(val) || val < 1) { input.value = input.dataset.original || 1; return; }
                posQtyAjax(input.dataset.cartKey, 'set', val).then(data => {
                    if (data && data.success) { input.dataset.original = val; }
                    else { input.value = input.dataset.original || 1; }
                });
            }
            input.addEventListener('blur', commit);
            input.addEventListener('keydown', e => {
                if (e.key === 'Enter') { e.preventDefault(); commit(); input.blur(); }
                if (e.key === 'Escape') { input.value = input.dataset.original || 1; input.blur(); }
            });
        });
    }

    // Attach click listeners to product group cards
    document.querySelectorAll('.product-group-card').forEach(function(card) {
        card.addEventListener('click', function(e) {
            if (e.target.closest('form') || e.target.closest('button[type="submit"]')) {
                return;
            }
            const isSingle = this.dataset.single === '1';
            if (isSingle) {
                const form = this.querySelector('form');
                if (form) {
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
                    }
                }
            } else {
                showProductVariants(this);
            }
        });
    });

    if (backBtn) {
        backBtn.addEventListener('click', showMainCatalog);
    }

    if (searchInput) {
        searchInput.addEventListener('input', filterProducts);
        filterProducts();
    }

    // Initial attach for server-rendered cart items
    attachPosQtyHandlers();

    /* =======================
       CLIENT-SIDE CATEGORY FILTER (no page reload)
    ======================= */
    let activeCategorySlug = '<?= e($category) ?>';

    document.querySelectorAll('.category-filter-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const slug = this.dataset.categoryBtn || 'all';
            if (slug === activeCategorySlug) return;
            activeCategorySlug = slug;

            // Update active pill styles
            document.querySelectorAll('.category-filter-btn').forEach(b => {
                b.classList.remove('bg-white', 'text-primary', 'shadow-sm');
                b.classList.add('text-slate-600');
            });
            this.classList.add('bg-white', 'text-primary', 'shadow-sm');
            this.classList.remove('text-slate-600');

            // Show/hide product cards based on category
            productCards.forEach(function(card) {
                const cardCategory = (card.dataset.category || '').toLowerCase();
                const matchesCategory = (slug === 'all' || cardCategory === slug);
                // Also respect current search filter
                const term = searchInput ? searchInput.value.trim().toLowerCase() : '';
                const haystack = [
                    card.dataset.name || '',
                    card.dataset.category || '',
                    card.dataset.details || ''
                ].join(' ');
                const matchesSearch = term === '' || haystack.includes(term);
                card.style.display = (matchesCategory && matchesSearch) ? '' : 'none';
            });

            // Check if any products are visible
            const anyVisible = productCards.some(c => c.style.display !== 'none');
            if (searchNoResults) {
                searchNoResults.classList.toggle('hidden', anyVisible || (searchInput ? searchInput.value.trim() === '' : true));
            }

            // Update browser URL without reload
            const newUrl = new URL(window.location.href);
            if (slug === 'all') {
                newUrl.searchParams.delete('category');
            } else {
                newUrl.searchParams.set('category', slug);
            }
            history.pushState({ category: slug }, '', newUrl.toString());

            // Go back to main catalog if in variant view
            showMainCatalog();
        });
    });

    // ── Auto-apply URL params on load (for ThreadBot recommendation links) ──
    (function () {
        const params = new URLSearchParams(window.location.search);
        const searchTerm = params.get('search') || '';
        const categoryParam = (params.get('category') || 'all').toLowerCase();

        if (searchInput && searchTerm) {
            searchInput.value = searchTerm;
        }

        if (categoryParam && categoryParam !== 'all') {
            const matchBtn = Array.from(document.querySelectorAll('.category-filter-btn')).find(function (b) {
                return (b.dataset.categoryBtn || '').toLowerCase() === categoryParam;
            });
            if (matchBtn) {
                document.querySelectorAll('.category-filter-btn').forEach(b => {
                    b.classList.remove('bg-white', 'text-primary', 'shadow-sm');
                    b.classList.add('text-slate-600');
                });
                matchBtn.classList.add('bg-white', 'text-primary', 'shadow-sm');
                matchBtn.classList.remove('text-slate-600');
                activeCategorySlug = categoryParam;
            }
        }

        // Apply filters immediately
        if (searchTerm || (categoryParam && categoryParam !== 'all')) {
            productCards.forEach(function (card) {
                const cardCat = (card.dataset.category || '').toLowerCase();
                const matchesCategory = (activeCategorySlug === 'all' || cardCat === activeCategorySlug);
                const term = searchInput ? searchInput.value.trim().toLowerCase() : '';
                const haystack = [
                    card.dataset.name || '',
                    card.dataset.category || '',
                    card.dataset.details || ''
                ].join(' ');
                const matchesSearch = term === '' || haystack.includes(term);
                card.style.display = (matchesCategory && matchesSearch) ? '' : 'none';
            });

            const anyVisible = productCards.some(c => c.style.display !== 'none');
            if (searchNoResults) {
                searchNoResults.classList.toggle('hidden', anyVisible);
            }
        }
    })();
});

/* =======================
   STAFF POS VOID FEATURE LOGIC
======================= */
const voidItemModal = document.getElementById('voidItemModal');
const voidItemCartKey = document.getElementById('voidItemCartKey');
const voidItemName = document.getElementById('voidItemName');
const voidItemQtyBadge = document.getElementById('voidItemQtyBadge');
const voidItemVariants = document.getElementById('voidItemVariants');
const voidItemTotal = document.getElementById('voidItemTotal');
const voidItemReason = document.getElementById('voidItemReason');

window.openVoidItemModal = function(data) {
    if (!voidItemModal) return;
    if (voidItemCartKey) voidItemCartKey.value = data.cartKey || '';
    if (voidItemName) voidItemName.textContent = data.name || 'Item';
    if (voidItemQtyBadge) voidItemQtyBadge.textContent = 'Qty: ' + (data.qty || '1');
    if (voidItemVariants) voidItemVariants.textContent = data.variants || '';
    if (voidItemTotal) voidItemTotal.textContent = data.total || '';
    if (voidItemReason) {
        voidItemReason.value = '';
        setTimeout(() => voidItemReason.focus(), 50);
    }
    voidItemModal.classList.remove('hidden');
    voidItemModal.classList.add('flex');
    document.body.style.overflow = 'hidden';
};

window.closeVoidItemModal = function() {
    if (!voidItemModal) return;
    voidItemModal.classList.add('hidden');
    voidItemModal.classList.remove('flex');
    document.body.style.overflow = '';
};

const voidSaleModal = document.getElementById('voidSaleModal');
const voidSaleReason = document.getElementById('voidSaleReason');
const voidSaleItemCount = document.getElementById('voidSaleItemCount');
const voidSaleTotalValue = document.getElementById('voidSaleTotalValue');

window.openVoidSaleModal = function() {
    if (!voidSaleModal) return;
    const items = document.querySelectorAll('.current-order-panel .order-card');
    if (items.length === 0) {
        alert('There are no items in the current sale to void.');
        return;
    }
    if (voidSaleItemCount) voidSaleItemCount.textContent = items.length + ' item(s)';
    if (voidSaleTotalValue) {
        const totalBanner = document.querySelector('.current-order-panel .text-2xl.font-headline');
        voidSaleTotalValue.textContent = totalBanner ? totalBanner.textContent : formatMoney(window.getCurrentTotalValue());
    }
    if (voidSaleReason) {
        voidSaleReason.value = '';
        setTimeout(() => voidSaleReason.focus(), 50);
    }
    voidSaleModal.classList.remove('hidden');
    voidSaleModal.classList.add('flex');
    document.body.style.overflow = 'hidden';
};

window.closeVoidSaleModal = function() {
    if (!voidSaleModal) return;
    voidSaleModal.classList.add('hidden');
    voidSaleModal.classList.remove('flex');
    document.body.style.overflow = '';
};

// Global click delegation for void triggers & reason chips
document.addEventListener('click', function(e) {
    const voidBtn = e.target.closest('.void-item-btn');
    if (voidBtn) {
        e.preventDefault();
        openVoidItemModal({
            cartKey: voidBtn.dataset.cartKey,
            name: voidBtn.dataset.itemName,
            qty: voidBtn.dataset.itemQty,
            total: voidBtn.dataset.itemTotal,
            variants: voidBtn.dataset.itemVariants
        });
        return;
    }

    if (e.target.closest('#openVoidSaleBtn') || e.target.closest('#voidSaleSecondaryBtn')) {
        e.preventDefault();
        openVoidSaleModal();
        return;
    }

    const reasonChip = e.target.closest('.void-reason-chip');
    if (reasonChip && voidItemReason) {
        voidItemReason.value = reasonChip.textContent.trim();
        voidItemReason.focus();
        return;
    }

    const saleChip = e.target.closest('.void-sale-chip');
    if (saleChip && voidSaleReason) {
        voidSaleReason.value = saleChip.textContent.trim();
        voidSaleReason.focus();
        return;
    }

    if (e.target === voidItemModal) {
        closeVoidItemModal();
    }
    if (e.target === voidSaleModal) {
        closeVoidSaleModal();
    }
});

/* ── AJAX: Void Item Form ─────────────────────────────────────────── */
const voidItemForm = document.getElementById('voidItemForm');
if (voidItemForm) {
    voidItemForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const reason = (document.getElementById('voidItemReason')?.value || '').trim();
        if (!reason) {
            alert('Please provide a reason for voiding this item.');
            return;
        }
        const formData = new FormData(voidItemForm);
        formData.append('ajax', '1');
        const submitBtn = voidItemForm.querySelector('button[type="submit"]');
        if (submitBtn) { submitBtn.disabled = true; }

        fetch('actions/staff_remove_from_cart.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (submitBtn) { submitBtn.disabled = false; }
                closeVoidItemModal();
                if (!data.success) {
                    showStaffPosToast(data.message || 'Error voiding item.', 'error');
                    return;
                }
                updateCartSidebarUI(data.cartItems, data.total_formatted, data.total);
                showStaffPosToast(data.message || 'Item voided from sale.', 'success');
            })
            .catch(() => {
                if (submitBtn) { submitBtn.disabled = false; }
                closeVoidItemModal();
                showStaffPosToast('Server error voiding item.', 'error');
            });
    });
}

/* ── AJAX: Void Sale Form ─────────────────────────────────────────── */
const voidSaleForm = document.getElementById('voidSaleForm');
if (voidSaleForm) {
    voidSaleForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const reason = (document.getElementById('voidSaleReason')?.value || '').trim();
        if (!reason) {
            alert('Please provide a reason for voiding the sale.');
            return;
        }
        const formData = new FormData(voidSaleForm);
        formData.append('ajax', '1');
        const submitBtn = voidSaleForm.querySelector('button[type="submit"]');
        if (submitBtn) { submitBtn.disabled = true; }

        fetch('actions/staff_void_sale.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (submitBtn) { submitBtn.disabled = false; }
                closeVoidSaleModal();
                if (!data.success) {
                    showStaffPosToast(data.message || 'Error voiding sale.', 'error');
                    return;
                }
                updateCartSidebarUI(data.cartItems, data.total_formatted, data.total);
                showStaffPosToast(data.message || 'Sale voided successfully.', 'success');
            })
            .catch(() => {
                if (submitBtn) { submitBtn.disabled = false; }
                closeVoidSaleModal();
                showStaffPosToast('Server error voiding sale.', 'error');
            });
    });
}

/* ── Toast Helper ─────────────────────────────────────────────────── */
function showStaffPosToast(message, type) {
    const toast = document.getElementById('staffPosToast');
    const inner = document.getElementById('staffPosToastInner');
    const icon  = document.getElementById('staffPosToastIcon');
    const msg   = document.getElementById('staffPosToastMessage');
    if (!toast || !msg) return;

    msg.textContent = message;
    if (icon) icon.textContent = (type === 'error') ? 'error' : 'check_circle';
    if (inner) {
        inner.classList.remove('bg-slate-900', 'bg-red-600', 'bg-emerald-700');
        inner.classList.add(type === 'error' ? 'bg-red-600' : 'bg-emerald-700');
    }

    toast.classList.remove('hidden');
    toast.classList.add('flex');

    clearTimeout(toast._hideTimer);
    toast._hideTimer = setTimeout(() => {
        toast.classList.add('hidden');
        toast.classList.remove('flex');
    }, 3500);
}

/* =======================
   QR / BARCODE SCANNER LOGIC
======================= */
let html5QrcodeScanner = null;
let lastScannedCode = '';
let scanCooldown = false;

document.addEventListener('DOMContentLoaded', function() {
    const openQrBtn = document.getElementById('openQrScanModal');
    const closeQrBtn = document.getElementById('closeQrScanModal');
    const qrModal = document.getElementById('qrScanModal');
    const scanStatus = document.getElementById('qrScanStatus');

    const scanQtyInput = document.getElementById('scanQtyInput');
    const scanQtyMinus = document.getElementById('scanQtyMinus');
    const scanQtyPlus  = document.getElementById('scanQtyPlus');

    const scannedCard = document.getElementById('scannedProductCard');
    const scannedImg  = document.getElementById('scannedProdImg');
    const scannedName = document.getElementById('scannedProdName');
    const scannedDetails = document.getElementById('scannedProdDetails');
    const scannedPrice = document.getElementById('scannedProdPrice');

    if (scanQtyMinus && scanQtyInput) {
        scanQtyMinus.addEventListener('click', () => {
            const current = parseInt(scanQtyInput.value || 1, 10);
            if (current > 1) scanQtyInput.value = current - 1;
        });
    }
    if (scanQtyPlus && scanQtyInput) {
        scanQtyPlus.addEventListener('click', () => {
            const current = parseInt(scanQtyInput.value || 1, 10);
            scanQtyInput.value = current + 1;
        });
    }

    function openQrModal() {
        if (!qrModal) return;
        qrModal.classList.remove('hidden');
        qrModal.classList.add('flex');
        document.body.style.overflow = 'hidden';

        if (scannedCard) scannedCard.classList.add('hidden');

        if (typeof Html5Qrcode !== 'undefined') {
            if (!html5QrcodeScanner) {
                html5QrcodeScanner = new Html5Qrcode("qr-reader");
            }
            html5QrcodeScanner.start(
                { facingMode: "environment" },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                onScanSuccess,
                onScanFailure
            ).catch(err => {
                if (scanStatus) scanStatus.innerHTML = '<span class="text-red-500 font-bold">Camera permission required or camera unavailable.</span>';
            });
        }
    }

    function stopQrScanner() {
        if (html5QrcodeScanner && html5QrcodeScanner.isScanning) {
            html5QrcodeScanner.stop().catch(() => {});
        }
    }

    function closeQrModal() {
        if (!qrModal) return;
        stopQrScanner();
        qrModal.classList.add('hidden');
        qrModal.classList.remove('flex');
        document.body.style.overflow = '';
        if (scanStatus) scanStatus.innerHTML = '';
        if (scannedCard) scannedCard.classList.add('hidden');
        lastScannedCode = '';
        scanCooldown = false;
    }

    function onScanSuccess(decodedText) {
        if (!decodedText || scanCooldown) return;

        scanCooldown = true;
        lastScannedCode = decodedText;
        lookupProductByQr(decodedText);

        setTimeout(() => {
            scanCooldown = false;
        }, 1200);
    }

    function onScanFailure(error) {
        // Silent failure for video frames
    }

    function lookupProductByQr(code) {
        if (!code) return;
        if (scanStatus) scanStatus.innerHTML = '<span class="text-primary font-bold">Searching product code...</span>';

        const qty = scanQtyInput ? Math.max(1, parseInt(scanQtyInput.value || 1, 10)) : 1;

        fetch('actions/get_product_by_qr.php?code=' + encodeURIComponent(code))
            .then(res => res.json())
            .then(data => {
                if (!data.success || !data.product) {
                    if (scannedCard) scannedCard.classList.add('hidden');
                    if (scanStatus) scanStatus.innerHTML = `<span class="text-red-500 font-bold">${data.message || 'Product not found.'}</span>`;
                    return;
                }

                const p = data.product;
                const stock = parseInt(p.stock_quantity || 0, 10);
                if (scanQtyInput) scanQtyInput.max = stock > 0 ? stock : 1;

                const formData = new FormData();
                formData.append('product_id', p.id);
                formData.append('qty', qty);

                fetch('actions/ajax_staff_add_to_cart.php', {
                    method: 'POST',
                    body: formData
                })
                .then(r => r.json())
                .then(cartData => {
                    if (!cartData.success) {
                        if (scannedCard) scannedCard.classList.add('hidden');
                        if (scanStatus) scanStatus.innerHTML = `<span class="text-red-500 font-bold">${cartData.message}</span>`;
                        return;
                    }

                    if (typeof window.updateCartSidebarUI === 'function') {
                        window.updateCartSidebarUI(cartData.cartItems, cartData.total_formatted, cartData.total);
                    }

                    if (scannedCard) {
                        if (scannedImg) scannedImg.src = p.image_url || 'assets/images/placeholder.png';
                        if (scannedName) scannedName.textContent = p.name;
                        
                        const varParts = [p.color, p.size].filter(Boolean);
                        if (scannedDetails) scannedDetails.textContent = varParts.length ? varParts.join(' • ') : (p.category || 'Product Variant');
                        if (scannedPrice) scannedPrice.textContent = '₱' + parseFloat(p.price || 0).toFixed(2);
                        
                        const badge = document.getElementById('scannedProdBadge');
                        if (badge) badge.textContent = `Added +${qty}`;
                        
                        scannedCard.classList.remove('hidden');
                    }

                    if (scanStatus) {
                        scanStatus.innerHTML = `<span class="text-emerald-600 font-bold flex items-center justify-center gap-1"><span class="material-symbols-outlined text-base">check_circle</span> Added ${p.name} (+${qty} to sale)</span>`;
                    }
                })
                .catch(err => {
                    console.error('AJAX add to cart error:', err);
                    if (scanStatus) scanStatus.innerHTML = '<span class="text-red-500 font-bold">Error adding item: ' + (err.message || 'Server error') + '</span>';
                });
            })
            .catch(err => {
                console.error('QR product lookup error:', err);
                if (scanStatus) scanStatus.innerHTML = '<span class="text-red-500 font-bold">Error connecting to server.</span>';
            });
    }

    const proceedToSalesBtn = document.getElementById('proceedToSalesBtn');

    if (openQrBtn) openQrBtn.addEventListener('click', openQrModal);
    if (closeQrBtn) closeQrBtn.addEventListener('click', closeQrModal);
    if (proceedToSalesBtn) {
        proceedToSalesBtn.addEventListener('click', () => {
            closeQrModal();
            const cashInput = document.getElementById('cashReceived');
            if (cashInput) cashInput.focus();
        });
    }
});

/* =======================
   POS CALCULATOR & CHECKOUT CONFIRMATION
======================= */
document.addEventListener('DOMContentLoaded', function () {
    const cashReceived = document.getElementById('cashReceived');
    const changeAmount = document.getElementById('changeAmount');
    const changeDisplay = document.getElementById('changeDisplay');
    const pmRadios = document.querySelectorAll('input[name="payment_method"]');
    const cashInputContainer = document.getElementById('cashInputContainer');
    const gcashInputContainer = document.getElementById('gcashInputContainer');
    const referenceNumber = document.getElementById('referenceNumber');
    const paymentError = document.getElementById('paymentError');
    window.currentTotalValue = <?= (float)($totals['total'] ?? 0) ?>;

    window.getCurrentTotalValue = () => {
        return window.currentTotalValue;
    };

    const clearPaymentError = () => {
        if (paymentError) {
            paymentError.classList.add('hidden');
            paymentError.textContent = '';
        }
    };

    pmRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            clearPaymentError();
            if (this.value === 'GCash') {
                cashInputContainer.classList.add('hidden');
                changeDisplay.classList.add('hidden');
                gcashInputContainer.classList.remove('hidden');
                if (cashReceived) {
                    cashReceived.required = false;
                    cashReceived.value = '';
                }
                if (referenceNumber) {
                    referenceNumber.required = true;
                }
            } else {
                cashInputContainer.classList.remove('hidden');
                changeDisplay.classList.remove('hidden');
                gcashInputContainer.classList.add('hidden');
                if (cashReceived) cashReceived.required = true;
                if (referenceNumber) {
                    referenceNumber.required = false;
                    referenceNumber.value = '';
                }
            }
        });
    });

    if (cashReceived) {
        const updateChange = () => {
            clearPaymentError();
            const totalVal = window.getCurrentTotalValue();
            const received = parseFloat(cashReceived.value) || 0;
            const change = received - totalVal;
            
            changeAmount.textContent = formatMoney(Math.max(0, change));
            
            if (received > 0 && received < totalVal) {
                changeAmount.classList.add('text-red-500');
                changeAmount.classList.remove('text-emerald-600');
            } else {
                changeAmount.classList.remove('text-red-500');
                changeAmount.classList.add('text-emerald-600');
            }
        };

        window.recalculatePOSChange = updateChange;

        ['input', 'keyup', 'change'].forEach(evt => {
            cashReceived.addEventListener(evt, updateChange);
        });
    }

    const checkoutForm = document.getElementById('checkoutForm');
    const checkoutConfirmModal = document.getElementById('checkoutConfirmModal');
    const finalConfirmBtn = document.getElementById('finalConfirmBtn');
    
    window.closeConfirmCheckout = () => {
        checkoutConfirmModal.classList.add('hidden');
        checkoutConfirmModal.classList.remove('flex');
        document.body.style.overflow = '';
    };

    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const orderItems = Array.from(document.querySelectorAll('.current-order-panel .order-card'));
            if (orderItems.length === 0) {
                if (paymentError) {
                    paymentError.textContent = 'No items in current order.';
                    paymentError.classList.remove('hidden');
                }
                return;
            }

            const confirmList = document.getElementById('confirmItemsList');
            confirmList.innerHTML = '';
            
            orderItems.forEach(card => {
                const imgEl = card.querySelector('img');
                const img = imgEl ? imgEl.src : 'assets/images/placeholder.png';
                
                const name = card.dataset.name || (card.querySelector('.font-bold.text-slate-900') || card.querySelector('.font-semibold'))?.textContent.trim() || 'Item';
                const cat = (card.dataset.category || '').toLowerCase().trim();
                const rawColor = (card.dataset.color || '').trim();
                const rawSize = (card.dataset.size || '').trim();

                // If dataset is empty, fallback to parsed order-item-variants text
                let colorVal = rawColor;
                let sizeVal = rawSize;
                if (!colorVal && !sizeVal) {
                    const variantEl = card.querySelector('.order-item-variants');
                    if (variantEl) {
                        const parts = variantEl.textContent.split('•').map(s => s.trim()).filter(Boolean);
                        if (parts.length === 1) {
                            colorVal = parts[0];
                        } else if (parts.length >= 2) {
                            colorVal = parts[0];
                            sizeVal = parts[1];
                        }
                    }
                }

                // Clean N/A values
                const isNone = (val) => !val || val === '-' || val.toLowerCase() === 'na' || val.toLowerCase() === 'n/a' || val.toLowerCase() === 'none';

                // Check attribute labels based on category and values
                // Threads: size usually represents length (e.g. 2500m, 3500m, 5000m, Jumbo)
                // Accessories: color represents variation (e.g. Original, Local, Gold, Silver)
                const isLengthVal = (val) => /(\d+\s*(m|meter|meters|yards|yds|cm|mm|in|inch|inches|ft|feet)|jumbo)/i.test(val);
                const isAccessories = cat === 'accessories';
                const isThreads = cat === 'threads';

                const badges = [];

                if (!isNone(colorVal)) {
                    if (isAccessories) {
                        badges.push({ label: 'Variation', value: colorVal, icon: 'tune' });
                    } else {
                        badges.push({ label: 'Color', value: colorVal, icon: 'palette' });
                    }
                }

                if (!isNone(sizeVal)) {
                    if (isThreads && isLengthVal(sizeVal)) {
                        badges.push({ label: 'Length', value: sizeVal, icon: 'straighten' });
                    } else if (isLengthVal(sizeVal)) {
                        badges.push({ label: 'Length', value: sizeVal, icon: 'straighten' });
                    } else {
                        badges.push({ label: 'Size', value: sizeVal, icon: 'aspect_ratio' });
                    }
                }

                // Quantity
                const qtyInput = card.querySelector('.order-item-qty');
                const qty = parseInt(qtyInput ? qtyInput.value : (card.dataset.qty || 1), 10) || 1;

                // Unit Price & Subtotal
                let unitPrice = parseFloat(card.dataset.unitPrice || 0);
                const lineTotalText = card.querySelector('.pos-line-total')?.textContent.replace(/[^0-9.]/g, '') || '';
                let subtotal = parseFloat(card.dataset.lineTotal || lineTotalText || 0);

                if (!unitPrice && subtotal > 0 && qty > 0) {
                    unitPrice = subtotal / qty;
                } else if (unitPrice > 0 && (!subtotal || subtotal === 0)) {
                    subtotal = unitPrice * qty;
                }

                const itemDiv = document.createElement('div');
                itemDiv.className = 'p-3.5 bg-slate-50 border border-slate-200/80 rounded-2xl flex items-center gap-3.5 transition hover:border-slate-300';
                itemDiv.innerHTML = `
                    <img src="${img}" class="w-14 h-14 rounded-xl object-cover shrink-0 border border-slate-200 bg-white">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-bold text-slate-900 text-sm leading-snug line-clamp-1">${name}</p>
                            <span class="font-bold text-sm text-slate-900 shrink-0">₱${subtotal.toFixed(2)}</span>
                        </div>

                        ${badges.length > 0 ? `
                        <div class="flex flex-wrap items-center gap-1.5 mt-1">
                            ${badges.map(b => `
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-slate-200 text-[10px] font-semibold text-slate-700">
                                    <span class="text-slate-400 font-normal">${b.label}:</span>
                                    <span>${b.value}</span>
                                </span>
                            `).join('')}
                        </div>
                        ` : ''}

                        <div class="flex items-center justify-between mt-1.5 text-xs text-secondary">
                            <span class="inline-flex items-center gap-1 font-bold text-slate-700 bg-slate-200/70 px-2 py-0.5 rounded-md text-[10px]">
                                Qty: ${qty}
                            </span>
                            <span class="text-[11px] font-medium text-slate-500">
                                Unit: <span class="font-bold text-slate-700">₱${unitPrice.toFixed(2)}</span>
                            </span>
                        </div>
                    </div>
                `;
                confirmList.appendChild(itemDiv);
            });

            const totalVal = window.getCurrentTotalValue();
            document.getElementById('confirmTotal').textContent = formatMoney(totalVal);
            const selectedPm = document.querySelector('input[name="payment_method"]:checked').value;
            document.getElementById('confirmPaymentMethod').textContent = selectedPm;
            
            if (selectedPm === 'Cash') {
                const received = parseFloat(cashReceived.value) || 0;
                if (received < totalVal) {
                    if (paymentError) {
                        paymentError.textContent = 'Insufficient cash received. Please enter a valid amount.';
                        paymentError.classList.remove('hidden');
                    }
                    return;
                }
                document.getElementById('confirmCashRow').classList.remove('hidden');
                document.getElementById('confirmChangeRow').classList.remove('hidden');
                document.getElementById('confirmCash').textContent = formatMoney(received);
                document.getElementById('confirmChange').textContent = changeAmount.textContent;
            } else {
                if (!referenceNumber.value.trim()) {
                    if (paymentError) {
                        paymentError.textContent = 'Please enter the GCash Reference Number.';
                        paymentError.classList.remove('hidden');
                    }
                    return;
                }
                document.getElementById('confirmCashRow').classList.add('hidden');
                document.getElementById('confirmChangeRow').classList.add('hidden');
            }

            checkoutConfirmModal.classList.remove('hidden');
            checkoutConfirmModal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        });
    }

    if (finalConfirmBtn) {
        finalConfirmBtn.addEventListener('click', function() {
            if (finalConfirmBtn.disabled) return;
            const originalContent = finalConfirmBtn.innerHTML;
            if (window.setButtonLoading) {
                window.setButtonLoading(finalConfirmBtn, 'Completing Sale...');
            } else {
                finalConfirmBtn.disabled = true;
                finalConfirmBtn.innerHTML = '<span class="material-symbols-outlined animate-spin text-sm mr-1.5 align-middle">progress_activity</span> Completing Sale...';
            }

            const formData = new FormData(checkoutForm);
            formData.append('ajax', '1');

            fetch('actions/staff_checkout_cart.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                finalConfirmBtn.disabled = false;
                finalConfirmBtn.innerHTML = originalContent;

                if (!data.success) {
                    if (window.showStaffPosToast) {
                        window.showStaffPosToast(data.message || 'Error completing checkout.', 'error');
                    } else {
                        alert(data.message || 'Error completing checkout.');
                    }
                    return;
                }

                // Close checkout confirmation modal
                if (window.closeConfirmCheckout) {
                    window.closeConfirmCheckout();
                }

                // Reset POS Cart UI to empty
                if (window.updateCartSidebarUI) {
                    window.updateCartSidebarUI([], '₱0.00', 0);
                }

                // Reset payment form fields
                if (cashReceived) cashReceived.value = '';
                if (referenceNumber) referenceNumber.value = '';
                if (changeAmount) {
                    changeAmount.textContent = '₱0.00';
                    changeAmount.classList.remove('text-red-500');
                    changeAmount.classList.add('text-emerald-600');
                }

                // Show success toast
                if (window.showStaffPosToast) {
                    window.showStaffPosToast('Sale ' + (data.receipt_code || '') + ' completed successfully!', 'success');
                }

                // Open receipt modal directly without reloading the page
                const rModal = document.getElementById('receiptModal');
                const rIframe = document.getElementById('receiptIframe');
                if (rModal && rIframe && data.receipt_code) {
                    rIframe.src = 'receipt.php?modal=1&sale_code=' + encodeURIComponent(data.receipt_code);
                    rModal.classList.remove('hidden');
                    rModal.classList.add('flex');
                    document.body.style.overflow = 'hidden';
                }
            })
            .catch(err => {
                finalConfirmBtn.disabled = false;
                finalConfirmBtn.innerHTML = originalContent;
                if (window.showStaffPosToast) {
                    window.showStaffPosToast('Network error processing checkout. Please check orders.', 'error');
                } else {
                    alert('Network error processing checkout. Please check orders.');
                }
            });
        });
    }
});
</script>

<!-- html5-qrcode library for camera QR scanner -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<!-- SALES INVOICE MODAL -->
<div id="receiptModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-black/60 backdrop-blur-sm px-4">
    <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl relative overflow-hidden flex flex-col h-[85vh]">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between shrink-0 bg-white z-10">
            <h3 class="text-lg font-headline font-bold text-slate-900 flex items-center gap-2"><span class="material-symbols-outlined text-primary">receipt_long</span> Sales Invoice</h3>
            <div class="flex items-center gap-2">
                <button type="button" onclick="document.getElementById('receiptIframe').contentWindow.print()" class="text-slate-600 hover:text-primary hover:bg-primary/10 p-1.5 rounded-xl transition flex items-center" title="Print Invoice">
                    <span class="material-symbols-outlined text-[20px]">print</span>
                </button>
                <button type="button" onclick="closeReceiptModal()" class="text-slate-400 hover:text-red-500 text-2xl font-bold p-1 leading-none">&times;</button>
            </div>
        </div>
        <div class="flex-1 bg-slate-50 relative w-full">
            <iframe id="receiptIframe" src="" class="w-full h-full border-0 absolute inset-0"></iframe>
        </div>
        <div class="px-5 py-4 border-t border-slate-100 bg-white shrink-0 z-10 flex gap-3">
            <button type="button" onclick="document.getElementById('receiptIframe').contentWindow.print()" class="flex-1 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-3.5 rounded-xl hover:scale-[1.02] active:scale-95 transition-transform text-sm flex justify-center items-center gap-2 shadow-lg shadow-[#EC1760]/20">
                <span class="material-symbols-outlined text-lg">print</span> Print Invoice
            </button>
            <button type="button" onclick="closeReceiptModal()" class="flex-1 bg-slate-100 text-slate-800 hover:bg-slate-200 font-bold py-3.5 rounded-xl transition-colors text-sm">
                Close
            </button>
        </div>
    </div>
</div>

<script>
window.closeReceiptModal = function() {
    const dynModal = document.getElementById('dynamicReceiptModal');
    if (dynModal) {
        dynModal.remove();
    }
    const rModal = document.getElementById('receiptModal');
    if (rModal) {
        rModal.classList.add('hidden');
        rModal.classList.remove('flex');
        const rIframe = document.getElementById('receiptIframe');
        if (rIframe) rIframe.src = '';
    }
    document.body.style.overflow = '';
};

// Also close on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const rModal = document.getElementById('receiptModal');
        const dynModal = document.getElementById('dynamicReceiptModal');
        if ((rModal && !rModal.classList.contains('hidden')) || dynModal) {
            window.closeReceiptModal();
        }
    }
});

// Also close on backdrop click
document.addEventListener('DOMContentLoaded', function() {
    const rModal = document.getElementById('receiptModal');
    if (rModal) {
        rModal.addEventListener('click', function(e) {
            if (e.target === rModal) {
                window.closeReceiptModal();
            }
        });
    }
});

<?php if (!empty($_GET['receipt_code'])): ?>
document.addEventListener('DOMContentLoaded', function() {
    const rModal = document.getElementById('receiptModal');
    if (rModal) {
        document.getElementById('receiptIframe').src = 'receipt.php?modal=1&sale_code=<?= urlencode($_GET['receipt_code']) ?>';
        rModal.classList.remove('hidden');
        rModal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }
    window.history.replaceState({}, document.title, window.location.pathname);
});
<?php endif; ?>
</script>
<?php render_footer(); ?>
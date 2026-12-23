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

if ((int)($dbUser['terms_accepted'] ?? 0) !== 1) {
    header('Location: customer_dashboard.php');
    exit;
}

// FETCH ADDRESSES & QR for Checkout Modal
$savedAddresses = fetch_all($pdo, "SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC", [$userId]);
$gcashQrRow = fetch_one($pdo, "SELECT setting_value FROM system_settings WHERE setting_key = 'gcash_qr_image'");
$gcashQrUrl = $gcashQrRow ? $gcashQrRow['setting_value'] : 'assets/images/betty_QR.jpg';

$categories = fetch_all($pdo, 'SELECT * FROM categories WHERE is_archived = 0 ORDER BY name ASC');

$validCategories = ['all'];
foreach ($categories as $cat) {
    $validCategories[] = strtolower($cat['name']);
}

$category = strtolower(trim($_GET['category'] ?? 'all'));
if (!in_array($category, $validCategories, true)) {
    $category = 'all';
}

$sql = '
    SELECT 
        MIN(id) AS id,
        name,
        category,
        MIN(image_url) AS image_url,
        MIN(details) AS details,
        MIN(price) AS min_price,
        MAX(price) AS max_price,
        SUM(stock_quantity) AS stock_quantity,
        GROUP_CONCAT(DISTINCT NULLIF(TRIM(color), "") ORDER BY color SEPARATOR "||") AS colors,
        GROUP_CONCAT(DISTINCT NULLIF(TRIM(size), "") ORDER BY size SEPARATOR "||") AS sizes
    FROM products
    WHERE is_archived = 0
';

$params = [];

// Load all products at once — category filtering is done client-side for instant switching
$sql .= ' GROUP BY name, category ORDER BY MIN(id) ASC';
$products = fetch_all($pdo, $sql, $params);

$skeletonType = 'cards';
render_head('Customer Products | Betty Threads');
render_sidebar('customer_product.php');
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<main class="content-shell">
    <?php render_topbar('Search products...'); ?>

    <div class="p-4 md:p-6 xl:p-8 max-w-[1380px] mx-auto">
        <?php render_flash(); ?>

        <div class="flex items-start justify-between mb-6">
            <div>
                <h2 class="font-headline text-3xl md:text-5xl font-bold">Products</h2>
            </div>
        </div>

        <div class="flex gap-5 text-sm mb-5 flex-wrap" id="categoryTabs" data-no-morph>
            <button type="button" class="cat-filter-btn font-semibold border-b-2 pb-1" data-filter="all">All</button>
            <?php foreach ($categories as $cat): ?>
                <button type="button" class="cat-filter-btn text-secondary" data-filter="<?= e(strtolower($cat['name'])) ?>">
                    <?= e($cat['name']) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <?php if ($products): ?>
            <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4" data-no-morph>

                <?php foreach ($products as $item): ?>
                    <?php
                        $stockQty = (int)$item['stock_quantity'];

                        if ($stockQty <= 0) {
                            $status = 'Out of Stock';
                        } elseif ($stockQty <= 5) {
                            $status = 'Critical';
                        } elseif ($stockQty <= 15) {
                            $status = 'Low Stock';
                        } else {
                            $status = 'Available';
                        }

                        $minPrice = (float)$item['min_price'];
                        $maxPrice = (float)$item['max_price'];

                        if ($minPrice === $maxPrice) {
                            $displayPrice = money($minPrice);
                        } else {
                            $displayPrice = money($minPrice) . ' - ' . money($maxPrice);
                        }

                        $modalId = 'add-to-cart-modal-' . (int)$item['id'];
                    ?>

                    <div class="product-card flex flex-col h-full p-3 rounded-xl bg-white shadow-sm border border-slate-100 hover:shadow transition"
                         data-product-card
                         data-name="<?= e(strtolower($item['name'])) ?>"
                         data-category="<?= e(strtolower($item['category'])) ?>"
                         data-details="<?= e(strtolower($item['details'] ?? '')) ?>"
                         data-size="<?= e(strtolower($item['sizes'] ?? '')) ?>"
                         data-color="<?= e(strtolower($item['colors'] ?? '')) ?>">
                        <div class="relative mb-2">
                            <div class="h-32 sm:h-44 flex items-center justify-center overflow-hidden bg-slate-50 rounded-lg">
                                <img
                                    src="<?= e(product_image($item['image_url'])) ?>"
                                    alt="<?= e($item['name']) ?>"
                                    class="max-w-full max-h-full object-contain group-hover:scale-105 transition-transform duration-300"
                                    onerror="this.onerror=null;this.src='assets/images/placeholder.png';"
                                >
                            </div>

                            <div class="absolute top-2 left-2">
                                <?php
                                $pillClass = match($status) {
                                    'Available'  => 'bg-pink-100 text-primary',
                                    'Low Stock'  => 'bg-yellow-100 text-yellow-700',
                                    'Critical'   => 'bg-orange-100 text-orange-700',
                                    default      => 'bg-red-100 text-red-700',
                                };
                                $pillLabel = match($status) {
                                    'Available'  => 'Available',
                                    'Low Stock'  => 'Low Stock',
                                    'Critical'   => 'Low Stock',
                                    default      => 'Out of Stock',
                                };
                                ?>
                                <span class="status-pill text-[10px] px-2 py-0.5 <?= $pillClass ?>">
                                    <?= e($pillLabel) ?>
                                </span>
                            </div>
                        </div>

                        <div class="flex-grow flex flex-col justify-between">
                            <div>
                                <h4 class="text-sm font-bold text-gray-800 leading-snug line-clamp-2 mb-1"><?= e($item['name']) ?></h4>
                                <span class="text-sm font-black text-gray-800 block"><?= e($displayPrice) ?></span>
                            </div>

                            <p class="text-[11px] text-gray-800 mt-2 line-clamp-2 leading-relaxed">
                                <?= !empty($item['details']) ? e($item['details']) : 'Select available color and size before adding to cart.' ?>
                            </p>
                        </div>

                        <button
                            type="button"
                            class="mt-3 w-full py-2 text-xs font-bold rounded-lg bg-[#EC1760] hover:bg-[#d61355] text-white shadow-sm hover:scale-[1.01] active:scale-95 transition-all flex items-center justify-center gap-1.5 <?= $stockQty <= 0 ? 'opacity-50 cursor-not-allowed' : '' ?>"
                            <?= $stockQty <= 0 ? 'disabled' : '' ?>
                            data-modal-id="<?= e($modalId) ?>"
                            data-product-name="<?= e($item['name']) ?>"
                            data-category="<?= e($item['category']) ?>"
                        >
                            Add to Cart
                        </button>
                    </div>

                    <div
                        id="<?= e($modalId) ?>"
                        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-3 sm:p-4 md:p-6"
                    >
                        <div class="w-full max-w-4xl rounded-2xl sm:rounded-3xl bg-white shadow-2xl flex flex-col md:flex-row relative max-h-[92vh] md:max-h-[85vh] overflow-hidden">
                            <button
                                type="button"
                                class="absolute top-3 right-3 sm:top-4 sm:right-4 z-20 w-8 h-8 sm:w-10 sm:h-10 flex items-center justify-center bg-white/90 backdrop-blur text-slate-500 hover:text-slate-900 rounded-full hover:bg-slate-100 shadow-md border border-slate-200/80 transition active:scale-95 text-lg font-bold"
                                onclick="closeAddToCartModal('<?= e($modalId) ?>')"
                            >
                                &times;
                            </button>
                            
                            <!-- LEFT: Image -->
                            <div class="w-full md:w-1/2 bg-slate-50/90 p-4 sm:p-6 md:p-8 flex items-center justify-center shrink-0 border-b md:border-b-0 md:border-r border-slate-200">
                                <div class="w-36 h-36 sm:w-48 sm:h-48 md:w-72 md:h-72 aspect-square rounded-2xl bg-white border border-slate-200/80 shadow-sm p-3 sm:p-4 flex items-center justify-center overflow-hidden">
                                    <img src="<?= e(product_image($item['image_url'])) ?>" alt="<?= e($item['name']) ?>" class="w-full h-full object-contain drop-shadow-sm modal-product-image transition-all duration-200" onerror="this.onerror=null;this.src='assets/images/placeholder.png';">
                                </div>
                            </div>

                            <!-- RIGHT: Details -->
                            <div class="w-full md:w-1/2 p-5 sm:p-6 md:p-8 flex flex-col overflow-y-auto flex-1 min-h-0">
                                <h3 class="text-2xl md:text-3xl font-black text-slate-900 mb-2 leading-tight modal-product-title"><?= e($item['name']) ?></h3>
                                <div class="flex items-baseline gap-4 mb-6 flex-wrap">
                                    <div>
                                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Unit Price</span>
                                        <p class="text-2xl font-bold text-gray-800 modal-product-price"><?= e($displayPrice) ?></p>
                                    </div>
                                    <div class="modal-total-wrapper hidden pl-4 border-l border-slate-200">
                                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total</span>
                                        <p class="text-2xl font-black text-[#EC1760] modal-total-price">₱0.00</p>
                                    </div>
                                </div>

                                <form action="actions/customer_add_to_cart.php" method="post" class="space-y-6 flex-1 flex flex-col add-to-cart-form">
                                    <input type="hidden" name="product_id" value="">
                                    <input type="hidden" name="redirect" value="customer_product.php">

                                    <div class="color-field hidden">
                                        <label class="block text-sm font-bold text-slate-900 mb-3 uppercase tracking-wider">Color</label>
                                        <div class="flex flex-wrap gap-1.5 sm:gap-2 color-chips-container max-h-44 overflow-y-auto pr-1"></div>
                                        <select name="selected_color" class="modal-color-select hidden"><option value="">Select color</option></select>
                                    </div>

                                    <div class="size-field hidden">
                                        <label class="block text-sm font-bold text-slate-900 mb-3 uppercase tracking-wider">Size</label>
                                        <div class="flex flex-wrap gap-1.5 sm:gap-2 size-chips-container max-h-36 overflow-y-auto pr-1"></div>
                                        <select name="selected_size" class="modal-size-select hidden"><option value="">Select size</option></select>
                                    </div>

                                    <div class="pt-2">
                                        <div class="flex items-end justify-between mb-3">
                                            <label class="block text-sm font-bold text-slate-900 uppercase tracking-wider">Quantity</label>
                                            <p class="text-xs font-semibold text-slate-500">Stock: <span class="modal-product-stock text-gray-800"><?= $stockQty ?></span></p>
                                        </div>
                                        <div class="flex items-center w-32 bg-slate-50 border border-slate-200 rounded-lg overflow-hidden">
                                            <button type="button" class="qty-btn-minus w-10 h-10 flex items-center justify-center text-slate-500 hover:bg-slate-200 transition font-bold text-lg">&minus;</button>
                                            <input type="number" name="qty" min="1" max="<?= $stockQty > 0 ? $stockQty : 1 ?>" value="1" step="1" inputmode="numeric" class="modal-qty-input w-full h-10 text-center bg-transparent border-0 font-bold focus:ring-0 p-0" required>
                                            <button type="button" class="qty-btn-plus w-10 h-10 flex items-center justify-center text-slate-500 hover:bg-slate-200 transition font-bold text-lg">&plus;</button>
                                        </div>
                                        <div class="hidden modal-price-display"></div>
                                    </div>

                                    <div class="mt-auto pt-6 flex gap-3">
                                        <button type="submit" class="flex-1 rounded-xl border-2 border-[#EC1760] text-[#EC1760] py-3.5 font-bold hover:bg-[#EC1760] hover:text-white transition shadow-sm">
                                            Add to Cart
                                        </button>
                                        <button type="button" class="buy-now-btn flex-1 rounded-xl bg-[#EC1760] hover:bg-[#d61355] text-white py-3.5 font-bold hover:scale-[1.02] active:scale-95 shadow-lg shadow-[#EC1760]/20 transition">
                                            Buy Now
                                        </button>
                                    </div>
                                </form>

                                <!-- Hidden Buy Now Form (separate from add-to-cart, does NOT add to cart) -->
                                <form class="buy-now-form hidden" action="actions/customer_buy_now.php" method="post">
                                    <input type="hidden" name="product_id" value="">
                                    <input type="hidden" name="qty" value="1">
                                    <input type="hidden" name="selected_color" value="">
                                    <input type="hidden" name="selected_size" value="">
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

            </div>

            <!-- Search no-results message -->
            <div id="searchNoResults" class="hidden text-center text-secondary py-16">
                <span class="material-symbols-outlined text-5xl block mb-3 opacity-20">search_off</span>
                <p class="font-medium">No products match your search.</p>
            </div>

        <?php else: ?>
            <div class="text-center text-secondary py-10">
                No products found.
            </div>
        <?php endif; ?>
    </div>

    </div>



    </div>
</div>

    <!-- TOAST NOTIFICATION -->
    <div id="cartToast" class="fixed bottom-8 left-1/2 -translate-x-1/2 z-[100] transform translate-y-[150%] opacity-0 transition-all duration-300 pointer-events-none">
        <div class="bg-gray-900 text-white px-5 py-3 rounded-full shadow-xl flex items-center gap-3 text-sm font-medium">
            <span class="material-symbols-outlined text-green-400 text-xl">check_circle</span>
            Item added to cart
        </div>
    </div>

<!-- STOCK ALERT MODAL -->
<div id="stockAlertModal" class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-950/60 px-4">
    <div class="w-full max-w-sm rounded-3xl bg-white shadow-2xl overflow-hidden p-8 text-center animate-in fade-in zoom-in duration-200">
        <div id="stockAlertIcon" class="w-20 h-20 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-4xl">inventory_2</span>
        </div>
        <h3 id="stockAlertTitle" class="text-2xl font-bold mb-2">Stock Limit</h3>
        <p id="stockAlertMessage" class="text-secondary text-sm mb-4">Quantity cannot be greater than available stock.</p>
        
        <!-- Stock details breakdown (hidden by default, shown when stock data is available) -->
        <div id="stockAlertDetails" class="hidden mb-6 rounded-2xl bg-slate-50 border border-slate-200 p-4 text-left">
            <div class="flex items-center justify-between py-2 border-b border-slate-200">
                <span class="text-xs text-slate-500 flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">shopping_cart</span>
                    Already in cart
                </span>
                <span id="stockDetailInCart" class="text-sm font-bold text-slate-800">0</span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-slate-200">
                <span class="text-xs text-slate-500 flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">warehouse</span>
                    Available stock
                </span>
                <span id="stockDetailAvailable" class="text-sm font-bold text-slate-800">0</span>
            </div>
            <div class="flex items-center justify-between py-2">
                <span class="text-xs text-slate-500 flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">add_shopping_cart</span>
                    Can still add
                </span>
                <span id="stockDetailRemaining" class="text-sm font-bold" style="color: #d97706;">0</span>
            </div>
        </div>
        
        <button 
            onclick="closeStockAlert()" 
            class="w-full py-4 bg-slate-900 text-white font-bold rounded-2xl hover:bg-slate-800 transition shadow-lg"
        >
            Got it, thanks
        </button>
    </div>
</div>
</main>




<script>
function openAddToCartModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
}

function closeAddToCartModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';

    const form = modal.querySelector('.add-to-cart-form');
    const colorField = modal.querySelector('.color-field');
    const sizeField = modal.querySelector('.size-field');
    const colorSelect = modal.querySelector('.modal-color-select');
    const sizeSelect = modal.querySelector('.modal-size-select');
    const productIdInput = form ? form.querySelector('input[name="product_id"]') : null;
    const qtyInput = modal.querySelector('.modal-qty-input');
    const priceDisplay = modal.querySelector('.modal-price-display');
    const stockHelp = modal.querySelector('.modal-stock-help');

    if (form) {
        form.dataset.variants = '[]';
        form.dataset.basePrice = '';
        form.dataset.baseStock = '';
        form.dataset.currentUnitPrice = '';
    }
    const totalWrapper = modal.querySelector('.modal-total-wrapper');
    if (totalWrapper) totalWrapper.classList.add('hidden');

    if (colorField) colorField.classList.add('hidden');
    if (sizeField) sizeField.classList.add('hidden');
    if (colorSelect) colorSelect.innerHTML = '<option value="">Select color</option>';
    if (sizeSelect) sizeSelect.innerHTML = '<option value="">Select size</option>';
    if (productIdInput) productIdInput.value = '';
    if (priceDisplay) priceDisplay.textContent = '₱0.00';
    if (qtyInput) {
        qtyInput.value = 1;
        qtyInput.max = 1;
        qtyInput.disabled = true;
    }
    if (stockHelp) stockHelp.textContent = 'Available stock: 0';
}

function showCartToast() {
    const toast = document.getElementById('cartToast');
    if (!toast) return;
    
    toast.classList.remove('translate-y-[150%]', 'opacity-0');
    toast.classList.add('translate-y-0', 'opacity-100');
    
    setTimeout(() => {
        toast.classList.add('translate-y-[150%]', 'opacity-0');
        toast.classList.remove('translate-y-0', 'opacity-100');
    }, 3000);
}

function fillSelect(select, values, placeholder) {
    if (!select) return;
    select.innerHTML = '<option value="">' + placeholder + '</option>';
    values.forEach(function (value) {
        const option = document.createElement('option');
        option.value = value;
        option.textContent = value;
        select.appendChild(option);
    });
}

function formatMoney(value) {
    const num = parseFloat(value || 0);
    return '₱' + num.toFixed(2);
}

function updateTotalModalPrice(modal) {
    if (!modal) return;
    const form = modal.querySelector('.add-to-cart-form');
    const qtyInput = modal.querySelector('.modal-qty-input');
    const totalWrapper = modal.querySelector('.modal-total-wrapper');
    const totalPriceEl = modal.querySelector('.modal-total-price');

    if (!form || !totalWrapper || !totalPriceEl) return;

    const unitPrice = parseFloat(form.dataset.currentUnitPrice);
    const qty = parseInt(qtyInput ? qtyInput.value : 1, 10) || 1;

    if (!isNaN(unitPrice) && unitPrice > 0 && qty >= 1) {
        const total = unitPrice * qty;
        totalPriceEl.textContent = formatMoney(total);
        totalWrapper.classList.remove('hidden');
    } else {
        totalWrapper.classList.add('hidden');
    }
}

function updateQtyLimit(modal, stock, keepValue = true) {
    const qtyInput = modal.querySelector('.modal-qty-input');
    const stockHelp = modal.querySelector('.modal-stock-help');
    const safeStock = Math.max(0, parseInt(stock || 0, 10));

    if (!qtyInput || !stockHelp) return;

    qtyInput.max = safeStock > 0 ? safeStock : 1;
    qtyInput.disabled = safeStock <= 0;
    stockHelp.textContent = 'Available stock: ' + safeStock;

    if (!keepValue) {
        qtyInput.value = safeStock > 0 ? 1 : 0;
        return;
    }

    let currentValue = parseInt(qtyInput.value, 10);

    if (isNaN(currentValue) || currentValue < 1) {
        qtyInput.value = safeStock > 0 ? 1 : 0;
    } else if (currentValue > safeStock) {
        qtyInput.value = safeStock;
    }
}

function renderChips(select) {
    if (!select) return;
    const container = select.parentElement.querySelector('.color-chips-container, .size-chips-container');
    if (!container) return;
    
    container.innerHTML = '';
    Array.from(select.options).forEach(opt => {
        if (opt.value === "") return;
        
        const isSelected = select.value === opt.value;
        const isDisabled = opt.disabled;
        
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = `variant-chip px-3 py-1.5 sm:px-4 sm:py-2 rounded-xl font-bold text-xs sm:text-sm transition border ${isSelected ? 'border-[#EC1760] bg-[#EC1760] text-white shadow-md shadow-[#EC1760]/20' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:border-slate-300'} ${isDisabled ? 'opacity-50 cursor-not-allowed bg-slate-50 text-slate-400 border-slate-100' : ''}`;
        btn.dataset.value = opt.value;
        
        const rawText = opt.textContent.replace(' (Out of stock)', '').replace(' (N/A)', '');
        btn.textContent = rawText;
        
        if (isDisabled) {
            btn.classList.add('relative', 'overflow-hidden');
            const strike = document.createElement('span');
            strike.className = 'absolute inset-x-2 top-1/2 h-[1.5px] bg-slate-400 -rotate-12 transform origin-center opacity-70';
            btn.appendChild(strike);
        }
        
        container.appendChild(btn);
    });
}

function resolveVariant(modal, keepQty = true) {
    const modalImg = modal.querySelector('.modal-product-image');
    const form = modal.querySelector('.add-to-cart-form');
    const colorField = modal.querySelector('.color-field');
    const sizeField = modal.querySelector('.size-field');
    const colorSelect = modal.querySelector('.modal-color-select');
    const sizeSelect = modal.querySelector('.modal-size-select');
    const productIdInput = form.querySelector('input[name="product_id"]');
    const priceDisplay = modal.querySelector('.modal-price-display');
    const headerPrice = modal.querySelector('.modal-product-price');
    const headerStock = modal.querySelector('.modal-product-stock');

    const variants = JSON.parse(form.dataset.variants || '[]');
    const selectedColor = colorSelect ? colorSelect.value.trim() : '';
    const selectedSize = sizeSelect ? sizeSelect.value.trim() : '';
    const colorVisible = colorField && !colorField.classList.contains('hidden');
    const sizeVisible = sizeField && !sizeField.classList.contains('hidden');

    const found = variants.find(function (variant) {
        const variantColor = String(variant.color || '').trim();
        const variantSize = String(variant.size || '').trim();

        if (colorVisible && sizeVisible) {
            return variantColor === selectedColor && variantSize === selectedSize;
        }

        if (colorVisible && !sizeVisible) {
            return variantColor === selectedColor;
        }

        if (!colorVisible && sizeVisible) {
            return variantSize === selectedSize;
        }

        return true;
    });

    if (found) {
        const stockQty = parseInt(found.stock_quantity || 0, 10);
        const priceText = formatMoney(found.price);

        productIdInput.value = found.id;
        form.dataset.currentUnitPrice = found.price;
        priceDisplay.textContent = priceText;
        if (headerPrice) headerPrice.textContent = priceText;
        if (headerStock) headerStock.textContent = stockQty;
        updateQtyLimit(modal, stockQty, keepQty);
        updateTotalModalPrice(modal);
        if (modalImg && found.image_src) {
            modalImg.src = found.image_src;
        } else if (modalImg && found.image_url) {
            modalImg.src = 'uploads/products/' + found.image_url.replace(/^uploads\/products\//, '');
        }
    } else {
        productIdInput.value = '';
        form.dataset.currentUnitPrice = '';
        const basePrice = form.dataset.basePrice || '₱0.00';
        const baseStock = parseInt(form.dataset.baseStock || 0, 10);

        priceDisplay.textContent = basePrice;
        if (headerPrice) headerPrice.textContent = basePrice;
        if (headerStock) headerStock.textContent = baseStock;
        updateQtyLimit(modal, 0, false);
        updateTotalModalPrice(modal);

        if (modalImg && selectedColor) {
            const colorVariant = variants.find(v => String(v.color || '').trim() === selectedColor && (v.image_src || v.image_url));
            if (colorVariant) {
                modalImg.src = colorVariant.image_src || ('uploads/products/' + colorVariant.image_url.replace(/^uploads\/products\//, ''));
            } else if (form.dataset.baseImage) {
                modalImg.src = form.dataset.baseImage;
            }
        } else if (modalImg && form.dataset.baseImage) {
            modalImg.src = form.dataset.baseImage;
        }
    }
}

function updateAvailableOptions(modal) {
    const form = modal.querySelector('.add-to-cart-form');
    const colorSelect = modal.querySelector('.modal-color-select');
    const sizeSelect = modal.querySelector('.modal-size-select');
    const colorField = modal.querySelector('.color-field');
    const sizeField = modal.querySelector('.size-field');
    
    if (!form || !colorSelect || !sizeSelect) return;

    const variants = JSON.parse(form.dataset.variants || '[]');
    const selectedColor = colorSelect.value.trim();
    const selectedSize = sizeSelect.value.trim();

    // Update sizes based on selected color
    Array.from(sizeSelect.options).forEach(opt => {
        if (opt.value === "") return;
        const v = variants.find(v => String(v.color || '').trim() === selectedColor && String(v.size || '').trim() === opt.value);
        if (selectedColor !== "" && (!v || parseInt(v.stock_quantity) <= 0)) {
            opt.disabled = true;
            opt.textContent = opt.value + (v ? ' (Out of stock)' : ' (N/A)');
        } else {
            opt.disabled = false;
            opt.textContent = opt.value;
        }
    });

    // Update colors based on selected size
    Array.from(colorSelect.options).forEach(opt => {
        if (opt.value === "") return;
        const v = variants.find(v => String(v.size || '').trim() === selectedSize && String(v.color || '').trim() === opt.value);
        if (selectedSize !== "" && (!v || parseInt(v.stock_quantity) <= 0)) {
            opt.disabled = true;
            opt.textContent = opt.value + (v ? ' (Out of stock)' : ' (N/A)');
        } else {
            opt.disabled = false;
            opt.textContent = opt.value;
        }
    });

    renderChips(colorSelect);
    renderChips(sizeSelect);
}

document.addEventListener('click', function (event) {
    const openButton = event.target.closest('[data-modal-id]');
    if (openButton) {
        const modal = document.getElementById(openButton.dataset.modalId);
        if (!modal) return;

        const form = modal.querySelector('.add-to-cart-form');
        const colorField = modal.querySelector('.color-field');
        const sizeField = modal.querySelector('.size-field');
        const colorSelect = modal.querySelector('.modal-color-select');
        const sizeSelect = modal.querySelector('.modal-size-select');
        const title = modal.querySelector('.modal-product-title');
        const priceDisplay = modal.querySelector('.modal-price-display');
        const headerPrice = modal.querySelector('.modal-product-price');
        const headerStock = modal.querySelector('.modal-product-stock');
        const basePrice = headerPrice ? headerPrice.textContent.trim() : '₱0.00';
        const baseStock = headerStock ? headerStock.textContent.trim() : '0';
        const category = String(openButton.dataset.category || '').toLowerCase();
        const productName = openButton.dataset.productName || '';

        if (title) {
            title.textContent = productName;
        }

        form.dataset.variants = '[]';
        const modalImg = modal.querySelector('.modal-product-image');
        if (modalImg) {
            if (!form.dataset.baseImage) form.dataset.baseImage = modalImg.src;
            modalImg.src = form.dataset.baseImage;
        }
        form.dataset.basePrice = basePrice;
        form.dataset.baseStock = baseStock;

        priceDisplay.textContent = basePrice;
        updateQtyLimit(modal, 0, false);

        fetch(
            'actions/get_product_variants.php?name=' + encodeURIComponent(productName) +
            '&category=' + encodeURIComponent(openButton.dataset.category || '')
        )
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            if (!data.success) {
                alert(data.message || 'Unable to load product variants.');
                return;
            }

            const variants = Array.isArray(data.variants) ? data.variants : [];
            form.dataset.variants = JSON.stringify(variants);
            const lowerCategory = category.toLowerCase();

            // Dynamic visibility based on available variants
            if (data.colors && data.colors.length > 0) {
                colorField.classList.remove('hidden');
                const colorLabel = colorField.querySelector('label');
                if (colorLabel) {
                    colorLabel.textContent = (lowerCategory === 'threads') ? 'Color' : 'Type / Color';
                }
                fillSelect(colorSelect, data.colors, (lowerCategory === 'threads') ? 'Select color' : 'Select type');
            } else {
                colorField.classList.add('hidden');
            }

            if (data.sizes && data.sizes.length > 0) {
                sizeField.classList.remove('hidden');
                fillSelect(sizeSelect, data.sizes, 'Select size');
            } else {
                sizeField.classList.add('hidden');
            }

            if (colorField.classList.contains('hidden') && sizeField.classList.contains('hidden')) {
                resolveVariant(modal, false);
            } else if (variants.length === 1) {
                // If only 1 variant exists, resolve it immediately
                resolveVariant(modal, false);
            }

            updateAvailableOptions(modal);
            updateTotalModalPrice(modal);
            openAddToCartModal(openButton.dataset.modalId);
        })
        .catch(function () {
            alert('Unable to load product variants.');
        });

        return;
    }

    const modal = event.target.closest('[id^="add-to-cart-modal-"]');
    if (modal && event.target === modal) {
        // Prevent accidental closing by clicking outside the modal
        // closeAddToCartModal(modal.id);
    }
});

document.addEventListener('input', function (event) {
    if (!event.target.matches('.modal-qty-input')) return;

    const input = event.target;
    if (input.value === '') return;

    const maximum = parseInt(input.max, 10) || 1;
    const quantity = parseInt(input.value, 10);
    if (!Number.isFinite(quantity)) return;

    input.value = Math.min(Math.max(quantity, 1), maximum);

    const modal = input.closest('[id^="add-to-cart-modal-"]');
    if (modal) {
        updateTotalModalPrice(modal);
    }
});

document.addEventListener('blur', function (event) {
    if (!event.target.matches('.modal-qty-input')) return;

    const input = event.target;
    if (input.value === '') {
        input.value = '1';
        const modal = input.closest('[id^="add-to-cart-modal-"]');
        if (modal) updateTotalModalPrice(modal);
    }
}, true);

document.addEventListener('change', function (event) {
    if (event.target.matches('.modal-color-select, .modal-size-select')) {
        const modal = event.target.closest('[id^="add-to-cart-modal-"]');
        if (!modal) return;
        
        updateAvailableOptions(modal);
        
        // Auto-reset if current selection became disabled
        if (event.target.matches('.modal-color-select')) {
            const sizeSelect = modal.querySelector('.modal-size-select');
            if (sizeSelect && sizeSelect.selectedOptions[0]?.disabled) {
                sizeSelect.value = "";
            }
        } else if (event.target.matches('.modal-size-select')) {
            const colorSelect = modal.querySelector('.modal-color-select');
            if (colorSelect && colorSelect.selectedOptions[0]?.disabled) {
                colorSelect.value = "";
            }
        }
        
        resolveVariant(modal, false);
    }
});

document.addEventListener('click', function(e) {
    const chip = e.target.closest('.variant-chip');
    if (chip) {
        if (chip.classList.contains('opacity-50')) return;
        const container = chip.closest('.color-field, .size-field');
        const select = container.querySelector('select');

        // Toggle: clicking the already-selected chip deselects it
        if (select.value === chip.dataset.value) {
            select.value = '';
        } else {
            select.value = chip.dataset.value;
        }

        select.dispatchEvent(new Event('change', { bubbles: true }));
        return;
    }


    const qtyMinus = e.target.closest('.qty-btn-minus');
    if (qtyMinus) {
        const container = qtyMinus.parentElement;
        const input = container.querySelector('.modal-qty-input');
        if (input && !input.disabled) {
            let val = parseInt(input.value) || 1;
            if (val > 1) {
                input.value = val - 1;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
        return;
    }

    const qtyPlus = e.target.closest('.qty-btn-plus');
    if (qtyPlus) {
        const container = qtyPlus.parentElement;
        const input = container.querySelector('.modal-qty-input');
        if (input && !input.disabled) {
            let val = parseInt(input.value) || 1;
            let max = parseInt(input.max) || 1;
            if (val < max) {
                input.value = val + 1;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
        return;
    }

    const buyNowBtn = e.target.closest('.buy-now-btn');
    if (buyNowBtn) {
        const modal = buyNowBtn.closest('[id^="add-to-cart-modal-"]');
        if (!modal) return;

        const addToCartForm = modal.querySelector('.add-to-cart-form');
        const buyNowForm    = modal.querySelector('.buy-now-form');

        if (!addToCartForm || !buyNowForm) return;

        // Resolve the selected variant first
        resolveVariant(modal, true);

        const colorField  = modal.querySelector('.color-field');
        const sizeField   = modal.querySelector('.size-field');
        const colorSelect = modal.querySelector('.modal-color-select');
        const sizeSelect  = modal.querySelector('.modal-size-select');
        const productIdInput = addToCartForm.querySelector('input[name="product_id"]');
        const qtyInput       = addToCartForm.querySelector('.modal-qty-input');

        if (colorField && !colorField.classList.contains('hidden') && colorSelect && !colorSelect.value) {
            showStockAlert('Please select a color.');
            return;
        }
        if (sizeField && !sizeField.classList.contains('hidden') && sizeSelect && !sizeSelect.value) {
            showStockAlert('Please select a size.');
            return;
        }
        if (!productIdInput.value) {
            showStockAlert('Please select an available product option first.');
            return;
        }
        const qty = parseInt(qtyInput.value, 10);
        if (!qty || qty < 1) {
            showStockAlert('Please enter a valid quantity.');
            return;
        }

        // Copy values to the buy-now form and submit it (no cart involved)
        buyNowForm.querySelector('input[name="product_id"]').value = productIdInput.value;
        buyNowForm.querySelector('input[name="qty"]').value        = qty;
        buyNowForm.querySelector('input[name="selected_color"]').value = colorSelect ? colorSelect.value : '';
        buyNowForm.querySelector('input[name="selected_size"]').value  = sizeSelect  ? sizeSelect.value  : '';
        buyNowForm.submit();
        return;
    }
});

document.addEventListener('submit', function (event) {
    const form = event.target.closest('.add-to-cart-form');
    if (!form) return;

    const modal = form.closest('[id^="add-to-cart-modal-"]');
    const productIdInput = form.querySelector('input[name="product_id"]');
    const qtyInput = form.querySelector('.modal-qty-input');
    const colorField = modal.querySelector('.color-field');
    const sizeField = modal.querySelector('.size-field');
    const colorSelect = modal.querySelector('.modal-color-select');
    const sizeSelect = modal.querySelector('.modal-size-select');

    resolveVariant(modal, true);

    if (colorField && !colorField.classList.contains('hidden') && colorSelect && !colorSelect.value) {
        event.preventDefault();
        showStockAlert('Please select a color.');
        return;
    }

    if (sizeField && !sizeField.classList.contains('hidden') && sizeSelect && !sizeSelect.value) {
        event.preventDefault();
        showStockAlert('Please select a size.');
        return;
    }

    const qty = parseInt(qtyInput.value, 10);
    const maxQty = parseInt(qtyInput.max, 10);

    if (!productIdInput.value) {
        event.preventDefault();
        showStockAlert('Please select an available product option first.');
        return;
    }

    if (!qty || qty < 1) {
        event.preventDefault();
        showStockAlert('Please enter a valid quantity.');
        return;
    }

    if (qty > maxQty) {
        event.preventDefault();
        showStockAlert('Quantity cannot be greater than available stock.');
        return;
    }

    // AJAX Submission
    event.preventDefault();
    
    const formData = new FormData(form);
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;

    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="material-symbols-outlined animate-spin text-sm">progress_activity</span>';

    fetch(form.action, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.text())
    .then(text => {
        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            console.error('Non-JSON response from server:', text);
            showStockAlert('An error occurred. Please try again.');
            return;
        }
        if (data.success) {
            // Close the product modal first
            const parentModal = form.closest('[id^="add-to-cart-modal-"]');
            if (parentModal) closeAddToCartModal(parentModal.id);
            
            // Show toast
            showCartToast();

            // Fly animation
            const img = parentModal
                ? (parentModal.querySelector('img') || null)
                : null;
            if (img) {
                const rect = img.getBoundingClientRect();
                const flyImg = img.cloneNode();
                const cart = document.getElementById('floatingCart') || document.querySelector('.topbar-cart-count') || document.body;
                const cartRect = cart.getBoundingClientRect();

                Object.assign(flyImg.style, {
                    position: 'fixed',
                    top: rect.top + 'px',
                    left: rect.left + 'px',
                    width: rect.width + 'px',
                    height: rect.height + 'px',
                    zIndex: '200',
                    transition: 'all 0.8s cubic-bezier(0.42, 0, 0.58, 1)',
                    pointerEvents: 'none',
                    borderRadius: '1rem',
                    objectFit: 'cover'
                });

                document.body.appendChild(flyImg);

                setTimeout(() => {
                    Object.assign(flyImg.style, {
                        top: cartRect.top + 'px',
                        left: cartRect.left + 'px',
                        width: '20px',
                        height: '20px',
                        opacity: '0'
                    });
                }, 10);

                setTimeout(() => {
                    flyImg.remove();
                    // Update counts
                    if (data.cart_count !== undefined) {
                        const countElements = document.querySelectorAll('#floatingCartCount, .topbar-cart-count');
                        countElements.forEach(el => {
                            el.textContent = data.cart_count;
                            el.classList.remove('hidden');
                            el.classList.add('flex');
                        });
                    } else {
                        // Fallback
                        const countElements = document.querySelectorAll('#floatingCartCount, .topbar-cart-count');
                        countElements.forEach(el => {
                            el.textContent = parseInt(el.textContent || 0) + 1;
                            el.classList.remove('hidden');
                            el.classList.add('flex');
                        });
                    }
                }, 800);
            }
        } else {
            showStockAlert(data.message || 'Failed to add item to cart.', data);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showStockAlert('An error occurred. Please try again.');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
    });
});

function showStockAlert(message, data) {
    const modal = document.getElementById('stockAlertModal');
    const msgEl = document.getElementById('stockAlertMessage');
    const titleEl = document.getElementById('stockAlertTitle');
    const detailsEl = document.getElementById('stockAlertDetails');
    const inCartEl = document.getElementById('stockDetailInCart');
    const availableEl = document.getElementById('stockDetailAvailable');
    const remainingEl = document.getElementById('stockDetailRemaining');
    if (!modal || !msgEl) return;
    
    msgEl.textContent = message;
    
    // Show stock details breakdown if the server provided stock data
    if (data && typeof data.in_cart !== 'undefined') {
        if (titleEl) titleEl.textContent = 'Stock Limit Reached';
        if (detailsEl) detailsEl.classList.remove('hidden');
        if (inCartEl) inCartEl.textContent = data.in_cart;
        if (availableEl) availableEl.textContent = data.available_stock;
        if (remainingEl) {
            remainingEl.textContent = data.remaining > 0 ? data.remaining : 'None';
            remainingEl.style.color = data.remaining > 0 ? '#d97706' : '#dc2626';
        }
    } else {
        if (titleEl) titleEl.textContent = 'Stock Limit';
        if (detailsEl) detailsEl.classList.add('hidden');
    }
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeStockAlert() {
    const modal = document.getElementById('stockAlertModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    
    // Reset details panel
    const detailsEl = document.getElementById('stockAlertDetails');
    if (detailsEl) detailsEl.classList.add('hidden');
}

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        document.querySelectorAll('[id^="add-to-cart-modal-"], #stockAlertModal').forEach(function (modal) {
            if (!modal.classList.contains('hidden')) {
                if (modal.id === 'stockAlertModal') {
                    closeStockAlert();
                } else {
                    closeAddToCartModal(modal.id);
                }
            }
        });
    }
});

// ── Category filter + Search bar wiring ────────────────────────
(function () {
    const searchInput  = document.querySelector('[data-search-input]');
    const productCards = Array.from(document.querySelectorAll('[data-product-card]'));
    const noResults    = document.getElementById('searchNoResults');
    const filterBtns   = document.querySelectorAll('.cat-filter-btn');

    let activeCategory = 'all';

    function applyFilters() {
        const term = searchInput ? searchInput.value.trim().toLowerCase() : '';
        let visible = 0;

        productCards.forEach(function (card) {
            const catMatch = (activeCategory === 'all' || (card.dataset.category || '').toLowerCase() === activeCategory);
            const haystack = [
                card.dataset.name     || '',
                card.dataset.category || '',
                card.dataset.details  || '',
                card.dataset.size     || '',
                card.dataset.color    || ''
            ].join(' ');
            const searchMatch = (term === '' || haystack.includes(term));

            const show = catMatch && searchMatch;
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        if (noResults) {
            noResults.classList.toggle('hidden', visible > 0);
        }
    }

    // Category tab clicks
    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeCategory = btn.dataset.filter || 'all';

            // Update active styles
            filterBtns.forEach(function (b) {
                b.classList.remove('font-semibold', 'border-b-2', 'pb-1');
                b.classList.add('text-secondary');
            });
            btn.classList.add('font-semibold', 'border-b-2', 'pb-1');
            btn.classList.remove('text-secondary');

            applyFilters();
        });
    });

    // Search input
    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    // ── Auto-apply URL params on load (used by ThreadBot recommendation links) ──
    (function () {
        const params = new URLSearchParams(window.location.search);
        const searchTerm = params.get('search') || '';
        const categoryParam = (params.get('category') || 'all').toLowerCase();

        // Pre-fill the search box
        if (searchInput && searchTerm) {
            searchInput.value = searchTerm;
        }

        // Activate the matching category tab
        if (categoryParam && categoryParam !== 'all') {
            const matchBtn = Array.from(filterBtns).find(function (b) {
                return (b.dataset.filter || '').toLowerCase() === categoryParam;
            });
            if (matchBtn) {
                filterBtns.forEach(function (b) {
                    b.classList.remove('font-semibold', 'border-b-2', 'pb-1');
                    b.classList.add('text-secondary');
                });
                matchBtn.classList.add('font-semibold', 'border-b-2', 'pb-1');
                matchBtn.classList.remove('text-secondary');
                activeCategory = categoryParam;
            }
        }

        // Apply both filters immediately
        if (searchTerm || (categoryParam && categoryParam !== 'all')) {
            applyFilters();
        }
    })();
})();
</script>

<?php render_footer(); ?>

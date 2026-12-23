<?php
require_once 'config/database.php';
require_once 'includes/layout.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

if (($_SESSION['user_type'] ?? '') !== 'customer') {
    header('Location: login.php?message=' . urlencode('Access denied. Customer only.') . '&type=error&type_tab=customer');
    exit;
}

$user = current_user();
$userId = (int)($user['id'] ?? 0);

// Fetch fresh customer details directly from the database
$customerDb = fetch_one($pdo, "SELECT * FROM users WHERE id = ? LIMIT 1", [$userId]);
if ($customerDb) {
    $user = $customerDb;
    $_SESSION['user'] = $customerDb;
}

// Fetch saved addresses
$savedAddresses = fetch_all($pdo, "SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC", [$userId]);

$gcashQrRow = fetch_one($pdo, "SELECT setting_value FROM system_settings WHERE setting_key = 'gcash_qr_image'");
// Fetch Terms & Conditions from database
$termsRow = fetch_one($pdo, "SELECT content FROM terms_and_conditions WHERE is_published = 1 ORDER BY id ASC LIMIT 1");
$termsContent = $termsRow['content'] ?? '';
$gcashQrUrl = $gcashQrRow ? $gcashQrRow['setting_value'] : 'assets/images/betty_QR.jpg';

$cartItems = [];
$subtotal = 0.0;

$cartRows = fetch_all(
    $pdo,
    "SELECT 
        c.id AS cart_id,
        c.product_id,
        c.qty,
        c.selected_color,
        c.selected_size,
        p.name,
        p.image_url,
        p.price,
        p.stock_quantity as current_stock
     FROM cart_items c
     INNER JOIN products p ON p.id = c.product_id
     WHERE c.customer_id = ?
     ORDER BY c.id DESC",
    [$userId]
);

foreach ($cartRows as $row) {
    $lineTotal = ((float)$row['price']) * (int)$row['qty'];
    $subtotal += $lineTotal;

    $cartItems[] = [
        'cart_key' => $row['cart_id'],
        'id' => $row['product_id'],
        'name' => $row['name'],
        'image_url' => $row['image_url'],
        'price' => (float)$row['price'],
        'cart_qty' => (int)$row['qty'],
        'selected_color' => $row['selected_color'] ?? '',
        'selected_size' => $row['selected_size'] ?? '',
        'line_total' => $lineTotal,
        'current_stock' => (int)$row['current_stock'],
        'is_available' => (int)$row['current_stock'] >= (int)$row['qty']
    ];
}

$total = $subtotal;

// ── BUY NOW MODE ──────────────────────────────────────────────────────────────
// When ?buynow=true, the checkout modal is pre-loaded with the session buy_now
// item instead of cart contents, and the item is NOT stored in the cart.
$buyNowMode = isset($_GET['buynow']) && $_GET['buynow'] === 'true';
$buyNowItem = null;
$buyNowTotal = 0.0;

if ($buyNowMode && !empty($_SESSION['buy_now'])) {
    $bn = $_SESSION['buy_now'];
    // Re-validate stock live
    $bnProduct = fetch_one($pdo, 'SELECT * FROM products WHERE id = ? AND is_archived = 0', [(int)$bn['product_id']]);
    if ($bnProduct && (int)$bnProduct['stock_quantity'] >= (int)$bn['qty']) {
        $buyNowItem  = $bn;
        $buyNowTotal = (float)$bn['price'] * (int)$bn['qty'];
    } else {
        // Stock gone – fall back to normal cart view
        unset($_SESSION['buy_now']);
        $buyNowMode = false;
        header('Location: customer_product.php?message=' . urlencode('Product is no longer available.') . '&type=error');
        exit;
    }
}
// ─────────────────────────────────────────────────────────────────────────────

$skeletonType = 'cart';
render_head('Customer Cart | Betty Threads');
render_sidebar('customer_cart.php');
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<main class="content-shell">
    <?php render_topbar('Search cart...'); ?>

    <div class="p-4 md:p-6 xl:p-8 max-w-[1380px] mx-auto pb-28 lg:pb-0">
        <?php render_flash(); ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 md:gap-12 items-start">

            <!-- CART -->
            <section class="lg:col-span-8 space-y-6 md:space-y-8">

                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2">
                    <div class="flex items-center gap-4">
                        <label class="relative flex items-center cursor-pointer group">
                            <input type="checkbox" id="selectAllItems" class="peer sr-only">
                            <div class="w-6 h-6 rounded-md border-2 border-outline-variant/30 group-hover:border-primary/50 transition-all peer-checked:bg-primary peer-checked:border-primary flex items-center justify-center">
                                <span class="material-symbols-outlined text-white text-sm scale-0 peer-checked:scale-100 transition-transform">check</span>
                            </div>
                            <span class="ml-3 text-sm font-bold uppercase tracking-widest text-secondary group-hover:text-primary transition-colors">Select All</span>
                        </label>
                        <h1 class="text-2xl md:text-4xl font-bold ml-4">
                            Your Cart
                        </h1>
                    </div>
                    <div class="flex items-center gap-3">
                        <span id="cartItemsCountText" class="text-secondary text-sm md:text-base">
                            <?= count($cartItems) ?> item(s)
                        </span>
                        <?php if ($cartItems): ?>
                        <button id="removeSelectedBtn" type="button" onclick="confirmRemoveSelected()"
                            class="hidden text-xs font-bold text-amber-600 hover:text-amber-700 flex items-center gap-1 px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 transition">
                            <span class="material-symbols-outlined text-sm">remove_shopping_cart</span>
                            Remove Selected
                        </button>
                        <button id="clearAllBtn" type="button" onclick="confirmClearAll()"
                            class="text-xs font-bold text-error/80 hover:text-error flex items-center gap-1 px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 transition">
                            <span class="material-symbols-outlined text-sm">delete_sweep</span>
                            Remove All
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="cartItemsList" class="space-y-4">
                    <?php if ($cartItems): ?>
                        <?php foreach ($cartItems as $item): ?>

                            <div class="cart-item-row group bg-surface-container-lowest p-4 md:p-6 rounded-xl flex flex-col sm:flex-row gap-4 md:gap-6 relative" data-cart-key="<?= (int)$item['cart_key'] ?>">
                                
                                <div class="flex items-center">
                                    <label class="relative flex items-center <?= $item['current_stock'] <= 0 ? 'cursor-not-allowed opacity-30' : 'cursor-pointer' ?>">
                                        <input type="checkbox" name="selected_items[]" value="<?= (int)$item['cart_key'] ?>" 
                                               <?= $item['is_available'] ? '' : 'disabled' ?> 
                                               data-price="<?= (float)$item['price'] ?>" data-qty="<?= (int)$item['cart_qty'] ?>"
                                               data-available="<?= $item['is_available'] ? 'true' : 'false' ?>"
                                               class="cart-item-checkbox peer sr-only">
                                        <div class="w-6 h-6 rounded-md border-2 border-outline-variant/30 transition-all peer-checked:bg-primary peer-checked:border-primary flex items-center justify-center">
                                            <span class="material-symbols-outlined text-white text-sm scale-0 peer-checked:scale-100 transition-transform">check</span>
                                        </div>
                                    </label>
                                </div>

                                <div class="w-full sm:w-32 h-40 bg-surface-container-low rounded-xl overflow-hidden flex-shrink-0">
                                    <img
                                        class="w-full h-full object-cover"
                                        src="<?= e(product_image($item['image_url'])) ?>"
                                        alt="<?= e($item['name']) ?>"
                                    />
                                </div>

                                <div class="flex-grow flex flex-col justify-between gap-3">

                                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-2">
                                        <div>
                                            <h3 class="text-base md:text-lg font-bold">
                                                <?= e($item['name']) ?>
                                            </h3>

                                            <p class="text-xs md:text-sm text-secondary">
                                                <?= e(trim(($item['selected_color'] ?: '') . ($item['selected_color'] && $item['selected_size'] ? ' / ' : '') . ($item['selected_size'] ?: ''))) ?>
                                            </p>
                                        </div>

                                        <div class="flex flex-col items-end gap-1">
                                            <span class="text-base md:text-lg font-bold" id="total-<?= (int)$item['cart_key'] ?>">
                                                <?= money($item['line_total']) ?>
                                            </span>
                                            <?php if (!$item['is_available']): ?>
                                                <span class="text-[10px] font-bold text-error uppercase tracking-widest bg-error/10 px-2 py-0.5 rounded">
                                                    <?= $item['current_stock'] <= 0 ? 'Out of Stock' : 'Only ' . $item['current_stock'] . ' left' ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">

                                        <div class="flex items-center gap-3 bg-surface-container-low rounded-full px-2 py-1 border border-outline-variant/10">
                                            <button type="button" onclick="updateQty(<?= (int)$item['cart_key'] ?>, -1)" class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-white transition-colors">
                                                <span class="material-symbols-outlined text-sm">remove</span>
                                            </button>
                                            <input
                                                type="number"
                                                id="qty-<?= (int)$item['cart_key'] ?>"
                                                value="<?= (int)$item['cart_qty'] ?>"
                                                min="1"
                                                max="<?= max((int)$item['current_stock'], 1) ?>"
                                                inputmode="numeric"
                                                class="text-sm font-bold w-12 h-8 text-center bg-transparent border-0 rounded focus:bg-white focus:ring-1 focus:ring-primary/30"
                                                aria-label="Quantity for <?= e($item['name']) ?>"
                                                onchange="setQty(<?= (int)$item['cart_key'] ?>, this.value)"
                                                onkeydown="if (event.key === 'Enter') { event.preventDefault(); this.blur(); }"
                                            >
                                            <button type="button" onclick="updateQty(<?= (int)$item['cart_key'] ?>, 1)" class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-white transition-colors">
                                                <span class="material-symbols-outlined text-sm">add</span>
                                            </button>
                                        </div>

                                        <button 
                                            type="button"
                                            onclick="confirmRemove('<?= e($item['cart_key']) ?>', '<?= e($item['name']) ?>')"
                                            class="text-sm font-semibold text-error/80 hover:text-error flex items-center gap-1 transition-colors"
                                        >
                                            <span class="material-symbols-outlined text-base">delete</span>
                                            Remove
                                        </button>

                                    </div>
                                </div>

                            </div>

                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="panel p-6 md:p-10 text-center text-secondary">
                            Your cart is empty.
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- SUMMARY -->
            <aside class="lg:col-span-4 lg:sticky lg:top-24">
                <div class="bg-surface-container-lowest rounded-xl p-6 md:p-8 shadow-[0_20px_40px_rgba(30,41,59,0.06)] border border-outline-variant/10">

                    <h2 class="text-xl md:text-2xl font-bold mb-6 md:mb-8">
                        Order Summary
                    </h2>

                    <div class="space-y-4 mb-6 md:mb-8">
                        <div class="flex justify-between">
                            <span class="text-secondary font-medium">Subtotal</span>
                            <span id="summarySubtotal" class="font-bold"><?= money($subtotal) ?></span>
                        </div>

                        <div class="pt-4 border-t flex justify-between">
                            <span class="font-bold">Total</span>
                            <span id="summaryTotal" class="text-lg md:text-2xl font-bold text-emerald-600">
                                <?= money($total) ?>
                            </span>
                        </div>
                    </div>

                    <button
                        type="button"
                        id="openCheckoutModal"
                        class="w-full bg-[#EC1760] hover:bg-[#d61355] text-white py-3 md:py-4 rounded-full font-bold flex justify-center items-center gap-2 md:gap-3 shadow-lg shadow-[#EC1760]/20 hover:scale-[1.01] active:scale-95 transition-all"
                        <?= !$cartItems ? 'disabled' : '' ?>
                    >
                        Checkout Now
                        <span class="material-symbols-outlined">arrow_forward</span>
                    </button>

                    <div class="mt-6 md:mt-8 pt-6 md:pt-8 border-t border-outline-variant/10">
                        <a class="text-sm font-bold text-[#EC1760] hover:underline flex items-center justify-center gap-2" href="customer_product.php">
                            <span class="material-symbols-outlined text-base">keyboard_backspace</span>
                            Continue Shopping
                        </a>
                    </div>

                </div>
            </aside>

        </div>
    </div>
</main>

<!-- ▸ MOBILE STICKY CHECKOUT BAR (hidden on lg+) -->
<div id="mobileCheckoutBar" class="fixed bottom-0 inset-x-0 z-30 lg:hidden bg-white/95 backdrop-blur-xl border-t border-slate-200 shadow-[0_-8px_32px_rgba(0,0,0,0.10)] px-4 py-3 flex items-center justify-between gap-3">
    <div class="flex flex-col min-w-0">
        <span class="text-[10px] font-black uppercase tracking-widest text-slate-400">Total</span>
        <span id="mobileSummaryTotal" class="text-lg font-black text-emerald-600 truncate">₱0.00</span>
    </div>
    <button
        type="button"
        id="mobileCheckoutBtn"
        onclick="document.getElementById('openCheckoutModal')?.click()"
        class="flex-shrink-0 bg-[#EC1760] hover:bg-[#d61355] text-white px-6 py-3 rounded-full font-bold flex items-center gap-2 shadow-lg shadow-[#EC1760]/25 hover:scale-[1.02] active:scale-95 transition-all text-sm disabled:opacity-50 disabled:cursor-not-allowed disabled:scale-100"
        disabled
    >
        Checkout Now
        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
    </button>
</div>

<div id="checkoutModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 px-4">
    <div class="bg-white w-full max-w-2xl rounded-2xl shadow-xl max-h-[95vh] overflow-hidden" style="border-radius: 1rem;">
    <div class="overflow-y-auto max-h-[95vh]">
        <div class="flex items-center justify-between px-6 py-4 border-b">
            <h2 class="text-2xl font-bold">Checkout</h2>
            <button type="button" id="closeCheckoutModal">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="customerCheckoutForm" action="<?= $buyNowMode ? 'actions/customer_checkout_buynow.php' : 'actions/customer_checkout_cart.php' ?>" method="post" enctype="multipart/form-data" class="p-6 space-y-6">
            <?php if ($buyNowMode && $buyNowItem): ?>
                <!-- Buy Now hidden fields (no cart involved) -->
                <input type="hidden" name="buy_now_product_id" value="<?= (int)$buyNowItem['product_id'] ?>">
                <input type="hidden" name="buy_now_qty" value="<?= (int)$buyNowItem['qty'] ?>">
                <input type="hidden" name="buy_now_color" value="<?= e($buyNowItem['selected_color']) ?>">
                <input type="hidden" name="buy_now_size" value="<?= e($buyNowItem['selected_size']) ?>">
            <?php else: ?>
                <input type="hidden" name="selected_ids" id="selectedIdsInput">
            <?php endif; ?>

            <div id="contactSection">
                <h3 class="text-2xl font-bold mb-3">Contact</h3>
                <input
                    type="text"
                    name="phone_number"
                    id="checkout_phone"
                    placeholder="Mobile number (e.g. 09171234567)"
                    required
                    maxlength="11"
                    pattern="09[0-9]{9}"
                    title="Please enter a valid Philippine mobile number starting with 09 (11 digits)."
                    oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                    value="<?= e($user['phone'] ?? '') ?>"
                    class="w-full border rounded-lg px-4 py-3"
                >
            </div>

            <!-- SHIPPING METHOD -->
            <div>
                <h3 class="text-2xl font-bold mb-3">Shipping Method</h3>
                <input type="hidden" name="shipping_method" id="shippingMethodInput" value="pickup">

                <div class="grid grid-cols-2 gap-3">
                    <!-- PICK-UP -->
                    <label id="pickupCard" class="shipping-card cursor-pointer flex flex-col items-center gap-2 p-4 rounded-2xl border-2 border-primary bg-primary/5 transition">
                        <input type="radio" name="_shipping" value="pickup" class="hidden" checked>
                        <div class="w-12 h-12 rounded-full bg-primary/10 text-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-2xl">store</span>
                        </div>
                        <div class="text-center">
                            <p class="font-bold text-sm">Pick-up</p>
                            <p class="text-[10px] text-secondary">Get it yourself at our store</p>
                        </div>
                    </label>

                    <!-- DELIVERY -->
                    <label id="deliveryCard" class="shipping-card cursor-pointer flex flex-col items-center gap-2 p-4 rounded-2xl border-2 border-slate-200 hover:border-slate-300 bg-white transition">
                        <input type="radio" name="_shipping" value="delivery" class="hidden">
                        <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center">
                            <span class="material-symbols-outlined text-2xl">local_shipping</span>
                        </div>
                        <div class="text-center">
                            <p class="font-bold text-sm">Delivery</p>
                            <p class="text-[10px] text-secondary">We'll send it to your address</p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- ADDRESS FIELDS (only shown for Delivery) -->
            <div id="addressSection" class="hidden space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xl font-bold">Delivery Address</h3>
                    <a href="customer_settings.php?add_address=1&return=checkout"
                       class="text-xs font-semibold text-primary hover:underline flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">settings</span>
                        Manage Addresses
                    </a>
                </div>

                <?php if ($savedAddresses): ?>
                <!-- === SAVED ADDRESS PANEL === -->
                <div id="savedAddressPanel" class="space-y-3">
                    <!-- Selected address summary card -->
                    <div class="flex items-start gap-3 p-4 rounded-2xl border-2 border-primary bg-primary/5">
                        <div class="w-8 h-8 rounded-full bg-primary/15 text-primary flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="material-symbols-outlined text-base">location_on</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-bold text-sm text-slate-900" id="selAddrName">Loading address...</p>
                            <p class="text-xs text-secondary mt-0.5" id="selAddrPhone"></p>
                            <p class="text-xs text-slate-600 mt-0.5 leading-relaxed" id="selAddrFull"></p>
                        </div>
                    </div>

                    <!-- Address picker (hidden by default, opens on 'Change Address') -->
                    <div id="addressPickerPanel" class="hidden rounded-2xl border border-slate-200 overflow-hidden">
                        <div class="px-4 py-2 bg-slate-50 border-b text-xs font-bold text-slate-500 uppercase tracking-wider">Your Saved Addresses</div>
                        <div class="p-2 space-y-1 max-h-64 overflow-y-auto">
                            <?php foreach ($savedAddresses as $addr): ?>
                            <label class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer hover:border-primary/40 hover:bg-primary/5 transition-all addr-picker-row <?= $addr['is_default'] ? 'border-primary/30 bg-primary/5' : 'border-transparent' ?>">
                                <input type="radio" name="_addr_select"
                                       data-addr-id="<?= (int)$addr['id'] ?>"
                                       value='<?= htmlspecialchars(json_encode($addr), ENT_QUOTES) ?>'
                                       class="address-radio mt-0.5 accent-[#EC1760]"
                                       <?= $addr['is_default'] ? 'checked' : '' ?>>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-semibold text-sm"><?= e($addr['first_name'] . ' ' . $addr['last_name']) ?></span>
                                        <?php if ($addr['is_default']): ?>
                                        <span class="text-[10px] font-bold text-primary bg-primary/10 px-1.5 py-0.5 rounded-full">Default</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-xs text-secondary"><?= e($addr['phone']) ?></p>
                                    <p class="text-xs text-slate-600 mt-0.5"><?= e($addr['address']) ?>, Brgy. <?= e($addr['barangay']) ?>, <?= e($addr['city']) ?>, <?= e($addr['province']) ?> <?= e($addr['postal_code']) ?></p>
                                </div>
                            </label>
                            <?php endforeach; ?>
                            <a href="customer_settings.php?add_address=1&return=checkout"
                               id="addNewFromPickerBtn"
                               class="w-full flex items-center justify-center gap-2 p-3 rounded-xl border border-dashed border-primary/30 text-sm font-semibold text-primary hover:bg-primary/5 transition mt-1">
                                <span class="material-symbols-outlined text-base">add_location_alt</span>
                                + Add New Address
                            </a>
                        </div>
                    </div>

                    <!-- Action buttons -->
                    <div class="flex gap-2">
                        <button type="button" id="changeAddressBtn"
                                class="flex-1 flex items-center justify-center gap-1.5 text-sm font-semibold text-primary border border-primary/30 rounded-xl py-2.5 hover:bg-primary/5 transition">
                            <span class="material-symbols-outlined text-base">swap_vert</span>
                            Change Address
                        </button>
                        <a href="customer_settings.php?add_address=1&return=checkout"
                           id="addNewAddressBtn"
                           class="flex-1 flex items-center justify-center gap-1.5 text-sm font-semibold border border-slate-300 rounded-xl py-2.5 hover:bg-slate-50 transition text-slate-700">
                            <span class="material-symbols-outlined text-base">add</span>
                            + Add New
                        </a>
                    </div>
                </div>
                <?php else: ?>
                <!-- No saved addresses yet: direct link to settings to add an address -->
                <div class="p-6 rounded-2xl border-2 border-dashed border-primary/30 bg-primary/5 text-center space-y-3">
                    <div class="w-12 h-12 rounded-full bg-primary/15 text-primary flex items-center justify-center mx-auto">
                        <span class="material-symbols-outlined text-2xl">add_location_alt</span>
                    </div>
                    <div>
                        <h4 class="font-bold text-slate-900">No Delivery Address Found</h4>
                        <p class="text-xs text-slate-600 mt-1 max-w-sm mx-auto">Please add a delivery address with your pinned map location before completing checkout.</p>
                    </div>
                    <a href="customer_settings.php?add_address=1&return=checkout"
                       class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#EC1760] hover:bg-[#d61355] text-white text-sm font-semibold rounded-xl shadow-md shadow-[#EC1760]/20 hover:scale-[1.01] active:scale-95 transition-all">
                        <span class="material-symbols-outlined text-sm">add</span>
                        + Add Delivery Address
                    </a>
                </div>
                <?php endif; ?>

                <!-- Hidden inputs submitted with checkout form (populated by selectSavedAddress) -->
                <input type="hidden" name="first_name" id="checkout_first_name">
                <input type="hidden" name="last_name" id="checkout_last_name">
                <input type="hidden" name="province" id="checkout_province">
                <input type="hidden" name="city" id="checkout_city">
                <input type="hidden" name="barangay" id="checkout_barangay">
                <input type="hidden" name="postal_code" id="checkout_postal_code">
                <input type="hidden" name="address" id="checkout_address">
                <input type="hidden" name="latitude" id="checkout_latitude">
                <input type="hidden" name="longitude" id="checkout_longitude">
                <input type="hidden" name="delivery_phone" id="checkout_delivery_phone">
            </div>




            <!-- MESSAGE FOR SELLER -->
            <div>
                <h3 class="text-xl font-bold mb-2">Message for Seller</h3>
                <textarea
                    name="seller_message"
                    id="checkout_seller_message"
                    rows="2"
                    placeholder="Any special instructions or notes for the seller... (Optional)"
                    class="w-full border rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition"
                ></textarea>
            </div>

            <div>
                <h3 class="text-2xl font-bold mb-3">Payment</h3>

                <label class="flex items-center gap-2 mb-4">
                    <input type="radio" name="payment_method" value="GCash" checked>
                    <span class="font-bold">GCash</span>
                </label>

                <!-- TOTAL AMOUNT TO PAY -->
                <div class="mb-4 bg-emerald-50 border border-emerald-100 rounded-2xl p-4 flex items-center justify-between">
                    <div>
                        <h3 class="text-[10px] uppercase tracking-[0.2em] font-black text-emerald-800/60 mb-0.5">Amount to Pay</h3>
                        <p class="text-[11px] text-emerald-600 font-medium">Please send exact amount</p>
                    </div>
                    <div class="text-right">
                        <span id="checkoutTotalAmount" class="text-xl font-black text-emerald-600">₱0.00</span>
                    </div>
                </div>

                <!-- APPROVAL NOTICE -->
                <div class="mb-4 p-3 rounded-xl bg-amber-50 border border-amber-200 flex gap-2 items-center">
                    <span style="font-size:1.1rem;">⏱</span>
                    <p class="text-xs text-amber-800 leading-relaxed font-medium">
                        Your order will be approved in <strong>1–3 days</strong> after payment verification.
                    </p>
                </div>

                <!-- QR CODE SECTION -->
                <div class="mb-6 p-8 bg-slate-50 rounded-3xl border border-slate-100 flex flex-col items-center text-center">
                    <p class="text-xs uppercase tracking-widest font-black text-primary mb-6">Scan to Pay via GCash</p>
                    <div 
                        class="w-full max-w-[320px] aspect-square bg-white p-4 rounded-3xl shadow-xl border border-slate-200 mb-6 cursor-zoom-in group/qr transition-transform hover:scale-[1.02]"
                        onclick="enlargeImage('<?= e($gcashQrUrl) ?>')"
                        title="Click to enlarge"
                    >
                        <img 
                            src="<?= e($gcashQrUrl) ?>" 
                            alt="GCash QR Code" 
                            class="w-full h-full object-contain"
                            onerror="this.onerror=null;this.src='assets/images/placeholder.png'; this.nextElementSibling.classList.remove('hidden');"
                        >
                        <div class="hidden text-[10px] text-red-500 mt-2 italic">QR Code image not found</div>
                    </div>
                    <p class="text-sm font-medium text-secondary leading-relaxed max-w-[320px]">
                        Please scan the QR code above to complete your payment before submitting your reference number below.
                    </p>
                </div>

                <div class="mb-4">
                    <input
                        type="text"
                        name="reference_no"
                        id="referenceNoInput"
                        placeholder="Reference number (Max 21 chars)"
                        maxlength="21"
                        required
                        oninput="this.value = this.value.replace(/[^a-zA-Z0-9]/g, '').slice(0, 21);"
                        class="w-full border rounded-lg px-4 py-3"
                    >
                    <p id="refDuplicateMsg" class="hidden text-xs text-red-500 font-medium mt-1.5 flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">error</span>
                        <span id="refDuplicateMsgText">This reference number has already been used.</span>
                    </p>
                </div>

                <div class="space-y-4">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block font-medium text-[#0B141B]">Upload Proof of Payment (1 image only)</label>
                        <button 
                            type="button" 
                            id="ocrTipsBtn"
                            onclick="openOcrTipsModal()" 
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full bg-pink-50 text-[#EC1760] border border-pink-200/80 hover:bg-[#EC1760] hover:text-white transition-all duration-150 shadow-sm group cursor-pointer"
                            title="Receipt Troubleshooting Tips"
                            aria-label="OCR Troubleshooting Tips"
                        >
                            <span class="w-4 h-4 rounded-full bg-[#EC1760] text-white group-hover:bg-white group-hover:text-[#EC1760] flex items-center justify-center text-[10px] font-black transition-colors">?</span>
                            <span class="font-bold">Tips</span>
                        </button>
                    </div>
                    
                    <div id="proofDropzone" class="flex flex-col items-center justify-center w-full min-h-[9rem] border-2 border-dashed border-emerald-300 rounded-3xl cursor-pointer hover:bg-emerald-50 transition relative overflow-hidden" onclick="handleProofDropzoneClick()">
                        <div id="proofLabel" class="flex flex-col items-center gap-1 text-emerald-600 text-sm font-medium p-4 text-center">
                            <span class="material-symbols-outlined text-3xl">upload_file</span>
                            Click or drop receipt to upload proof (1 image only)
                        </div>
                        <div id="proofPreviewContainer" class="hidden w-full p-4 flex flex-col items-center justify-center bg-white" onclick="event.stopPropagation()"></div>
                        <input
                            type="file"
                            name="proof_of_payment"
                            id="proofInput"
                            accept="image/*"
                            class="hidden"
                        >
                    </div>
                    <p class="text-[10px] text-secondary">Accepted formats: JPG, PNG, WEBP (1 image only)</p>
                </div>
                <!-- TERMS AND CONDITIONS -->
                <div class="mt-6 p-4 bg-slate-50 rounded-2xl border border-slate-100">
                    <label class="flex items-start gap-3 cursor-pointer group">
                        <input type="checkbox" id="termsCheckbox" required class="peer sr-only">
                        <div class="mt-0.5 w-5 h-5 rounded border-2 border-slate-300 peer-checked:bg-emerald-500 peer-checked:border-emerald-500 flex items-center justify-center transition-all">
                            <span class="material-symbols-outlined text-white text-[14px] scale-0 peer-checked:scale-100 transition-transform">check</span>
                        </div>
                        <span class="text-xs text-slate-600 leading-relaxed group-hover:text-slate-900 transition-colors">
                            I have read and agree to the <button type="button" onclick="openTermsModal()" class="text-primary font-bold hover:underline">Terms and Conditions</button> of Betty Threads.
                        </span>
                    </label>
                </div>
            </div>

            <button type="submit" id="checkoutSubmitBtn" disabled class="w-full py-4 bg-slate-200 text-slate-500 font-bold rounded-2xl cursor-not-allowed transition-all">
                Complete Checkout
            </button>
        </form>
    </div><!-- end overflow-y-auto inner scroll wrapper -->
    </div><!-- end rounded-2xl overflow-hidden outer box -->
</div><!-- end #checkoutModal -->

<!-- TERMS AND CONDITIONS MODAL -->
<div id="termsModal" class="fixed inset-0 z-[210] hidden items-center justify-center bg-slate-950/70 px-4 py-4 sm:py-8">
    <div class="w-full max-w-2xl bg-white rounded-3xl sm:rounded-[2.5rem] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        <div class="px-6 py-4 sm:px-8 sm:py-6 border-b border-slate-100 flex items-center justify-between shrink-0">
            <h3 class="text-xl sm:text-2xl font-bold">Terms & Conditions</h3>
            <button onclick="closeTermsModal()" class="text-2xl text-slate-400 hover:text-slate-700">&times;</button>
        </div>
        <div class="flex-1 overflow-y-auto px-6 py-6 sm:px-8 sm:py-8 space-y-4 text-slate-600 text-sm leading-relaxed terms-modal-content">
            <style>
                .terms-modal-content h1,.terms-modal-content h2,.terms-modal-content h3,.terms-modal-content h4{font-weight:700;color:#0f172a;margin-bottom:.35rem;margin-top:.9rem}
                .terms-modal-content h2,.terms-modal-content h4{font-size:.9rem}
                .terms-modal-content p{margin-bottom:.45rem;line-height:1.65}
                .terms-modal-content ul{list-style:disc;padding-left:1.25rem;margin-bottom:.45rem}
                .terms-modal-content ol{list-style:decimal;padding-left:1.25rem;margin-bottom:.45rem}
                .terms-modal-content li{margin-bottom:.2rem}
                .terms-modal-content section{margin-bottom:.9rem}
            </style>
            <?php if (!empty($termsContent)): ?>
                <?= $termsContent ?>
            <?php else: ?>
                <p class="text-slate-400 italic">Terms and Conditions are not available at this time.</p>
            <?php endif; ?>
        </div>
        <div class="px-6 py-4 sm:px-8 sm:py-6 border-t border-slate-100 bg-slate-50 shrink-0">
            <button onclick="closeTermsModal()" class="w-full py-4 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold rounded-2xl shadow-lg shadow-[#EC1760]/20 transition">I Understand</button>
        </div>
    </div>
</div>

<!-- OCR TROUBLESHOOTING TIPS MODAL -->
<div id="ocrTipsModal" class="fixed inset-0 z-[220] hidden items-center justify-center bg-slate-950/70 backdrop-blur-sm px-4 py-4 sm:py-8" role="dialog" aria-modal="true" aria-labelledby="ocrTipsTitle">
    <div class="w-full max-w-xl bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh] animate-in fade-in zoom-in duration-200">
        <!-- Header -->
        <div class="px-6 py-5 sm:px-7 sm:py-5 border-b border-slate-100 flex items-center justify-between shrink-0 bg-white">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-pink-50 border border-pink-100 flex items-center justify-center text-[#EC1760] shadow-sm">
                    <span class="material-symbols-outlined text-2xl">help</span>
                </div>
                <div>
                    <h3 id="ocrTipsTitle" class="text-lg sm:text-xl font-black text-[#0B141B] tracking-tight">OCR Troubleshooting Tips</h3>
                    <p class="text-xs text-slate-500 font-medium">Follow these guidelines for quick, error-free receipt verification</p>
                </div>
            </div>
            <button 
                type="button" 
                onclick="closeOcrTipsModal()" 
                class="w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-[#0B141B] flex items-center justify-center transition-colors text-xl font-bold cursor-pointer"
                aria-label="Close modal"
            >
                &times;
            </button>
        </div>

        <!-- Body / Tips List -->
        <div class="flex-1 overflow-y-auto px-6 py-5 sm:px-7 sm:py-6 space-y-3.5 bg-slate-50/50">
            <!-- Tip 1 -->
            <div class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:border-pink-200 transition-all flex items-start gap-3.5">
                <div class="w-8 h-8 rounded-xl bg-pink-50 text-[#EC1760] font-black text-sm flex items-center justify-center shrink-0 border border-pink-100">
                    1
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="text-xs sm:text-sm font-black text-[#0B141B] uppercase tracking-wide mb-1">UPLOAD A CLEAR RECEIPT</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">Upload a complete, straight, well-lit image. Avoid blurry, cropped, or angled receipts.</p>
                </div>
            </div>

            <!-- Tip 2 -->
            <div class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:border-pink-200 transition-all flex items-start gap-3.5">
                <div class="w-8 h-8 rounded-xl bg-pink-50 text-[#EC1760] font-black text-sm flex items-center justify-center shrink-0 border border-pink-100">
                    2
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="text-xs sm:text-sm font-black text-[#0B141B] uppercase tracking-wide mb-1">CHECK THE PAYMENT AMOUNT</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">Ensure the receipt amount matches the required payment or down payment.</p>
                </div>
            </div>

            <!-- Tip 3 -->
            <div class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:border-pink-200 transition-all flex items-start gap-3.5">
                <div class="w-8 h-8 rounded-xl bg-pink-50 text-[#EC1760] font-black text-sm flex items-center justify-center shrink-0 border border-pink-100">
                    3
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="text-xs sm:text-sm font-black text-[#0B141B] uppercase tracking-wide mb-1">VERIFY THE RECIPIENT</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">Make sure the recipient matches the official Betty Threads GCash account.</p>
                </div>
            </div>

            <!-- Tip 4 -->
            <div class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:border-pink-200 transition-all flex items-start gap-3.5">
                <div class="w-8 h-8 rounded-xl bg-pink-50 text-[#EC1760] font-black text-sm flex items-center justify-center shrink-0 border border-pink-100">
                    4
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="text-xs sm:text-sm font-black text-[#0B141B] uppercase tracking-wide mb-1">CHECK THE TRANSACTION DATE</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">Ensure the receipt is within the system’s accepted date range.</p>
                </div>
            </div>

            <!-- Tip 5 -->
            <div class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:border-pink-200 transition-all flex items-start gap-3.5">
                <div class="w-8 h-8 rounded-xl bg-pink-50 text-[#EC1760] font-black text-sm flex items-center justify-center shrink-0 border border-pink-100">
                    5
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="text-xs sm:text-sm font-black text-[#0B141B] uppercase tracking-wide mb-1">CHECK THE REFERENCE NUMBER</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">Make sure the reference number is visible, readable, and matches the actual payment.</p>
                </div>
            </div>

            <!-- Tip 6 -->
            <div class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:border-pink-200 transition-all flex items-start gap-3.5">
                <div class="w-8 h-8 rounded-xl bg-pink-50 text-[#EC1760] font-black text-sm flex items-center justify-center shrink-0 border border-pink-100">
                    6
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="text-xs sm:text-sm font-black text-[#0B141B] uppercase tracking-wide mb-1">UPLOAD THE ORIGINAL RECEIPT</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">Avoid edited images or images with hidden transaction details.</p>
                </div>
            </div>

            <!-- Note -->
            <div class="p-3.5 bg-pink-50/70 border border-pink-100 rounded-2xl flex items-center gap-2.5 text-xs text-[#0B141B]">
                <span class="material-symbols-outlined text-[#EC1760] text-lg shrink-0">info</span>
                <span class="text-[11px] leading-tight text-slate-600">The scanner automatically reads your reference number upon upload. Clear photos ensure seamless verification.</span>
            </div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-4 sm:px-7 sm:py-4 border-t border-slate-100 bg-white shrink-0">
            <button 
                type="button" 
                onclick="closeOcrTipsModal()" 
                class="w-full py-3.5 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold rounded-2xl shadow-lg shadow-[#EC1760]/20 transition active:scale-[0.99] text-sm cursor-pointer"
            >
                Got It
            </button>
        </div>
    </div>
</div>

<!-- REMOVE CONFIRMATION MODAL (single item) -->
<div id="removeConfirmModal" class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-950/60 px-4">
    <div class="w-full max-w-sm rounded-3xl bg-white shadow-2xl overflow-hidden p-8 text-center animate-in fade-in zoom-in duration-200">
        <div class="w-20 h-20 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-4xl">delete_forever</span>
        </div>
        <h3 class="text-2xl font-bold mb-2">Remove Item?</h3>
        <p class="text-secondary text-sm mb-8">Are you sure you want to remove <span id="remove_item_name" class="font-bold text-slate-900"></span> from your cart?</p>
        
        <div class="flex flex-col gap-3">
            <form action="actions/customer_remove_from_cart.php" method="POST" id="removeConfirmForm">
                <input type="hidden" name="cart_key" id="remove_cart_key">
                <button type="submit" class="w-full py-4 bg-red-500 text-white font-bold rounded-2xl hover:bg-red-600 transition shadow-lg shadow-red-500/20">
                    Yes, Remove it
                </button>
            </form>
            <button 
                onclick="closeRemoveModal()" 
                class="w-full py-4 bg-slate-100 text-slate-700 font-bold rounded-2xl hover:bg-slate-200 transition"
            >
                Cancel
            </button>
        </div>
    </div>
</div>

<!-- REMOVE SELECTED MODAL -->
<div id="removeSelectedModal" class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-950/60 px-4">
    <div class="w-full max-w-sm rounded-3xl bg-white shadow-2xl overflow-hidden p-8 text-center animate-in fade-in zoom-in duration-200">
        <div class="w-20 h-20 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-4xl">remove_shopping_cart</span>
        </div>
        <h3 class="text-2xl font-bold mb-2">Remove Selected?</h3>
        <p class="text-secondary text-sm mb-8">This will remove all <span id="removeSelectedCount" class="font-bold text-slate-900"></span> selected item(s) from your cart.</p>
        <form action="actions/customer_clear_cart.php" method="POST" id="removeSelectedForm">
            <input type="hidden" name="mode" value="selected">
            <input type="hidden" name="selected_keys" id="removeSelectedKeys">
            <div class="flex flex-col gap-3">
                <button type="submit" class="w-full py-4 bg-amber-500 text-white font-bold rounded-2xl hover:bg-amber-600 transition shadow-lg shadow-amber-500/20">
                    Yes, Remove Selected
                </button>
                <button type="button" onclick="document.getElementById('removeSelectedModal').classList.add('hidden');document.getElementById('removeSelectedModal').classList.remove('flex');"
                    class="w-full py-4 bg-slate-100 text-slate-700 font-bold rounded-2xl hover:bg-slate-200 transition">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- CLEAR ALL MODAL -->
<div id="clearAllModal" class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-950/60 px-4">
    <div class="w-full max-w-sm rounded-3xl bg-white shadow-2xl overflow-hidden p-8 text-center animate-in fade-in zoom-in duration-200">
        <div class="w-20 h-20 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-4xl">delete_sweep</span>
        </div>
        <h3 class="text-2xl font-bold mb-2">Clear Entire Cart?</h3>
        <p class="text-secondary text-sm mb-8">This will permanently remove <strong>all items</strong> from your cart. This cannot be undone.</p>
        <form action="actions/customer_clear_cart.php" method="POST" id="clearAllForm">
            <input type="hidden" name="mode" value="all">
            <div class="flex flex-col gap-3">
                <button type="submit" class="w-full py-4 bg-red-500 text-white font-bold rounded-2xl hover:bg-red-600 transition shadow-lg shadow-red-500/20">
                    Yes, Clear Everything
                </button>
                <button type="button" onclick="document.getElementById('clearAllModal').classList.add('hidden');document.getElementById('clearAllModal').classList.remove('flex');"
                    class="w-full py-4 bg-slate-100 text-slate-700 font-bold rounded-2xl hover:bg-slate-200 transition">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const openBtn = document.getElementById('openCheckoutModal');
    const closeBtn = document.getElementById('closeCheckoutModal');
    const modal = document.getElementById('checkoutModal');

    function refreshCheckoutContactPhone() {
        fetch('actions/get_customer_phone.php')
            .then(r => r.json())
            .then(res => {
                if (res && res.success) {
                    const phoneEl = document.getElementById('checkout_phone');
                    if (phoneEl) {
                        phoneEl.value = res.phone || '';
                    }
                }
            })
            .catch(() => {});
    }

    if (openBtn) {
        openBtn.addEventListener('click', function () {
            if (openBtn.dataset.loading === 'true') return;
            openBtn.dataset.loading = 'true';
            
            const originalContent = openBtn.innerHTML;
            openBtn.innerHTML = `
                <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Opening Checkout...</span>
            `;
            openBtn.classList.add('opacity-80', 'pointer-events-none');

            updateSummary();
            refreshCheckoutContactPhone();
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';

            // Pre-fill default address if available
            const addressSelector = document.getElementById('addressSelector');
            if (addressSelector && addressSelector.value) {
                fillCheckoutAddress(JSON.parse(addressSelector.value));
            }

            setTimeout(() => {
                openBtn.innerHTML = originalContent;
                openBtn.classList.remove('opacity-80', 'pointer-events-none');
                openBtn.dataset.loading = 'false';
            }, 600);
        });

        // Auto-open checkout if URL parameter checkout=true (cart) or buynow=true (buy now)
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('checkout') === 'true' && !openBtn.disabled) {
            setTimeout(() => { openBtn.click(); }, 100);
        }
        <?php if ($buyNowMode && $buyNowItem): ?>
        // Buy Now mode: pre-set amount and auto-open
        (function() {
            const totalEl = document.getElementById('checkoutTotalAmount');
            if (totalEl) {
                totalEl.textContent = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(<?= $buyNowTotal ?>);
            }
            // Disable the "Checkout Now" button from cart – not needed in buy-now
            const cartCheckoutBtn = document.getElementById('openCheckoutModal');
            if (cartCheckoutBtn) cartCheckoutBtn.disabled = false;
            setTimeout(() => {
                refreshCheckoutContactPhone();
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
                const addressSelector = document.getElementById('addressSelector');
                if (addressSelector && addressSelector.value) {
                    try { fillCheckoutAddress(JSON.parse(addressSelector.value)); } catch(e) {}
                }
            }, 100);
        })();
        <?php endif; ?>
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        });
    }

    // --- ADDRESS CARD UI ---
    function updateSelectedAddressCard(data) {
        const nameEl = document.getElementById('selAddrName');
        const phoneEl = document.getElementById('selAddrPhone');
        const fullEl = document.getElementById('selAddrFull');
        if (!nameEl) return;
        const fullName = ((data.first_name || '') + ' ' + (data.last_name || '')).trim();
        const parts = [];
        if (data.address) parts.push(data.address);
        if (data.barangay) parts.push('Brgy. ' + data.barangay);
        if (data.city) parts.push(data.city);
        if (data.province) parts.push(data.province);
        if (data.postal_code) parts.push(data.postal_code);
        nameEl.textContent = fullName || '—';
        if (phoneEl) phoneEl.textContent = data.phone || '';
        if (fullEl) fullEl.textContent = parts.join(', ') || '—';
    }

    function selectSavedAddress(data) {
        // Populate hidden form inputs for submission
        document.getElementById('checkout_first_name').value = data.first_name || '';
        document.getElementById('checkout_last_name').value = data.last_name || '';
        document.getElementById('checkout_address').value = data.address || '';
        document.getElementById('checkout_postal_code').value = data.postal_code || '';
        document.getElementById('checkout_province').value = data.province || '';
        document.getElementById('checkout_city').value = data.city || '';
        document.getElementById('checkout_barangay').value = data.barangay || '';
        document.getElementById('checkout_latitude').value = data.latitude || '';
        document.getElementById('checkout_longitude').value = data.longitude || '';
        
        // Store address phone in hidden input for delivery
        const deliveryPhoneEl = document.getElementById('checkout_delivery_phone');
        if (deliveryPhoneEl) deliveryPhoneEl.value = data.phone || '';

        // Update the visible summary card
        updateSelectedAddressCard(data);
        // Hide the picker panel after selection
        const picker = document.getElementById('addressPickerPanel');
        if (picker) picker.classList.add('hidden');
    }

    // Legacy alias (used by openCheckoutModal pre-fill if needed)
    function fillCheckoutAddress(data) {
        selectSavedAddress(data);
    }

    function clearCheckoutAddress() {
        ['checkout_first_name','checkout_last_name','checkout_address',
         'checkout_postal_code','checkout_latitude','checkout_longitude',
         'checkout_province','checkout_city','checkout_barangay','checkout_delivery_phone'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
    }

    // --- ADDRESS PICKER UI ---
    const addressPickerPanel = document.getElementById('addressPickerPanel');
    const changeAddressBtn   = document.getElementById('changeAddressBtn');

    if (changeAddressBtn) {
        changeAddressBtn.addEventListener('click', function() {
            if (addressPickerPanel) addressPickerPanel.classList.toggle('hidden');
        });
    }

    // Radio selection inside the address picker
    document.querySelectorAll('input.address-radio').forEach(radio => {
        radio.addEventListener('change', function() {
            if (!this.checked) return;
            try { selectSavedAddress(JSON.parse(this.value)); } catch(e) {}
            // Update row highlighting
            document.querySelectorAll('.addr-picker-row').forEach(row => {
                row.classList.remove('border-primary/30', 'bg-primary/5');
                row.classList.add('border-transparent');
            });
            const row = this.closest('.addr-picker-row');
            if (row) {
                row.classList.remove('border-transparent');
                row.classList.add('border-primary/30', 'bg-primary/5');
            }
        });
    });

    // Auto-select address and auto-reopen checkout if arriving from customer_settings.php
    (function checkReopenCheckout() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('reopen_checkout') === '1') {
            const selectAddrId = urlParams.get('select_address');
            if (selectAddrId) {
                const targetRadio = document.querySelector(`input.address-radio[data-addr-id="${selectAddrId}"]`);
                if (targetRadio) {
                    targetRadio.checked = true;
                    targetRadio.dispatchEvent(new Event('change'));
                }
            }
            // Auto open checkout modal
            setTimeout(() => {
                const openCheckoutBtn = document.getElementById('openCheckoutModal');
                if (openCheckoutBtn) {
                    openCheckoutBtn.click();
                } else if (modal) {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    document.body.style.overflow = 'hidden';
                }
                // Also ensure delivery shipping method is selected so the address shows
                const deliveryRadio = document.querySelector('input[name="_shipping"][value="delivery"]');
                if (deliveryRadio) {
                    deliveryRadio.checked = true;
                    setShipping('delivery');
                }
            }, 300);

            // Clean up the URL query params without reloading the page
            const cleanUrl = window.location.pathname;
            window.history.replaceState({}, document.title, cleanUrl);
        }
    })();


    


    // --- SHIPPING METHOD TOGGLE ---
    const shippingRadios = document.querySelectorAll('input[name="_shipping"]');
    const addressSection = document.getElementById('addressSection');
    const contactSection = document.getElementById('contactSection');
    const checkoutPhoneInput = document.getElementById('checkout_phone');
    const shippingMethodInput = document.getElementById('shippingMethodInput');
    const pickupCard = document.getElementById('pickupCard');
    const deliveryCard = document.getElementById('deliveryCard');

    function setShipping(method) {
        shippingMethodInput.value = method;

        if (method === 'delivery') {
            addressSection.classList.remove('hidden');
            if (contactSection) contactSection.classList.add('hidden');
            if (checkoutPhoneInput) checkoutPhoneInput.removeAttribute('required');
            deliveryCard.classList.add('border-primary', 'bg-primary/5');
            deliveryCard.classList.remove('border-slate-200', 'bg-white');
            deliveryCard.querySelector('div').classList.replace('bg-slate-100', 'bg-primary/10');
            deliveryCard.querySelector('div').classList.replace('text-slate-500', 'text-primary');
            pickupCard.classList.remove('border-primary', 'bg-primary/5');
            pickupCard.classList.add('border-slate-200', 'bg-white');

            // Auto-select the default or currently checked saved address
            const defaultRadio = document.querySelector('input.address-radio:checked');
            if (defaultRadio) {
                try { selectSavedAddress(JSON.parse(defaultRadio.value)); } catch(e) {}
            }
        } else {
            addressSection.classList.add('hidden');
            if (contactSection) contactSection.classList.remove('hidden');
            if (checkoutPhoneInput) checkoutPhoneInput.setAttribute('required', 'required');
            pickupCard.classList.add('border-primary', 'bg-primary/5');
            pickupCard.classList.remove('border-slate-200', 'bg-white');
            deliveryCard.classList.remove('border-primary', 'bg-primary/5');
            deliveryCard.classList.add('border-slate-200', 'bg-white');
            deliveryCard.querySelector('div').classList.replace('bg-primary/10', 'bg-slate-100');
            deliveryCard.querySelector('div').classList.replace('text-primary', 'text-slate-500');
        }
    }

    shippingRadios.forEach(radio => {
        radio.closest('label').addEventListener('click', function() {
            setShipping(radio.value);
        });
    });

    /*
    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        });
    }
    */
    const selectAll = document.getElementById('selectAllItems');
    const summarySubtotal = document.getElementById('summarySubtotal');
    const summaryTotal = document.getElementById('summaryTotal');
    const openCheckoutBtn = document.getElementById('openCheckoutModal');
    const selectedIdsInput = document.getElementById('selectedIdsInput');

    function updateSummary() {
        let total = 0;
        let selectedIds = [];
        const itemCheckboxes = document.querySelectorAll('.cart-item-checkbox');
        
        itemCheckboxes.forEach(cb => {
            if (cb.checked) {
                const price = parseFloat(cb.dataset.price) || 0;
                const qty = parseInt(cb.dataset.qty) || 1;
                total += price * qty;
                selectedIds.push(cb.value);
            }
        });

        const formatted = new Intl.NumberFormat('en-PH', {
            style: 'currency',
            currency: 'PHP'
        }).format(total);

        if (summarySubtotal) summarySubtotal.textContent = formatted;
        if (summaryTotal) summaryTotal.textContent = formatted;
        if (selectedIdsInput) selectedIdsInput.value = selectedIds.join(',');
        
        const checkoutTotalAmount = document.getElementById('checkoutTotalAmount');
        <?php if (!$buyNowMode): ?>
        if (checkoutTotalAmount) checkoutTotalAmount.textContent = formatted;

        if (openCheckoutBtn) {
            openCheckoutBtn.disabled = selectedIds.length === 0;
            if (selectedIds.length === 0) {
                openCheckoutBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                openCheckoutBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        }

        // Sync mobile sticky bar
        const mobileSummaryTotal = document.getElementById('mobileSummaryTotal');
        const mobileCheckoutBtn = document.getElementById('mobileCheckoutBtn');
        if (mobileSummaryTotal) mobileSummaryTotal.textContent = formatted;
        if (mobileCheckoutBtn) {
            mobileCheckoutBtn.disabled = selectedIds.length === 0;
        }
        <?php endif; ?>
    }

    if (selectAll) {
        document.addEventListener('change', function (e) {
            if (e.target && e.target.id === 'selectAllItems') {
                const itemCheckboxes = document.querySelectorAll('.cart-item-checkbox');
                itemCheckboxes.forEach(cb => {
                    if (cb.dataset.available === 'true') {
                        cb.checked = e.target.checked;
                    }
                });
                updateSummary();
                updateRemoveSelectedBtn();
            }
        });
    }

    document.addEventListener('change', function (e) {
        if (e.target && e.target.classList.contains('cart-item-checkbox')) {
            const selectAllElem = document.getElementById('selectAllItems');
            const itemCheckboxes = document.querySelectorAll('.cart-item-checkbox');
            const availableItems = Array.from(itemCheckboxes).filter(c => c.dataset.available === 'true');
            const allAvailableChecked = availableItems.length > 0 && availableItems.every(c => c.checked);
            if (selectAllElem) selectAllElem.checked = allAvailableChecked;
            updateSummary();
            updateRemoveSelectedBtn();
        }
    });

    // Initial run
    updateSummary();
    
    // Re-run summary when morphdom updates DOM
    document.addEventListener('dom-updated', () => {
        updateSummary();
        updateRemoveSelectedBtn();
    });

    function showErrorModal(title, message) {
        let shown = false;
        const localModal = document.getElementById('errorModal');
        if (localModal) {
            const titleEl = document.getElementById('localErrorModalTitle');
            const messageEl = document.getElementById('localErrorModalMessage');
            if (titleEl) titleEl.textContent = title;
            if (messageEl) messageEl.textContent = message;
            localModal.classList.remove('hidden');
            localModal.classList.add('flex');
            shown = true;
        }

        const sysModal = document.getElementById('systemErrorModal');
        if (sysModal && !shown) {
            const titleEl = document.getElementById('errorModalTitle');
            const messageEl = document.getElementById('errorModalMessage');
            if (titleEl) titleEl.textContent = title;
            if (messageEl) messageEl.textContent = message;
            sysModal.classList.remove('hidden');
            sysModal.classList.add('flex');
            shown = true;
        }

        if (!shown) {
            alert(title + ": " + message);
        }
    }

    window.closeErrorModal = function() {
        const localModal = document.getElementById('errorModal');
        if (localModal) {
            localModal.classList.add('hidden');
            localModal.classList.remove('flex');
        }
        const sysModal = document.getElementById('systemErrorModal');
        if (sysModal) {
            sysModal.classList.add('hidden');
            sysModal.classList.remove('flex');
        }
    };

    window.confirmRemove = function(cartKey, itemName) {
        document.getElementById('remove_cart_key').value = cartKey;
        document.getElementById('remove_item_name').textContent = itemName;
        const modal = document.getElementById('removeConfirmModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    window.closeRemoveModal = function() {
        const modal = document.getElementById('removeConfirmModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    window.confirmClearAll = function() {
        const modal = document.getElementById('clearAllModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    window.confirmRemoveSelected = function() {
        const checked = document.querySelectorAll('.cart-item-checkbox:checked');
        const ids = Array.from(checked).map(cb => cb.value).join(',');
        document.getElementById('removeSelectedKeys').value = ids;
        document.getElementById('removeSelectedCount').textContent = checked.length;
        const modal = document.getElementById('removeSelectedModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    // Show/hide "Remove Selected" button based on how many items are checked
    function updateRemoveSelectedBtn() {
        const checked = document.querySelectorAll('.cart-item-checkbox:checked');
        const btn = document.getElementById('removeSelectedBtn');
        if (btn) {
            if (checked.length > 0 && checked.length < document.querySelectorAll('.cart-item-checkbox').length) {
                btn.classList.remove('hidden');
            } else {
                btn.classList.add('hidden');
            }
        }
    }

    // Event delegation handles this now

    window.enlargeImage = function(src) {
        const modal = document.getElementById('imageEnlargeModal');
        const img = document.getElementById('enlargedImage');
        if (modal && img) {
            img.src = src;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    };

    window.updateQty = function(cartId, change, requestedQty = null) {
        const formData = new FormData();
        formData.append('cart_id', cartId);
        formData.append('change', change);
        if (requestedQty !== null) formData.append('qty', requestedQty);

        fetch('actions/customer_update_cart_qty.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Update qty display
                const qtyEl = document.getElementById(`qty-${cartId}`);
                if (qtyEl) qtyEl.value = data.new_qty;

                // Update line total
                const totalEl = document.getElementById(`total-${cartId}`);
                if (totalEl) {
                    totalEl.textContent = new Intl.NumberFormat('en-PH', {
                        style: 'currency',
                        currency: 'PHP'
                    }).format(data.new_line_total);
                }

                // Update checkbox dataset and availability
                const cb = document.querySelector(`.cart-item-checkbox[value="${cartId}"]`);
                if (cb) {
                    cb.dataset.qty = data.new_qty;
                    
                 
                }

                updateSummary();
            } else {
                showErrorModal('Update Failed', data.message || 'Could not update quantity.');
            }
        })
        .catch(err => {
            console.error('Error updating quantity:', err);
            showErrorModal('Error', 'An unexpected error occurred while updating the quantity.');
        });
    };

    window.setQty = function(cartId, quantity) {
        const value = parseInt(quantity, 10);
        if (!Number.isInteger(value) || value < 1) {
            const input = document.getElementById(`qty-${cartId}`);
            if (input) input.value = 1;
            return;
        }
        const input = document.getElementById(`qty-${cartId}`);
        const maximum = parseInt(input?.max, 10) || 1;
        const limitedValue = Math.min(value, maximum);
        if (input) input.value = limitedValue;
        updateQty(cartId, 0, limitedValue);
    };
    // --- AJAX CART FORM INTERCEPTORS ---

    /**
     * Helper: remove a single cart item row from DOM, then refresh count/summary/empty state
     */
    function removeCartItemFromDOM(cartKey) {
        const row = document.querySelector(`.cart-item-row[data-cart-key="${cartKey}"]`);
        if (row) {
            row.style.transition = 'opacity 0.25s, transform 0.25s';
            row.style.opacity = '0';
            row.style.transform = 'translateX(20px)';
            setTimeout(() => row.remove(), 260);
        }
    }

    /**
     * Helper: update the cart items count text in the header
     */
    function updateCartCountText(count) {
        const countEl = document.getElementById('cartItemsCountText');
        if (countEl) countEl.textContent = count + ' item(s)';
    }

    /**
     * Helper: show empty cart message and hide action buttons when cart is empty
     */
    function showEmptyCartIfNeeded(remainingCount) {
        if (remainingCount > 0) return;
        const listEl = document.getElementById('cartItemsList');
        if (listEl) {
            listEl.innerHTML = '<div class="panel p-6 md:p-10 text-center text-secondary">Your cart is empty.</div>';
        }
        // Hide clear/remove-selected buttons
        const clearAllBtn = document.getElementById('clearAllBtn');
        const removeSelectedBtn = document.getElementById('removeSelectedBtn');
        if (clearAllBtn) clearAllBtn.classList.add('hidden');
        if (removeSelectedBtn) removeSelectedBtn.classList.add('hidden');
        // Disable checkout button
        const checkoutBtn = document.getElementById('openCheckoutModal');
        if (checkoutBtn) {
            checkoutBtn.disabled = true;
            checkoutBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }
        const mobileCheckoutBtn = document.getElementById('mobileCheckoutBtn');
        if (mobileCheckoutBtn) mobileCheckoutBtn.disabled = true;
    }

    // ── Remove Single Item (AJAX) ──────────────────────────────────────────────
    const removeConfirmForm = document.getElementById('removeConfirmForm');
    if (removeConfirmForm) {
        removeConfirmForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const cartKey = document.getElementById('remove_cart_key').value;
            const formData = new FormData(removeConfirmForm);
            formData.append('ajax', '1');

            // Close the modal immediately
            const modal = document.getElementById('removeConfirmModal');
            if (modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); }

            fetch('actions/customer_remove_from_cart.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Animate and remove the DOM row
                    setTimeout(() => removeCartItemFromDOM(cartKey), 30);
                    setTimeout(() => {
                        updateCartCountText(data.remaining_count);
                        updateSummary();
                        updateRemoveSelectedBtn();
                        showEmptyCartIfNeeded(data.remaining_count);
                    }, 300);
                    showCartSuccessToast('Item Removed', 'Product removed from your cart.');
                } else {
                    showErrorModal('Remove Failed', data.message || 'Could not remove item.');
                }
            })
            .catch(err => {
                console.error('Remove item error:', err);
                showErrorModal('Error', 'An unexpected error occurred while removing the item.');
            });
        });
    }

    // ── Remove Selected Items (AJAX) ───────────────────────────────────────────
    const removeSelectedForm = document.getElementById('removeSelectedForm');
    if (removeSelectedForm) {
        removeSelectedForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const keysInput = document.getElementById('removeSelectedKeys');
            const selectedKeys = keysInput ? keysInput.value.split(',').filter(Boolean) : [];
            const formData = new FormData(removeSelectedForm);
            formData.append('ajax', '1');

            // Close modal immediately
            const modal = document.getElementById('removeSelectedModal');
            if (modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); }

            fetch('actions/customer_clear_cart.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Remove each item row from DOM
                    selectedKeys.forEach(key => {
                        setTimeout(() => removeCartItemFromDOM(key), 30);
                    });
                    setTimeout(() => {
                        updateCartCountText(data.remaining_count);
                        updateSummary();
                        updateRemoveSelectedBtn();
                        showEmptyCartIfNeeded(data.remaining_count);
                    }, 300);
                    showCartSuccessToast('Items Removed', data.message || 'Selected items removed from your cart.');
                } else {
                    showErrorModal('Remove Failed', data.message || 'Could not remove selected items.');
                }
            })
            .catch(err => {
                console.error('Remove selected error:', err);
                showErrorModal('Error', 'An unexpected error occurred while removing selected items.');
            });
        });
    }

    // ── Clear Entire Cart (AJAX) ───────────────────────────────────────────────
    const clearAllForm = document.getElementById('clearAllForm');
    if (clearAllForm) {
        clearAllForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(clearAllForm);
            formData.append('ajax', '1');

            // Close modal immediately
            const modal = document.getElementById('clearAllModal');
            if (modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); }

            fetch('actions/customer_clear_cart.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Remove all cart item rows
                    const allRows = document.querySelectorAll('.cart-item-row');
                    allRows.forEach((row, idx) => {
                        row.style.transition = 'opacity 0.2s, transform 0.2s';
                        row.style.transitionDelay = (idx * 40) + 'ms';
                        row.style.opacity = '0';
                        row.style.transform = 'translateX(20px)';
                    });
                    setTimeout(() => {
                        updateCartCountText(0);
                        updateSummary();
                        updateRemoveSelectedBtn();
                        showEmptyCartIfNeeded(0);
                    }, 350);
                    showCartSuccessToast('Cart Cleared', 'Your cart has been cleared.');
                } else {
                    showErrorModal('Clear Failed', data.message || 'Could not clear your cart.');
                }
            })
            .catch(err => {
                console.error('Clear cart error:', err);
                showErrorModal('Error', 'An unexpected error occurred while clearing the cart.');
            });
        });
    }

    // --- PROOF UPLOAD SYSTEM ---
    const proofInput = document.getElementById('proofInput');
    const proofContainer = document.getElementById('proofPreviewContainer');
    const proofLabel = document.getElementById('proofLabel');
    let selectedProofFiles = [];
    let proofOcrText = ''; // Stores OCR text separate from File object (which loses custom props after DataTransfer)

    function extractReferenceNumber(text) {
        if (!text) return null;

        const isPhoneNumber = (str) => {
            const digits = str.replace(/\D/g, '');
            if (digits.length === 11 && digits.startsWith('09')) return true;
            if (digits.length === 12 && digits.startsWith('639')) return true;
            if (digits.length === 13 && digits.startsWith('639')) return true;
            if (digits.length === 10 && digits.startsWith('9')) return true;
            return false;
        };

        const isPureDateOrTime = (str) => {
            const digits = str.replace(/\D/g, '');
            if (digits.length === 8 && /^202[0-9](0[1-9]|1[0-2])(0[1-9]|[12][0-9]|3[01])$/.test(digits)) return true;
            if (digits.length === 14 && /^202[0-9](0[1-9]|1[0-2])(0[1-9]|[12][0-9]|3[01])\d{6}$/.test(digits)) return true;
            return false;
        };

        const strictLengths = [13, 12, 15];

        // Priority 0a: Collapsed text search — remove ALL whitespace, find exact-length digit sequences
        // Handles GCash refs split across lines (e.g. "8047\n338738829" → "8047338738829")
        const collapsed = text.replace(/\s+/g, '');
        for (const len of strictLengths) {
            const collapseRegex = new RegExp(`(?<![0-9])\\d{${len}}(?![0-9])`, 'g');
            let cm;
            while ((cm = collapseRegex.exec(collapsed)) !== null) {
                const candidate = cm[0];
                if (!isPhoneNumber(candidate) && !isPureDateOrTime(candidate)) {
                    return candidate;
                }
            }
        }

        // Priority 0b: Adjacent numeric-line joining — join consecutive digit-only lines and
        // check if concatenation reaches a valid reference number length
        const lines = text.split(/\r?\n/).map(l => l.trim()).filter(Boolean);
        let numBuf = '';
        for (let i = 0; i < lines.length; i++) {
            if (/^\d[\d\s]*$/.test(lines[i])) {
                numBuf += lines[i].replace(/\s+/g, '');
                for (const len of strictLengths) {
                    if (numBuf.length >= len) {
                        const segment = numBuf.slice(0, len);
                        if (/^\d+$/.test(segment) && !isPhoneNumber(segment) && !isPureDateOrTime(segment)) {
                            return segment;
                        }
                    }
                }
            } else {
                numBuf = '';
            }
        }

        const allMatches = text.match(/\b[A-Za-z0-9][A-Za-z0-9\s-]{3,28}[A-Za-z0-9]\b/g) || [];

        // Priority 1: Strict GCash 13-digit, Instapay/GoTyme 12-digit, or Pesonet 15-digit Reference Number
        for (let m of allMatches) {
            const cleaned = m.replace(/[^a-zA-Z0-9]/g, '');
            if ((cleaned.length === 13 || cleaned.length === 12 || cleaned.length === 15) && /^\d+$/.test(cleaned) && !isPhoneNumber(cleaned) && !isPureDateOrTime(cleaned)) {
                return cleaned;
            }
        }

        // Priority 2: Multi-line Keyword Match (for other banks, Maya, Instapay, etc.)
        const refKeywordRegex = /(?:ref\s*no|ref\.\s*no|reference\s*no|reference\s*number|reference\s*id|ref\b|reference\b|txn\s*id|txn\s*no|trans\s*id|trans\s*no|transaction\s*id|transaction\s*no|receipt\s*no|trace\s*no|trace\b|confirmation\s*no|confirmation\s*number|instapay\s*trace\s*no|control\s*no|seq\s*no)(?:\.|\s+|#|:|-)*[\r\n]*\s*([0-9A-Za-z\s-]{4,30})/gi;
        let match;

        while ((match = refKeywordRegex.exec(text)) !== null) {
            const raw = match[1];
            const firstToken = raw.trim().split(/\s+/)[0];
            const cleaned = firstToken.replace(/[^a-zA-Z0-9]/g, '');
            if (cleaned.length >= 4 && cleaned.length <= 30 && !isPhoneNumber(cleaned) && !isPureDateOrTime(cleaned)) {
                // Prevent extracting the keyword itself
                if (!['ref', 'reference', 'txn', 'trans', 'trace', 'confirmation', 'instapay', 'receipt', 'number', 'no', 'control', 'seq'].includes(cleaned.toLowerCase())) {
                    return cleaned;
                }
            }
        }

        // Priority 3: Line-by-line inspection
        for (let i = 0; i < lines.length; i++) {
            const line = lines[i].toLowerCase();
            if (line.includes('mobile') || line.includes('phone') || line.includes('sender') || line.includes('recipient') || line.includes('sent to') || line.includes('account no') || line.includes('account number')) {
                continue;
            }

            if (line.includes('ref') || line.includes('reference') || line.includes('txn') || line.includes('trans') || line.includes('trace') || line.includes('confirmation') || line.includes('instapay') || line.includes('receipt') || line.includes('control') || line.includes('seq')) {
                const combinedText = lines[i] + ' ' + (lines[i + 1] || '');
                const candidates = combinedText.match(/\b[A-Za-z0-9][A-Za-z0-9\s-]{3,28}[A-Za-z0-9]\b/g);
                if (candidates) {
                    for (let candidate of candidates) {
                        const cleaned = candidate.replace(/[^a-zA-Z0-9]/g, '');
                        if (['ref', 'reference', 'txn', 'trans', 'trace', 'confirmation', 'instapay', 'receipt', 'number', 'no', 'control', 'seq'].includes(cleaned.toLowerCase())) {
                            continue;
                        }
                        if (cleaned.length >= 4 && cleaned.length <= 30 && !isPhoneNumber(cleaned) && !isPureDateOrTime(cleaned) && /\d/.test(cleaned)) {
                            return cleaned;
                        }
                    }
                }
            }
        }

        // Priority 4: Candidates containing BOTH letters AND numbers (e.g. ITO260928012707008)
        for (let m of allMatches) {
            const cleaned = m.replace(/[^a-zA-Z0-9]/g, '');
            if (cleaned.length >= 4 && cleaned.length <= 30 && /[a-zA-Z]/.test(cleaned) && /\d/.test(cleaned) && !isPhoneNumber(cleaned) && !isPureDateOrTime(cleaned)) {
                return cleaned;
            }
        }

        // Priority 5: Any remaining numeric candidates
        for (let m of allMatches) {
            const cleaned = m.replace(/[^a-zA-Z0-9]/g, '');
            if (cleaned.length >= 4 && cleaned.length <= 30 && !isPhoneNumber(cleaned) && !isPureDateOrTime(cleaned) && /\d/.test(cleaned)) {
                return cleaned;
            }
        }

        return null;
    }

    function loadTesseract(onLoad, onError) {
        if (window.Tesseract) {
            onLoad();
            return;
        }
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
        script.onload = onLoad;
        script.onerror = onError;
        document.head.appendChild(script);
    }

    function validateGcashReceipt(file, statusElement) {
        return new Promise((resolve, reject) => {
            loadTesseract(
                () => {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const dataUrl = e.target.result;
                        Tesseract.recognize(
                            dataUrl,
                            'eng',
                            {
                                logger: m => {
                                    if (m.status === 'recognizing text' && statusElement) {
                                        const progress = Math.round(m.progress * 100);
                                        statusElement.textContent = `Scanning "${file.name}": ${progress}%`;
                                    }
                                }
                            }
                        ).then(({ data: { text } }) => {
                            const normalized = text.toLowerCase();
                            const brandMatches = normalized.match(/gcash|g-cash|g\s+cash|gcosh|maya|paymaya|gotyme|bpi|bdo|unionbank|grabpay|instapay|pesonet|seabank|metrobank|landbank|chinabank|security\s*bank|rcbc|eastwest|pnb|cimb|shopeepay/i);
                            const refMatches = normalized.match(/ref|reference|trans|txn|receipt|no\.|trace|confirmation|approval/i);
                            const amountMatches = normalized.match(/amount|php|₱|total|peso|p\s*\d/i);
                            const successMatches = normalized.match(/success|sent|paid|completed|received|acknowledg|successful|transfer|details/i);
                            
                            const keywords = ['gcash', 'g-cash', 'g cash', 'maya', 'paymaya', 'gotyme', 'bpi', 'bdo', 'unionbank', 'grabpay', 'instapay', 'pesonet', 'seabank', 'metrobank', 'landbank', 'chinabank', 'rcbc', 'eastwest', 'pnb', 'cimb', 'shopeepay', 'reference', 'ref', 'trans', 'amount', 'php', 'success', 'receipt', 'send', 'sent', 'payment', 'transfer', 'express', 'merchant', 'paid', 'total', 'no.', 'trace', 'confirmation'];
                            let matchCount = 0;
                            keywords.forEach(kw => {
                                if (normalized.includes(kw)) {
                                    matchCount++;
                                }
                            });

                            const isValid = !!brandMatches || (!!refMatches && !!amountMatches) || (!!refMatches && !!successMatches) || (matchCount >= 2);
                            resolve({ isValid, text });
                        }).catch(reject);
                    };
                    reader.onerror = reject;
                    reader.readAsDataURL(file);
                },
                () => {
                    reject(new Error("Failed to load receipt validator."));
                }
            );
        });
    }

    window.handleProofDropzoneClick = function() {
        if (selectedProofFiles.length > 0) {
            // An image is already selected, dropzone clicks shouldn't spawn file chooser directly
            // User can click "Replace Image" button or "Remove"
            return;
        }
        if (proofInput) {
            proofInput.click();
        }
    };

    if (proofInput) {
        proofInput.addEventListener('change', async function() {
            const files = Array.from(this.files);
            if (files.length === 0) return;

            // Enforce only 1 file
            const file = files[0];
            
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
            if (!allowedTypes.includes(file.type)) {
                showErrorModal('Invalid File Type', 'Only image files (JPG, PNG, WEBP) are allowed. PDF and other formats are not accepted.');
                this.value = '';
                syncProofInput();
                return;
            }

            const ocrLoader = document.getElementById('ocrLoader');
            const ocrLoaderMsg = document.getElementById('ocrLoaderMessage');
            if (ocrLoader && ocrLoaderMsg) {
                ocrLoaderMsg.textContent = 'Preparing image scanner...';
                ocrLoader.classList.remove('hidden');
                ocrLoader.classList.add('flex');
            }

            try {
                if (ocrLoaderMsg) {
                    ocrLoaderMsg.textContent = `Validating receipt...`;
                }
                const result = await validateGcashReceipt(file, ocrLoaderMsg);
                if (!result.isValid) {
                    showErrorModal('Invalid GCash Receipt', `The image "${file.name}" does not appear to be a valid GCash receipt. Please upload an official GCash receipt or screenshot containing GCash transaction details.`);
                    this.value = '';
                    if (ocrLoader) {
                        ocrLoader.classList.add('hidden');
                        ocrLoader.classList.remove('flex');
                    }
                    syncProofInput();
                    return;
                }
                
                // Save OCR text in module-level variable (File object loses custom props after DataTransfer)
                proofOcrText = result.text || '';
                file.ocrText = proofOcrText;

                // Immediately persist OCR text in hidden input so it survives syncProofInput()
                (function() {
                    let oi = document.getElementById('ocrTextInput');
                    if (!oi) {
                        oi = document.createElement('input');
                        oi.type = 'hidden';
                        oi.name = 'ocr_text';
                        oi.id = 'ocrTextInput';
                        const cf = document.getElementById('customerCheckoutForm') || document.querySelector('form[action*="customer_checkout"]');
                        if (cf) cf.appendChild(oi);
                    }
                    oi.value = proofOcrText;
                })();

                // Clear any previous reference number and re-fill from new detected OCR text
                const detectedRef = extractReferenceNumber(result.text);
                const refInput = document.querySelector('input[name="reference_no"]');
                if (refInput) {
                    refInput.value = detectedRef ? detectedRef : '';
                    refInput.dispatchEvent(new Event('input'));
                }

                // Check if the reference number has already been used in previous transactions
                if (detectedRef) {
                    if (ocrLoaderMsg) {
                        ocrLoaderMsg.textContent = 'Checking reference number...';
                    }
                    try {
                        const checkRes = await fetch(`actions/check_reference_no.php?reference_no=${encodeURIComponent(detectedRef)}`);
                        const checkData = await checkRes.json();
                        if (checkData.success && checkData.is_duplicate) {
                            showErrorModal('Duplicate Reference Number', `The reference number "${detectedRef}" from this receipt has already been used for a previous order. Each order must have a unique, unused payment receipt.`);
                            this.value = '';
                            if (refInput) {
                                refInput.value = '';
                                refInput.dispatchEvent(new Event('input'));
                            }
                            if (ocrLoader) {
                                ocrLoader.classList.add('hidden');
                                ocrLoader.classList.remove('flex');
                            }
                            syncProofInput();
                            return;
                        }
                    } catch (checkErr) {
                        console.warn('Could not verify reference number uniqueness at this moment:', checkErr);
                    }
                }
            } catch (err) {
                console.error("OCR Verification failed:", err);
                showErrorModal('Verification Error', 'We could not verify the image at this moment. Please check your network connection and try again.');
                this.value = '';
                if (ocrLoader) {
                    ocrLoader.classList.add('hidden');
                    ocrLoader.classList.remove('flex');
                }
                syncProofInput();
                return;
            }

            if (ocrLoader) {
                ocrLoader.classList.add('hidden');
                ocrLoader.classList.remove('flex');
            }

            // Replace single proof file without stale data
            selectedProofFiles = [file];

            updateProofPreviews();
            syncProofInput();
        });
    }

    function updateProofPreviews() {
        if (!proofContainer || !proofLabel) return;
        proofContainer.innerHTML = '';
        
        if (selectedProofFiles.length > 0) {
            proofContainer.classList.remove('hidden');
            proofLabel.classList.add('hidden');
            
            const file = selectedProofFiles[0];
            const reader = new FileReader();
            reader.onload = function(e) {
                renderProofThumbnail(e.target.result, file.name);
            };
            reader.readAsDataURL(file);
        } else {
            proofContainer.classList.add('hidden');
            proofLabel.classList.remove('hidden');
        }
    }

    function renderProofThumbnail(src, fileName) {
        const wrapper = document.createElement('div');
        wrapper.className = 'w-full flex flex-col items-center gap-3 p-2';
        wrapper.innerHTML = `
            <div class="relative group/preview w-full max-w-[260px] aspect-[4/3] rounded-2xl overflow-hidden border border-slate-200 shadow-sm bg-slate-50 flex items-center justify-center">
                <img src="${src}" class="w-full h-full object-contain cursor-zoom-in" onclick="enlargeImage('${src}')" title="Click to view full image">
                <button 
                    type="button" 
                    class="absolute top-2 right-2 w-7 h-7 bg-red-500 hover:bg-red-600 text-white rounded-full flex items-center justify-center shadow-lg transition-all cursor-pointer" 
                    onclick="removeProofFile(event)"
                    title="Remove receipt"
                    aria-label="Remove image"
                >
                    <span class="material-symbols-outlined text-base">close</span>
                </button>
            </div>
            <div class="flex items-center gap-2">
                <button 
                    type="button" 
                    onclick="replaceProofFile(event)" 
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl bg-slate-100 hover:bg-pink-50 hover:text-[#EC1760] text-slate-700 transition border border-slate-200 cursor-pointer"
                >
                    <span class="material-symbols-outlined text-sm">cached</span>
                    <span>Replace Image</span>
                </button>
                <button 
                    type="button" 
                    onclick="removeProofFile(event)" 
                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold rounded-xl bg-red-50 hover:bg-red-100 text-red-600 transition border border-red-200 cursor-pointer"
                >
                    <span class="material-symbols-outlined text-sm">delete</span>
                    <span>Remove</span>
                </button>
            </div>
            <span class="text-[11px] text-slate-500 truncate max-w-[240px]">${fileName || 'Proof of Payment'}</span>
        `;
        proofContainer.appendChild(wrapper);
    }

    window.replaceProofFile = function(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        if (proofInput) {
            proofInput.value = '';
            proofInput.click();
        }
    };

    window.removeProofFile = function(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        selectedProofFiles = [];
        proofOcrText = '';
        if (proofInput) {
            proofInput.value = '';
        }
        const refInput = document.querySelector('input[name="reference_no"]');
        if (refInput) {
            refInput.value = '';
            refInput.dispatchEvent(new Event('input'));
        }
        let ocrInput = document.getElementById('ocrTextInput');
        if (ocrInput) {
            ocrInput.value = '';
        }
        updateProofPreviews();
        syncProofInput();
    };

    function syncProofInput() {
        const dataTransfer = new DataTransfer();
        if (selectedProofFiles.length > 0) {
            dataTransfer.items.add(selectedProofFiles[0]);
        }
        proofInput.files = dataTransfer.files;
    }

    window.closeEnlargeModal = function() {
        const modal = document.getElementById('imageEnlargeModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }
    };

    // --- TERMS & CONDITIONS LOGIC ---
    const termsCheckbox = document.getElementById('termsCheckbox');
    const checkoutSubmitBtn = document.getElementById('checkoutSubmitBtn');
    const termsModal = document.getElementById('termsModal');

    if (termsCheckbox && checkoutSubmitBtn) {
        termsCheckbox.addEventListener('change', function() {
            if (this.checked) {
                checkoutSubmitBtn.disabled = false;
                checkoutSubmitBtn.classList.remove('bg-slate-200', 'text-slate-500', 'cursor-not-allowed');
                checkoutSubmitBtn.classList.add('bg-[#EC1760]', 'text-white', 'hover:shadow-lg', 'hover:bg-[#d61355]', 'shadow-lg', 'shadow-[#EC1760]/20');
            } else {
                checkoutSubmitBtn.disabled = true;
                checkoutSubmitBtn.classList.add('bg-slate-200', 'text-slate-500', 'cursor-not-allowed');
                checkoutSubmitBtn.classList.remove('bg-[#EC1760]', 'text-white', 'hover:shadow-lg', 'hover:bg-[#d61355]', 'shadow-lg', 'shadow-[#EC1760]/20');
            }
        });
    }

    window.openTermsModal = function() {
        if (termsModal) {
            termsModal.classList.remove('hidden');
            termsModal.classList.add('flex');
        }
    };

    window.closeTermsModal = function() {
        if (termsModal) {
            termsModal.classList.add('hidden');
            termsModal.classList.remove('flex');
        }
    };

    // --- OCR TROUBLESHOOTING TIPS MODAL LOGIC ---
    const ocrTipsModal = document.getElementById('ocrTipsModal');

    window.openOcrTipsModal = function() {
        if (ocrTipsModal) {
            ocrTipsModal.classList.remove('hidden');
            ocrTipsModal.classList.add('flex');
        }
    };

    window.closeOcrTipsModal = function() {
        if (ocrTipsModal) {
            ocrTipsModal.classList.add('hidden');
            ocrTipsModal.classList.remove('flex');
        }
    };

    if (ocrTipsModal) {
        ocrTipsModal.addEventListener('click', function(e) {
            if (e.target === ocrTipsModal) {
                closeOcrTipsModal();
            }
        });
    }

    const checkoutForm = document.getElementById('customerCheckoutForm') || document.querySelector('form[action*="customer_checkout"]');
    if (checkoutForm) {
        checkoutForm.setAttribute('novalidate', 'true');
        checkoutForm.addEventListener('submit', async function(e) {
            const refInput = document.querySelector('input[name="reference_no"]');
            
            // Check reference number
            if (!refInput || !refInput.value.trim()) {
                showErrorModal('Reference Number Required', 'Please enter your payment reference number.');
                e.preventDefault();
                return false;
            }

            const enteredDigits = refInput.value.replace(/[^a-zA-Z0-9]/g, '');
            if (enteredDigits.length < 4 || enteredDigits.length > 21) {
                showErrorModal('Invalid Reference Number', 'The reference number must be between 4 and 21 characters only.');
                e.preventDefault();
                return false;
            }

            // Validate contact number based on shipping method (Philippine mobile: starts with 09, exactly 11 digits)
            const currentShipping = document.getElementById('shippingMethodInput')?.value;
            const phPhoneRegex = /^09\d{9}$/;
            const phoneValidationMsg = 'Please enter a valid Philippine mobile number starting with 09 (11 digits).';

            if (currentShipping === 'pickup') {
                const phoneInput = document.getElementById('checkout_phone');
                const rawPhone = (phoneInput?.value || '').trim();
                if (!phPhoneRegex.test(rawPhone)) {
                    showErrorModal('Invalid Contact Number', phoneValidationMsg);
                    phoneInput?.focus();
                    e.preventDefault();
                    return false;
                }
            } else if (currentShipping === 'delivery') {
                const addrVal = (document.getElementById('checkout_address')?.value || '').trim();
                const cityVal = (document.getElementById('checkout_city')?.value || '').trim();
                if (!addrVal || !cityVal) {
                    showErrorModal('Delivery Address Required', 'Please select or add a delivery address before completing checkout.');
                    e.preventDefault();
                    return false;
                }
                const deliveryPhone = (document.getElementById('checkout_delivery_phone')?.value || '').trim();
                if (!phPhoneRegex.test(deliveryPhone)) {
                    showErrorModal('Invalid Contact Number', phoneValidationMsg + ' Please update the contact number in your saved delivery address.');
                    e.preventDefault();
                    return false;
                }
            }

            // Check proof of payment upload
            if (!selectedProofFiles || selectedProofFiles.length === 0) {
                showErrorModal('Proof of Payment Required', 'Please upload your proof of payment (screenshot or receipt) before completing checkout.');
                e.preventDefault();
                return false;
            }

            if (refInput && selectedProofFiles.length > 0) {

                let matchedRef = false;
                let matchedAmount = false;
                let hasOcrText = false;
                
                // Get the total amount shown to the user (e.g. 500.00)
                const totalEl = document.getElementById('checkoutTotalAmount');
                const totalAmountStr = totalEl ? totalEl.textContent.replace(/[^\d.]/g, '') : '';
                const totalAmount = parseFloat(totalAmountStr);

                // Use module-level proofOcrText (survives File object re-creation by DataTransfer)
                let allOcrText = proofOcrText;
                if (!allOcrText) {
                    // Fallback: try file.ocrText in case it was set directly
                    for (const file of selectedProofFiles) {
                        if (file.ocrText) {
                            allOcrText += file.ocrText + '\n';
                        }
                    }
                }
                hasOcrText = allOcrText.trim().length > 0;

                if (hasOcrText) {
                    const ocrDigits = allOcrText.replace(/[^a-zA-Z0-9]/g, '');
                    if (ocrDigits.toLowerCase().includes(enteredDigits.toLowerCase())) {
                        matchedRef = true;
                    }

                    // Check if amount is in OCR text
                    const normalizedOcrText = allOcrText.replace(/,/g, '');
                    if (!isNaN(totalAmount) && totalAmount > 0) {
                        const amtStr = totalAmount.toString();
                        const amtFormatted = totalAmount.toFixed(2);
                        if (normalizedOcrText.includes(amtStr) || normalizedOcrText.includes(amtFormatted)) {
                            matchedAmount = true;
                        }
                    }
                }

                if (hasOcrText) {
                    if (!matchedRef) {
                        showErrorModal('Reference Mismatch', 'The reference number you entered does not match the reference number found on the uploaded receipt image.');
                        e.preventDefault();
                        return false;
                    }
                    if (!isNaN(totalAmount) && totalAmount > 0 && !matchedAmount) {
                        showErrorModal('Amount Mismatch', `The checkout total (₱${totalAmount.toFixed(2)}) was not found on the uploaded receipt. Please ensure you paid the exact amount.`);
                        e.preventDefault();
                        return false;
                    }
                }

                // Final synchronous pre-submission check for duplicate reference number
                if (refVal) {
                    try {
                        const checkRes = await fetch(`actions/check_reference_no.php?reference_no=${encodeURIComponent(refVal)}`);
                        const checkData = await checkRes.json();
                        if (checkData.success && checkData.is_duplicate) {
                            showErrorModal('Duplicate Reference Number', checkData.message || 'This reference number has already been used in another order.');
                            const refInput = document.getElementById('referenceNoInput');
                            const dupMsg = document.getElementById('refDuplicateMsg');
                            if (dupMsg) dupMsg.classList.remove('hidden');
                            if (refInput) {
                                refInput.classList.add('border-red-500');
                                refInput.focus();
                            }
                            e.preventDefault();
                            return false;
                        }
                    } catch (netErr) {
                        console.warn('Duplicate check offline:', netErr);
                    }
                }
                
                // Add/update hidden input with OCR text for backend validation
                // Always prefer the module-level proofOcrText which survives DataTransfer re-creation
                let ocrInput = document.getElementById('ocrTextInput');
                if (!ocrInput) {
                    ocrInput = document.createElement('input');
                    ocrInput.type = 'hidden';
                    ocrInput.name = 'ocr_text';
                    ocrInput.id = 'ocrTextInput';
                    checkoutForm.appendChild(ocrInput);
                }
                ocrInput.value = proofOcrText || allOcrText;
            }

            // Disable submit button and show loading state to prevent double transaction
            if (checkoutSubmitBtn) {
                checkoutSubmitBtn.disabled = true;
                checkoutSubmitBtn.classList.add('opacity-75', 'cursor-not-allowed', 'pointer-events-none');
                checkoutSubmitBtn.innerHTML = `
                    <div class="flex items-center justify-center gap-2">
                        <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Processing Order...</span>
                    </div>
                `;
            }
        });
    }
});
</script>

<!-- IMAGE ENLARGE MODAL -->
<div id="imageEnlargeModal" class="fixed inset-0 z-[150] hidden items-center justify-center bg-black/90 p-4 transition-opacity duration-300">
    <button onclick="closeEnlargeModal()" class="absolute top-6 right-6 text-white text-5xl font-light hover:text-primary transition-colors">&times;</button>
    <div class="max-w-full max-h-full p-2 bg-white rounded-[2.5rem] shadow-2xl overflow-hidden animate-in zoom-in duration-300">
        <img id="enlargedImage" src="" class="max-w-[90vw] max-h-[85vh] object-contain rounded-[2rem]">
        <p class="text-center py-4 font-bold text-slate-800 uppercase tracking-widest text-xs">GCash Payment QR Code</p>
    </div>
</div>

<!-- OCR LOADER MODAL -->
<div id="ocrLoader" class="fixed inset-0 z-[250] hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm px-4">
    <div class="w-full max-w-sm rounded-3xl bg-white shadow-2xl overflow-hidden p-8 text-center animate-in fade-in zoom-in duration-200">
        <div class="w-20 h-20 bg-emerald-50 text-emerald-500 rounded-full flex items-center justify-center mx-auto mb-6">
            <svg class="animate-spin h-10 w-10 text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </div>
        <h3 class="text-xl font-bold mb-2 text-slate-800">Verifying Receipt</h3>
        <p id="ocrLoaderMessage" class="text-secondary text-sm leading-relaxed mb-2">Analyzing image to verify it's a GCash receipt...</p>
        <p class="text-xs text-slate-400 italic">This will take just a few seconds.</p>
    </div>
</div>

<!-- ERROR MODAL -->
<div id="errorModal" class="fixed inset-0 z-[200] hidden items-center justify-center bg-slate-950/60 px-4">
    <div class="w-full max-w-sm rounded-3xl bg-white shadow-2xl overflow-hidden p-8 text-center animate-in fade-in zoom-in duration-200">
        <div class="w-20 h-20 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-4xl">error</span>
        </div>
        <h3 id="localErrorModalTitle" class="text-2xl font-bold mb-2">Error</h3>
        <p id="localErrorModalMessage" class="text-secondary text-sm mb-8"></p>
        <button onclick="closeErrorModal()" class="w-full py-3 bg-slate-900 text-white font-bold rounded-2xl hover:bg-slate-800 transition">OK</button>
    </div>
</div>

<!-- CHECKOUT SUCCESS TOAST NOTIFICATION -->
<style>
@keyframes cartToastSlideIn {
    0% {
        opacity: 0;
        transform: translate(-50%, -20px) scale(0.96);
    }
    100% {
        opacity: 1;
        transform: translate(-50%, 0) scale(1);
    }
}
@keyframes cartToastSlideOut {
    0% {
        opacity: 1;
        transform: translate(-50%, 0) scale(1);
    }
    100% {
        opacity: 0;
        transform: translate(-50%, -20px) scale(0.96);
    }
}
.cart-toast-in {
    animation: cartToastSlideIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
.cart-toast-out {
    animation: cartToastSlideOut 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
</style>

<div id="cartSuccessToast" 
     role="status" 
     aria-live="polite"
     class="fixed top-6 left-1/2 -translate-x-1/2 z-[300] hidden w-[calc(100%-2rem)] max-w-md pointer-events-none">
    <div class="bg-white rounded-2xl shadow-xl shadow-slate-900/10 border border-pink-100 p-4 sm:p-5 flex items-start gap-3.5 sm:gap-4 pointer-events-auto relative overflow-hidden ring-1 ring-black/5">
        <!-- Brand Pink Left Accent Bar -->
        <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-[#EC1760]"></div>
        
        <!-- Brand Pink Icon Container & Check Icon -->
        <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-[#EC1760]/10 text-[#EC1760] flex items-center justify-center shrink-0 ml-1">
            <span class="material-symbols-outlined text-2xl sm:text-[26px]">check_circle</span>
        </div>
        
        <!-- Toast Text Content -->
        <div class="flex-1 min-w-0 pr-1">
            <h4 id="cartSuccessToastTitle" class="font-bold text-[#0B141B] text-sm sm:text-base leading-snug">
                Transaction Successful!
            </h4>
            <p id="cartSuccessToastMessage" class="text-xs sm:text-sm text-slate-500 mt-0.5 leading-relaxed">
                Your order has been placed successfully.
            </p>
        </div>
        
        <!-- Non-mandatory Close Button -->
        <button type="button" 
                id="cartSuccessToastCloseBtn" 
                onclick="hideCartSuccessToast()" 
                class="text-slate-400 hover:text-[#0B141B] p-1 rounded-lg transition-colors shrink-0 -mr-1 -mt-1"
                aria-label="Dismiss notification">
            <span class="material-symbols-outlined text-lg leading-none">close</span>
        </button>
    </div>
</div>

<?php render_footer(); ?>

<script>
let cartToastTimer = null;
let cartToastExitTimer = null;

function showCartSuccessToast(title, message) {
    // Hide the blocking system modal if present
    const blockingModal = document.getElementById('systemSuccessModal');
    if (blockingModal) {
        blockingModal.classList.add('hidden');
        blockingModal.classList.remove('flex');
    }
    // Close checkout modal if open
    const checkoutModal = document.getElementById('checkoutModal');
    if (checkoutModal) {
        checkoutModal.classList.add('hidden');
        checkoutModal.classList.remove('flex');
    }

    const toast = document.getElementById('cartSuccessToast');
    const titleEl = document.getElementById('cartSuccessToastTitle');
    const msgEl = document.getElementById('cartSuccessToastMessage');
    if (!toast || !titleEl || !msgEl) return;

    // Format title and message according to requirements
    const isCheckoutSuccess = !message || 
        message === 'Success' || 
        message === 'Transaction completed successfully.' || 
        message.toLowerCase().includes('order') || 
        message.toLowerCase().includes('transaction');

    titleEl.textContent = isCheckoutSuccess ? 'Transaction Successful!' : (title || 'Transaction Successful!');
    msgEl.textContent = isCheckoutSuccess ? 'Your order has been placed successfully.' : message;

    // Show toast with entrance animation
    toast.classList.remove('hidden', 'cart-toast-out');
    toast.classList.add('cart-toast-in');

    // Automatically dismiss after 4 seconds (within 3-5 seconds requirement)
    clearTimeout(cartToastTimer);
    clearTimeout(cartToastExitTimer);
    cartToastTimer = setTimeout(function() {
        hideCartSuccessToast();
    }, 4000);
}

function hideCartSuccessToast() {
    const toast = document.getElementById('cartSuccessToast');
    if (!toast || toast.classList.contains('hidden')) return;

    toast.classList.remove('cart-toast-in');
    toast.classList.add('cart-toast-out');

    clearTimeout(cartToastExitTimer);
    cartToastExitTimer = setTimeout(function() {
        toast.classList.add('hidden');
        toast.classList.remove('cart-toast-exit');
    }, 260);
}

// Override showSuccessModal on customer_cart.php to show the non-modal toast
window.showSuccessModal = function(title, message) {
    showCartSuccessToast(title, message);
};

window.closeSuccessModal = function() {
    hideCartSuccessToast();
};
</script>
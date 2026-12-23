<?php
require_once 'config/database.php';
require_once 'includes/layout.php';
require_login();

$userType = strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? ''));

if ($userType === 'staff') {
    define('STAFF_VERIFY_GRACE', 20 * 60);
    $grantedAt = (int)($_SESSION['staff_add_item_verified_at'] ?? 0);
    $graceValid = !empty($_SESSION['staff_add_item_verified'])
                  && $grantedAt > 0
                  && (time() - $grantedAt) < STAFF_VERIFY_GRACE;
    if (!$graceValid) {
        unset($_SESSION['staff_add_item_verified'], $_SESSION['staff_add_item_verified_at']);
        header('Location: staff_inventory.php?message=' . urlencode('Admin verification required.') . '&type=error');
        exit;
    }
} elseif ($userType !== 'admin') {
    header('Location: inventory.php?message=' . urlencode('Access denied.') . '&type=error');
    exit;
}

$editId = max(0, (int)($_GET['id'] ?? 0));
$editProduct = null;
if ($editId > 0) {
    $editProduct = fetch_one($pdo, 'SELECT * FROM products WHERE id = ? AND is_archived = 0', [$editId]);
}
$isEditMode = !empty($editProduct);
$pageTitle  = $isEditMode ? 'Edit Item — ' . e($editProduct['name']) . ' | Betty Threads' : 'Add New Item | Betty Threads';
$categories = fetch_all($pdo, 'SELECT * FROM categories WHERE is_archived = 0 ORDER BY name ASC');

try {
    $ptCols = $pdo->query("SHOW COLUMNS FROM products LIKE 'product_type'");
    if ($ptCols->rowCount() === 0) {
        $pdo->exec("ALTER TABLE products ADD COLUMN product_type VARCHAR(100) NOT NULL DEFAULT ''");
    }
} catch (Throwable $e) {}

$invOptions  = get_inventory_options($pdo);
$invHome     = $userType === 'staff' ? 'staff_inventory.php' : 'inventory.php';

// Existing combos for JS duplicate detection
$existingCombos = fetch_all($pdo,
    "SELECT LOWER(name) AS name, LOWER(category) AS category, LOWER(color) AS color, LOWER(size) AS sz
     FROM products WHERE is_archived = 0"
);

render_head($pageTitle);
render_sidebar($invHome);
?>
<main class="content-shell">
    <?php render_topbar('Search products...', true); ?>
    <div class="p-6 xl:p-10 max-w-[1400px] mx-auto">
        <?php render_flash(); ?>

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6 pb-6 border-b border-slate-200/80">
            <div>
                <nav class="flex items-center gap-2 text-sm font-medium text-slate-400 mb-2">
                    <a href="<?= e($invHome) ?>" class="hover:text-primary transition flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base">inventory_2</span>Inventory
                    </a>
                    <span class="material-symbols-outlined text-base">chevron_right</span>
                    <?php if ($isEditMode): ?>
                        <a href="view_inventory_item.php?id=<?= $editId ?>" class="hover:text-primary transition"><?= e($editProduct['name']) ?></a>
                        <span class="material-symbols-outlined text-base">chevron_right</span>
                        <span class="text-slate-700 font-semibold">Edit</span>
                    <?php else: ?>
                        <span class="text-slate-700 font-semibold">Add New Item</span>
                    <?php endif; ?>
                </nav>
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-[#EC1760] flex items-center justify-center shadow-md shadow-[#EC1760]/20">
                        <span class="material-symbols-outlined text-white text-xl"><?= $isEditMode ? 'edit_note' : 'add_circle' ?></span>
                    </div>
                    <div>
                        <h1 class="font-headline text-2xl font-bold tracking-tight text-slate-900"><?= $isEditMode ? 'Edit Inventory Item' : 'Add to Inventory' ?></h1>
                        <p class="text-slate-500 text-xs font-medium"><?= $isEditMode ? 'Update details, price, stock caps, and image.' : 'Add a new product to inventory.' ?></p>
                    </div>
                </div>
            </div>
            <?php
            $fallbackReturn = $isEditMode ? 'view_inventory_item.php?id=' . $editId : ($userType === 'staff' ? 'staff_inventory.php' : 'inventory.php');
            $ref = $_SERVER['HTTP_REFERER'] ?? '';
            $cancelUrl = $fallbackReturn;
            if (!empty($_GET['return'])) {
                $cancelUrl = $_GET['return'];
            } elseif (!empty($ref) && !str_contains($ref, 'add_inventory_item.php') && !str_contains($ref, 'save_product.php')) {
                $parsed = parse_url($ref);
                if (!empty($parsed['path'])) {
                    $path = ltrim($parsed['path'], '/');
                    $pathParts = explode('/', $path);
                    $cancelUrl = end($pathParts);
                    if (!empty($parsed['query'])) $cancelUrl .= '?' . $parsed['query'];
                }
            }
            ?>
            <div class="flex items-center gap-3 self-start md:self-auto">
                <a href="<?= e($cancelUrl) ?>" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-semibold text-sm hover:bg-slate-100 transition flex items-center gap-2">
                    <span class="material-symbols-outlined text-lg">arrow_back</span>Back
                </a>
                <button type="submit" form="addItemForm" id="mainSubmitBtn"
                        class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-2 px-5 rounded-xl shadow-lg shadow-[#EC1760]/30 hover:scale-[1.02] active:scale-95 transition-transform text-sm flex items-center gap-2">
                    <span class="material-symbols-outlined text-lg">check_circle</span>
                    <?= $isEditMode ? 'Save Changes' : 'Publish Item' ?>
                </button>
            </div>
        </div>

        <?php if (!$isEditMode): ?>
        <!-- Mode Toggle -->
        <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-2xl w-fit mb-7 shadow-inner">
            <button type="button" id="modeSingleBtn" class="mode-btn active px-5 py-2 rounded-xl text-sm font-bold transition flex items-center gap-2">
                <span class="material-symbols-outlined text-base">add_box</span>Single Item
            </button>
            <button type="button" id="modeBulkBtn" class="mode-btn px-5 py-2 rounded-xl text-sm font-bold transition flex items-center gap-2">
                <span class="material-symbols-outlined text-base">dashboard_customize</span>Bulk Add Variations
            </button>
        </div>
        <?php endif; ?>

        <!-- ── SINGLE ITEM FORM ─────────────────────────────────────────── -->
        <?php $saveAction = $userType === 'staff' ? 'actions/staff_save_product.php' : 'actions/save_product.php'; ?>
        <form action="<?= $saveAction ?>" method="post" enctype="multipart/form-data" id="addItemForm">
            <input type="hidden" name="return_page" value="<?= e($cancelUrl) ?>">
            <input type="hidden" name="id" value="<?= e($editProduct['id'] ?? '') ?>">
            <input type="hidden" name="existing_image_url" id="ai_existing_image_url" value="<?= e($editProduct['image_url'] ?? '') ?>">

            <div id="newProductPanel">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <!-- LEFT -->
                    <div class="lg:col-span-7 xl:col-span-8 space-y-6">
                        <!-- Basic Info -->
                        <div class="panel p-6 sm:p-8 shadow-sm space-y-6">
                            <div class="flex items-center gap-2.5 pb-4 border-b border-slate-100">
                                <span class="material-symbols-outlined text-primary text-xl">description</span>
                                <h2 class="font-headline font-bold text-lg text-slate-900">Basic Information</h2>
                            </div>
                            <div>
                                <label class="form-label text-slate-700 font-bold" for="ai_name">Product Name <span class="text-red-500">*</span></label>
                                <input class="form-input text-base py-3" type="text" name="name" id="ai_name" required
                                       value="<?= e($editProduct['name'] ?? '') ?>"
                                       placeholder="e.g. Cotton Thread Roll, Heavy Duty Needle No.14..."
                                       autocomplete="off">
                            </div>
                            <div>
                                <label class="form-label text-slate-700 font-bold" for="ai_category">Category <span class="text-red-500">*</span></label>
                                <select class="form-select text-base py-3" name="category" id="ai_category">
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= e($cat['name']) ?>" <?= ($editProduct['category'] ?? '') === $cat['name'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Attributes -->
                        <div class="panel p-6 sm:p-8 shadow-sm space-y-6">
                            <div class="flex items-center gap-2.5 pb-4 border-b border-slate-100">
                                <span class="material-symbols-outlined text-primary text-xl">tune</span>
                                <h2 class="font-headline font-bold text-lg text-slate-900">Attributes &amp; Variations</h2>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div id="ai_color_group">
                                    <label id="ai_color_label" class="form-label text-slate-700 font-bold" for="ai_color">Color / Variation</label>
                                    <input class="form-input text-base py-3" name="color" id="ai_color"
                                           list="ai_color_list" value="<?= e($editProduct['color'] ?? '') ?>"
                                           placeholder="e.g. Crimson Red, Navy Blue, Standard..." autocomplete="off">
                                    <datalist id="ai_color_list">
                                        <?php if (!empty($invOptions['raw']['colors'])): ?>
                                            <?php foreach ($invOptions['raw']['colors'] as $opt): ?>
                                                <option value="<?= e($opt['option_value']) ?>" data-category="<?= e($opt['category_name'] ?? 'All Categories') ?>"></option>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <?php foreach ($invOptions['colors'] as $cv): ?><option value="<?= e($cv) ?>"></option><?php endforeach; ?>
                                        <?php endif; ?>
                                    </datalist>
                                </div>
                                <div id="ai_size_group">
                                    <label id="ai_size_label" class="form-label text-slate-700 font-bold" for="ai_size">Size / Length / Dimension</label>
                                    <input class="form-input text-base py-3" name="size" id="ai_size"
                                           list="ai_size_list" value="<?= e($editProduct['size'] ?? '') ?>"
                                           placeholder="e.g. 500 meters, Size 14, Small, 250ml..." autocomplete="off">
                                    <datalist id="ai_size_list">
                                        <?php if (!empty($invOptions['raw']['sizes'])): ?>
                                            <?php foreach ($invOptions['raw']['sizes'] as $opt): ?>
                                                <option value="<?= e($opt['option_value']) ?>" data-category="<?= e($opt['category_name'] ?? 'All Categories') ?>"></option>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <?php foreach ($invOptions['sizes'] as $sv): ?><option value="<?= e($sv) ?>"></option><?php endforeach; ?>
                                        <?php endif; ?>
                                    </datalist>
                                </div>
                            </div>
                        </div>

                        <!-- Pricing & Stock -->
                        <div class="panel p-6 sm:p-8 shadow-sm space-y-6">
                            <div class="flex items-center gap-2.5 pb-4 border-b border-slate-100">
                                <span class="material-symbols-outlined text-primary text-xl">payments</span>
                                <h2 class="font-headline font-bold text-lg text-slate-900">Pricing &amp; Stock Management</h2>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-6">
                                <div class="sm:col-span-1">
                                    <label class="form-label text-slate-700 font-bold" for="ai_price">Price (₱) <span class="text-red-500">*</span></label>
                                    <div class="relative">
                                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 font-bold select-none text-base">₱</span>
                                        <input class="form-input text-base py-3 pl-9 font-semibold text-slate-800" type="number" min="0" step="0.01" name="price" id="ai_price" required value="<?= e((string)($editProduct['price'] ?? '0.00')) ?>" placeholder="0.00">
                                    </div>
                                </div>
                                <div class="sm:col-span-1">
                                    <label class="form-label text-slate-700 font-bold" for="ai_cost_price">Cost (₱) <span class="text-red-500">*</span></label>
                                    <div class="relative">
                                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 font-bold select-none text-base">₱</span>
                                        <input class="form-input text-base py-3 pl-9 font-semibold text-slate-800" type="number" min="0" step="0.01" name="cost_price" id="ai_cost_price" required value="<?= e((string)($editProduct['cost_price'] ?? '0.00')) ?>" placeholder="0.00">
                                    </div>
                                </div>
                                <div class="sm:col-span-1">
                                    <label class="form-label text-slate-700 font-bold" for="ai_stock">Initial Stock <span class="text-red-500">*</span></label>
                                    <input class="form-input text-base py-3 font-semibold text-slate-800" type="number" min="0" max="1000" name="stock_quantity" id="ai_stock" required value="<?= (int)($editProduct['stock_quantity'] ?? 0) ?>" oninput="enforceNewProductStockCap(this);">
                                </div>
                                <div class="sm:col-span-1">
                                    <label class="form-label text-slate-700 font-bold" for="ai_max_stock">Max Stock Cap <span class="text-red-500">*</span></label>
                                    <input class="form-input text-base py-3 font-semibold text-slate-800 bg-slate-100 cursor-not-allowed" type="number" min="1" name="max_stock" id="ai_max_stock" required value="100" readonly>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT -->
                    <div class="lg:col-span-5 xl:col-span-4 space-y-6 lg:sticky lg:top-6">
                        <!-- Image Upload -->
                        <div class="panel p-6 shadow-sm space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-primary text-xl">image</span>
                                    <h2 class="font-headline font-bold text-base text-slate-900">Product Media</h2>
                                </div>
                                <span class="text-xs text-slate-400 font-medium">Optional</span>
                            </div>
                            <div class="relative">
                                <label for="ai_product_image" class="flex flex-col items-center justify-center w-full h-48 border-2 border-dashed border-slate-300 rounded-2xl cursor-pointer hover:border-primary hover:bg-primary/5 transition group bg-slate-50/50">
                                    <div class="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center text-primary group-hover:scale-110 transition-transform mb-3">
                                        <span class="material-symbols-outlined text-2xl">cloud_upload</span>
                                    </div>
                                    <span class="text-sm font-bold text-slate-700 group-hover:text-primary transition">Click to upload product image</span>
                                    <span class="text-xs text-slate-400 mt-1">Supports JPG, PNG, WEBP (Max 5MB)</span>
                                </label>
                                <input type="file" name="product_image" id="ai_product_image" accept="image/*" class="hidden">
                            </div>
                            <?php $existingImg = !empty($editProduct['image_url']) ? product_image($editProduct['image_url']) : ''; ?>
                            <div id="ai_image_preview_wrap" class="<?= empty($existingImg) ? 'hidden' : '' ?> relative group mt-3 rounded-2xl overflow-hidden border border-slate-200 shadow-sm bg-slate-100">
                                <img id="ai_image_preview" src="<?= e($existingImg) ?>" alt="Preview" class="w-full h-48 object-cover">
                                <div class="absolute inset-0 bg-slate-900/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                    <button type="button" id="ai_remove_image" class="px-4 py-2 bg-red-600 text-white font-semibold text-xs rounded-xl shadow hover:bg-red-700 transition flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-base">delete</span> Remove Image
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Live Preview -->
                        <div class="panel p-6 shadow-sm space-y-4 bg-gradient-to-br from-white to-slate-50/80 border border-slate-200/80">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-200/60">
                                <span class="text-xs font-bold uppercase tracking-wider text-primary flex items-center gap-1">
                                    <span class="material-symbols-outlined text-sm">visibility</span> Live Preview
                                </span>
                                <span class="text-xs bg-slate-200 text-slate-600 px-2.5 py-0.5 rounded-full font-semibold">Catalog View</span>
                            </div>
                            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm space-y-3">
                                <div class="w-full h-36 rounded-xl bg-slate-100 border border-slate-200/60 overflow-hidden flex items-center justify-center relative">
                                    <img id="card_preview_img" src="<?= e($existingImg) ?>" alt="Card Preview" class="w-full h-full object-cover <?= empty($existingImg) ? 'hidden' : '' ?>">
                                    <div id="card_preview_placeholder" class="flex flex-col items-center justify-center text-slate-300 <?= !empty($existingImg) ? 'hidden' : '' ?>">
                                        <span class="material-symbols-outlined text-4xl">inventory_2</span>
                                        <span class="text-xs mt-1 font-medium">No Image</span>
                                    </div>
                                    <span id="card_preview_category" class="absolute top-2 left-2 bg-slate-900/80 backdrop-blur-sm text-white text-[10px] uppercase font-bold tracking-wider px-2 py-0.5 rounded-md">
                                        <?= e($editProduct['category'] ?? 'Category') ?>
                                    </span>
                                </div>
                                <div class="space-y-1">
                                    <h3 id="card_preview_title" class="font-headline font-bold text-slate-900 text-base line-clamp-1"><?= e($editProduct['name'] ?? 'Untitled Product') ?></h3>
                                    <p id="card_preview_variant" class="text-xs text-slate-500 font-medium flex items-center gap-2">
                                        <span id="card_preview_color">Color: <?= e($editProduct['color'] ?? '-') ?></span>
                                        <span>•</span>
                                        <span id="card_preview_size">Size: <?= e($editProduct['size'] ?? '-') ?></span>
                                    </p>
                                </div>
                                <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                                    <div>
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Price</span>
                                        <span id="card_preview_price" class="font-bold text-slate-900 text-lg">₱<?= number_format((float)($editProduct['price'] ?? 0), 2) ?></span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Stock</span>
                                        <span id="card_preview_stock_pill" class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                                            <?= (int)($editProduct['stock_quantity'] ?? 0) ?> units
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Panel -->
                        <div class="panel p-5 shadow-sm space-y-3" id="singlePublishPanel">
                            <button type="submit" form="addItemForm" class="w-full bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-3.5 px-6 rounded-xl shadow-lg shadow-[#EC1760]/30 hover:scale-[1.01] active:scale-95 transition-transform flex items-center justify-center gap-2 text-base">
                                <span class="material-symbols-outlined text-xl"><?= $isEditMode ? 'save' : 'add_circle' ?></span>
                                <?= $isEditMode ? 'Save Changes' : 'Add Item to Inventory' ?>
                            </button>
                            <a href="<?= $isEditMode ? 'view_inventory_item.php?id=' . $editId : 'inventory.php' ?>"
                               class="w-full py-2.5 px-6 rounded-xl border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50 transition flex items-center justify-center gap-2 text-sm">
                                Cancel &amp; Return
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <?php if (!$isEditMode): ?>
        <!-- ── BULK ADD VARIATIONS PANEL ────────────────────────────────── -->
        <div id="bulkPanel" class="hidden">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- LEFT: Builder -->
                <div class="lg:col-span-8 space-y-6">

                    <!-- Step 1: Base Info -->
                    <div class="panel p-6 sm:p-8 shadow-sm space-y-6">
                        <div class="flex items-center gap-2.5 pb-4 border-b border-slate-100">
                            <span class="material-symbols-outlined text-primary text-xl">description</span>
                            <h2 class="font-headline font-bold text-lg text-slate-900">Step 1 — Base Product Info</h2>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div class="sm:col-span-2">
                                <label class="form-label text-slate-700 font-bold" for="bk_name">Product Name <span class="text-red-500">*</span></label>
                                <input class="form-input text-base py-3" type="text" id="bk_name" placeholder="e.g. Cotton Thread Roll..." autocomplete="off">
                            </div>
                            <div>
                                <label class="form-label text-slate-700 font-bold" for="bk_category">Category <span class="text-red-500">*</span></label>
                                <select class="form-select text-base py-3" id="bk_category">
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= e($cat['name']) ?>"><?= e($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="form-label text-slate-700 font-bold" for="bk_details">Description / Details</label>
                                <input class="form-input text-base py-3" type="text" id="bk_details" placeholder="Optional notes...">
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Colors & Sizes -->
                    <div class="panel p-6 sm:p-8 shadow-sm space-y-6">
                        <div class="flex items-center gap-2.5 pb-4 border-b border-slate-100">
                            <span class="material-symbols-outlined text-primary text-xl">palette</span>
                            <h2 class="font-headline font-bold text-lg text-slate-900">Step 2 — Add Colors &amp; Sizes</h2>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <!-- Colors -->
                            <div id="bk_color_section">
                                <label class="form-label text-slate-700 font-bold mb-2 block" id="bk_color_heading">Colors / Variations</label>
                                <div class="flex gap-2">
                                    <input class="form-input text-sm py-2.5 flex-1" type="text" id="bk_color_input" list="bk_color_datalist" placeholder="Type and press Add..." autocomplete="off">
                                    <datalist id="bk_color_datalist">
                                        <?php foreach ($invOptions['raw']['colors'] ?? [] as $opt): ?>
                                            <option value="<?= e($opt['option_value']) ?>"></option>
                                        <?php endforeach; ?>
                                    </datalist>
                                    <button type="button" id="bk_add_color_btn" class="px-4 py-2.5 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold rounded-xl text-sm transition shadow-sm hover:scale-[1.02] active:scale-95 flex items-center gap-1">
                                        <span class="material-symbols-outlined text-base">add</span>Add
                                    </button>
                                </div>
                                <div id="bk_color_tags" class="flex flex-wrap gap-2 mt-3 min-h-[36px]"></div>
                            </div>
                            <!-- Sizes -->
                            <div id="bk_size_section">
                                <label class="form-label text-slate-700 font-bold mb-2 block" id="bk_size_heading">Sizes / Lengths</label>
                                <div class="flex gap-2">
                                    <input class="form-input text-sm py-2.5 flex-1" type="text" id="bk_size_input" list="bk_size_datalist" placeholder="Type and press Add..." autocomplete="off">
                                    <datalist id="bk_size_datalist">
                                        <?php foreach ($invOptions['raw']['sizes'] ?? [] as $opt): ?>
                                            <option value="<?= e($opt['option_value']) ?>"></option>
                                        <?php endforeach; ?>
                                    </datalist>
                                    <button type="button" id="bk_add_size_btn" class="px-4 py-2.5 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold rounded-xl text-sm transition shadow-sm hover:scale-[1.02] active:scale-95 flex items-center gap-1">
                                        <span class="material-symbols-outlined text-base">add</span>Add
                                    </button>
                                </div>
                                <div id="bk_size_tags" class="flex flex-wrap gap-2 mt-3 min-h-[36px]"></div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between pt-2">
                            <span class="text-xs text-slate-500 font-medium" id="bk_combo_count">0 combinations will be generated</span>
                            <button type="button" id="bk_generate_btn" disabled
                                    class="flex items-center gap-2 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-5 py-2.5 rounded-xl text-sm transition shadow-md shadow-[#EC1760]/20 hover:scale-[1.02] active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed">
                                <span class="material-symbols-outlined text-base">auto_awesome</span>Generate Combinations
                            </button>
                        </div>
                    </div>

                    <!-- Step 3: Table -->
                    <div id="bk_table_section" class="hidden panel p-6 sm:p-8 shadow-sm space-y-4">
                        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-primary text-xl">table_chart</span>
                                <h2 class="font-headline font-bold text-lg text-slate-900">Step 3 — Review &amp; Edit Variations</h2>
                            </div>
                            <span id="bk_table_count" class="text-xs bg-primary/10 text-primary font-bold px-3 py-1 rounded-full">0 rows</span>
                        </div>
                        <div class="flex flex-wrap gap-3 text-xs font-semibold">
                            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-400 inline-block"></span>New variant</span>
                            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-rose-400 inline-block"></span>Already exists — will be skipped</span>
                        </div>
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full text-sm" id="bk_variations_table">
                                <thead class="bg-slate-50 text-slate-600 text-xs uppercase font-bold border-b border-slate-200">
                                    <tr>
                                        <th class="px-3 py-3 text-left w-8">#</th>
                                        <th class="px-3 py-3 text-left" id="bk_th_color">Color</th>
                                        <th class="px-3 py-3 text-left" id="bk_th_size">Size</th>
                                        <th class="px-3 py-3 text-left">Price (₱)</th>
                                        <th class="px-3 py-3 text-left">Cost (₱)</th>
                                        <th class="px-3 py-3 text-left" id="bk_th_stock">Init. Stock</th>
                                        <th class="px-3 py-3 text-center">Status</th>
                                        <th class="px-3 py-3 text-center">Del</th>
                                    </tr>
                                </thead>
                                <tbody id="bk_variations_tbody" class="divide-y divide-slate-100"></tbody>
                            </table>
                        </div>
                        <div class="flex items-center justify-between pt-2">
                            <button type="button" id="bk_regenerate_btn" class="border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white font-bold px-5 py-2.5 rounded-xl text-sm transition flex items-center gap-1.5 shadow-sm">
                                <span class="material-symbols-outlined text-base">refresh</span>Re-generate
                            </button>
                            <button type="button" id="bk_save_all_btn" class="flex items-center gap-2 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-6 py-3 rounded-xl text-base transition shadow-lg shadow-[#EC1760]/30 hover:scale-[1.02] active:scale-95">
                                <span class="material-symbols-outlined text-xl">save</span>Save All Variations
                            </button>
                        </div>
                    </div>

                    <!-- Save Result -->
                    <div id="bk_save_result" class="hidden panel p-6 shadow-sm"></div>
                </div>

                <!-- RIGHT: Image + Info -->
                <div class="lg:col-span-4 space-y-6 lg:sticky lg:top-6">
                    <div class="panel p-6 shadow-sm space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-primary text-xl">image</span>
                                <h2 class="font-headline font-bold text-base text-slate-900">Product Media</h2>
                            </div>
                            <span class="text-xs text-slate-400 font-medium">Shared image</span>
                        </div>
                        <div class="relative">
                            <label for="bk_product_image" class="flex flex-col items-center justify-center w-full h-40 border-2 border-dashed border-slate-300 rounded-2xl cursor-pointer hover:border-primary hover:bg-primary/5 transition group bg-slate-50/50">
                                <div class="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center text-primary group-hover:scale-110 transition-transform mb-2">
                                    <span class="material-symbols-outlined text-xl">cloud_upload</span>
                                </div>
                                <span class="text-sm font-bold text-slate-700 group-hover:text-primary transition text-center px-2">Click to upload image</span>
                                <span class="text-xs text-slate-400 mt-1">JPG, PNG, WEBP · Max 5MB</span>
                            </label>
                            <input type="file" id="bk_product_image" accept="image/*" class="hidden">
                        </div>
                        <div id="bk_image_preview_wrap" class="hidden relative group mt-2 rounded-2xl overflow-hidden border border-slate-200 shadow-sm bg-slate-100">
                            <img id="bk_image_preview" src="" alt="Bulk Preview" class="w-full h-40 object-cover">
                            <div class="absolute inset-0 bg-slate-900/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                <button type="button" id="bk_remove_image" class="px-4 py-2 bg-red-600 text-white font-semibold text-xs rounded-xl shadow hover:bg-red-700 transition flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-base">delete</span>Remove
                                </button>
                            </div>
                        </div>
                        <p class="text-xs text-slate-400 text-center">Applied to all generated variations.</p>
                    </div>

                    <div class="panel p-5 shadow-sm space-y-3 bg-gradient-to-br from-primary/5 to-white border border-primary/20">
                        <div class="flex items-center gap-2 text-primary font-bold text-sm">
                            <span class="material-symbols-outlined text-base">info</span>How Bulk Add Works
                        </div>
                        <ul class="space-y-1.5 text-xs text-slate-600 font-medium">
                            <li class="flex items-start gap-1.5"><span class="material-symbols-outlined text-emerald-500 text-sm mt-0.5">check_circle</span>Enter name &amp; category once</li>
                            <li class="flex items-start gap-1.5"><span class="material-symbols-outlined text-emerald-500 text-sm mt-0.5">check_circle</span>Add multiple colors &amp; sizes</li>
                            <li class="flex items-start gap-1.5"><span class="material-symbols-outlined text-emerald-500 text-sm mt-0.5">check_circle</span>All combinations auto-generated</li>
                            <li class="flex items-start gap-1.5"><span class="material-symbols-outlined text-emerald-500 text-sm mt-0.5">check_circle</span>Edit price/stock per row</li>
                            <li class="flex items-start gap-1.5"><span class="material-symbols-outlined text-rose-400 text-sm mt-0.5">block</span>Existing duplicates auto-skipped</li>
                         
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<style>
.mode-btn { color:#64748b; background:transparent; border:none; cursor:pointer; transition:all .2s; }
.mode-btn.active { background:white; color:#EC1760; box-shadow:0 2px 8px rgba(0,0,0,.12); }
.bk-tag {
    display:inline-flex; align-items:center; gap:4px;
    padding:4px 10px 4px 12px; background:#fdf0f5; color:#EC1760;
    border:1.5px solid rgba(236,23,96,.15); border-radius:999px;
    font-size:12px; font-weight:700; animation:tagPop .18s ease;
}
@keyframes tagPop { from{transform:scale(.7);opacity:0} to{transform:scale(1);opacity:1} }
.bk-tag button { background:none; border:none; cursor:pointer; color:#EC1760; padding:0; line-height:1; font-size:16px; display:flex; align-items:center; }
.bk-tag button:hover { color:#9f0f42; }
.bk-row-ok  { background:#f0fdf4; }
.bk-row-dup { background:#fff1f2; opacity:.75; }
.bk-row-dup input { pointer-events:none; opacity:.55; }
.bk-input-cell { padding:2px 4px; }
.bk-input-cell input { width:90px; padding:4px 8px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; font-weight:600; color:#1e293b; background:white; outline:none; transition:border-color .15s; }
.bk-input-cell input:focus { border-color:#EC1760; }
</style>

<script>
const isEditMode  = <?= $isEditMode ? 'true' : 'false' ?>;
const BK_ENDPOINT = 'actions/save_product_bulk.php';
const BK_RETURN   = '<?= e($cancelUrl) ?>';

// Existing inventory combos for client-side duplicate check
const EXISTING_COMBOS = <?= json_encode(array_map(fn($r) => [
    'name'     => strtolower(trim((string)($r['name']     ?? ''))),
    'category' => strtolower(trim((string)($r['category'] ?? ''))),
    'color'    => strtolower(trim((string)($r['color']    ?? ''))),
    'size'     => strtolower(trim((string)($r['sz']       ?? ''))),
], $existingCombos)) ?>;

// ── Mode Toggle ───────────────────────────────────────────────────────────────
const modeSingleBtn  = document.getElementById('modeSingleBtn');
const modeBulkBtn    = document.getElementById('modeBulkBtn');
const singlePanel    = document.getElementById('newProductPanel');
const singlePubPanel = document.getElementById('singlePublishPanel');
const bulkPanel      = document.getElementById('bulkPanel');
const mainSubmitBtn  = document.getElementById('mainSubmitBtn');

function switchMode(mode) {
    const isBulk = (mode === 'bulk');
    modeSingleBtn?.classList.toggle('active', !isBulk);
    modeBulkBtn?.classList.toggle('active', isBulk);
    singlePanel?.classList.toggle('hidden', isBulk);
    singlePubPanel?.classList.toggle('hidden', isBulk);
    bulkPanel?.classList.toggle('hidden', !isBulk);
    if (mainSubmitBtn) mainSubmitBtn.style.display = isBulk ? 'none' : '';
}
modeSingleBtn?.addEventListener('click', () => switchMode('single'));
modeBulkBtn?.addEventListener('click',   () => switchMode('bulk'));

// ── Single: Image preview ─────────────────────────────────────────────────────
const aiImageInput  = document.getElementById('ai_product_image');
const aiPreviewWrap = document.getElementById('ai_image_preview_wrap');
const aiPreview     = document.getElementById('ai_image_preview');
const aiRemoveImg   = document.getElementById('ai_remove_image');
const cardImg       = document.getElementById('card_preview_img');
const cardPH        = document.getElementById('card_preview_placeholder');

aiImageInput?.addEventListener('change', function () {
    const file = this.files[0]; if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
        aiPreview.src = e.target.result; aiPreviewWrap.classList.remove('hidden');
        cardImg.src = e.target.result; cardImg.classList.remove('hidden'); cardPH.classList.add('hidden');
    };
    reader.readAsDataURL(file);
});
aiRemoveImg?.addEventListener('click', () => {
    aiImageInput.value = ''; aiPreview.src = ''; aiPreviewWrap.classList.add('hidden');
    cardImg.src = ''; cardImg.classList.add('hidden'); cardPH.classList.remove('hidden');
});

// ── Single: Live text previews ────────────────────────────────────────────────
const inputName     = document.getElementById('ai_name');
const inputCategory = document.getElementById('ai_category');
const inputColor    = document.getElementById('ai_color');
const inputSize     = document.getElementById('ai_size');
const inputPrice    = document.getElementById('ai_price');
const inputStock    = document.getElementById('ai_stock');
const cardTitle     = document.getElementById('card_preview_title');
const cardCategory  = document.getElementById('card_preview_category');
const cardColor     = document.getElementById('card_preview_color');
const cardSize      = document.getElementById('card_preview_size');
const cardPrice     = document.getElementById('card_preview_price');
const cardStockPill = document.getElementById('card_preview_stock_pill');

inputName?.addEventListener('input', () => { cardTitle.textContent = inputName.value.trim() || 'Untitled Product'; });
inputCategory?.addEventListener('change', function() {
    cardCategory.textContent = this.value || 'Category';
    updateColorLabel(this.value);
    const stockEl = document.getElementById('ai_stock');
    if (stockEl) { const cap = getStockCap(this.value); stockEl.max = cap; if (parseInt(stockEl.value,10) > cap) stockEl.value = cap; }
    filterDatalistsByCategory(this.value);
});
inputColor?.addEventListener('input', function() {
    const isAcc = (inputCategory?.value||'').toLowerCase()==='accessories';
    cardColor.textContent = (isAcc?'Var: ':'Color: ') + (this.value.trim()||'-');
});
inputSize?.addEventListener('input',  () => { cardSize.textContent  = 'Size: '  + (inputSize.value.trim()||'-'); });
inputPrice?.addEventListener('input', () => {
    const n = parseFloat(inputPrice.value)||0;
    cardPrice.textContent = '₱' + n.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
});
inputStock?.addEventListener('input', () => {
    const q = parseInt(inputStock.value,10)||0;
    cardStockPill.textContent = q + ' units';
    cardStockPill.className = 'inline-block px-2.5 py-0.5 rounded-full text-xs font-bold ' +
        (q<=0?'bg-rose-100 text-rose-800':q<10?'bg-amber-100 text-amber-800':'bg-emerald-100 text-emerald-800');
});

function getStockCap(cat) { const c=(cat||'').toLowerCase().trim(); return(c==='accessories'||c==='supplies')?100:1000; }
function enforceNewProductStockCap(el) { const cap=getStockCap(document.getElementById('ai_category')?.value||''); el.max=cap; if(parseInt(el.value,10)>cap)el.value=cap; }

function applyCategoryAttributeRules(cat) {
    const c = (cat || '').toLowerCase().trim();
    const colorGroup = document.getElementById('ai_color_group');
    const colorLabel = document.getElementById('ai_color_label');
    const colorInput = document.getElementById('ai_color');
    const sizeGroup  = document.getElementById('ai_size_group');
    const sizeLabel  = document.getElementById('ai_size_label');
    const sizeInput  = document.getElementById('ai_size');

    if (sizeLabel) sizeLabel.textContent = 'Size / Length / Dimension';
    if (sizeGroup) sizeGroup.style.display = '';

    if (c === 'threads') {
        // Threads: Color / Variation and Size / Length / Dimension
        if (colorGroup) colorGroup.style.display = '';
        if (colorLabel) colorLabel.textContent = 'Color / Variation';
        if (colorInput) colorInput.placeholder = 'e.g. Crimson Red, Navy Blue, White...';
    } else if (c === 'accessories') {
        // Accessories: Variation and Size / Length / Dimension (Color in Variation only when applicable)
        if (colorGroup) colorGroup.style.display = '';
        if (colorLabel) colorLabel.textContent = 'Variation';
        if (colorInput) colorInput.placeholder = 'e.g. Silver, Gold, Plastic, Metal...';
    } else if (c === 'supplies') {
        // Supplies: Size / Length / Dimension only
        if (colorGroup) colorGroup.style.display = 'none';
        if (colorInput && !isEditMode) colorInput.value = '';
    } else {
        // Default / Other categories
        if (colorGroup) colorGroup.style.display = '';
        if (colorLabel) colorLabel.textContent = 'Color / Variation';
    }

    // Update live preview card variant text
    updateCardVariantPreview();
}

function updateCardVariantPreview() {
    const cat = (inputCategory?.value || '').toLowerCase().trim();
    const colorVal = inputColor?.value.trim() || '';
    const sizeVal  = inputSize?.value.trim() || '';

    if (cat === 'supplies') {
        if (cardColor) cardColor.textContent = '';
        if (cardSize)  cardSize.textContent  = 'Size: ' + (sizeVal || '-');
        const bullet = document.querySelector('#card_preview_variant span:nth-child(2)');
        if (bullet) bullet.style.display = 'none';
    } else if (cat === 'accessories') {
        if (cardColor) cardColor.textContent = 'Var: ' + (colorVal || '-');
        if (cardSize)  cardSize.textContent  = 'Size: ' + (sizeVal || '-');
        const bullet = document.querySelector('#card_preview_variant span:nth-child(2)');
        if (bullet) bullet.style.display = '';
    } else {
        if (cardColor) cardColor.textContent = 'Color: ' + (colorVal || '-');
        if (cardSize)  cardSize.textContent  = 'Size: ' + (sizeVal || '-');
        const bullet = document.querySelector('#card_preview_variant span:nth-child(2)');
        if (bullet) bullet.style.display = '';
    }
}

inputColor?.addEventListener('input', updateCardVariantPreview);
inputSize?.addEventListener('input', updateCardVariantPreview);

const masterDatalists = {
    color: Array.from(document.getElementById('ai_color_list')?.options||[]).map(o=>({value:o.value,category:o.getAttribute('data-category')||'All Categories'})),
    size:  Array.from(document.getElementById('ai_size_list')?.options||[]).map(o=>({value:o.value,category:o.getAttribute('data-category')||'All Categories'}))
};
function filterDatalistsByCategory(sel) {
    const map = {'ai_color_list':masterDatalists.color,'ai_size_list':masterDatalists.size};
    for(const[id,opts] of Object.entries(map)){
        const dl=document.getElementById(id); if(!dl) continue;
        dl.innerHTML='';
        opts.forEach(o=>{ if(o.category==='All Categories'||o.category===''||o.category===sel||!sel){const el=document.createElement('option');el.value=o.value;dl.appendChild(el);} });
    }
}
if(inputCategory){ 
    cardCategory.textContent = inputCategory.value || 'Category'; 
    applyCategoryAttributeRules(inputCategory.value); 
    filterDatalistsByCategory(inputCategory.value); 
}
inputCategory?.addEventListener('change', function() {
    cardCategory.textContent = this.value || 'Category';
    applyCategoryAttributeRules(this.value);
    const stockEl = document.getElementById('ai_stock');
    if (stockEl) { const cap = getStockCap(this.value); stockEl.max = cap; if (parseInt(stockEl.value,10) > cap) stockEl.value = cap; }
    filterDatalistsByCategory(this.value);
});

// ════════════════════════════════════════════════════════════════════════════
// BULK MODE
// ════════════════════════════════════════════════════════════════════════════
const bkColors = new Set();
const bkSizes  = new Set();

const bkCategory     = document.getElementById('bk_category');
const bkCatBadge     = document.getElementById('bk_category_badge');
const bkColorSection = document.getElementById('bk_color_section');
const bkSizeSection  = document.getElementById('bk_size_section');
const bkColorHeading = document.getElementById('bk_color_heading');
const bkSizeHeading  = document.getElementById('bk_size_heading');
const bkThColor      = document.getElementById('bk_th_color');
const bkThSize       = document.getElementById('bk_th_size');
const bkThStock      = document.getElementById('bk_th_stock');

function bkUpdateCategoryUI(cat) {
    const c = (cat||'').toLowerCase().trim();
    const isSupplies = c === 'supplies';
    const isAcc      = c === 'accessories';
    const unit  = c === 'threads' ? 'KG' : 'PCS';
    const cap   = getStockCap(cat);

    if(bkCatBadge) bkCatBadge.textContent = cat + ' · ' + unit;

    // Size / Length / Dimension heading is standard across all categories
    if(bkSizeHeading) bkSizeHeading.textContent = 'Size / Length / Dimension';
    if(bkSizeSection) bkSizeSection.style.display = '';
    if(bkThSize) bkThSize.style.display = '';

    if (isSupplies) {
        // Supplies: Size / Length / Dimension only
        if(bkColorSection) bkColorSection.style.display = 'none';
        if(bkThColor) bkThColor.style.display = 'none';
        bkColors.clear();
        bkRenderColorTags();
    } else if (isAcc) {
        // Accessories: Variation and Size / Length / Dimension
        if(bkColorSection) bkColorSection.style.display = '';
        if(bkColorHeading) bkColorHeading.textContent = 'Variation';
        if(bkThColor) { bkThColor.style.display = ''; bkThColor.textContent = 'Variation'; }
    } else {
        // Threads & others: Color / Variation and Size / Length / Dimension
        if(bkColorSection) bkColorSection.style.display = '';
        if(bkColorHeading) bkColorHeading.textContent = 'Color / Variation';
        if(bkThColor) { bkThColor.style.display = ''; bkThColor.textContent = 'Color'; }
    }

    if(bkThStock) bkThStock.textContent = 'Init. Stock (max ' + cap + ')';
    bkUpdateComboCount();
}
bkCategory?.addEventListener('change', function() {
    bkColors.clear(); bkSizes.clear(); bkRenderColorTags(); bkRenderSizeTags();
    bkUpdateCategoryUI(this.value); bkHideTable();
});
if(bkCategory) bkUpdateCategoryUI(bkCategory.value);

function escHtml(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

function bkRenderColorTags() {
    const w=document.getElementById('bk_color_tags'); if(!w) return; w.innerHTML='';
    bkColors.forEach(c=>{ const t=document.createElement('span'); t.className='bk-tag';
        t.innerHTML=`${escHtml(c)} <button type="button" onclick="bkRemoveTag('color','${escHtml(c).replace(/'/g,"\\'")}')"><span class="material-symbols-outlined" style="font-size:15px">close</span></button>`;
        w.appendChild(t); });
    bkUpdateComboCount();
}
function bkRenderSizeTags() {
    const w=document.getElementById('bk_size_tags'); if(!w) return; w.innerHTML='';
    bkSizes.forEach(s=>{ const t=document.createElement('span'); t.className='bk-tag';
        t.innerHTML=`${escHtml(s)} <button type="button" onclick="bkRemoveTag('size','${escHtml(s).replace(/'/g,"\\'")}')"><span class="material-symbols-outlined" style="font-size:15px">close</span></button>`;
        w.appendChild(t); });
    bkUpdateComboCount();
}
function bkRemoveTag(type, val) {
    if(type==='color'){bkColors.delete(val);bkRenderColorTags();}else{bkSizes.delete(val);bkRenderSizeTags();}
    bkHideTable();
}

document.getElementById('bk_add_color_btn')?.addEventListener('click', () => {
    const inp=document.getElementById('bk_color_input'); if(!inp) return;
    const v=inp.value.trim(); if(!v) return;
    if([...bkColors].some(c=>c.toLowerCase()===v.toLowerCase())){inp.value='';inp.focus();return;}
    bkColors.add(v); bkRenderColorTags(); inp.value=''; inp.focus(); bkHideTable();
});
document.getElementById('bk_add_size_btn')?.addEventListener('click', () => {
    const inp=document.getElementById('bk_size_input'); if(!inp) return;
    const v=inp.value.trim(); if(!v) return;
    if([...bkSizes].some(s=>s.toLowerCase()===v.toLowerCase())){inp.value='';inp.focus();return;}
    bkSizes.add(v); bkRenderSizeTags(); inp.value=''; inp.focus(); bkHideTable();
});
document.getElementById('bk_color_input')?.addEventListener('keydown', e=>{ if(e.key==='Enter'){e.preventDefault();document.getElementById('bk_add_color_btn')?.click();} });
document.getElementById('bk_size_input')?.addEventListener('keydown',  e=>{ if(e.key==='Enter'){e.preventDefault();document.getElementById('bk_add_size_btn')?.click();} });

function bkUpdateComboCount() {
    const cat   = bkCategory?.value||'';
    const c     = cat.toLowerCase().trim();
    let total   = 0;
    if (c === 'supplies') {
        total = bkSizes.size;
    } else {
        total = bkColors.size * (bkSizes.size || 1);
    }
    const el    = document.getElementById('bk_combo_count');
    if(el) el.textContent = total + ' combination' + (total===1?'':'s') + ' will be generated';
    const btn   = document.getElementById('bk_generate_btn');
    if(btn) btn.disabled = total===0;
}
function bkHideTable() {
    document.getElementById('bk_table_section')?.classList.add('hidden');
    document.getElementById('bk_save_result')?.classList.add('hidden');
}

// Generate
document.getElementById('bk_generate_btn')?.addEventListener('click', bkGenerate);
document.getElementById('bk_regenerate_btn')?.addEventListener('click', bkGenerate);

function bkGenerate() {
    const name = document.getElementById('bk_name')?.value.trim();
    const cat  = bkCategory?.value||'';
    const c    = cat.toLowerCase().trim();
    if(!name){alert('Please enter the product name first.');document.getElementById('bk_name')?.focus();return;}

    const isSupplies = c === 'supplies';
    const isAcc      = c === 'accessories';

    if (isSupplies) {
        if(bkSizes.size===0){alert('Please add at least one Size / Length / Dimension.');return;}
    } else {
        if(bkColors.size===0){alert(isAcc ? 'Please add at least one Variation.' : 'Please add at least one Color / Variation.');return;}
    }

    const stockCap = getStockCap(cat);
    const colorArr = isSupplies ? ['N/A'] : [...bkColors];
    const sizeArr  = [...bkSizes].length > 0 ? [...bkSizes] : ['N/A'];

    const tbody = document.getElementById('bk_variations_tbody'); if(!tbody) return;
    tbody.innerHTML='';

    let rowIdx=0;
    colorArr.forEach(color=>{
        sizeArr.forEach(size=>{
            const isDup=bkIsDuplicate(name,cat,color,size);
            tbody.appendChild(bkBuildRow({idx:rowIdx++,color,size,isDup,stockCap,isSupplies,isAcc}));
        });
    });

    const cnt=document.getElementById('bk_table_count');
    if(cnt) cnt.textContent=rowIdx+' row'+(rowIdx===1?'':'s');
    if(bkThColor) bkThColor.style.display = isSupplies ? 'none' : '';
    if(bkThSize)  bkThSize.style.display  = '';

    document.getElementById('bk_table_section')?.classList.remove('hidden');
    document.getElementById('bk_save_result')?.classList.add('hidden');
    document.getElementById('bk_table_section')?.scrollIntoView({behavior:'smooth',block:'start'});
}

function bkIsDuplicate(name, cat, color, size) {
    const n=name.toLowerCase().trim(), c=cat.toLowerCase().trim(),
          clr=color.toLowerCase().trim(), sz=size.toLowerCase().trim();
    return EXISTING_COMBOS.some(ex=>ex.name===n&&ex.category===c&&ex.color===clr&&ex.size===sz);
}

function bkBuildRow({idx, color, size, isDup, stockCap, isSupplies, isAcc}) {
    const tr=document.createElement('tr');
    tr.className=isDup?'bk-row-dup':'bk-row-ok';
    tr.dataset.idx=idx;
    tr.dataset.color=color;
    tr.dataset.size=size;
    tr.innerHTML=`
        <td class="px-3 py-2 text-slate-400 text-xs font-bold">${idx+1}</td>
        <td class="px-3 py-2 font-semibold text-slate-800 text-sm"${isSupplies?' style="display:none"':''}>${escHtml(color)}</td>
        <td class="px-3 py-2 text-slate-600 text-sm">${escHtml(size)}</td>
        <td class="bk-input-cell px-2 py-1.5">
            <input type="number" min="0" step="0.01" value="0.00" class="bk-price"${isDup?' disabled':''} placeholder="0.00">
        </td>
        <td class="bk-input-cell px-2 py-1.5">
            <input type="number" min="0" step="0.01" value="0.00" class="bk-cost"${isDup?' disabled':''} placeholder="0.00">
        </td>
        <td class="bk-input-cell px-2 py-1.5">
            <input type="number" min="0" max="${stockCap}" value="0" class="bk-stock"${isDup?' disabled':''}
                   oninput="if(parseInt(this.value)>${stockCap})this.value=${stockCap};if(parseInt(this.value)<0)this.value=0;">
        </td>
        <td class="px-3 py-2 text-center">
            ${isDup
                ?'<span class="inline-flex items-center gap-1 text-xs font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-full"><span class="material-symbols-outlined text-sm">block</span>Duplicate</span>'
                :'<span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full"><span class="material-symbols-outlined text-sm">check_circle</span>New</span>'
            }
        </td>
        <td class="px-3 py-2 text-center">
            ${isDup?'':`<button type="button" onclick="bkDeleteRow(this)" title="Remove row" class="text-rose-400 hover:text-rose-600 transition"><span class="material-symbols-outlined text-base">delete</span></button>`}
        </td>`;
    return tr;
}

function bkDeleteRow(btn) {
    btn.closest('tr')?.remove();
    document.querySelectorAll('#bk_variations_tbody tr').forEach((r,i)=>{
        const c=r.querySelector('td:first-child'); if(c) c.textContent=i+1; r.dataset.idx=i;
    });
    const cnt=document.getElementById('bk_table_count');
    const n=document.querySelectorAll('#bk_variations_tbody tr').length;
    if(cnt) cnt.textContent=n+' row'+(n===1?'':'s');
}

// Bulk image
document.getElementById('bk_product_image')?.addEventListener('change', function() {
    const file=this.files[0]; if(!file) return;
    const r=new FileReader();
    r.onload=e=>{ const p=document.getElementById('bk_image_preview'),w=document.getElementById('bk_image_preview_wrap');
        if(p)p.src=e.target.result; if(w)w.classList.remove('hidden'); };
    r.readAsDataURL(file);
});
document.getElementById('bk_remove_image')?.addEventListener('click', ()=>{
    const inp=document.getElementById('bk_product_image'),p=document.getElementById('bk_image_preview'),w=document.getElementById('bk_image_preview_wrap');
    if(inp)inp.value=''; if(p)p.src=''; if(w)w.classList.add('hidden');
});

// Save All
document.getElementById('bk_save_all_btn')?.addEventListener('click', async function() {
    const name    = document.getElementById('bk_name')?.value.trim();
    const cat     = bkCategory?.value||'';
    const c       = cat.toLowerCase().trim();
    const details = document.getElementById('bk_details')?.value.trim()||'';
    const isSupplies = c === 'supplies';

    if(!name){alert('Please enter the product name.');return;}

    const newRows = document.querySelectorAll('#bk_variations_tbody tr.bk-row-ok');
    if(newRows.length===0){alert('No new variations to save. All rows are duplicates or the table is empty.');return;}

    const variations=[];
    newRows.forEach(tr=>{
        const color = isSupplies ? 'N/A' : (tr.dataset.color || tr.cells[1]?.textContent.trim() || 'N/A');
        const size  = tr.dataset.size || (isSupplies ? tr.cells[1]?.textContent.trim() : tr.cells[2]?.textContent.trim()) || 'N/A';
        const price     =parseFloat(tr.querySelector('.bk-price')?.value||0);
        const cost_price=parseFloat(tr.querySelector('.bk-cost')?.value||0);
        const stock     =parseInt(tr.querySelector('.bk-stock')?.value||0,10);
        variations.push({color,size,price,cost_price,stock});
    });

    // Upload image first if any
    let imageUrl='';
    const imgFile=document.getElementById('bk_product_image')?.files[0];
    if(imgFile){
        const fd=new FormData();
        fd.append('product_image',imgFile);
        fd.append('upload_image_only','1');
        fd.append('name',name);
        fd.append('category',cat);
        try {
            const ur=await fetch(BK_ENDPOINT+'?upload=1',{method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest'}});
            if(ur.ok){const uj=await ur.json(); if(uj.image_url) imageUrl=uj.image_url;}
        } catch(e){}
    }

    const btn=this;
    btn.disabled=true;
    btn.innerHTML='<span class="material-symbols-outlined animate-spin text-xl">refresh</span> Saving…';

    try {
        const resp=await fetch(BK_ENDPOINT,{
            method:'POST',
            headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},
            body:JSON.stringify({name,category:cat,details,image_url:imageUrl,return_page:BK_RETURN,variations})
        });
        const data=await resp.json();
        const rw=document.getElementById('bk_save_result'); if(!rw){btn.disabled=false;return;}

        if(data.success){
            const sv=data.saved||0, sk=data.skipped||0, ski=data.skippedItems||[];
            let skHtml='';
            if(ski.length>0) skHtml=`<div class="mt-3 p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs font-semibold text-amber-800"><div class="font-bold mb-1">Skipped:</div>${ski.map(s=>`<div>${escHtml(s.color)} / ${escHtml(s.size)}</div>`).join('')}</div>`;
            rw.innerHTML=`<div class="flex items-start gap-4 p-5 bg-emerald-50 border border-emerald-200 rounded-2xl">
                <span class="material-symbols-outlined text-emerald-500 text-3xl mt-0.5">check_circle</span>
                <div class="flex-1">
                    <div class="font-bold text-emerald-900 text-base mb-1">Variations Saved!</div>
                    <p class="text-sm text-emerald-700">${sv} variation(s) added${sk>0?`, ${sk} skipped (duplicates)`:''}.</p>
                    ${skHtml}
                    <div class="flex gap-3 mt-4">
                        <a href="${BK_RETURN}" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-sm transition">Back to Inventory</a>
                        <button type="button" onclick="bkResetAll()" class="px-4 py-2 border border-emerald-300 text-emerald-700 font-bold rounded-xl text-sm hover:bg-emerald-50 transition">Add More</button>
                    </div>
                </div></div>`;
            rw.classList.remove('hidden');
            rw.scrollIntoView({behavior:'smooth',block:'start'});
        } else {
            alert('Error: '+(data.message||'Unknown error.'));
            btn.disabled=false;
            btn.innerHTML='<span class="material-symbols-outlined text-xl">save</span> Save All Variations';
        }
    } catch(err) {
        console.error(err);
        alert('Network error. Please try again.');
        btn.disabled=false;
        btn.innerHTML='<span class="material-symbols-outlined text-xl">save</span> Save All Variations';
    }
});

function bkResetAll() {
    bkColors.clear(); bkSizes.clear(); bkRenderColorTags(); bkRenderSizeTags();
    ['bk_name','bk_details'].forEach(id=>{const el=document.getElementById(id);if(el)el.value='';});
    const inp=document.getElementById('bk_product_image'),p=document.getElementById('bk_image_preview'),w=document.getElementById('bk_image_preview_wrap');
    if(inp)inp.value=''; if(p)p.src=''; if(w)w.classList.add('hidden');
    bkHideTable(); document.getElementById('bk_save_result')?.classList.add('hidden');
    bkUpdateComboCount(); window.scrollTo({top:0,behavior:'smooth'});
}
</script>

<?php render_footer(); ?>

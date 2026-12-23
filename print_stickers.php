<?php
require_once 'config/database.php';
require_once 'includes/layout.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

$userType = $_SESSION['user_type'] ?? 'admin';

// Fetch all categories for filter
$categories = fetch_all($pdo, 'SELECT * FROM categories WHERE is_archived = 0 ORDER BY name ASC');

// Selected category filter
$categoryFilter = strtolower(trim($_GET['category'] ?? 'all'));

// Fetch all non-archived products (all products loaded once to allow instant, zero-reload filtering & live search)
$products = fetch_all($pdo, 'SELECT * FROM products WHERE is_archived = 0 ORDER BY name ASC');

$isEmbed = isset($_GET['embed']) && $_GET['embed'] === '1';

if (!$isEmbed) {
    $skeletonType = 'default';
render_head('Print QR Stickers | Betty Threads');
    render_sidebar($userType === 'staff' ? 'staff_inventory.php' : 'inventory.php');
} else {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Print QR Stickers | Betty Threads</title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        'primary': '#EC1760',
                        'primary-dark': '#d61355'
                    }
                }
            }
        };
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body class="bg-slate-50 text-slate-800 antialiased font-sans">
<?php
}
?>

<?php if (!$isEmbed): ?>
<main class="content-shell">
    <?php render_topbar('Search sticker products...', false); ?>
<?php else: ?>
<div class="print-stickers-embed p-2 md:p-4 bg-slate-50 min-h-full">
<?php endif; ?>

    <div class="p-4 md:p-6 max-w-[1380px] mx-auto">
        <?php if (!$isEmbed) render_flash(); ?>

        <!-- Top Navigation Header -->
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6 print:hidden">
            <div>
                <?php if (!$isEmbed): ?>
                <nav class="flex items-center gap-2 text-xs font-medium text-slate-400 mb-1">
                    <a href="<?= $userType === 'staff' ? 'staff_inventory.php' : 'inventory.php' ?>" class="hover:text-primary transition flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">inventory_2</span>
                        Inventory
                    </a>
                    <span class="material-symbols-outlined text-xs">chevron_right</span>
                    <span class="text-slate-700 font-semibold">Print QR Stickers</span>
                </nav>
                <h1 class="font-headline text-2xl font-bold text-slate-900">Print QR Code Stickers</h1>
                <?php else: ?>
                <p class="text-xs text-slate-500 font-medium">Configure layout options on the left and preview the printable sticker sheet on the right.</p>
                <?php endif; ?>
            </div>

            <div class="flex items-center gap-2">
                <?php if (!$isEmbed): ?>
                <a href="<?= $userType === 'staff' ? 'staff_inventory.php' : 'inventory.php' ?>"
                   class="inline-flex items-center gap-1.5 border border-slate-200 text-slate-600 font-semibold px-4 py-2 rounded-xl hover:bg-slate-50 transition text-xs">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    Back to Inventory
                </a>
                <button onclick="window.print()"
                        class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-5 py-2 rounded-xl shadow-lg shadow-[#EC1760]/20 hover:scale-[1.02] active:scale-95 transition-transform flex items-center gap-1.5 text-xs">
                    <span class="material-symbols-outlined text-sm">print</span>
                    Print Stickers
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- TWO-COLUMN WORKSPACE: LEFT CONTROL PANEL | RIGHT PURE A4 PAPER PREVIEW -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- LEFT: OUTSIDE SELECTION & CONFIGURATION PANEL (Screen only, hidden when printing) -->
            <div class="lg:col-span-4 xl:col-span-4 space-y-4 print:hidden">
                <div class="panel p-4 bg-slate-50/70 border border-slate-200/80 rounded-2xl space-y-4">
                    <h2 class="font-bold text-sm text-slate-800 flex items-center gap-1.5 border-b border-slate-200 pb-2">
                        <span class="material-symbols-outlined text-base text-primary">tune</span>
                        Sticker Sheet Options
                    </h2>

                    <!-- Category Filter -->
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Category Filter</label>
                        <select id="categorySelect" onchange="filterCategory(this.value)" class="w-full bg-white text-xs font-semibold border border-slate-200 rounded-xl p-2 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none">
                            <option value="all" <?= $categoryFilter === 'all' ? 'selected' : '' ?>>All Categories (<?= count($products) ?> items)</option>
                            <?php foreach ($categories as $cat): ?>
                                <?php $cSlug = strtolower($cat['name']); ?>
                                <option value="<?= e($cSlug) ?>" <?= $categoryFilter === $cSlug ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Layout Grid Columns -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Grid Columns per Row</label>
                            <span id="selectedColBadge" class="text-[10px] font-bold text-[#EC1760] bg-pink-50 px-2 py-0.5 rounded-full border border-pink-100">3 Columns</span>
                        </div>
                        <div class="grid grid-cols-3 gap-1.5 p-1 bg-white border border-slate-200 rounded-xl">
                            <button type="button" onclick="setGridCols(2)" id="btn-col-2" class="col-btn py-2 rounded-lg text-xs font-bold transition text-slate-600 hover:bg-slate-50 cursor-pointer flex items-center justify-center gap-1">
                                <span class="material-symbols-outlined text-xs leading-none">view_column_2</span>
                                <span>2 Cols</span>
                            </button>
                            <button type="button" onclick="setGridCols(3)" id="btn-col-3" class="col-btn py-2 rounded-lg text-xs font-bold transition bg-[#EC1760] text-white shadow-sm ring-2 ring-[#EC1760]/30 cursor-pointer flex items-center justify-center gap-1">
                                <span class="material-symbols-outlined text-xs leading-none">view_column</span>
                                <span>3 Cols</span>
                            </button>
                            <button type="button" onclick="setGridCols(4)" id="btn-col-4" class="col-btn py-2 rounded-lg text-xs font-bold transition text-slate-600 hover:bg-slate-50 cursor-pointer flex items-center justify-center gap-1">
                                <span class="material-symbols-outlined text-xs leading-none">grid_view</span>
                                <span>4 Cols</span>
                            </button>
                        </div>
                    </div>

                    <!-- QR Code Size -->
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">QR Code Display Size</label>
                        <select id="qrSizeSelect" onchange="setQRSize(this.value)" class="w-full bg-white text-xs font-semibold border border-slate-200 rounded-xl p-2 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none">
                            <option value="small">Compact (80px)</option>
                            <option value="medium" selected>Standard (110px)</option>
                            <option value="large">Large (140px)</option>
                        </select>
                    </div>

                    <!-- Quick Select Controls -->
                    <div class="flex items-center justify-between pt-2 border-t border-slate-200 text-xs">
                        <button type="button" onclick="toggleAllStickers(true)" class="font-bold text-primary hover:underline">Select All Items</button>
                        <span class="text-slate-300">|</span>
                        <button type="button" onclick="toggleAllStickers(false)" class="font-bold text-slate-500 hover:underline">Deselect All</button>
                    </div>
                </div>

                <!-- OUTSIDE PRODUCT SELECTION & QUANTITY LIST -->
                <div class="panel p-4 bg-white border border-slate-200 rounded-2xl space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <h3 class="font-bold text-xs text-slate-800 uppercase tracking-wide">Items to Print (<span id="selectedCount"><?= count($products) ?></span>)</h3>
                        <span class="text-[10px] text-slate-400 font-semibold"><span id="totalStickerCount"><?= count($products) ?></span> total stickers</span>
                    </div>

                    <!-- Instant Product Search Box (Zero Reload) -->
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm">search</span>
                        <input type="text"
                               id="stickerSearchInput"
                               placeholder="Search name, code, color..."
                               oninput="filterProductsSearch(this.value)"
                               class="w-full bg-slate-50 text-xs font-medium border border-slate-200 rounded-xl pl-8 pr-7 py-2 focus:bg-white focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition" />
                        <button type="button"
                                id="clearSearchBtn"
                                onclick="clearSearch()"
                                class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition">
                            <span class="material-symbols-outlined text-xs">close</span>
                        </button>
                    </div>

                    <!-- Scrollable Product Selector List -->
                    <div class="max-h-[420px] overflow-y-auto space-y-2 pr-1" id="productSelectorList">
                        <?php foreach ($products as $item): ?>
                            <?php
                            $subDetails = [];
                            $cat = trim($item['category'] ?? '');
                            $col = trim($item['color'] ?? '');
                            $siz = trim($item['size'] ?? '');

                            $checkNA = function($val) {
                                $v = strtolower(str_replace(['/', ' ', '-'], '', $val));
                                return $v === '' || $v === 'na';
                            };

                            if (!$checkNA($cat)) $subDetails[] = e($cat);
                            if (!$checkNA($col)) $subDetails[] = e($col);
                            if (!$checkNA($siz)) $subDetails[] = e($siz);
                            $detailStr = implode(' • ', $subDetails);
                            $cleanDisplayName = trim(preg_replace('/\bN\/?A\b/i', '', $item['name']));
                            $cSlug = strtolower($cat);
                            $searchHaystack = strtolower($cleanDisplayName . ' ' . $item['product_id_code'] . ' ' . $cat . ' ' . $col . ' ' . $siz);
                            ?>
                            <div class="product-selector-row flex items-center justify-between p-2.5 rounded-xl bg-slate-50 hover:bg-slate-100/80 transition border border-slate-100 text-xs"
                                 data-id="<?= $item['id'] ?>"
                                 data-category="<?= e($cSlug) ?>"
                                 data-search="<?= e($searchHaystack) ?>">
                                <div class="flex items-center gap-2 overflow-hidden">
                                    <input type="checkbox" 
                                           checked 
                                           onchange="onProductSelectorToggle(<?= $item['id'] ?>, this.checked)"
                                           class="selector-cb-<?= $item['id'] ?> w-4 h-4 text-primary rounded border-slate-300 focus:ring-primary cursor-pointer shrink-0">
                                    <div class="truncate">
                                        <p class="font-bold text-slate-800 truncate"><?= e($cleanDisplayName) ?></p>
                                        <p class="text-[10px] text-slate-500 truncate"><?= $detailStr ?></p>
                                        <span class="font-mono text-[9px] text-slate-400 block"><?= e($item['product_id_code']) ?></span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1 shrink-0 ml-2">
                                    <span class="text-[10px] font-bold text-slate-400">Qty:</span>
                                    <input type="number" 
                                           min="1" 
                                           max="50" 
                                           value="1" 
                                           onchange="updateStickerQty(<?= $item['id'] ?>, this.value)"
                                           onkeyup="updateStickerQty(<?= $item['id'] ?>, this.value)"
                                           class="qty-input-<?= $item['id'] ?> w-12 text-center text-xs font-bold border border-slate-200 rounded-lg p-1 bg-white focus:ring-1 focus:ring-primary outline-none">
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- RIGHT: PURE A4 PAPER PREVIEW (PAGINATED ON SCREEN, FULL PRINT ON PRINT) -->
            <div class="lg:col-span-8 xl:col-span-8 flex flex-col items-center print:w-full print:m-0 print:p-0">
                
                <!-- Page Navigation Bar (Screen only) -->
                <div class="w-full max-w-[210mm] flex items-center justify-between mb-3 px-1 print:hidden">
                    <span class="text-xs font-bold text-slate-600">
                        Page <span id="currentPageNum">1</span> of <span id="totalPagesNum">1</span>
                    </span>
                    <div class="flex items-center gap-2">
                        <button type="button" 
                                id="prevPageBtn"
                                onclick="changePage(-1)" 
                                class="inline-flex items-center gap-1 border border-slate-200 bg-white px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition">
                            <span class="material-symbols-outlined text-sm">chevron_left</span> Prev Page
                        </button>
                        <button type="button" 
                                id="nextPageBtn"
                                onclick="changePage(1)" 
                                class="inline-flex items-center gap-1 border border-slate-200 bg-white px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition">
                            Next Page <span class="material-symbols-outlined text-sm">chevron_right</span>
                        </button>
                    </div>
                </div>

                <!-- Realistic Paper Sheet Canvas (Screen shows 1 page at a time; Print shows all) -->
                <div class="a4-sheet-preview w-full max-w-[210mm] min-h-[297mm] bg-white border border-slate-300 shadow-2xl rounded-sm p-[10mm] print:p-0 print:border-none print:shadow-none print:m-0 print:max-w-none print:w-full">
                    <div id="stickerGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 print:grid-cols-3 gap-4 print:gap-3">
                        <?php foreach ($products as $idx => $item): ?>
                            <?php 
                            $qrVal = $item['product_id_code'];
                            
                            $cleanName = trim(preg_replace('/\bN\/?A\b/i', '', $item['name']));
                            $nameParts = [$cleanName];
                            
                            $col = trim($item['color'] ?? '');
                            $siz = trim($item['size'] ?? '');

                            $isNA = function($val) {
                                $v = strtolower(str_replace(['/', ' ', '-'], '', $val));
                                return $v === '' || $v === 'na';
                            };

                            if (!$isNA($col)) $nameParts[] = $col;
                            if (!$isNA($siz)) $nameParts[] = $siz;
                            
                            $fullLabel = trim(preg_replace('/\s+/', ' ', implode(' ', $nameParts)));
                            $cSlug = strtolower(trim($item['category'] ?? ''));
                            $searchHaystack = strtolower($fullLabel . ' ' . $item['product_id_code'] . ' ' . $cSlug . ' ' . ($item['color'] ?? '') . ' ' . ($item['size'] ?? ''));
                            ?>
                            <div class="product-group-container contents"
                                 data-product-id="<?= $item['id'] ?>"
                                 data-category="<?= e($cSlug) ?>"
                                 data-search="<?= e($searchHaystack) ?>">
                                <!-- Clean Minimal Sticker Card -->
                                <div class="sticker-card bg-white border border-slate-200 rounded-xl p-3 shadow-xs flex flex-col items-center justify-center text-center print:border print:border-slate-300 print:shadow-none print:rounded-lg break-inside-avoid"
                                     data-id="<?= $item['id'] ?>"
                                     data-category="<?= e($cSlug) ?>"
                                     data-search="<?= e($searchHaystack) ?>"
                                     data-qr-code="<?= e($qrVal) ?>">
                                    
                                    <!-- QR Code Graphic -->
                                    <div class="p-1 bg-white rounded-lg flex items-center justify-center print:p-0 min-h-[90px]">
                                        <div class="qr-wrapper-item flex items-center justify-center" data-code="<?= e($qrVal) ?>"></div>
                                    </div>

                                    <!-- Product Full Label directly below QR -->
                                    <div class="mt-1 pt-1 border-t border-slate-100 w-full">
                                        <span class="font-headline font-bold text-xs text-slate-800 leading-tight block break-words" title="<?= e($fullLabel) ?>"><?= e($fullLabel) ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>

        </div>
    </div>
<?php if (!$isEmbed): ?>
</main>
<?php else: ?>
</div>
<?php endif; ?>

<!-- QRCode.js Library -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
let currentCols = 3;
let currentQRSize = 110;
let currentPage = 1;
let itemsPerPage = 12; // Default 12 stickers per A4 page

let selectedCategory = 'all';
let currentSearchQuery = '';

// Dynamic Category Filter (Zero Page Reload)
function filterCategory(cat) {
    selectedCategory = (cat || 'all').toLowerCase();
    
    // Smoothly update URL query string without reloading
    const url = new URL(window.location.href);
    if (selectedCategory === 'all') {
        url.searchParams.delete('category');
    } else {
        url.searchParams.set('category', selectedCategory);
    }
    window.history.replaceState({}, '', url.toString());

    applyProductVisibilityFilters();
}

// Dynamic Search Filter (Zero Page Reload)
function filterProductsSearch(query) {
    currentSearchQuery = (query || '').toLowerCase().trim();
    
    const clearBtn = document.getElementById('clearSearchBtn');
    if (clearBtn) {
        if (currentSearchQuery.length > 0) {
            clearBtn.classList.remove('hidden');
        } else {
            clearBtn.classList.add('hidden');
        }
    }

    applyProductVisibilityFilters();
}

function clearSearch() {
    const input = document.getElementById('stickerSearchInput');
    if (input) input.value = '';
    const topbarInput = document.querySelector('input[data-search-input]');
    if (topbarInput) topbarInput.value = '';
    filterProductsSearch('');
}

// Master filter applying Category + Search query across both left selector and sheet stickers
function applyProductVisibilityFilters() {
    let matchCount = 0;

    // 1. Filter Left Product Selector Rows
    const selectorRows = document.querySelectorAll('.product-selector-row');
    selectorRows.forEach(row => {
        const cat = (row.getAttribute('data-category') || '').toLowerCase();
        const search = (row.getAttribute('data-search') || '').toLowerCase();

        const matchesCat = (selectedCategory === 'all' || cat === selectedCategory);
        const matchesSearch = (!currentSearchQuery || search.includes(currentSearchQuery));

        if (matchesCat && matchesSearch) {
            row.classList.remove('hidden-by-filter');
            matchCount++;
        } else {
            row.classList.add('hidden-by-filter');
        }
    });

    // 2. Filter Right A4 Sheet Groups
    const groupContainers = document.querySelectorAll('.product-group-container');
    groupContainers.forEach(group => {
        const cat = (group.getAttribute('data-category') || '').toLowerCase();
        const search = (group.getAttribute('data-search') || '').toLowerCase();

        const matchesCat = (selectedCategory === 'all' || cat === selectedCategory);
        const matchesSearch = (!currentSearchQuery || search.includes(currentSearchQuery));

        const cards = group.querySelectorAll('.sticker-card');
        if (matchesCat && matchesSearch) {
            cards.forEach(card => card.classList.remove('hidden-by-filter'));
        } else {
            cards.forEach(card => card.classList.add('hidden-by-filter'));
        }
    });

    currentPage = 1;
    updateCounts();
    updatePagePagination();
}

function setGridCols(cols) {
    currentCols = cols;
    const grid = document.getElementById('stickerGrid');
    if (!grid) return;
    
    // Clean all column classes
    grid.classList.remove(
        'grid-cols-1', 'grid-cols-2', 'grid-cols-3', 'grid-cols-4',
        'sm:grid-cols-1', 'sm:grid-cols-2', 'sm:grid-cols-3', 'sm:grid-cols-4',
        'lg:grid-cols-1', 'lg:grid-cols-2', 'lg:grid-cols-3', 'lg:grid-cols-4',
        'print:grid-cols-1', 'print:grid-cols-2', 'print:grid-cols-3', 'print:grid-cols-4'
    );
    
    if (cols === 2) {
        grid.classList.add('grid-cols-2', 'print:grid-cols-2');
        itemsPerPage = 10;
        // Adjust QR code preview size nicely if large
        if (currentQRSize > 140) currentQRSize = 140;
    } else if (cols === 4) {
        grid.classList.add('grid-cols-4', 'print:grid-cols-4');
        itemsPerPage = 20;
    } else {
        // default 3 columns
        cols = 3;
        grid.classList.add('grid-cols-3', 'print:grid-cols-3');
        itemsPerPage = 15;
    }

    document.querySelectorAll('.col-btn').forEach(btn => {
        btn.classList.remove('bg-[#EC1760]', 'bg-primary', 'text-white', 'shadow-sm', 'ring-2', 'ring-[#EC1760]/30');
        btn.classList.add('text-slate-600', 'hover:bg-slate-50');
    });
    const activeBtn = document.getElementById(`btn-col-${cols}`);
    if (activeBtn) {
        activeBtn.classList.remove('text-slate-600', 'hover:bg-slate-50');
        activeBtn.classList.add('bg-[#EC1760]', 'text-white', 'shadow-sm', 'ring-2', 'ring-[#EC1760]/30');
    }

    const badge = document.getElementById('selectedColBadge');
    if (badge) {
        badge.innerText = `${cols} Columns`;
    }

    currentPage = 1;
    renderAllQRCodes();
    updatePagePagination();
}

function setQRSize(sizeKey) {
    if (sizeKey === 'small') currentQRSize = 80;
    else if (sizeKey === 'medium') currentQRSize = 110;
    else if (sizeKey === 'large') currentQRSize = 140;

    renderAllQRCodes();
}

function renderAllQRCodes() {
    document.querySelectorAll('.qr-wrapper-item').forEach(container => {
        container.innerHTML = '';
        const code = container.getAttribute('data-code');
        if (code && typeof QRCode !== 'undefined') {
            new QRCode(container, {
                text: code,
                width: currentQRSize,
                height: currentQRSize,
                colorDark: '#0f172a',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    });
}

function updateStickerQty(productId, qty) {
    qty = parseInt(qty) || 1;
    if (qty < 1) qty = 1;
    if (qty > 50) qty = 50;

    const group = document.querySelector(`.product-group-container[data-product-id="${productId}"]`);
    if (!group) return;

    const baseCard = group.querySelector('.sticker-card');
    if (!baseCard) return;

    // Remove existing clones
    group.querySelectorAll('.sticker-card-clone').forEach(el => el.remove());

    // Create duplicate clean cards for extra copies
    for (let i = 1; i < qty; i++) {
        const clone = baseCard.cloneNode(true);
        clone.classList.add('sticker-card-clone');
        group.appendChild(clone);
    }

    renderAllQRCodes();
    updateCounts();
    updatePagePagination();
}

function onProductSelectorToggle(productId, isChecked) {
    const group = document.querySelector(`.product-group-container[data-product-id="${productId}"]`);
    if (!group) return;

    if (isChecked) {
        group.querySelectorAll('.sticker-card').forEach(card => card.classList.remove('hidden-by-select'));
    } else {
        group.querySelectorAll('.sticker-card').forEach(card => card.classList.add('hidden-by-select'));
    }
    updateCounts();
    updatePagePagination();
}

function toggleAllStickers(selectState) {
    // Only toggle rows that are currently visible by category and search
    document.querySelectorAll('.product-selector-row:not(.hidden-by-filter) [class*="selector-cb-"]').forEach(cb => {
        cb.checked = selectState;
        const productId = cb.className.match(/selector-cb-(\d+)/)[1];
        if (productId) onProductSelectorToggle(productId, selectState);
    });
}

function updateCounts() {
    // Count active items that are selected AND match current filters
    const activeCheckboxes = document.querySelectorAll('.product-selector-row:not(.hidden-by-filter) [class*="selector-cb-"]:checked');
    let totalCards = 0;
    activeCheckboxes.forEach(cb => {
        const productId = cb.className.match(/selector-cb-(\d+)/)[1];
        const group = document.querySelector(`.product-group-container[data-product-id="${productId}"]`);
        if (group) {
            totalCards += group.querySelectorAll('.sticker-card:not(.hidden-by-select):not(.hidden-by-filter)').length;
        }
    });

    const activeEl = document.getElementById('selectedCount');
    if (activeEl) activeEl.innerText = activeCheckboxes.length;

    const totalEl = document.getElementById('totalStickerCount');
    if (totalEl) totalEl.innerText = totalCards;
}

function getVisibleStickers() {
    return Array.from(document.querySelectorAll('.sticker-card:not(.hidden-by-select):not(.hidden-by-filter)'));
}

function updatePagePagination() {
    const visibleCards = getVisibleStickers();
    const totalPages = Math.max(1, Math.ceil(visibleCards.length / itemsPerPage));

    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;

    const start = (currentPage - 1) * itemsPerPage;
    const end = start + itemsPerPage;

    visibleCards.forEach((card, idx) => {
        if (idx >= start && idx < end) {
            card.classList.remove('screen-page-hidden');
            // If the card QR code has not been rendered yet, render it
            const qrItem = card.querySelector('.qr-wrapper-item');
            if (qrItem && !qrItem.hasChildNodes()) {
                const code = qrItem.getAttribute('data-code');
                if (code && typeof QRCode !== 'undefined') {
                    new QRCode(qrItem, {
                        text: code,
                        width: currentQRSize,
                        height: currentQRSize,
                        colorDark: '#0f172a',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.M
                    });
                }
            }
        } else {
            card.classList.add('screen-page-hidden');
        }
    });

    const currEl = document.getElementById('currentPageNum');
    if (currEl) currEl.innerText = currentPage;

    const totalEl = document.getElementById('totalPagesNum');
    if (totalEl) totalEl.innerText = totalPages;

    const prevBtn = document.getElementById('prevPageBtn');
    if (prevBtn) prevBtn.disabled = currentPage <= 1;

    const nextBtn = document.getElementById('nextPageBtn');
    if (nextBtn) nextBtn.disabled = currentPage >= totalPages;
}

function changePage(direction) {
    currentPage += direction;
    updatePagePagination();
}

document.addEventListener('DOMContentLoaded', () => {
    // Wire up topbar search input if present
    const topbarInput = document.querySelector('input[data-search-input]');
    if (topbarInput) {
        topbarInput.addEventListener('input', (e) => {
            const leftInput = document.getElementById('stickerSearchInput');
            if (leftInput) leftInput.value = e.target.value;
            filterProductsSearch(e.target.value);
        });
    }

    // Initialize category from URL parameter if present
    const urlParams = new URLSearchParams(window.location.search);
    const initCat = urlParams.get('category');
    if (initCat && initCat !== 'all') {
        selectedCategory = initCat.toLowerCase();
        const catSelect = document.getElementById('categorySelect');
        if (catSelect) catSelect.value = selectedCategory;
        applyProductVisibilityFilters();
    }

    renderAllQRCodes();
    updateCounts();
    updatePagePagination();
});
</script>

<style>
/* Screen pagination & filter helpers */
.hidden-by-select,
.hidden-by-filter {
    display: none !important;
}

@media screen {
    .screen-page-hidden {
        display: none !important;
    }
}

/* Print Styles: Hide topbar, sidebar, control panel, buttons completely */
@media print {
    /* Hide topbar, sidebar, navigation, controls, headers, floating widgets */
    aside, 
    header, 
    nav, 
    #thread-bot-widget, 
    #thread-bot-window,
    .print\:hidden,
    footer {
        display: none !important;
    }

    body {
        background: #ffffff !important;
        color: #000000 !important;
    }

    .content-shell {
        padding: 0 !important;
        margin: 0 !important;
    }

    .a4-sheet-preview {
        box-shadow: none !important;
        border: none !important;
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
        max-w: none !important;
    }

    /* In print mode, show all selected cards regardless of screen page pagination */
    .screen-page-hidden {
        display: flex !important;
    }

    .sticker-card {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
}
</style>

<?php 
if (!$isEmbed) { 
    render_footer(); 
} else {
?>
</body>
</html>
<?php 
} 
?>

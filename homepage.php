<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/layout.php';

$activeTheme = get_saved_theme();
$business = get_business_profile($pdo);
$faqs = fetch_all($pdo, "SELECT * FROM faqs WHERE is_active = 1 ORDER BY sort_order ASC");

// Fetch products for the homepage
$sql = '
    SELECT 
        MIN(id) AS id,
        name,
        category,
        MIN(image_url) AS image_url,
        MIN(details) AS details,
        MIN(price) AS min_price,
        MAX(price) AS max_price,
        SUM(stock_quantity) AS stock_quantity
    FROM products
    WHERE is_archived = 0
    GROUP BY name, category
    ORDER BY MIN(id) ASC
';
$products = fetch_all($pdo, $sql);

$isLoggedIn = is_logged_in();
$userType = '';
$cartCount = 0;
if ($isLoggedIn) {
    $userType = strtolower($_SESSION['user_type'] ?? ($_SESSION['user']['user_type'] ?? ''));
    if ($userType === 'customer') {
        $cartCount = fetch_one($pdo, "SELECT COUNT(*) as total FROM cart_items WHERE customer_id = ?", [$_SESSION['user']['id']])['total'] ?? 0;
    }
}
?>
<!DOCTYPE html>
<html class="<?= $activeTheme === 'dark' ? 'dark' : 'light' ?>" lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= e($business['business_name']) ?></title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png" />
    <link rel="shortcut icon" href="assets/images/favicon.png" type="image/x-icon" />
    <link rel="apple-touch-icon" href="assets/images/favicon.png" />

    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>

    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />

    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        primary: "#EC1760",
                        "primary-hover": "#d61355",
                        secondary: "#9c27b0",
                        surface: "#f7f9fb",
                    },
                    fontFamily: {
                        headline: ["Manrope", "sans-serif"],
                        body: ["Inter", "sans-serif"],
                    }
                }
            }
        };
    </script>

    <link rel="stylesheet" href="assets/css/style.css" />

    <style>
        .cta-gradient { background: linear-gradient(135deg, #e91e63 0%, #9c27b0 100%); }
        html { scroll-behavior: smooth; }
        
        /* Dark mode styling overrides */
        html.dark body {
            background-color: #0f172a !important; /* slate-900 */
            color: #f1f5f9 !important; /* slate-100 */
        }
    </style>
</head>
<body class="bg-slate-50 font-body text-slate-800 antialiased min-h-screen flex flex-col justify-between m-0 p-0 selection:bg-primary selection:text-white">

    <!-- HOMEPAGE SKELETON LOADER -->
    <div id="homepageSkeletonLoader" class="page-skeleton-overlay fixed inset-0 z-[9999] bg-[#f8fafc] dark:bg-[#0f172a] flex flex-col overflow-y-auto pointer-events-none select-none" aria-hidden="true">
        <!-- Header Nav Shimmer -->
        <div class="h-20 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between border-b border-slate-200/60 dark:border-slate-800 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl skeleton-shimmer"></div>
                <div class="w-36 h-6 rounded-lg skeleton-shimmer"></div>
            </div>
            <div class="hidden lg:flex items-center gap-6">
                <div class="w-14 h-4 rounded skeleton-shimmer"></div>
                <div class="w-16 h-4 rounded skeleton-shimmer"></div>
                <div class="w-14 h-4 rounded skeleton-shimmer"></div>
                <div class="w-12 h-4 rounded skeleton-shimmer"></div>
            </div>
            <div class="flex items-center gap-3">
                <div class="w-16 h-9 rounded-full skeleton-shimmer"></div>
                <div class="w-24 h-9 rounded-full skeleton-shimmer"></div>
            </div>
        </div>

        <!-- Hero Section Shimmer -->
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
            <div class="space-y-6">
                <div class="w-36 h-7 rounded-full skeleton-shimmer"></div>
                <div class="space-y-3">
                    <div class="w-full max-w-md h-12 rounded-2xl skeleton-shimmer"></div>
                    <div class="w-3/4 h-12 rounded-2xl skeleton-shimmer"></div>
                </div>
                <div class="space-y-2 pt-2">
                    <div class="w-full max-w-lg h-4 rounded-md skeleton-shimmer"></div>
                    <div class="w-5/6 h-4 rounded-md skeleton-shimmer"></div>
                </div>
                <div class="flex items-center gap-4 pt-4">
                    <div class="w-36 h-12 rounded-full skeleton-shimmer"></div>
                    <div class="w-36 h-12 rounded-full skeleton-shimmer"></div>
                </div>
            </div>
            <div class="hidden lg:block">
                <div class="h-80 w-full rounded-3xl skeleton-shimmer"></div>
            </div>
        </div>

        <!-- Category Shimmer Bar -->
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 flex items-center gap-3 overflow-x-auto no-scrollbar">
            <div class="w-20 h-9 rounded-full skeleton-shimmer shrink-0"></div>
            <div class="w-24 h-9 rounded-full skeleton-shimmer shrink-0"></div>
            <div class="w-24 h-9 rounded-full skeleton-shimmer shrink-0"></div>
            <div class="w-28 h-9 rounded-full skeleton-shimmer shrink-0"></div>
            <div class="w-24 h-9 rounded-full skeleton-shimmer shrink-0"></div>
        </div>

        <!-- Products Grid Shimmer -->
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-6">
            <?php for ($skI = 0; $skI < 8; $skI++): ?>
                <div class="rounded-3xl p-4 bg-white dark:bg-[#111827] border border-slate-200/60 dark:border-slate-800/80 space-y-3">
                    <div class="aspect-square w-full rounded-2xl skeleton-shimmer"></div>
                    <div class="w-16 h-3 rounded skeleton-shimmer"></div>
                    <div class="w-3/4 h-4 rounded-md skeleton-shimmer"></div>
                    <div class="flex items-center justify-between pt-2">
                        <div class="w-20 h-5 rounded skeleton-shimmer"></div>
                        <div class="w-8 h-8 rounded-full skeleton-shimmer"></div>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </div>
    <script>
        (function(){
            var dismissed = false;
            function dismissHomepageSkeleton(){
                if (dismissed) return;
                var el = document.getElementById('homepageSkeletonLoader');
                if (el && !el.classList.contains('skeleton-fade-out')) {
                    el.classList.add('skeleton-fade-out');
                    setTimeout(function(){
                        if (el && el.parentNode) el.parentNode.removeChild(el);
                    }, 350);
                }
                dismissed = true;
            }

            if (document.readyState === 'complete' || document.readyState === 'interactive') {
                setTimeout(dismissHomepageSkeleton, 180);
            } else {
                window.addEventListener('DOMContentLoaded', function(){
                    setTimeout(dismissHomepageSkeleton, 180);
                });
                window.addEventListener('load', function(){
                    setTimeout(dismissHomepageSkeleton, 180);
                });
            }
            setTimeout(dismissHomepageSkeleton, 1800);
        })();
    </script>

    <!-- Header -->
    <header class="sticky top-0 z-50 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200/60 dark:border-slate-800 transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <!-- Brand -->
            <div class="flex items-center gap-3">
                <img src="<?= e($business['business_logo']) ?>" alt="Logo" class="w-10 h-10 object-contain rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 p-1">
                <span class="font-headline text-xl font-extrabold tracking-tight text-slate-900 dark:text-white uppercase"><?= e($business['business_name']) ?></span>
            </div>

            <!-- Nav -->
            <nav class="hidden lg:flex items-center gap-8">
                <a href="#home" class="text-sm font-semibold text-slate-700 dark:text-slate-200 hover:text-primary transition-colors">Home</a>
                <a href="#products" class="text-sm font-semibold text-slate-700 dark:text-slate-200 hover:text-primary transition-colors">Products</a>
                <a href="about_us.php" class="text-sm font-semibold text-slate-700 dark:text-slate-200 hover:text-primary transition-colors">About</a>
                <a href="#faq" class="text-sm font-semibold text-slate-700 dark:text-slate-200 hover:text-primary transition-colors">FAQs</a>
            </nav>

            <!-- Actions -->
            <div class="hidden lg:flex items-center gap-4">

            
                <?php if ($isLoggedIn): ?>
                    <?php if ($userType === 'customer'): ?>
                        <a href="customer_cart.php" class="relative p-2 text-slate-700 dark:text-slate-200 hover:text-primary transition-colors">
                            <span class="material-symbols-outlined text-2xl">shopping_cart</span>
                            <?php if ($cartCount > 0): ?>
                                <span class="absolute top-0 right-0 w-4 h-4 bg-primary text-white text-[10px] font-bold rounded-full flex items-center justify-center"><?= $cartCount ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="customer_dashboard.php" class="px-5 py-2 text-sm font-bold rounded-full border-2 border-slate-900 dark:border-white text-slate-900 dark:text-white hover:bg-slate-900 hover:text-white dark:hover:bg-white dark:hover:text-slate-900 transition-all">Dashboard</a>
                    <?php else: ?>
                        <a href="dashboard.php" class="px-5 py-2 text-sm font-bold rounded-full border-2 border-slate-900 dark:border-white text-slate-900 dark:text-white hover:bg-slate-900 hover:text-white dark:hover:bg-white dark:hover:text-slate-900 transition-all">Dashboard</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="login.php" class="text-sm font-bold text-slate-700 dark:text-slate-200 hover:text-primary transition-colors">Log In</a>
                    <a href="login.php?mode=signup" class="px-6 py-2.5 text-sm font-bold rounded-full bg-[#EC1760] hover:bg-[#d61355] text-white shadow-lg shadow-[#EC1760]/30 hover:scale-105 active:scale-95 transition-all">Sign Up</a>
                <?php endif; ?>
            </div>
            
            <!-- Mobile Menu Toggle -->
            <div class="flex lg:hidden items-center gap-3">

                <button class="p-2 text-slate-700 dark:text-slate-200" onclick="document.getElementById('mobile-menu').classList.toggle('hidden')">
                    <span class="material-symbols-outlined">menu</span>
                </button>
            </div>
        </div>
        
        <!-- Mobile Nav -->
        <div id="mobile-menu" class="hidden lg:hidden bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 pb-4">
            <div class="px-4 py-2 space-y-1">
                <a href="#home" class="block px-3 py-2 text-base font-semibold text-slate-900 dark:text-white">Home</a>
                <a href="#products" class="block px-3 py-2 text-base font-semibold text-slate-900 dark:text-white">Products</a>
                <a href="about_us.php" class="block px-3 py-2 text-base font-semibold text-slate-900 dark:text-white">About</a>
                <a href="#faq" class="block px-3 py-2 text-base font-semibold text-slate-900 dark:text-white">FAQs</a>
                <hr class="border-slate-200 dark:border-slate-700 my-2">
                <?php if ($isLoggedIn): ?>
                    <a href="<?= $userType === 'customer' ? 'customer_dashboard.php' : 'dashboard.php' ?>" class="block px-3 py-2 text-base font-semibold text-primary">Dashboard</a>
                    <?php if ($userType === 'customer'): ?>
                        <a href="customer_cart.php" class="block px-3 py-2 text-base font-semibold text-primary">My Cart (<?= $cartCount ?>)</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="login.php" class="block px-3 py-2 text-base font-semibold text-primary">Log In</a>
                    <a href="login.php?mode=signup" class="block px-3 py-2 text-base font-semibold text-primary">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Hero Banner Section -->
    <main id="home" class="relative overflow-hidden bg-[#fae8f0] dark:bg-slate-950 min-h-[500px] sm:min-h-[560px] md:min-h-[600px] lg:min-h-[640px] flex items-center">
        <!-- Hero Background Image -->
        <div class="absolute inset-0 bg-no-repeat bg-cover bg-[position:85%_center] sm:bg-[position:right_center] lg:bg-[position:right_center]" 
             style="background-image: url('assets/images/HeroBannerFinal.png');" 
             aria-hidden="true"></div>

        <!-- Adaptive Soft Overlay (ensures left-side typography contrast while preserving colorful cone threads on right) -->
        <div class="absolute inset-0 bg-gradient-to-r from-pink-50/95 via-pink-50/80 to-transparent sm:from-white/90 sm:via-white/60 sm:to-transparent lg:from-white/75 lg:via-white/20 lg:to-transparent dark:from-slate-950/95 dark:via-slate-950/80 dark:to-transparent lg:dark:from-slate-950/85 lg:dark:via-slate-950/40 pointer-events-none"></div>

        <!-- Hero Content -->
        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full py-16 sm:py-20 lg:py-24">
            <div class="max-w-xl lg:max-w-2xl text-left">
                <!-- Heading -->
                <h1 class="font-headline text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-black text-black dark:text-white leading-[1.15] tracking-tight mb-8 sm:mb-10">
                    Everything Starts with the Right Thread
                </h1>

                <!-- Shop Now Button -->
                <div class="flex flex-wrap items-center gap-4">
                    <a href="#products" class="inline-flex items-center justify-center gap-3 px-8 sm:px-10 py-4 sm:py-4.5 rounded-full bg-primary hover:bg-primary-hover text-white font-bold text-base sm:text-lg shadow-xl shadow-primary/30 hover:shadow-2xl hover:shadow-primary/40 hover:-translate-y-0.5 active:translate-y-0 transition-all duration-200 uppercase tracking-wider group">
                        <span class="material-symbols-outlined text-xl sm:text-2xl">shopping_cart_checkout</span>
                        <span>Shop Now</span>
                    </a>
                </div>
            </div>
        </div>
    </main>

    <!-- Products Section -->
    <section id="products" class="py-10 sm:py-12 bg-white dark:bg-slate-900 border-t border-slate-200/50 dark:border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-8 sm:mb-10">
                <span class="text-xs font-extrabold uppercase tracking-widest text-primary bg-pink-50 dark:bg-pink-900/20 px-4 py-1.5 rounded-full mb-2 inline-block">Shop Now</span>
                <h2 class="font-headline text-4xl sm:text-5xl font-black text-slate-900 dark:text-white uppercase tracking-tight mb-6">Our Products</h2>
                
                <?php
                $categories = [];
                if ($products) {
                    foreach ($products as $item) {
                        $cat = trim($item['category']);
                        if ($cat !== '' && !in_array($cat, $categories)) {
                            $categories[] = $cat;
                        }
                    }
                    sort($categories);
                }
                ?>
                <?php if (!empty($categories)): ?>
                <div class="inline-flex flex-wrap items-center justify-center gap-1.5 p-1.5 rounded-2xl bg-slate-100/80 dark:bg-slate-800/80 border border-slate-200/60 dark:border-slate-700/60 max-w-full mx-auto">
                    <button onclick="filterProducts('all', this)" class="product-filter-btn px-5 py-2 rounded-xl text-sm font-bold transition-all bg-white text-primary shadow-sm dark:bg-slate-900">All Products</button>
                    <?php foreach ($categories as $cat): ?>
                        <button onclick="filterProducts('<?= htmlspecialchars($cat, ENT_QUOTES) ?>', this)" class="product-filter-btn px-5 py-2 rounded-xl text-sm font-bold transition-all text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
                            <?= e($cat) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
                <?php if ($products): ?>
                    <?php foreach ($products as $item): ?>
                        <?php
                            $minPrice = (float)$item['min_price'];
                            $maxPrice = (float)$item['max_price'];
                            $displayPrice = ($minPrice === $maxPrice) ? money($minPrice) : money($minPrice) . ' - ' . money($maxPrice);
                            
                            $stockQty = (int)$item['stock_quantity'];
                            if ($stockQty <= 0) $status = 'Out of Stock';
                            elseif ($stockQty <= 5) $status = 'Critical';
                            elseif ($stockQty <= 15) $status = 'Low Stock';
                            else $status = 'Available';
                        ?>
                        <div class="product-card group relative bg-slate-50 dark:bg-slate-800 rounded-xl overflow-hidden transition-all duration-300 hover:shadow-lg hover:-translate-y-1 border border-slate-200/60 dark:border-slate-700 cursor-pointer flex flex-col h-full" 
                             data-category="<?= htmlspecialchars(trim($item['category']), ENT_QUOTES) ?>" 
                             onclick='openProductModal(<?= htmlspecialchars(json_encode([
                                 "id" => $item["id"],
                                 "name" => $item["name"],
                                 "category" => $item["category"],
                                 "image_url" => product_image($item["image_url"]),
                                 "details" => $item["details"],
                                 "display_price" => $displayPrice,
                                 "stock_quantity" => $stockQty
                             ]), ENT_QUOTES, "UTF-8") ?>)'>
                             
                            <div class="relative aspect-square bg-white dark:bg-slate-900 overflow-hidden flex items-center justify-center p-3 sm:p-5 md:p-6 border-b border-slate-100 dark:border-slate-800">
                                <img src="<?= e(product_image($item['image_url'])) ?>" alt="<?= e($item['name']) ?>" class="max-w-full max-h-full object-contain group-hover:scale-110 transition-transform duration-700">
                                <?php if ($status === 'Out of Stock'): ?>
                                <div class="absolute top-2 left-2 sm:top-4 sm:left-4">
                                    <span class="text-[9px] sm:text-[10px] font-bold px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-full uppercase tracking-wider bg-red-100 text-red-600">
                                        <?= e($status) ?>
                                    </span>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="p-3 sm:p-4 flex flex-col flex-1">
                                <div class="text-[9px] sm:text-[10px] font-bold text-slate-500 mb-1 uppercase tracking-widest"><?= e($item['category']) ?></div>
                                <h3 class="font-headline text-xs sm:text-base font-bold text-slate-900 dark:text-white mb-1.5 sm:mb-2 line-clamp-2"><?= e($item['name']) ?></h3>
                                <div class="mt-auto">
                                    <div class="text-sm sm:text-lg font-black text-slate-900 dark:text-white mb-2 sm:mb-3"><?= e($displayPrice) ?></div>
                                    <button class="w-full py-1.5 sm:py-2.5 rounded-lg border border-[#EC1760] text-[#EC1760] text-xs sm:text-sm font-bold group-hover:bg-[#EC1760] group-hover:text-white transition-all duration-300">
                                        View Details
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-span-full text-center py-12 text-slate-500 font-medium">No products available at the moment.</div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Product Modal -->
    <div id="product-modal" onclick="if(event.target === this) closeProductModal(event)" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/80 p-3 sm:p-4 md:p-6 backdrop-blur-sm opacity-0 transition-opacity duration-300 overflow-y-auto">
        <div class="w-full max-w-sm sm:max-w-lg md:max-w-4xl bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl md:rounded-[2rem] shadow-2xl overflow-hidden flex flex-col md:flex-row relative transform scale-95 transition-transform duration-300 max-h-[92vh] sm:max-h-[90vh] my-auto" id="product-modal-content">
            <!-- Close Button -->
            <button onclick="closeProductModal(event)" aria-label="Close modal" class="absolute top-3 right-3 sm:top-4 sm:right-4 z-20 w-9 h-9 sm:w-10 sm:h-10 flex items-center justify-center bg-white/90 dark:bg-slate-800/90 text-slate-500 rounded-full shadow-md hover:bg-slate-100 dark:hover:bg-slate-700 hover:text-slate-900 dark:hover:text-white transition-colors">
                <span class="material-symbols-outlined text-lg sm:text-xl">close</span>
            </button>
            
            <!-- Product Image Section -->
            <div class="w-full md:w-1/2 bg-slate-50 dark:bg-slate-800/50 p-4 sm:p-6 md:p-8 flex items-center justify-center min-h-[180px] xs:min-h-[220px] sm:min-h-[280px] md:min-h-[460px] max-h-[260px] md:max-h-none shrink-0 border-b md:border-b-0 md:border-r border-slate-100 dark:border-slate-800">
                <img id="modal-img" src="" alt="Product" class="max-w-full max-h-[160px] xs:max-h-[200px] sm:max-h-[250px] md:max-h-[380px] object-contain drop-shadow-md md:drop-shadow-xl transition-all duration-300">
            </div>
            
            <!-- Product Details Section -->
            <div class="w-full md:w-1/2 p-4 sm:p-6 md:p-8 lg:p-10 flex flex-col overflow-y-auto min-h-0 flex-1">
                <div id="modal-category" class="text-[11px] sm:text-xs font-bold text-primary mb-1 sm:mb-2 uppercase tracking-widest"></div>
                <h3 id="modal-title" class="font-headline text-xl sm:text-2xl md:text-3xl font-black text-slate-900 dark:text-white mb-1.5 sm:mb-2 leading-tight"></h3>
                <div id="modal-price" class="text-xl sm:text-2xl font-bold text-slate-700 dark:text-slate-300 mb-3 sm:mb-4"></div>
                
                <p id="modal-desc" class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 mb-4 sm:mb-6 line-clamp-3 leading-relaxed"></p>
                
                <form id="add-to-cart-form" class="mt-auto space-y-4 sm:space-y-5" onsubmit="handleAddToCart(event)">
                    <input type="hidden" name="product_id" id="modal-product-id" value="">
                    <input type="hidden" name="redirect" value="homepage.php">
                    <input type="hidden" name="selected_color" id="modal-color-val" value="">
                    <input type="hidden" name="selected_size" id="modal-size-val" value="">
                    
                    <div id="color-field" class="hidden flex flex-col sm:flex-row sm:items-baseline gap-2 sm:gap-4">
                        <label id="color-field-label" class="text-sm font-semibold text-slate-800 dark:text-slate-200 sm:min-w-[85px] shrink-0">Color:</label>
                        <div id="color-options" class="flex flex-wrap items-center gap-2"></div>
                    </div>
                    
                    <div id="size-field" class="hidden flex flex-col sm:flex-row sm:items-baseline gap-2 sm:gap-4">
                        <label id="size-field-label" class="text-sm font-semibold text-slate-800 dark:text-slate-200 sm:min-w-[85px] shrink-0">Pack Size:</label>
                        <div id="size-options" class="flex flex-wrap items-center gap-2"></div>
                    </div>

                    <div class="flex items-center gap-4 pt-1 sm:pt-2">
                        <label class="text-sm font-semibold text-slate-800 dark:text-slate-200 sm:min-w-[85px] shrink-0">Quantity</label>
                        <div class="inline-flex items-center bg-slate-100 dark:bg-slate-800/90 rounded-full p-1 border border-slate-200/80 dark:border-slate-700 shadow-inner">
                            <button type="button" onclick="updateModalQty(-1)" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-700 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700 hover:shadow-sm active:scale-90 transition-all font-bold text-base select-none">−</button>
                            <input type="number" name="qty" id="modal-qty" min="1" value="1" readonly class="w-10 text-center bg-transparent border-0 focus:ring-0 text-sm font-extrabold p-0 text-slate-900 dark:text-white pointer-events-none">
                            <button type="button" onclick="updateModalQty(1)" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-700 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700 hover:shadow-sm active:scale-90 transition-all font-bold text-base select-none">+</button>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-2.5 sm:gap-4 pt-2 sm:pt-4">
                        <button type="button" onclick="handleAddToCart(event, false)" id="add-to-cart-btn" class="w-full sm:w-1/2 py-3 sm:py-3.5 px-3 rounded-xl border border-primary text-primary hover:bg-primary/10 dark:hover:bg-primary/20 active:scale-[0.98] font-bold text-xs sm:text-sm shadow-sm transition-all flex items-center justify-center gap-1.5 sm:gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                            <span class="material-symbols-outlined text-lg sm:text-xl">add_shopping_cart</span>
                            <span>Add to Cart</span>
                        </button>
                        <button type="button" onclick="handleAddToCart(event, true)" id="buy-now-btn" class="w-full sm:w-1/2 py-3 sm:py-3.5 px-3 rounded-xl bg-primary hover:bg-primary-hover active:scale-[0.98] text-white font-bold text-xs sm:text-sm shadow-sm transition-all flex items-center justify-center gap-1.5 sm:gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                            <span class="material-symbols-outlined text-lg sm:text-xl">shopping_bag</span>
                            <span>Buy Now</span>
                        </button>
                    </div>
                    <?php if (!$isLoggedIn): ?>
                    <p class="text-xs text-rose-500 font-bold text-center mt-2 flex items-center justify-center gap-1">
                        <span class="material-symbols-outlined text-sm">info</span>
                        Please log in or sign up first to purchase.
                    </p>
                    <?php endif; ?>
                    <p id="modal-stock-help" class="text-xs text-slate-500 font-medium text-center mt-1"></p>
                </form>
            </div>
        </div>
    </div>


    <!-- ==================== FAQ SECTION ==================== -->
    <section id="faq" class="py-10 sm:py-12 bg-white dark:bg-slate-900 border-t border-slate-200/60 dark:border-slate-800 transition-colors duration-200">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-6 sm:mb-8">
                <span class="text-xs font-extrabold uppercase tracking-widest text-primary bg-pink-50 dark:bg-pink-950/60 px-4 py-1.5 rounded-full border border-pink-200/50 dark:border-pink-900/50 inline-block mb-2">
                    Got Questions?
                </span>
                <h2 class="font-headline text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                    Frequently Asked Questions
                </h2>
            </div>

            <div class="space-y-4">
                <?php if(empty($faqs)): ?>
                    <p class="text-center text-slate-500 text-sm">FAQs will be updated soon.</p>
                <?php else: ?>
                    <?php foreach($faqs as $faq): ?>
                    <div class="border border-slate-200 dark:border-slate-800 rounded-2xl bg-slate-50/50 dark:bg-slate-800/40 overflow-hidden transition-all duration-200">
                        <button type="button" onclick="toggleFaq(this)" class="w-full px-6 py-5 text-left flex items-center justify-between gap-4 font-headline text-base font-bold text-slate-900 dark:text-white hover:text-primary dark:hover:text-primary transition-colors focus:outline-none">
                            <span class="flex items-center gap-3">
                                <span class="material-symbols-outlined text-primary text-xl"><?= e($faq['icon']) ?></span>
                                <span><?= e($faq['question']) ?></span>
                            </span>
                            <span class="material-symbols-outlined text-primary transition-transform duration-300 faq-icon">expand_more</span>
                        </button>
                        <div class="faq-answer hidden px-6 pt-5 pb-6 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed border-t border-slate-200/40 dark:border-slate-700/40">
                            <?= $faq['answer'] ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ==================== MULTI-COLUMN DARK FOOTER ==================== -->
    <footer id="contact" class="bg-[#0b141d] text-slate-300 border-t border-slate-800/80 pt-16 pb-8 px-4 sm:px-6 lg:px-8 relative overflow-hidden">
        
        <!-- Subtle background glowing mesh -->
        <div class="absolute bottom-0 left-0 w-80 h-80 bg-primary/5 rounded-full blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto">
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 lg:gap-12 mb-12">
                
                <!-- Column 1: Brand Details & Social Icons -->
                <div class="space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-white p-1 flex items-center justify-center border border-slate-200 shadow-sm">
                            <img src="<?= e($business['business_logo']) ?>" alt="<?= e($business['business_name']) ?> Logo" class="w-full h-full object-contain">
                        </div>
                        <h3 class="font-headline text-xl font-extrabold text-white tracking-tight">
                            <?= e($business['business_name']) ?>
                        </h3>
                    </div>

                    

                </div>

                <!-- Column 2: Explore Navigation Links -->
                <div class="space-y-3">
                    <h4 class="font-headline text-sm font-bold text-white uppercase tracking-wider">
                        Explore
                    </h4>
                    <ul class="space-y-2.5 text-xs">
                        <li>
                            <a href="index.php" class="hover:text-primary transition-colors flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-sm text-slate-500">chevron_right</span>
                                Home Page
                            </a>
                        </li>
                        <li>
                            <a href="about_us.php" class="hover:text-primary transition-colors flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-sm text-slate-500">chevron_right</span>
                                About Us
                            </a>
                        </li>
                        <li>
                            <a href="#faq" class="hover:text-primary transition-colors flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-sm text-slate-500">chevron_right</span>
                                FAQs
                            </a>
                        </li>
                        <li>
                            <a href="privacy_policy.php" class="hover:text-primary transition-colors flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-sm text-slate-500">chevron_right</span>
                                Privacy Policy
                            </a>
                        </li>
                        <li>
                            <a href="terms_and_conditions.php" class="hover:text-primary transition-colors flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-sm text-slate-500">chevron_right</span>
                                Terms &amp; Conditions
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Column 3: Visit & Contact Info -->
                <div class="space-y-3">
                    <h4 class="font-headline text-sm font-bold text-white uppercase tracking-wider">
                        Visit & Contact
                    </h4>
                    <ul class="space-y-3 text-xs">
                        <li class="flex items-start gap-3">
                            <span class="material-symbols-outlined text-white text-base shrink-0 w-5 flex items-center justify-center pt-0.5">location_on</span>
                            <a href="https://www.google.com/maps/dir/?api=1&destination=<?= urlencode($business['business_address']) ?>"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="text-slate-400 hover:text-white hover:underline leading-relaxed flex-1 cursor-pointer transition-colors duration-200"
                               title="Get directions to <?= e($business['business_address']) ?>">
                                <?= e($business['business_address']) ?>
                            </a>
                        </li>

                        <li class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-white text-base shrink-0 w-5 flex items-center justify-center">call</span>
                            <a href="tel:<?= e($business['business_phone']) ?>" class="text-slate-400 hover:text-white transition-colors flex-1">
                                <?= e($business['business_phone']) ?>
                            </a>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-white text-base shrink-0 w-5 flex items-center justify-center">mail</span>
                            <a href="mailto:<?= e($business['business_email']) ?>" class="text-slate-400 hover:text-white transition-colors truncate flex-1">
                                <?= e($business['business_email']) ?>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Column 4: Account Actions & Portals -->
                <div class="space-y-3">
                    <h4 class="font-headline text-sm font-bold text-white uppercase tracking-wider">
                        Get Started
                    </h4>
                    <ul class="space-y-2.5 text-xs">
                        <li>
                            <a href="login.php" class="hover:text-primary transition-colors flex items-center gap-1.5 text-left">
                                <span class="material-symbols-outlined text-sm text-slate-500">login</span>
                                Sign In
                            </a>
                        </li>
                        <li>
                            <a href="login.php?mode=signup" class="hover:text-primary transition-colors flex items-center gap-1.5 text-left">
                                <span class="material-symbols-outlined text-sm text-slate-500">person_add</span>
                                Create New Account
                            </a>
                        </li>
                    </ul>
                </div>

            </div>

            <!-- Footer Bottom Copyright Bar -->
            <div class="border-t border-slate-800/80 pt-8 flex flex-col md:flex-row items-center justify-between gap-4 text-xs text-slate-500">
                <p>
                    © <?= date('Y') ?> <?= e($business['business_name']) ?>. All rights reserved.
                </p>

            </div>

        </div>
    </footer>

    <!-- Floating Back to Top Button -->
    <a href="#" class="fixed bottom-6 right-6 w-11 h-11 bg-slate-800 hover:bg-primary text-white rounded-full shadow-xl transition-all duration-300 border border-slate-700 hover:scale-110 flex items-center justify-center z-40" title="Back to top">
        <span class="material-symbols-outlined text-xl">arrow_upward</span>
    </a>

    <!-- ==================== JAVASCRIPT CONTROLLERS ==================== -->
    <script>
        const isLoggedIn = <?= $isLoggedIn ? 'true' : 'false' ?>;
        const userType = '<?= e($userType) ?>';
        let currentVariants = [];
        let baseProduct = null;

        function openProductModal(productObj) {
            baseProduct = productObj;
            
            document.getElementById('modal-title').textContent = productObj.name;
            document.getElementById('modal-category').textContent = productObj.category;
            document.getElementById('modal-price').textContent = productObj.display_price;
            document.getElementById('modal-img').src = productObj.image_url;
            document.getElementById('modal-desc').textContent = productObj.details || 'High-quality item suitable for various applications.';
            
            document.getElementById('modal-product-id').value = '';
            selectedVariantUnitPrice = null;
            document.getElementById('modal-qty').value = 1;
            document.getElementById('modal-qty').max = 1;
            document.getElementById('modal-stock-help').textContent = 'Loading variations...';
            document.getElementById('buy-now-btn').disabled = true;
            document.getElementById('add-to-cart-btn').disabled = true;
            
            document.getElementById('modal-color-val').value = '';
            document.getElementById('modal-size-val').value = '';
            
            const colorField = document.getElementById('color-field');
            const sizeField = document.getElementById('size-field');
            const colorOptions = document.getElementById('color-options');
            const sizeOptions = document.getElementById('size-options');
            const colorLabel = document.getElementById('color-field-label');
            const sizeLabel = document.getElementById('size-field-label');
            
            const catLower = String(productObj.category || '').toLowerCase();
            if (colorLabel) {
                colorLabel.textContent = (catLower === 'threads') ? 'Color:' : 'Variation:';
            }
            if (sizeLabel) {
                sizeLabel.textContent = (catLower === 'threads') ? 'Spool / Size:' : 'Pack Size:';
            }
            
            colorField.classList.add('hidden');
            sizeField.classList.add('hidden');
            
            const modal = document.getElementById('product-modal');
            const content = document.getElementById('product-modal-content');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                content.classList.remove('scale-95');
            }, 10);
            document.body.style.overflow = 'hidden';
            
            fetch(`actions/get_product_variants.php?name=${encodeURIComponent(productObj.name)}&category=${encodeURIComponent(productObj.category)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        currentVariants = data.variants || [];
                        
                        if (data.colors && data.colors.length > 0) {
                            colorField.classList.remove('hidden');
                            colorOptions.innerHTML = '';
                            data.colors.forEach((c, index) => {
                                const isFirst = index === 0;
                                colorOptions.innerHTML += `<button type="button" onclick="selectVariantOption('color', '${c.replace(/'/g, "\\'")}', this)" class="variant-pill min-w-[54px] px-3.5 py-1.5 rounded-lg border text-sm font-semibold transition-all shadow-sm ${isFirst ? 'bg-[#EC1760] border-[#EC1760] text-white shadow-md' : 'border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-slate-400'}">${c}</button>`;
                            });
                            document.getElementById('modal-color-val').value = data.colors[0];
                        }
                        
                        if (data.sizes && data.sizes.length > 0) {
                            sizeField.classList.remove('hidden');
                            sizeOptions.innerHTML = '';
                            data.sizes.forEach((s, index) => {
                                const isFirst = index === 0;
                                sizeOptions.innerHTML += `<button type="button" onclick="selectVariantOption('size', '${s.replace(/'/g, "\\'")}', this)" class="variant-pill min-w-[54px] px-3.5 py-1.5 rounded-lg border text-sm font-semibold transition-all shadow-sm ${isFirst ? 'bg-[#EC1760] border-[#EC1760] text-white shadow-md' : 'border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-slate-400'}">${s}</button>`;
                            });
                            document.getElementById('modal-size-val').value = data.sizes[0];
                        }
                        
                        resolveVariant();
                    } else {
                        document.getElementById('modal-stock-help').textContent = 'Product variation details not available.';
                    }
                })
                .catch(err => {
                    document.getElementById('modal-stock-help').textContent = '';
                });
        }

        function closeProductModal(e) {
            if (e) e.preventDefault();
            const modal = document.getElementById('product-modal');
            const content = document.getElementById('product-modal-content');
            modal.classList.add('opacity-0');
            content.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.style.overflow = '';
            }, 300);
        }

        let selectedVariantUnitPrice = null;

        function updateModalPrice() {
            const priceEl = document.getElementById('modal-price');
            const qtyInput = document.getElementById('modal-qty');
            const qty = Math.max(1, parseInt(qtyInput.value) || 1);

            if (selectedVariantUnitPrice !== null) {
                const totalPrice = (selectedVariantUnitPrice * qty).toFixed(2);
                if (qty > 1) {
                    priceEl.innerHTML = `₱${totalPrice} <span class="text-xs sm:text-sm font-normal text-slate-500 dark:text-slate-400 ml-1.5">(₱${selectedVariantUnitPrice.toFixed(2)} each)</span>`;
                } else {
                    priceEl.textContent = '₱' + totalPrice;
                }
            } else if (baseProduct) {
                priceEl.textContent = baseProduct.display_price;
            }
        }

        function updateModalQty(change) {
            const input = document.getElementById('modal-qty');
            let val = parseInt(input.value) + change;
            const max = parseInt(input.max) || 1;
            if (val < 1) val = 1;
            if (val > max) val = max;
            input.value = val;
            updateModalPrice();
        }

        function selectVariantOption(type, value, btnElement) {
            document.getElementById('modal-' + type + '-val').value = value;
            
            const container = document.getElementById(type + '-options');
            container.querySelectorAll('button').forEach(btn => {
                btn.className = "variant-pill min-w-[54px] px-3.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:border-slate-400 shadow-sm transition-all";
            });
            btnElement.className = "variant-pill min-w-[54px] px-3.5 py-1.5 rounded-lg border border-[#EC1760] bg-[#EC1760] text-sm font-semibold text-white shadow-md transition-all";
            
            resolveVariant();
        }

        function resolveVariant() {
            const colorVisible = !document.getElementById('color-field').classList.contains('hidden');
            const sizeVisible = !document.getElementById('size-field').classList.contains('hidden');
            const selectedColor = document.getElementById('modal-color-val').value;
            const selectedSize = document.getElementById('modal-size-val').value;
            
            const found = currentVariants.find(v => {
                if (colorVisible && sizeVisible) return (v.color || '').trim() === selectedColor && (v.size || '').trim() === selectedSize;
                if (colorVisible) return (v.color || '').trim() === selectedColor;
                if (sizeVisible) return (v.size || '').trim() === selectedSize;
                return true;
            });
            
            const btnBuy = document.getElementById('buy-now-btn');
            const btnAdd = document.getElementById('add-to-cart-btn');
            const help = document.getElementById('modal-stock-help');
            const qty = document.getElementById('modal-qty');
            
            if (found) {
                document.getElementById('modal-product-id').value = found.id;
                selectedVariantUnitPrice = parseFloat(found.price) || 0;
                
                const stock = parseInt(found.stock_quantity || 0);
                help.textContent = 'Available stock: ' + stock;
                qty.max = stock > 0 ? stock : 1;

                const modalImg = document.getElementById('modal-img');
                if (modalImg && found.image_src) {
                    modalImg.src = found.image_src;
                } else if (modalImg && found.image_url) {
                    modalImg.src = 'uploads/products/' + found.image_url.replace(/^uploads\/products\//, '');
                }
                
                let currentVal = parseInt(qty.value) || 1;
                if (currentVal > qty.max) {
                    qty.value = qty.max;
                }
                
                updateModalPrice();
                
                if (stock > 0) {
                    btnBuy.disabled = false;
                    btnAdd.disabled = false;
                } else {
                    btnBuy.disabled = true;
                    btnAdd.disabled = true;
                    help.textContent += ' (Out of Stock)';
                }
            } else {
                document.getElementById('modal-product-id').value = '';
                selectedVariantUnitPrice = null;
                updateModalPrice();
                btnBuy.disabled = true;
                btnAdd.disabled = true;
                help.textContent = 'Please select options.';

                const modalImg = document.getElementById('modal-img');
                if (modalImg && selectedColor) {
                    const colorVariant = currentVariants.find(v => (v.color || '').trim() === selectedColor && (v.image_src || v.image_url));
                    if (colorVariant) {
                        modalImg.src = colorVariant.image_src || ('uploads/products/' + colorVariant.image_url.replace(/^uploads\/products\//, ''));
                    } else if (baseProduct && baseProduct.image_url) {
                        modalImg.src = baseProduct.image_url;
                    }
                } else if (modalImg && baseProduct && baseProduct.image_url) {
                    modalImg.src = baseProduct.image_url;
                }
            }
        }

        function handleAddToCart(e, redirectImmediately) {
            e.preventDefault();
            
            if (!isLoggedIn) {
                window.location.href = 'login.php?type_tab=customer&message=' + encodeURIComponent('Please sign in or sign up to continue.');
                return;
            }
            if (userType !== 'customer') {
                window.location.href = 'dashboard.php';
                return;
            }
            
            const pid = document.getElementById('modal-product-id').value;
            if (!pid) {
                alert('Please select valid options.');
                return;
            }
            
            const btnBuy = document.getElementById('buy-now-btn');
            const btnAdd = document.getElementById('add-to-cart-btn');
            
            const originalBuyText = btnBuy.innerHTML;
            const originalAddText = btnAdd.innerHTML;
            
            btnBuy.disabled = true;
            btnAdd.disabled = true;
            
            if (redirectImmediately) {
                btnBuy.innerHTML = 'Processing...';
            } else {
                btnAdd.innerHTML = 'Adding...';
            }
            
            const form = document.getElementById('add-to-cart-form');
            const formData = new FormData(form);
            
            fetch('actions/customer_add_to_cart.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (redirectImmediately) {
                        window.location.href = 'customer_cart.php';
                    } else {
                        btnAdd.innerHTML = '<span class="material-symbols-outlined">check</span> Added!';
                        btnAdd.classList.remove('text-primary', 'border-primary');
                        btnAdd.classList.add('text-emerald-600', 'border-emerald-600', 'bg-emerald-50');
                        setTimeout(() => {
                            closeProductModal();
                            setTimeout(() => {
                                btnAdd.innerHTML = originalAddText;
                                btnAdd.classList.add('text-primary', 'border-primary');
                                btnAdd.classList.remove('text-emerald-600', 'border-emerald-600', 'bg-emerald-50');
                                btnAdd.disabled = false;
                                btnBuy.disabled = false;
                                location.reload(); // Quick way to update cart count badge
                            }, 500);
                        }, 1000);
                    }
                } else {
                    alert(data.message || 'Error adding to cart.');
                    btnBuy.disabled = false;
                    btnAdd.disabled = false;
                    btnBuy.innerHTML = originalBuyText;
                    btnAdd.innerHTML = originalAddText;
                }
            })
            .catch(err => {
                alert('An error occurred.');
                btnBuy.disabled = false;
                btnAdd.disabled = false;
                btnBuy.innerHTML = originalBuyText;
                btnAdd.innerHTML = originalAddText;
            });
        }
        
        function toggleFaq(btn) {
            const answer = btn.nextElementSibling;
            const icon = btn.querySelector('.faq-icon');
            if (answer) {
                if (answer.classList.contains('hidden')) {
                    answer.classList.remove('hidden');
                    if (icon) icon.style.transform = 'rotate(180deg)';
                } else {
                    answer.classList.add('hidden');
                    if (icon) icon.style.transform = 'rotate(0deg)';
                }
            }
        }

        function filterProducts(category, btn) {
            document.querySelectorAll('.product-filter-btn').forEach(b => {
                b.className = "product-filter-btn px-5 py-2 rounded-xl text-sm font-bold transition-all text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white";
            });
            btn.className = "product-filter-btn px-5 py-2 rounded-xl text-sm font-bold transition-all bg-white text-primary shadow-sm dark:bg-slate-900";
            
            const cards = document.querySelectorAll('.product-card');
            cards.forEach(card => {
                if (category === 'all' || card.getAttribute('data-category') === category) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }
    </script>
    <script src="assets/js/app.js"></script>
</body>
</html>
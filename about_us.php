<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/layout.php';

$activeTheme = get_saved_theme();
$business = get_business_profile($pdo);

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
    <title>About Us - <?= e($business['business_name']) ?></title>
    <meta name="description" content="Learn more about <?= e($business['business_name']) ?> — who we are, where we are, and how to reach us." />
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

    <style>
        html { scroll-behavior: smooth; }
        html.dark body {
            background-color: #0f172a !important;
            color: #f1f5f9 !important;
        }
    </style>
</head>
<body class="bg-slate-50 font-body text-slate-800 antialiased min-h-screen flex flex-col justify-between m-0 p-0 selection:bg-primary selection:text-white">

    <!-- Header -->
    <header class="sticky top-0 z-50 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200/60 dark:border-slate-800 transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <!-- Brand -->
            <a href="homepage.php" class="flex items-center gap-3">
                <img src="<?= e($business['business_logo']) ?>" alt="Logo" class="w-10 h-10 object-contain rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 p-1">
                <span class="font-headline text-xl font-extrabold tracking-tight text-slate-900 dark:text-white uppercase"><?= e($business['business_name']) ?></span>
            </a>

            <!-- Nav -->
            <nav class="hidden lg:flex items-center gap-8">
                <a href="homepage.php#home" class="text-sm font-semibold text-slate-700 dark:text-slate-200 hover:text-primary transition-colors">Home</a>
                <a href="homepage.php#products" class="text-sm font-semibold text-slate-700 dark:text-slate-200 hover:text-primary transition-colors">Products</a>
                <a href="about_us.php" class="text-sm font-semibold text-primary transition-colors">About</a>
                <a href="homepage.php#faq" class="text-sm font-semibold text-slate-700 dark:text-slate-200 hover:text-primary transition-colors">FAQs</a>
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
                <a href="homepage.php#home" class="block px-3 py-2 text-base font-semibold text-slate-900 dark:text-white">Home</a>
                <a href="homepage.php#products" class="block px-3 py-2 text-base font-semibold text-slate-900 dark:text-white">Products</a>
                <a href="about_us.php" class="block px-3 py-2 text-base font-semibold text-primary">About</a>
                <a href="homepage.php#faq" class="block px-3 py-2 text-base font-semibold text-slate-900 dark:text-white">FAQs</a>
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

    <!-- Page Hero Banner -->
    <div class="bg-white dark:bg-slate-900 border-b border-slate-200/60 dark:border-slate-800 py-12 sm:py-16">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <span class="text-xs font-extrabold uppercase tracking-widest text-primary bg-pink-50 dark:bg-pink-950/60 px-4 py-1.5 rounded-full border border-pink-200/50 dark:border-pink-900/50 inline-block mb-4">
                Who We Are
            </span>
            <h1 class="font-headline text-4xl sm:text-5xl font-black text-slate-900 dark:text-white uppercase tracking-tight">
                About Our Store
            </h1>
        </div>
    </div>

    <!-- About Content -->
    <main class="flex-1 py-12 sm:py-16 bg-slate-50/50 dark:bg-slate-900/50">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-slate-800 rounded-3xl p-8 sm:p-10 border border-slate-200 dark:border-slate-700 shadow-sm flex flex-col md:flex-row gap-8 items-center md:items-start">
                <?php if (!empty($business['business_logo'])): ?>
                    <div class="w-24 h-24 sm:w-32 sm:h-32 rounded-2xl bg-slate-50 dark:bg-slate-900 p-3 border border-slate-100 dark:border-slate-700 flex items-center justify-center overflow-hidden shrink-0 shadow-sm">
                        <img src="<?= e($business['business_logo']) ?>" alt="<?= e($business['business_name']) ?> Logo" class="w-full h-full object-contain">
                    </div>
                <?php else: ?>
                    <div class="w-24 h-24 sm:w-32 sm:h-32 rounded-2xl bg-pink-50 dark:bg-pink-900/20 flex items-center justify-center text-pink-600 shrink-0">
                        <span class="material-symbols-outlined text-4xl">storefront</span>
                    </div>
                <?php endif; ?>

                <div class="space-y-4 text-center md:text-left flex-1">
                    <h2 class="text-2xl font-bold text-slate-900 dark:text-white"><?= e($business['business_name']) ?></h2>
                    <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed pb-4 border-b border-slate-100 dark:border-slate-700/50">
                        <?= nl2br(e($business['business_description'])) ?>
                    </p>

                    <div class="pt-2">
                        <h3 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-4">Store Information</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-left">
                            <div class="flex items-start gap-3">
                                <span class="material-symbols-outlined text-primary text-xl mt-0.5">location_on</span>
                                <div>
                                    <strong class="block text-xs font-bold text-slate-800 dark:text-slate-200">Address</strong>
                                    <a href="https://www.google.com/maps/dir/?api=1&destination=<?= urlencode($business['business_address']) ?>"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="text-sm text-slate-600 dark:text-slate-400 hover:text-primary dark:hover:text-primary hover:underline leading-snug block mt-0.5 cursor-pointer transition-colors duration-200"
                                       title="Get directions to <?= e($business['business_address']) ?>"><?= e($business['business_address']) ?></a>
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <span class="material-symbols-outlined text-primary text-xl mt-0.5">email</span>
                                <div>
                                    <strong class="block text-xs font-bold text-slate-800 dark:text-slate-200">Email Address</strong>
                                    <a href="mailto:<?= e($business['business_email']) ?>" class="text-sm text-primary hover:underline block mt-0.5 truncate"><?= e($business['business_email']) ?></a>
                                </div>
                            </div>

                            <div class="flex items-start gap-3 sm:col-span-2">
                                <span class="material-symbols-outlined text-primary text-xl mt-0.5">phone</span>
                                <div>
                                    <strong class="block text-xs font-bold text-slate-800 dark:text-slate-200">Contact Number</strong>
                                    <span class="text-sm text-slate-600 dark:text-slate-400 block mt-0.5"><?= e($business['business_phone']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- Footer -->
    <footer id="contact" class="bg-[#0b141d] text-slate-300 border-t border-slate-800/80 pt-16 pb-8 px-4 sm:px-6 lg:px-8 relative overflow-hidden">
        <div class="absolute bottom-0 left-0 w-80 h-80 bg-primary/5 rounded-full blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 lg:gap-12 mb-12">

                <!-- Column 1: Brand -->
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
                            <a href="homepage.php" class="hover:text-primary transition-colors flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-sm text-slate-500">chevron_right</span>
                                Home Page
                            </a>
                        </li>
                        <li>
                            <a href="about_us.php" class="text-primary flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-sm text-slate-500">chevron_right</span>
                                About Us
                            </a>
                        </li>
                        <li>
                            <a href="homepage.php#faq" class="hover:text-primary transition-colors flex items-center gap-1.5">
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
                        Visit &amp; Contact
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

                <!-- Column 4: Get Started -->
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
                    &copy; <?= date('Y') ?> <?= e($business['business_name']) ?>. All rights reserved.
                </p>
            </div>
        </div>
    </footer>

    <!-- Floating Back to Top -->
    <a href="#" class="fixed bottom-6 right-6 w-11 h-11 bg-slate-800 hover:bg-primary text-white rounded-full shadow-xl transition-all duration-300 border border-slate-700 hover:scale-110 flex items-center justify-center z-40" title="Back to top">
        <span class="material-symbols-outlined text-xl">arrow_upward</span>
    </a>

</body>
</html>

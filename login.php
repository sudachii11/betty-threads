<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (is_logged_in()) {
    $userType = strtolower($_SESSION['user_type'] ?? ($_SESSION['user']['user_type'] ?? ''));

    switch ($userType) {
        case 'admin':
            header('Location: dashboard.php');
            exit;
        case 'staff':
            header('Location: staff_dashboard.php');
            exit;
        case 'customer':
            header('Location: customer_dashboard.php');
            exit;
        default:
            header('Location: dashboard.php');
            exit;
    }
}

$business = get_business_profile($pdo);
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= e($business['business_name']) ?> - Login</title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png" />
    <link rel="shortcut icon" href="assets/images/favicon.png" type="image/x-icon" />
    <link rel="apple-touch-icon" href="assets/images/favicon.png" />

    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>

    <link
        href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet"
    />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />

    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        primary: "#e91e63",
                        "primary-container": "#fce4ec",
                        secondary: "#9c27b0",
                        tertiary: "#00bcd4",
                        surface: "#f7f9fb",
                        background: "#f7f9fb",
                        error: "#ba1a1a",
                        "error-container": "#ffdad6",
                        "on-surface": "#191c1e",
                        "on-primary": "#ffffff"
                    },
                    fontFamily: {
                        headline: ["Manrope"],
                        body: ["Inter"],
                        label: ["Inter"]
                    }
                }
            }
        };
    </script>

    <link rel="stylesheet" href="assets/css/style.css" />

    <style>
        .textile-texture {
            background-image: radial-gradient(#bbcabf 0.5px, transparent 0.5px);
            background-size: 16px 16px;
            opacity: 0.15;
        }

        .cta-gradient {
            background: linear-gradient(135deg, #e91e63 0%, #9c27b0 100%);
            box-shadow: 0 4px 15px rgba(233, 30, 99, 0.3);
        }

        /* Dark mode text readability */
        html.dark body,
        body.theme-dark {
            background-color: #0f172a !important;
            color: #f8fafc !important;
        }
        html.dark .bg-white,
        body.theme-dark .bg-white {
            background-color: #0f172a !important;
        }
        html.dark .text-slate-900,
        body.theme-dark .text-slate-900 {
            color: #f8fafc !important;
        }
        html.dark .text-slate-600,
        html.dark .text-slate-500,
        html.dark .text-slate-400,
        body.theme-dark .text-slate-600,
        body.theme-dark .text-slate-500,
        body.theme-dark .text-slate-400 {
            color: #cbd5e1 !important;
        }
        html.dark input,
        body.theme-dark input {
            background-color: #1e293b !important;
            color: #f8fafc !important;
            border-color: #334155 !important;
        }

        /* Responsive refinements */
        @media (max-width: 640px) {
            .mobile-input-padding {
                padding-top: 0.75rem !important;
                padding-bottom: 0.75rem !important;
            }
        }
    </style>
</head>
<body class="bg-white lg:bg-slate-50 font-body text-on-surface min-h-screen flex items-center justify-center m-0 p-0">

    <!-- LOGIN SKELETON LOADER -->
    <div id="loginSkeletonLoader" class="page-skeleton-overlay fixed inset-0 z-[9999] bg-[#f8fafc] dark:bg-[#0f172a] flex flex-col lg:flex-row overflow-hidden pointer-events-none select-none" aria-hidden="true">
        <!-- Left Brand Showcase Shimmer -->
        <div class="hidden lg:flex w-full lg:w-1/2 bg-slate-900 py-12 px-6 sm:py-16 sm:px-10 lg:p-16 flex-col items-center justify-center shrink-0 border-b lg:border-b-0 lg:border-r border-slate-800">
            <div class="w-32 h-32 sm:w-44 sm:h-44 lg:w-52 lg:h-52 rounded-3xl lg:rounded-[2.75rem] skeleton-shimmer"></div>
        </div>

        <!-- Right Form Skeleton -->
        <div class="flex-1 flex flex-col items-center justify-center p-6 sm:p-12 min-h-screen lg:min-h-0">
            <div class="w-full max-w-[440px] space-y-6">
                <div class="space-y-2">
                    <div class="w-48 h-8 rounded-xl skeleton-shimmer"></div>
                    <div class="w-64 h-4 rounded-md skeleton-shimmer"></div>
                </div>

                <!-- Input Field Shimmers -->
                <div class="space-y-4 pt-2">
                    <div class="space-y-2">
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                    </div>
                    <div class="space-y-2">
                        <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                        <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                    </div>
                </div>

                <!-- Remember / Forgot Row -->
                <div class="flex items-center justify-between pt-1">
                    <div class="w-28 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-28 h-4 rounded skeleton-shimmer"></div>
                </div>

                <!-- Submit Button Shimmer -->
                <div class="h-12 w-full rounded-2xl skeleton-shimmer pt-2"></div>

                <!-- Sign up Link Shimmer -->
                <div class="w-48 h-4 rounded-md mx-auto skeleton-shimmer pt-4"></div>
            </div>
        </div>
    </div>
    <script>
        (function(){
            var dismissed = false;
            function dismissLoginSkeleton(){
                if (dismissed) return;
                var el = document.getElementById('loginSkeletonLoader');
                if (el && !el.classList.contains('skeleton-fade-out')) {
                    el.classList.add('skeleton-fade-out');
                    setTimeout(function(){
                        if (el && el.parentNode) el.parentNode.removeChild(el);
                    }, 350);
                }
                dismissed = true;
            }

            if (document.readyState === 'complete' || document.readyState === 'interactive') {
                setTimeout(dismissLoginSkeleton, 180);
            } else {
                window.addEventListener('DOMContentLoaded', function(){
                    setTimeout(dismissLoginSkeleton, 180);
                });
                window.addEventListener('load', function(){
                    setTimeout(dismissLoginSkeleton, 180);
                });
            }
            setTimeout(dismissLoginSkeleton, 1800);
        })();
    </script>
    <div class="w-full min-h-screen lg:h-screen lg:overflow-hidden bg-white flex flex-col lg:flex-row border-0">
        
        <!-- LEFT PANEL: Brand Showcase (Hidden on Mobile) -->
        <div class="hidden lg:flex w-full lg:w-1/2 relative overflow-hidden bg-pink-50 flex-col justify-center items-center lg:p-16 text-center text-slate-900 shrink-0 lg:h-screen lg:min-h-screen">
            <!-- Background Photograph with subtle 2-3px blur -->
            <div class="absolute inset-0 bg-cover bg-center scale-105 pointer-events-none"
                 style="background-image: url('assets/images/LOGIN_LEFTPANEL (1).png'); filter: blur(2.5px);"></div>
            
            <!-- Subtle, light-pink frosted blur overlay -->
            <div class="absolute inset-0 bg-pink-100/40 backdrop-blur-[2px] pointer-events-none"></div>

            <div class="relative z-10 flex flex-col items-center justify-center my-auto w-full">
                <div class="w-32 h-32 sm:w-44 sm:h-44 lg:w-52 lg:h-52 rounded-3xl lg:rounded-[2.75rem] bg-white flex items-center justify-center shadow-2xl overflow-hidden p-4 sm:p-6 mx-auto transition-transform hover:scale-105 duration-300 border border-pink-100/60">
                    <img src="<?= e($business['business_logo']) ?>" alt="<?= e($business['business_name']) ?> Logo" class="w-full h-full object-contain drop-shadow-md">
                </div>
            </div>
        </div>

        <!-- RIGHT PANEL: Login / Signup Forms -->
        <div class="w-full lg:w-1/2 flex-1 h-full min-h-screen lg:min-h-0 lg:h-screen overflow-y-auto flex flex-col justify-between items-center p-4 sm:p-8 lg:p-12 bg-white relative">

            <!-- Top Header Row: Mobile Brand Logo + Back to Home Button -->
            <div class="w-full flex items-center justify-between sm:justify-end gap-3 mb-6 sm:mb-8 pt-2">
                <!-- Mobile brand icon/logo shown only on small screens -->
                <div class="flex items-center gap-2 lg:hidden">
                    <img src="<?= e($business['business_logo']) ?>" alt="<?= e($business['business_name']) ?>" class="w-8 h-8 rounded-lg object-contain">
                    <span class="font-headline font-bold text-sm tracking-tight text-slate-800 dark:text-slate-200 sm:hidden"><?= e($business['business_name']) ?></span>
                </div>
                <a href="homepage.php" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-200 hover:border-primary bg-white dark:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 hover:text-primary shadow-sm hover:shadow transition-all group shrink-0">
                    <span class="material-symbols-outlined text-base group-hover:-translate-x-0.5 transition-transform">arrow_back</span>
                    <span>Back to Home</span>
                </a>
            </div>

            <div class="w-full max-w-[440px] mx-auto space-y-6 my-auto" style="perspective: 1000px;">

                <?php if (isset($_GET['already_logged_in']) && !empty($_SESSION['pending_login_user'])): ?>
                <!-- ===== CONFLICT PANEL ===== -->
                <div id="conflictPanel" class="bg-amber-50 border border-amber-200 rounded-3xl p-6 md:p-8">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-16 h-16 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center mb-4">
                            <span class="material-symbols-outlined text-3xl">devices</span>
                        </div>
                        <h2 class="font-headline text-2xl font-bold tracking-tight text-slate-900 mb-2">
                            Active Session Detected
                        </h2>
                        <p class="text-slate-600 text-sm font-medium mb-8">
                            This account is already logged in on another device. Logging in here will terminate the other session.
                        </p>
                        
                        <form method="post" action="actions/force_login.php" class="w-full flex flex-col gap-3">
                            <button
                                type="submit"
                                name="force_login"
                                value="1"
                                class="w-full py-3.5 rounded-xl text-white font-bold bg-amber-600 hover:bg-amber-700 transition-colors text-sm"
                            >
                                Continue Here
                            </button>
                            <button
                                type="submit"
                                name="cancel"
                                value="1"
                                class="w-full py-3.5 rounded-xl text-slate-600 font-bold bg-white border border-slate-200 hover:bg-slate-50 transition-colors text-sm"
                            >
                                Cancel
                            </button>
                        </form>
                    </div>
                </div>
                <?php else: ?>
                <!-- ===== FLIP CONTAINER ===== -->
                <div id="flip-container" class="grid w-full transition-all duration-700" style="transform-style: preserve-3d;">
                    
                    <!-- FRONT: LOGIN PANEL -->
                    <div id="loginPanel" class="col-start-1 row-start-1 w-full self-start" style="backface-visibility: hidden; transform: rotateY(0deg);">
                        <div>
                            <h2 class="font-headline text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 mb-1 sm:mb-2">
                                Welcome Back
                            </h2>
                            <p class="text-slate-500 text-xs sm:text-sm font-medium">
                                Sign in to your account.
                            </p>
                        </div>

                        <?php if (isset($_GET['message'])): ?>
                            <div class="mt-4 px-4 py-3 sm:px-5 sm:py-4 rounded-2xl font-semibold text-xs sm:text-sm border <?= ($_GET['type'] ?? '') === 'error' ? 'bg-red-50 border-red-100 text-red-800' : 'bg-green-50 border-green-100 text-green-800' ?>">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-base sm:text-lg"><?= ($_GET['type'] ?? '') === 'error' ? 'error' : 'check_circle' ?></span>
                                    <span><?= e($_GET['message']) ?></span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="actions/login.php" class="space-y-4 sm:space-y-5 mt-5 sm:mt-6">
                            <!-- Google Sign-in -->
                            <a href="actions/google_login.php" class="flex items-center justify-center w-full py-3 sm:py-3.5 rounded-2xl text-slate-600 font-bold bg-white border border-slate-200 hover:bg-slate-50 hover:shadow-md transition gap-2.5 sm:gap-3 mb-4 sm:mb-6 text-xs sm:text-sm">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/><path d="M1 1h22v22H1z" fill="none"/></svg>
                                Continue with Google
                            </a>

                            <!-- Divider -->
                            <div class="flex items-center gap-3 text-slate-400 text-[10px] font-bold uppercase tracking-widest mb-4 sm:mb-6">
                                <div class="flex-1 h-px bg-slate-200"></div>
                                OR SIGN IN WITH EMAIL
                                <div class="flex-1 h-px bg-slate-200"></div>
                            </div>

                            <div>
                                <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">
                                    Username / Email
                                </label>
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3.5 sm:left-4 top-1/2 -translate-y-1/2 text-slate-400 text-lg sm:text-xl">
                                        person
                                    </span>
                                    <input
                                        type="text"
                                        name="username"
                                        required
                                        class="w-full pl-10 sm:pl-12 pr-4 py-3 sm:py-4 rounded-2xl bg-slate-50 outline-none border border-slate-200 focus:border-primary focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all text-xs sm:text-sm font-medium"
                                        placeholder="Enter your email or username"
                                    />
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">
                                    Password
                                </label>
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3.5 sm:left-4 top-1/2 -translate-y-1/2 text-slate-400 text-lg sm:text-xl">
                                        lock
                                    </span>
                                    <input
                                        id="passwordInput"
                                        type="password"
                                        name="password"
                                        required
                                        class="w-full pl-10 sm:pl-12 pr-10 sm:pr-12 py-3 sm:py-4 rounded-2xl bg-slate-50 outline-none border border-slate-200 focus:border-primary focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all text-xs sm:text-sm font-medium"
                                        placeholder="••••••••"
                                    />
                                    <button
                                        type="button"
                                        id="passwordToggle"
                                        class="absolute right-3.5 sm:right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors flex items-center justify-center p-1"
                                    >
                                        <span class="material-symbols-outlined text-lg sm:text-xl" id="passwordToggleIcon">
                                            visibility
                                        </span>
                                    </button>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-0.5">
                                <label class="flex items-center gap-2 cursor-pointer select-none">
                                    <input
                                        type="checkbox"
                                        name="remember"
                                        id="remember"
                                        class="rounded border-slate-300 text-primary focus:ring-primary/20 w-3.5 h-3.5 sm:w-4 sm:h-4"
                                    />
                                    <span class="text-xs sm:text-sm text-slate-600 font-semibold">
                                        Keep me signed in
                                    </span>
                                </label>

                                <a href="forgot_password.php" class="text-xs sm:text-sm font-bold text-primary hover:underline">
                                    Forgot Password?
                                </a>
                            </div>

                            <button
                                type="submit"
                                class="w-full py-3.5 sm:py-4 rounded-2xl text-white font-bold uppercase tracking-widest bg-[#EC1760] hover:bg-[#d61355] shadow-lg shadow-[#EC1760]/30 hover:scale-[1.01] active:scale-[0.98] transition-all text-xs"
                            >
                                Sign In
                            </button>
                            
                            <div class="mt-4 sm:mt-6 text-center">
                                <p class="text-xs sm:text-sm text-slate-500 font-medium">
                                    Don't have an account?
                                    <button type="button" onclick="flipCard()" class="font-bold text-primary hover:underline">Sign Up</button>
                                </p>
                            </div>
                        </form>
                    </div>

                    <!-- BACK: SIGNUP PANEL -->
                    <div id="signupPanel" class="col-start-1 row-start-1 w-full self-start" style="backface-visibility: hidden; transform: rotateY(180deg);">
                        <div>
                            <h2 class="font-headline text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 mb-1 sm:mb-2">
                                Create Account
                            </h2>
                            <p class="text-slate-500 text-xs sm:text-sm font-medium">
                                Join us today to place orders & track delivery.
                            </p>
                        </div>

                        <form id="signupForm" action="actions/signup.php" method="POST" class="space-y-3.5 sm:space-y-4 mt-5 sm:mt-6">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                <div>
                                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">First Name</label>
                                    <input
                                        type="text"
                                        name="first_name"
                                        required
                                        value="<?= e($_GET['first_name'] ?? '') ?>"
                                        class="w-full px-3.5 py-3 sm:p-4 rounded-2xl bg-slate-50 outline-none border border-slate-200 focus:border-primary focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all text-xs sm:text-sm font-medium"
                                        placeholder="Juan"
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">Last Name</label>
                                    <input
                                        type="text"
                                        name="last_name"
                                        required
                                        value="<?= e($_GET['last_name'] ?? '') ?>"
                                        class="w-full px-3.5 py-3 sm:p-4 rounded-2xl bg-slate-50 outline-none border border-slate-200 focus:border-primary focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all text-xs sm:text-sm font-medium"
                                        placeholder="Dela Cruz"
                                    />
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1 ml-1 mr-1">
                                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest">Username</label>
                                    <span id="username-status" class="text-[10px] font-bold uppercase tracking-wider text-slate-400"></span>
                                </div>
                                <input
                                    type="text"
                                    name="username"
                                    id="signupUsername"
                                    required
                                    value="<?= e($_GET['username'] ?? '') ?>"
                                    class="w-full px-3.5 py-3 sm:p-4 rounded-2xl bg-slate-50 outline-none border border-slate-200 focus:border-primary focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all text-xs sm:text-sm font-medium"
                                    placeholder="e.g. juandc"
                                />
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1 ml-1 mr-1">
                                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest">Email Address</label>
                                    <span id="email-status" class="text-[10px] font-bold uppercase tracking-wider text-slate-400"></span>
                                </div>
                                <input
                                    type="email"
                                    name="email"
                                    id="signupEmail"
                                    required
                                    value="<?= e($_GET['email'] ?? '') ?>"
                                    class="w-full px-3.5 py-3 sm:p-4 rounded-2xl bg-slate-50 outline-none border border-slate-200 focus:border-primary focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all text-xs sm:text-sm font-medium"
                                    placeholder="you@example.com"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">Password</label>
                                <div class="relative">
                                    <input
                                        type="password"
                                        id="signupPassword"
                                        name="password"
                                        required
                                        class="w-full px-3.5 py-3 sm:p-4 rounded-2xl bg-slate-50 outline-none border border-slate-200 focus:border-primary focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all text-xs sm:text-sm font-medium pr-10 sm:pr-12"
                                        placeholder="At least 8 chars (A-Z, a-z, 0-9, special)"
                                    />
                                    <button type="button" class="absolute right-3 sm:right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors toggle-password p-1" data-target="signupPassword" tabindex="-1">
                                        <span class="material-symbols-outlined text-[18px] sm:text-[20px]">visibility</span>
                                    </button>
                                </div>
                                <div class="mt-2.5 sm:mt-3 bg-slate-50 border border-slate-200 rounded-xl p-2.5 sm:p-3">
                                    <p class="text-[9px] sm:text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 sm:mb-2">Password Requirements</p>
                                    <ul class="text-[11px] sm:text-xs font-medium text-slate-500 space-y-1 sm:space-y-1.5" id="password-checklist">
                                        <li class="flex items-center gap-1.5 sm:gap-2" id="req-length">
                                            <span class="material-symbols-outlined text-[15px] sm:text-[16px]">radio_button_unchecked</span>
                                            8+ characters
                                        </li>
                                        <li class="flex items-center gap-1.5 sm:gap-2" id="req-upper">
                                            <span class="material-symbols-outlined text-[15px] sm:text-[16px]">radio_button_unchecked</span>
                                            1 uppercase letter
                                        </li>
                                        <li class="flex items-center gap-1.5 sm:gap-2" id="req-lower">
                                            <span class="material-symbols-outlined text-[15px] sm:text-[16px]">radio_button_unchecked</span>
                                            1 lowercase letter
                                        </li>
                                        <li class="flex items-center gap-1.5 sm:gap-2" id="req-num">
                                            <span class="material-symbols-outlined text-[15px] sm:text-[16px]">radio_button_unchecked</span>
                                            1 number
                                        </li>
                                        <li class="flex items-center gap-1.5 sm:gap-2" id="req-special">
                                            <span class="material-symbols-outlined text-[15px] sm:text-[16px]">radio_button_unchecked</span>
                                            1 special character
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1 ml-1 mr-1">
                                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest">Confirm Password</label>
                                    <span id="confirm-status" class="text-[10px] font-bold uppercase tracking-wider text-slate-400"></span>
                                </div>
                                <div class="relative">
                                    <input
                                        type="password"
                                        id="signupConfirmPassword"
                                        name="confirm_password"
                                        required
                                        class="w-full px-3.5 py-3 sm:p-4 rounded-2xl bg-slate-50 outline-none border border-slate-200 focus:border-primary focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all text-xs sm:text-sm font-medium pr-10 sm:pr-12"
                                        placeholder="Re-enter your password"
                                    />
                                    <button type="button" class="absolute right-3 sm:right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors toggle-password p-1" data-target="signupConfirmPassword" tabindex="-1">
                                        <span class="material-symbols-outlined text-[18px] sm:text-[20px]">visibility</span>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="w-full py-3.5 sm:py-4 mt-3 sm:mt-4 rounded-2xl text-white font-bold uppercase tracking-widest bg-[#EC1760] hover:bg-[#d61355] shadow-lg shadow-[#EC1760]/30 hover:scale-[1.01] active:scale-[0.98] transition-all text-xs">
                                Create Account
                            </button>
                            
                            <div class="mt-3.5 sm:mt-4 text-center">
                                <p class="text-xs sm:text-sm text-slate-500 font-medium">
                                    Already have an account?
                                    <button type="button" onclick="flipCard()" class="font-bold text-primary hover:underline">Back to Sign In</button>
                                </p>
                            </div>
                        </form>
                    </div>
                </div>

                <?php endif; ?>

                <!-- Footer Section -->
                <div class="text-center pt-3 border-t border-slate-100 flex flex-col items-center gap-2 w-full shrink-0">
                    <p id="copyrightText" class="text-[10px] font-bold text-slate-400 uppercase tracking-widest cursor-default select-none" title="">
                        &copy; <?= date('Y') ?> <?= e($business['business_name']) ?>. All rights reserved.
                    </p>

                    <!-- ADMIN RECOVERY LINK — hidden by default; revealed via secret interaction -->
                    <div id="adminRecoveryWrapper" class="transition-all duration-500 overflow-hidden" style="max-height:0; opacity:0; pointer-events:none;">
                        <a href="recover_admin.php" id="adminRecoveryLink"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-[11px] font-bold uppercase tracking-widest text-slate-500 bg-slate-100 border border-slate-200 hover:bg-slate-200 hover:text-slate-700 transition-all shadow-sm">
                            <span class="material-symbols-outlined text-sm">admin_panel_settings</span>
                            Recover Admin Account
                        </a>
                        <p id="adminRecoveryCountdown" class="text-[9px] text-slate-400 mt-1 tracking-wide"></p>
                    </div>
                </div>

            </div>

        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Setup password toggles for all password fields
            document.querySelectorAll('.toggle-password').forEach(btn => {
                btn.addEventListener('click', function() {
                    const targetId = this.getAttribute('data-target');
                    const input = document.getElementById(targetId);
                    const icon = this.querySelector('span');
                    
                    if (input && input.type === 'password') {
                        input.type = 'text';
                        icon.textContent = 'visibility_off';
                    } else if (input) {
                        input.type = 'password';
                        icon.textContent = 'visibility';
                    }
                });
            });

            // Fallback for original login password toggle if it didn't use the class
            const passwordInput = document.getElementById('passwordInput');
            const passwordToggle = document.getElementById('passwordToggle');
            const passwordToggleIcon = document.getElementById('passwordToggleIcon');

            if (passwordToggle && passwordInput && passwordToggleIcon && !passwordToggle.classList.contains('toggle-password')) {
                passwordToggle.addEventListener('click', function() {
                    const isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                    passwordToggleIcon.textContent = isPassword ? 'visibility_off' : 'visibility';
                });
            }

            // Signup Form Real-time Validation
            const signupForm = document.getElementById('signupForm');
            const passInput = document.getElementById('signupPassword');
            const confirmInput = document.getElementById('signupConfirmPassword');
            const usernameInput = document.getElementById('signupUsername');
            const usernameStatus = document.getElementById('username-status');
            const confirmStatus = document.getElementById('confirm-status');
            const emailInput = document.getElementById('signupEmail');
            const emailStatus = document.getElementById('email-status');
            
            let isUsernameValid = false;
            let checkUsernameTimeout = null;
            let isEmailValid = false;
            let checkEmailTimeout = null;

            if (usernameInput) {
                usernameInput.addEventListener('input', function() {
                    const val = this.value.trim();
                    clearTimeout(checkUsernameTimeout);
                    
                    if (val.length === 0) {
                        usernameStatus.textContent = '';
                        isUsernameValid = false;
                        usernameInput.classList.remove('border-emerald-500', 'border-rose-500');
                        return;
                    }
                    
                    usernameStatus.textContent = 'Checking...';
                    usernameStatus.className = 'text-[10px] font-bold uppercase tracking-wider text-slate-500';
                    
                    checkUsernameTimeout = setTimeout(() => {
                        fetch('actions/check_username.php?username=' + encodeURIComponent(val))
                            .then(res => res.json())
                            .then(data => {
                                if (data.success && data.available) {
                                    usernameStatus.textContent = 'Available';
                                    usernameStatus.className = 'text-[10px] font-bold uppercase tracking-wider text-emerald-600';
                                    usernameInput.classList.add('border-emerald-500');
                                    usernameInput.classList.remove('border-rose-500');
                                    isUsernameValid = true;
                                } else {
                                    usernameStatus.textContent = 'Taken';
                                    usernameStatus.className = 'text-[10px] font-bold uppercase tracking-wider text-rose-600';
                                    usernameInput.classList.add('border-rose-500');
                                    usernameInput.classList.remove('border-emerald-500');
                                    isUsernameValid = false;
                                }
                            });
                    }, 500);
                });
            }

            if (emailInput) {
                emailInput.addEventListener('input', function() {
                    const val = this.value.trim();
                    clearTimeout(checkEmailTimeout);

                    if (val.length === 0) {
                        emailStatus.textContent = '';
                        isEmailValid = false;
                        emailInput.classList.remove('border-emerald-500', 'border-rose-500');
                        return;
                    }

                    emailStatus.textContent = 'Checking...';
                    emailStatus.className = 'text-[10px] font-bold uppercase tracking-wider text-slate-500';

                    checkEmailTimeout = setTimeout(() => {
                        fetch('actions/check_email.php?email=' + encodeURIComponent(val))
                            .then(res => res.json())
                            .then(data => {
                                if (data.success && data.available) {
                                    emailStatus.textContent = 'Available';
                                    emailStatus.className = 'text-[10px] font-bold uppercase tracking-wider text-emerald-600';
                                    emailInput.classList.add('border-emerald-500');
                                    emailInput.classList.remove('border-rose-500');
                                    isEmailValid = true;
                                } else {
                                    emailStatus.textContent = 'Taken';
                                    emailStatus.className = 'text-[10px] font-bold uppercase tracking-wider text-rose-600';
                                    emailInput.classList.add('border-rose-500');
                                    emailInput.classList.remove('border-emerald-500');
                                    isEmailValid = false;
                                }
                            });
                    }, 500);
                });
            }

            function updateChecklistItem(id, isValid) {
                const el = document.getElementById(id);
                if (!el) return;
                const icon = el.querySelector('span');
                if (isValid) {
                    el.classList.add('text-emerald-600');
                    el.classList.remove('text-slate-500');
                    icon.textContent = 'check_circle';
                } else {
                    el.classList.add('text-slate-500');
                    el.classList.remove('text-emerald-600');
                    icon.textContent = 'radio_button_unchecked';
                }
            }

            let isPasswordValid = false;
            
            if (passInput) {
                passInput.addEventListener('input', function() {
                    const val = this.value;
                    const len = val.length >= 8;
                    const upper = /[A-Z]/.test(val);
                    const lower = /[a-z]/.test(val);
                    const num = /[0-9]/.test(val);
                    const spec = /[^A-Za-z0-9]/.test(val);
                    
                    updateChecklistItem('req-length', len);
                    updateChecklistItem('req-upper', upper);
                    updateChecklistItem('req-lower', lower);
                    updateChecklistItem('req-num', num);
                    updateChecklistItem('req-special', spec);
                    
                    isPasswordValid = len && upper && lower && num && spec;
                    
                    // Trigger confirm password check if it has a value
                    if (confirmInput.value.length > 0) {
                        confirmInput.dispatchEvent(new Event('input'));
                    }
                });
            }

            let isConfirmValid = false;

            if (confirmInput) {
                confirmInput.addEventListener('input', function() {
                    if (this.value.length === 0) {
                        confirmStatus.textContent = '';
                        isConfirmValid = false;
                        this.classList.remove('border-emerald-500', 'border-rose-500');
                        return;
                    }

                    if (this.value === passInput.value) {
                        confirmStatus.textContent = 'Matches';
                        confirmStatus.className = 'text-[10px] font-bold uppercase tracking-wider text-emerald-600';
                        this.classList.add('border-emerald-500');
                        this.classList.remove('border-rose-500');
                        isConfirmValid = true;
                    } else {
                        confirmStatus.textContent = 'Mismatch';
                        confirmStatus.className = 'text-[10px] font-bold uppercase tracking-wider text-rose-600';
                        this.classList.add('border-rose-500');
                        this.classList.remove('border-emerald-500');
                        isConfirmValid = false;
                    }
                });
            }

            if (signupForm) {
                signupForm.addEventListener('submit', function(e) {
                    if (!isPasswordValid) {
                        e.preventDefault();
                        alert('Please ensure your password meets all requirements.');
                        return false;
                    }
                    if (!isConfirmValid) {
                        e.preventDefault();
                        alert('Passwords do not match.');
                        return false;
                    }
                    if (!isUsernameValid) {
                        e.preventDefault();
                        alert('Please choose an available username.');
                        return false;
                    }
                    if (!isEmailValid) {
                        e.preventDefault();
                        alert('This email address is already registered. Please use a different email.');
                        return false;
                    }
                });
            }
        });

        // ─────────────────────────────────────────────────────────────────
        // HIDDEN ADMIN RECOVERY LINK — secret reveal mechanism
        // Trigger: Ctrl + Shift + A  OR  triple-click on copyright text
        // ─────────────────────────────────────────────────────────────────
        (function() {
            const wrapper = document.getElementById('adminRecoveryWrapper');
            const countdown = document.getElementById('adminRecoveryCountdown');
            const copyright = document.getElementById('copyrightText');
            let hideTimer = null;
            let countdownTimer = null;
            let secondsLeft = 0;
            let clickCount = 0;
            let clickTimer = null;

            function showRecoveryLink() {
                if (!wrapper) return;
                // Clear any existing auto-hide
                clearTimeout(hideTimer);
                clearInterval(countdownTimer);

                wrapper.style.maxHeight = '80px';
                wrapper.style.opacity = '1';
                wrapper.style.pointerEvents = 'auto';

                secondsLeft = 15;
                countdown.textContent = 'Link visible for ' + secondsLeft + 's';

                countdownTimer = setInterval(function() {
                    secondsLeft--;
                    if (secondsLeft > 0) {
                        countdown.textContent = 'Link visible for ' + secondsLeft + 's';
                    } else {
                        clearInterval(countdownTimer);
                        hideRecoveryLink();
                    }
                }, 1000);

                hideTimer = setTimeout(hideRecoveryLink, 15000);
            }

            function hideRecoveryLink() {
                if (!wrapper) return;
                clearTimeout(hideTimer);
                clearInterval(countdownTimer);
                wrapper.style.maxHeight = '0';
                wrapper.style.opacity = '0';
                wrapper.style.pointerEvents = 'none';
                countdown.textContent = '';
            }

            // Keyboard shortcut: Ctrl + Shift + A
            document.addEventListener('keydown', function(e) {
                if (e.ctrlKey && e.shiftKey && e.key === 'A') {
                    e.preventDefault();
                    showRecoveryLink();
                }
            });

            // Triple-click on copyright text
            if (copyright) {
                copyright.addEventListener('click', function() {
                    clickCount++;
                    clearTimeout(clickTimer);
                    clickTimer = setTimeout(function() { clickCount = 0; }, 600);
                    if (clickCount >= 3) {
                        clickCount = 0;
                        showRecoveryLink();
                    }
                });
            }
        })();

        // 3D Flip Animation Logic
        let isFlipped = false;
        function updateFlipContainerHeight() {
            const container = document.getElementById('flip-container');
            const loginPanel = document.getElementById('loginPanel');
            const signupPanel = document.getElementById('signupPanel');
            if (!container || !loginPanel || !signupPanel) return;

            const activePanel = isFlipped ? signupPanel : loginPanel;
            const height = activePanel.scrollHeight;

            if (height > 0) {
                container.style.height = height + 'px';
            }
        }

        function flipCard(instant) {
            const container = document.getElementById('flip-container');
            const loginPanel = document.getElementById('loginPanel');
            const signupPanel = document.getElementById('signupPanel');
            
            if (!container) return;
            
            isFlipped = !isFlipped;
            updateFlipContainerHeight();
            
            if (instant) {
                container.style.transition = 'none';
                container.style.transform = isFlipped ? 'rotateY(180deg)' : 'rotateY(0deg)';
                if (isFlipped) {
                    signupPanel.style.zIndex = '10';
                    loginPanel.style.zIndex = '1';
                } else {
                    loginPanel.style.zIndex = '10';
                    signupPanel.style.zIndex = '1';
                }
                setTimeout(() => {
                    container.style.transition = '';
                    updateFlipContainerHeight();
                }, 50);
                return;
            }
            
            if (isFlipped) {
                container.style.transform = 'rotateY(180deg)';
                setTimeout(() => {
                    signupPanel.style.zIndex = '10';
                    loginPanel.style.zIndex = '1';
                    updateFlipContainerHeight();
                }, 350);
            } else {
                container.style.transform = 'rotateY(0deg)';
                setTimeout(() => {
                    loginPanel.style.zIndex = '10';
                    signupPanel.style.zIndex = '1';
                    updateFlipContainerHeight();
                }, 350);
            }

            // Smooth scroll right panel to top on mobile so the flipped form header is immediately visible
            const rightPanel = container.closest('.overflow-y-auto') || window;
            if (rightPanel.scrollTo) {
                rightPanel.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }

        // Initialize container height on load & resize
        window.addEventListener('load', updateFlipContainerHeight);
        window.addEventListener('resize', () => {
            updateFlipContainerHeight();
            setTimeout(updateFlipContainerHeight, 150);
        });
        document.addEventListener('DOMContentLoaded', updateFlipContainerHeight);

        // Keep container height accurate while user is typing in forms (e.g. password checklist changes)
        const flipObsTarget = document.getElementById('flip-container');
        if (flipObsTarget && window.ResizeObserver) {
            const ro = new ResizeObserver(() => {
                updateFlipContainerHeight();
            });
            const lp = document.getElementById('loginPanel');
            const sp = document.getElementById('signupPanel');
            if (lp) ro.observe(lp);
            if (sp) ro.observe(sp);
        }

        // Auto flip if mode=signup or tab=signup or action=signup in query string
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('mode') === 'signup' || urlParams.get('tab') === 'signup' || urlParams.get('action') === 'signup') {
            flipCard(true);
        }
    </script>
    <script src="assets/js/app.js"></script>
</body>
</html>
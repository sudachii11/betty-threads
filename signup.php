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
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Betty Threads - Sign Up</title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png" />
    <link rel="shortcut icon" href="assets/images/favicon.png" type="image/x-icon" />
    <link rel="apple-touch-icon" href="assets/images/favicon.png" />

    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>

    <link
        href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet"
    />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />

    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        primary: "#006c49",
                        "primary-container": "#10b981",
                        secondary: "#545f73",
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
            background-color: #f7f9fb;
            background-image: radial-gradient(#bbcabf 0.5px, transparent 0.5px);
            background-size: 16px 16px;
            opacity: 0.4;
        }

        .cta-gradient {
            background: #10b981;
        }
    </style>
</head>
<body class="bg-background font-body text-on-surface min-h-screen flex flex-col">

    <!-- SIGNUP SKELETON LOADER -->
    <div id="signupSkeletonLoader" class="page-skeleton-overlay fixed inset-0 z-[9999] bg-[#f8fafc] dark:bg-[#0f172a] flex items-center justify-center p-6 pointer-events-none select-none" aria-hidden="true">
        <div class="w-full max-w-[520px] bg-white dark:bg-[#111827] rounded-[2rem] border border-slate-200/60 dark:border-slate-800/80 shadow-xl p-8 sm:p-12 space-y-6">
            <div class="space-y-2">
                <div class="w-36 h-8 rounded-xl skeleton-shimmer"></div>
                <div class="w-52 h-4 rounded-md skeleton-shimmer"></div>
            </div>

            <!-- 5 Form Inputs Shimmer -->
            <div class="space-y-4 pt-2">
                <div class="space-y-1.5">
                    <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                    <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                </div>
                <div class="space-y-1.5">
                    <div class="w-28 h-4 rounded skeleton-shimmer"></div>
                    <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                </div>
                <div class="space-y-1.5">
                    <div class="w-32 h-4 rounded skeleton-shimmer"></div>
                    <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                </div>
                <div class="space-y-1.5">
                    <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                    <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                </div>
                <div class="space-y-1.5">
                    <div class="w-36 h-4 rounded skeleton-shimmer"></div>
                    <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                </div>
            </div>

            <!-- Terms Checkbox Shimmer -->
            <div class="flex items-center gap-3 pt-1">
                <div class="w-5 h-5 rounded-md skeleton-shimmer shrink-0"></div>
                <div class="w-3/4 h-4 rounded skeleton-shimmer"></div>
            </div>

            <!-- Submit Button Shimmer -->
            <div class="h-12 w-full rounded-2xl skeleton-shimmer pt-2"></div>

            <!-- Login Link Shimmer -->
            <div class="w-48 h-4 rounded-md mx-auto skeleton-shimmer pt-3"></div>
        </div>
    </div>
    <script>
        (function(){
            var dismissed = false;
            function dismissSignupSkeleton(){
                if (dismissed) return;
                var el = document.getElementById('signupSkeletonLoader');
                if (el && !el.classList.contains('skeleton-fade-out')) {
                    el.classList.add('skeleton-fade-out');
                    setTimeout(function(){
                        if (el && el.parentNode) el.parentNode.removeChild(el);
                    }, 350);
                }
                dismissed = true;
            }

            if (document.readyState === 'complete' || document.readyState === 'interactive') {
                setTimeout(dismissSignupSkeleton, 180);
            } else {
                window.addEventListener('DOMContentLoaded', function(){
                    setTimeout(dismissSignupSkeleton, 180);
                });
                window.addEventListener('load', function(){
                    setTimeout(dismissSignupSkeleton, 180);
                });
            }
            setTimeout(dismissSignupSkeleton, 1800);
        })();
    </script>
    <main class="flex-grow flex items-center justify-center p-6 relative overflow-hidden">
        <div class="absolute inset-0 textile-texture pointer-events-none"></div>

        <div class="w-full max-w-[520px] bg-white rounded-[2rem] shadow-lg p-10 md:p-14 z-10">
            <div class="mb-8">
                <h2 class="font-headline text-3xl font-extrabold text-on-surface mb-2">Sign Up</h2>
                <p class="text-secondary text-sm">Create your customer account.</p>
            </div>

            <?php if (isset($_GET['message'])): ?>
                <!-- Popup Toast for Error/Success Messages -->
                <div id="signupPopup" class="fixed top-4 right-4 z-[9999] p-4 rounded-2xl shadow-2xl flex items-start gap-4 max-w-sm animate-in fade-in slide-in-from-top-5 duration-300 <?= ($_GET['type'] ?? '') === 'error' ? 'bg-red-50 border border-red-200' : 'bg-emerald-50 border border-emerald-200' ?>">
                    <div class="<?= ($_GET['type'] ?? '') === 'error' ? 'text-red-500' : 'text-emerald-500' ?> mt-0.5">
                        <?php if (($_GET['type'] ?? '') === 'error'): ?>
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        <?php else: ?>
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1">
                        <h4 class="font-bold text-sm <?= ($_GET['type'] ?? '') === 'error' ? 'text-red-900' : 'text-emerald-900' ?>">
                            <?= ($_GET['type'] ?? '') === 'error' ? 'Account Creation Failed' : 'Success' ?>
                        </h4>
                        <p class="text-xs <?= ($_GET['type'] ?? '') === 'error' ? 'text-red-700' : 'text-emerald-700' ?> mt-1 font-medium leading-relaxed">
                            <?= e($_GET['message']) ?>
                        </p>
                    </div>
                    <button onclick="document.getElementById('signupPopup').remove()" class="<?= ($_GET['type'] ?? '') === 'error' ? 'text-red-400 hover:text-red-600' : 'text-emerald-400 hover:text-emerald-600' ?> transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <script>
                    setTimeout(() => {
                        const popup = document.getElementById('signupPopup');
                        if (popup) {
                            popup.classList.add('opacity-0', 'translate-y-[-10px]');
                            setTimeout(() => popup.remove(), 300);
                        }
                    }, 5000);
                </script>
            <?php endif; ?>

            <!-- Google Sign-in -->
            <a href="actions/google_login.php" class="flex items-center justify-center w-full py-4 rounded-xl text-secondary font-bold bg-white border border-gray-200 hover:bg-gray-50 hover:shadow-md transition gap-3 mb-6">
                <svg class="w-5 h-5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/><path d="M1 1h22v22H1z" fill="none"/></svg>
                Continue with Google
            </a>

            <!-- Divider -->
            <div class="flex items-center gap-3 text-secondary text-xs font-semibold mb-6">
                <div class="flex-1 h-px bg-gray-200"></div>
                OR SIGN UP WITH EMAIL
                <div class="flex-1 h-px bg-gray-200"></div>
            </div>

            <!-- Manual Sign-up Form -->
            <form id="signupForm" action="actions/signup.php" method="POST" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-secondary mb-1">Full Name</label>
                    <input
                        type="text"
                        name="full_name"
                        required
                        value="<?= e($_GET['full_name'] ?? '') ?>"
                        class="w-full p-4 rounded-xl bg-gray-100 outline-none border border-transparent focus:border-primary focus:ring-0"
                        placeholder="e.g. Juan Dela Cruz"
                    />
                </div>

                <div>
                    <label class="block text-xs font-bold text-secondary mb-1">Username</label>
                    <input
                        type="text"
                        name="username"
                        required
                        value="<?= e($_GET['username'] ?? '') ?>"
                        class="w-full p-4 rounded-xl bg-gray-100 outline-none border border-transparent focus:border-primary focus:ring-0"
                        placeholder="e.g. juandc"
                    />
                </div>

                <div>
                    <label class="block text-xs font-bold text-secondary mb-1">Email Address</label>
                    <input
                        type="email"
                        name="email"
                        required
                        value="<?= e($_GET['email'] ?? '') ?>"
                        class="w-full p-4 rounded-xl bg-gray-100 outline-none border border-transparent focus:border-primary focus:ring-0"
                        placeholder="you@example.com"
                    />
                </div>

                <div>
                    <label class="block text-xs font-bold text-secondary mb-1">Password</label>
                    <div class="relative">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            minlength="8"
                            pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#\$%\^&\*()_\+\-=\[\]{};':\\|,.\<\>\/\?]).{8,}"
                            title="Must contain at least 8 characters, including 1 uppercase, 1 lowercase, 1 number, and 1 special character."
                            class="w-full p-4 rounded-xl bg-gray-100 outline-none border border-transparent focus:border-primary focus:ring-0 pr-12"
                            placeholder="At least 8 characters (A-Z, a-z, 0-9, special)"
                        />
                        <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors toggle-password" data-target="password" tabindex="-1">
                            <span class="material-symbols-outlined text-[20px]">visibility</span>
                        </button>
                    </div>
                    <ul class="text-[11px] text-secondary mt-2 space-y-1 pl-4 list-disc">
                        <li>Minimum of 8 characters</li>
                        <li>At least 1 uppercase letter (A-Z)</li>
                        <li>At least 1 lowercase letter (a-z)</li>
                        <li>At least 1 number (0-9)</li>
                        <li>At least 1 special character (! @ # $ % etc.)</li>
                    </ul>
                </div>

                <div>
                    <label class="block text-xs font-bold text-secondary mb-1">Confirm Password</label>
                    <div class="relative">
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            required
                            minlength="8"
                            pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#\$%\^&\*()_\+\-=\[\]{};':\\|,.\<\>\/\?]).{8,}"
                            title="Must contain at least 8 characters, including 1 uppercase, 1 lowercase, 1 number, and 1 special character."
                            class="w-full p-4 rounded-xl bg-gray-100 outline-none border border-transparent focus:border-primary focus:ring-0 pr-12"
                            placeholder="Re-enter your password"
                        />
                        <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors toggle-password" data-target="confirm_password" tabindex="-1">
                            <span class="material-symbols-outlined text-[20px]">visibility</span>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full py-4 rounded-xl text-white font-bold cta-gradient hover:opacity-95 transition mt-2">
                    Create Account
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-sm text-secondary">
                    Already have an account?
                    <a href="login.php" class="font-bold text-primary hover:underline">Login</a>
                </p>
            </div>
        </div>
    </main>
<script>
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

    const signupForm = document.getElementById('signupForm');
    if (signupForm) {
        signupForm.addEventListener('submit', function(e) {
            const passInput = document.getElementById('password');
            const confirmInput = document.getElementById('confirm_password');
            
            if (passInput) {
                const pass = passInput.value;
                const confirmPass = confirmInput ? confirmInput.value : '';
                
                if (pass) {
                    const regex = /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#\$%\^&\*()_\+\-=\[\]{};':\\|,.\<\>\/\?]).{8,}$/;
                    if (!regex.test(pass)) {
                        e.preventDefault();
                        alert('Password must contain at least 8 characters, including 1 uppercase, 1 lowercase, 1 number, and 1 special character.');
                        return false;
                    }
                    if (confirmPass && pass !== confirmPass) {
                        e.preventDefault();
                        alert('Passwords do not match.');
                        return false;
                    }
                }
            }
        });
    }
</script>
<script src="assets/js/app.js"></script>
</body>
</html>
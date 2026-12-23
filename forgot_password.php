<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Betty Threads - Forgot Password</title>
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

    <style>
        .cta-gradient {
            background: #EC1760;
        }
        .cta-gradient:hover {
            background: #d61355;
        }
    </style>
</head>

<body class="bg-background font-body text-on-surface min-h-screen flex items-center justify-center p-4 md:p-6">

    <div class="w-full max-w-[500px] bg-white rounded-[2rem] shadow-lg p-6 md:p-10 lg:p-14">

        <div class="mb-8 md:mb-10">
            <h2 class="font-headline text-2xl md:text-3xl font-extrabold text-on-surface mb-2">
                Reset Password
            </h2>
            <p class="text-secondary text-sm md:text-base">
                Enter your username or email and set a new password.
            </p>
        </div>

        <?php if (isset($_GET['message'])): ?>
            <div class="mb-6 px-4 md:px-5 py-3 md:py-4 rounded-xl text-sm md:text-base font-semibold <?= ($_GET['type'] ?? '') === 'error' ? 'bg-error-container text-red-800' : 'bg-green-100 text-green-800' ?>">
                <?= e($_GET['message']) ?>
            </div>
        <?php endif; ?>

        <form id="forgotPasswordForm" method="post" action="actions/reset_password.php" class="space-y-4 md:space-y-5">

            <div>
                <label class="block text-xs font-bold text-secondary mb-1">
                    Username / Email
                </label>
                <input
                    type="text"
                    name="account"
                    required
                    placeholder="Enter your username or email"
                    class="w-full p-3 md:p-4 rounded-xl bg-gray-100 outline-none border border-transparent focus:border-primary focus:ring-0"
                />
            </div>

            <div>
                <label class="block text-xs font-bold text-secondary mb-1">
                    New Password
                </label>
                <div class="relative">
                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
                        required
                        minlength="8"
                        pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#\$%\^&\*()_\+\-=\[\]{};':\\|,.\<\>\/\?]).{8,}"
                        title="Must contain at least 8 characters, including 1 uppercase, 1 lowercase, 1 number, and 1 special character."
                        placeholder="At least 8 characters (A-Z, a-z, 0-9, special)"
                        class="w-full p-3 md:p-4 rounded-xl bg-gray-100 outline-none border border-transparent focus:border-primary focus:ring-0 pr-12"
                    />
                    <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors toggle-password" data-target="new_password" tabindex="-1">
                        <span class="material-symbols-outlined text-[20px]">visibility</span>
                    </button>
                </div>
                <ul id="passwordValidationList" class="text-xs text-secondary mt-2.5 space-y-1.5 pl-0.5">
                    <li id="rule-length" class="flex items-center gap-2 transition-colors duration-200 text-slate-500">
                        <span class="material-symbols-outlined text-[16px] text-slate-400 rule-icon transition-colors">radio_button_unchecked</span>
                        <span>Minimum of 8 characters</span>
                    </li>
                    <li id="rule-upper" class="flex items-center gap-2 transition-colors duration-200 text-slate-500">
                        <span class="material-symbols-outlined text-[16px] text-slate-400 rule-icon transition-colors">radio_button_unchecked</span>
                        <span>At least 1 uppercase letter (A-Z)</span>
                    </li>
                    <li id="rule-lower" class="flex items-center gap-2 transition-colors duration-200 text-slate-500">
                        <span class="material-symbols-outlined text-[16px] text-slate-400 rule-icon transition-colors">radio_button_unchecked</span>
                        <span>At least 1 lowercase letter (a-z)</span>
                    </li>
                    <li id="rule-number" class="flex items-center gap-2 transition-colors duration-200 text-slate-500">
                        <span class="material-symbols-outlined text-[16px] text-slate-400 rule-icon transition-colors">radio_button_unchecked</span>
                        <span>At least 1 number (0-9)</span>
                    </li>
                    <li id="rule-special" class="flex items-center gap-2 transition-colors duration-200 text-slate-500">
                        <span class="material-symbols-outlined text-[16px] text-slate-400 rule-icon transition-colors">radio_button_unchecked</span>
                        <span>At least 1 special character (! @ # $ % etc.)</span>
                    </li>
                </ul>
            </div>

            <div>
                <label class="block text-xs font-bold text-secondary mb-1">
                    Confirm New Password
                </label>
                <div class="relative">
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        required
                        minlength="8"
                        pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#\$%\^&\*()_\+\-=\[\]{};':\\|,.\<\>\/\?]).{8,}"
                        title="Must contain at least 8 characters, including 1 uppercase, 1 lowercase, 1 number, and 1 special character."
                        placeholder="Confirm your new password"
                        class="w-full p-3 md:p-4 rounded-xl bg-gray-100 outline-none border border-transparent focus:border-primary focus:ring-0 pr-12"
                    />
                    <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors toggle-password" data-target="confirm_password" tabindex="-1">
                        <span class="material-symbols-outlined text-[20px]">visibility</span>
                    </button>
                </div>
            </div>

            <button
                type="submit"
                class="w-full py-3 md:py-4 rounded-xl text-white font-bold cta-gradient transition shadow-lg shadow-[#EC1760]/20"
            >
                Update Password
            </button>

        </form>

        <div class="mt-5 md:mt-6 text-center">
            <a href="login.php" class="text-sm md:text-base font-bold hover:underline" style="color: #EC1760;">
                Back to Login
            </a>
        </div>

    </div>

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

    // ── Real-Time Password Format Validator ──
    const newPwdInput = document.getElementById('new_password');
    const confirmPwdInput = document.getElementById('confirm_password');

    const rules = {
        length:  { el: document.getElementById('rule-length'),  test: val => val.length >= 8 },
        upper:   { el: document.getElementById('rule-upper'),   test: val => /[A-Z]/.test(val) },
        lower:   { el: document.getElementById('rule-lower'),   test: val => /[a-z]/.test(val) },
        number:  { el: document.getElementById('rule-number'),  test: val => /[0-9]/.test(val) },
        special: { el: document.getElementById('rule-special'), test: val => /[!@#\$%\^&\*()_\+\-=\[\]{};':\\|,.\<\>\/\?]/.test(val) }
    };

    function updatePasswordRequirements() {
        if (!newPwdInput) return;
        const val = newPwdInput.value;
        let allValid = true;

        for (const [key, rule] of Object.entries(rules)) {
            if (!rule.el) continue;
            const valid = val.length > 0 && rule.test(val);
            if (!valid) allValid = false;

            const icon = rule.el.querySelector('.rule-icon');
            if (valid) {
                rule.el.classList.remove('text-slate-500');
                rule.el.classList.add('text-emerald-600', 'font-semibold');
                if (icon) {
                    icon.textContent = 'check_circle';
                    icon.classList.remove('text-slate-400');
                    icon.classList.add('text-emerald-500');
                }
            } else {
                rule.el.classList.remove('text-emerald-600', 'font-semibold');
                rule.el.classList.add('text-slate-500');
                if (icon) {
                    icon.textContent = 'radio_button_unchecked';
                    icon.classList.remove('text-emerald-500');
                    icon.classList.add('text-slate-400');
                }
            }
        }

        // Optional input border feedback
        if (val.length > 0) {
            if (allValid) {
                newPwdInput.classList.remove('border-transparent', 'border-red-400');
                newPwdInput.classList.add('border-emerald-500', 'bg-emerald-50/30');
            } else {
                newPwdInput.classList.remove('border-emerald-500', 'bg-emerald-50/30');
                newPwdInput.classList.add('border-slate-300');
            }
        } else {
            newPwdInput.classList.remove('border-emerald-500', 'border-red-400', 'border-slate-300', 'bg-emerald-50/30');
            newPwdInput.classList.add('border-transparent');
        }
    }

    if (newPwdInput) {
        newPwdInput.addEventListener('input', updatePasswordRequirements);
        // Run once on load if browser auto-filled
        updatePasswordRequirements();
    }

    const form = document.getElementById('forgotPasswordForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const p1 = document.getElementById('new_password') ? document.getElementById('new_password').value : '';
            const p2 = document.getElementById('confirm_password') ? document.getElementById('confirm_password').value : '';
            
            if (p1) {
                const regex = /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#\$%\^&\*()_\+\-=\[\]{};':\\|,.\<\>\/\?]).{8,}$/;
                if (!regex.test(p1)) {
                    e.preventDefault();
                    alert('Password must contain at least 8 characters, including 1 uppercase, 1 lowercase, 1 number, and 1 special character.');
                    return false;
                }
            }
            
            if (p1 !== p2) {
                e.preventDefault();
                alert('Passwords do not match.');
                return false;
            }
        });
    }
</script>
<script src="assets/js/app.js"></script>
</body>
</html>
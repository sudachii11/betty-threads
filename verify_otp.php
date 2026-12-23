<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Process OTP submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'verify';
    $pending = $_SESSION['pending_user'] ?? null;

    if (!$pending) {
        header('Location: signup.php?message=' . urlencode('No pending registration found.') . '&type=error');
        exit;
    }

    if ($action === 'resend') {
        $otp = sprintf('%06d', random_int(0, 999999));
        $_SESSION['pending_user']['otp'] = $otp;
        $_SESSION['pending_user']['otp_expires'] = time() + 600; // 10 minutes

        send_otp_email($pending['email'], $otp);

        header('Location: verify_otp.php?message=' . urlencode('A new OTP has been sent to your email.') . '&type=success');
        exit;
    }

    // Process verify action
    $inputOtp = trim($_POST['otp'] ?? '');

    if (time() > $pending['otp_expires']) {
        unset($_SESSION['pending_user']);
        header('Location: signup.php?message=' . urlencode('OTP expired. Please register again.') . '&type=error');
        exit;
    }

    if ($inputOtp !== $pending['otp']) {
        header('Location: verify_otp.php?message=' . urlencode('Invalid OTP code.') . '&type=error');
        exit;
    }

    // OTP correct – create user record
    $stmt = $pdo->prepare("
        INSERT INTO users (full_name, username, email, password_hash, user_type, role, avatar_url)
        VALUES (?, ?, ?, ?, 'customer', 'Customer', NULL)
    ");
    $stmt->execute([$pending['full_name'], $pending['username'], $pending['email'], $pending['password_hash']]);

    // Clean up session
    unset($_SESSION['pending_user']);
    header('Location: login.php?message=' . urlencode('Account created successfully. Please log in.') . '&type=success');
    exit;
}
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Betty Threads - Verify Email OTP</title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png" />
    <link rel="shortcut icon" href="assets/images/favicon.png" type="image/x-icon" />
    <link rel="apple-touch-icon" href="assets/images/favicon.png" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        primary: "#e91e63",
                        secondary: "#9c27b0",
                        tertiary: "#00bcd4",
                        surface: "#f7f9fb",
                        background: "#f7f9fb"
                    },
                    fontFamily: {
                        headline: ["Manrope"],
                        body: ["Inter"]
                    }
                }
            }
        };
    </script>
    <style>
        .textile-texture {
            background-color: #f7f9fb;
            background-image: radial-gradient(#bbcabf 0.5px, transparent 0.5px);
            background-size: 16px 16px;
            opacity: 0.15;
        }
        .cta-gradient {
            background: linear-gradient(135deg, #e91e63 0%, #9c27b0 100%);
            box-shadow: 0 4px 15px rgba(233, 30, 99, 0.3);
        }
        /* OTP Input hide arrows */
        input[type=number]::-webkit-inner-spin-button, 
        input[type=number]::-webkit-outer-spin-button { 
            -webkit-appearance: none; 
            margin: 0; 
        }
    </style>
</head>
<body class="bg-slate-50 font-body text-slate-900 min-h-screen flex items-center justify-center m-0 p-0">
    <div class="absolute inset-0 textile-texture pointer-events-none z-0"></div>
    
    <div class="relative z-10 w-full max-w-md p-6">
        <div class="bg-white rounded-[2rem] shadow-2xl p-8 md:p-10 border border-slate-100 relative overflow-hidden">
            <!-- Decorative blur -->
            <div class="absolute -top-20 -right-20 w-40 h-40 bg-primary/10 rounded-full blur-3xl"></div>
            
            <div class="text-center mb-8 relative z-10">
                <div class="w-16 h-16 bg-pink-50 rounded-full flex items-center justify-center mx-auto mb-4 border border-pink-100">
                    <span class="material-symbols-outlined text-primary text-3xl">mark_email_read</span>
                </div>
                <h2 class="font-headline text-3xl font-black text-slate-900 tracking-tight mb-2">Verify Email</h2>
                
                <?php
                    $emailStr = $_SESSION['pending_user']['email'] ?? 'your email';
                    $parts = explode('@', $emailStr);
                    if (count($parts) === 2 && strlen($parts[0]) > 2) {
                        $masked = substr($parts[0], 0, 2) . str_repeat('*', strlen($parts[0]) - 2) . '@' . $parts[1];
                    } else {
                        $masked = $emailStr;
                    }
                ?>
                <p class="text-slate-500 text-sm font-medium leading-relaxed">
                    We sent a 6-digit verification code to<br>
                    <span class="font-bold text-slate-800"><?= e($emailStr) ?></span>
                </p>
            </div>

            <?php if (isset($_GET['message'])): ?>
                <div class="mb-6 px-4 py-3 rounded-xl flex items-center gap-3 text-sm font-bold <?= ($_GET['type'] ?? '') === 'error' ? 'bg-rose-50 text-rose-600 border border-rose-100' : 'bg-emerald-50 text-emerald-600 border border-emerald-100' ?>">
                    <span class="material-symbols-outlined text-lg"><?= ($_GET['type'] ?? '') === 'error' ? 'error' : 'check_circle' ?></span>
                    <?= e($_GET['message']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="otpForm" class="relative z-10">
                <input type="hidden" name="action" value="verify">
                <input type="hidden" name="otp" id="finalOtp" value="">
                
                <div class="grid grid-cols-6 gap-2 sm:gap-3 mb-8" id="otpContainer">
                    <input type="number" class="w-full h-12 sm:h-14 md:h-16 text-center text-lg sm:text-xl font-black text-slate-900 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all outline-none" maxlength="1" autofocus>
                    <input type="number" class="w-full h-12 sm:h-14 md:h-16 text-center text-lg sm:text-xl font-black text-slate-900 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all outline-none" maxlength="1">
                    <input type="number" class="w-full h-12 sm:h-14 md:h-16 text-center text-lg sm:text-xl font-black text-slate-900 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all outline-none" maxlength="1">
                    <input type="number" class="w-full h-12 sm:h-14 md:h-16 text-center text-lg sm:text-xl font-black text-slate-900 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all outline-none" maxlength="1">
                    <input type="number" class="w-full h-12 sm:h-14 md:h-16 text-center text-lg sm:text-xl font-black text-slate-900 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all outline-none" maxlength="1">
                    <input type="number" class="w-full h-12 sm:h-14 md:h-16 text-center text-lg sm:text-xl font-black text-slate-900 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all outline-none" maxlength="1">
                </div>
                
                <button type="submit" id="submitVerify" class="w-full py-4 rounded-2xl text-white font-bold uppercase tracking-widest cta-gradient hover:scale-[1.01] active:scale-[0.98] transition-all text-xs disabled:opacity-50 disabled:cursor-not-allowed mb-6">
                    Verify Account
                </button>
            </form>

            <form method="POST" id="resendForm" class="text-center relative z-10">
                <input type="hidden" name="action" value="resend">
                <p class="text-sm font-medium text-slate-500">
                    Didn't receive the code? 
                    <button type="submit" id="resendBtn" class="font-bold text-primary hover:underline transition-colors disabled:text-slate-400 disabled:no-underline" disabled>
                        <span id="resendBtnText">Resend in <span id="resendCountdown">2:00</span></span>
                    </button>
                </p>
            </form>

            <div class="mt-8 text-center relative z-10 border-t border-slate-100 pt-6">
                <a href="login.php" class="inline-flex items-center gap-1 text-xs font-bold text-slate-400 hover:text-slate-600 uppercase tracking-widest transition-colors">
                    <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                    Back to Sign Up
                </a>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // --- OTP Input Logic ---
        const container = document.getElementById('otpContainer');
        const inputs = container.querySelectorAll('input');
        const finalOtp = document.getElementById('finalOtp');
        const form = document.getElementById('otpForm');

        inputs.forEach((input, index) => {
            input.addEventListener('input', (e) => {
                if (e.target.value.length > 1) {
                    e.target.value = e.target.value.slice(0, 1);
                }
                if (e.target.value.length === 1) {
                    if (index < inputs.length - 1) {
                        inputs[index + 1].focus();
                    }
                }
                updateFinalValue();
            });

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !e.target.value) {
                    if (index > 0) {
                        inputs[index - 1].focus();
                        inputs[index - 1].value = '';
                    }
                }
                updateFinalValue();
            });

            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const pastedData = e.clipboardData.getData('text').replace(/\D/g, '').slice(0, inputs.length);
                if (pastedData) {
                    pastedData.split('').forEach((char, i) => {
                        if (inputs[i]) {
                            inputs[i].value = char;
                        }
                    });
                    const focusIndex = Math.min(pastedData.length, inputs.length - 1);
                    inputs[focusIndex].focus();
                    updateFinalValue();
                }
            });
        });

        function updateFinalValue() {
            let val = '';
            inputs.forEach(i => val += i.value);
            finalOtp.value = val;
        }

        form.addEventListener('submit', (e) => {
            updateFinalValue();
            if (finalOtp.value.length !== 6) {
                e.preventDefault();
                alert('Please enter all 6 digits.');
            }
        });

        // --- Countdown Logic ---
        const btn = document.getElementById('resendBtn');
        const countdownEl = document.getElementById('resendCountdown');
        const COOLDOWN = 120; // seconds
        let remaining = COOLDOWN;

        const interval = setInterval(function() {
            remaining--;
            const m = Math.floor(remaining / 60);
            const s = remaining % 60;
            if (countdownEl) {
                countdownEl.textContent = m + ':' + String(s).padStart(2, '0');
            }

            if (remaining <= 0) {
                clearInterval(interval);
                btn.disabled = false;
                document.getElementById('resendBtnText').textContent = 'Resend Code Now';
            }
        }, 1000);
    });
    </script>
    <script src="assets/js/app.js"></script>
</body>
</html>

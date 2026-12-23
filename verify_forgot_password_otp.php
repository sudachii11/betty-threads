<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pending = $_SESSION['pending_forgot_password'] ?? null;
if (!$pending) {
    header('Location: forgot_password.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'verify';

    if ($action === 'resend') {
        $otp = sprintf('%06d', random_int(0, 999999));
        $_SESSION['pending_forgot_password']['otp'] = $otp;
        $_SESSION['pending_forgot_password']['otp_expires'] = time() + 600; // 10 minutes
        $_SESSION['pending_forgot_password']['attempts'] = 0;

        send_otp_email($pending['email'], $otp, $pending['full_name'] ?? 'Customer');

        header('Location: verify_forgot_password_otp.php?message=' . urlencode('A new verification code has been sent to your email.') . '&type=success');
        exit;
    }

    if ($action === 'cancel') {
        unset($_SESSION['pending_forgot_password']);
        header('Location: forgot_password.php');
        exit;
    }

    // Process verify action
    $inputOtp = trim($_POST['otp'] ?? '');

    // Check expiry (10 minutes)
    if (time() > ($pending['otp_expires'] ?? 0)) {
        unset($_SESSION['pending_forgot_password']);
        header('Location: forgot_password.php?message=' . urlencode('The verification code has expired. Please request a new password reset.') . '&type=error');
        exit;
    }

    // Rate-limit brute force attempts (max 5 attempts per OTP)
    $attempts = (int)($pending['attempts'] ?? 0) + 1;
    $_SESSION['pending_forgot_password']['attempts'] = $attempts;
    if ($attempts > 5) {
        unset($_SESSION['pending_forgot_password']);
        header('Location: forgot_password.php?message=' . urlencode('Too many incorrect verification attempts. For your security, this reset request has been cancelled. Please try again.') . '&type=error');
        exit;
    }

    if ($inputOtp === '' || $inputOtp !== $pending['otp']) {
        $remainingAttempts = 5 - $attempts;
        $errMsg = 'Invalid verification code. ' . ($remainingAttempts > 0 ? "You have {$remainingAttempts} attempt(s) remaining." : 'Please request a new code.');
        header('Location: verify_forgot_password_otp.php?message=' . urlencode($errMsg) . '&type=error');
        exit;
    }

    // Double-check password requirements and history in case of parallel changes
    $newPwd = $pending['new_password'];
    $val = validate_password($newPwd);
    if ($val !== true) {
        unset($_SESSION['pending_forgot_password']);
        header('Location: forgot_password.php?message=' . urlencode($val) . '&type=error');
        exit;
    }

    $userId = (int)$pending['user_id'];
    $historyCheck = check_password_history($pdo, $userId, $newPwd);
    if ($historyCheck !== true) {
        unset($_SESSION['pending_forgot_password']);
        header('Location: forgot_password.php?message=' . urlencode($historyCheck) . '&type=error');
        exit;
    }

    // 1. Fetch current hash before updating and save to password_history so it cannot be reused
    $currUser = fetch_one($pdo, "SELECT password_hash FROM users WHERE id = ? LIMIT 1", [$userId]);
    if ($currUser && !empty($currUser['password_hash'])) {
        record_password_history($pdo, $userId, $currUser['password_hash']);
    }

    // 2. Hash new password securely
    $hashed = password_hash($newPwd, PASSWORD_DEFAULT);

    // 3. Update user password, clear session_token to invalidate existing customer sessions
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, session_token = NULL, force_password_reset = 0 WHERE id = ?");
    $stmt->execute([$hashed, $userId]);

    // 4. Log security audit event
    log_audit($pdo, $userId, 'PASSWORD_RESET', 'Customer reset password via email OTP', 'Invalidated active sessions');

    // 5. Send confirmation notification email
    send_customer_email(
        $pending['email'],
        "Betty Threads: Password Reset Successful",
        "Hello " . htmlspecialchars($pending['full_name'] ?? 'Customer') . ",\n\nYour Betty Threads account password was reset successfully. For your security, any other active login sessions have been ended.\n\nIf you did not initiate this change, please contact our support team immediately."
    );

    // 6. Invalidate pending reset state and clear any active session
    unset($_SESSION['pending_forgot_password']);
    if (isset($_SESSION['user']['id']) && (int)$_SESSION['user']['id'] === $userId) {
        session_unset();
        session_destroy();
    }

    header('Location: login.php?message=' . urlencode('Password reset successful! Please log in with your new password.') . '&type=success');
    exit;
}
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Betty Threads - Verify Password Reset</title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png" />
    <link rel="shortcut icon" href="assets/images/favicon.png" type="image/x-icon" />
    <link rel="apple-touch-icon" href="assets/images/favicon.png" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        primary: "#EC1760",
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

    <div class="w-full max-w-[500px] bg-white rounded-[2rem] shadow-lg p-6 md:p-10 lg:p-12 relative">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-pink-50 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-pink-100 text-[#EC1760]">
                <span class="material-symbols-outlined text-3xl">mark_email_read</span>
            </div>
            <h2 class="font-headline text-2xl md:text-3xl font-extrabold text-on-surface mb-2">
                Verify Password Reset
            </h2>
            <?php
                $emailStr = $pending['email'] ?? '';
                $parts = explode('@', $emailStr);
                if (count($parts) === 2 && strlen($parts[0]) > 2) {
                    $maskedEmail = substr($parts[0], 0, 2) . str_repeat('*', max(3, strlen($parts[0]) - 2)) . '@' . $parts[1];
                } else {
                    $maskedEmail = $emailStr;
                }
            ?>
            <p class="text-secondary text-sm md:text-base leading-relaxed">
                Enter the 6-digit code sent to <strong class="text-slate-800"><?= e($maskedEmail) ?></strong> to confirm your new password.
            </p>
        </div>

        <?php if (isset($_GET['message'])): ?>
            <div class="mb-5 px-4 md:px-5 py-3 rounded-xl text-sm font-semibold <?= ($_GET['type'] ?? '') === 'error' ? 'bg-error-container text-red-800' : 'bg-green-100 text-green-800' ?>">
                <?= e($_GET['message']) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="verify">
            <div>
                <label class="block text-xs font-bold text-secondary mb-1">
                    6-Digit Verification Code (OTP)
                </label>
                <input
                    type="text"
                    name="otp"
                    pattern="\d{6}"
                    maxlength="6"
                    required
                    autofocus
                    autocomplete="one-time-code"
                    placeholder="Enter 6-digit code"
                    class="w-full p-3.5 md:p-4 text-center tracking-[0.35em] text-lg font-mono font-bold rounded-xl bg-gray-100 outline-none border border-transparent focus:border-[#EC1760] focus:ring-0"
                />
            </div>
            <button
                type="submit"
                class="w-full py-3.5 md:py-4 rounded-xl text-white font-bold cta-gradient transition shadow-lg shadow-[#EC1760]/20"
            >
                Confirm Password Reset
            </button>
        </form>

        <form method="POST" class="mt-4" id="resendForm">
            <input type="hidden" name="action" value="resend">
            <button
                type="submit"
                id="resendBtn"
                class="w-full py-3 rounded-xl font-bold bg-pink-50 text-slate-400 cursor-not-allowed transition text-sm"
                disabled
            >
                <span id="resendBtnText">Resend in <span id="resendCountdown">2:00</span></span>
            </button>
        </form>
        <script>
        (function() {
            const btn = document.getElementById('resendBtn');
            const countdownEl = document.getElementById('resendCountdown');
            const COOLDOWN = 120;
            let remaining = COOLDOWN;

            const interval = setInterval(function() {
                remaining--;
                const m = Math.floor(remaining / 60);
                const s = remaining % 60;
                if (countdownEl) countdownEl.textContent = m + ':' + String(s).padStart(2, '0');

                if (remaining <= 0) {
                    clearInterval(interval);
                    btn.disabled = false;
                    btn.classList.remove('text-slate-400', 'cursor-not-allowed');
                    btn.classList.add('text-[#EC1760]', 'hover:bg-pink-100');
                    document.getElementById('resendBtnText').textContent = 'Resend Code';
                }
            }, 1000);
        })();
        </script>

        <form method="POST" class="mt-4 text-center">
            <input type="hidden" name="action" value="cancel">
            <button type="submit" class="text-sm text-secondary hover:text-[#EC1760] underline transition font-medium">
                Cancel and return to Forgot Password
            </button>
        </form>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>

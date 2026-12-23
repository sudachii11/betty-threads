<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();
$user = current_user();
$userId = (int)($user['id'] ?? 0);

if (!in_array($user['user_type'] ?? '', ['customer', 'staff', 'admin'])) {
    header('Location: login.php?message=' . urlencode('Access denied.') . '&type=error');
    exit;
}

// Process OTP submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'verify';
    $pending = $_SESSION['pending_settings_action'] ?? null;

    if (!$pending) {
        header('Location: customer_settings.php?message=' . urlencode('No pending action found.') . '&type=error');
        exit;
    }

    if ($action === 'resend') {
        $otp = sprintf('%06d', random_int(0, 999999));
        $_SESSION['pending_settings_action']['otp'] = $otp;
        $_SESSION['pending_settings_action']['otp_expires'] = time() + 600; // 10 minutes

        send_otp_email($pending['email'], $otp);

        header('Location: verify_settings_otp.php?message=' . urlencode('A new OTP has been sent to your email.') . '&type=success');
        exit;
    }

    if ($action === 'cancel') {
        unset($_SESSION['pending_settings_action']);
        header('Location: customer_settings.php');
        exit;
    }

    // Process verify action
    $inputOtp = trim($_POST['otp'] ?? '');

    if (time() > $pending['otp_expires']) {
        unset($_SESSION['pending_settings_action']);
        header('Location: customer_settings.php?message=' . urlencode('OTP expired. Please try again.') . '&type=error');
        exit;
    }

    if ($inputOtp !== $pending['otp']) {
        header('Location: verify_settings_otp.php?message=' . urlencode('Invalid OTP code.') . '&type=error');
        exit;
    }

    // OTP correct – process pending action
    if ($pending['type'] === 'change_password') {
        $hashed = password_hash($pending['new_password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$hashed, $userId]);

        send_customer_email($pending['email'], "Betty Threads: Password Changed", "Your password has been changed successfully. If you did not make this change, please contact support immediately.");

        unset($_SESSION['pending_settings_action']);
        $redirectPage = ($user['user_type'] === 'staff' || $user['user_type'] === 'admin') ? 'staff_settings.php#security' : 'customer_settings.php#security';
        header('Location: ' . $redirectPage . '?message=' . urlencode('Password updated successfully.') . '&type=success');
        exit;
    } elseif ($pending['type'] === 'change_email') {
        // Validate again in case it got taken during OTP verification
        $emailExists = fetch_one($pdo, "SELECT id FROM users WHERE email = ? AND id != ?", [$pending['new_email'], $userId]);
        if ($emailExists) {
            unset($_SESSION['pending_settings_action']);
            header('Location: customer_settings.php?message=' . urlencode('Email address became unavailable.') . '&type=error');
            exit;
        }

        $stmt = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
        $stmt->execute([$pending['new_email'], $userId]);

        // Notify old email address
        send_customer_email($pending['old_email'], "Betty Threads: Email Changed", "Your email address has been changed successfully to " . $pending['new_email'] . ". If you did not make this change, please contact support immediately.");

        $_SESSION['user']['email'] = $pending['new_email'];

        // Invalidate old email verification/reset links (session based)
        if (isset($_SESSION['pending_forgot_password'])) {
            unset($_SESSION['pending_forgot_password']);
        }

        unset($_SESSION['pending_settings_action']);
        $redirectPage = ($user['user_type'] === 'staff' || $user['user_type'] === 'admin') ? 'staff_settings.php#email-settings' : 'customer_settings.php#email-settings';
        header('Location: ' . $redirectPage . '?message=' . urlencode('Email updated successfully.') . '&type=success');
        exit;
    } elseif ($pending['type'] === 'delete_account') {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);

        send_customer_email($pending['email'], "Betty Threads: Account Deleted", "Your account has been deleted successfully. We're sorry to see you go!");

        session_unset();
        session_destroy();

        header('Location: login.php?message=' . urlencode('Your account has been deleted.') . '&type=success&type_tab=customer');
        exit;
    }
}

$pending = $_SESSION['pending_settings_action'] ?? null;
if (!$pending) {
    header('Location: customer_settings.php');
    exit;
}
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Betty Threads - Verify Action</title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png" />
    <link rel="shortcut icon" href="assets/images/favicon.png" type="image/x-icon" />
    <link rel="apple-touch-icon" href="assets/images/favicon.png" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet" />
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: { extend: { colors: { primary: "#006c49", "primary-container": "#10b981", secondary: "#545f73", surface: "#f7f9fb", background: "#f7f9fb", error: "#ba1a1a", "error-container": "#ffdad6", "on-surface": "#191c1e", "on-primary": "#ffffff" }, fontFamily: { headline: ["Manrope"], body: ["Inter"], label: ["Inter"] } } }
        };
    </script>
    <style>
        .textile-texture { background-color: #f7f9fb; background-image: radial-gradient(#bbcabf 0.5px, transparent 0.5px); background-size: 16px 16px; opacity: 0.4; }
        .cta-gradient { background: #10b981; }
    </style>
</head>
<body class="bg-background font-body text-on-surface min-h-screen flex flex-col">
    <main class="flex-grow flex items-center justify-center p-6 relative overflow-hidden">
        <div class="absolute inset-0 textile-texture pointer-events-none"></div>
        <div class="w-full max-w-[520px] bg-white rounded-[2rem] shadow-lg p-10 md:p-14 z-10">
            <h2 class="font-headline text-3xl font-extrabold text-on-surface mb-2 text-center">
                <?php
                if ($pending['type'] === 'delete_account') {
                    echo 'Confirm Account Deletion';
                } elseif ($pending['type'] === 'change_email') {
                    echo 'Confirm Email Change';
                } else {
                    echo 'Confirm Password Change';
                }
                ?>
            </h2>
            <p class="text-center text-secondary mb-6">Enter the 6‑digit code we sent to your email to confirm this action.</p>
            <?php if (isset($_GET['message'])): ?>
                <div class="mb-4 px-5 py-3 rounded-xl font-semibold <?= ($_GET['type'] ?? '') === 'error' ? 'bg-error-container text-red-800' : 'bg-green-100 text-green-800' ?>">
                    <?= e($_GET['message']) ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="space-y-5">
                <input type="hidden" name="action" value="verify">
                <div>
                    <label class="block text-xs font-bold text-secondary mb-1">OTP Code</label>
                    <input type="text" name="otp" pattern="\d{6}" maxlength="6" required class="w-full p-4 rounded-xl bg-gray-100 outline-none border border-transparent focus:border-primary focus:ring-0" />
                </div>
                <button type="submit" class="w-full py-4 rounded-xl text-white font-bold <?= $pending['type'] === 'delete_account' ? 'bg-red-600' : 'cta-gradient' ?> hover:opacity-95 transition">Verify Action</button>
            </form>

            <form method="POST" class="mt-4" id="resendForm">
                <input type="hidden" name="action" value="resend">
                <button type="submit" id="resendBtn"
                    class="w-full py-3 rounded-xl font-bold bg-green-50 transition"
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

                btn.classList.add('text-gray-400', 'cursor-not-allowed');
                btn.classList.remove('text-primary', 'hover:bg-green-100');

                const interval = setInterval(function() {
                    remaining--;
                    const m = Math.floor(remaining / 60);
                    const s = remaining % 60;
                    countdownEl.textContent = m + ':' + String(s).padStart(2, '0');

                    if (remaining <= 0) {
                        clearInterval(interval);
                        btn.disabled = false;
                        btn.classList.remove('text-gray-400', 'cursor-not-allowed');
                        btn.classList.add('text-primary', 'hover:bg-green-100');
                        document.getElementById('resendBtnText').textContent = 'Resend OTP';
                    }
                }, 1000);
            })();
            </script>
            
            <form method="POST" class="mt-4 text-center">
                <input type="hidden" name="action" value="cancel">
                <button type="submit" class="text-sm text-secondary underline hover:text-primary transition">Cancel</button>
            </form>
        </div>
    </main>
    <script src="assets/js/app.js"></script>
</body>
</html>

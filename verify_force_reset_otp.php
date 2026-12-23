<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pending = $_SESSION['pending_force_reset_action'] ?? null;
if (!$pending) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'verify';

    if ($action === 'resend') {
        $otp = sprintf('%06d', random_int(0, 999999));
        $_SESSION['pending_force_reset_action']['otp'] = $otp;
        $_SESSION['pending_force_reset_action']['otp_expires'] = time() + 600;

        send_otp_email($pending['email'], $otp);
        header('Location: verify_force_reset_otp.php?message=' . urlencode('A new OTP has been sent to your email.') . '&type=success');
        exit;
    }

    if ($action === 'cancel') {
        unset($_SESSION['pending_force_reset_action']);
        header('Location: force_reset_password.php');
        exit;
    }

    $inputOtp = trim($_POST['otp'] ?? '');

    if (time() > $pending['otp_expires']) {
        unset($_SESSION['pending_force_reset_action']);
        header('Location: force_reset_password.php?message=' . urlencode('OTP expired. Please try again.') . '&type=error');
        exit;
    }

    if ($inputOtp !== $pending['otp']) {
        header('Location: verify_force_reset_otp.php?message=' . urlencode('Invalid OTP code.') . '&type=error');
        exit;
    }

    // Success - change password and log them in
    $hashed = password_hash($pending['new_password'], PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, force_password_reset = 0 WHERE id = ?");
    $stmt->execute([$hashed, $pending['user_id']]);

    send_customer_email($pending['email'], "Betty Threads: Password Reset Successful", "Your password has been forcibly reset and updated successfully. If you did not make this change, please contact support immediately.");

    // Now log the user in properly
    $user = fetch_one($pdo, 'SELECT * FROM users WHERE id = ?', [$pending['user_id']]);
    unset($_SESSION['pending_force_reset']);
    unset($_SESSION['pending_force_reset_action']);
    
    session_regenerate_id(true);
    login_user($user);
    $_SESSION['cart'] ??= [];
    $_SESSION['user_type'] = strtolower(trim((string) ($user['user_type'] ?? '')));

    header('Location: staff_dashboard.php?message=' . urlencode('Password updated successfully. Welcome!') . '&type=success');
    exit;
}
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Verify OTP | Betty Threads</title>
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
</head>
<body class="bg-surface text-on-surface font-body min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md">
        <div class="bg-white rounded-3xl shadow-xl border border-gray-100 overflow-hidden relative">
            
            <div class="h-2 bg-gradient-to-r from-primary to-primary-container"></div>
            
            <div class="p-8 md:p-10">
                <div class="text-center mb-8">
                    <div class="w-16 h-16 bg-primary/10 text-primary rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>
                    <h1 class="text-3xl font-headline font-bold tracking-tight text-gray-900 mb-2">Verify Action</h1>
                    <p class="text-sm text-secondary">
                        Enter the 6-digit code sent to <br>
                        <span class="font-bold text-gray-800"><?= htmlspecialchars(substr($pending['email'], 0, 3) . '***' . substr($pending['email'], strpos($pending['email'], '@'))) ?></span>
                    </p>
                </div>

                <?php 
                // Using a modified render_flash directly here to avoid layout dependency issues on this standalone page
                if (isset($_GET['message'])): 
                    $type = $_GET['type'] ?? 'success';
                    $bg = $type === 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200';
                ?>
                    <div class="mb-6 p-4 rounded-xl border <?= $bg ?> text-sm font-medium">
                        <?= htmlspecialchars($_GET['message']) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="verify_force_reset_otp.php" class="space-y-6">
                    <input type="hidden" name="action" value="verify">
                    
                    <div>
                        <label class="block text-xs font-bold text-secondary mb-1">OTP Code</label>
                        <input type="text" name="otp" pattern="\d{6}" maxlength="6" required class="w-full p-4 rounded-xl bg-gray-100 outline-none border border-transparent focus:border-primary focus:ring-0 text-center tracking-[0.5em] text-xl font-bold" autocomplete="one-time-code" autofocus />
                    </div>

                    <button type="submit" class="w-full bg-gradient-to-r from-primary to-primary-container text-white font-bold py-4 rounded-xl shadow-lg hover:shadow-xl hover:scale-[1.02] transition-all flex items-center justify-center gap-2">
                        Verify Code
                    </button>
                </form>

                <div class="mt-8 pt-6 border-t border-gray-100 flex flex-col gap-3">
                    <form method="POST" action="verify_force_reset_otp.php" id="resendForm">
                        <input type="hidden" name="action" value="resend">
                        <button type="button" id="resendBtn" class="w-full py-3 rounded-xl border border-gray-200 text-gray-600 font-bold hover:bg-gray-50 transition-colors text-sm">
                            <span id="resendBtnText">Resend OTP</span>
                            <span id="resendTimer" class="text-gray-400 ml-1 hidden">(60s)</span>
                        </button>
                    </form>
                    
                    <form method="POST" action="verify_force_reset_otp.php">
                        <input type="hidden" name="action" value="cancel">
                        <button type="submit" class="w-full py-3 rounded-xl text-gray-500 font-medium hover:text-gray-800 transition-colors text-sm">
                            Cancel & Go Back
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const resendBtn = document.getElementById('resendBtn');
            const resendForm = document.getElementById('resendForm');
            const resendTimer = document.getElementById('resendTimer');
            
            // Simple timer to prevent spamming
            let cooldown = 0;
            
            resendBtn.addEventListener('click', () => {
                if (cooldown > 0) return;
                resendForm.submit();
            });
        });
    </script>
    <script src="assets/js/app.js"></script>
</body>
</html>

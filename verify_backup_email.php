<?php
require_once 'config/database.php';
require_once 'includes/layout.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

if (($_SESSION['user']['user_type'] ?? '') !== 'admin') {
    redirect_with_message('login.php', 'Access denied. Admin only.', 'error');
}

$userId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
$user = fetch_one($pdo, 'SELECT * FROM users WHERE id = ?', [$userId]);

if (!$user || empty($user['backup_email'])) {
    redirect_with_message('settings.php?tab=profile', 'No backup email configured to verify.', 'error');
}

if (!empty($user['backup_email_verified'])) {
    redirect_with_message('settings.php?tab=profile', 'Your backup email is already verified.', 'success');
}

$pendingVerification = fetch_one($pdo, 'SELECT * FROM backup_email_verifications WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$userId]);

// Handle POST actions: verify, resend, cancel
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'verify';

    if ($action === 'resend') {
        // Rate limit: max 1 resend per 60 seconds
        $lastSent = $_SESSION['last_backup_otp_resend'] ?? 0;
        if (time() - $lastSent < 60) {
            $waitSec = 60 - (time() - $lastSent);
            redirect_with_message('verify_backup_email.php', "Please wait {$waitSec} seconds before requesting a new verification code.", 'error');
        }

        $otp = sprintf('%06d', random_int(100000, 999999));
        $expiresAt = date('Y-m-d H:i:s', time() + 900);

        $pdo->prepare("DELETE FROM backup_email_verifications WHERE user_id = ?")->execute([$userId]);
        $pdo->prepare("INSERT INTO backup_email_verifications (user_id, backup_email, otp_code, attempts, expires_at) VALUES (?, ?, ?, 0, ?)")
            ->execute([$userId, $user['backup_email'], $otp, $expiresAt]);

        send_backup_email_verification_otp($user['backup_email'], $otp, $user['full_name']);
        $_SESSION['last_backup_otp_resend'] = time();

        log_audit($pdo, $userId, 'BACKUP_EMAIL_OTP_RESENT', "Verification OTP resent to {$user['backup_email']}.");
        redirect_with_message('verify_backup_email.php', 'A fresh 6-digit verification code has been sent to ' . htmlspecialchars($user['backup_email']), 'success');
    }

    if ($action === 'cancel') {
        $pdo->prepare("DELETE FROM backup_email_verifications WHERE user_id = ?")->execute([$userId]);
        unset($_SESSION['pending_backup_verification']);
        redirect_with_message('settings.php?tab=profile', 'Backup email verification cancelled.', 'info');
    }

    if ($action === 'verify') {
        $inputOtp = trim($_POST['otp'] ?? '');

        if (!$pendingVerification) {
            redirect_with_message('verify_backup_email.php', 'No active verification request found. Please request a new code.', 'error');
        }

        // Check expiration
        if (strtotime($pendingVerification['expires_at']) < time()) {
            redirect_with_message('verify_backup_email.php', 'This verification code has expired. Please click "Resend Code".', 'error');
        }

        // Check attempts limit (e.g. 5 max)
        if ((int)$pendingVerification['attempts'] >= 5) {
            redirect_with_message('verify_backup_email.php', 'Too many failed attempts. Please click "Resend Code" to generate a new verification code.', 'error');
        }

        if ($inputOtp !== (string)$pendingVerification['otp_code']) {
            $pdo->prepare("UPDATE backup_email_verifications SET attempts = attempts + 1 WHERE id = ?")->execute([$pendingVerification['id']]);
            $attemptsLeft = 4 - (int)$pendingVerification['attempts'];
            log_audit($pdo, $userId, 'BACKUP_EMAIL_OTP_FAILED', "Failed OTP verification attempt for backup email {$user['backup_email']}.");
            redirect_with_message('verify_backup_email.php', "Invalid verification code. {$attemptsLeft} attempts remaining.", 'error');
        }

        // Successfully verified!
        $now = date('Y-m-d H:i:s');
        $pdo->prepare("UPDATE users SET backup_email_verified = 1, backup_email_verified_at = ? WHERE id = ?")->execute([$now, $userId]);
        $pdo->prepare("DELETE FROM backup_email_verifications WHERE user_id = ?")->execute([$userId]);

        $_SESSION['user']['backup_email_verified'] = 1;
        unset($_SESSION['pending_backup_verification']);

        log_audit($pdo, $userId, 'BACKUP_EMAIL_VERIFIED', "Administrator #{$userId} successfully verified backup email: {$user['backup_email']}.");
        log_activity($pdo, 'Backup Email Verified', "Admin backup email ({$user['backup_email']}) was successfully verified.", 'security');

        redirect_with_message('settings.php?tab=profile', 'Backup email successfully verified! It can now be used for administrator account recovery.', 'success');
    }
}

$skeletonType = 'default';
render_head('Verify Backup Email | Betty Threads');
render_sidebar('settings.php');
?>
<main class="content-shell">
    <?php render_topbar('Settings', false); ?>

    <div class="p-6 xl:p-8 max-w-[620px] mx-auto">
        <div class="mb-6">
            <a href="settings.php?tab=profile" class="text-sm font-bold text-slate-500 hover:text-[#EC1760] transition flex items-center gap-1.5 mb-3">
                <span class="material-symbols-outlined text-sm">arrow_back</span> Back to Settings
            </a>
            <h2 class="font-headline text-3xl font-bold tracking-tight text-slate-900">Verify Backup Email</h2>
            <p class="text-slate-500 text-sm mt-1">Confirm ownership of your administrator recovery email.</p>
        </div>

        <?php render_flash(); ?>

        <div class="panel p-8 bg-white border border-slate-100 shadow-sm rounded-3xl">
            <div class="flex items-center gap-4 mb-6 pb-6 border-b border-slate-100">
                <div class="w-14 h-14 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-3xl">mark_email_read</span>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Enter Verification Code</h3>
                    <p class="text-xs text-slate-500 mt-0.5">We sent a 6-digit code to <strong class="text-slate-800"><?= e($user['backup_email']) ?></strong></p>
                </div>
            </div>

            <form method="POST" action="verify_backup_email.php" class="space-y-6">
                <input type="hidden" name="action" value="verify">

                <div>
                    <label class="form-label mb-2 block font-bold text-slate-700">6-Digit Security OTP</label>
                    <input
                        type="text"
                        name="otp"
                        id="otpInput"
                        required
                        maxlength="6"
                        pattern="\d{6}"
                        inputmode="numeric"
                        autofocus
                        autocomplete="one-time-code"
                        placeholder="••••••"
                        class="w-full text-center text-3xl tracking-[0.5em] font-mono py-4 px-6 rounded-2xl bg-slate-50 border border-slate-200 focus:border-[#EC1760] focus:ring-4 focus:ring-[#EC1760]/10 outline-none transition"
                        oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6)"
                    >
                    <p class="text-[11px] text-slate-400 mt-2 text-center">Codes expire after 15 minutes. Check your spam/junk folder if not found.</p>
                </div>

                <button
                    type="submit"
                    class="w-full py-4 rounded-2xl text-white font-bold uppercase tracking-wider bg-[#EC1760] hover:bg-[#d61355] shadow-lg shadow-[#EC1760]/30 hover:scale-[1.01] active:scale-[0.99] transition text-sm flex items-center justify-center gap-2"
                >
                    <span class="material-symbols-outlined text-lg">check_circle</span>
                    Verify Backup Email
                </button>
            </form>

            <div class="mt-8 pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                <form method="POST" action="verify_backup_email.php">
                    <input type="hidden" name="action" value="resend">
                    <button type="submit" class="font-bold text-[#EC1760] hover:underline flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">refresh</span>
                        Resend Code
                    </button>
                </form>

                <form method="POST" action="verify_backup_email.php">
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" class="text-slate-400 hover:text-slate-600 transition">
                        Change / Remove Email
                    </button>
                </form>
            </div>
        </div>
    </div>
</main>
<?php render_footer(); ?>

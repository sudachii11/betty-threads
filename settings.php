<?php
require_once 'config/database.php';
require_once 'includes/layout.php';
require_once 'includes/backup_service.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

if (($_SESSION['user']['user_type'] ?? '') !== 'admin') {
    header('Location: login.php?message=' . urlencode('Access denied. Admin only.') . '&type=error&type_tab=admin');
    exit;
}

// Check automated weekly backup (runs if Saturday and not yet run today)
try {
    check_and_run_weekly_schedule($pdo);
} catch (Throwable $e) {}

// Initialize backup system and purge any old failed backup attempts
init_backup_system($pdo);
try {
    $failedBackups = fetch_all($pdo, "SELECT file_path FROM backups WHERE status = 'Failed'");
    foreach ($failedBackups as $fb) {
        if (!empty($fb['file_path']) && file_exists($fb['file_path'])) {
            @unlink($fb['file_path']);
        }
    }
    $pdo->exec("DELETE FROM backups WHERE status = 'Failed'");
} catch (Throwable $e) {}

$backupHistory = fetch_all($pdo, "SELECT * FROM backups ORDER BY backup_date DESC, id DESC LIMIT 15");

$currentAdminId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 1);

// Auto-sync Lead Admin / Curator email if previously saved as capstoneproject289@gmail.com
try {
    $pdo->exec("UPDATE users SET email = 'adminbettythread@gmail.com' WHERE LOWER(TRIM(email)) = 'capstoneproject289@gmail.com'");
    if (isset($_SESSION['user']['email']) && strtolower(trim($_SESSION['user']['email'])) === 'capstoneproject289@gmail.com') {
        $_SESSION['user']['email'] = 'adminbettythread@gmail.com';
    }
} catch (Throwable $e) {}

$user = fetch_one($pdo, 'SELECT * FROM users WHERE id = ?', [$currentAdminId]);
if (!$user) {
    $user = fetch_one($pdo, 'SELECT * FROM users ORDER BY id ASC LIMIT 1');
}

$isLeadAdmin = is_lead_admin($user ?: ($_SESSION['user'] ?? null));

$settings = fetch_all($pdo, 'SELECT setting_key, setting_value FROM system_settings');
$categories = fetch_all($pdo, 'SELECT * FROM categories WHERE is_archived = 0 ORDER BY name ASC');
$faqs = fetch_all($pdo, 'SELECT * FROM faqs ORDER BY sort_order ASC');
$business = get_business_profile($pdo);

$map = [];
foreach ($settings as $row) {
    $map[$row['setting_key']] = $row['setting_value'];
}

$currentAvatar = $user['avatar_url'] ?? 'https://via.placeholder.com/120x120/0f766e/ffffff?text=AU';

$activeTabParam = $_GET['tab'] ?? 'profile';
if (!$isLeadAdmin && $activeTabParam !== 'profile') {
    $activeTabParam = 'profile';
}
$openOtpModal   = !empty($_GET['verify_otp']);

// Fetch pending backup email verification record
$pendingBackupVerif = fetch_one($pdo,
    'SELECT * FROM backup_email_verifications WHERE user_id = ? ORDER BY id DESC LIMIT 1',
    [$currentAdminId]
);

// Fetch current Terms & Conditions content
$termsRow = fetch_one($pdo, 'SELECT * FROM terms_and_conditions ORDER BY id ASC LIMIT 1');
$termsContent = $termsRow['content'] ?? '';
$termsUpdatedAt = $termsRow['updated_at'] ?? null;

$skeletonType = 'settings';
render_head('Settings | Betty Threads');
render_sidebar('settings.php');
?>
<main class="content-shell">
<?php render_topbar('', false); ?>

<div class="p-4 md:p-8 max-w-[1120px] mx-auto">
    <?php render_flash(); ?>

    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-10 gap-6">
        <div>
            <h2 class="font-headline text-5xl font-bold tracking-tight text-slate-900">Settings</h2>
 
        </div>

        <div class="flex gap-3" id="settingsActions">
            <a href="settings.php" id="discardBtn" class="px-6 py-4 rounded-2xl bg-white border-2 border-[#EC1760] font-bold text-xs uppercase tracking-widest text-[#EC1760] hover:bg-[#EC1760] hover:text-white shadow-sm transition-all">
                Discard
            </a>
            <button
                form="settingsForm"
                type="submit"
                class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-8 py-4 rounded-2xl shadow-lg shadow-[#EC1760]/30 hover:scale-[1.02] active:scale-95 transition-transform"
            >
                Save Changes
            </button>
        </div>
    </div>

    <!-- SETTINGS TABS -->
    <div class="flex gap-2 p-1.5 bg-slate-100/50 rounded-2xl mb-10 overflow-x-auto no-scrollbar border border-slate-100" data-no-morph>
        <button type="button" data-tab-target="profile" class="settings-tab-btn <?= $activeTabParam === 'profile' ? 'active bg-[#EC1760] shadow-sm text-white' : 'text-slate-500' ?> px-6 py-3 rounded-xl font-bold text-xs uppercase tracking-widest transition-all flex items-center gap-2 whitespace-nowrap">
            <span class="material-symbols-outlined text-lg">person</span>
            Profile
        </button>
        <?php if ($isLeadAdmin): ?>
            <button type="button" data-tab-target="business" class="settings-tab-btn <?= $activeTabParam === 'business' ? 'active bg-[#EC1760] shadow-sm text-white' : 'text-slate-500' ?> px-6 py-3 rounded-xl font-bold text-xs uppercase tracking-widest transition-all flex items-center gap-2 whitespace-nowrap">
                <span class="material-symbols-outlined text-lg">storefront</span>
                Business Profile
            </button>
            <button type="button" data-tab-target="system" class="settings-tab-btn <?= $activeTabParam === 'system' ? 'active bg-[#EC1760] shadow-sm text-white' : 'text-slate-500' ?> px-6 py-3 rounded-xl font-bold text-xs uppercase tracking-widest transition-all flex items-center gap-2 whitespace-nowrap">
                <span class="material-symbols-outlined text-lg">settings_suggest</span>
                System
            </button>
            <button type="button" data-tab-target="categories" class="settings-tab-btn <?= $activeTabParam === 'categories' ? 'active bg-[#EC1760] shadow-sm text-white' : 'text-slate-500' ?> px-6 py-3 rounded-xl font-bold text-xs uppercase tracking-widest transition-all flex items-center gap-2 whitespace-nowrap">
                <span class="material-symbols-outlined text-lg">category</span>
                Categories
            </button>
            <button type="button" data-tab-target="faqs" class="settings-tab-btn <?= $activeTabParam === 'faqs' ? 'active bg-[#EC1760] shadow-sm text-white' : 'text-slate-500' ?> px-6 py-3 rounded-xl font-bold text-xs uppercase tracking-widest transition-all flex items-center gap-2 whitespace-nowrap">
                <span class="material-symbols-outlined text-lg">quiz</span>
                FAQs
            </button>
            <button type="button" data-tab-target="terms" class="settings-tab-btn <?= $activeTabParam === 'terms' ? 'active bg-[#EC1760] shadow-sm text-white' : 'text-slate-500' ?> px-6 py-3 rounded-xl font-bold text-xs uppercase tracking-widest transition-all flex items-center gap-2 whitespace-nowrap">
                <span class="material-symbols-outlined text-lg">gavel</span>
                Terms &amp; Conditions
            </button>
        <?php endif; ?>
    </div>

    <form id="settingsForm" action="actions/save_settings.php" method="post" enctype="multipart/form-data" data-no-morph>
        <input type="hidden" name="avatar_remove" id="avatarRemoveInput" value="0">
        <input type="hidden" name="business_logo_remove" id="businessLogoRemoveInput" value="0">
        <input type="hidden" name="gcash_qr_remove" id="gcashQrRemoveInput" value="0">
        <input type="hidden" name="active_tab" id="activeTabInput" value="profile">

        <!-- PROFILE TAB -->
        <div data-tab-content="profile" class="settings-section <?= $activeTabParam === 'profile' ? '' : 'hidden' ?> space-y-8 animate-in fade-in slide-in-from-bottom-2 duration-300">
            <div class="panel p-8">
                <div class="flex items-center gap-4 mb-8 pb-6 border-b border-slate-50">
                    <div class="w-12 h-12 bg-primary/10 text-primary rounded-2xl flex items-center justify-center">
                        <span class="material-symbols-outlined text-2xl">account_circle</span>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold">Profile Settings</h3>
                       
                    </div>
                </div>

                <div class="flex flex-col md:flex-row gap-10">
                    <div class="flex flex-col items-center gap-4">
                        <div class="relative group">
                            <img
                                id="profileAvatarPreview"
                                class="w-32 h-32 rounded-3xl object-cover ring-4 ring-slate-50 shadow-xl"
                                src="<?= e($currentAvatar) ?>"
                                alt="avatar"
                            >
                            <button type="button" id="openAvatarModalBtn" class="absolute inset-0 bg-black/40 rounded-3xl opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-bold uppercase tracking-widest">
                                Change
                            </button>
                        </div>
                        <button type="button" id="removeAvatarBtn" class="text-[10px] font-black text-error/60 uppercase tracking-widest hover:text-error transition">Remove Avatar</button>
                    </div>

                    <div class="flex-1 space-y-6">
                        <div class="grid md:grid-cols-2 gap-6">
                            <div>
                                <label class="form-label">Full Name</label>
                                <input
                                    class="form-input"
                                    name="full_name"
                                    placeholder="e.g. Mark Anthony"
                                    value="<?= e($user['full_name'] ?? '') ?>"
                                >
                            </div>

                            <div>
                                <label class="form-label">Email Address</label>
                                <input
                                    class="form-input bg-slate-50 text-slate-500 cursor-not-allowed"
                                    type="email"
                                    name="email"
                                    value="<?= e($user['email'] ?? '') ?>"
                                    readonly
                                >
                            </div>
                        </div>

                        <div>
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role">
                                <option value="Lead Curator" <?= (($user['role'] ?? '') === 'Lead Curator') ? 'selected' : '' ?>>Admin</option>
                               
                            </select>
                          
                        </div>
                    </div>
                </div>

                <!-- BACKUP / RECOVERY EMAIL SECTION -->
                <div class="mt-10 pt-8 border-t border-slate-100">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                <span class="material-symbols-outlined text-xl">mark_email_read</span>
                            </div>
                            <div>
                                <h4 class="text-base font-bold text-slate-800">Admin Backup &amp; Recovery Email</h4>
                                <p class="text-xs text-secondary">Used to securely recover your administrator account if you ever lose access to your primary email.</p>
                            </div>
                        </div>

                        <?php if (!empty($user['backup_email'])): ?>
                            <?php if (!empty($user['backup_email_verified'])): ?>
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span class="material-symbols-outlined text-sm">verified</span>
                                    Verified Backup
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    <span class="material-symbols-outlined text-sm">pending</span>
                                    Pending Verification
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-slate-100 text-slate-500">
                                <span class="material-symbols-outlined text-sm">warning</span>
                                Not Configured
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-start bg-slate-50/70 p-6 rounded-2xl border border-slate-100">
                        <div class="md:col-span-2 space-y-2">
                            <label class="form-label mb-1">Backup Email Address</label>
                            <input
                                class="form-input bg-white"
                                type="email"
                                name="backup_email"
                                id="backupEmailInput"
                                placeholder="e.g. your_personal_backup@gmail.com"
                                value="<?= e($user['backup_email'] ?? '') ?>"
                            >
                            <p class="text-[11px] text-slate-400">
                                When you add or change this address, a 6-digit verification code will be sent to confirm ownership before it is activated for recovery.
                            </p>
                        </div>

                        <div class="flex flex-col gap-2 pt-1 md:pt-6">
                            <?php if (!empty($user['backup_email']) && empty($user['backup_email_verified'])): ?>
                                <button type="button" onclick="openBackupOtpModal()" class="px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs uppercase tracking-wider text-center transition flex items-center justify-center gap-2 shadow-sm">
                                    <span class="material-symbols-outlined text-base">verified</span>
                                    Verify Code Now
                                </button>
                            <?php endif; ?>

                            <?php if (!empty($user['backup_email'])): ?>
                                <button type="button" onclick="confirmRemoveBackupEmail()" class="px-4 py-3 rounded-xl border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 font-bold text-xs uppercase tracking-wider transition text-center flex items-center justify-center gap-1.5">
                                    <span class="material-symbols-outlined text-base">delete</span>
                                    Remove Backup Email
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <input
                    id="avatarFileInput"
                    type="file"
                    name="avatar"
                    accept="image/jpeg, image/png"
                    class="hidden"
                >
            </div>
        </div>

        <!-- BUSINESS PROFILE TAB -->
        <?php if ($isLeadAdmin): ?>
        <div data-tab-content="business" class="settings-section <?= $activeTabParam === 'business' ? '' : 'hidden' ?> space-y-8 animate-in fade-in slide-in-from-bottom-2 duration-300">
            <div class="panel p-8">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8 pb-6 border-b border-slate-100">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-pink-500/10 text-pink-600 rounded-2xl flex items-center justify-center">
                            <span class="material-symbols-outlined text-2xl">storefront</span>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold">Business Profile</h3>
                            <p class="text-xs text-secondary mt-0.5">Customize your public store branding, contact information, and GCash payment QR code.</p>
                        </div>
                    </div>
                    <button type="button" id="resetBusinessDetailsBtn" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition flex items-center gap-1.5 self-start sm:self-auto shadow-sm">
                        <span class="material-symbols-outlined text-base">restart_alt</span>
                        Reset Store Details to Default
                    </button>
                </div>

                <!-- Real-time feedback notification for resets -->
                <div id="businessNoticeContainer" class="hidden mb-6 p-4 rounded-2xl text-xs font-semibold flex items-center gap-3 transition-all"></div>

                <div class="space-y-8">
                    <!-- Logo Upload Section -->
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-6 p-6 rounded-2xl bg-slate-50/70 border border-slate-100">
                        <div id="businessLogoBox" class="w-24 h-24 rounded-2xl bg-white p-2 border border-slate-200 shadow-sm flex items-center justify-center overflow-hidden shrink-0 transition-all duration-300">
                            <img
                                id="businessLogoPreview"
                                class="w-full h-full object-contain transition-all"
                                src="<?= e($business['business_logo']) ?>"
                                data-initial-src="<?= e($business['business_logo']) ?>"
                                alt="Business Logo"
                            >
                        </div>
                        <div class="space-y-2 flex-1">
                            <div class="flex items-center gap-2">
                                <h4 class="text-sm font-bold text-slate-800">Store Logo</h4>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">Default: bettylogo.png</span>
                            </div>
                            <p class="text-xs text-secondary">Upload your official store logo. Supported formats: PNG, JPG, WEBP. Max size 10MB.</p>
                            <div class="flex flex-wrap items-center gap-3 pt-2">
                                <button type="button" id="chooseBusinessLogoBtn" class="px-4 py-2 rounded-xl bg-white border-2 border-[#EC1760] text-xs font-bold text-[#EC1760] hover:bg-[#EC1760] hover:text-white transition shadow-sm flex items-center gap-2">
                                    <span class="material-symbols-outlined text-sm">upload</span>
                                    Choose Logo File
                                </button>
                                <button type="button" id="removeBusinessLogoBtn" class="px-4 py-2 rounded-xl text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition flex items-center gap-1.5 shadow-sm">
                                    <span class="material-symbols-outlined text-sm">restart_alt</span>
                                    Reset Logo to Default
                                </button>
                            </div>
                            <p id="selectedBusinessLogoName" class="text-xs text-slate-400 mt-1">No new file chosen.</p>
                            <input
                                id="businessLogoFileInput"
                                type="file"
                                name="business_logo"
                                accept="image/jpeg, image/png, image/webp"
                                class="hidden"
                            >
                        </div>
                    </div>

                    <!-- GCash QR Upload Section -->
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-6 p-6 rounded-2xl bg-slate-50/70 border border-slate-100">
                        <div id="gcashQrBox" class="w-24 h-24 rounded-2xl bg-white p-2 border border-slate-200 shadow-sm flex items-center justify-center overflow-hidden shrink-0 transition-all duration-300">
                            <img
                                id="gcashQrPreview"
                                class="w-full h-full object-contain transition-all"
                                src="<?= e($map['gcash_qr_image'] ?? 'assets/images/betty_QR.jpg') ?>"
                                data-initial-src="<?= e($map['gcash_qr_image'] ?? 'assets/images/betty_QR.jpg') ?>"
                                alt="GCash QR Code"
                            >
                        </div>
                        <div class="space-y-2 flex-1">
                            <div class="flex items-center gap-2">
                                <h4 class="text-sm font-bold text-slate-800">GCash Payment QR Code</h4>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">Default: betty_QR.jpg</span>
                            </div>
                            <p class="text-xs text-secondary">Upload the GCash QR Code displayed to customers during checkout. Supported formats: PNG, JPG, WEBP. Max size 10MB.</p>
                            <div class="flex flex-wrap items-center gap-3 pt-2">
                                <button type="button" id="chooseGcashQrBtn" class="px-4 py-2 rounded-xl bg-white border-2 border-[#EC1760] text-xs font-bold text-[#EC1760] hover:bg-[#EC1760] hover:text-white transition shadow-sm flex items-center gap-2">
                                    <span class="material-symbols-outlined text-sm">upload</span>
                                    Choose QR Image
                                </button>
                                <button type="button" id="removeGcashQrBtn" class="px-4 py-2 rounded-xl text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition flex items-center gap-1.5 shadow-sm">
                                    <span class="material-symbols-outlined text-sm">restart_alt</span>
                                    Reset QR to Default
                                </button>
                            </div>
                            <p id="selectedGcashQrName" class="text-xs text-slate-400 mt-1">No new file chosen.</p>
                            <input
                                id="gcashQrFileInput"
                                type="file"
                                name="gcash_qr_image"
                                accept="image/jpeg, image/png, image/webp"
                                class="hidden"
                            >
                        </div>
                    </div>

                    <div class="grid md:grid-cols-2 gap-6">
                        <div>
                            <label class="form-label">Business / Store Name</label>
                            <input
                                class="form-input transition-all"
                                id="businessNameInput"
                                name="business_name"
                                placeholder="e.g. Betty Threads"
                                value="<?= e($business['business_name']) ?>"
                            >
                        </div>

                        <div>
                            <label class="form-label">Contact Email</label>
                            <input
                                class="form-input transition-all"
                                id="businessEmailInput"
                                type="email"
                                name="business_email"
                                placeholder="e.g. support@bettythreads.com"
                                value="<?= e($business['business_email']) ?>"
                            >
                        </div>
                    </div>

                    <div class="grid md:grid-cols-2 gap-6">
                        <div>
                            <label class="form-label">Contact Phone Number</label>
                            <input
                                class="form-input transition-all"
                                id="businessPhoneInput"
                                type="text"
                                name="business_phone"
                                placeholder="e.g. 09167783740"
                                value="<?= e($business['business_phone']) ?>"
                                maxlength="11"
                                pattern="\d{11}"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)"
                                title="Please enter exactly 11 digits"
                            >
                        </div>

                        <div>
                            <label class="form-label">Physical Address</label>
                            <input
                                class="form-input transition-all"
                                id="businessAddressInput"
                                type="text"
                                name="business_address"
                                placeholder="e.g. National Road, Barangay Muzon, T.R."
                                value="<?= e($business['business_address']) ?>"
                            >
                        </div>
                    </div>

                    <div class="grid md:grid-cols-2 gap-6">
                        <div>
                            <label class="form-label">Taxpayer Identification Number (TIN)</label>
                            <input
                                class="form-input transition-all"
                                id="businessTinInput"
                                type="text"
                                name="business_tin"
                                placeholder="e.g. 123-456-789-000"
                                value="<?= e($business['business_tin'] ?? '') ?>"
                            >
                            <p class="text-[11px] text-slate-400 mt-1">Official TIN for sales invoices (leave blank if not yet issued).</p>
                        </div>

                        <div>
                            <label class="form-label">VAT Registration Status</label>
                            <input
                                class="form-input transition-all"
                                id="vatRegInfoInput"
                                type="text"
                                name="vat_registration_info"
                                placeholder="e.g. VAT-Registered"
                                value="<?= e($business['vat_registration_info'] ?? 'VAT-Registered') ?>"
                            >
                            <p class="text-[11px] text-slate-400 mt-1">Appears on Sales Invoices header.</p>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Store Description / About Store Information</label>
                        <textarea
                            class="form-textarea min-h-[120px] transition-all"
                            id="businessDescriptionInput"
                            name="business_description"
                            placeholder="Brief details about your store..."
                        ><?= e($business['business_description']) ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- SYSTEM TAB -->
        <div data-tab-content="system" class="settings-section <?= $activeTabParam === 'system' ? '' : 'hidden' ?> space-y-8 animate-in fade-in slide-in-from-bottom-2 duration-300">
            <!-- Preserve localization and timezone values as hidden fields -->
            <input type="hidden" name="language" value="<?= e($map['language'] ?? 'English') ?>">
            <input type="hidden" name="timezone" value="<?= e($map['timezone'] ?? 'Asia/Manila') ?>">

            <div class="panel p-8">
                <div class="flex items-center gap-4 mb-8 pb-6 border-b border-slate-50">
                    <div class="w-12 h-12 bg-tertiary/10 text-tertiary rounded-2xl flex items-center justify-center">
                        <span class="material-symbols-outlined text-2xl">palette</span>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold">Appearance</h3>
                        
                    </div>
                </div>

                <div class="max-w-md">
                    <label class="form-label">Theme Mode</label>
                    <select class="form-select" name="theme">
                        <option value="light" <?= (($map['theme'] ?? 'light') === 'light') ? 'selected' : '' ?>>Light Theme</option>
                        <option value="dark" <?= (($map['theme'] ?? '') === 'dark') ? 'selected' : '' ?>>Dark Theme</option>
                    </select>
                </div>
            </div>

            <div class="panel p-8">
                <div class="flex items-center gap-4 mb-8 pb-6 border-b border-slate-50">
                    <div class="w-12 h-12 bg-amber-500/10 text-amber-600 rounded-2xl flex items-center justify-center">
                        <span class="material-symbols-outlined text-2xl">notifications_active</span>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold">Notification Preferences</h3>
                       
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-8">
                    <label class="flex items-start gap-4 p-5 rounded-2xl bg-slate-50/50 border border-slate-100 cursor-pointer hover:bg-white transition-all group">
                        <div class="mt-1">
                            <input type="hidden" name="email_alerts" value="0">
                            <input type="checkbox" name="email_alerts" value="1" <?= (($map['email_alerts'] ?? '1') == '1') ? 'checked' : '' ?> class="w-5 h-5 rounded-lg text-primary focus:ring-primary/20 border-slate-300">
                        </div>
                        <span>
                            <strong class="text-sm font-bold block mb-1">Email Reports</strong>
                            <span class="text-xs text-secondary leading-relaxed">Receive weekly summaries and transaction reports via email.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-4 p-5 rounded-2xl bg-slate-50/50 border border-slate-100 cursor-pointer hover:bg-white transition-all group">
                        <div class="mt-1">
                            <input type="hidden" name="stock_alerts" value="0">
                            <input type="checkbox" name="stock_alerts" value="1" <?= (($map['stock_alerts'] ?? '1') == '1') ? 'checked' : '' ?> class="w-5 h-5 rounded-lg text-primary focus:ring-primary/20 border-slate-300">
                        </div>
                        <span>
                            <strong class="text-sm font-bold block mb-1">Stock Level Alerts</strong>
                            <span class="text-xs text-secondary leading-relaxed">Get notified instantly when fabric variants drop below minimum stock.</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="panel p-8">
                <div class="flex items-center gap-4 mb-8 pb-6 border-b border-slate-50">
                    <div class="w-12 h-12 bg-[#EC1760]/10 text-[#EC1760] rounded-2xl flex items-center justify-center">
                        <span class="material-symbols-outlined text-2xl">timer</span>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold">Active Session Timeout</h3>
                        <p class="text-xs text-secondary mt-0.5">Automatically logs out inactive users across Admin, Staff, and Customer portals.</p>
                    </div>
                </div>

                <div class="max-w-md space-y-4">
                    <div>
                        <label class="form-label" for="sessionTimeoutInput">Inactivity Timeout (Minutes)</label>
                        <div class="relative">
                            <input
                                type="number"
                                id="sessionTimeoutInput"
                                name="session_timeout_minutes"
                                min="1"
                                max="1440"
                                step="1"
                                value="<?= (int)($map['session_timeout_minutes'] ?? 30) ?>"
                                class="form-input pr-16"
                                placeholder="30"
                                required
                            >
                            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-slate-400 pointer-events-none">
                                mins
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-2">
                            Default is <strong>30 minutes</strong>. Applied immediately to all users without requiring re-login. Resets on user interaction.
                        </p>
                    </div>
                </div>
            </div>

            <div class="panel p-8">
                <div class="flex items-center gap-4 mb-8 pb-6 border-b border-slate-50">
                    <div class="w-12 h-12 bg-[#EC1760]/10 text-[#EC1760] rounded-2xl flex items-center justify-center">
                        <span class="material-symbols-outlined text-2xl">verified_user</span>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold">Admin Verification Password</h3>
                        <p class="text-xs text-secondary mt-0.5">Password used by staff when adding new inventory items or performing bulk restock.</p>
                    </div>
                </div>

                <div class="max-w-md space-y-4">
                    <div>
                        <label class="form-label">Verification Password</label>
                        <div class="relative">
                            <input
                                type="password"
                                id="adminVerificationPasswordInput"
                                name="admin_verification_password"
                                value="<?= e($map['admin_verification_password'] ?? 'bettyadmin123') ?>"
                                class="form-input pr-12 font-mono"
                                placeholder="Enter verification password"
                                autocomplete="new-password"
                            >
                            <button
                                type="button"
                                onclick="toggleVerificationPasswordVisibility()"
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition"
                                title="Toggle visibility"
                            >
                                <span class="material-symbols-outlined text-lg" id="iconVerificationPasswordToggle">visibility</span>
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-2">
                            Staff members must input this password when accessing <strong>Add Product</strong> or <strong>Bulk Restock</strong>.
                        </p>
                    </div>
                </div>
            </div>

            <!-- BACKUP MANAGEMENT SECTION -->
            <div class="panel p-6 md:p-8" id="backup-history">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                    <div>
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 bg-primary/10 text-primary rounded-2xl flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-2xl">cloud_sync</span>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-slate-900">Backup Management</h3>
                                <p class="text-secondary text-xs sm:text-sm mt-0.5">
                                    CSV backups run automatically every <strong>Saturday</strong> for Sales, Transactions, and Inventory.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="openConfirmBackupModal()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary hover:bg-primary/90 text-white font-semibold text-xs md:text-sm shadow-md transition-all active:scale-95">
                            <span class="material-symbols-outlined text-[18px]">download_for_offline</span>
                            <span>Backup Now</span>
                        </button>
                    </div>
                </div>

                <!-- Destination info callout -->
                <div class="mb-6 p-4 rounded-2xl bg-slate-50 border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2.5 text-slate-700">
                        <span class="material-symbols-outlined text-primary text-xl">mark_email_read</span>
                        <span>
                            Configured Destination: <strong><?= e(!empty($business['business_email']) ? $business['business_email'] : 'adminbettythread@gmail.com') ?></strong>
                            <span class="text-secondary">(with Google Drive &amp; Sheets direct-save support)</span>
                        </span>
                    </div>
                   
                </div>

                <?php if (empty($backupHistory)): ?>
                    <div class="p-8 text-center bg-surface-container-low rounded-2xl border border-dashed border-outline-variant/30">
                        <span class="material-symbols-outlined text-4xl text-slate-400 mb-2">folder_off</span>
                        <p class="font-semibold text-slate-700 dark:text-slate-300">No backup records yet</p>
                        <p class="text-xs text-secondary mt-1">Automated backups will appear here every Saturday at 7:00 PM, or click "Backup Now" to create your first backup.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                        <table class="w-full text-left text-xs md:text-sm">
                            <thead class="bg-surface-container-low font-bold text-secondary uppercase tracking-wider text-[11px] border-b border-slate-200 dark:border-slate-800">
                                <tr>
                                    <th class="p-3.5">Backup Date (PHT)</th>
                                    <th class="p-3.5">Category</th>
                                    <th class="p-3.5">File Name</th>
                                    <th class="p-3.5">Records</th>
                                    <th class="p-3.5">Size</th>
                                    <th class="p-3.5">Status</th>
                                    <th class="p-3.5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <?php foreach ($backupHistory as $bk): ?>
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition">
                                    <td class="p-3.5 font-medium whitespace-nowrap">
                                        <?= date('M d, Y - h:i A', strtotime($bk['backup_date'])) ?>
                                        <span class="block text-[10px] text-secondary"><?= e($bk['triggered_by']) ?></span>
                                    </td>
                                    <td class="p-3.5 whitespace-nowrap">
                                        <?php 
                                            $catColor = match($bk['backup_type']) {
                                                 'sales' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800',
                                                 'transactions' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-800',
                                                 'inventory' => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-400 dark:border-purple-800',
                                                 default => 'bg-slate-50 text-slate-700 border-slate-200'
                                             };
                                        ?>
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border uppercase tracking-wider <?= $catColor ?>">
                                            <?= e(strtoupper($bk['backup_type'])) ?>
                                        </span>
                                    </td>
                                    <td class="p-3.5 font-mono text-[11px] max-w-[220px] truncate" title="<?= e($bk['file_name']) ?>">
                                        <?= e($bk['file_name']) ?>
                                    </td>
                                    <td class="p-3.5 whitespace-nowrap">
                                        <?= number_format((int)$bk['record_count']) ?> rows
                                    </td>
                                    <td class="p-3.5 whitespace-nowrap text-secondary">
                                        <?= $bk['file_size'] > 0 ? round($bk['file_size'] / 1024, 1) . ' KB' : '0 KB' ?>
                                    </td>
                                    <td class="p-3.5 whitespace-nowrap">
                                        <?php if ($bk['status'] === 'Completed'): ?>
                                            <span class="inline-flex items-center gap-1 text-emerald-600 font-semibold text-xs">
                                                <span class="material-symbols-outlined text-[16px]">check_circle</span>
                                                <span>Completed</span>
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 text-red-600 font-semibold text-xs" title="<?= e($bk['error_message'] ?? 'Failed') ?>">
                                                <span class="material-symbols-outlined text-[16px]">error</span>
                                                <span>Failed</span>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5 justify-end">
                                            <?php if ($bk['status'] === 'Completed'): ?>
                                                <a href="actions/download_backup.php?id=<?= (int)$bk['id'] ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-surface-container-low hover:bg-surface-container-high border text-xs font-semibold text-slate-800 dark:text-slate-200 hover:text-primary transition" title="Download CSV">
                                                    <span class="material-symbols-outlined text-[16px]">download</span>
                                                    <span>Download CSV</span>
                                                </a>
                                            <?php endif; ?>
                                            <form action="actions/delete_backup.php" method="POST" class="inline" onsubmit="return confirm('Delete this backup record?');">
                                                <input type="hidden" name="id" value="<?= (int)$bk['id'] ?>">
                                                <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-950/40 transition" title="Delete record">
                                                    <span class="material-symbols-outlined text-[16px]">delete</span>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- CATEGORIES TAB -->
        <div data-tab-content="categories" class="settings-section <?= $activeTabParam === 'categories' ? '' : 'hidden' ?> animate-in fade-in slide-in-from-bottom-2 duration-300">
            <div class="panel p-0 overflow-hidden">
                <div class="p-8 border-b border-slate-50">
                    <div class="flex items-center gap-4 mb-8">
                        <div class="w-12 h-12 bg-slate-900 text-white rounded-2xl flex items-center justify-center">
                            <span class="material-symbols-outlined text-2xl">inventory</span>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold">Inventory Classifications</h3>
                         
                        </div>
                    </div>

                    <div class="flex flex-col md:flex-row gap-4">
                        <div class="relative flex-grow">
                            <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-lg">category</span>
                            <input
                                type="text"
                                id="newCategoryInput"
                                autocomplete="off"
                                class="w-full pl-11 pr-4 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] focus:bg-white transition-all font-medium"
                                placeholder="Enter new category name..."
                            >
                        </div>
                        <button 
                            type="button"
                            id="addCategoryBtn"
                            class="bg-[#EC1760] hover:bg-[#d61355] text-white px-10 py-4 rounded-2xl font-bold text-xs uppercase tracking-widest transition active:scale-95 flex items-center justify-center gap-2 shadow-lg shadow-[#EC1760]/30 min-w-[160px]"
                        >
                            <span class="material-symbols-outlined text-lg" id="addCategoryIcon">add</span>
                            <span id="addCategoryLabel">Add Category</span>
                        </button>
                    </div>
                    <!-- Category toast feedback -->
                    <div id="catToast" class="hidden mt-3 px-4 py-2.5 rounded-xl text-sm font-semibold flex items-center gap-2"></div>
                </div>

                <div class="p-8 bg-slate-50/30">
                    <div class="flex items-center justify-between mb-8">
                        <h4 class="text-[10px] uppercase tracking-[0.2em] font-black text-slate-400 flex items-center gap-2">Active Categories</h4>
                        <a href="archived.php" class="px-4 py-2 bg-white border-2 border-[#EC1760] rounded-xl text-[10px] font-bold text-[#EC1760] uppercase tracking-widest hover:bg-[#EC1760] hover:text-white transition-all flex items-center gap-2 shadow-sm">
                            <span class="material-symbols-outlined text-[16px]">archive</span>
                            View Archived
                        </a>
                    </div>

                    <div id="catGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 <?= empty($categories) ? 'hidden' : '' ?>">
                        <?php if (!empty($categories)): ?>
                            <?php foreach ($categories as $category): ?>
                                <div class="group relative bg-white border border-slate-100 shadow-sm rounded-2xl transition-all hover:border-primary/30 hover:shadow-md overflow-hidden" id="catCard_<?= (int)$category['id'] ?>">
                                    <!-- Default view -->
                                    <div class="cat-view flex items-center justify-between p-4" id="catView_<?= (int)$category['id'] ?>">
                                        <div class="flex items-center gap-3 flex-1 min-w-0">
                                            <div class="w-10 h-10 rounded-xl bg-slate-50 flex items-center justify-center text-slate-400 group-hover:bg-primary/5 group-hover:text-primary transition-colors flex-shrink-0">
                                                <span class="material-symbols-outlined text-xl">label</span>
                                            </div>
                                            <span class="font-bold text-slate-700 truncate cat-name-label"><?= e($category['name']) ?></span>
                                        </div>
                                        <div class="flex items-center gap-1.5 flex-shrink-0 ml-2">
                                            <button
                                                type="button"
                                                onclick="openCategoryRename(<?= (int)$category['id'] ?>, '<?= e(addslashes($category['name'])) ?>')"
                                                class="flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#EC1760]/10 text-[#EC1760] hover:bg-[#EC1760] hover:text-white text-[11px] font-bold transition-all"
                                                title="Rename Category"
                                            >
                                                <span class="material-symbols-outlined text-[14px]">edit</span>
                                                <span>Rename</span>
                                            </button>
                                            <button 
                                                type="button"
                                                onclick="confirmArchiveCategory(<?= (int)$category['id'] ?>, '<?= e(addslashes($category['name'])) ?>')"
                                                class="flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white text-[11px] font-bold transition-all"
                                                title="Archive Category"
                                            >
                                                <span class="material-symbols-outlined text-[14px]">archive</span>
                                                <span>Archive</span>
                                            </button>
                                        </div>
                                    </div>
                                    <!-- Rename view (hidden by default) -->
                                    <div class="cat-rename hidden p-4" id="catRename_<?= (int)$category['id'] ?>">
                                        <div class="flex items-center gap-2">
                                            <input
                                                type="text"
                                                id="catRenameInput_<?= (int)$category['id'] ?>"
                                                maxlength="100"
                                                value="<?= e($category['name']) ?>"
                                                class="flex-1 min-w-0 px-3 py-2 text-sm font-bold border-2 border-[#EC1760] rounded-xl focus:ring-2 focus:ring-[#EC1760]/20 outline-none bg-white transition"
                                                placeholder="New category name"
                                            >
                                            <button type="button" onclick="saveCategoryRename(<?= (int)$category['id'] ?>)" class="w-8 h-8 rounded-lg flex items-center justify-center bg-[#EC1760] text-white hover:bg-[#d61355] transition flex-shrink-0" title="Save">
                                                <span class="material-symbols-outlined text-[17px]">check</span>
                                            </button>
                                            <button type="button" onclick="closeCategoryRename(<?= (int)$category['id'] ?>)" class="w-8 h-8 rounded-lg flex items-center justify-center bg-slate-100 text-slate-500 hover:bg-slate-200 transition flex-shrink-0" title="Cancel">
                                                <span class="material-symbols-outlined text-[17px]">close</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div id="catEmpty" class="<?= !empty($categories) ? 'hidden ' : '' ?>text-center py-10">
                        <p class="text-secondary text-sm italic">No active categories found.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- FAQS TAB -->
        <div data-tab-content="faqs" class="settings-section <?= $activeTabParam === 'faqs' ? '' : 'hidden' ?> animate-in fade-in slide-in-from-bottom-2 duration-300 space-y-8">
            <div class="panel p-8">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8 pb-6 border-b border-slate-50">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-primary/10 text-primary rounded-2xl flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-2xl">quiz</span>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold">Manage FAQs</h3>
                            <p class="text-sm text-slate-500"></p>
                        </div>
                    </div>
                    <button type="button" onclick="openFaqModal()" class="px-5 py-2.5 bg-[#EC1760] hover:bg-[#d61355] text-white text-xs font-bold uppercase tracking-widest rounded-xl shadow-md shadow-[#EC1760]/30 transition-all flex items-center justify-center gap-2 shrink-0">
                        <span class="material-symbols-outlined text-lg">add</span> Add FAQ
                    </button>
                </div>

                <div class="space-y-4">
                    <?php if(empty($faqs)): ?>
                        <div class="text-center py-10 text-slate-400 font-medium">No FAQs found. Add one to get started.</div>
                    <?php else: ?>
                        <?php foreach($faqs as $faq): ?>
                            <div class="flex items-start gap-4 p-5 rounded-2xl border border-slate-100 bg-slate-50 hover:bg-white hover:shadow-md transition-all group">
                                <div class="w-10 h-10 rounded-xl bg-white border border-slate-100 flex items-center justify-center text-primary shrink-0 shadow-sm mt-1">
                                    <span class="material-symbols-outlined text-lg"><?= e($faq['icon']) ?></span>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-1">
                                        <h4 class="font-bold text-slate-800"><?= e($faq['question']) ?></h4>
                                        <?php if(!$faq['is_active']): ?>
                                            <span class="px-2 py-0.5 rounded-md bg-slate-200 text-slate-500 text-[10px] font-bold uppercase">Hidden</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-xs text-slate-500 line-clamp-2"><?= strip_tags($faq['answer']) ?></p>
                                </div>
                                <div class="flex items-center gap-2 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity">
                                    <button type="button" onclick="editFaq(<?= htmlspecialchars(json_encode($faq)) ?>)" class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-[#EC1760] hover:border-[#EC1760] flex items-center justify-center transition-colors" title="Edit">
                                        <span class="material-symbols-outlined text-sm">edit</span>
                                    </button>
                                    <a href="actions/delete_faq.php?id=<?= $faq['id'] ?>" onclick="return confirm('Are you sure you want to delete this FAQ?')" class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-error hover:border-error hover:bg-error/5 flex items-center justify-center transition-colors" title="Delete">
                                        <span class="material-symbols-outlined text-sm">delete</span>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php endif; ?>
    </form>

    <?php if ($isLeadAdmin): ?>
    <!-- TERMS & CONDITIONS TAB -->
    <div data-tab-content="terms" class="settings-section <?= $activeTabParam === 'terms' ? '' : 'hidden' ?> animate-in fade-in slide-in-from-bottom-2 duration-300 space-y-8">
        <div class="panel p-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8 pb-6 border-b border-slate-50">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-primary/10 text-primary rounded-2xl flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-2xl">gavel</span>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold">Terms &amp; Conditions</h3>
                        <p class="text-sm text-slate-500">Manage the Terms &amp; Conditions displayed to customers on registration and checkout.</p>
                    </div>
                </div>
                <?php if ($termsUpdatedAt): ?>
                    <span class="text-xs text-slate-400 font-medium shrink-0">Last updated: <?= date('M j, Y g:i A', strtotime($termsUpdatedAt)) ?></span>
                <?php endif; ?>
            </div>

            <!-- Quill Editor -->
            <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
            <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>

            <style>
                #termsEditor { min-height: 480px; font-size: 14px; font-family: 'Inter', sans-serif; }
                .ql-toolbar.ql-snow { border-radius: 12px 12px 0 0; border-color: #e2e8f0; background: #f8fafc; }
                .ql-container.ql-snow { border-radius: 0 0 12px 12px; border-color: #e2e8f0; }
                .ql-editor h1 { font-size: 1.5rem; font-weight: 700; margin-bottom: 0.5rem; }
                .ql-editor h2 { font-size: 1.15rem; font-weight: 700; margin-bottom: 0.4rem; }
                .ql-editor p { margin-bottom: 0.5rem; line-height: 1.6; }
                .ql-editor ul, .ql-editor ol { margin-bottom: 0.5rem; padding-left: 1.5rem; }
                .ql-editor li { margin-bottom: 0.25rem; }
            </style>

            <form id="termsForm" action="actions/save_terms.php" method="post">
                <input type="hidden" name="terms_content" id="termsContentInput">

                <div id="termsEditor"><?= $termsContent ?></div>

                <div class="flex items-center justify-end gap-3 mt-6 pt-6 border-t border-slate-100">
                    <a href="settings.php?tab=terms" class="px-6 py-3 rounded-xl border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white font-bold text-xs uppercase tracking-widest transition-all">
                        Discard
                    </a>
                    <button type="submit" id="saveTermsBtn" class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-8 py-3 rounded-xl shadow-lg shadow-[#EC1760]/30 hover:scale-[1.02] active:scale-95 transition-transform text-xs uppercase tracking-widest">
                        Save Terms &amp; Conditions
                    </button>
                </div>
            </form>

            <script>
            document.addEventListener('DOMContentLoaded', function() {
                var quill = new Quill('#termsEditor', {
                    theme: 'snow',
                    modules: {
                        toolbar: [
                            [{ 'header': [1, 2, 3, false] }],
                            ['bold', 'italic', 'underline'],
                            [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                            ['clean']
                        ]
                    },
                    placeholder: 'Enter Terms & Conditions content here...'
                });

                document.getElementById('termsForm').addEventListener('submit', function(e) {
                    var content = quill.root.innerHTML.trim();
                    if (!content || content === '<p><br></p>') {
                        e.preventDefault();
                        alert('Terms & Conditions content cannot be empty.');
                        return;
                    }
                    document.getElementById('termsContentInput').value = content;
                });
            });
            </script>
        </div>
    </div>
    <?php endif; ?>

</div>

    <div id="avatarModal" class="modal-shell fixed inset-0 z-[90] hidden items-center justify-center bg-slate-900/55 p-4">
        <div class="w-full max-w-md bg-white rounded-[2rem] shadow-2xl overflow-hidden">
            <div class="flex items-center justify-between px-7 py-5 border-b border-outline-variant/15">
                <div>
                    <h3 class="font-headline text-3xl font-bold">Choose Image</h3>
                    <p class="text-secondary mt-1">Select a new avatar image for your profile.</p>
                </div>
                <button type="button" class="w-10 h-10 rounded-full bg-surface-container-low flex items-center justify-center" data-close-avatar-modal>
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <div class="p-7 space-y-5">
                <div class="flex justify-center">
                    <img id="avatarModalPreview" src="<?= e($currentAvatar) ?>" alt="Avatar Preview" class="w-28 h-28 rounded-2xl object-cover border border-outline-variant/20">
                </div>

                <div>
                    <label class="form-label">Select Image</label>
                    <button type="button" id="chooseAvatarFileBtn" class="w-full px-4 py-3 rounded-xl border border-outline-variant text-left bg-white hover:bg-surface-container-lowest transition">
                        Choose File
                    </button>
                    <p id="selectedAvatarFileName" class="text-sm text-secondary mt-2">No file selected.</p>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" class="px-6 py-3 rounded-xl border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white font-semibold transition" data-close-avatar-modal>
                        Cancel
                    </button>
                    <button type="button" id="useAvatarBtn" class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-3 px-7 rounded-xl shadow-md shadow-[#EC1760]/20 transition">
                        Use Image
                    </button>
                </div>
            </div>
        </div>
    </div>

    <?php render_product_modal(); ?>

    <!-- FAQ Modal -->
    <div id="faqModal" class="modal-shell fixed inset-0 z-[90] hidden items-center justify-center bg-slate-900/55 p-4">
        <div class="w-full max-w-lg bg-white rounded-[2rem] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <form action="actions/save_faq.php" method="POST" class="flex flex-col h-full">
                <div class="flex items-center justify-between px-7 py-5 border-b border-outline-variant/15 shrink-0">
                    <div>
                        <h3 class="font-headline text-2xl font-bold" id="faqModalTitle">Add New FAQ</h3>
                        <p class="text-secondary mt-1 text-sm">Manage the frequently asked question.</p>
                    </div>
                    <button type="button" class="w-10 h-10 rounded-full bg-surface-container-low flex items-center justify-center" onclick="closeFaqModal()">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>
                
                <div class="p-7 space-y-5 overflow-y-auto">
                    <input type="hidden" name="id" id="faqId">
                    
                    <div>
                        <label class="form-label text-sm font-bold block mb-2">Question <span class="text-error">*</span></label>
                        <input type="text" name="question" id="faqQuestion" required class="form-input w-full" placeholder="e.g., What is your return policy?">
                    </div>
                    
                    <div>
                        <label class="form-label text-sm font-bold block mb-2">Answer <span class="text-error">*</span></label>
                        <textarea name="answer" id="faqAnswer" required class="form-input w-full h-32 resize-y" placeholder="Detailed answer..."></textarea>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="form-label text-sm font-bold block mb-2">Icon Name</label>
                            <input type="text" name="icon" id="faqIcon" class="form-input w-full" placeholder="e.g., local_shipping" value="help">
                            <p class="text-[10px] text-slate-400 mt-1">Uses Google Material Symbols (e.g. 'shopping_cart', 'payments')</p>
                        </div>
                        <div>
                            <label class="form-label text-sm font-bold block mb-2">Sort Order</label>
                            <input type="number" name="sort_order" id="faqSortOrder" class="form-input w-full" value="0">
                        </div>
                    </div>
                    
                    <div>
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="is_active" id="faqIsActive" value="1" checked class="w-5 h-5 rounded text-primary focus:ring-primary/20 border-slate-300">
                            <span class="font-bold text-slate-700 text-sm">Active (Visible to customers)</span>
                        </label>
                    </div>
                </div>
                
                <div class="flex items-center justify-end gap-3 px-7 py-5 bg-slate-50 border-t border-slate-100 shrink-0">
                    <button type="button" class="px-5 py-2.5 rounded-xl border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white font-bold text-xs uppercase tracking-widest transition-colors" onclick="closeFaqModal()">Cancel</button>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#EC1760] hover:bg-[#d61355] text-white font-bold text-xs uppercase tracking-widest shadow-md shadow-[#EC1760]/30 transition-colors">Save FAQ</button>
                </div>
            </form>
        </div>
    </div>
</div>
</main>

<script>
// Custom Backup Confirmation Modal handlers
function openConfirmBackupModal() {
    const modal = document.getElementById('confirmBackupModal');
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }
}

function closeConfirmBackupModal() {
    const modal = document.getElementById('confirmBackupModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }
}

function executeBackupNow() {
    const btn = document.getElementById('btnConfirmBackupAction');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="inline-flex items-center gap-2"><span class="material-symbols-outlined text-sm animate-spin">refresh</span> Generating...</span>';
    }
    const form = document.getElementById('backupNowForm');
    if (form) {
        form.submit();
    }
}
</script>

<!-- BACKUP NOW FORM -->
<form id="backupNowForm" action="actions/trigger_backup.php" method="POST" class="hidden"></form>

<!-- CUSTOM BACKUP CONFIRMATION MODAL -->
<div id="confirmBackupModal" class="fixed inset-0 z-[190] hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs" onclick="if(event.target === this) closeConfirmBackupModal()">
    <div class="w-full max-w-md bg-white dark:bg-slate-900 rounded-3xl shadow-2xl overflow-hidden p-6 text-center animate-in zoom-in-95 duration-150 border border-slate-200 dark:border-slate-800">
        <div class="w-14 h-14 bg-pink-50 dark:bg-pink-950/40 text-[#EC1760] rounded-2xl flex items-center justify-center mx-auto mb-4 border border-pink-100 dark:border-pink-900/40 shadow-sm">
            <span class="material-symbols-outlined text-3xl">download_for_offline</span>
        </div>
        <h3 class="text-lg sm:text-xl font-bold mb-2 text-slate-900 dark:text-white font-headline">Generate Immediate Backup</h3>
        <p class="text-slate-600 dark:text-slate-300 text-xs sm:text-sm mb-6 leading-relaxed">
            Generate an immediate backup of Sales, Transactions, and Inventory now?
        </p>
        <div class="flex items-center justify-center gap-3">
            <button type="button" onclick="closeConfirmBackupModal()" class="flex-1 py-2.5 px-4 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 font-bold text-xs sm:text-sm hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                Cancel
            </button>
            <button type="button" onclick="executeBackupNow()" id="btnConfirmBackupAction" class="flex-1 py-2.5 px-4 rounded-xl bg-[#EC1760] hover:bg-[#d61355] text-white font-bold text-xs sm:text-sm shadow-md shadow-[#EC1760]/20 hover:scale-[1.02] active:scale-95 transition">
                Confirm Backup
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const avatarModal = document.getElementById('avatarModal');
    const openAvatarModalBtn = document.getElementById('openAvatarModalBtn');
    const chooseAvatarFileBtn = document.getElementById('chooseAvatarFileBtn');
    const avatarFileInput = document.getElementById('avatarFileInput');
    const useAvatarBtn = document.getElementById('useAvatarBtn');
    const profileAvatarPreview = document.getElementById('profileAvatarPreview');
    const avatarModalPreview = document.getElementById('avatarModalPreview');
    const selectedAvatarFileName = document.getElementById('selectedAvatarFileName');
    const removeAvatarBtn = document.getElementById('removeAvatarBtn');
    const avatarRemoveInput = document.getElementById('avatarRemoveInput');
    const defaultAvatar = <?= json_encode($currentAvatar) ?>;

    // TAB LOGIC
    const tabBtns = document.querySelectorAll('.settings-tab-btn');
    const sections = document.querySelectorAll('.settings-section');
    const activeTabInput = document.getElementById('activeTabInput');

    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-tab-target');

            if (activeTabInput) {
                activeTabInput.value = target;
            }

            // Save to localStorage and update URL
            localStorage.setItem('activeSettingsTab', target);
            const newUrl = new URL(window.location);
            newUrl.searchParams.set('tab', target);
            window.history.replaceState({}, '', newUrl);

            // Toggle Buttons
            tabBtns.forEach(b => {
                b.classList.remove('active', 'bg-[#EC1760]', 'shadow-sm', 'text-white');
                b.classList.add('text-slate-500');
            });
            btn.classList.add('active', 'bg-[#EC1760]', 'shadow-sm', 'text-white');
            btn.classList.remove('text-slate-500');

            // Toggle Sections
            sections.forEach(s => s.classList.add('hidden'));
            const targetSection = document.querySelector(`[data-tab-content="${target}"]`);
            if (targetSection) targetSection.classList.remove('hidden');

            // Toggle Settings actions (Discard / Save Changes)
            const settingsActions = document.getElementById('settingsActions');
            const discardBtn = document.getElementById('discardBtn');
            if (discardBtn) {
                discardBtn.href = `settings.php?tab=${encodeURIComponent(target)}`;
            }
            if (settingsActions) {
                if (target === 'categories' || target === 'faqs' || target === 'terms') {
                    settingsActions.classList.add('hidden');
                } else {
                    settingsActions.classList.remove('hidden');
                }
            }
        });
    });

    const isLeadAdmin = <?= json_encode((bool)$isLeadAdmin) ?>;

    // Initialize active tab visual
    const urlParams = new URLSearchParams(window.location.search);
    let tabParam = urlParams.get('tab');
    
    if (!tabParam) {
        tabParam = localStorage.getItem('activeSettingsTab') || 'profile';
    }

    if (!isLeadAdmin && tabParam !== 'profile') {
        tabParam = 'profile';
    }

    const targetTabBtn = document.querySelector(`[data-tab-target="${tabParam}"]`);
    
    if (targetTabBtn) {
        targetTabBtn.click();
    } else {
        const activeTab = document.querySelector('.settings-tab-btn.active');
        if (activeTab) {
            activeTab.classList.add('bg-white', 'shadow-sm', 'text-primary');
            activeTab.classList.remove('text-slate-500');

            // Hide settings actions if categories or faqs is default active tab
            const settingsActions = document.getElementById('settingsActions');
            if (settingsActions) {
                const activeTarget = activeTab.getAttribute('data-tab-target');
                if (activeTarget === 'categories' || activeTarget === 'faqs' || activeTarget === 'terms') {
                    settingsActions.classList.add('hidden');
                }
            }
        }
    }

    let pendingAvatarUrl = defaultAvatar;

    function openAvatarModal() {
        avatarModal.classList.remove('hidden');
        avatarModal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }

    function closeAvatarModal() {
        avatarModal.classList.add('hidden');
        avatarModal.classList.remove('flex');
        document.body.style.overflow = '';
    }

    if (openAvatarModalBtn) {
        openAvatarModalBtn.addEventListener('click', openAvatarModal);
    }

    document.querySelectorAll('[data-close-avatar-modal]').forEach(function (button) {
        button.addEventListener('click', closeAvatarModal);
    });

    if (chooseAvatarFileBtn) {
        chooseAvatarFileBtn.addEventListener('click', function () {
            avatarFileInput.click();
        });
    }

    if (avatarFileInput) {
        avatarFileInput.addEventListener('change', function (event) {
            const file = event.target.files && event.target.files[0];
            if (!file) {
                selectedAvatarFileName.textContent = 'No file selected.';
                return;
            }



            // Client-side validation: only jpeg/jpg and png allowed
            const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
            if (!allowedTypes.includes(file.type)) {
                showErrorModal('Invalid File Type', 'Only JPEG and PNG images are allowed.');
                avatarFileInput.value = '';
                selectedAvatarFileName.textContent = 'No file selected.';
                return;
            }

            selectedAvatarFileName.textContent = file.name;
            avatarRemoveInput.value = '0';

            const reader = new FileReader();
            reader.onload = function (e) {
                pendingAvatarUrl = e.target.result;
                avatarModalPreview.src = pendingAvatarUrl;
            };
            reader.readAsDataURL(file);
        });
    }

    if (useAvatarBtn) {
        useAvatarBtn.addEventListener('click', function () {
            profileAvatarPreview.src = pendingAvatarUrl;
            closeAvatarModal();
        });
    }

    if (removeAvatarBtn) {
        removeAvatarBtn.addEventListener('click', function () {
            avatarFileInput.value = '';
            selectedAvatarFileName.textContent = 'No file selected.';
            avatarRemoveInput.value = '1';
            pendingAvatarUrl = 'https://via.placeholder.com/120x120/0f766e/ffffff?text=AU';
            profileAvatarPreview.src = pendingAvatarUrl;
            avatarModalPreview.src = pendingAvatarUrl;
        });
    }

    // BUSINESS PROFILE FEEDBACK & RESET LOGIC
    const businessNotice = document.getElementById('businessNoticeContainer');
    let businessNoticeTimer = null;

    function showBusinessNotice(msg, type = 'info') {
        if (!businessNotice) return;
        clearTimeout(businessNoticeTimer);
        businessNotice.classList.remove('hidden', 'bg-blue-50', 'border-blue-200', 'text-blue-800', 'bg-amber-50', 'border-amber-200', 'text-amber-800', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800');

        let icon = 'info';
        if (type === 'warning') {
            businessNotice.classList.add('bg-amber-50', 'border', 'border-amber-200', 'text-amber-900');
            icon = 'notification_important';
        } else if (type === 'success') {
            businessNotice.classList.add('bg-emerald-50', 'border', 'border-emerald-200', 'text-emerald-900');
            icon = 'check_circle';
        } else {
            businessNotice.classList.add('bg-blue-50', 'border', 'border-blue-200', 'text-blue-900');
            icon = 'info';
        }

        businessNotice.innerHTML = `
            <span class="material-symbols-outlined text-lg shrink-0">${icon}</span>
            <div class="flex-1">${msg}</div>
            <button type="button" onclick="document.getElementById('businessNoticeContainer').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 p-1">
                <span class="material-symbols-outlined text-sm">close</span>
            </button>
        `;
        businessNotice.classList.remove('hidden');
        businessNoticeTimer = setTimeout(() => {
            if (businessNotice) businessNotice.classList.add('hidden');
        }, 7000);
    }

    function flashElement(el) {
        if (!el) return;
        el.classList.add('ring-4', 'ring-[#EC1760]/40', 'scale-[1.03]');
        setTimeout(() => {
            el.classList.remove('ring-4', 'ring-[#EC1760]/40', 'scale-[1.03]');
        }, 600);
    }

    // BUSINESS LOGO SELECTION LOGIC
    const chooseBusinessLogoBtn = document.getElementById('chooseBusinessLogoBtn');
    const businessLogoFileInput = document.getElementById('businessLogoFileInput');
    const businessLogoPreview = document.getElementById('businessLogoPreview');
    const businessLogoBox = document.getElementById('businessLogoBox');
    const selectedBusinessLogoName = document.getElementById('selectedBusinessLogoName');
    const removeBusinessLogoBtn = document.getElementById('removeBusinessLogoBtn');
    const businessLogoRemoveInput = document.getElementById('businessLogoRemoveInput');
    const defaultLogoPath = 'assets/images/bettylogo.png';

    if (chooseBusinessLogoBtn && businessLogoFileInput) {
        chooseBusinessLogoBtn.addEventListener('click', function () {
            businessLogoFileInput.click();
        });
    }

    if (businessLogoFileInput) {
        businessLogoFileInput.addEventListener('change', function (event) {
            const file = event.target.files && event.target.files[0];
            if (!file) {
                if (selectedBusinessLogoName) selectedBusinessLogoName.textContent = 'No new file chosen.';
                return;
            }

            const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                showErrorModal('Invalid File Type', 'Only JPEG, PNG, and WEBP images are allowed for business logo.');
                businessLogoFileInput.value = '';
                if (selectedBusinessLogoName) selectedBusinessLogoName.textContent = 'No new file chosen.';
                return;
            }

            if (selectedBusinessLogoName) {
                selectedBusinessLogoName.innerHTML = `<span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg"><span class="material-symbols-outlined text-xs">check_circle</span> New file staged: <strong>${file.name}</strong>. Click &quot;Save Changes&quot; to apply.</span>`;
            }
            if (businessLogoRemoveInput) businessLogoRemoveInput.value = '0';

            const reader = new FileReader();
            reader.onload = function (e) {
                if (businessLogoPreview) {
                    businessLogoPreview.src = e.target.result;
                    flashElement(businessLogoBox);
                }
            };
            reader.readAsDataURL(file);

            showBusinessNotice(`Logo file <strong>"${file.name}"</strong> staged. Click <strong>"Save Changes"</strong> at the top right to save your new logo.`, 'success');
        });
    }

    if (removeBusinessLogoBtn) {
        removeBusinessLogoBtn.addEventListener('click', function () {
            const initialSrc = businessLogoPreview ? (businessLogoPreview.getAttribute('data-initial-src') || '') : '';
            const isCurrentlyDefault = initialSrc.endsWith('bettylogo.png') || initialSrc === defaultLogoPath || initialSrc === '';
            const hasStagedFile = businessLogoFileInput && businessLogoFileInput.files && businessLogoFileInput.files.length > 0;

            if (isCurrentlyDefault && !hasStagedFile && (!businessLogoRemoveInput || businessLogoRemoveInput.value !== '1')) {
                flashElement(businessLogoBox);
                showBusinessNotice('The store logo is already set to the default Betty Threads logo (assets/images/bettylogo.png).', 'info');
                return;
            }

            if (businessLogoFileInput) businessLogoFileInput.value = '';
            if (businessLogoRemoveInput) businessLogoRemoveInput.value = '1';
            if (businessLogoPreview) {
                businessLogoPreview.src = defaultLogoPath;
                flashElement(businessLogoBox);
            }
            if (selectedBusinessLogoName) {
                selectedBusinessLogoName.innerHTML = '<span class="inline-flex items-center gap-1.5 text-rose-700 font-bold bg-rose-50 border border-rose-200 px-2.5 py-1 rounded-lg"><span class="material-symbols-outlined text-xs">restart_alt</span> Logo queued for default reset. Click &quot;Save Changes&quot; at top right to apply.</span>';
            }
            showBusinessNotice('Store logo queued to reset to default (assets/images/bettylogo.png). Click <strong>"Save Changes"</strong> at top right to save.', 'warning');
        });
    }

    // GCash QR Image Upload Logic
    const chooseGcashQrBtn = document.getElementById('chooseGcashQrBtn');
    const gcashQrFileInput = document.getElementById('gcashQrFileInput');
    const selectedGcashQrName = document.getElementById('selectedGcashQrName');
    const gcashQrPreview = document.getElementById('gcashQrPreview');
    const gcashQrBox = document.getElementById('gcashQrBox');
    const removeGcashQrBtn = document.getElementById('removeGcashQrBtn');
    const gcashQrRemoveInput = document.getElementById('gcashQrRemoveInput');
    const defaultGcashQrPath = 'assets/images/betty_QR.jpg';

    if (chooseGcashQrBtn && gcashQrFileInput) {
        chooseGcashQrBtn.addEventListener('click', () => {
            gcashQrFileInput.click();
        });

        gcashQrFileInput.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) {
                gcashQrFileInput.value = '';
                if (selectedGcashQrName) selectedGcashQrName.textContent = 'No new file chosen.';
                return;
            }

            if (selectedGcashQrName) {
                selectedGcashQrName.innerHTML = `<span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg"><span class="material-symbols-outlined text-xs">check_circle</span> New file staged: <strong>${file.name}</strong>. Click &quot;Save Changes&quot; to apply.</span>`;
            }
            if (gcashQrRemoveInput) gcashQrRemoveInput.value = '0';

            const reader = new FileReader();
            reader.onload = function (e) {
                if (gcashQrPreview) {
                    gcashQrPreview.src = e.target.result;
                    flashElement(gcashQrBox);
                }
            };
            reader.readAsDataURL(file);

            showBusinessNotice(`GCash QR image <strong>"${file.name}"</strong> staged. Click <strong>"Save Changes"</strong> at the top right to save.`, 'success');
        });
    }

    if (removeGcashQrBtn) {
        removeGcashQrBtn.addEventListener('click', function () {
            const initialSrc = gcashQrPreview ? (gcashQrPreview.getAttribute('data-initial-src') || '') : '';
            const isCurrentlyDefault = initialSrc.endsWith('betty_QR.jpg') || initialSrc === defaultGcashQrPath || initialSrc === '';
            const hasStagedFile = gcashQrFileInput && gcashQrFileInput.files && gcashQrFileInput.files.length > 0;

            if (isCurrentlyDefault && !hasStagedFile && (!gcashQrRemoveInput || gcashQrRemoveInput.value !== '1')) {
                flashElement(gcashQrBox);
                showBusinessNotice('The GCash QR code is already set to the default QR image (assets/images/betty_QR.jpg).', 'info');
                return;
            }

            if (gcashQrFileInput) gcashQrFileInput.value = '';
            if (gcashQrRemoveInput) gcashQrRemoveInput.value = '1';
            if (gcashQrPreview) {
                gcashQrPreview.src = defaultGcashQrPath;
                flashElement(gcashQrBox);
            }
            if (selectedGcashQrName) {
                selectedGcashQrName.innerHTML = '<span class="inline-flex items-center gap-1.5 text-rose-700 font-bold bg-rose-50 border border-rose-200 px-2.5 py-1 rounded-lg"><span class="material-symbols-outlined text-xs">restart_alt</span> QR queued for default reset. Click &quot;Save Changes&quot; at top right to apply.</span>';
            }
            showBusinessNotice('GCash QR queued to reset to default (assets/images/betty_QR.jpg). Click <strong>"Save Changes"</strong> at top right to save.', 'warning');
        });
    }

    // RESET BUSINESS STORE DETAILS TO DEFAULT
    const resetBusinessDetailsBtn = document.getElementById('resetBusinessDetailsBtn');
    if (resetBusinessDetailsBtn) {
        resetBusinessDetailsBtn.addEventListener('click', function () {
            const defaultName = 'Betty Threads';
            const defaultEmail = 'adminbettythread@gmail.com';
            const defaultPhone = '09167783740';
            const defaultAddress = 'National Road, Barangay Muzon, T.R.';
            const defaultDescription = 'Welcome to Betty Threads! We are your premier source for high-quality fabrics, sewing threads, and accessories. We pride ourselves on providing the best materials for all your tailoring and fashion design needs.';

            const nameInput = document.getElementById('businessNameInput');
            const emailInput = document.getElementById('businessEmailInput');
            const phoneInput = document.getElementById('businessPhoneInput');
            const addressInput = document.getElementById('businessAddressInput');
            const descInput = document.getElementById('businessDescriptionInput');

            if (nameInput) nameInput.value = defaultName;
            if (emailInput) emailInput.value = defaultEmail;
            if (phoneInput) phoneInput.value = defaultPhone;
            if (addressInput) addressInput.value = defaultAddress;
            if (descInput) descInput.value = defaultDescription;

            [nameInput, emailInput, phoneInput, addressInput, descInput].forEach(inp => {
                if (inp) {
                    inp.classList.add('ring-2', 'ring-emerald-500', 'bg-emerald-50/30');
                    setTimeout(() => inp.classList.remove('ring-2', 'ring-emerald-500', 'bg-emerald-50/30'), 800);
                }
            });

            showBusinessNotice('Store text details (Name, Email, Phone, Address, and Description) have been restored to system defaults. Click <strong>"Save Changes"</strong> at top right to save.', 'success');
        });
    }

    // Category Confirmation Logic
    // ─── Category: Add (AJAX) ───────────────────────────────────────────────
    const addCategoryBtn   = document.getElementById('addCategoryBtn');
    const newCategoryInput = document.getElementById('newCategoryInput');

    if (addCategoryBtn && newCategoryInput) {
        // Allow pressing Enter in the input
        newCategoryInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') { e.preventDefault(); addCategoryBtn.click(); }
        });

        addCategoryBtn.addEventListener('click', function() {
            const name = newCategoryInput.value.trim();
            if (!name) {
                showCatToast('Please enter a category name.', 'error');
                newCategoryInput.focus();
                return;
            }

            showConfirmModal(
                'Add New Category',
                `Are you sure you want to register "${name}" as a new product classification?`,
                function() {
                    setCatAddLoading(true);
                    const fd = new FormData();
                    fd.append('name', name);

                    fetch('actions/add_category.php', {
                        method: 'POST',
                        body: fd,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(r => r.json())
                    .then(data => {
                        closeConfirmModal();
                        if (data.success) {
                            newCategoryInput.value = '';
                            appendCategoryCard(data.id, data.name);
                            showCatToast(`"${data.name}" added successfully.`, 'success');
                            updateEmptyState();
                        } else {
                            showCatToast(data.message || 'Failed to add category.', 'error');
                        }
                    })
                    .catch(() => {
                        closeConfirmModal();
                        showCatToast('Connection error. Please try again.', 'error');
                    })
                    .finally(() => setCatAddLoading(false));
                }
            );
        });
    }

    // ─── Category: Archive (AJAX) ───────────────────────────────────────────
    window.confirmArchiveCategory = function(id, name) {
        showConfirmModal(
            'Archive Category',
            `Are you sure you want to archive "${name}"? This will also hide all products assigned to this category.`,
            function() {
                const fd = new FormData();
                fd.append('id', id);
                fd.append('ajax', '1');

                // Fade the card out immediately for snappy feel
                const card = document.getElementById('catCard_' + id);
                if (card) {
                    card.style.transition = 'opacity 0.25s, transform 0.25s';
                    card.style.opacity = '0.4';
                    card.style.pointerEvents = 'none';
                }

                fetch('actions/archive_category.php', {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(r => r.json())
                .then(data => {
                    closeConfirmModal();
                    if (data.success) {
                        if (card) {
                            card.style.transition = 'all 0.3s';
                            card.style.opacity = '0';
                            card.style.transform = 'scale(0.9)';
                            setTimeout(() => { card.remove(); updateEmptyState(); }, 300);
                        }
                        showCatToast(`"${name}" archived.`, 'success');
                    } else {
                        if (card) { card.style.opacity = '1'; card.style.pointerEvents = ''; }
                        showCatToast(data.message || 'Failed to archive.', 'error');
                    }
                })
                .catch(() => {
                    closeConfirmModal();
                    if (card) { card.style.opacity = '1'; card.style.pointerEvents = ''; }
                    showCatToast('Connection error. Please try again.', 'error');
                });
            }
        );
    };

});

// ─── Category helpers ────────────────────────────────────────────────────────
function showCatToast(msg, type) {
    const toast = document.getElementById('catToast');
    if (!toast) return;
    toast.textContent = msg;
    toast.className = 'mt-3 px-4 py-2.5 rounded-xl text-sm font-semibold flex items-center gap-2 '
        + (type === 'error'
            ? 'bg-red-50 border border-red-200 text-red-700'
            : 'bg-emerald-50 border border-emerald-200 text-emerald-700');
    toast.classList.remove('hidden');
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => toast.classList.add('hidden'), 4000);
}

function setCatAddLoading(on) {
    const btn   = document.getElementById('addCategoryBtn');
    const icon  = document.getElementById('addCategoryIcon');
    const label = document.getElementById('addCategoryLabel');
    if (!btn) return;
    btn.disabled = on;
    if (on) {
        icon.classList.add('animate-spin');
        icon.textContent = 'progress_activity';
        label.textContent = 'Adding...';
    } else {
        icon.classList.remove('animate-spin');
        icon.textContent = 'add';
        label.textContent = 'Add Category';
    }
}

function updateEmptyState() {
    const grid = document.getElementById('catGrid');
    const emptyEl = document.getElementById('catEmpty');
    if (!grid || !emptyEl) return;
    const hasCards = grid.querySelectorAll('[id^="catCard_"]').length > 0;
    grid.classList.toggle('hidden', !hasCards);
    emptyEl.classList.toggle('hidden', hasCards);
}

function appendCategoryCard(id, name) {
    const grid = document.getElementById('catGrid');
    if (!grid) return;
    const escapedName = name.replace(/'/g, "\\'").replace(/"/g, '&quot;');
    const html = `
        <div class="group relative bg-white border border-slate-100 shadow-sm rounded-2xl transition-all hover:border-[#EC1760]/30 hover:shadow-md overflow-hidden opacity-0 scale-95" id="catCard_${id}" style="transition: opacity 0.3s, transform 0.3s">
            <div class="cat-view flex items-center justify-between p-4" id="catView_${id}">
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-slate-50 flex items-center justify-center text-slate-400 flex-shrink-0">
                        <span class="material-symbols-outlined text-xl">label</span>
                    </div>
                    <span class="font-bold text-slate-700 truncate cat-name-label">${name}</span>
                </div>
                <div class="flex items-center gap-1.5 flex-shrink-0 ml-2">
                    <button type="button" onclick="openCategoryRename(${id}, '${escapedName}')" class="flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#EC1760]/10 text-[#EC1760] hover:bg-[#EC1760] hover:text-white text-[11px] font-bold transition-all" title="Rename Category">
                        <span class="material-symbols-outlined text-[14px]">edit</span>
                        <span>Rename</span>
                    </button>
                    <button type="button" onclick="confirmArchiveCategory(${id}, '${escapedName}')" class="flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white text-[11px] font-bold transition-all" title="Archive Category">
                        <span class="material-symbols-outlined text-[14px]">archive</span>
                        <span>Archive</span>
                    </button>
                </div>
            </div>
            <div class="cat-rename hidden p-4" id="catRename_${id}">
                <div class="flex items-center gap-2">
                    <input type="text" id="catRenameInput_${id}" maxlength="100" value="${name}" class="flex-1 min-w-0 px-3 py-2 text-sm font-bold border-2 border-[#EC1760] rounded-xl focus:ring-2 focus:ring-[#EC1760]/20 outline-none bg-white transition" placeholder="New category name">
                    <button type="button" onclick="saveCategoryRename(${id})" class="w-8 h-8 rounded-lg flex items-center justify-center bg-[#EC1760] text-white hover:bg-[#d61355] transition flex-shrink-0" title="Save">
                        <span class="material-symbols-outlined text-[17px]">check</span>
                    </button>
                    <button type="button" onclick="closeCategoryRename(${id})" class="w-8 h-8 rounded-lg flex items-center justify-center bg-slate-100 text-slate-500 hover:bg-slate-200 transition flex-shrink-0" title="Cancel">
                        <span class="material-symbols-outlined text-[17px]">close</span>
                    </button>
                </div>
            </div>
        </div>`;
    grid.insertAdjacentHTML('afterbegin', html);
    // Animate in
    requestAnimationFrame(() => {
        const card = document.getElementById('catCard_' + id);
        if (card) { card.style.opacity = '1'; card.style.transform = 'scale(1)'; }
    });
}

// ─── Category Rename (AJAX) ─────────────────────────────────────────────────
function openCategoryRename(id, currentName) {
    const viewEl   = document.getElementById('catView_'   + id);
    const renameEl = document.getElementById('catRename_' + id);
    const input    = document.getElementById('catRenameInput_' + id);
    if (!viewEl || !renameEl || !input) return;

    viewEl.classList.add('hidden');
    renameEl.classList.remove('hidden');
    input.value = currentName;
    input.focus();
    input.select();

    // Allow Enter key to save
    input.onkeydown = function(e) {
        if (e.key === 'Enter') { e.preventDefault(); saveCategoryRename(id); }
        if (e.key === 'Escape') closeCategoryRename(id);
    };
}

function closeCategoryRename(id) {
    const viewEl   = document.getElementById('catView_'   + id);
    const renameEl = document.getElementById('catRename_' + id);
    if (!viewEl || !renameEl) return;
    renameEl.classList.add('hidden');
    viewEl.classList.remove('hidden');
}

function saveCategoryRename(id) {
    const input   = document.getElementById('catRenameInput_' + id);
    const viewEl  = document.getElementById('catView_' + id);
    const nameEl  = viewEl ? viewEl.querySelector('.cat-name-label') : null;
    const saveBtn = input ? input.parentElement.querySelector('button[title="Save"]') : null;
    if (!input) return;

    const newName = input.value.trim();
    if (!newName) {
        showCatToast('Category name cannot be empty.', 'error');
        input.focus();
        return;
    }

    if (saveBtn) { saveBtn.disabled = true; saveBtn.innerHTML = '<span class="material-symbols-outlined text-[17px] animate-spin">progress_activity</span>'; }

    const fd = new FormData();
    fd.append('id', id);
    fd.append('new_name', newName);
    fd.append('ajax', '1');

    fetch('actions/rename_category.php', {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            if (nameEl) nameEl.textContent = data.name;
            // Update the rename button's onclick with the new name
            const renameBtn = viewEl ? viewEl.querySelector('button[title="Rename Category"]') : null;
            if (renameBtn) renameBtn.setAttribute('onclick', `openCategoryRename(${id}, '${data.name.replace(/'/g, "\\'")}')`); 
            // Update archive button too
            const archiveBtn = viewEl ? viewEl.querySelector('button[title="Archive Category"]') : null;
            if (archiveBtn) archiveBtn.setAttribute('onclick', `confirmArchiveCategory(${id}, '${data.name.replace(/'/g, "\\'")}')`); 
            closeCategoryRename(id);
            showCatToast(data.message === 'No change.' ? 'No change — name is the same.' : `Renamed to "${data.name}" successfully.`, data.message === 'No change.' ? 'error' : 'success');
        } else {
            showCatToast(data.message || 'Failed to rename.', 'error');
        }
    })
    .catch(() => showCatToast('Connection error. Please try again.', 'error'))
    .finally(() => {
        if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = '<span class="material-symbols-outlined text-[17px]">check</span>'; }
    });
}

// FAQ Modal Logic
function openFaqModal() {
    document.getElementById('faqModalTitle').textContent = 'Add New FAQ';
    document.getElementById('faqId').value = '';
    document.getElementById('faqQuestion').value = '';
    document.getElementById('faqAnswer').value = '';
    document.getElementById('faqIcon').value = 'help';
    document.getElementById('faqSortOrder').value = '0';
    document.getElementById('faqIsActive').checked = true;
    
    document.getElementById('faqModal').classList.remove('hidden');
    document.getElementById('faqModal').classList.add('flex');
    document.body.style.overflow = 'hidden';
}

function editFaq(faq) {
    document.getElementById('faqModalTitle').textContent = 'Edit FAQ';
    document.getElementById('faqId').value = faq.id;
    document.getElementById('faqQuestion').value = faq.question;
    document.getElementById('faqAnswer').value = faq.answer.replace(/<br\s*[\/]?>/gi, "\n");
    document.getElementById('faqIcon').value = faq.icon;
    document.getElementById('faqSortOrder').value = faq.sort_order;
    document.getElementById('faqIsActive').checked = faq.is_active == 1;
    
    document.getElementById('faqModal').classList.remove('hidden');
    document.getElementById('faqModal').classList.add('flex');
    document.body.style.overflow = 'hidden';
}

function closeFaqModal() {
    document.getElementById('faqModal').classList.add('hidden');
    document.getElementById('faqModal').classList.remove('flex');
    document.body.style.overflow = '';
}

function toggleVerificationPasswordVisibility() {
    const input = document.getElementById('adminVerificationPasswordInput');
    const icon = document.getElementById('iconVerificationPasswordToggle');
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        if (icon) icon.textContent = 'visibility_off';
    } else {
        input.type = 'password';
        if (icon) icon.textContent = 'visibility';
    }
}

function confirmRemoveBackupEmail() {
    if (!confirm('Are you sure you want to remove your backup/recovery email? You will not be able to recover this account using backup email until a new one is verified.')) {
        return;
    }
    const input = document.getElementById('backupEmailInput');
    if (input) {
        input.value = '';
    }
    const form = document.getElementById('settingsForm');
    if (form) {
        form.submit();
    }
}
</script>

<?php render_footer(); ?>

<!-- ═══════════════════════════════════════════════════════════════
     BACKUP EMAIL OTP MODAL
═══════════════════════════════════════════════════════════════ -->
<?php if (!empty($user['backup_email']) && empty($user['backup_email_verified'])): ?>
<div id="backupOtpModal" class="fixed inset-0 z-[200] hidden items-center justify-center p-4" style="background:rgba(15,23,42,0.55); backdrop-filter:blur(4px);">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md p-8 relative animate-in fade-in zoom-in-95 duration-200">

        <!-- Close -->
        <button onclick="closeBackupOtpModal()" class="absolute top-4 right-4 w-9 h-9 flex items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition">
            <span class="material-symbols-outlined text-xl">close</span>
        </button>

        <!-- Header -->
        <div class="flex items-center gap-4 mb-6">
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-3xl">mark_email_read</span>
            </div>
            <div>
                <h3 class="text-lg font-bold text-slate-900">Verify Backup Email</h3>
                <p class="text-xs text-slate-500 mt-0.5">Enter the 6-digit code sent to<br>
                    <strong class="text-slate-800"><?= e($user['backup_email']) ?></strong>
                </p>
            </div>
        </div>

        <!-- Alert area -->
        <div id="otpModalAlert" class="hidden mb-4 px-4 py-3 rounded-xl text-sm font-semibold border"></div>

        <!-- OTP Input -->
        <div class="mb-6">
            <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">6-Digit Security Code</label>
            <input
                type="text"
                id="backupOtpInput"
                maxlength="6"
                inputmode="numeric"
                autocomplete="one-time-code"
                placeholder="••••••"
                class="w-full text-center text-4xl tracking-[0.6em] font-mono py-5 px-6 rounded-2xl bg-slate-50 border-2 border-slate-200 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 outline-none transition"
                oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,6); checkOtpReady();"
            >
            <p class="text-[11px] text-slate-400 mt-2 text-center">Codes expire in 15 minutes. Check your spam/junk folder if not found.</p>
        </div>

        <!-- Submit -->
        <button id="otpSubmitBtn" onclick="submitBackupOtp()" disabled
            class="w-full py-4 rounded-2xl text-white font-bold uppercase tracking-wider text-sm flex items-center justify-center gap-2 transition-all
                   bg-slate-300 cursor-not-allowed"
        >
            <span class="material-symbols-outlined text-lg">check_circle</span>
            <span id="otpSubmitLabel">Verify Backup Email</span>
        </button>

        <!-- Footer actions -->
        <div class="flex items-center justify-between mt-5 pt-5 border-t border-slate-100">
            <button id="resendOtpBtn" onclick="resendBackupOtp()" class="text-xs font-bold text-emerald-600 hover:underline flex items-center gap-1 transition">
                <span class="material-symbols-outlined text-sm">refresh</span>
                Resend Code
            </button>
            <button onclick="closeBackupOtpModal()" class="text-xs text-slate-400 hover:text-slate-600 transition">
                Cancel
            </button>
        </div>
    </div>
</div>

<script>
function openBackupOtpModal() {
    const modal = document.getElementById('backupOtpModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
    setTimeout(() => document.getElementById('backupOtpInput').focus(), 100);
    clearOtpAlert();
}

function closeBackupOtpModal() {
    const modal = document.getElementById('backupOtpModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
    document.getElementById('backupOtpInput').value = '';
    setOtpSubmitReady(false);
}

function checkOtpReady() {
    const val = document.getElementById('backupOtpInput').value;
    setOtpSubmitReady(val.length === 6);
}

function setOtpSubmitReady(ready) {
    const btn = document.getElementById('otpSubmitBtn');
    if (ready) {
        btn.disabled = false;
        btn.className = btn.className
            .replace('bg-slate-300 cursor-not-allowed', '')
            + ' bg-emerald-600 hover:bg-emerald-700 shadow-lg shadow-emerald-500/30 cursor-pointer';
    } else {
        btn.disabled = true;
        btn.className = 'w-full py-4 rounded-2xl text-white font-bold uppercase tracking-wider text-sm flex items-center justify-center gap-2 transition-all bg-slate-300 cursor-not-allowed';
    }
}

function showOtpAlert(msg, type) {
    const el = document.getElementById('otpModalAlert');
    el.classList.remove('hidden', 'bg-green-50', 'border-green-200', 'text-green-800', 'bg-red-50', 'border-red-200', 'text-red-800', 'bg-amber-50', 'border-amber-200', 'text-amber-800');
    if (type === 'success') el.classList.add('bg-green-50', 'border-green-200', 'text-green-800');
    else if (type === 'error')   el.classList.add('bg-red-50',   'border-red-200',   'text-red-800');
    else                         el.classList.add('bg-amber-50', 'border-amber-200', 'text-amber-800');
    el.textContent = msg;
    el.classList.remove('hidden');
}

function clearOtpAlert() {
    document.getElementById('otpModalAlert').classList.add('hidden');
}

function submitBackupOtp() {
    const otp = document.getElementById('backupOtpInput').value.trim();
    if (otp.length !== 6) return;

    const btn = document.getElementById('otpSubmitBtn');
    const label = document.getElementById('otpSubmitLabel');
    btn.disabled = true;
    label.textContent = 'Verifying…';

    fetch('actions/verify_backup_otp.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=verify&otp=' + encodeURIComponent(otp)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showOtpAlert('✓ Backup email verified successfully!', 'success');
            setTimeout(() => { window.location.href = 'settings.php?tab=profile'; }, 1400);
        } else {
            showOtpAlert(data.message || 'Invalid code. Please try again.', 'error');
            document.getElementById('backupOtpInput').value = '';
            setOtpSubmitReady(false);
            label.textContent = 'Verify Backup Email';
            btn.disabled = false;
            setOtpSubmitReady(false);
        }
    })
    .catch(() => {
        showOtpAlert('Network error. Please try again.', 'error');
        label.textContent = 'Verify Backup Email';
        btn.disabled = false;
    });
}

let resendCooldown = 0;
let resendTimer = null;

function resendBackupOtp() {
    if (resendCooldown > 0) return;

    const btn = document.getElementById('resendOtpBtn');
    btn.disabled = true;
    btn.textContent = 'Sending…';
    clearOtpAlert();

    fetch('actions/verify_backup_otp.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=resend'
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showOtpAlert('A new 6-digit code has been sent to your backup email.', 'success');
        } else {
            showOtpAlert(data.message || 'Could not resend. Please try again.', 'error');
        }
        // Start 60s cooldown
        resendCooldown = 60;
        const tick = () => {
            if (resendCooldown > 0) {
                btn.innerHTML = '<span class="material-symbols-outlined text-sm">refresh</span> Resend in ' + resendCooldown + 's';
                resendCooldown--;
                resendTimer = setTimeout(tick, 1000);
            } else {
                btn.innerHTML = '<span class="material-symbols-outlined text-sm">refresh</span> Resend Code';
                btn.disabled = false;
            }
        };
        tick();
    })
    .catch(() => {
        showOtpAlert('Network error. Please try again.', 'error');
        btn.disabled = false;
        btn.innerHTML = '<span class="material-symbols-outlined text-sm">refresh</span> Resend Code';
    });
}

// Auto-open modal if redirected back with ?verify_otp=1
<?php if ($openOtpModal && $pendingBackupVerif): ?>
document.addEventListener('DOMContentLoaded', openBackupOtpModal);
<?php endif; ?>

// Close on backdrop click
document.getElementById('backupOtpModal').addEventListener('click', function(e) {
    if (e.target === this) closeBackupOtpModal();
});
</script>
<?php endif; ?>
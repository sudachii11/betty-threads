<?php
require_once 'config/database.php';
require_once 'includes/layout.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

$user = current_user();
$userId = (int)($user['id'] ?? 0);

if (($user['user_type'] ?? '') !== 'customer') {
    header('Location: login.php?message=' . urlencode('Access denied. Customer only.') . '&type=error&type_tab=customer');
    exit;
}

$termsRow = fetch_one(
    $pdo,
    "SELECT terms_accepted FROM users WHERE id = ? LIMIT 1",
    [$userId]
);

if ((int)($termsRow['terms_accepted'] ?? 0) !== 1) {
    header('Location: customer_dashboard.php');
    exit;
}

$dbUser = fetch_one($pdo, "SELECT * FROM users WHERE id = ?", [$userId]);

// Check for existing pending deactivation request
$pendingDeactivation = fetch_one(
    $pdo,
    "SELECT id, reason, requested_at FROM account_deactivation_requests WHERE customer_id = ? AND status = 'pending' ORDER BY requested_at DESC LIMIT 1",
    [$userId]
);

$addresses = fetch_all(
    $pdo,
    "SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, created_at DESC",
    [$userId]
);

$returnToCheckout = (isset($_GET['return']) && $_GET['return'] === 'checkout');

$skeletonType = 'settings';
render_head('Customer Settings | Betty Threads');
render_sidebar('customer_settings.php');
?>

<!-- Leaflet -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<style>
    /* Keep the account avatar square before rounding it, at every viewport size. */
    #avatarContainer {
        --avatar-size: clamp(7rem, 30vw, 8rem);
        width: var(--avatar-size);
        height: var(--avatar-size);
        flex: 0 0 var(--avatar-size);
        aspect-ratio: 1 / 1;
        border-radius: 1rem;
        overflow: hidden;
    }

    #avatarPreview {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
    }
</style>

<main class="content-shell">
    <?php render_topbar(''); ?>

    <div class="p-4 md:p-6 xl:p-8 max-w-[1380px] mx-auto">
        <?php render_flash(); ?>

        <!-- HEADER -->
        <section class="mb-8 md:mb-10">
            <div class="flex flex-col md:flex-row md:justify-between md:items-end gap-4 md:gap-6">
                <div class="max-w-2xl">
                    <h1 class="text-3xl md:text-5xl font-extrabold font-headline tracking-tight mb-3 md:mb-4">
                        Account Settings
                    </h1>
                  
                </div>

                <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto">
                    <?php if ($returnToCheckout): ?>
                        <a href="customer_cart.php?reopen_checkout=1"
                           class="px-4 md:px-6 py-3 bg-[#EC1760] hover:bg-[#d61355] text-white text-sm md:text-base font-semibold rounded-xl flex items-center justify-center gap-2 shadow-lg shadow-[#EC1760]/20 transition-all">
                            <span class="material-symbols-outlined">shopping_cart_checkout</span>
                            Return to Checkout
                        </a>
                    <?php endif; ?>
                    <a href="customer_dashboard.php"
                       class="px-4 md:px-6 py-3 bg-white border text-sm md:text-base font-semibold rounded-xl flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined">arrow_back</span>
                        Back to Dashboard
                    </a>
                </div>
            </div>

            <?php if ($returnToCheckout): ?>
            <!-- RETURN TO CHECKOUT NOTICE BANNER -->
            <div class="mt-4 p-4 rounded-2xl bg-[#EC1760]/10 border border-[#EC1760]/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#EC1760] text-white flex items-center justify-center flex-shrink-0">
                        <span class="material-symbols-outlined text-lg">local_shipping</span>
                    </div>
                    <div>
                        <p class="font-bold text-sm text-slate-900">Checking out your order?</p>
                        <p class="text-xs text-slate-600">Add or manage your delivery address below, or return directly to your cart checkout.</p>
                    </div>
                </div>
                <a href="customer_cart.php?reopen_checkout=1"
                   class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-[#EC1760] hover:bg-[#d61355] text-white text-xs font-bold rounded-xl shadow-sm transition">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    Return to Checkout
                </a>
            </div>
            <?php endif; ?>
        </section>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">

            <!-- LEFT -->
            <div class="xl:col-span-8 space-y-6">

                <!-- PROFILE CARD -->
                <section class="panel p-4 md:p-8 border shadow-[0_20px_40px_rgba(30,41,59,0.06)]" id="profile">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-6 md:mb-8">
                        <div>
                            <h2 class="text-lg md:text-xl font-bold">Profile Information</h2>
                        </div>
                        <button
                            type="button"
                            id="toggleEditProfile"
                            class="px-4 py-2 bg-white border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white text-sm font-bold rounded-xl inline-flex items-center gap-2 transition shadow-xs"
                        >
                            <span class="material-symbols-outlined text-sm">edit</span>
                            Edit Profile
                        </button>
                    </div>

                    <form action="actions/save_customer_settings.php" method="post" enctype="multipart/form-data" class="space-y-6" id="profileForm">
                        <div class="flex flex-col md:flex-row gap-6 md:gap-8 items-start">
                            <div class="w-full md:w-64">
                                <label class="block text-sm font-semibold mb-3">Profile Picture</label>

                                <div class="bg-surface-container-low rounded-2xl p-4 border border-outline-variant/10 text-center">
                                    <div 
                                        id="avatarContainer"
                                        class="w-32 h-32 rounded-full overflow-hidden bg-surface-container mx-auto mb-4 border-2 border-primary/20 relative group pointer-events-none opacity-90"
                                    >
                                        <img
                                            id="avatarPreview"
                                            src="<?= e(!empty($dbUser['avatar_url']) ? $dbUser['avatar_url'] : current_avatar()) ?>"
                                            alt="Profile Picture"
                                            class="w-full h-full object-cover transition"
                                            onerror="this.onerror=null; this.src='assets/images/default_facebook_avatar.svg';"
                                        >
                                        <div id="avatarOverlay" class="absolute inset-0 flex items-center justify-center opacity-0 transition bg-black/20 text-white hidden">
                                            <span class="material-symbols-outlined">photo_camera</span>
                                        </div>
                                    </div>

                                    <input
                                        type="file"
                                        name="avatar"
                                        id="avatarInput"
                                        accept="image/*"
                                        class="hidden"
                                    >

                                    <p class="text-[10px] uppercase font-bold text-secondary tracking-wider">
                                        Click photo to change
                                    </p>
                                </div>
                            </div>

                            <div class="flex-1 grid grid-cols-1 md:grid-cols-2 gap-4 w-full">
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-semibold mb-2">Full Name</label>
                                    <input
                                        type="text"
                                        name="full_name"
                                        value="<?= e($dbUser['full_name'] ?? '') ?>"
                                        class="profile-input w-full rounded-xl border border-outline-variant/15 bg-slate-50 px-4 py-3 cursor-not-allowed"
                                        required
                                        disabled
                                    >
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold mb-2">Email Address</label>
                                    <input
                                        type="email"
                                        name="email"
                                        value="<?= e($dbUser['email'] ?? '') ?>"
                                        class="w-full rounded-xl border border-outline-variant/15 bg-slate-50 px-4 py-3 cursor-not-allowed text-slate-500"
                                        required
                                        disabled
                                    >
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold mb-2">Phone Number</label>
                                    <input
                                        type="tel"
                                        name="phone"
                                        value="<?= e($dbUser['phone'] ?? '') ?>"
                                        class="profile-input w-full rounded-xl border border-outline-variant/15 bg-slate-50 px-4 py-3 cursor-not-allowed"
                                        placeholder="09XXXXXXXXX"
                                        pattern="[0-9]*"
                                        maxlength="11"
                                        oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                        disabled
                                    >
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 hidden" id="profileSaveContainer">
                            <button
                                type="submit"
                                name="save_profile"
                                value="1"
                                class="px-5 md:px-6 py-3 bg-[#EC1760] hover:bg-[#d61355] text-white text-sm md:text-base font-semibold rounded-xl inline-flex items-center gap-2 shadow-lg shadow-[#EC1760]/20 hover:scale-[1.01] active:scale-95 transition-all"
                            >
                                <span class="material-symbols-outlined">save</span>
                                Save Changes
                            </button>
                            <button
                                type="button"
                                id="cancelEditProfile"
                                class="px-5 md:px-6 py-3 bg-white border-2 border-slate-200 text-slate-700 text-sm md:text-base font-semibold rounded-xl inline-flex items-center gap-2 ml-2 hover:bg-slate-50 transition"
                            >
                                Cancel
                            </button>
                        </div>
                    </form>
                </section>

                <!-- SAVED ADDRESSES CARD -->
                <section class="panel p-4 md:p-8 border shadow-[0_20px_40px_rgba(30,41,59,0.06)]">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-6 md:mb-8">
                        <div>
                            <h2 class="text-lg md:text-xl font-bold">Saved Addresses</h2>
                            <p class="text-secondary text-sm mt-1">Manage your delivery and billing addresses.</p>
                        </div>
                        <button
                            type="button"
                            onclick="openAddressModal()"
                            class="px-4 py-2 bg-[#EC1760] hover:bg-[#d61355] text-white text-sm font-semibold rounded-xl inline-flex items-center gap-2 shadow-md shadow-[#EC1760]/20 hover:scale-[1.01] active:scale-95 transition-all"
                        >
                            <span class="material-symbols-outlined text-sm">add</span>
                            Add New Address
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php if ($addresses): ?>
                            <?php foreach ($addresses as $addr): ?>
                                <div class="p-4 rounded-2xl border <?= $addr['is_default'] ? 'border-primary bg-primary/5' : 'border-outline-variant/15' ?> relative group">
                                    <?php if ($addr['is_default']): ?>
                                        <span class="absolute top-4 right-4 bg-primary text-white text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider">Default</span>
                                    <?php endif; ?>

                                    <h4 class="font-bold text-slate-900"><?= e($addr['first_name'] . ' ' . $addr['last_name']) ?></h4>
                                    <p class="text-sm text-secondary mt-1"><?= e($addr['phone']) ?></p>
                                    <p class="text-sm text-slate-600 mt-2 line-clamp-2">
                                        <?= e($addr['address']) ?><br>
                                        <?= e($addr['barangay'] ? $addr['barangay'] . ', ' : '') ?><?= e($addr['city']) ?><?= e($addr['province'] ? ', ' . $addr['province'] : '') ?> <?= e($addr['postal_code']) ?>
                                    </p>

                                    <div class="mt-4 pt-4 border-t border-outline-variant/10 flex items-center justify-between">
                                        <div class="flex gap-3">
                                            <button
                                                type="button"
                                                onclick='openAddressModal(<?= json_encode($addr) ?>)'
                                                class="text-xs font-bold text-primary hover:underline"
                                            >
                                                Edit
                                            </button>
                                            <form action="actions/save_customer_settings.php" method="post" class="inline" onsubmit="return confirm('Delete this address?');">
                                                <input type="hidden" name="address_id" value="<?= $addr['id'] ?>">
                                                <?php if ($returnToCheckout): ?>
                                                <input type="hidden" name="return_to" value="checkout">
                                                <?php endif; ?>
                                                <button type="submit" name="delete_address" value="1" class="text-xs font-bold text-error hover:underline">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>

                                        <?php if (!$addr['is_default']): ?>
                                            <form action="actions/save_customer_settings.php" method="post">
                                                <input type="hidden" name="address_id" value="<?= $addr['id'] ?>">
                                                <?php if ($returnToCheckout): ?>
                                                <input type="hidden" name="return_to" value="checkout">
                                                <?php endif; ?>
                                                <button type="submit" name="set_default_address" value="1" class="text-xs font-bold text-secondary hover:text-primary">
                                                    Set as Default
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                        <?php else: ?>
                            <div class="md:col-span-2 text-center py-8 bg-surface-container-low rounded-2xl border border-dashed">
                                <span class="material-symbols-outlined text-slate-300 text-4xl mb-2">location_off</span>
                                <p class="text-secondary text-sm">No addresses saved yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- PASSWORD CARD -->
                <section class="panel p-4 md:p-8 border shadow-[0_20px_40px_rgba(30,41,59,0.06)]">
                    <div class="mb-6 md:mb-8">
                        <h2 class="text-lg md:text-xl font-bold">Security</h2>
                        <p class="text-secondary text-sm mt-1">Change account password.</p>
                    </div>

                    <form action="actions/save_customer_settings.php" method="post" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php if (!empty($_SESSION['google_auth'])): ?>
                            <div class="md:col-span-2 flex items-start gap-3 p-4 rounded-xl bg-blue-50 border border-blue-200 text-sm text-blue-700">
                                <span class="material-symbols-outlined text-blue-500 mt-0.5">info</span>
                                <div>
                                    <p class="font-semibold">You signed in with Google.</p>
                                    <p class="text-xs mt-0.5">You can set a password for your account below. No current password needed, we'll verify via OTP sent to your email.</p>
                                </div>
                            </div>
                        <?php else: ?>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold mb-2">Current Password</label>
                            <div class="relative">
                                <input
                                    type="password"
                                    id="current_password"
                                    name="current_password"
                                    class="w-full rounded-xl border border-outline-variant/15 bg-surface-container-lowest px-4 py-3 pr-12"
                                    required
                                >
                                <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors toggle-password" data-target="current_password" tabindex="-1">
                                    <span class="material-symbols-outlined text-[20px]">visibility</span>
                                </button>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div>
                            <label class="block text-sm font-semibold mb-2">New Password</label>
                            <div class="relative">
                                <input
                                    type="password"
                                    id="new_password"
                                    name="new_password"
                                    class="w-full rounded-xl border border-outline-variant/15 bg-surface-container-lowest px-4 py-3 pr-12"
                                    required
                                    minlength="8"
                                    pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#\$%\^&\*()_\+\-=\[\]{};':\\|,.\<\>\/\?]).{8,}"
                                    title="Must contain at least 8 characters, including 1 uppercase, 1 lowercase, 1 number, and 1 special character."
                                >
                                <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors toggle-password" data-target="new_password" tabindex="-1">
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
                            <label class="block text-sm font-semibold mb-2">Confirm New Password</label>
                            <div class="relative">
                                <input
                                    type="password"
                                    id="confirm_password"
                                    name="confirm_password"
                                    class="w-full rounded-xl border border-outline-variant/15 bg-surface-container-lowest px-4 py-3 pr-12"
                                    required
                                    minlength="8"
                                    pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#\$%\^&\*()_\+\-=\[\]{};':\\|,.\<\>\/\?]).{8,}"
                                    title="Must contain at least 8 characters, including 1 uppercase, 1 lowercase, 1 number, and 1 special character."
                                >
                                <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors toggle-password" data-target="confirm_password" tabindex="-1">
                                    <span class="material-symbols-outlined text-[20px]">visibility</span>
                                </button>
                            </div>
                        </div>

                        <div class="md:col-span-2 pt-2">
                            <button
                                type="submit"
                                name="change_password"
                                value="1"
                                class="px-5 md:px-6 py-3 bg-white border text-sm md:text-base font-semibold rounded-xl inline-flex items-center gap-2"
                            >
                                <span class="material-symbols-outlined">lock</span>
                                Update Password
                            </button>
                        </div>
                    </form>
                </section>

                <!-- EMAIL CARD -->
                <section class="panel p-4 md:p-8 border shadow-[0_20px_40px_rgba(30,41,59,0.06)] mt-6 mb-6" id="email-settings">
                    <div class="mb-6 md:mb-8">
                        <h2 class="text-lg md:text-xl font-bold">Email Address</h2>
                        <p class="text-secondary text-sm mt-1">Change account email address.</p>
                    </div>

                    <form action="actions/save_customer_settings.php" method="post" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold mb-2">New Email Address</label>
                            <input
                                type="email"
                                name="new_email"
                                class="w-full rounded-xl border border-outline-variant/15 bg-surface-container-lowest px-4 py-3"
                                placeholder="Enter new email"
                                required
                            >
                        </div>

                        <?php if (empty($_SESSION['google_auth'])): ?>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-semibold mb-2">Current Password</label>
                                <div class="relative">
                                    <input
                                        type="password"
                                        id="email_current_password"
                                        name="current_password"
                                        class="w-full rounded-xl border border-outline-variant/15 bg-surface-container-lowest px-4 py-3 pr-12"
                                        required
                                    >
                                    <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors toggle-password" data-target="email_current_password" tabindex="-1">
                                        <span class="material-symbols-outlined text-[20px]">visibility</span>
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="md:col-span-2 pt-2">
                            <button
                                type="submit"
                                name="change_email"
                                value="1"
                                class="px-5 md:px-6 py-3 bg-white border text-sm md:text-base font-semibold rounded-xl inline-flex items-center gap-2"
                            >
                                <span class="material-symbols-outlined">mail</span>
                                Update Email Address
                            </button>
                        </div>
                    </form>
                </section>

                <!-- NOTIFICATIONS CARD -->
                <section class="panel p-4 md:p-8 border shadow-[0_20px_40px_rgba(30,41,59,0.06)]">
                    <div class="mb-6 md:mb-8">
                        <h2 class="text-lg md:text-xl font-bold">Notification Settings</h2>
                       
                    </div>

                    <form action="actions/save_customer_settings.php" method="post" class="space-y-4">
                        

                        <label class="flex items-center justify-between gap-4 p-4 rounded-xl bg-surface-container-low border border-outline-variant/10">
                            <div>
                                <p class="font-semibold">Order Notifications</p>
                                <p class="text-sm text-secondary">Get notified about order updates and delivery progress.</p>
                            </div>
                            <input type="hidden" name="order_notifications" value="0">
                            <input
                                type="checkbox"
                                name="order_notifications"
                                value="1"
                                class="h-5 w-5"
                                <?= !empty($dbUser['order_notifications']) ? 'checked' : '' ?>
                            >
                        </label>

                        

                        <div class="pt-2">
                            <button
                                type="submit"
                                name="save_notifications"
                                value="1"
                                class="px-5 md:px-6 py-3 bg-white border text-sm md:text-base font-semibold rounded-xl inline-flex items-center gap-2"
                            >
                                <span class="material-symbols-outlined">notifications</span>
                                Save Notification Settings
                            </button>
                        </div>
                    </form>
                </section>

            </div>

            <!-- RIGHT -->
            <aside class="xl:col-span-4 space-y-6">
                <section class="panel p-4 md:p-8 border shadow-[0_20px_40px_rgba(30,41,59,0.06)]">
                    <h3 class="text-lg md:text-xl font-bold mb-4">Appearance</h3>
            

                    <form action="actions/save_customer_settings.php" method="post" class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold mb-2">Theme</label>
                            <select
                                name="theme"
                                class="w-full rounded-xl border border-outline-variant/15 bg-surface-container-lowest px-4 py-3"
                            >
                                <option value="light" <?= (get_saved_theme() === 'light') ? 'selected' : '' ?>>Light</option>
                                <option value="dark" <?= (get_saved_theme() === 'dark') ? 'selected' : '' ?>>Dark</option>
                            </select>
                        </div>

                        <button
                            type="submit"
                            name="save_theme"
                            value="1"
                            class="w-full px-5 py-3 bg-[#EC1760] hover:bg-[#d61355] text-white font-semibold rounded-xl inline-flex items-center justify-center gap-2 shadow-lg shadow-[#EC1760]/20 hover:scale-[1.01] active:scale-95 transition-all"
                        >
                            <span class="material-symbols-outlined">palette</span>
                            Save Theme
                        </button>
                    </form>
                </section>

                <!-- DEACTIVATION REQUEST CARD -->
                <section class="panel p-4 md:p-8 border shadow-[0_20px_40px_rgba(30,41,59,0.06)]">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="material-symbols-outlined text-amber-600 text-2xl">person_off</span>
                        <h3 class="text-lg md:text-xl font-bold">Request Account Deactivation</h3>
                    </div>

                    <?php if ($pendingDeactivation): ?>
                        <!-- Pending request notice -->
                        <div class="flex flex-col gap-4">
                            <div class="flex items-start gap-3 p-4 rounded-xl bg-amber-50 border border-amber-200">
                                <span class="material-symbols-outlined text-amber-500 mt-0.5 text-xl flex-shrink-0">hourglass_top</span>
                                <div>
                                    <p class="font-semibold text-amber-800 text-sm">Deactivation Request Pending</p>
                                    <p class="text-xs text-amber-700 mt-1">
                                        Your request has been submitted and is awaiting admin review.
                                        Submitted on <strong><?= date('M d, Y \a\t h:i A', strtotime($pendingDeactivation['requested_at'])) ?></strong>.
                                    </p>
                                    <?php if (!empty($pendingDeactivation['reason'])): ?>
                                        <p class="text-xs text-amber-700 mt-2 italic">&ldquo;<?= e($pendingDeactivation['reason']) ?>&rdquo;</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <form action="actions/cancel_deactivation_request.php" method="post"
                                  onsubmit="return confirm('Cancel your deactivation request?');">
                                <input type="hidden" name="request_id" value="<?= (int)$pendingDeactivation['id'] ?>">
                                <button type="submit"
                                    class="w-full px-5 py-3 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl inline-flex items-center justify-center gap-2 hover:bg-slate-50 transition">
                                    <span class="material-symbols-outlined text-sm">cancel</span>
                                    Cancel My Request
                                </button>
                            </form>
                        </div>

                    <?php else: ?>
                        <!-- Submission form -->
                        <p class="text-secondary text-sm mb-5">
                            Submit a request to deactivate your account. An admin will review your request before any action is taken. You can cancel it at any time before it is reviewed.
                        </p>

                        <form action="actions/request_account_deactivation.php" method="post"
                              onsubmit="return confirm('Submit a deactivation request? An admin will review it before your account is deactivated.');">
                            <div class="mb-4">
                                <label class="block text-sm font-semibold mb-2">Reason <span class="text-slate-400 font-normal">(optional)</span></label>
                                <textarea
                                    name="reason"
                                    rows="3"
                                    class="w-full rounded-xl border border-outline-variant/15 bg-surface-container-lowest px-4 py-3 text-sm resize-none"
                                    placeholder="Tell us why you want to deactivate your account..."
                                ></textarea>
                            </div>

                            <button
                                type="submit"
                                class="w-full px-5 py-3 bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold rounded-xl inline-flex items-center justify-center gap-2 transition"
                            >
                                <span class="material-symbols-outlined text-sm">person_off</span>
                                Request Deactivation
                            </button>
                        </form>
                    <?php endif; ?>
                </section>
            </aside>

        </div>
    </div>

    <!-- ADDRESS MODAL -->
    <div id="addressModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-950/60 px-4">
        <div class="w-full max-w-lg rounded-3xl bg-white shadow-2xl overflow-hidden">
            <div class="flex items-center justify-between px-6 py-5 border-b border-slate-200">
                <h3 class="text-xl font-bold" id="addressModalTitle">Add New Address</h3>
                <button type="button" onclick="closeAddressModal()" class="text-slate-500 hover:text-slate-800 text-2xl leading-none">&times;</button>
            </div>

            <form id="customerAddressForm" action="actions/save_customer_settings.php" method="post" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
                <input type="hidden" name="address_id" id="modal_address_id" value="">
                <?php if ($returnToCheckout): ?>
                <input type="hidden" name="return_to" value="checkout">
                <?php endif; ?>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold mb-2">First Name</label>
                        <input type="text" name="first_name" id="modal_first_name" class="w-full rounded-xl border border-slate-300 px-4 py-3" required>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Last Name</label>
                        <input type="text" name="last_name" id="modal_last_name" class="w-full rounded-xl border border-slate-300 px-4 py-3" required>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">Phone Number</label>
                    <input type="text" name="phone" id="modal_phone" class="w-full rounded-xl border border-slate-300 px-4 py-3" placeholder="09XXXXXXXXX" maxlength="11" pattern="09[0-9]{9}" title="Please enter a valid Philippine mobile number starting with 09 (11 digits)." oninput="this.value = this.value.replace(/[^0-9]/g, '');" required>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    <div>
                        <label class="block text-sm font-semibold mb-2">Province</label>
                        <select name="province" id="modal_province" class="w-full rounded-xl border border-slate-300 px-4 py-3 bg-white" required>
                            <option value="">Select Province / NCR</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">City/Municipality</label>
                        <select name="city" id="modal_city" class="w-full rounded-xl border border-slate-300 px-4 py-3 bg-white" disabled required>
                            <option value="">Select City</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    <div>
                        <label class="block text-sm font-semibold mb-2">Barangay</label>
                        <select name="barangay" id="modal_barangay" class="w-full rounded-xl border border-slate-300 px-4 py-3 bg-white" disabled required>
                            <option value="">Select Barangay</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Postal Code</label>
                        <input type="text" name="postal_code" id="modal_postal_code" class="w-full rounded-xl border border-slate-300 px-4 py-3" placeholder="Postal code (4 digits)" maxlength="4" pattern="[0-9]{4}" title="Postal code must be exactly 4 digits." oninput="this.value = this.value.replace(/[^0-9]/g, '');" required>
                        <p id="postalCodeError" class="hidden text-xs text-red-500 mt-1 font-medium">Postal code must be exactly 4 digits.</p>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-sm font-semibold mb-2">Street Name, Building, House No.</label>
                    <input type="text" name="address" id="modal_address" placeholder="e.g. Blk 1 Lot 2, Main St." class="w-full rounded-xl border border-slate-300 px-4 py-3" required>
                </div>

                <div class="mt-4">
                    <label class="block text-sm font-semibold mb-2">Pin your location (Click map or drag marker)</label>
                    <div id="settingsMapPicker" class="w-full h-64 border rounded-xl overflow-hidden mb-2 z-10 relative cursor-pointer"></div>
                    <input type="hidden" name="latitude" id="modal_latitude">
                    <input type="hidden" name="longitude" id="modal_longitude">
                    <p class="text-[10px] text-secondary">Click anywhere on the map or drag the marker. Location restricted to Luzon.</p>
                </div>

                <label class="flex items-center gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                    <input type="checkbox" name="is_default" id="modal_is_default" value="1" class="h-5 w-5 text-primary rounded border-slate-300">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">Set as Default Address</p>
                        <p class="text-xs text-slate-500">This address will be selected by default during checkout.</p>
                    </div>
                </label>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeAddressModal()" class="flex-1 rounded-xl border border-slate-300 px-4 py-3 font-semibold hover:bg-slate-50 transition">Cancel</button>
                    <button type="submit" name="save_address" value="1" class="flex-1 rounded-xl bg-[#EC1760] hover:bg-[#d61355] text-white px-4 py-3 font-semibold shadow-lg shadow-[#EC1760]/20 hover:scale-[1.01] active:scale-95 transition-all">Save Address</button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('avatarInput');
    const preview = document.getElementById('avatarPreview');

    if (!input || !preview) return;

    input.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = function (e) {
            preview.src = e.target.result;
        };
        reader.readAsDataURL(file);
    });

    const editBtn = document.getElementById('toggleEditProfile');
    const cancelBtn = document.getElementById('cancelEditProfile');
    const profileInputs = document.querySelectorAll('.profile-input');
    const saveContainer = document.getElementById('profileSaveContainer');
    const avatarContainer = document.getElementById('avatarContainer');
    const avatarOverlay = document.getElementById('avatarOverlay');
    const avatarInput = document.getElementById('avatarInput');

    if (avatarContainer) {
        avatarContainer.addEventListener('click', function() {
            if (this.classList.contains('pointer-events-none')) return;
            avatarInput.click();
        });
    }

    if (editBtn) {
        editBtn.addEventListener('click', function() {
            profileInputs.forEach(input => {
                input.disabled = false;
                input.classList.remove('bg-slate-50', 'cursor-not-allowed');
                input.classList.add('bg-white');
            });
            saveContainer.classList.remove('hidden');
            this.classList.add('hidden');

            // Unlock avatar
            avatarContainer.classList.remove('pointer-events-none', 'opacity-90');
            avatarContainer.classList.add('cursor-pointer');
            avatarOverlay.classList.remove('hidden');
            avatarContainer.querySelector('img').classList.add('group-hover:scale-110', 'group-hover:opacity-75');
            avatarOverlay.classList.add('group-hover:opacity-100');
        });
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            profileInputs.forEach(input => {
                input.disabled = true;
                input.classList.add('bg-slate-50', 'cursor-not-allowed');
                input.classList.remove('bg-white');
            });
            saveContainer.classList.add('hidden');
            editBtn.classList.remove('hidden');

            // Lock avatar
            avatarContainer.classList.add('pointer-events-none', 'opacity-90');
            avatarContainer.classList.remove('cursor-pointer');
            avatarOverlay.classList.add('hidden');
            avatarContainer.querySelector('img').classList.remove('group-hover:scale-110', 'group-hover:opacity-75');
            avatarOverlay.classList.remove('group-hover:opacity-100');
        });
    }
});

let settingsMap = null;
let settingsMarker = null;
let settingsDefaultLat = 14.5995;
let settingsDefaultLng = 120.9842;

// NCR Hardcoded Cities and Municipalities fallback list
const NCR_CITIES_LIST = [
    { code: '133900000', name: 'City of Manila' },
    { code: '137401000', name: 'City of Mandaluyong' },
    { code: '137402000', name: 'City of Marikina' },
    { code: '137403000', name: 'City of Pasig' },
    { code: '137404000', name: 'Quezon City' },
    { code: '137405000', name: 'City of San Juan' },
    { code: '137501000', name: 'City of Caloocan' },
    { code: '137502000', name: 'City of Malabon' },
    { code: '137503000', name: 'City of Navotas' },
    { code: '137504000', name: 'City of Valenzuela' },
    { code: '137601000', name: 'City of Las Piñas' },
    { code: '137602000', name: 'City of Makati' },
    { code: '137603000', name: 'City of Muntinlupa' },
    { code: '137604000', name: 'City of Parañaque' },
    { code: '137605000', name: 'Pasay City' },
    { code: '137606000', name: 'Pateros' },
    { code: '137607000', name: 'Taguig City' }
];

// Populate Provinces on Load (including NCR)
document.addEventListener('DOMContentLoaded', async () => {
    try {
        const res = await fetch('https://psgc.gitlab.io/api/island-groups/luzon/provinces/');
        let provinces = await res.json();

        // Tag provinces
        provinces = provinces.map(p => ({ ...p, _type: 'province' }));

        // NCR is a region (not a standard province) in PSGC
        const ncr = { code: '130000000', name: 'National Capital Region (NCR)', _type: 'region' };

        const all = [...provinces, ncr];
        all.sort((a, b) => a.name.localeCompare(b.name));

        const provSelect = document.getElementById('modal_province');
        all.forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.name;
            opt.dataset.code = p.code;
            opt.dataset.type = p._type;
            opt.textContent = p.name;
            provSelect.appendChild(opt);
        });
    } catch(e) {
        console.error('Error loading provinces:', e);
    }
});

// Province Change -> Load Cities
document.getElementById('modal_province').addEventListener('change', async function() {
    const citySelect = document.getElementById('modal_city');
    const brgySelect = document.getElementById('modal_barangay');
    citySelect.innerHTML = '<option value="">Select City/Municipality</option>';
    brgySelect.innerHTML = '<option value="">Select Barangay</option>';
    citySelect.disabled = true;
    brgySelect.disabled = true;

    const opt = this.options[this.selectedIndex];
    const code = opt ? opt.dataset.code : null;
    const type = opt ? (opt.dataset.type || 'province') : 'province';
    const provName = opt ? opt.value : '';
    if(!code && !provName) return;

    const isNCR = type === 'region' || type === 'district' || code === '130000000' || provName.includes('NCR') || provName.includes('National Capital Region');

    // Use region endpoint for NCR, or fallback to NCR_CITIES_LIST
    const citiesEndpoint = isNCR
        ? `https://psgc.gitlab.io/api/regions/130000000/cities-municipalities/`
        : `https://psgc.gitlab.io/api/provinces/${code}/cities-municipalities/`;

    try {
        let cities = [];
        try {
            const res = await fetch(citiesEndpoint);
            if (res.ok) {
                cities = await res.json();
            }
        } catch(fetchErr) {
            console.warn('API error fetching cities, checking fallback:', fetchErr);
        }

        // If NCR and API returned empty or failed, use predefined NCR cities
        if ((!cities || cities.length === 0) && isNCR) {
            cities = [...NCR_CITIES_LIST];
        }

        cities.sort((a, b) => a.name.localeCompare(b.name));
        
        cities.forEach(c => {
            const o = document.createElement('option');
            o.value = c.name;
            o.dataset.code = c.code;
            o.textContent = c.name;
            citySelect.appendChild(o);
        });
        citySelect.disabled = false;
    } catch(e) {
        console.error('Error loading cities:', e);
        if (isNCR) {
            NCR_CITIES_LIST.forEach(c => {
                const o = document.createElement('option');
                o.value = c.name;
                o.dataset.code = c.code;
                o.textContent = c.name;
                citySelect.appendChild(o);
            });
            citySelect.disabled = false;
        }
    }
});

// City Change -> Load Barangays
document.getElementById('modal_city').addEventListener('change', async function() {
    const brgySelect = document.getElementById('modal_barangay');
    brgySelect.innerHTML = '<option value="">Select Barangay</option>';
    brgySelect.disabled = true;

    const opt = this.options[this.selectedIndex];
    const code = opt ? opt.dataset.code : null;
    if(!code) return;

    try {
        const res = await fetch(`https://psgc.gitlab.io/api/cities-municipalities/${code}/barangays/`);
        let brgys = await res.json();
        brgys.sort((a, b) => a.name.localeCompare(b.name));
        
        brgys.forEach(b => {
            const o = document.createElement('option');
            o.value = b.name;
            o.textContent = b.name;
            brgySelect.appendChild(o);
        });
        brgySelect.disabled = false;
    } catch(e) {
        console.error('Error loading barangays:', e);
    }
});

function initSettingsMap() {
    if (settingsMap) return;
    settingsMap = L.map('settingsMapPicker', {
        maxBounds: [[11.5, 116.5], [21.5, 127.0]], // Rough box around Luzon
        maxBoundsViscosity: 1.0,
        minZoom: 6
    }).setView([settingsDefaultLat, settingsDefaultLng], 12);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(settingsMap);
    
    settingsMarker = L.marker([settingsDefaultLat, settingsDefaultLng], {draggable: true}).addTo(settingsMap);
    
    function updateSelectedLocation(lat, lng) {
        document.getElementById('modal_latitude').value = lat;
        document.getElementById('modal_longitude').value = lng;
        reverseGeocodeSettingsMap(lat, lng);
    }

    settingsMarker.on('dragend', function(e) {
        const pos = e.target.getLatLng();
        updateSelectedLocation(pos.lat, pos.lng);
    });

    settingsMap.on('click', function(e) {
        settingsMarker.setLatLng(e.latlng);
        updateSelectedLocation(e.latlng.lat, e.latlng.lng);
    });
}

window.confirmSettingsMapLocation = function() {
    if (window.__pendingSettingsMapLocation) {
        const pd = window.__pendingSettingsMapLocation;
        document.getElementById('modal_latitude').value = pd.lat;
        document.getElementById('modal_longitude').value = pd.lng;
        
        if (pd.street) document.getElementById('modal_address').value = pd.street;
        if (pd.postcode) document.getElementById('modal_postal_code').value = pd.postcode;
        
        if (pd.prov) {
            const pSel = document.getElementById('modal_province');
            const provLower = pd.prov.toLowerCase();
            const isNcrLocation = provLower.includes('metro manila') || provLower.includes('manila') || provLower.includes('ncr') || provLower.includes('national capital');
            
            for(let opt of pSel.options) {
                const optValLower = (opt.value || '').toLowerCase();
                const matched = (isNcrLocation && (optValLower.includes('ncr') || optValLower.includes('national capital'))) ||
                                (!isNcrLocation && optValLower && (optValLower.includes(provLower) || provLower.includes(optValLower)));

                if(matched) {
                    pSel.value = opt.value;
                    pSel.dispatchEvent(new Event('change'));
                    
                    if (pd.city) {
                        setTimeout(() => {
                            const cSel = document.getElementById('modal_city');
                            const cityTarget = pd.city.toLowerCase().replace(/city/gi, '').trim();
                            for(let cOpt of cSel.options) {
                                const cVal = (cOpt.value || '').toLowerCase();
                                const cClean = cVal.replace(/city/gi, '').trim();
                                if(cVal && (cVal.includes(pd.city.toLowerCase()) || pd.city.toLowerCase().includes(cVal) || (cityTarget && cClean.includes(cityTarget)))) {
                                    cSel.value = cOpt.value;
                                    cSel.dispatchEvent(new Event('change'));
                                    
                                    if (pd.brgy) {
                                        setTimeout(() => {
                                            const bSel = document.getElementById('modal_barangay');
                                            const brgyTarget = pd.brgy.toLowerCase().replace(/barangay/gi, '').trim();
                                            for(let bOpt of bSel.options) {
                                                const bVal = (bOpt.value || '').toLowerCase();
                                                const bClean = bVal.replace(/barangay/gi, '').trim();
                                                if(bVal && (bVal.includes(pd.brgy.toLowerCase()) || pd.brgy.toLowerCase().includes(bVal) || (brgyTarget && bClean.includes(brgyTarget)))) {
                                                    bSel.value = bOpt.value;
                                                    break;
                                                }
                                            }
                                        }, 800);
                                    }
                                    break;
                                }
                            }
                        }, 800);
                    }
                    break;
                }
            }
        }
        
        settingsMarker.closePopup();
    }
};

async function reverseGeocodeSettingsMap(lat, lng) {
    try {
        const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&addressdetails=1`);
        const data = await res.json();
        
        if(data && data.address) {
            const addr = data.address;
            let prov = addr.state || addr.region || addr.province || '';
            let city = addr.city || addr.town || addr.municipality || '';
            const brgy = addr.village || addr.suburb || addr.quarter || addr.neighbourhood || '';

            // Handle Metro Manila / NCR specifically:
            // OpenStreetMap Nominatim often returns city/district in `city`, `town`, or `municipality`
            // and `state` as "Metro Manila" or "National Capital Region"
            if (!city && (prov.toLowerCase().includes('manila') || prov.toLowerCase().includes('ncr'))) {
                city = addr.county || addr.district || addr.suburb || '';
            }
            if (!prov && (city.toLowerCase().includes('manila') || city.toLowerCase().includes('quezon') || city.toLowerCase().includes('makati') || city.toLowerCase().includes('taguig') || city.toLowerCase().includes('pasig'))) {
                prov = 'National Capital Region (NCR)';
            }
            
            let parts = [];
            if(addr.house_number) parts.push(addr.house_number);
            if(addr.road) parts.push(addr.road);
            if(addr.building) parts.push(addr.building);
            const formattedStreet = parts.join(' ');
            
            const pendingData = {
                lat: lat,
                lng: lng,
                street: formattedStreet,
                postcode: addr.postcode,
                prov: prov,
                city: city,
                brgy: brgy
            };
            window.__pendingSettingsMapLocation = pendingData;
            
            const fullAddress = data.display_name;
            const popupContent = `
                <div class="p-2 min-w-[200px]">
                    <p class="font-bold text-sm mb-1 text-slate-800">Pin Location</p>
                    <p class="text-xs text-slate-600 mb-3">${fullAddress}</p>
                    <button type="button" onclick="window.confirmSettingsMapLocation()" class="w-full bg-[#EC1760] hover:bg-[#d61355] text-white text-xs font-bold py-2 px-3 rounded-lg transition shadow-sm">
                        Confirm this location
                    </button>
                </div>
            `;
            settingsMarker.bindPopup(popupContent).openPopup();
            
            settingsMarker.once('popupclose', function(e) {
                const currLat = parseFloat(document.getElementById('modal_latitude').value);
                const currLng = parseFloat(document.getElementById('modal_longitude').value);
                if ((isNaN(currLat) || currLat !== lat) && (isNaN(currLng) || currLng !== lng)) {
                    if (!isNaN(currLat) && !isNaN(currLng)) {
                        settingsMarker.setLatLng([currLat, currLng]);
                    }
                }
            });
        }
    } catch(e) {}
}

let geocodeSettingsTimeout;
async function forwardGeocodeSettingsMap() {
    if(!settingsMap) return;
    const street = document.getElementById('modal_address').value;
    const prov = document.getElementById('modal_province').value;
    const city = document.getElementById('modal_city').value;
    const brgy = document.getElementById('modal_barangay').value;
    
    let queryParts = [];
    if (street && street.trim() !== '') queryParts.push(street.trim());
    if (brgy) queryParts.push(brgy);
    if (city) queryParts.push(city);
    if (prov) queryParts.push(prov);
    queryParts.push('Philippines');
    
    const query = queryParts.join(', ');
    if (queryParts.length <= 1) return;
    
    try {
        const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&limit=1`);
        const data = await res.json();
        if(data && data.length > 0) {
            const lat = parseFloat(data[0].lat);
            const lon = parseFloat(data[0].lon);
            const zoom = street ? 17 : (brgy ? 15 : (city ? 13 : 10));
            settingsMap.setView([lat, lon], zoom);
            settingsMarker.setLatLng([lat, lon]);
            document.getElementById('modal_latitude').value = lat;
            document.getElementById('modal_longitude').value = lon;
        }
    } catch(e) {}
}

function debouncedForwardGeocodeSettings() {
    clearTimeout(geocodeSettingsTimeout);
    geocodeSettingsTimeout = setTimeout(forwardGeocodeSettingsMap, 1000);
}

document.getElementById('modal_province').addEventListener('change', forwardGeocodeSettingsMap);
document.getElementById('modal_city').addEventListener('change', forwardGeocodeSettingsMap);
document.getElementById('modal_barangay').addEventListener('change', forwardGeocodeSettingsMap);
document.getElementById('modal_address').addEventListener('input', debouncedForwardGeocodeSettings);

async function openAddressModal(data = null) {
    const modal = document.getElementById('addressModal');
    const title = document.getElementById('addressModalTitle');
    const idInput = document.getElementById('modal_address_id');
    const firstName = document.getElementById('modal_first_name');
    const lastName = document.getElementById('modal_last_name');
    const phone = document.getElementById('modal_phone');
    const address = document.getElementById('modal_address');
    const province = document.getElementById('modal_province');
    const city = document.getElementById('modal_city');
    const barangay = document.getElementById('modal_barangay');
    const postalCode = document.getElementById('modal_postal_code');
    const latInput = document.getElementById('modal_latitude');
    const lngInput = document.getElementById('modal_longitude');
    const isDefault = document.getElementById('modal_is_default');

    if (data) {
        title.textContent = 'Edit Address';
        idInput.value = data.id;
        firstName.value = data.first_name;
        lastName.value = data.last_name;
        phone.value = data.phone;
        address.value = data.address;
        postalCode.value = data.postal_code;
        isDefault.checked = parseInt(data.is_default) === 1;
        
        latInput.value = data.latitude || '';
        lngInput.value = data.longitude || '';

        // Select Province
        if(data.province) {
            for(let opt of province.options) {
                if(opt.value === data.province) {
                    province.value = data.province;
                    province.dispatchEvent(new Event('change'));
                    break;
                }
            }
        }
        
        // Select City
        if(data.city) {
            setTimeout(() => {
                for(let opt of city.options) {
                    if(opt.value === data.city) {
                        city.value = data.city;
                        city.dispatchEvent(new Event('change'));
                        break;
                    }
                }
                
                // Select Barangay
                if(data.barangay) {
                    setTimeout(() => {
                        for(let opt of barangay.options) {
                            if(opt.value === data.barangay) {
                                barangay.value = data.barangay;
                                break;
                            }
                        }
                    }, 800);
                }
            }, 800);
        }
    } else {
        title.textContent = 'Add New Address';
        idInput.value = '';
        firstName.value = '';
        lastName.value = '';
        phone.value = '';
        address.value = '';
        province.value = '';
        city.innerHTML = '<option value="">Select City</option>';
        city.disabled = true;
        barangay.innerHTML = '<option value="">Select Barangay</option>';
        barangay.disabled = true;
        postalCode.value = '';
        latInput.value = '';
        lngInput.value = '';
        isDefault.checked = false;
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
    
    // Initialize map
    initSettingsMap();
    setTimeout(() => {
        settingsMap.invalidateSize();
        if(data && data.latitude && data.longitude) {
            settingsMap.setView([data.latitude, data.longitude], 15);
            settingsMarker.setLatLng([data.latitude, data.longitude]);
        } else {
            settingsMap.setView([settingsDefaultLat, settingsDefaultLng], 12);
            settingsMarker.setLatLng([settingsDefaultLat, settingsDefaultLng]);
        }
    }, 100);
}

function closeAddressModal() {
    const modal = document.getElementById('addressModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
}

document.querySelectorAll('.toggle-password').forEach(btn => {
    btn.addEventListener('click', function() {
        const targetId = this.getAttribute('data-target');
        const input = document.getElementById(targetId);
        const icon = this.querySelector('span');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.textContent = 'visibility_off';
        } else {
            input.type = 'password';
            icon.textContent = 'visibility';
        }
    });
});

document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        if (this.elements['new_password']) {
            const newPass = this.elements['new_password'].value;
            const confirmPass = this.elements['confirm_password'] ? this.elements['confirm_password'].value : '';
            if (newPass) {
                const regex = /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#\$%\^&\*()_\+\-=\[\]{};':\\|,.\<\>\/\?]).{8,}$/;
                if (!regex.test(newPass)) {
                    e.preventDefault();
                    alert('Password must contain at least 8 characters, including 1 uppercase, 1 lowercase, 1 number, and 1 special character.');
                    return;
                }
                if (confirmPass && newPass !== confirmPass) {
                    e.preventDefault();
                    alert('Passwords do not match.');
                    return;
                }
            }
        }
    });

    // Address modal phone number validation
    const addressForm = document.getElementById('customerAddressForm');
    if (addressForm) {
        addressForm.addEventListener('submit', function(e) {
            const phoneInput = document.getElementById('modal_phone');
            const phoneVal = (phoneInput?.value || '').trim();
            const phPhoneRegex = /^09\d{9}$/;
            const phoneValidationMsg = 'Please enter a valid Philippine mobile number starting with 09 (11 digits).';

            if (!phPhoneRegex.test(phoneVal)) {
                e.preventDefault();
                if (typeof showErrorModal === 'function') {
                    showErrorModal('Invalid Contact Number', phoneValidationMsg);
                } else {
                    alert(phoneValidationMsg);
                }
                phoneInput?.focus();
                return false;
            }

            const postalInput = document.getElementById('modal_postal_code');
            const postalVal = (postalInput?.value || '').trim();
            const postalErrorEl = document.getElementById('postalCodeError');
            const postalValidationMsg = 'Postal code must be exactly 4 digits.';

            if (!/^\d{4}$/.test(postalVal)) {
                e.preventDefault();
                if (postalErrorEl) postalErrorEl.classList.remove('hidden');
                if (typeof showErrorModal === 'function') {
                    showErrorModal('Invalid Postal Code', postalValidationMsg);
                } else {
                    alert(postalValidationMsg);
                }
                postalInput?.focus();
                return false;
            }
            if (postalErrorEl) postalErrorEl.classList.add('hidden');
        });
    }

    // Auto-open Address Modal if arriving with add_address=1
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('add_address') === '1') {
        setTimeout(() => {
            openAddressModal();
        }, 150);
    }
});
</script>

<?php render_footer(); ?>
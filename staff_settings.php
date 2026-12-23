<?php
require_once 'config/database.php';
require_once 'includes/layout.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

$userType = $_SESSION['user']['user_type'] ?? 'staff';

if (!in_array($userType, ['staff', 'admin'])) {
    header('Location: login.php?message=' . urlencode('Access denied.') . '&type=error');
    exit;
}

$userId = current_user()['id'] ?? 0;
$user = fetch_one($pdo, 'SELECT * FROM users WHERE id = ?', [$userId]);

if (!$user) {
    page_redirect_with_message('login.php', 'User not found.', 'error');
}

$settings = fetch_all($pdo, 'SELECT setting_key, setting_value FROM system_settings');

$map = [];
foreach ($settings as $row) {
    $map[$row['setting_key']] = $row['setting_value'];
}

$currentAvatar = $user['avatar_url'] ?? 'https://via.placeholder.com/120x120/0f766e/ffffff?text=AU';

$activeTab = trim($_GET['tab'] ?? 'profile');
if (!in_array($activeTab, ['profile', 'system', 'notifications'], true)) {
    $activeTab = 'profile';
}

$skeletonType = 'settings';
render_head('Staff Settings | Betty Threads');
render_sidebar('staff_settings.php');
?>
<main class="content-shell">
<?php render_topbar('', false); ?>

<div class="p-4 md:p-6 xl:p-8 max-w-[1380px] mx-auto">
    <?php render_flash(); ?>

    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-10 gap-6">
        <div>
            <h2 class="font-headline text-3xl md:text-5xl font-bold">Settings</h2>
        </div>

        <div class="flex gap-3">
            <a href="staff_settings.php" class="px-6 py-4 rounded-2xl bg-white border border-slate-100 font-bold text-xs uppercase tracking-widest text-slate-600 shadow-sm hover:translate-y-[-2px] transition-all">
                Discard
            </a>
            <button
                form="settingsForm"
                type="submit"
                class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-8 py-4 rounded-2xl shadow-lg shadow-[#EC1760]/20 hover:scale-[1.02] active:scale-95 transition-transform"
            >
                Save Changes
            </button>
        </div>
    </div>

    <!-- SETTINGS TABS -->
    <div class="flex gap-2 p-1.5 bg-slate-100/50 rounded-2xl mb-10 overflow-x-auto no-scrollbar border border-slate-100" data-no-morph>
        <button type="button" data-tab-target="profile" class="settings-tab-btn <?= $activeTab === 'profile' ? 'active' : '' ?> px-6 py-3 rounded-xl font-bold text-xs uppercase tracking-widest transition-all flex items-center gap-2 whitespace-nowrap">
            <span class="material-symbols-outlined text-lg">person</span>
            Profile
        </button>
        <button type="button" data-tab-target="system" class="settings-tab-btn <?= $activeTab === 'system' ? 'active' : '' ?> px-6 py-3 rounded-xl font-bold text-xs uppercase tracking-widest transition-all flex items-center gap-2 whitespace-nowrap">
            <span class="material-symbols-outlined text-lg">settings_suggest</span>
            System
        </button>
        <button type="button" data-tab-target="notifications" class="settings-tab-btn <?= $activeTab === 'notifications' ? 'active' : '' ?> px-6 py-3 rounded-xl font-bold text-xs uppercase tracking-widest transition-all flex items-center gap-2 whitespace-nowrap">
            <span class="material-symbols-outlined text-lg">notifications</span>
            Notifications
        </button>
    </div>

    <form id="settingsForm" action="actions/staff_save_settings.php" method="post" enctype="multipart/form-data" data-no-morph>
        <input type="hidden" name="avatar_remove" id="avatarRemoveInput" value="0">
        <input type="hidden" name="active_tab" id="activeTabInput" value="<?= e($activeTab) ?>">

        <!-- PROFILE TAB -->
        <div data-tab-content="profile" class="settings-section <?= $activeTab === 'profile' ? '' : 'hidden' ?> space-y-8 animate-in fade-in slide-in-from-bottom-2 duration-300">
            <div class="panel p-8">
                <div class="flex items-center gap-4 mb-8 pb-6 border-b border-slate-50">
                    <div class="w-12 h-12 bg-primary/10 text-primary rounded-2xl flex items-center justify-center">
                        <span class="material-symbols-outlined text-2xl">account_circle</span>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold">Profile Settings</h3>
                        <p class="text-xs text-secondary">Update your personal information and staff profile picture.</p>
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
                            <label class="form-label">Staff Role</label>
                            <input class="form-input bg-slate-50 opacity-70 cursor-not-allowed" value="Staff Member" disabled>
                            <p class="text-[10px] text-secondary mt-2 italic px-1">Your core system role is managed by the administrator.</p>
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

        <!-- SYSTEM TAB -->
        <div data-tab-content="system" class="settings-section <?= $activeTab === 'system' ? '' : 'hidden' ?> space-y-8 animate-in fade-in slide-in-from-bottom-2 duration-300">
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
                        <p class="text-xs text-secondary">Customize your workspace visual mode.</p>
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
        </div>

        <!-- NOTIFICATIONS TAB -->
        <div data-tab-content="notifications" class="settings-section <?= $activeTab === 'notifications' ? '' : 'hidden' ?> animate-in fade-in slide-in-from-bottom-2 duration-300">
            <div class="panel p-8">
                <div class="flex items-center gap-4 mb-8 pb-6 border-b border-slate-50">
                    <div class="w-12 h-12 bg-amber-500/10 text-amber-600 rounded-2xl flex items-center justify-center">
                        <span class="material-symbols-outlined text-2xl">notifications_active</span>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold">Alert Preferences</h3>
                        <p class="text-xs text-secondary">Stay informed about stock and transaction updates.</p>
                    </div>
                </div>

                <div class="grid gap-8">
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
        </div>
    </form>
    </form>


    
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
                    <button type="button" class="px-6 py-3 rounded-xl border border-outline-variant text-on-surface-variant font-semibold" data-close-avatar-modal>
                        Cancel
                    </button>
                    <button type="button" id="useAvatarBtn" class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-3 px-7 rounded-xl shadow-md shadow-[#EC1760]/20">
                        Use Image
                    </button>
                </div>
            </div>
        </div>
    </div>

    <?php render_product_modal(); ?>
</div>
</main>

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
            if (activeTabInput) activeTabInput.value = target;

            // Toggle Buttons
            tabBtns.forEach(b => {
                b.classList.remove('active', 'bg-white', 'shadow-sm', 'text-primary');
                b.classList.add('text-slate-500');
            });
            btn.classList.add('active', 'bg-white', 'shadow-sm', 'text-primary');
            btn.classList.remove('text-slate-500');

            // Toggle Sections
            sections.forEach(s => s.classList.add('hidden'));
            const targetSection = document.querySelector(`[data-tab-content="${target}"]`);
            if (targetSection) targetSection.classList.remove('hidden');
        });
    });

    // Initialize active tab visual
    const activeTab = document.querySelector('.settings-tab-btn.active');
    if (activeTab) {
        activeTab.classList.add('bg-white', 'shadow-sm', 'text-primary');
        activeTab.classList.remove('text-slate-500');
        if (activeTabInput) activeTabInput.value = activeTab.getAttribute('data-tab-target');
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

            const fileType = file.type;
            const validTypes = ['image/jpeg', 'image/png'];
            if (!validTypes.includes(fileType)) {
                showErrorModal('Invalid Image Format', 'Please upload JPG or PNG files only.');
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
});
</script>

<?php render_footer(); ?>

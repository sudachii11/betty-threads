<?php
require_once 'config/database.php';
require_once 'includes/layout.php';
require_login();

if (strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? '')) !== 'admin') {
    redirect_with_message('login.php', 'Access denied. Admin only.', 'error');
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    redirect_with_message('accounts.php', 'Invalid account ID.', 'error');
}

$userToEdit = fetch_one($pdo, "SELECT * FROM users WHERE id = ?", [$id]);
if (!$userToEdit || !in_array(strtolower($userToEdit['user_type']), ['admin', 'staff'])) {
    redirect_with_message('accounts.php', 'Account not found.', 'error');
}

// Check editing permission:
// - Staff can be edited by any admin
// - An admin can edit their own account
// - A "Lead Curator" admin can edit other admin accounts
// - A regular admin cannot edit other admin accounts
$currentUserId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
$currentUser = $currentUserId > 0 ? fetch_one($pdo, "SELECT id, email, username, user_type, role FROM users WHERE id = ?", [$currentUserId]) : null;
$isCurrentLeadCurator = is_lead_admin($currentUser ?: ($_SESSION['user'] ?? null));

$currentUserEmail = strtolower(trim($_SESSION['user']['email'] ?? ''));
$isTargetAdmin = (strtolower($userToEdit['user_type'] ?? '') === 'admin');
$isSelf = ($currentUserId > 0 && (int)$userToEdit['id'] === $currentUserId) || ($currentUserEmail !== '' && strtolower(trim($userToEdit['email'] ?? '')) === $currentUserEmail);

if ($isTargetAdmin && !$isSelf && !$isCurrentLeadCurator) {
    redirect_with_message('accounts.php', 'Only the Lead Admin can edit other admin accounts.', 'error');
}

// Format stored phone for display (strip +63 prefix for input field)
$displayPhone = $userToEdit['phone'] ?? '';
if (str_starts_with($displayPhone, '+63')) {
    $digits = substr($displayPhone, 3);
    // Format: XXX XXX XXXX
    $displayPhone = '';
    if (strlen($digits) === 10) {
        $displayPhone = substr($digits,0,3) . ' ' . substr($digits,3,3) . ' ' . substr($digits,6);
    }
}

$skeletonType = 'detail';
render_head('Edit Account | Betty Threads');
render_sidebar('accounts.php');
?>

<main class="content-shell">
    <?php render_topbar('Edit Account', true); ?>

    <div class="p-6 xl:p-8 max-w-[1000px] mx-auto">
        <?php render_flash(); ?>

        <div class="mb-10">
            <a href="accounts.php" class="text-sm font-bold text-slate-500 hover:text-primary transition flex items-center gap-1 mb-2">
                <span class="material-symbols-outlined text-sm">arrow_back</span> Back to Accounts
            </a>
            
            <div class="flex items-center gap-5 mt-4">
                <?php
                    $avatar = !empty($userToEdit['avatar_url']) ? $userToEdit['avatar_url'] : 'https://ui-avatars.com/api/?name=' . urlencode(initials($userToEdit['full_name'] ?? 'BT')) . '&background=0f766e&color=ffffff&size=120';
                ?>
                <img src="<?= e($avatar) ?>" alt="Avatar" class="w-16 h-16 rounded-full object-cover border-4 border-white shadow-md">
                <div>
                    <h2 class="font-headline text-4xl xl:text-5xl font-bold tracking-tight text-slate-900">Edit Account</h2>
                    <p class="text-secondary text-sm mt-1">Updating details for <strong><?= e($userToEdit['full_name']) ?></strong></p>
                </div>
            </div>
        </div>

        <div class="panel p-8">
            <form method="POST" action="actions/update_user.php" class="space-y-8" novalidate>
                <input type="hidden" name="user_id" value="<?= $id ?>">

                <!-- SYSTEM ID (Read-only display) -->
                <div class="flex items-center gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="material-symbols-outlined text-slate-400">badge</span>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">System ID (Auto-generated, cannot be changed)</p>
                        <p class="font-mono font-bold text-slate-800"><?= e($userToEdit['system_id'] ?? $userToEdit['username']) ?></p>
                    </div>
                </div>

                <!-- PERSONAL DETAILS -->
                <div>
                    <h3 class="text-base font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 pb-3 mb-6">Personal Details</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="form-label">Username <span class="text-primary">*</span></label>
                            <input type="text" name="username" value="<?= e($userToEdit['username'] ?? '') ?>" required class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Primary Email</label>
                            <input type="email" name="email" value="<?= e($userToEdit['email'] ?? '') ?>" class="form-input">
                        </div>
                    </div>

                    <div id="adminBackupEmailGroup" class="<?= strtolower($userToEdit['user_type']) === 'admin' ? '' : 'hidden' ?> mb-6 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="flex items-center justify-between mb-2">
                            <label class="form-label mb-0 flex items-center gap-1.5 font-bold text-slate-800">
                                <span class="material-symbols-outlined text-emerald-600 text-lg">mark_email_read</span>
                                Backup / Recovery Email
                            </label>
                            <?php if (!empty($userToEdit['backup_email'])): ?>
                                <?php if (!empty($userToEdit['backup_email_verified'])): ?>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                        <span class="material-symbols-outlined text-xs">verified</span> Verified
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                                        <span class="material-symbols-outlined text-xs">pending</span> Pending Verification
                                    </span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-[11px] text-slate-400 font-medium">Not configured</span>
                            <?php endif; ?>
                        </div>
                        <input type="email" name="backup_email" value="<?= e($userToEdit['backup_email'] ?? '') ?>" placeholder="e.g. personal_backup@gmail.com" class="form-input bg-white">
                        <p class="text-[11px] text-slate-500 mt-1.5">
                            Admins can use their verified backup email to recover their account if access to their primary email is lost. Changing this email resets its verification status and sends an OTP.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="form-label">Last Name <span class="text-primary">*</span></label>
                            <input type="text" name="last_name" value="<?= e($userToEdit['last_name'] ?? '') ?>" required class="form-input capitalize-first">
                        </div>
                        <div>
                            <label class="form-label">First Name <span class="text-primary">*</span></label>
                            <input type="text" name="first_name" value="<?= e($userToEdit['first_name'] ?? '') ?>" required class="form-input capitalize-first">
                        </div>
                        <div>
                            <label class="form-label">Middle Name</label>
                            <input type="text" name="middle_name" value="<?= e($userToEdit['middle_name'] ?? '') ?>" class="form-input capitalize-first">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                        <div>
                            <label class="form-label">Birthday</label>
                            <input type="date" name="birthday" id="bdayInput" value="<?= e($userToEdit['birthday'] ?? '') ?>" class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Age</label>
                            <input type="text" id="ageOutput" class="form-input bg-slate-50 text-slate-500 cursor-not-allowed" readonly placeholder="Calculated automatically">
                        </div>
                        <div>
                            <label class="form-label">Phone Number</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm font-bold">+63</span>
                                <input type="text" name="phone" id="phoneInput" maxlength="13"
                                    class="form-input pl-14" value="<?= e($displayPhone) ?>"
                                    placeholder="9XX XXX XXXX" inputmode="numeric">
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1">Numbers only. Format: 9XX XXX XXXX</p>
                        </div>
                        <div>
                            <label class="form-label">Address</label>
                            <input type="text" name="address" value="<?= e($userToEdit['address'] ?? '') ?>" class="form-input">
                        </div>
                    </div>
                </div>

                <!-- SYSTEM ACCESS -->
                <div>
                    <h3 class="text-base font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 pb-3 mb-6">System Access</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="form-label">Account Type</label>
                            <?php if ($isCurrentLeadCurator): ?>
                                <select name="user_type" required class="form-input">
                                    <option value="staff" <?= strtolower($userToEdit['user_type']) === 'staff' ? 'selected' : '' ?>>Staff</option>
                                    <option value="admin" <?= strtolower($userToEdit['user_type']) === 'admin' ? 'selected' : '' ?>>Admin</option>
                                </select>
                            <?php else: ?>
                                <input type="hidden" name="user_type" value="<?= e($userToEdit['user_type']) ?>">
                                <input type="text" class="form-input bg-slate-50 text-slate-500 cursor-not-allowed capitalize" value="<?= e($userToEdit['user_type']) ?>" disabled>
                                <p class="text-[11px] text-slate-400 mt-1 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[13px]">info</span> Only the Lead Admin can change account types.
                                </p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label class="form-label">Role / Position</label>
                            <input type="text" name="role" value="<?= e($userToEdit['role'] ?? '') ?>" class="form-input">
                        </div>
                    </div>
                </div>

                <!-- SECURITY / PASSWORD -->
                <div>
                    <h3 class="text-base font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 pb-3 mb-6">Security</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="form-label mb-0">Change Password <span class="text-[11px] font-normal text-slate-400">(Leave blank to keep current)</span></label>
                                <button type="button" onclick="generateEditAccountPassword()" class="text-xs font-bold text-[#EC1760] hover:text-[#d61355] flex items-center gap-1 transition">
                                    <span class="material-symbols-outlined text-xs">shuffle</span> Generate
                                </button>
                            </div>
                            <div class="relative">
                                <input type="password" name="new_password" id="editAccountPasswordInput" class="form-input font-mono pr-10" placeholder="••••••••">
                                <button type="button" onclick="toggleEditAccountPasswordVisibility()" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                    <span class="material-symbols-outlined text-sm" id="iconEditAccountPasswordToggle">visibility</span>
                                </button>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1">If changed: min 8 characters with upper, lower, number, &amp; symbol.</p>
                        </div>
                        <div class="flex items-center pt-6">
                            <label class="flex items-center gap-2.5 cursor-pointer">
                                <input type="checkbox" name="force_password_reset" value="1" checked class="rounded text-[#EC1760] focus:ring-[#EC1760]">
                                <span class="text-xs font-bold text-slate-700">Require password change on user's next login</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="pt-4 flex justify-end gap-4">
                    <a href="accounts.php" class="px-8 py-4 rounded-2xl border border-slate-200 font-bold text-sm text-slate-600 hover:bg-slate-50 transition">Cancel</a>
                    <button type="submit" class="signature-gradient text-white px-10 py-4 rounded-2xl font-bold text-sm shadow-lg shadow-primary/20 hover:scale-[1.02] transition-transform">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // ── Birthday → Age ──
    const bdayInput = document.getElementById('bdayInput');
    const ageOutput = document.getElementById('ageOutput');
    function calculateAge() {
        if (!bdayInput.value) { ageOutput.value = ''; return; }
        const bday = new Date(bdayInput.value);
        const today = new Date();
        let age = today.getFullYear() - bday.getFullYear();
        const m = today.getMonth() - bday.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < bday.getDate())) age--;
        ageOutput.value = age >= 0 ? age + ' years old' : 'Invalid Date';
    }
    bdayInput.addEventListener('change', calculateAge);
    calculateAge();

    // ── Phone: numbers only, auto-format ──
    const phoneInput = document.getElementById('phoneInput');
    phoneInput.addEventListener('input', function() {
        let digits = this.value.replace(/\D/g, '');
        if (digits.startsWith('0')) digits = digits.substring(1);
        digits = digits.substring(0, 10);
        let formatted = digits;
        if (digits.length > 6) {
            formatted = digits.substring(0,3) + ' ' + digits.substring(3,6) + ' ' + digits.substring(6);
        } else if (digits.length > 3) {
            formatted = digits.substring(0,3) + ' ' + digits.substring(3);
        }
        this.value = formatted;
    });
    phoneInput.addEventListener('keydown', function(e) {
        const allowed = ['Backspace','Delete','Tab','ArrowLeft','ArrowRight','Home','End'];
        if (!allowed.includes(e.key) && !/^\d$/.test(e.key)) e.preventDefault();
    });

    // ── Toggle Backup Email Group for Admin ──
    const userTypeSelect = document.querySelector('select[name="user_type"]');
    const backupEmailGroup = document.getElementById('adminBackupEmailGroup');
    if (userTypeSelect && backupEmailGroup) {
        userTypeSelect.addEventListener('change', function() {
            if (this.value === 'admin') {
                backupEmailGroup.classList.remove('hidden');
            } else {
                backupEmailGroup.classList.add('hidden');
            }
        });
    }

    // ── Auto-capitalize first letter of each word ──
    document.querySelectorAll('.capitalize-first').forEach(input => {
        input.addEventListener('input', function() {
            const pos = this.selectionStart;
            this.value = this.value.replace(/\b\w/g, c => c.toUpperCase());
            this.setSelectionRange(pos, pos);
        });
    });
});

function generateEditAccountPassword() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%&*';
    const upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    const lower = 'abcdefghjkmnpqrstuvwxyz';
    const digits = '23456789';
    const symbols = '!@#$%&*';
    
    let pwd = [
        upper[Math.floor(Math.random() * upper.length)],
        lower[Math.floor(Math.random() * lower.length)],
        digits[Math.floor(Math.random() * digits.length)],
        symbols[Math.floor(Math.random() * symbols.length)]
    ];
    for (let i = 4; i < 12; i++) {
        pwd.push(chars[Math.floor(Math.random() * chars.length)]);
    }
    for (let i = pwd.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [pwd[i], pwd[j]] = [pwd[j], pwd[i]];
    }
    const input = document.getElementById('editAccountPasswordInput');
    input.value = pwd.join('');
    input.type = 'text';
    const icon = document.getElementById('iconEditAccountPasswordToggle');
    if (icon) icon.textContent = 'visibility_off';
}

function toggleEditAccountPasswordVisibility() {
    const input = document.getElementById('editAccountPasswordInput');
    const icon = document.getElementById('iconEditAccountPasswordToggle');
    if (input.type === 'password') {
        input.type = 'text';
        if (icon) icon.textContent = 'visibility_off';
    } else {
        input.type = 'password';
        if (icon) icon.textContent = 'visibility';
    }
}
</script>

<?php render_footer(); ?>

<?php
require_once 'config/database.php';
require_once 'includes/layout.php';
require_login();

if (strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? '')) !== 'admin') {
    redirect_with_message('login.php', 'Access denied. Admin only.', 'error');
}

$currentAdminId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
$currentAdminUser = $currentAdminId > 0 ? fetch_one($pdo, "SELECT id, email, username, user_type, role FROM users WHERE id = ?", [$currentAdminId]) : null;
$isCurrentLeadCurator = is_lead_admin($currentAdminUser ?: ($_SESSION['user'] ?? null));

$skeletonType = 'detail';
render_head('Create Account | Betty Threads');
render_sidebar('accounts.php');
?>

<main class="content-shell">
    <?php render_topbar('Create New Account', true); ?>

    <div class="p-6 xl:p-8 max-w-[1000px] mx-auto">
        <?php render_flash(); ?>

        <div class="mb-10">
            <a href="accounts.php" class="text-sm font-bold text-slate-500 hover:text-[#EC1760] transition flex items-center gap-1 mb-2">
                <span class="material-symbols-outlined text-sm">arrow_back</span> Back to Accounts
            </a>
            <h2 class="font-headline text-4xl xl:text-5xl font-bold tracking-tight text-slate-900">Create Account</h2>
            <p class="text-secondary text-sm mt-2"></p>
        </div>

        <div class="panel p-8">
            <form method="POST" action="actions/create_staff.php" id="createAccountForm" class="space-y-8" novalidate>
                <input type="hidden" name="return_page" value="../accounts.php">
                
                <!-- PERSONAL DETAILS -->
                <div>
                    <h3 class="text-base font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 pb-3 mb-6">Personal Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="form-label">Last Name <span class="text-[#EC1760]">*</span></label>
                            <input type="text" name="last_name" id="lastNameInput" required autocomplete="family-name"
                                class="form-input capitalize-first" placeholder="e.g. Santos">
                        </div>
                        <div>
                            <label class="form-label">First Name <span class="text-[#EC1760]">*</span></label>
                            <input type="text" name="first_name" id="firstNameInput" required autocomplete="given-name"
                                class="form-input capitalize-first" placeholder="e.g. Maria">
                        </div>
                        <div>
                            <label class="form-label">Middle Name</label>
                            <input type="text" name="middle_name" id="middleNameInput" autocomplete="additional-name"
                                class="form-input capitalize-first" placeholder="e.g. Dela Cruz">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                        <div>
                            <label class="form-label">Birthday</label>
                            <input type="date" name="birthday" id="bdayInput" class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Age</label>
                            <input type="text" id="ageOutput" class="form-input bg-slate-50 text-slate-500 cursor-not-allowed" readonly placeholder="Calculated automatically">
                        </div>
                        <div>
                            <label class="form-label">Phone Number <span class="text-[#EC1760]">*</span></label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm font-bold">+63</span>
                                <input type="text" name="phone" id="phoneInput" required maxlength="13"
                                    class="form-input pl-14" placeholder="9XX XXX XXXX" inputmode="numeric">
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1">Numbers only. Format: 9XX XXX XXXX</p>
                        </div>
                        <div>
                            <label class="form-label">Address</label>
                            <input type="text" name="address" class="form-input" placeholder="e.g. 123 Main St, City">
                        </div>
                    </div>
                </div>

                <!-- SYSTEM ACCESS -->
                <div>
                    <h3 class="text-base font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 pb-3 mb-6">System Access</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="form-label">Account Type <span class="text-[#EC1760]">*</span></label>
                            <select name="user_type" id="userTypeSelect" required class="form-input">
                                <option value="staff">Staff</option>
                                <?php if ($isCurrentLeadCurator): ?>
                                    <option value="admin">Admin</option>
                                <?php endif; ?>
                            </select>
                            <?php if (!$isCurrentLeadCurator): ?>
                                <p class="text-[11px] text-slate-400 mt-1 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[13px]">info</span> Only the Lead Admin can create Admin accounts.
                                </p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label class="form-label">Role / Position</label>
                            <input type="text" name="role" class="form-input" placeholder="e.g. Sales Associate">
                        </div>
                    </div>
                </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                        <div>
                            <label class="form-label">System ID</label>
                            <input type="text" id="previewUsername" name="system_id" class="form-input bg-slate-50 text-slate-500 cursor-not-allowed" readonly value="Assigned on save">
                        </div>
                        <div>
                            <label class="form-label">Username <span class="text-[#EC1760]">*</span></label>
                            <input type="text" name="username" required class="form-input" placeholder="e.g. betty_staff1">
                        </div>
                        <div>
                            <label class="form-label" id="emailLabel">Email <span id="emailOptionalBadge" class="font-normal text-slate-400">(Optional)</span><span id="emailRequiredBadge" class="text-[#EC1760] hidden"> *</span></label>
                            <input type="email" name="email" id="emailInput" class="form-input" placeholder="e.g. name@gmail.com">
                        </div>
                        <div id="backupEmailContainer" class="hidden">
                            <label class="form-label flex items-center justify-between">
                                <span>Backup / Recovery Email (Optional)</span>
                                <span class="text-[10px] text-emerald-600 font-bold uppercase tracking-wider">Admin Only</span>
                            </label>
                            <input type="email" name="backup_email" id="backupEmailInput" class="form-input" placeholder="e.g. personal_admin@gmail.com">
                            <p class="text-[11px] text-slate-400 mt-1">Used to recover admin credentials if primary email is lost.</p>
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="form-label mb-0">Password <span class="text-[11px] font-normal text-slate-400">(Leave blank to auto-generate)</span></label>
                                <button type="button" onclick="generateAccountPassword()" class="text-xs font-bold text-[#EC1760] hover:text-[#d61355] flex items-center gap-1 transition">
                                    <span class="material-symbols-outlined text-xs">shuffle</span> Generate
                                </button>
                            </div>
                            <div class="relative">
                                <input type="password" name="password" id="createAccountPasswordInput" class="form-input font-mono pr-10" placeholder="Auto-generated if blank">
                                <button type="button" onclick="toggleCreatePasswordVisibility()" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                    <span class="material-symbols-outlined text-sm" id="iconCreatePasswordToggle">visibility</span>
                                </button>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1">If entered: min 8 characters with upper, lower, number, &amp; symbol.</p>
                        </div>
                    </div>

                <div class="pt-4 flex flex-wrap justify-end gap-3">
                    <a href="accounts.php" class="px-8 py-4 rounded-2xl border-2 border-[#EC1760] font-bold text-sm text-[#EC1760] hover:bg-[#EC1760] hover:text-white transition">Cancel</a>
                    <button type="button" id="resetFormBtn" class="px-8 py-4 rounded-2xl border border-slate-200 font-bold text-sm text-slate-600 hover:border-[#EC1760] hover:text-[#EC1760] transition flex items-center gap-2">
                        <span class="material-symbols-outlined text-sm">restart_alt</span>
                        Reset
                    </button>
                    <button type="submit" class="bg-[#EC1760] hover:bg-[#d61355] text-white px-10 py-4 rounded-2xl font-bold text-sm shadow-lg shadow-[#EC1760]/30 hover:scale-[1.02] transition-transform flex items-center gap-2">
                        <span class="material-symbols-outlined text-sm">person_add</span>
                        Create Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // ── Auto-capitalize first letter of each word ──
    document.querySelectorAll('.capitalize-first').forEach(input => {
        input.addEventListener('input', function() {
            const pos = this.selectionStart;
            this.value = this.value.replace(/\b\w/g, c => c.toUpperCase());
            this.setSelectionRange(pos, pos);
        });
    });

    // ── Phone: numbers only, auto-format ──
    const phoneInput = document.getElementById('phoneInput');
    phoneInput.addEventListener('input', function() {
        // Strip non-digits
        let digits = this.value.replace(/\D/g, '');
        // If user typed leading 0, strip it (we already show +63)
        if (digits.startsWith('0')) digits = digits.substring(1);
        // Limit to 10 digits (9XX XXX XXXX)
        digits = digits.substring(0, 10);
        // Format: XXX XXX XXXX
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
        if (!allowed.includes(e.key) && !/^\d$/.test(e.key)) {
            e.preventDefault();
        }
    });

    // ── Birthday → Age ──
    const bdayInput = document.getElementById('bdayInput');
    const ageOutput = document.getElementById('ageOutput');
    bdayInput.addEventListener('change', () => {
        if (!bdayInput.value) { ageOutput.value = ''; return; }
        const bday = new Date(bdayInput.value);
        const today = new Date();
        let age = today.getFullYear() - bday.getFullYear();
        const m = today.getMonth() - bday.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < bday.getDate())) age--;
        ageOutput.value = age >= 0 ? age + ' years old' : 'Invalid Date';
    });

    // ── Live Credentials Preview ──
    const lastNameInput  = document.getElementById('lastNameInput');
    const userTypeSelect = document.getElementById('userTypeSelect');
    const previewUsername = document.getElementById('previewUsername');

    let nextId = null; // Cached from server

    async function fetchNextId(type) {
        const res = await fetch(`actions/get_next_id.php?type=${type}`);
        const data = await res.json();
        return data.system_id || data.username || (type === 'admin' ? 'BTA0001' : 'BTS0001');
    }

    async function updatePreview() {
        const lastName = lastNameInput.value.trim().toLowerCase().replace(/\s+/g, '');
        const type     = userTypeSelect.value;

        // Fetch ID if not cached or type changed
        if (!nextId || nextId._type !== type) {
            nextId = await fetchNextId(type);
            nextId._type = type; // tag with type (JS objects allow arbitrary props)
        }

        const id = typeof nextId === 'string' ? nextId : nextId;
        previewUsername.value = id;
    }

    function toggleAdminFields() {
        const backupEmailContainer  = document.getElementById('backupEmailContainer');
        const emailInput            = document.getElementById('emailInput');
        const emailOptionalBadge    = document.getElementById('emailOptionalBadge');
        const emailRequiredBadge    = document.getElementById('emailRequiredBadge');
        const isAdmin = userTypeSelect.value === 'admin';

        // Toggle backup email section
        if (backupEmailContainer) {
            backupEmailContainer.classList.toggle('hidden', !isAdmin);
        }

        // Toggle email required/optional state
        if (emailInput) {
            emailInput.required = isAdmin;
        }
        if (emailOptionalBadge) {
            emailOptionalBadge.classList.toggle('hidden', isAdmin);
        }
        if (emailRequiredBadge) {
            emailRequiredBadge.classList.toggle('hidden', !isAdmin);
        }
    }

    lastNameInput.addEventListener('input', updatePreview);
    userTypeSelect.addEventListener('change', () => { 
        nextId = null; 
        updatePreview(); 
        toggleAdminFields();
    });
    toggleAdminFields();
    // ── Persistent Draft (Restore on Refresh & On Error) ──
    const STORAGE_KEY = 'create_account_form_draft';
    const formElement = document.getElementById('createAccountForm');

    function saveDraft() {
        try {
            const data = {};
            formElement.querySelectorAll('input:not([readonly]), select, textarea').forEach(el => {
                if (!el.name || el.type === 'hidden') return;
                data[el.name] = el.value;
            });
            localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
        } catch (e) {
            console.error('Failed to save draft', e);
        }
    }

    function restoreDraft() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return;
            const data = JSON.parse(raw);
            Object.keys(data).forEach(key => {
                const el = formElement.querySelector(`[name="${key}"]`);
                if (el && !el.readOnly && data[key] !== undefined && data[key] !== null) {
                    el.value = data[key];
                }
            });

            // Recalculate age if birthday was restored
            if (bdayInput && bdayInput.value) {
                bdayInput.dispatchEvent(new Event('change'));
            }

            // Re-trigger phone format if phone was restored
            if (phoneInput && phoneInput.value) {
                phoneInput.dispatchEvent(new Event('input'));
            }
        } catch (e) {
            console.error('Failed to restore draft', e);
        }
    }

    // Restore draft fields before updating preview
    restoreDraft();
    updatePreview(); // Run on page load with restored values

    // Listen for changes to persist
    formElement.addEventListener('input', saveDraft);
    formElement.addEventListener('change', saveDraft);

    // ── Form Validation (keep draft in case server returns error) ──
    formElement.addEventListener('submit', function(e) {
        const lastName  = document.getElementById('lastNameInput').value.trim();
        const firstName = document.getElementById('firstNameInput').value.trim();
        const phone     = phoneInput.value.replace(/\s/g, '');
        const isAdmin   = userTypeSelect.value === 'admin';
        const email     = document.getElementById('emailInput').value.trim();

        if (!lastName || !firstName) {
            e.preventDefault();
            alert('Last Name and First Name are required.');
            return;
        }
        if (phone && phone.length !== 10) {
            e.preventDefault();
            alert('Phone number must be 10 digits (e.g. 9XX XXX XXXX).');
            return;
        }
        if (isAdmin && email === '') {
            e.preventDefault();
            document.getElementById('emailInput').focus();
            alert('Email is required for Admin accounts.');
            return;
        }

        // Save latest state right before submitting
        saveDraft();
    });

    // ── Reset Button ──
    document.getElementById('resetFormBtn').addEventListener('click', () => {
        if (!confirm('Clear all fields and start over?')) return;
        localStorage.removeItem(STORAGE_KEY);
        sessionStorage.removeItem(STORAGE_KEY);
        formElement.querySelectorAll('input:not([readonly]), select, textarea').forEach(el => {
            el.type === 'select-one' ? (el.selectedIndex = 0) : (el.value = '');
        });
        ageOutput.value = '';
        nextId = null;
        updatePreview();
    });
});

function generateRandomPasswordString() {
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
    // Shuffle
    for (let i = pwd.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [pwd[i], pwd[j]] = [pwd[j], pwd[i]];
    }
    return pwd.join('');
}

function generateAccountPassword() {
    const input = document.getElementById('createAccountPasswordInput');
    input.value = generateRandomPasswordString();
    input.type = 'text';
    const icon = document.getElementById('iconCreatePasswordToggle');
    if (icon) icon.textContent = 'visibility_off';
}

function toggleCreatePasswordVisibility() {
    const input = document.getElementById('createAccountPasswordInput');
    const icon = document.getElementById('iconCreatePasswordToggle');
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

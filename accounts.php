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

// Handle Staff & Admin sort filter (newest, oldest)
$staffSort = strtolower(trim((string)($_GET['staff_sort'] ?? '')));
$allowedStaffSorts = ['newest', 'oldest'];
if (!in_array($staffSort, $allowedStaffSorts, true)) {
    $staffSort = '';
}

$staffOrderClause = match ($staffSort) {
    'newest' => 'created_at DESC, id DESC',
    'oldest' => 'created_at ASC, id ASC',
    default  => 'user_type ASC, last_name ASC, first_name ASC',
};

// Handle Customers sort filter (newest, oldest)
$customerSort = strtolower(trim((string)($_GET['customer_sort'] ?? '')));
$allowedCustomerSorts = ['newest', 'oldest'];
if (!in_array($customerSort, $allowedCustomerSorts, true)) {
    $customerSort = '';
}

$customerOrderClause = match ($customerSort) {
    'newest' => 'created_at DESC, id DESC',
    'oldest' => 'created_at ASC, id ASC',
    default  => 'full_name ASC',
};

// Fetch Active Staff & Admin users
$users = fetch_all($pdo, "
    SELECT id, last_name, first_name, middle_name, full_name, username, email, phone, address, birthday, user_type, role, is_active, created_at, avatar_url
    FROM users 
    WHERE user_type IN ('admin', 'staff') AND is_active = 1
    ORDER BY {$staffOrderClause}
");

// Fetch Active Customer users
$customers = fetch_all($pdo, "
    SELECT id, full_name, username, email, phone, is_active, created_at, avatar_url
    FROM users 
    WHERE user_type = 'customer' AND is_active = 1
    ORDER BY {$customerOrderClause}
");

// Fetch pending deactivation requests
$deactivationRequests = fetch_all($pdo, "
    SELECT r.id as request_id, r.customer_id, r.reason, r.requested_at,
           u.full_name, u.email, u.avatar_url
    FROM account_deactivation_requests r
    JOIN users u ON u.id = r.customer_id
    WHERE r.status = 'pending'
    ORDER BY r.requested_at ASC
");

// Build a lookup set of customer IDs with pending requests
$pendingRequestCustomerIds = array_column($deactivationRequests, 'customer_id');

// AJAX handler for live sorting without page reload
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    header('Content-Type: application/json');

    // Render Staff Table Body
    ob_start();
    if (empty($users)) {
        echo '<tr><td colspan="4" class="p-8 text-center text-slate-400">No accounts found.</td></tr>';
    } else {
        foreach ($users as $u) {
            $ln = $u['last_name'] ?? '';
            $fn = $u['first_name'] ?? '';
            $mn = $u['middle_name'] ?? '';
            $displayName = $ln ? "$ln, $fn" . ($mn ? " $mn" : '') : $u['full_name'];
            $avatar = !empty($u['avatar_url']) ? $u['avatar_url'] : 'https://ui-avatars.com/api/?name=' . urlencode(initials($u['full_name'] ?? 'BT')) . '&background=0f766e&color=ffffff&size=120';
            
            $loggedInId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
            $loggedInEmail = strtolower(trim($_SESSION['user']['email'] ?? ''));
            $isSelf = ($loggedInId > 0 && (int)$u['id'] === $loggedInId) || ($loggedInEmail !== '' && strtolower(trim($u['email'] ?? '')) === $loggedInEmail);
            $isMainAdmin = (strtolower($u['username'] ?? '') === 'admin' || (int)$u['id'] === 1);
            $isTargetAdmin = (strtolower($u['user_type'] ?? '') === 'admin');
            $canEdit = (!$isTargetAdmin || $isSelf || $isCurrentLeadCurator);
            $canReset = (!$isTargetAdmin || $isSelf || $isCurrentLeadCurator);
            $canToggleStatus = (!$isTargetAdmin || $isCurrentLeadCurator) && !$isSelf && !$isMainAdmin;
            ?>
            <tr class="hover:bg-slate-50/50 transition" data-search-row>
                <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                        <img src="<?= e($avatar) ?>" alt="Avatar" class="w-10 h-10 rounded-full object-cover border-2 border-white shadow-sm flex-shrink-0">
                        <div>
                            <p class="font-bold text-slate-900"><?= e($displayName) ?></p>
                            <p class="text-sm text-slate-500"><?= e($u['email']) ?> • <span class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded"><?= e($u['username']) ?></span></p>
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4">
                    <div class="flex items-center gap-2">
                        <?php if (strtolower($u['user_type']) === 'admin'): ?>
                            <span class="bg-amber-100 text-amber-800 text-[10px] font-black uppercase tracking-widest px-2.5 py-1 rounded-md">Admin</span>
                        <?php else: ?>
                            <span class="bg-blue-100 text-blue-800 text-[10px] font-black uppercase tracking-widest px-2.5 py-1 rounded-md">Staff</span>
                        <?php endif; ?>
                        <span class="text-xs font-semibold text-slate-500"><?= e($u['role']) ?></span>
                    </div>
                </td>
                <td class="px-6 py-4">
                    <?php if ((int)$u['is_active'] === 1): ?>
                        <span class="flex w-fit items-center gap-1.5 text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                        </span>
                    <?php else: ?>
                        <span class="flex w-fit items-center gap-1.5 text-xs font-bold text-slate-500 bg-slate-100 px-3 py-1 rounded-full border border-slate-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Deactivated
                        </span>
                    <?php endif; ?>
                </td>
                <td class="px-6 py-4 text-right">
                    <div class="flex items-center justify-end gap-2">
                        <?php if ($canEdit): ?>
                            <a href="edit_account.php?id=<?= $u['id'] ?>"
                                class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 hover:text-[#EC1760] hover:bg-[#EC1760]/10 flex items-center justify-center transition"
                                title="Edit Account">
                                <span class="material-symbols-outlined text-sm">edit</span>
                            </a>
                        <?php else: ?>
                            <div class="w-8 h-8"></div>
                        <?php endif; ?>

                        <?php if ($canReset): ?>
                            <button type="button" 
                                class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 hover:text-amber-600 hover:bg-amber-50 flex items-center justify-center transition"
                                onclick="openResetUserPasswordModal(<?= (int)$u['id'] ?>, '<?= e(addslashes($displayName)) ?>', '<?= e(addslashes($u['username'])) ?>')"
                                title="Reset Password">
                                <span class="material-symbols-outlined text-sm">key</span>
                            </button>
                        <?php else: ?>
                            <div class="w-8 h-8"></div>
                        <?php endif; ?>

                        <?php if ($canToggleStatus): ?>
                            <form method="POST" action="actions/toggle_user_status.php" class="inline-block m-0 p-0" id="toggleStatusForm_<?= $u['id'] ?>">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <input type="hidden" name="new_status" value="<?= (int)$u['is_active'] === 1 ? 0 : 1 ?>">
                                <button type="button" 
                                    class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 <?= (int)$u['is_active']===1 ? 'hover:text-red-600 hover:bg-red-50' : 'hover:text-emerald-600 hover:bg-emerald-50' ?> flex items-center justify-center transition"
                                    title="<?= (int)$u['is_active'] === 1 ? 'Deactivate Account' : 'Activate Account' ?>"
                                    onclick="window.showConfirmModal('<?= (int)$u['is_active'] === 1 ? 'Deactivate Account' : 'Activate Account' ?>', 'Are you sure you want to <?= (int)$u['is_active'] === 1 ? 'deactivate' : 'activate' ?> <?= e(addslashes($u['full_name'])) ?>?', () => document.getElementById('toggleStatusForm_<?= $u['id'] ?>').submit())"
                                >
                                    <span class="material-symbols-outlined text-sm"><?= (int)$u['is_active'] === 1 ? 'block' : 'check_circle' ?></span>
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="w-8 h-8"></div>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php
        }
    }
    $staffRowsHtml = ob_get_clean();

    // Render Customer Table Body
    ob_start();
    if (empty($customers)) {
        echo '<tr><td colspan="4" class="p-8 text-center text-slate-400">No customer accounts found.</td></tr>';
    } else {
        foreach ($customers as $c) {
            $cAvatar = !empty($c['avatar_url']) ? $c['avatar_url'] : 'assets/images/default_facebook_avatar.svg';
            $hasPendingRequest = in_array($c['id'], $pendingRequestCustomerIds);
            ?>
            <tr class="hover:bg-slate-50/50 transition" data-search-row>
                <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                        <img src="<?= e($cAvatar) ?>" alt="Avatar" class="w-10 h-10 rounded-full object-cover border-2 border-white shadow-sm flex-shrink-0" onerror="this.onerror=null; this.src='assets/images/default_facebook_avatar.svg';">
                        <div>
                            <p class="font-bold text-slate-900"><?= e($c['full_name']) ?></p>
                            <p class="text-sm text-slate-500"><?= e($c['email']) ?> • <span class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded"><?= e($c['username']) ?></span></p>
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4 text-sm text-slate-600"><?= e($c['phone'] ?: '—') ?></td>
                <td class="px-6 py-4">
                    <?php if (!empty($c['created_at'])): ?>
                        <p class="text-sm font-semibold text-slate-800"><?= date('M d, Y', strtotime($c['created_at'])) ?></p>
                        <?php
                            $joinedTime = strtotime($c['created_at']);
                            $diffDays = floor((time() - $joinedTime) / 86400);
                            if ($diffDays < 1) {
                                $durationText = 'Joined today';
                            } elseif ($diffDays === 1) {
                                $durationText = 'Joined yesterday';
                            } elseif ($diffDays < 30) {
                                $durationText = $diffDays . ' days ago';
                            } elseif ($diffDays < 365) {
                                $months = floor($diffDays / 30);
                                $durationText = $months . ' mo' . ($months > 1 ? 's' : '') . ' ago';
                            } else {
                                $years = floor($diffDays / 365);
                                $durationText = $years . ' yr' . ($years > 1 ? 's' : '') . ' customer';
                            }
                        ?>
                        <p class="text-[11px] text-slate-400 font-medium flex items-center gap-1 mt-0.5">
                            <span class="material-symbols-outlined text-[12px]">schedule</span>
                            <?= e($durationText) ?>
                        </p>
                    <?php else: ?>
                        <span class="text-sm text-slate-400">—</span>
                    <?php endif; ?>
                </td>
                <td class="px-6 py-4">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="flex w-fit items-center gap-1.5 text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                        </span>
                        <?php if ($hasPendingRequest): ?>
                            <span class="flex w-fit items-center gap-1.5 text-xs font-bold text-amber-700 bg-amber-50 px-3 py-1 rounded-full border border-amber-200">
                                <span class="material-symbols-outlined text-[10px]">hourglass_top</span> Deactivation Requested
                            </span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php
        }
    }
    $customerRowsHtml = ob_get_clean();

    echo json_encode([
        'success' => true,
        'staff_rows' => $staffRowsHtml,
        'customer_rows' => $customerRowsHtml,
        'staff_count' => count($users),
        'customer_count' => count($customers)
    ]);
    exit;
}

$skeletonType = 'table';
render_head('Accounts Management | Betty Threads');
render_sidebar('accounts.php');
?>

<main class="content-shell">
    <?php render_topbar('Search accounts...', true); ?>

    <div class="p-6 xl:p-8 max-w-[1400px] mx-auto">
        <?php render_flash(); ?>

        <?php if (!empty($_SESSION['new_account_credentials'])): ?>
        <?php $creds = $_SESSION['new_account_credentials']; unset($_SESSION['new_account_credentials']); ?>
        <!-- Credentials Modal (one-time reveal) -->
        <div id="credentialsModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
            <div class="bg-white w-full max-w-md rounded-[2rem] shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-amber-50 border-b border-amber-100 px-6 py-5 flex items-start gap-4">
                    <div class="w-10 h-10 rounded-xl bg-amber-400 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <span class="material-symbols-outlined text-white text-xl">lock</span>
                    </div>
                    <div>
                        <p class="font-black text-slate-900 text-base"><?= !empty($creds['is_reset']) ? 'Password Reset — Save New Credentials' : 'Account Created — Save These Credentials Now' ?></p>
                        <p class="text-sm text-slate-500 mt-0.5">This will <strong class="text-slate-700">never be shown again</strong>. Hand these securely to <strong class="text-slate-900"><?= e($creds['name']) ?></strong>.</p>
                    </div>
                </div>
                <div class="px-6 py-6 space-y-4">
                    <div>
                        <label class="form-label">Username</label>
                        <input type="text" id="credUsername" class="form-input bg-slate-50 font-mono font-bold text-slate-800 cursor-text select-all" readonly value="<?= e($creds['username']) ?>">
                    </div>
                    <div>
                        <label class="form-label">Email</label>
                        <input type="text" id="credEmail" class="form-input bg-slate-50 font-mono font-bold text-slate-800 cursor-text select-all" readonly value="<?= e($creds['email']) ?>">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="form-label mb-0">Password</label>
                            <button type="button" id="btnEditCredPassword" onclick="toggleEditCredPassword()" class="text-xs font-bold text-[#EC1760] hover:text-[#d61355] flex items-center gap-1 transition">
                                <span class="material-symbols-outlined text-xs">edit</span> <span id="btnEditCredPasswordText">Change Password</span>
                            </button>
                        </div>
                        <div class="relative">
                            <input type="text" id="credPassword" data-user-id="<?= (int)($creds['user_id'] ?? 0) ?>" class="form-input bg-slate-50 font-mono font-bold text-slate-800 cursor-text select-all pr-20 transition" readonly value="<?= e($creds['password']) ?>">
                            
                            <!-- Action buttons inside password input when editing -->
                            <div id="credPasswordEditButtons" class="hidden absolute right-2 top-1/2 -translate-y-1/2 flex items-center gap-1">
                                <button type="button" onclick="generateNewCredPassword()" class="text-slate-400 hover:text-[#EC1760] p-1 transition" title="Generate another password">
                                    <span class="material-symbols-outlined text-base">shuffle</span>
                                </button>
                                <button type="button" onclick="toggleCredPasswordVisibility()" class="text-slate-400 hover:text-slate-600 p-1 transition" title="Toggle visibility">
                                    <span class="material-symbols-outlined text-base" id="iconCredPasswordVisibility">visibility</span>
                                </button>
                            </div>
                        </div>

                        <!-- Edit actions container -->
                        <div id="credPasswordEditRow" class="hidden mt-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <p class="text-[11px] text-slate-500 font-medium">Must be at least 8 characters with 1 uppercase, 1 lowercase, 1 number, and 1 symbol.</p>
                            <div class="flex items-center gap-2 flex-wrap">
                                <button type="button" id="btnSaveNewCredPassword" onclick="saveEditedCredPassword()" class="bg-[#EC1760] hover:bg-[#d61355] text-white px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1 shadow-sm">
                                    <span class="material-symbols-outlined text-xs">save</span> Save New Password
                                </button>
                                <button type="button" onclick="cancelEditCredPassword()" class="bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 px-3 py-1.5 rounded-lg text-xs font-bold transition">
                                    Cancel
                                </button>
                                <span id="credPasswordStatus" class="text-xs font-semibold"></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="px-6 pb-6 flex gap-3">
                    <button type="button" onclick="copyCredentials(this)" class="flex-1 flex items-center justify-center gap-2 px-5 py-3 rounded-xl border-2 border-[#EC1760] font-bold text-sm text-[#EC1760] hover:bg-[#EC1760] hover:text-white transition">
                        <span class="material-symbols-outlined text-sm">content_copy</span>
                        Copy All
                    </button>
                    <button type="button" onclick="closeCredentialsModal()" class="flex-1 bg-[#EC1760] hover:bg-[#d61355] text-white px-5 py-3 rounded-xl font-bold text-sm shadow-md shadow-[#EC1760]/20 transition">
                        I've Saved It
                    </button>
                </div>
            </div>
        </div>
        <script>
        let originalCredPassword = '<?= e(addslashes($creds['password'])) ?>';

        function toggleEditCredPassword() {
            const input = document.getElementById('credPassword');
            const editButtons = document.getElementById('credPasswordEditButtons');
            const editRow = document.getElementById('credPasswordEditRow');
            const btnText = document.getElementById('btnEditCredPasswordText');

            if (input.readOnly) {
                originalCredPassword = input.value;
                input.readOnly = false;
                input.classList.remove('bg-slate-50');
                input.classList.add('bg-white', 'border-[#EC1760]', 'ring-2', 'ring-[#EC1760]/20');
                editButtons.classList.remove('hidden');
                editRow.classList.remove('hidden');
                btnText.textContent = 'Editing Password...';
                input.focus();
                input.select();
            } else {
                cancelEditCredPassword();
            }
        }

        function cancelEditCredPassword() {
            const input = document.getElementById('credPassword');
            const editButtons = document.getElementById('credPasswordEditButtons');
            const editRow = document.getElementById('credPasswordEditRow');
            const btnText = document.getElementById('btnEditCredPasswordText');
            const status = document.getElementById('credPasswordStatus');

            if (originalCredPassword) {
                input.value = originalCredPassword;
            }
            input.readOnly = true;
            input.type = 'text';
            input.classList.add('bg-slate-50');
            input.classList.remove('bg-white', 'border-[#EC1760]', 'ring-2', 'ring-[#EC1760]/20');
            editButtons.classList.add('hidden');
            editRow.classList.add('hidden');
            btnText.textContent = 'Change Password';
            if (status) status.textContent = '';
        }

        function generateNewCredPassword() {
            const input = document.getElementById('credPassword');
            input.value = generateStrongPassword();
            input.type = 'text';
            const icon = document.getElementById('iconCredPasswordVisibility');
            if (icon) icon.textContent = 'visibility';
        }

        function toggleCredPasswordVisibility() {
            const input = document.getElementById('credPassword');
            const icon = document.getElementById('iconCredPasswordVisibility');
            if (input.type === 'password') {
                input.type = 'text';
                if (icon) icon.textContent = 'visibility';
            } else {
                input.type = 'password';
                if (icon) icon.textContent = 'visibility_off';
            }
        }

        async function saveEditedCredPassword() {
            const input = document.getElementById('credPassword');
            const newPassword = input.value.trim();
            const userId = input.dataset.userId || '0';
            const username = document.getElementById('credUsername') ? document.getElementById('credUsername').value : '';
            const email = document.getElementById('credEmail') ? document.getElementById('credEmail').value : '';
            const status = document.getElementById('credPasswordStatus');
            const saveBtn = document.getElementById('btnSaveNewCredPassword');

            if (!newPassword) {
                status.className = 'text-xs font-semibold text-red-500';
                status.textContent = 'Password cannot be blank.';
                return;
            }

            saveBtn.disabled = true;
            saveBtn.innerHTML = '<span class="material-symbols-outlined text-xs animate-spin">progress_activity</span> Saving...';
            status.className = 'text-xs font-semibold text-slate-500';
            status.textContent = '';

            try {
                const formData = new FormData();
                formData.append('user_id', userId);
                formData.append('username', username);
                formData.append('email', email);
                formData.append('password', newPassword);
                formData.append('ajax', '1');

                const res = await fetch('actions/reset_user_password.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const data = await res.json();
                if (data.success) {
                    originalCredPassword = data.password || newPassword;
                    input.value = originalCredPassword;
                    input.readOnly = true;
                    input.type = 'text';
                    input.classList.add('bg-slate-50');
                    input.classList.remove('bg-white', 'border-[#EC1760]', 'ring-2', 'ring-[#EC1760]/20');
                    document.getElementById('credPasswordEditButtons').classList.add('hidden');
                    document.getElementById('credPasswordEditRow').classList.add('hidden');
                    document.getElementById('btnEditCredPasswordText').textContent = 'Change Password';

                    const parentCard = input.closest('.space-y-4');
                    if (parentCard) {
                        const existingBadge = document.getElementById('credSuccessBadge');
                        if (existingBadge) existingBadge.remove();
                        const notif = document.createElement('div');
                        notif.id = 'credSuccessBadge';
                        notif.className = 'p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2 animate-in fade-in';
                        notif.innerHTML = '<span class="material-symbols-outlined text-sm text-emerald-600">check_circle</span> Password updated successfully! New password saved.';
                        parentCard.appendChild(notif);
                        setTimeout(() => { if (notif) notif.remove(); }, 4000);
                    }
                } else {
                    status.className = 'text-xs font-semibold text-red-500';
                    status.textContent = data.message || 'Error updating password.';
                }
            } catch (err) {
                status.className = 'text-xs font-semibold text-red-500';
                status.textContent = 'Connection error. Please try again.';
            } finally {
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<span class="material-symbols-outlined text-xs">save</span> Save New Password';
            }
        }

        function copyCredentials(btn) {
            const u = document.getElementById('credUsername').value;
            const e = document.getElementById('credEmail').value;
            const p = document.getElementById('credPassword').value;
            const text = [
                'System ID: ' + u,
                'Email: ' + e,
                'Password: ' + p
            ].join('\n');
            navigator.clipboard.writeText(text).then(() => {
                const targetBtn = btn || (typeof event !== 'undefined' ? event.currentTarget : null);
                if (targetBtn) {
                    targetBtn.innerHTML = '<span class="material-symbols-outlined text-sm">check</span> Copied!';
                    setTimeout(() => targetBtn.innerHTML = '<span class="material-symbols-outlined text-sm">content_copy</span> Copy All', 2000);
                }
            });
        }
        function closeCredentialsModal() {
            const modal = document.getElementById('credentialsModal');
            if (modal) {
                modal.remove();
            }
        }
        // Account was created successfully: clear the draft from create_account.php
        try {
            localStorage.removeItem('create_account_form_draft');
            sessionStorage.removeItem('create_account_form_draft');
        } catch (e) {}
        </script>
        <?php endif; ?>

        <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-10 gap-6">
            <div>
                <h2 class="font-headline text-5xl xl:text-6xl font-bold tracking-tight text-slate-900">Accounts</h2>
                <p class="text-secondary text-sm mt-2"></p>
            </div>
            <div class="flex items-center gap-3">
                <a href="archived_accounts.php" class="bg-white border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white font-bold px-6 py-4 rounded-2xl transition flex items-center gap-2 shadow-xs">
                    <span class="material-symbols-outlined text-xl">inventory_2</span>
                    Archived Accounts
                </a>
                
                <a href="create_account.php" class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-6 py-4 rounded-2xl shadow-lg shadow-[#EC1760]/30 hover:scale-[1.02] active:scale-95 transition-transform flex items-center gap-2">
                    <span class="material-symbols-outlined text-xl">person_add</span>
                    Create New Account
                </a>
            </div>
        </div>

        <!-- TAB TOGGLE -->
        <div class="flex items-center gap-2 mb-6 bg-slate-100 p-1.5 rounded-2xl w-fit">
            <button id="tab-staff" onclick="switchTab('staff')" class="tab-btn px-6 py-2.5 rounded-xl font-bold text-sm transition-all bg-[#EC1760] text-white shadow-sm">
                <span class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">badge</span>
                    Staff & Admins
                    <span class="tab-count-badge text-[10px] font-black bg-white/20 text-white px-2 py-0.5 rounded-full"><?= count($users) ?></span>
                </span>
            </button>
            <button id="tab-customers" onclick="switchTab('customers')" class="tab-btn px-6 py-2.5 rounded-xl font-bold text-sm transition-all text-slate-500 hover:text-slate-700">
                <span class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">group</span>
                    Customers
                    <span class="tab-count-badge text-[10px] font-black bg-slate-200 text-slate-600 px-2 py-0.5 rounded-full"><?= count($customers) ?></span>
                    <?php if (!empty($deactivationRequests)): ?>
                        <span class="text-[10px] font-black bg-amber-500 text-white px-2 py-0.5 rounded-full" title="Pending deactivation requests"><?= count($deactivationRequests) ?> pending</span>
                    <?php endif; ?>
                </span>
            </button>
        </div>

        <!-- STAFF / ADMIN TABLE -->
        <div id="panel-staff" class="relative">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
            <div id="staffCountLabel" class="text-xs text-slate-500 font-medium">
                Showing <?= count($users) ?> staff and admin account<?= count($users) === 1 ? '' : 's' ?>
            </div>
            <form method="GET" action="accounts.php" id="staffSortForm" class="flex items-center gap-2 m-0" onsubmit="return false;">
                <?php if (isset($_GET['tab'])): ?>
                    <input type="hidden" name="tab" value="<?= e($_GET['tab']) ?>">
                <?php endif; ?>
                <label for="staff_sort_select" class="text-xs font-bold text-slate-500 uppercase tracking-wider whitespace-nowrap flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">sort</span> Sort:
                </label>
                <div class="relative">
                    <select id="staff_sort_select" name="staff_sort" onchange="triggerAccountSort('staff')" class="text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl px-3 py-2 pr-8 focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] transition shadow-xs cursor-pointer appearance-none">
                        <option value="" <?= $staffSort === '' ? 'selected' : '' ?>>Default (Role & Name)</option>
                        <option value="newest" <?= $staffSort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                        <option value="oldest" <?= $staffSort === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                    </select>
                    <span class="material-symbols-outlined text-sm text-slate-400 pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2">expand_more</span>
                </div>
            </form>
        </div>

        <section class="panel overflow-hidden table-wrap relative min-h-[160px]">
            <!-- Staff Loading Overlay -->
            <div id="staffLoadingOverlay" class="hidden absolute inset-0 z-30 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs flex-col justify-start p-6 pointer-events-none space-y-3 transition-opacity duration-200">
                <div class="h-11 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 rounded-xl">
                    <div class="w-48 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-28 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                    <div class="ml-auto w-24 h-4 rounded skeleton-shimmer"></div>
                </div>
                <div class="space-y-2.5">
                    <div class="h-14 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-full skeleton-shimmer shrink-0"></div><div class="space-y-1"><div class="w-36 h-4 rounded skeleton-shimmer"></div><div class="w-48 h-3 rounded skeleton-shimmer"></div></div></div>
                        <div class="w-24 h-5 rounded-full skeleton-shimmer"></div>
                        <div class="w-16 h-5 rounded-full skeleton-shimmer"></div>
                        <div class="ml-auto flex gap-2"><div class="w-8 h-8 rounded-lg skeleton-shimmer"></div><div class="w-8 h-8 rounded-lg skeleton-shimmer"></div></div>
                    </div>
                    <div class="h-14 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-full skeleton-shimmer shrink-0"></div><div class="space-y-1"><div class="w-40 h-4 rounded skeleton-shimmer"></div><div class="w-44 h-3 rounded skeleton-shimmer"></div></div></div>
                        <div class="w-24 h-5 rounded-full skeleton-shimmer"></div>
                        <div class="w-16 h-5 rounded-full skeleton-shimmer"></div>
                        <div class="ml-auto flex gap-2"><div class="w-8 h-8 rounded-lg skeleton-shimmer"></div><div class="w-8 h-8 rounded-lg skeleton-shimmer"></div></div>
                    </div>
                    <div class="h-14 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-full skeleton-shimmer shrink-0"></div><div class="space-y-1"><div class="w-32 h-4 rounded skeleton-shimmer"></div><div class="w-40 h-3 rounded skeleton-shimmer"></div></div></div>
                        <div class="w-24 h-5 rounded-full skeleton-shimmer"></div>
                        <div class="w-16 h-5 rounded-full skeleton-shimmer"></div>
                        <div class="ml-auto flex gap-2"><div class="w-8 h-8 rounded-lg skeleton-shimmer"></div><div class="w-8 h-8 rounded-lg skeleton-shimmer"></div></div>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-surface-container-low/60 border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest font-black text-slate-400">Name / Email</th>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest font-black text-slate-400">Account Type</th>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest font-black text-slate-400">Status</th>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest font-black text-slate-400 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="staffTableBody" class="divide-y divide-slate-50 transition-opacity duration-200">
                        <?php if(empty($users)): ?>
                            <tr><td colspan="4" class="p-8 text-center text-slate-400">No accounts found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $u): ?>
                            <tr class="hover:bg-slate-50/50 transition" data-search-row>
                                <td class="px-6 py-4">
                                    <?php
                                        $ln = $u['last_name'] ?? '';
                                        $fn = $u['first_name'] ?? '';
                                        $mn = $u['middle_name'] ?? '';
                                        $displayName = $ln ? "$ln, $fn" . ($mn ? " $mn" : '') : $u['full_name'];
                                        
                                        $avatar = !empty($u['avatar_url']) ? $u['avatar_url'] : 'https://ui-avatars.com/api/?name=' . urlencode(initials($u['full_name'] ?? 'BT')) . '&background=0f766e&color=ffffff&size=120';
                                    ?>
                                    <div class="flex items-center gap-3">
                                        <img src="<?= e($avatar) ?>" alt="Avatar" class="w-10 h-10 rounded-full object-cover border-2 border-white shadow-sm flex-shrink-0">
                                        <div>
                                            <p class="font-bold text-slate-900"><?= e($displayName) ?></p>
                                            <p class="text-sm text-slate-500"><?= e($u['email']) ?> • <span class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded"><?= e($u['username']) ?></span></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <?php if(strtolower($u['user_type']) === 'admin'): ?>
                                            <span class="bg-amber-100 text-amber-800 text-[10px] font-black uppercase tracking-widest px-2.5 py-1 rounded-md">Admin</span>
                                        <?php else: ?>
                                            <span class="bg-blue-100 text-blue-800 text-[10px] font-black uppercase tracking-widest px-2.5 py-1 rounded-md">Staff</span>
                                        <?php endif; ?>
                                        <span class="text-xs font-semibold text-slate-500"><?= e($u['role']) ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if((int)$u['is_active'] === 1): ?>
                                        <span class="flex w-fit items-center gap-1.5 text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                        </span>
                                    <?php else: ?>
                                        <span class="flex w-fit items-center gap-1.5 text-xs font-bold text-slate-500 bg-slate-100 px-3 py-1 rounded-full border border-slate-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Deactivated
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <?php 
                                            $loggedInId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
                                            $loggedInEmail = strtolower(trim($_SESSION['user']['email'] ?? ''));
                                            $isSelf = ($loggedInId > 0 && (int)$u['id'] === $loggedInId) || ($loggedInEmail !== '' && strtolower(trim($u['email'] ?? '')) === $loggedInEmail);
                                            $isMainAdmin = (strtolower($u['username'] ?? '') === 'admin' || (int)$u['id'] === 1);
                                            
                                            $isTargetAdmin = (strtolower($u['user_type'] ?? '') === 'admin');
                                            $targetRole = strtolower(trim($u['role'] ?? ''));
                                            $isTargetLeadCurator = ($targetRole === 'lead curator' || str_contains($targetRole, 'lead curator'));
                                            
                                            // Permission rules:
                                            // 1. Staff accounts can be edited/reset/deactivated by any admin.
                                            // 2. An admin can always edit/reset their own account (cannot deactivate self).
                                            // 3. If the logged-in admin is a "Lead Curator", they can edit, reset password, and deactivate other admin accounts.
                                            // 4. Otherwise, a regular admin cannot edit, reset password, or deactivate other admin accounts.
                                            $canEdit = (!$isTargetAdmin || $isSelf || $isCurrentLeadCurator);
                                            $canReset = (!$isTargetAdmin || $isSelf || $isCurrentLeadCurator);
                                            $canToggleStatus = (!$isTargetAdmin || $isCurrentLeadCurator) && !$isSelf && !$isMainAdmin;
                                        ?>

                                        <!-- Edit → dedicated page -->
                                        <?php if ($canEdit): ?>
                                            <a href="edit_account.php?id=<?= $u['id'] ?>"
                                                class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 hover:text-[#EC1760] hover:bg-[#EC1760]/10 flex items-center justify-center transition"
                                                title="Edit Account">
                                                <span class="material-symbols-outlined text-sm">edit</span>
                                            </a>
                                        <?php else: ?>
                                            <div class="w-8 h-8"></div>
                                        <?php endif; ?>

                                        <!-- Reset Password -->
                                        <?php if ($canReset): ?>
                                            <button type="button" 
                                                class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 hover:text-amber-600 hover:bg-amber-50 flex items-center justify-center transition"
                                                onclick="openResetUserPasswordModal(<?= (int)$u['id'] ?>, '<?= e(addslashes($displayName)) ?>', '<?= e(addslashes($u['username'])) ?>')"
                                                title="Reset Password">
                                                <span class="material-symbols-outlined text-sm">key</span>
                                            </button>
                                        <?php else: ?>
                                            <div class="w-8 h-8"></div>
                                        <?php endif; ?>

                                        <!-- Toggle Status -->
                                        <?php if ($canToggleStatus): ?>
                                            <form method="POST" action="actions/toggle_user_status.php" class="inline-block m-0 p-0" id="toggleStatusForm_<?= $u['id'] ?>">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <input type="hidden" name="new_status" value="<?= (int)$u['is_active'] === 1 ? 0 : 1 ?>">
                                                <button type="button" 
                                                    class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 <?= (int)$u['is_active']===1 ? 'hover:text-red-600 hover:bg-red-50' : 'hover:text-emerald-600 hover:bg-emerald-50' ?> flex items-center justify-center transition"
                                                    title="<?= (int)$u['is_active'] === 1 ? 'Deactivate Account' : 'Activate Account' ?>"
                                                    onclick="window.showConfirmModal('<?= (int)$u['is_active'] === 1 ? 'Deactivate Account' : 'Activate Account' ?>', 'Are you sure you want to <?= (int)$u['is_active'] === 1 ? 'deactivate' : 'activate' ?> <?= e(addslashes($u['full_name'])) ?>?', () => document.getElementById('toggleStatusForm_<?= $u['id'] ?>').submit())"
                                                >
                                                    <span class="material-symbols-outlined text-sm"><?= (int)$u['is_active'] === 1 ? 'block' : 'check_circle' ?></span>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <div class="w-8 h-8"></div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        </div><!-- /#panel-staff -->

        <!-- CUSTOMERS TABLE -->
        <div id="panel-customers" class="hidden">

        <?php if (!empty($deactivationRequests)): ?>
        <!-- DEACTIVATION REQUESTS PANEL -->
        <section class="panel overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-amber-100 bg-amber-50 flex items-center gap-3">
                <span class="material-symbols-outlined text-amber-600 text-xl">person_off</span>
                <div>
                    <p class="font-bold text-amber-900">Deactivation Requests</p>
                    <p class="text-xs text-amber-700"><?= count($deactivationRequests) ?> customer<?= count($deactivationRequests) > 1 ? 's have' : ' has' ?> requested account deactivation</p>
                </div>
            </div>
            <div class="divide-y divide-slate-100">
                <?php foreach ($deactivationRequests as $req): ?>
                <?php
                    $reqAvatar = !empty($req['avatar_url'])
                        ? $req['avatar_url']
                        : 'https://ui-avatars.com/api/?name=' . urlencode(initials($req['full_name'] ?? 'C')) . '&background=f59e0b&color=ffffff&size=120';
                ?>
                <div class="flex flex-col sm:flex-row sm:items-center gap-4 px-6 py-5">
                    <div class="flex items-center gap-3 flex-1 min-w-0">
                        <img src="<?= e($reqAvatar) ?>" alt="Avatar" class="w-10 h-10 rounded-full object-cover border-2 border-white shadow-sm flex-shrink-0">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 truncate"><?= e($req['full_name']) ?></p>
                            <p class="text-sm text-slate-500 truncate"><?= e($req['email']) ?></p>
                            <p class="text-xs text-slate-400 mt-0.5">Requested <?= date('M d, Y \a\t h:i A', strtotime($req['requested_at'])) ?></p>
                        </div>
                    </div>
                    <?php if (!empty($req['reason'])): ?>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs text-slate-500 font-semibold uppercase tracking-wider mb-1">Reason</p>
                        <p class="text-sm text-slate-700 italic line-clamp-2">&ldquo;<?= e($req['reason']) ?>&rdquo;</p>
                    </div>
                    <?php else: ?>
                    <div class="flex-1 text-sm text-slate-400 italic">No reason provided.</div>
                    <?php endif; ?>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <!-- Approve -->
                        <form method="POST" action="actions/handle_deactivation_request.php" class="inline-block m-0 p-0" id="deactApproveForm_<?= $req['request_id'] ?>">
                            <input type="hidden" name="request_id" value="<?= (int)$req['request_id'] ?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="button"
                                class="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-red-50 text-red-700 border border-red-200 font-bold text-xs hover:bg-red-100 transition"
                                onclick="window.showConfirmModal('Deactivate Account', 'Are you sure you want to approve the deactivation request for <?= e(addslashes($req['full_name'])) ?>? Their account will be immediately deactivated.', () => document.getElementById('deactApproveForm_<?= $req['request_id'] ?>').submit())"
                            >
                                <span class="material-symbols-outlined text-sm">person_off</span>
                                Approve
                            </button>
                        </form>
                        <!-- Reject -->
                        <form method="POST" action="actions/handle_deactivation_request.php" class="inline-block m-0 p-0" id="deactRejectForm_<?= $req['request_id'] ?>">
                            <input type="hidden" name="request_id" value="<?= (int)$req['request_id'] ?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="button"
                                class="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-100 text-slate-600 border border-slate-200 font-bold text-xs hover:bg-slate-200 transition"
                                onclick="window.showConfirmModal('Reject Request', 'Reject the deactivation request for <?= e(addslashes($req['full_name'])) ?>? Their account will remain active and they will be notified.', () => document.getElementById('deactRejectForm_<?= $req['request_id'] ?>').submit())"
                            >
                                <span class="material-symbols-outlined text-sm">block</span>
                                Reject
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
            <div id="customerCountLabel" class="text-xs text-slate-500 font-medium">
                Showing <?= count($customers) ?> customer account<?= count($customers) === 1 ? '' : 's' ?>
            </div>
            <form method="GET" action="accounts.php" id="customerSortForm" class="flex items-center gap-2 m-0" onsubmit="return false;">
                <input type="hidden" name="tab" value="customers">
                <?php if ($staffSort !== ''): ?>
                    <input type="hidden" name="staff_sort" value="<?= e($staffSort) ?>">
                <?php endif; ?>
                <label for="customer_sort_select" class="text-xs font-bold text-slate-500 uppercase tracking-wider whitespace-nowrap flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">sort</span> Sort:
                </label>
                <div class="relative">
                    <select id="customer_sort_select" name="customer_sort" onchange="triggerAccountSort('customers')" class="text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl px-3 py-2 pr-8 focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] transition shadow-xs cursor-pointer appearance-none">
                        <option value="" <?= $customerSort === '' ? 'selected' : '' ?>>Default (Name A-Z)</option>
                        <option value="newest" <?= $customerSort === 'newest' ? 'selected' : '' ?>>Newest Customer (Most Recent)</option>
                        <option value="oldest" <?= $customerSort === 'oldest' ? 'selected' : '' ?>>Longest Customer (First to Register)</option>
                    </select>
                    <span class="material-symbols-outlined text-sm text-slate-400 pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2">expand_more</span>
                </div>
            </form>
        </div>

        <section class="panel overflow-hidden table-wrap relative min-h-[160px]">
            <!-- Customer Loading Overlay -->
            <div id="customerLoadingOverlay" class="hidden absolute inset-0 z-30 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs flex-col justify-start p-6 pointer-events-none space-y-3 transition-opacity duration-200">
                <div class="h-11 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 rounded-xl">
                    <div class="w-48 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-28 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                    <div class="ml-auto w-20 h-4 rounded skeleton-shimmer"></div>
                </div>
                <div class="space-y-2.5">
                    <div class="h-14 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-full skeleton-shimmer shrink-0"></div><div class="space-y-1"><div class="w-36 h-4 rounded skeleton-shimmer"></div><div class="w-44 h-3 rounded skeleton-shimmer"></div></div></div>
                        <div class="w-28 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="ml-auto w-16 h-5 rounded-full skeleton-shimmer"></div>
                    </div>
                    <div class="h-14 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-full skeleton-shimmer shrink-0"></div><div class="space-y-1"><div class="w-40 h-4 rounded skeleton-shimmer"></div><div class="w-48 h-3 rounded skeleton-shimmer"></div></div></div>
                        <div class="w-28 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="ml-auto w-16 h-5 rounded-full skeleton-shimmer"></div>
                    </div>
                    <div class="h-14 w-full px-4 flex items-center gap-6 border-b border-slate-100 dark:border-slate-800/60">
                        <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-full skeleton-shimmer shrink-0"></div><div class="space-y-1"><div class="w-32 h-4 rounded skeleton-shimmer"></div><div class="w-40 h-3 rounded skeleton-shimmer"></div></div></div>
                        <div class="w-28 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                        <div class="ml-auto w-16 h-5 rounded-full skeleton-shimmer"></div>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-surface-container-low/60 border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest font-black text-slate-400">Name / Email</th>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest font-black text-slate-400">Phone</th>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest font-black text-slate-400">Joined</th>
                            <th class="px-6 py-4 text-[11px] uppercase tracking-widest font-black text-slate-400">Status</th>
                        </tr>
                    </thead>
                    <tbody id="customerTableBody" class="divide-y divide-slate-50 transition-opacity duration-200">
                        <?php if(empty($customers)): ?>
                            <tr><td colspan="4" class="p-8 text-center text-slate-400">No customer accounts found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($customers as $c): ?>
                            <?php
                                $cAvatar = !empty($c['avatar_url']) ? $c['avatar_url'] : 'assets/images/default_facebook_avatar.svg';
                                $hasPendingRequest = in_array($c['id'], $pendingRequestCustomerIds);
                            ?>
                            <tr class="hover:bg-slate-50/50 transition" data-search-row>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <img src="<?= e($cAvatar) ?>" alt="Avatar" class="w-10 h-10 rounded-full object-cover border-2 border-white shadow-sm flex-shrink-0" onerror="this.onerror=null; this.src='assets/images/default_facebook_avatar.svg';">
                                        <div>
                                            <p class="font-bold text-slate-900"><?= e($c['full_name']) ?></p>
                                            <p class="text-sm text-slate-500"><?= e($c['email']) ?> • <span class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded"><?= e($c['username']) ?></span></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-600"><?= e($c['phone'] ?: '—') ?></td>
                                <td class="px-6 py-4">
                                    <?php if (!empty($c['created_at'])): ?>
                                        <p class="text-sm font-semibold text-slate-800"><?= date('M d, Y', strtotime($c['created_at'])) ?></p>
                                        <?php
                                            $joinedTime = strtotime($c['created_at']);
                                            $diffDays = floor((time() - $joinedTime) / 86400);
                                            if ($diffDays < 1) {
                                                $durationText = 'Joined today';
                                            } elseif ($diffDays === 1) {
                                                $durationText = 'Joined yesterday';
                                            } elseif ($diffDays < 30) {
                                                $durationText = $diffDays . ' days ago';
                                            } elseif ($diffDays < 365) {
                                                $months = floor($diffDays / 30);
                                                $durationText = $months . ' mo' . ($months > 1 ? 's' : '') . ' ago';
                                            } else {
                                                $years = floor($diffDays / 365);
                                                $durationText = $years . ' yr' . ($years > 1 ? 's' : '') . ' customer';
                                            }
                                        ?>
                                        <p class="text-[11px] text-slate-400 font-medium flex items-center gap-1 mt-0.5">
                                            <span class="material-symbols-outlined text-[12px]">schedule</span>
                                            <?= e($durationText) ?>
                                        </p>
                                    <?php else: ?>
                                        <span class="text-sm text-slate-400">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="flex w-fit items-center gap-1.5 text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                        </span>
                                        <?php if ($hasPendingRequest): ?>
                                            <span class="flex w-fit items-center gap-1.5 text-xs font-bold text-amber-700 bg-amber-50 px-3 py-1 rounded-full border border-amber-200">
                                                <span class="material-symbols-outlined text-[10px]">hourglass_top</span> Deactivation Requested
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        </div><!-- /#panel-customers -->

    </div>

    <!-- Reset Password Modal (Allow admin to set/change given password) -->
    <div id="resetUserPasswordModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-md rounded-[2rem] shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
            <div class="bg-amber-50 border-b border-amber-100 px-6 py-5 flex items-start gap-4">
                <div class="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center flex-shrink-0 mt-0.5 shadow-sm">
                    <span class="material-symbols-outlined text-white text-xl">key</span>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between">
                        <p class="font-black text-slate-900 text-base">Reset Password</p>
                        <button type="button" onclick="closeResetUserPasswordModal()" class="text-slate-400 hover:text-slate-600 transition">
                            <span class="material-symbols-outlined text-lg">close</span>
                        </button>
                    </div>
                    <p class="text-sm text-slate-500 mt-0.5 truncate">Reset password for <strong class="text-slate-900" id="resetModalUserName">User</strong></p>
                </div>
            </div>

            <form method="POST" action="actions/reset_user_password.php" id="actionResetUserPasswordForm" class="p-6 space-y-4">
                <input type="hidden" name="user_id" id="resetModalUserId" value="0">

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="form-label mb-0">Temporary / New Password <span class="text-[#EC1760]">*</span></label>
                        <button type="button" onclick="generateResetModalPassword()" class="text-xs font-bold text-[#EC1760] hover:text-[#d61355] flex items-center gap-1 transition">
                            <span class="material-symbols-outlined text-xs">shuffle</span> Generate New
                        </button>
                    </div>
                    <div class="relative">
                        <input type="text" name="password" id="resetModalPasswordInput" required
                            class="form-input font-mono font-bold text-slate-800 pr-12 focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760]"
                            placeholder="Enter custom or generated password">
                        <button type="button" onclick="toggleResetModalPasswordVisibility()" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition" title="Toggle visibility">
                            <span class="material-symbols-outlined text-sm" id="iconResetModalToggle">visibility</span>
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">Min 8 chars with 1 uppercase, 1 lowercase, 1 number, and 1 symbol (!@#$%&*).</p>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="force_reset" value="1" checked class="mt-0.5 rounded text-[#EC1760] focus:ring-[#EC1760]">
                        <div class="text-xs">
                            <p class="font-bold text-slate-800">Require password change on next login</p>
                            <p class="text-slate-500 mt-0.5">Staff member will be prompted to set their own new password upon signing in.</p>
                        </div>
                    </label>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeResetUserPasswordModal()" class="flex-1 px-5 py-3 rounded-xl border border-slate-200 font-bold text-sm text-slate-600 hover:bg-slate-50 transition">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 bg-[#EC1760] hover:bg-[#d61355] text-white px-5 py-3 rounded-xl font-bold text-sm shadow-md shadow-[#EC1760]/20 transition flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-sm">lock_reset</span>
                        Set Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>


<script>
function generateStrongPassword() {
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
    return pwd.join('');
}

function openResetUserPasswordModal(id, fullName, username) {
    document.getElementById('resetModalUserId').value = id;
    document.getElementById('resetModalUserName').textContent = fullName + (username ? ' (@' + username + ')' : '');
    const pwdInput = document.getElementById('resetModalPasswordInput');
    pwdInput.value = generateStrongPassword();
    pwdInput.type = 'text';
    const icon = document.getElementById('iconResetModalToggle');
    if (icon) icon.textContent = 'visibility';
    const modal = document.getElementById('resetUserPasswordModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeResetUserPasswordModal() {
    const modal = document.getElementById('resetUserPasswordModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

function generateResetModalPassword() {
    const input = document.getElementById('resetModalPasswordInput');
    input.value = generateStrongPassword();
    input.type = 'text';
    const icon = document.getElementById('iconResetModalToggle');
    if (icon) icon.textContent = 'visibility';
}

function toggleResetModalPasswordVisibility() {
    const input = document.getElementById('resetModalPasswordInput');
    const icon = document.getElementById('iconResetModalToggle');
    if (input.type === 'password') {
        input.type = 'text';
        if (icon) icon.textContent = 'visibility';
    } else {
        input.type = 'password';
        if (icon) icon.textContent = 'visibility_off';
    }
}

let accountSortAbortCtrl = null;

function triggerAccountSort(targetTab) {
    if (accountSortAbortCtrl) {
        accountSortAbortCtrl.abort();
    }
    accountSortAbortCtrl = new AbortController();

    const staffSortSelect = document.getElementById('staff_sort_select');
    const customerSortSelect = document.getElementById('customer_sort_select');
    const staffSortVal = staffSortSelect ? staffSortSelect.value : '';
    const customerSortVal = customerSortSelect ? customerSortSelect.value : '';

    const staffOverlay = document.getElementById('staffLoadingOverlay');
    const customerOverlay = document.getElementById('customerLoadingOverlay');
    const staffTbody = document.getElementById('staffTableBody');
    const customerTbody = document.getElementById('customerTableBody');

    // Show loading indicator
    if (targetTab === 'staff') {
        if (staffOverlay) staffOverlay.classList.remove('hidden');
        if (staffTbody) staffTbody.classList.add('opacity-40');
    } else {
        if (customerOverlay) customerOverlay.classList.remove('hidden');
        if (customerTbody) customerTbody.classList.add('opacity-40');
    }

    const params = new URLSearchParams();
    params.set('ajax', '1');
    if (targetTab) params.set('tab', targetTab);
    if (staffSortVal) params.set('staff_sort', staffSortVal);
    if (customerSortVal) params.set('customer_sort', customerSortVal);

    fetch('accounts.php?' + params.toString(), {
        signal: accountSortAbortCtrl.signal,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => {
        if (!res.ok) throw new Error('Network error: ' + res.status);
        return res.json();
    })
    .then(data => {
        if (data.success) {
            if (staffTbody && data.staff_rows !== undefined) {
                staffTbody.innerHTML = data.staff_rows;
            }
            if (customerTbody && data.customer_rows !== undefined) {
                customerTbody.innerHTML = data.customer_rows;
            }

            // Update count labels and tab badges
            const staffCountEl = document.getElementById('staffCountLabel');
            if (staffCountEl && data.staff_count !== undefined) {
                staffCountEl.textContent = 'Showing ' + data.staff_count + ' staff and admin account' + (data.staff_count === 1 ? '' : 's');
            }
            const custCountEl = document.getElementById('customerCountLabel');
            if (custCountEl && data.customer_count !== undefined) {
                custCountEl.textContent = 'Showing ' + data.customer_count + ' customer account' + (data.customer_count === 1 ? '' : 's');
            }

            // Update URL query parameters cleanly without refreshing the page
            const newUrl = new URL(window.location.href);
            if (targetTab) newUrl.searchParams.set('tab', targetTab);
            if (staffSortVal) {
                newUrl.searchParams.set('staff_sort', staffSortVal);
            } else {
                newUrl.searchParams.delete('staff_sort');
            }
            if (customerSortVal) {
                newUrl.searchParams.set('customer_sort', customerSortVal);
            } else {
                newUrl.searchParams.delete('customer_sort');
            }
            window.history.replaceState({}, '', newUrl.toString());

            // Re-apply topbar search filter if search input has a query
            const searchInput = document.querySelector('[data-search-input]');
            if (searchInput && searchInput.value.trim() !== '') {
                const q = searchInput.value.trim().toLowerCase();
                document.querySelectorAll('[data-search-row]').forEach((row) => {
                    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
            }
        }
    })
    .catch(err => {
        if (err.name !== 'AbortError') {
            console.error('Account sort failed:', err);
        }
    })
    .finally(() => {
        if (staffOverlay) staffOverlay.classList.add('hidden');
        if (staffTbody) staffTbody.classList.remove('opacity-40');
        if (customerOverlay) customerOverlay.classList.add('hidden');
        if (customerTbody) customerTbody.classList.remove('opacity-40');
    });
}

function switchTab(tab) {
    const staffPanel     = document.getElementById('panel-staff');
    const customersPanel = document.getElementById('panel-customers');
    const staffBtn       = document.getElementById('tab-staff');
    const customersBtn   = document.getElementById('tab-customers');

    if (tab === 'staff') {
        staffPanel.classList.remove('hidden');
        customersPanel.classList.add('hidden');
        staffBtn.classList.add('bg-[#EC1760]', 'text-white', 'shadow-sm');
        staffBtn.classList.remove('text-slate-500');
        staffBtn.querySelector('.tab-count-badge').className = 'tab-count-badge text-[10px] font-black bg-white/20 text-white px-2 py-0.5 rounded-full';
        
        customersBtn.classList.remove('bg-[#EC1760]', 'text-white', 'shadow-sm');
        customersBtn.classList.add('text-slate-500');
        customersBtn.querySelector('.tab-count-badge').className = 'tab-count-badge text-[10px] font-black bg-slate-200 text-slate-600 px-2 py-0.5 rounded-full';
    } else {
        customersPanel.classList.remove('hidden');
        staffPanel.classList.add('hidden');
        customersBtn.classList.add('bg-[#EC1760]', 'text-white', 'shadow-sm');
        customersBtn.classList.remove('text-slate-500');
        customersBtn.querySelector('.tab-count-badge').className = 'tab-count-badge text-[10px] font-black bg-white/20 text-white px-2 py-0.5 rounded-full';

        staffBtn.classList.remove('bg-[#EC1760]', 'text-white', 'shadow-sm');
        staffBtn.classList.add('text-slate-500');
        staffBtn.querySelector('.tab-count-badge').className = 'tab-count-badge text-[10px] font-black bg-slate-200 text-slate-600 px-2 py-0.5 rounded-full';
    }

    const url = new URL(window.location.href);
    url.searchParams.set('tab', tab);
    window.history.replaceState({}, '', url.toString());
}

document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    const tab = params.get('tab');
    if (tab === 'customers' || tab === 'staff') {
        switchTab(tab);
    }
});

function closeModal(id) {
    const modal = document.getElementById(id);
    modal.classList.add('opacity-0');
    modal.querySelector('.modal-content').classList.add('scale-95');
    setTimeout(() => {
        modal.classList.remove('flex');
        modal.classList.add('hidden');
    }, 300);
}
</script>

<?php render_footer(); ?>

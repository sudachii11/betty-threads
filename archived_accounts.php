<?php
require_once 'config/database.php';
require_once 'includes/layout.php';
require_login();

if (strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? '')) !== 'admin') {
    redirect_with_message('login.php', 'Access denied. Admin only.', 'error');
}

// Fetch Archived users
$archivedAccounts = fetch_all($pdo, "
    SELECT id, full_name, username, email, avatar_url, user_type, role
    FROM users 
    WHERE is_active = 0
    ORDER BY user_type ASC, full_name ASC
");

$skeletonType = 'table';
render_head('Archived Accounts | Betty Threads');
render_sidebar('accounts.php');
?>

<main class="content-shell">
    <?php render_topbar('Search archived accounts...', true); ?>

    <div class="p-6 xl:p-8 max-w-[1400px] mx-auto">
        
        <div class="mb-10">
            <a href="accounts.php" class="text-sm font-bold text-slate-500 hover:text-primary transition flex items-center gap-1 mb-2">
                <span class="material-symbols-outlined text-sm">arrow_back</span> Back to Accounts
            </a>
            
            <h2 class="font-headline text-5xl xl:text-6xl font-bold tracking-tight text-slate-900 mt-4">Archived Accounts</h2>
            <p class="text-secondary text-sm mt-2">View and restore deactivated staff and customer accounts.</p>
        </div>

        <section class="panel p-6 md:p-8">
            <?php if (empty($archivedAccounts)): ?>
                <div class="p-8 text-center border-2 border-dashed border-slate-200 rounded-2xl bg-slate-50">
                    <p class="text-slate-400 font-bold">No accounts have been archived.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    <?php foreach ($archivedAccounts as $acc): ?>
                        <?php 
                            $accAvatar = !empty($acc['avatar_url']) ? $acc['avatar_url'] : 'https://ui-avatars.com/api/?name=' . urlencode(initials($acc['full_name'] ?? 'BT')) . '&background=0f766e&color=ffffff&size=120';
                        ?>
                        <div class="flex flex-col p-6 rounded-3xl border border-slate-100 bg-white shadow-sm hover:shadow-md transition gap-5">
                            <div class="flex items-center gap-4">
                                <img src="<?= e($accAvatar) ?>" class="w-14 h-14 rounded-full object-cover border-2 border-slate-100">
                                <div class="flex-1">
                                    <span class="font-bold text-slate-900 text-lg block leading-tight truncate"><?= e($acc['full_name']) ?></span>
                                    <span class="text-xs font-black text-slate-400 uppercase tracking-widest mt-1 block"><?= e($acc['user_type']) ?></span>
                                </div>
                            </div>
                            
                            <form method="POST" action="actions/toggle_user_status.php" class="m-0 p-0 w-full" id="restoreForm_<?= $acc['id'] ?>">
                                <input type="hidden" name="user_id" value="<?= $acc['id'] ?>">
                                <input type="hidden" name="new_status" value="1">
                                <input type="hidden" name="redirect_to" value="../archived_accounts.php">
                                <button type="button" 
                                    class="w-full font-bold text-sm text-emerald-600 bg-emerald-50 hover:bg-emerald-100 px-4 py-3 rounded-xl transition flex items-center justify-center gap-2"
                                    onclick="window.showConfirmModal('Restore Account', 'Are you sure you want to restore <?= e(addslashes($acc['full_name'])) ?>?', () => document.getElementById('restoreForm_<?= $acc['id'] ?>').submit())"
                                >
                                    <span class="material-symbols-outlined text-lg">restore</span>
                                    Restore Account
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </div>
</main>

<?php render_footer(); ?>

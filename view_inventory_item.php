<?php
require_once 'config/database.php';
require_once 'includes/layout.php';
require_login();

$id = max(0, (int)($_GET['id'] ?? 0));

if ($id <= 0) {
    header('Location: inventory.php?message=' . urlencode('Invalid product specified.') . '&type=error');
    exit;
}

$product = fetch_one($pdo, 'SELECT * FROM products WHERE id = ? AND is_archived = 0', [$id]);

if (!$product) {
    header('Location: inventory.php?message=' . urlencode('Product not found.') . '&type=error');
    exit;
}

$qrValue     = $product['product_id_code'];
$productName = $product['name'];
$itemCode    = $product['item_code'];
$category    = $product['category'];
$color       = $product['color'];
$size        = $product['size'];
$price       = money($product['price']);
$status      = stock_status($product);
$statusBadge = status_badge($status);
$imageUrl    = product_image($product['image_url']);
$details     = $product['details'];
$stockQty    = (int)$product['stock_quantity'];
$maxStock    = max(1, (int)($product['max_stock'] ?? 100));
$stockPct    = min(100, round(($stockQty / $maxStock) * 100, 1));
$userType    = strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? 'staff'));
$isAdmin     = $userType === 'admin';

// Damaged records linked to this product
$damagedRecords = fetch_all($pdo, "
    SELECT id, item_condition, stock, reason_damaged, inventory_status, created_at, status 
    FROM damaged_items 
    WHERE product_id = ? AND status = 'Available'
    ORDER BY created_at DESC
", [$id]);
$totalDamagedQty = 0;
foreach ($damagedRecords as $dr) {
    $totalDamagedQty += (int)$dr['stock'];
}

$skeletonType = 'detail';
render_head('Item Details – ' . $productName . ' | Betty Threads');
render_sidebar('inventory.php');
?>

<main class="content-shell">
    <?php render_topbar('Search products...', true); ?>

    <div class="p-6 xl:p-10 max-w-[1400px] mx-auto">
        <?php render_flash(); ?>

        <!-- Top Header & Navigation -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8 pb-6 border-b border-slate-200/80">
            <div>
                <!-- Breadcrumb -->
                <nav class="flex items-center gap-2 text-sm font-medium text-slate-400 mb-2">
                    <a href="inventory.php" class="hover:text-primary transition flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base">inventory_2</span>
                        Inventory
                    </a>
                    <span class="material-symbols-outlined text-base">chevron_right</span>
                    <span class="text-slate-700 font-semibold"><?= e($productName) ?></span>
                </nav>
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl signature-gradient flex items-center justify-center shadow-md shadow-primary/20">
                        <span class="material-symbols-outlined text-white text-2xl">visibility</span>
                    </div>
                    <div>
                        <h1 class="font-headline text-2xl xl:text-3xl font-bold tracking-tight text-slate-900"><?= e($productName) ?></h1>
                        <p class="text-slate-500 text-xs sm:text-sm font-medium">Product specification, QR identifier & live stock status.</p>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-wrap items-center gap-3 self-start md:self-auto">
                <a href="<?= $userType === 'staff' ? 'staff_inventory.php' : 'inventory.php' ?>"
                   class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 font-semibold text-sm hover:bg-slate-100 transition flex items-center gap-2">
                    <span class="material-symbols-outlined text-lg">arrow_back</span>
                    Back to Inventory
                </a>

                <?php if ($isAdmin): ?>
                    <a href="add_inventory_item.php?id=<?= (int)$product['id'] ?>" 
                       class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 font-semibold text-sm hover:bg-slate-50 transition flex items-center gap-2 shadow-sm">
                        <span class="material-symbols-outlined text-lg">edit</span>
                        Edit Item
                    </a>
                <?php else: ?>
                    <a href="add_inventory_item.php?id=<?= (int)$product['id'] ?>" 
                       id="staffEditItemBtn"
                       class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 font-semibold text-sm hover:bg-slate-50 transition flex items-center gap-2 shadow-sm">
                        <span class="material-symbols-outlined text-lg">edit</span>
                        Edit Item
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Main Content 2-Column Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            <!-- LEFT COLUMN: Product Overview & Specifications (7 cols) -->
            <div class="lg:col-span-7 space-y-6">

                <!-- Product Hero Panel -->
                <div class="panel p-6 sm:p-8 shadow-sm space-y-6">
                    <div class="flex flex-col sm:flex-row gap-6 items-start">
                        <!-- Product Image -->
                        <div class="w-full sm:w-48 h-48 rounded-2xl border border-slate-200 bg-slate-50 overflow-hidden shrink-0 shadow-inner flex items-center justify-center">
                            <img src="<?= e($imageUrl) ?>" alt="<?= e($productName) ?>" 
                                 class="w-full h-full object-cover"
                                 onerror="this.onerror=null;this.src='assets/images/placeholder.png';">
                        </div>

                        <!-- Product Title & Main Highlights -->
                        <div class="space-y-4 flex-1">
                            <div>
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="status-pill bg-secondary-container text-on-secondary-container text-xs font-bold uppercase tracking-wider">
                                        <?= e($category) ?>
                                    </span>
                                    <span class="status-pill <?= e($statusBadge) ?>">
                                        <?= e($status) ?>
                                    </span>
                                </div>
                                <h2 class="font-headline text-2xl font-bold text-slate-900 leading-tight"><?= e($productName) ?></h2>
                            </div>

                            <!-- Price Tag Banner -->
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block">Selling Price</span>
                                    <span class="font-headline font-bold text-3xl text-primary"><?= e($price) ?></span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block">Stock Ratio</span>
                                    <span class="font-mono font-bold text-slate-800 text-lg"><?= $stockQty ?> / <?= $maxStock ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Stock Capacity Bar -->
                    <div class="space-y-2 pt-2 border-t border-slate-100">
                        <div class="flex justify-between items-center text-xs font-bold">
                            <span class="text-slate-500 uppercase tracking-wider">Stock Level Capacity</span>
                            <span class="<?= $stockPct <= 20 ? 'text-red-500' : ($stockPct <= 50 ? 'text-amber-500' : 'text-emerald-600') ?>"><?= $stockPct ?>% Filled</span>
                        </div>
                        <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden p-0.5 border border-slate-200/60">
                            <div class="h-full rounded-full transition-all duration-500 <?= $stockPct <= 20 ? 'bg-red-500' : ($stockPct <= 50 ? 'bg-amber-500' : 'bg-emerald-500') ?>" style="width: <?= $stockPct ?>%"></div>
                        </div>
                    </div>
                </div>

                <!-- Product Attributes Card -->
                <div class="panel p-6 sm:p-8 shadow-sm space-y-6">
                    <div class="flex items-center gap-2.5 pb-4 border-b border-slate-100">
                        <span class="material-symbols-outlined text-primary text-xl">tune</span>
                        <h2 class="font-headline font-bold text-lg text-slate-900">Product Attributes & Identifiers</h2>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-6">
                        <div>
                            <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mb-1">Product ID Code</p>
                            <p class="font-mono font-bold text-slate-800 text-base bg-slate-50 px-3 py-1.5 rounded-lg border border-slate-200 inline-block"><?= e($product['product_id_code']) ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mb-1">Item Code</p>
                            <p class="font-mono font-bold text-slate-800 text-base bg-slate-50 px-3 py-1.5 rounded-lg border border-slate-200 inline-block"><?= e($itemCode ?: '—') ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mb-1">SKU</p>
                            <p class="font-mono font-bold text-slate-800 text-base bg-slate-50 px-3 py-1.5 rounded-lg border border-slate-200 inline-block"><?= e($product['sku'] ?: '—') ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mb-1">Category</p>
                            <p class="font-semibold text-slate-800 text-base"><?= e($category) ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mb-1"><?= strtolower($category) === 'accessories' ? 'Variation' : 'Color' ?></p>
                            <p class="font-semibold text-slate-800 text-base"><?= e($color ?: '—') ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mb-1">Size / Dimension</p>
                            <p class="font-semibold text-slate-800 text-base"><?= e($size ?: '—') ?></p>
                        </div>
                    </div>

                    <?php if (!empty($details)): ?>
                        <div class="pt-4 border-t border-slate-100">
                            <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mb-1.5">Description & Notes</p>
                            <p class="text-sm text-slate-600 leading-relaxed bg-slate-50/80 p-4 rounded-xl border border-slate-200/60"><?= nl2br(e($details)) ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Damaged Stock Synchronization Panel -->
                <?php if (!empty($damagedRecords)): ?>
                    <div class="panel p-6 sm:p-8 shadow-sm space-y-4 border border-red-100 bg-red-50/20">
                        <div class="flex items-center justify-between pb-3 border-b border-red-100">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-red-600 text-xl">assignment_late</span>
                                <h3 class="font-headline font-bold text-base text-slate-900">Recorded Damaged Items</h3>
                            </div>
                            <span class="text-xs font-bold px-2.5 py-1 bg-red-100 text-red-700 rounded-full">
                                <?= $totalDamagedQty ?> Units Deducted
                            </span>
                        </div>
                        <p class="text-xs text-slate-500">
                            These quantities have been subtracted from available inventory stock.
                        </p>
                        <div class="divide-y divide-red-100/60">
                            <?php foreach ($damagedRecords as $rec): ?>
                                <div class="py-2.5 flex items-center justify-between text-xs">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-red-700 bg-red-100/80 px-2 py-0.5 rounded text-[10px] uppercase">
                                                <?= e($rec['item_condition'] ?: 'Damaged') ?>
                                            </span>
                                            <span class="text-slate-600 italic">"<?= e($rec['reason_damaged'] ?: 'Defective') ?>"</span>
                                        </div>
                                        <div class="text-[11px] text-slate-400 mt-1">
                                            <?= date('M j, Y', strtotime($rec['created_at'])) ?>
                                        </div>
                                    </div>
                                    <span class="font-bold text-slate-900 ml-4">
                                        <?= (int)$rec['stock'] ?> units
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="pt-2">
                            <a href="damaged_inventory.php" class="text-xs font-bold text-primary hover:underline flex items-center gap-1">
                                Manage in Damaged Inventory
                                <span class="material-symbols-outlined text-sm">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

            </div>

            <!-- RIGHT COLUMN: QR Code Card & Quick Actions (5 cols) -->
            <div class="lg:col-span-5 space-y-6 lg:sticky lg:top-6">

                <!-- Official Item QR Code Panel -->
                <div id="qr-card" class="panel p-6 sm:p-8 shadow-sm space-y-6 text-center bg-white border border-slate-200/90">
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary text-xl">qr_code_2</span>
                            <h2 class="font-headline font-bold text-base text-slate-900">Scan QR</h2>
                        </div>
                        <span class="text-xs bg-primary/10 text-primary px-2.5 py-0.5 rounded-full font-bold">POS Ready</span>
                    </div>

                    <!-- QR canvas wrapper -->
                    <div class="flex flex-col items-center justify-center space-y-4 py-2">
                        <div class="p-5 bg-white rounded-2xl border-2 border-slate-200 shadow-md shadow-slate-100" id="qr-wrapper">
                            <canvas id="qr-canvas"></canvas>
                        </div>
                        
                        <div>
                            <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold">Encoded Identification Code</p>
                            <p class="font-mono font-bold text-xl text-slate-900 tracking-wide mt-0.5"><?= e($qrValue) ?></p>
                        </div>
                    </div>

                    <div class="p-4 bg-slate-50 border border-slate-200/80 rounded-2xl text-left flex items-start gap-3">
                        <span class="material-symbols-outlined text-primary text-xl mt-0.5 shrink-0">qr_code_scanner</span>
                        <p class="text-xs text-slate-600 leading-relaxed font-medium">
                            Scan this QR code using a camera or 2D scanner during POS Checkout to automatically locate and load this item.
                        </p>
                    </div>
                </div>

            </div>

        </div>
    </div>
</main>

<?php if (!$isAdmin): ?>
<!-- ADMIN PASSWORD VERIFICATION MODAL FOR STAFF -->
<div id="adminPasswordModal" class="modal-shell fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/60 p-4">
    <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl overflow-hidden p-8 text-center animate-in zoom-in duration-200">
        <div class="w-16 h-16 bg-primary/10 text-primary rounded-full flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-3xl">lock</span>
        </div>
        <h3 class="text-2xl font-bold mb-2">Verification Required</h3>
        <p class="text-secondary text-sm mb-6">Enter the Admin Password to edit this item.</p>
        
        <div class="space-y-4 text-left">
            <div>
                <label class="text-[10px] uppercase tracking-widest font-black text-slate-400 mb-2 block">Admin Password</label>
                <div class="relative">
                    <input 
                        type="password" 
                        id="admin_pass_input" 
                        class="w-full px-5 py-4 bg-slate-50 border border-slate-100 rounded-2xl focus:ring-2 focus:ring-primary/20 transition pr-12"
                        placeholder="••••••••"
                        autocomplete="current-password"
                    >
                    <button 
                        type="button" 
                        id="toggleAdminPassVisibilityBtn"
                        class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition flex items-center justify-center p-1"
                        title="Toggle password visibility"
                    >
                        <span class="material-symbols-outlined text-[20px]" id="iconAdminPassToggle">visibility</span>
                    </button>
                </div>
            </div>
            
            <div class="flex flex-col gap-3 pt-2">
                <button 
                    type="button" 
                    id="confirmAdminPassBtn"
                    class="w-full py-4 signature-gradient text-white font-bold rounded-2xl hover:scale-[1.02] active:scale-95 transition-all shadow-lg shadow-primary/20"
                >
                    Verify & Proceed
                </button>
                <button 
                    type="button" 
                    onclick="closePasswordModal()" 
                    class="w-full py-4 text-slate-500 font-bold text-sm hover:text-slate-700 transition"
                >
                    Cancel
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- QRCode.js Library -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
const QR_VALUE = <?= json_encode($qrValue) ?>;
const PRODUCT_ID = <?= (int)$product['id'] ?>;

document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('qr-canvas');

    new QRCode(document.getElementById('qr-wrapper'), {
        text       : QR_VALUE,
        width      : 220,
        height     : 220,
        colorDark  : '#0f172a',
        colorLight : '#ffffff',
        correctLevel: QRCode.CorrectLevel.H
    });

    if (canvas) canvas.remove();

    const staffEditBtn = document.getElementById('staffEditItemBtn');
    const adminPasswordModal = document.getElementById('adminPasswordModal');
    const passInput = document.getElementById('admin_pass_input');
    const confirmBtn = document.getElementById('confirmAdminPassBtn');

    if (staffEditBtn && adminPasswordModal) {
        staffEditBtn.addEventListener('click', function(e) {
            e.preventDefault();
            adminPasswordModal.classList.remove('hidden');
            adminPasswordModal.classList.add('flex');
            if (passInput) {
                passInput.value = '';
                passInput.focus();
            }
        });
    }

    const togglePassBtn = document.getElementById('toggleAdminPassVisibilityBtn');
    const togglePassIcon = document.getElementById('iconAdminPassToggle');
    if (togglePassBtn && passInput) {
        togglePassBtn.addEventListener('click', function() {
            if (passInput.type === 'password') {
                passInput.type = 'text';
                if (togglePassIcon) togglePassIcon.textContent = 'visibility_off';
            } else {
                passInput.type = 'password';
                if (togglePassIcon) togglePassIcon.textContent = 'visibility';
            }
        });
    }

    window.closePasswordModal = function() {
        if (adminPasswordModal) {
            adminPasswordModal.classList.add('hidden');
            adminPasswordModal.classList.remove('flex');
            if (passInput) passInput.type = 'password';
            if (togglePassIcon) togglePassIcon.textContent = 'visibility';
        }
    };

    if (confirmBtn && passInput) {
        confirmBtn.addEventListener('click', function() {
            const pass = passInput.value.trim();
            if (!pass) { passInput.focus(); return; }

            confirmBtn.disabled = true;
            confirmBtn.textContent = 'Verifying…';

            const fd = new FormData();
            fd.append('password', pass);
            fd.append('action', 'add_item');

            fetch('actions/verify_admin_password.php', {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    closePasswordModal();
                    window.location.href = 'add_inventory_item.php?id=' + PRODUCT_ID;
                } else {
                    alert(data.message || 'Invalid Admin Password. Access Denied.');
                    passInput.value = '';
                    passInput.focus();
                }
            })
            .catch(err => {
                console.error('Fetch error:', err);
                alert('An error occurred. Please try again.');
            })
            .finally(() => {
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Verify & Proceed';
            });
        });

        passInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') confirmBtn.click();
        });
    }
});
</script>

<?php render_footer(); ?>

<?php
require_once 'config/database.php';
require_once 'includes/layout.php';
require_login();

$id = max(0, (int)($_GET['id'] ?? 0));

if ($id <= 0) {
    header('Location: inventory.php?message=' . urlencode('Invalid product.') . '&type=error');
    exit;
}

$product = fetch_one($pdo, 'SELECT * FROM products WHERE id = ? AND is_archived = 0', [$id]);

if (!$product) {
    header('Location: inventory.php?message=' . urlencode('Product not found.') . '&type=error');
    exit;
}

// The value encoded in the QR code
$qrValue = $product['product_id_code'];
$productName = $product['name'];
$itemCode    = $product['item_code'];
$category    = $product['category'];
$color       = $product['color'];
$size        = $product['size'];
$price       = money($product['price']);
$status      = stock_status($product);
$imageUrl    = product_image($product['image_url']);

$skeletonType = 'default';
render_head('QR Code – ' . $productName . ' | Betty Threads');
render_sidebar('inventory.php');
?>

<main class="content-shell">
    <?php render_topbar('', false); ?>

    <div class="p-6 xl:p-10 max-w-[760px] mx-auto">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-sm font-medium text-slate-400 mb-8">
            <a href="inventory.php" class="hover:text-primary transition flex items-center gap-1.5">
                <span class="material-symbols-outlined text-base">inventory_2</span>
                Inventory
            </a>
            <span class="material-symbols-outlined text-base">chevron_right</span>
            <span class="text-slate-700 font-semibold">QR Code — <?= e($productName) ?></span>
        </nav>

        <!-- Action bar -->
        <div class="flex flex-wrap items-center justify-between gap-3 mb-8" id="qr-actions">
            <h1 class="font-headline text-3xl font-bold text-slate-900">Item QR Code</h1>
            <div class="flex gap-3">
                <a href="inventory.php"
                   class="flex items-center gap-2 border border-slate-200 text-slate-600 font-semibold px-5 py-2.5 rounded-xl hover:bg-slate-50 transition text-sm">
                    <span class="material-symbols-outlined text-base">arrow_back</span>
                    Back
                </a>
                <button onclick="printQR()"
                        class="signature-gradient text-white font-bold px-6 py-2.5 rounded-xl shadow-lg shadow-primary/20 hover:scale-[1.02] active:scale-95 transition-transform flex items-center gap-2 text-sm">
                    <span class="material-symbols-outlined text-base">print</span>
                    Print QR
                </button>
            </div>
        </div>

        <!-- QR Card -->
        <div id="qr-card" class="panel p-8 flex flex-col md:flex-row gap-8 items-center shadow-sm print:shadow-none print:border-none print:p-0">

            <!-- Left: QR Code -->
            <div class="flex flex-col items-center gap-4 shrink-0">
                <!-- QR canvas -->
                <div class="p-4 bg-white rounded-2xl border-2 border-slate-100 shadow-inner" id="qr-wrapper">
                    <canvas id="qr-canvas"></canvas>
                </div>

                <!-- Encoded value label -->
                <div class="text-center">
                    <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mb-1">Scan to identify</p>
                    <p class="font-mono font-bold text-lg text-slate-800"><?= e($qrValue) ?></p>
                </div>
            </div>

            <!-- Divider -->
            <div class="hidden md:block w-px bg-slate-100 self-stretch"></div>
            <div class="block md:hidden h-px bg-slate-100 w-full"></div>

            <!-- Right: Product Info -->
            <div class="flex-1 w-full">
                <!-- Product image + name -->
                <div class="flex items-center gap-4 mb-6">
                    <img src="<?= e($imageUrl) ?>" alt="<?= e($productName) ?>"
                         class="w-16 h-16 rounded-2xl object-cover border border-slate-100"
                         onerror="this.onerror=null;this.src='assets/images/placeholder.png';">
                    <div>
                        <h2 class="font-headline text-2xl font-bold text-slate-900 leading-tight"><?= e($productName) ?></h2>
                        <span class="status-pill bg-secondary-container text-on-secondary-container text-xs"><?= e($category) ?></span>
                    </div>
                </div>

                <!-- Details grid -->
                <div class="grid grid-cols-2 gap-x-6 gap-y-4 text-sm">
                    <div>
                        <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mb-0.5">Product ID</p>
                        <p class="font-mono font-semibold text-slate-800"><?= e($product['product_id_code']) ?></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mb-0.5">Item Code</p>
                        <p class="font-mono font-semibold text-slate-800"><?= e($itemCode) ?></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mb-0.5">Color / Variation</p>
                        <p class="font-semibold text-slate-800"><?= e($color ?: '—') ?></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mb-0.5">Size</p>
                        <p class="font-semibold text-slate-800"><?= e($size ?: '—') ?></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mb-0.5">Price</p>
                        <p class="font-bold text-primary text-base"><?= e($price) ?></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mb-0.5">Stock Status</p>
                        <span class="status-pill <?= status_badge($status) ?>"><?= e($status) ?></span>
                    </div>
                </div>

                <!-- Scan hint -->
                <div class="mt-6 p-3 bg-primary-container rounded-xl flex items-start gap-2">
                    <span class="material-symbols-outlined text-on-primary-container text-base mt-0.5">qr_code_scanner</span>
                    <p class="text-xs font-medium text-on-primary-container">
                        Scan this QR code with your device camera or barcode scanner during a sale to instantly look up this product.
                    </p>
                </div>
            </div>
        </div>

        <!-- Bulk print notice -->
        <p class="text-center text-xs text-slate-400 mt-6 font-medium">
            Tip: Go to the <a href="inventory.php" class="text-primary hover:underline">Inventory page</a> and click the
            <span class="font-semibold text-slate-600">QR</span> button on any row to generate a QR code for that item.
        </p>
    </div>
</main>

<!-- QRCode.js – lightweight, no dependency, pure JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
const QR_VALUE  = <?= json_encode($qrValue) ?>;
const ITEM_NAME = <?= json_encode($productName) ?>;

document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('qr-canvas');

    // QRCode.js supports both canvas and div targets.
    // We target the canvas element's parent div for best compat.
    new QRCode(document.getElementById('qr-wrapper'), {
        text       : QR_VALUE,
        width      : 220,
        height     : 220,
        colorDark  : '#1e293b',
        colorLight : '#ffffff',
        correctLevel: QRCode.CorrectLevel.H  // High error correction
    });

    // Remove the canvas we pre-created (QRCode.js appends its own)
    if (canvas) canvas.remove();
});

function printQR() {
    // Hide UI chrome and print only the card
    const actions = document.getElementById('qr-actions');
    actions.classList.add('hidden');

    window.print();

    actions.classList.remove('hidden');
}
</script>

<style>
@media print {
    /* Hide sidebar, topbar, breadcrumb, actions, tip */
    aside, header, nav, #qr-actions,
    .content-shell > *:not(div.p-6),
    footer { display: none !important; }

    body, html { background: white !important; }

    #qr-card {
        box-shadow: none !important;
        border: 1px solid #e2e8f0 !important;
        page-break-inside: avoid;
    }

    /* Show the full main content area for printing */
    .content-shell {
        margin-left: 0 !important;
        padding: 0 !important;
    }

    main { padding: 0 !important; }
    .p-6, .xl\:p-10 { padding: 1rem !important; }
}
</style>

<?php render_footer(); ?>

<?php
require_once 'config/database.php';
require_once 'includes/layout.php';
require_login();

// Only admin
$userType = strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? ''));
if ($userType !== 'admin') {
    redirect_with_message('inventory.php', 'Access denied.', 'error');
}

// Fetch categories
$categories = fetch_all($pdo, 'SELECT * FROM categories WHERE is_archived = 0 ORDER BY name ASC');

$category = strtolower(trim($_GET['category'] ?? 'all'));
$search = trim($_GET['search'] ?? '');

// Fetch all non-archived products (all loaded once to allow instant, zero-reload filtering & live search)
$sql = 'SELECT id, product_id_code, name, category, color, size, price, image_url FROM products WHERE is_archived = 0 ORDER BY LOWER(category) ASC, LOWER(name) ASC, LOWER(color) ASC, LOWER(size) ASC';
$products = fetch_all($pdo, $sql);

$skeletonType = 'table';
render_head('Price Management | Betty Threads');
render_sidebar('price_management.php');
?>

<main class="content-shell">
    <?php render_topbar('Search products for price edit...', true); ?>

    <div class="p-6 xl:p-8 max-w-[1200px] mx-auto">
        <?php render_flash(); ?>

        <!-- Header -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <h2 class="font-headline text-4xl xl:text-5xl font-bold tracking-tight text-slate-900">Price Management</h2>
                <p class="text-secondary text-sm mt-1"></p>
            </div>
            
            <a href="<?= $userType === 'staff' ? 'staff_inventory.php' : 'inventory.php' ?>" class="px-5 py-3 rounded-2xl bg-white border-2 border-[#EC1760] font-bold text-xs uppercase tracking-widest text-[#EC1760] shadow-sm hover:bg-[#EC1760] hover:text-white transition flex items-center gap-2">
                <span class="material-symbols-outlined text-lg">arrow_back</span>
                Back to Inventory
            </a>
        </div>

        <!-- Filter Tabs (zero-reload: category filter is now JS-driven) -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div id="pmCategoryTabs" class="flex flex-wrap gap-2 p-1.5 bg-slate-100/70 rounded-2xl border border-slate-200/60">
                <button type="button"
                        data-cat-tab="all"
                        onclick="pmFilterCategory('all')"
                        class="pm-cat-tab px-5 py-2.5 rounded-xl font-bold text-xs uppercase tracking-widest transition bg-[#EC1760] text-white shadow-sm">
                    All Items
                </button>

                <?php foreach ($categories as $cat): ?>
                    <?php $catSlug = strtolower($cat['name']); ?>
                    <button type="button"
                            data-cat-tab="<?= e($catSlug) ?>"
                            onclick="pmFilterCategory('<?= e($catSlug) ?>')"
                            class="pm-cat-tab px-5 py-2.5 rounded-xl font-bold text-xs uppercase tracking-widest transition text-slate-600 hover:text-slate-900">
                        <?= e($cat['name']) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Price Edit Form & Table -->
        <form id="priceManagementForm" action="actions/update_prices.php" method="post">
            <div class="panel table-wrap mb-6 overflow-hidden shadow-xl border border-slate-200/80 rounded-3xl">
                <div class="overflow-x-auto max-h-[600px]">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-white border-b-2 border-slate-200 text-slate-700 sticky top-0 z-10 shadow-xs">
                            <tr>
                                <th class="px-7 py-4 text-xs font-bold uppercase tracking-widest text-slate-700">Product</th>
                                <th class="px-6 py-4 text-xs font-bold uppercase tracking-widest w-48 text-right text-slate-700">Current</th>
                                <th class="px-7 py-4 text-xs font-bold uppercase tracking-widest w-64 text-right text-slate-700">New Price</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">
                            <?php foreach ($products as $item): ?>
                                <?php
                                    // Format clean product display label (e.g. Cotton Pink 2500m)
                                    $displayNameParts = [ucwords(strtolower($item['name']))];
                                    
                                    $color = trim((string)$item['color']);
                                    if ($color !== '' && !in_array(strtolower($color), ['n/a', 'na', 'none', 'undecided'], true)) {
                                        $displayNameParts[] = ucwords(strtolower($color));
                                    }
                                    
                                    $size = trim((string)$item['size']);
                                    if ($size !== '' && !in_array(strtolower($size), ['n/a', 'na', 'none'], true)) {
                                        $displayNameParts[] = $size;
                                    }
                                    
                                    $fullLabel = implode(' ', $displayNameParts);
                                    $currentPrice = (float)$item['price'];
                                ?>
                                <?php
                                    $rowCat = strtolower(trim($item['category']));
                                    $rowSearch = strtolower(implode(' ', [
                                        $item['name'],
                                        $item['product_id_code'],
                                        $item['category'],
                                        $item['color'] ?? '',
                                        $item['size'] ?? ''
                                    ]));
                                ?>
                                <tr class="hover:bg-slate-50/80 transition-colors"
                                    data-price-row
                                    data-category="<?= e($rowCat) ?>"
                                    data-search="<?= e($rowSearch) ?>">
                                    <td class="px-7 py-4">
                                        <div class="flex items-center gap-4">
                                            <img
                                                src="<?= e(product_image($item['image_url'])) ?>"
                                                alt="<?= e($fullLabel) ?>"
                                                class="w-11 h-11 rounded-xl object-cover border border-slate-200 shrink-0"
                                                onerror="this.onerror=null;this.src='assets/images/placeholder.png';"
                                            >
                                            <div>
                                                <p class="font-bold text-slate-800 text-base leading-tight">
                                                    <?= e($fullLabel) ?>
                                                </p>
                                                <p class="text-xs text-slate-400 font-mono mt-0.5">
                                                    <?= e($item['product_id_code']) ?> • <?= e($item['category']) ?>
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 text-right">
                                        <span class="font-bold text-slate-600 text-lg font-mono current-price-display" data-price-id="<?= (int)$item['id'] ?>">
                                            ₱<?= number_format($currentPrice, 2) ?>
                                        </span>
                                    </td>

                                    <td class="px-7 py-4 text-right">
                                        <div class="relative inline-block w-44">
                                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-sm">₱</span>
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                max="999.99"
                                                inputmode="decimal"
                                                name="prices[<?= (int)$item['id'] ?>]"
                                                value="<?= number_format($currentPrice, 2, '.', '') ?>"
                                                data-original-price="<?= number_format($currentPrice, 2, '.', '') ?>"
                                                data-product-label="<?= e($fullLabel) ?>"
                                                class="price-input w-full pl-8 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#EC1760]/20 focus:border-[#EC1760] font-mono font-bold text-slate-900 text-right transition-all"
                                                placeholder="0.00"
                                            >
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <!-- Dynamic empty state shown by JS when search/filter yields no results -->
                            <tr id="pmNoResultsRow" class="hidden">
                                <td colspan="3" class="px-7 py-12 text-center text-slate-400 italic">
                                    No products match your search.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Bottom Action Footer -->
            <div class="flex items-center justify-between p-6 bg-white border border-slate-200 text-slate-800 rounded-3xl shadow-lg">
                <p class="text-xs text-slate-500 font-medium">
                    <span id="changedCount" class="font-bold text-[#EC1760]">0</span> item(s) modified
                </p>

                <div class="flex items-center gap-4">
                    <button
                        type="button"
                        id="cancelBtn"
                        class="px-6 py-3.5 rounded-2xl bg-white border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white font-bold text-xs uppercase tracking-widest transition"
                    >
                        Cancel
                    </button>

                    <button
                        type="button"
                        id="reviewChangesBtn"
                        class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-8 py-3.5 rounded-2xl shadow-lg shadow-[#EC1760]/30 hover:scale-[1.02] active:scale-95 transition-transform flex items-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed disabled:scale-100"
                        disabled
                    >
                        <span class="material-symbols-outlined text-lg">rate_review</span>
                        Review Changes
                    </button>
                </div>
            </div>
        </form>
    </div>
</main>

<!-- Review Changes Confirmation Modal -->
<div id="reviewChangesModal" class="modal-shell fixed inset-0 z-[90] hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
    <div class="w-full max-w-lg bg-white rounded-3xl shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
        <div class="px-7 py-5 border-b border-slate-200 flex justify-between items-center bg-white text-slate-900">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-[#EC1760] text-2xl">rate_review</span>
                <h3 class="font-headline text-2xl font-bold">Review Price Changes</h3>
            </div>
            <button type="button" id="closeReviewModal" class="w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-600 transition">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>

        <div class="p-6 max-h-[60vh] overflow-y-auto">
            <p class="text-slate-600 text-sm mb-4">Please confirm the updated prices below before applying changes:</p>
            <div id="changesList" class="space-y-3">
                <!-- Populated via JS -->
            </div>
        </div>

        <div class="p-6 border-t border-slate-100 bg-slate-50 flex items-center justify-end gap-3">
            <button type="button" id="modalCancelBtn" class="px-6 py-3 rounded-xl border-2 border-[#EC1760] text-[#EC1760] hover:bg-[#EC1760] hover:text-white font-bold text-xs uppercase tracking-widest transition">
                Go Back
            </button>
            <button type="button" id="modalConfirmBtn" class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold px-7 py-3 rounded-xl shadow-lg shadow-[#EC1760]/20 hover:scale-[1.02] active:scale-95 transition-transform flex items-center gap-2">
                <span class="material-symbols-outlined text-base">check_circle</span>
                Confirm & Save Prices
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    /* ───────────────────────────────────────────
       REFS
    ─────────────────────────────────────────── */
    const form            = document.getElementById('priceManagementForm');
    const changedCountEl  = document.getElementById('changedCount');
    const reviewChangesBtn = document.getElementById('reviewChangesBtn');
    const cancelBtn       = document.getElementById('cancelBtn');
    const modal           = document.getElementById('reviewChangesModal');
    const closeReviewModal = document.getElementById('closeReviewModal');
    const modalCancelBtn  = document.getElementById('modalCancelBtn');
    const modalConfirmBtn = document.getElementById('modalConfirmBtn');
    const changesList     = document.getElementById('changesList');
    const noResultsRow    = document.getElementById('pmNoResultsRow');

    /* ───────────────────────────────────────────
       LIVE FILTERING STATE
    ─────────────────────────────────────────── */
    let activeCat   = 'all';
    let activeQuery = '';

    function getPriceInputs() {
        return Array.from(document.querySelectorAll('.price-input'));
    }

    /* ───────────────────────────────────────────
       CATEGORY FILTER (zero-reload)
    ─────────────────────────────────────────── */
    window.pmFilterCategory = function (cat) {
        activeCat = (cat || 'all').toLowerCase();

        // Update active tab styling
        document.querySelectorAll('.pm-cat-tab').forEach(btn => {
            const isActive = btn.dataset.catTab === activeCat;
            btn.classList.toggle('bg-[#EC1760]', isActive);
            btn.classList.toggle('text-white',   isActive);
            btn.classList.toggle('shadow-sm',    isActive);
            btn.classList.toggle('text-slate-600', !isActive);
        });

        // Update URL without reload
        const url = new URL(window.location.href);
        if (activeCat === 'all') url.searchParams.delete('category');
        else url.searchParams.set('category', activeCat);
        window.history.replaceState({}, '', url.toString());

        applyFilters();
    };

    /* ───────────────────────────────────────────
       LIVE SEARCH FILTER (zero-reload)
    ─────────────────────────────────────────── */
    function handleSearch(q) {
        activeQuery = (q || '').toLowerCase().trim();
        applyFilters();
    }

    // Wire topbar search input
    const topbarInput = document.querySelector('input[data-search-input]');
    if (topbarInput) {
        topbarInput.addEventListener('input', e => handleSearch(e.target.value));
    }

    /* ───────────────────────────────────────────
       MASTER FILTER APPLIER
    ─────────────────────────────────────────── */
    function applyFilters() {
        const rows = document.querySelectorAll('[data-price-row]');
        let visibleCount = 0;

        rows.forEach(row => {
            const rowCat    = (row.dataset.category || '').toLowerCase();
            const rowSearch = (row.dataset.search  || '').toLowerCase();

            const matchCat    = (activeCat === 'all' || rowCat === activeCat);
            const matchSearch = (!activeQuery || rowSearch.includes(activeQuery));

            const show = matchCat && matchSearch;
            row.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        // Show/hide the "no results" placeholder
        if (noResultsRow) noResultsRow.classList.toggle('hidden', visibleCount > 0);

        // Recalculate changed count (only visible rows contribute to display)
        updateChangedState();
    }

    /* ───────────────────────────────────────────
       PRICE CHANGE TRACKING
    ─────────────────────────────────────────── */
    function getModifiedInputs() {
        return getPriceInputs().filter(input => {
            const original = parseFloat(input.dataset.originalPrice || '0');
            const current  = parseFloat(input.value || '0');
            return !isNaN(current) && Math.abs(original - current) > 0.001;
        }).map(input => ({
            input,
            label:    input.dataset.productLabel,
            original: parseFloat(input.dataset.originalPrice || '0'),
            current:  parseFloat(input.value || '0')
        }));
    }

    function updateChangedState() {
        const modified = getModifiedInputs();
        changedCountEl.textContent = modified.length;
        reviewChangesBtn.disabled  = modified.length === 0;

        getPriceInputs().forEach(input => {
            const original = parseFloat(input.dataset.originalPrice || '0');
            const current  = parseFloat(input.value || '0');
            const changed  = !isNaN(current) && Math.abs(original - current) > 0.001;
            input.classList.toggle('border-[#EC1760]', changed);
            input.classList.toggle('bg-pink-50/40',    changed);
            input.classList.toggle('text-[#EC1760]',   changed);
            input.classList.toggle('border-slate-200', !changed);
            input.classList.toggle('bg-slate-50',      !changed);
            input.classList.toggle('text-slate-900',   !changed);
        });
    }

    document.addEventListener('input', e => {
        if (!e.target.classList.contains('price-input')) return;

        const input = e.target;
        const value = Number(input.value);
        if (Number.isFinite(value) && value > 999.99) input.value = '999.99';

        const decimalMatch = input.value.match(/^(\d+\.\d{2})\d+$/);
        if (decimalMatch) input.value = decimalMatch[1];

        updateChangedState();
    });

    cancelBtn.addEventListener('click', () => {
        getPriceInputs().forEach(input => { input.value = input.dataset.originalPrice; });
        updateChangedState();
    });

    /* ───────────────────────────────────────────
       REVIEW MODAL
    ─────────────────────────────────────────── */
    reviewChangesBtn.addEventListener('click', () => {
        const modified = getModifiedInputs();
        if (!modified.length) return;

        changesList.innerHTML = '';
        modified.forEach(item => {
            const div = document.createElement('div');
            div.className = 'flex items-center justify-between p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80';
            div.innerHTML = `
                <span class="font-bold text-slate-800 text-sm">${item.label}</span>
                <div class="flex items-center gap-2 font-mono text-sm">
                    <span class="text-slate-400 line-through">₱${item.original.toFixed(2)}</span>
                    <span class="text-slate-400">→</span>
                    <span class="font-bold text-[#EC1760] text-base">₱${item.current.toFixed(2)}</span>
                </div>`;
            changesList.appendChild(div);
        });

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    });

    function hideModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    closeReviewModal.addEventListener('click', hideModal);
    modalCancelBtn.addEventListener('click',   hideModal);

    /* ───────────────────────────────────────────
       AJAX SAVE  (no page reload on success)
    ─────────────────────────────────────────── */
    let isSaving = false;

    modalConfirmBtn.addEventListener('click', async function () {
        if (isSaving) return;

        const modified = getModifiedInputs();
        if (!modified.length) { hideModal(); return; }

        // ── loading state ──
        isSaving = true;
        const originalBtnHtml = modalConfirmBtn.innerHTML;
        modalConfirmBtn.disabled  = true;
        modalConfirmBtn.innerHTML = `
            <svg class="animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            Saving…`;

        // Build POST body the same way the form would
        const body = new FormData(form);
        body.set('ajax', '1');

        try {
            const resp = await fetch('actions/update_prices.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body
            });

            if (!resp.ok) throw new Error(`Server error ${resp.status}`);
            const data = await resp.json();

            if (data.success) {
                hideModal();

                // ── Update Current Price cells in the DOM ──
                if (data.updated_products && data.updated_products.length) {
                    data.updated_products.forEach(prod => {
                        // Update the display cell
                        const display = document.querySelector(`.current-price-display[data-price-id="${prod.id}"]`);
                        if (display) display.textContent = `₱${prod.formatted_new_price}`;

                        // Update the input's original-price so the diff tracking resets
                        const input = document.querySelector(`input[name="prices[${prod.id}]"]`);
                        if (input) {
                            input.dataset.originalPrice = prod.new_price.toFixed(2);
                            input.value = prod.new_price.toFixed(2);
                        }
                    });
                }

                updateChangedState();
                showToast(data.message || 'Prices saved.', 'success');
            } else {
                showToast(data.message || 'Could not save prices.', 'error');
            }
        } catch (err) {
            console.error(err);
            showToast('Network error — please try again.', 'error');
        } finally {
            isSaving = false;
            modalConfirmBtn.disabled = false;
            modalConfirmBtn.innerHTML = originalBtnHtml;
        }
    });

    /* ───────────────────────────────────────────
       TOAST NOTIFICATION
    ─────────────────────────────────────────── */
    function showToast(message, type) {
        // Remove any existing toast
        const old = document.getElementById('pmToast');
        if (old) old.remove();

        const isSuccess = type === 'success';
        const toast = document.createElement('div');
        toast.id = 'pmToast';
        toast.className = [
            'fixed bottom-6 right-6 z-[200] flex items-center gap-3',
            'px-5 py-3.5 rounded-2xl shadow-2xl text-sm font-semibold',
            'transition-all duration-300 translate-y-4 opacity-0',
            isSuccess
                ? 'bg-emerald-600 text-white'
                : 'bg-red-600 text-white'
        ].join(' ');

        toast.innerHTML = `
            <span class="material-symbols-outlined text-lg">${isSuccess ? 'check_circle' : 'error'}</span>
            <span>${message}</span>
            <button onclick="this.parentElement.remove()" class="ml-2 opacity-70 hover:opacity-100 transition">
                <span class="material-symbols-outlined text-base">close</span>
            </button>`;

        document.body.appendChild(toast);
        // Animate in
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                toast.classList.remove('translate-y-4', 'opacity-0');
            });
        });
        // Auto-dismiss after 4 s
        setTimeout(() => {
            toast.classList.add('translate-y-4', 'opacity-0');
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    /* ───────────────────────────────────────────
       INIT — respect URL params on load
    ─────────────────────────────────────────── */
    const urlParams = new URLSearchParams(window.location.search);
    const initCat = urlParams.get('category');
    if (initCat && initCat !== 'all') {
        pmFilterCategory(initCat);
    }
    const initSearch = urlParams.get('search');
    if (initSearch) {
        if (topbarInput) topbarInput.value = initSearch;
        handleSearch(initSearch);
    }
});
</script>

<?php render_footer(); ?>

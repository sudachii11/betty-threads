<?php
require_once 'config/database.php';
require_once 'includes/layout.php';
require_login();

// Only admin and staff
$userType = strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? ''));
if ($userType !== 'admin' && $userType !== 'staff') {
    redirect_with_message('inventory.php', 'Access denied.', 'error');
}

// Staff must have passed the admin-password verification gate (20-min grace period)
if ($userType === 'staff') {
    define('STAFF_VERIFY_GRACE', 20 * 60);
    $grantedAt = (int)($_SESSION['staff_bulk_restock_verified_at'] ?? 0);
    $graceValid = !empty($_SESSION['staff_bulk_restock_verified'])
                  && $grantedAt > 0
                  && (time() - $grantedAt) < STAFF_VERIFY_GRACE;

    if (!$graceValid) {
        // Clear stale flags if any
        unset($_SESSION['staff_bulk_restock_verified'], $_SESSION['staff_bulk_restock_verified_at']);
        page_redirect_with_message('staff_inventory.php', 'Admin verification required to access Bulk Restock.', 'error', 'Restricted');
    }
    // Do NOT unset — keep the flag alive for the full 20-minute window
}

// Fetch all active products for the dropdown
$allProducts = fetch_all($pdo, '
    SELECT id, name, category, color, size, stock_quantity, max_stock, product_id_code
    FROM products
    WHERE is_archived = 0
    ORDER BY LOWER(name) ASC
');

$returnPage = 'bulk_restock.php';

$skeletonType = 'detail';
render_head('Bulk Restock | Betty Threads');
render_sidebar('bulk_restock.php');
?>

<main class="content-shell">

    <div class="p-6 xl:p-8 max-w-[1100px] mx-auto">
        <?php render_flash(); ?>

        <div class="flex items-center gap-4 mb-8">
            <a href="<?= $userType === 'staff' ? 'staff_inventory.php' : 'inventory.php' ?>" class="w-10 h-10 rounded-full border border-slate-200 bg-white flex items-center justify-center hover:border-[#EC1760] hover:text-[#EC1760] transition shadow-xs">
                <span class="material-symbols-outlined text-xl">arrow_back</span>
            </a>
            <div>
                <h2 class="font-headline text-4xl xl:text-5xl font-bold tracking-tight text-slate-900">Bulk Restock</h2>
                <p class="text-secondary text-sm mt-1"></p>
            </div>
        </div>

        <!-- Restock Form -->
        <div class="panel p-7 mb-6">
            <div id="restock-rows-container" class="flex flex-col gap-4 mb-6">
                <!-- Row template is cloned via JS -->
            </div>

            <button type="button" id="addRestockRow"
                class="flex items-center gap-2 text-sm font-bold text-[#EC1760] hover:bg-[#EC1760] hover:text-white transition px-4 py-3 rounded-2xl border-2 border-[#EC1760] w-full justify-center shadow-xs">
                <span class="material-symbols-outlined text-base">add_circle</span>
                Add Another Product
            </button>
        </div>

        <!-- Summary & Submit -->
        <div class="panel p-6">
            <div class="flex items-center justify-between">
                <p class="text-secondary text-sm"><span id="rowCount" class="font-bold text-[#EC1760]">0</span> product(s) queued for restock</p>
                <button type="button" id="submitAllRestock"
                    class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-3.5 px-8 rounded-2xl shadow-lg shadow-[#EC1760]/30 hover:scale-[1.02] active:scale-95 transition-transform flex items-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed disabled:scale-100"
                    disabled>
                    <span class="material-symbols-outlined text-xl">inventory</span>
                    Confirm All Restocks
                </button>
            </div>
        </div>
    </div>
</main>

<!-- Hidden product data for JS -->
<script id="product-data" type="application/json">
<?= json_encode(array_values($allProducts)) ?>
</script>

<!-- Searchable Dropdown Styles -->
<style>
.product-dropdown-wrap {
    position: relative;
}
.product-search-input {
    width: 100%;
    padding: 0.6rem 2.5rem 0.6rem 0.9rem;
    border: 1.5px solid #e2e8f0;
    border-radius: 0.75rem;
    font-size: 0.875rem;
    font-weight: 500;
    color: #1e293b;
    background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 0.75rem center;
    background-size: 16px;
    cursor: pointer;
    transition: border-color 0.15s, box-shadow 0.15s;
    outline: none;
    appearance: none;
}
.product-search-input:focus {
    border-color: #EC1760;
    box-shadow: 0 0 0 3px rgba(236, 23, 96, 0.10);
}
.product-search-input.has-value {
    background-image: none;
    padding-right: 2.5rem;
}
.product-dropdown-list {
    display: none;
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    z-index: 200;
    background: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 0.875rem;
    box-shadow: 0 8px 30px rgba(0,0,0,0.12);
    max-height: 240px;
    overflow-y: auto;
    overflow-x: hidden;
}
.product-dropdown-list.open {
    display: block;
}
.product-dropdown-search {
    position: sticky;
    top: 0;
    background: #fff;
    padding: 0.55rem 0.75rem;
    border-bottom: 1px solid #f1f5f9;
    z-index: 1;
}
.product-dropdown-search input {
    width: 100%;
    padding: 0.45rem 0.75rem 0.45rem 2rem;
    border: 1.5px solid #e2e8f0;
    border-radius: 0.6rem;
    font-size: 0.8rem;
    font-weight: 500;
    color: #1e293b;
    outline: none;
    transition: border-color 0.15s, box-shadow 0.15s;
    background: #f8fafc url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='8'/%3E%3Cline x1='21' y1='21' x2='16.65' y2='16.65'/%3E%3C/svg%3E") no-repeat 0.55rem center;
    background-size: 14px;
}
.product-dropdown-search input:focus {
    border-color: #EC1760;
    box-shadow: 0 0 0 3px rgba(236, 23, 96, 0.10);
    background-color: #fff;
}
.product-dropdown-item {
    padding: 0.6rem 0.9rem;
    font-size: 0.82rem;
    font-weight: 500;
    color: #334155;
    cursor: pointer;
    transition: background 0.1s, color 0.1s;
    border-radius: 0;
    line-height: 1.4;
}
.product-dropdown-item:hover,
.product-dropdown-item.highlighted {
    background: #fdf0f5;
    color: #EC1760;
}
.product-dropdown-item.selected {
    background: #EC1760;
    color: #fff;
    font-weight: 700;
}
.product-dropdown-item.no-results {
    color: #94a3b8;
    font-style: italic;
    cursor: default;
    pointer-events: none;
}
.product-dropdown-item .item-sub {
    font-size: 0.73rem;
    opacity: 0.7;
    margin-top: 1px;
}
.product-search-input .clear-btn {
    position: absolute;
    right: 0.6rem;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    color: #94a3b8;
    padding: 0;
    display: none;
}
</style>

<!-- Row Template (hidden) -->
<template id="restockRowTemplate">
    <div class="restock-row bg-surface-container-lowest border border-outline-variant/20 rounded-2xl p-5 relative">
        <button type="button" class="remove-row absolute top-3 right-3 w-7 h-7 rounded-full bg-surface-container-low hover:bg-error/10 hover:text-error flex items-center justify-center transition">
            <span class="material-symbols-outlined text-sm">close</span>
        </button>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
            <div>
                <label class="form-label">Product</label>
                <!-- Custom searchable dropdown -->
                <div class="product-dropdown-wrap">
                    <input type="text" class="product-search-input" placeholder="— Search or select a product —" readonly autocomplete="off">
                    <div class="product-dropdown-list">
                        <div class="product-dropdown-search">
                            <input type="text" class="product-filter-input" placeholder="Search by name, color, size, category..." autocomplete="off">
                        </div>
                        <div class="product-items-list"></div>
                    </div>
                </div>
                <!-- Hidden native select for value tracking -->
                <select class="product-select hidden" required aria-hidden="true"></select>
            </div>
            <div>
                <label class="form-label">Quantity to Add</label>
                <input type="number" class="form-input qty-input" min="1" max="1000" step="1" placeholder="e.g. 50" required>
            </div>
        </div>

        <!-- Stock info bar (shown after selection) -->
        <div class="stock-info hidden bg-surface-container-low rounded-xl px-4 py-3">
            <div class="flex flex-wrap gap-4 text-sm">
                <span>Current: <strong class="current-display">—</strong></span>
                <span>Total Stocks: <strong class="total-display">—</strong></span>
                <span>After Restock: <strong class="after-display text-emerald-600">—</strong></span>
            </div>
            <!-- Warning: exceeds total stocks -->
            <div class="exceed-warning hidden mt-3 p-3 bg-orange-50 border border-orange-200 rounded-xl">
                <p class="text-orange-700 text-xs font-semibold mb-2">
                    <span class="material-symbols-outlined text-base align-middle">warning</span>
                    New quantity exceeds Total Stocks capacity.
                </p>
                <div class="flex gap-2">
                    <button type="button" class="choice-btn improve-btn flex-1 text-xs font-bold py-2 px-3 rounded-lg bg-[#EC1760] hover:bg-[#d61355] text-white transition">
                        Improve Total Stocks
                    </button>
                    <button type="button" class="choice-btn overstock-btn flex-1 text-xs font-bold py-2 px-3 rounded-lg bg-white border border-orange-300 text-orange-700 hover:bg-orange-50 transition">
                        Just Overstock for Now
                    </button>
                </div>
                <p class="choice-status text-[10px] font-bold mt-2 text-center hidden"></p>
            </div>
        </div>

        <!-- Hidden fields for form submission -->
        <input type="hidden" class="hidden-id" name="rows[][id]" value="">
        <input type="hidden" class="hidden-qty" name="rows[][added_stock]" value="">
        <input type="hidden" class="hidden-update-total" name="rows[][update_total_stocks]" value="0">
    </div>
</template>

<!-- Confirm Dialog -->
<div id="bulkRestockConfirm" class="modal-shell fixed inset-0 z-[90] hidden items-center justify-center bg-slate-900/60 p-4">
    <div class="w-full max-w-sm bg-white rounded-2xl shadow-2xl p-6 text-center">
        <span class="material-symbols-outlined text-5xl text-orange-500 mb-3 block">inventory</span>
        <h4 class="text-xl font-bold mb-2">Confirm Bulk Restock?</h4>
        <p class="text-secondary text-sm mb-1" id="bulkConfirmSummary"></p>
        <p class="text-secondary text-xs mb-6">Items with unresolved overstock notices will default to <strong>Just Overstock</strong>.</p>
        <div class="flex gap-3">
            <button type="button" id="bulkConfirmCancel" class="flex-1 py-3 rounded-xl border-2 border-[#EC1760] font-bold text-[#EC1760] hover:bg-[#EC1760] hover:text-white transition">Cancel</button>
            <button type="button" id="bulkConfirmProceed" class="flex-1 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-3 rounded-xl shadow-md shadow-[#EC1760]/20 transition">Proceed</button>
        </div>
    </div>
</div>

<form id="bulkRestockForm" action="actions/restock_product.php" method="post" class="hidden">
    <input type="hidden" name="return_page" value="bulk_restock.php">
    <input type="hidden" name="bulk_mode" value="1">
    <!-- rows injected by JS -->
</form>

<script>
(function () {
    const products = JSON.parse(document.getElementById('product-data').textContent);
    const container = document.getElementById('restock-rows-container');
    const template = document.getElementById('restockRowTemplate');
    const addBtn = document.getElementById('addRestockRow');
    const submitAllBtn = document.getElementById('submitAllRestock');
    const rowCountEl = document.getElementById('rowCount');
    const bulkForm = document.getElementById('bulkRestockForm');
    const confirmDialog = document.getElementById('bulkRestockConfirm');
    const confirmSummary = document.getElementById('bulkConfirmSummary');

    function buildOptions() {
        return products.map(p => {
            const label = `${p.name}${p.color ? ' — ' + p.color : ''}${p.size ? ' / ' + p.size : ''} (${p.category})`;
            return `<option value="${p.id}" data-stock="${p.stock_quantity}" data-max="${p.max_stock}" data-category="${p.category}" data-name="${p.name.replace(/"/g, '&quot;')}">${label}</option>`;
        }).join('');
    }

    const optionsHtml = buildOptions();

    function updateSummary() {
        const rows = container.querySelectorAll('.restock-row');
        rowCountEl.textContent = rows.length;
        submitAllBtn.disabled = rows.length === 0;
    }

    function attachRowLogic(row) {
        const selectEl        = row.querySelector('.product-select');
        const searchInput     = row.querySelector('.product-search-input');
        const dropdownList    = row.querySelector('.product-dropdown-list');
        const filterInput     = row.querySelector('.product-filter-input');
        const itemsList       = row.querySelector('.product-items-list');
        const qtyEl           = row.querySelector('.qty-input');
        const stockInfo       = row.querySelector('.stock-info');
        const currentDisplay  = row.querySelector('.current-display');
        const totalDisplay    = row.querySelector('.total-display');
        const afterDisplay    = row.querySelector('.after-display');
        const exceedWarning   = row.querySelector('.exceed-warning');
        const choiceStatus    = row.querySelector('.choice-status');
        const improveBtn      = row.querySelector('.improve-btn');
        const overstockBtn    = row.querySelector('.overstock-btn');
        const hiddenId        = row.querySelector('.hidden-id');
        const hiddenQty       = row.querySelector('.hidden-qty');
        const hiddenUpdateTotal = row.querySelector('.hidden-update-total');

        // ── Searchable dropdown logic ──────────────────────────────────────
        let selectedProductId = null;

        function renderItems(filter) {
            const q = (filter || '').toLowerCase().trim();
            itemsList.innerHTML = '';
            const filtered = q
                ? products.filter(p => {
                    const label = `${p.name} ${p.color || ''} ${p.size || ''} ${p.category}`.toLowerCase();
                    return label.includes(q);
                  })
                : products;

            if (filtered.length === 0) {
                itemsList.innerHTML = '<div class="product-dropdown-item no-results">No products found.</div>';
                return;
            }
            filtered.forEach(p => {
                const el = document.createElement('div');
                el.className = 'product-dropdown-item' + (String(p.id) === String(selectedProductId) ? ' selected' : '');
                const sub = [p.color, p.size, p.category].filter(Boolean).join(' · ');
                el.innerHTML = `<div>${p.name}</div>${sub ? '<div class="item-sub">' + sub + '</div>' : ''}`;
                el.dataset.id = p.id;
                el.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    selectProduct(p);
                    closeDropdown();
                });
                itemsList.appendChild(el);
            });
        }

        function openDropdown() {
            dropdownList.classList.add('open');
            filterInput.value = '';
            renderItems('');
            filterInput.focus();
        }

        function closeDropdown() {
            dropdownList.classList.remove('open');
        }

        function selectProduct(p) {
            selectedProductId = p.id;
            const label = `${p.name}${p.color ? ' — ' + p.color : ''}${p.size ? ' / ' + p.size : ''} (${p.category})`;
            searchInput.value = label;
            searchInput.classList.add('has-value');
            // Sync hidden select
            selectEl.innerHTML = `<option value="${p.id}" data-stock="${p.stock_quantity}" data-max="${p.max_stock}" data-category="${p.category}" data-name="${p.name}" selected></option>`;
            selectEl.value = p.id;
            selectEl.dispatchEvent(new Event('change'));
        }

        searchInput.addEventListener('click', () => {
            if (dropdownList.classList.contains('open')) {
                closeDropdown();
            } else {
                openDropdown();
            }
        });

        filterInput.addEventListener('input', () => renderItems(filterInput.value));

        // Close when clicking outside
        document.addEventListener('mousedown', (e) => {
            if (!row.querySelector('.product-dropdown-wrap').contains(e.target)) {
                closeDropdown();
            }
        });

        // Populate hidden select (kept for change-event logic below)
        selectEl.innerHTML = '<option value="">— Select a product —</option>' + optionsHtml;

        function refreshInfo() {
            const selected = selectEl.options[selectEl.selectedIndex];
            const qty = parseInt(qtyEl.value, 10);

            if (!selected || !selected.value) {
                stockInfo.classList.add('hidden');
                hiddenId.value = '';
                hiddenQty.value = '';
                return;
            }

            const current = parseInt(selected.dataset.stock, 10);
            const max = parseInt(selected.dataset.max, 10);
            const added = Math.min(isNaN(qty) ? 0 : qty, 1000);
            const afterVal = current + added;

            currentDisplay.textContent = current;
            totalDisplay.textContent = max;
            afterDisplay.textContent = added > 0 ? afterVal : '—';
            stockInfo.classList.remove('hidden');

            hiddenId.value = selected.value;
            hiddenQty.value = added > 0 ? added : '';

            if (added > 0 && afterVal > max) {
                exceedWarning.classList.remove('hidden');
                afterDisplay.className = 'after-display text-orange-600 font-bold';
            } else {
                exceedWarning.classList.add('hidden');
                hiddenUpdateTotal.value = '0';
                choiceStatus.classList.add('hidden');
                afterDisplay.className = 'after-display text-emerald-600 font-bold';
            }
        }

        selectEl.addEventListener('change', () => {
            // Update qty cap based on selected product's category
            const sel = selectEl.options[selectEl.selectedIndex];
            const cat = (sel?.dataset.category || '').toLowerCase().trim();
            const cap = (cat === 'accessories' || cat === 'supplies') ? 100 : 1000;
            qtyEl.max = cap;
            qtyEl.placeholder = `e.g. ${cap === 100 ? '10' : '50'} (max ${cap})`;
            if (parseInt(qtyEl.value, 10) > cap) qtyEl.value = cap;
            refreshInfo();
        });
        qtyEl.addEventListener('keydown', (e) => {
            // Prevent decimal points, negative signs, and scientific notation
            if (e.key === '.' || e.key === ',' || e.key === 'e' || e.key === 'E' || e.key === '-' || e.key === '+') {
                e.preventDefault();
            }
        });
        qtyEl.addEventListener('input', () => {
            const sel = selectEl.options[selectEl.selectedIndex];
            const cat = (sel?.dataset.category || '').toLowerCase().trim();
            const cap = (cat === 'accessories' || cat === 'supplies') ? 100 : 1000;
            // Strip decimals or non-integers if pasted
            if (qtyEl.value.includes('.')) {
                qtyEl.value = Math.floor(parseFloat(qtyEl.value)) || '';
            }
            if (parseInt(qtyEl.value, 10) > cap) qtyEl.value = cap;
            refreshInfo();
        });

        improveBtn.addEventListener('click', () => {
            hiddenUpdateTotal.value = '1';
            choiceStatus.textContent = '✓ Will improve Total Stocks';
            choiceStatus.className = 'choice-status text-[10px] font-bold mt-2 text-center text-emerald-600';
            choiceStatus.classList.remove('hidden');
            improveBtn.classList.add('ring-2', 'ring-[#EC1760]');
            overstockBtn.classList.remove('ring-2', 'ring-orange-300');
        });

        overstockBtn.addEventListener('click', () => {
            hiddenUpdateTotal.value = '0';
            choiceStatus.textContent = '✓ Will keep Total Stocks as-is (overstock)';
            choiceStatus.className = 'choice-status text-[10px] font-bold mt-2 text-center text-orange-600';
            choiceStatus.classList.remove('hidden');
            overstockBtn.classList.add('ring-2', 'ring-orange-300');
            improveBtn.classList.remove('ring-2', 'ring-[#EC1760]');
        });

        row.querySelector('.remove-row').addEventListener('click', () => {
            row.remove();
            updateSummary();
        });
    }

    function addRow() {
        const clone = template.content.cloneNode(true);
        const row = clone.querySelector('.restock-row');
        attachRowLogic(row);
        container.appendChild(row);
        updateSummary();
    }

    addBtn.addEventListener('click', addRow);

    // Add first row automatically
    addRow();

    submitAllBtn.addEventListener('click', () => {
        const rows = container.querySelectorAll('.restock-row');
        let valid = true;
        let count = 0;

        rows.forEach(row => {
            const id     = row.querySelector('.hidden-id').value;
            const qty    = row.querySelector('.hidden-qty').value;
            const qtyNum = parseFloat(qty);
            const searchInput = row.querySelector('.product-search-input');
            const qtyInput    = row.querySelector('.qty-input');

            // Clear any previous error states
            searchInput.classList.remove('border-red-400', 'ring-2', 'ring-red-300');
            qtyInput.classList.remove('border-red-400', 'ring-2', 'ring-red-300');
            row.querySelectorAll('.inline-field-error').forEach(el => el.remove());

            let rowOk = true;

            // Validate: product not selected
            if (!id) {
                rowOk = false;
                valid = false;
                searchInput.classList.add('border-red-400', 'ring-2', 'ring-red-300');
                const errMsg = document.createElement('p');
                errMsg.className = 'inline-field-error text-red-500 text-xs font-semibold mt-1';
                errMsg.textContent = 'Please select a product first.';
                searchInput.closest('.product-dropdown-wrap').insertAdjacentElement('afterend', errMsg);
            }

            // Validate: quantity missing, zero, or decimal
            if (!qty || parseInt(qty) < 1) {
                rowOk = false;
                valid = false;
                qtyInput.classList.add('border-red-400', 'ring-2', 'ring-red-300');
                const errMsg = document.createElement('p');
                errMsg.className = 'inline-field-error text-red-500 text-xs font-semibold mt-1';
                errMsg.textContent = 'Enter a quantity of at least 1.';
                qtyInput.insertAdjacentElement('afterend', errMsg);
            } else if (!Number.isInteger(qtyNum)) {
                rowOk = false;
                valid = false;
                qtyInput.classList.add('border-red-400', 'ring-2', 'ring-red-300');
                const errMsg = document.createElement('p');
                errMsg.className = 'inline-field-error text-red-500 text-xs font-semibold mt-1';
                errMsg.textContent = 'Quantity must be a whole number (no decimals).';
                qtyInput.insertAdjacentElement('afterend', errMsg);
            }

            if (rowOk) count++;

            // Auto-clear highlights after 3 seconds
            setTimeout(() => {
                searchInput.classList.remove('border-red-400', 'ring-2', 'ring-red-300');
                qtyInput.classList.remove('border-red-400', 'ring-2', 'ring-red-300');
                row.querySelectorAll('.inline-field-error').forEach(el => el.remove());
            }, 3000);
        });

        if (!valid || count === 0) {
            if (typeof showToast === 'function') {
                showToast('Please fix the highlighted fields before submitting.', 'error');
            }
            return;
        }

        confirmSummary.textContent = `You are about to restock ${count} product(s).`;
        confirmDialog.classList.remove('hidden');
        confirmDialog.classList.add('flex');
    });

    document.getElementById('bulkConfirmCancel').addEventListener('click', () => {
        confirmDialog.classList.add('hidden');
        confirmDialog.classList.remove('flex');
    });

    document.getElementById('bulkConfirmProceed').addEventListener('click', function() {
        if (this.disabled) return;
        if (window.setButtonLoading) {
            window.setButtonLoading(this, 'Restocking...');
        } else {
            this.disabled = true;
            this.textContent = 'Restocking...';
        }

        // Build form inputs from rows
        bulkForm.querySelectorAll('input:not([name="return_page"]):not([name="bulk_mode"])').forEach(el => el.remove());

        const rows = container.querySelectorAll('.restock-row');
        rows.forEach((row, i) => {
            const id = row.querySelector('.hidden-id').value;
            const qty = row.querySelector('.hidden-qty').value;
            const updateTotal = row.querySelector('.hidden-update-total').value;

            if (!id || !qty) return;

            function makeInput(name, value) {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = name;
                inp.value = value;
                bulkForm.appendChild(inp);
            }

            makeInput(`rows[${i}][id]`, id);
            makeInput(`rows[${i}][added_stock]`, qty);
            makeInput(`rows[${i}][update_total_stocks]`, updateTotal);
        });

        bulkForm.submit();
    });
})();
</script>

<?php render_product_modal(ensure_product_defaults([])); ?>
<?php render_footer(); ?>

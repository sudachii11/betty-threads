document.addEventListener('DOMContentLoaded', () => {
  const searchInput = document.querySelector('[data-search-input]');
  if (searchInput) {
    const triggerSearch = () => {
      const q = searchInput.value.trim().toLowerCase();
      document.querySelectorAll('[data-search-row], [data-product-card]').forEach((row) => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    };

    searchInput.addEventListener('input', triggerSearch);

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('q')) {
      searchInput.value = urlParams.get('q');
      triggerSearch();
    }
  }

  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (event) => {
      if (!confirm(el.getAttribute('data-confirm'))) event.preventDefault();
    });
  });

  const modal = document.getElementById('productModal');
  if (!modal) return;

  const body = document.body;
  const title = document.getElementById('productModalTitle');
  const categorySelect = document.getElementById('modal_category');
  const colorGroup = document.getElementById('modal_color_group');
  const colorInput = document.getElementById('modal_color');
  const imageInput = document.getElementById('modal_image_url');
  const imageLegacyInput = document.getElementById('modal_image_legacy');


  const selectedImageLabel = document.getElementById('selectedImageLabel');
  const imageButtons = Array.from(document.querySelectorAll('[data-image-option]'));

  const fieldMap = {
    id: 'modal_id',
    name: 'modal_name',
    category: 'modal_category',
    color: 'modal_color',
    size: 'modal_size',
    stockQuantity: 'modal_stock_quantity',
    maxStock: 'modal_max_stock',
    price: 'modal_price',
    imageUrl: 'modal_image_url',
    details: 'modal_details'
  };

  const getImageLabel = (value) => {
    const active = imageButtons.find((btn) => btn.dataset.imageValue === value);
    if (active) return active.dataset.imageLabel;
    if (!value) return 'No image selected';
    const parts = value.split('/');
    return parts[parts.length - 1];
  };

  const setImageSelection = (value) => {
    const normalizedValue = value || '';
    if (imageInput) imageInput.value = normalizedValue;
    if (imageLegacyInput) imageLegacyInput.value = normalizedValue;
    if (selectedImageLabel) selectedImageLabel.textContent = getImageLabel(normalizedValue);

    imageButtons.forEach((btn) => {
      const active = btn.dataset.imageValue === normalizedValue;
      btn.classList.toggle('border-primary', active);
      btn.classList.toggle('ring-2', active);
      btn.classList.toggle('ring-primary/20', active);
      btn.classList.toggle('bg-primary/5', active);
    });


  };

  const syncColorVisibility = () => {
    if (!categorySelect || !colorGroup || !colorInput) return;
    const isSupplies = categorySelect.value.trim().toLowerCase() === 'supplies';
    if (isSupplies) {
      colorGroup.classList.add('hidden');
      colorInput.dataset.previousValue = colorInput.value;
      colorInput.value = '';
      colorInput.required = false;
    } else {
      colorGroup.classList.remove('hidden');
      colorInput.required = true;
      if (!colorInput.value && colorInput.dataset.previousValue) {
        colorInput.value = colorInput.dataset.previousValue;
      }
    }
  };

  const resetModal = () => {
    Object.values(fieldMap).forEach((id) => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });
    const defaults = {
      modal_category: 'Threads',
      modal_stock_quantity: '0',
      modal_max_stock: '100',
      modal_price: '0.00'
    };
    Object.entries(defaults).forEach(([id, value]) => {
      const el = document.getElementById(id);
      if (el) el.value = value;
    });
    if (title) title.textContent = 'Add New Item';
    if (colorInput) delete colorInput.dataset.previousValue;

    const formFields = document.querySelectorAll('#productModalForm input, #productModalForm select, #productModalForm textarea');
    const submitBtn = document.querySelector('#productModalForm button:not([data-close-modal])');
    const cancelBtn = document.querySelector('#productModalForm button[data-close-modal]');

    formFields.forEach(f => {
      if (!f.id || !f.id.startsWith('hidden_')) f.disabled = false;
      f.classList.remove('opacity-70', 'cursor-not-allowed', 'bg-surface-container-low');
    });
    if (submitBtn) submitBtn.style.display = '';
    if (cancelBtn) cancelBtn.textContent = 'Cancel';

    setImageSelection('');
    syncColorVisibility();
  };

  const openModal = (mode, data) => {
    resetModal();
    const formFields = document.querySelectorAll('#productModalForm input, #productModalForm select, #productModalForm textarea');
    const submitBtn = document.querySelector('#productModalForm button:not([data-close-modal])');
    const cancelBtn = document.querySelector('#productModalForm button[data-close-modal]');

    if (mode === 'view') {
      if (title) title.textContent = 'View Item';
      formFields.forEach(f => {
        if (!f.id || !f.id.startsWith('hidden_')) f.disabled = true;
        f.classList.add('opacity-70', 'cursor-not-allowed', 'bg-surface-container-low');
      });
      if (submitBtn) submitBtn.style.display = 'none';
      if (cancelBtn) cancelBtn.textContent = 'Close';

      Object.entries(fieldMap).forEach(([key, id]) => {
        const el = document.getElementById(id);
        if (el && typeof data[key] !== 'undefined') el.value = data[key];
      });
    } else if (mode !== 'create') {
      if (title) title.textContent = 'Edit Item';
      Object.entries(fieldMap).forEach(([key, id]) => {
        const el = document.getElementById(id);
        if (el && typeof data[key] !== 'undefined') el.value = data[key];
      });
    }
    setImageSelection((data && data.imageUrl) || (imageInput ? imageInput.value : ''));
    syncColorVisibility();
    modal.classList.add('show');
    body.style.overflow = 'hidden';
  };

  imageButtons.forEach((btn) => {
    btn.addEventListener('click', (event) => {
      event.preventDefault();
      setImageSelection(btn.dataset.imageValue || '');
    });
  });

  if (categorySelect) categorySelect.addEventListener('change', syncColorVisibility);

  document.querySelectorAll('[data-open-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const mode = btn.dataset.modalMode || 'create';
      openModal(mode, btn.dataset);
    });
  });

  document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      modal.classList.remove('show');
      body.style.overflow = '';
    });
  });

  modal.addEventListener('click', (event) => {
    if (event.target === modal) {
      modal.classList.remove('show');
      body.style.overflow = '';
    }
  });

  setImageSelection(imageInput ? imageInput.value : '');
  syncColorVisibility();
});

// RESTOCK MODAL LOGIC
document.addEventListener('DOMContentLoaded', () => {
  // If the page defines its own dedicated restock workflow (such as inventory.php via window.invOpenRestock),
  // skip app.js restock handlers to avoid duplicate form submissions and listeners.
  if (typeof window.invOpenRestock === 'function') {
    return;
  }

  const restockBtns = document.querySelectorAll('[data-open-restock]');
  const restockModal = document.getElementById('restockModal');
  const closeRestockBtns = document.querySelectorAll('[data-close-restock-modal]');
  const restockForm = document.getElementById('restockModalForm');
  const confirmDialog = document.getElementById('restockConfirmDialog');

  if (restockModal && restockForm) {
    restockBtns.forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();

        document.getElementById('restock_modal_id').value = btn.dataset.id;
        document.getElementById('restock_current_max_stock').value = btn.dataset.maxStock;
        document.getElementById('restock_current_stock').value = btn.dataset.stockQuantity;

        document.getElementById('restock_product_name').textContent = btn.dataset.name;
        document.getElementById('restock_display_current').textContent = btn.dataset.stockQuantity;
        document.getElementById('restock_display_total').textContent = btn.dataset.maxStock;

        document.getElementById('restock_added_stock').value = '';
        document.getElementById('restock_update_total_stocks').value = '0';

        restockModal.classList.remove('hidden');
        restockModal.classList.add('flex');
      });
    });

    closeRestockBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        restockModal.classList.add('hidden');
        restockModal.classList.remove('flex');
      });
    });

    let isSubmitting = false;

    restockForm.addEventListener('submit', (e) => {
      if (isSubmitting) {
        e.preventDefault();
        return;
      }
      const added = parseInt(document.getElementById('restock_added_stock').value || 0, 10);
      const current = parseInt(document.getElementById('restock_current_stock').value || 0, 10);
      const max = parseInt(document.getElementById('restock_current_max_stock').value || 0, 10);

      const newTotal = current + added;

      if (newTotal > max && document.getElementById('restock_update_total_stocks').value === '0') {
        e.preventDefault();
        confirmDialog.classList.remove('hidden');
        confirmDialog.classList.add('flex');
        return;
      }

      isSubmitting = true;
      const submitBtn = restockForm.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;
    });

    document.getElementById('btnRestockImprove')?.addEventListener('click', () => {
      if (isSubmitting) return;
      isSubmitting = true;
      document.getElementById('restock_update_total_stocks').value = '1';
      confirmDialog.classList.add('hidden');
      confirmDialog.classList.remove('flex');
      HTMLFormElement.prototype.submit.call(restockForm);
    });

    document.getElementById('btnRestockOverstock')?.addEventListener('click', () => {
      if (isSubmitting) return;
      isSubmitting = true;
      document.getElementById('restock_update_total_stocks').value = '0';
      confirmDialog.classList.add('hidden');
      confirmDialog.classList.remove('flex');
      HTMLFormElement.prototype.submit.call(restockForm);
    });

    document.getElementById('btnRestockCancel')?.addEventListener('click', () => {
      confirmDialog.classList.add('hidden');
      confirmDialog.classList.remove('flex');
    });
  }
});

/*for notification*/

// We use event delegation for notificationBtn since it can be replaced by morphdom
document.addEventListener("click", (e) => {
  const notifBtn = e.target.closest("#notificationBtn");
  const notifDropdown = document.getElementById("notificationDropdown");

  if (notifBtn && notifDropdown) {
    e.stopPropagation();
    notifDropdown.classList.toggle("hidden");

    // Close profile dropdowns if open
    const custProfileDropdown = document.getElementById("customerProfileDropdown");
    if (custProfileDropdown && !custProfileDropdown.classList.contains("hidden")) {
      custProfileDropdown.classList.add("hidden");
      const custChevron = document.getElementById("customerProfileChevron");
      if (custChevron) custChevron.style.transform = "rotate(0deg)";
      const custProfileBtn = document.getElementById("customerProfileMenuBtn");
      if (custProfileBtn) custProfileBtn.setAttribute("aria-expanded", "false");
    }
    const staffProfileDropdown = document.getElementById("staffProfileDropdown");
    if (staffProfileDropdown && !staffProfileDropdown.classList.contains("hidden")) {
      staffProfileDropdown.classList.add("hidden");
      const staffChevron = document.getElementById("staffProfileChevron");
      if (staffChevron) staffChevron.style.transform = "rotate(0deg)";
      const sProfileBtn = document.getElementById("staffProfileMenuBtn");
      if (sProfileBtn) sProfileBtn.setAttribute("aria-expanded", "false");
    }

    // Only load notifications if opening the dropdown and it hasn't been loaded yet
    if (!notifDropdown.classList.contains("hidden")) {
      loadNotifications();
    }
  } else if (notifDropdown && !notifDropdown.contains(e.target)) {
    // Close when clicking outside
    notifDropdown.classList.add("hidden");
  }

  // Customer Profile Dropdown Handling
  const custBtn = e.target.closest("#customerProfileMenuBtn");
  const custDropdown = document.getElementById("customerProfileDropdown");
  const custChevron = document.getElementById("customerProfileChevron");

  if (custBtn && custDropdown) {
    e.stopPropagation();
    const isOpening = custDropdown.classList.contains("hidden");
    custDropdown.classList.toggle("hidden");

    if (custChevron) {
      custChevron.style.transform = isOpening ? "rotate(180deg)" : "rotate(0deg)";
    }
    custBtn.setAttribute("aria-expanded", isOpening ? "true" : "false");

    // Close notification dropdown if open
    if (notifDropdown && !notifDropdown.classList.contains("hidden")) {
      notifDropdown.classList.add("hidden");
    }
  } else if (custDropdown && !custDropdown.contains(e.target)) {
    // Close when clicking outside
    custDropdown.classList.add("hidden");
    if (custChevron) {
      custChevron.style.transform = "rotate(0deg)";
    }
    const cBtn = document.getElementById("customerProfileMenuBtn");
    if (cBtn) cBtn.setAttribute("aria-expanded", "false");
  } else if (custDropdown && custDropdown.contains(e.target) && e.target.closest("a, button")) {
    // Close when selecting a menu link or action
    custDropdown.classList.add("hidden");
    if (custChevron) {
      custChevron.style.transform = "rotate(0deg)";
    }
    const cBtn = document.getElementById("customerProfileMenuBtn");
    if (cBtn) cBtn.setAttribute("aria-expanded", "false");
  }

  // Admin / Staff Profile Dropdown Handling
  const staffBtn = e.target.closest("#staffProfileMenuBtn");
  const staffDropdown = document.getElementById("staffProfileDropdown");
  const staffChevron = document.getElementById("staffProfileChevron");

  if (staffBtn && staffDropdown) {
    e.stopPropagation();
    const isOpening = staffDropdown.classList.contains("hidden");
    staffDropdown.classList.toggle("hidden");

    if (staffChevron) {
      staffChevron.style.transform = isOpening ? "rotate(180deg)" : "rotate(0deg)";
    }
    staffBtn.setAttribute("aria-expanded", isOpening ? "true" : "false");

    // Close notification dropdown if open
    if (notifDropdown && !notifDropdown.classList.contains("hidden")) {
      notifDropdown.classList.add("hidden");
    }
  } else if (staffDropdown && !staffDropdown.contains(e.target)) {
    // Close when clicking outside
    staffDropdown.classList.add("hidden");
    if (staffChevron) {
      staffChevron.style.transform = "rotate(0deg)";
    }
    const sBtn = document.getElementById("staffProfileMenuBtn");
    if (sBtn) sBtn.setAttribute("aria-expanded", "false");
  } else if (staffDropdown && staffDropdown.contains(e.target) && e.target.closest("a, button")) {
    // Close when selecting a menu link or action
    staffDropdown.classList.add("hidden");
    if (staffChevron) {
      staffChevron.style.transform = "rotate(0deg)";
    }
    const sBtn = document.getElementById("staffProfileMenuBtn");
    if (sBtn) sBtn.setAttribute("aria-expanded", "false");
  }
});

// Notification Category Classifier
function getNotificationCategory(item) {
  const type = (item.type || '').toLowerCase();
  const title = (item.title || '').toLowerCase();
  const message = (item.message || '').toLowerCase();
  const btn = document.getElementById("notificationBtn");
  const isStaff = btn && btn.dataset.userType === 'staff';

  // 1. Stock Alerts: Low stock, out-of-stock, and inventory updates
  if (
    type === 'stock_alert' ||
    type === 'inventory' ||
    type === 'out_of_stock' ||
    type === 'low_stock' ||
    type === 'critical' ||
    title.includes('stock') ||
    title.includes('inventory') ||
    title.includes('critical') ||
    message.includes('stock') ||
    message.includes('remaining') ||
    message.includes('inventory')
  ) {
    return 'stock_alerts';
  }

  // If staff member, order preparation notifications
  if (isStaff && (title.includes('prepare') || title.includes('preparation') || message.includes('prepare') || message.includes('preparation') || title.includes('order') || type === 'order')) {
    return 'order_preparation';
  }

  // 2. Online Payments: Customer payment submissions and payment verification
  if (
    type === 'payment' ||
    title.includes('payment') ||
    title.includes('paid') ||
    message.includes('submitted payment') ||
    message.includes('verify payment')
  ) {
    return isStaff ? 'order_preparation' : 'online_payments';
  }

  // 3. Orders: New orders, order completed, order preparation required, and order status updates
  if (
    type === 'order' ||
    title.includes('order') ||
    title.includes('replacement') ||
    title.includes('exchange') ||
    title.includes('damage') ||
    title.includes('refund') ||
    title.includes('preparation') ||
    title.includes('fulfillment') ||
    title.includes('shipped') ||
    title.includes('delivered') ||
    title.includes('ready') ||
    message.includes('order #') ||
    message.includes('order ') ||
    message.includes('confirmed receipt') ||
    message.includes('prepared') ||
    message.includes('preparing')
  ) {
    return isStaff ? 'order_preparation' : 'orders';
  }

  // 4. Customers: Customer registrations and account updates
  if (
    type === 'account' ||
    type === 'customer' ||
    type === 'deactivation' ||
    title.includes('customer') ||
    title.includes('account') ||
    title.includes('registration') ||
    title.includes('registered') ||
    title.includes('profile') ||
    title.includes('user') ||
    message.includes('account') ||
    message.includes('register') ||
    message.includes('deactivate')
  ) {
    return 'customers';
  }

  return isStaff ? 'order_preparation' : 'orders';
}

// Global notification state for client-side filtering without page refresh
let cachedNotifications = [];
let activeNotificationFilter = 'all';

function filterNotifications(category) {
  activeNotificationFilter = category;

  // Update tab UI styling
  const tabs = document.querySelectorAll('#notificationTabs .notif-tab');
  tabs.forEach(tab => {
    const isTarget = tab.dataset.filter === category;
    if (isTarget) {
      tab.classList.add('active', 'text-white', 'bg-[#EC1760]', 'shadow-xs');
      tab.classList.remove('text-secondary', 'hover:text-on-surface', 'hover:bg-surface-container-low');
    } else {
      tab.classList.remove('active', 'text-white', 'bg-[#EC1760]', 'shadow-xs');
      tab.classList.add('text-secondary', 'hover:text-on-surface', 'hover:bg-surface-container-low');
    }
  });

  renderNotificationList();
}
window.filterNotifications = filterNotifications;

function renderNotificationList() {
  const btn = document.getElementById("notificationBtn");
  const list = document.getElementById("notificationList");
  if (!list) return;

  const isCustomer = btn ? btn.dataset.isCustomer === 'true' : false;

  // Filter cached notifications
  const filtered = activeNotificationFilter === 'all'
    ? cachedNotifications
    : cachedNotifications.filter(item => getNotificationCategory(item) === activeNotificationFilter);

  list.innerHTML = "";

  if (filtered.length > 0) {
    filtered.forEach(item => {
      let div = document.createElement("div");

      if (isCustomer) {
        // Customer notification style
        const isUnread = parseInt(item.is_read) === 0;
        const ti = (item.title || '').toLowerCase();
        const tm = (item.message || '').toLowerCase();
        const tt = (item.type || '').toLowerCase();

        // Resolve icon + colour + badge per notification
        let icon = 'package_2', iconBg = 'bg-primary/10', iconColor = 'text-primary', badge = '', badgeClass = '';
        if (ti === 'payment verified!' || (tt === 'payment' && ti.includes('verified'))) {
          icon = 'check_circle'; iconBg = 'bg-emerald-100'; iconColor = 'text-emerald-600';
          badge = 'Verified ✓'; badgeClass = 'bg-emerald-100 text-emerald-700';
        } else if (ti === 'payment rejected' || (tt === 'payment' && ti.includes('reject'))) {
          icon = 'cancel'; iconBg = 'bg-red-100'; iconColor = 'text-red-600';
          badge = 'Rejected ✗'; badgeClass = 'bg-red-100 text-red-700';
        } else if (tt === 'payment' || ti.includes('payment')) {
          icon = 'payments'; iconBg = 'bg-blue-100'; iconColor = 'text-blue-600';
          badge = 'Payment'; badgeClass = 'bg-blue-100 text-blue-700';
        } else if (ti === 'order preparing') {
          icon = 'manufacturing'; iconBg = 'bg-amber-100'; iconColor = 'text-amber-600';
          badge = 'Preparing'; badgeClass = 'bg-amber-100 text-amber-700';
        } else if (ti === 'order ready!' && tm.includes('delivery')) {
          icon = 'local_shipping'; iconBg = 'bg-indigo-100'; iconColor = 'text-indigo-600';
          badge = 'Out for Delivery 🚚'; badgeClass = 'bg-indigo-100 text-indigo-700';
        } else if (ti === 'order ready!' && tm.includes('pick-up')) {
          icon = 'store'; iconBg = 'bg-violet-100'; iconColor = 'text-violet-600';
          badge = 'Ready for Pick-up 🏬'; badgeClass = 'bg-violet-100 text-violet-700';
        } else if (ti === 'order ready!') {
          icon = 'done_all'; iconBg = 'bg-teal-100'; iconColor = 'text-teal-600';
          badge = 'Order Ready'; badgeClass = 'bg-teal-100 text-teal-700';
        } else if (tt === 'refund' || ti.includes('refund')) {
          icon = 'undo'; iconBg = 'bg-slate-100'; iconColor = 'text-slate-500';
          badge = 'Refunded'; badgeClass = 'bg-slate-100 text-slate-600';
        } else if (ti.includes('received') || ti.includes('placed')) {
          icon = 'shopping_bag'; iconBg = 'bg-pink-100'; iconColor = 'text-primary';
          badge = 'Order Received'; badgeClass = 'bg-pink-100 text-pink-700';
        }

        const badgeHtml = badge
          ? `<span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold ${badgeClass} ml-1">${badge}</span>`
          : '';

        div.className = `border-b border-outline-variant/5 transition-colors cursor-pointer ${isUnread ? 'bg-primary/[0.03]' : 'hover:bg-surface-container-low'}`;
        div.innerHTML = `
            <a href="customer_order.php?highlight=${item.sale_code || ''}" 
               onclick="event.preventDefault(); markReadAndRedirect(this.href);"
               class="block px-5 py-3">
                <div class="flex gap-3 items-start">
                    <div class="w-9 h-9 rounded-xl ${iconBg} flex items-center justify-center shrink-0 mt-0.5">
                        <span class="material-symbols-outlined text-[18px] ${iconColor}">${icon}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center flex-wrap gap-1 mb-0.5">
                            ${isUnread ? '<span class="w-1.5 h-1.5 rounded-full bg-[#EC1760] inline-block shrink-0"></span>' : ''}
                            <p class="font-bold text-sm ${isUnread ? 'text-on-surface' : 'text-secondary'}">${item.title}</p>
                            ${badgeHtml}
                        </div>
                        <p class="text-xs text-secondary leading-relaxed line-clamp-2">${item.message}</p>
                        <p class="text-[10px] text-slate-400 mt-1.5 font-medium">${new Date(item.created_at).toLocaleString()}</p>
                    </div>
                </div>
            </a>
        `;
      } else {
        // Admin/Staff notifications
        if (item.is_system) {
          // System Alert Style
          const isUnread = parseInt(item.is_read) === 0;
          div.className = "border-b border-outline-variant/5 hover:bg-surface-container-low transition-colors cursor-pointer";

          const isAdmin = btn && btn.dataset.userType === 'admin';
          let redirectUrl = isAdmin ? 'transactions.php' : 'staff_pickup_delivery.php';

          if (isAdmin) {
            const titleLower = (item.title || '').toLowerCase();
            const saleCode = item.related_id || '';
            const params = new URLSearchParams();

            if (item.type === 'stock_alert') {
              redirectUrl = item.related_id ? `view_inventory_item.php?id=${item.related_id}` : 'inventory.php';
            } else if (item.type === 'account' || item.type === 'deactivation' || titleLower.includes('account deactivation')) {
              redirectUrl = 'accounts.php';
              if (saleCode) params.set('highlight', saleCode);
            } else if (titleLower.includes('exchange') || (item.type === 'order' && titleLower.includes('exchange'))) {
              params.set('replacement_type', 'exchange');
              params.set('replacement_status', 'Awaiting In-Store Exchange');
              params.set('view', 'all');
              if (saleCode) params.set('search', saleCode);
            } else if (titleLower.includes('damage') || titleLower.includes('damaged') || (item.type === 'order' && titleLower.includes('replacement'))) {
              params.set('replacement_type', 'damage');
              params.set('replacement_status', 'Awaiting In-Store Replacement');
              params.set('view', 'all');
              if (saleCode) params.set('search', saleCode);
            } else if (titleLower.includes('refund')) {
              params.set('status', 'Refund Requested');
              params.set('view', 'all');
              if (saleCode) params.set('search', saleCode);
            } else if (titleLower.includes('payment verification') || titleLower.includes('new payment') || titleLower.includes('new order')) {
              params.set('status', 'Pending');
              params.set('view', 'active');
              if (saleCode) params.set('search', saleCode);
            } else if (item.type === 'order' || item.type === 'payment') {
              params.set('view', 'all');
              if (saleCode) params.set('search', saleCode);
            } else {
              if (saleCode) params.set('highlight', saleCode);
            }

            const qs = params.toString();
            if (redirectUrl !== 'accounts.php' && !redirectUrl.includes('inventory') && qs) redirectUrl = 'transactions.php?' + qs;
            else if (redirectUrl === 'accounts.php' && params.has('highlight')) redirectUrl += '?' + params.toString();
          } else {
            // Staff
            if (item.type === 'stock_alert') {
              redirectUrl = item.related_id ? `view_inventory_item.php?id=${item.related_id}` : 'inventory.php';
            } else if (item.related_id) {
              redirectUrl += '?highlight=' + item.related_id;
            }
          }

          const isStockAlert = item.type === 'stock_alert';
          let dotClass = isUnread ? 'bg-[#EC1760]' : 'bg-transparent';
          let titleColorClass = isUnread ? 'text-on-surface' : 'text-secondary';
          let severityBadge = '';

          if (isStockAlert) {
            const titleUpper = (item.title || '').toUpperCase();
            const msgUpper = (item.message || '').toUpperCase();

            if (titleUpper.includes('OUT OF STOCK') || msgUpper.includes('OUT OF STOCK')) {
              dotClass = 'bg-slate-400';
              titleColorClass = 'text-slate-600 dark:text-slate-300';
              severityBadge = '<span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700 ml-1.5 uppercase">OUT OF STOCK</span>';
            } else if (titleUpper.includes('CRITICAL') || msgUpper.includes('CRITICAL')) {
              dotClass = 'bg-red-500';
              titleColorClass = 'text-red-600 dark:text-red-400';
              severityBadge = '<span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-700 ml-1.5 uppercase">CRITICAL STOCK</span>';
            } else {
              // Low stock
              dotClass = 'bg-orange-400';
              titleColorClass = 'text-orange-600 dark:text-orange-400';
              severityBadge = '<span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-orange-700 ml-1.5 uppercase">LOW STOCK</span>';
            }
          }

          div.innerHTML = `
                <a href="${redirectUrl}" 
                   onclick="event.preventDefault(); markReadAndRedirect(this.href);"
                   class="block px-5 py-4">
                    <div class="flex gap-3">
                        <div class="w-2 h-2 mt-1.5 rounded-full ${dotClass} shrink-0"></div>
                        <div>
                            <div class="flex items-center flex-wrap gap-1">
                                <p class="font-bold text-sm ${titleColorClass}">${item.title}</p>
                                ${severityBadge}
                            </div>
                            <p class="text-xs text-secondary mt-0.5 leading-relaxed">${item.message}</p>
                            <p class="text-[10px] text-slate-400 mt-2 font-medium">${new Date(item.created_at).toLocaleString()}</p>
                        </div>
                    </div>
                </a>
            `;
        } else {
          // Stock Alert Style
          div.className = "border-b border-outline-variant/5 hover:bg-surface-container-low transition-colors cursor-pointer notification-item";
          const isOutOfStock = item.notif_type === 'out_of_stock';
          const isCritical = item.notif_type === 'critical';
          const badgeColor = isOutOfStock ? 'text-slate-600 dark:text-slate-300' : (isCritical ? 'text-red-600 dark:text-red-400' : 'text-orange-600 dark:text-orange-400');
          const badgeLabel = isOutOfStock ? 'Out of Stock' : (isCritical ? 'Critical Stock' : 'Low Stock');
          const dotColor = isOutOfStock ? 'bg-slate-400' : (isCritical ? 'bg-red-500' : 'bg-orange-400');
          const badgeClass = isOutOfStock ? 'bg-slate-200 text-slate-700' : (isCritical ? 'bg-red-100 text-red-700' : 'bg-orange-100 text-orange-700');
          const specParts = [];
          if (item.category) specParts.push(item.category);
          if (item.color && item.color !== '—' && item.color.toLowerCase() !== 'n/a') specParts.push('Color: ' + item.color);
          if (item.size && item.size !== '—' && item.size.toLowerCase() !== 'n/a') specParts.push('Size: ' + item.size);
          if (item.item_code && item.item_code !== '—') specParts.push('Code: ' + item.item_code);
          const specText = specParts.join(' · ');
          const detailUrl = item.id ? `view_inventory_item.php?id=${item.id}` : 'inventory.php';
          const stockLine = isOutOfStock
            ? '0 units remaining'
            : `${item.stock_quantity} of ${item.max_stock} units (${Math.min(100, ((item.stock_quantity / Math.max(item.max_stock, 1)) * 100)).toFixed(1)}%)`;
          div.innerHTML = `
                <a href="${detailUrl}" onclick="event.preventDefault(); markReadAndRedirect(this.href);" class="block px-5 py-4">
                    <div class="flex gap-3">
                        <div class="w-2 h-2 mt-1.5 rounded-full ${dotColor} shrink-0"></div>
                        <div>
                            <div class="flex items-center flex-wrap gap-1">
                                <p class="font-bold text-sm ${badgeColor}">${badgeLabel}: ${item.name || ''}</p>
                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold ${badgeClass} ml-1 uppercase">${badgeLabel}</span>
                            </div>
                            ${specText ? `<p class="text-[11px] text-secondary mt-0.5">${specText}</p>` : ''}
                            <p class="text-xs text-secondary mt-0.5">${stockLine}</p>
                        </div>
                    </div>
                </a>
            `;
        }
      }
      list.appendChild(div);
    });
  } else {
    const label = activeNotificationFilter === 'all'
      ? 'No notifications yet'
      : `No ${activeNotificationFilter.replace('_', ' ')} notifications`;
    list.innerHTML = `<div class="px-5 py-10 text-center text-secondary text-sm font-medium">
        <span class="material-symbols-outlined text-4xl block mb-2 opacity-20">notifications_off</span>
        ${label}
    </div>`;
  }
}

// Fetch notifications
function loadNotifications() {
  const btn = document.getElementById("notificationBtn");
  const list = document.getElementById("notificationList");
  const countBadge = document.getElementById("notificationCount");

  const isCustomer = btn ? btn.dataset.isCustomer === 'true' : false;
  const url = isCustomer ? "actions/customer_notifications.php" : "actions/notifications.php";

  fetch(url)
    .then(res => res.json())
    .then(data => {
      if (!list || !countBadge) return;

      if (data.count > 0) {
        countBadge.classList.remove('hidden');
        countBadge.style.display = "flex";
        countBadge.textContent = data.count;
      } else {
        countBadge.classList.add('hidden');
        countBadge.style.display = "none";
      }

      cachedNotifications = (data.data && Array.isArray(data.data)) ? data.data : [];
      renderNotificationList();
    })
    .catch(() => {
      if (list) list.innerHTML = `<div class="px-5 py-8 text-center text-error text-sm">Error loading notifications</div>`;
    });
}

function markAllRead() {
  fetch("actions/mark_notifications_read.php")
    .then(res => res.json())
    .then(data => {
      if (data.success) loadNotifications();
    });
}
window.markAllRead = markAllRead;

function markReadAndRedirect(url) {
  fetch("actions/mark_notifications_read.php")
    .then(() => {
      window.location.href = url;
    })
    .catch(() => {
      window.location.href = url;
    });
}
window.markReadAndRedirect = markReadAndRedirect;
window.loadNotifications = loadNotifications;

// Auto load bell notifications
if (document.getElementById("notificationBtn")) {
  loadNotifications();
}

// Real-time chat badge syncing
function updateChatBadge() {
  const badge = document.querySelector(".topbar-inbox-count");
  if (!badge) return;

  fetch("actions/get_unread_chat_count.php")
    .then(res => res.json())
    .then(data => {
      if (data && data.success) {
        const count = parseInt(data.unread_count, 10) || 0;
        if (count > 0) {
          badge.textContent = count;
          badge.classList.remove("hidden");
          badge.style.display = "flex";
        } else {
          badge.textContent = "0";
          badge.classList.add("hidden");
          badge.style.display = "none";
        }
      }
    })
    .catch(() => { });
}

if (document.querySelector(".topbar-inbox-count")) {
  // Poll unread chat count every 5 seconds
  setInterval(updateChatBadge, 5000);
}

/**
 * Universal Button Loading Management System
 * Automatically adds consistent loading states, spinners, and disabled protection
 * across Admin, Staff, and Customer forms & async actions.
 */
window.setButtonLoading = function (button, loadingText, customIcon) {
  if (!button || button.dataset.isLoading === 'true') return () => { };

  button.dataset.isLoading = 'true';
  button.dataset.originalHtml = button.innerHTML;
  button.disabled = true;
  button.classList.add('opacity-75', 'cursor-not-allowed', 'pointer-events-none');

  const spinner = `
        <svg class="animate-spin h-4 w-4 shrink-0 inline-block text-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
    `;

  button.innerHTML = `
        <span class="inline-flex items-center justify-center gap-2">
            ${spinner}
            <span>${loadingText || 'Processing...'}</span>
        </span>
    `;

  return function restoreButton() {
    if (!button) return;
    button.disabled = false;
    button.removeAttribute('data-is-loading');
    button.classList.remove('opacity-75', 'cursor-not-allowed', 'pointer-events-none');
    if (button.dataset.originalHtml) {
      button.innerHTML = button.dataset.originalHtml;
      delete button.dataset.originalHtml;
    }
  };
};

// Map action text to contextual loading labels
function getLoadingTextForButton(btn, form) {
  if (btn.dataset.loadingText) return btn.dataset.loadingText;

  const text = (btn.innerText || btn.textContent || '').trim().toLowerCase();
  const action = form ? (form.getAttribute('action') || '').toLowerCase() : '';
  const formId = form ? (form.id || '').toLowerCase() : '';

  if (text.includes('sign in') || text.includes('login') || text.includes('log in') || action.includes('login')) {
    return 'Signing in...';
  }
  if (text.includes('sign up') || text.includes('register') || action.includes('signup') || action.includes('create_account') || action.includes('create_staff')) {
    return 'Creating account...';
  }
  if (text.includes('verify') || action.includes('verify')) {
    return 'Verifying...';
  }
  if (text.includes('reject') || action.includes('reject')) {
    return 'Rejecting...';
  }
  if (text.includes('refund') || action.includes('refund')) {
    return 'Processing refund...';
  }
  if (text.includes('void sale')) {
    return 'Voiding sale...';
  }
  if (text.includes('void') || action.includes('void')) {
    return 'Voiding...';
  }
  if (text.includes('delete') || text.includes('archive') || action.includes('delete') || action.includes('archive')) {
    return 'Processing...';
  }
  if (text.includes('save') || text.includes('update') || action.includes('save') || action.includes('update')) {
    return 'Saving...';
  }
  if (text.includes('checkout') || text.includes('place order') || text.includes('complete sale') || text.includes('confirm & complete') || action.includes('checkout')) {
    return 'Processing Order...';
  }
  if (text.includes('restock') || action.includes('restock')) {
    return 'Restocking...';
  }
  if (text.includes('resend') || action.includes('resend')) {
    return 'Resending...';
  }
  if (text.includes('send') || action.includes('send_chat')) {
    return 'Sending...';
  }
  if (text.includes('reset password') || action.includes('reset')) {
    return 'Resetting...';
  }
  if (text.includes('preparing') || text.includes('start preparing')) {
    return 'Updating status...';
  }
  if (text.includes('ready') || text.includes('out for delivery')) {
    return 'Updating fulfillment...';
  }
  if (text.includes('received') || text.includes('order received')) {
    return 'Confirming receipt...';
  }

  return 'Processing...';
}

window.getNotificationCategory = getNotificationCategory;
window.filterNotifications = filterNotifications;
window.renderNotificationList = renderNotificationList;
window.loadNotifications = loadNotifications;
window.markAllRead = markAllRead;
window.markReadAndRedirect = markReadAndRedirect;
window.updateChatBadge = updateChatBadge;
window.getLoadingTextForButton = getLoadingTextForButton;

document.addEventListener('DOMContentLoaded', () => {
  // Intercept form submissions for buttons
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!form || form.dataset.noLoading === 'true') return;

    // Find the active submit button
    const submitBtn = form.querySelector('button[type="submit"]') || document.querySelector(`button[form="${form.id}"][type="submit"]`);
    if (!submitBtn) return;

    // Do not add loading state if the form already has custom loader logic handling it
    if (submitBtn.dataset.isLoading === 'true') return;

    // Skip client-side search or filter forms with GET method
    if (form.method && form.method.toUpperCase() === 'GET' && !form.dataset.hasAsyncSubmit) {
      return;
    }

    // Apply loading state on valid submit
    setTimeout(() => {
      if (!e.defaultPrevented) {
        const loadingText = getLoadingTextForButton(submitBtn, form);
        window.setButtonLoading(submitBtn, loadingText);
      }
    }, 10);
  }, true);
});

// =========================================================================
// UNIVERSAL SKELETON LOADER CONTROLLER & HELPERS
// =========================================================================
(function () {
  const minDisplayTime = 180; // Minimum ms to render skeleton smoothly
  const startTime = performance.now();
  let dismissed = false;

  window.dismissPageSkeleton = function () {
    if (dismissed) return;
    const skeletons = document.querySelectorAll('.page-skeleton-overlay');
    if (!skeletons.length) {
      dismissed = true;
      return;
    }

    const elapsed = performance.now() - startTime;
    const remaining = Math.max(0, minDisplayTime - elapsed);

    setTimeout(() => {
      skeletons.forEach(sk => {
        sk.classList.add('skeleton-fade-out');
        setTimeout(() => {
          sk.remove();
        }, 320);
      });
      dismissed = true;
    }, remaining);
  };

  if (document.readyState === 'complete') {
    window.dismissPageSkeleton();
  } else {
    window.addEventListener('load', window.dismissPageSkeleton);
    document.addEventListener('DOMContentLoaded', () => {
      // Initiate dismiss check once DOM is ready
      setTimeout(window.dismissPageSkeleton, 220);
    });
    // Safety timeout so skeleton never permanently blocks the view
    setTimeout(window.dismissPageSkeleton, 1800);
  }

  // Helper: Dynamic Table Skeleton Rows (for AJAX table updates)
  window.renderTableSkeleton = function (tbody, cols = 5, rows = 5) {
    if (!tbody) return;
    let html = '';
    const cellWidths = ['w-24', 'w-48', 'w-28', 'w-20', 'w-32', 'w-16'];
    for (let r = 0; r < rows; r++) {
      html += `<tr class="border-b border-slate-100 dark:border-slate-800/60 transition-colors">`;
      for (let c = 0; c < cols; c++) {
        if (c === 0) {
          html += `
            <td class="px-4 py-3.5">
              <div class="h-4 w-20 rounded skeleton-shimmer"></div>
            </td>`;
        } else if (c === cols - 1) {
          html += `
            <td class="px-4 py-3.5 text-right">
              <div class="inline-block h-7 w-20 rounded-xl skeleton-shimmer"></div>
            </td>`;
        } else if (c === cols - 2) {
          html += `
            <td class="px-4 py-3.5">
              <div class="h-5 w-16 rounded-full skeleton-shimmer"></div>
            </td>`;
        } else {
          const w = cellWidths[c % cellWidths.length];
          html += `
            <td class="px-4 py-3.5">
              <div class="h-4 ${w} rounded-md skeleton-shimmer"></div>
            </td>`;
        }
      }
      html += `</tr>`;
    }
    tbody.innerHTML = html;
  };

  // Helper: Dynamic Card Grid Skeleton (for product/item filters)
  window.renderCardGridSkeleton = function (container, count = 8) {
    if (!container) return;
    let html = '';
    for (let i = 0; i < count; i++) {
      html += `
        <div class="rounded-3xl p-4 bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 space-y-3 shadow-xs">
          <div class="aspect-square w-full rounded-2xl skeleton-shimmer"></div>
          <div class="flex items-center justify-between">
            <div class="h-3 w-16 rounded-full skeleton-shimmer"></div>
            <div class="h-3 w-10 rounded skeleton-shimmer"></div>
          </div>
          <div class="h-4 w-4/5 rounded-md skeleton-shimmer"></div>
          <div class="flex items-center justify-between pt-2">
            <div class="h-5 w-20 rounded-md skeleton-shimmer"></div>
            <div class="h-8 w-8 rounded-full skeleton-shimmer"></div>
          </div>
        </div>
      `;
    }
    container.innerHTML = html;
  };
})();

<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/layout.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = current_user();
if (!$user || $user['user_type'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Fetch ALL customers (with or without messages) so admin can initiate conversations
$customersStmt = $pdo->prepare("
    SELECT u.id, u.full_name, u.email,
           MAX(c.created_at) as last_msg_time,
           SUM(CASE WHEN c.is_read = 0 AND (c.receiver_id IS NULL OR c.receiver_id = :admin_id) THEN 1 ELSE 0 END) as unread_count
    FROM users u
    LEFT JOIN chat_messages c ON (u.id = c.sender_id OR u.id = c.receiver_id)
    WHERE u.user_type = 'customer'
      AND u.is_active = 1
    GROUP BY u.id, u.full_name, u.email
    ORDER BY last_msg_time DESC, u.full_name ASC
");
$customersStmt->execute([':admin_id' => $user['id']]);
$customers = $customersStmt->fetchAll(PDO::FETCH_ASSOC);

$skeletonType = 'notifications';
render_head('Customer Inquiries | Betty Threads');
render_sidebar($user['user_type'] === 'admin' ? 'dashboard.php' : 'staff_dashboard.php');
?>
<style>
    /* Full-height container for the inbox page without body scrollbars */
    .content-shell:has(#adminInboxLayout) {
        height: 100dvh;
        max-height: 100dvh;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    #adminInboxLayout,
    #customerPane,
    #chatPane {
        min-height: 0;
    }

    #chatContainer {
        overscroll-behavior: contain;
    }

    @media (max-width: 639px) {
        #adminInboxLayout.is-chat-open #customerPane,
        #adminInboxLayout:not(.is-chat-open) #chatPane {
            display: none !important;
        }
    }
</style>

<main class="content-shell">
    <div class="px-4 sm:px-6 md:px-8 py-3 md:py-4 w-full max-w-none mx-auto flex flex-col flex-1 min-h-0">
        <div class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 shrink-0">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white">Customer Inquiries</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Manage and reply to support messages from customers.</p>
            </div>
            <a href="dashboard.php" class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 transition hover:bg-slate-50 dark:hover:bg-slate-800 shrink-0">
                <span class="material-symbols-outlined text-base sm:text-lg">arrow_back</span>
                Back to Dashboard
            </a>
        </div>

        <div id="adminInboxLayout" class="bg-white dark:bg-slate-900 rounded-2xl md:rounded-3xl shadow-sm border border-slate-200 dark:border-slate-800 flex-1 min-h-0 flex overflow-hidden">
            
            <!-- Left Sidebar: Customer List -->
            <div id="customerPane" class="w-full sm:w-80 lg:w-96 shrink-0 border-r border-slate-200 dark:border-slate-800 flex flex-col bg-slate-50/30 dark:bg-slate-900/30 min-h-0">
                <div class="p-3.5 border-b border-slate-200 dark:border-slate-800 shrink-0">
                    <h3 class="font-bold text-sm text-slate-700 dark:text-slate-300 mb-2">All Customers</h3>
                    <input type="text" id="customerSearch" placeholder="Search customers..." 
                           class="w-full text-xs sm:text-sm px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-primary/30"
                           oninput="filterCustomers(this.value)">
                </div>
                <div class="flex-1 overflow-y-auto min-h-0" id="customerListContainer">
                    <?php if (empty($customers)): ?>
                        <div class="p-6 text-center text-slate-400 text-sm">No customer accounts found.</div>
                    <?php else: ?>
                        <?php foreach ($customers as $c): ?>
                            <button onclick="selectCustomer(<?= $c['id'] ?>, '<?= e($c['full_name']) ?>')" id="cust_btn_<?= $c['id'] ?>" class="w-full text-left p-3.5 sm:p-4 border-b border-slate-100 dark:border-slate-800/50 hover:bg-slate-100 dark:hover:bg-slate-800 transition flex items-center justify-between group cursor-pointer customer-row" data-name="<?= e(strtolower($c['full_name'])) ?>" data-email="<?= e(strtolower($c['email'])) ?>">
                                <div class="flex items-center gap-3 overflow-hidden">
                                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold shrink-0 text-xs sm:text-sm">
                                        <?= e(initials($c['full_name'])) ?>
                                    </div>
                                    <div class="truncate">
                                        <h4 class="font-bold text-xs sm:text-sm text-slate-800 dark:text-slate-200 truncate"><?= e($c['full_name']) ?></h4>
                                        <?php if ($c['last_msg_time']): ?>
                                            <p class="text-[11px] sm:text-xs text-slate-500 truncate"><?= date('M d, g:i A', strtotime($c['last_msg_time'])) ?></p>
                                        <?php else: ?>
                                            <p class="text-[11px] sm:text-xs text-slate-400 truncate italic"><?= e($c['email']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <?php if ($c['unread_count'] > 0): ?>
                                        <span class="bg-primary text-white text-[10px] font-bold px-2 py-0.5 rounded-full unread-badge"><?= $c['unread_count'] ?></span>
                                    <?php elseif (!$c['last_msg_time']): ?>
                                        <span class="material-symbols-outlined text-slate-300 text-base">add_comment</span>
                                    <?php endif; ?>
                                </div>
                            </button>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Area: Chat Area -->
            <div id="chatPane" class="flex-1 min-w-0 flex flex-col bg-slate-50 dark:bg-[#0f172a] min-h-0">
                <!-- Chat Header -->
                <div class="px-4 sm:px-6 py-3.5 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex justify-between items-center gap-3 shrink-0 hidden" id="chatHeader">
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" id="backToCustomerList" class="sm:hidden w-8 h-8 shrink-0 rounded-full hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300" aria-label="Back to customer list">
                            <span class="material-symbols-outlined text-xl">arrow_back</span>
                        </button>
                        <h3 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white truncate" id="chatCustomerName">Select a customer</h3>
                    </div>
                </div>

                <!-- Messages Area -->
                <div id="chatContainer" class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4 min-h-0">
                    <div class="h-full flex flex-col items-center justify-center text-slate-400 opacity-50">
                        <span class="material-symbols-outlined text-6xl mb-4">forum</span>
                        <p class="text-sm">Select a conversation from the left to start messaging.</p>
                    </div>
                </div>

                <!-- Chat Input Area -->
                <div class="p-3 sm:p-4 bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 shrink-0 hidden" id="chatInputArea">
                    <form id="chatForm" class="flex items-end gap-2" onsubmit="sendMessage(event)">
                        <input type="hidden" id="currentCustomerId" value="">
                        <div class="flex-1 bg-slate-100 dark:bg-slate-800 rounded-2xl relative p-1 pr-12 sm:pr-14">
                            <textarea id="chatInput" rows="1" class="w-full bg-transparent border-0 focus:ring-0 resize-none py-2.5 sm:py-3 px-3 sm:px-4 text-xs sm:text-sm text-slate-700 dark:text-slate-200 max-h-32" placeholder="Type your reply here..." onkeydown="handleEnter(event)"></textarea>
                            <button type="submit" id="sendBtn" disabled class="absolute right-1.5 bottom-1.5 sm:right-2 sm:bottom-2 w-8 h-8 sm:w-10 sm:h-10 bg-primary text-white rounded-full flex items-center justify-center hover:bg-primary/90 transition shadow-md disabled:opacity-50">
                                <span class="material-symbols-outlined text-base sm:text-lg">send</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
    function filterCustomers(query) {
        const q = query.toLowerCase().trim();
        document.querySelectorAll('.customer-row').forEach(function(row) {
            const name = (row.dataset.name || '');
            const email = (row.dataset.email || '');
            row.style.display = (name.includes(q) || email.includes(q)) ? '' : 'none';
        });
    }

    const chatContainer = document.getElementById('chatContainer');
    const chatInput = document.getElementById('chatInput');
    const sendBtn = document.getElementById('sendBtn');
    const chatHeader = document.getElementById('chatHeader');
    const chatInputArea = document.getElementById('chatInputArea');
    const chatCustomerName = document.getElementById('chatCustomerName');
    const currentCustomerIdInput = document.getElementById('currentCustomerId');
    const adminInboxLayout = document.getElementById('adminInboxLayout');
    const backToCustomerList = document.getElementById('backToCustomerList');

    if (backToCustomerList) {
        backToCustomerList.addEventListener('click', function() {
            adminInboxLayout.classList.remove('is-chat-open');
        });
    }
    
    let currentCustomerId = null;
    let lastMessageId = 0;
    let pollInterval = null;
    
    // Auto-resize textarea
    chatInput.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
        if (this.value.trim() === '') {
            sendBtn.disabled = true;
        } else {
            sendBtn.disabled = false;
        }
    });

    function handleEnter(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage(e);
        }
    }

    function selectCustomer(id, name) {
        adminInboxLayout.classList.add('is-chat-open');
        currentCustomerId = id;
        currentCustomerIdInput.value = id;
        lastMessageId = 0;
        chatContainer.innerHTML = '<div class="text-center text-slate-400 text-sm py-4">Loading messages...</div>';
        
        chatHeader.classList.remove('hidden');
        chatInputArea.classList.remove('hidden');
        chatCustomerName.textContent = name;
        
        document.querySelectorAll('.customer-row').forEach(row => {
            row.classList.remove('bg-primary/10', 'border-l-4', 'border-l-primary');
        });
        
        const btn = document.getElementById('cust_btn_' + id);
        if (btn) {
            btn.classList.add('bg-primary/10', 'border-l-4', 'border-l-primary');
            const badge = btn.querySelector('.unread-badge');
            if (badge) badge.remove();
        }
        
        loadMessages();
        
        if (pollInterval) clearInterval(pollInterval);
        pollInterval = setInterval(loadMessages, 3000);
    }

    async function loadMessages() {
        if (!currentCustomerId) return;
        try {
            const res = await fetch('actions/fetch_chat.php?customer_id=' + currentCustomerId);
            const data = await res.json();
            
            if (data.status === 'success') {
                if (data.messages.length === 0) {
                    if (lastMessageId === 0) {
                        chatContainer.innerHTML = '<div class="text-center text-slate-400 text-sm py-8">No messages yet.</div>';
                    }
                    return;
                }

                const isInitialLoad = (lastMessageId === 0);
                const isNearBottom = (chatContainer.scrollHeight - chatContainer.scrollTop - chatContainer.clientHeight) <= 120;

                if (isInitialLoad) chatContainer.innerHTML = '';
                
                let html = '';
                let hasNew = false;

                data.messages.forEach(msg => {
                    if (msg.id > lastMessageId) {
                        hasNew = true;
                        lastMessageId = msg.id;
                        
                        const isAdmin = msg.sender_id != currentCustomerId;
                        const time = new Date(msg.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                        
                        if (isAdmin) {
                            html += `
                            <div class="flex flex-col items-end animate-in slide-in-from-right-4 fade-in duration-300">
                                <div class="bg-primary text-white px-5 py-3 rounded-2xl rounded-tr-sm max-w-[85%] sm:max-w-[75%] shadow-sm">
                                    <p class="text-sm break-words whitespace-pre-wrap">${escapeHtml(msg.message)}</p>
                                </div>
                                <span class="text-[10px] text-slate-400 mt-1">You • ${time}</span>
                            </div>`;
                        } else {
                            html += `
                            <div class="flex flex-col items-start animate-in slide-in-from-left-4 fade-in duration-300">
                                <div class="bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 px-5 py-3 rounded-2xl rounded-tl-sm border border-slate-200 dark:border-slate-700 max-w-[85%] sm:max-w-[75%] shadow-sm">
                                    <p class="text-sm break-words whitespace-pre-wrap">${escapeHtml(msg.message)}</p>
                                </div>
                                <span class="text-[10px] text-slate-400 mt-1">${chatCustomerName.textContent} • ${time}</span>
                            </div>`;
                        }
                    }
                });
                
                if (html) {
                    chatContainer.insertAdjacentHTML('beforeend', html);
                }

                if (hasNew && (isInitialLoad || isNearBottom)) {
                    chatContainer.scrollTop = chatContainer.scrollHeight;
                }

                if (typeof updateChatBadge === 'function') {
                    updateChatBadge();
                }
            }
        } catch(e) {
            console.error('Error loading messages:', e);
        }
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    async function sendMessage(e) {
        e.preventDefault();
        const msg = chatInput.value.trim();
        if (!msg || !currentCustomerId) return;

        chatInput.value = '';
        chatInput.style.height = 'auto';
        sendBtn.disabled = true;

        // If placeholder "No messages yet" exists, clear it
        if (chatContainer.querySelector('.text-center')) {
            chatContainer.innerHTML = '';
        }

        // Add optimistic outgoing message with "Sending..." status underneath
        const tempId = 'sending-' + Date.now();
        const tempBubble = document.createElement('div');
        tempBubble.id = tempId;
        tempBubble.className = 'flex flex-col items-end animate-in slide-in-from-right-4 fade-in duration-200';
        tempBubble.innerHTML = `
            <div class="bg-primary/90 text-white px-5 py-3 rounded-2xl rounded-tr-sm max-w-[85%] sm:max-w-[75%] shadow-sm">
                <p class="text-sm break-words whitespace-pre-wrap">${escapeHtml(msg)}</p>
            </div>
            <span class="text-[10px] text-slate-400 mt-1 italic">Sending...</span>
        `;
        chatContainer.appendChild(tempBubble);
        chatContainer.scrollTop = chatContainer.scrollHeight;

        try {
            const fd = new FormData();
            fd.append('message', msg);
            fd.append('receiver_id', currentCustomerId);
            
            const res = await fetch('actions/send_chat.php', {
                method: 'POST',
                body: fd
            });
            const data = await res.json();
            if (data.status === 'success') {
                await loadMessages();
            } else {
                alert(data.message || 'Error sending message.');
            }
        } catch(e) {
            console.error('Error sending message:', e);
            alert('Failed to send message.');
        } finally {
            const pendingBubble = document.getElementById(tempId);
            if (pendingBubble) {
                pendingBubble.remove();
            }
            sendBtn.disabled = chatInput.value.trim() === '';
        }
    }
</script>
<?php render_footer(); ?>

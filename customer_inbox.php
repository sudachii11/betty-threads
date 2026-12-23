<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/layout.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = current_user();
if (!$user || $user['user_type'] !== 'customer') {
    header('Location: login.php');
    exit;
}

$skeletonType = 'notifications';
render_head('Inbox | Betty Threads');
render_sidebar('customer_inbox.php');
?>
<main class="content-shell">
    <?php render_topbar('Search messages...', true); ?>
    
    <div class="px-4 md:px-8 py-6 w-full max-w-4xl mx-auto flex flex-col h-[calc(100vh-80px)]">
        <div class="mb-4">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Inbox & Support</h1>
            <p class="text-sm text-slate-500 mt-1">Chat with our support team for product inquiries and assistance.</p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-3xl shadow-sm border border-slate-200 dark:border-slate-800 flex-1 flex flex-col overflow-hidden relative">
            <!-- Chat Header -->
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center bg-slate-50/50 dark:bg-slate-900/50">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold">
                        <span class="material-symbols-outlined">support_agent</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 dark:text-white">Betty Threads Support</h3>
                        <p class="text-xs text-emerald-600 font-medium">We typically reply within a few hours</p>
                    </div>
                </div>
            </div>

            <!-- Chat Messages Area -->
            <div id="chatContainer" class="flex-1 overflow-y-auto p-6 space-y-4 bg-slate-50 dark:bg-[#0f172a]">
                <!-- Messages will be loaded here via JS -->
                <div class="text-center text-slate-400 text-sm py-4">Loading messages...</div>
            </div>

            <!-- Chat Input Area -->
            <div class="p-4 bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800">
                <form id="chatForm" class="flex items-end gap-2" onsubmit="sendMessage(event)">
                    <div class="flex-1 bg-slate-100 dark:bg-slate-800 rounded-3xl relative p-1 pr-14">
                        <textarea id="chatInput" rows="1" class="w-full bg-transparent border-0 focus:ring-0 resize-none py-3 px-4 text-sm text-slate-700 dark:text-slate-200" placeholder="Type your message here..." onkeydown="handleEnter(event)"></textarea>
                        <button type="submit" id="sendBtn" class="absolute right-2 bottom-2 w-10 h-10 bg-[#EC1760] hover:bg-[#d61355] text-white rounded-full flex items-center justify-center transition shadow-md shadow-[#EC1760]/20 disabled:opacity-50">
                            <span class="material-symbols-outlined text-lg">send</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<script>
    const chatContainer = document.getElementById('chatContainer');
    const chatInput = document.getElementById('chatInput');
    const sendBtn = document.getElementById('sendBtn');
    let lastMessageId = 0;
    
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

    async function loadMessages() {
        try {
            const res = await fetch('actions/fetch_chat.php');
            const data = await res.json();
            
            if (data.status === 'success') {
                if (data.messages.length === 0) {
                    if (lastMessageId === 0) {
                        chatContainer.innerHTML = '<div class="text-center text-slate-400 text-sm py-8"><span class="material-symbols-outlined text-4xl mb-2 opacity-50 block">forum</span>No messages yet. Send a message to start the conversation!</div>';
                    }
                    return;
                }

                if (lastMessageId === 0) chatContainer.innerHTML = '';
                
                let html = '';
                let shouldScroll = false;

                data.messages.forEach(msg => {
                    if (msg.id > lastMessageId) {
                        shouldScroll = true;
                        lastMessageId = msg.id;
                        
                        const isMe = msg.sender_id == <?= (int)$user['id'] ?>;
                        const time = new Date(msg.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                        
                        if (isMe) {
                            html += `
                            <div class="flex flex-col items-end animate-in slide-in-from-right-4 fade-in duration-300">
                                <div class="bg-primary text-white px-5 py-3 rounded-2xl rounded-tr-sm max-w-[85%] sm:max-w-[75%] shadow-sm">
                                    <p class="text-sm break-words whitespace-pre-wrap">${msg.message}</p>
                                </div>
                                <span class="text-[10px] text-slate-400 mt-1">${time}</span>
                            </div>`;
                        } else {
                            html += `
                            <div class="flex flex-col items-start animate-in slide-in-from-left-4 fade-in duration-300">
                                <div class="bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 px-5 py-3 rounded-2xl rounded-tl-sm border border-slate-200 dark:border-slate-700 max-w-[85%] sm:max-w-[75%] shadow-sm">
                                    <p class="text-sm break-words whitespace-pre-wrap">${msg.message}</p>
                                </div>
                                <span class="text-[10px] text-slate-400 mt-1">Betty Threads Support • ${time}</span>
                            </div>`;
                        }
                    }
                });
                
                if (html) {
                    chatContainer.insertAdjacentHTML('beforeend', html);
                }

                if (shouldScroll) {
                    chatContainer.scrollTop = chatContainer.scrollHeight;
                }

                // Messages marked as read, update topbar badge
                const topbarBadge = document.querySelector('.topbar-inbox-count');
                if (topbarBadge) {
                    topbarBadge.textContent = '0';
                    topbarBadge.classList.add('hidden');
                    topbarBadge.style.display = 'none';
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
        if (!msg) return;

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
            alert('Failed to send message. Please check your connection.');
        } finally {
            const pendingBubble = document.getElementById(tempId);
            if (pendingBubble) {
                pendingBubble.remove();
            }
            sendBtn.disabled = chatInput.value.trim() === '';
        }
    }

    // Load initially and poll every 3 seconds
    loadMessages();
    setInterval(loadMessages, 3000);
</script>
<?php render_footer(); ?>

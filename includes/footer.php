</main>

<!-- Site footer with links and info -->
<footer class="site-footer">
    <div class="footer-grid">
        <div>
            <h4>LibraryHub</h4>
            <p class="muted">Smart circulation, digital resources, and library assistance for students and staff.</p>
        </div>

        <div>
            <h4>Quick Links</h4>
            <a href="<?= BASE_URL ?>/about.php">About</a>
            <a href="<?= BASE_URL ?>/policies.php">Policies</a>
            <a href="<?= BASE_URL ?>/contact.php">Contact</a>
            <a href="<?= BASE_URL ?>/feedback.php">Feedback</a>
        </div>

        <div>
            <h4>Services</h4>
            <a href="<?= BASE_URL ?>/student/materials.php">Materials</a>
            
        </div>
    </div>

    <p class="footer-copy">&copy; <?= date('Y') ?> Library Management System</p>
</footer>

<!-- Chatbot toggle button -->
<button id="chatbotToggle" class="chatbot-toggle" aria-label="Open Library Assistant">💬</button>

<!-- Chatbot widget container -->
<div id="chatbotWidget" class="chatbot-widget hidden">
    <div class="chatbot-header">
        <div>
            <strong>Library Assistant</strong>
            <small id="chatbotStatus">
                <?= defined('OPENROUTER_API_KEY') && OPENROUTER_API_KEY !== '' ? 'Online available' : 'Offline only' ?>
            </small>
        </div>
        <button type="button" id="chatbotClose" class="chatbot-close">✕</button>
    </div>

    <div class="chatbot-controls">
        <select id="chatbotMode">
            <option value="offline">Offline FAQ</option>
            <option value="online">Online AI (OpenRouter)</option>
        </select>
        <button type="button" id="chatbotRefresh" class="chatbot-mini-btn">↻</button>
        <button type="button" id="chatbotClearView" class="chatbot-mini-btn">⌫</button>
    </div>

    <div id="chatbotMessages" class="chatbot-messages">
        <div class="bot-msg">
            Hi, I can help with navigation, books, fines, materials, and policies.
        </div>
    </div>

    <div id="chatbotError" class="chatbot-error"></div>

    <form id="chatbotForm" class="chatbot-form">
        <textarea id="chatbotInput" rows="3" placeholder="Ask something like: search dbms, where are my books, show materials, fine rules..." autocomplete="off"></textarea>
        <button type="submit">Send</button>
    </form>
</div>

<!-- Chatbot styles -->
<style>
.chatbot-toggle{
    position:fixed;
    right:20px;
    bottom:20px;
    width:60px;
    height:60px;
    border:none;
    border-radius:50%;
    background:#0f766e;
    color:#fff;
    font-size:24px;
    cursor:pointer;
    box-shadow:0 10px 30px rgba(0,0,0,.22);
    z-index:9999;
}

.chatbot-widget{
    position:fixed;
    right:20px;
    bottom:92px;
    width:420px;
    max-width:calc(100vw - 24px);
    height:620px;
    background:#ffffff;
    border:1px solid #d9e2ec;
    border-radius:20px;
    box-shadow:0 20px 50px rgba(15, 23, 42, 0.20);
    display:flex;
    flex-direction:column;
    overflow:hidden;
    z-index:9999;
}

.chatbot-widget.hidden{
    display:none;
}

.chatbot-header{
    background:#0f766e;
    color:#fff;
    padding:16px 18px;
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
}

.chatbot-header strong{
    display:block;
    font-size:18px;
}

.chatbot-header small{
    display:block;
    margin-top:4px;
    opacity:.9;
    font-size:12px;
}

.chatbot-close{
    background:transparent;
    border:none;
    color:#fff;
    font-size:20px;
    cursor:pointer;
    line-height:1;
}

.chatbot-controls{
    display:flex;
    gap:8px;
    padding:12px;
    background:#f8fafc;
    border-bottom:1px solid #e5e7eb;
}

.chatbot-controls select{
    flex:1;
    min-height:42px;
    border:1px solid #cbd5e1;
    border-radius:10px;
    padding:10px 12px;
    background:#fff;
}

.chatbot-mini-btn{
    min-width:42px;
    height:42px;
    border:none;
    border-radius:10px;
    background:#e2e8f0;
    color:#0f172a;
    cursor:pointer;
    font-weight:700;
}

.chatbot-messages{
    flex:1;
    overflow-y:auto;
    padding:16px;
    background:#f8fafc;
    display:flex;
    flex-direction:column;
    gap:12px;
}

.user-msg,
.bot-msg{
    max-width:88%;
    padding:12px 14px;
    border-radius:16px;
    line-height:1.5;
    font-size:14px;
    white-space:pre-wrap;
    word-break:break-word;
}

.user-msg{
    align-self:flex-end;
    background:#0f766e;
    color:#fff;
    border-bottom-right-radius:6px;
}

.bot-msg{
    align-self:flex-start;
    background:#fff;
    border:1px solid #e5e7eb;
    color:#111827;
    border-bottom-left-radius:6px;
}

.chatbot-meta{
    font-size:11px;
    color:#64748b;
    margin-top:4px;
}

.chatbot-error{
    min-height:20px;
    padding:4px 14px 0;
    color:#b91c1c;
    font-size:12px;
    background:#fff;
}

.chatbot-form{
    display:flex;
    flex-direction:column;
    gap:10px;
    padding:14px;
    border-top:1px solid #e5e7eb;
    background:#fff;
}

.chatbot-form textarea{
    width:100%;
    min-height:92px;
    max-height:160px;
    resize:vertical;
    border:1px solid #cbd5e1;
    border-radius:12px;
    padding:12px 14px;
    font:inherit;
    line-height:1.5;
}

.chatbot-form button{
    align-self:flex-end;
    min-width:110px;
    height:44px;
    border:none;
    border-radius:12px;
    background:#0f766e;
    color:#fff;
    cursor:pointer;
    font-weight:600;
}

.chatbot-empty{
    color:#64748b;
    font-size:13px;
    padding:8px 2px;
}

@media (max-width: 768px){
    .chatbot-widget{
        right:12px;
        left:12px;
        width:auto;
        bottom:84px;
        height:72vh;
    }

    .chatbot-toggle{
        right:12px;
        bottom:12px;
    }

    .chatbot-form textarea{
        min-height:84px;
    }
}
</style>

<!-- Chatbot JavaScript -->
<script>
(function () {
    // Get DOM elements
    const toggle = document.getElementById('chatbotToggle');
    const widget = document.getElementById('chatbotWidget');
    const closeBtn = document.getElementById('chatbotClose');
    const form = document.getElementById('chatbotForm');
    const input = document.getElementById('chatbotInput');
    const messages = document.getElementById('chatbotMessages');
    const errorBox = document.getElementById('chatbotError');
    const modeSelect = document.getElementById('chatbotMode');
    const status = document.getElementById('chatbotStatus');
    const refreshBtn = document.getElementById('chatbotRefresh');
    const clearViewBtn = document.getElementById('chatbotClearView');

    let historyLoaded = false;

    // Function to escape HTML for security
    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Function to add a message to the chat
    function addMessage(type, text, meta = '') {
        const wrap = document.createElement('div');
        wrap.className = type === 'user' ? 'user-msg' : 'bot-msg';
        wrap.innerHTML = escapeHtml(text).replace(/\n/g, '<br>');
        if (meta) {
            const metaDiv = document.createElement('div');
            metaDiv.className = 'chatbot-meta';
            metaDiv.textContent = meta;
            wrap.appendChild(metaDiv);
        }
        messages.appendChild(wrap);
        messages.scrollTop = messages.scrollHeight;
    }

    // Function to set initial bot message
    function setInitialMessage() {
        if (!messages.children.length) {
            const div = document.createElement('div');
            div.className = 'bot-msg';
            div.textContent = 'Hi, I can help with navigation, books, fines, materials, and policies.';
            messages.appendChild(div);
        }
    }

    // Function to load chat history
    async function loadHistory(force = false) {
        if (historyLoaded && !force) return;

        try {
            const res = await fetch('<?= BASE_URL ?>/ajax/chatbot_history.php');
            const data = await res.json();

            messages.innerHTML = '';

            if (data.ok && data.items && data.items.length) {
                data.items.forEach(item => {
                    addMessage('user', item.user_message, item.created_at);
                    addMessage('bot', item.bot_reply, item.mode_used + ' mode');
                });
            } else {
                setInitialMessage();
            }

            historyLoaded = true;
            errorBox.textContent = data.error || '';
        } catch (err) {
            messages.innerHTML = '';
            setInitialMessage();
            errorBox.textContent = 'Could not load chat history.';
        }
    }

    // Event listener for toggle button
    toggle.addEventListener('click', function () {
        widget.classList.toggle('hidden');
        if (!widget.classList.contains('hidden')) {
            loadHistory();
            setTimeout(() => input.focus(), 120);
        }
    });

    // Event listener for close button
    closeBtn.addEventListener('click', function () {
        widget.classList.add('hidden');
    });

    // Event listener for refresh button
    refreshBtn.addEventListener('click', function () {
        loadHistory(true);
    });

    // Event listener for clear view button
    clearViewBtn.addEventListener('click', function () {
        messages.innerHTML = '';
        setInitialMessage();
        errorBox.textContent = '';
    });

    // Event listener for form submit
    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const message = input.value.trim();
        const mode = modeSelect.value;

        if (!message) return;

        addMessage('user', message, 'sending...');
        input.value = '';
        errorBox.textContent = '';

        const formData = new FormData();
        formData.append('message', message);
        formData.append('mode', mode);
        formData.append('csrf_token', '<?= e(csrf_token()) ?>');

        try {
            const res = await fetch('<?= BASE_URL ?>/ajax/chatbot.php', {
                method: 'POST',
                body: formData
            });

            const raw = await res.text();
            let data;

            try {
                data = JSON.parse(raw);
            } catch (parseErr) {
                addMessage('bot', 'The assistant returned an invalid response.');
                errorBox.textContent = 'Invalid JSON response: ' + raw.substring(0, 180);
                return;
            }

            addMessage('bot', data.reply || 'No response received.', data.mode ? (data.mode + ' mode') : '');

            status.textContent = data.mode === 'online' ? 'Online AI reply' : 'Offline FAQ reply';

            if (data.error) {
                errorBox.textContent = data.error;
            }
        } catch (err) {
            addMessage('bot', 'The assistant is currently unavailable.');
            errorBox.textContent = 'Request failed: ' + err.message;
            status.textContent = 'Offline mode';
        }
    });

    // Event listener for Enter key in textarea
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            form.requestSubmit();
        }
    });
})();
</script>

</body>
</html>           
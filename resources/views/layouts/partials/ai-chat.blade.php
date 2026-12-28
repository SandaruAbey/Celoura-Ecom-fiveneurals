{{-- AI sales chat. Only on the page when AI_CHAT_URL is set. --}}

<button class="ai-chat-toggle" id="aiChatToggle" title="Chat with AI Assistant">
    @include('layouts.partials.sf-icon', ['name' => 'cpu'])
    <span class="chat-badge" id="chatBadge">1</span>
</button>

<div class="ai-chat-panel" id="aiChatPanel">
    <div class="ai-chat-header">
        <div class="avatar">@include('layouts.partials.sf-icon', ['name' => 'cpu'])</div>
        <div class="info">
            <h6>Ceylon Harvester AI</h6>
            <small><span class="ai-chat-online"></span> Online — Ask me anything!</small>
        </div>
        <button class="close-chat" id="aiChatClose">&times;</button>
    </div>
    <div class="ai-chat-messages" id="aiChatMessages">
        <div class="chat-msg bot">
            <div class="bubble">
                👋 Hello! I'm your Ceylon Harvester AI assistant. I can help you find the perfect organic products. What are you looking for today?
            </div>
        </div>
    </div>
    <div class="ai-chat-input">
        <input type="text" id="aiChatInput" placeholder="Type your message..." autocomplete="off">
        <button id="aiChatSend">@include('layouts.partials.sf-icon', ['name' => 'send'])</button>
    </div>
</div>

<script>
(function() {
    const AI_API = @json(config('services.ai_chat.url'));
    const chatToggle = document.getElementById('aiChatToggle');
    const chatPanel = document.getElementById('aiChatPanel');
    const chatClose = document.getElementById('aiChatClose');
    const chatMessages = document.getElementById('aiChatMessages');
    const chatInput = document.getElementById('aiChatInput');
    const chatSend = document.getElementById('aiChatSend');
    const chatBadge = document.getElementById('chatBadge');

    // Generate session ID
    let sessionId = localStorage.getItem('ai_chat_session');
    if (!sessionId) {
        sessionId = 'sess_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        localStorage.setItem('ai_chat_session', sessionId);
    }

    let isOpen = false;
    let isWaiting = false;

    // Check AI availability
    fetch(`${AI_API}/health`).then(r => r.json()).then(d => {
        if (d.status === 'ok') chatToggle.style.display = 'flex';
    }).catch(() => { chatToggle.style.display = 'none'; });

    chatToggle.addEventListener('click', () => {
        isOpen = !isOpen;
        chatPanel.classList.toggle('open', isOpen);
        chatBadge.style.display = 'none';
        if (isOpen) chatInput.focus();
    });

    chatClose.addEventListener('click', () => {
        isOpen = false;
        chatPanel.classList.remove('open');
    });

    chatInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !isWaiting) sendMessage();
    });

    chatSend.addEventListener('click', () => {
        if (!isWaiting) sendMessage();
    });

    function sendMessage() {
        const msg = chatInput.value.trim();
        if (!msg) return;

        appendMessage('user', msg);
        chatInput.value = '';
        isWaiting = true;
        chatSend.disabled = true;

        // Show typing indicator
        const typingEl = document.createElement('div');
        typingEl.className = 'typing-indicator';
        typingEl.id = 'typing';
        typingEl.innerHTML = '<span></span><span></span><span></span>';
        chatMessages.appendChild(typingEl);
        chatMessages.scrollTop = chatMessages.scrollHeight;

        fetch(`${AI_API}/api/chat/message`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: msg, session_id: sessionId })
        })
        .then(r => r.json())
        .then(data => {
            const typing = document.getElementById('typing');
            if (typing) typing.remove();

            appendMessage('bot', data.reply, data.products || []);
            isWaiting = false;
            chatSend.disabled = false;
        })
        .catch(err => {
            const typing = document.getElementById('typing');
            if (typing) typing.remove();

            appendMessage('bot', 'Sorry, I\'m having trouble connecting right now. Please try again in a moment.');
            isWaiting = false;
            chatSend.disabled = false;
        });
    }

    function appendMessage(role, text, products) {
        const msgDiv = document.createElement('div');
        msgDiv.className = `chat-msg ${role}`;

        let html = `<div class="bubble">${escapeHtml(text)}</div>`;

        if (products && products.length > 0) {
            html += '<div class="chat-products">';
            products.forEach(p => {
                const imgSrc = p.image ? `/storage/${p.image}` : '/assets/img/placeholder.png';
                const priceHtml = p.discount_price
                    ? `<span class="price">${parseFloat(p.discount_price).toFixed(2)}</span><span class="old-price">${parseFloat(p.price).toFixed(2)}</span>`
                    : `<span class="price">${parseFloat(p.price).toFixed(2)}</span>`;
                html += `
                    <a href="/product/${p.id}" class="chat-product-card" target="_blank">
                        <img src="${imgSrc}" alt="${escapeHtml(p.name)}" onerror="this.src='/assets/img/placeholder.png'">
                        <div class="card-body">
                            <h6 title="${escapeHtml(p.name)}">${escapeHtml(p.name)}</h6>
                            <div>${priceHtml}</div>
                        </div>
                    </a>
                `;
            });
            html += '</div>';
        }

        msgDiv.innerHTML = html;
        chatMessages.appendChild(msgDiv);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
})();
</script>

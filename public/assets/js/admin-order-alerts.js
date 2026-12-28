(() => {
    const bell = document.querySelector('[data-notification-feed]');
    if (!bell) return;

    const menu = bell.querySelector('.dropdown-menu');
    const sidebarCount = document.querySelector('[data-unread-count]');
    const seen = new Set([...menu.querySelectorAll('[data-notification]')].map(item => item.dataset.notification));
    let fetching = false;

    function announce(title) {
        let container = document.querySelector('#toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            container.className = 'adm-toasts dashboard-toasts';
            document.body.append(container);
        }
        const toast = document.querySelector('#new-order-toast').content.firstElementChild.cloneNode(true);
        toast.querySelector('.adm-toast-text').textContent = title;
        container.append(toast);
        toast.addEventListener('hidden.bs.toast', () => toast.remove(), { once: true });
        bootstrap.Toast.getOrCreateInstance(toast).show();
    }

    async function refresh() {
        if (fetching || document.hidden) return;
        fetching = true;
        try {
            const response = await fetch(bell.dataset.notificationFeed, { headers: { Accept: 'application/json' } });
            if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;
            const { count, html } = await response.json();
            const incoming = document.createElement('template');
            incoming.innerHTML = html;
            for (const item of incoming.content.querySelectorAll('[data-notification]')) {
                const order = item.querySelector('a.adm-notif-item-title');
                if (order && !seen.has(item.dataset.notification) && Number(item.dataset.created) >= Number(bell.dataset.openedAt)) {
                    announce(order.textContent);
                }
                seen.add(item.dataset.notification);
            }
            bell.querySelector('.adm-nav-badge-dot').hidden = count === 0;
            if (sidebarCount) {
                sidebarCount.textContent = count;
                sidebarCount.hidden = count === 0;
            }
            if (!menu.contains(document.activeElement)) menu.replaceChildren(incoming.content);
        } catch {
            // Keep the current inbox visible until the next successful refresh.
        } finally {
            fetching = false;
        }
    }

    setInterval(refresh, 15000);
    document.addEventListener('visibilitychange', refresh);
    bell.addEventListener('show.bs.dropdown', refresh);
})();

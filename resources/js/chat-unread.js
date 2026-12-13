export function initializeUnreadCounts(endpoint) {
    const badges = document.querySelectorAll('[data-chat-unread-total]');
    if (!badges.length) return () => {};
    const sidebar = document.querySelector('[data-unread-sidebar]');
    const url = new URL(endpoint);
    let timer;
    let activeRequest;

    if (sidebar) {
        url.searchParams.set('sidebar', '1');
        url.searchParams.set('inbox', sidebar.dataset.inbox);
        if (sidebar.dataset.selected) url.searchParams.set('selected', sidebar.dataset.selected);
    }

    function updateThreads(html) {
        const template = document.createElement('template');
        template.innerHTML = html.trim();
        if (sidebar.innerHTML.trim() === template.innerHTML) return;

        const focused = document.activeElement?.closest('[data-thread-link]');
        const id = sidebar.contains(focused) ? Number(focused.dataset.threadLink) : null;
        sidebar.replaceChildren(template.content);
        if (id) sidebar.querySelector(`[data-thread-link="${id}"]`)?.focus({ preventScroll: true });
    }

    async function loadCounts() {
        activeRequest?.abort();
        const request = new AbortController();
        activeRequest = request;

        try {
            const response = await fetch(url, { signal: request.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) return;

            const payload = await response.json();
            if (request.signal.aborted) return;

            for (const badge of badges) {
                const count = Number(payload[badge.dataset.chatUnreadTotal]);
                const value = badge.querySelector('[data-unread-value]');
                const description = badge.querySelector('[data-unread-description]');
                const displayCount = count > 99 ? '99+' : String(count);
                if (value.textContent !== displayCount) value.textContent = displayCount;
                const label = `${count} unread ${count === 1 ? 'message' : 'messages'}`;
                if (description.textContent !== label) description.textContent = label;
                badge.hidden = count === 0;
            }
            if (sidebar && typeof payload.threads === 'string') updateThreads(payload.threads);
        } catch {
        }
    }

    function refresh() {
        clearTimeout(timer);
        activeRequest?.abort();
        if (!document.hidden) timer = setTimeout(loadCounts, 50);
    }

    setInterval(refresh, 15000);
    document.addEventListener('visibilitychange', refresh);
    window.addEventListener('pageshow', refresh);

    return refresh;
}

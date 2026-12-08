(() => {
    const root = document.getElementById('learner-notifications');
    const bell = root.querySelector('[data-bs-toggle]');
    const badge = bell.querySelector('.badge');
    const list = root.querySelector('[data-notice-list]');
    let page = 1;
    let latestRequest = 0;

    async function refresh(showList) {
        const request = ++latestRequest;
        const url = new URL(root.dataset.url);
        url.searchParams.set(showList ? 'page' : 'count_only', showList ? page : '1');
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (request !== latestRequest) return;
            badge.hidden = data.unread === 0;
            badge.textContent = data.unread;
            bell.setAttribute('aria-label', data.unread ? `Notifications, ${data.unread} unread` : 'Notifications');
            if (showList && list.innerHTML !== data.html) list.innerHTML = data.html;
        } catch {
            if (showList && request === latestRequest) list.textContent = 'Could not load notifications. Reopen the bell to retry.';
        }
    }

    root.addEventListener('show.bs.dropdown', () => {
        page = 1;
        refresh(true);
    });
    list.addEventListener('click', async event => {
        const button = event.target.closest('button');
        if (!button) return;
        if (button.dataset.page) page = Number(button.dataset.page);
        if (button.dataset.read) {
            try {
                const response = await fetch(button.dataset.read, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
                });
                if (!response.ok) throw new Error();
            } catch {
                button.textContent = 'Could not mark as read. Retry';
                return;
            }
        }
        refresh(true);
    });
    const update = () => {
        if (!document.hidden) refresh(bell.getAttribute('aria-expanded') === 'true');
    };
    document.addEventListener('visibilitychange', update);
    setInterval(update, 30000);
    update();
})();

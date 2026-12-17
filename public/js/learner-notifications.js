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
            root.querySelector('.notice-bulk').disabled = data.unread === 0;
            badge.hidden = data.unread === 0;
            badge.textContent = data.unread > 99 ? '99+' : data.unread;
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
    list.addEventListener('click', event => {
        const button = event.target.closest('button[data-page]');
        if (!button) return;
        page = Number(button.dataset.page);
        refresh(true);
    });
    const update = () => {
        if (!document.hidden) refresh(bell.getAttribute('aria-expanded') === 'true');
    };
    document.addEventListener('visibilitychange', update);
    setInterval(update, 30000);
    update();
})();

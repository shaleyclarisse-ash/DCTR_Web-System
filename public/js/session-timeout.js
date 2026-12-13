(() => {
    const { url, login, token, seconds } = document.currentScript.dataset;
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': token,
    };
    let lastSent = Date.now();
    let deadline = lastSent + Number(seconds) * 1000;
    let lastInput = 0;
    let timer;
    let checking = false;

    function schedule() {
        clearTimeout(timer);
        // Batch real input, and leave idle tabs quiet until the deadline.
        const next = lastInput ? Math.min(lastSent + 30000, deadline - 1000) : deadline;
        timer = setTimeout(sync, Math.max(0, next - Date.now()));
    }

    async function sync() {
        if (checking) return;
        checking = true;
        const now = Date.now();
        const input = lastInput;
        lastInput = 0;
        lastSent = now;
        try {
            // Check the shared session before leaving. Another tab may still be active.
            const response = await fetch(url, {
                method: input ? 'POST' : 'GET',
                body: input ? new URLSearchParams({ idle_seconds: Math.floor((now - input) / 1000) }) : null,
                cache: 'no-store',
                signal: AbortSignal.timeout(10000),
                headers,
            });
            if ([401, 403, 419].includes(response.status)) return location.replace(login);
            if (!response.ok) throw new Error();
            const { remaining } = await response.json();
            deadline = Date.now() + remaining * 1000;
            schedule();
        } catch {
            if (Date.now() >= deadline) return location.replace(login);
            lastInput = lastInput || input;
            clearTimeout(timer);
            timer = setTimeout(sync, Math.min(10000, deadline - Date.now()));
        } finally {
            checking = false;
        }
    }

    function recordInput(event) {
        if (!event.isTrusted || document.hidden) return;
        if (Date.now() >= deadline) return sync();
        const pending = lastInput !== 0;
        lastInput = Date.now();
        if (!pending) schedule();
    }

    for (const event of ['keydown', 'input', 'pointerdown', 'pointermove', 'wheel', 'touchstart']) {
        document.addEventListener(event, recordInput, { passive: true, capture: true });
    }
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden || lastInput) sync();
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) sync();
    });
    schedule();
})();

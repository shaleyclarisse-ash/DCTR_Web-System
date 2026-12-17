@if ($handoff)
    <section id="temporary-handoff" class="panel panel-pad mb-3 border-primary no-print" aria-labelledby="handoff-title">
        <h2 id="handoff-title"><i class="bi bi-key me-1" aria-hidden="true"></i> Temporary password</h2>
        <p class="mb-2">Share privately with <strong>{{ $handoff['email'] }}</strong> after verifying their identity.</p>
        <div class="handoff-controls">
            <input class="form-control font-monospace" aria-label="Temporary password" type="password"
                   readonly autocomplete="off" value="{{ $handoff['password'] }}">
            <button type="button" class="btn btn-outline-primary" data-show>Show</button>
            <button type="button" class="btn btn-accent" data-copy aria-label="Copy password">Copy</button>
            <button type="button" class="btn btn-outline-secondary" data-dismiss>Done</button>
            <span class="small" role="status"></span>
        </div>
        <p class="small text-secondary mt-2 mb-0">
            Expires {{ \Illuminate\Support\Carbon::createFromTimestamp($handoff['expires'], 'Asia/Manila')->format('M j, Y · g:i A') }} PHT or at first sign-in.
            The user will choose a personal password. This panel closes after 2 minutes.
        </p>
    </section>
    <script>
    (() => {
        const panel = document.getElementById('temporary-handoff');
        const field = panel.querySelector('input');
        const show = panel.querySelector('[data-show]');
        const status = panel.querySelector('[role="status"]');
        const dismiss = () => { field.value = ''; field.removeAttribute('value'); panel.remove(); };
        panel.querySelector('[data-dismiss]').onclick = dismiss;
        window.addEventListener('pagehide', dismiss, {once: true});
        setTimeout(dismiss, 120000);
        show.onclick = () => {
            field.type = field.type === 'password' ? 'text' : 'password';
            show.textContent = field.type === 'password' ? 'Show' : 'Hide';
        };
        panel.querySelector('[data-copy]').onclick = async () => {
            try {
                await navigator.clipboard.writeText(field.value);
                status.textContent = 'Copied';
            } catch {
                field.type = 'text';
                show.textContent = 'Hide';
                field.select();
                status.textContent = 'Copy the selected password manually.';
            }
        };
    })();
    </script>
@endif

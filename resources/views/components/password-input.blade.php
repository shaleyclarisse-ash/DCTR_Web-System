@props(['id', 'description' => 'password'])
<div class="password-control">
    <input id="{{ $id }}" type="password" {{ $attributes }}>
    <button type="button" class="password-toggle" aria-controls="{{ $id }}" aria-label="Show {{ $description }}"
            data-description="{{ $description }}" hidden>
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
            <circle cx="12" cy="12" r="3"/>
            <path d="m3 3 18 18" visibility="hidden"/>
        </svg>
        <span>Show</span>
    </button>
</div>

@pushOnce('scripts', 'password-visibility')
<script>
document.querySelectorAll('.password-toggle').forEach(button => {
    const field = document.getElementById(button.getAttribute('aria-controls'));
    const setVisible = visible => {
        const label = visible ? 'Hide' : 'Show';
        field.type = visible ? 'text' : 'password';
        button.querySelector('span').textContent = label;
        button.setAttribute('aria-label', label + ' ' + button.dataset.description);
        button.querySelector('path:last-child').setAttribute('visibility', visible ? 'visible' : 'hidden');
    };
    button.hidden = false;
    button.addEventListener('click', () => setVisible(field.type === 'password'));
    field.form?.addEventListener('reset', () => setVisible(false));
    field.form?.addEventListener('submit', () => setVisible(false));
    window.addEventListener('pagehide', () => setVisible(false));
});
</script>
@endPushOnce

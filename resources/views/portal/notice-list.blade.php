@forelse ($notices as $notice)
    <article class="border-top py-2 text-break">
        <h3 class="h6 mb-1">{{ $notice->subject }}</h3>
        <small class="text-secondary">{{ $notice->sender_name ?? 'Former staff member' }} · {{ $notice->created_at }}</small>
        <p class="my-1" style="white-space: pre-wrap">{{ $notice->message }}</p>
        @if (is_null($notice->read_at))
            <button type="button" class="btn btn-sm btn-link p-0" data-read="{{ route('notices.read', $notice->id) }}">Mark as read</button>
        @endif
    </article>
@empty
    <p class="mb-0">You have no notifications yet.</p>
@endforelse
<div class="d-flex gap-2">
    @if ($notices->currentPage() > 1)
        <button type="button" class="btn btn-sm btn-outline-secondary" data-page="{{ $notices->currentPage() - 1 }}">Newer</button>
    @endif
    @if ($notices->hasMorePages())
        <button type="button" class="btn btn-sm btn-outline-secondary" data-page="{{ $notices->currentPage() + 1 }}">Older</button>
    @endif
</div>

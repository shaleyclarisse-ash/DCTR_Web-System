@forelse ($notices as $notice)
    @php $sent = \Illuminate\Support\Carbon::parse($notice->created_at); @endphp
    <article @class(['notice-item text-break', 'notice-unread' => is_null($notice->read_at)])>
        @if (is_null($notice->read_at))<span class="notice-dot" aria-label="Unread"></span>@endif
        <div class="d-flex align-items-baseline justify-content-between gap-2">
            <h3 class="h6 m-0">{{ $notice->subject }}</h3>
            <time datetime="{{ $sent->toIso8601String() }}" title="{{ $sent }}" class="small text-secondary flex-shrink-0">{{ $sent->shortAbsoluteDiffForHumans() }}</time>
        </div>
        <p class="notice-body">{{ $notice->message }}</p>
        <small class="d-block text-secondary">From {{ $notice->sender_name ?? 'Former staff member' }}</small>
    </article>
@empty
    <p class="p-3 mb-0">You have no notifications yet.</p>
@endforelse
<div class="d-flex gap-2">
    @if ($notices->currentPage() > 1)
        <button type="button" class="btn btn-sm btn-outline-secondary" data-page="{{ $notices->currentPage() - 1 }}">Newer</button>
    @endif
    @if ($notices->hasMorePages())
        <button type="button" class="btn btn-sm btn-outline-secondary" data-page="{{ $notices->currentPage() + 1 }}">Older</button>
    @endif
</div>

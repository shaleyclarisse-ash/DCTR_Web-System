@if ($announcements->isNotEmpty())
<div class="panel panel-pad mb-3">
    <h2>Announcements</h2>
    @foreach ($announcements as $a)
        <div class="note @unless($loop->last) mb-2 @endunless">
            <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-1 mb-1">
                <strong>{{ $a->title }}</strong>
                <span class="text-secondary small">{{ $a->created_at->diffForHumans() }}</span>
            </div>
            {{ $a->body }}
        </div>
    @endforeach
</div>
@endif

<nav class="queue-filters d-flex gap-2 flex-wrap mb-3" aria-label="Queue status">
@foreach ($options as $key=>$label)<a class="btn btn-{{ $key === $status ? 'ink' : 'outline-primary' }}" href="{{ request()->url() }}?status={{ $key }}" @if ($key === $status) aria-current="page" @endif>{{ $label }}</a>@endforeach
</nav>
@include('registrar.errors')

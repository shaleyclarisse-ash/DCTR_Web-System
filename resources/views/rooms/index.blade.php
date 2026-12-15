@extends('layouts.app')
@section('title', 'Classrooms')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/classrooms.css') }}">
@endpush

@section('content')
<div class="page-head classroom-heading">
    <div>
        <h1>Classrooms</h1>
        <p class="sub mb-0">Room capacity and availability for Senior High School and Driving School.</p>
    </div>
    <div class="classroom-actions">
        @if(auth()->user()->permits('teachers.index'))
        <a href="{{ route('teachers.index') }}" class="btn teacher-link">
            <i class="bi bi-people" aria-hidden="true"></i> Teacher accounts
        </a>
        @endif
        <a href="{{ route('rooms.create') }}" class="btn btn-accent">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Add classroom
        </a>
    </div>
</div>

@if ($sections->total() || $schedules->total())
    @include('rooms.reviews')
@endif

<section class="panel classroom-directory" aria-label="Classroom directory">
    <div class="classroom-toolbar">
        <nav aria-label="Filter classrooms by availability" class="classroom-filters">
            @foreach (['' => 'All', 'available' => 'Available', 'unavailable' => 'Unavailable'] as $value => $label)
                <a href="{{ route('rooms.index', ['q' => $term !== '' ? $term : null, 'status' => $value ?: null]) }}"
                   @if ($status === $value) aria-current="page" @endif>
                    {{ $label }} <span>{{ $value ? $counts->get($value, 0) : $counts->sum() }}</span>
                </a>
            @endforeach
        </nav>
        <form role="search" method="GET" action="{{ route('rooms.index') }}" class="classroom-search">
            @if ($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <label for="room-search" class="visually-hidden">Search by room name or code</label>
            <input id="room-search" class="form-control" type="search" name="q" value="{{ $term }}" placeholder="Search room name or code">
            <button class="btn" aria-label="Search classrooms" title="Search classrooms"><i class="bi bi-search" aria-hidden="true"></i></button>
        </form>
    </div>
    @if ($term !== '')
        <div class="classroom-results small">
            <span role="status">{{ $rooms->total() }} {{ Str::plural('result', $rooms->total()) }} for “{{ $term }}”</span>
            <a href="{{ route('rooms.index', ['status' => $status ?: null]) }}">Clear search</a>
        </div>
    @endif

    @if ($rooms->isNotEmpty())
        <table class="table table-hover classroom-table" aria-label="Classrooms">
            <thead>
                <tr>
                    <th scope="col">Classroom</th>
                    <th scope="col">Room code</th>
                    <th scope="col">Capacity</th>
                    <th scope="col">Availability</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rooms as $room)
                    <tr>
                        <th scope="row">
                            <div class="classroom-name">
                                <i class="bi bi-door-open" aria-hidden="true"></i>
                                {{ $room->name }}
                            </div>
                        </th>
                        <td class="classroom-code"><span class="visually-hidden">Room code </span>{{ $room->code }}</td>
                        <td class="classroom-capacity">
                            @if ($room->capacity === null)
                                <span class="text-secondary">Capacity not set</span>
                            @else
                                <i class="bi bi-people" aria-hidden="true"></i>
                                {{ number_format($room->capacity) }} {{ Str::plural('seat', $room->capacity) }}
                            @endif
                        </td>
                        <td class="classroom-availability">
                            <span @class(['room-status', 'is-available' => $room->status === 'available'])>{{ ucfirst($room->status) }}</span>
                        </td>
                        <td>
                            <div class="classroom-actions">
                                <a class="btn btn-sm room-edit" href="{{ route('rooms.edit', $room) }}" aria-label="Edit {{ $room->code }}">
                                    <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                                </a>
                                <form method="POST" action="{{ route('rooms.destroy', $room) }}"
                                      onsubmit="return confirm('Delete this classroom? This cannot be undone.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm room-delete" aria-label="Delete {{ $room->code }}" title="Delete classroom">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($rooms->hasPages())
            <div class="classroom-pagination">{{ $rooms->onEachSide(1)->links() }}</div>
        @endif
    @else
        <div class="empty">
            <i class="bi bi-door-open fs-3" aria-hidden="true"></i>
            @if ($term !== '' || $status || $rooms->currentPage() > 1)
                <h2>No matching classrooms</h2>
                <a href="{{ route('rooms.index') }}">Show all classrooms</a>
            @else
                <h2>No classrooms yet</h2>
                <a href="{{ route('rooms.create') }}">Add your first classroom</a>
            @endif
        </div>
    @endif
</section>
@endsection

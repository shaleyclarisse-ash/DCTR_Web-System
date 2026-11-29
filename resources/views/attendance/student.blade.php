@extends('layouts.app')
@section('title', 'My Attendance')
@section('content')
<div class="page-head"><h1>My Attendance</h1></div>
<div class="panel table-responsive mobile-card-table">
    <table class="table">
        <thead><tr><th scope="col">Date</th><th scope="col">Subject</th><th scope="col">Time</th><th scope="col">Status</th></tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td data-label="Date">{{ $row->date->format('M d, Y') }}</td>
                    <td data-label="Subject">{{ $row->schedule->subject->name }}</td>
                    <td data-label="Time">{{ $row->schedule->time_range }}</td>
                    <td data-label="Status">{{ ucfirst($row->status) }}</td>
                </tr>
            @empty
                <tr><td class="empty" colspan="4">No attendance records yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection

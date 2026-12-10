@extends('layouts.app')
@section('title','Audit log')
@section('content')
<h1>Audit log</h1>
<form method="get">@foreach(['user_id'=>'User ID','module'=>'Module','action'=>'Action','from'=>'From','to'=>'To'] as $field=>$label)
<label>{{ $label }} <input name="{{ $field }}" value="{{ request($field) }}" type="{{ in_array($field,['from','to'])?'date':($field==='user_id'?'number':'text') }}"></label>@endforeach
<button class="btn btn-primary">Filter</button>
@if(auth()->user()->permits('audit.export'))<a href="{{ route('audit.export',request()->only('user_id','module','action','from','to')) }}">Export filtered CSV</a>@endif</form>
<table class="table"><thead><tr><th>Timestamp (UTC)</th><th>User ID</th><th>Module</th><th>Action</th><th>Record</th><th>Changes</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td>{{ $row->created_at }}</td><td>{{ $row->user_id ?? 'System' }}</td><td>{{ $row->module }}</td><td>{{ $row->action }}</td><td>{{ $row->record_type }} {{ $row->record_id }}</td><td>{{ $row->changes }}</td></tr>@empty<tr><td colspan="6">No matching events.</td></tr>@endforelse
</tbody></table>{{ $rows->links() }}
@endsection

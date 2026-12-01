@extends('layouts.app')
@section('title', 'Schedule changes')
@section('content')
<div class="page-head"><h1>Schedule changes</h1></div>
@forelse ($notices as $notice)
    <article class="panel panel-pad mb-2"><p>{{ $notice->message }}</p><small>Recorded {{ $notice->created_at }} UTC</small></article>
@empty <p>No schedule changes for your account.</p> @endforelse
{{ $notices->links() }}
@endsection

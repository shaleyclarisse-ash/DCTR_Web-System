@extends('layouts.print')
@section('content')
    <header>
        <h1>{{ $title }}</h1>
        <p>DCTR College &amp; Driving School, Inc. &middot; {{ now('Asia/Manila')->format('M d, Y h:i A') }}</p>
        @foreach ($filters as $filter)
            <p><strong>{{ $filter['label'] }}</strong> &nbsp;{{ isset($filter['options']) ? ($filter['options'][$filter['value']] ?? 'All') : $filter['value'] }}</p>
        @endforeach
    </header>
    @include('reports.table')
@endsection

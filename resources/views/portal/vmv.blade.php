@extends('layouts.app')
@section('title', 'About DCTR')
@section('content')
    <div class="page-head">
        <h1>About DCTR</h1>
        <a class="btn btn-ink" href="{{ asset('documents/dctr-background-vmv.pdf') }}" download>Download PDF</a>
    </div>
    <iframe class="panel w-100" style="height: 78vh" src="{{ asset('documents/dctr-background-vmv.pdf') }}#view=FitH" title="DCTR Background, Mission, Vision, and Core Values"></iframe>
@endsection

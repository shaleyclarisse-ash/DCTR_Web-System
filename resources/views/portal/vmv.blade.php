@extends('layouts.app')
@section('title', 'About DCTR')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/school.css') }}">
@endpush
@section('content')
    <div class="page-head">
        <h1>About DCTR</h1>
        <a class="btn btn-ink" href="{{ asset('documents/dctr-background-vmv.pdf') }}" download>Download school background</a>
    </div>
    <div class="school-site school-profile">
        @include('partials.school-profile')
    </div>
@endsection

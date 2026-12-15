@extends('layouts.app')
@section('title', 'Access management')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/access.css') }}">
@endpush
@section('content')
@php($roleNames = \App\Models\User::ROLES)
<div class="access">
    <header class="page-head">
        <h1>Access management</h1>
        @if(auth()->user()->permits('users.create'))
            <a class="btn btn-accent" href="{{ route('users.create') }}">
                <i class="bi bi-person-plus me-1" aria-hidden="true"></i> Add user
            </a>
        @endif
    </header>
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="panel">
        <nav class="access-tabs" aria-label="Access management">
            <a href="{{ route('access.index') }}" @isset($users) aria-current="page" @endisset>
                <i class="bi bi-people" aria-hidden="true"></i> User roles
            </a>
            <a href="{{ route('access.index', ['role_id' => ($role ?? $roles->first())->id]) }}" @isset($role) aria-current="page" @endisset>
                <i class="bi bi-shield-check" aria-hidden="true"></i> Role permissions
            </a>
        </nav>
        @isset($users)
            @include('access.user-roles')
        @else
            @include('access.role-permissions')
        @endisset
    </div>
</div>
@endsection

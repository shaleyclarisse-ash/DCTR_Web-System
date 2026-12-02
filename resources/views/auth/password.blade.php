@extends('layouts.app')
@section('title', 'Change password')
@section('content')
<div class="page-head"><h1>Change password</h1></div>
<form method="POST" action="{{ route('password.update') }}" class="panel panel-pad" style="max-width:460px">
    @csrf
    @foreach ([['current_password', 'Current password'], ['password', 'New password (min. 8 characters)'], ['password_confirmation', 'Confirm new password']] as [$name, $label])
        <div class="mb-3">
            <label class="form-label" for="{{ $name }}">{{ $label }}</label>
            <input id="{{ $name }}" type="password" name="{{ $name }}" class="form-control @error($name) is-invalid @enderror" required>
            @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @endforeach
    <button class="btn btn-accent">Update password</button>
</form>
@if(config('services.google.client_id') && config('services.google.client_secret'))
    <section class="panel panel-pad mt-3" style="max-width:460px">
        <h2 class="h5">Google sign-in</h2>
        @if(auth()->user()->google_id)
            <p>Your Google account is linked.</p>
        @else
            <form method="POST" action="{{ route('google.link') }}">
                @csrf
                <label class="form-label" for="google-password">Confirm your DCTR password</label>
                <input class="form-control mb-2" type="password" name="current_password" id="google-password" autocomplete="current-password" required>
                <button class="btn btn-outline-secondary">Link Google account</button>
            </form>
        @endif
        @error('google')<div class="text-danger mt-2" role="alert">{{ $message }}</div>@enderror
    </section>
@endif
@endsection

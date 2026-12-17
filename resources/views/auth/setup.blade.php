<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set your password | DCTR</title>
    <link rel="stylesheet" href="{{ asset('css/school.css') }}">
    <link rel="stylesheet" href="{{ asset('css/password.css') }}">
</head>
<body class="school-site school-home school-login">
<main class="login-layout">
    <section class="login-intro">
        <div class="school-brand">
            <img src="{{ asset('images/dctr-logo.jpg') }}" width="56" height="56" alt="">
            <span><strong>DCTR</strong><small>College &amp; Driving School</small></span>
        </div>
        <h1>Welcome to DCTR</h1>
        <div class="login-location">Digos City, Davao del Sur</div>
    </section>
    <section class="login-panel">
        <form method="POST" action="{{ route('password.finish') }}">
            @csrf
            <div class="login-form-heading">
                <h2>Set your password</h2>
                <p>{{ $email }}</p>
                <p>Your temporary password has been used. Choose a personal password of at least 8 characters within 15 minutes.</p>
            </div>
            @foreach (['password' => 'New password', 'password_confirmation' => 'Confirm password'] as $name => $label)
                <div class="login-field">
                    <label class="field-label" for="{{ $name }}">{{ $label }}</label>
                    <x-password-input :id="$name" :name="$name" :description="$name === 'password' ? 'new password' : 'password confirmation'"
                        required minlength="8" maxlength="72" autocomplete="new-password" />
                </div>
            @endforeach
            @if ($errors->any())<div class="login-error" role="alert">{{ $errors->first() }}</div>@endif
            <button class="school-button login-submit">Save and sign in</button>
        </form>
    </section>
</main>
@stack('scripts')
</body>
</html>

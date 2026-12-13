<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log In | DCTR</title>
    <link rel="icon" href="{{ asset('images/dctr-logo.jpg') }}">
    <link rel="stylesheet" href="{{ asset('css/school.css') }}">
</head>
<body class="school-site school-home school-login">
<main class="login-layout">
    <section class="login-intro" aria-labelledby="portal-title">
        <div class="school-brand">
            <img src="{{ asset('images/dctr-logo.jpg') }}" alt="" width="56" height="56">
            <span><strong>DCTR</strong><small>College &amp; Driving School</small></span>
        </div>
        <div class="hero-copy">
            <h1 id="portal-title">School &amp; Driving<br><em>Training Portal</em></h1>
            <p>Access your DCTR account for Senior High School or Driving School.</p>
        </div>
        <div class="login-location">Digos City, Davao del Sur</div>
    </section>
    <section class="login-panel" aria-labelledby="login-title">
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="login-form-heading">
                <h2 id="login-title">Welcome Back</h2>
                @if(request()->boolean('expired'))
                    <p role="status">Your session expired. Please sign in again.</p>
                @elseif(app()->environment(['localdemo', 'previewdemo']))
                    <p role="status">Demo only. Use a sample account and enter fictional data only.</p>
                @else
                    <p>Sign in with your DCTR account to access your portal.</p>
                @endif
            </div>
            <div class="login-field">
                <label class="field-label" for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror autocomplete="username" required>
                @error('email')<div class="login-error" id="email-error">{{ $message }}</div>@enderror
            </div>
            <div class="login-field">
                <label class="field-label" for="password">Password</label>
                <div class="login-password-field">
                    <input id="password" type="password" name="password" autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror required>
                    <button id="password-toggle" type="button" aria-controls="password" aria-label="Show password" hidden>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                            <path id="eye-slash" d="m3 3 18 18" visibility="hidden"/>
                        </svg>
                    </button>
                </div>
                @error('password')<div id="password-error" class="login-error">{{ $message }}</div>@enderror
                <button type="button" id="recovery-open" class="recovery-link" aria-haspopup="dialog" aria-controls="recovery-dialog">Forgot password?</button>
            </div>
            <p class="login-timeout">You’ll be signed out after {{ config('session.lifetime') }} minutes of inactivity.</p>
            <button type="submit" class="school-button login-submit">Log In <span aria-hidden="true">&rarr;</span></button>
            @if(config('services.google.client_id') && config('services.google.client_secret'))
                <a class="google-login" href="{{ route('google.login') }}">Continue with Google</a>
            @endif
            @error('google')<div class="login-error" role="alert">{{ $message }}</div>@enderror
        </form>
    </section>
</main>
<dialog id="recovery-dialog" aria-labelledby="recovery-title">
    <h2 id="recovery-title" >Reset Your Password</h2>
    <p>Visit the DCTR school office and ask for the portal administrator. Give the email registered to your account so they can verify your identity and reset your password.</p>
    <p>After signing in, choose <strong>Change password</strong> from your account menu.</p>
    <form method="dialog"><button class="school-button" autofocus>Close</button></form>
</dialog>
<script>
    const recoveryDialog = document.getElementById('recovery-dialog');
    document.getElementById('recovery-open').addEventListener('click', () => recoveryDialog.showModal());
    const passwordField = document.getElementById('password');
    const passwordToggle = document.getElementById('password-toggle');
    passwordToggle.hidden = false;
    passwordToggle.addEventListener('click', () => {
        const show = passwordField.type === 'password';
        passwordField.type = show ? 'text' : 'password';
        passwordToggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        document.getElementById('eye-slash').setAttribute('visibility', show ? 'visible' : 'hidden');
    });
</script>
</body>
</html>

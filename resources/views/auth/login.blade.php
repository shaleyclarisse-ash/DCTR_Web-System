<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log In | DCTR</title>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body class="login-page">
<main class="login-wrap">
    <section class="login-side">
        <div class="login-brand">
            <img class="login-logo" src="{{ asset('images/dctr-logo.jpg') }}" alt="Dela Calzada Tachado Rioja College and Driving School seal">
            <div class="login-brand-name">DCTR <span>College &amp; Driving School</span></div>
        </div>
        <div class="login-brand-copy">
            <h1>School and Driving Training Portal</h1>
            <p>Access your DCTR account for Senior High School or Driving School.</p>
        </div>
        <div class="login-departments" aria-label="DCTR departments">
            <span><i class="bi bi-mortarboard" aria-hidden="true"></i> Senior High School</span>
            <span><i class="bi bi-sign-turn-right" aria-hidden="true"></i> Driving School</span>
        </div>
    </section>
    <section class="login-form">
        <form class="box" method="POST" action="{{ route('login') }}">
            @csrf
            <div class="login-form-heading">
                <div class="login-form-icon" aria-hidden="true"><i class="bi bi-person-lock"></i></div>
                <h2 class="h3 fw-bold mb-2">Welcome Back</h2>
                <p class="text-secondary">Students and trainees can sign in here with their DCTR account.</p>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" autocomplete="username" required autofocus>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <div class="login-password-field">
                    <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror required>
                    <button id="password-toggle" type="button" aria-controls="password" aria-label="Show password" hidden>
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
                @error('password')<div id="password-error" class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <button type="button" id="recovery-open" class="btn btn-link p-0 mt-2" aria-haspopup="dialog" aria-controls="recovery-dialog">Forgot password?</button>
            </div>
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                <label class="form-check-label" for="remember">Keep me logged in</label>
            </div>
            <button class="btn btn-accent w-100 py-2 login-submit">Log In <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></button>
            @if(config('services.google.client_id') && config('services.google.client_secret'))
                <a class="btn btn-outline-secondary w-100 mt-2" href="{{ route('google.login') }}">Continue with Google</a>
            @endif
            @error('google')<div class="text-danger mt-2" role="alert">{{ $message }}</div>@enderror
        </form>
    </section>
</main>
<dialog id="recovery-dialog" aria-labelledby="recovery-title">
    <h2 id="recovery-title" class="h4">Reset Your Password</h2>
    <p>Visit the DCTR school office and ask for the portal administrator. Give the email registered to your account so they can verify your identity and reset your password.</p>
    <p>After signing in, choose <strong>Change password</strong> from your account menu.</p>
    <form method="dialog"><button class="btn btn-ink" autofocus>Close</button></form>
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
        passwordToggle.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
</script>
</body>
</html>

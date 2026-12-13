@auth
    <script defer src="{{ asset('js/session-timeout.js') }}"
            data-url="{{ route('session.activity') }}"
            data-login="{{ route('login', ['expired' => 1]) }}"
            data-token="{{ csrf_token() }}"
            data-seconds="{{ config('session.lifetime') * 60 }}"></script>
@endauth

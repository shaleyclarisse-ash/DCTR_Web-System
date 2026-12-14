<?php

namespace App\Http\Controllers;

use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthController extends Controller
{
    public function start(Request $request): RedirectResponse
    {
        abort_unless(config('services.google.client_id') && config('services.google.client_secret'), 404);
        if ($request->isMethod('post')) {
            $request->validate(['current_password' => ['required', 'current_password']]);
        }
        $request->session()->put('google.intent', ['user' => Auth::id()]);

        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $intent = $request->session()->pull('google.intent');
        $back = redirect()->route(Auth::check() ? 'password.edit' : 'login');
        if (!$intent || $intent['user'] !== Auth::id() || !$request->filled('code')) {
            return $back->withErrors(['google' => 'Google sign-in was interrupted. Please try again.']);
        }

        try {
            $id = Socialite::driver('google')->user()->getId();
        } catch (InvalidStateException|GuzzleException $error) {
            return $back->withErrors(['google' => 'Google sign-in could not be verified. Please try again.']);
        }
        if (!$id) {
            return $back->withErrors(['google' => 'Google did not return an account ID.']);
        }
        if (Auth::check()) {
            try {
                $linked = User::whereKey(Auth::id())->where('is_active', true)->whereNull('google_id')
                    ->update(['google_id' => $id]);
            } catch (UniqueConstraintViolationException $error) {
                $linked = false;
            }
            return $linked ? $back->with('success', 'Google account linked.')
                : $back->withErrors(['google' => 'This account could not be linked.']);
        }

        $user = User::where('google_id', $id)->where('is_active', true)->first();
        if (!$user) {
            return $back->withErrors(['google' => 'Sign in with your DCTR password and link Google under Change password.']);
        }
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('last_activity_at', now()->timestamp);
        $request->session()->put('show_inactivity_notice', true);

        return redirect()->intended(route('dashboard'));
    }
}

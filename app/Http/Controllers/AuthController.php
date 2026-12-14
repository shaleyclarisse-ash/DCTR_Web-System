<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        // The repository publishes this shared credential for local demonstrations.
        if (app()->isProduction() && $credentials['password'] === 'password') {
            return back()->withErrors(['password' => 'The demo password is disabled on the live site. Please change it locally or contact your administrator.'])
                ->onlyInput('email');
        }

        // Inactive accounts are rejected here as well.
        if (Auth::attempt($credentials + ['is_active' => true])) {
            $request->session()->regenerate();
            $request->session()->put('last_activity_at', now()->timestamp);
            $request->session()->put('show_inactivity_notice', true);

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors(['email' => 'Invalid email or password, or the account is inactive.'])->onlyInput('email');
    }

    public function activity(Request $request): JsonResponse
    {
        // A restored tab may belong to a different sign-in on the same device.
        if ($request->hasHeader('X-CSRF-TOKEN') && ! hash_equals($request->session()->token(), $request->header('X-CSRF-TOKEN'))) {
            return response()->json(['message' => 'Session changed.'], 419);
        }

        $now = now()->timestamp;
        $last = $request->session()->get('last_activity_at');

        if ($request->isMethod('POST')) {
            // A tab may batch input events or be behind a more recently active tab.
            $idle = max(0, $request->integer('idle_seconds'));
            $last = max($last, $now - $idle);
            $request->session()->put('last_activity_at', $last);
        }

        return response()->json([
            'remaining' => max(0, config('session.lifetime') * 60 - ($now - $last)),
        ])->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showPassword()
    {
        return view('auth.password');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password'         => 'required|string|min:8|confirmed|not_in:password',
        ]);

        $request->user()->update(['password' => $request->password]);   // hashed by the model cast
        $request->session()->regenerate(true);

        return back()->with('success', 'Password changed.');
    }
}

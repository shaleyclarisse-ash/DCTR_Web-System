<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\TemporaryPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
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

            return redirect()->intended(route('dashboard'));
        }

        if (TemporaryPassword::redeem($credentials['email'], $credentials['password'])) {
            return redirect()->route('password.setup');
        }

        return back()->withErrors(['email' => 'Invalid email or password, or the account is inactive.'])->onlyInput('email');
    }

    public function setup()
    {
        $user = TemporaryPassword::setupUser();

        return $user ? response()->view('auth.setup', ['email' => $user->email])->header('Cache-Control', 'no-store, private')
            : redirect()->route('login')->withErrors(['email' => 'Sign in again or ask an administrator for a new temporary password.']);
    }

    public function finishSetup(Request $request)
    {
        $data = $request->validate(['password' => 'required|string|min:8|max:72|confirmed|not_in:password']);
        $user = DB::transaction(function () use ($data) {
            $user = TemporaryPassword::setupUser(lock: true);
            if (! $user) {
                return null;
            }
            if (hash_equals(session('password_setup.used'), hash('sha256', $data['password']))) {
                throw ValidationException::withMessages(['password' => 'Choose a different password from the temporary one.']);
            }
            $user->update(['password' => $data['password']]);
            Audit::record('access', 'temporary.completed', 'user', $user->id, actor: $user->id);

            return $user;
        });
        $request->session()->forget('password_setup');
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Setup expired. Ask an administrator for a new temporary password.']);
        }
        Auth::login($user);
        $request->session()->regenerate(true);

        return redirect()->route('dashboard')->with('success', 'Your personal password has been set.');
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
            'password' => 'required|string|min:8|confirmed|not_in:password',
        ]);

        $request->user()->update(['password' => $request->password]);   // hashed by the model cast
        $request->session()->regenerate(true);

        return back()->with('success', 'Password changed.');
    }
}

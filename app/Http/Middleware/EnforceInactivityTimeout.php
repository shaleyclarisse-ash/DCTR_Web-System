<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceInactivityTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return $next($request);
        }

        $session = $request->session();
        $now = now()->timestamp;
        $last = $session->get('last_activity_at');

        // Reject automatic sign-ins from remember cookies issued before this policy.
        if (Auth::viaRemember() || ($last !== null && $now - $last >= config('session.lifetime') * 60)) {
            Auth::logout();
            $session->invalidate();
            $session->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Session expired.'], 401)
                : redirect()->route('login', ['expired' => 1]);
        }

        // Laravel refreshes its session on every request, including background polling.
        if ($last === null || (! $request->routeIs('notices.panel', 'session.activity') && ! $request->prefetch())) {
            $session->put('last_activity_at', $now);
        }

        return $next($request);
    }
}

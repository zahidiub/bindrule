<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMfa
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $required = (bool) config('security.mfa_required') || $user->mfa_enabled;
        if (! $required || $request->session()->get('mfa_passed') === true) {
            return $next($request);
        }

        if ($request->routeIs('logout', 'password.edit', 'password.update', 'mfa.*')) {
            return $next($request);
        }

        if (! $user->mfa_enabled) {
            return redirect()->route('mfa.enroll');
        }

        return redirect()->route('mfa.challenge');
    }
}

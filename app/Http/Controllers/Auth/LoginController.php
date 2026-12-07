<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $email = strtolower($credentials['email']);
        $key = $email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages([
                'email' => 'Too many sign-in attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        $user = User::query()->where('email', $email)->first();

        if ($user && $user->locked_until?->isFuture()) {
            RateLimiter::hit($key, 60);
            $this->attempt($request, $user, false);
            throw ValidationException::withMessages([
                'email' => 'This account is temporarily locked. Try again later.',
            ]);
        }

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            if ($user) {
                $attempts = $user->failed_login_attempts + 1;
                $updates = ['failed_login_attempts' => $attempts];
                if ($attempts >= (int) config('security.lockout_attempts')) {
                    $updates['failed_login_attempts'] = 0;
                    $updates['locked_until'] = now()->addMinutes((int) config('security.lockout_minutes'));
                }
                $user->forceFill($updates)->save();
            }
            $this->attempt($request, $user, false);
            AuditLogger::record('auth.failed', $user, 'Failed sign-in for '.$email.'.');
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        if ($user->status !== 'active') {
            $this->attempt($request, $user, false);
            throw ValidationException::withMessages([
                'email' => 'This account is disabled.',
            ]);
        }

        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => $credentials['password']])->save();
        }

        Auth::login($user);
        $request->session()->regenerate();
        RateLimiter::clear($key);

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $request->session()->put('mfa_passed', ! $user->mfa_enabled && ! config('security.mfa_required'));
        $this->attempt($request, $user, true);
        AuditLogger::record('auth.login', $user, 'Successful sign-in.');

        if ($user->must_change_password) {
            return redirect()->route('password.edit');
        }

        if ($user->mfa_enabled) {
            return redirect()->route('mfa.challenge');
        }

        if (config('security.mfa_required')) {
            return redirect()->route('mfa.enroll');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if ($user) {
            AuditLogger::record('auth.logout', $user, 'Signed out.');
        }

        return redirect()->route('login');
    }

    private function attempt(Request $request, ?User $user, bool $successful): void
    {
        LoginAttempt::query()->create([
            'user_id' => $user?->id,
            'email' => strtolower((string) $request->input('email')),
            'ip_address' => $request->ip(),
            'successful' => $successful,
            'created_at' => now(),
        ]);
    }
}

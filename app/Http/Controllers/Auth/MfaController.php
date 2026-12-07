<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MfaController extends Controller
{
    public function enroll(Request $request): View
    {
        $user = $request->user();
        if (! $user->mfa_secret) {
            $user->forceFill(['mfa_secret' => Totp::generateSecret()])->save();
            $user->refresh();
        }

        return view('auth.mfa-enroll', [
            'secret' => $user->mfa_secret,
            'uri' => Totp::provisioningUri($user->mfa_secret, $user->email, config('app.name')),
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);
        $user = $request->user();

        if (! $user->mfa_secret || ! Totp::verify($user->mfa_secret, $data['code'])) {
            AuditLogger::record('auth.mfa_failed', $user, 'Invalid authenticator code during enrollment.');

            return back()->withErrors(['code' => 'That authenticator code is not valid.']);
        }

        $plain = collect(range(1, 8))->map(fn () => Str::upper(Str::random(5).'-'.Str::random(5)))->all();
        $user->forceFill([
            'mfa_enabled' => true,
            'mfa_confirmed_at' => now(),
            'mfa_recovery_codes' => array_map(fn (string $code) => Hash::make($code), $plain),
        ])->save();

        $request->session()->put('mfa_passed', true);
        $request->session()->flash('recovery_codes', $plain);
        AuditLogger::record('auth.mfa_enabled', $user, 'Authenticator app enabled.');

        return redirect()->route('mfa.recovery');
    }

    public function recovery(): View
    {
        return view('auth.mfa-recovery', [
            'codes' => session('recovery_codes', []),
        ]);
    }

    public function challenge(): View
    {
        return view('auth.mfa-challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:32'],
            'recovery_code' => ['nullable', 'string', 'max:32'],
        ]);

        $user = $request->user();
        $passed = false;

        if (filled($data['code'] ?? null) && $user->mfa_secret && Totp::verify($user->mfa_secret, $data['code'])) {
            $passed = true;
        }

        if (! $passed && filled($data['recovery_code'] ?? null)) {
            $codes = $user->mfa_recovery_codes ?? [];
            foreach ($codes as $index => $hash) {
                if (Hash::check($data['recovery_code'], $hash)) {
                    unset($codes[$index]);
                    $user->forceFill(['mfa_recovery_codes' => array_values($codes)])->save();
                    $passed = true;
                    AuditLogger::record('auth.recovery_code_used', $user, 'A one-time recovery code was used.');
                    break;
                }
            }
        }

        if (! $passed) {
            AuditLogger::record('auth.mfa_failed', $user, 'Invalid multi-factor challenge.');

            return back()->withErrors(['code' => 'The code was not accepted.']);
        }

        $request->session()->put('mfa_passed', true);
        AuditLogger::record('auth.mfa_passed', $user, 'Multi-factor challenge passed.');

        return redirect()->intended(route('dashboard'));
    }
}

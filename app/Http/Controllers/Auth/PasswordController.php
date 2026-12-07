<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PasswordHistory;
use App\Rules\FirmPassword;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.password');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', new FirmPassword($user)],
        ]);

        PasswordHistory::query()->create([
            'user_id' => $user->id,
            'password' => $user->password,
            'created_at' => now(),
        ]);

        $user->forceFill([
            'password' => $data['password'],
            'password_changed_at' => now(),
            'must_change_password' => false,
        ])->save();

        AuditLogger::record('auth.password_changed', $user, 'Password changed.');

        if ($user->mfa_enabled && $request->session()->get('mfa_passed') !== true) {
            return redirect()->route('mfa.challenge');
        }

        if (config('security.mfa_required') && ! $user->mfa_enabled) {
            return redirect()->route('mfa.enroll');
        }

        return redirect()->route('dashboard')->with('status', 'Password updated.');
    }
}

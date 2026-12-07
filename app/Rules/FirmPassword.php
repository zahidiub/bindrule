<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Hash;

class FirmPassword implements ValidationRule
{
    public function __construct(private readonly ?User $user = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = (string) $value;
        $minimum = (int) config('security.password_min', 12);

        if (strlen($password) < $minimum) {
            $fail("Use at least {$minimum} characters.");

            return;
        }

        if (! preg_match('/[a-z]/', $password)
            || ! preg_match('/[A-Z]/', $password)
            || ! preg_match('/\d/', $password)
            || ! preg_match('/[^A-Za-z0-9]/', $password)) {
            $fail('Use upper and lower case letters, a number, and a symbol.');

            return;
        }

        if ($this->user === null) {
            return;
        }

        if (Hash::check($password, $this->user->password)) {
            $fail('Choose a different password from your current one.');

            return;
        }

        $history = $this->user->passwordHistories()
            ->latest('id')
            ->limit((int) config('security.password_history', 5))
            ->get();

        foreach ($history as $previous) {
            if (Hash::check($password, $previous->password)) {
                $fail('Choose a password you have not used recently.');

                return;
            }
        }
    }
}

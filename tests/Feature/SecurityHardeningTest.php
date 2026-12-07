<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_sends_security_headers_and_locks_accounts(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $user = User::factory()->create([
            'email' => 'lock@bindrule.local',
            'password' => 'Correct#Horse1',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password-1',
            ])->assertSessionHasErrors('email');
        }

        $this->assertNotNull($user->fresh()->locked_until);
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Correct#Horse1',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_mfa_enrollment_is_required_before_the_office(): void
    {
        config(['security.mfa_required' => true]);
        $user = User::factory()->create([
            'email' => 'mfa@bindrule.local',
            'password' => 'Correct#Horse1',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Correct#Horse1',
        ])->assertRedirect(route('mfa.enroll'));

        $this->get(route('mfa.enroll'))->assertOk();
        $code = Totp::code($user->fresh()->mfa_secret);

        $this->post(route('mfa.confirm'), ['code' => $code])
            ->assertRedirect(route('mfa.recovery'));

        $this->get(route('dashboard'))->assertOk();
    }
}

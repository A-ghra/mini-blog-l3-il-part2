<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpMail;
use App\Mail\VerifyEmailMail;
use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_2fa_redirects_to_otp_page(): void
    {
        Mail::fake();

        $user = User::factory()->create(['two_factor_enabled' => true]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('two-factor.show', absolute: false));
        $this->assertGuest();
        Mail::assertSent(OtpMail::class);
    }

    public function test_user_can_verify_otp_and_login(): void
    {
        Mail::fake();

        $user = User::factory()->create(['two_factor_enabled' => true]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $plainCode = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$plainCode) {
            $plainCode = $mail->plainCode;

            return true;
        });

        $response = $this->post('/two-factor', ['code' => $plainCode]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('client.dashboard', absolute: false));
    }

    public function test_expired_otp_is_rejected(): void
    {
        Mail::fake();

        $user = User::factory()->create(['two_factor_enabled' => true]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $plainCode = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$plainCode) {
            $plainCode = $mail->plainCode;

            return true;
        });

        $this->travel(6)->minutes();

        $response = $this->post('/two-factor', ['code' => $plainCode]);

        $this->assertGuest();
        $response->assertSessionHasErrors('code');
    }

    public function test_user_can_resend_otp(): void
    {
        Mail::fake();

        $user = User::factory()->create(['two_factor_enabled' => true]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        Mail::assertSent(OtpMail::class, 1);

        $this->travel(61)->seconds();

        $response = $this->post('/two-factor/resend');

        $response->assertSessionHas('status');
        Mail::assertSent(OtpMail::class, 2);
    }

    public function test_user_can_disable_2fa_from_profile(): void
    {
        $user = User::factory()->create(['two_factor_enabled' => true]);

        $response = $this->actingAs($user)->patch('/profile/2fa', [
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertFalse($user->fresh()->two_factor_enabled);
    }

    public function test_api_login_with_2fa_returns_challenge_token(): void
    {
        Mail::fake();

        $user = User::factory()->create(['two_factor_enabled' => true]);

        $response = $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.requires_2fa', true)
            ->assertJsonStructure(['data' => ['challenge_token']]);

        Mail::assertSent(OtpMail::class);
    }

    public function test_api_verify_otp_returns_token(): void
    {
        Mail::fake();

        $user = User::factory()->create(['two_factor_enabled' => true]);

        $loginResponse = $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $challengeToken = $loginResponse->json('data.challenge_token');

        $plainCode = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$plainCode) {
            $plainCode = $mail->plainCode;

            return true;
        });

        $response = $this->postJson('/api/v1/verify-otp', [
            'challenge_token' => $challengeToken,
            'code' => $plainCode,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['data' => ['token', 'user']]);
    }
}

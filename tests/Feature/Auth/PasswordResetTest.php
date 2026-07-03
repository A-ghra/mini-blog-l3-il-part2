<?php

namespace Tests\Feature\Auth;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use App\Notifications\PasswordResetRequestedNotification;
use App\Notifications\PasswordResetSuccessNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
        $response->assertSee('Mot de passe oublié');
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Mail::fake();
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Mail::assertSent(ResetPasswordMail::class, fn (ResetPasswordMail $mail) => $mail->user->id === $user->id);
        Notification::assertSentTo($user, PasswordResetRequestedNotification::class);
    }

    public function test_unknown_email_does_not_reveal_user_existence(): void
    {
        Mail::fake();

        $response = $this->post('/forgot-password', ['email' => 'inexistant@example.com']);

        $response->assertRedirect();
        $response->assertSessionHas('status');
        $response->assertSessionMissing('errors');
        Mail::assertNothingSent();
    }

    public function test_reset_password_never_returns_server_error_with_failover(): void
    {
        config(['mail.default' => 'failover']);

        $user = User::factory()->create();

        $response = $this->post('/forgot-password', ['email' => $user->email]);

        $response->assertStatus(302)->assertSessionHas('status');
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) {
            $response = $this->get('/reset-password/'.$mail->token.'?email='.urlencode($mail->user->email));

            $response->assertStatus(200);
            $response->assertSee('Nouveau mot de passe');

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Mail::fake();
        Notification::fake();

        $user = User::factory()->create();
        $oldHash = $user->password;

        $this->post('/forgot-password', ['email' => $user->email]);

        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) use ($user, $oldHash) {
            $response = $this->post('/reset-password', [
                'token' => $mail->token,
                'email' => $user->email,
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            $user->refresh();
            $this->assertNotEquals($oldHash, $user->password);
            $this->assertTrue(Hash::check('newpassword123', $user->password));

            Notification::assertSentTo($user, PasswordResetSuccessNotification::class);

            return true;
        });
    }

    public function test_password_must_be_at_least_8_characters(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $mail->token,
                'email' => $user->email,
                'password' => 'short',
                'password_confirmation' => 'short',
            ]);

            $response->assertSessionHasErrors('password');

            return true;
        });
    }

    public function test_password_confirmation_must_match(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $mail->token,
                'email' => $user->email,
                'password' => 'password1234',
                'password_confirmation' => 'different1234',
            ]);

            $response->assertSessionHasErrors('password');

            return true;
        });
    }
}

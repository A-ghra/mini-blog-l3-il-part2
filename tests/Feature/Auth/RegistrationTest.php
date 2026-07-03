<?php

namespace Tests\Feature\Auth;

use App\Mail\VerifyEmailMail;
use App\Mail\WelcomeMail;
use App\Services\EmailVerificationService;
use App\Services\MailDeliveryResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        Mail::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice', absolute: false));
        $response->assertSessionHas('status', 'verification-link-sent');
        Mail::assertSent(\App\Mail\VerifyEmailMail::class);
        Mail::assertSent(WelcomeMail::class);
    }

    public function test_registration_shows_error_when_verification_email_fails(): void
    {
        $this->mock(EmailVerificationService::class, function ($mock) {
            $mock->shouldReceive('send')
                ->once()
                ->andReturn(MailDeliveryResult::failure('SMTP connection refused'));
        });

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'fail@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice', absolute: false));
        $response->assertSessionMissing('status');
        $response->assertSessionHasErrors('email');
    }
}

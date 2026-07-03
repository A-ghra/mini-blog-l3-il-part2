<?php

namespace Tests\Feature\Mail;

use App\Events\UserRegistered;
use App\Mail\OtpMail;
use App\Mail\VerifyEmailMail;
use App\Mail\WelcomeMail;
use App\Models\User;
use App\Services\SafeMailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailingTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_email_is_sent_on_registration_event(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $listener = app(\App\Listeners\SendWelcomeEmail::class);
        $listener->handle(new UserRegistered($user));

        Mail::assertSent(WelcomeMail::class, function (WelcomeMail $mail) use ($user) {
            return $mail->user->id === $user->id;
        });
    }

    public function test_verify_email_is_sent_on_registration(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'verify@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        Mail::assertSent(VerifyEmailMail::class);
        Mail::assertSent(WelcomeMail::class);
    }

    public function test_otp_email_is_sent(): void
    {
        Mail::fake();

        $user = User::factory()->create(['two_factor_enabled' => true]);

        app(\App\Services\TwoFactorService::class)->generate($user);

        Mail::assertSent(OtpMail::class);
    }

    public function test_smtp_failure_does_not_throw_exception(): void
    {
        Mail::shouldReceive('to')->andThrow(new \Exception('SMTP connection refused'));

        $user = User::factory()->create();
        $service = app(SafeMailService::class);

        $service->dispatch(new WelcomeMail($user), $user->email);

        $this->assertTrue(true);
    }
}

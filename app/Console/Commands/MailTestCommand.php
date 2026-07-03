<?php

namespace App\Console\Commands;

use App\Mail\WelcomeMail;
use App\Models\User;
use App\Services\SafeMailService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class MailTestCommand extends Command
{
    protected $signature = 'mail:test {email? : Adresse destinataire Mailtrap}';

    protected $description = 'Teste la configuration SMTP/Mailtrap et envoie un email de bienvenue';

    public function handle(SafeMailService $mailService): int
    {
        $this->info('=== Diagnostic Mail AutoShare ===');
        $this->line('MAIL_MAILER      : '.config('mail.default'));
        $this->line('MAIL_HOST        : '.config('mail.mailers.smtp.host'));
        $this->line('MAIL_PORT        : '.config('mail.mailers.smtp.port'));
        $this->line('MAIL_USERNAME    : '.(config('mail.mailers.smtp.username') ?: '(vide)'));
        $this->line('MAIL_PASSWORD    : '.(config('mail.mailers.smtp.password') ? '***' : '(vide)'));
        $this->line('MAIL_FROM        : '.config('mail.from.address'));
        $this->line('QUEUE_CONNECTION : '.config('queue.default'));
        $this->newLine();

        if (! $mailService->isConfigured()) {
            $this->warn('Identifiants SMTP incomplets — le fallback log sera utilisé.');
        }

        $recipient = $this->argument('email') ?? config('mail.from.address');
        $user = User::first() ?? User::factory()->make([
            'name' => 'Test AutoShare',
            'email' => $recipient,
        ]);

        $this->info("Envoi de WelcomeMail vers {$recipient}...");

        try {
            if (config('mail.default') === 'smtp') {
                $result = $mailService->sendStrict(new WelcomeMail($user), $recipient);

                if ($result->sent) {
                    $this->info('Email envoyé via SMTP. Vérifiez votre inbox Mailtrap (Email Sandbox).');

                    return self::SUCCESS;
                }

                $this->error('Échec SMTP : '.($result->error ?? 'erreur inconnue'));
                $this->warn('Copiez Username + Password depuis Mailtrap → Email Sandbox → SMTP Settings (pas l’API Live).');

                return self::FAILURE;
            }

            $mailService->dispatch(new WelcomeMail($user), $recipient);
            $this->info('Email traité (SMTP ou fallback log). Vérifiez Mailtrap ou storage/logs/laravel.log');

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error('Échec : '.$exception->getMessage());
            Log::error('mail:test échoué', ['error' => $exception->getMessage()]);

            return self::FAILURE;
        }
    }
}

<?php

namespace App\Listeners;

use App\Events\UserRegistered;
use App\Mail\WelcomeMail;
use App\Services\ActivityLogService;
use App\Services\SafeMailService;
use Illuminate\Support\Facades\Log;

/**
 * Envoi synchrone du mail de bienvenue (le Mailable gère ShouldQueue si besoin).
 */
class SendWelcomeEmail
{
    public function __construct(
        private ActivityLogService $logService,
        private SafeMailService $mailService
    ) {}

    public function handle(UserRegistered $event): void
    {
        Log::info('Listener SendWelcomeEmail déclenché.', ['user' => $event->user->email]);

        $this->mailService->dispatch(new WelcomeMail($event->user), $event->user->email);

        try {
            $this->logService->log(
                'user_registered',
                "Nouvel utilisateur inscrit: {$event->user->email}",
                $event->user
            );
        } catch (\Throwable $exception) {
            Log::warning('Activity log inscription échoué.', ['error' => $exception->getMessage()]);
        }
    }
}

<?php

namespace App\Listeners;

use App\Models\User;
use App\Notifications\PasswordResetSuccessNotification;
use App\Services\ActivityLogService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Log;

class HandlePasswordReset
{
    public function __construct(private ActivityLogService $activityLogService) {}

    public function handle(PasswordReset $event): void
    {
        /** @var User $user */
        $user = $event->user;

        try {
            $user->notify(new PasswordResetSuccessNotification());
        } catch (\Throwable $exception) {
            Log::warning('Notification réinitialisation mot de passe échouée.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);
        }

        $this->activityLogService->log(
            'password_reset_success',
            "Mot de passe réinitialisé pour {$user->email}",
            $user,
            'info',
            User::class,
            $user->id,
            ['ip' => request()->ip()]
        );

        Log::info('Mot de passe réinitialisé avec succès.', [
            'user_id' => $user->id,
            'email' => $user->email,
            'ip' => request()->ip(),
        ]);
    }
}

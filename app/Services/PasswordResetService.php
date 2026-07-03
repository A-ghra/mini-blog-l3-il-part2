<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\PasswordResetRequestedNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetService
{
    public function __construct(
        private SafeMailService $mailService,
        private ActivityLogService $activityLogService
    ) {}

    /**
     * Envoie le lien de réinitialisation via Password::sendResetLink().
     * Ne révèle jamais si l'email existe (anti-énumération).
     */
    public function sendResetLink(string $email): string
    {
        $normalizedEmail = Str::lower(trim($email));

        Log::info('Demande de réinitialisation mot de passe.', [
            'email' => $normalizedEmail,
            'ip' => request()->ip(),
        ]);

        $this->activityLogService->log(
            'password_reset_request',
            "Demande réinitialisation mot de passe : {$normalizedEmail}",
            null,
            'info',
            User::class,
            null,
            ['email' => $normalizedEmail, 'ip' => request()->ip()]
        );

        try {
            $status = Password::sendResetLink(['email' => $normalizedEmail]);

            if ($status === Password::RESET_LINK_SENT) {
                Log::info('Lien de réinitialisation envoyé.', ['email' => $normalizedEmail]);

                $user = User::where('email', $normalizedEmail)->first();

                if ($user) {
                    try {
                        $user->notify(new PasswordResetRequestedNotification());
                    } catch (\Throwable $exception) {
                        Log::warning('Notification demande reset échouée.', [
                            'user_id' => $user->id,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }

                return Password::RESET_LINK_SENT;
            }

            if ($status === Password::RESET_THROTTLED) {
                Log::warning('Réinitialisation throttled.', ['email' => $normalizedEmail]);

                return Password::RESET_THROTTLED;
            }

            Log::info('Demande réinitialisation — aucun email envoyé.', [
                'email' => $normalizedEmail,
                'status' => $status,
            ]);

            return Password::RESET_LINK_SENT;
        } catch (\Throwable $exception) {
            Log::error('Échec envoi email réinitialisation mot de passe.', [
                'email' => $normalizedEmail,
                'error' => $exception->getMessage(),
            ]);

            $this->mailService->logPasswordResetFallback($normalizedEmail);

            return Password::RESET_LINK_SENT;
        }
    }

    /**
     * Réinitialise le mot de passe via Password::reset().
     */
    public function resetPassword(array $credentials): string
    {
        $email = Str::lower(trim($credentials['email'] ?? ''));

        Log::info('Tentative de réinitialisation mot de passe.', [
            'email' => $email,
            'ip' => request()->ip(),
        ]);

        $this->activityLogService->log(
            'password_reset_attempt',
            "Tentative réinitialisation mot de passe : {$email}",
            null,
            'info',
            User::class,
            null,
            ['email' => $email, 'ip' => request()->ip()]
        );

        $status = Password::reset(
            $credentials,
            function (User $user) use ($credentials) {
                $user->forceFill([
                    'password' => $credentials['password'],
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            Log::warning('Échec réinitialisation mot de passe.', [
                'email' => $email,
                'status' => $status,
                'ip' => request()->ip(),
            ]);

            $this->activityLogService->log(
                'password_reset_failed',
                "Échec réinitialisation mot de passe : {$status}",
                null,
                'warning',
                User::class,
                null,
                ['email' => $email, 'status' => $status]
            );
        }

        return $status;
    }
}

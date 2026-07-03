<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PasswordResetSuccessNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'password_reset_success',
            'message' => 'Votre mot de passe a été réinitialisé avec succès.',
            'ip' => request()->ip(),
            'reset_at' => now()->toIso8601String(),
        ];
    }
}

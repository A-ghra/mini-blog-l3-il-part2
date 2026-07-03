<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PasswordResetRequestedNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'password_reset_requested',
            'message' => 'Une demande de réinitialisation de mot de passe a été effectuée sur votre compte.',
            'ip' => request()->ip(),
            'requested_at' => now()->toIso8601String(),
        ];
    }
}

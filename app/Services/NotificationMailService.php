<?php

namespace App\Services;

use App\Mail\AutomatedNotificationMail;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class NotificationMailService
{
    public function __construct(private SafeMailService $mailService) {}

    public function send(User $user, string $type, array $data = []): void
    {
        try {
            $this->mailService->dispatch(
                new AutomatedNotificationMail($user, $type, $data),
                $user->email
            );

            Log::info('Notification email mise en file d\'attente.', [
                'recipient' => $user->email,
                'type' => $type,
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Notification email non envoyée.', [
                'recipient' => $user->email,
                'type' => $type,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function reservationAccepted(User $user, array $data): void
    {
        $this->send($user, 'reservation_accepted', $data);
    }

    public function reservationRefused(User $user, array $data): void
    {
        $this->send($user, 'reservation_refused', $data);
    }

    public function paymentAccepted(User $user, array $data): void
    {
        $this->send($user, 'payment_accepted', $data);
    }

    public function paymentRefused(User $user, array $data): void
    {
        $this->send($user, 'payment_refused', $data);
    }

    public function statusChanged(User $user, array $data): void
    {
        $this->send($user, 'status_changed', $data);
    }

    public function accountActivated(User $user): void
    {
        $this->send($user, 'account_activated', [
            'title' => 'Compte activé',
            'message' => 'Votre compte AutoShare a été réactivé. Vous pouvez à nouveau vous connecter.',
        ]);
    }

    public function accountDeactivated(User $user): void
    {
        $this->send($user, 'account_deactivated', [
            'title' => 'Compte désactivé',
            'message' => 'Votre compte AutoShare a été désactivé. Contactez le support pour plus d\'informations.',
        ]);
    }

    public function vehicleReturnReminder(User $user, array $data): void
    {
        $this->send($user, 'vehicle_return_reminder', $data);
    }
}

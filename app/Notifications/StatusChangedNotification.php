<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $entity,
        public string $reference,
        public string $oldStatus,
        public string $newStatus
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Changement de statut')
            ->line("Le statut de {$this->entity} ({$this->reference}) est passé de {$this->oldStatus} à {$this->newStatus}.");
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'status_change',
            'entity' => $this->entity,
            'reference' => $this->reference,
            'old_status' => $this->oldStatus,
            'new_status' => $this->newStatus,
            'message' => "Statut mis à jour: {$this->reference} → {$this->newStatus}",
        ];
    }
}

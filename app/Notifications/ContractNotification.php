<?php

namespace App\Notifications;

use App\Models\Contract;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContractNotification extends Notification
{
    use Queueable;

    public function __construct(public Contract $contract) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Contrat signé')
            ->line('Le contrat '.$this->contract->contract_number.' a été entièrement signé.')
            ->action('Télécharger', route('client.contracts.download', $this->contract));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'contract',
            'contract_id' => $this->contract->id,
            'contract_number' => $this->contract->contract_number,
            'message' => 'Contrat signé: '.$this->contract->contract_number,
        ];
    }
}

<?php

namespace App\Notifications;

use App\Helpers\CurrencyHelper;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentNotification extends Notification
{
    use Queueable;

    public function __construct(public Payment $payment) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Paiement confirmé')
            ->line('Votre paiement de '.CurrencyHelper::format($this->payment->amount).' a été confirmé.')
            ->line('Référence: '.$this->payment->reference);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'payment',
            'payment_id' => $this->payment->id,
            'reference' => $this->payment->reference,
            'amount' => $this->payment->amount,
            'message' => 'Paiement confirmé: '.$this->payment->reference,
        ];
    }
}

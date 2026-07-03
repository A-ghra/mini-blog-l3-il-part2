<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationNotification extends Notification
{
    use Queueable;

    public function __construct(public Reservation $reservation, public string $type = 'created') {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = $this->type === 'new'
            ? 'Nouvelle réservation pour votre véhicule'
            : 'Votre réservation a été enregistrée';

        return (new MailMessage)
            ->subject($message)
            ->line($message)
            ->line('Référence: '.$this->reservation->reference)
            ->action('Voir la réservation', route('client.reservations.show', $this->reservation));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'reservation',
            'reservation_id' => $this->reservation->id,
            'reference' => $this->reservation->reference,
            'message' => $this->type === 'new'
                ? 'Nouvelle réservation: '.$this->reservation->reference
                : 'Réservation confirmée: '.$this->reservation->reference,
        ];
    }
}

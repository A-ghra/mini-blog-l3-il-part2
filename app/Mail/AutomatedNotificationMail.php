<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AutomatedNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $notificationType,
        public array $data = []
    ) {}

    public function envelope(): Envelope
    {
        $subjects = [
            'reservation_accepted' => 'Réservation acceptée',
            'reservation_refused' => 'Réservation refusée',
            'payment_accepted' => 'Paiement accepté',
            'payment_refused' => 'Paiement refusé',
            'status_changed' => 'Changement de statut',
            'account_activated' => 'Compte activé',
            'account_deactivated' => 'Compte désactivé',
            'vehicle_return_reminder' => 'Rappel — retour du véhicule',
            'security_alert' => 'Alerte sécurité',
        ];

        $subject = $subjects[$this->notificationType] ?? ($this->data['title'] ?? 'Notification AutoShare');

        return new Envelope(subject: $subject.' — AutoShare');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.automated-notification');
    }
}

<?php

namespace App\Listeners;

use App\Events\ReservationCreated;
use App\Mail\ReservationConfirmedMail;
use App\Models\Reservation;
use App\Notifications\ReservationNotification;
use App\Services\ActivityLogService;
use App\Services\HistoryService;
use App\Services\SafeMailService;
use Illuminate\Support\Facades\Log;

class HandleReservationCreated
{
    public function __construct(
        private ActivityLogService $logService,
        private HistoryService $historyService,
        private SafeMailService $mailService
    ) {}

    public function handle(ReservationCreated $event): void
    {
        $reservation = $event->reservation->load(['client', 'owner', 'vehicle']);

        $this->mailService->dispatch(
            new ReservationConfirmedMail($reservation),
            $reservation->client->email
        );

        try {
            $reservation->client->notify(new ReservationNotification($reservation, 'created'));
            $reservation->owner->notify(new ReservationNotification($reservation, 'new'));
        } catch (\Throwable $exception) {
            Log::warning('Notification réservation échouée.', ['error' => $exception->getMessage()]);
        }

        $this->logService->log(
            'reservation_created',
            "Réservation {$reservation->reference} créée",
            $reservation->client,
            'info',
            Reservation::class,
            $reservation->id
        );

        $this->historyService->record(
            $reservation->client,
            'reservation_created',
            "Réservation {$reservation->reference} créée",
            Reservation::class,
            $reservation->id
        );
    }
}

<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Notifications\StatusChangedNotification;
use App\Services\NotificationMailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(private NotificationMailService $notificationMail) {}

    public function index(Request $request): View
    {
        $reservations = Reservation::with(['vehicle', 'client', 'owner'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->search, fn ($q, $s) => $q->where('reference', 'like', "%{$s}%"))
            ->latest()->paginate(15)->withQueryString();

        return view('manager.reservations.index', compact('reservations'));
    }

    public function show(Reservation $reservation): View
    {
        $reservation->load(['vehicle.brand', 'client', 'owner', 'payments', 'contract']);

        return view('manager.reservations.show', compact('reservation'));
    }

    public function updateStatus(Request $request, Reservation $reservation): RedirectResponse
    {
        $request->validate(['status' => ['required', 'string']]);
        $old = $reservation->status->value;
        $reservation->update(['status' => $request->status]);
        $newStatus = $request->status;

        $reservation->client->notify(new StatusChangedNotification(
            'Réservation', $reservation->reference, $old, $newStatus
        ));

        $mailData = [
            'reference' => $reservation->reference,
            'vehicle' => $reservation->vehicle->title ?? 'N/A',
            'entity' => 'Réservation',
            'old_status' => $old,
            'new_status' => $newStatus,
            'status' => $newStatus,
            'date' => now()->format('d/m/Y'),
            'action_url' => route('client.reservations.show', $reservation),
            'action_label' => 'Voir la réservation',
        ];

        if (in_array($newStatus, ['confirmed', 'accepted'], true)) {
            $this->notificationMail->reservationAccepted($reservation->client, $mailData);
        } elseif (in_array($newStatus, ['cancelled', 'rejected', 'refused'], true)) {
            $this->notificationMail->reservationRefused($reservation->client, $mailData);
        } else {
            $this->notificationMail->statusChanged($reservation->client, $mailData);
        }

        return back()->with('success', 'Statut mis à jour.');
    }
}

<?php

namespace App\Http\Controllers\Client;

use App\Events\ReservationCreated;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreReservationRequest;
use App\Models\Reservation;
use App\Models\Vehicle;
use App\Services\ContractService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(
        private ContractService $contractService
    ) {}

    public function index(): View
    {
        $reservations = auth()->user()
            ->reservationsAsClient()
            ->with(['vehicle.brand', 'contract', 'payments'])
            ->latest()
            ->paginate(10);

        return view('client.reservations.index', compact('reservations'));
    }

    public function create(Vehicle $vehicle): View
    {
        return view('client.reservations.create', compact('vehicle'));
    }

    public function store(StoreReservationRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $start = \Carbon\Carbon::parse($request->start_date);
        $end = \Carbon\Carbon::parse($request->end_date);
        $days = $start->diffInDays($end) + 1;

        $reservation = Reservation::create([
            'reference' => 'RES-'.strtoupper(Str::random(8)),
            'vehicle_id' => $vehicle->id,
            'client_id' => auth()->id(),
            'owner_id' => $vehicle->user_id,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'days' => $days,
            'daily_rate' => $vehicle->price_per_day,
            'total_amount' => $vehicle->price_per_day * $days,
            'deposit_amount' => $vehicle->deposit_amount,
            'status' => \App\Enums\ReservationStatus::Pending,
            'notes' => $request->notes,
        ]);

        event(new ReservationCreated($reservation));

        return redirect()->route('client.reservations.show', $reservation)
            ->with('success', 'Réservation créée. Procédez au paiement de la caution.');
    }

    public function show(Reservation $reservation): View
    {
        $this->authorize('view', $reservation);
        $reservation->load(['vehicle.brand', 'owner', 'payments', 'contract', 'deposit']);

        return view('client.reservations.show', compact('reservation'));
    }
}

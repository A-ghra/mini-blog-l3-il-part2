<?php

namespace App\Http\Controllers\Api;

use App\Enums\ReservationStatus;
use App\Events\ReservationCreated;
use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Reservation;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReservationApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Reservation::with(['vehicle', 'client', 'owner']);

        if (! $request->user()->isAdmin() && ! $request->user()->isManager()) {
            $query->where('client_id', $request->user()->id);
        }

        $reservations = $query->latest()->paginate($request->integer('per_page', 15));

        return $this->paginated($reservations);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
            'notes' => 'nullable|string',
        ]);

        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        $start = \Carbon\Carbon::parse($validated['start_date']);
        $end = \Carbon\Carbon::parse($validated['end_date']);
        $days = $start->diffInDays($end) + 1;

        $reservation = Reservation::create([
            'reference' => 'RES-'.strtoupper(Str::random(8)),
            'vehicle_id' => $vehicle->id,
            'client_id' => $request->user()->id,
            'owner_id' => $vehicle->user_id,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'days' => $days,
            'daily_rate' => $vehicle->price_per_day,
            'total_amount' => $vehicle->price_per_day * $days,
            'deposit_amount' => $vehicle->deposit_amount,
            'status' => ReservationStatus::Pending,
            'notes' => $validated['notes'] ?? null,
        ]);

        event(new ReservationCreated($reservation));

        return $this->success($reservation->load('vehicle'), 'Réservation créée', 201);
    }

    public function show(Request $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('view', $reservation);

        return $this->success($reservation->load(['vehicle', 'payments', 'contract']));
    }

    public function update(Request $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('update', $reservation);

        $reservation->update($request->validate([
            'status' => 'sometimes|string',
            'notes' => 'nullable|string',
        ]));

        return $this->success($reservation->fresh(), 'Réservation mise à jour');
    }

    public function destroy(Request $request, Reservation $reservation): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $reservation->delete();

        return $this->success(null, 'Réservation supprimée');
    }
}

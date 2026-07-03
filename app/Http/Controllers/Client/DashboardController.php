<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\VehicleService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private VehicleService $vehicleService) {}

    public function index(): View
    {
        $user = auth()->user();
        $vehicleStats = $this->vehicleService->ownerStats($user);

        $stats = [
            'vehicles' => $vehicleStats['total'],
            'reservations' => $user->reservationsAsClient()->count(),
            'contracts' => \App\Models\Contract::whereHas('reservation', fn ($q) => $q->where('client_id', $user->id))->count(),
            'payments' => $user->payments()->where('status', 'completed')->sum('amount'),
        ];

        $recentReservations = $user->reservationsAsClient()
            ->with(['vehicle.brand'])
            ->latest()
            ->limit(5)
            ->get();

        $recentVehicles = $user->vehicles()
            ->with(['brand', 'category'])
            ->latest()
            ->limit(5)
            ->get();

        return view('client.dashboard', compact('stats', 'recentReservations', 'vehicleStats', 'recentVehicles'));
    }
}

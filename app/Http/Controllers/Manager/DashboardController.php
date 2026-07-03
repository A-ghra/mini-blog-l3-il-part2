<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Vehicle;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'reservations' => Reservation::count(),
            'pending' => Reservation::where('status', 'pending')->count(),
            'payments' => Payment::where('status', 'completed')->count(),
            'vehicles' => Vehicle::count(),
            'contracts' => Contract::where('status', 'pending_signatures')->count(),
        ];

        $recentReservations = Reservation::with(['vehicle', 'client'])->latest()->limit(7)->get();

        return view('manager.dashboard', compact('stats', 'recentReservations'));
    }
}

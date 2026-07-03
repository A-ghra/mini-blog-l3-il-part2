<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vehicle;
use App\Enums\PaymentStatus;
use App\Enums\VehicleStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $currency = \App\Models\Setting::get('app_currency', 'USD');

        $stats = [
            'users' => User::count(),
            'vehicles' => Vehicle::count(),
            'vehicles_available' => Vehicle::where('status', VehicleStatus::Available)->count(),
            'reservations' => Reservation::count(),
            'revenue' => Payment::where('status', PaymentStatus::Completed)->sum('amount'),
            'payments' => Payment::count(),
            'contracts' => \App\Models\Contract::count(),
        ];

        $monthlyRevenue = Payment::where('status', PaymentStatus::Completed)
            ->whereNotNull('paid_at')
            ->select(DB::raw('MONTH(paid_at) as month'), DB::raw('SUM(amount) as total'))
            ->whereYear('paid_at', date('Y'))
            ->groupBy('month')
            ->pluck('total', 'month');

        $recentUsers = User::latest()->limit(5)->get();
        $recentReservations = Reservation::with(['vehicle', 'client'])->latest()->limit(5)->get();
        $recentTransactions = Transaction::with(['user', 'payment'])->latest()->limit(8)->get();
        $recentActivities = ActivityLog::with('user')->latest()->limit(10)->get();
        $alerts = ActivityLog::where('level', 'error')->latest()->limit(5)->get();

        return view('admin.dashboard', compact(
            'stats', 'monthlyRevenue', 'recentUsers',
            'recentReservations', 'recentTransactions',
            'recentActivities', 'alerts', 'currency'
        ));
    }
}

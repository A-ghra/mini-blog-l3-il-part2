<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class HomeController extends Controller
{
    public function index(): View
    {
        $vehicles = Vehicle::with(['brand', 'category', 'owner'])
            ->available()
            ->latest()
            ->limit(6)
            ->get();

        $categories = Category::where('is_active', true)->withCount('vehicles')->limit(8)->get();

        $stats = [
            'vehicles' => Vehicle::count(),
            'users' => User::count(),
            'reservations' => Reservation::count(),
        ];

        return view('public.home', compact('vehicles', 'categories', 'stats'));
    }

    public function search(Request $request): View|Response
    {
        $filters = $request->only(['search', 'category_id', 'brand_id', 'city', 'min_price', 'max_price', 'status', 'available', 'start_date', 'end_date']);

        $query = Vehicle::with(['brand', 'category', 'owner'])->filter($filters);

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereDoesntHave('reservations', function ($q) use ($request) {
                $q->whereNotIn('status', ['cancelled', 'completed'])
                    ->where(function ($q) use ($request) {
                        $q->whereBetween('start_date', [$request->start_date, $request->end_date])
                            ->orWhereBetween('end_date', [$request->start_date, $request->end_date])
                            ->orWhere(function ($q) use ($request) {
                                $q->where('start_date', '<=', $request->start_date)
                                    ->where('end_date', '>=', $request->end_date);
                            });
                    });
            });
        }

        $vehicles = $query->latest()->paginate(12)->withQueryString();

        if ($request->ajax()) {
            return response()->view('public.partials.search-results', compact('vehicles'));
        }

        $categories = Category::where('is_active', true)->get();
        $brands = Brand::where('is_active', true)->get();

        return view('public.search', compact('vehicles', 'categories', 'brands', 'filters'));
    }

    public function show(Vehicle $vehicle): View
    {
        $vehicle->load(['brand', 'category', 'owner', 'photos', 'reviews.reviewer']);

        return view('public.vehicle', compact('vehicle'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVehicleRequest;
use App\Http\Requests\UpdateVehicleRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use App\Services\VehicleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function __construct(private VehicleService $vehicleService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Vehicle::class);

        $filters = $request->only(['search', 'category_id', 'brand_id', 'city', 'min_price', 'max_price', 'available', 'status']);
        $user = auth()->user();

        $vehicles = $user->isAdmin()
            ? $this->vehicleService->paginateAll($filters)
            : $this->vehicleService->paginateForOwner($user, $filters);

        return view('vehicles.index', [
            'vehicles' => $vehicles,
            'filters' => $filters,
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Vehicle::class);

        return view('vehicles.create', $this->formData());
    }

    public function store(StoreVehicleRequest $request): RedirectResponse
    {
        $this->vehicleService->create(
            $request->validated(),
            auth()->user(),
            $request->file('main_image'),
            $request->file('photos', [])
        );

        return redirect()
            ->route('vehicles.index')
            ->with('success', 'Véhicule enregistré avec succès.');
    }

    public function show(Vehicle $vehicle): View
    {
        $this->authorize('view', $vehicle);

        $vehicle->load(['brand', 'category', 'owner', 'photos', 'reviews.reviewer']);

        return view('vehicles.show', compact('vehicle'));
    }

    public function edit(Vehicle $vehicle): View
    {
        $this->authorize('update', $vehicle);

        $vehicle->load('photos');

        return view('vehicles.edit', array_merge(['vehicle' => $vehicle], $this->formData()));
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $this->vehicleService->update(
            $vehicle,
            $request->validated(),
            $request->file('main_image'),
            $request->file('photos', []),
            $request->input('remove_photos', [])
        );

        return redirect()
            ->route('vehicles.index')
            ->with('success', 'Véhicule mis à jour avec succès.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        $this->authorize('delete', $vehicle);

        $this->vehicleService->delete($vehicle);

        return redirect()
            ->route('vehicles.index')
            ->with('success', 'Véhicule supprimé avec succès.');
    }

    public function destroyPhoto(Vehicle $vehicle, VehiclePhoto $photo): RedirectResponse
    {
        $this->authorize('update', $vehicle);

        $this->vehicleService->deletePhoto($vehicle, $photo);

        return back()->with('success', 'Photo supprimée.');
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        return [
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
        ];
    }
}

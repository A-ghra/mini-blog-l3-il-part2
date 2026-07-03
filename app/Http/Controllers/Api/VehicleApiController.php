<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $vehicles = Vehicle::with(['brand', 'category'])
            ->filter($request->all())
            ->latest()
            ->paginate($request->get('per_page', 15));

        return $this->paginated($vehicles);
    }

    public function show(Vehicle $vehicle): JsonResponse
    {
        $vehicle->load(['brand', 'category', 'owner:id,name,email']);

        return $this->success($vehicle);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'brand_id' => 'required|exists:brands,id',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'model' => 'required|string',
            'year' => 'required|integer',
            'color' => 'required|string',
            'plate_number' => 'required|unique:vehicles',
            'price_per_day' => 'required|numeric|min:1',
            'deposit_amount' => 'required|numeric|min:0',
            'city' => 'required|string',
        ]);

        $validated['user_id'] = $request->user()->id;
        $validated['slug'] = \Illuminate\Support\Str::slug($validated['title']).'-'.\Illuminate\Support\Str::random(6);

        $vehicle = Vehicle::create($validated);

        return $this->success($vehicle, 'Véhicule créé', 201);
    }

    public function update(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('update', $vehicle);
        $vehicle->update($request->validate([
            'title' => 'sometimes|string|max:255',
            'price_per_day' => 'sometimes|numeric|min:1',
            'status' => 'sometimes|string',
        ]));

        return $this->success($vehicle->fresh(), 'Véhicule mis à jour');
    }

    public function destroy(Vehicle $vehicle): JsonResponse
    {
        $this->authorize('delete', $vehicle);
        $vehicle->delete();

        return $this->success(null, 'Véhicule supprimé');
    }
}

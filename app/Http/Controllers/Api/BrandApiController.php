<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BrandApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $brands = Brand::when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->boolean('active_only', true), fn ($q) => $q->where('is_active', true))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return $this->paginated($brands);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:brands',
            'is_active' => 'boolean',
        ]);

        $brand = Brand::create([
            ...$validated,
            'slug' => Str::slug($validated['name']),
        ]);

        return $this->success($brand, 'Marque créée', 201);
    }

    public function show(Brand $brand): JsonResponse
    {
        return $this->success($brand->load('vehicles'));
    }

    public function update(Request $request, Brand $brand): JsonResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255|unique:brands,name,'.$brand->id,
            'is_active' => 'boolean',
        ]);

        if (isset($validated['name'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $brand->update($validated);

        return $this->success($brand->fresh(), 'Marque mise à jour');
    }

    public function destroy(Request $request, Brand $brand): JsonResponse
    {
        $this->authorizeAdmin($request);
        $brand->delete();

        return $this->success(null, 'Marque supprimée');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Accès réservé aux administrateurs.');
    }
}

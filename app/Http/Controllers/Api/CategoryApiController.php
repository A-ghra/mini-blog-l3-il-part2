<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $categories = Category::when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->boolean('active_only', true), fn ($q) => $q->where('is_active', true))
            ->withCount('vehicles')
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return $this->paginated($categories);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:50',
            'is_active' => 'boolean',
        ]);

        $category = Category::create([
            ...$validated,
            'slug' => Str::slug($validated['name']),
        ]);

        return $this->success($category, 'Catégorie créée', 201);
    }

    public function show(Category $category): JsonResponse
    {
        return $this->success($category->load('vehicles'));
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255|unique:categories,name,'.$category->id,
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:50',
            'is_active' => 'boolean',
        ]);

        if (isset($validated['name'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $category->update($validated);

        return $this->success($category->fresh(), 'Catégorie mise à jour');
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        $this->authorizeAdmin($request);
        $category->delete();

        return $this->success(null, 'Catégorie supprimée');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Accès réservé aux administrateurs.');
    }
}
